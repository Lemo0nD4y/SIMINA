<?php
session_start();

// Cek apakah pengguna sudah login dan memiliki role SUPERADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'SUPER ADMIN') {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'OPERATOR') {
        header("Location: ../operatorSIMINA.php"); // Ganti dengan halaman untuk Operator
        exit();
    } else {
        header("Location: ../login.php"); // Redirect ke login jika bukan SUPERADMIN atau belum login
        exit();
    }
}

// echo "<pre>";
// var_dump($_SESSION);
// echo "</pre>";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMINA</title>
    <link rel="stylesheet" href="SIMINA.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
</head>

<!-- NAVBAR -->
<body>
    <?php include "superheader.php"?>

    <div class="container-beranda">
        <p class="main-text">Selamat datang di SIMINA<br> Sistem Informasi Minahasa Satu Data,<br>Kemudahan dalam mengakses mencari data dengan cepat, tepat dan akurat.
        </p>
        <div class="container-box">
            <div class="box-kecamatan">
                <a href="superkecamatan.php">
                <img src="../image/home.png" class="home-png"/>
                <p class="text-kecamatan">DATA KECAMATAN</p>
                </a>
            </div>

            <div class="box-desa">
                <a href="superdesa.php">
                <img src="../image/village.png" class="desa-png"/>
                <p class="text-desa">DATA DESA</p>
                </a>
            </div>

            <div class="box-petunjuk">
                <a href="superpetunjuk.php">
                <img src="../image/idea.png" class="petunjuk-png"/>
                <p class="text-petunjuk">PETUNJUK</p>
                </a>
            </div>

            <div class="box-opd">
                <a href="superopd.php">
                <img src="../image/building.png" class="opd-png"/>
                <p class="text-opd">DATA OPD</p>
                </a>
            </div>
        </div>
        <img src="../image/logo simina.png" class="logosimina"/>
    </div>

    <script src="superscript.js"></script>
</body>
</html>