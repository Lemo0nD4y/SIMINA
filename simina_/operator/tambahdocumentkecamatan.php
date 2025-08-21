<?php
session_start();
include "../koneksi.php";
include "../config.php";

// Sertakan file untuk menambahkan notifikasi dan periksa keberhasilannya
$notification_file = "../includes/add_notifications.php"; // Perbaiki nama file (singular)
if (file_exists($notification_file)) {
    include $notification_file;
} else {
    die("Error: File add_notification.php tidak ditemukan di path $notification_file.");
}

// Periksa apakah fungsi addNotification tersedia
if (!function_exists('addNotification')) {
    die("Error: Fungsi addNotification tidak ditemukan. Pastikan file add_notification.php berisi fungsi tersebut.");
}

// Cek apakah pengguna adalah OPERATOR KECAMATAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'OPERATOR KECAMATAN') {
    header("Location: ../login.php");
    exit();
}

// Ambil id_kecamatan dari parameter URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: isikecamatan_operator.php");
    exit();
}

$id_kecamatan = intval($_GET['id']);

// Ambil data kecamatan
$kecamatan_query = $conn->prepare("SELECT nama_kecamatan FROM kecamatan WHERE id_kecamatan = ?");
$kecamatan_query->bind_param("i", $id_kecamatan);
$kecamatan_query->execute();
$kecamatan_result = $kecamatan_query->get_result();
$kecamatan = $kecamatan_result->fetch_assoc();

if (!$kecamatan) {
    header("Location: isikecamatan_operator.php"); // Perbaiki redirect
    exit();
}

$error = '';
$success = '';

// Tanggal hari ini (format: Y-m-d)
$current_date = date('Y-m-d');

// Ambil id_user dari sesi
if (!isset($_SESSION['id_user'])) {
    $error = "ID pengguna tidak ditemukan dalam sesi.";
} else {
    $id_user = $_SESSION['id_user'];

    // Logika untuk menangani pengunggahan dokumen
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $error = "Invalid CSRF token.";
        } else {
            $nama_dokumen = trim($_POST['nama_dokumen']);
            $deskripsi = trim($_POST['deskripsi']);
            $diunggah_pada = $current_date;

            // Validasi input
            if (empty($nama_dokumen)) {
                $error = "Nama dokumen tidak boleh kosong.";
            } elseif (empty($_FILES['file_dokumen']['name'])) {
                $error = "Silakan pilih file dokumen.";
            } else {
                // Cek apakah nama_dokumen sudah ada di tabel dokumen untuk id_kecamatan ini
                $check_query = $conn->prepare("SELECT COUNT(*) FROM dokumen WHERE nama_dokumen = ? AND id_kecamatan = ?");
                $check_query->bind_param("si", $nama_dokumen, $id_kecamatan);
                $check_query->execute();
                $check_query->bind_result($count);
                $check_query->fetch();
                $check_query->close();

                if ($count > 0) {
                    $error = "Nama dokumen '$nama_dokumen' sudah ada untuk kecamatan ini. Silakan gunakan nama lain.";
                } else {
                    // Proses unggah file dengan folder terpisah
                    $relative_dir = "kecamatan/$id_kecamatan/";
                    $target_dir = UPLOAD_DIR . $relative_dir;
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    $file_name = basename($_FILES['file_dokumen']['name']);
                    $target_file = $target_dir . time() . "_" . $file_name;
                    $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION)); // Ambil dari nama asli
                    $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp', 'xlsx'];

                    if (empty($file_type) || !in_array($file_type, $allowed_types)) {
                        $error = "Jenis file tidak diizinkan. Hanya PDF, DOC, DOCX, XLSX, JPG, JPEG, WEBP, dan PNG yang diperbolehkan. (Debug: $file_type)";
                    } elseif ($_FILES['file_dokumen']['size'] > 20 * 1024 * 1024) { // Maks 20MB
                        $error = "Ukuran file terlalu besar. Maksimal 20MB.";
                    } else {
                        if (move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $target_file)) {
                            // Simpan ke database menggunakan path relatif
                            $file_path = $relative_dir . time() . "_" . $file_name;
                            $insert_query = $conn->prepare("INSERT INTO dokumen_submissions (id_kecamatan, id_user, nama_dokumen, deskripsi, file_path, diunggah_pada, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                            $insert_query->bind_param("iissss", $id_kecamatan, $id_user, $nama_dokumen, $deskripsi, $file_path, $diunggah_pada);
                            if ($insert_query->execute()) {
                                $id_submission = $conn->insert_id; // Ambil ID submission yang baru saja dimasukkan

                                // Tambahkan notifikasi
                                // 1. Notifikasi untuk Super Admin
                                $super_admins = [];
                                $stmt = $conn->prepare("SELECT id_user FROM pengguna WHERE role = 'SUPER ADMIN'");
                                $stmt->execute();
                                $result = $stmt->get_result();
                                while ($row = $result->fetch_assoc()) {
                                    $super_admins[] = $row['id_user'];
                                }
                                $stmt->close();

                                foreach ($super_admins as $super_admin_id) {
                                    $message = "Dokumen baru '$nama_dokumen' telah diunggah oleh Operator Kecamatan untuk kecamatan " . $kecamatan['nama_kecamatan'] . " dan menunggu persetujuan.";
                                if (!addNotification($conn, $super_admin_id, $message, $id_kecamatan, null, null, null)) {
                                    $error .= "Gagal menambahkan notifikasi untuk Super Admin ID $super_admin_id. ";
                                }
                                }

                                $success = "Dokumen berhasil ditambahkan dan menunggu persetujuan.";
                                header("Location: isikecamatan_operator.php?id=$id_kecamatan");
                                exit();
                            } else {
                                $error = "Gagal menyimpan dokumen ke database: " . $conn->error;
                                unlink($target_file); // Hapus file jika gagal menyimpan ke DB
                            }
                            $insert_query->close();
                        } else {
                            $error = "Gagal mengunggah file.";
                        }
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Dokumen - <?php echo htmlspecialchars($kecamatan['nama_kecamatan']); ?></title>
    <link rel="stylesheet" href="tambahdocumentkecamatan.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
</head>
<body>
    <?php include "operatorheader.php"; ?>

    <div class="container_utama">
        <div class="container1">
            <div class="kembali">
                <a href="isikecamatan_operator.php?id=<?php echo $id_kecamatan; ?>">Kembali</a>
            </div>
            <h1 class="judul">Tambah Dokumen</h1>
        </div>

        <div class="form-section">
    <?php
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    ?>
    <form id="uploadForm" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>" />
        <div class="form-group">
            <label for="nama_dokumen">Nama Dokumen:</label>
            <input type="text" id="nama_dokumen" name="nama_dokumen" value="<?php echo isset($_POST['nama_dokumen']) ? htmlspecialchars($_POST['nama_dokumen']) : ''; ?>" required>
        </div>
        <div class="form-group">
            <label for="deskripsi">Deskripsi:</label>
            <textarea id="deskripsi" name="deskripsi"><?php echo isset($_POST['deskripsi']) ? htmlspecialchars($_POST['deskripsi']) : ''; ?></textarea>
        </div>
        <div class="form-group">
            <label for="diunggah_pada">Tanggal:</label>
            <input type="date" id="diunggah_pada" name="diunggah_pada" value="<?php echo $current_date; ?>" readonly>
        </div>
        <div class="form-group">
            <label for="file_dokumen">File Dokumen:</label>
            <input type="file" id="file_dokumen" name="file_dokumen" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" required>
        </div>
        <div class="form-actions">
            <button type="submit" class="tambah-btn">Tambah</button>
        </div>
    </form>
            <?php if (isset($error) && !empty($error)): ?>
                <p class="error"><?php echo nl2br(htmlspecialchars($error)); ?></p>
            <?php endif; ?>
            <?php if (isset($success) && !empty($success)): ?>
                <p class="success"><?php echo htmlspecialchars($success); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <script src="superscript.js"></script>
</body>
</html>