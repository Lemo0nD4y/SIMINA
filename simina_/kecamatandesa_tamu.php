<?php
include "koneksi.php";

// Cek apakah parameter id kecamatan disediakan
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: desa.php"); // Ganti dengan halaman utama tamu
    exit();
}

$id_kecamatan = intval($_GET['id']);

// Query untuk mengambil nama kecamatan
$query_kecamatan = "SELECT nama_kecamatan FROM kecamatan WHERE id_kecamatan = ?";
$stmt_kecamatan = $conn->prepare($query_kecamatan);
$stmt_kecamatan->bind_param("i", $id_kecamatan);
$stmt_kecamatan->execute();
$result_kecamatan = $stmt_kecamatan->get_result();
$kecamatan_data = $result_kecamatan->fetch_assoc();

if (!$kecamatan_data) {
    header("Location: desa.php");
    exit();
}

$nama_kecamatan = $kecamatan_data['nama_kecamatan'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DATA DESA - <?php echo htmlspecialchars($nama_kecamatan); ?> (Tamu)</title>
    <link rel="stylesheet" href="css/SIMINA.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
</head>

<body>
    <?php include "header.php"; ?>

    <div class="containerkd">
        <div class="kembali-kd">
        <a href="desa.php">
            <p>Kembali</p>
        </a>
        </div>

        <h1 class="title" style="margin-top: 0;">DESA DI KECAMATAN <?php echo htmlspecialchars($nama_kecamatan); ?></h1>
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
                    $link = "isidesa_tamu.php?id=" . htmlspecialchars($row['id_desa']);
                    echo '<a href="' . $link . '" class="card">';
                    echo '<img src="image/logo minahasa 4k.png" alt="Logo Desa" class="card-logo">';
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


    <script src="script.js"></script>
</body>
</html>