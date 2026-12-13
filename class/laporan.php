<?php
require_once '../config/Database.php';
require_once '../class/obat.php';

class Laporan
{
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

    // Menentukan rentang tanggal laporan (KF-08).
    // $jenis = 'harian' ($nilai = YYYY-MM-DD) atau 'bulanan' ($nilai = YYYY-MM)
    // Mengembalikan ['mulai' => ..., 'akhir' => ..., 'label' => ...] atau false
    public function periode($jenis, $nilai)
    {
        if ($jenis === 'harian') {
            $tgl = DateTime::createFromFormat('Y-m-d', $nilai);
            if (!$tgl || $tgl->format('Y-m-d') !== $nilai) {
                $this->error = "Tanggal laporan tidak valid";
                return false;
            }
            return [
                'mulai' => $nilai,
                'akhir' => $nilai,
                'label' => 'Harian, ' . $tgl->format('d-m-Y'),
            ];
        }

        if ($jenis === 'bulanan') {
            $tgl = DateTime::createFromFormat('Y-m-d', $nilai . '-01');
            if (!$tgl || $tgl->format('Y-m') !== $nilai) {
                $this->error = "Bulan laporan tidak valid";
                return false;
            }
            $namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            return [
                'mulai' => $tgl->format('Y-m-01'),
                'akhir' => $tgl->format('Y-m-t'),
                'label' => 'Bulanan, ' . $namaBulan[(int) $tgl->format('n')] . ' ' . $tgl->format('Y'),
            ];
        }

        $this->error = "Jenis laporan tidak valid";
        return false;
    }

    // Jumlah kunjungan pada periode, dikelompokkan per status
    public function jumlahKunjungan($mulai, $akhir)
    {
        $query = "SELECT status, COUNT(*) AS jumlah
                  FROM kunjungan
                  WHERE tanggal_kunjungan >= ? AND tanggal_kunjungan < DATE_ADD(?, INTERVAL 1 DAY)
                  GROUP BY status";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $mulai, $akhir);
        $stmt->execute();

        $hasil = ['total' => 0, 'Menunggu' => 0, 'Sedang Diperiksa' => 0, 'Selesai' => 0, 'Batal' => 0];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $hasil[$row['status']] = (int) $row['jumlah'];
            $hasil['total'] += (int) $row['jumlah'];
        }
        return $hasil;
    }

    // Jumlah kunjungan per dokter pada periode
    public function kunjunganPerDokter($mulai, $akhir)
    {
        $query = "SELECT
                    dokter.nama_pengguna AS nama_dokter,
                    COUNT(kunjungan.id_kunjungan) AS total,
                    COALESCE(SUM(kunjungan.status = 'Selesai'), 0) AS selesai,
                    COALESCE(SUM(kunjungan.status = 'Batal'), 0) AS batal
                  FROM pengguna AS dokter
                  LEFT JOIN kunjungan
                    ON kunjungan.id_dokter = dokter.id_pengguna
                   AND kunjungan.tanggal_kunjungan >= ?
                   AND kunjungan.tanggal_kunjungan < DATE_ADD(?, INTERVAL 1 DAY)
                  WHERE dokter.jenis_pengguna = 'Dokter'
                  GROUP BY dokter.id_pengguna, dokter.nama_pengguna
                  ORDER BY total DESC, dokter.nama_pengguna ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $mulai, $akhir);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Pendapatan pada periode: jumlah transaksi dan total
    public function pendapatan($mulai, $akhir)
    {
        $query = "SELECT COUNT(*) AS jumlah_transaksi, COALESCE(SUM(total_pembayaran), 0) AS total
                  FROM pembayaran
                  WHERE tanggal_pembayaran >= ? AND tanggal_pembayaran < DATE_ADD(?, INTERVAL 1 DAY)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $mulai, $akhir);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Pendapatan pada periode per jenis biaya (Pemeriksaan / Tindakan / Obat)
    public function pendapatanPerJenis($mulai, $akhir)
    {
        $query = "SELECT
                    CASE WHEN detail_pembayaran.jenis_biaya LIKE 'Obat%' THEN 'Obat'
                         WHEN detail_pembayaran.jenis_biaya LIKE 'Tindakan%' THEN 'Tindakan'
                         ELSE detail_pembayaran.jenis_biaya END AS kategori,
                    SUM(detail_pembayaran.subtotal) AS total
                  FROM detail_pembayaran
                  INNER JOIN pembayaran ON detail_pembayaran.id_pembayaran = pembayaran.id_pembayaran
                  WHERE pembayaran.tanggal_pembayaran >= ?
                    AND pembayaran.tanggal_pembayaran < DATE_ADD(?, INTERVAL 1 DAY)
                  GROUP BY kategori
                  ORDER BY total DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $mulai, $akhir);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Penggunaan obat (berdasarkan obat yang sudah diserahkan) pada periode
    public function penggunaanObat($mulai, $akhir)
    {
        $query = "SELECT
                    obat.nama_obat,
                    obat.satuan_obat,
                    SUM(detail_resep.jumlah_diresepkan) AS jumlah,
                    obat.stok_obat
                  FROM detail_resep
                  INNER JOIN obat ON detail_resep.id_obat = obat.id_obat
                  WHERE detail_resep.status_resep = 'Diserahkan'
                    AND detail_resep.tanggal_penyerahan >= ?
                    AND detail_resep.tanggal_penyerahan < DATE_ADD(?, INTERVAL 1 DAY)
                  GROUP BY obat.id_obat, obat.nama_obat, obat.satuan_obat, obat.stok_obat
                  ORDER BY jumlah DESC, obat.nama_obat ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $mulai, $akhir);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Daftar obat yang stoknya mencapai batas minimum
    public function obatStokMinimum()
    {
        $obat = new Obat();
        return $obat->getStokMenipis();
    }

    // Menyusun seluruh data laporan untuk satu periode (dipakai halaman laporan dan export PDF)
    public function susun($jenis, $nilai)
    {
        $periode = $this->periode($jenis, $nilai);
        if ($periode === false) {
            return false;
        }

        return [
            'periode'          => $periode,
            'kunjungan'        => $this->jumlahKunjungan($periode['mulai'], $periode['akhir']),
            'per_dokter'       => $this->kunjunganPerDokter($periode['mulai'], $periode['akhir']),
            'pendapatan'       => $this->pendapatan($periode['mulai'], $periode['akhir']),
            'pendapatan_jenis' => $this->pendapatanPerJenis($periode['mulai'], $periode['akhir']),
            'obat'             => $this->penggunaanObat($periode['mulai'], $periode['akhir']),
            'stok_minimum'     => $this->obatStokMinimum(),
        ];
    }
}
?>
