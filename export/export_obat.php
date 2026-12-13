<?php
session_start();
require_once '../class/control.php';

// Hanya Petugas Farmasi yang boleh mengekspor data obat
$control = new Control();
$control->aksesExport(['Farmasi']);

require_once '../vendor/autoload.php';
require_once '../class/obat.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Membuat object Obat
$obat = new Obat();

// Mengambil seluruh data obat
$data = $obat->getAllObat();

// Konfigurasi Dompdf
$options = new Options();
$options->set('isRemoteEnabled', false);

$dompdf = new Dompdf($options);

// HTML PDF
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

    p{
        text-align:center;
        color:#666;
        margin-top:0;
    }

    table{
        width:100%;
        border-collapse:collapse;
        margin-top:20px;
    }

    th{
        background:#198754;
        color:white;
    }

    th,td{
        border:1px solid #000;
        padding:8px;
        text-align:left;
    }

    .kanan{
        text-align:right;
    }

    .menipis{
        color:#c00;
        font-weight:bold;
    }

    </style>

        <h2>LAPORAN DATA OBAT</h2>

        <p>
        KLINIK SEHAT MANDIRI
        <br>
        Tanggal : ' . date('d-m-Y') . '
        </p>

        <table>

        <tr>

            <th>No</th>
            <th>ID Obat</th>
            <th>Nama Obat</th>
            <th>Jenis</th>
            <th>Satuan</th>
            <th>Harga</th>
            <th>Stok</th>

        </tr>

';

$no = 1;

foreach ($data as $row) {

    $menipis = ($row['stok_obat'] <= Obat::STOK_MINIMUM);

    $html .= '

        <tr>
            <td>' . $no++ . '</td>
            <td>' . htmlspecialchars($row['id_obat']) . '</td>
            <td>' . htmlspecialchars($row['nama_obat']) . '</td>
            <td>' . htmlspecialchars($row['jenis_obat']) . '</td>
            <td>' . htmlspecialchars($row['satuan_obat']) . '</td>
            <td class="kanan">Rp ' . number_format($row['harga_obat'], 0, ',', '.') . '</td>
            <td class="kanan ' . ($menipis ? 'menipis' : '') . '">' . (int) $row['stok_obat'] . ($menipis ? ' (menipis)' : '') . '</td>
        </tr>

        ';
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
    "Laporan Data Obat.pdf",
    ["Attachment" => false]
);
