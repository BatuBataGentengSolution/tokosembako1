<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login'])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Sesi tidak valid. Silakan coba lagi.'
    ];
    header("Location: index.php");
    exit;
}

$id_barang = filter_var($_POST['id_barang'] ?? null, FILTER_VALIDATE_INT);
if ($id_barang === false || $id_barang <= 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'ID barang tidak valid.'
    ];
    header("Location: index.php");
    exit;
}

$cek_stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM detail_penjualan WHERE id_barang = ?");
mysqli_stmt_bind_param($cek_stmt, "i", $id_barang);
mysqli_stmt_execute($cek_stmt);
$cek_result = mysqli_stmt_get_result($cek_stmt);
$cek_row = mysqli_fetch_assoc($cek_result);
mysqli_stmt_close($cek_stmt);

if ((int)($cek_row['total'] ?? 0) > 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Barang tidak dapat dihapus karena sudah tercatat dalam transaksi penjualan.'
    ];
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "DELETE FROM barang WHERE id_barang = ?");
mysqli_stmt_bind_param($stmt, "i", $id_barang);
if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Data barang berhasil dihapus.'
    ];
} else {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Data barang tidak ditemukan atau gagal dihapus.'
    ];
}
mysqli_stmt_close($stmt);
header("Location: index.php");
exit;
