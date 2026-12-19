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

$id_penjualan = filter_var($_POST['id_penjualan'] ?? null, FILTER_VALIDATE_INT);
if ($id_penjualan === false || $id_penjualan <= 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'ID transaksi penjualan tidak valid.'
    ];
    header("Location: index.php");
    exit;
}

mysqli_begin_transaction($koneksi);

try {
    // Cek transaksi ada
    $cek_pj = mysqli_prepare($koneksi, "SELECT id_penjualan FROM penjualan WHERE id_penjualan = ? FOR UPDATE");
    mysqli_stmt_bind_param($cek_pj, "i", $id_penjualan);
    mysqli_stmt_execute($cek_pj);
    $pj_res = mysqli_stmt_get_result($cek_pj);
    $pj_row = mysqli_fetch_assoc($pj_res);
    mysqli_stmt_close($cek_pj);

    if (!$pj_row) {
        throw new Exception('Data transaksi penjualan tidak ditemukan.');
    }

    // Ambil detail item untuk mengembalikan stok
    $stmt_dtl = mysqli_prepare($koneksi, "SELECT id_barang, qty FROM detail_penjualan WHERE id_penjualan = ?");
    mysqli_stmt_bind_param($stmt_dtl, "i", $id_penjualan);
    mysqli_stmt_execute($stmt_dtl);
    $dtl_res = mysqli_stmt_get_result($stmt_dtl);

    $items_to_restore = [];
    while ($row = mysqli_fetch_assoc($dtl_res)) {
        $items_to_restore[] = $row;
    }
    mysqli_stmt_close($stmt_dtl);

    // Kembalikan stok barang
    if (!empty($items_to_restore)) {
        $stmt_restore = mysqli_prepare($koneksi, "UPDATE barang SET stok = stok + ? WHERE id_barang = ?");
        foreach ($items_to_restore as $item) {
            $qty = (int)$item['qty'];
            $bid = (int)$item['id_barang'];
            mysqli_stmt_bind_param($stmt_restore, "ii", $qty, $bid);
            if (!mysqli_stmt_execute($stmt_restore)) {
                throw new Exception('Gagal mengembalikan stok barang.');
            }
        }
        mysqli_stmt_close($stmt_restore);
    }

    // Hapus detail penjualan
    $stmt_del_dtl = mysqli_prepare($koneksi, "DELETE FROM detail_penjualan WHERE id_penjualan = ?");
    mysqli_stmt_bind_param($stmt_del_dtl, "i", $id_penjualan);
    if (!mysqli_stmt_execute($stmt_del_dtl)) {
        throw new Exception('Gagal menghapus detail penjualan.');
    }
    mysqli_stmt_close($stmt_del_dtl);

    // Hapus penjualan
    $stmt_del_pj = mysqli_prepare($koneksi, "DELETE FROM penjualan WHERE id_penjualan = ?");
    mysqli_stmt_bind_param($stmt_del_pj, "i", $id_penjualan);
    if (!mysqli_stmt_execute($stmt_del_pj)) {
        throw new Exception('Gagal menghapus transaksi penjualan.');
    }
    mysqli_stmt_close($stmt_del_pj);

    mysqli_commit($koneksi);

    $kode_inv = 'INV-' . str_pad((string)$id_penjualan, 4, '0', STR_PAD_LEFT);
    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => "Transaksi {$kode_inv} berhasil dibatalkan dan stok barang telah dikembalikan otomatis."
    ];
} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => $e->getMessage()
    ];
}

header("Location: index.php");
exit;
