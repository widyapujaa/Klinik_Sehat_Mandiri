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

$pembayaran = new Pembayaran();
$pageView = new Page();

$id_pembayaran = $control->get('id_pembayaran');
$dataBayar = $pembayaran->getPembayaranById($id_pembayaran);

if (!$dataBayar) {
    $control->alert('error', 'Gagal', 'Data pembayaran tidak ditemukan', 'dashboard.php?page=pembayaran');
    return;
}

$detail = $pembayaran->getDetailPembayaran($id_pembayaran);
?>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Detail Pembayaran</h3>
            <small class="text-muted"><?= htmlspecialchars($dataBayar['id_pembayaran']) ?> &middot; <?= $pageView->badge('Lunas') ?></small>
        </div>
        <div>
            <a href="../export/cetak_bukti.php?id_pembayaran=<?= urlencode($id_pembayaran) ?>" target="_blank"
                class="btn btn-danger me-2">
                <i class="bi bi-printer"></i> Cetak Bukti
            </a>
            <a href="?page=pembayaran" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="info-label">Pasien</div>
                    <div class="info-value"><?= htmlspecialchars($dataBayar['nama_pasien']) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="info-label">No. Rekam Medis</div>
                    <div class="info-value"><?= htmlspecialchars($dataBayar['nomor_rekam_medis']) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="info-label">Dokter</div>
                    <div class="info-value"><?= htmlspecialchars($dataBayar['nama_dokter']) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="info-label">Kunjungan</div>
                    <div class="info-value">
                        <?= $pageView->tanggal($dataBayar['tanggal_kunjungan']) ?> &middot;
                        <?= htmlspecialchars($dataBayar['nomor_antrean']) ?>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    <div class="info-label">Tanggal Pembayaran</div>
                    <div class="info-value mb-0"><?= $pageView->tanggalWaktu($dataBayar['tanggal_pembayaran']) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="info-label">Kasir</div>
                    <div class="info-value mb-0"><?= htmlspecialchars($dataBayar['nama_kasir']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-white fw-semibold">Rincian Biaya</div>
        <div class="card-body">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Jenis Biaya</th>
                        <th class="text-end" width="90">Jumlah</th>
                        <th class="text-end">Harga Satuan</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detail as $d) { ?>
                        <tr>
                            <td><?= htmlspecialchars($d['jenis_biaya']) ?></td>
                            <td class="text-end"><?= $d['jumlah'] ?></td>
                            <td class="text-end"><?= $pageView->rupiah($d['harga_satuan']) ?></td>
                            <td class="text-end"><?= $pageView->rupiah($d['subtotal']) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="3" class="text-end">TOTAL</th>
                        <th class="text-end fs-5"><?= $pageView->rupiah($dataBayar['total_pembayaran']) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
