<?php
class Control {

    // Memastikan pengguna sudah login
    public function cekLogin() {
        if (!isset($_SESSION['username'])) {
            header("Location: ../page/login.php");
            exit();
        }
    }

    // Mengecek apakah role pengguna termasuk role yang diizinkan
    public function isAllowed($allowedRoles) {
        return isset($_SESSION['role']) && in_array($_SESSION['role'], $allowedRoles);
    }

    // Membatasi akses halaman berdasarkan role.
    // Mengembalikan false jika ditolak, sehingga halaman cukup memakai:
    // if (!$control->aksesHalaman([...])) { return; }
    public function aksesHalaman($allowedRoles) {
        $this->cekLogin();
        if (!$this->isAllowed($allowedRoles)) {
            $this->alert('error', 'Akses Ditolak', 'Anda tidak memiliki izin untuk mengakses halaman ini', 'dashboard.php?page=home');
            return false;
        }
        return true;
    }

    // Membatasi akses file export (tanpa dashboard)
    public function aksesExport($allowedRoles) {
        $this->cekLogin();
        if (!$this->isAllowed($allowedRoles)) {
            http_response_code(403);
            exit("Akses ditolak. Anda tidak memiliki izin untuk membuka halaman ini.");
        }
    }

    // Menampilkan notifikasi SweetAlert lalu pindah ke halaman tujuan.
    // json_encode dipakai agar teks aman dimasukkan ke dalam JavaScript
    public function alert($icon, $judul, $pesan, $url) {
        $opsi = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        echo "<script>window.onload = function() {showAlert("
            . json_encode($icon, $opsi) . ", "
            . json_encode($judul, $opsi) . ", "
            . json_encode($pesan, $opsi) . ", "
            . json_encode($url, $opsi) . ")};</script>";
    }

    // Langsung pindah halaman (tanpa notifikasi)
    public function pindah($url) {
        echo "<script>window.location.href = " . json_encode($url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ";</script>";
    }

    // Mengambil nilai $_GET sebagai teks (kosong jika tidak ada / bukan teks)
    public function get($kunci) {
        return (isset($_GET[$kunci]) && is_string($_GET[$kunci])) ? trim($_GET[$kunci]) : '';
    }

    // Mengambil nilai $_POST sebagai teks. Password jangan di-trim ($trim = false)
    public function post($kunci, $trim = true) {
        if (!isset($_POST[$kunci]) || !is_string($_POST[$kunci])) {
            return '';
        }
        return $trim ? trim($_POST[$kunci]) : $_POST[$kunci];
    }

    // Mengambil array dari $_POST (misalnya daftar obat pada resep)
    public function postArray($kunci) {
        return (isset($_POST[$kunci]) && is_array($_POST[$kunci])) ? $_POST[$kunci] : [];
    }

    public function idLogin() {
        return $_SESSION['id_pengguna'] ?? '';
    }
}
