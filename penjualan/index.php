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
   STATISTIK PENJUALAN
========================= */
$bulan_ini = date('Y-m');
$stat_pj = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total), 0) AS total_pendapatan,
        COALESCE(SUM(CASE WHEN DATE_FORMAT(tanggal, '%Y-%m') = '{$bulan_ini}' THEN total ELSE 0 END), 0) AS pendapatan_bulan_ini
    FROM penjualan
"));
$stat_qty = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT COALESCE(SUM(qty), 0) AS total_unit_terjual FROM detail_penjualan
"));

$total_transaksi      = (int)($stat_pj['total_transaksi'] ?? 0);
$total_pendapatan     = (int)($stat_pj['total_pendapatan'] ?? 0);
$pendapatan_bulan_ini = (int)($stat_pj['pendapatan_bulan_ini'] ?? 0);
$total_unit_terjual   = (int)($stat_qty['total_unit_terjual'] ?? 0);

/* =========================
   DATA REFERENSI (DROPDOWN)
========================= */
$list_pelanggan = [];
$q_plg = mysqli_query($koneksi, "SELECT id_pelanggan, nama_pelanggan, no_hp FROM pelanggan ORDER BY nama_pelanggan ASC");
while ($row = mysqli_fetch_assoc($q_plg)) {
    $list_pelanggan[] = $row;
}

$list_barang = [];
$q_brg = mysqli_query($koneksi, "SELECT id_barang, nama_barang, harga, stok FROM barang ORDER BY nama_barang ASC");
while ($row = mysqli_fetch_assoc($q_brg)) {
    $list_barang[] = $row;
}

/* =========================
   FILTER, PENCARIAN & URUTAN
========================= */
$cari         = trim($_GET['cari'] ?? '');
$pelanggan_id = filter_var($_GET['pelanggan'] ?? '', FILTER_VALIDATE_INT);
$dari         = trim($_GET['dari'] ?? '');
$sampai       = trim($_GET['sampai'] ?? '');
$urut         = $_GET['urut'] ?? 'terbaru';

if ($dari !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $dari = '';
}
if ($sampai !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $sampai = '';
}

$where  = [];
$params = [];
$types  = '';

if ($cari !== '') {
    $where[]  = "(p.nama_pelanggan LIKE ? OR CONCAT('INV-', LPAD(pj.id_penjualan, 4, '0')) LIKE ? OR EXISTS (
        SELECT 1 FROM detail_penjualan dp2
        JOIN barang b2 ON b2.id_barang = dp2.id_barang
        WHERE dp2.id_penjualan = pj.id_penjualan AND b2.nama_barang LIKE ?
    ))";
    $like     = "%{$cari}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'sss';
}

if ($pelanggan_id !== false && $pelanggan_id > 0) {
    $where[]  = "pj.id_pelanggan = ?";
    $params[] = $pelanggan_id;
    $types   .= 'i';
}

if ($dari !== '') {
    $where[]  = "pj.tanggal >= ?";
    $params[] = $dari;
    $types   .= 's';
}

if ($sampai !== '') {
    $where[]  = "pj.tanggal <= ?";
    $params[] = $sampai;
    $types   .= 's';
}

$order_map = [
    'terbaru'    => 'pj.tanggal DESC, pj.id_penjualan DESC',
    'terlama'    => 'pj.tanggal ASC, pj.id_penjualan ASC',
    'total_desc' => 'pj.total DESC, pj.id_penjualan DESC',
    'total_asc'  => 'pj.total ASC, pj.id_penjualan DESC',
];
$order_sql = $order_map[$urut] ?? 'pj.tanggal DESC, pj.id_penjualan DESC';

$sql = "
    SELECT
        pj.id_penjualan,
        pj.tanggal,
        pj.total,
        p.nama_pelanggan,
        p.no_hp,
        COALESCE(SUM(dp.qty), 0) AS total_qty,
        GROUP_CONCAT(CONCAT(COALESCE(b.nama_barang, 'Barang'), ' (', dp.qty, 'x)') SEPARATOR ' || ') AS ringkasan_barang
    FROM penjualan pj
    LEFT JOIN pelanggan p ON p.id_pelanggan = pj.id_pelanggan
    LEFT JOIN detail_penjualan dp ON dp.id_penjualan = pj.id_penjualan
    LEFT JOIN barang b ON b.id_barang = dp.id_barang
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " GROUP BY pj.id_penjualan, pj.tanggal, pj.total, p.nama_pelanggan, p.no_hp ORDER BY {$order_sql}";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$daftar_penjualan = [];
$subtotal_tampil  = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $daftar_penjualan[] = $row;
    $subtotal_tampil   += (int)$row['total'];
}
mysqli_stmt_close($stmt);

$barang_tersedia = array_values(array_filter($list_barang, fn($b) => (int)$b['stok'] > 0));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transaksi Penjualan - Danish Jaya Motor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
body {
    background: #f1f5f9;
    font-family: 'Segoe UI', sans-serif;
}

/* SIDEBAR */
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

/* CONTENT */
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

/* STAT CARDS */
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

/* TABLE & FILTER */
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

.inv-badge {
    background: #dbeafe;
    color: #1d4ed8;
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    font-family: monospace;
}

.item-pill {
    display: inline-block;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    margin: 2px 4px 2px 0;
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

.pos-item-row {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 14px;
    margin-bottom: 12px;
}

.grand-total-bar {
    background: linear-gradient(135deg, #0f172a, #1e293b);
    color: white;
    border-radius: 14px;
    padding: 16px 20px;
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
    <a href="../barang/index.php">
        <i class="bi bi-box-seam me-2"></i> Data Barang
    </a>
    <a href="../pelanggan/index.php">
        <i class="bi bi-people me-2"></i> Data Pelanggan
    </a>
    <a href="index.php" class="active">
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
            <h1><i class="bi bi-cart-check me-2"></i>Transaksi Penjualan</h1>
            <p>Buat nota penjualan multi-item, potong stok otomatis, dan cetak struk pelanggan</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary px-4 py-2 rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle me-1"></i> Transaksi Baru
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
                <h6>Total Transaksi</h6>
                <h2><?= number_format($total_transaksi, 0, ',', '.'); ?></h2>
                <i class="bi bi-cart-check-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg2">
                <h6>Total Unit Terjual</h6>
                <h2><?= number_format($total_unit_terjual, 0, ',', '.'); ?></h2>
                <i class="bi bi-box-seam-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg3">
                <h6>Pendapatan Bulan Ini</h6>
                <h4>Rp <?= number_format($pendapatan_bulan_ini, 0, ',', '.'); ?></h4>
                <i class="bi bi-calendar2-check-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg4">
                <h6>Total Pendapatan</h6>
                <h4>Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></h4>
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>

    <!-- DATA TABLE CARD -->
    <div class="card card-table shadow">
        <div class="card-header bg-white border-0 p-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="fw-bold mb-0">
                <i class="bi bi-receipt-cutoff me-2 text-primary"></i>Riwayat Transaksi Penjualan
            </h4>
            <div class="text-muted small">
                Menampilkan <strong><?= count($daftar_penjualan); ?></strong> transaksi
                &bull; Subtotal: <strong class="text-primary">Rp <?= number_format($subtotal_tampil, 0, ',', '.'); ?></strong>
            </div>
        </div>

        <div class="card-body p-4">

            <!-- FILTER & SEARCH -->
            <form method="GET" action="index.php" class="filter-bar">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Cari Nota / Pelanggan / Barang</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" name="cari" class="form-control" placeholder="INV-0001, Budi, Oli..." value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Pelanggan</label>
                        <select name="pelanggan" class="form-select">
                            <option value="">Semua Pelanggan</option>
                            <?php foreach ($list_pelanggan as $plg): ?>
                                <option value="<?= (int)$plg['id_pelanggan']; ?>" <?= ($pelanggan_id === (int)$plg['id_pelanggan']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($plg['nama_pelanggan'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal</label>
                        <input type="date" name="dari" class="form-control" value="<?= htmlspecialchars($dari, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal</label>
                        <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($sampai, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small fw-semibold text-secondary mb-1">Urut</label>
                        <select name="urut" class="form-select px-2">
                            <option value="terbaru" <?= $urut === 'terbaru' ? 'selected' : ''; ?>>Terbaru</option>
                            <option value="terlama" <?= $urut === 'terlama' ? 'selected' : ''; ?>>Terlama</option>
                            <option value="total_desc" <?= $urut === 'total_desc' ? 'selected' : ''; ?>>Tertinggi</option>
                            <option value="total_asc" <?= $urut === 'total_asc' ? 'selected' : ''; ?>>Terendah</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100 rounded-3">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <?php if ($cari !== '' || ($pelanggan_id !== false && $pelanggan_id > 0) || $dari !== '' || $sampai !== '' || $urut !== 'terbaru'): ?>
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
                            <th width="55" class="text-center">No</th>
                            <th width="125">No. Nota</th>
                            <th width="125">Tanggal</th>
                            <th width="190">Pelanggan</th>
                            <th>Barang Dibeli</th>
                            <th width="95" class="text-center">Qty</th>
                            <th width="160">Total Bayar</th>
                            <th width="175" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($daftar_penjualan) > 0): ?>
                        <?php $no = 1; foreach ($daftar_penjualan as $trx): ?>
                            <?php
                                $id_pj   = (int)$trx['id_penjualan'];
                                $kode    = 'INV-' . str_pad((string)$id_pj, 4, '0', STR_PAD_LEFT);
                                $nama_p  = $trx['nama_pelanggan'] ?? 'Pelanggan Umum';
                                $hp_p    = $trx['no_hp'] ?? '';
                                $total   = (int)$trx['total'];
                                $qty_all = (int)$trx['total_qty'];
                                $pills   = $trx['ringkasan_barang'] ? explode(' || ', $trx['ringkasan_barang']) : [];
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td>
                                    <span class="inv-badge"><?= $kode; ?></span>
                                </td>
                                <td><?= date('d-m-Y', strtotime($trx['tanggal'])); ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($nama_p, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <?php if ($hp_p !== ''): ?>
                                        <div class="text-muted small"><?= htmlspecialchars($hp_p, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($pills)): ?>
                                        <?php foreach ($pills as $pill): ?>
                                            <span class="item-pill"><?= htmlspecialchars($pill, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-semibold"><?= $qty_all; ?> Unit</td>
                                <td class="fw-bold text-primary">Rp <?= number_format($total, 0, ',', '.'); ?></td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1 flex-wrap">
                                        <a href="detail.php?id=<?= $id_pj; ?>" class="btn btn-primary btn-action" title="Lihat & Cetak Nota">
                                            <i class="bi bi-printer"></i> Nota
                                        </a>
                                        <button type="button"
                                            class="btn btn-danger btn-action btn-hapus"
                                            title="Batalkan & Hapus Transaksi"
                                            data-id="<?= $id_pj; ?>"
                                            data-kode="<?= $kode; ?>"
                                            data-pelanggan="<?= htmlspecialchars($nama_p, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-total="Rp <?= number_format($total, 0, ',', '.'); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-cart-x fs-1 d-block mb-2"></i>
                                <?php if ($cari !== '' || ($pelanggan_id !== false && $pelanggan_id > 0) || $dari !== '' || $sampai !== ''): ?>
                                    Tidak ditemukan transaksi yang sesuai dengan filter pencarian.
                                <?php else: ?>
                                    Belum ada transaksi penjualan. Klik <strong>Transaksi Baru</strong> untuk membuat nota penjualan.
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

<!-- MODAL TRANSAKSI BARU (POS MULTI-ITEM) -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-cart-plus me-2"></i>Buat Transaksi Penjualan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="tambah.php" method="POST" id="formTransaksi">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="modal-body p-4">

                    <?php if (count($list_pelanggan) === 0 || count($barang_tersedia) === 0): ?>
                        <div class="alert alert-warning rounded-3 mb-0">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?php if (count($list_pelanggan) === 0): ?>
                                Belum ada data pelanggan. Silakan tambahkan pelanggan terlebih dahulu di menu <a href="../pelanggan/index.php" class="alert-link">Data Pelanggan</a>.
                            <?php else: ?>
                                Tidak ada barang dengan stok tersedia (&gt; 0). Silakan tambah stok di menu <a href="../barang/index.php" class="alert-link">Data Barang</a>.
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="row g-3 mb-4">
                            <div class="col-md-7">
                                <label class="form-label fw-semibold">Pelanggan</label>
                                <select name="id_pelanggan" class="form-select" required>
                                    <option value="">-- Pilih Pelanggan --</option>
                                    <?php foreach ($list_pelanggan as $plg): ?>
                                        <option value="<?= (int)$plg['id_pelanggan']; ?>">
                                            <?= htmlspecialchars($plg['nama_pelanggan'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?= !empty($plg['no_hp']) ? ' (' . htmlspecialchars($plg['no_hp'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Tanggal Transaksi</label>
                                <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-bold mb-0"><i class="bi bi-box-seam me-1 text-primary"></i>Daftar Barang</label>
                            <button type="button" id="btnTambahBaris" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Baris Barang
                            </button>
                        </div>

                        <div id="containerBarang"></div>

                        <div class="grand-total-bar d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <div class="small text-light opacity-75">Total Keseluruhan</div>
                                <div class="small text-info" id="posTotalQty">0 Unit</div>
                            </div>
                            <div class="fs-3 fw-bold" id="posGrandTotal">Rp 0</div>
                        </div>
                    <?php endif; ?>

                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <?php if (count($list_pelanggan) > 0 && count($barang_tersedia) > 0): ?>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Simpan &amp; Cetak Nota
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI BATAL/HAPUS TRANSAKSI -->
<div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title fw-bold"><i class="bi bi-trash me-2"></i>Batalkan &amp; Hapus Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="hapus.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id_penjualan" id="hapus_id_penjualan">
                <div class="modal-body p-4">
                    <p class="mb-2">
                        Apakah Anda yakin ingin membatalkan transaksi <strong id="hapus_kode_inv"></strong>
                        atas nama <strong id="hapus_pelanggan"></strong> (<strong id="hapus_total"></strong>)?
                    </p>
                    <div class="alert alert-info small rounded-3 mb-0">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Stok barang yang terjual pada transaksi ini akan <strong>dikembalikan otomatis</strong> ke Data Barang.
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-3 px-4 fw-semibold">
                        <i class="bi bi-trash me-1"></i> Ya, Batalkan &amp; Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const barangData = <?= json_encode($barang_tersedia, JSON_UNESCAPED_UNICODE); ?>;
const container  = document.getElementById('containerBarang');
const btnTambah  = document.getElementById('btnTambahBaris');
const modalHapus = new bootstrap.Modal(document.getElementById('modalHapus'));

function formatRupiah(angka) {
    return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
}

function buildOptionsHtml() {
    let html = '<option value="">-- Pilih Sparepart / Barang --</option>';
    barangData.forEach(b => {
        html += `<option value="${b.id_barang}" data-harga="${b.harga}" data-stok="${b.stok}">
            ${b.nama_barang} — ${formatRupiah(b.harga)} (Stok: ${b.stok})
        </option>`;
    });
    return html;
}

function hitungTotalPOS() {
    let grandTotal = 0;
    let totalQty   = 0;

    document.querySelectorAll('.pos-item-row').forEach(row => {
        const select   = row.querySelector('.pos-barang');
        const qtyInput = row.querySelector('.pos-qty');
        const subEl    = row.querySelector('.pos-subtotal');
        const stokInfo = row.querySelector('.pos-stok-info');
        const opt      = select.options[select.selectedIndex];

        if (opt && opt.value) {
            const harga = parseInt(opt.dataset.harga, 10) || 0;
            const stok  = parseInt(opt.dataset.stok, 10) || 0;
            qtyInput.max = stok;
            let qty = parseInt(qtyInput.value, 10) || 0;
            if (qty > stok) {
                qty = stok;
                qtyInput.value = stok;
            }
            const subtotal = harga * qty;
            grandTotal += subtotal;
            totalQty   += qty;
            subEl.textContent = formatRupiah(subtotal);
            stokInfo.textContent = `Harga: ${formatRupiah(harga)} | Stok tersedia: ${stok}`;
        } else {
            subEl.textContent = 'Rp 0';
            stokInfo.textContent = 'Pilih barang untuk melihat harga & stok';
        }
    });

    const totalEl = document.getElementById('posGrandTotal');
    const qtyEl   = document.getElementById('posTotalQty');
    if (totalEl) totalEl.textContent = formatRupiah(grandTotal);
    if (qtyEl) qtyEl.textContent = `${totalQty} Unit`;
}

function updateRemoveButtons() {
    const rows = document.querySelectorAll('.pos-item-row');
    rows.forEach(r => {
        const btn = r.querySelector('.btn-remove-row');
        if (btn) btn.disabled = rows.length <= 1;
    });
}

function tambahBarisBarang() {
    if (!container) return;
    const row = document.createElement('div');
    row.className = 'pos-item-row';
    row.innerHTML = `
        <div class="row g-2 align-items-center">
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-secondary mb-1">Barang</label>
                <select name="id_barang[]" class="form-select pos-barang" required>
                    ${buildOptionsHtml()}
                </select>
                <div class="small text-muted mt-1 pos-stok-info">Pilih barang untuk melihat harga &amp; stok</div>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Qty</label>
                <input type="number" name="qty[]" class="form-control pos-qty" min="1" value="1" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Subtotal</label>
                <div class="fw-bold text-primary fs-6 pt-2 pos-subtotal">Rp 0</div>
            </div>
            <div class="col-md-1 text-end pt-3">
                <button type="button" class="btn btn-outline-danger btn-sm rounded-3 btn-remove-row" title="Hapus Baris">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>
    `;

    row.querySelector('.pos-barang').addEventListener('change', hitungTotalPOS);
    row.querySelector('.pos-qty').addEventListener('input', hitungTotalPOS);
    row.querySelector('.btn-remove-row').addEventListener('click', () => {
        row.remove();
        updateRemoveButtons();
        hitungTotalPOS();
    });

    container.appendChild(row);
    updateRemoveButtons();
    hitungTotalPOS();
}

if (container && barangData.length > 0) {
    tambahBarisBarang();
    if (btnTambah) {
        btnTambah.addEventListener('click', tambahBarisBarang);
    }
}

document.querySelectorAll('.btn-hapus').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('hapus_id_penjualan').value      = btn.dataset.id;
        document.getElementById('hapus_kode_inv').textContent    = btn.dataset.kode;
        document.getElementById('hapus_pelanggan').textContent   = btn.dataset.pelanggan;
        document.getElementById('hapus_total').textContent       = btn.dataset.total;
        modalHapus.show();
    });
});
</script>
</body>
</html>
