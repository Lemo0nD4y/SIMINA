<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION['nama_lengkap'])) {
    header("Location: ../login.php");
    exit();
}

// Cek apakah pengguna memiliki role superadmin
if ($_SESSION['role'] !== 'SUPER ADMIN') {
    echo "<script>alert('Anda tidak memiliki akses ke halaman ini!');</script>";
    header("Location: ../login.php");
    exit();
}

// Sertakan file koneksi database
include 'superkoneksi.php';

// Query untuk mengambil data kecamatan
$query = "SELECT id_kecamatan, nama_kecamatan FROM kecamatan";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Info Kecamatan</title>
    <link rel="stylesheet" href="info.css" />
    <script src="superscript.js"></script>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="container_utama">
        <div class="container1">
            <div class="kembali">
                <a href="superSIMINA.php">Kembali</a>
            </div>
        </div>

        <div class="container2" style="display: flex; justify-content: flex-end; align-items: center; gap: 10px;">
            <h1 style="flex-grow: 1;">Daftar Kecamatan</h1>
            <div class="tambah">
                <a href="tambah_kecamatan.php">Tambah</a>
            </div>

            <!-- Search Bar -->
            <div class="div-bar">
                <input class="searchbar" type="searchbar" id="searchInputKecamatan" onkeyup="filterTable('searchInputKecamatan', 'kecamatanTable')" placeholder="Cari kecamatan...">
            </div>
        </div>

        <div class="table-container">
            <table id="kecamatanTable">
                <thead>
                    <tr>
                        <th>Nama Kecamatan</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr style="height: 20px;">
                                <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['nama_kecamatan'])); ?></td>
                                <td class="edit">
                                    <a href="edit_kecamatan.php?id=<?php echo $row['id_kecamatan']; ?>" title="Edit Data">
                                        <img src="../image/edit.png" alt="Edit" />
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2">Tidak ada data kecamatan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function filterTable(inputId, tableId) {
            var input, filter, table, tr, td, i, j, txtValue, shouldShow;
            input = document.getElementById(inputId);
            filter = input.value.toUpperCase();
            table = document.getElementById(tableId);
            tr = table.getElementsByTagName("tr");

            for (i = 1; i < tr.length; i++) { // start from 1 to skip header row
                tr[i].style.display = "none";
                td = tr[i].getElementsByTagName("td");
                shouldShow = false;
                for (j = 0; j < td.length; j++) {
                    if (td[j]) {
                        txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) {
                            shouldShow = true;
                            break;
                        }
                    }
                }
                if (shouldShow) {
                    tr[i].style.display = "";
                }
            }
        }
    </script>
</body>
</html>
