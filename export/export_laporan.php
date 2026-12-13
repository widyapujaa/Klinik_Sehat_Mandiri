<?php
session_start();
require_once '../class/control.php';

// Hanya Kepala Klinik yang boleh mengekspor laporan
$control = new Control();
$control->aksesExport(['Kepala Klinik']);

require_once '../vendor/autoload.php';
require_once '../class/laporan.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$laporan = new Laporan();

$jenis = $control->get('jenis');
if (!in_array($jenis, ['harian', 'bulanan'])) {
    $jenis = 'harian';
}
$nilai = $control->get('nilai');
if ($nilai === '') {
    $nilai = ($jenis === 'harian') ? date('Y-m-d') : date('Y-m');
}

$data = $laporan->susun($jenis, $nilai);
if ($data === false) {
    http_response_code(400);
    exit(htmlspecialchars($laporan->getError()));
}

$kunjungan = $data['kunjungan'];

function rp($nilai)
{
    return 'Rp ' . number_format($nilai, 0, ',', '.');
}

// Konfigurasi Dompdf
$options = new Options();
$options->set('isRemoteEnabled', false);

$dompdf = new Dompdf($options);

$html = '

    <style>

    body{
        font-family:Arial;
        font-size:12px;
    }

    h2{
        text-align:center;
        margin-bottom:5px;
    }

    h3{
        margin:22px 0 4px 0;
    }

    p{
        text-align:center;
        color:#666;
        margin-top:0;
    }

    table{
        width:100%;
        border-collapse:collapse;
        margin-top:6px;
    }

    th{
        background:#198754;
        color:white;
    }

    th,td{
        border:1px solid #000;
        padding:6px;
        text-align:left;
    }

    .kanan{
        text-align:right;
    }

    </style>

        <h2>LAPORAN KLINIK SEHAT MANDIRI</h2>

        <p>
        Periode : ' . htmlspecialchars($data['periode']['label']) . '
        </p>

        <h3>Ringkasan</h3>
        <table>
            <tr><td>Total kunjungan</td><td class="kanan">' . $kunjungan['total'] . '</td></tr>
            <tr><td>Kunjungan selesai</td><td class="kanan">' . $kunjungan['Selesai'] . '</td></tr>
            <tr><td>Kunjungan dibatalkan</td><td class="kanan">' . $kunjungan['Batal'] . '</td></tr>
            <tr><td>Jumlah transaksi pembayaran</td><td class="kanan">' . (int) $data['pendapatan']['jumlah_transaksi'] . '</td></tr>
            <tr><td><b>Total pendapatan</b></td><td class="kanan"><b>' . rp($data['pendapatan']['total']) . '</b></td></tr>
        </table>

        <h3>Kunjungan per Dokter</h3>
        <table>
            <tr><th>Dokter</th><th>Total</th><th>Selesai</th><th>Batal</th></tr>';

foreach ($data['per_dokter'] as $row) {
    $html .= '
            <tr>
                <td>' . htmlspecialchars($row['nama_dokter']) . '</td>
                <td class="kanan">' . $row['total'] . '</td>
                <td class="kanan">' . $row['selesai'] . '</td>
                <td class="kanan">' . $row['batal'] . '</td>
            </tr>';
}

$html .= '
        </table>

        <h3>Pendapatan per Jenis Biaya</h3>
        <table>
            <tr><th>Jenis Biaya</th><th>Total</th></tr>';

if (count($data['pendapatan_jenis']) > 0) {
    foreach ($data['pendapatan_jenis'] as $row) {
        $html .= '
            <tr>
                <td>' . htmlspecialchars($row['kategori']) . '</td>
                <td class="kanan">' . rp($row['total']) . '</td>
            </tr>';
    }
} else {
    $html .= '<tr><td colspan="2">Belum ada pendapatan pada periode ini.</td></tr>';
}

$html .= '
        </table>

        <h3>Penggunaan Obat</h3>
        <table>
            <tr><th>Obat</th><th>Diserahkan</th><th>Stok Sisa</th></tr>';

if (count($data['obat']) > 0) {
    foreach ($data['obat'] as $row) {
        $html .= '
            <tr>
                <td>' . htmlspecialchars($row['nama_obat']) . '</td>
                <td class="kanan">' . $row['jumlah'] . ' ' . htmlspecialchars($row['satuan_obat']) . '</td>
                <td class="kanan">' . $row['stok_obat'] . '</td>
            </tr>';
    }
} else {
    $html .= '<tr><td colspan="3">Belum ada obat diserahkan pada periode ini.</td></tr>';
}

$html .= '
        </table>

        <h3>Obat Stok Menipis (&le; ' . Obat::STOK_MINIMUM . ')</h3>
        <table>
            <tr><th>Obat</th><th>Stok</th></tr>';

if (count($data['stok_minimum']) > 0) {
    foreach ($data['stok_minimum'] as $row) {
        $html .= '
            <tr>
                <td>' . htmlspecialchars($row['nama_obat']) . '</td>
                <td class="kanan">' . $row['stok_obat'] . ' ' . htmlspecialchars($row['satuan_obat']) . '</td>
            </tr>';
    }
} else {
    $html .= '<tr><td colspan="2">Semua stok obat aman.</td></tr>';
}

$html .= '
        </table>

        <br><br>
        <p style="text-align:right">
        Dicetak oleh : ' . htmlspecialchars($_SESSION['nama'] ?? '-') . '
        <br>
        Dicetak pada :
        ' . date('d-m-Y H:i:s') . '
        </p>

        ';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream(
    "Laporan Klinik " . $data['periode']['mulai'] . ".pdf",
    ["Attachment" => false]
);
