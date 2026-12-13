<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
include_once '../class/control.php';
$control = new Control();
if (!$control->aksesHalaman(['Farmasi'])) {
    return;
}
require_once '../class/resep.php';
require_once '../class/obat.php';
require_once '../class/page.php';

// Membuat object Resep
$resep = new Resep();
$obat = new Obat();
$pageView = new Page();

// Filter daftar resep: aktif (belum selesai), selesai, atau semua
$filter = $control->get('filter');
if (!in_array($filter, ['aktif', 'selesai', 'semua'])) {
    $filter = 'aktif';
}
$keyword = $control->get('keyword');

$urlDaftar = 'dashboard.php?page=resep&filter=' . urlencode($filter);

// Proses Resep (Menunggu -> Diproses)
if (isset($_GET['proses'])) {
    $id_resep = $control->get('id_resep');

    if ($resep->prosesResep($id_resep, $_SESSION['id_pengguna'])) {
        $control->alert('success', 'Berhasil', 'Resep sedang diproses. Siapkan obat lalu konfirmasi penyerahan.', $urlDaftar);
    } else {
        $control->alert('error', 'Gagal', $resep->getError(), $urlDaftar);
    }
}

// Serahkan Obat (Diproses -> Diserahkan, stok berkurang)
if (isset($_GET['serahkan'])) {
    $id_resep = $control->get('id_resep');
    $detailSebelum = $resep->getDetailByResep($id_resep);

    if ($resep->serahkanResep($id_resep, $_SESSION['id_pengguna'])) {
        // Cek stok minimum untuk obat yang baru diserahkan
        $peringatan = [];
        foreach ($detailSebelum as $d) {
            $obatSekarang = $obat->getObatById($d['id_obat']);
            if ($obatSekarang && $obatSekarang['stok_obat'] <= Obat::STOK_MINIMUM) {
                $peringatan[] = $obatSekarang['nama_obat'] . ' (sisa ' . $obatSekarang['stok_obat'] . ')';
            }
        }

        $pesan = 'Obat berhasil diserahkan dan stok diperbarui.';
        if (count($peringatan) > 0) {
            $pesan .= ' PERINGATAN stok menipis: ' . implode(', ', $peringatan);
        }
        $control->alert(count($peringatan) > 0 ? 'warning' : 'success', 'Berhasil', $pesan, $urlDaftar);
    } else {
        $control->alert('error', 'Gagal', $resep->getError(), $urlDaftar);
    }
}

$data = $resep->getDaftarResep($filter, $keyword);
$stokMenipis = $obat->getStokMenipis();
?>

<div class="container-fluid p-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-0">Resep Obat</h3>
            <small class="text-muted">Proses resep dari dokter dan serahkan obat kepada pasien</small>
        </div>

        <div class="d-flex align-items-center gap-2">

            <!-- Filter status -->
            <div class="btn-group me-2">
                <a href="?page=resep&filter=aktif" class="btn btn-outline-success <?= $filter === 'aktif' ? 'active' : '' ?>">Perlu Diproses</a>
                <a href="?page=resep&filter=selesai" class="btn btn-outline-success <?= $filter === 'selesai' ? 'active' : '' ?>">Selesai</a>
                <a href="?page=resep&filter=semua" class="btn btn-outline-success <?= $filter === 'semua' ? 'active' : '' ?>">Semua</a>
            </div>

            <!-- Form Search -->
            <form method="GET" class="position-relative">

                <input type="hidden" name="page" value="resep">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">

                <input type="text" name="keyword" data-autosubmit class="form-control ps-5 pe-5"
                    placeholder="Cari pasien / No. RM..." autocomplete="off"
                    value="<?= htmlspecialchars($keyword); ?>" style="width:240px;border-radius:20px;">

                <i class="bi bi-search position-absolute"
                    style="left:18px;top:50%;transform:translateY(-50%);color:#6c757d;"></i>

                <?php if ($keyword != "") { ?>
                    <a href="?page=resep&filter=<?= urlencode($filter) ?>" class="position-absolute text-decoration-none"
                        style="right:15px;top:50%;transform:translateY(-50%);color:#999;font-size:18px;">
                        &times;
                    </a>
                <?php } ?>
            </form>
        </div>
    </div>

    <?php if (count($stokMenipis) > 0) { ?>
        <div class="alert alert-warning">
            <b><i class="bi bi-exclamation-triangle-fill"></i> Stok menipis:</b>
            <?php
            $teks = [];
            foreach ($stokMenipis as $s) {
                $teks[] = htmlspecialchars($s['nama_obat']) . ' (' . $s['stok_obat'] . ')';
            }
            echo implode(', ', $teks);
            ?>
            &middot; <a href="?page=obat">Kelola stok</a>
        </div>
    <?php } ?>

    <?php if (count($data) > 0) { ?>
        <?php foreach ($data as $row) { ?>
            <div class="card shadow-sm border-0 rounded-4 mb-3">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h6 class="fw-bold mb-1">
                                <?= htmlspecialchars($row['id_resep']) ?> &middot; <?= htmlspecialchars($row['nama_pasien']) ?>
                                <?= $pageView->badge($row['status']) ?>
                            </h6>
                            <small class="text-muted">
                                No. RM <?= htmlspecialchars($row['nomor_rekam_medis']) ?> &middot;
                                Dokter: <?= htmlspecialchars($row['nama_dokter']) ?> &middot;
                                <?= $pageView->tanggalWaktu($row['tanggal_resep']) ?>
                            </small>
                        </div>

                        <div>
                            <?php if ($row['status'] === 'Menunggu') { ?>
                                <a href="?page=resep&filter=<?= urlencode($filter) ?>&proses&id_resep=<?= urlencode($row['id_resep']) ?>"
                                    class="btn btn-primary btn-sm">
                                    <i class="bi bi-play-circle"></i> Proses Resep
                                </a>
                            <?php } elseif ($row['status'] === 'Diproses') { ?>
                                <a onclick="showConfirm(
                                    'question',
                                    'Serahkan Obat?',
                                    'Stok obat akan dikurangi dan obat dicatat sudah diserahkan kepada pasien.',
                                    '?page=resep&filter=<?= urlencode($filter) ?>&serahkan&id_resep=<?= urlencode($row['id_resep']) ?>'
                                )" class="btn btn-success btn-sm">
                                    <i class="bi bi-box-arrow-right"></i> Serahkan Obat
                                </a>
                            <?php } else { ?>
                                <span class="text-success"><i class="bi bi-check-circle-fill"></i> Selesai</span>
                            <?php } ?>
                        </div>
                    </div>

                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Obat</th>
                                <th width="150">Jumlah</th>
                                <th width="150">Stok Saat Ini</th>
                                <th width="140">Status</th>
                                <th>Diserahkan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($row['detail'] as $d) { ?>
                                <?php $kurang = $d['status_resep'] !== 'Diserahkan' && $d['stok_obat'] < $d['jumlah_diresepkan']; ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['nama_obat']) ?></td>
                                    <td><?= $d['jumlah_diresepkan'] ?> <?= htmlspecialchars($d['satuan_obat']) ?></td>
                                    <td>
                                        <?= $d['stok_obat'] ?>
                                        <?php if ($kurang) { ?>
                                            <span class="badge bg-danger">Tidak cukup</span>
                                        <?php } ?>
                                    </td>
                                    <td><?= $pageView->badge($d['status_resep']) ?></td>
                                    <td>
                                        <?php if ($d['status_resep'] === 'Diserahkan') { ?>
                                            <?= $pageView->tanggalWaktu($d['tanggal_penyerahan']) ?>
                                            <small class="text-muted">oleh <?= htmlspecialchars($d['nama_petugas']) ?></small>
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php } ?>
    <?php } else { ?>
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body text-center text-muted">
                Tidak ada resep untuk filter ini.
            </div>
        </div>
    <?php } ?>
</div>
