<?php
session_start();

// Cek apakah pengguna sudah login dan memiliki role SUPER ADMIN
if (!isset($_SESSION['nama_lengkap']) || $_SESSION['role'] !== 'SUPER ADMIN') {
    header("Location: ../login.php");
    exit();
}

// Sertakan file koneksi database
include 'superkoneksi.php';

// Ambil ID admin dari parameter URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: info_admin.php");
    exit();
}

$id_user = intval($_GET['id']);

// Hapus data admin
$query = $conn->prepare("DELETE FROM pengguna WHERE id_user = ?");
$query->bind_param("i", $id_user);

if ($query->execute()) {
    header("Location: info_admin.php");
} else {
    echo "<script>alert('Gagal menghapus admin: " . $conn->error . "');</script>";
    header("Location: info_admin.php");
}
exit();
?>