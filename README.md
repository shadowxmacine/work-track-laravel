# Absensi Kerja — Sistem Absensi, Tugas, Cuti & Hierarki 7 Level PT/IT

Aplikasi web manajemen absensi, penugasan kerja (*task*) per bidang divisi, aktivitas harian, pengajuan cuti berjenjang, dan struktur jenjang jabatan perusahaan (**Level 1–7 sesuai struktur PT & Divisi IT**) yang dibangun di atas **Laravel 13**, **Blade Components**, **Tailwind CSS v4**, dan **Modular ES6 JavaScript**.

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel Framework 13 (`^13.0`), PhpSpreadsheet (`^5.12`)
- **Frontend:** Laravel Blade Components, Tailwind CSS v4 (`@tailwindcss/vite`), Vanilla ES6 JS Modules, Vite 7
- **Database:** MySQL (`absensi_laravel`) — disertai backup SQL legacy di `database/legacy/amal.sql`
- **Testing & Quality:** PHPUnit 12, Laravel Pint

---

## Hierarki 7 Role Sistem (Level 1 s.d. Level 7)

Seluruh **7 role** memiliki akses **Absen Harian (`/absen`)** dan **Rekap Absen Saya (`/presensi`)**.

| Level | Role (`UserRole`) | Deskripsi & Hak Akses Utama |
| :---: | :--- | :--- |
| **1** | `magang` (**Magang / Intern**) | Absen harian, mengerjakan tugas dari atasan (pop-up progres harian & bukti selesai), rekap aktivitas, ajukan cuti. |
| **2** | `karyawan` (**Karyawan / Pelaksana**) | Absen harian, mengerjakan tugas dari atasan (pop-up progres harian & bukti selesai), rekap aktivitas, ajukan cuti. |
| **3** | `supervisor` (**Supervisor / Team Lead**) | Absen pribadi + ajukan cuti; membagi & memantau tugas serta verifikasi absen harian tim pelaksana (**Level 1–2**) dalam **divisinya sendiri**. |
| **4** | `manajer` (**Manajer Divisi**) | Absen pribadi + ajukan cuti; mengelola penuh **1 divisinya** (beri tugas, beri jam lembur, verifikasi absen harian, verifikasi awal cuti, rekap tim). |
| **5** | `general_manager` (**General Manager / VP**) | Absen pribadi + ajukan cuti (langsung ke Direksi/Owner); membawahi & mengelola tim **lintas divisi** (**Level 1–4**). |
| **6** | `direksi` (**Direksi / C-Level**) | Absen pribadi; pengawasan seluruh divisi, persetujuan akhir cuti, kelola bidang & jabatan, serta manajemen akun **Level 1–5**. |
| **7** | `owner` (**Owner / Dewan Komisaris**) | Absen pribadi; pengawasan tertinggi lintas perusahaan (termasuk kinerja Direksi), persetujuan akhir cuti, serta wewenang penuh mengangkat/memberhentikan **Direksi (Level 6)** maupun seluruh jajaran (**Level 1–7**). |

---

## Instalasi & Menjalankan Lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
npm run build
php artisan serve
```

---

## Akun Login Default (Hasil Seeder — Semua 7 Role)

Seluruh akun menggunakan password: **`password`**

| Level | Role | Bidang Divisi | Jabatan | Username |
| :---: | :--- | :--- | :--- | :--- |
| **7** | `owner` | Dewan Komisaris & Pemilik | Owner / Pemegang Saham | `owner` |
| **6** | `direksi` | Direksi & Kepemimpinan (C-Level) | Direktur Utama (CEO) | `direksi` |
| **5** | `general_manager` | HR & Operasional | General Manager (GM) / VP Operations | `gm` |
| **4** | `manajer` | Engineering & Software Development | Engineering Manager | `manajer` |
| **4** | `manajer` | Accounting & Keuangan | Manajer Accounting | `manajer_accounting` |
| **3** | `supervisor` | Engineering & Software Development | Tech Lead | `supervisor` |
| **2** | `karyawan` | Engineering & Software Development | Full-Stack Developer | `karyawan` |
| **2** | `karyawan` | Accounting & Keuangan | Staff Accounting | `karyawan_accounting` |
| **1** | `magang` | Engineering & Software Development | Intern / Trainee Developer | `magang` |

---

## Pengujian Otomatis

```bash
php artisan test
./vendor/bin/pint --test
```

---

## Dokumentasi Lengkap

- [docs/DOKUMENTASI_UPGRADE.md](docs/DOKUMENTASI_UPGRADE.md)
