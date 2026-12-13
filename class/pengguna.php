<?php
require_once '../config/Database.php';

class Pengguna
{
    // Daftar jenis pengguna (role) sesuai kamus data KD-01
    // Password awal untuk pengguna baru dan hasil reset (pengguna dapat menggantinya di menu Profil)
    const PASSWORD_AWAL = 'klinik123';

    const ROLE = ['Administrasi', 'Dokter', 'Perawat', 'Farmasi', 'Kasir', 'Kepala Klinik'];

    private $table = "pengguna";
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

    // Proses Login (KF-01)
    public function login($username, $password)
    {
        $query = "SELECT * FROM $this->table WHERE username = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            // Password disimpan dalam bentuk hash
            if (password_verify($password, $user['password'])) {
                return $user;
            }
        }
        return false;
    }

    // Menampilkan Semua Data Pengguna
    public function getAllPengguna()
    {
        $query = "SELECT id_pengguna, username, nama_pengguna, jenis_pengguna
                  FROM $this->table
                  ORDER BY jenis_pengguna ASC, nama_pengguna ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mencari Data Pengguna
    public function searchPengguna($keyword)
    {
        $keyword = trim($keyword);

        $query = "SELECT id_pengguna, username, nama_pengguna, jenis_pengguna
                  FROM $this->table
                  WHERE nama_pengguna LIKE ?
                     OR username LIKE ?
                     OR jenis_pengguna LIKE ?
                  ORDER BY jenis_pengguna ASC, nama_pengguna ASC";
        $stmt = $this->conn->prepare($query);
        $search = "%" . $keyword . "%";
        $stmt->bind_param("sss", $search, $search, $search);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mengambil Data Berdasarkan ID
    public function getPenggunaById($id_pengguna)
    {
        $query = "SELECT id_pengguna, username, nama_pengguna, jenis_pengguna
                  FROM $this->table WHERE id_pengguna = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_pengguna);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Mengambil seluruh pengguna yang berperan sebagai Dokter
    public function getDokter()
    {
        $query = "SELECT id_pengguna, nama_pengguna FROM $this->table
                  WHERE jenis_pengguna = 'Dokter'
                  ORDER BY nama_pengguna ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mengecek apakah username sudah dipakai (selain milik $kecuali_id)
    public function cekUsername($username, $kecuali_id = "")
    {
        $query = "SELECT id_pengguna FROM $this->table
                  WHERE username = ? AND id_pengguna <> ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $username, $kecuali_id);
        $stmt->execute();
        return $stmt->get_result()->num_rows;
    }

    // Menambahkan Pengguna Baru (KF-02)
    public function createPengguna($username, $nama_pengguna, $jenis_pengguna)
    {
        // Sanitasi Input
        $username = trim($username);
        $nama_pengguna = trim($nama_pengguna);

        // VALIDASI INPUT
        if ($username === '' || $nama_pengguna === '' || $jenis_pengguna === '') {
            $this->error = "Semua field wajib diisi";
            return false;
        }
        if (strlen($username) < 5 || strlen($username) > 50) {
            $this->error = "Username harus 5 sampai 50 karakter";
            return false;
        }
        if (!preg_match('/^[A-Za-z0-9_.]+$/', $username)) {
            $this->error = "Username hanya boleh berisi huruf, angka, titik, dan garis bawah";
            return false;
        }
        if (strlen($nama_pengguna) > 100) {
            $this->error = "Nama pengguna maksimal 100 karakter";
            return false;
        }
        if (!in_array($jenis_pengguna, self::ROLE)) {
            $this->error = "Jenis pengguna tidak valid";
            return false;
        }
        if ($this->cekUsername($username) > 0) {
            $this->error = "Username sudah digunakan, silakan pilih username lain";
            return false;
        }

        try {
            // Awalan ID mengikuti peran pengguna (contoh: DR001, KR001)
            if ($jenis_pengguna === 'Dokter') {
                $awalan = 'DR';
            } elseif ($jenis_pengguna === 'Kasir') {
                $awalan = 'KR';
            } elseif ($jenis_pengguna === 'Administrasi') {
                $awalan = 'AD';
            } elseif ($jenis_pengguna === 'Perawat') {
                $awalan = 'PR';
            } elseif ($jenis_pengguna === 'Farmasi') {
                $awalan = 'FM';
            } else {
                $awalan = 'KK'; // Kepala Klinik
            }
            $id_pengguna = $this->db->generateId($this->table, 'id_pengguna', $awalan);
            // Pengguna baru memakai password awal
            $password_hash = password_hash(self::PASSWORD_AWAL, PASSWORD_DEFAULT);

            $query = "INSERT INTO $this->table
                        (id_pengguna, username, password, nama_pengguna, jenis_pengguna)
                      VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssss", $id_pengguna, $username, $password_hash, $nama_pengguna, $jenis_pengguna);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal menyimpan data pengguna";
            return false;
        }
    }

    // Mengubah Nama dan Jenis Pengguna (hak akses)
    public function updatePengguna($id_pengguna, $nama_pengguna, $jenis_pengguna)
    {
        $nama_pengguna = trim($nama_pengguna);

        if ($nama_pengguna === '' || $jenis_pengguna === '') {
            $this->error = "Semua field wajib diisi";
            return false;
        }
        if (strlen($nama_pengguna) > 100) {
            $this->error = "Nama pengguna maksimal 100 karakter";
            return false;
        }
        if (!in_array($jenis_pengguna, self::ROLE)) {
            $this->error = "Jenis pengguna tidak valid";
            return false;
        }

        try {
            $query = "UPDATE $this->table
                      SET nama_pengguna = ?, jenis_pengguna = ?
                      WHERE id_pengguna = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sss", $nama_pengguna, $jenis_pengguna, $id_pengguna);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal mengubah data pengguna";
            return false;
        }
    }

    // Reset password ke password awal (klinik123). Mengembalikan true jika berhasil.
    public function resetPassword($id_pengguna)
    {
        $password_hash = password_hash(self::PASSWORD_AWAL, PASSWORD_DEFAULT);

        try {
            $query = "UPDATE $this->table SET password = ? WHERE id_pengguna = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $password_hash, $id_pengguna);
            $stmt->execute();
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal mereset password";
            return false;
        }
    }

    // Menghapus Pengguna (hanya jika belum dipakai oleh data lain)
    public function deletePengguna($id_pengguna)
    {
        if ($this->cekRelasi($id_pengguna) > 0) {
            $this->error = "Pengguna tidak dapat dihapus karena sudah tercatat pada data pelayanan";
            return false;
        }
        try {
            $query = "DELETE FROM $this->table WHERE id_pengguna = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $id_pengguna);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal menghapus pengguna";
            return false;
        }
    }

    // Menghitung jumlah data pelayanan yang memakai pengguna ini
    public function cekRelasi($id_pengguna)
    {
        $query = "SELECT
                    (SELECT COUNT(*) FROM kunjungan WHERE id_dokter = ?) +
                    (SELECT COUNT(*) FROM rekam_medis WHERE id_dokter = ?) +
                    (SELECT COUNT(*) FROM detail_resep WHERE id_petugas_farmasi = ?) +
                    (SELECT COUNT(*) FROM pembayaran WHERE id_kasir = ?) AS total";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ssss", $id_pengguna, $id_pengguna, $id_pengguna, $id_pengguna);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    // Mengubah nama pada profil sendiri
    public function updateProfil($id_pengguna, $nama_pengguna)
    {
        $nama_pengguna = trim($nama_pengguna);

        if ($nama_pengguna === '') {
            $this->error = "Nama wajib diisi";
            return false;
        }
        if (strlen($nama_pengguna) > 100) {
            $this->error = "Nama pengguna maksimal 100 karakter";
            return false;
        }
        try {
            $query = "UPDATE $this->table SET nama_pengguna = ? WHERE id_pengguna = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $nama_pengguna, $id_pengguna);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal mengubah profil";
            return false;
        }
    }

    // Mengganti password sendiri
    public function updatePassword($id_pengguna, $password_lama, $password_baru)
    {
        $query = "SELECT password FROM $this->table WHERE id_pengguna = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_pengguna);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        if (!$data) {
            $this->error = "Pengguna tidak ditemukan";
            return false;
        }
        if (!password_verify($password_lama, $data['password'])) {
            $this->error = "Password lama tidak sesuai";
            return false;
        }
        if (strlen($password_baru) < 8) {
            $this->error = "Password baru minimal 8 karakter";
            return false;
        }

        $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
        try {
            $query = "UPDATE $this->table SET password = ? WHERE id_pengguna = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $password_hash, $id_pengguna);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal mengganti password";
            return false;
        }
    }

    // Logout
    public function logout()
    {
        session_unset();
        session_destroy();
    }
}
?>
