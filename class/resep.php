<?php
require_once '../config/Database.php';

class Resep
{
    private $table = "resep";
    private $tableDetail = "detail_resep";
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

    // Merapikan daftar obat yang diresepkan dari form:
    // membuang baris kosong, menjumlahkan obat yang dipilih dua kali,
    // dan memastikan obat serta jumlahnya valid
    private function rapikanItems($items)
    {
        $hasil = [];
        foreach ($items as $item) {
            $id_obat = trim($item['id_obat'] ?? '');
            $jumlah = trim((string) ($item['jumlah'] ?? ''));

            if ($id_obat === '' && $jumlah === '') {
                continue;
            }
            if ($id_obat === '') {
                $this->error = "Pilih obat pada setiap baris resep";
                return false;
            }
            if (!ctype_digit($jumlah) || (int) $jumlah <= 0) {
                $this->error = "Jumlah obat yang diresepkan harus lebih dari nol";
                return false;
            }
            $hasil[$id_obat] = ($hasil[$id_obat] ?? 0) + (int) $jumlah;
        }

        // Pastikan semua obat terdaftar
        foreach (array_keys($hasil) as $id_obat) {
            $stmt = $this->conn->prepare("SELECT id_obat FROM obat WHERE id_obat = ?");
            $stmt->bind_param("s", $id_obat);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                $this->error = "Obat dengan ID $id_obat tidak ditemukan";
                return false;
            }
        }
        return $hasil;
    }

    // Membuat resep beserta detailnya berdasarkan rekam medis.
    // Dipanggil di dalam transaksi milik pemanggil (tidak memulai transaksi sendiri).
    // Mengembalikan ID resep, atau false jika data tidak valid.
    public function buatResep($id_rekam_medis, $items)
    {
        $items = $this->rapikanItems($items);
        if ($items === false) {
            return false;
        }
        if (count($items) === 0) {
            $this->error = "Resep harus berisi minimal satu obat";
            return false;
        }

        $id_resep = $this->db->generateId($this->table, 'id_resep', 'RS');
        $query = "INSERT INTO $this->table (id_resep, id_rekam_medis, tanggal_resep) VALUES (?, ?, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $id_resep, $id_rekam_medis);
        $stmt->execute();

        foreach ($items as $id_obat => $jumlah) {
            $id_detail = $this->db->generateId($this->tableDetail, 'id_detail_resep', 'DRS');
            $query = "INSERT INTO $this->tableDetail
                        (id_detail_resep, id_resep, id_obat, jumlah_diresepkan, status_resep)
                      VALUES (?, ?, ?, ?, 'Menunggu')";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssi", $id_detail, $id_resep, $id_obat, $jumlah);
            $stmt->execute();
        }
        return $id_resep;
    }

    // Dokter menambahkan resep baru pada rekam medis yang sudah ada
    public function tambahResep($id_rekam_medis, $id_dokter, $items)
    {
        $stmt = $this->conn->prepare("SELECT rekam_medis.id_dokter,
                                             (SELECT id_pembayaran FROM pembayaran
                                              WHERE pembayaran.id_kunjungan = rekam_medis.id_kunjungan) AS id_pembayaran
                                      FROM rekam_medis WHERE id_rekam_medis = ?");
        $stmt->bind_param("s", $id_rekam_medis);
        $stmt->execute();
        $rm = $stmt->get_result()->fetch_assoc();

        if (!$rm) {
            $this->error = "Rekam medis tidak ditemukan";
            return false;
        }
        if ($rm['id_dokter'] !== $id_dokter) {
            $this->error = "Rekam medis ini dicatat oleh dokter lain";
            return false;
        }
        if (!empty($rm['id_pembayaran'])) {
            $this->error = "Resep tidak dapat ditambahkan karena kunjungan sudah dibayar";
            return false;
        }

        try {
            $this->db->mulaiTransaksi();
            $hasil = $this->buatResep($id_rekam_medis, $items);
            if ($hasil === false) {
                $this->db->batalkanTransaksi();
                return false;
            }
            $this->db->simpanTransaksi();
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->db->batalkanTransaksi();
            $this->error = "Gagal menyimpan resep";
            return false;
        }
    }

    // Mengambil rincian obat pada satu resep
    public function getDetailByResep($id_resep)
    {
        $query = "SELECT detail_resep.*, obat.nama_obat, obat.satuan_obat, obat.stok_obat, obat.harga_obat,
                         petugas.nama_pengguna AS nama_petugas
                  FROM $this->tableDetail
                  INNER JOIN obat ON detail_resep.id_obat = obat.id_obat
                  LEFT JOIN pengguna AS petugas ON detail_resep.id_petugas_farmasi = petugas.id_pengguna
                  WHERE detail_resep.id_resep = ?
                  ORDER BY detail_resep.id_detail_resep ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_resep);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Mengambil seluruh resep pada rekam medis, lengkap dengan detail obatnya
    public function getResepByRekamMedis($id_rekam_medis)
    {
        $query = "SELECT * FROM $this->table WHERE id_rekam_medis = ? ORDER BY tanggal_resep ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_rekam_medis);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($daftar as $i => $resep) {
            $daftar[$i]['detail'] = $this->getDetailByResep($resep['id_resep']);
            $daftar[$i]['status'] = $this->statusResep($daftar[$i]['detail']);
        }
        return $daftar;
    }

    // Status resep = gabungan status seluruh obat di dalamnya
    public function statusResep($detail)
    {
        $semuaDiserahkan = count($detail) > 0;
        $adaDiproses = false;
        foreach ($detail as $d) {
            if ($d['status_resep'] !== 'Diserahkan') {
                $semuaDiserahkan = false;
            }
            if ($d['status_resep'] === 'Diproses') {
                $adaDiproses = true;
            }
        }
        if ($semuaDiserahkan) {
            return 'Diserahkan';
        }
        return $adaDiproses ? 'Diproses' : 'Menunggu';
    }

    // Daftar resep untuk Petugas Farmasi.
    // $filter: 'aktif' (belum selesai diserahkan), 'selesai', atau 'semua'
    public function getDaftarResep($filter = 'aktif', $keyword = '')
    {
        $keyword = trim($keyword);
        $search = "%" . $keyword . "%";

        $having = "";
        if ($filter === 'aktif') {
            $having = "HAVING n_diserahkan < n_item";
        } elseif ($filter === 'selesai') {
            $having = "HAVING n_diserahkan = n_item";
        }

        $query = "SELECT
                    resep.id_resep,
                    resep.tanggal_resep,
                    resep.id_rekam_medis,
                    pasien.nama_pasien,
                    pasien.nomor_rekam_medis,
                    dokter.nama_pengguna AS nama_dokter,
                    kunjungan.jenis_kunjungan,
                    COUNT(*) AS n_item,
                    SUM(detail_resep.status_resep = 'Diserahkan') AS n_diserahkan
                  FROM $this->table
                  INNER JOIN detail_resep ON resep.id_resep = detail_resep.id_resep
                  INNER JOIN rekam_medis ON resep.id_rekam_medis = rekam_medis.id_rekam_medis
                  INNER JOIN kunjungan ON rekam_medis.id_kunjungan = kunjungan.id_kunjungan
                  INNER JOIN pasien ON kunjungan.id_pasien = pasien.id_pasien
                  INNER JOIN pengguna AS dokter ON rekam_medis.id_dokter = dokter.id_pengguna
                  WHERE pasien.nama_pasien LIKE ?
                     OR pasien.nomor_rekam_medis LIKE ?
                     OR resep.id_resep LIKE ?
                  GROUP BY resep.id_resep, resep.tanggal_resep, resep.id_rekam_medis, pasien.nama_pasien,
                           pasien.nomor_rekam_medis, dokter.nama_pengguna, kunjungan.jenis_kunjungan
                  $having
                  ORDER BY resep.tanggal_resep ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $search, $search, $search);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($daftar as $i => $resep) {
            $daftar[$i]['detail'] = $this->getDetailByResep($resep['id_resep']);
            $daftar[$i]['status'] = $this->statusResep($daftar[$i]['detail']);
        }
        return $daftar;
    }

    // Petugas farmasi mulai memproses resep (Menunggu -> Diproses)
    public function prosesResep($id_resep, $id_petugas)
    {
        try {
            $query = "UPDATE $this->tableDetail
                      SET status_resep = 'Diproses', id_petugas_farmasi = ?
                      WHERE id_resep = ? AND status_resep = 'Menunggu'";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $id_petugas, $id_resep);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                $this->error = "Tidak ada obat pada resep ini yang perlu diproses";
                return false;
            }
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->error = "Gagal memproses resep";
            return false;
        }
    }

    // Konfirmasi penyerahan obat (Diproses -> Diserahkan).
    // Stok obat dikurangi dan tanggal penyerahan dicatat.
    // Semua obat dalam resep diserahkan sekaligus (semua berhasil atau tidak sama sekali)
    public function serahkanResep($id_resep, $id_petugas)
    {
        try {
            $this->db->mulaiTransaksi();

            $query = "SELECT detail_resep.id_detail_resep, detail_resep.id_obat, detail_resep.jumlah_diresepkan,
                             detail_resep.status_resep, obat.nama_obat, obat.stok_obat
                      FROM $this->tableDetail
                      INNER JOIN obat ON detail_resep.id_obat = obat.id_obat
                      WHERE detail_resep.id_resep = ?
                      FOR UPDATE";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $id_resep);
            $stmt->execute();
            $detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            if (count($detail) === 0) {
                $this->db->batalkanTransaksi();
                $this->error = "Resep tidak ditemukan";
                return false;
            }

            $diserahkan = [];
            foreach ($detail as $d) {
                if ($d['status_resep'] === 'Menunggu') {
                    $this->db->batalkanTransaksi();
                    $this->error = "Resep belum diproses. Klik Proses Resep terlebih dahulu";
                    return false;
                }
                if ($d['status_resep'] === 'Diproses') {
                    $diserahkan[] = $d;
                }
            }
            if (count($diserahkan) === 0) {
                $this->db->batalkanTransaksi();
                $this->error = "Resep ini sudah diserahkan";
                return false;
            }

            foreach ($diserahkan as $d) {
                // Stok dikurangi hanya jika masih mencukupi
                $query = "UPDATE obat SET stok_obat = stok_obat - ?
                          WHERE id_obat = ? AND stok_obat >= ?";
                $stmt = $this->conn->prepare($query);
                $stmt->bind_param("isi", $d['jumlah_diresepkan'], $d['id_obat'], $d['jumlah_diresepkan']);
                $stmt->execute();
                if ($stmt->affected_rows !== 1) {
                    $this->db->batalkanTransaksi();
                    $this->error = "Stok " . $d['nama_obat'] . " tidak mencukupi (tersedia " . $d['stok_obat'] . ", dibutuhkan " . $d['jumlah_diresepkan'] . ")";
                    return false;
                }

                $query = "UPDATE $this->tableDetail
                          SET status_resep = 'Diserahkan', tanggal_penyerahan = NOW(), id_petugas_farmasi = ?
                          WHERE id_detail_resep = ?";
                $stmt = $this->conn->prepare($query);
                $stmt->bind_param("ss", $id_petugas, $d['id_detail_resep']);
                $stmt->execute();
            }

            $this->db->simpanTransaksi();
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->db->batalkanTransaksi();
            $this->error = "Gagal menyimpan penyerahan obat";
            return false;
        }
    }

    // Dokter menghapus resep yang salah, selama belum diproses farmasi dan belum dibayar
    public function hapusResep($id_resep, $id_dokter)
    {
        $query = "SELECT rekam_medis.id_dokter,
                         (SELECT id_pembayaran FROM pembayaran
                          WHERE pembayaran.id_kunjungan = rekam_medis.id_kunjungan) AS id_pembayaran,
                         (SELECT COUNT(*) FROM detail_resep
                          WHERE detail_resep.id_resep = resep.id_resep
                            AND detail_resep.status_resep <> 'Menunggu') AS n_diproses
                  FROM $this->table
                  INNER JOIN rekam_medis ON resep.id_rekam_medis = rekam_medis.id_rekam_medis
                  WHERE resep.id_resep = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $id_resep);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        if (!$data) {
            $this->error = "Resep tidak ditemukan";
            return false;
        }
        if ($data['id_dokter'] !== $id_dokter) {
            $this->error = "Resep ini dibuat oleh dokter lain";
            return false;
        }
        if (!empty($data['id_pembayaran'])) {
            $this->error = "Resep tidak dapat dihapus karena kunjungan sudah dibayar";
            return false;
        }
        if ((int) $data['n_diproses'] > 0) {
            $this->error = "Resep sudah diproses oleh farmasi dan tidak dapat dihapus";
            return false;
        }

        try {
            $this->db->mulaiTransaksi();
            $stmt = $this->conn->prepare("DELETE FROM $this->tableDetail WHERE id_resep = ?");
            $stmt->bind_param("s", $id_resep);
            $stmt->execute();
            $stmt = $this->conn->prepare("DELETE FROM $this->table WHERE id_resep = ?");
            $stmt->bind_param("s", $id_resep);
            $stmt->execute();
            $this->db->simpanTransaksi();
            return true;
        } catch (mysqli_sql_exception $e) {
            $this->db->batalkanTransaksi();
            $this->error = "Gagal menghapus resep";
            return false;
        }
    }
}
?>
