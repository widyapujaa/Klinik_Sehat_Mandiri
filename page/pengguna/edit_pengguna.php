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
require_once '../class/pengguna.php';
$pengguna = new Pengguna();

$id_pengguna = $control->get('id_pengguna');
$dataPengguna = $pengguna->getPenggunaById($id_pengguna);

if (!$dataPengguna) {
    $control->alert('error', 'Gagal', 'Data pengguna tidak ditemukan', 'dashboard.php?page=pengguna');
    return;
}

// Akun sendiri tidak boleh mengubah jenis penggunanya (agar tidak terkunci)
$akunSendiri = ($id_pengguna === $_SESSION['id_pengguna']);
$pesan_error = "";

// Proses Update Pengguna
if (isset($_POST['edit_pengguna'])) {
    $nama_pengguna = $control->post('nama_pengguna');
    $jenis_pengguna = $akunSendiri ? $dataPengguna['jenis_pengguna'] : $control->post('jenis_pengguna');

    $eksekusi = $pengguna->updatePengguna($id_pengguna, $nama_pengguna, $jenis_pengguna);

    if ($eksekusi) {
        $control->alert('success', 'Berhasil', 'Berhasil Mengupdate Pengguna', 'dashboard.php?page=pengguna');
    } else {
        $pesan_error = $pengguna->getError();
        $dataPengguna['nama_pengguna'] = $nama_pengguna;
        $dataPengguna['jenis_pengguna'] = $jenis_pengguna;
    }
}

// Proses Reset Password (dikembalikan ke password awal)
if (isset($_GET['reset_password'])) {
    if ($pengguna->resetPassword($id_pengguna)) {
        $control->alert(
            'success',
            'Password Direset',
            'Password ' . $dataPengguna['username'] . ' dikembalikan ke ' . Pengguna::PASSWORD_AWAL,
            'dashboard.php?page=edit_pengguna&id_pengguna=' . urlencode($id_pengguna)
        );
    } else {
        $control->alert('error', 'Gagal', $pengguna->getError(), 'dashboard.php?page=edit_pengguna&id_pengguna=' . urlencode($id_pengguna));
    }
}
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h4 class="mb-0">Edit Pengguna</h4>
        </div>

        <div class="card-body">

            <?php if ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=edit_pengguna&id_pengguna=<?= urlencode($id_pengguna) ?>" method="POST">

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($dataPengguna['username']) ?>" disabled>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_pengguna" class="form-control" maxlength="100"
                        value="<?= htmlspecialchars($dataPengguna['nama_pengguna']) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Jenis Pengguna (Hak Akses)</label>
                    <select name="jenis_pengguna" class="form-select" <?= $akunSendiri ? 'disabled' : '' ?> required>
                        <?php foreach (Pengguna::ROLE as $role) { ?>
                            <option value="<?= $role ?>" <?= $dataPengguna['jenis_pengguna'] === $role ? 'selected' : '' ?>>
                                <?= $role ?>
                            </option>
                        <?php } ?>
                    </select>
                    <?php if ($akunSendiri) { ?>
                        <small class="text-muted">Jenis pengguna akun yang sedang dipakai tidak dapat diubah.</small>
                    <?php } ?>
                </div>

                <div class="d-flex justify-content-between">
                    <!-- Reset password -->
                    <a onclick="showConfirm(
                        'warning',
                        'Reset Password?',
                        'Password pengguna akan dikembalikan ke password awal (klinik123).',
                        '?page=edit_pengguna&id_pengguna=<?= urlencode($id_pengguna) ?>&reset_password'
                    )" class="btn btn-outline-danger">
                        <i class="bi bi-key"></i> Reset Password
                    </a>

                    <div class="d-flex gap-2">
                        <a href="?page=pengguna" class="btn btn-secondary">Kembali</a>

                        <button type="submit" name="edit_pengguna" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Simpan
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>
