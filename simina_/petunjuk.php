<?php
session_start();
include "koneksi.php";
include "config.php";

// Inisialisasi variabel
$isi_petunjuk = ''; // Teks petunjuk default
$diperbarui_pada = ''; // Variabel untuk menyimpan nilai diperbarui_pada
$diperbarui_oleh = null; // Variabel untuk menyimpan nilai diperbarui_oleh
$nama_pengguna = 'Tidak diketahui'; // Variabel untuk nama lengkap

// Ambil teks petunjuk dari database
$stmt = $conn->prepare("SELECT id_petunjuk, isi_petunjuk, diperbarui_pada, diperbarui_oleh FROM petunjuk WHERE id_petunjuk = 2 LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $isi_petunjuk = $row['isi_petunjuk'];
    $diperbarui_pada = $row['diperbarui_pada'];
    $diperbarui_oleh = $row['diperbarui_oleh']; // Simpan nilai diperbarui_oleh

    // Ambil nama lengkap dari tabel pengguna jika diperbarui_oleh ada
    if ($diperbarui_oleh !== null) {
        $stmt_nama = $conn->prepare("SELECT nama_lengkap FROM pengguna WHERE id_user = ? LIMIT 1");
        $stmt_nama->bind_param("i", $diperbarui_oleh);
        $stmt_nama->execute();
        $result_nama = $stmt_nama->get_result();
        if ($result_nama->num_rows > 0) {
            $row_nama = $result_nama->fetch_assoc();
            $nama_pengguna = $row_nama['nama_lengkap'];
        }
        $stmt_nama->close();
    }
} else {
    // Teks default jika belum ada di database
    $isi_petunjuk = "Selamat datang di Aplikasi Dokumen Desa!\n\nBerikut adalah panduan penggunaan:\n- Mengunggah dokumen: Klik 'Tambah' dan pilih file (PDF, JPG, PNG, WebP, DOC, DOCX, XLSX).\n- Melihat dokumen: Gunakan tombol 'View' untuk file yang didukung atau unduh file lain.\n- Mengunduh dokumen: Klik tombol 'Download'.\n- Edit/Hapus: Hanya untuk operator desa atau super admin dengan izin.";
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petunjuk Penggunaan - Aplikasi Dokumen Desa</title>
    <link rel="stylesheet" href="css/SIMINA.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <style>
        *{
            font-family: 'Inter', sans-serif;
        }

        .container_utama{
            margin-top: 80px;
            margin-left: 20px;
        }

        .instruction-box {
            background-color: #f9f9f9;
            border: 2px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
            min-height: 300px;
            white-space: pre-wrap;
            font-size: 16px;
            line-height: 1.5;
        }

        /* Penyesuaian layout */
        .container1 {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .judulpetunjuk {
            text-align: center;
            width: 100%;
            font-size: 50px;
            
        }
        
        .kembali-petunjuk{
        text-decoration: underline;
        font-family: "Inter", sans-serif;
        color: #000;
        font-size: 20px;
        font-weight: 600;
        background: none;
        cursor: pointer;
        position: absolute;
        top: 10%;
        left: 17px;
        }
        .container2{
            margin-top: 60px;
            margin-left: 12px;
        }

        @media (max-width: 768px) {
            body {
                margin-top: 0;
                padding: 0;
            }

            .container_utama {
                margin-top: 80px; /* Memberikan ruang untuk navbar */
                margin-left: 10px;
                padding: 15px;
            }

            .judulpetunjuk {
                font-size: 30px;
                text-align: left;
                margin-left: 0;
            }

            .kembali-petunjuk {
                position: static;
                transform: none;
                margin-bottom: 10px;
                margin-top: -8px;
            }

            .instruction-box {
                padding: 15px;
                font-size: 14px;
                min-height: 200px;
            }

            .container2 {
                margin-top: 40px;
                margin-left: 0;
            }

            p {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <?php
    include "header.php"; // Menggunakan header untuk Tamu dan Operator
    ?>

    <div class="container_utama">
        <div class="kembali-petunjuk">
            <a href="SIMINA.php"style="text-decoration: underline">Kembali</a>
        </div>
        <h1 class="judulpetunjuk" style="text-transform:uppercase">Petunjuk Penggunaan Website SIMINA</h1>
        <div class="container1">
        </div>

        <div class="container2">
            <?php if ($result->num_rows > 0 && isset($diperbarui_pada)): ?>
                <p style="font-size: 12px;">Terakhir diperbarui: <?php echo htmlspecialchars($diperbarui_pada); ?> oleh <?php echo htmlspecialchars($nama_pengguna); ?></p>
            <?php endif; ?>

            <div class="instruction-box" id="instruction-box">
                <?php echo nl2br(htmlspecialchars($isi_petunjuk)); ?>
            </div>
        </div>
    </div>
</body>

<script src="script.js"></script>

</html>