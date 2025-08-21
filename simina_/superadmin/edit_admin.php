<?php
session_start();

// Cek apakah pengguna sudah login dan memiliki role SUPER ADMIN
if (!isset($_SESSION['nama_lengkap']) || $_SESSION['role'] !== 'SUPER ADMIN') {
    header("Location: ../login.php");
    exit();
}

// Sertakan file koneksi database
include 'superkoneksi.php';

// Ambil ID admin dari parameter URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: info_admin.php");
    exit();
}

$id_user = intval($_GET['id']);

// Ambil data admin yang akan diedit
$query = $conn->prepare("SELECT id_user, nama_lengkap, username, role, id_kecamatan, id_desa, id_kantor 
                         FROM pengguna 
                         WHERE id_user = ?");
$query->bind_param("i", $id_user);
$query->execute();
$result = $query->get_result();
$admin = $result->fetch_assoc();

if (!$admin) {
    header("Location: info_admin.php");
    exit();
}

// Ambil data untuk dropdown
$kecamatan_result = $conn->query("SELECT id_kecamatan, nama_kecamatan FROM kecamatan");
$kantor_result = $conn->query("SELECT id_kantor, nama_kantor FROM kantor");

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
    $role = $conn->real_escape_string($_POST['role']);
    $id_kecamatan = !empty($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;
    $id_desa = !empty($_POST['id_desa']) ? intval($_POST['id_desa']) : null;
    $id_kantor = !empty($_POST['id_kantor']) ? intval($_POST['id_kantor']) : null;

    // Validasi berdasarkan role
    if (empty($nama_lengkap)) {
        $error = "Nama lengkap tidak boleh kosong.";
    } elseif (empty($role)) {
        $error = "Role harus dipilih.";
    } elseif ($role === 'OPERATOR KECAMATAN' && !$id_kecamatan) {
        $error = "Kecamatan harus dipilih untuk role OPERATOR KECAMATAN.";
    } elseif ($role === 'OPERATOR DESA' && !$id_kecamatan) {
        $error = "Kecamatan harus dipilih untuk role OPERATOR DESA.";
    } elseif ($role === 'OPERATOR DESA' && !$id_desa) {
        $error = "Desa harus dipilih untuk role OPERATOR DESA.";
    } elseif ($role === 'OPERATOR KANTOR' && !$id_kantor) {
        $error = "Kantor harus dipilih untuk role OPERATOR KANTOR.";
    } else {
        // Update data
        $query = $conn->prepare("UPDATE pengguna SET nama_lengkap = ?, role = ?, id_kecamatan = ?, id_desa = ?, id_kantor = ? WHERE id_user = ?");
        $query->bind_param("sssiii", $nama_lengkap, $role, $id_kecamatan, $id_desa, $id_kantor, $id_user);

        if ($query->execute()) {
            header("Location: info_admin.php");
            exit();
        } else {
            $error = "Gagal memperbarui admin: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Admin</title>
    <link rel="stylesheet" href="edit.css" />
    <style>
        .error-message {
            color: red;
            font-size: 14px;
            text-align: center;
            margin-bottom: 0px;
        }
        .input-error {
            border: 1px solid red !important;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .form-group input[type="text"],
        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
            background-color: #fff;
            color: #333;
        }
        .form-group select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="%23333" viewBox="0 0 12 12"><path d="M6 8L2 4h8L6 8z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 8px center;
            cursor: pointer;
        }
        
        /* Form utama dengan tinggi tetap */
        .form-tambah-admin {
            height: auto;
            position: relative;
        }
        
        /* Area untuk fields dengan tinggi tetap */
        .form-container {
            position: relative;
        }
        
        /* Area fields dinamis dengan tinggi tetap */
        .dynamic-fields {
            position: relative;
            height: 220px; /* Tinggi tetap yang cukup untuk menampung semua field */
        }
        
        /* Field-field akan diposisikan absolute dalam dynamic-fields */
        .form-group {
            width: 100%;
        }
        
        /* Area pesan error dengan tinggi tetap */
        .error-container {
            height: 20px;
            margin-bottom: 15px;
            position: relative;
        }
        
        /* Tombol dengan posisi tetap */
        .button-container {
            position: relative;
            height: auto;
            margin-top: 20px; /* Jarak dari fields terakhir */
        }
        
        .button-group-admin {
            width: 100%;
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }
        
        .button-group-admin button,
        .button-group-admin a {
            padding: 10px 20px;
            margin-right: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .button-group-admin .sub-admin {
            background-color: #28a745;
            color: white;
        }

        .button-group-admin .sub-admin:hover {
            background-color: #196f2d;
            color: white;
        }

        .button-group-admin .batal-admin {
            color: #007bff;
            border: 1px solid #007bff;
            text-decoration: none;
            display: inline-block;
        }

        .button-group-admin .batal-admin:hover {
            background-color: #007bff;
            color: white;
        }

        .button-group-admin .edit-credential {
            background-color: #007bff;
            color: white;
            text-decoration: none;
        }

        .button-group-admin .edit-credential:hover {
            background-color: rgb(0, 80, 166);
            color: white;
            text-decoration: none;
        }

        .button-group-admin .delete-admin {
            background-color: #dc3545;
            color: white;
            text-decoration: none;
            display: inline-block;
        }

        .button-group-admin .delete-admin:hover {
            background-color: #772222;
        }

        /* Modal Styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 20% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 400px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            font-family: Arial, sans-serif;
            text-align: center;
        }

        .modal-content p {
            font-size: 16px;
            margin-bottom: 20px;
            color: #333;
        }

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
        }

        .confirm-btn {
            background-color: #d9534f;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
            text-decoration: none;
        }

        .confirm-btn:hover {
            background-color: #c9302c;
        }

        .cancel-btn {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .cancel-btn:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="form-tambah-admin">
        <h2>Edit Data Admin</h2>

        <form method="POST" action="">
            <div class="form-container">
                <div class="dynamic-fields">
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap:</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($admin['nama_lengkap']); ?>" required />
                    </div>

                    <div class="form-group">
                        <label for="role">Role:</label>
                        <select id="role" name="role" onchange="toggleFields()" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="SUPER ADMIN" <?php echo $admin['role'] === 'SUPER ADMIN' ? 'selected' : ''; ?>>SUPER ADMIN</option>
                            <option value="OPERATOR KECAMATAN" <?php echo $admin['role'] === 'OPERATOR KECAMATAN' ? 'selected' : ''; ?>>OPERATOR KECAMATAN</option>
                            <option value="OPERATOR DESA" <?php echo $admin['role'] === 'OPERATOR DESA' ? 'selected' : ''; ?>>OPERATOR DESA</option>
                            <option value="OPERATOR KANTOR" <?php echo $admin['role'] === 'OPERATOR KANTOR' ? 'selected' : ''; ?>>OPERATOR KANTOR</option>
                        </select>
                    </div>

                    <!-- Semua field selalu ada dalam DOM -->
                    <div class="form-group" id="kecamatan_field" <?php echo ($admin['role'] !== 'OPERATOR KECAMATAN' && $admin['role'] !== 'OPERATOR DESA') ? 'style="display:none;"' : ''; ?>>
                        <label for="id_kecamatan">Kecamatan:</label>
                        <select id="id_kecamatan" name="id_kecamatan" onchange="updateDesa()">
                            <option value="">-- Pilih Kecamatan --</option>
                            <?php 
                            // Reset pointer kecamatan result
                            if ($kecamatan_result) {
                                $kecamatan_result->data_seek(0);
                                while ($row = $kecamatan_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $row['id_kecamatan']; ?>" <?php echo $admin['id_kecamatan'] == $row['id_kecamatan'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($row['nama_kecamatan']); ?>
                                </option>
                            <?php 
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group" id="desa_field" <?php echo $admin['role'] !== 'OPERATOR DESA' ? 'style="display:none;"' : ''; ?>>
                        <label for="id_desa">Desa:</label>
                        <select id="id_desa" name="id_desa">
                            <option value="">-- Pilih Desa --</option>
                        </select>
                    </div>

                    <div class="form-group" id="kantor_field" <?php echo $admin['role'] !== 'OPERATOR KANTOR' ? 'style="display:none;"' : ''; ?>>
                        <label for="id_kantor">Kantor:</label>
                        <select id="id_kantor" name="id_kantor">
                            <option value="">-- Pilih Kantor --</option>
                            <?php 
                            // Reset pointer kantor result
                            if ($kantor_result) {
                                $kantor_result->data_seek(0);
                                while ($row = $kantor_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $row['id_kantor']; ?>" <?php echo $admin['id_kantor'] == $row['id_kantor'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($row['nama_kantor']); ?>
                                </option>
                            <?php 
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="error-container">
                    <p class="error-message" style="color: red; font-weight: bold; font-size: 14px; text-align: center; position: absolute; width: 100%; top: 80px; left: 0; margin: 0;">
                        <?php if ($error): ?>
                            <?php echo htmlspecialchars($error); ?>
                        <?php endif; ?>
                    </p>
                </div>
                
                <div class="button-container">
                    <div class="button-group-admin">
                        <button type="submit" class="sub-admin">Simpan Perubahan</button>
                        <a href="pwadmin.php?id=<?php echo $admin['id_user']; ?>" class="edit-credential">Edit Username dan Password</a>
                        <a href="#" class="delete-admin" id="deleteBtn">Hapus</a>
                        <a href="info_admin.php" class="batal-admin">Batal</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <p>Jika anda menghapus admin ini, maka dokumen yang diunggah oleh admin ini akan ikut terhapus. Apakah anda yakin?</p>
            <div class="modal-buttons">
                <a href="delete_admin.php?id=<?php echo $admin['id_user']; ?>" class="confirm-btn">Ya, Hapus</a>
                <button id="cancelDelete" class="cancel-btn">Batal</button>
            </div>
        </div>
    </div>

    <script src="superscript.js"></script>
    <script>
        // Toggle fields berdasarkan role
        function toggleFields() {
            const role = document.getElementById('role').value;
            const kecamatanField = document.getElementById('kecamatan_field');
            const desaField = document.getElementById('desa_field');
            const kantorField = document.getElementById('kantor_field');

            kecamatanField.style.display = (role === 'OPERATOR KECAMATAN' || role === 'OPERATOR DESA') ? 'block' : 'none';
            desaField.style.display = (role === 'OPERATOR DESA') ? 'block' : 'none';
            kantorField.style.display = (role === 'OPERATOR KANTOR') ? 'block' : 'none';

            if (role !== 'OPERATOR DESA') {
                document.getElementById('id_desa').innerHTML = '<option value="">-- Pilih Desa --</option>';
            } else if (role === 'OPERATOR DESA' && document.getElementById('id_kecamatan').value) {
                // Jika role adalah OPERATOR DESA dan kecamatan sudah dipilih, update desa
                updateDesa(<?php echo $admin['id_desa'] ? $admin['id_desa'] : 'null'; ?>);
            }
        }

        // Update dropdown desa berdasarkan kecamatan
        function updateDesa(selectedDesaId = null) {
            const kecamatanId = document.getElementById('id_kecamatan').value;
            const desaDropdown = document.getElementById('id_desa');

            if (!kecamatanId) {
                desaDropdown.innerHTML = '<option value="">-- Pilih Desa --</option>';
                return;
            }

            console.log('Fetching desa for kecamatanId:', kecamatanId);
            fetch('get_desa.php?id_kecamatan=' + kecamatanId)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Data received:', data);
                    desaDropdown.innerHTML = '<option value="">-- Pilih Desa --</option>';
                    if (data.length > 0) {
                        data.forEach(desa => {
                            const isSelected = (selectedDesaId && desa.id_desa == selectedDesaId) ? 'selected' : '';
                            desaDropdown.innerHTML += `<option value="${desa.id_desa}" ${isSelected}>${desa.nama_desa}</option>`;
                        });
                    } else {
                        desaDropdown.innerHTML += '<option value="">Tidak ada desa tersedia</option>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching desa:', error);
                    desaDropdown.innerHTML = '<option value="">-- Gagal memuat desa --</option>';
                });
        }

        // Inisialisasi dropdown desa saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            toggleFields();
            <?php if ($admin['role'] === 'OPERATOR DESA' && $admin['id_kecamatan']): ?>
                updateDesa(<?php echo $admin['id_desa']; ?>);
            <?php endif; ?>
        });

        // Modal delete confirmation
        const deleteBtn = document.getElementById('deleteBtn');
        const deleteModal = document.getElementById('deleteModal');
        const cancelDelete = document.getElementById('cancelDelete');

        deleteBtn.addEventListener('click', (e) => {
            e.preventDefault();
            deleteModal.style.display = 'block';
        });

        cancelDelete.addEventListener('click', () => {
            deleteModal.style.display = 'none';
        });

        // Close modal when clicking outside
        window.addEventListener('click', (event) => {
            if (event.target === deleteModal) {
                deleteModal.style.display = 'none';
            }
        });
    </script>
</body>
</html>