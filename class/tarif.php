<?php
// Daftar tarif klinik (Rupiah). Diubah di sini jika tarif klinik berubah.
// Acuan: Pola Tarif Klinik Pratama Poltekkes Denpasar 2025 (tarif tindakan dan pemeriksaan umum),
// tarif konsultasi dokter spesialis Denpasar (kisaran Rp 250.000 - Rp 750.000 per pertemuan).
class Tarif
{
    // Tarif pemeriksaan berdasarkan jenis kunjungan
    const PEMERIKSAAN = [
        'Umum'      => 50000,
        'Spesialis' => 260000,
        'Kontrol'   => 40000,
        'Rujukan'   => 60000,
    ];

    // Tarif tindakan medis. Dokter memilih tindakan pada rekam medis,
    // lalu biayanya masuk otomatis ke pembayaran (kasir tidak mengisi manual)
    const TINDAKAN = [
        'Nebulizer'                 => 75000,
        'Rawat Luka 1-10 cm'        => 50000,
        'Rawat Luka 11-30 cm'       => 75000,
        'Jahit Luka 1-5 Jahitan'    => 75000,
        'Jahit Luka >5 Jahitan'     => 100000,
        'Buka Jahitan'              => 50000,
        'Insisi Abses'              => 100000,
        'Ekstraksi Kuku'            => 75000,
        'Pembersihan Telinga'       => 60000,
        'Injeksi IM/IV'             => 30000,
        'Pemasangan Infus Dewasa'   => 75000,
        'Pemasangan Infus Anak'     => 100000,
        'EKG'                       => 100000,
        'Cek Gula Darah'            => 30000,
        'Cek Asam Urat'             => 50000,
        'Cek Kolesterol'            => 50000,
    ];

    // Pemisah nama tindakan pada kolom rekam_medis.tindakan
    const PEMISAH = '; ';
}
?>
