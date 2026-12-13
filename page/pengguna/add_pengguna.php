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

// Nilai awal form
$nama_pengguna = "";
$username = "";
$jenis_pengguna = "";
$pesan_error = "";

// Proses Tambah Pengguna
if (isset($_POST['add_pengguna'])) {
    $nama_pengguna = $control->post('nama_pengguna');
    $username = $control->post('username');
    $jenis_pengguna = $control->post('jenis_pengguna');

    $eksekusi = $pengguna->createPengguna($username, $nama_pengguna, $jenis_pengguna);

    if ($eksekusi) {
        $control->alert('success', 'Berhasil', 'Berhasil Menambahkan Pengguna', 'dashboard.php?page=pengguna');
    } else {
        // Pesan kesalahan ditampilkan di atas form agar isian tidak hilang
        $pesan_error = $pengguna->getError();
    }
}
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h4 class="mb-0">Tambah Pengguna</h4>
        </div>

        <div class="card-body">

            <?php if ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=add_pengguna" method="POST">

                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_pengguna" class="form-control" placeholder="Masukkan Nama Lengkap"
                        maxlength="100" value="<?= htmlspecialchars($nama_pengguna) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan Username"
                        minlength="5" maxlength="50" value="<?= htmlspecialchars($username) ?>" required>
                    <small class="text-muted">Minimal 5 karakter .</small>
                </div>


                <div class="mb-4">
                    <label class="form-label">Jenis Pengguna (Hak Akses)</label>
                    <select name="jenis_pengguna" class="form-select" required>
                        <option value="">-- Pilih Jenis Pengguna --</option>
                        <?php foreach (Pengguna::ROLE as $role) { ?>
                            <option value="<?= $role ?>" <?= $jenis_pengguna === $role ? 'selected' : '' ?>>
                                <?= $role ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="?page=pengguna" class="btn btn-secondary">Kembali</a>

                    <button type="submit" name="add_pengguna" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Simpan
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
