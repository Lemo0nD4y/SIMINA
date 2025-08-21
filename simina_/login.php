<?php
session_start();
include "koneksi.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/LOGIN.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <title>Login SIMINA</title>
</head>
<body>
    <!-- Kontainer Wallpaper -->
    <div class="background-container">
        <img src="image/bg.jpg" alt="Wallpaper SIMINA" class="bg-image">
    </div>

    <!-- Kontainer Login -->
    <div class="containerlogin">
        <div class="logo-container">
            <picture>
                <source srcset="image/logo simina.webp" type="image/webp">
                <img src="image/logo simina.webp" alt="logo" class="logo">
            </picture>
            <div class="logo-text">
                <h1>SIMINA</h1>
                <h2>SISTEM INFORMASI MINAHASA SATU DATA</h2>
            </div>
        </div>
        <div class="login-box">
            <form action="proseslogin.php" method="post">
                <div class="input-group1">
                    <input type="text" id="username" name="username" required placeholder="Username"
                    <?php if (isset($_GET['error']) && $_GET['error'] === 'user_not_found'): ?> style="border: 1px solid red;" <?php endif; ?>>
                </div>
                <div class="input-group2" style="position: relative;">
                    <input type="password" id="password" name="password" required placeholder="Password"
                    <?php if (isset($_GET['error']) && $_GET['error'] === 'wrong_password'): ?> style="border: 2px solid red;" <?php endif; ?>>
                    <?php if (isset($_GET['error']) && $_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['error'])): ?>
                    <div id="login-error-popup" style="color: red; padding: 5px 0 0 10px; font-size: 14px; font-weight: bold; text-align: center; position: absolute; top: calc(100% + 42px); left: 30px; width: 370px; z-index: 1000;">
                        <?php
                            if ($_GET['error'] === 'wrong_password') {
                                echo "Password salah!";
                            } elseif ($_GET['error'] === 'user_not_found') {
                                echo "Username tidak terdaftar!";
                            } else {
                                echo "Terjadi kesalahan login.";
                            }
                        ?>
                    </div>
                    <?php endif; ?>
                </div>
                <button type="submit" class="login-button" style="margin-top: 40px;">LOGIN</button>
            </form>
            <a href="SIMINA.php" style="display: block; margin-top: 20px;">
                <button class="tamu" style="margin-top: 40px;">
                    TAMU
                </button>
            </a>
        </div>
    </div>
</body>
</html>