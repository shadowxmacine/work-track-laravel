# Dokumentasi Lengkap Upgrade & Perubahan Bisnis Sistem Absensi Kerja (Laravel 13 + Tailwind CSS)

Dokumen ini merangkum seluruh perjalanan upgrade aplikasi **Absensi Kerja** dari **PHP Native** menjadi **Laravel 13**, **Blade Components**, **Tailwind CSS v4**, dan **Modular ES6 JavaScript**, lengkap dengan pembaruan alur bisnis (*Task -> Activity*, *Cuti Berjenjang*, *Manajemen Jabatan & Foto*), panduan penggunaan per role, serta penjelasan *logic* sistem.

---

## Daftar Isi

1. [Ringkasan Perjalanan Upgrade (Awal s.d. Selesai)](#1-ringkasan-perjalanan-upgrade-awal-sd-selesai)
2. [Prinsip Arsitektur Lazy Programmer Pro](#2-prinsip-arsitektur-lazy-programmer-pro)
3. [Struktur Folder Proyek](#3-struktur-folder-proyek)
4. [Daftar Fitur & Perubahan Alur Terbaru](#4-daftar-fitur--perubahan-alur-terbaru)
5. [Panduan Penggunaan Aplikasi per Role](#5-panduan-penggunaan-aplikasi-per-role)
6. [Penjelasan Logic & Alur Teknis Sistem](#6-penjelasan-logic--alur-teknis-sistem)
7. [Verifikasi & Pengujian](#7-verifikasi--pengujian)

---

## 1. Ringkasan Perjalanan Upgrade (Awal s.d. Selesai)

### Kondisi Awal (Legacy PHP Native)
- Menggunakan PHP prosedural dengan AdminLTE/Bootstrap 4, jQuery, Summernote CDN, serta query SQL mentah tanpa perlindungan CSRF dan tanpa pemisahan file CSS/JS/PHP.
- Tabel database lama bergantung pada `bulan`, `hari`, `tanggal` terpisah (`data_absen`), serta belum memiliki tabel penugasan kerja (`tasks`), pengajuan cuti (`leaves`), nama jabatan khusus (`job_title`), maupun foto profil (`avatar`).

### Tahapan Upgrade & Modernisasi
1. **Persiapan & Backup Legacy:** Menjaga riwayat `.git`, menyimpan backup SQL lama di `database/legacy/amal.sql`, serta membangun kerangka **Laravel 13 (`v13.44.1`)** pada PHP 8.3+ dengan Vite 7, Tailwind CSS v4 (`@tailwindcss/vite`), dan PhpSpreadsheet `^5.12`.
2. **Desain Schema Database Relasional (`absensi_laravel`):**
   - `users`: `name`, `username`, `email`, `password`, `role` (`super-admin`, `admin`, `karyawan`), `job_title`, `avatar`.
   - `attendances`: `user_id`, `work_date`, `clock_in`, `clock_in_status`, `clock_out`, `clock_out_status`, `note` (constraint unik `(user_id, work_date)`).
   - `tasks`: penugasan dari Manajer ke Karyawan (`user_id`, `assigned_by`, `title`, `description`, `priority`, `start_date`, `due_date`, `status`, `completed_at`).
   - `activities`: log progres harian yang terhubung ke `task_id`, dilengkapi `edit_reason`, `edited_at`, `completion_proof`, `proof_file`, dan `completed_at`.
   - `overtimes`: penugasan jam lembur dari Manajer (`user_id`, `assigned_by`, `overtime_date`, `started_at`, `ended_at`, `agenda`, `official_note`).
   - `leaves`: pengajuan cuti berjenjang (`user_id`, `leave_type`, `start_date`, `end_date`, `days_count`, `reason`, `attachment`, `status`, `verified_by`, `admin_note`, `approved_by`, `boss_note`).
3. **Pemisahan File Ketat (1 File = 1 Bahasa):**
   - CSS murni di `resources/css/` (`theme.css`, `ui.css`, `shell.css`).
   - JavaScript ES6 murni di `resources/js/` dan `resources/js/modules/`.
   - HTML Blade murni di `resources/views/` (nol `<style>`, `<script>`, `style=`, atau `onclick=`).
4. **Seeder & Reset Akun Bersih:** `UserSeeder` mengisi 3 akun bersih per role (`superadmin`, `admin`, `karyawan`) dan `DemoSeeder` menambahkan sampel tugas, cuti, lembur, dan absensi hari sebelumnya.

---

## 2. Prinsip Arsitektur Lazy Programmer Pro

Fondasi aplikasi dirancang agar kode controller dan tampilan tetap pendek, bersih, dan reusable:
- **Enums Terpusat (`app/Enums/`):** `UserRole`, `AttendanceStatus`, `ActivityStatus`, `TaskPriority`, `LeaveStatus`, `LeaveType` menyimpan label, warna badge, dan daftar opsi dropdown.
- **Trait `BelongsToEmployee`:** Memberikan relasi `user()`, scope `forUser()`, dan scope `forMonth()` sekaligus ke 5 model (`Attendance`, `Task`, `Activity`, `Overtime`, `Leave`).
- **Services Layer (`app/Services/`):** Logika bisnis utama dipusatkan di `AttendanceService`, `TaskService`, `ActivityService`, `LeaveService`, `RecapService`, dan `ExcelExportService`.
- **FormRequests (`app/Http/Requests/`):** Seluruh aturan validasi & otorisasi request terisolasi dari controller.
- **Komponen Blade & Universal JS Modal:**
  - `<x-form.field />` menangani semua tipe input (`text`, `email`, `password`, `date`, `time`, `textarea`, `select`, `file`) beserta error-nya.
  - `<x-ui.modal />` + `resources/js/modules/modal.js` menangani form tambah/ubah/verifikasi/selesai secara dinamis lewat `data-modal-*` tanpa menduplikasi modal per baris tabel.

---

## 3. Struktur Folder Proyek

```text
app/
├── Enums/                       # ActivityStatus, AttendanceStatus, LeaveStatus, LeaveType, TaskPriority, UserRole
├── Http/
│   ├── Controllers/
│   │   ├── Admin/               # EmployeeController, LeaveController, OvertimeController, RecapController, TaskController
│   │   ├── Auth/                # AuthenticatedSessionController
│   │   ├── Boss/                # LeaveApprovalController, TaskMonitorController
│   │   ├── ActivityController.php
│   │   ├── AttendanceController.php
│   │   ├── DashboardController.php
│   │   ├── ExportController.php
│   │   ├── LeaveController.php
│   │   └── TaskController.php
│   ├── Middleware/EnsureUserHasRole.php
│   └── Requests/                # Activity, Attendance, Auth, Employee, Leave, Overtime, Task
├── Models/                      # Activity, Attendance, Leave, Overtime, Task, User
├── Services/                    # ActivityService, AttendanceService, ExcelExportService, LeaveService, RecapService, TaskService
└── Traits/BelongsToEmployee.php

resources/
├── css/                         # app.css, base/theme.css, components/ui.css, layout/shell.css
├── js/                          # app.js + modules/{clock,confirm,filter,modal,sidebar,toast}.js
└── views/                       # Komponen reusable & halaman per modul (activity, admin, attendance, auth, boss, dashboard, leaves, overtime, tasks)
```

---

## 4. Daftar Fitur & Perubahan Alur Terbaru

### Perubahan Khusus Karyawan (`karyawan`)
1. **Penghapusan Input & Rekap Lembur Karyawan:** Karyawan tidak lagi memiliki menu input lembur maupun rekap lembur; penugasan lembur dibuat oleh Admin/Manajer, dan karyawan cukup melihat jadwal lembur yang diberikan (jika ada) secara *read-only* pada Dashboard.
2. **Penggantian ke Menu Pengajuan Cuti (`/cuti`):** Karyawan dapat mengajukan cuti dengan pilihan jenis cuti, rentang tanggal, alasan, dan lampiran pendukung, serta melacak status secara real-time.
3. **Halaman Tugas dari Manajer (`/tugas`):** Karyawan melihat seluruh tugas dari Admin/Project Manajer, lengkap dengan prioritas, deadline, daftar progres yang telah dicatat, dan tombol **"Catat Progres Hari Ini"**.
4. **Input Aktivitas Terhubung Tugas & Tanpa Pilih Status (`/aktivitas`):**
   - Form input aktivitas mewajibkan memilih **Tugas Terkait** dari Manajer.
   - Tidak ada dropdown status: setiap progres baru langsung berstatus **`Dalam Proses`**.
   - Karyawan mengisikan apa saja pekerjaan yang sudah dikerjakan pada hari tersebut.
5. **Rekap Aktivitas Tanpa Hapus (`/aktivitas/rekap`):**
   - Tidak ada tombol hapus.
   - Tombol **Edit** mewajibkan karyawan mengisi **Alasan Perubahan** yang jelas sebelum menyimpan perubahan aktivitas/detail.
   - Tombol aksi berlabel jelas **"Selesai"** membuka modal yang mewajibkan karyawan mengisi **Bukti Penyelesaian** (teks wajib + file/foto bukti opsional), serta opsi langsung menandai tugas terkait sebagai selesai.
6. **Card Dashboard Karyawan:** Label card diubah menjadi **"Total Jam Kerja Pada Hari Ini"** yang menampilkan total jam kerja pada hari tersebut (dan menghitung durasi berjalan otomatis bila sudah masuk namun belum absen keluar).

### Perubahan Khusus Admin / Project Manajer (`admin`)
1. **Dashboard Absensi Harian Langsung Aksi:** Tabel absensi pada Dashboard Admin kini menampilkan **absensi per hari ini saja** lengkap dengan tombol aksi langsung **Setujui** dan **Tolak**.
2. **Halaman Beri & Pantau Tugas (`/admin/tugas`):** Admin dapat memberikan tugas baru kepada karyawan tertentu dan memantau progres harian beserta bukti penyelesaian tiap tugas.
3. **Halaman Beri Jam Lembur (`/admin/lembur`):** Admin dapat menugaskan jam lembur kepada karyawan bila diperlukan.
4. **Halaman Verifikasi Cuti (`/admin/cuti`):** Admin memeriksa validitas pengajuan cuti karyawan. Jika dinyatakan **Valid**, pengajuan otomatis diteruskan ke Super Admin (Boss); jika tidak valid, ditolak dengan catatan alasan.

### Perubahan Khusus Super Admin / Boss (`super-admin`)
1. **Peran Monitoring Eksekutif (Read-Only Oversight):** Pada Dashboard Boss (`/dashboard`), Pantau Tugas (`/boss/tugas`), dan Rekap Karyawan (`/rekap`), Boss hanya mengecek dan memantau data serta mengunduh laporan Excel tanpa mencampuri eksekusi operasional harian Manajer.
2. **Cek & Keputusan Akhir Izin Cuti (`/boss/cuti`):** Boss mengecek seluruh pengajuan cuti dan menentukan izin akhir (**Izinkan** atau **Tolak**) atas pengajuan yang telah divalidasi Admin.
3. **Kelola Akun, Foto Profil & Nama Jabatan (`/karyawan`):** Boss dapat memberikan **foto profil (`avatar`)** serta menuliskan **nama jabatan spesifik** (`job_title`) untuk masing-masing akun karyawan maupun admin (contoh: *Project Manajer*, *Manajer Accounting*, *Fullstack Developer*).

---

## 5. Panduan Penggunaan Aplikasi per Role

> **Akun Login Default (Password semua akun: `password`):**
> - **Boss (Super Admin):** `superadmin`
> - **Admin (Project Manajer):** `admin`
> - **Karyawan:** `karyawan`

### A. Cara Penggunaan — Karyawan
1. Login dengan username `karyawan` → masuk ke **Absen Harian** (`/absen`).
2. Klik **Absen Masuk** saat mulai bekerja. Card **Total Jam Kerja Pada Hari Ini** di Dashboard akan menghitung durasi hari tersebut.
3. Buka menu **Tugas Manajer** (`/tugas`) untuk melihat tugas yang diberikan, lalu klik **Catat Progres Hari Ini** (atau buka **Input Aktivitas**) untuk melaporkan apa saja yang dikerjakan hari ini (otomatis berstatus `Dalam Proses`).
4. Buka **Rekap Aktivitas** (`/aktivitas/rekap`):
   - Klik **Edit** bila ingin mengubah judul/detail aktivitas dan tuliskan **Alasan Perubahan**.
   - Klik **Selesai** bila pekerjaan rampung dan lampirkan **Bukti Penyelesaian** (teks & file opsional).
5. Saat pulang, kembali ke **Absen Harian**, klik **Absen Keluar** dan isi catatan progres harian.
6. Bila perlu cuti, buka menu **Ajukan Cuti** (`/cuti`), isi formulir cuti, lalu pantau status hingga disetujui Boss.

### B. Cara Penggunaan — Admin (Project Manajer / Manajer)
1. Login dengan username `admin` → di **Dashboard Manajer** langsung terlihat tabel **Absensi Karyawan Hari Ini**; klik **Setujui** atau **Tolak** pada baris karyawan.
2. Buka **Beri Tugas** (`/admin/tugas`) → klik **Beri Tugas Baru**, pilih karyawan, isi instruksi, prioritas, dan deadline, serta pantau progres & bukti karyawan di halaman yang sama.
3. Buka **Beri Lembur** (`/admin/lembur`) bila ada karyawan yang perlu ditugaskan lembur.
4. Buka **Verifikasi Cuti** (`/admin/cuti`) → periksa lampiran & alasan cuti karyawan, lalu pilih **Valid (Teruskan)** agar masuk ke daftar persetujuan Boss, atau **Tolak** dengan alasan.

### C. Cara Penggunaan — Super Admin (Boss)
1. Login dengan username `superadmin` → lihat ringkasan perusahaan hari ini di **Dashboard Executive**.
2. Buka **Persetujuan Cuti** (`/boss/cuti`) untuk mengecek siapa saja yang izin cuti dan klik **Izinkan** atau **Tolak** untuk pengajuan yang sudah divalidasi Admin.
3. Buka **Pantau Tugas** (`/boss/tugas`) atau **Rekap Karyawan** (`/rekap`) untuk mengecek progres pekerjaan, kehadiran, lembur, serta mengunduh file Excel `.xlsx`.
4. Buka **Akun & Jabatan** (`/karyawan`) untuk menambah/mengubah akun karyawan maupun admin, mengunggah **Foto Profil**, dan menentukan **Nama Jabatan** masing-masing.

---

## 6. Penjelasan Logic & Alur Teknis Sistem

### Diagram Alur Tugas, Aktivitas, dan Cuti

```mermaid
flowchart TD
    subgraph Alur Tugas & Aktivitas
        M[Admin / PM Beri Tugas] --> T[(tasks: status Proses)]
        T --> K1[Karyawan Catat Progres Harian]
        K1 --> A[(activities: task_id, status Proses)]
        A -->|Perlu Revisi| E[Edit Wajib Isi Alasan]
        A -->|Rampung| S[Klik Selesai Wajib Isi Bukti + File]
        S --> T2[(activities & tasks: status Complete)]
    end

    subgraph Alur Cuti Berjenjang
        C1[Karyawan Ajukan Cuti] --> L1[(leaves: pending_admin)]
        L1 --> V[Admin Cek Validitas]
        V -->|Tidak Valid| L2[(leaves: rejected_admin)]
        V -->|Valid| L3[(leaves: pending_boss)]
        L3 --> B[Boss Cek & Putuskan]
        B -->|Izinkan| L4[(leaves: approved)]
        B -->|Tolak| L5[(leaves: rejected_boss)]
    end
```

### Detail Logic Inti
1. **Logic Role & Pemisahan Hak Eksekusi (`EnsureUserHasRole`):**
   - Route dipisahkan ke `role:karyawan`, `role:admin`, `role:super-admin`, dan `role:super-admin,admin`.
   - Boss (`super-admin`) hanya memiliki akses monitoring pada tugas/rekap serta otoritas penuh pada persetujuan cuti final dan manajemen akun/foto/jabatan, sedangkan eksekusi harian (absen, tugas, lembur, cek awal cuti) ditangani oleh `admin`.
2. **Logic Jam Kerja Hari Ini (`RecapService::todayWorkDurationLabel`):**
   - Jika belum absen masuk: mengembalikan `0 jam 0 menit`.
   - Jika sudah absen masuk dan belum absen keluar: menghitung selisih menit dari `clock_in` hingga `now()` dengan label `(Berjalan)`.
   - Jika sudah absen keluar: menampilkan durasi final dari `Attendance::duration_label`.
3. **Logic Aktivitas Terhubung Tugas (`ActivityService`):**
   - `createProgress()` memverifikasi kepemilikan `Task` (`$task->user_id === $employee->id`) dan memaksa `status = ActivityStatus::Process`.
   - `editWithReason()` mewajibkan `edit_reason` minimal 5 karakter dan menyimpan `edited_at = now()`.
   - `markCompleted()` memvalidasi aktivitas belum selesai, menyimpan `completion_proof` & opsional upload file ke disk `public/proofs/`, serta menutup `Task` terkait menjadi `Complete` jika opsi `complete_task` dicentang.
4. **Logic Cuti 2 Tahap (`LeaveService`):**
   - `submit()` menghitung `days_count` inklusif (`diffInDays + 1`), menyimpan lampiran di `public/leaves/`, dan menyetel `pending_admin`.
   - `verifyByAdmin()` hanya memproses `pending_admin` → `pending_boss` atau `rejected_admin`.
   - `decideByBoss()` menolak jika belum berstatus `pending_boss`, memastikan seluruh cuti wajib melewati validasi Admin terlebih dahulu sebelum diputuskan Boss.
5. **Logic Upload Foto & Jabatan (`Admin/EmployeeController`):**
   - Saat Boss menyimpan/memperbarui akun dengan `avatar`, foto lama dihapus otomatis dari `Storage::disk('public')` lalu foto baru disimpan di `avatars/`. `User::display_job` menampilkan `job_title` kustom (atau fallback ke label role jika kosong).

---

## 7. Verifikasi & Pengujian

Seluruh fitur baru dan perubahan alur diuji otomatis menggunakan PHPUnit & Laravel Pint:
- `php artisan storage:link` — menghubungkan `public/storage` ke `storage/app/public`.
- `php artisan migrate:fresh --seed` — memastikan skema tabel baru & seeder berjalan bersih di MySQL `absensi_laravel`.
- `npm run build` — membangun bundel CSS Tailwind v4 & JS produksi tanpa error.
- `php artisan test` — memverifikasi seluruh skenario Auth, Absensi, Tugas & Aktivitas, Cuti Berjenjang, Lembur Admin, Manajemen Foto/Jabatan, Otorisasi Boss/Admin/Karyawan, Ekspor Excel, serta rendering seluruh view Blade.
- `./vendor/bin/pint --test` — memastikan format kode PHP bersih sesuai standar Laravel.
