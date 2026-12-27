<?php

require_once __DIR__ . '/common/conf.php';
require_once __DIR__ . '/common/CvRepository.php';
require_once __DIR__ . '/common/AdminAuth.php';

function cv_admin_experience_groups($record)
{
  $definitions = [
    ['key' => 'experiences', 'label' => 'Expériences professionnelles'],
    ['key' => 'experiences_complementaires', 'label' => 'Expériences complémentaires'],
  ];
  $groups = [];

  foreach ($definitions as $definition) {
    $items = isset($record['data'][$definition['key']]) && is_array($record['data'][$definition['key']])
      ? $record['data'][$definition['key']]
      : [];
    $items = array_values(array_filter($items, function ($experience) {
      return is_array($experience) && isset($experience['id'], $experience['poste'], $experience['meta'], $experience['visible'], $experience['description_mode'], $experience['short_description']);
    }));

    $groups[] = [
      'key' => $definition['key'],
      'label' => $definition['label'],
      'items' => $items,
    ];
  }

  return $groups;
}

function cv_admin_canonicalize_value($value)
{
  if (!is_array($value)) {
    return $value;
  }

  if (array_values($value) === $value) {
    return array_map('cv_admin_canonicalize_value', $value);
  }

  ksort($value, SORT_STRING);
  foreach ($value as &$item) {
    $item = cv_admin_canonicalize_value($item);
  }
  unset($item);

  return $value;
}

function cv_admin_content_fields($cvRecords)
{
  $labels = [
    'nom' => 'Nom',
    'metier' => 'Métier',
    'tagline' => 'Accroche',
    'nav' => 'Navigation',
    'badges' => 'Badges',
    'contact' => 'Coordonnées',
    'experiences_complementaires' => 'Expériences complémentaires',
    'experiences' => 'Expériences professionnelles',
    'competences_groupes' => 'Groupes de compétences',
    'langues' => 'Langues',
    'interets' => 'Centres d’intérêt',
    'formations' => 'Formations',
    'motivation' => 'Lettre de motivation',
  ];
  $fieldKeys = [];

  foreach ($cvRecords as $record) {
    foreach (array_keys($record['data']) as $fieldKey) {
      if (!in_array($fieldKey, $fieldKeys, true)) {
        $fieldKeys[] = $fieldKey;
      }
    }
  }

  $fields = [];
  foreach ($fieldKeys as $fieldKey) {
    $variantsByValue = [];
    foreach ($cvRecords as $id => $record) {
      $cv = [
        'id' => $id,
        'name' => isset($record['data']['nom']) && is_string($record['data']['nom']) ? $record['data']['nom'] : $id,
      ];

      if (!array_key_exists($fieldKey, $record['data'])) {
        $fingerprint = 'missing';
        if (!isset($variantsByValue[$fingerprint])) {
          $variantsByValue[$fingerprint] = [
            'value_type' => 'missing',
            'value_text' => '',
            'value_json' => '',
            'cv_ids' => [],
            'cvs' => [],
          ];
        }
      } else {
        $value = $record['data'][$fieldKey];
        $canonicalJson = json_encode(cv_admin_canonicalize_value($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $valueJson = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($canonicalJson === false || $valueJson === false) {
          throw new RuntimeException('Impossible de préparer les variantes du contenu des CV.');
        }

        $fingerprint = hash('sha256', $canonicalJson);
        if (!isset($variantsByValue[$fingerprint])) {
          $variantsByValue[$fingerprint] = [
            'value_type' => is_string($value) ? 'text' : 'json',
            'value_text' => is_string($value) ? $value : '',
            'value_json' => is_string($value) ? '' : $valueJson,
            'cv_ids' => [],
            'cvs' => [],
          ];
        }
      }

      $variantsByValue[$fingerprint]['cv_ids'][] = $id;
      $variantsByValue[$fingerprint]['cvs'][] = $cv;
    }

    $variants = array_values($variantsByValue);
    $commonToAll = count($variants) === 1 && count($variants[0]['cvs']) === count($cvRecords) && $variants[0]['value_type'] !== 'missing';
    $fields[] = [
      'key' => $fieldKey,
      'label' => isset($labels[$fieldKey]) ? $labels[$fieldKey] : $fieldKey,
      'is_common' => $commonToAll,
      'variants' => $variants,
    ];
  }

  return $fields;
}

function cv_admin_content_text($values, $key, $label, $required = true)
{
  if (!array_key_exists($key, $values)) {
    if ($required) {
      throw new InvalidArgumentException('Le champ « ' . $label . ' » est obligatoire.');
    }
    return '';
  }

  if (!is_string($values[$key])) {
    throw new InvalidArgumentException('Le champ « ' . $label . ' » doit être du texte.');
  }

  $value = trim($values[$key]);
  if ($required && $value === '') {
    throw new InvalidArgumentException('Le champ « ' . $label . ' » est obligatoire.');
  }

  return $value;
}

function cv_admin_content_lines($value, $label, $required = false)
{
  if (!is_string($value)) {
    throw new InvalidArgumentException('Le champ « ' . $label . ' » doit être du texte.');
  }

  $lines = trim($value) === '' ? [] : preg_split('/\r\n|\r|\n/', trim($value));
  if ($lines === false) {
    throw new InvalidArgumentException('Impossible de lire le champ « ' . $label . ' ».');
  }

  $lines = array_values(array_filter(array_map('trim', $lines), function ($line) {
    return $line !== '';
  }));
  if ($required && count($lines) === 0) {
    throw new InvalidArgumentException('Ajoute au moins une valeur dans le champ « ' . $label . ' ».');
  }

  return $lines;
}

function cv_admin_build_content_item($collection, $values)
{
  if (!is_array($values)) {
    throw new InvalidArgumentException('Le nouvel élément est invalide.');
  }

  if ($collection === 'experiences' || $collection === 'experiences_complementaires') {
    if (!isset($values['description_mode']) || !is_string($values['description_mode'])) {
      throw new InvalidArgumentException('Choisis une description courte ou longue.');
    }
    $descriptionMode = $values['description_mode'];
    if (!in_array($descriptionMode, ['short', 'long'], true)) {
      throw new InvalidArgumentException('Choisis une description courte ou longue.');
    }

    $tasks = cv_admin_content_lines(cv_admin_content_text($values, 'taches', 'Tâches', false), 'Tâches');
    return [
      'poste' => cv_admin_content_text($values, 'poste', 'Poste'),
      'meta' => cv_admin_content_text($values, 'meta', 'Dates et employeur'),
      'taches' => array_map(function ($task) {
        return ['texte' => $task];
      }, $tasks),
      'visible' => true,
      'description_mode' => $descriptionMode,
      'short_description' => cv_admin_content_text($values, 'short_description', 'Résumé court', false),
    ];
  }

  if ($collection === 'competences_groupes') {
    return [
      'label' => cv_admin_content_text($values, 'label', 'Nom du groupe'),
      'skills' => cv_admin_content_lines(cv_admin_content_text($values, 'skills', 'Compétences'), 'Compétences', true),
    ];
  }

  if ($collection === 'formations') {
    return [
      'diplome' => cv_admin_content_text($values, 'diplome', 'Diplôme'),
      'etablissement' => cv_admin_content_text($values, 'etablissement', 'Établissement'),
      'date' => cv_admin_content_text($values, 'date', 'Date', false),
      'lieu' => cv_admin_content_text($values, 'lieu', 'Lieu', false),
      'detail' => cv_admin_content_text($values, 'detail', 'Détail', false),
    ];
  }

  if ($collection === 'langues') {
    return [
      'langue' => cv_admin_content_text($values, 'langue', 'Langue'),
      'niveau' => cv_admin_content_text($values, 'niveau', 'Niveau'),
    ];
  }

  if ($collection === 'interets') {
    return ['texte' => cv_admin_content_text($values, 'texte', 'Centre d’intérêt')];
  }

  if (in_array($collection, ['nav', 'badges', 'motivation'], true)) {
    return cv_admin_content_text($values, 'texte', 'Contenu');
  }

  throw new InvalidArgumentException('Cette section ne permet pas d’ajouter d’élément.');
}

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
    } elseif ($action === 'update_content_field') {
      $field = isset($_POST['content_field']) && is_string($_POST['content_field']) ? $_POST['content_field'] : '';
      $scope = isset($_POST['scope']) && is_string($_POST['scope']) ? $_POST['scope'] : '';
      $cvRecords = $repository->all();
      $fieldExists = false;
      foreach ($cvRecords as $cvRecord) {
        if (array_key_exists($field, $cvRecord['data'])) {
          $fieldExists = true;
          break;
        }
      }
      if ($field === '' || !$fieldExists) {
        throw new InvalidArgumentException('Le champ de contenu demandé est invalide.');
      }

      if ($scope === 'all') {
        $targetIds = array_keys($cvRecords);
      } elseif ($scope === 'selected') {
        $postedTargetIds = isset($_POST['target_ids']) && is_array($_POST['target_ids']) ? $_POST['target_ids'] : [];
        $targetIds = [];
        foreach ($postedTargetIds as $targetId) {
          if (!is_string($targetId)) {
            throw new InvalidArgumentException('La sélection des CV est invalide.');
          }
          $targetIds[] = $targetId;
        }
        $targetIds = array_values(array_unique($targetIds));
        if (count($targetIds) === 0) {
          throw new InvalidArgumentException('Sélectionne au moins un CV.');
        }
      } else {
        throw new InvalidArgumentException('Le périmètre de modification est invalide.');
      }

      $valueType = isset($_POST['value_type']) && is_string($_POST['value_type']) ? $_POST['value_type'] : '';
      if ($valueType === 'text') {
        $value = isset($_POST['content_text']) && is_string($_POST['content_text']) ? $_POST['content_text'] : null;
        if ($value === null) {
          throw new InvalidArgumentException('Le contenu texte est invalide.');
        }
      } elseif ($valueType === 'json') {
        $contentJson = isset($_POST['content_json']) && is_string($_POST['content_json']) ? $_POST['content_json'] : '';
        if (strlen($contentJson) > 1000000) {
          throw new InvalidArgumentException('Le contenu dépasse la taille maximale autorisée.');
        }
        $value = json_decode($contentJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
          throw new InvalidArgumentException('Le contenu doit être une valeur JSON valide.');
        }
      } else {
        throw new InvalidArgumentException('Le type de contenu est invalide.');
      }

      $updatedCount = $repository->updateContentField($targetIds, $field, $value);
      $_SESSION['cv_admin_flash'] = 'Le champ a été mis à jour pour ' . $updatedCount . ' CV.';
      header('Location: ' . ROOT_PATH . '/backoffice/');
      exit;
    } elseif ($action === 'add_content_item') {
      $collection = isset($_POST['content_collection']) && is_string($_POST['content_collection'])
        ? $_POST['content_collection']
        : '';
      $newItemGroups = isset($_POST['new_item']) && is_array($_POST['new_item']) ? $_POST['new_item'] : [];
      $newItemValues = isset($newItemGroups[$collection]) && is_array($newItemGroups[$collection])
        ? $newItemGroups[$collection]
        : [];
      $newItem = cv_admin_build_content_item($collection, $newItemValues);

      $scope = isset($_POST['scope']) && is_string($_POST['scope']) ? $_POST['scope'] : '';
      if ($scope === 'all') {
        $targetIds = array_keys($repository->all());
      } elseif ($scope === 'selected') {
        $postedTargetIds = isset($_POST['target_ids']) && is_array($_POST['target_ids']) ? $_POST['target_ids'] : [];
        $targetIds = [];
        foreach ($postedTargetIds as $targetId) {
          if (!is_string($targetId)) {
            throw new InvalidArgumentException('La sélection des CV est invalide.');
          }
          $targetIds[] = $targetId;
        }
        $targetIds = array_values(array_unique($targetIds));
        if (count($targetIds) === 0) {
          throw new InvalidArgumentException('Sélectionne au moins un CV.');
        }
      } else {
        throw new InvalidArgumentException('Le périmètre d’ajout est invalide.');
      }

      $addedCount = $repository->appendContentItem($targetIds, $collection, $newItem);
      $_SESSION['cv_admin_flash'] = 'Le nouvel élément a été ajouté à ' . $addedCount . ' CV.';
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

      $postedExperienceSettings = isset($_POST['experience_settings']) && is_array($_POST['experience_settings'])
        ? $_POST['experience_settings']
        : [];
      foreach (['experiences', 'experiences_complementaires'] as $collection) {
        if (!isset($data[$collection]) || !is_array($data[$collection])) {
          continue;
        }

        $knownIds = array_column($record['data'][$collection], 'id');
        $groupSettings = isset($postedExperienceSettings[$collection]) && is_array($postedExperienceSettings[$collection])
          ? $postedExperienceSettings[$collection]
          : [];
        foreach ($data[$collection] as &$experience) {
          if (!is_array($experience) || !isset($experience['id']) || !is_string($experience['id'])) {
            continue;
          }

          $experienceId = $experience['id'];
          $settings = isset($groupSettings[$experienceId]) && is_array($groupSettings[$experienceId])
            ? $groupSettings[$experienceId]
            : null;
          if ($settings === null) {
            if (in_array($experienceId, $knownIds, true)) {
              throw new InvalidArgumentException('Les réglages des expériences sont incomplets. Recharge l’éditeur puis réessaie.');
            }
            continue;
          }

          $descriptionMode = isset($settings['description_mode']) && is_string($settings['description_mode'])
            ? $settings['description_mode']
            : '';
          $shortDescription = isset($settings['short_description']) && is_string($settings['short_description'])
            ? $settings['short_description']
            : null;
          if (!in_array($descriptionMode, ['short', 'long'], true) || $shortDescription === null) {
            throw new InvalidArgumentException('Les réglages de description des expériences sont invalides.');
          }

          $experience['visible'] = isset($settings['visible']) && $settings['visible'] === '1';
          $experience['description_mode'] = $descriptionMode;
          $experience['short_description'] = $shortDescription;
        }
        unset($experience);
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
    'experience_groups' => cv_admin_experience_groups($record),
  ]);
  exit;
}

$cvRecords = $repository->all();
$records = [];
foreach ($cvRecords as $cv) {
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
  'content_fields' => cv_admin_content_fields($cvRecords),
]);
