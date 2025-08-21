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

// Ambil id kecamatan dari parameter GET
if (!isset($_GET['id'])) {
    header("Location: info_kecamatan.php");
    exit();
}

$id = intval($_GET['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        // Proses hapus data kecamatan
        $delete_query = "DELETE FROM kecamatan WHERE id_kecamatan = $id";
        if ($conn->query($delete_query) === TRUE) {
            header("Location: info_kecamatan.php");
            exit();
        } else {
            $error = "Error deleting record: " . $conn->error;
            $error_type = 'delete_error';
        }
    } else {
        // Proses update data kecamatan
        $nama_kecamatan = $conn->real_escape_string($_POST['nama_kecamatan']);

        if (empty($nama_kecamatan)) {
            $error = "Nama Kecamatan tidak boleh kosong.";
            $error_type = 'nama_kecamatan_empty';
        } else {
            // Cek duplikat nama_kecamatan, kecuali untuk data yang sedang diedit
            $check_duplicate = $conn->prepare("SELECT COUNT(*) FROM kecamatan WHERE nama_kecamatan = ? AND id_kecamatan != ?");
            $check_duplicate->bind_param("si", $nama_kecamatan, $id);
            $check_duplicate->execute();
            $check_duplicate->bind_result($count);
            $check_duplicate->fetch();
            $check_duplicate->close();

            if ($count > 0) {
                $error = "Nama kecamatan sudah ada.";
                $error_type = 'duplicate';
            } else {
                $update_query = $conn->prepare("UPDATE kecamatan SET nama_kecamatan = ? WHERE id_kecamatan = ?");
                $update_query->bind_param("si", $nama_kecamatan, $id);

                if ($update_query->execute()) {
                    header("Location: info_kecamatan.php");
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

// Ambil data kecamatan untuk ditampilkan di form
$query = "SELECT * FROM kecamatan WHERE id_kecamatan = $id LIMIT 1";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    header("Location: info_kecamatan.php");
    exit();
}

$kecamatan = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Kecamatan</title>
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

        .button-group {
            display: flex;
            justify-content: flex-start;
            gap: 10px;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="form-container-kecamatan">
        <h2>Edit Data Kecamatan</h2>

        <form method="POST" action="">
            <div class="form-group">
                <label for="nama_kecamatan">Nama Kecamatan:</label>
                <input type="text" id="nama_kecamatan" name="nama_kecamatan" value="<?php echo htmlspecialchars($kecamatan['nama_kecamatan']); ?>" required 
                    class="<?php echo isset($error) && ($error_type == 'nama_kecamatan_empty' || $error_type == 'duplicate') ? 'error-field' : ''; ?>" />
                <?php if (isset($error)): ?>
                    <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
            </div>

            <div class="button-group" style="gap: 5px;">
                <button type="submit" class="sub">Simpan Perubahan</button>
                <button type="button" id="deleteBtn" class="hapus">Hapus</button>
                <a href="info_kecamatan.php" class="batal">Batal</a>
            </div>
        </form>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <p>Jika Anda menghapus data ini, data admin, desa dan kantor yang terkait akan terhapus. Apakah Anda yakin?</p>
            <div class="modal-buttons">
                <button id="confirmDelete" class="confirm-btn">Ya, Hapus</button>
                <button id="cancelDelete" class="cancel-btn">Batal</button>
            </div>
        </div>
    </div>

    <script src="superscript.js"></script>
    <script>
        // Modal delete confirmation for edit_kecamatan.php
        const deleteBtn = document.getElementById('deleteBtn');
        const deleteModal = document.getElementById('deleteModal');
        const confirmDelete = document.getElementById('confirmDelete');
        const cancelDelete = document.getElementById('cancelDelete');
        const form = document.querySelector('form');

        deleteBtn.addEventListener('click', () => {
            deleteModal.style.display = 'block';
        });

        cancelDelete.addEventListener('click', () => {
            deleteModal.style.display = 'none';
        });

        confirmDelete.addEventListener('click', () => {
            // Create a hidden input to submit delete action
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'delete';
            input.value = '1';
            form.appendChild(input);
            form.submit();
        });

        // Close modal when clicking outside modal content
        window.addEventListener('click', (event) => {
            if (event.target === deleteModal) {
                deleteModal.style.display = 'none';
            }
        });
    </script>
</body>
</html>