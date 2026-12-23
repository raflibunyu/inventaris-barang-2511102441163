<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/layout.php';

require_login('../');

// Ringkasan stok
$stats = db_select(
    'SELECT COUNT(*) AS total_jenis,
            COALESCE(SUM(stok), 0) AS total_stok,
            COALESCE(SUM(CASE WHEN stok BETWEEN 1 AND 5 THEN 1 ELSE 0 END), 0) AS menipis,
            COALESCE(SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END), 0) AS habis
     FROM barang'
)[0];

// Daftar kategori untuk dropdown filter
$kategoriList = db_select('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC');

// Pencarian (query SQL LIKE) & filter kategori/status
$q = trim((string) ($_GET['q'] ?? ''));
$filterKategori = (string) ($_GET['kategori'] ?? '');
$filterStatus = (string) ($_GET['status'] ?? '');

$sql = 'SELECT b.id, b.kode_barang, b.nama_barang, b.id_kategori, b.stok, b.gambar, b.keterangan,
               k.nama_kategori
        FROM barang b
        INNER JOIN kategori k ON b.id_kategori = k.id
        WHERE 1 = 1';
$types = '';
$params = [];

if ($q !== '') {
    $sql .= ' AND (b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'ss';
    $params[] = $like;
    $params[] = $like;
}
if ($filterKategori !== '' && ctype_digit($filterKategori)) {
    $sql .= ' AND b.id_kategori = ?';
    $types .= 'i';
    $params[] = (int) $filterKategori;
}
$sql .= ' ORDER BY b.id DESC';

$barangList = db_select($sql, $types, $params);

if (in_array($filterStatus, ['Tersedia', 'Menipis', 'Habis'], true)) {
    $barangList = array_values(array_filter(
        $barangList,
        fn(array $row): bool => status_stok((int) $row['stok'])['label'] === $filterStatus
    ));
}

render_header('Dashboard', 'dashboard', '../');
?>
<div class="page-head">
    <div>
        <h1>Dashboard Inventaris</h1>
        <p>Ringkasan stok, pencarian, filter, dan pengelolaan data barang.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="tambah.php">+ Tambah Barang</a>
        <a class="btn btn-secondary" href="kategori.php">Kelola Kategori</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Total Jenis Barang</span>
        <span class="stat-value"><?= (int) $stats['total_jenis'] ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Stok</span>
        <span class="stat-value"><?= (int) $stats['total_stok'] ?></span>
    </div>
    <div class="stat-card stat-warning">
        <span class="stat-label">Stok Menipis (1–5)</span>
        <span class="stat-value"><?= (int) $stats['menipis'] ?></span>
    </div>
    <div class="stat-card stat-danger">
        <span class="stat-label">Stok Habis</span>
        <span class="stat-value"><?= (int) $stats['habis'] ?></span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Daftar Barang</h2>
        <span class="text-muted"><?= count($barangList) ?> data ditampilkan</span>
    </div>

    <form method="get" action="dashboard.php" class="filter-bar">
        <div class="form-group">
            <label for="q">Pencarian</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Kode atau nama barang...">
        </div>
        <div class="form-group">
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>" <?= $filterKategori === (string) $kat['id'] ? 'selected' : '' ?>>
                        <?= e($kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="status">Status Ketersediaan</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                <?php foreach (['Tersedia', 'Menipis', 'Habis'] as $opsiStatus): ?>
                    <option value="<?= e($opsiStatus) ?>" <?= $filterStatus === $opsiStatus ? 'selected' : '' ?>>
                        <?= e($opsiStatus) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            <a class="btn btn-secondary" href="dashboard.php">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Gambar</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($barangList) === 0): ?>
                    <tr>
                        <td colspan="7" class="empty-state">Tidak ada data barang yang cocok.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($barangList as $row): ?>
                        <?php
                            $status = status_stok((int) $row['stok']);
                            $gambar = (string) ($row['gambar'] ?? '');
                            $gambarPath = __DIR__ . '/../assets/uploads/' . basename($gambar);
                        ?>
                        <tr>
                            <td>
                                <?php if ($gambar !== '' && is_file($gambarPath)): ?>
                                    <img class="thumbs" src="../assets/uploads/<?= e($gambar) ?>" alt="Foto <?= e($row['nama_barang']) ?>">
                                <?php else: ?>
                                    <span class="thumb-placeholder" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $row['nama_barang'], 0, 1))) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($row['kode_barang']) ?></td>
                            <td>
                                <strong><?= e($row['nama_barang']) ?></strong>
                                <?php if (!empty($row['keterangan'])): ?>
                                    <br><small class="text-muted"><?= e($row['keterangan']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($row['nama_kategori']) ?></td>
                            <td><strong><?= (int) $row['stok'] ?></strong></td>
                            <td><span class="badge <?= e($status['class']) ?>"><?= e($status['label']) ?></span></td>
                            <td>
                                <div class="cell-actions">
                                    <a class="btn btn-success btn-sm" href="stok.php?barang_id=<?= (int) $row['id'] ?>">Stok</a>
                                    <a class="btn btn-secondary btn-sm" href="edit.php?id=<?= (int) $row['id'] ?>">Edit</a>
                                    <form method="post" action="hapus.php" onsubmit="return confirm('Hapus barang ini beserta riwayat stoknya?');">
                                        <?php csrf_field(); ?>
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
<?php
render_footer();
