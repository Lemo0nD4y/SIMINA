<?php
// Memulai sesi jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah pengguna sudah login dan memiliki role SUPER ADMIN
if (!isset($_SESSION['nama_lengkap']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'SUPER ADMIN') {
    if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['OPERATOR KECAMATAN', 'OPERATOR DESA', 'OPERATOR KANTOR'])) {
        header("Location: operatorSIMINA.php");
        exit();
    } else {
        header("Location: login.php");
        exit();
    }
}

include "superkoneksi.php";

// Pastikan koneksi database berhasil
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Ambil id_user dari sesi
$user_id = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null;

// Proses penandaan semua notifikasi sebagai telah dibaca jika ada POST request
$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $stmt = $conn->prepare("UPDATE notifikasi SET sudah_dibaca = 1 WHERE (id_user = ? OR id_user IS NULL) AND sudah_dibaca = 0");
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
                exit();
            } else {
                $error_message = "Gagal mengupdate status notifikasi.";
            }
            $stmt->close();
        } else {
            $error_message = "Gagal menyiapkan pernyataan UPDATE: " . $conn->error;
        }
    } catch (Exception $e) {
        $error_message = "Terjadi kesalahan: " . $e->getMessage();
    }
}

// Ambil semua notifikasi untuk Super Admin beserta ID lokasi
$notifications = [];
$total_notifications = 0;
if ($user_id) {
    // Query untuk menghitung total notifikasi
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM notifikasi WHERE (id_user = ? OR id_user IS NULL)");
    if ($stmt_count) {
        $stmt_count->bind_param("i", $user_id);
        $stmt_count->execute();
        $stmt_count->bind_result($total_notifications);
        $stmt_count->fetch();
        $stmt_count->close();
    } else {
        die("Gagal menghitung total notifikasi: " . $conn->error);
    }

    // Query untuk mengambil semua notifikasi
    $stmt = $conn->prepare("
        SELECT id_notifikasi AS id, pesan_notifikasi AS message, waktu_dibuat AS created_at, sudah_dibaca AS is_read,
               n.id_kecamatan, n.id_desa, n.id_kantor,
               (SELECT nama_kecamatan FROM kecamatan WHERE id_kecamatan = n.id_kecamatan) AS kecamatan,
               (SELECT nama_desa FROM desa WHERE id_desa = n.id_desa) AS desa,
               (SELECT nama_kantor FROM kantor WHERE id_kantor = n.id_kantor) AS kantor
        FROM notifikasi n
        WHERE (id_user = ? OR id_user IS NULL)
        ORDER BY waktu_dibuat DESC
    ");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        $stmt->close();
    } else {
        die("Gagal menyiapkan pernyataan SELECT: " . $conn->error);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Notifikasi - SIMINA</title>
    <link rel="stylesheet" href="SIMINA.css">
    <style>
        * {
            font-family: "Inter", sans-serif;
        }

        .notifications {
            display: none;
        }

        .container_utama {
            margin-top: 70px;
            margin-left: 20px;
            margin-right: 20px;
        }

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
            text-transform: uppercase;
        }

        .kembali {
            margin-bottom: 42px;
        }

        .notification-list {
            margin-top: 20px;
        }

        .notification-item {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: inherit;
            transition: background-color 0.2s ease;
        }

        .notification-item:hover {
            background-color: #e9ecef;
            cursor: default;
        }

        .notification-item.unread {
            background-color: #e6f3ff;
            border-left: 4px solid #007bff;
            font-weight: bold;
        }

        .notification-item.unread:hover {
            background-color: #d1e7ff;
        }

        .notification-message {
            font-size: 16px;
            line-height: 1.5;
            color: black;
        }

        .notification-details {
            font-size: 12px;
            color: #666;
        }

        .notification-date {
            font-size: 12px;
            color: #666;
        }

        .no-notifications {
            font-size: 16px;
            color: #666;
            text-align: center;
            margin-top: 20px;
        }

        .mark-read-btn {
            margin-top: 10px;
            padding: 8px 15px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .mark-read-btn:hover {
            background-color: #0056b3;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            text-align: center;
        }

        .alert {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background-color: #d4edda;
            color: #155724;
            padding: 15px 30px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.5s ease-in-out;
        }

        .alert.show {
            opacity: 1;
        }
    </style>
</head>
<body>
    <?php include "superheader1.php"; ?>

    <div class="container_utama">
        <div class="container1">
            <div class="kembali-kecamatan">
                <a href="superSIMINA.php">Kembali</a>
            </div>
            <h1 class="judul">Semua Notifikasi</h1>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <form method="post" action="">
                <button type="submit" name="mark_all_read" class="mark-read-btn">Tandai Semua Dibaca</button>
            </form>
        </div>

        <div class="notification-list">
            <?php if (empty($notifications)): ?>
                <p class="no-notifications">Tidak ada notifikasi untuk ditampilkan.</p>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>" data-id="<?php echo $notification['id']; ?>">
                        <div>
                            <span class="notification-message"><?php echo isset($notification['message']) ? htmlspecialchars($notification['message']) : 'Pesan tidak tersedia'; ?></span>
                            <?php if ($notification['kecamatan'] || $notification['desa'] || $notification['kantor']): ?>
                                <br><span class="notification-details">(<?php echo htmlspecialchars(implode(', ', array_filter([$notification['kecamatan'], $notification['desa'], $notification['kantor']]))); ?>)</span>
                            <?php endif; ?>
                            <br><span class="notification-date"><?php echo isset($notification['created_at']) ? htmlspecialchars($notification['created_at']) : 'Tanggal tidak tersedia'; ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Cek apakah ada parameter success di URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('success')) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert';
            alertDiv.textContent = 'Semua notifikasi berhasil ditandai sebagai dibaca!';
            document.body.appendChild(alertDiv);

            setTimeout(() => {
                alertDiv.classList.add('show');
            }, 100);

            setTimeout(() => {
                alertDiv.classList.remove('show');
                setTimeout(() => {
                    alertDiv.remove();
                }, 500);
            }, 3000);

            const newUrl = window.location.pathname;
            window.history.replaceState({}, document.title, newUrl);
        }
    </script>
</body>
</html>