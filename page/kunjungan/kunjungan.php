<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
include_once '../class/control.php';
$control = new Control();
if (!$control->aksesHalaman(['Administrasi', 'Dokter', 'Perawat'])) {
    return;
}
require_once '../class/kunjungan.php';
require_once '../class/page.php';

// Membuat object Kunjungan
$kunjungan = new Kunjungan();
$pageView = new Page();

$sebagaiDokter = $control->isAllowed(['Dokter']);
$sebagaiAdministrasi = $control->isAllowed(['Administrasi']);

// Perawat hanya melihat antrean, jadi kolom Aksi disembunyikan
$adaAksi = $sebagaiDokter || $sebagaiAdministrasi;

// Dokter hanya melihat antrean miliknya
$id_dokter = $sebagaiDokter ? $_SESSION['id_pengguna'] : "";

// Tanggal antrean (default hari ini)
$tanggal = $control->get('tanggal');
$cekTanggal = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$cekTanggal || $cekTanggal->format('Y-m-d') !== $tanggal) {
    $tanggal = date('Y-m-d');
}

// Keyword pencarian
$keyword = $control->get('keyword');

$urlDaftar = 'dashboard.php?page=kunjungan&tanggal=' . urlencode($tanggal);

// Proses Mulai Periksa (Dokter): Menunggu -> Sedang Diperiksa
if (isset($_GET['mulai_periksa']) && $sebagaiDokter) {
    $id_kunjungan = $control->get('id_kunjungan');

    if ($kunjungan->ubahStatus($id_kunjungan, 'Sedang Diperiksa', $_SESSION['id_pengguna'])) {
        // Langsung ke form rekam medis
        $control->pindah('dashboard.php?page=add_rekam_medis&id_kunjungan=' . urlencode($id_kunjungan));
    } else {
        $control->alert('error', 'Gagal', $kunjungan->getError(), $urlDaftar);
    }
}

// Proses Batalkan Antrean (Administrasi atau Dokter)
if (isset($_GET['batal']) && ($sebagaiDokter || $sebagaiAdministrasi)) {
    $id_kunjungan = $control->get('id_kunjungan');

    // Administrasi hanya boleh membatalkan antrean yang masih menunggu
    $dataKunjungan = $kunjungan->getKunjunganById($id_kunjungan);
    if ($sebagaiAdministrasi && $dataKunjungan && $dataKunjungan['status'] !== 'Menunggu') {
        $control->alert('error', 'Gagal', 'Antrean yang sudah diperiksa tidak dapat dibatalkan oleh Petugas Administrasi', $urlDaftar);
    } elseif ($kunjungan->ubahStatus($id_kunjungan, 'Batal', $id_dokter)) {
        $control->alert('success', 'Berhasil', 'Antrean berhasil dibatalkan', $urlDaftar);
    } else {
        $control->alert('error', 'Gagal', $kunjungan->getError(), $urlDaftar);
    }
}

// Mengambil data antrean (dengan atau tanpa pencarian)
if ($keyword != "") {
    $data = $kunjungan->searchAntrean($tanggal, $keyword, $id_dokter);
} else {
    $data = $kunjungan->getAntrean($tanggal, $id_dokter);
}
?>

<div class="container-fluid p-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-0">Antrean Pasien</h3>
            <small class="text-muted">
                <?= $sebagaiDokter ? 'Antrean pasien yang menjadi tanggung jawab Anda' : 'Daftar kunjungan dan status antrean' ?>
            </small>
        </div>

        <div class="d-flex align-items-center">
            <?php if ($sebagaiAdministrasi) { ?>
                <!-- Tombol Daftarkan Kunjungan -->
                <a href="?page=add_kunjungan" class="btn btn-success me-3">
                    <i class="bi bi-plus-circle"></i>
                    Daftarkan Kunjungan
                </a>
            <?php } ?>

            <!-- Form Tanggal + Search -->
            <form method="GET" class="d-flex align-items-center gap-2">

                <input type="hidden" name="page" value="kunjungan">

                <input type="date" name="tanggal" class="form-control" style="width:170px;"
                    value="<?= htmlspecialchars($tanggal) ?>" onchange="this.form.submit()">

                <div class="position-relative">
                    <input type="text" name="keyword" data-autosubmit class="form-control ps-5 pe-5"
                        placeholder="Cari pasien..." autocomplete="off"
                        value="<?= htmlspecialchars($keyword); ?>" style="width:220px;border-radius:20px;">

                    <i class="bi bi-search position-absolute"
                        style="left:18px;top:50%;transform:translateY(-50%);color:#6c757d;"></i>

                    <?php if ($keyword != "") { ?>
                        <a href="?page=kunjungan&tanggal=<?= urlencode($tanggal) ?>"
                            class="position-absolute text-decoration-none"
                            style="right:15px;top:50%;transform:translateY(-50%);color:#999;font-size:18px;">
                            &times;
                        </a>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body">

            <!-- Tabel Antrean -->
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="90">Antrean</th>
                        <th>Waktu</th>
                        <th>Pasien</th>
                        <th>Dokter</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <?php if ($adaAksi) { ?>
                            <th width="220" class="text-center">Aksi</th>
                        <?php } ?>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($data) > 0) { ?>
                        <?php foreach ($data as $row) { ?>
                            <tr>
                                <td><b><?= htmlspecialchars($row['nomor_antrean']); ?></b></td>
                                <td><?= date('H:i', strtotime($row['tanggal_kunjungan'])); ?></td>
                                <td>
                                    <?= htmlspecialchars($row['nama_pasien']); ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($row['nomor_rekam_medis']); ?></small>
                                </td>
                                <td><?= htmlspecialchars($row['nama_dokter']); ?></td>
                                <td><?= htmlspecialchars($row['jenis_kunjungan']); ?></td>
                                <td>
                                    <?= $pageView->badge($row['status']); ?>
                                    <?php if (!empty($row['id_pembayaran'])) { ?>
                                        <?= $pageView->badge('Lunas'); ?>
                                    <?php } ?>
                                </td>
                                <?php if ($adaAksi) { ?>
                                <td class="text-center">

                                    <?php if ($sebagaiDokter) { ?>

                                        <?php if ($row['status'] === 'Menunggu') { ?>
                                            <!-- Mulai periksa -->
                                            <a href="?page=kunjungan&tanggal=<?= urlencode($tanggal) ?>&mulai_periksa&id_kunjungan=<?= urlencode($row['id_kunjungan']) ?>"
                                                class="btn btn-success btn-sm">
                                                <i class="bi bi-stethoscope"></i> Periksa
                                            </a>
                                        <?php } elseif ($row['status'] === 'Sedang Diperiksa') { ?>
                                            <a href="?page=add_rekam_medis&id_kunjungan=<?= urlencode($row['id_kunjungan']) ?>"
                                                class="btn btn-primary btn-sm">
                                                <i class="bi bi-journal-plus"></i> Lanjut Periksa
                                            </a>
                                        <?php } elseif (!empty($row['id_rekam_medis'])) { ?>
                                            <a href="?page=detail_rekam_medis&id_rekam_medis=<?= urlencode($row['id_rekam_medis']) ?>"
                                                class="btn btn-info btn-sm text-white">
                                                <i class="bi bi-journal-medical"></i> Rekam Medis
                                            </a>
                                        <?php } ?>

                                    <?php } ?>

                                    <?php
                                    // Tombol batal: Administrasi (saat Menunggu), Dokter (Menunggu / Sedang Diperiksa)
                                    $bisaBatal = in_array($row['status'], ['Menunggu', 'Sedang Diperiksa']) && empty($row['id_rekam_medis'])
                                        && (($sebagaiAdministrasi && $row['status'] === 'Menunggu') || $sebagaiDokter);
                                    if ($bisaBatal) {
                                    ?>
                                        <!-- Konfirmasi sebelum membatalkan antrean -->
                                        <a onclick="showConfirm(
                                            'warning',
                                            'Peringatan!',
                                            'Apakah kamu yakin ingin membatalkan antrean ini?',
                                            '?page=kunjungan&tanggal=<?= urlencode($tanggal) ?>&batal&id_kunjungan=<?= urlencode($row['id_kunjungan']) ?>'
                                        )" class="btn btn-outline-danger btn-sm" title="Batalkan antrean">
                                            <i class="bi bi-x-circle"></i> Batal
                                        </a>
                                    <?php } ?>

                                    <?php if ($sebagaiAdministrasi && !$bisaBatal) { ?>
                                        <a href="?page=detail_pasien&id_pasien=<?= urlencode($row['id_pasien']) ?>"
                                            class="btn btn-outline-secondary btn-sm" title="Detail pasien">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php } ?>
                                </td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="<?= $adaAksi ? 7 : 6 ?>" class="text-center text-muted">
                                Tidak ada antrean pada tanggal <?= $pageView->tanggal($tanggal) ?>.
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
