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
require_once '../class/resep.php';
require_once '../class/obat.php';
require_once '../class/page.php';

$rekamMedis = new RekamMedis();
$resep = new Resep();
$obat = new Obat();
$pageView = new Page();

$id_rekam_medis = $control->get('id_rekam_medis');
$dataRM = $rekamMedis->getRekamMedisById($id_rekam_medis);

if (!$dataRM || $dataRM['id_dokter'] !== $_SESSION['id_pengguna']) {
    $control->alert('error', 'Gagal', 'Rekam medis tidak ditemukan atau dicatat oleh dokter lain', 'dashboard.php?page=rekam_medis');
    return;
}
if (!empty($dataRM['id_pembayaran'])) {
    $control->alert('error', 'Gagal', 'Resep tidak dapat ditambahkan karena kunjungan sudah dibayar', 'dashboard.php?page=detail_rekam_medis&id_rekam_medis=' . urlencode($id_rekam_medis));
    return;
}

$dataObat = $obat->getAllObat();
$id_obat_arr = [];
$jumlah_arr = [];
$pesan_error = "";

// Proses Tambah Resep
if (isset($_POST['add_resep'])) {
    $id_obat_arr = $control->postArray('id_obat');
    $jumlah_arr = $control->postArray('jumlah');

    $items = [];
    foreach ($id_obat_arr as $i => $idObat) {
        $items[] = [
            'id_obat' => is_string($idObat) ? $idObat : '',
            'jumlah'  => (isset($jumlah_arr[$i]) && is_string($jumlah_arr[$i])) ? $jumlah_arr[$i] : '',
        ];
    }

    $eksekusi = $resep->tambahResep($id_rekam_medis, $_SESSION['id_pengguna'], $items);

    if ($eksekusi) {
        $control->alert('success', 'Berhasil', 'Resep berhasil ditambahkan', 'dashboard.php?page=detail_rekam_medis&id_rekam_medis=' . urlencode($id_rekam_medis));
    } else {
        $pesan_error = $resep->getError();
    }
}

if (count($id_obat_arr) === 0) {
    $id_obat_arr = [""];
    $jumlah_arr = [""];
}
?>

<div class="container-fluid p-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h4 class="mb-0">Tambah Resep</h4>
            <small class="text-muted">
                <?= htmlspecialchars($dataRM['nama_pasien']) ?> &middot;
                <?= htmlspecialchars($dataRM['nomor_rekam_medis']) ?> &middot;
                Diagnosis: <?= htmlspecialchars($dataRM['diagnosis']) ?>
            </small>
        </div>

        <div class="card-body">

            <?php if ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=add_resep&id_rekam_medis=<?= urlencode($id_rekam_medis) ?>" method="POST">

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-capsule"></i> Daftar Obat</h6>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="tambahBaris()">
                        <i class="bi bi-plus-circle"></i> Tambah Obat
                    </button>
                </div>

                <table class="table align-middle" id="tabelResep">
                    <thead class="table-light">
                        <tr>
                            <th>Obat</th>
                            <th width="160">Jumlah</th>
                            <th width="60"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($id_obat_arr as $i => $idObat) { ?>
                            <tr>
                                <td>
                                    <select name="id_obat[]" class="form-select">
                                        <option value="">-- Pilih Obat --</option>
                                        <?php foreach ($dataObat as $o) { ?>
                                            <option value="<?= htmlspecialchars($o['id_obat']) ?>"
                                                <?= $idObat === $o['id_obat'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($o['nama_obat']) ?> (stok <?= $o['stok_obat'] ?> <?= htmlspecialchars($o['satuan_obat']) ?>)
                                            </option>
                                        <?php } ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="jumlah[]" class="form-control" min="1" placeholder="Jumlah"
                                        value="<?= htmlspecialchars(is_string($jumlah_arr[$i] ?? '') ? ($jumlah_arr[$i] ?? '') : '') ?>">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="hapusBaris(this)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <div class="d-flex justify-content-end gap-2">
                    <a href="?page=detail_rekam_medis&id_rekam_medis=<?= urlencode($id_rekam_medis) ?>" class="btn btn-secondary">Kembali</a>

                    <button type="submit" name="add_resep" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Simpan Resep
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
// Menambah baris obat baru pada tabel resep
function tambahBaris() {
    const tbody = document.querySelector("#tabelResep tbody");
    const baris = tbody.rows[0].cloneNode(true);
    baris.querySelector("select").value = "";
    baris.querySelector("input").value = "";
    tbody.appendChild(baris);
}

// Menghapus baris obat (minimal tersisa satu baris)
function hapusBaris(tombol) {
    const tbody = document.querySelector("#tabelResep tbody");
    if (tbody.rows.length > 1) {
        tombol.closest("tr").remove();
    } else {
        tbody.rows[0].querySelector("select").value = "";
        tbody.rows[0].querySelector("input").value = "";
    }
}
</script>
