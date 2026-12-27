<?php

$host = $_SERVER['HTTP_HOST'];
if (str_contains($host, '.com')) {
  // Production : domaine racine
  define('ENV_TYPE', 'prod');
  define('ROOT_PATH', '');
} elseif (str_contains($host, 'carine.chaulacel.test') || str_contains($host, 'carine.local')) {
  // Développement via virtual host : le DocumentRoot pointe déjà vers ce dossier
  define('ENV_TYPE', 'dev');
  define('ROOT_PATH', '');
} else {
  // Développement via sous-dossier : ex. localhost/carine.chaulacel/
  define('ENV_TYPE', 'dev');
  define('ROOT_PATH', '/carine.chaulacel');
}

define('STATICS_PATH', ROOT_PATH . '/statics');
define('TEMPLATES_PATH', __DIR__ . '/../templates');

require_once __DIR__ . '/../vendor/autoload.php';

// Initialisation de Twig
$twig_loader = new \Twig\Loader\FilesystemLoader(TEMPLATES_PATH);
$twig = new \Twig\Environment($twig_loader, [
  'cache' => ENV_TYPE === 'prod' ? __DIR__ . '/../cache/twig' : false,
  'auto_reload' => true,
  'autoescape' => 'html',
  'debug' => ENV_TYPE !== 'prod',
]);

function sanitize_cv_rich_text($value)
{
  $links = [];
  $text = preg_replace_callback('~<a\b[^>]*href\s*=\s*(["\'])(https?://[^"\']+)\1[^>]*>(.*?)</a\s*>~is', function ($matches) use (&$links) {
    $url = html_entity_decode($matches[2], ENT_QUOTES, 'UTF-8');
    $label = html_entity_decode(strip_tags($matches[3]), ENT_QUOTES, 'UTF-8');
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
      return $label;
    }

    $token = bin2hex(random_bytes(16));
    $links[$token] = '<a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" target="_blank" rel="noopener noreferrer">'
      . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
      . '</a>';

    return $token;
  }, (string) $value);

  if ($text === null) {
    throw new RuntimeException('Unable to sanitize CV rich text.');
  }

  $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  return strtr($text, $links);
}

$twig->addFilter(new \Twig\TwigFilter('cv_rich_text', 'sanitize_cv_rich_text', ['is_safe' => ['html']]));

// Variables globales disponibles dans tous les templates
$twig->addGlobal('statics_path', STATICS_PATH);
$twig->addGlobal('root_path', ROOT_PATH);
