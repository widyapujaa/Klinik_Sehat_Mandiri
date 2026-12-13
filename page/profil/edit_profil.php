<?php
if (!defined('AKSES_DASHBOARD')) {
    header("Location: /klinik_sehat_mandiri/page/login.php");
    exit();
}
include_once '../class/control.php';
$control = new Control();
if (!$control->aksesHalaman(['Administrasi', 'Dokter', 'Perawat', 'Farmasi', 'Kasir', 'Kepala Klinik'])) {
    return;
}
require_once '../class/pengguna.php';
$pengguna = new Pengguna();

$id_pengguna = $_SESSION['id_pengguna'];
$dataProfil = $pengguna->getPenggunaById($id_pengguna);

if (!$dataProfil) {
    $control->alert('error', 'Gagal', 'Data pengguna tidak ditemukan', 'logout.php');
    return;
}

$pesan_error = "";
$pesan_password = "";

// Proses Update Nama
if (isset($_POST['edit_profil'])) {
    $nama_pengguna = $control->post('nama_pengguna');

    if ($pengguna->updateProfil($id_pengguna, $nama_pengguna)) {
        $_SESSION['nama'] = trim($nama_pengguna);
        $control->alert('success', 'Berhasil', 'Profil berhasil diperbarui', 'dashboard.php?page=profil');
    } else {
        $pesan_error = $pengguna->getError();
        $dataProfil['nama_pengguna'] = $nama_pengguna;
    }
}

// Proses Ganti Password
if (isset($_POST['ganti_password'])) {
    $password_lama = $control->post('password_lama', false);
    $password_baru = $control->post('password_baru', false);
    $konfirmasi = $control->post('konfirmasi_password', false);

    if ($password_baru !== $konfirmasi) {
        $pesan_password = "Konfirmasi password tidak sama dengan password baru";
    } elseif ($pengguna->updatePassword($id_pengguna, $password_lama, $password_baru)) {
        $control->alert('success', 'Berhasil', 'Password berhasil diganti', 'dashboard.php?page=profil');
    } else {
        $pesan_password = $pengguna->getError();
    }
}
?>

<div class="container-fluid p-4">

    <div class="row">
        <!-- Ubah nama -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Edit Profil</h5>
                </div>

                <div class="card-body">

                    <?php if ($pesan_error != "") { ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
                    <?php } ?>

                    <form action="dashboard.php?page=edit_profil" method="POST">

                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($dataProfil['username']) ?>" disabled>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama_pengguna" class="form-control" maxlength="100"
                                value="<?= htmlspecialchars($dataProfil['nama_pengguna']) ?>" required>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="?page=profil" class="btn btn-secondary">Kembali</a>
                            <button type="submit" name="edit_profil" class="btn btn-success">
                                <i class="bi bi-check-circle"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Ganti password -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Ganti Password</h5>
                </div>

                <div class="card-body">

                    <?php if ($pesan_password != "") { ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($pesan_password) ?></div>
                    <?php } ?>

                    <form action="dashboard.php?page=edit_profil" method="POST" autocomplete="off">

                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <input type="password" name="password_lama" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="password_baru" class="form-control" minlength="8" required>
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" name="konfirmasi_password" class="form-control" minlength="8" required>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" name="ganti_password" class="btn btn-success">
                                <i class="bi bi-key"></i> Ganti Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
