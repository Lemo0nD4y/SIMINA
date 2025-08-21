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

// Sertakan file koneksi database dan dapatkan koneksi
include 'superkoneksi.php';

// Periksa apakah koneksi database berhasil
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Debug: Periksa tabel yang ada
$tables_query = "SHOW TABLES";
$tables_result = $conn->query($tables_query);
if ($tables_result) {
    $tables = [];
    while ($table = $tables_result->fetch_array()) {
        $tables[] = $table[0];
    }
    if (!in_array('kantor', $tables)) {
        die("Error: Tabel 'kantor' tidak ditemukan di database.");
    }
}

// Debug: Periksa struktur tabel kantor
$columns_query = "SHOW COLUMNS FROM kantor";
$columns_result = $conn->query($columns_query);
if (!$columns_result) {
    die("Error: Tidak dapat memeriksa struktur tabel kantor. " . $conn->error);
}

// Periksa apakah kolom yang dibutuhkan ada
$has_id_kantor = false;
$has_nama_kantor = false;
while ($column = $columns_result->fetch_assoc()) {
    if ($column['Field'] == 'id_kantor') $has_id_kantor = true;
    if ($column['Field'] == 'nama_kantor') $has_nama_kantor = true;
}
if (!$has_id_kantor || !$has_nama_kantor) {
    die("Error: Kolom yang dibutuhkan tidak ditemukan di tabel kantor.");
}

// Query untuk mengambil data kantor (tanpa join dengan kecamatan)
try {
    $query = "SELECT id_kantor, nama_kantor FROM kantor ORDER BY nama_kantor ASC";
    $result = $conn->query($query);
    
    // Periksa apakah query berhasil dieksekusi
    if (!$result) {
        throw new Exception("Error pada query: " . $conn->error);
    }
} catch (Exception $e) {
    die("Error pada database: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Info OPD</title>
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
            <h1 style="flex-grow: 1;">Daftar Kantor</h1>
            <div class="tambah">
                <a href="tambah_opd.php">Tambah</a>
            </div>

            <!-- Search Bar -->
            <div class="div-bar">
                <input class="searchbar" type="text" id="searchInputOpd" onkeyup="filterTable('searchInputOpd', 'opdTable')" placeholder="Cari kantor...">
            </div>
        </div>

        <div class="table-container">
            <table id="opdTable">
                <thead>
                    <tr>
                        <th>Nama Kantor</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr style="height: 20px;">
                                <td style="padding-left: 5px; padding-right: 5px;"><?php echo strtoupper(htmlspecialchars($row['nama_kantor'])); ?></td>
                                <td class="edit">
                                    <a href="edit_opd.php?id=<?php echo $row['id_kantor']; ?>" title="Edit Data">
                                        <img src="../image/edit.png" alt="Edit" />
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3">Tidak ada data OPD.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function filterTable(inputId, tableId) {
            var input, filter, table, tr, td, i, txtValue;
            input = document.getElementById(inputId);
            filter = input.value.toUpperCase();
            table = document.getElementById(tableId);
            tr = table.getElementsByTagName("tr");

            for (i = 1; i < tr.length; i++) { // start from 1 to skip header row
                td = tr[i].getElementsByTagName("td")[0]; // Hanya mencari di kolom nama kantor (kolom pertama)
                if (td) {
                    txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }
        }
    </script>
</body>
</html>