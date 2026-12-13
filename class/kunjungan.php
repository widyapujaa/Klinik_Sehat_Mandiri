<?php
require_once '../config/Database.php';

class Kunjungan
{
    // Jenis kunjungan sesuai kamus data KD-03
    const JENIS = ['Umum', 'Spesialis', 'Kontrol', 'Rujukan'];

    // Urutan perubahan status antrean yang diperbolehkan
    const ALUR_STATUS = [
        'Menunggu'         => ['Sedang Diperiksa', 'Batal'],
        'Sedang Diperiksa' => ['Selesai', 'Batal'],
        'Selesai'          => [],
        'Batal'            => [],
    ];

    private $table = "kunjungan";
    private $conn;
    private $error = "";
    private $id_kunjungan = "";
    private $nomor_antrean = "";

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function getError()
    {
        return $this->error;
    }

    public function getIdKunjungan()
    {
        return $this->id_kunjungan;
    }

    public function getNomorAntrean()
    {
        return $this->nomor_antrean;
    }

    // Query dasar: kunjungan + pasien + dokter + info rekam medis & pembayaran
    private function queryDasar()
    {
        return "SELECT
                    kunjungan.*,
                    pasien.nama_pasien,
                    pasien.nomor_rekam_medis,
                    dokter.nama_pengguna AS nama_dokter,
                    (SELECT id_rekam_medis FROM rekam_medis
                        WHERE rekam_medis.id_kunjungan = kunjungan.id_kunjungan) AS id_rekam_medis,
                    (SELECT id_pembayaran FROM pembayaran
                        WHERE pembayaran.id_kunjungan = kunjungan.id_kunjungan) AS id_pembayaran
                FROM $this->table
                INNER JOIN pasien ON kunjungan.id_pasien = pasien.id_pasien
                INNER JOIN pengguna AS dokter ON kunjungan.id_dokter = dokter.id_pengguna";
    }

    // Menjalankan query dasar dengan kondisi tambahan
    private function ambil($where, $tipe, $params, $urut)
    {
        $query = $this->queryDasar() . " WHERE $where ORDER BY $urut";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param($tipe, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Menampilkan antrean pada tanggal tertentu.
    // Jika $id_dokter diisi, hanya antrean milik dokter tersebut
    public function getAntrean($tanggal, $id_dokter = "")
    {
        if ($id_dokter !== "") {
            return $this->ambil(
                "DATE(kunjungan.tanggal_kunjungan) = ? AND kunjungan.id_dokter = ?",
                "ss",
                [$tanggal, $id_dokter],
                "kunjungan.id_dokter ASC, kunjungan.nomor_antrean ASC"
            );
        }
        return $this->ambil(
            "DATE(kunjungan.tanggal_kunjungan) = ?",
            "s",
            [$tanggal],
            "kunjungan.id_dokter ASC, kunjungan.nomor_antrean ASC"
        );
    }

    // Mencari antrean berdasarkan nama pasien, nomor rekam medis, atau nomor antrean
    public function searchAntrean($tanggal, $keyword, $id_dokter = "")
    {
        $keyword = trim($keyword);
        $search = "%" . $keyword . "%";
        $kondisi = "DATE(kunjungan.tanggal_kunjungan) = ?
                    AND (pasien.nama_pasien LIKE ?
                         OR pasien.nomor_rekam_medis LIKE ?
                         OR kunjungan.nomor_antrean LIKE ?)";
        $urut = "kunjungan.id_dokter ASC, kunjungan.nomor_antrean ASC";

        if ($id_dokter !== "") {
            return $this->ambil($kondisi . " AND kunjungan.id_dokter = ?", "sssss", [$tanggal, $search, $search, $search, $id_dokter], $urut);
        }
        return $this->ambil($kondisi, "ssss", [$tanggal, $search, $search, $search], $urut);
    }

    // Mengambil satu kunjungan berdasarkan ID
    public function getKunjunganById($id_kunjungan)
    {
        $hasil = $this->ambil("kunjungan.id_kunjungan = ?", "s", [$id_kunjungan], "kunjungan.id_kunjungan");
        return $hasil[0] ?? null;
    }

    // Riwayat kunjungan seorang pasien
    public function getRiwayatByPasien($id_pasien)
    {
        return $this->ambil("kunjungan.id_pasien = ?", "s", [$id_pasien], "kunjungan.tanggal_kunjungan DESC");
    }

    // Mendaftarkan Kunjungan Pasien & memasukkan ke antrean (KF-04)
    public function createKunjungan($id_pasien, $id_dokter, $jenis_kunjungan)
    {
        if ($id_pasien === '' || $id_dokter === '' || $jenis_kunjungan === '') {
            $this->error = "Pasien, dokter, dan jenis kunjungan wajib diisi";
            return false;
        }
        if (!in_array($jenis_kunjungan, self::JENIS)) {
            $this->error = "Jenis kunjungan tidak valid";
            return false;
        }

        // Pasien harus sudah terdaftar
        $stmt = $this->conn->prepare("SELECT id_pasien FROM pasien WHERE id_pasien = ?");
        $stmt->bind_param("s", $id_pasien);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $this->error = "Data pasien tidak ditemukan, daftarkan pasien terlebih dahulu";
            return false;
        }

        // Dokter harus pengguna dengan jenis Dokter
        $stmt = $this->conn->prepare("SELECT id_pengguna FROM pengguna WHERE id_pengguna = ? AND jenis_pengguna = 'Dokter'");
        $stmt->bind_param("s", $id_dokter);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $this->error = "Dokter tujuan tidak valid";
            return false;
        }

        // Pasien tidak boleh punya dua antrean aktif pada hari yang sama
        $stmt = $this->conn->prepare("SELECT id_kunjungan FROM $this->table
                                      WHERE id_pasien = ?
                                        AND DATE(tanggal_kunjungan) = CURDATE()
                                        AND status IN ('Menunggu', 'Sedang Diperiksa')");
        $stmt->bind_param("s", $id_pasien);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $this->error = "Pasien masih memiliki antrean yang belum selesai hari ini";
            return false;
        }

        try {
            $this->db->mulaiTransaksi();

            $id_kunjungan = $this->db->generateId($this->table, 'id_kunjungan', 'KJ');

            // Nomor antrean per dokter per hari, contoh: A001
            $stmt = $this->conn->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(nomor_antrean, 2) AS UNSIGNED)), 0) AS terakhir
                                          FROM $this->table
                                          WHERE id_dokter = ? AND DATE(tanggal_kunjungan) = CURDATE()
                                          FOR UPDATE");
            $stmt->bind_param("s", $id_dokter);
            $stmt->execute();
            $terakhir = (int) $stmt->get_result()->fetch_assoc()['terakhir'];
            $nomor_antrean = "A" . str_pad($terakhir + 1, 3, "0", STR_PAD_LEFT);

            $query = "INSERT INTO $this->table
                        (id_kunjungan, id_dokter, id_pasien, tanggal_kunjungan, nomor_antrean, jenis_kunjungan, status)
                      VALUES (?, ?, ?, NOW(), ?, ?, 'Menunggu')";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssss", $id_kunjungan, $id_dokter, $id_pasien, $nomor_antrean, $jenis_kunjungan);
            $stmt->execute();

            $this->db->simpanTransaksi();
            $this->id_kunjungan = $id_kunjungan;
            $this->nomor_antrean = $nomor_antrean;
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->db->batalkanTransaksi();
            $this->error = "Gagal menyimpan data kunjungan";
            return false;
        }
    }

    // Memperbarui status antrean.
    // $id_dokter diisi bila yang mengubah adalah dokter (harus dokter yang bersangkutan)
    public function ubahStatus($id_kunjungan, $status_baru, $id_dokter = "")
    {
        $kunjungan = $this->getKunjunganById($id_kunjungan);
        if (!$kunjungan) {
            $this->error = "Data kunjungan tidak ditemukan";
            return false;
        }
        if ($id_dokter !== "" && $kunjungan['id_dokter'] !== $id_dokter) {
            $this->error = "Kunjungan ini bukan tanggung jawab Anda";
            return false;
        }
        if (!in_array($status_baru, self::ALUR_STATUS[$kunjungan['status']] ?? [])) {
            $this->error = "Status tidak dapat diubah dari " . $kunjungan['status'] . " menjadi " . $status_baru;
            return false;
        }
        if ($status_baru === 'Selesai' && empty($kunjungan['id_rekam_medis'])) {
            $this->error = "Kunjungan belum memiliki rekam medis";
            return false;
        }
        if ($status_baru === 'Batal' && !empty($kunjungan['id_rekam_medis'])) {
            $this->error = "Kunjungan yang sudah memiliki rekam medis tidak dapat dibatalkan";
            return false;
        }

        try {
            $query = "UPDATE $this->table SET status = ? WHERE id_kunjungan = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $status_baru, $id_kunjungan);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal memperbarui status antrean";
            return false;
        }
    }
}
?>
