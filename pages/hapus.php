<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

require_login('../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Metode tidak diizinkan.');
}

csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$barang = db_select('SELECT id, nama_barang, gambar FROM barang WHERE id = ? LIMIT 1', 'i', [$id]);

if (count($barang) === 0) {
    set_flash('danger', 'Data barang tidak ditemukan.');
    redirect('dashboard.php');
}

db_execute('DELETE FROM barang WHERE id = ?', 'i', [$id]);
hapus_gambar($barang[0]['gambar']);

set_flash('success', 'Barang "' . $barang[0]['nama_barang'] . '" berhasil dihapus.');
redirect('dashboard.php');
