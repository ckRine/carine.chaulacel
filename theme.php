<?php

require_once __DIR__ . '/common/conf.php';
require_once __DIR__ . '/common/CvRepository.php';

$cvId = isset($_GET['cv']) && is_string($_GET['cv']) ? $_GET['cv'] : 'cv';
$record = (new CvRepository())->get($cvId);
if ($record === null) {
  http_response_code(404);
  exit;
}

header('Content-Type: text/css; charset=UTF-8');
header('Cache-Control: no-store');

$theme = $record['theme'];
echo ':root{--cv-primary:' . $theme['primary'] . ';--cv-secondary:' . $theme['secondary'] . ';--cv-accent:' . $theme['accent'] . ';}';
echo '.cv-nav>a:not(.btn-pdf){color:var(--cv-primary)}';
echo '.cv-nav>a:not(.btn-pdf):hover{color:var(--cv-accent)}';
echo '.hero{background:linear-gradient(135deg,var(--cv-primary) 0%,var(--cv-secondary) 50%,var(--cv-accent) 100%)}';
echo '.section-title,.card h4{color:var(--cv-primary)}';
echo '.job::before{background:var(--cv-accent)}';
echo '.pill{border-color:var(--cv-primary);color:var(--cv-primary)}';
echo '.interest-list li::before{background:linear-gradient(90deg,var(--cv-primary),var(--cv-accent))}';
echo '.btn-pdf{background:linear-gradient(135deg,var(--cv-primary),var(--cv-secondary))}';
