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

$id_pelanggan = filter_var($_POST['id_pelanggan'] ?? null, FILTER_VALIDATE_INT);
if ($id_pelanggan === false || $id_pelanggan <= 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'ID pelanggan tidak valid.'
    ];
    header("Location: index.php");
    exit;
}

$cek_stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM penjualan WHERE id_pelanggan = ?");
mysqli_stmt_bind_param($cek_stmt, "i", $id_pelanggan);
mysqli_stmt_execute($cek_stmt);
$cek_result = mysqli_stmt_get_result($cek_stmt);
$cek_row = mysqli_fetch_assoc($cek_result);
mysqli_stmt_close($cek_stmt);

if ((int)($cek_row['total'] ?? 0) > 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Pelanggan tidak dapat dihapus karena sudah memiliki riwayat transaksi penjualan.'
    ];
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "DELETE FROM pelanggan WHERE id_pelanggan = ?");
mysqli_stmt_bind_param($stmt, "i", $id_pelanggan);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => 'Data pelanggan berhasil dihapus.'
    ];
} else {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Data pelanggan tidak ditemukan atau gagal dihapus.'
    ];
}

mysqli_stmt_close($stmt);
header("Location: index.php");
exit;
