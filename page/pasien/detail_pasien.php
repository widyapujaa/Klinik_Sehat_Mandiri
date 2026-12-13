<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
include_once '../class/control.php';
$control = new Control();
if (!$control->aksesHalaman(['Administrasi', 'Dokter'])) {
    return;
}
require_once '../class/pasien.php';
require_once '../class/kunjungan.php';
require_once '../class/rekam_medis.php';
require_once '../class/page.php';

$pasien = new Pasien();
$kunjungan = new Kunjungan();
$pageView = new Page();

$id_pasien = $control->get('id_pasien');
$dataPasien = $pasien->getPasienById($id_pasien);

if (!$dataPasien) {
    $control->alert('error', 'Gagal', 'Data pasien tidak ditemukan', 'dashboard.php?page=' . ($control->isAllowed(['Dokter']) ? 'kunjungan' : 'pasien'));
    return;
}

// Dokter hanya boleh melihat pasien yang menjadi tanggung jawabnya (pernah ada di antreannya)
$sebagaiDokter = $control->isAllowed(['Dokter']);
if ($sebagaiDokter && !$pasien->adalahPasienDokter($id_pasien, $_SESSION['id_pengguna'])) {
    $control->alert('error', 'Akses Ditolak', 'Anda hanya dapat melihat pasien yang menjadi tanggung jawab Anda', 'dashboard.php?page=kunjungan');
    return;
}

// Tombol kembali: Dokter kembali ke antrean, petugas lain ke daftar pasien
$urlKembali = $sebagaiDokter ? '?page=kunjungan' : '?page=pasien';

// Riwayat kunjungan
$riwayatKunjungan = $kunjungan->getRiwayatByPasien($id_pasien);

// Riwayat rekam medis hanya dapat dilihat oleh Dokter
$lihatRekamMedis = $control->isAllowed(['Dokter']);
$riwayatRekamMedis = [];
if ($lihatRekamMedis) {
    $rekamMedis = new RekamMedis();
    $riwayatRekamMedis = $rekamMedis->getRiwayatByPasien($id_pasien);
}

// Umur pasien
$umur = (new DateTime($dataPasien['tanggal_lahir']))->diff(new DateTime())->y;
?>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Detail Pasien</h3>
            <small class="text-muted">Identitas dan riwayat kunjungan pasien</small>
        </div>
        <div>
            <?php if ($control->isAllowed(['Administrasi'])) { ?>
                <a href="?page=add_kunjungan&id_pasien=<?= urlencode($id_pasien) ?>" class="btn btn-success me-2">
                    <i class="bi bi-plus-circle"></i> Daftarkan Kunjungan
                </a>
            <?php } ?>
            <a href="<?= $urlKembali ?>" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="info-label">Nomor Rekam Medis</div>
                    <div class="info-value"><?= htmlspecialchars($dataPasien['nomor_rekam_medis']) ?></div>

                    <div class="info-label">NIK</div>
                    <div class="info-value"><?= htmlspecialchars($dataPasien['nik']) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="info-label">Nama Pasien</div>
                    <div class="info-value"><?= htmlspecialchars($dataPasien['nama_pasien']) ?></div>

                    <div class="info-label">Tanggal Lahir / Umur</div>
                    <div class="info-value"><?= $pageView->tanggal($dataPasien['tanggal_lahir']) ?> (<?= $umur ?> tahun)</div>
                </div>
                <div class="col-md-4">
                    <div class="info-label">Jenis Kelamin</div>
                    <div class="info-value"><?= htmlspecialchars($dataPasien['jenis_kelamin']) ?></div>

                    <div class="info-label">Nomor Telepon</div>
                    <div class="info-value"><?= htmlspecialchars($dataPasien['nomor_telepon']) ?></div>
                </div>
            </div>
            <div class="info-label">Alamat</div>
            <div class="info-value mb-0"><?= htmlspecialchars($dataPasien['alamat']) ?></div>
        </div>
    </div>

    <!-- Riwayat Kunjungan -->
    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-clock-history"></i> Riwayat Kunjungan
        </div>
        <div class="card-body">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Antrean</th>
                        <th>Dokter</th>
                        <th>Jenis Kunjungan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($riwayatKunjungan) > 0) { ?>
                        <?php foreach ($riwayatKunjungan as $row) { ?>
                            <tr>
                                <td><?= $pageView->tanggalWaktu($row['tanggal_kunjungan']) ?></td>
                                <td><?= htmlspecialchars($row['nomor_antrean']) ?></td>
                                <td><?= htmlspecialchars($row['nama_dokter']) ?></td>
                                <td><?= htmlspecialchars($row['jenis_kunjungan']) ?></td>
                                <td><?= $pageView->badge($row['status']) ?></td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Pasien belum pernah berkunjung.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($lihatRekamMedis) { ?>
        <!-- Riwayat Rekam Medis (khusus Dokter) -->
        <div class="card shadow-sm border-0 rounded-4 mb-4">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-journal-medical"></i> Riwayat Rekam Medis
            </div>
            <div class="card-body">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Dokter</th>
                            <th>Keluhan</th>
                            <th>Diagnosis</th>
                            <th width="80" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($riwayatRekamMedis) > 0) { ?>
                            <?php foreach ($riwayatRekamMedis as $row) { ?>
                                <tr>
                                    <td><?= $pageView->tanggalWaktu($row['tanggal_pemeriksaan']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_dokter']) ?></td>
                                    <td><?= htmlspecialchars($row['keluhan']) ?></td>
                                    <td><?= htmlspecialchars($row['diagnosis']) ?></td>
                                    <td class="text-center">
                                        <a href="?page=detail_rekam_medis&id_rekam_medis=<?= urlencode($row['id_rekam_medis']) ?>"
                                            class="btn btn-info btn-sm text-white" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">Belum ada rekam medis.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php } ?>

</div>
