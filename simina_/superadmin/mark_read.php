<?php
session_start();
include "superkoneksi.php";

header('Content-Type: application/json');

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'SUPER_ADMIN') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}

if (!isset($_POST['id_notifikasi']) || !is_numeric($_POST['id_notifikasi'])) {
    echo json_encode(['success' => false, 'message' => 'ID notifikasi tidak valid.']);
    exit();
}

$id_notifikasi = intval($_POST['id_notifikasi']);
$stmt = $conn->prepare("UPDATE notifikasi SET sudah_dibaca = 1 WHERE id_notifikasi = ?");
$stmt->bind_param("i", $id_notifikasi);
$success = $stmt->execute();
$stmt->close();

if ($success) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menandai notifikasi.']);
}
?>