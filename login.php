<?php
include 'includes/db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Cek di tabel admin
    $sql_admin = "SELECT * FROM admin WHERE username='$username' AND password='$password'";
    $result_admin = mysqli_query($conn, $sql_admin);

    // Cek di tabel siswa
    $sql_siswa = "SELECT * FROM siswa WHERE username='$username' AND password='$password'";
    $result_siswa = mysqli_query($conn, $sql_siswa);

    if (mysqli_num_rows($result_admin) > 0) {
        // Gunakan session terpisah untuk admin
        session_name('admin_session');
        session_start();
        $_SESSION['role'] = 'admin';
        $_SESSION['username'] = $username;
        header("Location: admin/dashboard.php");
        exit;
    } elseif (mysqli_num_rows($result_siswa) > 0) {
        // Gunakan session terpisah untuk siswa
        session_name('siswa_session');
        session_start();
        $_SESSION['role'] = 'siswa';
        $_SESSION['username'] = $username;
        header("Location: siswa/dashboard.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="/BimbelKu/style.css?v=2">
    </head>
<body class="login-page">

<div class="login-box">
    <h2 class="login-title">
        <img src="/BimbelKu/assets/logo-alphapro.png" alt="AlphaPro" style="height:48px;vertical-align:middle;margin-right:8px;">
        Login
    </h2>

    <?php if($error != ''): ?>
        <p class="error"><?= $error; ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="username" placeholder="Username" required autofocus>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Masuk</button>
    </form>
    <div class="login-extra">
        <p>Sudah punya akun?</p>
        <a href="register.php" class="btn-register-link">Daftar Sekarang</a>
    </div>
</div>

</body>
</html>
