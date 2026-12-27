<?php
require_once __DIR__ . '/common/conf.php';
require_once __DIR__ . '/common/CvRepository.php';

$pages = ['cv', 'cv2', 'motivation'];

$page = 'cv';
if (isset($_GET['page']) && is_string($_GET['page']) && in_array($_GET['page'], $pages, true)) {
  $page = $_GET['page'];
}

$cvId = $page === 'cv2' ? 'cv2' : 'cv';
if ($page === 'cv' && isset($_GET['cv']) && is_string($_GET['cv'])) {
  $cvId = $_GET['cv'];
}

$repository = new CvRepository();
$record = $repository->get($cvId);
if ($record === null) {
  http_response_code(404);
  echo 'CV introuvable.';
  exit;
}

echo $twig->render($page . '.twig', $repository->templateData($record));
