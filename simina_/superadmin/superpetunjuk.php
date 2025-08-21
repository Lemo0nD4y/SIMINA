<?php
session_start();
include "../koneksi.php";
include "../config.php";

// Inisialisasi variabel
$is_super_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'SUPER ADMIN';
$id_user = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null; // Ambil ID pengguna dari sesi
$isi_petunjuk = ''; // Teks petunjuk default
$diperbarui_pada = ''; // Tambahkan variabel untuk menyimpan nilai diperbarui_pada
$diperbarui_oleh = null; // Tambahkan variabel untuk menyimpan nilai diperbarui_oleh
$nama_pengguna = 'Tidak diketahui'; // Variabel untuk nama lengkap
$error = '';
$success = '';

// Buat token CSRF untuk mencegah submission ganda
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Ambil teks petunjuk dari database
$stmt = $conn->prepare("SELECT id_petunjuk, isi_petunjuk, diperbarui_pada, diperbarui_oleh FROM petunjuk WHERE id_petunjuk = 2 LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $isi_petunjuk = $row['isi_petunjuk'];
    $diperbarui_pada = $row['diperbarui_pada'];
    $diperbarui_oleh = $row['diperbarui_oleh']; // Simpan nilai diperbarui_oleh

    // Ambil nama lengkap dari tabel pengguna jika diperbarui_oleh ada
    if ($diperbarui_oleh !== null) {
        $stmt_nama = $conn->prepare("SELECT nama_lengkap FROM pengguna WHERE id_user = ? LIMIT 1");
        $stmt_nama->bind_param("i", $diperbarui_oleh);
        $stmt_nama->execute();
        $result_nama = $stmt_nama->get_result();
        if ($result_nama->num_rows > 0) {
            $row_nama = $result_nama->fetch_assoc();
            $nama_pengguna = $row_nama['nama_lengkap'];
        }
        $stmt_nama->close();
    }
} else {
    // Teks default jika belum ada di database (opsional, sesuaikan dengan kebutuhan)
    $isi_petunjuk = "Selamat datang di Aplikasi Dokumen Desa!\n\nBerikut adalah panduan penggunaan:\n- Mengunggah dokumen: Klik 'Tambah' dan pilih file (PDF, JPG, PNG, WebP, DOC, DOCX, XLSX).\n- Melihat dokumen: Gunakan tombol 'View' untuk file yang didukung atau unduh file lain.\n- Mengunduh dokumen: Klik tombol 'Download'.\n- Edit/Hapus: Hanya untuk operator desa atau super admin dengan izin.";
}
$stmt->close();

// Proses simpan jika Super Admin mengedit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_super_admin) {
    // Validasi token CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Token CSRF tidak valid. Silakan coba lagi.";
    } else {
        $new_isi_petunjuk = trim($_POST['isi_petunjuk']);
        if (!empty($new_isi_petunjuk)) {
            if ($result->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE petunjuk SET isi_petunjuk = ?, diperbarui_pada = CURRENT_TIMESTAMP, diperbarui_oleh = ? WHERE id_petunjuk = 2");
                $stmt->bind_param("si", $new_isi_petunjuk, $id_user);
            } else {
                $stmt = $conn->prepare("INSERT INTO petunjuk (id_petunjuk, isi_petunjuk, diperbarui_pada, diperbarui_oleh) VALUES (2, ?, CURRENT_TIMESTAMP, ?)");
                $stmt->bind_param("si", $new_isi_petunjuk, $id_user);
            }
            if ($stmt->execute()) {
                $success = "Petunjuk berhasil diperbarui pada " . date('Y-m-d H:i:s');
                $isi_petunjuk = $new_isi_petunjuk;

                // Reset token CSRF setelah sukses
                unset($_SESSION['csrf_token']);
            } else {
                $error = "Gagal menyimpan petunjuk: " . $conn->error;
            }
            $stmt->close();
        } else {
            $error = "Petunjuk tidak boleh kosong.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petunjuk Penggunaan - Aplikasi Dokumen Desa</title>
    <link rel="stylesheet" href="SIMINA.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <style>
        *{
            font-family: 'Inter', sans-serif;
        }

        .container_utama{
            margin-top: 70px;
            margin-left: 20px;
        }

        .instruction-box {
            background-color: #f9f9f9;
            border: 2px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
            min-height: 300px;
            white-space: pre-wrap;
            font-size: 16px;
            line-height: 1.5;
        }
        .edit-box {
            display: none;
            margin: 20px 0;
        }
        .edit-box textarea {
            width: 100%;
            height: 300px;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-family: 'Inter', sans-serif;
            font-size: 16px;
        }
        .edit-box button {
            padding: 8px 16px;
            margin-top: 10px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .edit-box button:hover {
            background-color: #196f2d;
        }
        .edit-box .cancel-button {
            padding: 8px 16px;
            margin-top: 10px;
            background-color: white; /* Warna merah untuk tombol batal */
            color: #cc3838;
            border: 1px solid #cc3838;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 10px; /* Jarak dari tombol Simpan */
        }
        .edit-box .cancel-button:hover {
            background-color: #cc3838; /* Warna hover untuk tombol batal */
            color: white;
        }
        .error, .success {
            margin: 10px 0;
            padding: 10px;
            border-radius: 4px;
        }
        .error {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        .success {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        .edit-toggle {
            background-color: #007bff;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            margin-left: auto; /* Memastikan tombol berada di kanan */
        }
        .edit-toggle:hover {
            background-color: rgb(0, 71, 148);
        }

        /* Penyesuaian layout */
        .container1 {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .judul {
            text-align: center;
            width: 100%;
            font-size: 50px;
        }
        .kembali-kecamatan{
            margin-bottom: 42px;
        }

    </style>
</head>
<body>
    <?php
    include "superheader.php";
    ?>

    <div class="container_utama">
        <div class="container1">
            <div class="kembali-kecamatan">
                <a href="superSIMINA.php">Kembali</a>
            </div>
            <h1 class="judul" style="text-transform:uppercase">Petunjuk Penggunaan Website SIMINA</h1>
            <?php if ($is_super_admin): ?>
                <button class="edit-toggle" onclick="toggleEdit()">Edit</button>
            <?php endif; ?>
        </div>

        <div class="container2">
            <?php if ($result->num_rows > 0 && isset($diperbarui_pada)): ?>
                <p style="font-size: 12px;">Terakhir diperbarui: <?php echo htmlspecialchars($diperbarui_pada); ?> oleh <?php echo htmlspecialchars($nama_pengguna); ?></p>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="instruction-box" id="instruction-box">
                <?php echo nl2br(htmlspecialchars($isi_petunjuk)); ?>
            </div>

            <div class="edit-box" id="edit-box" style="display: none;">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <textarea name="isi_petunjuk"><?php echo htmlspecialchars($isi_petunjuk); ?></textarea>
                    <button type="submit">Simpan</button>
                    <button type="button" class="cancel-button" onclick="toggleEdit()">Batal</button>
                </form>
            </div>
        </div>
    </div>

    <script src="superscript.js"></script>

    <script>
        function toggleEdit() {
            const box = document.getElementById('instruction-box');
            const editBox = document.getElementById('edit-box');
            if (editBox.style.display === 'none') {
                editBox.style.display = 'block';
                box.style.display = 'none';
            } else {
                editBox.style.display = 'none';
                box.style.display = 'block';
            }
        }

        // Nonaktifkan tombol submit setelah diklik
        document.querySelector('form').addEventListener('submit', function(e) {
            const submitButton = this.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = 'Menyimpan...';
        });
    </script>
</body>
</html>