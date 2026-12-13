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
require_once '../class/page.php';

// Membuat object Obat
$obat = new Obat();
$pageView = new Page();

// Keyword pencarian
$keyword = $control->get('keyword');

// Proses Hapus Data Obat
if (isset($_GET['delete_obat'])) {

    $id_obat = $control->get('id_obat');

    if ($obat->deleteObat($id_obat)) {
        $control->alert('success', 'Berhasil', 'Berhasil Menghapus Obat', 'dashboard.php?page=obat');
    } else {
        $control->alert('error', 'Gagal', $obat->getError(), 'dashboard.php?page=obat');
    }
}

// Mengambil data obat (dengan atau tanpa pencarian)
if ($keyword != "") {
    $data = $obat->searchObat($keyword);
} else {
    $data = $obat->getAllObat();
}

$stokMenipis = $obat->getStokMenipis();

// Nomor urut tabel
$no = 1;
?>

<div class="container-fluid p-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-0">Data Obat</h3>
            <small class="text-muted">Kelola data obat dan stok</small>
        </div>

        <div class="d-flex align-items-center">
            <!-- Tombol Tambah Obat -->
            <a href="?page=add_obat" class="btn btn-success me-3">
                <i class="bi bi-plus-circle"></i>
                Tambah Obat
            </a>

            <!-- Tombol Export PDF -->
            <a href="../export/export_obat.php" target="_blank" class="btn btn-danger me-3">
                <i class="bi bi-file-earmark-pdf"></i>
                Export PDF
            </a>

            <!-- Form Search -->
            <form method="GET" class="position-relative">

                <input type="hidden" name="page" value="obat">

                <input type="text" name="keyword" data-autosubmit class="form-control ps-5 pe-5"
                    placeholder="Cari nama / jenis obat..." autocomplete="off"
                    value="<?= htmlspecialchars($keyword); ?>" style="width:260px;border-radius:20px;">

                <i class="bi bi-search position-absolute"
                    style="left:18px;top:50%;transform:translateY(-50%);color:#6c757d;"></i>

                <?php if ($keyword != "") { ?>
                    <a href="?page=obat" class="position-absolute text-decoration-none"
                        style="right:15px;top:50%;transform:translateY(-50%);color:#999;font-size:18px;">
                        &times;
                    </a>
                <?php } ?>
            </form>
        </div>
    </div>

    <?php if (count($stokMenipis) > 0) { ?>
        <!-- Peringatan stok minimum -->
        <div class="alert alert-warning">
            <b><i class="bi bi-exclamation-triangle-fill"></i> Stok menipis (&le; <?= Obat::STOK_MINIMUM ?>):</b>
            <?php
            $teks = [];
            foreach ($stokMenipis as $s) {
                $teks[] = htmlspecialchars($s['nama_obat']) . ' (' . $s['stok_obat'] . ')';
            }
            echo implode(', ', $teks);
            ?>
        </div>
    <?php } ?>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body">

            <!-- Tabel Daftar Obat -->
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="60">No</th>
                        <th>Nama Obat</th>
                        <th>Jenis</th>
                        <th>Satuan</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th width="130" class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($data) > 0) { ?>
                        <?php foreach ($data as $row) { ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><b><?= htmlspecialchars($row['nama_obat']); ?></b></td>
                                <td><?= htmlspecialchars($row['jenis_obat']); ?></td>
                                <td><?= htmlspecialchars($row['satuan_obat']); ?></td>
                                <td><?= $pageView->rupiah($row['harga_obat']); ?></td>
                                <td>
                                    <?= (int) $row['stok_obat']; ?>
                                    <?php if ($row['stok_obat'] <= Obat::STOK_MINIMUM) { ?>
                                        <span class="badge bg-danger">Menipis</span>
                                    <?php } ?>
                                </td>
                                <td class="text-center">
                                    <a href="?page=edit_obat&id_obat=<?= urlencode($row['id_obat']); ?>"
                                        class="btn btn-warning btn-sm" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <!-- Konfirmasi sebelum menghapus obat -->
                                    <a onclick="showConfirm(
                                        'warning',
                                        'Peringatan!',
                                        'Apakah kamu yakin ingin menghapus obat ini?',
                                        '?page=obat&delete_obat&id_obat=<?= urlencode($row['id_obat']); ?>'
                                    )" class="btn btn-danger btn-sm" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Data obat tidak ditemukan.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
