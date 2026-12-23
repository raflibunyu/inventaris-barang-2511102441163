<?php
declare(strict_types=1);

// Konfigurasi koneksi database MySQL (XAMPP / Laragon default)
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'inventaris_barang';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    die('Koneksi database gagal. Pastikan Apache & MySQL sudah berjalan dan database <strong>inventaris_barang</strong> sudah diimpor dari <code>database.sql</code>.');
}

/**
 * Menjalankan query SELECT dengan Prepared Statement.
 * Selalu mengembalikan array berisi baris asosiatif.
 */
function db_select(string $sql, string $types = '', array $params = []): array {
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

/**
 * Menjalankan query INSERT / UPDATE / DELETE dengan Prepared Statement.
 * Mengembalikan jumlah baris yang terpengaruh.
 */
function db_execute(string $sql, string $types = '', array $params = []): int {
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

/** Escaping output untuk mencegah XSS. */
function e(string|int|float|null $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirect ke halaman lain. */
function redirect(string $location): void {
    header('Location: ' . $location);
    exit;
}

/** Pesan flash singgal di session. */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function flash_message(): void {
    $flash = get_flash();
    if ($flash === null) {
        return;
    }
    echo '<div class="alert alert-' . e($flash['type']) . '" role="alert">' . e($flash['message']) . '</div>';
}

/** Token CSRF untuk seluruh form POST. */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): void {
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('Token keamanan tidak valid. Silakan muat ulang halaman.');
    }
}

/** Status ketersediaan barang turunan dari stok (tidak disimpan ganda di DB). */
function status_stok(int $stok): array {
    if ($stok <= 0) {
        return ['label' => 'Habis', 'class' => 'badge-danger'];
    }
    if ($stok <= 5) {
        return ['label' => 'Menipis', 'class' => 'badge-warning'];
    }
    return ['label' => 'Tersedia', 'class' => 'badge-success'];
}

/** Validasi dan unggah gambar barang. Mengembalikan nama file atau null. */
function upload_gambar(array $file): ?string {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah file (kode error: ' . (int) $file['error'] . ').');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format file tidak diizinkan. Gunakan JPG, PNG, atau GIF.');
    }
    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('File bukan gambar yang valid.');
    }

    $extStr = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($extStr, ['jpg', 'jpeg', 'png', 'gif'], true)) {
        throw new RuntimeException('Ekstensi file tidak diizinkan. Gunakan JPG, PNG, atau GIF.');
    }

    $dir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $namaFile = 'barang_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $namaFile)) {
        throw new RuntimeException('Gagal menyimpan file gambar ke folder uploads.');
    }
    return $namaFile;
}

/** Menghapus file gambar lama dari folder uploads dengan aman. */
function hapus_gambar(?string $namaFile): void {
    if ($namaFile === null || $namaFile === '') {
        return;
    }
    $dir = realpath(__DIR__ . '/../assets/uploads');
    $path = realpath(__DIR__ . '/../assets/uploads/' . basename($namaFile));
    if ($dir !== false && $path !== false && str_starts_with($path, $dir . DIRECTORY_SEPARATOR) && is_file($path)) {
        @unlink($path);
    }
}
