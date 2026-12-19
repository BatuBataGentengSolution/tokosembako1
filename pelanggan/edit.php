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

$nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
$no_hp          = trim($_POST['no_hp'] ?? '');
$alamat         = trim($_POST['alamat'] ?? '');

if ($nama_pelanggan === '' || mb_strlen($nama_pelanggan) > 100) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Nama pelanggan wajib diisi (maksimal 100 karakter).'
    ];
    header("Location: index.php");
    exit;
}

if ($no_hp === '' || mb_strlen($no_hp) > 20 || !preg_match('/^[0-9+\-\s()]+$/', $no_hp)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Nomor HP wajib diisi dengan format angka yang valid (maksimal 20 karakter).'
    ];
    header("Location: index.php");
    exit;
}

if ($alamat === '' || mb_strlen($alamat) > 500) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Alamat pelanggan wajib diisi (maksimal 500 karakter).'
    ];
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "UPDATE pelanggan SET nama_pelanggan = ?, alamat = ?, no_hp = ? WHERE id_pelanggan = ?");
mysqli_stmt_bind_param($stmt, "sssi", $nama_pelanggan, $alamat, $no_hp, $id_pelanggan);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => "Data pelanggan \"{$nama_pelanggan}\" berhasil diperbarui."
    ];
} else {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Gagal memperbarui data pelanggan: ' . mysqli_error($koneksi)
    ];
}

mysqli_stmt_close($stmt);
header("Location: index.php");
exit;
