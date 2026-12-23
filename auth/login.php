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

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $user = db_select('SELECT id, username, password FROM users WHERE username = ? LIMIT 1', 's', [$username]);
        if (count($user) === 1 && password_verify($password, $user[0]['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user[0]['id'];
            $_SESSION['username'] = $user[0]['username'];
            set_flash('success', 'Selamat datang, ' . $user[0]['username'] . '!');
            redirect('../pages/dashboard.php');
        }
        $error = 'Username atau password salah.';
    }
}

render_header('Login', 'login', '../');
?>
<div class="card auth-card">
    <div class="card-header">
        <h2>Login</h2>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" class="form-grid">
        <?php csrf_field(); ?>
        <div class="form-group full">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus>
        </div>
        <div class="form-group full">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group full form-actions">
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </div>
    </form>

    <p class="text-muted">Belum punya akun? <a href="register.php">Register di sini</a></p>
</div>
<?php
render_footer();
