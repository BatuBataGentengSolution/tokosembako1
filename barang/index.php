<?php
session_start();
include '../config/koneksi.php';

/* =========================
   VALIDASI LOGIN
========================= */
if (!isset($_SESSION['login'])) {
    header("Location: ../auth/login.php");
    exit;
}

/* =========================
   CSRF TOKEN
========================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

/* =========================
   FLASH MESSAGE
========================= */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/* =========================
   STATISTIK BARANG
========================= */
$stat_query = mysqli_query($koneksi, "
    SELECT
        COUNT(*) AS total_jenis,
        COALESCE(SUM(stok), 0) AS total_stok,
        COALESCE(SUM(harga * stok), 0) AS total_nilai,
        SUM(CASE WHEN stok <= 5 THEN 1 ELSE 0 END) AS stok_menipis
    FROM barang
");
$stat = mysqli_fetch_assoc($stat_query);
$total_jenis  = (int)($stat['total_jenis'] ?? 0);
$total_stok   = (int)($stat['total_stok'] ?? 0);
$total_nilai  = (int)($stat['total_nilai'] ?? 0);
$stok_menipis = (int)($stat['stok_menipis'] ?? 0);

/* =========================
   FILTER, PENCARIAN & URUTAN
========================= */
$cari   = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? 'semua';
$urut   = $_GET['urut'] ?? 'terbaru';

$where  = [];
$params = [];
$types  = '';

if ($cari !== '') {
    $where[]  = "b.nama_barang LIKE ?";
    $params[] = "%{$cari}%";
    $types   .= 's';
}

if ($status === 'aman') {
    $where[] = "b.stok > 5";
} elseif ($status === 'menipis') {
    $where[] = "b.stok > 0 AND b.stok <= 5";
} elseif ($status === 'habis') {
    $where[] = "b.stok <= 0";
}

$order_map = [
    'terbaru'       => 'b.id_barang DESC',
    'nama_asc'      => 'b.nama_barang ASC',
    'nama_desc'     => 'b.nama_barang DESC',
    'harga_asc'     => 'b.harga ASC',
    'harga_desc'    => 'b.harga DESC',
    'stok_asc'      => 'b.stok ASC',
    'stok_desc'     => 'b.stok DESC',
];
$order_sql = $order_map[$urut] ?? 'b.id_barang DESC';

$sql = "
    SELECT
        b.id_barang,
        b.nama_barang,
        b.harga,
        b.stok,
        COUNT(dp.id_detail) AS jumlah_transaksi
    FROM barang b
    LEFT JOIN detail_penjualan dp ON dp.id_barang = b.id_barang
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " GROUP BY b.id_barang, b.nama_barang, b.harga, b.stok ORDER BY {$order_sql}";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$daftar_barang = [];
while ($row = mysqli_fetch_assoc($result)) {
    $daftar_barang[] = $row;
}
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Barang - Danish Jaya Motor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
body {
    background: #f1f5f9;
    font-family: 'Segoe UI', sans-serif;
}

/* =========================
   SIDEBAR
========================= */
.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    background: #0f172a;
    padding: 20px;
    overflow: auto;
}

.logo {
    text-align: center;
    margin-bottom: 35px;
}

.logo h2 {
    color: white;
    font-weight: bold;
}

.logo p {
    color: #cbd5e1;
    font-size: 14px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px;
    border-radius: 12px;
    margin-bottom: 10px;
    transition: 0.3s;
}

.sidebar a:hover {
    background: #1e293b;
}

.sidebar a.active {
    background: #2563eb;
}

/* =========================
   CONTENT
========================= */
.content {
    margin-left: 260px;
    padding: 30px;
}

.page-header {
    background: linear-gradient(135deg, #0f172a, #1e293b);
    color: white;
    border-radius: 22px;
    padding: 28px 32px;
    margin-bottom: 28px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.page-header h1 {
    font-size: 28px;
    font-weight: bold;
    margin: 0;
}

.page-header p {
    margin: 6px 0 0;
    color: #cbd5e1;
    font-size: 15px;
}

/* =========================
   STAT CARDS
========================= */
.card-stat {
    border: none;
    border-radius: 20px;
    padding: 22px 24px;
    color: white;
    position: relative;
    overflow: hidden;
    transition: 0.3s;
    height: 100%;
}

.card-stat:hover {
    transform: translateY(-4px);
}

.card-stat i {
    position: absolute;
    right: 18px;
    bottom: 12px;
    font-size: 54px;
    opacity: 0.2;
}

.card-stat h6 {
    font-size: 14px;
    opacity: 0.9;
    margin-bottom: 8px;
}

.card-stat h2, .card-stat h4 {
    font-weight: bold;
    margin: 0;
}

.bg1 { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
.bg2 { background: linear-gradient(135deg, #10b981, #059669); }
.bg3 { background: linear-gradient(135deg, #f59e0b, #d97706); }
.bg4 { background: linear-gradient(135deg, #ef4444, #dc2626); }

/* =========================
   TABLE & FILTER
========================= */
.card-table {
    border: none;
    border-radius: 20px;
    overflow: hidden;
}

.filter-bar {
    background: #f8fafc;
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 20px;
    border: 1px solid #e2e8f0;
}

.table thead th {
    background: #0f172a;
    color: white;
    padding: 15px;
    font-weight: 600;
    border-color: #1e293b;
}

.table td {
    vertical-align: middle;
    padding: 14px 15px;
}

.kode-badge {
    background: #e2e8f0;
    color: #334155;
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    font-family: monospace;
}

.badge-aman {
    background: #dcfce7;
    color: #166534;
    padding: 7px 12px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
}

.badge-menipis {
    background: #fef3c7;
    color: #92400e;
    padding: 7px 12px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
}

.badge-habis {
    background: #fee2e2;
    color: #991b1b;
    padding: 7px 12px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
}

.btn-action {
    border-radius: 10px;
    padding: 6px 11px;
    font-size: 13px;
}

.modal-content {
    border: none;
    border-radius: 20px;
    overflow: hidden;
}

.modal-header {
    background: #0f172a;
    color: white;
    border-bottom: none;
    padding: 18px 24px;
}

.modal-header .btn-close {
    filter: invert(1);
}

.form-control, .form-select {
    border-radius: 10px;
    padding: 10px 14px;
}

@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }
    .content {
        margin-left: 0;
        padding: 18px;
    }
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="logo">
        <h2>Danish Motor</h2>
        <p>Sistem Informasi Penjualan</p>
    </div>

    <a href="../dashboard.php">
        <i class="bi bi-speedometer2 me-2"></i> Dashboard
    </a>
    <a href="index.php" class="active">
        <i class="bi bi-box-seam me-2"></i> Data Barang
    </a>
    <a href="../pelanggan/index.php">
        <i class="bi bi-people me-2"></i> Data Pelanggan
    </a>
    <a href="../penjualan/index.php">
        <i class="bi bi-cart-check me-2"></i> Penjualan
    </a>
    <a href="../laporan/index.php">
        <i class="bi bi-graph-up-arrow me-2"></i> Laporan Keuangan
    </a>
    <a href="../auth/logout.php">
        <i class="bi bi-box-arrow-right me-2"></i> Logout
    </a>
</div>

<!-- CONTENT -->
<div class="content">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div>
            <h1><i class="bi bi-box-seam me-2"></i>Data Barang</h1>
            <p>Kelola katalog sparepart, harga jual, dan stok bengkel Danish Jaya Motor</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary px-4 py-2 rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle me-1"></i> Tambah Barang
            </button>
        </div>
    </div>

    <!-- FLASH NOTIFICATION -->
    <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8'); ?> alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?> me-2"></i>
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- STAT CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card-stat bg1">
                <h6>Total Jenis Barang</h6>
                <h2><?= number_format($total_jenis, 0, ',', '.'); ?></h2>
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg2">
                <h6>Total Unit Stok</h6>
                <h2><?= number_format($total_stok, 0, ',', '.'); ?></h2>
                <i class="bi bi-layers-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg3">
                <h6>Stok Menipis / Habis</h6>
                <h2><?= number_format($stok_menipis, 0, ',', '.'); ?></h2>
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg4">
                <h6>Total Nilai Stok</h6>
                <h4>Rp <?= number_format($total_nilai, 0, ',', '.'); ?></h4>
                <i class="bi bi-cash-coin"></i>
            </div>
        </div>
    </div>

    <!-- DATA TABLE CARD -->
    <div class="card card-table shadow">
        <div class="card-header bg-white border-0 p-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="fw-bold mb-0">
                <i class="bi bi-table me-2 text-primary"></i>Daftar Barang &amp; Sparepart
            </h4>
            <span class="text-muted small">
                Menampilkan <strong><?= count($daftar_barang); ?></strong> dari <strong><?= $total_jenis; ?></strong> barang
            </span>
        </div>

        <div class="card-body p-4">

            <!-- FILTER & SEARCH -->
            <form method="GET" action="index.php" class="filter-bar">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold text-secondary mb-1">Cari Nama Barang</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" name="cari" class="form-control" placeholder="Contoh: Oli Mesin, Ban Motor..." value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Status Stok</label>
                        <select name="status" class="form-select">
                            <option value="semua" <?= $status === 'semua' ? 'selected' : ''; ?>>Semua Status</option>
                            <option value="aman" <?= $status === 'aman' ? 'selected' : ''; ?>>Stok Aman (&gt; 5)</option>
                            <option value="menipis" <?= $status === 'menipis' ? 'selected' : ''; ?>>Stok Menipis (1 - 5)</option>
                            <option value="habis" <?= $status === 'habis' ? 'selected' : ''; ?>>Stok Habis (0)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Urutkan</label>
                        <select name="urut" class="form-select">
                            <option value="terbaru" <?= $urut === 'terbaru' ? 'selected' : ''; ?>>Terbaru</option>
                            <option value="nama_asc" <?= $urut === 'nama_asc' ? 'selected' : ''; ?>>Nama A-Z</option>
                            <option value="nama_desc" <?= $urut === 'nama_desc' ? 'selected' : ''; ?>>Nama Z-A</option>
                            <option value="harga_asc" <?= $urut === 'harga_asc' ? 'selected' : ''; ?>>Harga Termurah</option>
                            <option value="harga_desc" <?= $urut === 'harga_desc' ? 'selected' : ''; ?>>Harga Termahal</option>
                            <option value="stok_asc" <?= $urut === 'stok_asc' ? 'selected' : ''; ?>>Stok Terendah</option>
                            <option value="stok_desc" <?= $urut === 'stok_desc' ? 'selected' : ''; ?>>Stok Tertinggi</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100 rounded-3">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <?php if ($cari !== '' || $status !== 'semua' || $urut !== 'terbaru'): ?>
                            <a href="index.php" class="btn btn-outline-secondary rounded-3" title="Reset Filter">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>

            <!-- TABLE -->
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="60" class="text-center">No</th>
                            <th width="110">Kode</th>
                            <th>Nama Barang</th>
                            <th width="160">Harga Satuan</th>
                            <th width="150" class="text-center">Stok</th>
                            <th width="170">Subtotal Nilai</th>
                            <th width="210" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($daftar_barang) > 0): ?>
                        <?php $no = 1; foreach ($daftar_barang as $b): ?>
                            <?php
                                $id_barang  = (int)$b['id_barang'];
                                $nama       = $b['nama_barang'];
                                $harga      = (int)$b['harga'];
                                $stok       = (int)$b['stok'];
                                $nilai_item = $harga * $stok;
                                $dipakai    = (int)$b['jumlah_transaksi'];

                                if ($stok <= 0) {
                                    $badge_class = 'badge-habis';
                                    $badge_label = 'Habis (0)';
                                } elseif ($stok <= 5) {
                                    $badge_class = 'badge-menipis';
                                    $badge_label = $stok . ' Unit (Menipis)';
                                } else {
                                    $badge_class = 'badge-aman';
                                    $badge_label = $stok . ' Unit';
                                }
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td>
                                    <span class="kode-badge">BRG-<?= str_pad((string)$id_barang, 3, '0', STR_PAD_LEFT); ?></span>
                                </td>
                                <td class="fw-semibold text-dark">
                                    <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td>Rp <?= number_format($harga, 0, ',', '.'); ?></td>
                                <td class="text-center">
                                    <span class="<?= $badge_class; ?>"><?= $badge_label; ?></span>
                                </td>
                                <td class="text-primary fw-semibold">
                                    Rp <?= number_format($nilai_item, 0, ',', '.'); ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1 flex-wrap">
                                        <button type="button"
                                            class="btn btn-success btn-action btn-restok"
                                            title="Tambah Stok"
                                            data-id="<?= $id_barang; ?>"
                                            data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-stok="<?= $stok; ?>">
                                            <i class="bi bi-plus-lg"></i> Stok
                                        </button>
                                        <button type="button"
                                            class="btn btn-warning text-dark btn-action btn-edit"
                                            title="Edit Barang"
                                            data-id="<?= $id_barang; ?>"
                                            data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-harga="<?= $harga; ?>"
                                            data-stok="<?= $stok; ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button type="button"
                                            class="btn btn-danger btn-action btn-hapus"
                                            title="<?= $dipakai > 0 ? 'Sudah digunakan di transaksi' : 'Hapus Barang'; ?>"
                                            data-id="<?= $id_barang; ?>"
                                            data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-dipakai="<?= $dipakai; ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                <?php if ($cari !== '' || $status !== 'semua'): ?>
                                    Tidak ditemukan barang yang sesuai dengan filter pencarian.
                                <?php else: ?>
                                    Belum ada data barang. Klik <strong>Tambah Barang</strong> untuk mulai menambahkan.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- =========================
     MODAL TAMBAH BARANG
========================= -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2"></i>Tambah Barang Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="tambah.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Barang</label>
                        <input type="text" name="nama_barang" class="form-control" maxlength="100" placeholder="Contoh: Oli Yamalube 800ml" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Harga Satuan (Rp)</label>
                        <input type="number" name="harga" class="form-control" min="0" step="500" placeholder="Contoh: 65000" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold">Stok Awal</label>
                        <input type="number" name="stok" class="form-control" min="0" value="0" required>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Barang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================
     MODAL EDIT BARANG
========================= -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Data Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="edit.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id_barang" id="edit_id_barang">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Barang</label>
                        <input type="text" name="nama_barang" id="edit_nama_barang" class="form-control" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Harga Satuan (Rp)</label>
                        <input type="number" name="harga" id="edit_harga" class="form-control" min="0" step="500" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold">Jumlah Stok</label>
                        <input type="number" name="stok" id="edit_stok" class="form-control" min="0" required>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark rounded-3 px-4 fw-semibold">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================
     MODAL RESTOK CEPAT
========================= -->
<div class="modal fade" id="modalRestok" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-box-arrow-in-down me-2"></i>Tambah Stok Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="edit.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="aksi" value="restok">
                <input type="hidden" name="id_barang" id="restok_id_barang">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small mb-1">Nama Barang</label>
                        <div class="fw-bold fs-5 text-dark" id="restok_nama_barang">-</div>
                        <div class="small text-secondary">Stok saat ini: <strong id="restok_stok_sekarang">0</strong> unit</div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold">Jumlah Stok Masuk</label>
                        <input type="number" name="tambah_stok" id="restok_jumlah" class="form-control" min="1" value="1" required>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-3 px-4 fw-semibold">
                        <i class="bi bi-plus-circle me-1"></i> Tambahkan Stok
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================
     MODAL KONFIRMASI HAPUS
========================= -->
<div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title fw-bold"><i class="bi bi-trash me-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="hapus.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id_barang" id="hapus_id_barang">
                <div class="modal-body p-4">
                    <p class="mb-2">Apakah Anda yakin ingin menghapus barang <strong id="hapus_nama_barang"></strong>?</p>
                    <div id="hapus_warning" class="alert alert-warning small rounded-3 d-none mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Barang ini sudah tercatat pada <strong id="hapus_dipakai_count">0</strong> riwayat transaksi penjualan sehingga tidak dapat dihapus demi menjaga akurasi laporan.
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnKonfirmasiHapus" class="btn btn-danger rounded-3 px-4 fw-semibold">
                        <i class="bi bi-trash me-1"></i> Hapus Barang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const modalEdit   = new bootstrap.Modal(document.getElementById('modalEdit'));
const modalRestok = new bootstrap.Modal(document.getElementById('modalRestok'));
const modalHapus  = new bootstrap.Modal(document.getElementById('modalHapus'));

document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('edit_id_barang').value   = btn.dataset.id;
        document.getElementById('edit_nama_barang').value = btn.dataset.nama;
        document.getElementById('edit_harga').value       = btn.dataset.harga;
        document.getElementById('edit_stok').value        = btn.dataset.stok;
        modalEdit.show();
    });
});

document.querySelectorAll('.btn-restok').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('restok_id_barang').value          = btn.dataset.id;
        document.getElementById('restok_nama_barang').textContent  = btn.dataset.nama;
        document.getElementById('restok_stok_sekarang').textContent = btn.dataset.stok;
        document.getElementById('restok_jumlah').value             = 1;
        modalRestok.show();
    });
});

document.querySelectorAll('.btn-hapus').forEach(btn => {
    btn.addEventListener('click', () => {
        const dipakai = parseInt(btn.dataset.dipakai, 10) || 0;
        document.getElementById('hapus_id_barang').value       = btn.dataset.id;
        document.getElementById('hapus_nama_barang').textContent = btn.dataset.nama;

        const warnEl = document.getElementById('hapus_warning');
        const btnOk  = document.getElementById('btnKonfirmasiHapus');
        if (dipakai > 0) {
            document.getElementById('hapus_dipakai_count').textContent = dipakai;
            warnEl.classList.remove('d-none');
            btnOk.disabled = true;
        } else {
            warnEl.classList.add('d-none');
            btnOk.disabled = false;
        }
        modalHapus.show();
    });
});
</script>
</body>
</html>
