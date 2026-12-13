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
$pasien = new Pasien();

$id_pasien = $control->get('id_pasien');
$dataPasien = $pasien->getPasienById($id_pasien);

if (!$dataPasien) {
    $control->alert('error', 'Gagal', 'Data pasien tidak ditemukan', 'dashboard.php?page=pasien');
    return;
}

$pesan_error = "";

// Proses Update Data Pasien
if (isset($_POST['edit_pasien'])) {
    $nik = $control->post('nik');
    $nama_pasien = $control->post('nama_pasien');
    $tanggal_lahir = $control->post('tanggal_lahir');
    $jenis_kelamin = $control->post('jenis_kelamin');
    $alamat = $control->post('alamat');
    $nomor_telepon = $control->post('nomor_telepon');

    $eksekusi = $pasien->updatePasien($id_pasien, $nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon);

    if ($eksekusi) {
        $control->alert('success', 'Berhasil', 'Berhasil Mengupdate Pasien', 'dashboard.php?page=pasien');
    } else {
        $pesan_error = $pasien->getError();
        // Tampilkan kembali isian terakhir
        $dataPasien['nik'] = $nik;
        $dataPasien['nama_pasien'] = $nama_pasien;
        $dataPasien['tanggal_lahir'] = $tanggal_lahir;
        $dataPasien['jenis_kelamin'] = $jenis_kelamin;
        $dataPasien['alamat'] = $alamat;
        $dataPasien['nomor_telepon'] = $nomor_telepon;
    }
}
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h4 class="mb-0">Edit Pasien</h4>
        </div>

        <div class="card-body">

            <?php if ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=edit_pasien&id_pasien=<?= urlencode($id_pasien) ?>" method="POST">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nomor Rekam Medis</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($dataPasien['nomor_rekam_medis']) ?>" disabled>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">NIK</label>
                        <input type="text" name="nik" class="form-control" inputmode="numeric" pattern="[0-9]{16}"
                            maxlength="16" value="<?= htmlspecialchars($dataPasien['nik']) ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Pasien</label>
                    <input type="text" name="nama_pasien" class="form-control" maxlength="100"
                        value="<?= htmlspecialchars($dataPasien['nama_pasien']) ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="form-control" max="<?= date('Y-m-d') ?>"
                            value="<?= htmlspecialchars($dataPasien['tanggal_lahir']) ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-select" required>
                            <option value="Laki-laki" <?= $dataPasien['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="Perempuan" <?= $dataPasien['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nomor Telepon</label>
                    <input type="text" name="nomor_telepon" class="form-control" inputmode="numeric"
                        pattern="[0-9]{8,15}" maxlength="15"
                        value="<?= htmlspecialchars($dataPasien['nomor_telepon']) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="3" required><?= htmlspecialchars($dataPasien['alamat']) ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="?page=pasien" class="btn btn-secondary">Kembali</a>

                    <button type="submit" name="edit_pasien" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Simpan
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
