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
require_once '../class/tarif.php';
require_once '../class/page.php';

$rekamMedis = new RekamMedis();
$pageView = new Page();

$id_rekam_medis = $control->get('id_rekam_medis');
$dataRM = $rekamMedis->getRekamMedisById($id_rekam_medis);

if (!$dataRM || $dataRM['id_dokter'] !== $_SESSION['id_pengguna']) {
    $control->alert('error', 'Gagal', 'Rekam medis tidak ditemukan atau dicatat oleh dokter lain', 'dashboard.php?page=rekam_medis');
    return;
}
if (!empty($dataRM['id_pembayaran'])) {
    $control->alert('error', 'Gagal', 'Rekam medis tidak dapat diubah karena kunjungan sudah dibayar', 'dashboard.php?page=rekam_medis');
    return;
}

$pesan_error = "";

// Proses Update Rekam Medis
if (isset($_POST['edit_rekam_medis'])) {
    $keluhan = $control->post('keluhan');
    $hasil_pemeriksaan = $control->post('hasil_pemeriksaan');
    $diagnosis = $control->post('diagnosis');
    $tindakan = $control->postArray('tindakan');

    $eksekusi = $rekamMedis->updateRekamMedis($id_rekam_medis, $_SESSION['id_pengguna'], $keluhan, $hasil_pemeriksaan, $diagnosis, $tindakan);

    if ($eksekusi) {
        $control->alert('success', 'Berhasil', 'Rekam medis berhasil diperbarui', 'dashboard.php?page=detail_rekam_medis&id_rekam_medis=' . urlencode($id_rekam_medis));
    } else {
        $pesan_error = $rekamMedis->getError();
        $dataRM['keluhan'] = $keluhan;
        $dataRM['hasil_pemeriksaan'] = $hasil_pemeriksaan;
        $dataRM['diagnosis'] = $diagnosis;
        $dataRM['tindakan'] = is_array($tindakan) ? implode(Tarif::PEMISAH, array_filter($tindakan, 'is_string')) : '-';
    }
}
// Tindakan yang sedang dipilih (tersimpan sebagai teks dipisahkan "; ")
$tindakanTerpilih = ($dataRM['tindakan'] === '-' || $dataRM['tindakan'] === '') ? [] : explode(Tarif::PEMISAH, $dataRM['tindakan']);
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h4 class="mb-0">Edit Rekam Medis</h4>
            <small class="text-muted">
                <?= htmlspecialchars($dataRM['nama_pasien']) ?> &middot;
                <?= htmlspecialchars($dataRM['nomor_rekam_medis']) ?> &middot;
                <?= $pageView->tanggalWaktu($dataRM['tanggal_pemeriksaan']) ?>
            </small>
        </div>

        <div class="card-body">

            <?php if ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=edit_rekam_medis&id_rekam_medis=<?= urlencode($id_rekam_medis) ?>" method="POST">

                <div class="mb-3">
                    <label class="form-label">Keluhan</label>
                    <textarea name="keluhan" class="form-control" rows="2" required><?= htmlspecialchars($dataRM['keluhan']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Hasil Pemeriksaan</label>
                    <textarea name="hasil_pemeriksaan" class="form-control" rows="3" required><?= htmlspecialchars($dataRM['hasil_pemeriksaan']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Diagnosis</label>
                    <textarea name="diagnosis" class="form-control" rows="2" required><?= htmlspecialchars($dataRM['diagnosis']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Tindakan <small class="text-muted">(opsional, biaya masuk otomatis ke pembayaran)</small></label>
                    <div class="row">
                        <?php foreach (Tarif::TINDAKAN as $namaTindakan => $hargaTindakan) { ?>
                            <div class="col-md-4 col-lg-3 mb-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="tindakan[]"
                                        id="tdk_<?= md5($namaTindakan) ?>" value="<?= htmlspecialchars($namaTindakan) ?>"
                                        <?= in_array($namaTindakan, $tindakanTerpilih) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="tdk_<?= md5($namaTindakan) ?>">
                                        <?= htmlspecialchars($namaTindakan) ?>
                                        <small class="text-muted">(<?= $pageView->rupiah($hargaTindakan) ?>)</small>
                                    </label>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="?page=detail_rekam_medis&id_rekam_medis=<?= urlencode($id_rekam_medis) ?>" class="btn btn-secondary">Kembali</a>

                    <button type="submit" name="edit_rekam_medis" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Simpan
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
