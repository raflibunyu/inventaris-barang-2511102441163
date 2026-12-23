<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/layout.php';

if (is_logged_in()) {
    redirect('pages/dashboard.php');
}

render_header('Beranda', 'beranda');
?>
<div class="hero">
    <h1>Sistem Manajemen Inventaris Barang</h1>
    <p>
        Aplikasi web untuk mencatat stok barang masuk dan keluar, mengelola kategori barang,
        serta memantau status ketersediaan secara rapi dan terorganisir.
    </p>
    <div class="hero-actions">
        <a class="btn btn-primary" href="auth/login.php">Login</a>
        <a class="btn btn-secondary" href="auth/register.php">Register Akun Baru</a>
    </div>
</div>

<div class="feature-grid">
    <article class="feature-card">
        <h3>Pencatatan Stok Masuk &amp; Keluar</h3>
        <p>Setiap perubahan stok tercatat sebagai riwayat mutasi sehingga jumlah stok selalu dapat ditelusuri.</p>
    </article>
    <article class="feature-card">
        <h3>Kategori &amp; Pencarian</h3>
        <p>Kelola kategori berelasi, cari barang berdasarkan kode atau nama, dan filter menurut kategori maupun status.</p>
    </article>
    <article class="feature-card">
        <h3>Status Ketersediaan</h3>
        <p>Status Tersedia, Menipis, atau Habis dihitung otomatis dari stok dengan tampilan yang responsif.</p>
    </article>
</div>
<?php
render_footer();
