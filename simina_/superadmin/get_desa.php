<?php
include "superkoneksi.php";

if (isset($_GET['id_kecamatan'])) {
    $id_kecamatan = intval($_GET['id_kecamatan']);
    
    $query = $conn->prepare("SELECT id_desa, nama_desa FROM desa WHERE id_kecamatan = ?");
    $query->bind_param("i", $id_kecamatan);
    $query->execute();
    $result = $query->get_result();
    
    $desa_list = [];
    while ($row = $result->fetch_assoc()) {
        $desa_list[] = $row;
    }
    
    echo json_encode($desa_list);
    $query->close();
}

$conn->close();
?>