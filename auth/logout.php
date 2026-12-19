<?php

session_start();

/* =========================
   HAPUS SEMUA SESSION
========================= */

session_unset();

session_destroy();

/* =========================
   REDIRECT KE HALAMAN AWAL
========================= */

header("Location: ../index.php");

exit;

?>