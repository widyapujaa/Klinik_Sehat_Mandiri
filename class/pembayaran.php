<?php
require_once '../config/Database.php';
require_once '../class/kunjungan.php';
require_once '../class/tarif.php';

class Pembayaran
{
    private $table = "pembayaran";
    private $tableDetail = "detail_pembayaran";
    private $conn;
    private $error = "";
    private $id_pembayaran = "";
    private $kembalian = 0;

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function getError()
    {
        return $this->error;
    }

    public function getIdPembayaran()
    {
        return $this->id_pembayaran;
    }

    public function getKembalian()
    {
        return $this->kembalian;
    }

    // Kunjungan yang sudah selesai diperiksa tetapi belum dibayar (KF-07)
    // obat_pending = jumlah obat pada resep yang belum diserahkan farmasi
    public function getSiapBayar()
    {
        $query = "SELECT
                    kunjungan.*,
                    pasien.nama_pasien,
                    pasien.nomor_rekam_medis,
                    dokter.nama_pengguna AS nama_dokter,
                    (SELECT COUNT(*) FROM detail_resep
                        INNER JOIN resep ON detail_resep.id_resep = resep.id_resep
                        INNER JOIN rekam_medis ON resep.id_rekam_medis = rekam_medis.id_rekam_medis
                        WHERE rekam_medis.id_kunjungan = kunjungan.id_kunjungan
                          AND detail_resep.status_resep <> 'Diserahkan') AS obat_pending
                  FROM kunjungan
                  INNER JOIN pasien ON kunjungan.id_pasien = pasien.id_pasien
                  INNER JOIN pengguna AS dokter ON kunjungan.id_dokter = dokter.id_pengguna
                  WHERE kunjungan.status = 'Selesai'
                    AND NOT EXISTS (SELECT 1 FROM pembayaran WHERE pembayaran.id_kunjungan = kunjungan.id_kunjungan)
                  ORDER BY kunjungan.tanggal_kunjungan ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    private function queryRiwayat()
    {
        return "SELECT
                    pembayaran.*,
                    kunjungan.nomor_antrean,
                    kunjungan.jenis_kunjungan,
                    kunjungan.tanggal_kunjungan,
                    pasien.nama_pasien,
                    pasien.nomor_rekam_medis,
                    dokter.nama_pengguna AS nama_dokter,
                    kasir.nama_pengguna AS nama_kasir
                FROM $this->table
                INNER JOIN kunjungan ON pembayaran.id_kunjungan = kunjungan.id_kunjungan
                INNER JOIN pasien ON kunjungan.id_pasien = pasien.id_pasien
                INNER JOIN pengguna AS dokter ON kunjungan.id_dokter = dokter.id_pengguna
                INNER JOIN pengguna AS kasir ON pembayaran.id_kasir = kasir.id_pengguna";
    }

    // Riwayat seluruh pembayaran
    public function getAllPembayaran()
    {
        $query = $this->queryRiwayat() . " ORDER BY pembayaran.tanggal_pembayaran DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mencari pembayaran berdasarkan nama pasien, nomor rekam medis, atau ID pembayaran
    public function searchPembayaran($keyword)
    {
        $keyword = trim($keyword);
        $search = "%" . $keyword . "%";
        $query = $this->queryRiwayat() . "
                  WHERE pasien.nama_pasien LIKE ?
                     OR pasien.nomor_rekam_medis LIKE ?
                     OR pembayaran.id_pembayaran LIKE ?
                  ORDER BY pembayaran.tanggal_pembayaran DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $search, $search, $search);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getPembayaranById($id_pembayaran)
    {
        $query = $this->queryRiwayat() . " WHERE pembayaran.id_pembayaran = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_pembayaran);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getDetailPembayaran($id_pembayaran)
    {
        $query = "SELECT * FROM $this->tableDetail
                  WHERE id_pembayaran = ?
                  ORDER BY id_detail_pembayaran ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_pembayaran);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Menyusun rincian biaya sebuah kunjungan: pemeriksaan, tindakan (dari rekam medis), dan obat.
    // Semua tarif ditentukan sistem (class Tarif dan harga obat), kasir tidak mengisi harga.
    // Mengembalikan ['kunjungan' => ..., 'rincian' => [...], 'total' => int]
    // atau false jika kunjungan belum dapat dibayar.
    public function hitungRincian($id_kunjungan)
    {
        $kunjunganObj = new Kunjungan();
        $kunjungan = $kunjunganObj->getKunjunganById($id_kunjungan);

        if (!$kunjungan) {
            $this->error = "Data kunjungan tidak ditemukan";
            return false;
        }
        if (!empty($kunjungan['id_pembayaran'])) {
            $this->error = "Kunjungan ini sudah dibayar (Lunas)";
            return false;
        }
        if ($kunjungan['status'] !== 'Selesai') {
            $this->error = "Pembayaran hanya dapat dilakukan setelah pemeriksaan selesai";
            return false;
        }

        // Seluruh obat pada resep harus sudah diserahkan oleh Farmasi
        $query = "SELECT COUNT(*) AS total FROM detail_resep
                  INNER JOIN resep ON detail_resep.id_resep = resep.id_resep
                  INNER JOIN rekam_medis ON resep.id_rekam_medis = rekam_medis.id_rekam_medis
                  WHERE rekam_medis.id_kunjungan = ? AND detail_resep.status_resep <> 'Diserahkan'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_kunjungan);
        $stmt->execute();
        if ((int) $stmt->get_result()->fetch_assoc()['total'] > 0) {
            $this->error = "Masih ada obat pada resep yang belum diserahkan oleh Farmasi";
            return false;
        }

        $rincian = [];

        // 1. Biaya pemeriksaan
        $tarif = Tarif::PEMERIKSAAN[$kunjungan['jenis_kunjungan']] ?? 0;
        $rincian[] = [
            'jenis_biaya'  => 'Pemeriksaan',
            'keterangan'   => 'Pemeriksaan ' . $kunjungan['jenis_kunjungan'],
            'jumlah'       => 1,
            'harga_satuan' => $tarif,
            'subtotal'     => $tarif,
        ];

        // 2. Biaya tindakan: otomatis dari tindakan yang dicatat dokter pada rekam medis
        $query = "SELECT tindakan FROM rekam_medis WHERE id_kunjungan = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_kunjungan);
        $stmt->execute();
        $rm = $stmt->get_result()->fetch_assoc();
        if ($rm && $rm['tindakan'] !== '-' && $rm['tindakan'] !== '') {
            foreach (explode(Tarif::PEMISAH, $rm['tindakan']) as $nama) {
                if (!isset(Tarif::TINDAKAN[$nama])) {
                    continue;
                }
                $rincian[] = [
                    'jenis_biaya'  => 'Tindakan: ' . $nama,
                    'keterangan'   => 'Tindakan: ' . $nama,
                    'jumlah'       => 1,
                    'harga_satuan' => Tarif::TINDAKAN[$nama],
                    'subtotal'     => Tarif::TINDAKAN[$nama],
                ];
            }
        }

        // 3. Biaya obat yang sudah diserahkan
        $query = "SELECT obat.nama_obat, obat.satuan_obat, obat.harga_obat,
                         SUM(detail_resep.jumlah_diresepkan) AS jumlah
                  FROM detail_resep
                  INNER JOIN resep ON detail_resep.id_resep = resep.id_resep
                  INNER JOIN rekam_medis ON resep.id_rekam_medis = rekam_medis.id_rekam_medis
                  INNER JOIN obat ON detail_resep.id_obat = obat.id_obat
                  WHERE rekam_medis.id_kunjungan = ? AND detail_resep.status_resep = 'Diserahkan'
                  GROUP BY obat.id_obat, obat.nama_obat, obat.satuan_obat, obat.harga_obat
                  ORDER BY obat.nama_obat ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_kunjungan);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $o) {
            $jumlah = (int) $o['jumlah'];
            $rincian[] = [
                'jenis_biaya'  => mb_substr('Obat: ' . $o['nama_obat'], 0, 60),
                'keterangan'   => $o['nama_obat'] . ' (' . $o['satuan_obat'] . ')',
                'jumlah'       => $jumlah,
                'harga_satuan' => (int) $o['harga_obat'],
                'subtotal'     => $jumlah * (int) $o['harga_obat'],
            ];
        }

        $total = 0;
        foreach ($rincian as $r) {
            $total += $r['subtotal'];
        }

        return [
            'kunjungan' => $kunjungan,
            'rincian'   => $rincian,
            'total'     => $total,
        ];
    }

    // Mencatat pembayaran dan mengubah status kunjungan menjadi Lunas.
    // Total dihitung ulang oleh sistem dari seluruh subtotal rincian.
    public function createPembayaran($id_kunjungan, $id_kasir, $uang_diterima)
    {
        $hitung = $this->hitungRincian($id_kunjungan);
        if ($hitung === false) {
            return false;
        }

        $uang_diterima = trim((string) $uang_diterima);
        if (!ctype_digit($uang_diterima)) {
            $this->error = "Uang yang diterima harus berupa angka";
            return false;
        }
        $uang_diterima = (int) $uang_diterima;
        if ($uang_diterima < $hitung['total']) {
            $this->error = "Uang yang diterima kurang dari total pembayaran";
            return false;
        }

        try {
            $this->db->mulaiTransaksi();

            $id_pembayaran = $this->db->generateId($this->table, 'id_pembayaran', 'PB');
            $query = "INSERT INTO $this->table
                        (id_pembayaran, id_kunjungan, id_kasir, tanggal_pembayaran, total_pembayaran)
                      VALUES (?, ?, ?, NOW(), ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssi", $id_pembayaran, $id_kunjungan, $id_kasir, $hitung['total']);
            $stmt->execute();

            foreach ($hitung['rincian'] as $r) {
                $id_detail = $this->db->generateId($this->tableDetail, 'id_detail_pembayaran', 'DPB');
                $query = "INSERT INTO $this->tableDetail
                            (id_detail_pembayaran, id_pembayaran, jenis_biaya, jumlah, harga_satuan, subtotal)
                          VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $this->conn->prepare($query);
                $stmt->bind_param("sssiii", $id_detail, $id_pembayaran, $r['jenis_biaya'], $r['jumlah'], $r['harga_satuan'], $r['subtotal']);
                $stmt->execute();
            }

            $this->db->simpanTransaksi();
            $this->id_pembayaran = $id_pembayaran;
            $this->kembalian = $uang_diterima - $hitung['total'];
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->db->batalkanTransaksi();
            $this->error = "Gagal menyimpan pembayaran. Kunjungan mungkin sudah dibayar";
            return false;
        }
    }
}
?>
