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
require_once '../class/pasien.php';
require_once '../class/page.php';
$pasien = new Pasien();
$pageView = new Page();

// Nilai awal form
$nik = "";
$nama_pasien = "";
$tanggal_lahir = "";
$jenis_kelamin = "";
$alamat = "";
$nomor_telepon = "";
$pesan_error = "";
$dataGanda = [];

// Proses Tambah Pasien
// add_pasien_paksa = petugas memastikan pasien memang berbeda dari data yang mirip
if (isset($_POST['add_pasien']) || isset($_POST['add_pasien_paksa'])) {
    $nik = $control->post('nik');
    $nama_pasien = $control->post('nama_pasien');
    $tanggal_lahir = $control->post('tanggal_lahir');
    $jenis_kelamin = $control->post('jenis_kelamin');
    $alamat = $control->post('alamat');
    $nomor_telepon = $control->post('nomor_telepon');
    $abaikan_ganda = isset($_POST['add_pasien_paksa']);

    $eksekusi = $pasien->createPasien($nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon, $abaikan_ganda);

    if ($eksekusi) {
        $control->alert('success', 'Berhasil', 'Berhasil Menambahkan Pasien. Nomor rekam medis dibuat otomatis.', 'dashboard.php?page=pasien');
    } else {
        $pesan_error = $pasien->getError();
        $dataGanda = $pasien->getDataGanda();
    }
}
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h4 class="mb-0">Tambah Pasien</h4>
        </div>

        <div class="card-body">

            <?php if (count($dataGanda) > 0) { ?>
                <!-- Peringatan kemungkinan data ganda -->
                <div class="alert alert-warning">
                    <b><i class="bi bi-exclamation-triangle-fill"></i> Kemungkinan data ganda!</b>
                    Sudah ada pasien dengan nama dan tanggal lahir yang sama:
                    <ul class="mb-2 mt-2">
                        <?php foreach ($dataGanda as $g) { ?>
                            <li>
                                <?= htmlspecialchars($g['nama_pasien']) ?>
                                (No. RM <b><?= htmlspecialchars($g['nomor_rekam_medis']) ?></b>,
                                NIK <?= htmlspecialchars($g['nik']) ?>)
                                <a href="?page=detail_pasien&id_pasien=<?= urlencode($g['id_pasien']) ?>" target="_blank">lihat</a>
                            </li>
                        <?php } ?>
                    </ul>
                    Jika pasien yang sama, gunakan data yang sudah ada. Jika memang orang yang berbeda,
                    klik <b>Tetap Simpan</b> di bawah.
                </div>
            <?php } elseif ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=add_pasien" method="POST">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">NIK</label>
                        <input type="text" name="nik" class="form-control" placeholder="16 digit NIK"
                            inputmode="numeric" pattern="[0-9]{16}" maxlength="16"
                            value="<?= htmlspecialchars($nik) ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Pasien</label>
                        <input type="text" name="nama_pasien" class="form-control" placeholder="Masukkan Nama Pasien"
                            maxlength="100" value="<?= htmlspecialchars($nama_pasien) ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="form-control" max="<?= date('Y-m-d') ?>"
                            value="<?= htmlspecialchars($tanggal_lahir) ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-select" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="Laki-laki" <?= $jenis_kelamin === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="Perempuan" <?= $jenis_kelamin === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nomor Telepon</label>
                    <input type="text" name="nomor_telepon" class="form-control" placeholder="Contoh: 081234567890"
                        inputmode="numeric" pattern="[0-9]{8,15}" maxlength="15"
                        value="<?= htmlspecialchars($nomor_telepon) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="3" placeholder="Masukkan Alamat"
                        required><?= htmlspecialchars($alamat) ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="?page=pasien" class="btn btn-secondary">Kembali</a>

                    <?php if (count($dataGanda) > 0) { ?>
                        <button type="submit" name="add_pasien_paksa" class="btn btn-warning">
                            <i class="bi bi-exclamation-triangle"></i> Tetap Simpan
                        </button>
                    <?php } else { ?>
                        <button type="submit" name="add_pasien" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Simpan
                        </button>
                    <?php } ?>
                </div>

            </form>
        </div>
    </div>
</div>
