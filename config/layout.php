<?php
declare(strict_types=1);

/** Membuka layout HTML5 semantik (header, nav, main, section). */
function render_header(string $title, string $active = '', string $base = ''): void {
    $appName = 'Inventaris Barang';
    $navItems = is_logged_in()
        ? [
            'dashboard' => ['label' => 'Dashboard', 'url' => $base . 'pages/dashboard.php'],
            'tambah'    => ['label' => 'Tambah Barang', 'url' => $base . 'pages/tambah.php'],
            'stok'      => ['label' => 'Stok Masuk/Keluar', 'url' => $base . 'pages/stok.php'],
            'kategori'  => ['label' => 'Kategori', 'url' => $base . 'pages/kategori.php'],
        ]
        : [
            'beranda'  => ['label' => 'Beranda', 'url' => $base . 'index.php'],
            'login'    => ['label' => 'Login', 'url' => $base . 'auth/login.php'],
            'register' => ['label' => 'Register', 'url' => $base . 'auth/register.php'],
        ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> — <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e($base) ?><?= is_logged_in() ? 'pages/dashboard.php' : 'index.php' ?>">
            <span class="brand-icon" aria-hidden="true">IB</span>
            <span><?= e($appName) ?></span>
        </a>

        <nav class="site-nav" aria-label="Navigasi utama">
            <ul class="nav-list">
                <?php foreach ($navItems as $key => $item): ?>
                    <li>
                        <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= e($item['url']) ?>">
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <?php if (is_logged_in()): ?>
            <div class="header-user">
                <span class="user-name"><?= e(current_username()) ?></span>
                <form method="post" action="<?= e($base) ?>auth/logout.php">
                    <?php csrf_field(); ?>
                    <button type="submit" class="btn btn-ghost-light">Logout</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>

<main class="container site-main">
    <?php flash_message(); ?>
    <section class="page-section">
    <?php
}

/** Menutup section, main, dan menampilkan footer. */
function render_footer(): void {
    ?>
    </section>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <span>&copy; <?= date('Y') ?> Sistem Manajemen Inventaris Barang</span>
        <span>Pemrograman Web Dasar &middot; HTML5, CSS3 Native, PHP Native, MySQL</span>
    </div>
</footer>
</body>
</html>
    <?php
}
