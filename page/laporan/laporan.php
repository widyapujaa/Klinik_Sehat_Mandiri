<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
include_once '../class/control.php';
$control = new Control();
if (!$control->aksesHalaman(['Kepala Klinik'])) {
    return;
}
require_once '../class/laporan.php';
require_once '../class/page.php';

// Membuat object Laporan
$laporan = new Laporan();
$pageView = new Page();

// Jenis laporan: harian atau bulanan
$jenis = $control->get('jenis');
if (!in_array($jenis, ['harian', 'bulanan'])) {
    $jenis = 'harian';
}

// Nilai periode (default hari ini / bulan ini)
$nilai = $control->get('nilai');
if ($nilai === '') {
    $nilai = ($jenis === 'harian') ? date('Y-m-d') : date('Y-m');
}

$data = $laporan->susun($jenis, $nilai);
$pesan_error = "";
if ($data === false) {
    $pesan_error = $laporan->getError();
    $nilai = ($jenis === 'harian') ? date('Y-m-d') : date('Y-m');
    $data = $laporan->susun($jenis, $nilai);
}

$kunjungan = $data['kunjungan'];
?>

<div class="container-fluid p-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-0">Laporan Klinik</h3>
            <small class="text-muted"><?= htmlspecialchars($data['periode']['label']) ?></small>
        </div>

        <div class="d-flex align-items-center gap-2">

            <!-- Form pilih periode -->
            <form method="GET" class="d-flex align-items-center gap-2">
                <input type="hidden" name="page" value="laporan">

                <select name="jenis" class="form-select" style="width:130px;" onchange="this.form.nilai.value='';this.form.submit()">
                    <option value="harian" <?= $jenis === 'harian' ? 'selected' : '' ?>>Harian</option>
                    <option value="bulanan" <?= $jenis === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                </select>

                <?php if ($jenis === 'harian') { ?>
                    <input type="date" name="nilai" class="form-control" style="width:170px;"
                        value="<?= htmlspecialchars($nilai) ?>" onchange="this.form.submit()">
                <?php } else { ?>
                    <input type="month" name="nilai" class="form-control" style="width:170px;"
                        value="<?= htmlspecialchars($nilai) ?>" onchange="this.form.submit()">
                <?php } ?>
            </form>

            <!-- Tombol Export PDF -->
            <a href="../export/export_laporan.php?jenis=<?= urlencode($jenis) ?>&nilai=<?= urlencode($nilai) ?>"
                target="_blank" class="btn btn-danger">
                <i class="bi bi-file-earmark-pdf"></i> Export PDF
            </a>
        </div>
    </div>

    <?php if ($pesan_error != "") { ?>
        <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
    <?php } ?>

    <!-- Ringkasan -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-body">
                    <div class="info-label">Total Kunjungan</div>
                    <h3 class="fw-bold mb-0"><?= $kunjungan['total'] ?></h3>
                    <small class="text-muted">
                        Selesai <?= $kunjungan['Selesai'] ?> &middot; Batal <?= $kunjungan['Batal'] ?>
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-body">
                    <div class="info-label">Transaksi Pembayaran</div>
                    <h3 class="fw-bold mb-0"><?= (int) $data['pendapatan']['jumlah_transaksi'] ?></h3>
                    <small class="text-muted">Pembayaran lunas</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-body">
                    <div class="info-label">Total Pendapatan</div>
                    <h3 class="fw-bold mb-0"><?= $pageView->rupiah($data['pendapatan']['total']) ?></h3>
                    <small class="text-muted">Dari seluruh pembayaran</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-body">
                    <div class="info-label">Obat Stok Menipis</div>
                    <h3 class="fw-bold mb-0 <?= count($data['stok_minimum']) > 0 ? 'text-danger' : '' ?>"><?= count($data['stok_minimum']) ?></h3>
                    <small class="text-muted">Stok &le; <?= Obat::STOK_MINIMUM ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Kunjungan per dokter -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-person-badge"></i> Kunjungan per Dokter</div>
                <div class="card-body">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Dokter</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Selesai</th>
                                <th class="text-end">Batal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['per_dokter'] as $row) { ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama_dokter']) ?></td>
                                    <td class="text-end"><?= $row['total'] ?></td>
                                    <td class="text-end"><?= $row['selesai'] ?></td>
                                    <td class="text-end"><?= $row['batal'] ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pendapatan per jenis -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-cash-stack"></i> Pendapatan per Jenis Biaya</div>
                <div class="card-body">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Jenis Biaya</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($data['pendapatan_jenis']) > 0) { ?>
                                <?php foreach ($data['pendapatan_jenis'] as $row) { ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['kategori']) ?></td>
                                        <td class="text-end"><?= $pageView->rupiah($row['total']) ?></td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="2" class="text-center text-muted">Belum ada pendapatan pada periode ini.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Penggunaan obat -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-capsule"></i> Penggunaan Obat</div>
                <div class="card-body">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Obat</th>
                                <th class="text-end">Diserahkan</th>
                                <th class="text-end">Stok Sisa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($data['obat']) > 0) { ?>
                                <?php foreach ($data['obat'] as $row) { ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['nama_obat']) ?></td>
                                        <td class="text-end"><?= $row['jumlah'] ?> <?= htmlspecialchars($row['satuan_obat']) ?></td>
                                        <td class="text-end"><?= $row['stok_obat'] ?></td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Belum ada obat diserahkan pada periode ini.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Stok minimum -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-exclamation-triangle"></i> Obat Stok Menipis</div>
                <div class="card-body">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Obat</th>
                                <th class="text-end">Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($data['stok_minimum']) > 0) { ?>
                                <?php foreach ($data['stok_minimum'] as $row) { ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['nama_obat']) ?></td>
                                        <td class="text-end text-danger fw-bold"><?= $row['stok_obat'] ?> <?= htmlspecialchars($row['satuan_obat']) ?></td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="2" class="text-center text-muted">Semua stok obat aman.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
