<?php
require_once '../config/Database.php';
require_once '../class/resep.php';
require_once '../class/tarif.php';

class RekamMedis
{
    private $table = "rekam_medis";
    private $conn;
    private $error = "";
    private $id_rekam_medis = "";

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function getError()
    {
        return $this->error;
    }

    public function getIdRekamMedis()
    {
        return $this->id_rekam_medis;
    }

    // Query dasar: rekam medis + kunjungan + pasien + dokter
    private function queryDasar()
    {
        return "SELECT
                    rekam_medis.*,
                    kunjungan.id_pasien,
                    kunjungan.tanggal_kunjungan,
                    kunjungan.nomor_antrean,
                    kunjungan.jenis_kunjungan,
                    kunjungan.status,
                    pasien.nama_pasien,
                    pasien.nomor_rekam_medis,
                    pasien.tanggal_lahir,
                    pasien.jenis_kelamin,
                    dokter.nama_pengguna AS nama_dokter,
                    (SELECT id_pembayaran FROM pembayaran
                        WHERE pembayaran.id_kunjungan = rekam_medis.id_kunjungan) AS id_pembayaran
                FROM $this->table
                INNER JOIN kunjungan ON rekam_medis.id_kunjungan = kunjungan.id_kunjungan
                INNER JOIN pasien ON kunjungan.id_pasien = pasien.id_pasien
                INNER JOIN pengguna AS dokter ON rekam_medis.id_dokter = dokter.id_pengguna";
    }

    private function ambil($where, $tipe, $params, $urut)
    {
        $query = $this->queryDasar() . ($where !== "" ? " WHERE $where" : "") . " ORDER BY $urut";
        $stmt = $this->conn->prepare($query);
        if ($tipe !== "") {
            $stmt->bind_param($tipe, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Menampilkan seluruh rekam medis (atau milik satu dokter)
    public function getAllRekamMedis($id_dokter = "")
    {
        if ($id_dokter !== "") {
            return $this->ambil("rekam_medis.id_dokter = ?", "s", [$id_dokter], "rekam_medis.tanggal_pemeriksaan DESC");
        }
        return $this->ambil("", "", [], "rekam_medis.tanggal_pemeriksaan DESC");
    }

    // Mencari rekam medis berdasarkan nama pasien, nomor rekam medis, atau diagnosis
    public function searchRekamMedis($keyword, $id_dokter = "")
    {
        $keyword = trim($keyword);
        $search = "%" . $keyword . "%";
        $kondisi = "(pasien.nama_pasien LIKE ?
                     OR pasien.nomor_rekam_medis LIKE ?
                     OR rekam_medis.diagnosis LIKE ?)";
        $urut = "rekam_medis.tanggal_pemeriksaan DESC";

        if ($id_dokter !== "") {
            return $this->ambil($kondisi . " AND rekam_medis.id_dokter = ?", "ssss", [$search, $search, $search, $id_dokter], $urut);
        }
        return $this->ambil($kondisi, "sss", [$search, $search, $search], $urut);
    }

    public function getRekamMedisById($id_rekam_medis)
    {
        $hasil = $this->ambil("rekam_medis.id_rekam_medis = ?", "s", [$id_rekam_medis], "rekam_medis.id_rekam_medis");
        return $hasil[0] ?? null;
    }

    public function getRekamMedisByKunjungan($id_kunjungan)
    {
        $hasil = $this->ambil("rekam_medis.id_kunjungan = ?", "s", [$id_kunjungan], "rekam_medis.id_rekam_medis");
        return $hasil[0] ?? null;
    }

    // Riwayat rekam medis seorang pasien (kunjungan sebelumnya)
    public function getRiwayatByPasien($id_pasien, $kecuali_kunjungan = "")
    {
        return $this->ambil(
            "kunjungan.id_pasien = ? AND rekam_medis.id_kunjungan <> ?",
            "ss",
            [$id_pasien, $kecuali_kunjungan],
            "rekam_medis.tanggal_pemeriksaan DESC"
        );
    }

    // Validasi isi rekam medis
    private function validasi($keluhan, $hasil_pemeriksaan, $diagnosis)
    {
        if ($keluhan === '' || $hasil_pemeriksaan === '' || $diagnosis === '') {
            $this->error = "Keluhan, hasil pemeriksaan, dan diagnosis wajib diisi";
            return false;
        }
        return true;
    }

    // Mengubah daftar tindakan pilihan dokter menjadi teks yang disimpan.
    // Hanya tindakan yang ada pada daftar tarif yang diterima.
    private function susunTindakan($daftar)
    {
        if (!is_array($daftar)) {
            $daftar = [];
        }
        $dipilih = [];
        foreach ($daftar as $nama) {
            if (!is_string($nama) || !array_key_exists($nama, Tarif::TINDAKAN)) {
                $this->error = "Tindakan yang dipilih tidak terdaftar";
                return false;
            }
            if (!in_array($nama, $dipilih)) {
                $dipilih[] = $nama;
            }
        }
        return count($dipilih) > 0 ? implode(Tarif::PEMISAH, $dipilih) : '-';
    }

    // Mencatat rekam medis (KF-05). Dapat sekaligus membuat resep.
    // $tindakan = daftar nama tindakan (lihat Tarif::TINDAKAN), $items = [['id_obat' => 'OB001', 'jumlah' => 10], ...]
    // Setelah tersimpan, status kunjungan otomatis menjadi Selesai
    public function createRekamMedis($id_kunjungan, $id_dokter, $keluhan, $hasil_pemeriksaan, $diagnosis, $tindakan, $items = [])
    {
        // Sanitasi Input
        $keluhan = trim($keluhan);
        $hasil_pemeriksaan = trim($hasil_pemeriksaan);
        $diagnosis = trim($diagnosis);
        $tindakan = $this->susunTindakan($tindakan);
        if ($tindakan === false) {
            return false;
        }

        if (!$this->validasi($keluhan, $hasil_pemeriksaan, $diagnosis)) {
            return false;
        }

        // Kunjungan harus milik dokter ini, sedang diperiksa, dan belum punya rekam medis
        $query = "SELECT id_dokter, status FROM kunjungan WHERE id_kunjungan = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_kunjungan);
        $stmt->execute();
        $kunjungan = $stmt->get_result()->fetch_assoc();

        if (!$kunjungan) {
            $this->error = "Data kunjungan tidak ditemukan";
            return false;
        }
        if ($kunjungan['id_dokter'] !== $id_dokter) {
            $this->error = "Kunjungan ini bukan tanggung jawab Anda";
            return false;
        }
        if ($kunjungan['status'] !== 'Sedang Diperiksa') {
            $this->error = "Rekam medis hanya dapat dicatat saat pasien berstatus Sedang Diperiksa";
            return false;
        }
        if ($this->getRekamMedisByKunjungan($id_kunjungan)) {
            $this->error = "Kunjungan ini sudah memiliki rekam medis";
            return false;
        }

        try {
            $this->db->mulaiTransaksi();

            $id_rekam_medis = $this->db->generateId($this->table, 'id_rekam_medis', 'REM');

            $query = "INSERT INTO $this->table
                        (id_rekam_medis, id_kunjungan, id_dokter, tanggal_pemeriksaan, keluhan, hasil_pemeriksaan, diagnosis, tindakan)
                      VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssssss", $id_rekam_medis, $id_kunjungan, $id_dokter, $keluhan, $hasil_pemeriksaan, $diagnosis, $tindakan);
            $stmt->execute();

            // Pemeriksaan selesai
            $stmt = $this->conn->prepare("UPDATE kunjungan SET status = 'Selesai' WHERE id_kunjungan = ?");
            $stmt->bind_param("s", $id_kunjungan);
            $stmt->execute();

            // Resep (opsional)
            $resep = new Resep();
            $ada_resep = false;
            foreach ($items as $item) {
                if (trim($item['id_obat'] ?? '') !== '' || trim((string) ($item['jumlah'] ?? '')) !== '') {
                    $ada_resep = true;
                    break;
                }
            }
            if ($ada_resep) {
                if ($resep->buatResep($id_rekam_medis, $items) === false) {
                    $this->db->batalkanTransaksi();
                    $this->error = $resep->getError();
                    return false;
                }
            }

            $this->db->simpanTransaksi();
            $this->id_rekam_medis = $id_rekam_medis;
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->db->batalkanTransaksi();
            $this->error = "Gagal menyimpan rekam medis";
            return false;
        }
    }

    // Memperbarui rekam medis (hanya oleh dokter pencatat, selama belum dibayar)
    public function updateRekamMedis($id_rekam_medis, $id_dokter, $keluhan, $hasil_pemeriksaan, $diagnosis, $tindakan)
    {
        $keluhan = trim($keluhan);
        $hasil_pemeriksaan = trim($hasil_pemeriksaan);
        $diagnosis = trim($diagnosis);
        $tindakan = $this->susunTindakan($tindakan);
        if ($tindakan === false) {
            return false;
        }

        if (!$this->validasi($keluhan, $hasil_pemeriksaan, $diagnosis)) {
            return false;
        }

        $rm = $this->getRekamMedisById($id_rekam_medis);
        if (!$rm) {
            $this->error = "Rekam medis tidak ditemukan";
            return false;
        }
        if ($rm['id_dokter'] !== $id_dokter) {
            $this->error = "Rekam medis ini dicatat oleh dokter lain";
            return false;
        }
        if (!empty($rm['id_pembayaran'])) {
            $this->error = "Rekam medis tidak dapat diubah karena kunjungan sudah dibayar";
            return false;
        }

        try {
            $query = "UPDATE $this->table
                      SET keluhan = ?, hasil_pemeriksaan = ?, diagnosis = ?, tindakan = ?
                      WHERE id_rekam_medis = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssss", $keluhan, $hasil_pemeriksaan, $diagnosis, $tindakan, $id_rekam_medis);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal mengubah rekam medis";
            return false;
        }
    }
}
?>
