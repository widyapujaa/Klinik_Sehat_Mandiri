<?php
require_once '../config/Database.php';

class Pasien
{
    private $table = "pasien";
    private $conn;
    private $error = "";
    private $dataGanda = [];

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function getError()
    {
        return $this->error;
    }

    // Daftar pasien yang dicurigai sebagai data ganda (hasil createPasien)
    public function getDataGanda()
    {
        return $this->dataGanda;
    }

    // Menampilkan Semua Data Pasien
    public function getAllPasien()
    {
        $query = "SELECT * FROM $this->table ORDER BY nama_pasien ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mencari pasien berdasarkan nomor rekam medis, NIK, atau nama
    public function searchPasien($keyword)
    {
        $keyword = trim($keyword);

        $query = "SELECT * FROM $this->table
                  WHERE nomor_rekam_medis LIKE ?
                     OR nik LIKE ?
                     OR nama_pasien LIKE ?
                  ORDER BY nama_pasien ASC";
        $stmt = $this->conn->prepare($query);
        $search = "%" . $keyword . "%";
        $stmt->bind_param("sss", $search, $search, $search);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mengambil Data Berdasarkan ID
    public function getPasienById($id_pasien)
    {
        $query = "SELECT * FROM $this->table WHERE id_pasien = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_pasien);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Mengambil data pasien berdasarkan NIK
    public function getPasienByNik($nik, $kecuali_id = "")
    {
        $query = "SELECT * FROM $this->table WHERE nik = ? AND id_pasien <> ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $nik, $kecuali_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Mencari pasien lain dengan nama dan tanggal lahir yang sama
    // (kemungkinan data ganda)
    public function cekKemungkinanGanda($nama_pasien, $tanggal_lahir, $kecuali_id = "")
    {
        $query = "SELECT * FROM $this->table
                  WHERE LOWER(nama_pasien) = LOWER(?)
                    AND tanggal_lahir = ?
                    AND id_pasien <> ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $nama_pasien, $tanggal_lahir, $kecuali_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Validasi data pasien (dipakai saat tambah dan ubah)
    private function validasi($nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon)
    {
        if ($nik === '' || $nama_pasien === '' || $tanggal_lahir === '' || $jenis_kelamin === '' || $alamat === '' || $nomor_telepon === '') {
            $this->error = "Semua field wajib diisi";
            return false;
        }
        if (!preg_match('/^[0-9]{16}$/', $nik)) {
            $this->error = "NIK harus berupa 16 digit angka";
            return false;
        }
        if (strlen($nama_pasien) > 100) {
            $this->error = "Nama pasien maksimal 100 karakter";
            return false;
        }
        $tgl = DateTime::createFromFormat('Y-m-d', $tanggal_lahir);
        if (!$tgl || $tgl->format('Y-m-d') !== $tanggal_lahir) {
            $this->error = "Format tanggal lahir tidak valid";
            return false;
        }
        if ($tanggal_lahir > date('Y-m-d')) {
            $this->error = "Tanggal lahir tidak boleh lebih dari hari ini";
            return false;
        }
        if (!in_array($jenis_kelamin, ['Laki-laki', 'Perempuan'])) {
            $this->error = "Jenis kelamin tidak valid";
            return false;
        }
        if (!preg_match('/^[0-9]{8,15}$/', $nomor_telepon)) {
            $this->error = "Nomor telepon harus berupa angka 8 sampai 15 digit";
            return false;
        }
        return true;
    }

    // Menambahkan Pasien Baru (KF-03)
    // Nomor rekam medis dibuat otomatis dan unik.
    // Jika terdeteksi kemungkinan data ganda dan $abaikan_ganda = false,
    // data tidak disimpan dan daftar pasien serupa dapat diambil lewat getDataGanda()
    public function createPasien($nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon, $abaikan_ganda = false)
    {
        // Sanitasi Input
        $nik = trim($nik);
        $nama_pasien = trim($nama_pasien);
        $tanggal_lahir = trim($tanggal_lahir);
        $alamat = trim($alamat);
        $nomor_telepon = trim($nomor_telepon);

        if (!$this->validasi($nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon)) {
            return false;
        }

        // Deteksi data ganda berdasarkan NIK (pasti ganda)
        $pasienNik = $this->getPasienByNik($nik);
        if ($pasienNik) {
            $this->error = "NIK sudah terdaftar atas nama " . $pasienNik['nama_pasien'] . " (No. RM " . $pasienNik['nomor_rekam_medis'] . ")";
            return false;
        }

        // Deteksi kemungkinan data ganda berdasarkan nama + tanggal lahir
        if (!$abaikan_ganda) {
            $this->dataGanda = $this->cekKemungkinanGanda($nama_pasien, $tanggal_lahir);
            if (count($this->dataGanda) > 0) {
                $this->error = "Terdeteksi kemungkinan data ganda";
                return false;
            }
        }

        try {
            $this->db->mulaiTransaksi();

            $id_pasien = $this->db->generateId($this->table, 'id_pasien', 'PS');
            // Nomor rekam medis, contoh: RM-000001
            $nomor_rekam_medis = $this->db->generateId($this->table, 'nomor_rekam_medis', 'RM-', 6);

            $query = "INSERT INTO $this->table
                        (id_pasien, nomor_rekam_medis, nik, nama_pasien, tanggal_lahir, jenis_kelamin, alamat, nomor_telepon)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ssssssss", $id_pasien, $nomor_rekam_medis, $nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon);
            $stmt->execute();

            $this->db->simpanTransaksi();
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->db->batalkanTransaksi();
            $this->error = "Gagal menyimpan data pasien";
            return false;
        }
    }

    // Update Data Pasien (nomor rekam medis tidak dapat diubah)
    public function updatePasien($id_pasien, $nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon)
    {
        $nik = trim($nik);
        $nama_pasien = trim($nama_pasien);
        $tanggal_lahir = trim($tanggal_lahir);
        $alamat = trim($alamat);
        $nomor_telepon = trim($nomor_telepon);

        if (!$this->validasi($nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon)) {
            return false;
        }

        $pasienNik = $this->getPasienByNik($nik, $id_pasien);
        if ($pasienNik) {
            $this->error = "NIK sudah dipakai pasien lain: " . $pasienNik['nama_pasien'] . " (No. RM " . $pasienNik['nomor_rekam_medis'] . ")";
            return false;
        }

        try {
            $query = "UPDATE $this->table
                      SET nik = ?, nama_pasien = ?, tanggal_lahir = ?, jenis_kelamin = ?, alamat = ?, nomor_telepon = ?
                      WHERE id_pasien = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssssss", $nik, $nama_pasien, $tanggal_lahir, $jenis_kelamin, $alamat, $nomor_telepon, $id_pasien);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal mengubah data pasien";
            return false;
        }
    }

    // Hapus Data Pasien (hanya jika belum pernah berkunjung)
    public function deletePasien($id_pasien)
    {
        if ($this->cekRelasiKunjungan($id_pasien) > 0) {
            $this->error = "Pasien tidak dapat dihapus karena sudah memiliki riwayat kunjungan";
            return false;
        }
        try {
            $query = "DELETE FROM $this->table WHERE id_pasien = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $id_pasien);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal menghapus data pasien";
            return false;
        }
    }

    // Mengecek apakah pasien sudah memiliki kunjungan
    public function cekRelasiKunjungan($id_pasien)
    {
        $query = "SELECT id_pasien FROM kunjungan WHERE id_pasien = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_pasien);
        $stmt->execute();
        return $stmt->get_result()->num_rows;
    }

    // Mengecek apakah pasien pernah terdaftar pada antrean seorang dokter ("dokter terkait").
    // Dokter hanya boleh melihat data pasien yang menjadi tanggung jawabnya (SKPL, Control 5c)
    public function adalahPasienDokter($id_pasien, $id_dokter)
    {
        $query = "SELECT id_kunjungan FROM kunjungan WHERE id_pasien = ? AND id_dokter = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $id_pasien, $id_dokter);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }
}
?>
