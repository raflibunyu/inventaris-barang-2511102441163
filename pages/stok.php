<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/layout.php';

require_login('../');

$error = '';
$old = [
    'barang_id'  => (string) ($_GET['barang_id'] ?? ''),
    'jenis'      => 'masuk',
    'jumlah'     => '1',
    'keterangan' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'catat') {
        $old = [
            'barang_id'  => (string) ($_POST['barang_id'] ?? ''),
            'jenis'      => (string) ($_POST['jenis'] ?? 'masuk'),
            'jumlah'     => trim((string) ($_POST['jumlah'] ?? '')),
            'keterangan' => trim((string) ($_POST['keterangan'] ?? '')),
        ];

        if (!ctype_digit($old['barang_id']) || !in_array($old['jenis'], ['masuk', 'keluar'], true)
            || !ctype_digit($old['jumlah']) || (int) $old['jumlah'] <= 0) {
            $error = 'Barang, jenis mutasi, dan jumlah (angka bulat > 0) wajib diisi dengan benar.';
        } else {
            $barangId = (int) $old['barang_id'];
            $jumlah = (int) $old['jumlah'];
            try {
                $conn->begin_transaction();
                $barang = db_select('SELECT id, stok FROM barang WHERE id = ? FOR UPDATE', 'i', [$barangId]);
                if (count($barang) === 0) {
                    throw new RuntimeException('Barang tidak ditemukan.');
                }
                if ($old['jenis'] === 'keluar' && $jumlah > (int) $barang[0]['stok']) {
                    throw new RuntimeException('Stok keluar (' . $jumlah . ') melebihi stok tersedia (' . (int) $barang[0]['stok'] . ').');
                }

                db_execute(
                    'INSERT INTO mutasi_stok (barang_id, jenis, jumlah, keterangan) VALUES (?, ?, ?, ?)',
                    'isis',
                    [$barangId, $old['jenis'], $jumlah, $old['keterangan'] !== '' ? $old['keterangan'] : null]
                );
                $operator = $old['jenis'] === 'masuk' ? '+' : '-';
                db_execute('UPDATE barang SET stok = stok ' . $operator . ' ? WHERE id = ?', 'ii', [$jumlah, $barangId]);

                $conn->commit();
                set_flash('success', 'Stok ' . $old['jenis'] . ' sebanyak ' . $jumlah . ' berhasil dicatat.');
                redirect('stok.php');
            } catch (Throwable $ex) {
                if ($conn->in_transaction) {
                    $conn->rollback();
                }
                $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Gagal mencatat mutasi stok: ' . $ex->getMessage();
            }
        }
    } elseif ($aksi === 'hapus_mutasi') {
        $mutasiId = (int) ($_POST['id'] ?? 0);
        try {
            $conn->begin_transaction();
            $mutasi = db_select('SELECT id, barang_id, jenis, jumlah FROM mutasi_stok WHERE id = ? FOR UPDATE', 'i', [$mutasiId]);
            if (count($mutasi) === 0) {
                throw new RuntimeException('Riwayat mutasi tidak ditemukan.');
            }
            $m = $mutasi[0];
            $barang = db_select('SELECT id, stok FROM barang WHERE id = ? FOR UPDATE', 'i', [(int) $m['barang_id']]);
            if (count($barang) === 0) {
                throw new RuntimeException('Barang terkait tidak ditemukan.');
            }
            $jumlah = (int) $m['jumlah'];
            if ($m['jenis'] === 'masuk' && $jumlah > (int) $barang[0]['stok']) {
                throw new RuntimeException('Mutasi tidak dapat dibatalkan karena stok saat ini lebih kecil dari jumlah mutasi.');
            }

            db_execute('DELETE FROM mutasi_stok WHERE id = ?', 'i', [$mutasiId]);
            $operator = $m['jenis'] === 'masuk' ? '-' : '+';
            db_execute('UPDATE barang SET stok = stok ' . $operator . ' ? WHERE id = ?', 'ii', [$jumlah, (int) $m['barang_id']]);

            $conn->commit();
            set_flash('success', 'Riwayat mutasi dihapus dan stok disesuaikan.');
        } catch (Throwable $ex) {
            if ($conn->in_transaction) {
                $conn->rollback();
            }
            set_flash('danger', $ex->getMessage());
        }
        redirect('stok.php');
    }
}

$barangList = db_select(
    'SELECT b.id, b.kode_barang, b.nama_barang, b.stok, k.nama_kategori
     FROM barang b INNER JOIN kategori k ON b.id_kategori = k.id
     ORDER BY b.nama_barang ASC'
);

$filterBarang = (string) ($_GET['filter_barang'] ?? '');
$filterJenis = (string) ($_GET['filter_jenis'] ?? '');
$sql = 'SELECT m.id, m.jenis, m.jumlah, m.keterangan, m.created_at,
               b.kode_barang, b.nama_barang
        FROM mutasi_stok m
        INNER JOIN barang b ON m.barang_id = b.id
        WHERE 1 = 1';
$types = '';
$params = [];
if ($filterBarang !== '' && ctype_digit($filterBarang)) {
    $sql .= ' AND m.barang_id = ?';
    $types .= 'i';
    $params[] = (int) $filterBarang;
}
if (in_array($filterJenis, ['masuk', 'keluar'], true)) {
    $sql .= ' AND m.jenis = ?';
    $types .= 's';
    $params[] = $filterJenis;
}
$sql .= ' ORDER BY m.created_at DESC, m.id DESC';
$mutasiList = db_select($sql, $types, $params);

render_header('Stok Masuk/Keluar', 'stok', '../');
?>
<div class="page-head">
    <div>
        <h1>Pencatatan Stok Masuk &amp; Keluar</h1>
        <p>Setiap mutasi memperbarui stok barang secara otomatis dan tersimpan sebagai riwayat.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="dashboard.php">Kembali ke Dashboard</a>
    </div>
</div>

<div class="layout-two-col">
    <div class="card">
        <div class="card-header">
            <h2>Riwayat Mutasi</h2>
        </div>

        <form method="get" action="stok.php" class="filter-bar">
            <div class="form-group">
                <label for="filter_barang">Barang</label>
                <select id="filter_barang" name="filter_barang">
                    <option value="">Semua barang</option>
                    <?php foreach ($barangList as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= $filterBarang === (string) $b['id'] ? 'selected' : '' ?>>
                            <?= e($b['kode_barang']) ?> — <?= e($b['nama_barang']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="filter_jenis">Jenis</label>
                <select id="filter_jenis" name="filter_jenis">
                    <option value="">Semua jenis</option>
                    <option value="masuk" <?= $filterJenis === 'masuk' ? 'selected' : '' ?>>Masuk</option>
                    <option value="keluar" <?= $filterJenis === 'keluar' ? 'selected' : '' ?>>Keluar</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a class="btn btn-secondary" href="stok.php">Reset</a>
            </div>
        </form>

        <div class="table-wrap" style="margin-top: 16px;">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($mutasiList) === 0): ?>
                        <tr><td colspan="6" class="empty-state">Belum ada riwayat mutasi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($mutasiList as $m): ?>
                            <tr>
                                <td><?= e(date('d-m-Y H:i', strtotime((string) $m['created_at']))) ?></td>
                                <td><strong><?= e($m['nama_barang']) ?></strong><br><small class="text-muted"><?= e($m['kode_barang']) ?></small></td>
                                <td>
                                    <span class="badge <?= $m['jenis'] === 'masuk' ? 'badge-success' : 'badge-warning' ?>">
                                        <?= e(ucfirst((string) $m['jenis'])) ?>
                                    </span>
                                </td>
                                <td><strong><?= (int) $m['jumlah'] ?></strong></td>
                                <td><?= e($m['keterangan'] ?? '-') ?></td>
                                <td>
                                    <form method="post" action="stok.php" onsubmit="return confirm('Batalkan mutasi ini dan sesuaikan stok?');">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="aksi" value="hapus_mutasi">
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Batalkan</button>
                                    </form>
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
            <h2>Catat Mutasi Baru</h2>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="stok.php" class="form-grid">
            <?php csrf_field(); ?>
            <input type="hidden" name="aksi" value="catat">

            <div class="form-group full">
                <label for="barang_id">Barang</label>
                <select id="barang_id" name="barang_id" required>
                    <option value="">-- Pilih Barang --</option>
                    <?php foreach ($barangList as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= $old['barang_id'] === (string) $b['id'] ? 'selected' : '' ?>>
                            <?= e($b['kode_barang']) ?> — <?= e($b['nama_barang']) ?> (stok: <?= (int) $b['stok'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="jenis">Jenis Mutasi</label>
                <select id="jenis" name="jenis" required>
                    <option value="masuk" <?= $old['jenis'] === 'masuk' ? 'selected' : '' ?>>Stok Masuk</option>
                    <option value="keluar" <?= $old['jenis'] === 'keluar' ? 'selected' : '' ?>>Stok Keluar</option>
                </select>
            </div>
            <div class="form-group">
                <label for="jumlah">Jumlah</label>
                <input type="number" id="jumlah" name="jumlah" min="1" step="1" value="<?= e($old['jumlah']) ?>" required>
            </div>
            <div class="form-group full">
                <label for="keterangan">Keterangan <span class="hint">(opsional)</span></label>
                <input type="text" id="keterangan" name="keterangan" value="<?= e($old['keterangan']) ?>" placeholder="Contoh: Pembelian supplier / peminjaman">
            </div>
            <div class="form-group full form-actions">
                <button type="submit" class="btn btn-primary">Simpan Mutasi</button>
            </div>
        </form>
    </div>
</div>
<?php
render_footer();
