<?php
session_start();
require_once '../class/pengguna.php';
require_once '../class/control.php';

$control = new Control();
$pengguna = new Pengguna();
$pengguna->logout();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/style.css">
    <title>Logout</title>
</head>

<body>
    <script src="../js/sweetalert2.all.min.js"></script>
    <script src="../js/js.js"></script>
    <?php $control->alert('success', 'Berhasil', 'Berhasil Logout', 'login.php'); ?>
</body>

</html>
