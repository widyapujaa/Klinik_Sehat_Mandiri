<?php
require_once '../config/Database.php';

class Obat
{
    // Batas minimum stok obat. Obat dengan stok <= batas ini diberi peringatan
    const STOK_MINIMUM = 10;

    // Jenis obat sesuai kamus data KD-06
    const JENIS = ['Obat Bebas', 'Obat Bebas Terbatas', 'Obat Keras'];

    private $table = "obat";
    private $conn;
    private $error = "";

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function getError()
    {
        return $this->error;
    }

    // Menampilkan Semua Data Obat
    public function getAllObat()
    {
        $query = "SELECT * FROM $this->table ORDER BY nama_obat ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mencari Data Obat
    public function searchObat($keyword)
    {
        $keyword = trim($keyword);

        $query = "SELECT * FROM $this->table
                  WHERE nama_obat LIKE ?
                     OR jenis_obat LIKE ?
                     OR id_obat LIKE ?
                  ORDER BY nama_obat ASC";
        $stmt = $this->conn->prepare($query);
        $search = "%" . $keyword . "%";
        $stmt->bind_param("sss", $search, $search, $search);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mengambil Data Berdasarkan ID
    public function getObatById($id_obat)
    {
        $query = "SELECT * FROM $this->table WHERE id_obat = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_obat);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Daftar obat yang stoknya sudah mencapai / di bawah batas minimum
    public function getStokMenipis()
    {
        $query = "SELECT * FROM $this->table
                  WHERE stok_obat <= ?
                  ORDER BY stok_obat ASC, nama_obat ASC";
        $stmt = $this->conn->prepare($query);
        $batas = self::STOK_MINIMUM;
        $stmt->bind_param("i", $batas);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Validasi data obat (dipakai saat tambah dan ubah)
    private function validasi($nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat)
    {
        if ($nama_obat === '' || $satuan_obat === '' || $jenis_obat === '' || $harga_obat === '' || $stok_obat === '') {
            $this->error = "Semua field wajib diisi";
            return false;
        }
        if (strlen($nama_obat) > 100) {
            $this->error = "Nama obat maksimal 100 karakter";
            return false;
        }
        if (strlen($satuan_obat) > 20) {
            $this->error = "Satuan obat maksimal 20 karakter";
            return false;
        }
        if (!ctype_digit((string) $harga_obat)) {
            $this->error = "Harga obat harus berupa angka dan tidak boleh negatif";
            return false;
        }
        if (!ctype_digit((string) $stok_obat)) {
            $this->error = "Stok obat harus berupa angka dan tidak boleh negatif";
            return false;
        }
        if (!in_array($jenis_obat, self::JENIS)) {
            $this->error = "Jenis obat tidak valid";
            return false;
        }
        return true;
    }

    // Menambahkan Data Obat
    public function createObat($nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat)
    {
        // Sanitasi Input
        $nama_obat = trim($nama_obat);
        $satuan_obat = trim($satuan_obat);
        $harga_obat = trim($harga_obat);
        $stok_obat = trim($stok_obat);

        if (!$this->validasi($nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat)) {
            return false;
        }
        $harga_obat = (int) $harga_obat;
        $stok_obat = (int) $stok_obat;

        try {
            $this->db->mulaiTransaksi();
            $id_obat = $this->db->generateId($this->table, 'id_obat', 'OB');

            $query = "INSERT INTO $this->table
                        (id_obat, nama_obat, satuan_obat, harga_obat, stok_obat, jenis_obat)
                      VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssiis", $id_obat, $nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat);
            $stmt->execute();
            $this->db->simpanTransaksi();
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->db->batalkanTransaksi();
            $this->error = "Gagal menyimpan data obat";
            return false;
        }
    }

    // Update Data Obat
    public function updateObat($id_obat, $nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat)
    {
        $nama_obat = trim($nama_obat);
        $satuan_obat = trim($satuan_obat);
        $harga_obat = trim($harga_obat);
        $stok_obat = trim($stok_obat);

        if (!$this->validasi($nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat)) {
            return false;
        }
        $harga_obat = (int) $harga_obat;
        $stok_obat = (int) $stok_obat;

        try {
            $query = "UPDATE $this->table
                      SET nama_obat = ?, satuan_obat = ?, harga_obat = ?, stok_obat = ?, jenis_obat = ?
                      WHERE id_obat = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ssiiss", $nama_obat, $satuan_obat, $harga_obat, $stok_obat, $jenis_obat, $id_obat);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal mengubah data obat";
            return false;
        }
    }

    // Hapus Data Obat (hanya jika belum pernah diresepkan)
    public function deleteObat($id_obat)
    {
        if ($this->cekRelasiResep($id_obat) > 0) {
            $this->error = "Obat tidak dapat dihapus karena sudah pernah diresepkan";
            return false;
        }
        try {
            $query = "DELETE FROM $this->table WHERE id_obat = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $id_obat);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal menghapus data obat";
            return false;
        }
    }

    // Mengecek apakah obat sudah tercantum pada resep
    public function cekRelasiResep($id_obat)
    {
        $query = "SELECT id_obat FROM detail_resep WHERE id_obat = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_obat);
        $stmt->execute();
        return $stmt->get_result()->num_rows;
    }
}
?>
