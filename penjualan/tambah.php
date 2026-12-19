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

$tanggal      = trim($_POST['tanggal'] ?? date('Y-m-d'));
$id_pelanggan = filter_var($_POST['id_pelanggan'] ?? null, FILTER_VALIDATE_INT);
$barang_ids   = $_POST['id_barang'] ?? [];
$qtys         = $_POST['qty'] ?? [];

$dt = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Format tanggal transaksi tidak valid.'
    ];
    header("Location: index.php");
    exit;
}

if ($id_pelanggan === false || $id_pelanggan <= 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Silakan pilih pelanggan terlebih dahulu.'
    ];
    header("Location: index.php");
    exit;
}

if (!is_array($barang_ids) || !is_array($qtys) || count($barang_ids) === 0 || count($barang_ids) !== count($qtys)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Minimal pilih 1 barang untuk membuat transaksi penjualan.'
    ];
    header("Location: index.php");
    exit;
}

// Gabungkan item duplikat agar validasi stok akurat
$items_map = [];
for ($i = 0; $i < count($barang_ids); $i++) {
    $bid = filter_var($barang_ids[$i], FILTER_VALIDATE_INT);
    $qty = filter_var($qtys[$i], FILTER_VALIDATE_INT);
    if ($bid === false || $bid <= 0 || $qty === false || $qty <= 0) {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Setiap baris barang harus memiliki produk valid dan jumlah minimal 1.'
        ];
        header("Location: index.php");
        exit;
    }
    if (!isset($items_map[$bid])) {
        $items_map[$bid] = 0;
    }
    $items_map[$bid] += $qty;
}

if (empty($items_map)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Daftar barang tidak boleh kosong.'
    ];
    header("Location: index.php");
    exit;
}

mysqli_begin_transaction($koneksi);

try {
    // Pastikan pelanggan ada
    $cek_plg = mysqli_prepare($koneksi, "SELECT id_pelanggan, nama_pelanggan FROM pelanggan WHERE id_pelanggan = ?");
    mysqli_stmt_bind_param($cek_plg, "i", $id_pelanggan);
    mysqli_stmt_execute($cek_plg);
    $plg_res = mysqli_stmt_get_result($cek_plg);
    $plg_row = mysqli_fetch_assoc($plg_res);
    mysqli_stmt_close($cek_plg);

    if (!$plg_row) {
        throw new Exception('Data pelanggan tidak ditemukan.');
    }

    // Validasi & kunci stok setiap barang
    $detail_rows = [];
    $grand_total = 0;

    $stmt_cek_brg = mysqli_prepare($koneksi, "SELECT id_barang, nama_barang, harga, stok FROM barang WHERE id_barang = ? FOR UPDATE");
    foreach ($items_map as $bid => $qty) {
        mysqli_stmt_bind_param($stmt_cek_brg, "i", $bid);
        mysqli_stmt_execute($stmt_cek_brg);
        $brg_res = mysqli_stmt_get_result($stmt_cek_brg);
        $brg_row = mysqli_fetch_assoc($brg_res);

        if (!$brg_row) {
            throw new Exception("Barang dengan ID {$bid} tidak ditemukan.");
        }

        $stok_tersedia = (int)$brg_row['stok'];
        $harga_satuan  = (int)$brg_row['harga'];

        if ($stok_tersedia < $qty) {
            throw new Exception("Stok \"{$brg_row['nama_barang']}\" tidak mencukupi (tersedia {$stok_tersedia}, diminta {$qty}).");
        }

        $subtotal     = $harga_satuan * $qty;
        $grand_total += $subtotal;

        $detail_rows[] = [
            'id_barang' => $bid,
            'qty'       => $qty,
            'subtotal'  => $subtotal,
        ];
    }
    mysqli_stmt_close($stmt_cek_brg);

    // Simpan header penjualan
    $stmt_pj = mysqli_prepare($koneksi, "INSERT INTO penjualan (tanggal, id_pelanggan, total) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt_pj, "sii", $tanggal, $id_pelanggan, $grand_total);
    if (!mysqli_stmt_execute($stmt_pj)) {
        throw new Exception('Gagal menyimpan transaksi penjualan.');
    }
    $id_penjualan = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt_pj);

    // Simpan detail & potong stok
    $stmt_dtl  = mysqli_prepare($koneksi, "INSERT INTO detail_penjualan (id_penjualan, id_barang, qty, subtotal) VALUES (?, ?, ?, ?)");
    $stmt_stok = mysqli_prepare($koneksi, "UPDATE barang SET stok = stok - ? WHERE id_barang = ?");

    foreach ($detail_rows as $item) {
        mysqli_stmt_bind_param($stmt_dtl, "iiii", $id_penjualan, $item['id_barang'], $item['qty'], $item['subtotal']);
        if (!mysqli_stmt_execute($stmt_dtl)) {
            throw new Exception('Gagal menyimpan detail penjualan.');
        }

        mysqli_stmt_bind_param($stmt_stok, "ii", $item['qty'], $item['id_barang']);
        if (!mysqli_stmt_execute($stmt_stok)) {
            throw new Exception('Gagal memperbarui stok barang.');
        }
    }

    mysqli_stmt_close($stmt_dtl);
    mysqli_stmt_close($stmt_stok);

    mysqli_commit($koneksi);

    $kode_inv = 'INV-' . str_pad((string)$id_penjualan, 4, '0', STR_PAD_LEFT);
    $_SESSION['flash'] = [
        'type'    => 'success',
        'message' => "Transaksi {$kode_inv} untuk {$plg_row['nama_pelanggan']} berhasil disimpan (Total: Rp " . number_format($grand_total, 0, ',', '.') . ") dan stok barang telah diperbarui."
    ];
    header("Location: detail.php?id=" . $id_penjualan);
    exit;

} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => $e->getMessage()
    ];
    header("Location: index.php");
    exit;
}
