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

// Ambil id opd dari parameter GET
if (!isset($_GET['id'])) {
    header("Location: info_opd.php");
    exit();
}

$id = intval($_GET['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        // Proses hapus data opd
        $delete_query = "DELETE FROM kantor WHERE id_kantor = $id";
        if ($conn->query($delete_query) === TRUE) {
            header("Location: info_opd.php");
            exit();
        } else {
            $error = "Error deleting record: " . $conn->error;
            $error_type = 'delete_error';
        }
    } else {
        // Proses update data opd
        $nama_kantor = $conn->real_escape_string($_POST['nama_kantor']);

        if (empty($nama_kantor)) {
            $error = "Nama Kantor tidak boleh kosong.";
            $error_type = 'nama_kantor_empty';
        } else {
            // Cek duplikat nama_kantor, kecuali untuk data yang sedang diedit
            $check_duplicate = $conn->prepare("SELECT COUNT(*) FROM kantor WHERE nama_kantor = ? AND id_kantor != ?");
            $check_duplicate->bind_param("si", $nama_kantor, $id);
            $check_duplicate->execute();
            $check_duplicate->bind_result($count);
            $check_duplicate->fetch();
            $check_duplicate->close();

            if ($count > 0) {
                $error = "Nama kantor sudah ada.";
                $error_type = 'duplicate';
            } else {
                $update_query = $conn->prepare("UPDATE kantor SET nama_kantor = ? WHERE id_kantor = ?");
                $update_query->bind_param("si", $nama_kantor, $id);

                if ($update_query->execute()) {
                    header("Location: info_opd.php");
                    exit();
                } else {
                    $error = "Error updating record: " . $conn->error;
                    $error_type = 'general_error';
                }
                $update_query->close();
            }
        }
    }
}

// Ambil data opd untuk ditampilkan di form
$query = "SELECT * FROM kantor WHERE id_kantor = $id LIMIT 1";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    header("Location: info_opd.php");
    exit();
}

$opd = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit OPD</title>
    <link rel="stylesheet" href="edit.css" />
    <style>
        .form-group {
            position: relative; /* Untuk posisi absolut pesan error */
            margin-bottom: 15px;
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
            transition: opacity 0.3s;
            opacity: <?php echo isset($error) ? '1' : '0'; ?>;
            height: <?php echo isset($error) ? 'auto' : '0'; ?>;
            overflow: hidden;
        }
        .error-field {
            border: 1px solid red !important; /* Mengubah ke 2px agar lebih terlihat */
        }
    </style>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="form-tambah-kecamatan">
        <h2>Edit Kantor</h2>

        <form method="POST" action="">
            <input type="hidden" name="id_kantor" value="<?php echo $opd['id_kantor']; ?>">
            <div class="form-group">
                <label for="nama_kantor">Nama Kantor:</label>
                <input type="text" id="nama_kantor" name="nama_kantor" value="<?php echo htmlspecialchars($opd['nama_kantor']); ?>" required 
                    class="<?php echo isset($error) && ($error_type == 'nama_kantor_empty' || $error_type == 'duplicate') ? 'error-field' : ''; ?>" />
                <?php if (isset($error) && ($error_type == 'nama_kantor_empty' || $error_type == 'duplicate')): ?>
                    <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
            </div>

            <div class="button-group-opd">
                <button type="submit" class="sub-opd">Simpan Perubahan</button>
                <button type="button" id="deleteBtn" class="hapus-opd">Hapus</button>
                <a href="info_opd.php" class="batal-opd">Batal</a>
            </div>
        </form>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <p>Jika Anda menghapus data ini, data admin yang bertugas disini juga akan terhapus. Apakah Anda yakin?</p>
            <div class="modal-buttons">
                <button id="confirmDelete" class="confirm-btn">Ya, Hapus</button>
                <button id="cancelDelete" class="cancel-btn">Batal</button>
            </div>
        </div>
    </div>

    <script src="superscript.js"></script>
    <script>
        // JavaScript untuk modal hapus
        document.getElementById('deleteBtn').addEventListener('click', function() {
            document.getElementById('deleteModal').style.display = 'block';
        });

        document.getElementById('cancelDelete').addEventListener('click', function() {
            document.getElementById('deleteModal').style.display = 'none';
        });

        document.getElementById('confirmDelete').addEventListener('click', function() {
            document.querySelector('form').innerHTML += '<input type="hidden" name="delete" value="1">';
            document.querySelector('form').submit();
        });

        // Tutup modal jika klik di luar konten
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        });
    </script>
</body>
</html>