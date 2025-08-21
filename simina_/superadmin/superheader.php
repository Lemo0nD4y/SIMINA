<?php
// Memulai sesi jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah pengguna sudah login dan memiliki role SUPER ADMIN
if (!isset($_SESSION['nama_lengkap']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'SUPER ADMIN') {
    if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['OPERATOR KECAMATAN', 'OPERATOR DESA', 'OPERATOR KANTOR'])) {
        header("Location: ../operatorSIMINA.php");
        exit();
    } else {
        header("Location: ../login.php");
        exit();
    }
}

include "superkoneksi.php";

// Pastikan koneksi database berhasil
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Ambil notifikasi untuk Super Admin
$user_id = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null;
$unread_count = 0;
$notifications = [];

if ($user_id) {
    // Hitung notifikasi yang belum dibaca (umum + spesifik untuk Super Admin)
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM notifikasi WHERE (id_user = ? OR id_user IS NULL) AND sudah_dibaca = 0");
    if ($stmt_count) {
        $stmt_count->bind_param("i", $user_id);
        $stmt_count->execute();
        $stmt_count->bind_result($unread_count);
        $stmt_count->fetch();
        $stmt_count->close();
    } else {
        die("Gagal menyiapkan pernyataan COUNT: " . $conn->error);
    }

    // Ambil 5 notifikasi terbaru (umum + spesifik untuk Super Admin)
    $stmt_notif = $conn->prepare("
        SELECT id_notifikasi AS id, pesan_notifikasi AS message, waktu_dibuat AS created_at, sudah_dibaca AS is_read,
               (SELECT nama_kecamatan FROM kecamatan WHERE id_kecamatan = n.id_kecamatan) AS kecamatan,
               (SELECT nama_desa FROM desa WHERE id_desa = n.id_desa) AS desa,
               (SELECT nama_kantor FROM kantor WHERE id_kantor = n.id_kantor) AS kantor
        FROM notifikasi n
        WHERE (id_user = ? OR id_user IS NULL)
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
    } else {
        die("Gagal menyiapkan pernyataan NOTIF: " . $conn->error);
    }
}
?>

<!-- Link ke file CSS -->
<link rel="stylesheet" href="supernavbar.css">
<style>
    .notifications {
        position: relative;
        cursor: pointer;
    }
    .notification-icon {
        width: 35px;
        height: 35px;
    }

    .notifications:hover {
     transform: scale(1.2);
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
        right: 70px;
        width: 400px;
        height: 500px;
        background-color: white;
        border: 1px solid #ddd;
        border-radius: 5px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        z-index: 1000;
        max-height: 500px;
        overflow-y: auto;
        flex-direction: column;
    }
    .notification-dropdown.active {
        display: flex;
    }
    .notification-item {
        padding: 10px;
        border-bottom: 1px solid #eee;
        font-size: 14px;
        position: relative;
        color: black;
    }
    .notification-item.unread {
        background-color: rgb(255, 255, 255);
        font-weight: bold;
    }
    .notification-item:last-child {
        border-bottom: none;
    }
    .notification-content {
        flex-grow: 1;
        overflow-y: auto;
    }
    .view-more {
        display: block;
        text-align: center;
        height: 20px;
        padding: 5px;
        padding-top: 13px;
        background-color: rgb(0, 0, 0);
        color: white;
        text-decoration: none;
        border-radius: 0 0 0 0;
        font-size: 12px;
    }
    .view-more:hover {
        background-color: #cc0000;
        color: white;
    }
    .no-notifications {
        color: #888;
        font-style: italic;
        text-align: center;
        padding: 20px;
    }
</style>

<!-- Navbar -->
<nav class="top-bar">
    <!-- Logo di sebelah kiri -->
    <div class="logo-container">
        <img src="../image/logo simina.webp" alt="Logo SIMINA" class="logo" onerror="this.onerror=null; this.src='../image/logo simina.png';">
        <div class="logo-text">
            <h1>SIMINA</h1>
            <h2>SISTEM INFORMASI MINAHASA SATU DATA</h2>
        </div>
    </div>

    <!-- Tombol-tombol di sebelah kanan -->
    <div class="nav-button">
        <!-- Document Approval -->
        <div class="notifications">
            <a href="document_approval.php" title="Document Approval">
                <img src="../image/checklist.png" alt="Document Approval" class="notification-icon" onerror="this.onerror=null; this.src='../image/checklist.png';">
            </a>
        </div>
        
        <!-- Menu Utama -->
        <div class="menu-container">
            <a href="#" id="add-item-btn">
                <img src="../image/add.png" alt="Tambah Data" class="menu-icon" onerror="this.onerror=null; this.src='../image/add.png';">
            </a>
        </div>

        <!-- Profil Pengguna -->
        <div class="user-profile">
            <img src="../image/user.png" alt="Profil Pengguna" class="profile-icon" id="profile-icon" onerror="this.onerror=null; this.src='../image/user.png';">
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
        
            <img src="../image/logout.png" alt="Logout" class="logout-icon" onclick="logout()" onerror="this.onerror=null; this.src='../image/logout.png';" />
       
    </div>
</nav>

<!-- Pop-up untuk Menambahkan Data -->
<div id="add-item-popup" class="popup">
    <div class="popup-content">
        <h3>Tambah Data</h3>
        <ul>
            <li><a href="info_kecamatan.php">Info Kecamatan</a></li>
            <li><a href="info_desa.php">Info Desa</a></li>
            <li><a href="info_opd.php">Info OPD</a></li>
            <li><a href="info_admin.php">Info Admin</a></li>
        </ul>
        <button id="close-popup-btn">Tutup</button>
    </div>
</div>




<script>
    // Toggle dropdown notifikasi
    function toggleNotificationDropdown() {
        const dropdown = document.getElementById('notificationDropdown');
        dropdown.classList.toggle('active');
    }

    // Tutup dropdown jika klik di luar
    document.addEventListener('click', function(event) {
        const dropdown = document.getElementById('notificationDropdown');
        const icon = document.querySelector('.notification-icon');
        if (!icon.contains(event.target) && !dropdown.contains(event.target)) {
            dropdown.classList.remove('active');
        }
    });

    // Toggle pop-up profil
    const profileIcon = document.getElementById('profile-icon');
    const profilePopup = document.getElementById('profile-popup');
    profileIcon.addEventListener('click', function() {
        profilePopup.style.display = profilePopup.style.display === 'block' ? 'none' : 'block';
    });

    // Toggle pop-up tambah data
    const addItemBtn = document.getElementById('add-item-btn');
    const addItemPopup = document.getElementById('add-item-popup');
    const closePopupBtn = document.getElementById('close-popup-btn');
    addItemBtn.addEventListener('click', function(e) {
        e.preventDefault();
        addItemPopup.style.display = 'block';
    });
    closePopupBtn.addEventListener('click', function() {
        addItemPopup.style.display = 'none';
    });

    // Tutup pop-up jika klik di luar
    window.addEventListener('click', function(event) {
        if (event.target === addItemPopup) {
            addItemPopup.style.display = 'none';
        }
        if (!profileIcon.contains(event.target) && !profilePopup.contains(event.target)) {
            profilePopup.style.display = 'none';
        }
    });


</script>