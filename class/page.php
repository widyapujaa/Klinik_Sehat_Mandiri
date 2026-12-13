<?php
class Page {

    // Daftar halaman yang dapat dibuka lewat dashboard.php?page=xxx
    private $daftarPage = [
        "home"               => "../page/home.php",

        "pengguna"           => "../page/pengguna/pengguna.php",
        "add_pengguna"       => "../page/pengguna/add_pengguna.php",
        "edit_pengguna"      => "../page/pengguna/edit_pengguna.php",

        "pasien"             => "../page/pasien/pasien.php",
        "add_pasien"         => "../page/pasien/add_pasien.php",
        "edit_pasien"        => "../page/pasien/edit_pasien.php",
        "detail_pasien"      => "../page/pasien/detail_pasien.php",

        "kunjungan"          => "../page/kunjungan/kunjungan.php",
        "add_kunjungan"      => "../page/kunjungan/add_kunjungan.php",

        "rekam_medis"        => "../page/rekam_medis/rekam_medis.php",
        "add_rekam_medis"    => "../page/rekam_medis/add_rekam_medis.php",
        "edit_rekam_medis"   => "../page/rekam_medis/edit_rekam_medis.php",
        "detail_rekam_medis" => "../page/rekam_medis/detail_rekam_medis.php",
        "add_resep"          => "../page/rekam_medis/add_resep.php",

        "obat"               => "../page/obat/obat.php",
        "add_obat"           => "../page/obat/add_obat.php",
        "edit_obat"          => "../page/obat/edit_obat.php",

        "resep"              => "../page/resep/resep.php",

        "pembayaran"         => "../page/pembayaran/pembayaran.php",
        "add_pembayaran"     => "../page/pembayaran/add_pembayaran.php",
        "detail_pembayaran"  => "../page/pembayaran/detail_pembayaran.php",

        "laporan"            => "../page/laporan/laporan.php",

        "profil"             => "../page/profil/profil.php",
        "edit_profil"        => "../page/profil/edit_profil.php",
    ];

    // Memuat halaman sesuai parameter page
    public function loadPage($page) {
        if (isset($this->daftarPage[$page])) {
            include $this->daftarPage[$page];
        } else {
            include $this->daftarPage["home"];
        }
    }

    // Memberi class "active" pada menu sidebar.
    // $page dapat berupa satu nama halaman atau daftar halaman terkait
    public function activePage($page) {
        $halamanAktif = $_GET['page'] ?? 'home';
        $daftar = is_array($page) ? $page : [$page];
        return in_array($halamanAktif, $daftar) ? "active" : "";
    }

    // Format Rupiah, contoh: Rp 1.500.000
    public function rupiah($angka) {
        return "Rp " . number_format((float) $angka, 0, ',', '.');
    }

    // Format tanggal dan waktu, contoh: 08-12-2026 14:30
    public function tanggalWaktu($datetime) {
        if (empty($datetime)) {
            return "-";
        }
        return date("d-m-Y H:i", strtotime($datetime));
    }

    public function tanggal($tanggal) {
        if (empty($tanggal)) {
            return "-";
        }
        return date("d-m-Y", strtotime($tanggal));
    }

    // Badge berwarna untuk status kunjungan / resep / pembayaran
    public function badge($status) {
        $warna = [
            "Menunggu"         => "bg-warning text-dark",
            "Sedang Diperiksa" => "bg-primary",
            "Selesai"          => "bg-success",
            "Batal"            => "bg-danger",
            "Diproses"         => "bg-info text-dark",
            "Diserahkan"       => "bg-success",
            "Lunas"            => "bg-success",
            "Belum Dibayar"    => "bg-warning text-dark",
        ];
        $kelas = $warna[$status] ?? "bg-secondary";
        return "<span class='badge $kelas'>" . htmlspecialchars($status) . "</span>";
    }
}
