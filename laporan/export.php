<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login'])) {
    header("Location: ../auth/login.php");
    exit;
}

$dari         = trim($_GET['dari'] ?? '');
$sampai       = trim($_GET['sampai'] ?? '');
$pelanggan_id = filter_var($_GET['pelanggan'] ?? '', FILTER_VALIDATE_INT);
$barang_id    = filter_var($_GET['barang'] ?? '', FILTER_VALIDATE_INT);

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

$sql = "
    SELECT
        pj.id_penjualan,
        pj.tanggal,
        COALESCE(p.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
        COALESCE(p.no_hp, '-') AS no_hp,
        COALESCE(b.nama_barang, 'Barang Terhapus') AS nama_barang,
        dp.qty,
        dp.subtotal
    FROM detail_penjualan dp
    JOIN penjualan pj ON pj.id_penjualan = dp.id_penjualan
    LEFT JOIN pelanggan p ON p.id_pelanggan = pj.id_pelanggan
    LEFT JOIN barang b ON b.id_barang = dp.id_barang
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY pj.tanggal DESC, pj.id_penjualan DESC, dp.id_detail ASC";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$filename = 'laporan_keuangan_danish_motor_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// UTF-8 BOM agar Microsoft Excel menampilkan karakter dengan benar
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');

fputcsv($out, ['LAPORAN KEUANGAN - DANISH JAYA MOTOR']);
$label_periode = ($dari !== '' || $sampai !== '')
    ? ($dari !== '' ? $dari : 'Awal') . ' s/d ' . ($sampai !== '' ? $sampai : 'Sekarang')
    : 'Semua Periode';
fputcsv($out, ['Periode', $label_periode]);
fputcsv($out, ['Tanggal Export', date('d-m-Y H:i:s')]);
fputcsv($out, []);

fputcsv($out, ['No', 'No. Nota', 'Tanggal', 'Pelanggan', 'No. HP', 'Nama Barang', 'Harga Satuan (Rp)', 'Qty', 'Subtotal (Rp)']);

$no = 1;
$total_qty = 0;
$total_pendapatan = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $qty      = (int)$row['qty'];
    $subtotal = (int)$row['subtotal'];
    $harga    = $qty > 0 ? (int)round($subtotal / $qty) : 0;
    $kode_inv = 'INV-' . str_pad((string)$row['id_penjualan'], 4, '0', STR_PAD_LEFT);

    $total_qty        += $qty;
    $total_pendapatan += $subtotal;

    fputcsv($out, [
        $no++,
        $kode_inv,
        date('d-m-Y', strtotime($row['tanggal'])),
        $row['nama_pelanggan'],
        $row['no_hp'],
        $row['nama_barang'],
        $harga,
        $qty,
        $subtotal,
    ]);
}

fputcsv($out, []);
fputcsv($out, ['', '', '', '', '', '', 'TOTAL', $total_qty, $total_pendapatan]);

mysqli_stmt_close($stmt);
fclose($out);
exit;
