<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Admin\OvertimeController as AdminOvertimeController;
use App\Http\Controllers\Admin\RecapController;
use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Boss\DivisionPositionController;
use App\Http\Controllers\Boss\LeaveApprovalController;
use App\Http\Controllers\Boss\TaskMonitorController;
use App\Http\Controllers\ClientBriefController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profil Pribadi & Keamanan Akun (Semua Role)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Pusat Notifikasi In-App (Semua Role)
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifikasi/{notification}/baca', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Absensi Harian & Rekap Pribadi (Level 1 s.d. 6; Owner dikecualikan)
    Route::middleware('role:magang,karyawan,supervisor,manajer,general_manager,hrd,direksi')->group(function (): void {
        Route::get('/absen', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/absen/masuk', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
        Route::post('/absen/keluar', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
        Route::get('/presensi', [AttendanceController::class, 'history'])->name('attendance.history');
        Route::patch('/presensi/{attendance}/keterangan', [AttendanceController::class, 'updateNote'])->name('attendance.update-note');

        Route::get('/cuti', [LeaveController::class, 'index'])->name('leaves.index');
        Route::post('/cuti', [LeaveController::class, 'store'])->name('leaves.store');
    });

    Route::prefix('exports/{employee}')->name('exports.')->group(function (): void {
        Route::get('/attendance', [ExportController::class, 'attendance'])->name('attendance');
        Route::get('/overtime', [ExportController::class, 'overtime'])->name('overtime');
        Route::get('/activity', [ExportController::class, 'activity'])->name('activity');
    });

    Route::prefix('berkas')->name('files.')->group(function (): void {
        Route::get('/tugas/{task}/lampiran', [FileController::class, 'taskAttachment'])->name('task-attachment');
        Route::get('/tugas/{task}/bukti', [FileController::class, 'taskProof'])->name('task-proof');
        Route::get('/aktivitas/{activity}/bukti', [FileController::class, 'activityProof'])->name('activity-proof');
        Route::get('/cuti/{leave}/lampiran', [FileController::class, 'leaveAttachment'])->name('leave-attachment');
        Route::get('/brief/{brief}/lampiran', [FileController::class, 'briefAttachment'])->name('brief-attachment');
        Route::get('/avatar/{user}', [FileController::class, 'avatar'])->name('avatar');
    });

    // Penugasan Klien Berantai: Client -> Pemasaran -> GM -> Manajer -> Supervisor -> Karyawan
    Route::prefix('brief-klien')->name('briefs.')->group(function (): void {
        Route::get('/', [ClientBriefController::class, 'index'])->name('index');
        Route::post('/', [ClientBriefController::class, 'store'])->name('store');
        Route::patch('/{brief}/gm', [ClientBriefController::class, 'forwardToManager'])->name('forward-manager');
        Route::patch('/{brief}/manajer', [ClientBriefController::class, 'forwardToSupervisor'])->name('forward-supervisor');
        Route::patch('/{brief}/supervisor', [ClientBriefController::class, 'assignToStaff'])->name('assign-staff');
        Route::post('/{brief}/komentar', [ClientBriefController::class, 'addComment'])->name('comment');
    });

    // Level 1-4 (Magang/PKL s.d. Manajer): Eksekutor tugas masuk & progres harian
    Route::middleware('role:magang,karyawan,supervisor,manajer')->group(function (): void {
        Route::get('/tugas', [TaskController::class, 'index'])->name('tasks.index');
        Route::patch('/tugas/{task}/selesai', [TaskController::class, 'complete'])->name('tasks.complete');

        Route::post('/aktivitas', [ActivityController::class, 'store'])->name('activity.store');
        Route::get('/aktivitas/rekap', [ActivityController::class, 'index'])->name('activity.index');
        Route::patch('/aktivitas/{activity}', [ActivityController::class, 'update'])->name('activity.update');
    });

    // Level 3-7 (Supervisor s.d. Owner + HRD): Rekap & Daftar Tim dalam lingkup wewenang
    Route::middleware('role:supervisor,manajer,general_manager,hrd,direksi,owner')->group(function (): void {
        Route::get('/karyawan', [EmployeeController::class, 'index'])->name('admin.employees.index');
        Route::get('/rekap', [RecapController::class, 'index'])->name('admin.recaps.index');
        Route::get('/rekap/{employee}/absensi', [RecapController::class, 'attendance'])->name('admin.recaps.attendance');
        Route::get('/rekap/{employee}/lembur', [RecapController::class, 'overtime'])->name('admin.recaps.overtime');
        Route::get('/rekap/{employee}/aktivitas', [RecapController::class, 'activity'])->name('admin.recaps.activity');
    });

    // Level 3-5 (Supervisor, Manajer, GM): Beri Tugas & Verifikasi Absensi Tim
    Route::middleware('role:supervisor,manajer,general_manager')->group(function (): void {
        Route::patch('/rekap/absensi/{attendance}/verifikasi', [RecapController::class, 'verifyAttendance'])->name('admin.recaps.verify');

        Route::get('/admin/tugas', [AdminTaskController::class, 'index'])->name('admin.tasks.index');
        Route::post('/admin/tugas', [AdminTaskController::class, 'store'])->name('admin.tasks.store');
        Route::patch('/admin/tugas/{task}/toggle', [AdminTaskController::class, 'toggle'])->name('admin.tasks.toggle');
    });

    // Level 4-5 (Manajer, GM, HRD): Pembukaan kunci absensi staf (cuti > 7 hari / lewat 10:00)
    Route::middleware('role:manajer,general_manager,hrd')->group(function (): void {
        Route::post('/karyawan/{employee}/buka-absen', [RecapController::class, 'unlockAttendance'])->name('admin.recaps.unlock');

        Route::get('/admin/cuti', [AdminLeaveController::class, 'index'])->name('admin.leaves.index');
        Route::patch('/admin/cuti/{leave}/verifikasi', [AdminLeaveController::class, 'verify'])->name('admin.leaves.verify');
    });

    // Level 4-5 (Manajer & GM): Penugasan Lembur
    Route::middleware('role:manajer,general_manager')->group(function (): void {
        Route::get('/admin/lembur', [AdminOvertimeController::class, 'index'])->name('admin.overtimes.index');
        Route::post('/admin/lembur', [AdminOvertimeController::class, 'store'])->name('admin.overtimes.store');
        Route::delete('/admin/lembur/{overtime}', [AdminOvertimeController::class, 'destroy'])->name('admin.overtimes.destroy');
    });

    // HRD, Direksi & Owner: Rekrutmen, Profil, Ubah, Pemberhentian Staf, Libur Nasional & Audit Log
    Route::middleware('role:hrd,direksi,owner')->group(function (): void {
        Route::post('/karyawan', [EmployeeController::class, 'store'])->name('admin.employees.store');
        Route::put('/karyawan/{employee}', [EmployeeController::class, 'update'])->name('admin.employees.update');
        Route::delete('/karyawan/{employee}', [EmployeeController::class, 'destroy'])->name('admin.employees.destroy');

        Route::get('/hr/libur', [HolidayController::class, 'index'])->name('holidays.index');
        Route::post('/hr/libur', [HolidayController::class, 'store'])->name('holidays.store');
        Route::delete('/hr/libur/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

        Route::get('/log-aktivitas', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // Level 6-7 (Direksi & Owner): Struktur Divisi/Jabatan, Keputusan Cuti Akhir, Monitoring Tugas
    Route::middleware('role:direksi,owner')->group(function (): void {
        Route::get('/boss/jabatan', [DivisionPositionController::class, 'index'])->name('boss.positions.index');
        Route::post('/boss/divisi', [DivisionPositionController::class, 'storeDivision'])->name('boss.divisions.store');
        Route::post('/boss/jabatan', [DivisionPositionController::class, 'storePosition'])->name('boss.positions.store');
        Route::delete('/boss/jabatan/{position}', [DivisionPositionController::class, 'destroyPosition'])->name('boss.positions.destroy');

        Route::get('/boss/cuti', [LeaveApprovalController::class, 'index'])->name('boss.leaves.index');
        Route::patch('/boss/cuti/{leave}/keputusan', [LeaveApprovalController::class, 'decide'])->name('boss.leaves.decide');
        Route::get('/boss/tugas', [TaskMonitorController::class, 'index'])->name('boss.tasks.index');
    });
});
