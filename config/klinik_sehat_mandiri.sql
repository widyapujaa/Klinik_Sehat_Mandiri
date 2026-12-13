-- ============================================================
-- Sistem Informasi Terintegrasi Klinik Sehat Mandiri
-- Database : klinik_sehat_mandiri
-- Dibuat berdasarkan Kamus Data (KD-01 s.d. KD-09), ERD Logis,
-- dan hasil Normalisasi 3NF pada dokumen perancangan.
-- Cara pakai: phpMyAdmin (XAMPP) > Import > pilih file ini.
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+08:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `klinik_sehat_mandiri`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `klinik_sehat_mandiri`;

-- Hapus tabel lama (urutan dari tabel anak ke tabel induk)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `detail_pembayaran`;
DROP TABLE IF EXISTS `pembayaran`;
DROP TABLE IF EXISTS `detail_resep`;
DROP TABLE IF EXISTS `resep`;
DROP TABLE IF EXISTS `rekam_medis`;
DROP TABLE IF EXISTS `kunjungan`;
DROP TABLE IF EXISTS `obat`;
DROP TABLE IF EXISTS `pasien`;
DROP TABLE IF EXISTS `pengguna`;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- KD-01 : PENGGUNA
-- Seluruh peran (Administrasi, Dokter, Perawat, Farmasi, Kasir,
-- Kepala Klinik) disimpan dalam satu tabel, dibedakan jenis_pengguna
-- ------------------------------------------------------------
CREATE TABLE `pengguna` (
  `id_pengguna`    varchar(12)  NOT NULL,
  `username`       varchar(50)  NOT NULL,
  `password`       varchar(255) NOT NULL,
  `nama_pengguna`  varchar(100) NOT NULL,
  `jenis_pengguna` varchar(20)  NOT NULL,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `uk_pengguna_username` (`username`),
  CONSTRAINT `chk_pengguna_jenis` CHECK (`jenis_pengguna` IN
    ('Administrasi','Dokter','Perawat','Farmasi','Kasir','Kepala Klinik'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- KD-02 : PASIEN
-- ------------------------------------------------------------
CREATE TABLE `pasien` (
  `id_pasien`         varchar(12)  NOT NULL,
  `nomor_rekam_medis` varchar(20)  NOT NULL,
  `nik`               varchar(16)  NOT NULL,
  `nama_pasien`       varchar(100) NOT NULL,
  `tanggal_lahir`     date         NOT NULL,
  `jenis_kelamin`     varchar(20)  NOT NULL,
  `alamat`            text         NOT NULL,
  `nomor_telepon`     varchar(15)  NOT NULL,
  PRIMARY KEY (`id_pasien`),
  UNIQUE KEY `uk_pasien_nomor_rm` (`nomor_rekam_medis`),
  UNIQUE KEY `uk_pasien_nik` (`nik`),
  KEY `idx_pasien_nama` (`nama_pasien`),
  CONSTRAINT `chk_pasien_jk` CHECK (`jenis_kelamin` IN ('Laki-laki','Perempuan'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- KD-03 : KUNJUNGAN
-- ------------------------------------------------------------
CREATE TABLE `kunjungan` (
  `id_kunjungan`      varchar(12) NOT NULL,
  `id_dokter`         varchar(12) NOT NULL,
  `id_pasien`         varchar(12) NOT NULL,
  `tanggal_kunjungan` datetime    NOT NULL,
  `nomor_antrean`     varchar(10) NOT NULL,
  `jenis_kunjungan`   varchar(20) NOT NULL,
  `status`            varchar(20) NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (`id_kunjungan`),
  KEY `idx_kunjungan_dokter_tgl` (`id_dokter`,`tanggal_kunjungan`),
  KEY `idx_kunjungan_pasien` (`id_pasien`),
  KEY `idx_kunjungan_tgl` (`tanggal_kunjungan`),
  CONSTRAINT `fk_kunjungan_dokter` FOREIGN KEY (`id_dokter`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_kunjungan_pasien` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`),
  CONSTRAINT `chk_kunjungan_jenis` CHECK (`jenis_kunjungan` IN ('Umum','Spesialis','Kontrol','Rujukan')),
  CONSTRAINT `chk_kunjungan_status` CHECK (`status` IN ('Menunggu','Sedang Diperiksa','Selesai','Batal'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- KD-04 : REKAM MEDIS  (1 kunjungan = maksimal 1 rekam medis)
-- ------------------------------------------------------------
CREATE TABLE `rekam_medis` (
  `id_rekam_medis`      varchar(16) NOT NULL,
  `id_kunjungan`        varchar(12) NOT NULL,
  `id_dokter`           varchar(12) NOT NULL,
  `tanggal_pemeriksaan` datetime    NOT NULL,
  `keluhan`             text        NOT NULL,
  `hasil_pemeriksaan`   text        NOT NULL,
  `diagnosis`           text        NOT NULL,
  `tindakan`            text        NOT NULL,
  PRIMARY KEY (`id_rekam_medis`),
  UNIQUE KEY `uk_rekam_medis_kunjungan` (`id_kunjungan`),
  KEY `idx_rekam_medis_dokter` (`id_dokter`),
  CONSTRAINT `fk_rm_kunjungan` FOREIGN KEY (`id_kunjungan`) REFERENCES `kunjungan` (`id_kunjungan`),
  CONSTRAINT `fk_rm_dokter` FOREIGN KEY (`id_dokter`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- KD-06 : OBAT
-- Stok tidak boleh negatif. Batas minimum stok diatur pada
-- aplikasi (konstanta Obat::STOK_MINIMUM = 10).
-- ------------------------------------------------------------
CREATE TABLE `obat` (
  `id_obat`     varchar(12)  NOT NULL,
  `nama_obat`   varchar(100) NOT NULL,
  `satuan_obat` varchar(20)  NOT NULL,
  `harga_obat`  int          NOT NULL,
  `stok_obat`   int          NOT NULL,
  `jenis_obat`  varchar(30)  NOT NULL,
  PRIMARY KEY (`id_obat`),
  KEY `idx_obat_nama` (`nama_obat`),
  CONSTRAINT `chk_obat_harga` CHECK (`harga_obat` >= 0),
  CONSTRAINT `chk_obat_stok` CHECK (`stok_obat` >= 0),
  CONSTRAINT `chk_obat_jenis` CHECK (`jenis_obat` IN ('Obat Bebas','Obat Bebas Terbatas','Obat Keras'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- KD-05 : RESEP  (1 rekam medis dapat menghasilkan beberapa resep)
-- ------------------------------------------------------------
CREATE TABLE `resep` (
  `id_resep`        varchar(12) NOT NULL,
  `id_rekam_medis`  varchar(16) NOT NULL,
  `tanggal_resep`   datetime    NOT NULL,
  PRIMARY KEY (`id_resep`),
  KEY `idx_resep_rm` (`id_rekam_medis`),
  CONSTRAINT `fk_resep_rm` FOREIGN KEY (`id_rekam_medis`) REFERENCES `rekam_medis` (`id_rekam_medis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- KD-07 : DETAIL RESEP
-- id_petugas_farmasi dan tanggal_penyerahan bernilai NULL saat resep
-- baru dibuat dokter; terisi ketika petugas farmasi memproses /
-- menyerahkan obat.
-- ------------------------------------------------------------
CREATE TABLE `detail_resep` (
  `id_detail_resep`    varchar(12) NOT NULL,
  `id_resep`           varchar(12) NOT NULL,
  `id_obat`            varchar(12) NOT NULL,
  `id_petugas_farmasi` varchar(12) DEFAULT NULL,
  `jumlah_diresepkan`  int         NOT NULL,
  `status_resep`       varchar(20) NOT NULL DEFAULT 'Menunggu',
  `tanggal_penyerahan` datetime    DEFAULT NULL,
  PRIMARY KEY (`id_detail_resep`),
  UNIQUE KEY `uk_detail_resep_obat` (`id_resep`,`id_obat`),
  KEY `idx_detail_resep_obat` (`id_obat`),
  KEY `idx_detail_resep_petugas` (`id_petugas_farmasi`),
  CONSTRAINT `fk_dr_resep` FOREIGN KEY (`id_resep`) REFERENCES `resep` (`id_resep`),
  CONSTRAINT `fk_dr_obat` FOREIGN KEY (`id_obat`) REFERENCES `obat` (`id_obat`),
  CONSTRAINT `fk_dr_petugas` FOREIGN KEY (`id_petugas_farmasi`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `chk_dr_jumlah` CHECK (`jumlah_diresepkan` > 0),
  CONSTRAINT `chk_dr_status` CHECK (`status_resep` IN ('Menunggu','Diproses','Diserahkan'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- KD-08 : PEMBAYARAN  (1 kunjungan = maksimal 1 pembayaran)
-- Kunjungan yang sudah memiliki baris pembayaran berstatus LUNAS.
-- ------------------------------------------------------------
CREATE TABLE `pembayaran` (
  `id_pembayaran`      varchar(12) NOT NULL,
  `id_kunjungan`       varchar(12) NOT NULL,
  `id_kasir`           varchar(12) NOT NULL,
  `tanggal_pembayaran` datetime    NOT NULL,
  `total_pembayaran`   int         NOT NULL,
  PRIMARY KEY (`id_pembayaran`),
  UNIQUE KEY `uk_pembayaran_kunjungan` (`id_kunjungan`),
  KEY `idx_pembayaran_kasir` (`id_kasir`),
  KEY `idx_pembayaran_tgl` (`tanggal_pembayaran`),
  CONSTRAINT `fk_pembayaran_kunjungan` FOREIGN KEY (`id_kunjungan`) REFERENCES `kunjungan` (`id_kunjungan`),
  CONSTRAINT `fk_pembayaran_kasir` FOREIGN KEY (`id_kasir`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- KD-09 : DETAIL PEMBAYARAN
-- ------------------------------------------------------------
CREATE TABLE `detail_pembayaran` (
  `id_detail_pembayaran` varchar(12) NOT NULL,
  `id_pembayaran`        varchar(12) NOT NULL,
  `jenis_biaya`          varchar(60) NOT NULL,
  `jumlah`               int         NOT NULL,
  `harga_satuan`         int         NOT NULL,
  `subtotal`             int         NOT NULL,
  PRIMARY KEY (`id_detail_pembayaran`),
  KEY `idx_dp_pembayaran` (`id_pembayaran`),
  CONSTRAINT `fk_dp_pembayaran` FOREIGN KEY (`id_pembayaran`) REFERENCES `pembayaran` (`id_pembayaran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- DATA AWAL (contoh)
-- Password seluruh akun contoh : klinik123
-- ============================================================

INSERT INTO `pengguna` (`id_pengguna`, `username`, `password`, `nama_pengguna`, `jenis_pengguna`) VALUES
('AD001', 'admin01',   '$2y$10$US52p1DiX68Q4t8UdfuLhuIBrMT5JJcyO2J2lLhbDnqEIwoAiYUJK', 'Ni Made Wulandari',            'Administrasi'),
('DR001', 'dokter01',  '$2y$10$US52p1DiX68Q4t8UdfuLhuIBrMT5JJcyO2J2lLhbDnqEIwoAiYUJK', 'dr. I Wayan Adi Putra',        'Dokter'),
('DR002', 'dokter02',  '$2y$10$US52p1DiX68Q4t8UdfuLhuIBrMT5JJcyO2J2lLhbDnqEIwoAiYUJK', 'dr. Ni Kadek Ayu Lestari, Sp.PD', 'Dokter'),
('PR001', 'perawat01', '$2y$10$US52p1DiX68Q4t8UdfuLhuIBrMT5JJcyO2J2lLhbDnqEIwoAiYUJK', 'Ni Luh Putu Handayani',       'Perawat'),
('FM001', 'farmasi01', '$2y$10$US52p1DiX68Q4t8UdfuLhuIBrMT5JJcyO2J2lLhbDnqEIwoAiYUJK', 'I Gede Surya Darma',          'Farmasi'),
('KR001', 'kasir01',   '$2y$10$US52p1DiX68Q4t8UdfuLhuIBrMT5JJcyO2J2lLhbDnqEIwoAiYUJK', 'Ni Komang Tri Utami',         'Kasir'),
('KK001', 'kepala01',  '$2y$10$US52p1DiX68Q4t8UdfuLhuIBrMT5JJcyO2J2lLhbDnqEIwoAiYUJK', 'dr. I Nyoman Bagus Mahendra', 'Kepala Klinik');

INSERT INTO `pasien` (`id_pasien`, `nomor_rekam_medis`, `nik`, `nama_pasien`, `tanggal_lahir`, `jenis_kelamin`, `alamat`, `nomor_telepon`) VALUES
('PS001', 'RM-000001', '5171014101900001', 'Ni Luh Sari Dewi',      '1990-01-01', 'Perempuan', 'Jl. Tukad Balian No. 12, Denpasar',     '081234567890'),
('PS002', 'RM-000002', '5171010202850002', 'I Made Adi Wirawan',    '1985-02-02', 'Laki-laki', 'Jl. Raya Puputan No. 8, Denpasar',      '081298765432'),
('PS003', 'RM-000003', '5171014303780003', 'Ketut Ayu Pradnyani',   '1978-03-03', 'Perempuan', 'Jl. Gatot Subroto No. 45, Denpasar',    '081337001122'),
('PS004', 'RM-000004', '5171010404950004', 'Putu Gede Mahendra',    '1995-04-04', 'Laki-laki', 'Jl. Sunset Road No. 3, Kuta',           '085738002233'),
('PS005', 'RM-000005', '5171014505010005', 'Kadek Rina Susanti',    '2001-05-05', 'Perempuan', 'Jl. Imam Bonjol No. 21, Denpasar',      '087862003344'),
('PS006', 'RM-000006', '5171010606650006', 'Wayan Sudarsana',       '1965-06-06', 'Laki-laki', 'Jl. Hayam Wuruk No. 77, Denpasar',      '081805004455'),
('PS007', 'RM-000007', '5171014707920007', 'Komang Dewi Lestari',   '1992-07-07', 'Perempuan', 'Jl. Teuku Umar No. 9, Denpasar',        '081916005566'),
('PS008', 'RM-000008', '5171010808100008', 'Nyoman Agus Pratama',   '2010-08-08', 'Laki-laki', 'Jl. Bypass Ngurah Rai No. 150, Sanur',  '082144006677');

INSERT INTO `obat` (`id_obat`, `nama_obat`, `satuan_obat`, `harga_obat`, `stok_obat`, `jenis_obat`) VALUES
('OB001', 'Paracetamol 500 mg', 'Tablet', 1500,  120, 'Obat Bebas'),
('OB002', 'Amoxicillin 500 mg', 'Kapsul', 3500,  80,  'Obat Keras'),
('OB003', 'Ambroxol 30 mg',     'Tablet', 2000,  60,  'Obat Bebas Terbatas'),
('OB004', 'Ibuprofen 400 mg',   'Tablet', 2500,  45,  'Obat Bebas Terbatas'),
('OB005', 'Cetirizine 10 mg',   'Tablet', 2500,  8,   'Obat Bebas Terbatas'),
('OB006', 'Omeprazole 20 mg',   'Kapsul', 4000,  50,  'Obat Keras'),
('OB007', 'Metformin 500 mg',   'Tablet', 1800,  6,   'Obat Keras'),
('OB008', 'Amlodipine 5 mg',    'Tablet', 3000,  40,  'Obat Keras'),
('OB009', 'Vitamin C 500 mg',   'Tablet', 1000,  200, 'Obat Bebas'),
('OB010', 'Antasida DOEN',      'Strip',  5000,  25,  'Obat Bebas'),
('OB011', 'Salbutamol 2 mg',    'Tablet', 1200,  5,   'Obat Keras'),
('OB012', 'OBH Sirup 100 ml',   'Botol',  18000, 18,  'Obat Bebas Terbatas');

-- Kunjungan contoh (2 hari lalu, kemarin, dan hari ini)
INSERT INTO `kunjungan` (`id_kunjungan`, `id_dokter`, `id_pasien`, `tanggal_kunjungan`, `nomor_antrean`, `jenis_kunjungan`, `status`) VALUES
('KJ001', 'DR001', 'PS001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:30:00'), 'A001', 'Umum',      'Selesai'),
('KJ002', 'DR002', 'PS002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:00:00'), 'A001', 'Spesialis', 'Selesai'),
('KJ003', 'DR001', 'PS003', TIMESTAMP(CURDATE(), '08:15:00'), 'A001', 'Umum',      'Selesai'),
('KJ004', 'DR001', 'PS004', TIMESTAMP(CURDATE(), '08:40:00'), 'A002', 'Kontrol',    'Sedang Diperiksa'),
('KJ005', 'DR002', 'PS005', TIMESTAMP(CURDATE(), '08:45:00'), 'A001', 'Umum',      'Menunggu'),
('KJ006', 'DR001', 'PS006', TIMESTAMP(CURDATE(), '09:05:00'), 'A003', 'Umum',      'Menunggu'),
('KJ007', 'DR002', 'PS007', TIMESTAMP(CURDATE(), '09:10:00'), 'A002', 'Rujukan',    'Batal');

INSERT INTO `rekam_medis` (`id_rekam_medis`, `id_kunjungan`, `id_dokter`, `tanggal_pemeriksaan`, `keluhan`, `hasil_pemeriksaan`, `diagnosis`, `tindakan`) VALUES
('REM001', 'KJ001', 'DR001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:45:00'),
 'Batuk dan pilek sejak 3 hari, disertai demam ringan.',
 'Suhu 37,5 C, tenggorokan hiperemis, tekanan darah 120/80 mmHg.',
 'ISPA (Infeksi Saluran Pernapasan Akut)',
 '-'),
('REM002', 'KJ002', 'DR002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:20:00'),
 'Sering haus, sering buang air kecil, mudah lelah.',
 'Gula darah sewaktu 240 mg/dL, tekanan darah 140/90 mmHg.',
 'Diabetes Melitus Tipe 2',
 'Cek Gula Darah'),
('REM003', 'KJ003', 'DR001', TIMESTAMP(CURDATE(), '08:30:00'),
 'Nyeri ulu hati dan mual sejak kemarin malam.',
 'Nyeri tekan epigastrium, tekanan darah 110/70 mmHg.',
 'Dispepsia',
 '-');

INSERT INTO `resep` (`id_resep`, `id_rekam_medis`, `tanggal_resep`) VALUES
('RS001', 'REM001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:50:00')),
('RS002', 'REM002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:25:00')),
('RS003', 'REM003', TIMESTAMP(CURDATE(), '08:35:00'));

INSERT INTO `detail_resep` (`id_detail_resep`, `id_resep`, `id_obat`, `id_petugas_farmasi`, `jumlah_diresepkan`, `status_resep`, `tanggal_penyerahan`) VALUES
('DRS001', 'RS001', 'OB001', 'FM001', 10, 'Diserahkan', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '10:05:00')),
('DRS002', 'RS001', 'OB003', 'FM001', 6,  'Diserahkan', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '10:05:00')),
('DRS003', 'RS002', 'OB007', 'FM001', 30, 'Diserahkan', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:40:00')),
('DRS004', 'RS002', 'OB009', 'FM001', 30, 'Diserahkan', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:40:00')),
('DRS005', 'RS003', 'OB006', NULL,     10, 'Menunggu',   NULL),
('DRS006', 'RS003', 'OB010', NULL,     3,  'Menunggu',   NULL);

INSERT INTO `pembayaran` (`id_pembayaran`, `id_kunjungan`, `id_kasir`, `tanggal_pembayaran`, `total_pembayaran`) VALUES
('PB001', 'KJ001', 'KR001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '10:15:00'), 77000),
('PB002', 'KJ002', 'KR001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:50:00'), 374000);

INSERT INTO `detail_pembayaran` (`id_detail_pembayaran`, `id_pembayaran`, `jenis_biaya`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
('DPB001', 'PB001', 'Pemeriksaan',              1,  50000,  50000),
('DPB002', 'PB001', 'Obat: Paracetamol 500 mg', 10, 1500,   15000),
('DPB003', 'PB001', 'Obat: Ambroxol 30 mg',     6,  2000,   12000),
('DPB004', 'PB002', 'Pemeriksaan',              1,  260000, 260000),
('DPB005', 'PB002', 'Tindakan: Cek Gula Darah', 1,  30000,  30000),
('DPB006', 'PB002', 'Obat: Metformin 500 mg',   30, 1800,   54000),
('DPB007', 'PB002', 'Obat: Vitamin C 500 mg',   30, 1000,   30000);
