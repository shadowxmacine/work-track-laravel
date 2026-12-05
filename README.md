# Absensi Kerja — Sistem Absensi, Penugasan Klien Berantai, Cuti, HRD & Hierarki 7 Level Perusahaan

Aplikasi web terpadu untuk manajemen **absensi harian berbasis jendela waktu (`07:00–10:00` WIB)**, **penugasan klien berantai** (*Client &rarr; Pemasaran &rarr; GM &rarr; Manajer &rarr; Supervisor &rarr; Karyawan*), **lembur**, **progres aktivitas harian**, **pengajuan cuti berjenjang**, **manajemen SDM oleh HRD**, dan **struktur 7 level jabatan / 10 divisi perusahaan** menggunakan **Laravel 13**, **Blade Components**, **Tailwind CSS v4**, dan **Modular ES6 JavaScript**.

---

## Daftar Isi

1. [Tech Stack](#tech-stack)
2. [Hierarki Level, Role & Scope Divisi](#hierarki-level-role--scope-divisi)
3. [Alur & Aturan Jalan Sistem](#alur--aturan-jalan-sistem)
   - [A. Alur Absensi Harian (`07:00–10:00` WIB) & Notifikasi Alpha](#a-alur-absensi-harian-07001000-wib--notifikasi-alpha)
   - [B. Alur Cuti, Kategori Dinamis & Pembatasan Hari](#b-alur-cuti-kategori-dinamis--pembatasan-hari)
   - [C. Alur Penugasan Proyek Klien Berantai & Tugas Internal](#c-alur-penugasan-proyek-klien-berantai--tugas-internal)
   - [D. Alur HRD, Owner & Card Bidang Jabatan](#d-alur-hrd-owner--card-bidang-jabatan)
4. [Peta Rute & Fitur Utama](#peta-rute--fitur-utama)
5. [Arsitektur Kode & Modularisasi](#arsitektur-kode--modularisasi)
6. [Instalasi & Menjalankan Lokal](#instalasi--menjalankan-lokal)
7. [Daftar 14 Akun Demo (Hasil Seeder)](#daftar-14-akun-demo-hasil-seeder)
8. [Pengujian & Kualitas Kode](#pengujian--kualitas-kode)

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel Framework 13 (`^13.0`), PhpSpreadsheet (`^5.12`) untuk ekspor `.xlsx`
- **Frontend:** Laravel Blade Components, Tailwind CSS v4 (`@tailwindcss/vite`), Vanilla ES6 JS Modules, Vite 7 (`^7.0.7`)
- **Database:** MySQL (`absensi_laravel`) untuk lokal/produksi (`Asia/Jakarta`), SQLite `:memory:` untuk PHPUnit
- **Testing & Code Style:** PHPUnit 12 (`^12.5.12`), Laravel Pint (`^1.27`)

---

## Hierarki Level, Role & Scope Divisi

Sistem mengimplementasikan **7 jenjang karir (`CareerLevel`)** dengan **8 enum role (`App\Enums\UserRole`)** karena **Level 5** menampung dua posisi sejajar: **General Manager** dan **HRD**.

| Level | Role (`UserRole`) | Label Sistem | Wewenang Utama | Absen & Cuti |
| :---: | :--- | :--- | :--- | :--- |
| **1** | `magang` | **Magang / PKL** | Menerima tugas dari atasan, catat progres harian, unggah bukti selesai, ajukan cuti. | Wajib absen & cuti (dibatasi aturan staf) |
| **2** | `karyawan` | **Karyawan / Pelaksana** | Sama dengan Level 1; khusus divisi **Pemasaran & Klien** dapat menginput kesepakatan *brief klien* awal. | Wajib absen & cuti (dibatasi aturan staf) |
| **3** | `supervisor` | **Supervisor / Team Lead** | Mengelola & membagi tugas ke Level 1–2 di **divisinya sendiri**, meneruskan *brief klien* ke pelaksana, memverifikasi absen tim, melihat notif `Alpha`. | Wajib absen & cuti (dibatasi aturan staf) |
| **4** | `manajer` | **Manajer Divisi** | Mengelola penuh **1 divisinya**: beri tugas (Level 1–3), beri lembur, delegasi *brief klien* ke Supervisor, verifikasi absen & verifikasi awal cuti, serta **Buka Akses Absen**. | Wajib absen & cuti (dibatasi aturan staf) |
| **5** | `general_manager` | **General Manager / VP** | Memantau & memberi tugas/lembur **lintas divisi** (Level 1–4), berdiskusi & mengarahkan *brief klien* dari Pemasaran ke Manajer Divisi, verifikasi cuti, dan buka kunci absen. | Wajib absen & ajukan cuti langsung ke Direksi/Owner |
| **5** | `hrd` | **HRD (Human Resources)** | Sejajar GM: **rekrut staf baru, pengisian profil (`gender`, foto, divisi, jabatan), mutasi/update, dan memecat/hapus staf (Level 1–4)**; verifikasi awal cuti, rekap lintas divisi, buka kunci absen, pantau `Alpha`. | Wajib absen & ajukan cuti langsung ke Direksi/Owner |
| **6** | `direksi` | **Direksi (C-Level)** | Pengawasan lintas perusahaan, kelola bidang & jabatan, kelola akun **Level 1–5**, keputusan akhir cuti staf, serta pantau *brief* & tugas. | Absen **tidak dibatasi** jam/kunci staf; cuti berupa **Izin / Pemberitahuan ke Owner** |
| **7** | `owner` | **Owner / Komisaris** | Pengawasan tertinggi lintas perusahaan (termasuk Direksi), persetujuan akhir cuti & pemberitahuan cuti Direksi, kelola **Card Bidang & Jabatan**, serta hak penuh mengelola akun **Level 1–7**. | **Tidak ada absen & tidak perlu cuti** |

### Scope Divisi (`Division::SCOPES` — 10 Divisi Ter-Seed)

Setiap divisi memiliki `scope` sehingga jabatan hanya bisa dibuat dan dipakai sesuai rolenya:

- **`operational` (Hanya Level 1–4):**
  1. `Engineering & Software Development`
  2. `Data & Intelligence`
  3. `Cybersecurity & Infrastructure`
  4. `Product, Design & Quality`
  5. `IT Support & Sistem Internal`
  6. `Pemasaran & Klien`
  7. `Accounting & Keuangan`
- **`management_hr` (Level 1–5):**
  8. `HR & Operasional` (menampung `General Manager`, `HRD`, serta staf HR/Operasional)
- **`direksi` (Khusus Level 6):**
  9. `Direksi & Kepemimpinan (C-Level)`
- **`owner` (Khusus Level 7):**
  10. `Dewan Komisaris & Pemilik`

---

## Alur & Aturan Jalan Sistem

### A. Alur Absensi Harian (`07:00–10:00` WIB) & Notifikasi Alpha

```mermaid
flowchart TD
    A["Karyawan buka /absen"] --> B{"Role Owner?"}
    B -- "Ya (Level 7)" --> C["Ditolak 403 / Tidak ada menu absen"]
    B -- "Tidak" --> D{"Role Direksi (Level 6)?"}
    D -- "Ya" --> E["Boleh absen kapan saja tanpa kunci staf"]
    D -- "Tidak (Level 1-5)" --> F{"Terkunci cuti / >7 hari / jadwal cuti aktif?"}
    F -- "Ya (belum dibuka)" --> G["Absensi Terkunci — perlu Buka Akses Absen dari Manajer/GM/HRD"]
    F -- "Tidak / Sudah dibuka" --> H{"Cek Jam Server (WIB)"}
    H -- "< 07:00" --> I["Belum dibuka (buka pukul 07:00 WIB)"]
    H -- "07:00 - 08:30" --> J["Absen Masuk: Tepat Waktu"]
    H -- "08:30:01 - 09:00" --> K["Absen Masuk: Hadir"]
    H -- "09:00:01 - 10:00" --> L["Absen Masuk: Terlambat"]
    H -- "> 10:00 (belum dibuka)" --> M["Absen Masuk Ditutup -> Tercatat Alpha"]
    M --> N["Notifikasi Staf Alpha tampil ke Supervisor/Manajer/GM/HRD"]
    N --> O["Manajer/GM/HRD klik Buka Akses Absen"]
    O --> P["Karyawan bisa Absen Masuk hari ini (status Terlambat)"]
    J --> Q["Absen Keluar kapan saja + Catatan Progres -> Verifikasi Atasan"]
    K --> Q
    L --> Q
    P --> Q
```

**Ringkasan mekanisme absensi:**
- **Batas waktu masuk:** `07:00:00 – 10:00:00 WIB` (`AttendanceService`). Melewati `10:00:00 WIB`, tombol absen masuk dinonaktifkan untuk Level 1–5 dan status hari tersebut tercatat **`Alpha`**.
- **Notifikasi `Alpha`:** Setelah `10:00 WIB`, `AppServiceProvider` dan `DashboardController` otomatis mendeteksi staf yang belum absen masuk hari itu dan tidak sedang menjalani cuti disetujui, lalu menampilkannya sebagai **badge peringatan di Topbar**, panel **`#alpha-alerts` di Dashboard**, dan **Rekap Tim**.
- **Pembukaan akses (`Buka Akses Absen`):** Manajer, GM, atau HRD dapat membuka akses absen staf melalui rute `POST /karyawan/{employee}/buka-absen` (`RecapController::unlockAttendance`), sehingga staf yang terlambat lewat jam 10:00 atau terkunci karena cuti melebihi batas tetap bisa absen atas konfirmasi atasan.
- **Absen keluar & verifikasi:** Absen keluar dapat dikirim kapan saja setelah absen masuk beserta catatan pekerjaan harian, lalu diverifikasi (`Menunggu` / `Disetujui` / `Ditolak`) oleh Supervisor/Manajer/GM terkait.

---

### B. Alur Cuti, Kategori Dinamis & Pembatasan Hari

```mermaid
flowchart LR
    U["Pengguna (Level 1-6)"] --> P1{"Pilih Jenis Cuti"}
    P1 -- "Cuti Tahunan" --> D1["Dropdown Sub-Kategori:<br/>Lebaran / Imlek / Natal / Waisak / Nyepi (Maks 7h)<br/>atau Cuti Tahunan Reguler"]
    P1 -- "Izin Sakit" --> D2["Izin Sakit (Maks 7 hari)"]
    P1 -- "Cuti Khusus" --> D3["Dropdown Sub-Kategori:<br/>Melahirkan (±90h, khusus Perempuan)<br/>Kerabat Meninggal<br/>Sakit Berkepanjangan (±60h)<br/>Cuti Hari Raya (Maks 7h)<br/>Other (+ Keterangan Khusus wajib)"]

    D1 & D2 & D3 --> C{"Level 1-5 & Durasi > Batas?"}
    C -- "Ya" --> L["Pengajuan tetap tersimpan + Absensi Level 1-5 TERKUNCI<br/>hingga dibuka Manajer / HRD"]
    C -- "Tidak / Direksi" --> R{"Level Pengaju"}
    L --> R
    R -- "Level 1-4" --> V1["PendingAdmin: Verifikasi Manajer/GM/HRD"] --> V2["PendingBoss: Keputusan Direksi/Owner"]
    R -- "Level 5 (GM/HRD)" --> V2
    R -- "Level 6 (Direksi)" --> V3["Izin / Pemberitahuan Direksi langsung ke Owner<br/>(tanpa penguncian absen)"]
```

**Detail aturan cuti (`LeaveType`, `StoreLeaveRequest`, `LeaveService`, `leave-form.js`):**
- **Owner (`owner`):** Tidak memiliki halaman maupun fitur pengajuan cuti (`403`).
- **Cuti Melahirkan:** Hanya muncul pada dropdown dan lolos validasi jika pengguna berjenis kelamin **Perempuan (`gender = 'P'`)**.
- **Penguncian absensi otomatis:** Jika staf Level 1–5 mengajukan **Cuti Hari Raya** (di `Cuti Tahunan` maupun `Cuti Khusus`) atau **Izin Sakit** lebih dari **7 hari**, `exceeds_limit` ditandai `true` dan `attendance_locked_reason` aktif pada user hingga Manajer / GM / HRD menekan **Buka Akses Absen**.
- **Direksi (`direksi`):** Tidak pernah terkunci oleh batas hari cuti staf dan pengajuannya hanya dapat diputuskan oleh **Owner** (`Boss\LeaveApprovalController`).

---

### C. Alur Penugasan Proyek Klien Berantai & Tugas Internal

Sistem mendukung dua jalur penugasan yang saling terintegrasi:

1. **Alur Resmi Brief Klien Berantai (`/brief-klien` — `ClientBriefController`):**

```mermaid
sequenceDiagram
    participant C as Klien
    participant P as Pemasaran (Divisi Pemasaran & Klien)
    participant GM as General Manager (Level 5)
    participant M as Manajer Divisi (Level 4)
    participant S as Supervisor (Level 3)
    participant K as Karyawan / Magang / PKL (Level 1-2)

    C->>P: Konsultasi & kesepakatan proyek
    P->>GM: Input kesepakatan klien + lampiran (/brief-klien) [Tahap 2/6]
    GM->>M: Diskusi & teruskan ke Manajer divisi tujuan + catatan GM [Tahap 3/6]
    M->>S: Delegasikan ke Supervisor divisi + instruksi Manajer [Tahap 4/6]
    S->>K: Bagikan menjadi Tugas Aktif ke Karyawan/Magang/PKL [Tahap 5/6]
    K->>K: Catat progres harian & selesaikan dengan bukti file (/tugas)
    K-->>P: Status Task & ClientBrief otomatis Selesai [Tahap 6/6]
```

2. **Penugasan Internal Langsung (`/admin/tugas`):** Supervisor (ke Level 1–2 divisinya), Manajer (ke Level 1–3 divisinya), dan GM (ke Level 1–4 lintas divisi) tetap dapat memberi tugas langsung dengan foto referensi opsional.
3. **Pelaksanaan & Modal Pratinjau Berkas (`FileController` & `file-preview.js`):** Saat karyawan mencatat progres harian atau menyelesaikan tugas beserta foto/PDF bukti (`/tugas`), seluruh lampiran dibuka lewat tombol **`x-ui.file-button`** di dalam **pop-up modal pratinjau** tanpa membuka halaman baru yang error.

---

### D. Alur HRD, Owner & Card Bidang Jabatan

- **HRD (`/karyawan` & `/rekap`):**
  - Merekrut karyawan baru sekaligus mengisi profil lengkap (`Nama`, `Jenis Kelamin L/P`, `Username`, `Email`, `Role Level 1–4`, `Bidang Divisi`, `Jabatan`, `Foto Profil/Avatar`).
  - Memperbarui profil/mutasi jabatan staf, membuka akses absen staf yang terkunci, memverifikasi cuti staf, hingga **memecat / menghapus data staf Level 1–4**.
  - `Supervisor` dan `Manajer` tetap bisa melihat halaman daftar tim (`/karyawan`) dalam divisinya (tanpa tombol tambah/edit/hapus akun).
- **Owner & Direksi (`/boss/jabatan`):**
  - Tampilan daftar **Bidang & Jabatan** berbentuk **kartu per divisi (`.division-card`)** dengan **sub-kartu per role (`.role-subcard`)**.
  - Validasi frontend (`initDivisionRoleGuard`, `initPositionCascade`) + backend (`StoreJobPositionRequest`, `ValidatesDivisionPosition`) menjamin jabatan divisi operasional (IT, Accounting, Pemasaran) tidak tercampur dengan role Direksi, HRD/GM, atau Owner.

---

## Peta Rute & Fitur Utama

| Rute | Akses Role | Fungsi Utama |
| :--- | :--- | :--- |
| `/login`, `/logout` | Guest / Auth | Autentikasi & redirect otomatis (Eksekutor ke `/absen`, Pimpinan/HRD/Owner ke `/dashboard`). |
| `/dashboard` | Semua Role | Ringkasan kehadiran, widget cepat, notif `Alpha`, notif kunci cuti, monitoring klien/tim sesuai role. |
| `/absen`, `/presensi` | Level 1–6 | Absen masuk/keluar (`07:00–10:00` WIB untuk staf), riwayat bulanan, edit catatan, ekspor Excel pribadi. |
| `/cuti` | Level 1–6 | Formulir cuti dinamis (`Cuti Tahunan`, `Izin Sakit`, `Cuti Khusus`) / Pemberitahuan Direksi & stepper status. |
| `/brief-klien` | Semua Role | Alur penugasan klien berantai (`Pemasaran -> GM -> Manajer -> Supervisor -> Karyawan`). |
| `/tugas`, `/aktivitas/rekap` | Level 1–4 | Tugas aktif dari atasan, catat progres harian, selesaikan dengan bukti & modal pratinjau berkas. |
| `/admin/tugas`, `/admin/lembur` | Level 3–5 (`lembur`: 4–5) | Pemberian tugas internal & jadwal lembur karyawan (Manajer/GM). |
| `/admin/cuti` | Manajer, GM, HRD | Verifikasi awal pengajuan cuti staf sebelum diputuskan Direksi / Owner. |
| `/rekap`, `/karyawan/{employee}/buka-absen` | Level 3–7 & HRD | Rekap tim, verifikasi absen, daftar `Alpha` >10:00, tombol Buka Akses Absen, ekspor Excel tim. |
| `/karyawan` | Level 3–7 & HRD | Daftar tim; manajemen CRUD staf, profil, gender & avatar oleh `HRD` (L1–4), `Direksi` (L1–5), `Owner` (L1–7). |
| `/boss/jabatan`, `/boss/cuti`, `/boss/tugas` | Direksi & Owner | Pengelolaan Card Bidang & Jabatan, keputusan cuti final, dan pantau seluruh tugas perusahaan. |

---

## Arsitektur Kode & Modularisasi

Prinsip codebase: **1 file = 1 tanggung jawab/bahasa** (Blade bersih tanpa `<script>`, `<style>`, `onclick=`, atau `style=` inline).

- **`app/Enums/`:** `UserRole`, `CareerLevel`, `PunctualityStatus`, `AttendanceStatus`, `LeaveType`, `LeaveStatus`, `TaskPriority`, `ActivityStatus`, `ClientBriefStatus`.
- **`app/Services/`:** `AttendanceService` (jendela waktu, `Alpha` & unlock), `LeaveService` (validasi durasi & lock cuti), `TaskService` (sinkron selesai tugas & `ClientBrief`), `RecapService`, `ExcelExportService`.
- **`app/Http/Controllers/`:** Pemisahan jelas antara user (`AttendanceController`, `LeaveController`, `TaskController`, `ActivityController`, `ClientBriefController`, `FileController`), manajemen (`Admin\*`), dan eksekutif (`Boss\*`).
- **`resources/css/`:** `app.css`, `base/theme.css`, `layout/shell.css` (sidebar sticky), `components/ui.css` (card divisi, badge, modal, tabel).
- **`resources/js/modules/`:** `sidebar.js`, `modal.js`, `file-preview.js`, `leave-form.js`, `position-filter.js`, `filter.js`, `clock.js`, `confirm.js`, `toast.js`.
- **`database/migrations/` & `database/seeders/`:** Skema lengkap termasuk `2026_12_02_000001_add_hrd_attendance_leave_and_client_brief_columns.php`, `DivisionPositionSeeder`, `UserSeeder`, `DemoSeeder`.

---

## Instalasi & Menjalankan Lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

> Pastikan ekstensi PHP (`pdo_mysql`, `fileinfo`, `gd`/`zip` untuk PhpSpreadsheet) aktif dan konfigurasi `.env` mengarah ke database MySQL lokal Anda (`absensi_laravel`, timezone `APP_TIMEZONE=Asia/Jakarta`).

---

## Daftar 14 Akun Demo (Hasil Seeder)

Seluruh akun demo menggunakan password: **`password`**

| Level | Role | Username | Nama | Gender | Divisi | Jabatan |
| :---: | :--- | :--- | :--- | :---: | :--- | :--- |
| **7** | `owner` | `owner` | Hendra Wijaya | L | Dewan Komisaris & Pemilik | Owner / Pemegang Saham |
| **6** | `direksi` | `direksi` | Rizki Pratama | L | Direksi & Kepemimpinan (C-Level) | Direktur Utama (CEO) |
| **5** | `general_manager` | `gm` | Dimas Nugroho | L | HR & Operasional | General Manager (GM) / VP Operations |
| **5** | `hrd` | `hrd` | Nadia Kusuma | P | HR & Operasional | HRD (Human Resources Department) |
| **4** | `manajer` | `manajer` | Andi Pratama | L | Engineering & Software Development | Engineering Manager |
| **4** | `manajer` | `manajer_accounting` | Ratna Dewi | P | Accounting & Keuangan | Manajer Accounting |
| **4** | `manajer` | `manajer_pemasaran` | Dewi Lestari | P | Pemasaran & Klien | Manajer Pemasaran |
| **3** | `supervisor` | `supervisor` | Fajar Hidayat | L | Engineering & Software Development | Tech Lead |
| **3** | `supervisor` | `supervisor_pemasaran` | Bagus Prakoso | L | Pemasaran & Klien | Supervisor Pemasaran |
| **2** | `karyawan` | `karyawan` | Budi Santoso | L | Engineering & Software Development | Full-Stack Developer |
| **2** | `karyawan` | `karyawan_accounting` | Siti Rahma | P | Accounting & Keuangan | Staff Accounting |
| **2** | `karyawan` | `pemasaran` | Rina Marlina | P | Pemasaran & Klien | Staff Pemasaran / Account Executive |
| **1** | `magang` | `magang` | Rafi Akbar | L | Engineering & Software Development | Intern / Trainee Developer |
| **1** | `magang` | `pkl` | Andra Putra | L | Engineering & Software Development | Siswa PKL Rekayasa Perangkat Lunak |

---

## Pengujian & Kualitas Kode

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

- **`php artisan test`**: Menguji skenario autentikasi, alur absensi (`07:00–10:00`, `Alpha`, notif, unlock, pengecualian Owner & kebebasan Direksi), aturan cuti dinamis (`Melahirkan`, `Izin Sakit`, `Hari Raya > 7 hari`, `Other`, cuti Level 5 & Direksi), alur klien berantai 6 tahap, manajemen HRD/Owner/Direksi, isolasi divisi, ekspor Excel, dan render halaman seluruh role.
- **Dokumentasi histori upgrade sebelumnya:** [docs/DOKUMENTASI_UPGRADE.md](docs/DOKUMENTASI_UPGRADE.md)
