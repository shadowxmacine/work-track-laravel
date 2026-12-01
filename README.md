# Absensi Kerja — Sistem Absensi, Tugas, Cuti & Aktivitas Karyawan

Aplikasi web manajemen absensi, penugasan kerja (*task*), aktivitas harian, pengajuan cuti berjenjang, dan penugasan lembur yang dibangun di atas **Laravel 13**, **Blade Components**, **Tailwind CSS v4**, dan **Modular ES6 JavaScript**.

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel Framework 13 (`^13.0`), PhpSpreadsheet (`^5.12`)
- **Frontend:** Laravel Blade Components, Tailwind CSS v4 (`@tailwindcss/vite`), Vanilla ES6 JS Modules, Vite 7
- **Database:** MySQL (`absensi_laravel`) — disertai backup SQL legacy di `database/legacy/amal.sql`
- **Testing & Quality:** PHPUnit 12, Laravel Pint

---

## Pembagian Role & Fitur Utama

### 1. Karyawan (`karyawan`)
- **Dashboard & Absensi Harian (`/absen`):** Jam real-time WIB, *Absen Masuk*, *Absen Keluar* beserta catatan progres, dan card **Total Jam Kerja Pada Hari Ini**.
- **Tugas dari Manajer (`/tugas`):** Melihat daftar penugasan dari Project Manajer beserta prioritas, tenggat, dan histori aktivitas terhubung.
- **Input & Rekap Aktivitas (`/aktivitas` & `/aktivitas/rekap`):**
  - Aktivitas terhubung langsung dengan **Tugas dari Manajer**, status otomatis **`Dalam Proses`**.
  - Di Rekap Aktivitas **tidak ada hapus**: hanya **Edit** (wajib mengisi **alasan perubahan**) dan tombol **Selesai** (wajib memberikan **bukti penyelesaian** teks & opsional lampiran file/foto).
- **Pengajuan Cuti (`/cuti`):** Mengajukan cuti beserta lampiran opsional dan memantau status validasi Admin hingga persetujuan Boss.
- *(Penugasan lembur sepenuhnya dikelola oleh Admin/Manajer; karyawan dapat melihat informasi lembur yang diberikan di dashboard secara read-only.)*

### 2. Admin / Project Manajer (`admin`)
- **Dashboard Manajer (`/dashboard`):** Tabel **Absensi Karyawan Hari Ini** (per hari ini) dengan tombol aksi langsung **Setujui** / **Tolak**.
- **Beri & Pantau Tugas (`/admin/tasks`):** Membuat tugas untuk karyawan tertentu dan memantau progres aktivitas harian serta bukti selesai per tugas.
- **Beri Jam Lembur (`/admin/overtimes`):** Memberikan penugasan lembur ke karyawan jika diperlukan.
- **Verifikasi Cuti (`/admin/cuti`):** Memeriksa validitas pengajuan cuti; jika valid diteruskan ke **Boss**, jika tidak valid ditolak dengan catatan.
- **Rekap Karyawan (`/rekap`):** Memantau absensi, lembur, aktivitas karyawan serta unduh laporan **Export Excel (`.xlsx`)**.

### 3. Super Admin / Boss (`super-admin`)
- **Dashboard Executive (`/dashboard`):** Monitoring ringkas kehadiran hari ini, progres tugas tim, dan antrean cuti yang menunggu keputusan Boss (read-only oversight).
- **Cek & Persetujuan Izin Cuti (`/boss/cuti`):** Memeriksa seluruh pengajuan cuti dan memberikan persetujuan akhir (`Izinkan` / `Tolak`) untuk pengajuan yang sudah divalidasi Admin.
- **Pantau Tugas (`/boss/tugas`) & Rekap Karyawan (`/rekap`):** Monitoring penuh secara read-only serta ekspor Excel.
- **Kelola Akun, Foto & Jabatan (`/karyawan`):** Mengatur akun karyawan maupun admin, mengunggah **foto profil**, serta menentukan **nama jabatan** (contoh: *Project Manajer*, *Manajer Accounting*, *Fullstack Developer*).

---

## Instalasi & Menjalankan Lokal

```bash
# 1. Install dependensi PHP & JS
composer install
npm install

# 2. Siapkan environment & symlink storage
cp .env.example .env
php artisan key:generate
php artisan storage:link

# 3. Pastikan database MySQL 'absensi_laravel' tersedia, lalu migrasi & seed
php artisan migrate --seed

# 4. Build asset Tailwind CSS & JS
npm run build

# 5. Jalankan server pengembangan
php artisan serve
```

---

## Akun Login Default (Hasil Seeder)

Seluruh akun menggunakan password: **`password`**

| Role | Jabatan Default | Username | Akses Utama |
| :--- | :--- | :--- | :--- |
| **Super Admin (Boss)** | Direktur Utama | `superadmin` | Monitoring Sistem, Keputusan Akhir Cuti, Kelola Akun + Foto + Jabatan |
| **Admin (Manajer)** | Project Manajer | `admin` | Verifikasi Absen Hari Ini, Beri & Pantau Tugas, Beri Lembur, Verifikasi Cuti |
| **Karyawan** | Fullstack Developer | `karyawan` | Absen Harian, Tugas, Aktivitas (Edit ber-alasan & Selesai ber-bukti), Ajukan Cuti |

---

## Pengujian Otomatis

```bash
php artisan test
./vendor/bin/pint --test
```

---

## Dokumentasi Lengkap

Panduan lengkap perjalanan upgrade dari PHP Native ke Laravel 13, perubahan alur bisnis terbaru, cara penggunaan per role, serta penjelasan teknis tersedia di:

- [docs/DOKUMENTASI_UPGRADE.md](docs/DOKUMENTASI_UPGRADE.md)
