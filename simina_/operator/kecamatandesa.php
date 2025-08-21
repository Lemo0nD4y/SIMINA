<?php
session_start();
include "../koneksi.php";

// Debugging: Periksa nilai session
if (!isset($_SESSION['role'])) {
    error_log("Session 'role' tidak diatur pada " . date('Y-m-d H:i:s'));
}
if (!isset($_SESSION['id_kecamatan'])) {
    error_log("Session 'id_kecamatan' tidak diatur pada " . date('Y-m-d H:i:s'));
}

// Cek apakah pengguna adalah OPERATOR
if (!isset($_SESSION['role']) || 
    ($_SESSION['role'] !== 'OPERATOR KECAMATAN' && 
     $_SESSION['role'] !== 'OPERATOR DESA' && 
     $_SESSION['role'] !== 'OPERATOR KANTOR')) {
    header("Location: ../login.php");
    exit();
}

// Cek apakah parameter id kecamatan disediakan
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: operatordesa.php");
    exit();
}

$id_kecamatan = intval($_GET['id']);

// Hapus pembatasan kecamatan untuk OPERATOR DESA agar bisa melihat semua kecamatan
// Jika ingin tetap membatasi untuk role tertentu, tambahkan logika di sini

// Query untuk mengambil nama kecamatan
$query_kecamatan = "SELECT nama_kecamatan FROM kecamatan WHERE id_kecamatan = ?";
$stmt_kecamatan = $conn->prepare($query_kecamatan);
$stmt_kecamatan->bind_param("i", $id_kecamatan);
$stmt_kecamatan->execute();
$result_kecamatan = $stmt_kecamatan->get_result();
$kecamatan_data = $result_kecamatan->fetch_assoc();

if (!$kecamatan_data) {
    header("Location: operatordesa.php");
    exit();
}

$nama_kecamatan = $kecamatan_data['nama_kecamatan'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DATA DESA - <?php echo htmlspecialchars($nama_kecamatan); ?></title>
    <link rel="stylesheet" href="SIMINA.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
</head>

<body>
    <?php include "operatorheader.php"; ?>

    <div class="container">
        <div class="kembali-kecamatan">
        <a href="operatordesa.php">
            <p>Kembali</p>
        </a>
        </div>
        <h1 class="title">DESA DI KECAMATAN <?php echo htmlspecialchars($nama_kecamatan); ?></h1>
        <div class="kecamatan-grid">
            <?php
            // Query untuk mengambil data desa berdasarkan kecamatan
            $query_desa = "SELECT id_desa, nama_desa FROM desa WHERE id_kecamatan = ?";
            $stmt_desa = $conn->prepare($query_desa);
            $stmt_desa->bind_param("i", $id_kecamatan);
            $stmt_desa->execute();
            $result_desa = $stmt_desa->get_result();

            // Periksa apakah ada data
            if ($result_desa->num_rows > 0) {
                while ($row = $result_desa->fetch_assoc()) {
                    $link = "isidesa_operator.php?id=" . htmlspecialchars($row['id_desa']);
                    echo '<a href="' . $link . '" class="card">';
                    echo '<img src="../image/logo minahasa 4k.png" alt="Logo Desa" class="card-logo">';
                    echo '<span class="card-title">' . htmlspecialchars(strtoupper($row['nama_desa'])) . '</span>';
                    echo '</a>';
                }
            } else {
                echo '<p class="no-data">Tidak ada data desa untuk kecamatan ini.</p>';
            }

            // Tutup statement dan koneksi
            $stmt_desa->close();
            $stmt_kecamatan->close();
            $conn->close();
            ?>
        </div>
    </div>

    

    <script src="superscript.js"></script>
</body>
</html>