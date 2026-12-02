# Sistem Monitoring Qiroati dan Tahfidz SDIT Madani

**Project Based Learning (PBL) — Basis Data | Kelompok 9**

Aplikasi berbasis web untuk membantu sekolah mencatat dan memantau perkembangan bacaan Qiroati, hafalan Al-Qur'an, serta hasil ujian jilid siswa melalui satu database terintegrasi.

## Fitur utama

| Portal | Fitur |
| --- | --- |
| Admin | Dashboard sekolah, pengelolaan siswa, guru, orang tua, kelompok Qiroati, target hafalan, monitoring pembelajaran, dan manajemen akun. |
| Guru | Dashboard penugasan, data siswa, CRUD progress Qiroati, setoran Tahfidz dan ujian jilid, serta informasi target hafalan. |
| Orang Tua | Dashboard perkembangan anak, riwayat progress Qiroati, setoran Tahfidz, ujian jilid, dan target hafalan. Akses bersifat read-only. |

Aplikasi menerapkan autentikasi berbasis session, pembatasan akses berdasarkan peran dan relasi penugasan/keluarga, prepared statements PDO, serta proteksi CSRF pada operasi perubahan data.

## Teknologi

- PHP native dan PDO MySQL
- MySQL 8.0.16 atau lebih baru (pengembangan menggunakan MySQL 8.0)
- HTML, CSS, JavaScript
- Apache (XAMPP), DBeaver, dan Visual Studio Code

## Struktur proyek

```text
monitoring_qiroati/
├── admin/
├── assets/
├── auth/
├── config/
│   └── db.example.php
├── database/
│   └── monitoring_qiroati_tahfidz.sql
├── guru/
├── includes/
├── orang_tua/
├── progress/
├── tahfidz/
├── target/
├── ujian/
├── .gitignore
├── index.php
├── login.php
└── README.md
```

Database terdiri dari 12 tabel: `pengguna`, `admin`, `guru`, `orang_tua`, `kelompok_qiroati`, `siswa`, `surat`, `ayat`, `target_hafalan`, `progress_qiroati`, `setoran_tahfidz`, dan `ujian_jilid`.

## Panduan instalasi lokal

### 1. Persiapan

Instal XAMPP dengan PHP 8.x dan ekstensi `pdo_mysql`, serta MySQL 8.0.16+. DBeaver dapat digunakan untuk mengelola database. Jalankan Apache dan satu layanan MySQL saja. Jika MySQL Server terpisah sudah berjalan pada port 3306, tidak perlu menjalankan MySQL dari XAMPP.

### 2. Salin proyek

Unduh repository melalui **Code → Download ZIP** atau clone menggunakan Git. Ekstrak atau salin isi repository ke:

```text
C:\xampp\htdocs\monitoring_qiroati
```

Pastikan `index.php` berada langsung di folder tersebut, bukan di dalam folder tambahan. Nama folder ini diperlukan oleh URL aplikasi saat ini.

### 3. Siapkan database

Buat database baru dan kosong menggunakan DBeaver atau MySQL client:

```sql
CREATE DATABASE monitoring_qiroati_tahfidz
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE monitoring_qiroati_tahfidz;
```

Pilih database tersebut sebagai database aktif, lalu jalankan seluruh script `database/monitoring_qiroati_tahfidz.sql`. Script berisi struktur dan data demonstrasi fiktif. Jangan menjalankannya pada database yang sudah berisi data. Jika nama database tersebut sudah digunakan, buat database kosong dengan nama lain dan sesuaikan konfigurasi pada langkah berikutnya.

### 4. Konfigurasi koneksi

Salin `config/db.example.php` menjadi `config/db.php`. Sesuaikan host, port, nama database, username, dan password MySQL lokal. Jangan commit `config/db.php`.

### 5. Jalankan aplikasi

Buka `http://localhost/monitoring_qiroati/` melalui browser. Pilih **Masuk ke Portal** untuk login.

## Akun demonstrasi

| Peran | Username | Password |
| --- | --- | --- |
| Admin | `admin01` | `DemoPBL2026!` |
| Guru | `guru01` | `DemoPBL2026!` |
| Orang Tua | `ortu01` | `DemoPBL2026!` |

Akun di atas hanya untuk database demonstrasi lokal. Password demo tidak boleh digunakan pada deployment publik.

## Alur demonstrasi

1. Login sebagai Guru dan tambahkan progress Qiroati untuk siswa yang menjadi penugasannya.
2. Login sebagai Admin dan periksa catatan baru pada menu monitoring.
3. Login sebagai Orang Tua terkait dan periksa perkembangan anak.
4. Ubah atau hapus catatan melalui Portal Guru dan periksa perubahan pada kedua portal lainnya.

## Keamanan dan privasi

Repository tidak boleh berisi konfigurasi database asli, backup privat, data pribadi siswa, maupun kredensial produksi. Data SQL yang disediakan merupakan data demonstrasi. Aplikasi dikembangkan untuk kebutuhan akademik dan memerlukan pengamanan serta pengujian tambahan sebelum digunakan dalam lingkungan produksi.

## Tim pengembang

Kelompok 9 — Project Based Learning Basis Data.

<!-- Tambahkan nama dan NIM anggota kelompok yang telah menyetujui publikasi informasi tersebut. -->
