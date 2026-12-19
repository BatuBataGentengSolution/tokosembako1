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

$aksi = $_POST['aksi'] ?? 'edit';

if ($aksi === 'restok') {
    $tambah_stok = filter_var($_POST['tambah_stok'] ?? null, FILTER_VALIDATE_INT);
    if ($tambah_stok === false || $tambah_stok < 1) {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Jumlah stok masuk harus minimal 1.'
        ];
        header("Location: index.php");
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "UPDATE barang SET stok = stok + ? WHERE id_barang = ?");
    mysqli_stmt_bind_param($stmt, "ii", $tambah_stok, $id_barang);

    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['flash'] = [
            'type'    => 'success',
            'message' => "Stok barang berhasil ditambah sebanyak {$tambah_stok} unit."
        ];
    } else {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Gagal menambah stok barang.'
        ];
    }

    mysqli_stmt_close($stmt);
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
        'message' => 'Stok barang harus berupa angka minimal 0.'
    ];
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "UPDATE barang SET nama_barang = ?, harga = ?, stok = ? WHERE id_barang = ?");
mysqli_stmt_bind_param($stmt, "siii", $nama_barang, $harga, $stok, $id_barang);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => "Data barang \"{$nama_barang}\" berhasil diperbarui."
    ];
} else {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Gagal memperbarui data barang: ' . mysqli_error($koneksi)
    ];
}

mysqli_stmt_close($stmt);
header("Location: index.php");
exit;
