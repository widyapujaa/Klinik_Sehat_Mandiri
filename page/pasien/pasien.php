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

// Membuat object Pasien
$pasien = new Pasien();
$pageView = new Page();

// Hanya Petugas Administrasi yang boleh mengelola data pasien
$bolehKelola = $control->isAllowed(['Administrasi']);

// Keyword pencarian
$keyword = $control->get('keyword');

// Proses Hapus Data Pasien
if (isset($_GET['delete_pasien']) && $bolehKelola) {

    $id_pasien = $control->get('id_pasien');

    if ($pasien->deletePasien($id_pasien)) {
        $control->alert('success', 'Berhasil', 'Berhasil Menghapus Pasien', 'dashboard.php?page=pasien');
    } else {
        $control->alert('error', 'Gagal', $pasien->getError(), 'dashboard.php?page=pasien');
    }
}

// Mengambil data pasien (dengan atau tanpa pencarian)
if ($keyword != "") {
    $data = $pasien->searchPasien($keyword);
} else {
    $data = $pasien->getAllPasien();
}

// Nomor urut tabel
$no = 1;
?>

<div class="container-fluid p-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-0">Pasien</h3>
            <small class="text-muted">
                <?= $bolehKelola ? 'Kelola data pasien' : 'Data pasien (hanya lihat)' ?>
            </small>
        </div>

        <div class="d-flex align-items-center">
            <?php if ($bolehKelola) { ?>
                <!-- Tombol Tambah Pasien -->
                <a href="?page=add_pasien" class="btn btn-success me-3">
                    <i class="bi bi-plus-circle"></i>
                    Tambah Pasien
                </a>

                <!-- Tombol Export PDF -->
                <a href="../export/export_pasien.php" target="_blank" class="btn btn-danger me-3">
                    <i class="bi bi-file-earmark-pdf"></i>
                    Export PDF
                </a>
            <?php } ?>

            <!-- Form Search -->
            <form method="GET" class="position-relative">

                <input type="hidden" name="page" value="pasien">

                <input type="text" name="keyword" data-autosubmit class="form-control ps-5 pe-5"
                    placeholder="Cari No. RM / NIK / nama..." autocomplete="off"
                    value="<?= htmlspecialchars($keyword); ?>" style="width:280px;border-radius:20px;">

                <i class="bi bi-search position-absolute"
                    style="left:18px;top:50%;transform:translateY(-50%);color:#6c757d;"></i>

                <?php if ($keyword != "") { ?>
                    <a href="?page=pasien" class="position-absolute text-decoration-none"
                        style="right:15px;top:50%;transform:translateY(-50%);color:#999;font-size:18px;">
                        &times;
                    </a>
                <?php } ?>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body">

            <!-- Tabel Daftar Pasien -->
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="60">No</th>
                        <th>No. Rekam Medis</th>
                        <th>NIK</th>
                        <th>Nama Pasien</th>
                        <th>Tanggal Lahir</th>
                        <th>Jenis Kelamin</th>
                        <th>No. Telepon</th>
                        <th width="160" class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($data) > 0) { ?>
                        <?php foreach ($data as $row) { ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><b><?= htmlspecialchars($row['nomor_rekam_medis']); ?></b></td>
                                <td><?= htmlspecialchars($row['nik']); ?></td>
                                <td><?= htmlspecialchars($row['nama_pasien']); ?></td>
                                <td><?= $pageView->tanggal($row['tanggal_lahir']); ?></td>
                                <td><?= htmlspecialchars($row['jenis_kelamin']); ?></td>
                                <td><?= htmlspecialchars($row['nomor_telepon']); ?></td>
                                <td class="text-center">

                                    <!-- Tombol Detail -->
                                    <a href="?page=detail_pasien&id_pasien=<?= urlencode($row['id_pasien']); ?>"
                                        class="btn btn-info btn-sm text-white" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <?php if ($bolehKelola) { ?>
                                        <!-- Tombol Edit -->
                                        <a href="?page=edit_pasien&id_pasien=<?= urlencode($row['id_pasien']); ?>"
                                            class="btn btn-warning btn-sm" title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <?php if ($pasien->cekRelasiKunjungan($row['id_pasien']) > 0) { ?>
                                            <button class="btn btn-secondary btn-sm" disabled
                                                title="Tidak dapat dihapus: pasien sudah memiliki riwayat kunjungan">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php } else { ?>
                                            <!-- Konfirmasi sebelum menghapus data -->
                                            <a onclick="showConfirm(
                                                'warning',
                                                'Peringatan!',
                                                'Apakah kamu yakin ingin menghapus data ini?',
                                                '?page=pasien&delete_pasien&id_pasien=<?= urlencode($row['id_pasien']); ?>'
                                            )" class="btn btn-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php } ?>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">Data pasien tidak ditemukan.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
