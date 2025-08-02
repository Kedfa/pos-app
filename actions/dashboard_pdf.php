<?php
// pos-app/actions/dashboard_pdf.php

// 1) Loading koneksi DB, session, dan Composer autoloader
session_start();
require_once __DIR__ . '/../config/db.php';



// Pastikan vendor/autoload.php ada
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    die("Error: vendor/autoload.php tidak ditemukan. Pastikan Anda sudah menjalankan 'composer install'.");
}
require_once $autoloadPath;

use Dompdf\Dompdf;
use Dompdf\Options;

// 3) Tangkap HTML dari dashboard_report.php
ob_start();
include __DIR__ . '/../pages/dashboard_report.php';
$html = ob_get_clean();

// 4) Konfigurasi Dompdf
$options = new Options();
$options->set('defaultFont', 'Helvetica');
$options->set('isRemoteEnabled', true); // jika butuh memuat asset via URL

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// 5) Stream output ke browser (tanpa attachment, agar user bisa download/print)
$filename = 'Laporan_Harian_' . date('Ymd') . '.pdf';
$dompdf->stream($filename, ["Attachment" => false]);
exit;
