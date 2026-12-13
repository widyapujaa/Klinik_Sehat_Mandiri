<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
include_once '../class/control.php';
$control = new Control();
if (!$control->aksesHalaman(['Kasir'])) {
    return;
}
require_once '../class/pembayaran.php';
require_once '../class/page.php';

// Membuat object Pembayaran
$pembayaran = new Pembayaran();
$pageView = new Page();

// Keyword pencarian riwayat
$keyword = $control->get('keyword');

$siapBayar = $pembayaran->getSiapBayar();

if ($keyword != "") {
    $data = $pembayaran->searchPembayaran($keyword);
} else {
    $data = $pembayaran->getAllPembayaran();
}
?>

<div class="container-fluid p-4">

    <div class="mb-4">
        <h3 class="fw-bold mb-0">Pembayaran</h3>
        <small class="text-muted">Proses pembayaran pasien yang sudah selesai diperiksa</small>
    </div>

    <!-- Menunggu pembayaran -->
    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-hourglass-split"></i> Menunggu Pembayaran
            <span class="badge bg-warning text-dark"><?= count($siapBayar) ?></span>
        </div>
        <div class="card-body">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Antrean</th>
                        <th>Tanggal</th>
                        <th>Pasien</th>
                        <th>Dokter</th>
                        <th>Jenis</th>
                        <th>Obat</th>
                        <th width="140" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($siapBayar) > 0) { ?>
                        <?php foreach ($siapBayar as $row) { ?>
                            <tr>
                                <td><b><?= htmlspecialchars($row['nomor_antrean']) ?></b></td>
                                <td><?= $pageView->tanggal($row['tanggal_kunjungan']) ?></td>
                                <td>
                                    <?= htmlspecialchars($row['nama_pasien']) ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($row['nomor_rekam_medis']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($row['nama_dokter']) ?></td>
                                <td><?= htmlspecialchars($row['jenis_kunjungan']) ?></td>
                                <td>
                                    <?php if ($row['obat_pending'] > 0) { ?>
                                        <span class="badge bg-warning text-dark">Menunggu Farmasi</span>
                                    <?php } else { ?>
                                        <span class="badge bg-success">Siap</span>
                                    <?php } ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($row['obat_pending'] > 0) { ?>
                                        <button class="btn btn-secondary btn-sm" disabled title="Obat belum diserahkan Farmasi">
                                            <i class="bi bi-cash-coin"></i> Bayar
                                        </button>
                                    <?php } else { ?>
                                        <a href="?page=add_pembayaran&id_kunjungan=<?= urlencode($row['id_kunjungan']) ?>"
                                            class="btn btn-success btn-sm">
                                            <i class="bi bi-cash-coin"></i> Bayar
                                        </a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Tidak ada pembayaran yang menunggu.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat pembayaran -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Riwayat Pembayaran</h5>

        <!-- Form Search -->
        <form method="GET" class="position-relative">

            <input type="hidden" name="page" value="pembayaran">

            <input type="text" name="keyword" data-autosubmit class="form-control ps-5 pe-5"
                placeholder="Cari pasien / No. RM / ID..." autocomplete="off"
                value="<?= htmlspecialchars($keyword); ?>" style="width:280px;border-radius:20px;">

            <i class="bi bi-search position-absolute"
                style="left:18px;top:50%;transform:translateY(-50%);color:#6c757d;"></i>

            <?php if ($keyword != "") { ?>
                <a href="?page=pembayaran" class="position-absolute text-decoration-none"
                    style="right:15px;top:50%;transform:translateY(-50%);color:#999;font-size:18px;">
                    &times;
                </a>
            <?php } ?>
        </form>
    </div>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tanggal Bayar</th>
                        <th>Pasien</th>
                        <th>Kasir</th>
                        <th>Total</th>
                        <th width="130" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($data) > 0) { ?>
                        <?php foreach ($data as $row) { ?>
                            <tr>
                                <td><b><?= htmlspecialchars($row['id_pembayaran']) ?></b></td>
                                <td><?= $pageView->tanggalWaktu($row['tanggal_pembayaran']) ?></td>
                                <td>
                                    <?= htmlspecialchars($row['nama_pasien']) ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($row['nomor_rekam_medis']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($row['nama_kasir']) ?></td>
                                <td><?= $pageView->rupiah($row['total_pembayaran']) ?></td>
                                <td class="text-center">
                                    <a href="?page=detail_pembayaran&id_pembayaran=<?= urlencode($row['id_pembayaran']) ?>"
                                        class="btn btn-info btn-sm text-white" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="../export/cetak_bukti.php?id_pembayaran=<?= urlencode($row['id_pembayaran']) ?>"
                                        target="_blank" class="btn btn-danger btn-sm" title="Cetak bukti">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Belum ada riwayat pembayaran.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
