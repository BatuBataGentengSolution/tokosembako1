<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login'])) {
    header("Location: ../auth/login.php");
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$id_penjualan = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id_penjualan === false || $id_penjualan <= 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Nomor transaksi tidak valid.'
    ];
    header("Location: index.php");
    exit;
}

$stmt_pj = mysqli_prepare($koneksi, "
    SELECT
        pj.id_penjualan,
        pj.tanggal,
        pj.total,
        p.id_pelanggan,
        p.nama_pelanggan,
        p.no_hp,
        p.alamat
    FROM penjualan pj
    LEFT JOIN pelanggan p ON p.id_pelanggan = pj.id_pelanggan
    WHERE pj.id_penjualan = ?
");
mysqli_stmt_bind_param($stmt_pj, "i", $id_penjualan);
mysqli_stmt_execute($stmt_pj);
$pj_res = mysqli_stmt_get_result($stmt_pj);
$transaksi = mysqli_fetch_assoc($pj_res);
mysqli_stmt_close($stmt_pj);

if (!$transaksi) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Transaksi penjualan tidak ditemukan.'
    ];
    header("Location: index.php");
    exit;
}

$stmt_dtl = mysqli_prepare($koneksi, "
    SELECT
        dp.id_detail,
        dp.id_barang,
        dp.qty,
        dp.subtotal,
        b.nama_barang,
        b.harga AS harga_sekarang
    FROM detail_penjualan dp
    LEFT JOIN barang b ON b.id_barang = dp.id_barang
    WHERE dp.id_penjualan = ?
    ORDER BY dp.id_detail ASC
");
mysqli_stmt_bind_param($stmt_dtl, "i", $id_penjualan);
mysqli_stmt_execute($stmt_dtl);
$dtl_res = mysqli_stmt_get_result($stmt_dtl);

$items = [];
$total_qty = 0;
while ($row = mysqli_fetch_assoc($dtl_res)) {
    $items[] = $row;
    $total_qty += (int)$row['qty'];
}
mysqli_stmt_close($stmt_dtl);

$kode_inv = 'INV-' . str_pad((string)$transaksi['id_penjualan'], 4, '0', STR_PAD_LEFT);
$kasir    = $_SESSION['nama'] ?? ($_SESSION['username'] ?? 'Administrator');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nota <?= htmlspecialchars($kode_inv, ENT_QUOTES, 'UTF-8'); ?> - Danish Jaya Motor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
body {
    background: #f1f5f9;
    font-family: 'Segoe UI', sans-serif;
}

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

.content {
    margin-left: 260px;
    padding: 30px;
}

.invoice-card {
    max-width: 860px;
    margin: 0 auto;
    border: none;
    border-radius: 22px;
    overflow: hidden;
    background: white;
    box-shadow: 0 12px 35px rgba(15, 23, 42, 0.1);
}

.invoice-header {
    background: linear-gradient(135deg, #0f172a, #1e293b);
    color: white;
    padding: 32px 36px;
}

.invoice-badge {
    background: rgba(37, 99, 235, 0.25);
    border: 1px solid rgba(96, 165, 250, 0.45);
    color: #bfdbfe;
    padding: 6px 14px;
    border-radius: 999px;
    font-weight: 700;
    font-family: monospace;
    font-size: 15px;
}

.info-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 18px 20px;
    height: 100%;
}

.table thead th {
    background: #0f172a;
    color: white;
    padding: 13px 15px;
    border-color: #1e293b;
}

.table td {
    padding: 13px 15px;
    vertical-align: middle;
}

.grand-total-box {
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    border: 1px solid #bfdbfe;
    border-radius: 16px;
    padding: 20px 24px;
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
    }
    .sidebar,
    .no-print {
        display: none !important;
    }
    .content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .invoice-card {
        max-width: 100% !important;
        box-shadow: none !important;
        border-radius: 0 !important;
    }
    .invoice-header {
        background: #0f172a !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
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

<div class="content">
    <!-- ACTION BAR -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 no-print" style="max-width: 860px; margin: 0 auto;">
        <a href="index.php" class="btn btn-outline-secondary rounded-3 px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Penjualan
        </a>
        <div class="d-flex gap-2">
            <button type="button" onclick="window.print()" class="btn btn-primary rounded-3 px-4 fw-semibold">
                <i class="bi bi-printer me-1"></i> Cetak Nota
            </button>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8'); ?> alert-dismissible fade show rounded-4 shadow-sm mb-4 no-print" style="max-width: 860px; margin: 0 auto;" role="alert">
            <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?> me-2"></i>
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- INVOICE CARD -->
    <div class="invoice-card">
        <div class="invoice-header d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h2 class="fw-bold mb-1"><i class="bi bi-wrench-adjustable-circle me-2"></i>DANISH JAYA MOTOR</h2>
                <p class="mb-0 text-light opacity-75">Bengkel &amp; Penjualan Sparepart Motor Terpercaya</p>
                <small class="text-light opacity-50">Nota Penjualan Resmi</small>
            </div>
            <div class="text-md-end">
                <div class="invoice-badge mb-2"><?= htmlspecialchars($kode_inv, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="small text-light opacity-75">
                    <i class="bi bi-calendar-event me-1"></i>
                    <?= date('d F Y', strtotime($transaksi['tanggal'])); ?>
                </div>
            </div>
        </div>

        <div class="p-4 p-md-5">
            <!-- CUSTOMER & META INFO -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="info-box">
                        <div class="text-uppercase text-muted fw-bold small mb-2">Kepada Pelanggan</div>
                        <h5 class="fw-bold text-dark mb-1">
                            <?= htmlspecialchars($transaksi['nama_pelanggan'] ?? 'Pelanggan Umum', ENT_QUOTES, 'UTF-8'); ?>
                        </h5>
                        <div class="text-secondary small mb-1">
                            <i class="bi bi-telephone me-1"></i>
                            <?= htmlspecialchars($transaksi['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="text-secondary small">
                            <i class="bi bi-geo-alt me-1"></i>
                            <?= htmlspecialchars($transaksi['alamat'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-box">
                        <div class="text-uppercase text-muted fw-bold small mb-2">Informasi Transaksi</div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-secondary">Nomor Nota:</span>
                            <strong class="text-dark"><?= htmlspecialchars($kode_inv, ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-secondary">Tanggal:</span>
                            <strong class="text-dark"><?= date('d-m-Y', strtotime($transaksi['tanggal'])); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-secondary">Petugas / Kasir:</span>
                            <strong class="text-dark"><?= htmlspecialchars($kasir, ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-secondary">Status Pembayaran:</span>
                            <span class="badge bg-success-subtle text-success fw-semibold">LUNAS</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ITEMS TABLE -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="55" class="text-center">No</th>
                            <th width="110">Kode</th>
                            <th>Nama Barang / Sparepart</th>
                            <th width="150" class="text-end">Harga Satuan</th>
                            <th width="90" class="text-center">Qty</th>
                            <th width="165" class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($items) > 0): ?>
                        <?php $no = 1; foreach ($items as $item): ?>
                            <?php
                                $qty      = (int)$item['qty'];
                                $subtotal = (int)$item['subtotal'];
                                $harga_satuan = $qty > 0 ? (int)round($subtotal / $qty) : (int)$item['harga_sekarang'];
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td>
                                    <span class="font-monospace small text-secondary">
                                        BRG-<?= str_pad((string)$item['id_barang'], 3, '0', STR_PAD_LEFT); ?>
                                    </span>
                                </td>
                                <td class="fw-semibold text-dark">
                                    <?= htmlspecialchars($item['nama_barang'] ?? 'Barang Terhapus', ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td class="text-end">Rp <?= number_format($harga_satuan, 0, ',', '.'); ?></td>
                                <td class="text-center fw-semibold"><?= $qty; ?></td>
                                <td class="text-end fw-semibold text-primary">
                                    Rp <?= number_format($subtotal, 0, ',', '.'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Tidak ada detail barang pada transaksi ini.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- SUMMARY -->
            <div class="row align-items-center g-3">
                <div class="col-md-6">
                    <div class="small text-muted">
                        <p class="mb-1 fw-semibold text-dark">Catatan:</p>
                        <p class="mb-0">Barang yang sudah dibeli mohon dicek kembali. Terima kasih telah mempercayakan perawatan kendaraan Anda di <strong>Danish Jaya Motor</strong>.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="grand-total-box">
                        <div class="d-flex justify-content-between mb-2 text-secondary">
                            <span>Total Item</span>
                            <strong class="text-dark"><?= number_format($total_qty, 0, ',', '.'); ?> Unit</strong>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark fs-5">Total Bayar</span>
                            <span class="fw-bold text-primary fs-4">
                                Rp <?= number_format((int)$transaksi['total'], 0, ',', '.'); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SIGNATURE AREA FOR PRINT -->
            <div class="row mt-5 pt-3 text-center small text-secondary">
                <div class="col-6">
                    <p class="mb-5">Tanda Terima Pelanggan,</p>
                    <p class="fw-semibold text-dark mb-0">( <?= htmlspecialchars($transaksi['nama_pelanggan'] ?? '....................', ENT_QUOTES, 'UTF-8'); ?> )</p>
                </div>
                <div class="col-6">
                    <p class="mb-5">Hormat Kami, Danish Jaya Motor</p>
                    <p class="fw-semibold text-dark mb-0">( <?= htmlspecialchars($kasir, ENT_QUOTES, 'UTF-8'); ?> )</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
