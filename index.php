<?php
require_once __DIR__ . '/common/conf.php';
require_once __DIR__ . '/common/data.php';

// Pages autorisées
$pages = ['cv', 'cv-copy', 'motivation'];

$page = 'cv';
if (isset($_GET['page']) && in_array($_GET['page'], $pages)) {
	$page = $_GET['page'];
}

// Rendre le template avec toutes les données du CV
echo $twig->render($page . '.twig', $cv_data);
