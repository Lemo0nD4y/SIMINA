<?php
include "koneksi.php";
include "header.php";

// Ambil id_desa dari parameter URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: desa.php"); // Ganti dengan halaman utama tamu
    exit();
}

$id_desa = intval($_GET['id']);

// Ambil data desa dan nama kecamatan
$desa_query = $conn->prepare("SELECT d.nama_desa, d.id_kecamatan, k.nama_kecamatan 
                             FROM desa d 
                             JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan 
                             WHERE d.id_desa = ?");
$desa_query->bind_param("i", $id_desa);
$desa_query->execute();
$desa_result = $desa_query->get_result();
$desa = $desa_result->fetch_assoc();

if (!$desa) {
    header("Location: desa.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumen Desa - <?php echo htmlspecialchars($desa['nama_desa']); ?> (Tamu)</title>
    <link rel="stylesheet" href="css/isi.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <style>
        /* Modal Styling */
        .isi-containerdesa{
            margin-top: 80px;
        }
    </style>
</head>
<body>
    <div class="isi-containerdesa">
        <div class="header-actions">
            <a href="kecamatandesa_tamu.php?id=<?php echo htmlspecialchars($desa['id_kecamatan']); ?>" class="kembali-btn">Kembali</a>
            <h2 class="judul"><?php echo htmlspecialchars(strtoupper($desa['nama_desa'])); ?></h2>
            <div class="search-bar-container">
                <input type="text" class="searchbar" id="searchInput" placeholder="Cari dokumen...">
            </div>
        </div>

        <div class="document-section">
            <h3>Dokumen Desa</h3>
            <?php
            // Query untuk mengambil dokumen berdasarkan id_desa
            $doc_query = $conn->prepare("SELECT id_dokumen, nama_dokumen, deskripsi, file_path, diunggah_pada 
                                        FROM dokumen 
                                        WHERE id_desa = ?");
            $doc_query->bind_param("i", $id_desa);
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
                echo '<p>Belum ada dokumen untuk desa ini.</p>';
            }
            $doc_query->close();
            $conn->close();
            ?>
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
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>

    <script src="script.js"></script>
</body>
</html>