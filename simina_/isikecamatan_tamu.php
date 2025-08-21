<?php
// Memulai sesi
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "koneksi.php"; // Path ke koneksi.php

// Ambil id_kecamatan dari parameter URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: kecamatan.php");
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
    header("Location: kecamatan.php");
    exit();
}

// Pencarian dokumen
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$doc_query = $conn->prepare("SELECT id_dokumen, nama_dokumen, deskripsi, file_path, jenis_dokumen, diunggah_pada FROM dokumen WHERE id_kecamatan = ? AND id_desa IS NULL AND id_kantor IS NULL AND (nama_dokumen LIKE ? OR deskripsi LIKE ?)");
$search_param = "%" . $search . "%";
$doc_query->bind_param("iss", $id_kecamatan, $search_param, $search_param);
if (!$doc_query->execute()) {
    echo "Query Error: " . $conn->error;
    exit();
}
$doc_result = $doc_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumen Kecamatan - <?php echo htmlspecialchars($kecamatan['nama_kecamatan']); ?></title>
    <link rel="stylesheet" href="css/isi.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
</head>
<body>
    <?php include "header.php"; ?>

    <div class="isi-container">
        <div class="header-actions">
            <a href="kecamatan.php" class="kembali-btn">Kembali</a>
             <h2 class="judul"><?php echo htmlspecialchars($kecamatan['nama_kecamatan']); ?></h2>
            <div class="search-bar-container">
                <form method="get" action="">
                    <input type="hidden" name="id" value="<?php echo $id_kecamatan; ?>">
                    <input type="text" name="search" class="searchbar" id="searchInput" placeholder="Cari dokumen..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
        </div>

        <div class="document-section">
            <h3>Dokumen Kecamatan</h3>
            
            <?php
            if ($doc_result->num_rows > 0) {
                while ($doc = $doc_result->fetch_assoc()) {
                    // Ambil ekstensi file dari file_path
                    $file_type = strtoupper(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                    
                    // Pastikan path mencakup 'simina/' jika belum ada
                    $file_path = $doc['file_path'];
                    if (strpos($file_path, 'simina/') !== 0) {
                        $file_path = 'simina/' . ltrim($file_path, '/');
                    }

                    echo '<div class="document-item">';
                    echo '<div class="document-header" onclick="toggleDropdown(' . $doc['id_dokumen'] . ')">';
                    echo '<span class="document-name">' . htmlspecialchars($doc['nama_dokumen']) . '</span>';
                    echo '<span class="document-date">Diunggah pada: ' . date('Y-m-d H:i:s', strtotime($doc['diunggah_pada'])) . '</span>';
                    echo '</div>';
                    echo '<div class="document-details" id="dropdown-' . $doc['id_dokumen'] . '" style="display: none;">';
                    echo '<p><strong>Nama Dokumen:</strong> ' . htmlspecialchars($doc['nama_dokumen']) . '</p>';
                    echo '<p><strong>Tanggal:</strong> ' . date('Y-m-d H:i:s', strtotime($doc['diunggah_pada'])) . '</p>';
                    echo '<p><strong>Jenis File:</strong> ' . htmlspecialchars($file_type) . '</p>';
                    
                    if (!empty($doc['deskripsi'])) {
                        echo '<p><strong>Deskripsi:</strong></p>';
                        echo '<div class="description-box">' . htmlspecialchars($doc['deskripsi']) . '</div>';
                    } else {
                        echo '<p><strong>Deskripsi:</strong></p>';
                        echo '<div class="description-box">Tidak ada deskripsi</div>';
                    }

                    echo '<div class="document-actions">';
                    // View button
                    $file_extension = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                    if (in_array($file_extension, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                        echo '<a href="operator/get_file.php?file=' . htmlspecialchars(urlencode($doc['file_path'])) . '" target="_blank" class="view-btn"><img src="image/view.png" alt="View" title="View"></a>';
                    } else {
                        echo '<a href="#" data-file-path="operator/get_file.php?file=' . htmlspecialchars(urlencode($doc['file_path'])) . '" onclick="showModal(\'File ' . htmlspecialchars($file_type) . ' akan diunduh. Buka dengan aplikasi yang sesuai seperti Microsoft Word atau Excel.\', this); return false;" class="view-btn"><img src="image/view.png" alt="View" title="View"></a>';
                    }
                    echo '<a href="operator/get_file.php?file=' . htmlspecialchars(urlencode($doc['file_path'])) . '&download=true" class="download-btn"><img src="image/downloads.png" alt="Download" title="Download"></a>';
                    echo '</div>';

                    echo '</div>';
                    echo '</div>';
                }
            } else {
                echo '<p>Belum ada dokumen untuk kecamatan ini.</p>';
            }
            $doc_query->close();
            ?>
        </div>
    </div>

    <!-- Modal -->
    <div id="customModal" class="modal">
        <div class="modal-content">
            <p id="modalMessage"></p>
            <div class="modal-buttons">
                <button class="ok-btn" onclick="downloadFile()">OK</button>
                <button class="cancel-btn" onclick="closeModal()">Batal</button>
            </div>
        </div>
    </div>

    <script>
        function logout() {
            alert("Anda telah logout!");
            window.location.href = "logout.php";
        }

        function toggleDropdown(id) {
            const dropdown = document.getElementById('dropdown-' + id);
            if (dropdown.style.display === 'none' || dropdown.style.display === '') {
                dropdown.style.display = 'block';
            } else {
                dropdown.style.display = 'none';
            }
        }

        // Pencarian real-time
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

        // Fungsi untuk menampilkan modal
        let currentFilePath = null;
        function showModal(message, element) {
            const modal = document.getElementById('customModal');
            const modalMessage = document.getElementById('modalMessage');
            modalMessage.textContent = message;
            currentFilePath = element.getAttribute('data-file-path');
            modal.style.display = 'flex';
        }

        // Fungsi untuk menutup modal
        function closeModal() {
            const modal = document.getElementById('customModal');
            modal.style.display = 'none';
            currentFilePath = null;
        }

        // Fungsi untuk mengunduh file
        function downloadFile() {
            if (currentFilePath) {
                const link = document.createElement('a');
                link.href = currentFilePath;
                link.download = '';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
            closeModal();
        }

        // Menutup modal jika klik di luar konten
        window.onclick = function(event) {
            const modal = document.getElementById('customModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>