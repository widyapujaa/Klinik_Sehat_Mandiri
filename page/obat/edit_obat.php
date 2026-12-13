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

$id_obat = $control->get('id_obat');
$dataObat = $obat->getObatById($id_obat);

if (!$dataObat) {
    $control->alert('error', 'Gagal', 'Data obat tidak ditemukan', 'dashboard.php?page=obat');
    return;
}

$pesan_error = "";

// Proses Update Obat
if (isset($_POST['edit_obat'])) {
    $nama_obat = $control->post('nama_obat');
    $satuan_obat = $control->post('satuan_obat');
    $harga_obat = $control->post('harga_obat');
    $stok_obat = $control->post('stok_obat');
    $jenis_obat = $control->post('jenis_obat');

    $eksekusi = $obat->updateObat($id_obat, $nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat);

    if ($eksekusi) {
        $control->alert('success', 'Berhasil', 'Berhasil Mengupdate Obat', 'dashboard.php?page=obat');
    } else {
        $pesan_error = $obat->getError();
        $dataObat['nama_obat'] = $nama_obat;
        $dataObat['satuan_obat'] = $satuan_obat;
        $dataObat['harga_obat'] = $harga_obat;
        $dataObat['stok_obat'] = $stok_obat;
        $dataObat['jenis_obat'] = $jenis_obat;
    }
}
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h4 class="mb-0">Edit Obat</h4>
        </div>

        <div class="card-body">

            <?php if ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=edit_obat&id_obat=<?= urlencode($id_obat) ?>" method="POST">

                <div class="mb-3">
                    <label class="form-label">Nama Obat</label>
                    <input type="text" name="nama_obat" class="form-control" maxlength="100"
                        value="<?= htmlspecialchars($dataObat['nama_obat']) ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jenis Obat</label>
                        <select name="jenis_obat" class="form-select" required>
                            <?php foreach (Obat::JENIS as $jenis) { ?>
                                <option value="<?= $jenis ?>" <?= $dataObat['jenis_obat'] === $jenis ? 'selected' : '' ?>><?= $jenis ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan_obat" class="form-control" maxlength="20"
                            value="<?= htmlspecialchars($dataObat['satuan_obat']) ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Harga Satuan (Rp)</label>
                        <input type="number" name="harga_obat" class="form-control" min="0"
                            value="<?= htmlspecialchars($dataObat['harga_obat']) ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stok_obat" class="form-control" min="0"
                            value="<?= htmlspecialchars($dataObat['stok_obat']) ?>" required>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="?page=obat" class="btn btn-secondary">Kembali</a>

                    <button type="submit" name="edit_obat" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Simpan
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
