<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
require_once '../class/dashboard.php';
require_once '../class/control.php';
require_once '../class/obat.php';

// Membuat object Control, Dashboard, dan Page
$control = new Control();
$dashboard = new Dashboard();
$pageView = new Page();

$role = $_SESSION['role'];
$id_login = $_SESSION['id_pengguna'];

// Membuat kartu statistik dashboard
function kartu($ikon, $kelasIkon, $judul, $nilai, $kelasNilai, $link = "")
{
    $isi = '
        <div class="card-body d-flex align-items-center">
            <div class="dashboard-icon ' . $kelasIkon . '">
                <i class="bi ' . $ikon . '"></i>
            </div>
            <div class="ms-3">
                <div class="card-title-dashboard">' . $judul . '</div>
                <h2 class="card-value-dashboard ' . $kelasNilai . '">' . $nilai . '</h2>
            </div>
        </div>';
    if ($link !== "") {
        $isi = '<a href="' . $link . '">' . $isi . '</a>';
    }
    return '<div class="col-xl-4 col-md-6"><div class="card dashboard-card h-100 border-0">' . $isi . '</div></div>';
}

// Tabel antrean ringkas
function tabelAntrean($data, $pageView, $tampilDokter = true)
{
    ?>
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th width="80">Antrean</th>
                <th>Pasien</th>
                <?php if ($tampilDokter) { ?><th>Dokter</th><?php } ?>
                <th>Jenis</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($data) > 0) { ?>
                <?php foreach ($data as $row) { ?>
                    <tr>
                        <td><b><?= htmlspecialchars($row['nomor_antrean']) ?></b></td>
                        <td>
                            <?= htmlspecialchars($row['nama_pasien']) ?>
                            <br><small class="text-muted"><?= htmlspecialchars($row['nomor_rekam_medis']) ?></small>
                        </td>
                        <?php if ($tampilDokter) { ?><td><?= htmlspecialchars($row['nama_dokter']) ?></td><?php } ?>
                        <td><?= htmlspecialchars($row['jenis_kunjungan']) ?></td>
                        <td><?= $pageView->badge($row['status']) ?></td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="5" class="text-center text-muted">Belum ada antrean hari ini.</td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
    <?php
}
?>

<div class="container-fluid p-4">

    <!-- Header Dashboard -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Dashboard</h3>

            <!-- Menampilkan nama dan role pengguna yang sedang login -->
            <small class="text-muted">
                Selamat datang,
                <b><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username']) ?></b>
                <span class="badge bg-success"><?= htmlspecialchars($role) ?></span>
            </small>
        </div>

        <div class="text-end">
            <h6 class="mb-0"><?= date("d F Y"); ?></h6>
            <small class="text-muted"><?= date("H:i"); ?></small>
        </div>
    </div>

    <?php if ($role === 'Administrasi') { ?>

        <!-- DASHBOARD ADMINISTRASI -->
        <div class="row g-4 mb-4">
            <?= kartu('bi-people', 'bg-pasien', 'Total Pasien', $dashboard->totalPasien(), 'text-primary', '?page=pasien') ?>
            <?= kartu('bi-list-ol', 'bg-antrean', 'Kunjungan Hari Ini', $dashboard->kunjunganHariIni(), 'text-warning', '?page=kunjungan') ?>
            <?= kartu('bi-hourglass-split', 'bg-periksa', 'Pasien Menunggu', $dashboard->kunjunganHariIni('', 'Menunggu'), 'text-info', '?page=kunjungan') ?>
        </div>

        <div class="card dashboard-table mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-ol"></i> Antrean hari ini</span>
                <span>
                    <a href="?page=add_pasien" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-person-plus"></i> Pasien Baru
                    </a>
                    <a href="?page=add_kunjungan" class="btn btn-success btn-sm">
                        <i class="bi bi-plus-circle"></i> Daftarkan Kunjungan
                    </a>
                </span>
            </div>
            <div class="card-body">
                <?php tabelAntrean($dashboard->antreanHariIni(), $pageView); ?>
            </div>
        </div>

    <?php } elseif ($role === 'Dokter') { ?>

        <!-- DASHBOARD DOKTER -->
        <div class="row g-4 mb-4">
            <?= kartu('bi-hourglass-split', 'bg-antrean', 'Pasien Menunggu', $dashboard->kunjunganHariIni($id_login, 'Menunggu'), 'text-warning', '?page=kunjungan') ?>
            <?= kartu('bi-heart-pulse', 'bg-periksa', 'Sedang Diperiksa', $dashboard->kunjunganHariIni($id_login, 'Sedang Diperiksa'), 'text-info', '?page=kunjungan') ?>
            <?= kartu('bi-check-circle', 'bg-selesai', 'Selesai Hari Ini', $dashboard->kunjunganHariIni($id_login, 'Selesai'), 'text-success', '?page=rekam_medis') ?>
        </div>

        <div class="card dashboard-table mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-ol"></i> Antrean pasien saya hari ini</span>
                <a href="?page=kunjungan" class="btn btn-success btn-sm">
                    <i class="bi bi-stethoscope"></i> Buka Antrean
                </a>
            </div>
            <div class="card-body">
                <?php tabelAntrean($dashboard->antreanHariIni($id_login), $pageView, false); ?>
            </div>
        </div>

    <?php } elseif ($role === 'Perawat') { ?>

        <!-- DASHBOARD PERAWAT -->
        <div class="row g-4 mb-4">
            <?= kartu('bi-list-ol', 'bg-antrean', 'Kunjungan Hari Ini', $dashboard->kunjunganHariIni(), 'text-warning', '?page=kunjungan') ?>
            <?= kartu('bi-hourglass-split', 'bg-periksa', 'Pasien Menunggu', $dashboard->kunjunganHariIni('', 'Menunggu'), 'text-info', '?page=kunjungan') ?>
            <?= kartu('bi-heart-pulse', 'bg-selesai', 'Sedang Diperiksa', $dashboard->kunjunganHariIni('', 'Sedang Diperiksa'), 'text-success', '?page=kunjungan') ?>
        </div>

        <div class="card dashboard-table mb-4">
            <div class="card-header"><i class="bi bi-list-ol"></i> Antrean hari ini</div>
            <div class="card-body">
                <?php tabelAntrean($dashboard->antreanHariIni(), $pageView); ?>
            </div>
        </div>

    <?php } elseif ($role === 'Farmasi') { ?>

        <!-- DASHBOARD FARMASI -->
        <div class="row g-4 mb-4">
            <?= kartu('bi-clipboard2-pulse', 'bg-antrean', 'Resep Menunggu', $dashboard->resepDenganStatus('Menunggu'), 'text-warning', '?page=resep') ?>
            <?= kartu('bi-gear', 'bg-periksa', 'Resep Diproses', $dashboard->resepDenganStatus('Diproses'), 'text-info', '?page=resep') ?>
            <?= kartu('bi-capsule-pill', 'bg-obat', 'Total Obat', $dashboard->totalObat(), 'text-success', '?page=obat') ?>
            <?= kartu('bi-exclamation-triangle-fill', 'bg-warning-card', 'Stok Menipis', $dashboard->totalStokMenipis(), 'text-danger') ?>
        </div>

        <?php $dataStok = $dashboard->getStokMenipis(); ?>
        <div class="card dashboard-table mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-exclamation-triangle-fill text-danger"></i>
                    Obat dengan stok di bawah batas minimum (<?= Obat::STOK_MINIMUM ?>)
                </span>
                <a href="?page=add_obat" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle"></i> Tambah Obat
                </a>
            </div>
            <div class="card-body">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Obat</th>
                            <th>Jenis</th>
                            <th>Satuan</th>
                            <th width="90">Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($dataStok) > 0) { ?>
                            <?php foreach ($dataStok as $row) { ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama_obat']) ?></td>
                                    <td><?= htmlspecialchars($row['jenis_obat']) ?></td>
                                    <td><?= htmlspecialchars($row['satuan_obat']) ?></td>
                                    <td><span class="badge bg-danger badge-stok"><?= $row['stok_obat'] ?></span></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">Semua stok obat masih aman.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php } elseif ($role === 'Kasir') { ?>

        <!-- DASHBOARD KASIR -->
        <div class="row g-4 mb-4">
            <?= kartu('bi-hourglass-split', 'bg-antrean', 'Menunggu Pembayaran', $dashboard->perluDibayar(), 'text-warning', '?page=pembayaran') ?>
            <?= kartu('bi-receipt', 'bg-selesai', 'Transaksi Hari Ini', $dashboard->transaksiHariIni(), 'text-success', '?page=pembayaran') ?>
            <?= kartu('bi-cash-coin', 'bg-uang', 'Pendapatan Hari Ini', $pageView->rupiah($dashboard->pendapatanHariIni()), 'text-success') ?>
        </div>

        <div class="card dashboard-table mb-4">
            <div class="card-body d-flex justify-content-between align-items-center">
                <span>Proses pembayaran pasien yang sudah selesai diperiksa dan obatnya sudah diserahkan.</span>
                <a href="?page=pembayaran" class="btn btn-success">
                    <i class="bi bi-cash-coin"></i> Buka Pembayaran
                </a>
            </div>
        </div>

    <?php } elseif ($role === 'Kepala Klinik') { ?>

        <!-- DASHBOARD KEPALA KLINIK -->
        <div class="row g-4 mb-4">
            <?= kartu('bi-list-ol', 'bg-antrean', 'Kunjungan Hari Ini', $dashboard->kunjunganHariIni(), 'text-warning', '?page=laporan') ?>
            <?= kartu('bi-calendar3', 'bg-pasien', 'Kunjungan Bulan Ini', $dashboard->kunjunganBulanIni(), 'text-primary', '?page=laporan&jenis=bulanan') ?>
            <?= kartu('bi-exclamation-triangle-fill', 'bg-warning-card', 'Obat Stok Menipis', $dashboard->totalStokMenipis(), 'text-danger', '?page=laporan') ?>
            <?= kartu('bi-cash-coin', 'bg-uang', 'Pendapatan Hari Ini', $pageView->rupiah($dashboard->pendapatanHariIni()), 'text-success', '?page=laporan') ?>
            <?= kartu('bi-cash-stack', 'bg-uang', 'Pendapatan Bulan Ini', $pageView->rupiah($dashboard->pendapatanBulanIni()), 'text-success', '?page=laporan&jenis=bulanan') ?>
        </div>

        <div class="card dashboard-table mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-ol"></i> Antrean hari ini</span>
                <a href="?page=laporan" class="btn btn-success btn-sm">
                    <i class="bi bi-graph-up"></i> Lihat Laporan
                </a>
            </div>
            <div class="card-body">
                <?php tabelAntrean($dashboard->antreanHariIni(), $pageView); ?>
            </div>
        </div>

    <?php } ?>

</div>
