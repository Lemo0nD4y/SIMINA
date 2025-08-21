-<?php
session_start();
include "superkoneksi.php";

// Cek apakah pengguna sudah login dan memiliki role Operator
if (!isset($_SESSION['nama_lengkap']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['OPERATOR KECAMATAN', 'OPERATOR DESA', 'OPERATOR KANTOR'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'SUPER ADMIN') {
        header("Location: ../superadmin.php");
        exit();
    } else {
        header("Location: ../login.php");
        exit();
    }
}

// Ambil notifikasi untuk Operator
$user_id = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null;
// $is_logged_in = $user_id !== null && isset($_SESSION['role']) && $_SESSION['role'] !== 'PUBLIK'; // Tidak dihapus agar tidak memengaruhi logout
$unread_count = 0;
$notifications = [];

if ($user_id) {
    // Hitung notifikasi yang belum dibaca (umum + spesifik untuk Operator)
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM notifikasi WHERE id_user = ? AND sudah_dibaca = 0");
    if ($stmt_count) {
        $stmt_count->bind_param("i", $user_id);
        $stmt_count->execute();
        $stmt_count->bind_result($unread_count);
        $stmt_count->fetch();
        $stmt_count->close();
    }

    // Ambil 5 notifikasi terbaru (umum + spesifik untuk Operator)
    $stmt_notif = $conn->prepare("
        SELECT id_notifikasi AS id, pesan_notifikasi AS message, waktu_dibuat AS created_at, sudah_dibaca AS is_read,
               (SELECT nama_kecamatan FROM kecamatan WHERE id_kecamatan = n.id_kecamatan) AS kecamatan,
               (SELECT nama_desa FROM desa WHERE id_desa = n.id_desa) AS desa,
               (SELECT nama_kantor FROM kantor WHERE id_kantor = n.id_kantor) AS kantor
        FROM notifikasi n
        WHERE id_user = ?
        ORDER BY waktu_dibuat DESC LIMIT 5
    ");
    if ($stmt_notif) {
        $stmt_notif->bind_param("i", $user_id);
        $stmt_notif->execute();
        $result_notif = $stmt_notif->get_result();
        while ($row = $result_notif->fetch_assoc()) {
            $notifications[] = $row;
        }
        $stmt_notif->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Header Operator</title>
    <link rel="stylesheet" href="supernavbar.css">
    <style>
        .notifications {
            position: relative;
            cursor: pointer;
        }

        .notifications:hover{
            /* transform: scale(1.2); */
        }

        .notification-icon {
            width: 35px;
            height: 35px;
        }
        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: red;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
        }
        .notification-dropdown {
            font-family: "Inter", sans-serif;
            display: none;
            position: absolute;
            top: 65px;
            right: 45px;
            width: 400px;
            max-height: 500px;
            background-color: white;
            color: black;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            overflow-y: auto;
            flex-direction: column;
            max-height: none;
            height: auto;
            min-height: 50px;
            max-height: 80vh;
        }
        .notification-dropdown.active {
            display: flex;
        }
        .notification-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            position: relative;
        }
        .notification-item.unread {
            background-color: rgb(255, 255, 255);
            font-weight: bold;
        }
        .notification-item:last-child {
            border-bottom: none;
        }
        .mark-read-btn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 2px 6px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            margin-left: 10px;
        }
        .mark-read-btn:hover {
            background-color: #218838;
        }
        .notification-content {
            flex-grow: 1;
            overflow-y: auto;
        }
        .view-more {
            display: block;
            text-align: center;
            padding: 5px;
            padding-top: 13px;
            height: 20px;
            background-color: rgb(0, 0, 0);
            color: white;
            text-decoration: none;
            border-radius: 0 0 0 0;
            font-size: 13px;
        }
        .view-more:hover {
            background-color: rgb(255, 0, 0);
            color: white;
        }
        .no-notifications {
            color: #888;
            font-style: italic;
            text-align: center;
            padding: 20px;
        } 
    </style>
</head>
<body>
    <div class="top-bar">
        <!-- Logo -->
        <div class="logo-container">
            <picture>
                <source srcset="../image/logo simina.webp" type="image/webp">
                <img src="../image/logo simina.webp" alt="logo" class="logo">
            </picture>
            <div class="logo-text">
                <h1>SIMINA</h1>
                <h2>SISTEM INFORMASI MINAHASA SATU DATA</h2>
            </div>
        </div>
        <!-- Notifikasi -->
        <div class="top-right-icons" style="display: flex; align-items: center; gap: 30px;">
            <div class="notifications" style="position: relative;">
                <img src="../image/bell.png" alt="Notification" class="notification-icon" onclick="toggleNotificationDropdown()" onerror="this.onerror=null; this.src='../image/notification.png';" style="cursor:pointer;">
                <?php if ($unread_count > 0): ?>
                    <span class="notification-count" id="notificationBadge"><?php echo $unread_count; ?></span>
                <?php else: ?>
                    <span class="notification-count" id="notificationBadge" style="display: none;">0</span>
                <?php endif; ?>
                <div class="notification-dropdown" id="notificationDropdown" style="display:none; position:absolute; top:40px; right:0; width:400px; max-height:400px; overflow-y:auto; background:#fff; border:1px solid #ddd; border-radius:5px; box-shadow:0 2px 10px rgba(0,0,0,0.1); z-index:1000;">
                    <?php if (empty($notifications)): ?>
                        <div class="notification-item no-notifications" style="padding:10px; text-align:center; color:#888;">Belum ada notifikasi untuk Anda.</div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notif): ?>
                            <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" style="padding:10px; border-bottom:1px solid #eee; font-size:14px; position:relative;">
                                <?php echo htmlspecialchars($notif['message']); ?>
                                <?php if ($notif['kecamatan'] || $notif['desa'] || $notif['kantor']): ?>
                                    <br><small>(<?php echo htmlspecialchars(implode(', ', array_filter([$notif['kecamatan'], $notif['desa'], $notif['kantor']]))); ?>)</small>
                                <?php endif; ?>
                                <br><small><?php echo htmlspecialchars($notif['created_at']); ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <a href="../view_notifications.php" class="view-more" style="display:block; text-align:center; padding:5px; background:#000; color:#fff; text-decoration:none; font-size:12px;">View More</a>
                </div>
            </div>
            <div class="nav-button" style="display: flex; align-items: center; gap: 25px;">
                <div class="user-profile">
                    <img src="../image/user.png" alt="Profil Pengguna" class="profile-icon" id="profile-icon" onerror="this.onerror=null; this.src='image/user.png';">
                    <div class="profile-popup" id="profile-popup">
                        <div class="profile-popup-content">
                            <?php
                            if (isset($_SESSION['nama_lengkap']) && isset($_SESSION['role'])) {
                                echo '<p><strong>Nama:</strong> ' . htmlspecialchars($_SESSION['nama_lengkap']) . '</p>';
                                echo '<p><strong>Role:</strong> ' . htmlspecialchars($_SESSION['role']) . '</p>';
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <!-- Logout -->
                <a>
                <img src="../image/logout.png" alt="Logout" class="logout-icon" onclick="logout()" onerror="this.onerror=null; this.src='../image/logout.png';" />
                </a>
            </div>
        </div>
    </div>

    <script>
        // Toggle pop-up profil
        const profileIcon = document.getElementById('profile-icon');
        const profilePopup = document.getElementById('profile-popup');
        profileIcon.addEventListener('click', function() {
            profilePopup.style.display = profilePopup.style.display === 'block' ? 'none' : 'block';
        });

        // Toggle dropdown notifikasi
        function toggleNotificationDropdown() {
            const dropdown = document.getElementById('notificationDropdown');
            if (dropdown.style.display === 'none' || dropdown.style.display === '') {
                dropdown.style.display = 'block';
            } else {
                dropdown.style.display = 'none';
            }
        }

        // Tutup pop-up jika klik di luar
        window.addEventListener('click', function(event) {
            const dropdown = document.getElementById('notificationDropdown');
            const icon = document.querySelector('.notification-icon');
            if (!icon.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.style.display = 'none';
            }
            if (!profileIcon.contains(event.target) && !profilePopup.contains(event.target)) {
                profilePopup.style.display = 'none';
            }
        });

    </script>
</body>
</html>
