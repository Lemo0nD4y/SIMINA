<?php
// Konfigurasi koneksi
$host = "localhost";        // Host database
$username = "root";         // Username MySQL (default: root)
$password = "";             // Password MySQL (default: kosong di XAMPP)
$dbname = "sistem_kecamatan_desa";        // Nama database

// Logo minahasa 
$logo_path = "../image/logo minahasa 4k.png"; // Ganti dengan path logo sebenarnya

// Membuat koneksi
$conn = mysqli_connect($host, $username, $password, $dbname);

// Cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}




