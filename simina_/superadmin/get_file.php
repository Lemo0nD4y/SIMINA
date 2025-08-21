<?php
session_start();
include "../koneksi.php";
include "../config.php";

// Aktifkan debugging untuk melihat error
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Validasi parameter file
if (!isset($_GET['file'])) {
    http_response_code(404);
    echo "File tidak diberikan.";
    exit;
}

// Tentukan path file
$file_path = urldecode($_GET['file']);
$file = rtrim(UPLOAD_DIR, '/') . '/' . $file_path;

// Periksa keberadaan file
if (!file_exists($file)) {
    http_response_code(404);
    echo "File tidak ditemukan di server.";
    exit;
}

// Proses file jika valid
if (isset($file) && !empty($file)) {
    // Gunakan mime_content_type jika tersedia, atau fallback ke ekstensi
    if (function_exists('mime_content_type')) {
        $mime_type = mime_content_type($file);
    } else {
        $file_extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime_types = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
        $mime_type = isset($mime_types[$file_extension]) ? $mime_types[$file_extension] : 'application/octet-stream';
    }

    $valid_mime_types = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
    if (!in_array($mime_type, $valid_mime_types)) {
        http_response_code(400);
        ob_end_clean();
        echo "Tipe file tidak didukung. Detected MIME: $mime_type";
        exit;
    }

    ob_end_clean();

    if (isset($_GET['download']) && $_GET['download'] === 'true') {
        header('Content-Type: ' . $mime_type);
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
    } else {
        header('Content-Type: ' . $mime_type);
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
    }
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    readfile($file);
    exit;
} else {
    http_response_code(404);
    ob_end_clean();
    echo "Path tidak diberikan.";
    exit;
}
?>