<?php
session_start();
include "koneksi.php";

$user_id = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null;
// $is_logged_in = $user_id !== null && isset($_SESSION['role']) && $_SESSION['role'] !== 'PUBLIK'; // Tidak dihapus agar tidak memengaruhi logout
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Header Tamu</title>
    <link rel="stylesheet" href="css/SIMINA.css">
    <style>
        
    </style>
</head>
<body>
    <div class="top-bar">
        <!-- Logo -->
        <div class="logo-container">
            <picture>
                <source srcset="image/logo simina.webp" type="image/webp">
                <img src="image/logo simina.webp" alt="logo" class="logo">
            </picture>
            <div class="logo-text">
                <h1>SIMINA</h1>
                <h2>SISTEM INFORMASI MINAHASA SATU DATA</h2>
            </div>
        </div>
        <!-- Logout -->
        <div class="nav-button">
            <img src="image/logout.png" class="image-content" onclick="logout()" />
        </div>
    </div>

    <script>
        // Fungsi logout (asumsi Anda punya logika logout)
        function logout() {
            if (confirm('Apakah Anda yakin ingin logout?')) {
                window.location.href = 'logout.php'; // Sesuaikan path logout
            }
        }
    </script>
</body>
</html>