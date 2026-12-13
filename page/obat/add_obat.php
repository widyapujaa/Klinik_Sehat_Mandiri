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
require_once '../class/obat.php';
$obat = new Obat();

// Nilai awal form
$nama_obat = "";
$satuan_obat = "";
$harga_obat = "";
$stok_obat = "";
$jenis_obat = "";
$pesan_error = "";

// Proses Tambah Obat
if (isset($_POST['add_obat'])) {
    $nama_obat = $control->post('nama_obat');
    $satuan_obat = $control->post('satuan_obat');
    $harga_obat = $control->post('harga_obat');
    $stok_obat = $control->post('stok_obat');
    $jenis_obat = $control->post('jenis_obat');

    $eksekusi = $obat->createObat($nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat);

    if ($eksekusi) {
        $control->alert('success', 'Berhasil', 'Berhasil Menambahkan Obat', 'dashboard.php?page=obat');
    } else {
        $pesan_error = $obat->getError();
    }
}
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h4 class="mb-0">Tambah Obat</h4>
        </div>

        <div class="card-body">

            <?php if ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=add_obat" method="POST">

                <div class="mb-3">
                    <label class="form-label">Nama Obat</label>
                    <input type="text" name="nama_obat" class="form-control" maxlength="100"
                        value="<?= htmlspecialchars($nama_obat) ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jenis Obat</label>
                        <select name="jenis_obat" class="form-select" required>
                            <option value="">-- Pilih Jenis --</option>
                            <?php foreach (Obat::JENIS as $jenis) { ?>
                                <option value="<?= $jenis ?>" <?= $jenis_obat === $jenis ? 'selected' : '' ?>><?= $jenis ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan_obat" class="form-control" maxlength="20"
                            placeholder="Contoh: Tablet, Botol, Strip" value="<?= htmlspecialchars($satuan_obat) ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Harga Satuan (Rp)</label>
                        <input type="number" name="harga_obat" class="form-control" min="0"
                            value="<?= htmlspecialchars($harga_obat) ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Stok Awal</label>
                        <input type="number" name="stok_obat" class="form-control" min="0"
                            value="<?= htmlspecialchars($stok_obat) ?>" required>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="?page=obat" class="btn btn-secondary">Kembali</a>

                    <button type="submit" name="add_obat" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Simpan
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
