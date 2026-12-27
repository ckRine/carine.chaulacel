<?php

require_once __DIR__ . '/common/conf.php';
require_once __DIR__ . '/common/CvRepository.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$cvId = isset($_GET['cv']) && is_string($_GET['cv']) ? $_GET['cv'] : 'cv';
$repository = new CvRepository();
$record = $repository->get($cvId);
if ($record === null) {
  http_response_code(404);
  exit('CV introuvable.');
}

$statics_abs = 'file://' . str_replace('\\', '/', __DIR__) . '/statics';
$cv_data = $repository->templateData($record);
$cv_data['statics_path'] = $statics_abs;
$html = $twig->render('cv_pdf.twig', $cv_data);

// Configurer dompdf
$options = new Options();
$options->set('defaultFont', 'DejaVu Sans');
$options->set('isRemoteEnabled', false);
$options->set('isHtml5ParserEnabled', true);
$options->set('chroot', __DIR__ . '/statics');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Nom du fichier téléchargé
$filename = $cvId === 'cv' ? 'CV_Carine_Chaulacel.pdf' : 'CV_' . $cvId . '.pdf';

// Forcer le téléchargement
$dompdf->stream($filename, ['Attachment' => true]);
