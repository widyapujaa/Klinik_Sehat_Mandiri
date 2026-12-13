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

$id_kunjungan = $control->get('id_kunjungan');

// Rincian biaya dihitung sistem (tarif pemeriksaan, tindakan dokter, dan obat)
$uang_diterima = $control->post('uang_diterima');
$pesan_error = "";

$hitung = $pembayaran->hitungRincian($id_kunjungan);
if ($hitung === false) {
    $control->alert('error', 'Gagal', $pembayaran->getError(), 'dashboard.php?page=pembayaran');
    return;
}

// Proses Simpan Pembayaran
if (isset($_POST['bayar'])) {
    $eksekusi = $pembayaran->createPembayaran($id_kunjungan, $_SESSION['id_pengguna'], $uang_diterima);

    if ($eksekusi) {
        $control->alert(
            'success',
            'Pembayaran Berhasil',
            'Kembalian: ' . $pageView->rupiah($pembayaran->getKembalian()),
            'dashboard.php?page=detail_pembayaran&id_pembayaran=' . urlencode($pembayaran->getIdPembayaran())
        );
    } else {
        $pesan_error = $pembayaran->getError();
    }
}

$k = $hitung['kunjungan'];
?>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Proses Pembayaran</h3>
            <small class="text-muted">
                <?= htmlspecialchars($k['nama_pasien']) ?> &middot;
                <?= htmlspecialchars($k['nomor_rekam_medis']) ?> &middot;
                Antrean <?= htmlspecialchars($k['nomor_antrean']) ?> &middot;
                <?= htmlspecialchars($k['jenis_kunjungan']) ?>
            </small>
        </div>
        <a href="?page=pembayaran" class="btn btn-secondary">Kembali</a>
    </div>

    <?php if ($pesan_error != "") { ?>
        <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
    <?php } ?>

    <div class="row">
        <!-- Rincian biaya -->
        <div class="col-lg-7 mb-4">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white fw-semibold">Rincian Biaya</div>
                <div class="card-body">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Keterangan</th>
                                <th class="text-end" width="80">Jumlah</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hitung['rincian'] as $r) { ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($r['keterangan']) ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($r['jenis_biaya']) ?></small>
                                    </td>
                                    <td class="text-end"><?= $r['jumlah'] ?></td>
                                    <td class="text-end"><?= $pageView->rupiah($r['harga_satuan']) ?></td>
                                    <td class="text-end"><?= $pageView->rupiah($r['subtotal']) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="3" class="text-end">TOTAL</th>
                                <th class="text-end fs-5" id="totalBayar" data-total="<?= (int) $hitung['total'] ?>">
                                    <?= $pageView->rupiah($hitung['total']) ?>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Form pembayaran -->
        <div class="col-lg-5 mb-4">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white fw-semibold">Pembayaran</div>
                <div class="card-body">

                    <form action="dashboard.php?page=add_pembayaran&id_kunjungan=<?= urlencode($id_kunjungan) ?>" method="POST">
                        <div class="mb-3">
                            <label class="form-label">Uang Diterima (Rp)</label>
                            <input type="number" name="uang_diterima" id="uangDiterima" class="form-control" min="0"
                                value="<?= htmlspecialchars($uang_diterima) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Kembalian</label>
                            <input type="text" id="kembalian" class="form-control" value="-" disabled>
                        </div>

                        <button type="submit" name="bayar" class="btn btn-success w-100">
                            <i class="bi bi-check-circle"></i> Simpan Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Menghitung kembalian secara langsung (total tetap dihitung ulang oleh server saat disimpan)
const total = parseInt(document.getElementById("totalBayar").dataset.total, 10);
const inputUang = document.getElementById("uangDiterima");
const outKembalian = document.getElementById("kembalian");

function hitungKembalian() {
    const uang = parseInt(inputUang.value, 10);
    if (isNaN(uang)) {
        outKembalian.value = "-";
    } else if (uang < total) {
        outKembalian.value = "Uang kurang Rp " + (total - uang).toLocaleString("id-ID");
    } else {
        outKembalian.value = "Rp " + (uang - total).toLocaleString("id-ID");
    }
}
inputUang.addEventListener("input", hitungKembalian);
hitungKembalian();
</script>
