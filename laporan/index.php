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
   FILTER PERIODE & ENTITAS
========================= */
$preset       = $_GET['preset'] ?? '';
$dari         = trim($_GET['dari'] ?? '');
$sampai       = trim($_GET['sampai'] ?? '');
$pelanggan_id = filter_var($_GET['pelanggan'] ?? '', FILTER_VALIDATE_INT);
$barang_id    = filter_var($_GET['barang'] ?? '', FILTER_VALIDATE_INT);

if ($preset === 'hari_ini') {
    $dari   = date('Y-m-d');
    $sampai = date('Y-m-d');
} elseif ($preset === 'bulan_ini') {
    $dari   = date('Y-m-01');
    $sampai = date('Y-m-t');
} elseif ($preset === 'tahun_ini') {
    $dari   = date('Y-01-01');
    $sampai = date('Y-12-31');
} elseif ($preset === 'semua') {
    $dari   = '';
    $sampai = '';
}

if ($dari !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $dari = '';
}
if ($sampai !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $sampai = '';
}

$where  = [];
$params = [];
$types  = '';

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
if ($pelanggan_id !== false && $pelanggan_id > 0) {
    $where[]  = "pj.id_pelanggan = ?";
    $params[] = $pelanggan_id;
    $types   .= 'i';
}
if ($barang_id !== false && $barang_id > 0) {
    $where[]  = "dp.id_barang = ?";
    $params[] = $barang_id;
    $types   .= 'i';
}

$where_sql = !empty($where) ? (" WHERE " . implode(" AND ", $where)) : "";

function run_prepared_query(mysqli $koneksi, string $sql, string $types, array $params): array {
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

/* =========================
   DATA REFERENSI DROPDOWN
========================= */
$list_pelanggan = [];
$q_plg = mysqli_query($koneksi, "SELECT id_pelanggan, nama_pelanggan FROM pelanggan ORDER BY nama_pelanggan ASC");
while ($r = mysqli_fetch_assoc($q_plg)) {
    $list_pelanggan[] = $r;
}

$list_barang = [];
$q_brg = mysqli_query($koneksi, "SELECT id_barang, nama_barang FROM barang ORDER BY nama_barang ASC");
while ($r = mysqli_fetch_assoc($q_brg)) {
    $list_barang[] = $r;
}

/* =========================
   DETAIL TRANSAKSI LAPORAN
========================= */
$detail_rows = run_prepared_query($koneksi, "
    SELECT
        pj.id_penjualan,
        pj.tanggal,
        COALESCE(p.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
        COALESCE(b.nama_barang, 'Barang Terhapus') AS nama_barang,
        dp.id_barang,
        dp.qty,
        dp.subtotal
    FROM detail_penjualan dp
    JOIN penjualan pj ON pj.id_penjualan = dp.id_penjualan
    LEFT JOIN pelanggan p ON p.id_pelanggan = pj.id_pelanggan
    LEFT JOIN barang b ON b.id_barang = dp.id_barang
    {$where_sql}
    ORDER BY pj.tanggal DESC, pj.id_penjualan DESC, dp.id_detail ASC
", $types, $params);

/* =========================
   RINGKASAN KPI
========================= */
$total_pendapatan = 0;
$total_unit       = 0;
$trx_ids          = [];

foreach ($detail_rows as $r) {
    $total_pendapatan += (int)$r['subtotal'];
    $total_unit       += (int)$r['qty'];
    $trx_ids[(int)$r['id_penjualan']] = true;
}

$jumlah_transaksi = count($trx_ids);
$rata_transaksi   = $jumlah_transaksi > 0 ? (int)round($total_pendapatan / $jumlah_transaksi) : 0;

/* =========================
   TREN PENDAPATAN (CHART)
========================= */
$group_by_day = false;
if ($dari !== '' && $sampai !== '') {
    $diff_days = (strtotime($sampai) - strtotime($dari)) / 86400;
    if ($diff_days >= 0 && $diff_days <= 45) {
        $group_by_day = true;
    }
}

$periode_expr  = $group_by_day ? "DATE_FORMAT(pj.tanggal, '%Y-%m-%d')" : "DATE_FORMAT(pj.tanggal, '%Y-%m')";
$tren_rows = run_prepared_query($koneksi, "
    SELECT
        {$periode_expr} AS periode,
        COALESCE(SUM(dp.subtotal), 0) AS omzet,
        COUNT(DISTINCT pj.id_penjualan) AS jml_trx
    FROM detail_penjualan dp
    JOIN penjualan pj ON pj.id_penjualan = dp.id_penjualan
    {$where_sql}
    GROUP BY periode
    ORDER BY periode ASC
", $types, $params);

$bulan_id = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
];

$chart_labels = [];
$chart_values = [];
foreach ($tren_rows as $tr) {
    if ($group_by_day) {
        $chart_labels[] = date('d/m/Y', strtotime($tr['periode']));
    } else {
        $parts = explode('-', $tr['periode']);
        $bln   = $bulan_id[$parts[1] ?? '01'] ?? ($parts[1] ?? '');
        $chart_labels[] = $bln . ' ' . ($parts[0] ?? '');
    }
    $chart_values[] = (int)$tr['omzet'];
}

/* =========================
   TOP BARANG TERLARIS
========================= */
$top_barang = run_prepared_query($koneksi, "
    SELECT
        COALESCE(b.nama_barang, 'Barang Terhapus') AS nama_barang,
        COALESCE(SUM(dp.qty), 0) AS total_qty,
        COALESCE(SUM(dp.subtotal), 0) AS total_omzet
    FROM detail_penjualan dp
    JOIN penjualan pj ON pj.id_penjualan = dp.id_penjualan
    LEFT JOIN barang b ON b.id_barang = dp.id_barang
    {$where_sql}
    GROUP BY dp.id_barang, b.nama_barang
    ORDER BY total_omzet DESC, total_qty DESC
    LIMIT 5
", $types, $params);

/* =========================
   TOP PELANGGAN
========================= */
$top_pelanggan = run_prepared_query($koneksi, "
    SELECT
        COALESCE(p.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
        COUNT(DISTINCT pj.id_penjualan) AS jml_trx,
        COALESCE(SUM(dp.qty), 0) AS total_qty,
        COALESCE(SUM(dp.subtotal), 0) AS total_belanja
    FROM detail_penjualan dp
    JOIN penjualan pj ON pj.id_penjualan = dp.id_penjualan
    LEFT JOIN pelanggan p ON p.id_pelanggan = pj.id_pelanggan
    {$where_sql}
    GROUP BY pj.id_pelanggan, p.nama_pelanggan
    ORDER BY total_belanja DESC
    LIMIT 5
", $types, $params);

$export_query = http_build_query([
    'dari'      => $dari,
    'sampai'    => $sampai,
    'pelanggan' => ($pelanggan_id !== false && $pelanggan_id > 0) ? $pelanggan_id : '',
    'barang'    => ($barang_id !== false && $barang_id > 0) ? $barang_id : '',
]);

$label_periode = ($dari !== '' || $sampai !== '')
    ? ($dari !== '' ? date('d-m-Y', strtotime($dari)) : 'Awal') . ' s/d ' . ($sampai !== '' ? date('d-m-Y', strtotime($sampai)) : 'Sekarang')
    : 'Semua Periode';
$kasir = $_SESSION['nama'] ?? ($_SESSION['username'] ?? 'Administrator');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Keuangan - Danish Jaya Motor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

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
    margin-bottom: 24px;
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
.bg4 { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }

/* CARDS & TABLE */
.card-panel {
    border: none;
    border-radius: 20px;
    overflow: hidden;
    background: white;
}

.filter-card {
    background: white;
    border-radius: 20px;
    padding: 20px 24px;
    margin-bottom: 24px;
    border: none;
}

.table thead th {
    background: #0f172a;
    color: white;
    padding: 14px 15px;
    font-weight: 600;
    border-color: #1e293b;
}

.table td, .table tfoot th {
    vertical-align: middle;
    padding: 13px 15px;
}

.inv-link {
    background: #dbeafe;
    color: #1d4ed8;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    font-family: monospace;
    text-decoration: none;
}

.inv-link:hover {
    background: #2563eb;
    color: white;
}

.progress {
    height: 8px;
    border-radius: 999px;
    background: #e2e8f0;
}

.form-control, .form-select {
    border-radius: 10px;
    padding: 9px 13px;
}

.print-only {
    display: none;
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

@media print {
    body {
        background: white !important;
        font-size: 12px;
    }
    .sidebar,
    .no-print {
        display: none !important;
    }
    .print-only {
        display: block !important;
    }
    .content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .card-panel, .card-stat {
        box-shadow: none !important;
        border: 1px solid #cbd5e1 !important;
        break-inside: avoid;
    }
    .card-stat {
        color: #0f172a !important;
        background: #f8fafc !important;
    }
    .table thead th {
        background: #0f172a !important;
        color: white !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar no-print">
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
    <a href="../penjualan/index.php">
        <i class="bi bi-cart-check me-2"></i> Penjualan
    </a>
    <a href="index.php" class="active">
        <i class="bi bi-graph-up-arrow me-2"></i> Laporan Keuangan
    </a>
    <a href="../auth/logout.php">
        <i class="bi bi-box-arrow-right me-2"></i> Logout
    </a>
</div>

<!-- CONTENT -->
<div class="content">

    <!-- PRINT HEADER -->
    <div class="print-only text-center border-bottom pb-3 mb-4">
        <h3 class="fw-bold mb-1">LAPORAN KEUANGAN DANISH JAYA MOTOR</h3>
        <div class="text-secondary">Sistem Informasi Penjualan Bengkel &amp; Sparepart Motor</div>
        <div class="small mt-1">
            Periode: <strong><?= htmlspecialchars($label_periode, ENT_QUOTES, 'UTF-8'); ?></strong>
            &bull; Dicetak: <?= date('d-m-Y H:i'); ?>
        </div>
    </div>

    <!-- PAGE HEADER -->
    <div class="page-header no-print">
        <div>
            <h1><i class="bi bi-graph-up-arrow me-2"></i>Laporan Keuangan</h1>
            <p>Analisis omzet, produk terlaris, performa pelanggan, serta ekspor &amp; cetak laporan</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="export.php?<?= htmlspecialchars($export_query, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-success px-3 py-2 rounded-3 fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
            </a>
            <button type="button" onclick="window.print()" class="btn btn-primary px-3 py-2 rounded-3 fw-semibold">
                <i class="bi bi-printer me-1"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <!-- FILTER CARD -->
    <div class="filter-card shadow-sm no-print">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="fw-bold text-dark">
                <i class="bi bi-funnel-fill text-primary me-1"></i> Filter Periode Laporan
                <span class="badge bg-primary-subtle text-primary ms-2 fw-semibold">
                    <?= htmlspecialchars($label_periode, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>
            <div class="btn-group btn-group-sm" role="group">
                <a href="index.php?preset=hari_ini" class="btn <?= $preset === 'hari_ini' ? 'btn-primary' : 'btn-outline-primary'; ?>">Hari Ini</a>
                <a href="index.php?preset=bulan_ini" class="btn <?= $preset === 'bulan_ini' ? 'btn-primary' : 'btn-outline-primary'; ?>">Bulan Ini</a>
                <a href="index.php?preset=tahun_ini" class="btn <?= $preset === 'tahun_ini' ? 'btn-primary' : 'btn-outline-primary'; ?>">Tahun Ini</a>
                <a href="index.php?preset=semua" class="btn <?= ($preset === 'semua' || ($dari === '' && $sampai === '')) ? 'btn-primary' : 'btn-outline-primary'; ?>">Semua</a>
            </div>
        </div>

        <form method="GET" action="index.php">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal</label>
                    <input type="date" name="dari" class="form-control" value="<?= htmlspecialchars($dari, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($sampai, ENT_QUOTES, 'UTF-8'); ?>">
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
                    <label class="form-label small fw-semibold text-secondary mb-1">Barang</label>
                    <select name="barang" class="form-select">
                        <option value="">Semua Barang</option>
                        <?php foreach ($list_barang as $brg): ?>
                            <option value="<?= (int)$brg['id_barang']; ?>" <?= ($barang_id === (int)$brg['id_barang']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($brg['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-3">
                        <i class="bi bi-search"></i> Terapkan
                    </button>
                    <?php if ($dari !== '' || $sampai !== '' || ($pelanggan_id !== false && $pelanggan_id > 0) || ($barang_id !== false && $barang_id > 0)): ?>
                        <a href="index.php" class="btn btn-outline-secondary rounded-3" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- KPI STAT CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card-stat bg1">
                <h6>Total Pendapatan</h6>
                <h4>Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></h4>
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg2">
                <h6>Jumlah Transaksi</h6>
                <h2><?= number_format($jumlah_transaksi, 0, ',', '.'); ?></h2>
                <i class="bi bi-receipt-cutoff"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg3">
                <h6>Total Unit Terjual</h6>
                <h2><?= number_format($total_unit, 0, ',', '.'); ?></h2>
                <i class="bi bi-box-seam-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg4">
                <h6>Rata-rata / Transaksi</h6>
                <h4>Rp <?= number_format($rata_transaksi, 0, ',', '.'); ?></h4>
                <i class="bi bi-bar-chart-line-fill"></i>
            </div>
        </div>
    </div>

    <!-- CHARTS ROW -->
    <div class="row g-4 mb-4 no-print">
        <div class="col-lg-8">
            <div class="card-panel shadow-sm p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-bar-chart-fill text-primary me-2"></i>
                        Tren Pendapatan (<?= $group_by_day ? 'Harian' : 'Bulanan'; ?>)
                    </h5>
                    <span class="small text-muted"><?= htmlspecialchars($label_periode, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <?php if (count($chart_labels) > 0): ?>
                    <div style="height: 290px;">
                        <canvas id="chartTren"></canvas>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-graph-up fs-1 d-block mb-2"></i>
                        Belum ada data pendapatan pada periode ini.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card-panel shadow-sm p-4 h-100">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-pie-chart-fill text-success me-2"></i>Kontribusi Produk
                </h5>
                <?php if (count($top_barang) > 0): ?>
                    <div style="height: 290px;">
                        <canvas id="chartProduk"></canvas>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-pie-chart fs-1 d-block mb-2"></i>
                        Belum ada data penjualan produk.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TOP BARANG & TOP PELANGGAN -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card-panel shadow-sm p-4 h-100">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-trophy-fill text-warning me-2"></i>Top 5 Barang Terlaris
                </h5>
                <?php if (count($top_barang) > 0): ?>
                    <?php foreach ($top_barang as $tb): ?>
                        <?php
                            $omzet_b = (int)$tb['total_omzet'];
                            $persen  = $total_pendapatan > 0 ? round(($omzet_b / $total_pendapatan) * 100, 1) : 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div>
                                    <span class="fw-semibold text-dark"><?= htmlspecialchars($tb['nama_barang'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="badge bg-light text-secondary border ms-1"><?= (int)$tb['total_qty']; ?> Unit</span>
                                </div>
                                <div class="text-end">
                                    <span class="fw-bold text-primary">Rp <?= number_format($omzet_b, 0, ',', '.'); ?></span>
                                    <small class="text-muted ms-1">(<?= $persen; ?>%)</small>
                                </div>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-primary" style="width: <?= min(100, $persen); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Belum ada data produk terjual.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-panel shadow-sm p-4 h-100">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-award-fill text-info me-2"></i>Top 5 Pelanggan Terbaik
                </h5>
                <?php if (count($top_pelanggan) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Pelanggan</th>
                                    <th class="text-center">Transaksi</th>
                                    <th class="text-center">Unit</th>
                                    <th class="text-end">Total Belanja</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_pelanggan as $tp): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark">
                                            <?= htmlspecialchars($tp['nama_pelanggan'], ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td class="text-center"><?= (int)$tp['jml_trx']; ?>x</td>
                                        <td class="text-center"><?= (int)$tp['total_qty']; ?></td>
                                        <td class="text-end fw-bold text-success">
                                            Rp <?= number_format((int)$tp['total_belanja'], 0, ',', '.'); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Belum ada data transaksi pelanggan.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- DETAIL TABLE -->
    <div class="card-panel shadow">
        <div class="p-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="fw-bold mb-0">
                <i class="bi bi-journal-text me-2 text-primary"></i>Rincian Transaksi Keuangan
            </h4>
            <span class="text-muted small">
                Total <strong><?= count($detail_rows); ?></strong> baris item dari <strong><?= $jumlah_transaksi; ?></strong> nota
            </span>
        </div>

        <div class="p-4 pt-2">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="55" class="text-center">No</th>
                            <th width="120">No. Nota</th>
                            <th width="115">Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Barang / Sparepart</th>
                            <th width="145" class="text-end">Harga Satuan</th>
                            <th width="80" class="text-center">Qty</th>
                            <th width="160" class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($detail_rows) > 0): ?>
                        <?php $no = 1; foreach ($detail_rows as $row): ?>
                            <?php
                                $id_pj    = (int)$row['id_penjualan'];
                                $kode_inv = 'INV-' . str_pad((string)$id_pj, 4, '0', STR_PAD_LEFT);
                                $qty      = (int)$row['qty'];
                                $subtotal = (int)$row['subtotal'];
                                $harga    = $qty > 0 ? (int)round($subtotal / $qty) : 0;
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td>
                                    <a href="../penjualan/detail.php?id=<?= $id_pj; ?>" class="inv-link">
                                        <?= $kode_inv; ?>
                                    </a>
                                </td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                <td class="fw-semibold text-dark">
                                    <?= htmlspecialchars($row['nama_pelanggan'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td><?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-end">Rp <?= number_format($harga, 0, ',', '.'); ?></td>
                                <td class="text-center fw-semibold"><?= $qty; ?></td>
                                <td class="text-end fw-bold text-primary">
                                    Rp <?= number_format($subtotal, 0, ',', '.'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-file-earmark-x fs-1 d-block mb-2"></i>
                                Tidak ada data transaksi keuangan pada periode yang dipilih.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                    <?php if (count($detail_rows) > 0): ?>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="6" class="text-end fw-bold fs-6">TOTAL PERIODE INI</th>
                                <th class="text-center fw-bold"><?= number_format($total_unit, 0, ',', '.'); ?></th>
                                <th class="text-end fw-bold text-primary fs-6">
                                    Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?>
                                </th>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- SIGNATURE BLOCK FOR PRINT -->
    <div class="print-only mt-5 pt-3">
        <div class="row text-center">
            <div class="col-6"></div>
            <div class="col-6">
                <p class="mb-1">Bandar Lampung, <?= date('d F Y'); ?></p>
                <p class="mb-5">Penanggung Jawab / Admin,</p>
                <p class="fw-bold mb-0">( <?= htmlspecialchars($kasir, ENT_QUOTES, 'UTF-8'); ?> )</p>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const trenLabels = <?= json_encode($chart_labels, JSON_UNESCAPED_UNICODE); ?>;
const trenValues = <?= json_encode($chart_values, JSON_UNESCAPED_UNICODE); ?>;

const ctxTren = document.getElementById('chartTren');
if (ctxTren && trenLabels.length > 0) {
    new Chart(ctxTren, {
        type: 'bar',
        data: {
            labels: trenLabels,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: trenValues,
                backgroundColor: 'rgba(37, 99, 235, 0.82)',
                borderColor: '#1d4ed8',
                borderWidth: 1,
                borderRadius: 8,
                maxBarThickness: 48
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => 'Rp ' + Number(ctx.raw).toLocaleString('id-ID')
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: val => 'Rp ' + Number(val).toLocaleString('id-ID')
                    }
                }
            }
        }
    });
}

const topBarangData = <?= json_encode($top_barang, JSON_UNESCAPED_UNICODE); ?>;
const ctxProduk = document.getElementById('chartProduk');
if (ctxProduk && topBarangData.length > 0) {
    new Chart(ctxProduk, {
        type: 'doughnut',
        data: {
            labels: topBarangData.map(item => item.nama_barang),
            datasets: [{
                data: topBarangData.map(item => Number(item.total_omzet)),
                backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 14 }
                },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.label}: Rp ${Number(ctx.raw).toLocaleString('id-ID')}`
                    }
                }
            }
        }
    });
}
</script>
</body>
</html>
