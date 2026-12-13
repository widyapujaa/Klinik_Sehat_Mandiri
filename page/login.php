<?php
session_start();
require_once '../class/pengguna.php';
require_once '../class/control.php';

$control = new Control();

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['username']) && !isset($_POST['login'])) {
    header("Location: dashboard.php?page=home");
    exit();
}

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $pengguna = new Pengguna();
    $user = $pengguna->login($username, $password);
    if ($user) {
        // Membuat ID sesi baru setelah login berhasil
        session_regenerate_id(true);
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['jenis_pengguna'];
        $_SESSION['id_pengguna'] = $user['id_pengguna'];
        $_SESSION['nama'] = $user['nama_pengguna'];
        $notif = ['success', 'Berhasil', 'Berhasil Login', 'dashboard.php?page=home'];
    } else {
        $notif = ['error', 'Gagal', 'Username atau password salah', 'login.php'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Klinik Sehat Mandiri</title>
    <link rel="stylesheet" href="../bootstrap/bootstrap.css">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center vh-100">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow border-0 rounded-4">
                    <div class="card-body p-4">
                        <h2 class="text-center fw-bold mb-1" style="color:#20c997;">Klinik Sehat Mandiri</h2>
                        <p class="text-center text-muted mb-4">Sistem Informasi Terintegrasi</p>
                        <form method="POST" action="login.php">
                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" name="username" class="form-control" placeholder="Masukkan username"
                                    required autofocus>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control"
                                    placeholder="Masukkan password" required>
                            </div>
                            <button type="submit" name="login" class="btn btn-success w-100">Login</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/sweetalert2.all.min.js"></script>
    <script src="../js/js.js"></script>
    <?php
    if (isset($notif)) {
        $control->alert($notif[0], $notif[1], $notif[2], $notif[3]);
    }
    ?>
</body>

</html>
