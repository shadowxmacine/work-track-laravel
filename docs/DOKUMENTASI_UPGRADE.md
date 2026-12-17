# Dokumentasi Teknis & Panduan Upgrade Sistem Absensi Kerja (HRIS 7 Level Perusahaan)

Dokumen ini merupakan referensi teknis lengkap aplikasi **Absensi Kerja** pasca perombakan arsitektur **HRIS Clean Neutral SaaS** menggunakan **Laravel 13**, **Blade Components**, **Tailwind CSS v4** (Dark & Light Mode + bundled `@fontsource/plus-jakarta-sans` & `@fontsource/inter`), **Modular ES6 JavaScript**, **PhpSpreadsheet**, dan **MySQL / SQLite**.

---

## Daftar Isi

1. [Pemetaan 7 Level, 8 Role & 10 Scope Divisi](#1-pemetaan-7-level-8-role--10-scope-divisi)
2. [Pemisahan File, UI Clean Neutral SaaS & Arsitektur Teknis](#2-pemisahan-file-ui-clean-neutral-saas--arsitektur-teknis)
3. [Fitur, Alur & Aturan Bisnis per Modul](#3-fitur-alur--aturan-bisnis-per-modul)
4. [Skema Database & Migrasi Terbaru](#4-skema-database--migrasi-terbaru)
5. [Panduan Penggunaan & 14 Akun Demo](#5-panduan-penggunaan--14-akun-demo)
6. [Penjelasan Logic & Validasi Kritis](#6-penjelasan-logic--validasi-kritis)
7. [Verifikasi & Pengujian](#7-verifikasi--pengujian)

---

## 1. Pemetaan 7 Level, 8 Role & 10 Scope Divisi

### 7 Jenjang Karir (`App\Enums\CareerLevel`) & 8 Role (`App\Enums\UserRole`)

| Level | Enum Role | Label Sistem | Cakupan Wewenang |
| :---: | :--- | :--- | :--- |
| **1** | `magang` | **Magang / PKL** | Absen (`07:00–10:00` WIB), tugas aktif, progres harian, bukti penyelesaian, cuti berjenjang, profil mandiri. |
| **2** | `karyawan` | **Karyawan / Pelaksana** | Sama dengan Level 1; anggota divisi **Pemasaran & Klien** berwenang menginput kesepakatan **Brief Klien** awal. |
| **3** | `supervisor` | **Supervisor / Team Lead** | Mengelola & membagi tugas Level 1–2 di divisinya, memecah sub-tugas Brief Klien ke staf pelaksana, verifikasi absen, pantau notif `Alpha`. |
| **4** | `manajer` | **Manajer Divisi** | Mengelola penuh **1 divisinya**: beri tugas (L1–3), beri lembur, delegasi Brief Klien ke Supervisor, verifikasi absen & awal cuti, **Buka Akses Absen**. |
| **5** | `general_manager` | **General Manager / VP** | Pemimpin **lintas divisi** (L1–4), berdiskusi & mengarahkan Brief Klien dari Pemasaran ke Manajer Divisi, verifikasi cuti, buka kunci absen. |
| **5** | `hrd` | **HRD (Human Resources)** | Sejajar GM: **rekrut staf, isi profil kepegawaian (NIP, kontrak, kuota cuti, gender), mutasi, pecat staf Level 1–4**, kelola hari libur, audit log, verifikasi cuti, & buka kunci absen. |
| **6** | `direksi` | **Direksi (C-Level)** | Pengawasan perusahaan, kelola bidang & jabatan, kelola akun L1–5, keputusan akhir cuti staf, hari libur & audit log. Absensi tidak terkunci aturan staf; cutinya berupa **Izin / Pemberitahuan ke Owner**. |
| **7** | `owner` | **Owner / Komisaris** | Pengawasan tertinggi lintas perusahaan, persetujuan akhir cuti & pemberitahuan cuti Direksi, hak penuh akun L1–7 & Card Bidang Jabatan. **Tidak ada menu absen & cuti**. |

### 10 Divisi & Scope Role (`Division::SCOPES` di `DivisionPositionSeeder`)

- **`operational` (Hanya Role Level 1–4):**
  1. `Engineering & Software Development`
  2. `Data & Intelligence`
  3. `Cybersecurity & Infrastructure`
  4. `Product, Design & Quality`
  5. `IT Support & Sistem Internal`
  6. `Pemasaran & Klien`
  7. `Accounting & Keuangan`
- **`management_hr` (Role Level 1–5):**
  8. `HR & Operasional` (menampung `General Manager`, `HRD`, dan staf HR/Operasional)
- **`direksi` (Khusus Level 6):**
  9. `Direksi & Kepemimpinan (C-Level)`
- **`owner` (Khusus Level 7):**
  10. `Dewan Komisaris & Pemilik`

> Validasi `StoreJobPositionRequest` dan JS `initDivisionRoleGuard` mencegah jabatan Level 6/7 atau Level 5 dimasukkan ke divisi operasional agar struktur organisasi tetap rapi sesuai bidangnya.

---

## 2. Pemisahan File, UI Clean Neutral SaaS & Arsitektur Teknis

Seluruh frontend menerapkan standar **1 file = 1 tanggung jawab/bahasa** (Blade bersih tanpa `<script>`, `<style>`, `onclick=`, atau `style=` inline).

- **CSS Modular (`resources/css/`):**
  - `app.css`: Entry point Tailwind CSS v4 (`@custom-variant dark`) serta font lokal **Plus Jakarta Sans** (display/heading) dan **Inter** (body/UI tabular).
  - `base/theme.css`: Token warna netral (`#f8fafc` mode terang & `#0b0f19` mode gelap), animasi ringan `.page-enter`.
  - `layout/shell.css`: `.app-sidebar` (`lg:sticky lg:top-0 lg:h-screen shrink-0` + `.is-collapsed`), `.app-topbar` sticky, `.mobile-bottom-nav`.
  - `components/ui.css`: `.card`, `.stat-card-tile`, `.btn-soft-*`, `.drawer-overlay`/`.drawer-panel`, `.kanban-board`/`.kanban-col`/`.kanban-card`, `.cal-grid`/`.cal-day`, `.cmd-overlay`, `.division-card`/`.role-subcard`, `.dropdown-menu`.
- **JavaScript ES6 Modular (`resources/js/modules/`):**
  - `theme.js`: Toggle **Dark / Light Mode** persisten (`localStorage`).
  - `sidebar.js`: Drawer mobile & **collapse sidebar** persisten di desktop.
  - `command-palette.js`: Pencarian menu cepat melalui tombol topbar atau **`Ctrl+K` / `Cmd+K`**.
  - `drawer.js`: Slide-over panel detail untuk **Brief Klien**, **Tugas Atasan**, **Monitoring Tugas**, dan **Detail Cuti**.
  - `dropdown.js`: Dropdown lonceng notifikasi pada topbar.
  - `geolocation.js`: Pengambilan koordinat GPS opsional (`latitude`, `longitude`, `location_label`) saat Absen Masuk.
  - `leave-form.js`: Kotak dropdown dinamis `Cuti Tahunan` & `Cuti Khusus` beserta peringatan otomatis bila durasi melewati batas 7 hari.
  - `position-filter.js`: Cascade filter `Role -> Divisi -> Jabatan` & guard role sesuai `scope` divisi.
  - `file-preview.js`, `modal.js`, `empty-guide.js`, `filter.js`, `clock.js`, `confirm.js`, `toast.js`, `tooltip.js`.
- **Komponen UI Reusable (`resources/views/components/ui/`):**
  - `attendance-chart.blade.php` (SVG Donut ketepatan + grafik batang tren 7 hari), `whos-out.blade.php` (anggota yang sedang cuti hari ini), `team-calendar.blade.php` (grid kalender cuti & hari libur bulanan), `drawer.blade.php`, `pagination.blade.php`, `file-button.blade.php`, `leave-stepper.blade.php`, `empty-state.blade.php`.

---

## 3. Fitur, Alur & Aturan Bisnis per Modul

### A. Absensi Berbasis Jendela Waktu (`AttendanceService`)
- **Jendela Aktif Staf (Level 1–5):**
  - `< 07:00 WIB` : Terkunci (belum dibuka).
  - `07:00:00 – 08:30:00 WIB` : Status **`Tepat Waktu`**.
  - `08:30:01 – 09:00:00 WIB` : Status **`Hadir`**.
  - `09:00:01 – 10:00:00 WIB` : Status **`Terlambat`**.
  - `> 10:00:00 WIB` : Tombol absen masuk ditutup & otomatis tercatat **`Alpha`** (`Attendance::clock_in = null`, `punctuality_status = Alpha`).
- **Mode Kerja & Lokasi:** Memilih **`WFO`**, **`WFH`**, atau **`Dinas Luar`** (`App\Enums\WorkMode`), IP otomatis, label lokasi, & GPS opsional.
- **Notifikasi Alpha & Buka Kunci:** Lewat 10:00 WIB, atasan (Supervisor/Manajer/GM/HRD) melihat peringatan Alpha di Topbar, Dashboard `#alpha-alerts`, dan Rekap Tim. Manajer/GM/HRD dapat membuka kunci absen via **Buka Akses Absen** (`POST /karyawan/{employee}/buka-absen`), yang langsung mengirim notifikasi in-app dan menulis Audit Log.
- **Pengecualian Pimpinan Tinggi:** `Owner` tidak memiliki absen (`403`); `Direksi` bebas absen tanpa batasan jam/penguncian staf.

### B. Cuti Dinamis, Kuota Tahunan & Libur Nasional (`LeaveService` & `HolidayService`)
- **3 Jenis Utama (`LeaveType`):**
  1. **`Cuti Tahunan`**: Sub-dropdown berisi *Lebaran*, *Imlek*, *Natal*, *Waisak*, *Nyepi* (masing-masing maks 7 hari) dan *Cuti Tahunan Reguler*. Mengurangi saldo **`annual_leave_quota`** berdasarkan **`working_days_count`** (akhir pekan & tabel `holidays` tidak dihitung).
  2. **`Izin Sakit`**: Maksimal rekomendasi 7 hari; melebihi 7 hari mengunci absensi Level 1–5.
  3. **`Cuti Khusus`**: Sub-dropdown *Melahirkan* (khusus akun perempuan `gender = 'P'`, ±90 hari), *Kerabat Meninggal*, *Sakit Berkepanjangan* (pasca operasi ±60 hari), *Cuti Hari Raya* (maks 7 hari), dan *Other* (wajib mengisi `special_note`).
- **Kalender Tim & Bentrok Divisi:** Halaman `/cuti`, `/admin/cuti`, dan `/boss/cuti` menyediakan tab **Kalender Tim** serta penanda bila ada rekan se-divisi yang cuti pada tanggal yang sama.
- **Direksi & Owner:** `Owner` dikecualikan (`403`); pengajuan cuti `Direksi` tercatat sebagai **Izin / Pemberitahuan Direksi** tanpa mengunci absen dan diputuskan oleh `Owner`.

### C. Penugasan Klien Berantai & Tugas (`ClientBriefController` & `TaskService`)
- **Alur 6 Tahap (`/brief-klien`):** `Klien -> Pemasaran -> General Manager -> Manajer Divisi -> Supervisor -> Karyawan / Magang / PKL`.
- **Multi-Subtask & Diskusi:** Supervisor dapat memecah 1 brief menjadi beberapa sub-tugas ke anggota berbeda dalam divisinya (`tasks()` relasi `hasMany`), serta seluruh pihak berwenang dapat berdiskusi lewat **Slide-Over Drawer** (`BriefComment`). Brief baru berstatus `Completed` apabila semua sub-tugasnya selesai.
- **Lampiran Aman (`FileController`):** Seluruh lampiran tugas, bukti penyelesaian, cuti, brief, dan avatar diakses lewat route terotorisasi (`/berkas/...`) di dalam pop-up modal pratinjau (`file-preview-modal`).

### D. Profil Mandiri, Pusat Notifikasi, HRD & Audit Log
- **Profil Mandiri (`/profil`):** Semua user dapat mengedit nama, no. HP, avatar, memantau sisa kuota cuti, serta mengganti password (`ProfileController`).
- **Notifikasi In-App (`/notifikasi`):** Mencatat pemberitahuan otomatis dari pengajuan/keputusan cuti, penugasan tugas/lembur, perpindahan tahap brief, komentar diskusi, rekrutmen, hingga buka kunci absensi (`UserNotification` & `NotificationService`).
- **HRD & Pengingat Kontrak (`/karyawan`, `/hr/libur`, `/log-aktivitas`):** HRD (bersama Direksi/Owner) mengelola NIP (`employee_code`), tipe kerja (`Tetap`/`Kontrak`/`Magang`/`PKL`), tanggal bergabung, tanggal berakhir kontrak (`contract_ends_at`), kuota cuti, hari libur nasional (`Holiday`), dan memantau rekam jejak **`AuditLog`**.

---

## 4. Skema Database & Migrasi Terbaru

1. `2026_12_01_000001` – `000005`: Tabel dasar `users` (`divisions`, `job_positions`), `attendances`, `overtimes`, `tasks`, `activities`, `leaves`.
2. `2026_12_02_000001_add_hrd_attendance_leave_and_client_brief_columns.php`: Menambahkan `divisions.scope`, `users.gender`, `attendance_unlocked_date`, `attendance_locked_reason`, `attendances.punctuality_status`, `leaves.leave_detail`, `special_note`, `exceeds_limit`, `is_director_notice`, tabel `client_briefs`, dan `tasks.client_brief_id`.
3. `2026_12_16_000001_upgrade_hris_features_and_workforce_tables.php`: Menambahkan kolom profil SDM (`employee_code`, `phone`, `employment_type`, `joined_at`, `contract_ends_at`, `annual_leave_quota`), kolom presensi (`work_mode`, `clock_in_ip`, `latitude`, `longitude`, `location_label`), `leaves.working_days_count`, serta tabel baru `holidays`, `user_notifications`, `audit_logs`, dan `brief_comments`.

---

## 5. Panduan Penggunaan & 14 Akun Demo

Seluruh akun hasil seeder menggunakan password **`password`**:

- `owner` (Level 7 — *Owner / Pemegang Saham*)
- `direksi` (Level 6 — *Direktur Utama (CEO)*)
- `gm` (Level 5 — *General Manager (GM) / VP Operations*)
- `hrd` (Level 5 — *HRD (Human Resources Department)* — Perempuan)
- `manajer` (Level 4 — *Engineering Manager*)
- `manajer_accounting` (Level 4 — *Manajer Accounting* — Perempuan)
- `manajer_pemasaran` (Level 4 — *Manajer Pemasaran* — Perempuan)
- `supervisor` (Level 3 — *Tech Lead*)
- `supervisor_pemasaran` (Level 3 — *Supervisor Pemasaran*)
- `karyawan` (Level 2 — *Full-Stack Developer*)
- `karyawan_accounting` (Level 2 — *Staff Accounting* — Kontrak, Perempuan)
- `pemasaran` (Level 2 — *Staff Pemasaran / Account Executive* — Perempuan)
- `magang` (Level 1 — *Intern / Trainee Developer*)
- `pkl` (Level 1 — *Siswa PKL Rekayasa Perangkat Lunak*)

---

## 6. Penjelasan Logic & Validasi Kritis

1. **Sinkronisasi Unlock DB (`AttendanceService::clockInAvailability`):** Mengecek `attendance_unlocked_date` dan `attendance_locked_reason` langsung dari baris DB terbaru sehingga pembukaan akses absen oleh Manajer/HRD berlaku seketika meski model `User` sebelumnya masih berada di memori sesi/request.
2. **Isolasi Divisi & Level (`UserRole::canManageRole`, `User::subordinatesOf`, `ValidatesDivisionPosition`):** HRD mengelola Level 1–4, Direksi Level 1–5, Owner Level 1–7. Supervisor dan Manajer hanya mengakses anggota dengan `division_id` yang sama dan level lebih rendah.
3. **Pagination Seragam:** Daftar `absensi`, `aktivitas`, `lembur`, `cuti`, `karyawan`, `rekap`, `tugas`, `hari libur`, `notifikasi`, dan `audit log` memakai `paginate()` dengan `withQueryString()` agar filter dan tab tampilan tetap terjaga saat berpindah halaman.

---

## 7. Verifikasi & Pengujian

Perintah verifikasi yang dijalankan & lolos di workspace:
- `php artisan migrate:fresh --seed` — memuat **10 Divisi**, **61 Jabatan**, **11 Hari Libur Nasional**, **14 Akun Demo**, **2 Brief Klien**, **2 Komentar Brief**, **3 Notifikasi Awal**, dan **1 Audit Log awal**.
- `npm run build` — kompilasi aset CSS Tailwind v4 (termasuk dark mode & woff2 fonts) dan ES6 JS bundle Vite 7.
- `./vendor/bin/pint --test` — verifikasi gaya kode PHP (`passed`).
- `php artisan test` — **`25 passed (509 assertions)`** mencakup `DurationCalculationTest`, `ExampleTest`, `AttendanceFlowTest`, `AuthTest`, `ClientBriefWorkflowTest`, `EmployeeAndExportTest`, `HrisEnhancementsTest`, `LeaveWorkflowTest`, `OvertimeAndActivityTest`, dan `ViewsRenderTest`.
