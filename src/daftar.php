<?php
session_start();
require_once 'koneksi.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $username === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $stmt = $koneksi->prepare(
            "SELECT id FROM users WHERE username = ?"
        );
        $stmt->execute([$username]);

        if ($stmt->fetch()) {
            $error = 'Username sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $koneksi->prepare(
                "INSERT INTO users (nama, username, password, role)
                 VALUES (?, ?, ?, 'mahasiswa')"
            );

            try {
                $stmt->execute([$nama, $username, $hash]);
                $success = 'Pendaftaran berhasil. Silakan login.';
            } catch (PDOException $e) {
                $error = 'Pendaftaran gagal. Silakan coba lagi.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Daftar Akun - InvenLab</title>

</head>

<body>
    <div class="register-box">
        <h2>Daftar InvenLab</h2>
        <p style="text-align:center;">Buat akun mahasiswa baru</p>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p class="success">
                <?= htmlspecialchars($success) ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="nama"
                   placeholder="Nama lengkap" required>

            <input type="text" name="username"
                   placeholder="Username" required>

            <input type="password" name="password"
                   placeholder="Password (minimal 8 karakter)" required>

            <input type="password" name="konfirmasi"
                   placeholder="Konfirmasi password" required>

            <button type="submit">Daftar Akun</button>
        </form>

        <div class="link">
            Sudah punya akun?
            <a href="login.php">Login</a>
        </div>
    </div>
</body>
</html>
