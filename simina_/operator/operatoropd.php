<?php
session_start();
include "../koneksi.php";

// Cek apakah pengguna adalah operator
if (!isset($_SESSION['role']) || 
    ($_SESSION['role'] !== 'OPERATOR KECAMATAN' && 
     $_SESSION['role'] !== 'OPERATOR DESA' && 
     $_SESSION['role'] !== 'OPERATOR KANTOR')) {
    header("Location: ../login.php");
    exit();
}
// Debug sesi
// var_dump($_SESSION); // Hapus atau komentari setelah debug
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DATA OPD</title>
    <link rel="stylesheet" href="SIMINA.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
</head>

<body>
    <?php include "operatorheader.php"; ?>

    <div class="container">
        <div class="kembali-kecamatan">
        <a href="operatorsimina.php">
            <p>Kembali</p>
        </a>
        </div>

        <h1 class="title">DATA OPD</h1>
        <div class="kecamatan-grid">
            <?php
            // Query untuk mengambil data OPD (asumsi tabel bernama 'kantor' dengan kolom id_kantor dan nama_kantor)
            $query = "SELECT id_kantor, nama_kantor FROM kantor";
            $result = $conn->query($query);

            // Periksa apakah ada data
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $link = "isiopd_operator.php?id=" . htmlspecialchars($row['id_kantor']);
                    echo '<a href="' . $link . '" class="card" onclick="console.log(\'Navigating to: ' . $link . '\');">';
                    echo '<img src="../image/logo minahasa 4k.png" alt="Logo OPD" class="card-logo">';
                    echo '<span class="card-title">' . htmlspecialchars($row['nama_kantor']) . '</span>';
                    echo '</a>';
                }
            } else {
                echo '<p class="no-data">Tidak ada data OPD.</p>';
            }

            // Tutup koneksi
            $conn->close();
            ?>
        </div>
    </div>

    
    <script src="superscript.js"></script>
</body>
</html>