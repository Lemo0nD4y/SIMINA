<?php
session_start();
include "../koneksi.php";
include "../config.php";

// Sertakan file untuk menambahkan notifikasi dan periksa keberhasilannya
$notification_file = "../includes/add_notifications.php";
if (file_exists($notification_file)) {
    include $notification_file;
} else {
    die("Error: File add_notifications.php tidak ditemukan di path $notification_file.");
}

// Periksa apakah fungsi addNotification tersedia
if (!function_exists('addNotification')) {
    die("Error: Fungsi addNotification tidak ditemukan. Pastikan file add_notifications.php berisi fungsi tersebut.");
}

// Cek apakah pengguna sudah login dan memiliki role (semua operator diizinkan)
if (!isset($_SESSION['role'])) {
    header("Location: ../login.php");
    exit();
}

// Ambil id_kantor dari parameter URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: isiopd_operator.php");
    exit();
}

$id_kantor = intval($_GET['id']);

// Ambil data kantor
$kantor_query = $conn->prepare("SELECT nama_kantor FROM kantor WHERE id_kantor = ?");
$kantor_query->bind_param("i", $id_kantor);
$kantor_query->execute();
$kantor_result = $kantor_query->get_result();
$kantor = $kantor_result->fetch_assoc();

if (!$kantor) {
    header("Location: isiopd_operator.php");
    exit();
}

$error = '';
$success = '';

// Tanggal hari ini (format: Y-m-d)
$current_date = date('Y-m-d');

// Buat token CSRF untuk mencegah submission ganda
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Tambahkan debugging untuk memeriksa nilai sesi
file_put_contents('session_debug.log', date('Y-m-d H:i:s') . " - SESSION[id_user]: " . var_export($_SESSION['id_user'], true) . "\n", FILE_APPEND);

// Ambil id_user dari sesi dengan validasi ketat
if (!isset($_SESSION['id_user']) || empty($_SESSION['id_user']) || !is_numeric($_SESSION['id_user']) || (int)$_SESSION['id_user'] <= 0) {
    $error = "ID pengguna tidak valid dalam sesi. Silakan login kembali.";
} else {
    $id_user = (int)$_SESSION['id_user'];

    // Logika untuk menangani pengunggahan dokumen
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Validasi token CSRF
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $error = "Token CSRF tidak valid. Silakan coba lagi.";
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
                // Cek apakah nama_dokumen sudah ada di tabel dokumen untuk id_kantor ini
                $check_query = $conn->prepare("SELECT COUNT(*) FROM dokumen WHERE nama_dokumen = ? AND id_kantor = ?");
                $check_query->bind_param("si", $nama_dokumen, $id_kantor);
                $check_query->execute();
                $check_query->bind_result($count);
                $check_query->fetch();
                $check_query->close();

                if ($count > 0) {
                    $error = "Nama dokumen '$nama_dokumen' sudah ada untuk kantor ini. Silakan gunakan nama lain.";
                } else {
                    // Proses unggah file dengan folder terpisah
                    $relative_dir = "kantor/$id_kantor/";
                    $target_dir = rtrim(UPLOAD_DIR, '/') . '/' . $relative_dir;
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    $file_name = basename($_FILES['file_dokumen']['name']);
                    $unique_file_name = time() . "_" . uniqid() . "_" . $file_name;
                    $target_file = $target_dir . $unique_file_name;
                    $file_path = $relative_dir . $unique_file_name;
                    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                    $allowed_types = ['pdf', 'doc', 'docx', 'xlsx', 'jpg', 'jpeg', 'png', 'webp'];

                    if (!in_array($file_type, $allowed_types)) {
                        $error = "Jenis file tidak diizinkan. Hanya PDF, DOC, DOCX, XLSX, JPG, JPEG, PNG, dan WEBP yang diperbolehkan.";
                    } elseif ($_FILES['file_dokumen']['size'] > 20 * 1024 * 1024) { // Maks 20MB
                        $error = "Ukuran file terlalu besar. Maksimal 20MB.";
                    } else {
                        if (move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $target_file)) {
                            // Set izin file agar dapat dibaca
                            chmod($target_file, 0644);
                            // Simpan ke database menggunakan path relatif
                            $insert_query = $conn->prepare("INSERT INTO dokumen (id_kantor, id_user, nama_dokumen, deskripsi, file_path, diunggah_pada) VALUES (?, ?, ?, ?, ?, ?)");
                            $insert_query->bind_param("iissss", $id_kantor, $id_user, $nama_dokumen, $deskripsi, $file_path, $diunggah_pada);
                            if ($insert_query->execute()) {
                                $id_dokumen = $conn->insert_id; // Ambil ID dokumen yang baru saja dimasukkan

                                // Tambahkan satu notifikasi untuk Super Admin
                                $stmt = $conn->prepare("SELECT id_user FROM pengguna WHERE role = 'SUPER ADMIN' LIMIT 1");
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $row = $result->fetch_assoc();
                                $super_admin_id = $row ? $row['id_user'] : null;
                                $stmt->close();

                                if ($super_admin_id) {
                                    $message = "Dokumen baru '$nama_dokumen' telah diunggah oleh Operator OPD untuk kantor " . $kantor['nama_kantor'] . ".";
                                    // Cek apakah notifikasi serupa sudah ada dalam 1 menit terakhir
                                    $check_stmt = $conn->prepare("SELECT COUNT(*) FROM notifikasi WHERE pesan_notifikasi = ? AND id_kantor = ? AND waktu_dibuat > DATE_SUB(NOW(), INTERVAL 1 MINUTE)");
                                    $check_stmt->bind_param("si", $message, $id_kantor);
                                    $check_stmt->execute();
                                    $check_stmt->bind_result($notif_count);
                                    $check_stmt->fetch();
                                    $check_stmt->close();

                                    if ($notif_count == 0) {
                                        if (!addNotification($conn, $super_admin_id, $message, null, null, $id_kantor, $id_dokumen)) {
                                            $error .= "Gagal menambahkan notifikasi untuk Super Admin. ";
                                        }
                                    }
                                } else {
                                    $error .= "Tidak ada Super Admin yang ditemukan. ";
                                }

                                $success = "Dokumen berhasil ditambahkan.";
                                // Reset token CSRF setelah sukses
                                unset($_SESSION['csrf_token']);
                                header("Location: isiopd_operator.php?id=$id_kantor");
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
    <title>Tambah Dokumen - <?php echo htmlspecialchars($kantor['nama_kantor']); ?></title>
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
                <a href="isiopd_operator.php?id=<?php echo $id_kantor; ?>">Kembali</a>
            </div>
            <h1 class="judul">Tambah Dokumen</h1>
        </div>

        <div class="form-section">
            <form id="uploadForm" method="POST" enctype="multipart/form-data" onsubmit="disableSubmitButton()">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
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
                    <button type="submit" class="tambah-btn" id="submitButton">Tambah</button>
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
    <script>
        function disableSubmitButton() {
            const submitButton = document.getElementById('submitButton');
            submitButton.disabled = true;
            submitButton.textContent = 'Mengunggah...';
            return true; // Lanjutkan submit form
        }
    </script>
</body>
</html>