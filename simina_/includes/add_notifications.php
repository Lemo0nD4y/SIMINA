<?php
function addNotification($conn, $id_user, $message, $id_kecamatan = null, $id_desa = null, $id_kantor = null, $id_dokumen = null) {
    // Konversi null ke NULL untuk database
    $id_user = $id_user === null ? null : (int)$id_user;
    $id_kecamatan = $id_kecamatan === null ? null : (int)$id_kecamatan;
    $id_desa = $id_desa === null ? null : (int)$id_desa;
    $id_kantor = $id_kantor === null ? null : (int)$id_kantor;
    $id_dokumen = $id_dokumen === null ? null : (int)$id_dokumen;

    $sql = "INSERT INTO notifikasi (id_user, pesan_notifikasi, id_kecamatan, id_desa, id_kantor, id_dokumen, waktu_dibuat, sudah_dibaca) 
            VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isiiii", $id_user, $message, $id_kecamatan, $id_desa, $id_kantor, $id_dokumen);
    
    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        file_put_contents('notification_log.txt', date('Y-m-d H:i:s') . " - Notifikasi berhasil: $message\n", FILE_APPEND);
        return true;
    } else {
        file_put_contents('notification_log.txt', date('Y-m-d H:i:s') . " - Gagal menambahkan notifikasi: $message - Error: " . $conn->error . "\n", FILE_APPEND);
        return false;
    }
}
?>