<?php
session_start();

// Cek apakah pengguna sudah login
if (!isset($_SESSION['nama_lengkap'])) {
    header("Location: ../login.php");
    exit();
}

// Cek apakah pengguna memiliki role superadmin
if ($_SESSION['role'] !== 'SUPER ADMIN') {
    echo "<script>alert('Anda tidak memiliki akses ke halaman ini!');</script>";
    header("Location: ../login.php");
    exit();
}

// Sertakan file koneksi database
include 'superkoneksi.php';

$error = '';
$success = '';

// Ambil id pengguna dari parameter GET
if (!isset($_GET['id'])) {
    echo "ID pengguna tidak ditemukan.";
    exit();
}

$id = intval($_GET['id']);

// Ambil data pengguna untuk validasi username
$query = "SELECT username FROM pengguna WHERE id_user = $id LIMIT 1";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    echo "Pengguna tidak ditemukan.";
    exit();
}

$user = $result->fetch_assoc();

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if ($password !== $password_confirm) {
        $error = "Password dan konfirmasi password tidak cocok.";
    } else {
        // Cek apakah username sudah digunakan oleh user lain
        $check_query = "SELECT id_user FROM pengguna WHERE username = '$username' AND id_user != $id LIMIT 1";
        $check_result = $conn->query($check_query);
        if ($check_result && $check_result->num_rows > 0) {
            $error = "Username sudah digunakan, silakan pilih username lain.";
        } else {
            // Update username dan password jika password tidak kosong
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_query = "
                    UPDATE pengguna SET
                        username = '$username',
                        password = '$hashed_password'
                    WHERE id_user = $id
                ";
            } else {
                // Update hanya username jika password kosong
                $update_query = "
                    UPDATE pengguna SET
                        username = '$username'
                    WHERE id_user = $id
                ";
            }

            if ($conn->query($update_query) === TRUE) {
                $success = "Username dan password berhasil diperbarui.";
                // Refresh user data after update
                $result = $conn->query($query);
                $user = $result->fetch_assoc();
            } else {
                $error = "Error updating record: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ganti Username dan Password Admin</title>
    <link rel="stylesheet" href="edit.css" />
    <style>
        .input-with-icon {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-with-icon input {
            width: 100%;
            padding-right: 30px;
            box-sizing: border-box;
        }
        .input-with-icon .toggle-password {
            position: absolute;
            right: 8px;
            bottom: 7px;
            cursor: pointer;
            user-select: none;
            color: #007bff;
            font-size: 18px;
        }
        .message {
            height: 18px;
            margin-top: 4px;
            font-size: 0.9em;
            text-align: center;
        }
        .error-message {
            color: red;
        }
        .success-message {
            color: green;
        }
        .button-group {
            gap: 5px;
            margin-top: 5px;
            position: relative;
        }
        .form-container-admin {
            max-width: 500px;
            margin: 40px auto;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #fff;
            margin-top: 190px;
            height: 375px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        form {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            justify-content: space-between;
        }
    </style>
</head>
<body>
    <?php include 'superheader.php'; ?>

    <div class="form-container-admin">
        <h2 style="text-align: center; margin-bottom: 20px;">Edit Data Admin</h2>

        <form method="POST" action="">
            <div class="form-group" style="margin-bottom: 4px;">
                <label for="username" style="display: block; margin-bottom: 4px;">Username:</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required style="width: 100%; padding: 8px; box-sizing: border-box; border-color: <?php echo ($error && strpos($error, 'Username sudah digunakan') !== false) ? 'red' : '#ccc'; ?>;" placeholder="" title="" onfocus="this.title='';" />
            </div>
            <div style="min-height: 18px;"></div>

            <div class="form-group input-with-icon" style="margin-bottom: 4px;">
                <label for="password" style="display: block; margin-bottom: 5px; width: 100%;">Password Baru:</label>
                <input type="password" id="password" name="password" placeholder="Kosongkan jika tidak ingin mengganti password" value="" style="border-color: <?php echo ($error && strpos($error, 'Password dan konfirmasi password tidak cocok') !== false) ? 'red' : '#ccc'; ?>;" placeholder="" title="" onfocus="this.title='';" />
                <span class="toggle-password" onclick="togglePassword('password')">👁️</span>
            </div>
            <div style="min-height: 18px;"></div>

            <div class="form-group input-with-icon" style="margin-bottom: 4px;">
                <label for="password_confirm" style="display: block; margin-bottom: 5px; width: 100%;">Konfirmasi Password Baru:</label>
                <input type="password" id="password_confirm" name="password_confirm" placeholder="Kosongkan jika tidak ingin mengganti password" value="" style="border-color: <?php echo ($error && strpos($error, 'Password dan konfirmasi password tidak cocok') !== false) ? 'red' : '#ccc'; ?>;" placeholder="" title="" onfocus="this.title='';" />
                <span class="toggle-password" onclick="togglePassword('password_confirm')">👁️</span>
            </div>
            <p class="message <?php echo $error ? 'error-message' : ($success ? 'success-message' : ''); ?>">
                <?php echo htmlspecialchars($error ?: $success); ?>
            </p>

            <div class="button-group">
                <button type="submit" class="sub">Simpan Perubahan</button>
                <a href="edit_admin.php?id=<?php echo $id; ?>" class="batal">Batal</a>
            </div>
        </form>
    </div>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            if (field.type === "password") {
                field.type = "text";
            } else {
                field.type = "password";
            }
        }
    </script>
</body>
</html>
