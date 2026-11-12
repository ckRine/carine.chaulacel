<?php

require_once __DIR__ . '/common/conf.php';
require_once __DIR__ . '/common/data.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Pour dompdf, les images doivent être référencées en chemin absolu file://
$statics_abs = 'file://' . str_replace('\\', '/', __DIR__) . '/statics';

// Générer le HTML via Twig en surchargeant statics_path pour le PDF
$html = $twig->render('cv_pdf.twig', array_merge($cv_data, [
	'statics_path' => $statics_abs,
]));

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
$filename = 'CV_Carine_Chaulacel.pdf';

// Forcer le téléchargement
$dompdf->stream($filename, ['Attachment' => true]);
