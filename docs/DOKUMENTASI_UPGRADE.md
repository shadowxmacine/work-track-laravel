# Dokumentasi Lengkap Sistem Absensi Kerja (7 Role Hierarki PT & Divisi IT)

Dokumen ini merangkum arsitektur terbaru aplikasi **Absensi Kerja** menggunakan **Laravel 13**, **Blade Components**, **Tailwind CSS v4**, dan **Modular ES6 JavaScript**, mengimplementasikan seluruh **7 role jenjang organisasi (Level 1 s.d. Level 7)** dan pembagian **Divisi IT & Korporat** dari dokumen referensi PT.

---

## Daftar Isi

1. [Pemetaan 7 Role & Divisi dari Dokumen PDF](#1-pemetaan-7-role--divisi-dari-dokumen-pdf)
2. [Pemisahan File & Arsitektur Teknis](#2-pemisahan-file--arsitektur-teknis)
3. [Fitur & Aturan Bisnis per Role](#3-fitur--aturan-bisnis-per-role)
4. [Panduan Penggunaan & Akun Login](#4-panduan-penggunaan--akun-login)
5. [Penjelasan Logic & Validasi Sistem](#5-penjelasan-logic--validasi-sistem)
6. [Verifikasi & Pengujian](#6-verifikasi--pengujian)

---

## 1. Pemetaan 7 Role & Divisi dari Dokumen PDF

### 7 Role Sistem (`App\Enums\UserRole` & `App\Enums\CareerLevel`)
1. **Level 1 — `magang` (*Entry-Level / Magang*):** `Intern / Trainee / Operator`.
2. **Level 2 — `karyawan` (*Pelaksana*):** `Staff / Officer / Junior–Senior Specialist`.
3. **Level 3 — `supervisor` (*Pemimpin Tim Kecil*):** `Team Leader / Tech Lead / Koordinator / Supervisor (SPV)`.
4. **Level 4 — `manajer` (*Kepala Divisi*):** `Engineering Manager`, `PM`, `IT Manager`, `Manajer Accounting`, `HR Manager`.
5. **Level 5 — `general_manager` (*Kepala Banyak Divisi*):** `General Manager (GM) / VP / Head of Department`.
6. **Level 6 — `direksi` (*Pimpinan Tertinggi C-Level*):** `Direktur Utama (CEO)`, `CTO`, `CFO`, `COO`.
7. **Level 7 — `owner` (*Pengawas & Pemilik*):** `Dewan Komisaris / Owner / Pemegang Saham`.

### Divisi & Jabatan Ter-Seed (`DivisionPositionSeeder`)
- **Engineering & Software Development:** `Engineering Manager`, `Tech Lead`, `Full-Stack Developer`, `Frontend Developer`, `Backend Developer`, `Mobile Developer`, `Intern / Trainee Developer`.
- **Data & Intelligence:** `Head of Data`, `Data Team Lead`, `Data Analyst`, `Data Engineer`, `Machine Learning / AI Engineer`, `Data Intern / Trainee`.
- **Cybersecurity & Infrastructure:** `Infrastructure & Security Manager`, `DevOps Lead`, `Cybersecurity Analyst / SOC`, `Penetration Tester (Pentester)`, `DevOps / Cloud Engineer`.
- **Product, Design & Quality:** `Product Manager (PM) / Project Manager`, `QA Supervisor (SPV)`, `UI/UX Designer`, `Quality Assurance (QA) Engineer`.
- **IT Support & Sistem Internal:** `IT Manager`, `IT Support Coordinator`, `IT Support / SysAdmin`, `Application Developer`, `IT Operator / Magang`.
- **Accounting & Keuangan:** `Manajer Accounting`, `Supervisor Keuangan`, `Staff Accounting`, `Staff Pajak`, `Admin Finance`, `Intern Keuangan`.
- **HR & Operasional:** `General Manager (GM) / VP Operations`, `HR Manager`, `HR Supervisor (SPV)`, `Staff HR`, `Staff Operasional`.
- **Direksi & Kepemimpinan (C-Level):** `Direktur Utama (CEO)`, `Direktur Teknologi (CTO)`, `Direktur Keuangan (CFO)`, `Direktur Operasional (COO)`.
- **Dewan Komisaris & Pemilik:** `Owner / Pemegang Saham`, `Dewan Komisaris`.

---

## 2. Pemisahan File & Arsitektur Teknis

- **CSS Murni (`resources/css/`):** `app.css`, `base/theme.css`, `components/ui.css`, `layout/shell.css` (Tailwind CSS v4).
- **JavaScript Murni (`resources/js/`):**
  - `modules/filter.js`: pencarian tabel instan (`data-table-search`) & **auto-submit dropdown** (`data-auto-submit`) tanpa tombol Filter.
  - `modules/position-filter.js`: **guard disable** pada modal tambah akun (`data-position-cascade` — jabatan dinonaktifkan sebelum memilih divisi) dan modal tambah jabatan (`data-division-role-guard` — tingkat role & level dinonaktifkan sebelum memilih divisi serta level otomatis tersinkron dengan role Level 1–7).
  - `modules/modal.js`, `modules/clock.js`, `modules/sidebar.js`, `modules/confirm.js`, `modules/toast.js`.
- **Blade HTML Murni (`resources/views/`):** Tidak ada `<style>`, `<script>`, `style=`, maupun `onclick=`.

---

## 3. Fitur & Aturan Bisnis per Role

### Seluruh 7 Role (`magang` s.d. `owner`)
- **Absen Harian (`/absen`) & Rekap Absen Saya (`/presensi`):** Seluruh role dapat melakukan *Absen Masuk*, *Absen Keluar* dengan catatan progres, mengedit keterangan pribadi, dan ekspor Excel pribadi.

### Level 1–2 (`magang` & `karyawan`)
1. **Tugas Atasan (`/tugas`):** Tabel rapi khusus tugas aktif (`Dalam Proses`) termasuk foto referensi tugas bila ada, pop-up **Catat Progres** per hari (tanpa tanggal mulai & target selesai), serta pop-up **Selesai** dengan wajib bukti penyelesaian.
2. **Rekap Aktivitas (`/aktivitas/rekap`):** Progres yang masih `Dalam Proses` dapat di-Edit dengan alasan jelas; tugas/aktivitas yang sudah `Selesai` terkunci (`Tuntas`) tanpa tombol edit maupun hapus.
3. **Ajukan Cuti (`/cuti`):** Mengirim pengajuan cuti beserta lampiran opsional.

### Level 3 (`supervisor` — Pemimpin Tim Kecil)
- Dalam **divisinya sendiri**: dapat **Beri & Pantau Tugas** (`/admin/tugas`) untuk Level 1–2, **Verifikasi Absen Harian** di Dashboard & Rekap, melihat **Rekap Tim** & **Data Tim**, serta mengajukan cuti pribadi.

### Level 4 (`manajer` — Kepala Divisi) & Level 5 (`general_manager` — Kepala Banyak Divisi)
- **Manajer (Level 4):** Mengelola penuh **1 divisinya** (Beri Tugas untuk Level 1–3, Beri Jam Lembur, Verifikasi Absen Harian, Verifikasi Awal Cuti, Rekap Tim).
- **General Manager (Level 5):** Mengelola dan memantau **lintas divisi** untuk Level 1–4 (dilengkapi filter divisi di Beri Tugas & Rekap Tim). Pengajuan cuti GM langsung diteruskan ke Direksi / Owner.

### Level 6 (`direksi` — C-Level) & Level 7 (`owner` — Dewan Komisaris / Pemilik)
- **Pengawasan Lintas Perusahaan:** Dashboard Executive (`/dashboard`), Pantau Tugas (`/boss/tugas`) dengan filter otomatis Divisi/Karyawan/Status/Prioritas, Rekap Tim (`/rekap`) + Export Excel.
- **Persetujuan Cuti Final (`/boss/cuti`):** Memutuskan izin cuti yang telah divalidasi.
- **Bidang & Jabatan (`/boss/jabatan`) & Data Akun (`/karyawan`):**
  - **Direksi (Level 6):** Dapat mengelola Bidang/Jabatan serta akun **Level 1–5** (`magang` s.d. `general_manager`).
  - **Owner (Level 7):** Berwenang penuh mengangkat & memberhentikan **Direksi (Level 6)** hingga seluruh jajaran (**Level 1–7**) sesuai struktur PT.

---

## 4. Panduan Penggunaan & Akun Login

Semua akun demo memakai password **`password`**:

- `owner` (Level 7 — *Owner / Pemegang Saham*)
- `direksi` (Level 6 — *Direktur Utama (CEO)*)
- `gm` (Level 5 — *General Manager (GM) / VP Operations*)
- `manajer` (Level 4 — *Engineering Manager* — *Engineering & Software Development*)
- `manajer_accounting` (Level 4 — *Manajer Accounting* — *Accounting & Keuangan*)
- `supervisor` (Level 3 — *Tech Lead* — *Engineering & Software Development*)
- `karyawan` (Level 2 — *Full-Stack Developer* — *Engineering & Software Development*)
- `karyawan_accounting` (Level 2 — *Staff Accounting* — *Accounting & Keuangan*)
- `magang` (Level 1 — *Intern / Trainee Developer* — *Engineering & Software Development*)

---

## 5. Penjelasan Logic & Validasi Sistem

1. **Hierarki Level Numerik (`UserRole::level()` & `User::canViewEmployee()`):**
   - Level 6–7 (`direksi`, `owner`) melihat seluruh akun; namun hanya `owner` (Level 7) yang dapat mengubah/mengangkat role `direksi`/`owner` via `UserRole::canManageRole()`.
   - Level 5 (`general_manager`) melihat & mengelola Level 1–4 lintas divisi.
   - Level 3–4 (`supervisor`, `manajer`) hanya melihat & mengelola level di bawahnya dalam `division_id` yang sama.
2. **Guard Dropdown Terkunci (`position-filter.js` + `ValidatesDivisionPosition`):**
   - Pada form Tambah Akun, dropdown jabatan tetap `disabled` sebelum memilih Bidang/Divisi.
   - Pada form Tambah Jabatan, dropdown Role & Level tetap `disabled` sebelum memilih Bidang/Divisi, dan backend memastikan pasangan `(division_id, role, career_level, job_position_id)` selalu valid.

---

## 6. Verifikasi & Pengujian

- `php artisan migrate:fresh --seed` — membangun skema database & mengisi 9 divisi, 45 jabatan PT/IT, dan 9 akun demo mencakup seluruh 7 role PDF.
- `npm run build` — membangun aset CSS Tailwind v4 & Vite JS produksi.
- `php artisan test` — memverifikasi absensi semua 7 role, hierarki wewenang Level 1–7 (termasuk wewenang Owner atas Direksi), isolasi divisi, alur tugas/aktivitas, cuti berjenjang, dan ekspor Excel.
- `./vendor/bin/pint --test` — memastikan format kode PHP sesuai standar Laravel Pint.
