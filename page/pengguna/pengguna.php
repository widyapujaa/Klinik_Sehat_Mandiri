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

// Membuat object Pengguna
$pengguna = new Pengguna();

// Keyword pencarian
$keyword = $control->get('keyword');

// Proses Hapus Pengguna
if (isset($_GET['delete_pengguna'])) {

    $id_pengguna = $control->get('id_pengguna');

    if ($id_pengguna === $_SESSION['id_pengguna']) {
        $control->alert('error', 'Gagal', 'Akun yang sedang digunakan tidak dapat dihapus', 'dashboard.php?page=pengguna');
    } elseif ($pengguna->deletePengguna($id_pengguna)) {
        $control->alert('success', 'Berhasil', 'Berhasil Menghapus Pengguna', 'dashboard.php?page=pengguna');
    } else {
        $control->alert('error', 'Gagal', $pengguna->getError(), 'dashboard.php?page=pengguna');
    }
}

// Mengambil data pengguna (dengan atau tanpa pencarian)
if ($keyword != "") {
    $data = $pengguna->searchPengguna($keyword);
} else {
    $data = $pengguna->getAllPengguna();
}

// Nomor urut tabel
$no = 1;
?>

<div class="container-fluid p-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-0">Pengguna</h3>
            <small class="text-muted">Kelola akun dan hak akses pengguna sistem</small>
        </div>

        <div class="d-flex align-items-center">
            <!-- Tombol Tambah Pengguna -->
            <a href="?page=add_pengguna" class="btn btn-success me-3">
                <i class="bi bi-plus-circle"></i>
                Tambah Pengguna
            </a>

            <!-- Form Search -->
            <form method="GET" class="position-relative">

                <input type="hidden" name="page" value="pengguna">

                <input type="text" name="keyword" data-autosubmit class="form-control ps-5 pe-5"
                    placeholder="Cari pengguna..." autocomplete="off" value="<?= htmlspecialchars($keyword); ?>"
                    style="width:240px;border-radius:20px;">

                <i class="bi bi-search position-absolute"
                    style="left:18px;top:50%;transform:translateY(-50%);color:#6c757d;"></i>

                <?php if ($keyword != "") { ?>
                    <a href="?page=pengguna" class="position-absolute text-decoration-none"
                        style="right:15px;top:50%;transform:translateY(-50%);color:#999;font-size:18px;">
                        &times;
                    </a>
                <?php } ?>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body">

            <!-- Tabel Daftar Pengguna -->
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="60">No</th>
                        <th>ID</th>
                        <th>Nama Pengguna</th>
                        <th>Username</th>
                        <th>Jenis Pengguna</th>
                        <th width="150" class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($data) > 0) { ?>
                        <?php foreach ($data as $row) { ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['id_pengguna']); ?></td>
                                <td><?= htmlspecialchars($row['nama_pengguna']); ?></td>
                                <td><?= htmlspecialchars($row['username']); ?></td>
                                <td><span class="badge bg-success"><?= htmlspecialchars($row['jenis_pengguna']); ?></span></td>
                                <td class="text-center">

                                    <!-- Tombol Edit -->
                                    <a href="?page=edit_pengguna&id_pengguna=<?= urlencode($row['id_pengguna']); ?>"
                                        class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <?php
                                    // Pengguna yang sudah tercatat pada data pelayanan atau akun sendiri tidak dapat dihapus
                                    if ($pengguna->cekRelasi($row['id_pengguna']) > 0 || $row['id_pengguna'] === $_SESSION['id_pengguna']) {
                                    ?>
                                        <button class="btn btn-secondary btn-sm" disabled
                                            title="Tidak dapat dihapus: sudah tercatat pada data pelayanan atau akun sendiri">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php } else { ?>
                                        <!-- Konfirmasi sebelum menghapus data -->
                                        <a onclick="showConfirm(
                                            'warning',
                                            'Peringatan!',
                                            'Apakah kamu yakin ingin menghapus pengguna ini?',
                                            '?page=pengguna&delete_pengguna&id_pengguna=<?= urlencode($row['id_pengguna']); ?>'
                                        )" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Data pengguna tidak ditemukan.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
