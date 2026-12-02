<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Overtime;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LegacyAmalSeeder extends Seeder
{
    public function run(): void
    {
        $legacyUsers = [
            ['id' => 1, 'name' => 'Daffa Apta Pratama', 'username' => 'daffa', 'email' => 'daffaaptapratama@gmail.com', 'password' => '$2y$10$iU4cCOAfv6Rg/QubpthPEum17.9hmPeIKUPUFLi7WttGb6pu9GFI.', 'role' => UserRole::Director->value],
            ['id' => 2, 'name' => 'Operator Barang', 'username' => 'opmbarang', 'email' => 'opmbarang@gmail.com', 'password' => '$2y$10$9p4vVp70RZb1K2tT/Xy6N.9J0VZ7j83dHzX3udo4SCe1UKoF9ALoW', 'role' => UserRole::Manager->value],
            ['id' => 3, 'name' => 'Operator Mahasiswa', 'username' => 'karyawan', 'email' => 'opmahasiswa@gmail.com', 'password' => '$2y$10$tuxOq2cB86bpg8aBe/iSR.TQgccfu943g0a0x7U7FjK7l48IrquB2', 'role' => UserRole::Employee->value],
            ['id' => 10, 'name' => 'anjas', 'username' => 'anjas', 'email' => 'anja@gmail.com', 'password' => '$2y$10$Sj66YgEMYTwDtFMQFtmcjer1eROBuyVgujIileMhEaKyO9wOlZubm', 'role' => UserRole::Employee->value],
            ['id' => 12, 'name' => 'galang', 'username' => 'galang', 'email' => 'galang@gmail.com', 'password' => '$2y$10$aT6L1qETkz3oI4y/swRl1e76ZQseE08brytVG5DCpJ7igk7nMe/yS', 'role' => UserRole::Employee->value],
            ['id' => 13, 'name' => 'Maul', 'username' => 'maul', 'email' => 'maul@gmail.com', 'password' => '$2y$10$5/ihV7KYB6dWG30dnoIV4u8zj5G0i2L36A6eQRe8H5B2x2InvUmg.', 'role' => UserRole::Employee->value],
            ['id' => 16, 'name' => 'dapa', 'username' => 'dapa', 'email' => 'dapa@gmail.com', 'password' => '$2y$10$eN2uLP/ej8sherE.ANnzve3tFWUY1kz0EewF.opNlpA23WWU05nt.', 'role' => UserRole::Employee->value],
            ['id' => 25, 'name' => 'karyawan edan', 'username' => 'edan', 'email' => 'edankeun@gmail.com', 'password' => '$2y$10$8M95tahFYL3K3AuOUeUzp.k899GRKn5BiRQKzg7isIcjRwLwc7F22', 'role' => UserRole::Employee->value],
            ['id' => 26, 'name' => 'user', 'username' => 'user', 'email' => 'user@gmail.com', 'password' => '$2y$10$GrN9LBPbuZSo28po.rO.nuSiqemQC3O9aDmJ/q7xWk9VFqc68AfYS', 'role' => UserRole::Employee->value],
            ['id' => 27, 'name' => 'userbaru', 'username' => 'userbaru', 'email' => 'userbaru@gmail.com', 'password' => '$2y$10$8Hd2HcaWZ5fxUDTM4a91ZO1Cap/QTy5T6IGk6LOr0xi5TlB/mlNeq', 'role' => UserRole::Employee->value],
            ['id' => 28, 'name' => 'karyawan', 'username' => 'barulagi', 'email' => 'baru@gmail.com', 'password' => '$2y$10$mFGn7fYCM087G0ssO7YRfevpspN/6a2RMsyjrWOfinQ6GxvZMcfBO', 'role' => UserRole::Employee->value],
            ['id' => 29, 'name' => 'useredan', 'username' => 'useredan', 'email' => 'useredan@gmail.com', 'password' => '$2y$10$OhN7ntCbFx1F0FZf.pZhC.kKanz.f2gRGyaQ1jcmbOL3z9BLcvLX2', 'role' => UserRole::Employee->value],
        ];

        $now = now();

        foreach ($legacyUsers as $user) {
            DB::table('users')->updateOrInsert(
                ['id' => $user['id']],
                array_merge($user, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $legacyAttendances = [
            ['user_id' => 10, 'work_date' => '2023-09-20', 'clock_in' => '09:28:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '09:32:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 3, 'work_date' => '2023-09-20', 'clock_in' => '09:28:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '09:30:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 12, 'work_date' => '2023-09-20', 'clock_in' => '14:12:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '14:12:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 13, 'work_date' => '2023-09-20', 'clock_in' => '14:44:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '14:44:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 16, 'work_date' => '2023-09-20', 'clock_in' => '14:52:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '14:52:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 3, 'work_date' => '2023-09-21', 'clock_in' => '11:08:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '11:08:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 25, 'work_date' => '2023-09-21', 'clock_in' => '11:28:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '11:29:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 12, 'work_date' => '2023-09-21', 'clock_in' => '11:31:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '11:31:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 26, 'work_date' => '2023-09-21', 'clock_in' => '13:57:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '13:57:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 27, 'work_date' => '2023-09-21', 'clock_in' => '15:17:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '15:57:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 28, 'work_date' => '2023-09-21', 'clock_in' => '16:52:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '16:53:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 29, 'work_date' => '2023-09-21', 'clock_in' => '16:56:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '16:56:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 12, 'work_date' => '2023-09-22', 'clock_in' => '10:01:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '11:15:00', 'clock_out_status' => 'Menunggu', 'note' => null],
            ['user_id' => 12, 'work_date' => '2023-09-23', 'clock_in' => '23:33:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '23:00:00', 'clock_out_status' => 'Disetujui', 'note' => 'anjas'],
            ['user_id' => 12, 'work_date' => '2023-09-26', 'clock_in' => '09:49:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '10:13:00', 'clock_out_status' => 'Menunggu', 'note' => 'dsadsadasdsadsadsdsa'],
            ['user_id' => 29, 'work_date' => '2023-09-26', 'clock_in' => '15:23:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '15:24:00', 'clock_out_status' => 'Menunggu', 'note' => 'dsadasdasasddsa'],
            ['user_id' => 12, 'work_date' => '2023-10-27', 'clock_in' => '08:25:00', 'clock_in_status' => 'Menunggu', 'clock_out' => '08:25:00', 'clock_out_status' => 'Menunggu', 'note' => null],
        ];

        foreach ($legacyAttendances as $row) {
            Attendance::updateOrCreate(
                ['user_id' => $row['user_id'], 'work_date' => $row['work_date']],
                $row
            );
        }

        if (Overtime::count() === 0) {
            Overtime::insert([
                ['user_id' => 12, 'overtime_date' => '2023-09-15', 'started_at' => '11:22:00', 'ended_at' => '11:22:00', 'agenda' => 'dsadsadasdas', 'official_note' => 'dsadasdasdas', 'created_at' => $now, 'updated_at' => $now],
                ['user_id' => 12, 'overtime_date' => '2023-11-09', 'started_at' => '11:22:00', 'ended_at' => '12:33:00', 'agenda' => 'sdsadas', 'official_note' => 'dsadas', 'created_at' => $now, 'updated_at' => $now],
                ['user_id' => 12, 'overtime_date' => '2023-09-26', 'started_at' => '01:11:00', 'ended_at' => '18:00:00', 'agenda' => 'ciah', 'official_note' => 'galang ganteng', 'created_at' => $now, 'updated_at' => $now],
                ['user_id' => 12, 'overtime_date' => '2023-09-26', 'started_at' => '08:00:00', 'ended_at' => '18:00:00', 'agenda' => 'cuah', 'official_note' => 'dsadas', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (Activity::count() === 0) {
            Activity::insert([
                ['user_id' => 12, 'logged_date' => '2023-09-26', 'title' => 'asik, iyah, cuaks', 'start_date' => '2023-09-26', 'end_date' => '2023-09-30', 'status' => 'Proses', 'detail' => 'sadasdsadasdasdasdasdas', 'created_at' => $now, 'updated_at' => $now],
                ['user_id' => 12, 'logged_date' => '2023-09-27', 'title' => 'makan, minum', 'start_date' => '2023-09-27', 'end_date' => '2023-10-26', 'status' => 'Proses', 'detail' => 'dsadsadasasddasasd', 'created_at' => $now, 'updated_at' => $now],
                ['user_id' => 12, 'logged_date' => '2023-09-26', 'title' => 'dsadsadas', 'start_date' => '2023-09-28', 'end_date' => '2023-10-31', 'status' => 'Proses', 'detail' => 'dsadsasdsa', 'created_at' => $now, 'updated_at' => $now],
                ['user_id' => 12, 'logged_date' => '2023-09-26', 'title' => 'ini baru nih', 'start_date' => '2023-09-29', 'end_date' => '2023-11-28', 'status' => 'Proses', 'detail' => 'dsadasd', 'created_at' => $now, 'updated_at' => $now],
                ['user_id' => 12, 'logged_date' => '2023-09-26', 'title' => 'Lampiran Aktivitas (Migrasi Legacy)', 'start_date' => '2023-09-30', 'end_date' => '2023-10-25', 'status' => 'Proses', 'detail' => 'dsadasdsa', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // Ensure MySQL AUTO_INCREMENT advances past id 29 cleanly
        User::query()->max('id');
    }
}
