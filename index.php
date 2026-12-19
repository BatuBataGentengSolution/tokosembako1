<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Danish Jaya Motor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Segoe UI',sans-serif;
    background:#f1f5f9;
}

/* =========================
   NAVBAR
========================= */

.navbar{
    background:#0f172a;
    padding:15px 40px;
}

.navbar-brand{
    color:white;
    font-size:28px;
    font-weight:bold;
}

.navbar-brand:hover{
    color:white;
}

.nav-link{
    color:white !important;
    margin-left:20px;
    font-weight:500;
}

.btn-login{
    background:#2563eb;
    color:white;
    border-radius:12px;
    padding:10px 22px;
    text-decoration:none;
    transition:0.3s;
}

.btn-login:hover{
    background:#1d4ed8;
    color:white;
}

/* =========================
   HERO
========================= */

.hero{
    position:relative;
    height:90vh;
    overflow:hidden;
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
    left:50px;
    transform:translateY(-50%);
    color:white;
    max-width:650px;
}

.hero-content h1{
    font-size:60px;
    font-weight:bold;
    line-height:1.2;
}

.hero-content p{
    margin-top:20px;
    font-size:20px;
    color:#e2e8f0;
}

.hero-btn{
    margin-top:30px;
}

.hero-btn a{
    padding:14px 28px;
    border-radius:14px;
    text-decoration:none;
    margin-right:15px;
    font-weight:bold;
}

.btn-primary-custom{
    background:#2563eb;
    color:white;
}

.btn-primary-custom:hover{
    background:#1d4ed8;
    color:white;
}

.btn-outline-custom{
    border:2px solid white;
    color:white;
}

.btn-outline-custom:hover{
    background:white;
    color:#0f172a;
}

/* =========================
   PRODUK
========================= */

.section-title{
    text-align:center;
    margin-bottom:50px;
}

.section-title h2{
    font-size:40px;
    font-weight:bold;
    color:#0f172a;
}

.section-title p{
    color:#64748b;
}

.product-section{
    padding:80px 0;
}

.product-card{
    border:none;
    border-radius:25px;
    overflow:hidden;
    transition:0.3s;
    box-shadow:0 10px 20px rgba(0,0,0,0.08);
    background:white;
}

.product-card:hover{
    transform:translateY(-10px);
}

.product-card img{
    height:220px;
    object-fit:cover;
}

.product-card .card-body{
    padding:25px;
}

.product-card h5{
    font-weight:bold;
    color:#0f172a;
}

.price{
    color:#dc2626;
    font-size:22px;
    font-weight:bold;
}

/* =========================
   ABOUT
========================= */

.about{
    padding:80px 0;
    background:white;
}

.about-box{
    background:#0f172a;
    color:white;
    border-radius:25px;
    padding:50px;
}

.about-box h2{
    font-size:42px;
    font-weight:bold;
}

.about-box p{
    margin-top:20px;
    color:#cbd5e1;
    line-height:1.8;
}

/* =========================
   FOOTER
========================= */

.footer{
    background:#0f172a;
    color:white;
    padding:30px;
    text-align:center;
}

/* =========================
   RESPONSIVE
========================= */

@media(max-width:768px){

.hero-content h1{
    font-size:38px;
}

.hero-content p{
    font-size:16px;
}

.hero{
    height:80vh;
}

}

</style>

</head>

<body>

<!-- =========================
     NAVBAR
========================= -->

<nav class="navbar navbar-expand-lg navbar-dark fixed-top">

<div class="container-fluid">

<a class="navbar-brand" href="#">
<i class="bi bi-tools"></i>
Danish Motor
</a>

<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
<span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="navbarNav">

<ul class="navbar-nav ms-auto align-items-center">

<li class="nav-item">
<a class="nav-link" href="#produk">Produk</a>
</li>

<li class="nav-item">
<a class="nav-link" href="#tentang">Tentang</a>
</li>

<li class="nav-item ms-3">
<a href="auth/login.php" class="btn-login">
<i class="bi bi-box-arrow-in-right"></i>
Login
</a>
</li>

</ul>

</div>

</div>

</nav>

<!-- =========================
     HERO
========================= -->

<section class="hero">

<img src="https://images.unsplash.com/photo-1558981806-ec527fa84c39?q=80&w=1600" alt="Bengkel Motor">

<div class="overlay"></div>

<div class="hero-content">

<h1>
Sistem Informasi Penjualan Danish Jaya Motor
</h1>

<p>
Menyediakan berbagai alat bengkel, sparepart motor, oli, ban, aki, dan perlengkapan servis motor berkualitas dengan sistem penjualan modern berbasis web.
</p>

<div class="hero-btn">

<a href="auth/login.php" class="btn-primary-custom">
<i class="bi bi-cart-check"></i>
Masuk Sistem
</a>

<a href="#produk" class="btn-outline-custom">
<i class="bi bi-tools"></i>
Lihat Produk
</a>

</div>

</div>

</section>

<!-- =========================
     PRODUK
========================= -->

<section class="product-section" id="produk">

<div class="container">

<div class="section-title">

<h2>Produk Bengkel Danish Motor</h2>

<p>
Berbagai perlengkapan bengkel dan sparepart motor berkualitas
</p>

</div>

<div class="row g-4">

<div class="col-md-3">

<div class="card product-card h-100">

<img src="https://images.unsplash.com/photo-1625047509248-ec889cbff17f?q=80&w=1200" class="card-img-top" alt="Oli Motor">

<div class="card-body">

<h5>Oli Motor Premium</h5>

<p>
Oli motor berkualitas untuk performa mesin lebih maksimal.
</p>

<div class="price">
Rp 85.000
</div>

</div>

</div>

</div>

<div class="col-md-3">

<div class="card product-card h-100">

<img src="https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?q=80&w=1200" class="card-img-top" alt="Ban Motor">

<div class="card-body">

<h5>Ban Motor Tubeless</h5>

<p>
Ban motor tubeless dengan kualitas terbaik dan tahan lama.
</p>

<div class="price">
Rp 350.000
</div>

</div>

</div>

</div>

<div class="col-md-3">

<div class="card product-card h-100">

<img src="https://images.unsplash.com/photo-1517524008697-84bbe3c3fd98?q=80&w=1200" class="card-img-top" alt="Aki Motor">

<div class="card-body">

<h5>Aki Motor</h5>

<p>
Aki motor berkualitas tinggi dengan daya tahan maksimal.
</p>

<div class="price">
Rp 275.000
</div>

</div>

</div>

</div>

<div class="col-md-3">

<div class="card product-card h-100">

<img src="https://images.unsplash.com/photo-1581092580497-e0d23cbdf1dc?q=80&w=1200" class="card-img-top" alt="Alat Bengkel">

<div class="card-body">

<h5>Peralatan Bengkel</h5>

<p>
Kunci, obeng, dongkrak, dan perlengkapan servis lengkap.
</p>

<div class="price">
Rp 150.000
</div>

</div>

</div>

</div>

</div>

</div>

</section>

<!-- =========================
     ABOUT
========================= -->

<section class="about" id="tentang">

<div class="container">

<div class="about-box">

<div class="row align-items-center">

<div class="col-md-6">

<h2>Danish Jaya Motor</h2>

<p>
Danish Jaya Motor adalah bengkel dan toko sparepart motor yang menyediakan berbagai kebutuhan servis dan perlengkapan kendaraan roda dua. Sistem informasi penjualan berbasis web ini membantu pengelolaan transaksi, stok barang, laporan keuangan, dan pelayanan pelanggan secara cepat dan modern.
</p>

</div>

<div class="col-md-6 text-center">

<img src="https://images.unsplash.com/photo-1503376780353-7e6692767b70?q=80&w=1200"
class="img-fluid rounded-4"
alt="Motor">

</div>

</div>

</div>

</div>

</section>

<!-- =========================
     FOOTER
========================= -->

<footer class="footer">

<h5>Danish Jaya Motor</h5>

<p>
Sistem Informasi Penjualan Bengkel Motor Berbasis Web
</p>

<p>
© 2026 Danish Motor. All Rights Reserved.
</p>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>