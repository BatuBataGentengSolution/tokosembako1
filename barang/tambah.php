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

$nama_barang = trim($_POST['nama_barang'] ?? '');
$harga       = filter_var($_POST['harga'] ?? null, FILTER_VALIDATE_INT);
$stok        = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);

if ($nama_barang === '' || mb_strlen($nama_barang) > 100) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Nama barang wajib diisi (maksimal 100 karakter).'
    ];
    header("Location: index.php");
    exit;
}

if ($harga === false || $harga < 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Harga barang harus berupa angka minimal 0.'
    ];
    header("Location: index.php");
    exit;
}

if ($stok === false || $stok < 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Stok awal harus berupa angka minimal 0.'
    ];
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "INSERT INTO barang (nama_barang, harga, stok) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sii", $nama_barang, $harga, $stok);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => "Barang \"{$nama_barang}\" berhasil ditambahkan."
    ];
} else {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Gagal menambahkan barang: ' . mysqli_error($koneksi)
    ];
}

mysqli_stmt_close($stmt);
header("Location: index.php");
exit;
