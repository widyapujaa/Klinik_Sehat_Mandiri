<?php
session_start();
require_once '../class/control.php';

// Hanya Kasir yang boleh mencetak bukti pembayaran
$control = new Control();
$control->aksesExport(['Kasir']);

require_once '../vendor/autoload.php';
require_once '../class/pembayaran.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$pembayaran = new Pembayaran();

$id_pembayaran = $control->get('id_pembayaran');
$data = $pembayaran->getPembayaranById($id_pembayaran);

if (!$data) {
    http_response_code(404);
    exit("Data pembayaran tidak ditemukan.");
}

$detail = $pembayaran->getDetailPembayaran($id_pembayaran);

// Format angka rupiah tanpa simbol
function angka($nilai)
{
    return number_format($nilai, 0, ',', '.');
}

$html = '
<html>
<head>
<style>
    body {
        font-family: "Courier New", monospace;
        font-size: 11px;
        margin: 0;
        padding: 5px;
    }
    .center { text-align: center; }
    .garis { border-top: 1px dashed #000; margin: 5px 0; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 1px 0; vertical-align: top; }
    .kanan { text-align: right; }
</style>
</head>
<body>

<div class="center">
    <b>KLINIK SEHAT MANDIRI</b><br>
    BUKTI PEMBAYARAN
</div>

<div class="garis"></div>

<table>
    <tr><td>No. Bukti</td><td>: ' . htmlspecialchars($data['id_pembayaran']) . '</td></tr>
    <tr><td>Tanggal</td><td>: ' . date('d-m-Y H:i', strtotime($data['tanggal_pembayaran'])) . '</td></tr>
    <tr><td>Kasir</td><td>: ' . htmlspecialchars($data['nama_kasir']) . '</td></tr>
    <tr><td>Pasien</td><td>: ' . htmlspecialchars($data['nama_pasien']) . '</td></tr>
    <tr><td>No. RM</td><td>: ' . htmlspecialchars($data['nomor_rekam_medis']) . '</td></tr>
    <tr><td>Dokter</td><td>: ' . htmlspecialchars($data['nama_dokter']) . '</td></tr>
    <tr><td>Antrean</td><td>: ' . htmlspecialchars($data['nomor_antrean']) . '</td></tr>
</table>

<div class="garis"></div>

<table>';

foreach ($detail as $row) {
    $html .= '
    <tr>
        <td colspan="2">' . htmlspecialchars($row['jenis_biaya']) . '</td>
    </tr>
    <tr>
        <td>' . (int) $row['jumlah'] . ' x ' . angka($row['harga_satuan']) . '</td>
        <td class="kanan">' . angka($row['subtotal']) . '</td>
    </tr>';
}

$html .= '
</table>

<div class="garis"></div>

<table>
    <tr>
        <td><b>Total</b></td>
        <td class="kanan"><b>' . angka($data['total_pembayaran']) . '</b></td>
    </tr>
    <tr>
        <td colspan="2" class="center"><b>LUNAS</b></td>
    </tr>
</table>

<div class="garis"></div>

<div class="center">
    Terima kasih<br>
    Semoga lekas sembuh
</div>

</body>
</html>';

$options = new Options();
$options->set('isRemoteEnabled', false);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);

// Ukuran kertas struk 80mm
$dompdf->setPaper([0, 0, 226.77, 700], 'portrait');
$dompdf->render();
$dompdf->stream('bukti_' . $data['id_pembayaran'] . '.pdf', ['Attachment' => false]);
