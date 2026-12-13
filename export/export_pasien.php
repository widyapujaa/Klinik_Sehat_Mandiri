<?php
session_start();
require_once '../class/control.php';

// Hanya Petugas Administrasi yang boleh mengekspor data pasien
$control = new Control();
$control->aksesExport(['Administrasi']);

require_once '../vendor/autoload.php';
require_once '../class/pasien.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Membuat object Pasien
$pasien = new Pasien();

// Mengambil seluruh data pasien
$data = $pasien->getAllPasien();

// Konfigurasi Dompdf
$options = new Options();
$options->set('isRemoteEnabled', false);

$dompdf = new Dompdf($options);

// HTML PDF
$html = '

    <style>

    body{
        font-family:Arial;
        font-size:11px;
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
        padding:6px;
        text-align:left;
    }

    </style>

        <h2>LAPORAN DATA PASIEN</h2>

        <p>
        KLINIK SEHAT MANDIRI
        <br>
        Tanggal : ' . date('d-m-Y') . '
        </p>

        <table>

        <tr>

            <th>No</th>
            <th>No. Rekam Medis</th>
            <th>NIK</th>
            <th>Nama Pasien</th>
            <th>Tanggal Lahir</th>
            <th>Jenis Kelamin</th>
            <th>No. Telepon</th>
            <th>Alamat</th>

        </tr>

';

$no = 1;

foreach ($data as $row) {

    $html .= '

        <tr>
            <td>' . $no++ . '</td>
            <td>' . htmlspecialchars($row['nomor_rekam_medis']) . '</td>
            <td>' . htmlspecialchars($row['nik']) . '</td>
            <td>' . htmlspecialchars($row['nama_pasien']) . '</td>
            <td>' . date('d-m-Y', strtotime($row['tanggal_lahir'])) . '</td>
            <td>' . htmlspecialchars($row['jenis_kelamin']) . '</td>
            <td>' . htmlspecialchars($row['nomor_telepon']) . '</td>
            <td>' . htmlspecialchars($row['alamat']) . '</td>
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
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream(
    "Laporan Data Pasien.pdf",
    ["Attachment" => false]
);
