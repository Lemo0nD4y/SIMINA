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
$error_type = ''; // Untuk menentukan jenis error (nama_kantor atau duplikat)

// Ambil data kantor untuk cek duplikat
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kantor = $conn->real_escape_string($_POST['nama_kantor']);

    if (empty($nama_kantor)) {
        $error = "Nama OPD tidak boleh kosong.";
        $error_type = 'nama_kantor_empty';
    } else {
        // Cek duplikat nama_kantor
        $check_duplicate = $conn->prepare("SELECT COUNT(*) FROM kantor WHERE nama_kantor = ?");
        $check_duplicate->bind_param("s", $nama_kantor);
        $check_duplicate->execute();
        $check_duplicate->bind_result($count);
        $check_duplicate->fetch();
        $check_duplicate->close();

        if ($count > 0) {
            $error = "Nama kantor sudah ada.";
            $error_type = 'duplicate';
        } else {
            $insert_query = $conn->prepare("INSERT INTO kantor (nama_kantor) VALUES (?)");
            $insert_query->bind_param("s", $nama_kantor);

            if ($insert_query->execute()) {
                header("Location: info_opd.php");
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
    <title>Tambah OPD</title>
    <link rel="stylesheet" href="edit.css" />
    <style>
        .form-group {
            position: relative; /* Untuk posisi absolut pesan error */
        }
        .error {
            color: red;
            font-size: 0.9em;
            text-align: center;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            bottom: -40px; /* Jarak dari bawah input */
            width: 100%;
        }
        .error-field {
            border: 1px solid red !important;
        }
    </style>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="form-tambah-kecamatan">
        <h2>Tambah Kantor</h2>

        <form method="POST" action="">
            <div class="form-group">
                <label for="nama_kantor">Nama Kantor:</label>
                <input type="text" id="nama_kantor" name="nama_kantor" required 
                    class="<?php echo isset($error) && ($error_type == 'nama_kantor_empty' || $error_type == 'duplicate') ? 'error-field' : ''; ?>" />
                <?php if (isset($error)): ?>
                    <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
            </div>

            <div class="button-group-opd">
                <button type="submit" class="sub-opd">Tambah</button>
                <a href="info_opd.php" class="batal-opd">Batal</a>
            </div>
        </form>
    </div>
    <script src="superscript.js"></script>
</body>
</html>