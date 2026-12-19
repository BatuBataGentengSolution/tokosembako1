<?php

session_start();

include 'config/koneksi.php';

/* =========================
   VALIDASI LOGIN
========================= */

if(!isset($_SESSION['login'])){
    header("Location: auth/login.php");
    exit;
}

/* =========================
   TOTAL DATA
========================= */

$total_barang = mysqli_num_rows(mysqli_query($koneksi,
"SELECT * FROM barang"));

$total_pelanggan = mysqli_num_rows(mysqli_query($koneksi,
"SELECT * FROM pelanggan"));

$total_penjualan = mysqli_num_rows(mysqli_query($koneksi,
"SELECT * FROM penjualan"));

/* =========================
   TOTAL PENDAPATAN
========================= */

$pendapatan = mysqli_fetch_array(mysqli_query($koneksi,

"SELECT SUM(total) as total_pendapatan
FROM penjualan"));

$total_pendapatan = $pendapatan['total_pendapatan'];

if($total_pendapatan == NULL){
    $total_pendapatan = 0;
}

/* =========================
   TRANSAKSI TERBARU
========================= */

$transaksi = mysqli_query($koneksi,

"SELECT

penjualan.id_penjualan,
penjualan.tanggal,

pelanggan.nama_pelanggan,

barang.nama_barang,
barang.harga,
barang.stok,

detail_penjualan.qty,
detail_penjualan.subtotal

FROM detail_penjualan

JOIN penjualan
ON detail_penjualan.id_penjualan = penjualan.id_penjualan

JOIN pelanggan
ON penjualan.id_pelanggan = pelanggan.id_pelanggan

JOIN barang
ON detail_penjualan.id_barang = barang.id_barang

ORDER BY penjualan.tanggal DESC,
penjualan.id_penjualan DESC

LIMIT 10");

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Dashboard Danish Jaya Motor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

/* =========================
   BODY
========================= */

body{
    background:#f1f5f9;
    font-family:'Segoe UI',sans-serif;
}

/* =========================
   SIDEBAR
========================= */

.sidebar{
    width:260px;
    height:100vh;
    position:fixed;
    background:#0f172a;
    padding:20px;
    overflow:auto;
}

.logo{
    text-align:center;
    margin-bottom:35px;
}

.logo h2{
    color:white;
    font-weight:bold;
}

.logo p{
    color:#cbd5e1;
    font-size:14px;
}

.sidebar a{
    display:block;
    color:white;
    text-decoration:none;
    padding:14px;
    border-radius:12px;
    margin-bottom:10px;
    transition:0.3s;
}

.sidebar a:hover{
    background:#1e293b;
}

.sidebar a.active{
    background:#2563eb;
}

/* =========================
   CONTENT
========================= */

.content{
    margin-left:260px;
    padding:30px;
}

/* =========================
   HERO
========================= */

.hero{
    position:relative;
    height:280px;
    border-radius:25px;
    overflow:hidden;
    margin-bottom:30px;
    box-shadow:0 10px 30px rgba(0,0,0,0.15);
}

.hero img{
    width:100%;
    height:100%;
    object-fit:cover;
}

.overlay{
    position:absolute;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(15,23,42,0.75);
}

.hero-content{
    position:absolute;
    top:50%;
    left:40px;
    transform:translateY(-50%);
    color:white;
}

.hero-content h1{
    font-size:42px;
    font-weight:bold;
}

.hero-content p{
    font-size:18px;
    color:#e2e8f0;
}

/* =========================
   CARD DASHBOARD
========================= */

.card-dashboard{
    border:none;
    border-radius:20px;
    padding:25px;
    color:white;
    position:relative;
    overflow:hidden;
    transition:0.3s;
}

.card-dashboard:hover{
    transform:translateY(-5px);
}

.card-dashboard i{
    position:absolute;
    right:20px;
    bottom:15px;
    font-size:60px;
    opacity:0.2;
}

.bg1{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
}

.bg2{
    background:linear-gradient(135deg,#10b981,#059669);
}

.bg3{
    background:linear-gradient(135deg,#f59e0b,#d97706);
}

.bg4{
    background:linear-gradient(135deg,#ef4444,#dc2626);
}

/* =========================
   TABLE
========================= */

.card-table{
    border:none;
    border-radius:20px;
    overflow:hidden;
}

.table thead{
    background:#0f172a;
    color:white;
}

.table th{
    padding:15px;
}

.table td{
    vertical-align:middle;
    padding:15px;
}

/* =========================
   BADGE
========================= */

.badge-stock{
    background:#dcfce7;
    color:#166534;
    padding:8px 12px;
    border-radius:10px;
    font-size:13px;
}

.badge-total{
    background:#dbeafe;
    color:#1d4ed8;
    padding:8px 12px;
    border-radius:10px;
    font-size:13px;
}

/* =========================
   RESPONSIVE
========================= */

@media(max-width:768px){

    .sidebar{
        width:100%;
        height:auto;
        position:relative;
    }

    .content{
        margin-left:0;
    }

    .hero{
        height:220px;
    }

    .hero-content h1{
        font-size:28px;
    }

}

</style>

</head>

<body>

<!-- =========================
     SIDEBAR
========================= -->

<div class="sidebar">

<div class="logo">

<h2>Danish Motor</h2>

<p>Sistem Informasi Penjualan</p>

</div>

<a href="dashboard.php" class="active">

<i class="bi bi-speedometer2"></i>
Dashboard

</a>

<a href="barang/index.php">

<i class="bi bi-box-seam"></i>
Data Barang

</a>

<a href="pelanggan/index.php">

<i class="bi bi-people"></i>
Data Pelanggan

</a>

<a href="penjualan/index.php">

<i class="bi bi-cart-check"></i>
Penjualan

</a>

<a href="laporan/index.php">

<i class="bi bi-graph-up-arrow"></i>
Laporan Keuangan

</a>

<a href="auth/logout.php">

<i class="bi bi-box-arrow-right"></i>
Logout

</a>

</div>

<!-- =========================
     CONTENT
========================= -->

<div class="content">

<!-- HERO -->

<div class="hero">

<img src="https://images.unsplash.com/photo-1558981806-ec527fa84c39?q=80&w=1400"
alt="Bengkel Motor">

<div class="overlay"></div>

<div class="hero-content">

<h1>Danish Jaya Motor</h1>

<p>
Sistem Informasi Penjualan Bengkel Motor Modern dan Terintegrasi
</p>

</div>

</div>

<!-- =========================
     CARD DASHBOARD
========================= -->

<div class="row">

<div class="col-md-3 mb-4">

<div class="card-dashboard bg1">

<h5>Total Barang</h5>

<h1><?= $total_barang; ?></h1>

<i class="bi bi-box-seam"></i>

</div>

</div>

<div class="col-md-3 mb-4">

<div class="card-dashboard bg2">

<h5>Total Pelanggan</h5>

<h1><?= $total_pelanggan; ?></h1>

<i class="bi bi-people-fill"></i>

</div>

</div>

<div class="col-md-3 mb-4">

<div class="card-dashboard bg3">

<h5>Total Penjualan</h5>

<h1><?= $total_penjualan; ?></h1>

<i class="bi bi-cart-check-fill"></i>

</div>

</div>

<div class="col-md-3 mb-4">

<div class="card-dashboard bg4">

<h5>Total Pendapatan</h5>

<h4>

Rp <?= number_format($total_pendapatan,0,',','.'); ?>

</h4>

<i class="bi bi-cash-stack"></i>

</div>

</div>

</div>

<!-- =========================
     TRANSAKSI TERBARU
========================= -->

<div class="card card-table shadow">

<div class="card-header bg-white border-0 p-4">

<h4 class="fw-bold">

<i class="bi bi-clock-history"></i>
Transaksi Penjualan Terbaru

</h4>

</div>

<div class="card-body">

<div class="table-responsive">

<table class="table table-hover table-bordered align-middle">

<thead>

<tr>

<th>No</th>
<th>Tanggal</th>
<th>Pelanggan</th>
<th>Barang</th>
<th>Harga</th>
<th>Qty</th>
<th>Subtotal</th>
<th>Stok Tersedia</th>

</tr>

</thead>

<tbody>

<?php

$no = 1;

if(mysqli_num_rows($transaksi) > 0){

while($data = mysqli_fetch_array($transaksi)){

?>

<tr>

<td><?= $no++; ?></td>

<td>

<?= date('d-m-Y',
strtotime($data['tanggal'])); ?>

</td>

<td>

<?= $data['nama_pelanggan']; ?>

</td>

<td>

<?= $data['nama_barang']; ?>

</td>

<td>

Rp <?= number_format($data['harga'],0,',','.'); ?>

</td>

<td>

<?= $data['qty']; ?>

</td>

<td>

<span class="badge-total">

Rp <?= number_format($data['subtotal'],0,',','.'); ?>

</span>

</td>

<td>

<span class="badge-stock">

<?= $data['stok']; ?> Unit

</span>

</td>

</tr>

<?php

}

}else{

?>

<tr>

<td colspan="8" class="text-center">

Belum ada transaksi penjualan

</td>

</tr>

<?php } ?>

</tbody>

</table>

</div>

</div>

</div>

</div>

</body>
</html>