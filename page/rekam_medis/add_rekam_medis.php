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
require_once '../class/kunjungan.php';
require_once '../class/rekam_medis.php';
require_once '../class/obat.php';
require_once '../class/tarif.php';
require_once '../class/page.php';

$kunjungan = new Kunjungan();
$rekamMedis = new RekamMedis();
$obat = new Obat();
$pageView = new Page();

$id_kunjungan = $control->get('id_kunjungan');
$dataKunjungan = $kunjungan->getKunjunganById($id_kunjungan);

// Kunjungan harus milik dokter ini, sedang diperiksa, dan belum punya rekam medis
if (!$dataKunjungan || $dataKunjungan['id_dokter'] !== $_SESSION['id_pengguna']) {
    $control->alert('error', 'Gagal', 'Data kunjungan tidak ditemukan atau bukan tanggung jawab Anda', 'dashboard.php?page=kunjungan');
    return;
}
if (!empty($dataKunjungan['id_rekam_medis'])) {
    $control->pindah('dashboard.php?page=detail_rekam_medis&id_rekam_medis=' . urlencode($dataKunjungan['id_rekam_medis']));
    return;
}
if ($dataKunjungan['status'] !== 'Sedang Diperiksa') {
    $control->alert('error', 'Gagal', 'Klik tombol Periksa pada antrean terlebih dahulu', 'dashboard.php?page=kunjungan');
    return;
}

$dataObat = $obat->getAllObat();
$riwayat = $rekamMedis->getRiwayatByPasien($dataKunjungan['id_pasien'], $id_kunjungan);

// Nilai awal form
$keluhan = "";
$hasil_pemeriksaan = "";
$diagnosis = "";
$tindakan = [];
$id_obat_arr = [];
$jumlah_arr = [];
$pesan_error = "";

// Proses Simpan Rekam Medis (+ resep)
if (isset($_POST['add_rekam_medis'])) {
    $keluhan = $control->post('keluhan');
    $hasil_pemeriksaan = $control->post('hasil_pemeriksaan');
    $diagnosis = $control->post('diagnosis');
    $tindakan = $control->postArray('tindakan');
    $id_obat_arr = $control->postArray('id_obat');
    $jumlah_arr = $control->postArray('jumlah');

    $items = [];
    foreach ($id_obat_arr as $i => $idObat) {
        $items[] = [
            'id_obat' => is_string($idObat) ? $idObat : '',
            'jumlah'  => (isset($jumlah_arr[$i]) && is_string($jumlah_arr[$i])) ? $jumlah_arr[$i] : '',
        ];
    }

    $eksekusi = $rekamMedis->createRekamMedis(
        $id_kunjungan,
        $_SESSION['id_pengguna'],
        $keluhan,
        $hasil_pemeriksaan,
        $diagnosis,
        $tindakan,
        $items
    );

    if ($eksekusi) {
        $control->alert(
            'success',
            'Berhasil',
            'Rekam medis berhasil disimpan',
            'dashboard.php?page=detail_rekam_medis&id_rekam_medis=' . urlencode($rekamMedis->getIdRekamMedis())
        );
    } else {
        $pesan_error = $rekamMedis->getError();
    }
}

// Minimal tampil satu baris resep kosong
if (count($id_obat_arr) === 0) {
    $id_obat_arr = [""];
    $jumlah_arr = [""];
}
$umur = (new DateTime($dataKunjungan['tanggal_kunjungan']))->format('Y');
?>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Pemeriksaan Pasien</h3>
            <small class="text-muted">Catat hasil pemeriksaan, diagnosis, tindakan, dan resep obat</small>
        </div>
        <span class="badge bg-primary fs-6">Antrean <?= htmlspecialchars($dataKunjungan['nomor_antrean']) ?></span>
    </div>

    <!-- Identitas pasien -->
    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="info-label">Nama Pasien</div>
                    <div class="info-value"><?= htmlspecialchars($dataKunjungan['nama_pasien']) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="info-label">Nomor Rekam Medis</div>
                    <div class="info-value"><?= htmlspecialchars($dataKunjungan['nomor_rekam_medis']) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="info-label">Jenis Kunjungan</div>
                    <div class="info-value mb-0"><?= htmlspecialchars($dataKunjungan['jenis_kunjungan']) ?></div>
                </div>
            </div>
            <a href="?page=detail_pasien&id_pasien=<?= urlencode($dataKunjungan['id_pasien']) ?>" target="_blank"
                class="small">Lihat detail pasien</a>
        </div>
    </div>

    <!-- Riwayat rekam medis sebelumnya -->
    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-clock-history"></i> Riwayat Pemeriksaan Sebelumnya
        </div>
        <div class="card-body">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Dokter</th>
                        <th>Keluhan</th>
                        <th>Diagnosis</th>
                        <th width="70" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($riwayat) > 0) { ?>
                        <?php foreach ($riwayat as $row) { ?>
                            <tr>
                                <td><?= $pageView->tanggal($row['tanggal_pemeriksaan']) ?></td>
                                <td><?= htmlspecialchars($row['nama_dokter']) ?></td>
                                <td><?= htmlspecialchars($row['keluhan']) ?></td>
                                <td><?= htmlspecialchars($row['diagnosis']) ?></td>
                                <td class="text-center">
                                    <a href="?page=detail_rekam_medis&id_rekam_medis=<?= urlencode($row['id_rekam_medis']) ?>"
                                        target="_blank" class="btn btn-info btn-sm text-white"><i class="bi bi-eye"></i></a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Belum ada riwayat pemeriksaan.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h5 class="mb-0">Form Rekam Medis</h5>
        </div>

        <div class="card-body">

            <?php if ($pesan_error != "") { ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
            <?php } ?>

            <form action="dashboard.php?page=add_rekam_medis&id_kunjungan=<?= urlencode($id_kunjungan) ?>" method="POST">

                <div class="mb-3">
                    <label class="form-label">Keluhan</label>
                    <textarea name="keluhan" class="form-control" rows="2" placeholder="Keluhan yang disampaikan pasien"
                        required><?= htmlspecialchars($keluhan) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Hasil Pemeriksaan</label>
                    <textarea name="hasil_pemeriksaan" class="form-control" rows="3"
                        placeholder="Hasil pemeriksaan fisik / penunjang" required><?= htmlspecialchars($hasil_pemeriksaan) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Diagnosis</label>
                    <textarea name="diagnosis" class="form-control" rows="2" placeholder="Diagnosis penyakit"
                        required><?= htmlspecialchars($diagnosis) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Tindakan <small class="text-muted">(opsional, biaya masuk otomatis ke pembayaran)</small></label>
                    <div class="row">
                        <?php foreach (Tarif::TINDAKAN as $namaTindakan => $hargaTindakan) { ?>
                            <div class="col-md-4 col-lg-3 mb-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="tindakan[]"
                                        id="tdk_<?= md5($namaTindakan) ?>" value="<?= htmlspecialchars($namaTindakan) ?>"
                                        <?= in_array($namaTindakan, $tindakan) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="tdk_<?= md5($namaTindakan) ?>">
                                        <?= htmlspecialchars($namaTindakan) ?>
                                        <small class="text-muted">(<?= $pageView->rupiah($hargaTindakan) ?>)</small>
                                    </label>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <hr>

                <!-- Resep obat (opsional) -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-capsule"></i> Resep Obat <small class="text-muted fw-normal">(opsional)</small></h6>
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
                    <a href="?page=kunjungan" class="btn btn-secondary">Kembali</a>

                    <button type="submit" name="add_rekam_medis" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Simpan Rekam Medis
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
