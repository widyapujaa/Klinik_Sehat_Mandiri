# Sistem Informasi Terintegrasi Klinik Sehat Mandiri

PHP native (OOP + mysqli prepared statement), struktur dan tampilan dibuat sama seperti proyek `pos_apotek`,
dengan alur mengikuti dokumen SKPL dan perancangan (KF-01 s.d. KF-08).

## Cara menjalankan di XAMPP
1. Salin folder `klinik_sehat_mandiri` ke `C:\xampp\htdocs\`.
2. Salin folder `vendor` dari proyek `pos_apotek` ke dalam folder ini
   (atau jalankan `composer install` di folder ini). Vendor hanya dipakai untuk export PDF (Dompdf).
3. Jalankan Apache dan MySQL di XAMPP Control Panel.
4. Buka phpMyAdmin, lalu **Import** file `config/klinik_sehat_mandiri.sql`
   (file ini sudah membuat database `klinik_sehat_mandiri` beserta data contoh).
5. Buka `http://localhost/klinik_sehat_mandiri/page/login.php`.

Pengaturan koneksi ada di `config/Database.php` (default: root, tanpa password).

## Akun contoh (password awal semua: `klinik123`)
| Username | Peran |
|---|---|
| admin01 | Administrasi |
| dokter01 / dokter02 | Dokter |
| perawat01 | Perawat |
| farmasi01 | Farmasi |
| kasir01 | Kasir |
| kepala01 | Kepala Klinik |

## Alur sistem
1. **Administrasi**: daftarkan pasien (deteksi data ganda) lalu daftarkan kunjungan, nomor antrean otomatis per dokter per hari.
2. **Dokter**: klik *Periksa* pada antrean, isi rekam medis (+ resep opsional).
3. **Farmasi**: proses resep lalu serahkan obat (stok berkurang, ada peringatan stok menipis).
4. **Kasir**: bayar kunjungan yang selesai (rincian pemeriksaan, tindakan, obat), cetak bukti pembayaran.
5. **Kepala Klinik**: lihat laporan harian/bulanan dan export PDF (tanpa menu Pengguna; kelola pengguna hanya Administrasi).

## ID pengguna dan tarif
- ID pengguna mengikuti peran: Dokter `DR001`, Kasir `KR001`, Administrasi `AD001`, Perawat `PR001`, Farmasi `FM001`, Kepala Klinik `KK001`.
- Semua tarif ada di `class/tarif.php` (pemeriksaan per jenis kunjungan dan daftar tindakan). Dokter memilih tindakan pada rekam medis,
  biayanya masuk otomatis ke pembayaran, kasir tidak mengisi harga.

## Struktur folder
`config/` koneksi + SQL, `class/` satu class per tabel, `page/` halaman per modul, `export/` PDF,
`css/` `js/` `bootstrap/` aset.
