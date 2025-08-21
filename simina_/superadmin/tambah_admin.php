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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']);
    $role = $conn->real_escape_string($_POST['role']);
    $id_kecamatan = !empty($_POST['id_kecamatan']) ? intval($_POST['id_kecamatan']) : null;
    $id_desa = !empty($_POST['id_desa']) ? intval($_POST['id_desa']) : null;
    $id_kantor = !empty($_POST['id_kantor']) ? intval($_POST['id_kantor']) : null;

    // Check if username already exists
    $check_query = $conn->prepare("SELECT username FROM pengguna WHERE username = ? LIMIT 1");
    $check_query->bind_param("s", $username);
    $check_query->execute();
    $check_result = $check_query->get_result();
    if ($check_result->num_rows > 0) {
        $error = "Username sudah ada, silakan gunakan username lain.";
    } else {
        // Hash password before storing
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Validasi berdasarkan role
        if (empty($nama_lengkap)) {
            $error = "Nama lengkap tidak boleh kosong.";
        } elseif (empty($username)) {
            $error = "Username tidak boleh kosong.";
        } elseif (empty($password)) {
            $error = "Password tidak boleh kosong.";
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
            // Insert data using prepared statement
            $insert_query = $conn->prepare("
                INSERT INTO pengguna (nama_lengkap, username, password, role, id_kecamatan, id_desa, id_kantor)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $insert_query->bind_param("ssssiii", $nama_lengkap, $username, $hashed_password, $role, $id_kecamatan, $id_desa, $id_kantor);

            if ($insert_query->execute()) {
                header("Location: info_admin.php");
                exit();
            } else {
                $error = "Error inserting record: " . $conn->error;
            }
            $insert_query->close();
        }
    }
    $check_query->close();
}

// Ambil data kecamatan dan kantor untuk dropdown
$kecamatan_result = $conn->query("SELECT id_kecamatan, nama_kecamatan FROM kecamatan");
$kantor_result = $conn->query("SELECT id_kantor, nama_kantor FROM kantor");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tambah Admin</title>
    <link rel="stylesheet" href="edit.css" />
    <style>
        .error-message {
            color: red;
            font-size: 14px;
            text-align: center;
            position: absolute;
            width: 100%;
            top: -10px; /* Jarak di atas tombol */
            left: 0;
            transition: opacity 0.3s;
            opacity: 0; /* Default disembunyikan */
            height: 0;
            overflow: hidden;
        }
        .error-message.show {
            opacity: 1;
            height: auto;
        }
        .input-error {
            border: 1px solid red !important;
        }
        
        /* CSS untuk layout grid */
        .form-layout {
            display: grid;
            grid-template-columns: 1fr;
            grid-template-rows: auto auto auto auto 1fr auto;
            gap: 15px;
            min-height: 513px; /* Tinggi form yang sudah Anda tambahkan */
        }
        
        /* Styling untuk form field */
        .form-field {
            grid-column: 1;
        }
        
        /* Container dinamis untuk fields tambahan */
        .dynamic-fields-container {
            grid-column: 1;
            grid-row: 5;
            display: grid;
            grid-template-rows: auto auto auto; /* Untuk Kecamatan, Desa, dan Kantor */
            gap: 10px; /* Kurangi gap untuk menarik Desa lebih ke atas */
            margin-top: -10px; /* Geser semua field dinamis ke atas */
        }
        
        /* Container untuk tombol di baris terakhir */
        .button-container {
            grid-column: 1;
            grid-row: 6;
            position: relative; /* Pastikan posisi relatif untuk anaknya */
            padding-top: 40px; /* Sesuaikan untuk memberi ruang error message */
        }
        
        /* Field yang bisa hilang/muncul */
        .dynamic-field {
            display: none;
            opacity: 0;
            height: 0;
            transition: opacity 0.3s, height 0.3s;
        }
        
        .dynamic-field.show {
            display: block;
            opacity: 1;
            height: auto;
        }
        
        /* Styling untuk semua label */
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        /* Styling untuk semua input dan select */
        input[type="text"],
        input[type="password"],
        select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
        }
        
        select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="%23333" viewBox="0 0 12 12"><path d="M6 8L2 4h8L6 8z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 8px center;
            cursor: pointer;
        }
        
        /* Styling untuk tombol */
        .btn {
            font-family: "Inter", sans-serif;
            font-size: 16px;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 10px;
        }
        
        .btn-primary {
            background-color: #28a745;
            color: white;
        }

        .btn-primary:hover {
            background-color: #196f2d;
        }
        
        .btn-secondary {
            color: #007bff;
            border: 1px solid #007bff;
            border-radius: 4px;
            padding: 10px 20px;
            text-align: center;
            margin-left: 0;
            text-decoration: none;
        }

        .btn-secondary:hover {
            background-color: #007bff;
            color: white;
        }
        
        h2 {
            color: #d9534f;
            text-align: center;
        }
    </style>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="form-tambah-admin">
        <h2>Tambah Data Admin</h2>

        <?php
            $username_error = false;
            if ($error && strpos($error, 'Username') !== false) {
                $username_error = true;
            }
        ?>

        <form method="POST" action="" class="form-layout">
            <!-- Field tetap: Nama Lengkap -->
            <div class="form-field">
                <label for="nama_lengkap">Nama Lengkap:</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo isset($_POST['nama_lengkap']) ? htmlspecialchars($_POST['nama_lengkap']) : ''; ?>" required <?php echo !empty($error) && empty($nama_lengkap) ? 'class="input-error"' : ''; ?> />
            </div>

            <!-- Field tetap: Username -->
            <div class="form-field">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required <?php echo $username_error ? 'class="input-error"' : ''; ?> />
            </div>

            <!-- Field tetap: Password -->
            <div class="form-field">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required <?php echo !empty($error) && empty($password) ? 'class="input-error"' : ''; ?> />
            </div>

            <!-- Field tetap: Role -->
            <div class="form-field">
                <label for="role">Role:</label>
                <select id="role" name="role" onchange="toggleFields()" required>
                    <option value="">-- Pilih Role --</option>
                    <option value="SUPER ADMIN" <?php echo (isset($_POST['role']) && $_POST['role'] == 'SUPER ADMIN') ? 'selected' : ''; ?>>SUPER ADMIN</option>
                    <option value="OPERATOR KECAMATAN" <?php echo (isset($_POST['role']) && $_POST['role'] == 'OPERATOR KECAMATAN') ? 'selected' : ''; ?>>OPERATOR KECAMATAN</option>
                    <option value="OPERATOR DESA" <?php echo (isset($_POST['role']) && $_POST['role'] == 'OPERATOR DESA') ? 'selected' : ''; ?>>OPERATOR DESA</option>
                    <option value="OPERATOR KANTOR" <?php echo (isset($_POST['role']) && $_POST['role'] == 'OPERATOR KANTOR') ? 'selected' : ''; ?>>OPERATOR KANTOR</option>
                </select>
            </div>

            <!-- Container untuk fields dinamis -->
            <div class="dynamic-fields-container">
                <!-- Field dinamis: Kecamatan -->
                <div class="dynamic-field" id="kecamatan_field">
                    <label for="id_kecamatan">Kecamatan:</label>
                    <select id="id_kecamatan" name="id_kecamatan" onchange="updateDesa()">
                        <option value="">-- Pilih Kecamatan --</option>
                        <?php 
                        // Reset pointer hasil query kecamatan
                        $kecamatan_result->data_seek(0);
                        while ($row = $kecamatan_result->fetch_assoc()): 
                            $selected = (isset($_POST['id_kecamatan']) && $_POST['id_kecamatan'] == $row['id_kecamatan']) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $row['id_kecamatan']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($row['nama_kecamatan']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Field dinamis: Desa -->
                <div class="dynamic-field" id="desa_field">
                    <label for="id_desa">Desa:</label>
                    <select id="id_desa" name="id_desa">
                        <option value="">-- Pilih Desa --</option>
                        <!-- Opsi desa akan diisi oleh JavaScript -->
                    </select>
                </div>

                <!-- Field dinamis: Kantor -->
                <div class="dynamic-field" id="kantor_field">
                    <label for="id_kantor">Kantor:</label>
                    <select id="id_kantor" name="id_kantor">
                        <option value="">-- Pilih Kantor --</option>
                        <?php 
                        // Reset pointer hasil query kantor
                        $kantor_result->data_seek(0);
                        while ($row = $kantor_result->fetch_assoc()): 
                            $selected = (isset($_POST['id_kantor']) && $_POST['id_kantor'] == $row['id_kantor']) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $row['id_kantor']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($row['nama_kantor']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <!-- Pesan error -->
            <div class="button-container">
                <div class="error-message <?php echo $error ? 'show' : ''; ?>">
                    <?php if ($error): ?>
                        <?php echo htmlspecialchars($error); ?>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary">Tambah Data</button>
                <a href="info_admin.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
    
    <script src="superscript.js"></script>
    <script>
        // Toggle fields berdasarkan role
        function toggleFields() {
            const role = document.getElementById('role').value;
            const kecamatanField = document.getElementById('kecamatan_field');
            const desaField = document.getElementById('desa_field');
            const kantorField = document.getElementById('kantor_field');

            // Reset semua field
            kecamatanField.classList.remove('show');
            desaField.classList.remove('show');
            kantorField.classList.remove('show');

            // Tampilkan field sesuai role
            if (role === 'OPERATOR KECAMATAN' || role === 'OPERATOR DESA') {
                kecamatanField.classList.add('show');
            }
            
            if (role === 'OPERATOR DESA') {
                desaField.classList.add('show');
            }
            
            if (role === 'OPERATOR KANTOR') {
                kantorField.classList.add('show');
            }

            if (role !== 'OPERATOR DESA') {
                document.getElementById('id_desa').innerHTML = '<option value="">-- Pilih Desa --</option>';
            }
        }

        // Update dropdown desa berdasarkan kecamatan
        function updateDesa() {
            const kecamatanId = document.getElementById('id_kecamatan').value;
            const desaDropdown = document.getElementById('id_desa');

            if (!kecamatanId) {
                desaDropdown.innerHTML = '<option value="">-- Pilih Desa --</option>';
                return;
            }

            fetch('get_desa.php?id_kecamatan=' + kecamatanId)
                .then(response => response.json())
                .then(data => {
                    desaDropdown.innerHTML = '<option value="">-- Pilih Desa --</option>';
                    data.forEach(desa => {
                        desaDropdown.innerHTML += `<option value="${desa.id_desa}">${desa.nama_desa}</option>`;
                    });
                })
                .catch(error => {
                    console.error('Error fetching desa:', error);
                    desaDropdown.innerHTML = '<option value="">-- Gagal memuat desa --</option>';
                });
        }

        // Panggil toggleFields saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            toggleFields();
            
            // Jika ada nilai kecamatan, perbarui dropdown desa
            const kecamatanValue = document.getElementById('id_kecamatan').value;
            if (kecamatanValue) {
                updateDesa();
            }
        });
    </script>
</body>
</html>