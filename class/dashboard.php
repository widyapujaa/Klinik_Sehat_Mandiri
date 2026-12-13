<?php
require_once '../config/Database.php';
require_once '../class/obat.php';

class Dashboard
{
    private $conn;

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    // Menjalankan query COUNT/SUM sederhana dan mengembalikan satu angka
    private function hitung($query, $tipe = "", $params = [])
    {
        $stmt = $this->conn->prepare($query);
        if ($tipe !== "") {
            $stmt->bind_param($tipe, ...$params);
        }
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_assoc();
        return (int) $baris['total'];
    }

    public function totalPasien()
    {
        return $this->hitung("SELECT COUNT(*) AS total FROM pasien");
    }

    public function totalPengguna()
    {
        return $this->hitung("SELECT COUNT(*) AS total FROM pengguna");
    }

    public function totalObat()
    {
        return $this->hitung("SELECT COUNT(*) AS total FROM obat");
    }

    // Jumlah kunjungan hari ini. Jika $id_dokter diisi, hanya milik dokter tersebut.
    // Jika $status diisi, hanya yang berstatus tersebut.
    public function kunjunganHariIni($id_dokter = "", $status = "")
    {
        $query = "SELECT COUNT(*) AS total FROM kunjungan WHERE DATE(tanggal_kunjungan) = CURDATE()";
        $tipe = "";
        $params = [];
        if ($id_dokter !== "") {
            $query .= " AND id_dokter = ?";
            $tipe .= "s";
            $params[] = $id_dokter;
        }
        if ($status !== "") {
            $query .= " AND status = ?";
            $tipe .= "s";
            $params[] = $status;
        }
        return $this->hitung($query, $tipe, $params);
    }

    public function kunjunganBulanIni()
    {
        return $this->hitung("SELECT COUNT(*) AS total FROM kunjungan
                              WHERE DATE_FORMAT(tanggal_kunjungan, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
    }

    // Jumlah resep yang memiliki obat dengan status tertentu (Menunggu / Diproses)
    public function resepDenganStatus($status)
    {
        return $this->hitung("SELECT COUNT(DISTINCT id_resep) AS total FROM detail_resep WHERE status_resep = ?", "s", [$status]);
    }

    public function totalStokMenipis()
    {
        return $this->hitung("SELECT COUNT(*) AS total FROM obat WHERE stok_obat <= ?", "i", [Obat::STOK_MINIMUM]);
    }

    // Kunjungan selesai yang belum dibayar
    public function perluDibayar()
    {
        return $this->hitung("SELECT COUNT(*) AS total FROM kunjungan
                              WHERE status = 'Selesai'
                                AND NOT EXISTS (SELECT 1 FROM pembayaran WHERE pembayaran.id_kunjungan = kunjungan.id_kunjungan)");
    }

    public function transaksiHariIni()
    {
        return $this->hitung("SELECT COUNT(*) AS total FROM pembayaran WHERE DATE(tanggal_pembayaran) = CURDATE()");
    }

    public function pendapatanHariIni()
    {
        return $this->hitung("SELECT COALESCE(SUM(total_pembayaran), 0) AS total FROM pembayaran
                              WHERE DATE(tanggal_pembayaran) = CURDATE()");
    }

    public function pendapatanBulanIni()
    {
        return $this->hitung("SELECT COALESCE(SUM(total_pembayaran), 0) AS total FROM pembayaran
                              WHERE DATE_FORMAT(tanggal_pembayaran, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
    }

    // Antrean hari ini (maksimal 8), untuk tabel ringkas di dashboard
    public function antreanHariIni($id_dokter = "")
    {
        $query = "SELECT kunjungan.nomor_antrean, kunjungan.jenis_kunjungan, kunjungan.status,
                         pasien.nama_pasien, pasien.nomor_rekam_medis,
                         dokter.nama_pengguna AS nama_dokter
                  FROM kunjungan
                  INNER JOIN pasien ON kunjungan.id_pasien = pasien.id_pasien
                  INNER JOIN pengguna AS dokter ON kunjungan.id_dokter = dokter.id_pengguna
                  WHERE DATE(kunjungan.tanggal_kunjungan) = CURDATE()";
        if ($id_dokter !== "") {
            $query .= " AND kunjungan.id_dokter = ?";
        }
        $query .= " ORDER BY FIELD(kunjungan.status, 'Sedang Diperiksa', 'Menunggu', 'Selesai', 'Batal'),
                             kunjungan.tanggal_kunjungan ASC
                    LIMIT 8";
        $stmt = $this->conn->prepare($query);
        if ($id_dokter !== "") {
            $stmt->bind_param("s", $id_dokter);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Daftar obat dengan stok menipis
    public function getStokMenipis()
    {
        $obat = new Obat();
        return $obat->getStokMenipis();
    }
}
?>
