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


// Query untuk mengambil data admin dengan JOIN
$query = "
    SELECT 
        p.id_user,
        p.nama_lengkap AS nama_admin,
        p.role,
        k.nama_kecamatan,
        d.nama_desa,
        o.nama_kantor
    FROM 
        pengguna p
    LEFT JOIN 
        kecamatan k ON p.id_kecamatan = k.id_kecamatan
    LEFT JOIN 
        desa d ON p.id_desa = d.id_desa
    LEFT JOIN 
        kantor o ON p.id_kantor = o.id_kantor
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Info Admin</title>
    <link rel="stylesheet" href="info.css">
    <script src="superscript.js"></script>
</head>
<body>
    <!-- Navbar -->
    <?php include 'superheader.php'?>

   <!-- Konten Utama -->
<div class="container_utama">
    <div class="container1">
        <div class="kembali">
            <a href="supersimina.php">Kembali</a>
        </div>
    </div>

    <div class="container2">
        <h1>Daftar Admin</h1>

        <div class="tambah">
            <a href="tambah_admin.php" >Tambah</a>
        </div>

        <!-- Search Bar -->
        <div class="div-bar">
            <input class="searchbar" type="searchbar" id="searchInputAdmin" onkeyup="filterTable('searchInputAdmin', 'adminTable')" placeholder="Cari admin...">
        </div>
    </div>
    <!-- Tabel Data Admin -->
    <div class="table-container">
        <table id="adminTable">
            <thead>
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Role</th>
                    <th>Kecamatan</th>
                    <th>Desa</th>
                    <th>Kantor</th>
                    <th>Edit</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr style="height: 20px;">
                            <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['nama_admin'])); ?></td>
                            <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['role'])); ?></td>
                            <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['nama_kecamatan'] ?? '-')); ?></td>
                            <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['nama_desa'] ?? '-')); ?></td>
                            <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['nama_kantor'] ?? '-')); ?></td>
                            <td class="edit">
                                <a href="edit_admin.php?id=<?php echo $row['id_user']; ?>" title="Edit Data">
                                    <img src="../image/edit.png" alt="Edit">
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">Tidak ada data admin.</td>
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
