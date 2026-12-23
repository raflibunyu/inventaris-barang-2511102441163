<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

require_once __DIR__ . '/koneksi.php';

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

/** Melindungi halaman dari akses tanpa login. */
function require_login(string $base = '../'): void {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        redirect($base . 'auth/login.php');
    }
}

function current_username(): string {
    return (string) ($_SESSION['username'] ?? '');
}
