
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMINA</title>
    <link rel="stylesheet" href="css/SIMINA.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
</head>

<!-- NAVBAR -->
    <body>

    <?php include "header.php"?>

    <div class="container-beranda">
        <p class="main-text">Selamat datang di SIMINA<br> Sistem Informasi Minahasa Satu Data,<br>Kemudahan dalam mengakses mencari data dengan cepat, tepat dan akurat.
        </p>
            <a href="kecamatan.php">
            <div class="container-box">
            <div class="box-kecamatan">
                <img src="image/home.png" class="home-png"/>
                <p class="text-kecamatan">DATA KECAMATAN</p>
            </div>
            </a>

            <a href="desa.php">
            <div class="box-desa">      
                <img src="image/village.png" class="desa-png"/>
                <p class="text-desa">DATA DESA</p>
            </div>
            </a>
            
            <a href="opd.php">
            <div class="box-opd">
                <img src="image/building.png" class="opd-png"/>
                <p class="text-opd">DATA OPD</p>
            </div>
            </a>
            
            <a href="petunjuk.php">
            <div class="box-petunjuk">
                <img src="image/idea.png" class="petunjuk-png"/>
                <p class="text-petunjuk">PETUNJUK</p>
            </div>
            </a>

        </div>
        <img src="image/logo simina.png" class="logosimina"/>
    </div>

    <script src="script.js"></script>
    
</body>
</html>