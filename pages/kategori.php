<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/layout.php';

require_login('../');

$error = '';
$editId = 0;
$namaKategori = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = (string) ($_POST['aksi'] ?? '');
    $namaKategori = trim((string) ($_POST['nama_kategori'] ?? ''));

    if ($aksi === 'simpan') {
        $editId = (int) ($_POST['id'] ?? 0);
        if ($namaKategori === '' || mb_strlen($namaKategori) > 100) {
            $error = 'Nama kategori wajib diisi dan maksimal 100 karakter.';
        } else {
            try {
                if ($editId > 0) {
                    $ada = db_select('SELECT id FROM kategori WHERE id = ? LIMIT 1', 'i', [$editId]);
                    if (count($ada) === 0) {
                        $error = 'Kategori yang diedit tidak ditemukan.';
                    } else {
                        $duplikat = db_select('SELECT id FROM kategori WHERE nama_kategori = ? AND id <> ? LIMIT 1', 'si', [$namaKategori, $editId]);
                        if (count($duplikat) > 0) {
                            $error = 'Nama kategori sudah digunakan.';
                        } else {
                            db_execute('UPDATE kategori SET nama_kategori = ? WHERE id = ?', 'si', [$namaKategori, $editId]);
                            set_flash('success', 'Kategori berhasil diperbarui.');
                            redirect('kategori.php');
                        }
                    }
                } else {
                    $duplikat = db_select('SELECT id FROM kategori WHERE nama_kategori = ? LIMIT 1', 's', [$namaKategori]);
                    if (count($duplikat) > 0) {
                        $error = 'Nama kategori sudah digunakan.';
                    } else {
                        db_execute('INSERT INTO kategori (nama_kategori) VALUES (?)', 's', [$namaKategori]);
                        set_flash('success', 'Kategori berhasil ditambahkan.');
                        redirect('kategori.php');
                    }
                }
            } catch (mysqli_sql_exception $ex) {
                $error = 'Gagal menyimpan kategori: ' . $ex->getMessage();
            }
        }
    } elseif ($aksi === 'hapus') {
        $hapusId = (int) ($_POST['id'] ?? 0);
        try {
            db_execute('DELETE FROM kategori WHERE id = ?', 'i', [$hapusId]);
            set_flash('success', 'Kategori berhasil dihapus.');
        } catch (mysqli_sql_exception $ex) {
            set_flash('danger', 'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.');
        }
        redirect('kategori.php');
    }
} elseif (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $target = db_select('SELECT id, nama_kategori FROM kategori WHERE id = ? LIMIT 1', 'i', [$editId]);
    if (count($target) === 1) {
        $namaKategori = $target[0]['nama_kategori'];
    } else {
        $editId = 0;
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT k.id, k.nama_kategori, k.created_at, COUNT(b.id) AS jumlah_barang
        FROM kategori k
        LEFT JOIN barang b ON b.id_kategori = k.id
        WHERE 1 = 1';
$types = '';
$params = [];
if ($q !== '') {
    $sql .= ' AND k.nama_kategori LIKE ?';
    $types = 's';
    $params = ['%' . $q . '%'];
}
$sql .= ' GROUP BY k.id, k.nama_kategori, k.created_at ORDER BY k.nama_kategori ASC';
$kategoriList = db_select($sql, $types, $params);

render_header('Kategori', 'kategori', '../');
?>
<div class="page-head">
    <div>
        <h1>Kelola Kategori</h1>
        <p>Kategori berelasi dengan tabel barang (CRUD lengkap pada 2 tabel).</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="dashboard.php">Kembali ke Dashboard</a>
    </div>
</div>

<div class="layout-two-col">
    <div class="card">
        <div class="card-header">
            <h2>Daftar Kategori</h2>
        </div>

        <form method="get" action="kategori.php" class="filter-bar">
            <div class="form-group">
                <label for="q">Cari Kategori</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama kategori...">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Cari</button>
                <a class="btn btn-secondary" href="kategori.php">Reset</a>
            </div>
        </form>

        <div class="table-wrap" style="margin-top: 16px;">
            <table>
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th>Jumlah Barang</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($kategoriList) === 0): ?>
                        <tr><td colspan="3" class="empty-state">Tidak ada kategori.</td></tr>
                    <?php else: ?>
                        <?php foreach ($kategoriList as $row): ?>
                            <tr>
                                <td><strong><?= e($row['nama_kategori']) ?></strong></td>
                                <td><span class="badge badge-info"><?= (int) $row['jumlah_barang'] ?> barang</span></td>
                                <td>
                                    <div class="cell-actions">
                                        <a class="btn btn-secondary btn-sm" href="kategori.php?edit=<?= (int) $row['id'] ?>">Edit</a>
                                        <form method="post" action="kategori.php" onsubmit="return confirm('Hapus kategori ini?');">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2><?= $editId > 0 ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="kategori.php" class="form-grid">
            <?php csrf_field(); ?>
            <input type="hidden" name="aksi" value="simpan">
            <?php if ($editId > 0): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>

            <div class="form-group full">
                <label for="nama_kategori">Nama Kategori</label>
                <input type="text" id="nama_kategori" name="nama_kategori" value="<?= e($namaKategori) ?>" placeholder="Contoh: Elektronik" required>
            </div>
            <div class="form-group full form-actions">
                <button type="submit" class="btn btn-primary"><?= $editId > 0 ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
                <?php if ($editId > 0): ?>
                    <a class="btn btn-secondary" href="kategori.php">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php
render_footer();
