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
    'cache'       => ENV_TYPE === 'prod' ? __DIR__ . '/../cache/twig' : false,
    'auto_reload' => true,
    'debug'       => ENV_TYPE !== 'prod',
]);

// Variables globales disponibles dans tous les templates
$twig->addGlobal('statics_path', STATICS_PATH);
$twig->addGlobal('root_path', ROOT_PATH);
