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

$query = "
    SELECT d.id_desa, d.nama_desa, k.nama_kecamatan
    FROM desa d
    LEFT JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Info Desa</title>
    <link rel="stylesheet" href="info.css" />
    <script src="superscript.js"></script>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="container_utama">
        <div class="container1">
            <div class="kembali">
                <a href="supersimina.php">Kembali</a>
            </div>
        </div>

        <div class="container2" style="display: flex; justify-content: flex-end; align-items: center; gap: 10px;">
            <h1 style="flex-grow: 1;">Daftar Desa</h1>
            <div class="tambah">
                <a href="tambah_desa.php">Tambah</a>
            </div>

            <!-- Search Bar -->
            <div class="div-bar">
                <input class="searchbar" type="searchbar" id="searchInputDesa" onkeyup="filterTable('searchInputDesa', 'desaTable')" placeholder="Cari desa...">
            </div>
        </div>

        <div class="table-container">
            <table id="desaTable">
                <thead>
                    <tr>
                        <th>Nama Desa</th>
                        <th>ID Kecamatan</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr style="height: 20px;">
                                <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['nama_desa'])); ?></td>
                                <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['nama_kecamatan'] ?? '-')); ?></td>
                                <td class="edit">
                                    <a href="edit_desa.php?id=<?php echo $row['id_desa']; ?>" title="Edit Data">
                                        <img src="../image/edit.png" alt="Edit" />
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3">Tidak ada data desa.</td>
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
