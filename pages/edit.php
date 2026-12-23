<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/layout.php';

require_login('../');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$barang = db_select('SELECT * FROM barang WHERE id = ? LIMIT 1', 'i', [$id]);
if (count($barang) === 0) {
    set_flash('danger', 'Data barang tidak ditemukan.');
    redirect('dashboard.php');
}
$barang = $barang[0];

$kategoriList = db_select('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
$error = '';
$old = $barang;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old = [
        'kode_barang' => trim((string) ($_POST['kode_barang'] ?? '')),
        'nama_barang' => trim((string) ($_POST['nama_barang'] ?? '')),
        'id_kategori' => (string) ($_POST['id_kategori'] ?? ''),
        'keterangan'  => trim((string) ($_POST['keterangan'] ?? '')),
        'gambar'      => $barang['gambar'],
    ];

    if ($old['kode_barang'] === '' || $old['nama_barang'] === '' || $old['id_kategori'] === '') {
        $error = 'Kode barang, nama barang, dan kategori wajib diisi.';
    } elseif (!ctype_digit($old['id_kategori'])) {
        $error = 'Kategori tidak valid.';
    } else {
        $adaKategori = db_select('SELECT id FROM kategori WHERE id = ? LIMIT 1', 'i', [(int) $old['id_kategori']]);
        $adaKode = db_select('SELECT id FROM barang WHERE kode_barang = ? AND id <> ? LIMIT 1', 'si', [$old['kode_barang'], $id]);
        if (count($adaKategori) === 0) {
            $error = 'Kategori tidak ditemukan.';
        } elseif (count($adaKode) > 0) {
            $error = 'Kode barang sudah digunakan barang lain.';
        } else {
            $namaBaru = null;
            try {
                $namaBaru = upload_gambar($_FILES['gambar'] ?? []);
                $gambarFinal = $namaBaru ?? $barang['gambar'];

                db_execute(
                    'UPDATE barang SET kode_barang = ?, nama_barang = ?, id_kategori = ?, gambar = ?, keterangan = ? WHERE id = ?',
                    'ssissi',
                    [
                        $old['kode_barang'],
                        $old['nama_barang'],
                        (int) $old['id_kategori'],
                        $gambarFinal,
                        $old['keterangan'] !== '' ? $old['keterangan'] : null,
                        $id,
                    ]
                );

                if ($namaBaru !== null) {
                    hapus_gambar($barang['gambar']);
                }
                set_flash('success', 'Data barang berhasil diperbarui.');
                redirect('dashboard.php');
            } catch (Throwable $ex) {
                if ($namaBaru !== null) {
                    hapus_gambar($namaBaru);
                }
                $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Gagal memperbarui data: ' . $ex->getMessage();
            }
        }
    }
}

render_header('Edit Barang', 'tambah', '../');
?>
<div class="page-head">
    <div>
        <h1>Edit Barang</h1>
        <p>Perbarui informasi barang. Perubahan jumlah stok dilakukan melalui menu Stok Masuk/Keluar.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="dashboard.php">Kembali ke Dashboard</a>
    </div>
</div>

<div class="card">
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="edit.php" enctype="multipart/form-data" class="form-grid">
        <?php csrf_field(); ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">

        <div class="form-group">
            <label for="kode_barang">Kode Barang</label>
            <input type="text" id="kode_barang" name="kode_barang" value="<?= e($old['kode_barang']) ?>" required>
        </div>
        <div class="form-group">
            <label for="nama_barang">Nama Barang</label>
            <input type="text" id="nama_barang" name="nama_barang" value="<?= e($old['nama_barang']) ?>" required>
        </div>
        <div class="form-group">
            <label for="id_kategori">Kategori</label>
            <select id="id_kategori" name="id_kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>" <?= (string) $old['id_kategori'] === (string) $kat['id'] ? 'selected' : '' ?>>
                        <?= e($kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Stok Saat Ini</label>
            <input type="text" value="<?= (int) $barang['stok'] ?> (dikelola di menu Stok Masuk/Keluar)" disabled>
        </div>
        <div class="form-group">
            <label for="gambar">Ganti Foto Barang <span class="hint">(kosongkan jika tidak diganti)</span></label>
            <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/gif">
            <?php if (!empty($barang['gambar']) && is_file(__DIR__ . '/../assets/uploads/' . basename((string) $barang['gambar']))): ?>
                <img class="thumbs" src="../assets/uploads/<?= e($barang['gambar']) ?>" alt="Foto saat ini">
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="keterangan">Keterangan</label>
            <input type="text" id="keterangan" name="keterangan" value="<?= e($old['keterangan']) ?>">
        </div>

        <div class="form-group full form-actions">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a class="btn btn-secondary" href="dashboard.php">Batal</a>
        </div>
    </form>
</div>
<?php
render_footer();
