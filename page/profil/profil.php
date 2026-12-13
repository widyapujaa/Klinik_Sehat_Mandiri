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

$dataProfil = $pengguna->getPenggunaById($_SESSION['id_pengguna']);
if (!$dataProfil) {
    $control->alert('error', 'Gagal', 'Data pengguna tidak ditemukan', 'logout.php');
    return;
}
?>

<div class="container-fluid p-4">

    <div class="mb-4">
        <h3 class="fw-bold mb-0">Profil Saya</h3>
        <small class="text-muted">Informasi akun yang sedang digunakan</small>
    </div>

    <div class="card shadow-sm border-0 rounded-4" style="max-width:640px;">
        <div class="card-body">

            <div class="info-label">Nama Lengkap</div>
            <div class="info-value"><?= htmlspecialchars($dataProfil['nama_pengguna']) ?></div>

            <div class="info-label">Username</div>
            <div class="info-value"><?= htmlspecialchars($dataProfil['username']) ?></div>

            <div class="info-label">Peran</div>
            <div class="info-value"><?= htmlspecialchars($dataProfil['jenis_pengguna']) ?></div>

            <a href="?page=edit_profil" class="btn btn-warning">
                <i class="bi bi-pencil-square"></i> Edit Profil / Ganti Password
            </a>
        </div>
    </div>
</div>
