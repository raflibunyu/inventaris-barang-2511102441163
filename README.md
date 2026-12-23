# Sistem Manajemen Inventaris Barang

## Judul Proyek
Sistem Manajemen Inventaris Barang — Tugas Proyek Pemrograman Web Dasar

## Deskripsi Singkat
Aplikasi web berbasis PHP Native dan MySQL untuk mencatat stok barang masuk/keluar, mengelola kategori barang, mencari dan memfilter data, mengunggah foto barang, serta memantau status ketersediaan (Tersedia, Menipis, Habis) secara otomatis. Seluruh halaman dilindungi autentikasi menggunakan `$_SESSION`.

## Teknologi
- HTML5 Semantik (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`)
- CSS3 Native (Flexbox, CSS Grid, Media Queries — tanpa framework)
- PHP Native (tanpa framework), `mysqli` dengan Prepared Statements
- MySQL / MariaDB
- `password_hash()`, `password_verify()`, `$_SESSION`, `htmlspecialchars()`, CSRF token

## Struktur Folder
```text
project-web/
├── assets/
│   ├── css/
│   │   └── style.css        # Styling native & responsif
│   └── uploads/             # Folder penyimpanan gambar yang diunggah
├── config/
│   ├── koneksi.php          # Koneksi database & fungsi bantu (prepared statement, upload, CSRF)
│   ├── auth.php             # Pengelolaan session & proteksi halaman
│   └── layout.php           # Layout HTML5 semantik bersama
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── pages/
│   ├── dashboard.php        # Daftar barang, pencarian LIKE, filter kategori/status, ringkasan
│   ├── tambah.php           # Tambah barang + unggah gambar
│   ├── edit.php             # Ubah barang + ganti gambar
│   ├── hapus.php            # Hapus barang
│   ├── kategori.php         # CRUD kategori (tabel berelasi ke-2)
│   └── stok.php             # Pencatatan stok masuk/keluar & riwayat mutasi
├── database.sql             # File ekspor database (skema + data contoh)
├── index.php                # Halaman utama
└── README.md
```

## Cara Instalasi di Localhost

### XAMPP
1. Salin (copy) folder `project-web` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, lalu buat database bernama `inventaris_barang` (atau cukup impor `database.sql` karena file tersebut sudah berisi perintah `CREATE DATABASE`).
4. Pilih database `inventaris_barang` → **Import** → pilih `database.sql` → klik **Go**.
5. Pastikan pengaturan di `config/koneksi.php` sesuai XAMPP:
   - host: `localhost`
   - user: `root`
   - password: `` (kosong)
   - database: `inventaris_barang`
6. Buka di browser: `http://localhost/project-web/`
7. Pastikan folder `assets/uploads/` dapat ditulis (writable) agar unggah foto berhasil.

### Laragon (alternatif)
1. Salin folder `project-web` ke `C:\laragon\www\`.
2. Jalankan Laragon, buka menu **Database → phpMyAdmin**, impor `database.sql`.
3. Sesuaikan password MySQL di `config/koneksi.php` bila diperlukan.
4. Buka `http://project-web.test/` (atau klik tombol **Web** pada Laragon).

## Akun Demo
- **Username:** `admin`
- **Password:** `admin123`

> Akun lain dapat dibuat melalui halaman **Register**. Password disimpan dalam bentuk hash dengan `password_hash()`.

## Fitur Utama
- Register, Login, Logout dengan `$_SESSION`, `password_hash()`, dan `password_verify()`
- Proteksi seluruh halaman `pages/` terhadap akses tanpa login
- CRUD lengkap pada **2 tabel yang saling berelasi** (`kategori` ↔ `barang`), ditambah pencatatan `mutasi_stok`
- Pencarian data dengan query SQL `LIKE` (kode/nama barang) serta filter kategori & status ketersediaan
- Unggah foto barang (JPG/PNG/GIF, maksimal 2 MB) dengan validasi MIME, ekstensi, ukuran, dan verifikasi gambar asli
- Pencatatan stok masuk/keluar dengan riwayat mutasi dan penyesuaian stok otomatis
- Keamanan dasar: Prepared Statements untuk seluruh query, `htmlspecialchars()` pada output, token CSRF pada form POST
