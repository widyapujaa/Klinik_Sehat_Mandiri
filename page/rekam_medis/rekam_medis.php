<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
include_once '../class/control.php';
$control = new Control();
if (!$control->aksesHalaman(['Dokter'])) {
    return;
}
require_once '../class/rekam_medis.php';
require_once '../class/page.php';

// Membuat object RekamMedis
$rekamMedis = new RekamMedis();
$pageView = new Page();

// Dokter melihat rekam medis yang dicatatnya sendiri
$id_dokter = $_SESSION['id_pengguna'];

// Keyword pencarian
$keyword = $control->get('keyword');

if ($keyword != "") {
    $data = $rekamMedis->searchRekamMedis($keyword, $id_dokter);
} else {
    $data = $rekamMedis->getAllRekamMedis($id_dokter);
}

// Nomor urut tabel
$no = 1;
?>

<div class="container-fluid p-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-0">Rekam Medis</h3>
            <small class="text-muted">Rekam medis pasien yang Anda periksa</small>
        </div>

        <div class="d-flex align-items-center">
            <a href="?page=kunjungan" class="btn btn-success me-3">
                <i class="bi bi-stethoscope"></i>
                Buka Antrean
            </a>

            <!-- Form Search -->
            <form method="GET" class="position-relative">

                <input type="hidden" name="page" value="rekam_medis">

                <input type="text" name="keyword" data-autosubmit class="form-control ps-5 pe-5"
                    placeholder="Cari pasien / diagnosis..." autocomplete="off"
                    value="<?= htmlspecialchars($keyword); ?>" style="width:260px;border-radius:20px;">

                <i class="bi bi-search position-absolute"
                    style="left:18px;top:50%;transform:translateY(-50%);color:#6c757d;"></i>

                <?php if ($keyword != "") { ?>
                    <a href="?page=rekam_medis" class="position-absolute text-decoration-none"
                        style="right:15px;top:50%;transform:translateY(-50%);color:#999;font-size:18px;">
                        &times;
                    </a>
                <?php } ?>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body">

            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="60">No</th>
                        <th>Tanggal Pemeriksaan</th>
                        <th>Pasien</th>
                        <th>Diagnosis</th>
                        <th>Pembayaran</th>
                        <th width="130" class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($data) > 0) { ?>
                        <?php foreach ($data as $row) { ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= $pageView->tanggalWaktu($row['tanggal_pemeriksaan']); ?></td>
                                <td>
                                    <?= htmlspecialchars($row['nama_pasien']); ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($row['nomor_rekam_medis']); ?></small>
                                </td>
                                <td><?= htmlspecialchars($row['diagnosis']); ?></td>
                                <td>
                                    <?= !empty($row['id_pembayaran']) ? $pageView->badge('Lunas') : $pageView->badge('Belum Dibayar'); ?>
                                </td>
                                <td class="text-center">
                                    <a href="?page=detail_rekam_medis&id_rekam_medis=<?= urlencode($row['id_rekam_medis']); ?>"
                                        class="btn btn-info btn-sm text-white" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <?php if (empty($row['id_pembayaran'])) { ?>
                                        <a href="?page=edit_rekam_medis&id_rekam_medis=<?= urlencode($row['id_rekam_medis']); ?>"
                                            class="btn btn-warning btn-sm" title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Belum ada rekam medis.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
