<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "koneksi.php";
echo "File proseslogin.php dijalankan<br>";
echo "Koneksi database: " . (isset($conn) ? "Berhasil" : "Gagal") . "<br>";
?>