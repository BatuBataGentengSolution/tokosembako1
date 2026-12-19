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
   STATISTIK PELANGGAN
========================= */
$stat_query = mysqli_query($koneksi, "
    SELECT
        COUNT(DISTINCT p.id_pelanggan) AS total_pelanggan,
        COUNT(DISTINCT pj.id_pelanggan) AS pelanggan_aktif,
        COUNT(pj.id_penjualan) AS total_transaksi,
        COALESCE(SUM(pj.total), 0) AS total_belanja
    FROM pelanggan p
    LEFT JOIN penjualan pj ON pj.id_pelanggan = p.id_pelanggan
");
$stat = mysqli_fetch_assoc($stat_query);
$total_pelanggan = (int)($stat['total_pelanggan'] ?? 0);
$pelanggan_aktif = (int)($stat['pelanggan_aktif'] ?? 0);
$total_transaksi = (int)($stat['total_transaksi'] ?? 0);
$total_belanja   = (int)($stat['total_belanja'] ?? 0);

/* =========================
   FILTER, PENCARIAN & URUTAN
========================= */
$cari   = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? 'semua';
$urut   = $_GET['urut'] ?? 'terbaru';

$where  = [];
$having = [];
$params = [];
$types  = '';

if ($cari !== '') {
    $where[]  = "(p.nama_pelanggan LIKE ? OR p.no_hp LIKE ? OR p.alamat LIKE ?)";
    $like     = "%{$cari}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'sss';
}

if ($status === 'aktif') {
    $having[] = "COUNT(pj.id_penjualan) > 0";
} elseif ($status === 'belum') {
    $having[] = "COUNT(pj.id_penjualan) = 0";
}

$order_map = [
    'terbaru'           => 'p.id_pelanggan DESC',
    'nama_asc'          => 'p.nama_pelanggan ASC',
    'nama_desc'         => 'p.nama_pelanggan DESC',
    'transaksi_desc'    => 'jumlah_transaksi DESC, total_belanja DESC',
    'belanja_desc'      => 'total_belanja DESC, jumlah_transaksi DESC',
];
$order_sql = $order_map[$urut] ?? 'p.id_pelanggan DESC';

$sql = "
    SELECT
        p.id_pelanggan,
        p.nama_pelanggan,
        p.alamat,
        p.no_hp,
        COUNT(pj.id_penjualan) AS jumlah_transaksi,
        COALESCE(SUM(pj.total), 0) AS total_belanja,
        MAX(pj.tanggal) AS transaksi_terakhir
    FROM pelanggan p
    LEFT JOIN penjualan pj ON pj.id_pelanggan = p.id_pelanggan
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " GROUP BY p.id_pelanggan, p.nama_pelanggan, p.alamat, p.no_hp";

if (!empty($having)) {
    $sql .= " HAVING " . implode(" AND ", $having);
}

$sql .= " ORDER BY {$order_sql}";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$daftar_pelanggan = [];
while ($row = mysqli_fetch_assoc($result)) {
    $daftar_pelanggan[] = $row;
}
mysqli_stmt_close($stmt);

function format_wa_number(string $hp): string {
    $digits = preg_replace('/[^0-9]/', '', $hp);
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    return $digits;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Pelanggan - Danish Jaya Motor</title>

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

.kode-badge {
    background: #e2e8f0;
    color: #334155;
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    font-family: monospace;
}

.badge-aktif {
    background: #dcfce7;
    color: #166534;
    padding: 6px 11px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
}

.badge-baru {
    background: #e2e8f0;
    color: #475569;
    padding: 6px 11px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
}

.avatar-circle {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    background: linear-gradient(135deg, #2563eb, #3b82f6);
    color: white;
    font-weight: bold;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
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
    <a href="../barang/index.php">
        <i class="bi bi-box-seam me-2"></i> Data Barang
    </a>
    <a href="index.php" class="active">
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
            <h1><i class="bi bi-people me-2"></i>Data Pelanggan</h1>
            <p>Kelola informasi kontak, alamat, dan riwayat belanja pelanggan Danish Jaya Motor</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary px-4 py-2 rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-person-plus me-1"></i> Tambah Pelanggan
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
                <h6>Total Pelanggan</h6>
                <h2><?= number_format($total_pelanggan, 0, ',', '.'); ?></h2>
                <i class="bi bi-people-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg2">
                <h6>Pelanggan Aktif</h6>
                <h2><?= number_format($pelanggan_aktif, 0, ',', '.'); ?></h2>
                <i class="bi bi-person-check-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg3">
                <h6>Total Transaksi</h6>
                <h2><?= number_format($total_transaksi, 0, ',', '.'); ?></h2>
                <i class="bi bi-receipt-cutoff"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-stat bg4">
                <h6>Total Nilai Belanja</h6>
                <h4>Rp <?= number_format($total_belanja, 0, ',', '.'); ?></h4>
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>

    <!-- DATA TABLE CARD -->
    <div class="card card-table shadow">
        <div class="card-header bg-white border-0 p-4 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="fw-bold mb-0">
                <i class="bi bi-person-lines-fill me-2 text-primary"></i>Daftar Pelanggan Bengkel
            </h4>
            <span class="text-muted small">
                Menampilkan <strong><?= count($daftar_pelanggan); ?></strong> dari <strong><?= $total_pelanggan; ?></strong> pelanggan
            </span>
        </div>

        <div class="card-body p-4">

            <!-- FILTER & SEARCH -->
            <form method="GET" action="index.php" class="filter-bar">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold text-secondary mb-1">Cari Nama, No. HP, atau Alamat</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" name="cari" class="form-control" placeholder="Contoh: Budi, 0812, Lampung..." value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Status Transaksi</label>
                        <select name="status" class="form-select">
                            <option value="semua" <?= $status === 'semua' ? 'selected' : ''; ?>>Semua Pelanggan</option>
                            <option value="aktif" <?= $status === 'aktif' ? 'selected' : ''; ?>>Pernah Transaksi</option>
                            <option value="belum" <?= $status === 'belum' ? 'selected' : ''; ?>>Belum Transaksi</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Urutkan</label>
                        <select name="urut" class="form-select">
                            <option value="terbaru" <?= $urut === 'terbaru' ? 'selected' : ''; ?>>Terbaru</option>
                            <option value="nama_asc" <?= $urut === 'nama_asc' ? 'selected' : ''; ?>>Nama A-Z</option>
                            <option value="nama_desc" <?= $urut === 'nama_desc' ? 'selected' : ''; ?>>Nama Z-A</option>
                            <option value="transaksi_desc" <?= $urut === 'transaksi_desc' ? 'selected' : ''; ?>>Transaksi Terbanyak</option>
                            <option value="belanja_desc" <?= $urut === 'belanja_desc' ? 'selected' : ''; ?>>Belanja Tertinggi</option>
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
                            <th>Nama Pelanggan</th>
                            <th width="180">No. HP / WhatsApp</th>
                            <th>Alamat</th>
                            <th width="145" class="text-center">Transaksi</th>
                            <th width="165">Total Belanja</th>
                            <th width="180" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($daftar_pelanggan) > 0): ?>
                        <?php $no = 1; foreach ($daftar_pelanggan as $p): ?>
                            <?php
                                $id_pelanggan = (int)$p['id_pelanggan'];
                                $nama         = $p['nama_pelanggan'] ?? '';
                                $no_hp        = $p['no_hp'] ?? '';
                                $alamat       = $p['alamat'] ?? '';
                                $jml_trx      = (int)$p['jumlah_transaksi'];
                                $belanja      = (int)$p['total_belanja'];
                                $terakhir     = $p['transaksi_terakhir'];
                                $inisial      = strtoupper(mb_substr(trim($nama), 0, 1)) ?: '?';
                                $wa_num       = format_wa_number($no_hp);
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td>
                                    <span class="kode-badge">PLG-<?= str_pad((string)$id_pelanggan, 3, '0', STR_PAD_LEFT); ?></span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-circle"><?= htmlspecialchars($inisial, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <div>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php if ($terakhir): ?>
                                                <div class="text-muted" style="font-size: 12px;">
                                                    Terakhir: <?= date('d-m-Y', strtotime($terakhir)); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span><?= htmlspecialchars($no_hp, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if ($wa_num !== ''): ?>
                                            <a href="https://wa.me/<?= htmlspecialchars($wa_num, ENT_QUOTES, 'UTF-8'); ?>"
                                               target="_blank"
                                               rel="noopener"
                                               class="text-success"
                                               title="Hubungi via WhatsApp">
                                                <i class="bi bi-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-secondary">
                                    <?= htmlspecialchars($alamat, ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($jml_trx > 0): ?>
                                        <span class="badge-aktif"><?= $jml_trx; ?>x Transaksi</span>
                                    <?php else: ?>
                                        <span class="badge-baru">Belum Ada</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-primary fw-semibold">
                                    Rp <?= number_format($belanja, 0, ',', '.'); ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1 flex-wrap">
                                        <a href="../penjualan/index.php?pelanggan=<?= $id_pelanggan; ?>"
                                           class="btn btn-info text-white btn-action"
                                           title="Lihat Riwayat Penjualan">
                                            <i class="bi bi-receipt"></i>
                                        </a>
                                        <button type="button"
                                            class="btn btn-warning text-dark btn-action btn-edit"
                                            title="Edit Pelanggan"
                                            data-id="<?= $id_pelanggan; ?>"
                                            data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-hp="<?= htmlspecialchars($no_hp, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-alamat="<?= htmlspecialchars($alamat, ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button type="button"
                                            class="btn btn-danger btn-action btn-hapus"
                                            title="<?= $jml_trx > 0 ? 'Sudah memiliki riwayat transaksi' : 'Hapus Pelanggan'; ?>"
                                            data-id="<?= $id_pelanggan; ?>"
                                            data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-dipakai="<?= $jml_trx; ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-1 d-block mb-2"></i>
                                <?php if ($cari !== '' || $status !== 'semua'): ?>
                                    Tidak ditemukan pelanggan yang sesuai dengan filter pencarian.
                                <?php else: ?>
                                    Belum ada data pelanggan. Klik <strong>Tambah Pelanggan</strong> untuk mulai menambahkan.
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

<!-- MODAL TAMBAH PELANGGAN -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2"></i>Tambah Pelanggan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="tambah.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pelanggan</label>
                        <input type="text" name="nama_pelanggan" class="form-control" maxlength="100" placeholder="Contoh: Budi Santoso" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor HP / WhatsApp</label>
                        <input type="text" name="no_hp" class="form-control" maxlength="20" placeholder="Contoh: 081234567890" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="3" maxlength="500" placeholder="Contoh: Jl. Purnawirawan No. 12, Bandar Lampung" required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT PELANGGAN -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Data Pelanggan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="edit.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id_pelanggan" id="edit_id_pelanggan">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pelanggan</label>
                        <input type="text" name="nama_pelanggan" id="edit_nama_pelanggan" class="form-control" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor HP / WhatsApp</label>
                        <input type="text" name="no_hp" id="edit_no_hp" class="form-control" maxlength="20" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold">Alamat</label>
                        <textarea name="alamat" id="edit_alamat" class="form-control" rows="3" maxlength="500" required></textarea>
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

<!-- MODAL KONFIRMASI HAPUS -->
<div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title fw-bold"><i class="bi bi-trash me-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="hapus.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id_pelanggan" id="hapus_id_pelanggan">
                <div class="modal-body p-4">
                    <p class="mb-2">Apakah Anda yakin ingin menghapus pelanggan <strong id="hapus_nama_pelanggan"></strong>?</p>
                    <div id="hapus_warning" class="alert alert-warning small rounded-3 d-none mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Pelanggan ini sudah tercatat pada <strong id="hapus_dipakai_count">0</strong> transaksi penjualan sehingga tidak dapat dihapus demi menjaga akurasi laporan.
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnKonfirmasiHapus" class="btn btn-danger rounded-3 px-4 fw-semibold">
                        <i class="bi bi-trash me-1"></i> Hapus Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const modalEdit  = new bootstrap.Modal(document.getElementById('modalEdit'));
const modalHapus = new bootstrap.Modal(document.getElementById('modalHapus'));

document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('edit_id_pelanggan').value   = btn.dataset.id;
        document.getElementById('edit_nama_pelanggan').value = btn.dataset.nama;
        document.getElementById('edit_no_hp').value          = btn.dataset.hp;
        document.getElementById('edit_alamat').value         = btn.dataset.alamat;
        modalEdit.show();
    });
});

document.querySelectorAll('.btn-hapus').forEach(btn => {
    btn.addEventListener('click', () => {
        const dipakai = parseInt(btn.dataset.dipakai, 10) || 0;
        document.getElementById('hapus_id_pelanggan').value         = btn.dataset.id;
        document.getElementById('hapus_nama_pelanggan').textContent = btn.dataset.nama;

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
