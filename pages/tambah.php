<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/layout.php';

require_login('../');

$kategoriList = db_select('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
$error = '';
$old = ['kode_barang' => '', 'nama_barang' => '', 'id_kategori' => '', 'stok_awal' => '0', 'keterangan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old = [
        'kode_barang' => trim((string) ($_POST['kode_barang'] ?? '')),
        'nama_barang' => trim((string) ($_POST['nama_barang'] ?? '')),
        'id_kategori' => (string) ($_POST['id_kategori'] ?? ''),
        'stok_awal'   => trim((string) ($_POST['stok_awal'] ?? '0')),
        'keterangan'  => trim((string) ($_POST['keterangan'] ?? '')),
    ];

    if ($old['kode_barang'] === '' || $old['nama_barang'] === '' || $old['id_kategori'] === '') {
        $error = 'Kode barang, nama barang, dan kategori wajib diisi.';
    } elseif (!ctype_digit($old['id_kategori'])) {
        $error = 'Kategori tidak valid.';
    } elseif (!ctype_digit($old['stok_awal']) || (int) $old['stok_awal'] < 0) {
        $error = 'Stok awal harus berupa angka bulat yang tidak negatif.';
    } else {
        $adaKategori = db_select('SELECT id FROM kategori WHERE id = ? LIMIT 1', 'i', [(int) $old['id_kategori']]);
        $adaKode = db_select('SELECT id FROM barang WHERE kode_barang = ? LIMIT 1', 's', [$old['kode_barang']]);
        if (count($adaKategori) === 0) {
            $error = 'Kategori tidak ditemukan.';
        } elseif (count($adaKode) > 0) {
            $error = 'Kode barang sudah digunakan. Gunakan kode lain.';
        } else {
            $namaGambar = null;
            try {
                $namaGambar = upload_gambar($_FILES['gambar'] ?? []);
                $conn->begin_transaction();

                db_execute(
                    'INSERT INTO barang (kode_barang, nama_barang, id_kategori, stok, gambar, keterangan)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    'ssiiss',
                    [
                        $old['kode_barang'],
                        $old['nama_barang'],
                        (int) $old['id_kategori'],
                        (int) $old['stok_awal'],
                        $namaGambar,
                        $old['keterangan'] !== '' ? $old['keterangan'] : null,
                    ]
                );
                $barangId = (int) $conn->insert_id;

                if ((int) $old['stok_awal'] > 0) {
                    db_execute(
                        'INSERT INTO mutasi_stok (barang_id, jenis, jumlah, keterangan) VALUES (?, ?, ?, ?)',
                        'isis',
                        [$barangId, 'masuk', (int) $old['stok_awal'], 'Stok awal barang']
                    );
                }

                $conn->commit();
                set_flash('success', 'Barang berhasil ditambahkan.');
                redirect('dashboard.php');
            } catch (Throwable $ex) {
                if ($conn->in_transaction) {
                    $conn->rollback();
                }
                if (!empty($namaGambar)) {
                    hapus_gambar($namaGambar);
                }
                $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Gagal menyimpan data barang: ' . $ex->getMessage();
            }
        }
    }
}

render_header('Tambah Barang', 'tambah', '../');
?>
<div class="page-head">
    <div>
        <h1>Tambah Barang</h1>
        <p>Tambahkan barang baru beserta kategori dan foto (opsional).</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="dashboard.php">Kembali ke Dashboard</a>
    </div>
</div>

<div class="card">
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="tambah.php" enctype="multipart/form-data" class="form-grid">
        <?php csrf_field(); ?>

        <div class="form-group">
            <label for="kode_barang">Kode Barang</label>
            <input type="text" id="kode_barang" name="kode_barang" value="<?= e($old['kode_barang']) ?>" placeholder="Contoh: BRG-001" required>
        </div>
        <div class="form-group">
            <label for="nama_barang">Nama Barang</label>
            <input type="text" id="nama_barang" name="nama_barang" value="<?= e($old['nama_barang']) ?>" placeholder="Contoh: Laptop Dell" required>
        </div>
        <div class="form-group">
            <label for="id_kategori">Kategori</label>
            <select id="id_kategori" name="id_kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>" <?= $old['id_kategori'] === (string) $kat['id'] ? 'selected' : '' ?>>
                        <?= e($kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="stok_awal">Stok Awal</label>
            <input type="number" id="stok_awal" name="stok_awal" min="0" step="1" value="<?= e($old['stok_awal']) ?>" required>
        </div>
        <div class="form-group">
            <label for="gambar">Foto Barang <span class="hint">(JPG/PNG/GIF, maks. 2 MB)</span></label>
            <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/gif">
        </div>
        <div class="form-group">
            <label for="keterangan">Keterangan <span class="hint">(opsional)</span></label>
            <input type="text" id="keterangan" name="keterangan" value="<?= e($old['keterangan']) ?>" placeholder="Lokasi, kondisi, atau catatan singkat">
        </div>

        <div class="form-group full form-actions">
            <button type="submit" class="btn btn-primary">Simpan Barang</button>
            <a class="btn btn-secondary" href="dashboard.php">Batal</a>
        </div>
    </form>
</div>
<?php
render_footer();
