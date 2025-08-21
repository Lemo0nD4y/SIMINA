<?php
include "../koneksi.php";
include "../config.php";

// Ambil semua dokumen kecamatan
$query = $conn->query("SELECT id_dokumen, file_path FROM dokumen WHERE id_kecamatan IS NOT NULL AND id_desa IS NULL AND id_kantor IS NULL");

while ($row = $query->fetch_assoc()) {
    $id_dokumen = $row['id_dokumen'];
    $old_file_path = $row['file_path'];

    // Cek apakah file_path mengandung prefiks D:/
    if (strpos($old_file_path, "D:/") === 0) {
        // Hapus prefiks D:/
        $new_file_path = substr($old_file_path, 3); // Menghapus "D:/" (3 karakter)

        // Perbarui path di database
        $update_query = $conn->prepare("UPDATE dokumen SET file_path = ? WHERE id_dokumen = ?");
        $update_query->bind_param("si", $new_file_path, $id_dokumen);
        if ($update_query->execute()) {
            echo "Path untuk id_dokumen $id_dokumen diperbarui menjadi $new_file_path.<br>";
        } else {
            echo "Gagal memperbarui path untuk id_dokumen $id_dokumen: " . $conn->error . "<br>";
        }
        $update_query->close();
    }
}

$conn->close();
echo "Proses perbaikan path selesai.";
?>