<?php
// Memulai sesi jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah pengguna sudah login dan memiliki role SUPER ADMIN
if (!isset($_SESSION['nama_lengkap']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'SUPER ADMIN') {
    if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['OPERATOR KECAMATAN', 'OPERATOR DESA', 'OPERATOR KANTOR'])) {
        header("Location: ../operatorSIMINA.php");
        exit();
    } else {
        header("Location: ../login.php");
        exit();
    }
}

include "superkoneksi.php";

// Pastikan koneksi database berhasil
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>

<!-- Link ke file CSS -->
<link rel="stylesheet" href="supernavbar.css">
<style>
   .user-profile {
    position: relative;
    display: inline-block;
}

.profile-icon {
    width: 35px;
    height: 35px;
    cursor: pointer;
}


.user-profile:hover .profile-popup {
    display: block; /* Muncul saat hover */
}
</style>

<!-- Navbar -->
<nav class="top-bar">
    <!-- Logo di sebelah kiri -->
    <div class="logo-container">
        <img src="../image/logo simina.webp" alt="Logo SIMINA" class="logo" onerror="this.onerror=null; this.src='../image/logo simina.png';">
        <div class="logo-text">
            <h1>SIMINA</h1>
            <h2>SISTEM INFORMASI MINAHASA SATU DATA</h2>
        </div>
    </div>

    <!-- Tombol-tombol di sebelah kanan -->
    <div class="nav-button">
        <!-- Menu Utama -->
        <div class="menu-container">
            <a href="#" id="add-item-btn">
                <img src="../image/add.png" alt="Tambah Data" class="menu-icon" onerror="this.onerror=null; this.src='../image/add.png';">
            </a>
        </div>

        <!-- Profil Pengguna -->
        <div class="user-profile">
            <img src="../image/user.png" alt="Profil Pengguna" class="profile-icon" id="profile-icon" onerror="this.onerror=null; this.src='../image/user.png';">
            <div class="profile-popup" id="profile-popup">
                <div class="profile-popup-content">
                    <?php
                    if (isset($_SESSION['nama_lengkap']) && isset($_SESSION['role'])) {
                        echo '<p><strong>Nama:</strong> ' . htmlspecialchars($_SESSION['nama_lengkap']) . '</p>';
                        echo '<p><strong>Role:</strong> ' . htmlspecialchars($_SESSION['role']) . '</p>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Logout -->

            <img src="../image/logout.png" alt="Logout" class="logout-icon" onclick="logout()" onerror="this.onerror=null; this.src='../image/logout.png';" />

    </div>
</nav>

<!-- Pop-up untuk Menambahkan Data -->
<div id="add-item-popup" class="popup">
    <div class="popup-content">
        <h3>Tambah Data</h3>
        <ul>
            <li><a href="info_kecamatan.php">Info Kecamatan</a></li>
            <li><a href="info_desa.php">Info Desa</a></li>
            <li><a href="info_opd.php">Info OPD</a></li>
            <li><a href="info_admin.php">Info Admin</a></li>
        </ul>
        <button id="close-popup-btn">Tutup</button>
    </div>
</div>

<script src="superscript.js"></script>
