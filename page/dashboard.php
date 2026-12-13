<?php
session_start();
define('AKSES_DASHBOARD', true);
require_once '../class/page.php';
require_once '../class/control.php';
$control = new Control();
$control->cekLogin();

// Halaman yang diminta (default: home)
$page = "home";
if (isset($_GET['page']) && is_string($_GET['page'])) {
    $page = $_GET['page'];
}
$pageView = new Page();

// Daftar menu sidebar: [halaman, judul, ikon, role yang boleh melihat, halaman terkait]
$semuaRole = ['Administrasi', 'Dokter', 'Perawat', 'Farmasi', 'Kasir', 'Kepala Klinik'];
$menu = [
    ['home',        'Dashboard',   'bi-house',            $semuaRole,                          ['home']],
    ['pengguna',    'Pengguna',    'bi-person-gear',      ['Administrasi'],                   ['pengguna', 'add_pengguna', 'edit_pengguna']],
    ['pasien',      'Pasien',      'bi-people',           ['Administrasi'], ['pasien', 'add_pasien', 'edit_pasien', 'detail_pasien']],
    ['kunjungan',   'Antrean',     'bi-list-ol',          ['Administrasi', 'Dokter', 'Perawat'], ['kunjungan', 'add_kunjungan']],
    ['rekam_medis', 'Rekam Medis', 'bi-journal-medical',  ['Dokter'],                          ['rekam_medis', 'add_rekam_medis', 'edit_rekam_medis', 'detail_rekam_medis', 'add_resep']],
    ['resep',       'Resep Obat',  'bi-clipboard2-pulse', ['Farmasi'],                         ['resep']],
    ['obat',        'Data Obat',   'bi-capsule-pill',     ['Farmasi'],                         ['obat', 'add_obat', 'edit_obat']],
    ['pembayaran',  'Pembayaran',  'bi-cash-coin',        ['Kasir'],                           ['pembayaran', 'add_pembayaran', 'detail_pembayaran']],
    ['laporan',     'Laporan',     'bi-graph-up',         ['Kepala Klinik'],                   ['laporan']],
    ['profil',      'Profil',      'bi-person-circle',    $semuaRole,                          ['profil', 'edit_profil']],
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/bootstrap.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <title>Klinik Sehat Mandiri</title>
</head>

<body>

    <div class="sidebar">
        <div class="logo">
            <div class="logo-text">
                <h4>KLINIK SEHAT MANDIRI</h4>
            </div>

            <!-- Pengguna yang sedang login -->
            <div class="user-box">
                <div class="nama"><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username']) ?></div>
                <span class="badge bg-success"><?= htmlspecialchars($_SESSION['role']) ?></span>
            </div>
        </div>

        <ul class="nav flex-column mt-4">

            <?php foreach ($menu as $m) { ?>
                <?php if ($control->isAllowed($m[3])) { ?>
                    <li class="nav-item">
                        <a href="?page=<?= $m[0] ?>" class="nav-link <?= $pageView->activePage($m[4]) ?>">
                            <i class="bi <?= $m[2] ?>"></i>
                            <?= $m[1] ?>
                        </a>
                    </li>
                <?php } ?>
            <?php } ?>

        </ul>

        <div class="logout">
            <a href="../page/logout.php" class="nav-link">
                <i class="bi bi-box-arrow-left"></i>
                Logout
            </a>
        </div>
    </div>

    <div class="main-content">
        <?php $pageView->loadPage($page); ?>
    </div>

    <script src="../js/sweetalert2.all.min.js"></script>
    <script src="../js/js.js"></script>
</body>

</html>
