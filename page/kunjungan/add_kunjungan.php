<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
include_once '../class/control.php';
$control = new Control();
if (!$control->aksesHalaman(['Administrasi'])) {
    return;
}
require_once '../class/kunjungan.php';
require_once '../class/pasien.php';
require_once '../class/pengguna.php';
require_once '../class/page.php';

$kunjungan = new Kunjungan();
$pasien = new Pasien();
$pengguna = new Pengguna();
$pageView = new Page();

// Dokter untuk dropdown tujuan
$dataDokter = $pengguna->getDokter();

// Pasien yang dipilih (langkah 2)
$id_pasien = $control->get('id_pasien');
if ($id_pasien === '') {
    $id_pasien = $control->post('id_pasien');
}
$dataPasien = $id_pasien !== '' ? $pasien->getPasienById($id_pasien) : null;

// Pencarian pasien (langkah 1)
$keyword = $control->get('keyword');
$hasilCari = [];
if ($keyword != "") {
    $hasilCari = $pasien->searchPasien($keyword);
}

$id_dokter = "";
$jenis_kunjungan = "";
$pesan_error = "";

// Proses Pendaftaran Kunjungan
if (isset($_POST['add_kunjungan']) && $dataPasien) {
    $id_dokter = $control->post('id_dokter');
    $jenis_kunjungan = $control->post('jenis_kunjungan');

    $eksekusi = $kunjungan->createKunjungan($id_pasien, $id_dokter, $jenis_kunjungan);

    if ($eksekusi) {
        $control->alert(
            'success',
            'Berhasil',
            'Kunjungan terdaftar. Nomor antrean: ' . $kunjungan->getNomorAntrean(),
            'dashboard.php?page=kunjungan'
        );
    } else {
        $pesan_error = $kunjungan->getError();
    }
}
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h4 class="mb-0">Daftarkan Kunjungan</h4>
        </div>

        <div class="card-body">

            <!-- Langkah 1: cari pasien yang sudah terdaftar -->
            <h6 class="fw-bold">1. Cari Pasien</h6>
            <form method="GET" class="d-flex gap-2 mb-3">
                <input type="hidden" name="page" value="add_kunjungan">
                <input type="text" name="keyword" class="form-control" style="max-width:420px;"
                    placeholder="Ketik No. Rekam Medis, NIK, atau nama pasien" value="<?= htmlspecialchars($keyword) ?>"
                    autocomplete="off" autofocus>
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
                <a href="?page=add_pasien" class="btn btn-outline-success">
                    <i class="bi bi-person-plus"></i> Pasien Baru
                </a>
            </form>

            <?php if ($keyword != "") { ?>
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No. Rekam Medis</th>
                            <th>NIK</th>
                            <th>Nama Pasien</th>
                            <th>Tanggal Lahir</th>
                            <th width="100" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($hasilCari) > 0) { ?>
                            <?php foreach ($hasilCari as $row) { ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($row['nomor_rekam_medis']) ?></b></td>
                                    <td><?= htmlspecialchars($row['nik']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_pasien']) ?></td>
                                    <td><?= $pageView->tanggal($row['tanggal_lahir']) ?></td>
                                    <td class="text-center">
                                        <a href="?page=add_kunjungan&id_pasien=<?= urlencode($row['id_pasien']) ?>"
                                            class="btn btn-success btn-sm">Pilih</a>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    Pasien tidak ditemukan. Daftarkan sebagai pasien baru.
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } ?>

            <?php if ($dataPasien) { ?>

                <hr>

                <!-- Langkah 2: isi data kunjungan -->
                <h6 class="fw-bold">2. Data Kunjungan</h6>

                <div class="alert alert-light border">
                    <b><?= htmlspecialchars($dataPasien['nama_pasien']) ?></b>
                    &middot; No. RM <b><?= htmlspecialchars($dataPasien['nomor_rekam_medis']) ?></b>
                    &middot; <?= $pageView->tanggal($dataPasien['tanggal_lahir']) ?>
                    &middot; <?= htmlspecialchars($dataPasien['jenis_kelamin']) ?>
                </div>

                <?php if ($pesan_error != "") { ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
                <?php } ?>

                <form action="dashboard.php?page=add_kunjungan&id_pasien=<?= urlencode($id_pasien) ?>" method="POST">

                    <input type="hidden" name="id_pasien" value="<?= htmlspecialchars($id_pasien) ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Dokter Tujuan</label>
                            <select name="id_dokter" class="form-select" required>
                                <option value="">-- Pilih Dokter --</option>
                                <?php foreach ($dataDokter as $d) { ?>
                                    <option value="<?= htmlspecialchars($d['id_pengguna']) ?>"
                                        <?= $id_dokter === $d['id_pengguna'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($d['nama_pengguna']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jenis Kunjungan</label>
                            <select name="jenis_kunjungan" class="form-select" required>
                                <option value="">-- Pilih Jenis Kunjungan --</option>
                                <?php foreach (Kunjungan::JENIS as $jenis) { ?>
                                    <option value="<?= $jenis ?>" <?= $jenis_kunjungan === $jenis ? 'selected' : '' ?>>
                                        <?= $jenis ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="?page=kunjungan" class="btn btn-secondary">Kembali</a>

                        <button type="submit" name="add_kunjungan" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Daftarkan
                        </button>
                    </div>
                </form>

            <?php } else { ?>

                <div class="d-flex justify-content-end">
                    <a href="?page=kunjungan" class="btn btn-secondary">Kembali</a>
                </div>

            <?php } ?>

        </div>
    </div>
</div>
