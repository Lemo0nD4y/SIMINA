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

// Ambil id desa dari parameter GET
if (!isset($_GET['id'])) {
    header("Location: info_desa.php");
    exit();
}

$id = intval($_GET['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        // Proses hapus data desa
        $delete_query = "DELETE FROM desa WHERE id_desa = $id";
        if ($conn->query($delete_query) === TRUE) {
            header("Location: info_desa.php");
            exit();
        } else {
            $error = "Error deleting record: " . $conn->error;
        }
    } else {
        // Proses update data desa
        $nama_desa = $conn->real_escape_string($_POST['nama_desa']);
        $id_kecamatan = !empty($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;

        if (empty($nama_desa)) {
            $error = "Nama Desa tidak boleh kosong.";
            $error_type = 'nama_desa_empty';
        } elseif (empty($id_kecamatan)) {
            $error = "Silakan pilih kecamatan terlebih dahulu.";
            $error_type = 'kecamatan_empty';
        } else {
            // Cek duplikat kombinasi nama_desa dan id_kecamatan, kecuali untuk data yang sedang diedit
            $check_duplicate = $conn->prepare("SELECT COUNT(*) FROM desa WHERE nama_desa = ? AND id_kecamatan = ? AND id_desa != ?");
            $check_duplicate->bind_param("sii", $nama_desa, $id_kecamatan, $id);
            $check_duplicate->execute();
            $check_duplicate->bind_result($count);
            $check_duplicate->fetch();
            $check_duplicate->close();

            if ($count > 0) {
                $error = "Kombinasi nama desa dan kecamatan sudah ada.";
                $error_type = 'duplicate';
            } else {
                $update_query = $conn->prepare("UPDATE desa SET nama_desa = ?, id_kecamatan = ? WHERE id_desa = ?");
                $update_query->bind_param("sii", $nama_desa, $id_kecamatan, $id);

                if ($update_query->execute()) {
                    header("Location: info_desa.php");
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

// Ambil data desa untuk ditampilkan di form
$query = "SELECT * FROM desa WHERE id_desa = $id LIMIT 1";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    header("Location: info_desa.php");
    exit();
}

$desa = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Desa</title>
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
            bottom: -40px; /* Jarak dari bawah dropdown */
            width: 100%;
        }
        .error-field {
            border: 1px solid red !important;
        }
    </style>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="form-container-desa">
        <h2>Edit Data Desa</h2>

        <form method="POST" action="">
            <div class="form-group">
                <label for="nama_desa">Nama Desa:</label>
                <input type="text" id="nama_desa" name="nama_desa" value="<?php echo htmlspecialchars($desa['nama_desa']); ?>" required 
                    class="<?php echo isset($error) && ($error_type == 'nama_desa_empty' || $error_type == 'duplicate') ? 'error-field' : ''; ?>" />
            </div>

            <div class="form-group">
                <label for="id_kecamatan">Kecamatan:</label>
                <select id="id_kecamatan" name="id_kecamatan"
                    class="<?php echo isset($error) && ($error_type == 'kecamatan_empty' || $error_type == 'duplicate') ? 'error-field' : ''; ?>">
                    <option value="">-- Pilih Kecamatan --</option>
                    <?php
                    $kecamatan_result = $conn->query("SELECT id_kecamatan, nama_kecamatan FROM kecamatan");
                    while ($row = $kecamatan_result->fetch_assoc()):
                    ?>
                        <option value="<?php echo $row['id_kecamatan']; ?>" <?php if ($row['id_kecamatan'] == $desa['id_kecamatan']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($row['nama_kecamatan']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <?php if (isset($error)): ?>
                    <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
            </div>

            <div class="button-group-opd" style="gap: 5px;">
                <button type="submit" class="sub-opd">Simpan Perubahan</button>
                <button type="button" id="deleteBtn" class="hapus-opd">Hapus</button>
                <a href="info_desa.php" class="batal-opd">Batal</a>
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
        // Modal delete confirmation for edit_desa.php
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