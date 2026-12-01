<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Admin\OvertimeController as AdminOvertimeController;
use App\Http\Controllers\Admin\RecapController;
use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Boss\LeaveApprovalController;
use App\Http\Controllers\Boss\TaskMonitorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\LeaveController;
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

    Route::prefix('exports/{employee}')->name('exports.')->group(function (): void {
        Route::get('/attendance', [ExportController::class, 'attendance'])->name('attendance');
        Route::get('/overtime', [ExportController::class, 'overtime'])->name('overtime');
        Route::get('/activity', [ExportController::class, 'activity'])->name('activity');
    });

    Route::middleware('role:karyawan')->group(function (): void {
        Route::get('/absen', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/absen/masuk', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
        Route::post('/absen/keluar', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
        Route::get('/presensi', [AttendanceController::class, 'history'])->name('attendance.history');
        Route::patch('/presensi/{attendance}/keterangan', [AttendanceController::class, 'updateNote'])->name('attendance.update-note');

        Route::get('/tugas', [TaskController::class, 'index'])->name('tasks.index');

        Route::get('/aktivitas', [ActivityController::class, 'create'])->name('activity.create');
        Route::post('/aktivitas', [ActivityController::class, 'store'])->name('activity.store');
        Route::get('/aktivitas/rekap', [ActivityController::class, 'index'])->name('activity.index');
        Route::patch('/aktivitas/{activity}', [ActivityController::class, 'update'])->name('activity.update');
        Route::patch('/aktivitas/{activity}/selesai', [ActivityController::class, 'complete'])->name('activity.complete');

        Route::get('/cuti', [LeaveController::class, 'index'])->name('leaves.index');
        Route::post('/cuti', [LeaveController::class, 'store'])->name('leaves.store');
    });

    Route::middleware('role:super-admin,admin')->group(function (): void {
        Route::get('/karyawan', [EmployeeController::class, 'index'])->name('admin.employees.index');
        Route::get('/rekap', [RecapController::class, 'index'])->name('admin.recaps.index');
        Route::get('/rekap/{employee}/absensi', [RecapController::class, 'attendance'])->name('admin.recaps.attendance');
        Route::get('/rekap/{employee}/lembur', [RecapController::class, 'overtime'])->name('admin.recaps.overtime');
        Route::get('/rekap/{employee}/aktivitas', [RecapController::class, 'activity'])->name('admin.recaps.activity');
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::patch('/rekap/absensi/{attendance}/verifikasi', [RecapController::class, 'verifyAttendance'])->name('admin.recaps.verify');

        Route::get('/admin/tugas', [AdminTaskController::class, 'index'])->name('admin.tasks.index');
        Route::post('/admin/tugas', [AdminTaskController::class, 'store'])->name('admin.tasks.store');
        Route::patch('/admin/tugas/{task}/toggle', [AdminTaskController::class, 'toggle'])->name('admin.tasks.toggle');

        Route::get('/admin/lembur', [AdminOvertimeController::class, 'index'])->name('admin.overtimes.index');
        Route::post('/admin/lembur', [AdminOvertimeController::class, 'store'])->name('admin.overtimes.store');
        Route::delete('/admin/lembur/{overtime}', [AdminOvertimeController::class, 'destroy'])->name('admin.overtimes.destroy');

        Route::get('/admin/cuti', [AdminLeaveController::class, 'index'])->name('admin.leaves.index');
        Route::patch('/admin/cuti/{leave}/verifikasi', [AdminLeaveController::class, 'verify'])->name('admin.leaves.verify');
    });

    Route::middleware('role:super-admin')->group(function (): void {
        Route::post('/karyawan', [EmployeeController::class, 'store'])->name('admin.employees.store');
        Route::put('/karyawan/{employee}', [EmployeeController::class, 'update'])->name('admin.employees.update');
        Route::delete('/karyawan/{employee}', [EmployeeController::class, 'destroy'])->name('admin.employees.destroy');

        Route::get('/boss/cuti', [LeaveApprovalController::class, 'index'])->name('boss.leaves.index');
        Route::patch('/boss/cuti/{leave}/keputusan', [LeaveApprovalController::class, 'decide'])->name('boss.leaves.decide');
        Route::get('/boss/tugas', [TaskMonitorController::class, 'index'])->name('boss.tasks.index');
    });
});
