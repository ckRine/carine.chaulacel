<?php

require_once __DIR__ . '/common/conf.php';
require_once __DIR__ . '/common/CvRepository.php';
require_once __DIR__ . '/common/AdminAuth.php';

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$adminPassword = getenv('CV_ADMIN_PASSWORD');
if ($adminPassword === false || strlen($adminPassword) < 16) {
  http_response_code(503);
  echo $twig->render('backoffice/unconfigured.twig');
  exit;
}

cv_admin_start_session(ROOT_PATH === '' ? '/' : ROOT_PATH . '/');
$repository = new CvRepository();
$error = '';
$mode = 'login';
$record = null;
$contentJson = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    cv_admin_verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null);
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'login') {
      $attempts = cv_admin_login_attempts();
      if (count($attempts) >= 5) {
        http_response_code(429);
        $error = 'Trop de tentatives. Réessaie dans quelques minutes.';
      } else {
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if (!hash_equals($adminPassword, $password)) {
          $_SESSION['cv_admin_login_attempts'][] = time();
          http_response_code(401);
          $error = 'Mot de passe incorrect.';
        } else {
          unset($_SESSION['cv_admin_login_attempts']);
          session_regenerate_id(true);
          $_SESSION['cv_admin_authenticated'] = true;
          $_SESSION['cv_admin_last_activity'] = time();
          unset($_SESSION['cv_admin_csrf']);
          header('Location: ' . ROOT_PATH . '/backoffice/');
          exit;
        }
      }
    } elseif (!cv_admin_is_authenticated()) {
      http_response_code(401);
      $error = 'Connecte-toi avant de gérer les CV.';
    } elseif ($action === 'logout') {
      unset($_SESSION['cv_admin_authenticated'], $_SESSION['cv_admin_last_activity'], $_SESSION['cv_admin_csrf']);
      session_regenerate_id(true);
      header('Location: ' . ROOT_PATH . '/backoffice/');
      exit;
    } elseif ($action === 'create') {
      $id = isset($_POST['id']) && is_string($_POST['id']) ? trim($_POST['id']) : '';
      $name = isset($_POST['name']) && is_string($_POST['name']) ? $_POST['name'] : '';
      $sourceId = isset($_POST['source_id']) && is_string($_POST['source_id']) ? $_POST['source_id'] : '';
      $created = $repository->create($id, $name, $sourceId);
      $_SESSION['cv_admin_flash'] = 'Le CV a été créé.';
      header('Location: ' . ROOT_PATH . '/backoffice/?cv=' . rawurlencode($created['id']));
      exit;
    } elseif ($action === 'save') {
      $id = isset($_POST['id']) && is_string($_POST['id']) ? $_POST['id'] : '';
      $record = $repository->get($id);
      if ($record === null) {
        throw new InvalidArgumentException('Le CV demandé est introuvable.');
      }

      $contentJson = isset($_POST['data_json']) && is_string($_POST['data_json']) ? $_POST['data_json'] : '';
      if (strlen($contentJson) > 1000000) {
        throw new InvalidArgumentException('Le contenu dépasse la taille maximale autorisée.');
      }

      $data = json_decode($contentJson, true);
      if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        throw new InvalidArgumentException('Le contenu doit être un objet JSON valide.');
      }

      $postedSections = isset($_POST['sections']) && is_array($_POST['sections']) ? $_POST['sections'] : [];
      foreach ($record['sections'] as &$section) {
        $submitted = isset($postedSections[$section['id']]) && is_array($postedSections[$section['id']]) ? $postedSections[$section['id']] : null;
        if ($submitted === null) {
          throw new InvalidArgumentException('Les paramètres des sections sont incomplets.');
        }

        $section['title'] = isset($submitted['title']) && is_string($submitted['title']) ? trim($submitted['title']) : '';
        $section['column'] = isset($submitted['column']) && is_string($submitted['column']) ? $submitted['column'] : '';
        $order = isset($submitted['order']) && is_string($submitted['order']) ? filter_var($submitted['order'], FILTER_VALIDATE_INT) : false;
        if ($order === false) {
          throw new InvalidArgumentException('L’ordre des sections doit être un nombre entier.');
        }
        $section['order'] = $order;
        $section['visible_web'] = isset($submitted['visible_web']);
        $section['visible_pdf'] = isset($submitted['visible_pdf']);
      }
      unset($section);

      $postedTheme = isset($_POST['theme']) && is_array($_POST['theme']) ? $_POST['theme'] : [];
      foreach (['primary', 'secondary', 'accent'] as $color) {
        $record['theme'][$color] = isset($postedTheme[$color]) && is_string($postedTheme[$color]) ? $postedTheme[$color] : '';
      }

      $postedVisibility = isset($_POST['visibility']) && is_array($_POST['visibility']) ? $_POST['visibility'] : [];
      foreach (['profile_web', 'profile_pdf', 'contact_web', 'contact_pdf'] as $key) {
        $record['visibility'][$key] = isset($postedVisibility[$key]);
      }

      $record['data'] = $data;
      $repository->save($record);
      $_SESSION['cv_admin_flash'] = 'Les modifications ont été enregistrées.';
      header('Location: ' . ROOT_PATH . '/backoffice/?cv=' . rawurlencode($id));
      exit;
    } elseif ($action === 'delete') {
      $id = isset($_POST['id']) && is_string($_POST['id']) ? $_POST['id'] : '';
      $repository->delete($id);
      $_SESSION['cv_admin_flash'] = 'Le CV a été supprimé.';
      header('Location: ' . ROOT_PATH . '/backoffice/');
      exit;
    } else {
      throw new InvalidArgumentException('Action inconnue.');
    }
  } catch (InvalidArgumentException $exception) {
    $error = $exception->getMessage();
  }
}

$csrfToken = cv_admin_csrf_token();
$authenticated = cv_admin_is_authenticated();
$flash = isset($_SESSION['cv_admin_flash']) ? $_SESSION['cv_admin_flash'] : '';
unset($_SESSION['cv_admin_flash']);

if (!$authenticated) {
  echo $twig->render('backoffice/login.twig', [
    'csrf_token' => $csrfToken,
    'error' => $error,
  ]);
  exit;
}

$requestedId = isset($_GET['cv']) && is_string($_GET['cv']) ? $_GET['cv'] : '';
if ($requestedId === '' && $record !== null) {
  $requestedId = $record['id'];
}
if ($requestedId !== '') {
  $record = $repository->get($requestedId);
  if ($record === null) {
    $error = 'Le CV demandé est introuvable.';
  } else {
    $mode = 'edit';
    if ($contentJson === '') {
      $contentJson = json_encode($record['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      if ($contentJson === false) {
        throw new RuntimeException('Impossible de préparer le contenu JSON du CV.');
      }
    }
    usort($record['sections'], function ($first, $second) {
      return $first['order'] <=> $second['order'];
    });
  }
}

if ($mode === 'edit') {
  echo $twig->render('backoffice/edit.twig', [
    'record' => $record,
    'content_json' => $contentJson,
    'csrf_token' => $csrfToken,
    'error' => $error,
    'flash' => $flash,
    'can_delete' => !in_array($record['id'], ['cv', 'cv2'], true),
  ]);
  exit;
}

$records = [];
foreach ($repository->all() as $cv) {
  $id = $cv['id'];
  $records[] = [
    'id' => $id,
    'name' => $cv['data']['nom'],
    'metier' => $cv['data']['metier'],
    'edit_url' => ROOT_PATH . '/backoffice/?cv=' . rawurlencode($id),
    'preview_url' => ROOT_PATH . ($id === 'cv' ? '/cv/' : ($id === 'cv2' ? '/cv2/' : '/cv/' . rawurlencode($id) . '/')),
    'can_delete' => !in_array($id, ['cv', 'cv2'], true),
  ];
}

echo $twig->render('backoffice/dashboard.twig', [
  'records' => $records,
  'csrf_token' => $csrfToken,
  'error' => $error,
  'flash' => $flash,
]);
