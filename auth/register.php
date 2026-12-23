<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/layout.php';

if (is_logged_in()) {
    redirect('../pages/dashboard.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $error = 'Username harus 3–50 karakter, hanya huruf, angka, atau garis bawah.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $existing = db_select('SELECT id FROM users WHERE username = ? LIMIT 1', 's', [$username]);
        if (count($existing) > 0) {
            $error = 'Username sudah digunakan. Pilih username lain.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            db_execute('INSERT INTO users (username, password) VALUES (?, ?)', 'ss', [$username, $hash]);
            set_flash('success', 'Akun berhasil dibuat. Silakan login.');
            redirect('login.php');
        }
    }
}

render_header('Register', 'register', '../');
?>
<div class="card auth-card">
    <div class="card-header">
        <h2>Register</h2>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="register.php" class="form-grid">
        <?php csrf_field(); ?>
        <div class="form-group full">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus>
        </div>
        <div class="form-group full">
            <label for="password">Password <span class="hint">(minimal 6 karakter)</span></label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group full">
            <label for="confirm_password">Konfirmasi Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        <div class="form-group full form-actions">
            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </div>
    </form>

    <p class="text-muted">Sudah punya akun? <a href="login.php">Login di sini</a></p>
</div>
<?php
render_footer();
