<?php
session_start();
include "../koneksi.php";
include "../config.php"; // Tambahkan untuk menggunakan UPLOAD_DIR

// Cek apakah pengguna sudah login dan memiliki role yang sesuai
if (!isset($_SESSION['role']) || 
    ($_SESSION['role'] !== 'OPERATOR KECAMATAN' && 
     $_SESSION['role'] !== 'OPERATOR DESA' && 
     $_SESSION['role'] !== 'SUPER ADMIN' && 
     $_SESSION['role'] !== 'OPERATOR KANTOR')) {
    header("Location: ../login.php");
    exit();
}

// Ambil id_kecamatan dari parameter URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: operatorkecamatan.php");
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
    header("Location: operatorkecamatan.php");
    exit();
}

$error = '';
$success = '';
$role = $_SESSION['role'];
$user_id_kecamatan = isset($_SESSION['id_kecamatan']) ? $_SESSION['id_kecamatan'] : null;

// Periksa akses
$has_full_access = ($role === 'SUPER ADMIN' || ($role === 'OPERATOR KECAMATAN' && $id_kecamatan == $user_id_kecamatan));

// Jika user_id_kecamatan tidak ada, ambil dari database berdasarkan id_user
if ($role === 'OPERATOR KECAMATAN' && !$user_id_kecamatan) {
    $user_id = $_SESSION['id_user'];
    $user_query = $conn->prepare("SELECT id_kecamatan FROM pengguna WHERE id_user = ?");
    $user_query->bind_param("i", $user_id);
    $user_query->execute();
    $user_result = $user_query->get_result();
    if ($user_result->num_rows > 0) {
        $user_data = $user_result->fetch_assoc();
        $user_id_kecamatan = $user_data['id_kecamatan'];
        $_SESSION['id_kecamatan'] = $user_id_kecamatan; // Perbarui sesi
        $has_full_access = ($id_kecamatan == $user_id_kecamatan);
    }
    $user_query->close();
}

// Logika untuk mengedit dokumen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    if (!$has_full_access) {
        $error = "Anda tidak memiliki hak untuk mengedit dokumen di kecamatan ini.";
    } else {
        $id_dokumen = intval($_POST['id_dokumen']);
        $nama_dokumen_baru = trim($_POST['nama_dokumen']);
        $deskripsi_baru = isset($_POST['deskripsi']) ? trim($_POST['deskripsi']) : '';

        if (empty($nama_dokumen_baru)) {
            $error = "Nama dokumen tidak boleh kosong.";
        } else {
            // Ambil nama dokumen asli untuk perbandingan
            $original_query = $conn->prepare("SELECT nama_dokumen FROM dokumen WHERE id_dokumen = ?");
            $original_query->bind_param("i", $id_dokumen);
            $original_query->execute();
            $original_result = $original_query->get_result();
            $original_doc = $original_result->fetch_assoc();
            $original_name = $original_doc['nama_dokumen'];
            $original_query->close();

            // Cek apakah nama baru sudah ada untuk kecamatan ini, kecuali jika sama dengan nama asli
            if ($nama_dokumen_baru !== $original_name) {
                $check_query = $conn->prepare("SELECT COUNT(*) FROM dokumen WHERE nama_dokumen = ? AND id_kecamatan = ? AND id_dokumen != ? AND id_desa IS NULL AND id_kantor IS NULL");
                $check_query->bind_param("sii", $nama_dokumen_baru, $id_kecamatan, $id_dokumen);
                $check_query->execute();
                $check_query->bind_result($count);
                $check_query->fetch();
                $check_query->close();

                if ($count > 0) {
                    $error = "Nama dokumen '$nama_dokumen_baru' sudah ada untuk kecamatan ini. Silakan gunakan nama lain.";
                }
            }

            if (empty($error)) {
                $update_query = $conn->prepare("UPDATE dokumen SET nama_dokumen = ?, deskripsi = ? WHERE id_dokumen = ? AND id_kecamatan = ?");
                $update_query->bind_param("ssii", $nama_dokumen_baru, $deskripsi_baru, $id_dokumen, $id_kecamatan);
                if ($update_query->execute()) {
                    $success = "Dokumen berhasil diperbarui.";
                    header("Location: isikecamatan_operator.php?id=$id_kecamatan");
                    exit();
                } else {
                    $error = "Gagal memperbarui dokumen: " . $conn->error;
                }
                $update_query->close();
            }
        }
    }
}

// Logika untuk menghapus dokumen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    if (!$has_full_access) {
        $error = "Anda tidak memiliki hak untuk menghapus dokumen di kecamatan ini.";
    } else {
        $id_dokumen = isset($_POST['delete_id']) ? intval($_POST['delete_id']) : 0;

        if ($id_dokumen > 0) {
            $select_query = $conn->prepare("SELECT file_path FROM dokumen WHERE id_dokumen = ? AND id_kecamatan = ?");
            $select_query->bind_param("ii", $id_dokumen, $id_kecamatan);
            $select_query->execute();
            $result = $select_query->get_result();
            $dokumen = $result->fetch_assoc();

            if ($dokumen) {
                $file_path = $dokumen['file_path'];
                $full_path = UPLOAD_DIR . $file_path; // Gunakan UPLOAD_DIR untuk path lengkap
                if (file_exists($full_path)) {
                    if (unlink($full_path)) {
                        $delete_query = $conn->prepare("DELETE FROM dokumen WHERE id_dokumen = ?");
                        $delete_query->bind_param("i", $id_dokumen);
                        if ($delete_query->execute()) {
                            $delete_notifikasi = $conn->prepare("DELETE FROM notifikasi WHERE id_dokumen = ?");
                            $delete_notifikasi->bind_param("i", $id_dokumen);
                            $delete_notifikasi->execute();
                            $delete_notifikasi->close();

                            $success = "Dokumen berhasil dihapus.";
                            header("Location: isikecamatan_operator.php?id=$id_kecamatan");
                            exit();
                        } else {
                            $error = "Gagal menghapus dari database: " . $conn->error;
                        }
                        $delete_query->close();
                    } else {
                        $error = "Gagal menghapus file dari server.";
                    }
                } else {
                    $delete_query = $conn->prepare("DELETE FROM dokumen WHERE id_dokumen = ?");
                    $delete_query->bind_param("i", $id_dokumen);
                    if ($delete_query->execute()) {
                        $delete_notifikasi = $conn->prepare("DELETE FROM notifikasi WHERE id_dokumen = ?");
                        $delete_notifikasi->bind_param("i", $id_dokumen);
                        $delete_notifikasi->execute();
                        $delete_notifikasi->close();

                        $success = "Dokumen berhasil dihapus (file tidak ditemukan di server).";
                        header("Location: isikecamatan_operator.php?id=$id_kecamatan");
                        exit();
                    } else {
                        $error = "Gagal menghapus dari database: " . $conn->error;
                    }
                    $delete_query->close();
                }
            } else {
                $error = "Dokumen tidak ditemukan.";
            }
            $select_query->close();
        } else {
            $error = "ID dokumen tidak valid.";
        }
    }
}

// API untuk memeriksa nama dokumen (digunakan oleh AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_document_name'])) {
    $nama_dokumen = trim($_POST['nama_dokumen']);
    $id_dokumen = isset($_POST['id_dokumen']) ? intval($_POST['id_dokumen']) : 0;
    $response = ['exists' => false, 'message' => ''];

    $check_query = $conn->prepare("SELECT COUNT(*) FROM dokumen WHERE nama_dokumen = ? AND id_kecamatan = ? AND id_dokumen != ? AND id_desa IS NULL AND id_kantor IS NULL");
    $check_query->bind_param("sii", $nama_dokumen, $id_kecamatan, $id_dokumen);
    $check_query->execute();
    $check_query->bind_result($count);
    $check_query->fetch();
    $check_query->close();

    if ($count > 0) {
        $response['exists'] = true;
        $response['message'] = "Nama dokumen '$nama_dokumen' sudah ada untuk kecamatan ini. Silakan gunakan nama lain.";
    }

    echo json_encode($response);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Isi Kecamatan - <?php echo htmlspecialchars($kecamatan['nama_kecamatan']); ?></title>
    <link rel="stylesheet" href="isikecamatan.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <style>
        /* Modal Styling */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            font-family: 'Inter', sans-serif;
        }

        .modal-content p {
            margin: 10px 0;
            font-size: 1em;
            color: #333;
        }

        .modal-content .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 15px;
        }

        .modal-content .ok-btn,
        .modal-content .cancel-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
        }

        .modal-content .ok-btn {
            background-color: #4CAF50;
            color: white;
        }

        .modal-content .ok-btn:hover {
            background-color: #45a049;
        }

        .modal-content .cancel-btn {
            background-color: #f44336;
            color: white;
        }

        .modal-content .cancel-btn:hover {
            background-color: #da190b;
        }

        /* Confirmation Modal Styling */
        #confirmation-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1002;
        }

        #confirmation-modal .modal-content {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            font-family: 'Inter', sans-serif;
        }

        #confirmation-modal .modal-content p {
            margin: 10px 0;
            font-size: 1em;
            color: #333;
        }

        #confirmation-modal .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 15px;
        }

        #confirmation-modal .yes-btn {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
        }

        #confirmation-modal .yes-btn:hover {
            background-color: #45a049;
        }

        #confirmation-modal .no-btn {
            background-color: #f44336;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
        }

        #confirmation-modal .no-btn:hover {
            background-color: #da190b;
        }

        /* Edit Modal Styling */
        #edit-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1002;
        }

        #edit-modal .modal-content {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            font-family: 'Inter', sans-serif;
        }

        #edit-modal .modal-content input[type="text"] {
            width: calc(100% - 40px);
            padding: 8px;
            margin: 10px 20px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        #edit-modal .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 15px;
        }

        #edit-modal .save-btn {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
        }

        #edit-modal .save-btn:hover {
            background-color: #45a049;
        }

        #edit-modal .cancel-btn {
            background-color: #f44336;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
        }

        #edit-modal .cancel-btn:hover {
            background-color: #da190b;
        }

        /* Notification Styling */
        .notification {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            z-index: 1003;
            font-family: 'Inter', sans-serif;
            font-size: 1em;
            color: white;
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
            display: none;
        }

        .notification.error {
            background-color: #f44336;
        }

        .notification.success {
            background-color: #4CAF50;
        }

        .notification.fade-out {
            opacity: 0;
        }

        /* Document Details Styling */
        .document-details {
            position: relative;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-top: 10px;
        }

        .document-actions {
            position: absolute;
            top: 10px;
            right: 10px;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .document-actions a,
        .document-actions button {
            border: none;
            cursor: pointer;
            padding: 8px;
            border-radius: 5px;
            transition: background-color 0.2s;
        }

        .document-actions img {
            width: 24px;
            height: 24px;
            transition: transform 0.2s;
        }

        .document-actions img:hover {
            transform: scale(1.2);
        }

        /* Background Colors for Each Icon */
        .document-actions .view-btn {
            background-color: rgb(224, 224, 224);
        }

        .document-actions .view-btn:hover {
            background-color: rgb(157, 244, 255);
        }

        .document-actions .download-btn {
            background-color: rgb(224, 224, 224);
        }

        .document-actions .download-btn:hover {
            background-color: rgb(139, 251, 158);
        }

        .document-actions .edit-btn {
            background-color: rgb(224, 224, 224);
        }

        .document-actions .edit-btn:hover {
            background-color: rgba(253, 255, 167, 0.9);
        }

        .document-actions .delete-btn {
            background-color: rgb(224, 224, 224);
        }

        .document-actions .delete-btn:hover {
            background-color: rgb(254, 113, 127);
        }

        /* Deskripsi Box Styling */
        .description-box {
            border: 1px solid #ddd;
            padding: 10px;
            margin-top: 5px;
            border-radius: 4px;
            word-wrap: break-word;
            max-width: 100%;
        }
    </style>
</head>
<body>
    <?php include "operatorheader.php"; ?>

    <div class="isi-container">
        <div class="header-actions">
            <a href="operatorkecamatan.php" class="kembali-btn">Kembali</a>
            <h2 class="judul"><?php echo htmlspecialchars($kecamatan['nama_kecamatan']); ?></h2>
            <div class="search-bar-container">
                <input type="text" class="searchbar" id="searchInput" placeholder="Cari dokumen...">
            </div>
            <?php if ($has_full_access): ?>
                <a href="tambahdocumentkecamatan.php?id=<?php echo $id_kecamatan; ?>" class="tambah-btn">Tambah</a>
            <?php endif; ?>
        </div>

        <div class="document-section">
            <h3>Dokumen Kecamatan</h3>
            <?php
            $doc_query = $conn->prepare("SELECT id_dokumen, nama_dokumen, deskripsi, file_path, jenis_dokumen, diunggah_pada FROM dokumen WHERE id_kecamatan = ? AND id_desa IS NULL AND id_kantor IS NULL");
            $doc_query->bind_param("i", $id_kecamatan);
            if (!$doc_query->execute()) {
                echo "Query Error: " . $conn->error;
                exit();
            }
            $doc_result = $doc_query->get_result();

            if ($doc_result->num_rows > 0) {
                while ($doc = $doc_result->fetch_assoc()) {
                    $file_type = strtoupper(pathinfo($doc['file_path'], PATHINFO_EXTENSION));

                    echo '<div class="document-item">';
                    echo '<div class="document-header" onclick="toggleDropdown(' . $doc['id_dokumen'] . ')">';
                    echo '<span class="document-name">' . htmlspecialchars($doc['nama_dokumen']) . '</span>';
                    echo '<span class="document-date">Diunggah pada: ' . $doc['diunggah_pada'] . '</span>';
                    echo '</div>';
                    echo '<div class="document-details" id="dropdown-' . $doc['id_dokumen'] . '" style="display: none;">';
                    echo '<p><strong>Nama Dokumen:</strong> ' . htmlspecialchars($doc['nama_dokumen']) . '</p>';
                    echo '<p><strong>Tanggal:</strong> ' . $doc['diunggah_pada'] . '</p>';
                    echo '<p><strong>Jenis File:</strong> ' . htmlspecialchars($file_type) . '</p>';

                    if (!empty($doc['deskripsi'])) {
                        $deskripsi = $doc['deskripsi'];
                        if (function_exists('mb_strimwidth')) {
                            $deskripsi_tampil = mb_strimwidth($deskripsi, 0, 100, '...');
                        } else {
                            $deskripsi_tampil = strlen($deskripsi) > 100 ? substr($deskripsi, 0, 100) . '...' : $deskripsi;
                        }
                        echo '<p><strong>Deskripsi:</strong></p>';
                        echo '<div class="description-box">' . htmlspecialchars($deskripsi_tampil) . '</div>';
                    } else {
                        echo '<p><strong>Deskripsi:</strong></p>';
                        echo '<div class="description-box">Tidak ada</div>';
                    }

                    echo '<div class="document-actions">';
                    $file_extension = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                    if (in_array($file_extension, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                        echo '<a href="get_file.php?file=' . htmlspecialchars(urlencode($doc['file_path'])) . '" target="_blank" class="view-btn"><img src="../image/view.png" alt="View" title="View"></a>';
                    } else {
                        echo '<a href="#" data-file-path="get_file.php?file=' . htmlspecialchars(urlencode($doc['file_path'])) . '" onclick="showModal(\'File ' . htmlspecialchars($file_type) . ' akan diunduh. Buka dengan aplikasi yang sesuai seperti Microsoft Word atau Excel.\', this); return false;" class="view-btn"><img src="../image/view.png" alt="View" title="View"></a>';
                    }
                    echo '<a href="get_file.php?file=' . htmlspecialchars(urlencode($doc['file_path'])) . '&download=true" class="download-btn"><img src="../image/downloads.png" alt="Download" title="Download"></a>';
                    if ($has_full_access) {
                        echo '<button onclick="showEditModal(' . $doc['id_dokumen'] . ', \'' . htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES, 'UTF-8') . '\', \'' . htmlspecialchars($doc['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8') . '\')" class="edit-btn"><img src="../image/edit.png" alt="Edit" title="Edit"></button>';
                        echo '<button onclick="showConfirmation(' . $doc['id_dokumen'] . ')" class="delete-btn"><img src="../image/trash.png" alt="Delete" title="Delete"></button>';
                    }
                    echo '</div>';

                    if ($has_full_access) {
                        echo '<form method="POST" action="" class="edit-form" id="edit-form-' . $doc['id_dokumen'] . '" style="display: none;">';
                        echo '<input type="hidden" name="id_dokumen" value="' . $doc['id_dokumen'] . '">';
                        echo '<input type="hidden" name="nama_dokumen" id="edit-nama-dokumen-' . $doc['id_dokumen'] . '">';
                        echo '<input type="hidden" name="deskripsi" id="edit-deskripsi-' . $doc['id_dokumen'] . '">';
                        echo '<input type="hidden" name="edit" value="true">';
                        echo '</form>';

                        echo '<form method="POST" action="" class="delete-form" id="delete-form-' . $doc['id_dokumen'] . '" style="display: none;">';
                        echo '<input type="hidden" name="delete_id" value="' . $doc['id_dokumen'] . '">';
                        echo '<input type="hidden" name="delete" value="true">';
                        echo '</form>';
                    }

                    echo '</div>';
                    echo '</div>';
                }
            } else {
                echo '<p>Belum ada dokumen untuk kecamatan ini.</p>';
            }
            $doc_query->close();
            ?>

            <div id="custom-alert" class="notification error"></div>
            <?php if (isset($error) && !empty($error)): ?>
                <div id="notification-error" class="notification error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if (isset($success) && !empty($success)): ?>
                <div id="notification-success" class="notification success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div id="customModal" class="modal">
        <div class="modal-content">
            <p id="modalMessage"></p>
            <div class="modal-buttons">
                <button class="ok-btn" onclick="downloadFile()">OK</button>
                <button class="cancel-btn" onclick="closeModal()">Batal</button>
            </div>
        </div>
    </div>

    <div id="confirmation-modal" class="modal">
        <div class="modal-content">
            <p>Apakah Anda yakin ingin menghapus dokumen ini?</p>
            <div class="modal-buttons">
                <button class="yes-btn" onclick="confirmDelete()">Ya</button>
                <button class="no-btn" onclick="closeConfirmation()">Tidak</button>
            </div>
        </div>
    </div>

    <div id="edit-modal" class="modal">
        <div class="modal-content">
            <p>Edit Nama Dokumen</p>
            <input type="text" id="edit-modal-nama-dokumen" placeholder="Masukkan nama dokumen baru">
            <input type="text" id="edit-modal-deskripsi" placeholder="Masukkan deskripsi baru (opsional)">
            <div class="modal-buttons">
                <button class="save-btn" onclick="saveEdit()">Simpan</button>
                <button class="cancel-btn" onclick="closeEditModal()">Batal</button>
            </div>
        </div>
    </div>

    <script>
        function toggleDropdown(id) {
            const dropdown = document.getElementById('dropdown-' + id);
            if (dropdown.style.display === 'none' || dropdown.style.display === '') {
                dropdown.style.display = 'block';
            } else {
                dropdown.style.display = 'none';
            }
        }

        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const documentItems = document.querySelectorAll('.document-item');
            documentItems.forEach(item => {
                const documentName = item.querySelector('.document-name').textContent.toLowerCase();
                if (documentName.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        let currentFilePath = null;
        function showModal(message, element) {
            const modal = document.getElementById('customModal');
            const modalMessage = document.getElementById('modalMessage');
            modalMessage.textContent = message;
            currentFilePath = element.getAttribute('data-file-path');
            modal.style.display = 'flex';
        }

        function closeModal() {
            const modal = document.getElementById('customModal');
            modal.style.display = 'none';
            currentFilePath = null;
        }

        function downloadFile() {
            if (currentFilePath) {
                window.location.href = currentFilePath + '&download=true';
            }
            closeModal();
        }

        window.onclick = function(event) {
            const modal = document.getElementById('customModal');
            const confirmationModal = document.getElementById('confirmation-modal');
            const editModal = document.getElementById('edit-modal');
            if (event.target === confirmationModal) {
                confirmationModal.style.display = 'none';
                currentDeleteForm = null;
            }
            if (event.target === modal) {
                modal.style.display = 'none';
            }
            if (event.target === editModal) {
                editModal.style.display = 'none';
                currentEditForm = null;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const successNotif = document.getElementById('notification-success');
            const errorNotif = document.getElementById('notification-error');
            if (successNotif) {
                successNotif.style.display = 'block';
                setTimeout(() => successNotif.classList.add('fade-out'), 3000);
            }
            if (errorNotif) {
                errorNotif.style.display = 'block';
                setTimeout(() => errorNotif.classList.add('fade-out'), 3000);
            }
        });

        let currentDeleteForm = null;
        function showConfirmation(id) {
            currentDeleteForm = document.getElementById('delete-form-' + id);
            if (currentDeleteForm) {
                const confirmationModal = document.getElementById('confirmation-modal');
                confirmationModal.style.display = 'flex';
            }
        }

        function confirmDelete() {
            if (currentDeleteForm) {
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'delete';
                hiddenInput.value = 'true';
                currentDeleteForm.appendChild(hiddenInput);
                currentDeleteForm.submit();
            }
            closeConfirmation();
        }

        function closeConfirmation() {
            const confirmationModal = document.getElementById('confirmation-modal');
            confirmationModal.style.display = 'none';
            currentDeleteForm = null;
        }

        let currentEditForm = null;
        let originalName = '';
        function showEditModal(id, currentName, currentDescription) {
            currentEditForm = document.getElementById('edit-form-' + id);
            if (currentEditForm) {
                const editModal = document.getElementById('edit-modal');
                const editNameInput = document.getElementById('edit-modal-nama-dokumen');
                const editDescInput = document.getElementById('edit-modal-deskripsi');
                editNameInput.value = currentName;
                editDescInput.value = currentDescription || '';
                originalName = currentName; // Simpan nama asli untuk perbandingan
                editModal.style.display = 'flex';
            }
        }

        async function checkDocumentName(namaDokumen, idDokumen) {
            const formData = new FormData();
            formData.append('check_document_name', true);
            formData.append('nama_dokumen', namaDokumen);
            formData.append('id_dokumen', idDokumen);

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                return result;
            } catch (error) {
                console.error('Error checking document name:', error);
                return { exists: false, message: '' };
            }
        }

        async function saveEdit() {
            if (currentEditForm) {
                const editNameInput = document.getElementById('edit-modal-nama-dokumen');
                const editDescInput = document.getElementById('edit-modal-deskripsi');
                const namaDokumenBaru = editNameInput.value.trim();
                const deskripsiBaru = editDescInput.value.trim();
                const idDokumen = currentEditForm.querySelector('input[name="id_dokumen"]').value;

                if (namaDokumenBaru === '') {
                    showCustomAlert('Nama dokumen tidak boleh kosong.');
                    return;
                }

                // Cek apakah nama baru sama dengan nama asli
                if (namaDokumenBaru !== originalName) {
                    const result = await checkDocumentName(namaDokumenBaru, idDokumen);
                    if (result.exists) {
                        showCustomAlert(result.message);
                        return;
                    }
                }

                const hiddenNameInput = document.getElementById('edit-nama-dokumen-' + currentEditForm.id.split('-')[2]);
                const hiddenDescInput = document.getElementById('edit-deskripsi-' + currentEditForm.id.split('-')[2]);
                hiddenNameInput.value = namaDokumenBaru;
                hiddenDescInput.value = deskripsiBaru;
                currentEditForm.submit();
            }
            closeEditModal();
        }

        function showCustomAlert(message) {
            const alertBox = document.getElementById('custom-alert');
            alertBox.textContent = message;
            alertBox.style.display = 'block';
            setTimeout(() => alertBox.style.display = 'none', 3000);
        }

        function closeEditModal() {
            const editModal = document.getElementById('edit-modal');
            editModal.style.display = 'none';
            currentEditForm = null;
            originalName = '';
        }
    </script>

    <script src="superscript.js"></script>
</body>
</html>