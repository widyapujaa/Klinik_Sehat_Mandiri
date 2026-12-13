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
require_once '../class/resep.php';
require_once '../class/pasien.php';
require_once '../class/page.php';

$rekamMedis = new RekamMedis();
$resep = new Resep();
$pageView = new Page();

$id_rekam_medis = $control->get('id_rekam_medis');
$dataRM = $rekamMedis->getRekamMedisById($id_rekam_medis);

if (!$dataRM) {
    $control->alert('error', 'Gagal', 'Rekam medis tidak ditemukan', 'dashboard.php?page=rekam_medis');
    return;
}

// Rekam medis hanya dapat dilihat dokter yang menangani pasien tersebut
$pasienModel = new Pasien();
if (!$pasienModel->adalahPasienDokter($dataRM['id_pasien'], $_SESSION['id_pengguna'])) {
    $control->alert('error', 'Akses Ditolak', 'Rekam medis ini bukan milik pasien Anda', 'dashboard.php?page=rekam_medis');
    return;
}

// Hanya dokter pencatat yang boleh mengubah, dan selama belum dibayar
$milikSendiri = ($dataRM['id_dokter'] === $_SESSION['id_pengguna']);
$sudahDibayar = !empty($dataRM['id_pembayaran']);
$bolehUbah = $milikSendiri && !$sudahDibayar;

$urlDetail = 'dashboard.php?page=detail_rekam_medis&id_rekam_medis=' . urlencode($id_rekam_medis);

// Proses Hapus Resep
if (isset($_GET['hapus_resep']) && $milikSendiri) {
    $id_resep = $control->get('id_resep');

    if ($resep->hapusResep($id_resep, $_SESSION['id_pengguna'])) {
        $control->alert('success', 'Berhasil', 'Resep berhasil dihapus', $urlDetail);
    } else {
        $control->alert('error', 'Gagal', $resep->getError(), $urlDetail);
    }
}

$daftarResep = $resep->getResepByRekamMedis($id_rekam_medis);
?>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Detail Rekam Medis</h3>
            <small class="text-muted">
                Dicatat oleh <?= htmlspecialchars($dataRM['nama_dokter']) ?>
                pada <?= $pageView->tanggalWaktu($dataRM['tanggal_pemeriksaan']) ?>
            </small>
        </div>
        <div>
            <?php if ($bolehUbah) { ?>
                <a href="?page=edit_rekam_medis&id_rekam_medis=<?= urlencode($id_rekam_medis) ?>" class="btn btn-warning me-2">
                    <i class="bi bi-pencil-square"></i> Edit
                </a>
                <a href="?page=add_resep&id_rekam_medis=<?= urlencode($id_rekam_medis) ?>" class="btn btn-success me-2">
                    <i class="bi bi-plus-circle"></i> Tambah Resep
                </a>
            <?php } ?>
            <a href="?page=rekam_medis" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    <?php if ($sudahDibayar) { ?>
        <div class="alert alert-info">Kunjungan ini sudah dibayar (Lunas), sehingga rekam medis dan resep tidak dapat diubah.</div>
    <?php } elseif (!$milikSendiri) { ?>
        <div class="alert alert-info">Rekam medis ini dicatat oleh dokter lain. Anda hanya dapat melihatnya.</div>
    <?php } ?>

    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="info-label">Pasien</div>
                    <div class="info-value">
                        <a href="?page=detail_pasien&id_pasien=<?= urlencode($dataRM['id_pasien']) ?>">
                            <?= htmlspecialchars($dataRM['nama_pasien']) ?>
                        </a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-label">Nomor Rekam Medis</div>
                    <div class="info-value"><?= htmlspecialchars($dataRM['nomor_rekam_medis']) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="info-label">Kunjungan</div>
                    <div class="info-value">
                        <?= $pageView->tanggal($dataRM['tanggal_kunjungan']) ?> &middot;
                        <?= htmlspecialchars($dataRM['jenis_kunjungan']) ?> &middot;
                        <?= htmlspecialchars($dataRM['nomor_antrean']) ?>
                    </div>
                </div>
            </div>

            <hr>

            <div class="info-label">Keluhan</div>
            <div class="info-value teks-panjang"><?= htmlspecialchars($dataRM['keluhan']) ?></div>

            <div class="info-label">Hasil Pemeriksaan</div>
            <div class="info-value teks-panjang"><?= htmlspecialchars($dataRM['hasil_pemeriksaan']) ?></div>

            <div class="info-label">Diagnosis</div>
            <div class="info-value teks-panjang"><?= htmlspecialchars($dataRM['diagnosis']) ?></div>

            <div class="info-label">Tindakan</div>
            <div class="info-value teks-panjang mb-0"><?= htmlspecialchars($dataRM['tindakan']) ?></div>
        </div>
    </div>

    <!-- Resep -->
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-capsule"></i> Resep Obat
        </div>
        <div class="card-body">

            <?php if (count($daftarResep) > 0) { ?>
                <?php foreach ($daftarResep as $r) { ?>
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <b><?= htmlspecialchars($r['id_resep']) ?></b>
                                <small class="text-muted">&middot; <?= $pageView->tanggalWaktu($r['tanggal_resep']) ?></small>
                                <?= $pageView->badge($r['status']) ?>
                            </div>

                            <?php if ($bolehUbah && $r['status'] === 'Menunggu') { ?>
                                <a onclick="showConfirm(
                                    'warning',
                                    'Peringatan!',
                                    'Apakah kamu yakin ingin menghapus resep ini?',
                                    '?page=detail_rekam_medis&id_rekam_medis=<?= urlencode($id_rekam_medis) ?>&hapus_resep&id_resep=<?= urlencode($r['id_resep']) ?>'
                                )" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i> Hapus Resep
                                </a>
                            <?php } ?>
                        </div>

                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Obat</th>
                                    <th width="140">Jumlah</th>
                                    <th width="140">Status</th>
                                    <th>Diserahkan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($r['detail'] as $d) { ?>
                                    <tr>
                                        <td><?= htmlspecialchars($d['nama_obat']) ?></td>
                                        <td><?= $d['jumlah_diresepkan'] ?> <?= htmlspecialchars($d['satuan_obat']) ?></td>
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
                <?php } ?>
            <?php } else { ?>
                <p class="text-muted mb-0">Belum ada resep obat pada rekam medis ini.</p>
            <?php } ?>

        </div>
    </div>
</div>
