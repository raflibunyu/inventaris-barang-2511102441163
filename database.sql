-- =========================================================
-- Database: Sistem Manajemen Inventaris Barang
-- Impor file ini melalui phpMyAdmin / MySQL CLI sebelum menjalankan aplikasi
-- =========================================================

CREATE DATABASE IF NOT EXISTS inventaris_barang
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE inventaris_barang;

-- Tabel pengguna (autentikasi)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel kategori (tabel induk berelasi)
CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel barang (tabel anak berelasi dengan kategori)
CREATE TABLE IF NOT EXISTS barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(50) NOT NULL UNIQUE,
    nama_barang VARCHAR(150) NOT NULL,
    id_kategori INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    gambar VARCHAR(255) DEFAULT NULL,
    keterangan VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_barang_kategori FOREIGN KEY (id_kategori)
        REFERENCES kategori (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_barang_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

-- Tabel riwayat pencatatan stok masuk / keluar
CREATE TABLE IF NOT EXISTS mutasi_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT NOT NULL,
    jenis ENUM('masuk', 'keluar') NOT NULL,
    jumlah INT NOT NULL,
    keterangan VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mutasi_barang FOREIGN KEY (barang_id)
        REFERENCES barang (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_mutasi_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;

-- =========================================================
-- Data contoh
-- Akun demo: admin / admin123 (password sudah di-hash dengan password_hash)
-- =========================================================

INSERT INTO users (username, password) VALUES
    ('admin', '$2y$12$aINpwG8OcB6AZ2pOSTKY6.fD0C/Se6ceR2XVlXTtDeoj/4UeyL/Be');

INSERT INTO kategori (id, nama_kategori) VALUES
    (1, 'Elektronik'),
    (2, 'Furnitur'),
    (3, 'Alat Tulis'),
    (4, 'Peralatan');

INSERT INTO barang (id, kode_barang, nama_barang, id_kategori, stok, gambar, keterangan) VALUES
    (1, 'BRG-001', 'Laptop Dell Inspiron 14', 1, 12, NULL, 'Unit siap pakai'),
    (2, 'BRG-002', 'Mouse Wireless Logitech', 1, 4, NULL, 'Stok menipis'),
    (3, 'BRG-003', 'Kursi Kantor Ergonomis', 2, 8, NULL, 'Ruang gudang A'),
    (4, 'BRG-004', 'Meja Kerja Kayu', 2, 0, NULL, 'Menunggu restock'),
    (5, 'BRG-005', 'Pena Gel Hitam', 3, 45, NULL, 'Box penyimpanan 01'),
    (6, 'BRG-006', 'Kertas A4 80 gram', 3, 3, NULL, 'Stok menipis'),
    (7, 'BRG-007', 'Proyektor Epson', 4, 6, NULL, 'Ruang rapat utama'),
    (8, 'BRG-008', 'Kunci Pas Set 12 pcs', 4, 15, NULL, 'Rak perkakas');

-- Mutasi konsisten dengan kolom stok pada tabel barang
INSERT INTO mutasi_stok (barang_id, jenis, jumlah, keterangan, created_at) VALUES
    (1, 'masuk',  12, 'Stok awal',                 '2026-01-10 09:00:00'),
    (2, 'masuk',   6, 'Pembelian supplier',        '2026-01-11 10:15:00'),
    (2, 'keluar',  2, 'Permintaan bagian IT',      '2026-01-15 14:30:00'),
    (3, 'masuk',   8, 'Stok awal',                 '2026-01-12 08:45:00'),
    (4, 'masuk',   5, 'Stok awal',                 '2026-01-12 11:00:00'),
    (4, 'keluar',  5, 'Dipakai ruang rapat',       '2026-01-18 16:00:00'),
    (5, 'masuk',  45, 'Stok awal',                 '2026-01-13 09:20:00'),
    (6, 'masuk',  10, 'Stok awal',                 '2026-01-14 13:10:00'),
    (6, 'keluar',  7, 'Pemakaian administrasi',    '2026-01-19 15:25:00'),
    (7, 'masuk',   6, 'Stok awal',                 '2026-01-16 10:00:00'),
    (8, 'masuk',  15, 'Stok awal',                 '2026-01-17 11:30:00');
