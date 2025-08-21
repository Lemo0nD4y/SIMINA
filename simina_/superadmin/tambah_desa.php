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

include 'superkoneksi.php';

$error = '';
$error_type = ''; // Untuk menentukan jenis error (nama_desa, kecamatan, atau duplikat)

// Ambil data kecamatan untuk dropdown
$kecamatan_result = $conn->query("SELECT id_kecamatan, nama_kecamatan FROM kecamatan");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_desa = $conn->real_escape_string($_POST['nama_desa']);
    $id_kecamatan = !empty($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;

    if (empty($nama_desa) && empty($id_kecamatan)) {
        $error = "Nama Desa dan Kecamatan tidak boleh kosong.";
        $error_type = 'both_empty';
    } elseif (empty($nama_desa)) {
        $error = "Nama Desa tidak boleh kosong.";
        $error_type = 'nama_desa_empty';
    } elseif (empty($id_kecamatan)) {
        $error = "Silakan pilih kecamatan terlebih dahulu.";
        $error_type = 'kecamatan_empty';
    } else {
        // Cek duplikat kombinasi nama_desa dan id_kecamatan
        $check_duplicate = $conn->prepare("SELECT COUNT(*) FROM desa WHERE nama_desa = ? AND id_kecamatan = ?");
        $check_duplicate->bind_param("si", $nama_desa, $id_kecamatan);
        $check_duplicate->execute();
        $check_duplicate->bind_result($count);
        $check_duplicate->fetch();
        $check_duplicate->close();

        if ($count > 0) {
            $error = "Kombinasi nama desa dan kecamatan sudah ada.";
            $error_type = 'duplicate';
        } else {
            // Insert data jika tidak ada duplikat
            $insert_query = $conn->prepare("INSERT INTO desa (nama_desa, id_kecamatan) VALUES (?, ?)");
            $insert_query->bind_param("si", $nama_desa, $id_kecamatan);
            
            if ($insert_query->execute()) {
                header("Location: info_desa.php");
                exit();
            } else {
                $error = "Error inserting data: " . $conn->error;
                $error_type = 'general_error';
            }
            $insert_query->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tambah Desa</title>
    <link rel="stylesheet" href="edit.css" />
    <style>
        .error-container {
            min-height: 24px; /* Ruang tetap untuk pesan error */
            text-align: center;
            margin: 10px 0;
        }
        .error {
            color: red;
            font-size: 0.9em;
        }
        .error-field {
            border: 1px solid red !important;
        }
        
        .button-group{
            display: flex;
            justify-content: flex-start;
            gap: 10px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="form-tambah-desa">
        <h2>Tambah Desa</h2>

        <form method="POST" action="">
            <div class="form-group">
                <label for="nama_desa">Nama Desa:</label>
                <input type="text" id="nama_desa" name="nama_desa" required 
                    class="<?php echo ($error_type == 'nama_desa_empty' || $error_type == 'both_empty' || $error_type == 'duplicate') ? 'error-field' : ''; ?>" />
            </div>

            <div class="form-group">
                <label for="id_kecamatan">Kecamatan:</label>
                <select id="id_kecamatan" name="id_kecamatan"
                    class="<?php echo ($error_type == 'kecamatan_empty' || $error_type == 'both_empty' || $error_type == 'duplicate') ? 'error-field' : ''; ?>">
                    <option value="">-- Pilih Kecamatan --</option>
                    <?php while ($row = $kecamatan_result->fetch_assoc()): ?>
                        <option value="<?php echo $row['id_kecamatan']; ?>">
                            <?php echo htmlspecialchars($row['nama_kecamatan']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="error-container">
                <?php if ($error): ?>
                    <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
            </div>

            <div class="button-group">
                <button type="submit" class="sub">Tambah</button>
                <a href="info_desa.php" class="batal">Batal</a>
            </div>
        </form>
    </div>

    <script src="superscript.js"></script>
</body>
</html>