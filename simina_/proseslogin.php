<?php
session_start();

// Aktifkan error reporting untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "koneksi.php";

// Periksa koneksi database
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
} else {
    echo "Koneksi berhasil<br>"; // Hapus setelah verifikasi
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "Metode POST diterima<br>"; // Debugging
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    echo "Username: $username, Password: $password<br>"; // Debugging

    if (empty($username) || empty($password)) {
        echo "Field kosong terdeteksi<br>"; // Debugging
        header("Location: login.php?error=empty_fields");
        exit();
    }

    // Query untuk mencari pengguna
    $query = $conn->prepare("SELECT id_user, nama_lengkap, role, password, id_kecamatan, id_desa, id_kantor FROM pengguna WHERE username = ?");
    $query->bind_param("s", $username);
    
    if (!$query->execute()) {
        echo "Query gagal: " . $query->error . "<br>"; // Debugging
        error_log("Query gagal: " . $query->error);
        header("Location: login.php?error=database_error");
        exit();
    }

    $result = $query->get_result();
    $user = $result->fetch_assoc();

    // Tutup statement
    $query->close();

    if (!$user) {
        echo "User tidak ditemukan<br>"; // Debugging
        header("Location: login.php?error=user_not_found");
        exit();
    }

    echo "User ditemukan: " . $user['role'] . "<br>"; // Debugging

    // Verifikasi password
    if (!password_verify($password, $user['password'])) {
        echo "Password salah<br>"; // Debugging
        header("Location: login.php?error=wrong_password");
        exit();
    }

    // Set sesi untuk pengguna yang login
    $_SESSION['id_user'] = $user['id_user'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['id_kecamatan'] = $user['id_kecamatan'] ?? null;
    $_SESSION['id_desa'] = $user['id_desa'] ?? null;
    $_SESSION['id_kantor'] = $user['id_kantor'] ?? null;

    echo "Sesi diatur: " . $_SESSION['role'] . "<br>"; // Debugging

    // Redirect berdasarkan role
    if ($user['role'] === 'SUPER ADMIN') {
        header("Location: superadmin/superSIMINA.php");
        exit();
    } elseif ($user['role'] === 'OPERATOR KECAMATAN') {
        header("Location: operator/operatorsimina.php");
        exit();
    } elseif ($user['role'] === 'OPERATOR DESA') {
        header("Location: operator/operatorsimina.php");
        exit();
    } elseif ($user['role'] === 'OPERATOR KANTOR') {
        header("Location: operator/operatorsimina.php");
        exit();
    } else {
        header("Location: login.php?error=invalid_role");
        exit();
    }
}

// Jika bukan POST, kembalikan ke halaman login
header("Location: login.php");
exit();
?>  