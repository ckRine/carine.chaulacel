<?php

class CvRepository
{
  private $path;
  private $seedData;

  private const SECTION_DEFAULTS = [
    ['id' => 'additional_experience', 'label' => 'Expériences complémentaires', 'title' => 'Expériences dans la grande distribution', 'column' => 'main', 'order' => 10],
    ['id' => 'experience', 'label' => 'Parcours professionnel', 'title' => 'Parcours', 'column' => 'main', 'order' => 20],
    ['id' => 'skills', 'label' => 'Compétences', 'title' => 'Compétences informatiques', 'column' => 'side', 'order' => 30],
    ['id' => 'languages', 'label' => 'Langues', 'title' => 'Langues', 'column' => 'side', 'order' => 40],
    ['id' => 'interests', 'label' => "Centres d'intérêt", 'title' => "Centres d'intérêt", 'column' => 'side', 'order' => 50],
    ['id' => 'education', 'label' => 'Formations', 'title' => 'Formations', 'column' => 'main', 'order' => 60],
  ];

  private const DEFAULT_THEME = [
    'primary' => '#6a3df5',
    'secondary' => '#b13ba7',
    'accent' => '#ff5e7e',
  ];

  public function __construct($path = null)
  {
    $cv_data = [];
    require __DIR__ . '/data.php';
    $this->seedData = $cv_data;

    $configuredPath = getenv('CV_STORAGE_PATH');
    $this->path = $path ?: ($configuredPath ?: __DIR__ . '/storage/cvs.json');
  }

  public function all()
  {
    return $this->readRecords();
  }

  private function readRecords()
  {
    if (!is_file($this->path)) {
      return $this->seedRecords();
    }

    $contents = file_get_contents($this->path);
    if ($contents === false) {
      throw new RuntimeException('Unable to read the CV storage file.');
    }

    $store = json_decode($contents, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($store) || !isset($store['version'], $store['cvs']) || $store['version'] !== 1 || !is_array($store['cvs'])) {
      throw new RuntimeException('The CV storage file is invalid.');
    }

    $records = [];
    foreach ($store['cvs'] as $id => $record) {
      $records[$id] = $this->validateRecord($record, $id);
    }

    if (!isset($records['cv'])) {
      throw new RuntimeException('The primary CV is missing from storage.');
    }

    return $records;
  }

  public function get($id)
  {
    $records = $this->all();
    return isset($records[$id]) ? $records[$id] : null;
  }

  public function sectionsFor($record, $surface, $column)
  {
    $visibleKey = 'visible_' . $surface;
    $sections = array_filter($record['sections'], function ($section) use ($visibleKey, $column) {
      return $section[$visibleKey] && $section['column'] === $column;
    });

    return $this->sortSections($sections);
  }

  public function sectionsForSurface($record, $surface)
  {
    $visibleKey = 'visible_' . $surface;
    $sections = array_filter($record['sections'], function ($section) use ($visibleKey) {
      return $section[$visibleKey];
    });

    return $this->sortSections($sections);
  }

  private function sortSections($sections)
  {
    usort($sections, function ($first, $second) {
      if ($first['order'] === $second['order']) {
        return strcmp($first['id'], $second['id']);
      }

      return $first['order'] < $second['order'] ? -1 : 1;
    });

    return array_values($sections);
  }

  public function templateData($record)
  {
    $data = $record['data'];
    $data['cv_id'] = $record['id'];
    $data['cv_theme'] = $record['theme'];
    $data['cv_visibility'] = $record['visibility'];
    $data['cv_section_visibility_web'] = [];
    $data['cv_section_visibility_pdf'] = [];

    foreach (['web', 'pdf'] as $surface) {
      $allKey = 'cv_sections_' . $surface . '_all';
      $data[$allKey] = $this->sectionsForSurface($record, $surface);
      foreach (['main', 'side'] as $column) {
        $key = 'cv_sections_' . $surface . '_' . $column;
        $data[$key] = $this->sectionsFor($record, $surface, $column);
      }
    }

    foreach ($record['sections'] as $section) {
      $data['cv_section_visibility_web'][$section['id']] = $section['visible_web'];
      $data['cv_section_visibility_pdf'][$section['id']] = $section['visible_pdf'];
    }

    return $data;
  }

  public function create($id, $name, $sourceId)
  {
    $this->validateId($id);

    if (in_array($id, ['cv', 'cv2', 'motivation', 'backoffice', 'pdf'], true)) {
      throw new InvalidArgumentException('This identifier is reserved.');
    }

    $name = trim($name);
    if ($name === '' || strlen($name) > 120) {
      throw new InvalidArgumentException('The CV name must contain between 1 and 120 characters.');
    }

    return $this->mutateRecords(function (&$records) use ($id, $name, $sourceId) {
      if (isset($records[$id])) {
        throw new InvalidArgumentException('A CV with this identifier already exists.');
      }

      if (!isset($records[$sourceId])) {
        throw new InvalidArgumentException('The source CV does not exist.');
      }

      $record = $records[$sourceId];
      $record['id'] = $id;
      $record['data']['nom'] = $name;
      $records[$id] = $record;

      return $record;
    });
  }

  public function save($record)
  {
    if (!is_array($record) || !isset($record['id'])) {
      throw new InvalidArgumentException('The CV record is incomplete.');
    }

    $id = $record['id'];
    return $this->mutateRecords(function (&$records) use ($record, $id) {
      if (!isset($records[$id])) {
        throw new InvalidArgumentException('The CV does not exist.');
      }

      $records[$id] = $this->validateRecord($record, $id);
      return $records[$id];
    });
  }

  public function updateContentField($targetIds, $field, $value)
  {
    if (!is_array($targetIds) || count($targetIds) === 0 || !is_string($field) || $field === '' || (!is_scalar($value) && !is_array($value) && $value !== null)) {
      throw new InvalidArgumentException('The content update is invalid.');
    }

    foreach ($targetIds as $targetId) {
      if (!is_string($targetId)) {
        throw new InvalidArgumentException('A target CV identifier is invalid.');
      }
      $this->validateId($targetId);
    }
    $targetIds = array_values(array_unique($targetIds));

    return $this->mutateRecords(function (&$records) use ($targetIds, $field, $value) {
      $fieldExists = false;
      $matchingTypeExists = false;
      foreach ($records as $record) {
        if (array_key_exists($field, $record['data'])) {
          $fieldExists = true;
          $currentValue = $record['data'][$field];
          if (gettype($currentValue) === gettype($value)) {
            $matchingTypeExists = true;
          }
        }
      }
      if (!$fieldExists) {
        throw new InvalidArgumentException('The requested content field does not exist.');
      }
      if (!$matchingTypeExists) {
        throw new InvalidArgumentException('The content field type cannot be changed.');
      }

      foreach ($targetIds as $targetId) {
        if (!isset($records[$targetId])) {
          throw new InvalidArgumentException('A target CV does not exist.');
        }

        if (array_key_exists($field, $records[$targetId]['data'])) {
          $currentValue = $records[$targetId]['data'][$field];
          if (gettype($currentValue) !== gettype($value)) {
            throw new InvalidArgumentException('The content field type cannot be changed.');
          }
        }

        $record = $records[$targetId];
        $record['data'][$field] = $value;
        $records[$targetId] = $this->validateRecord($record, $targetId);
      }

      return count($targetIds);
    });
  }

  public function appendContentItem($targetIds, $collection, $item)
  {
    $allowedCollections = [
      'experiences',
      'experiences_complementaires',
      'competences_groupes',
      'formations',
      'langues',
      'interets',
      'badges',
      'nav',
      'motivation',
    ];
    if (!is_array($targetIds) || count($targetIds) === 0 || !is_string($collection) || !in_array($collection, $allowedCollections, true) || (!is_array($item) && !is_string($item))) {
      throw new InvalidArgumentException('The content item update is invalid.');
    }

    foreach ($targetIds as $targetId) {
      if (!is_string($targetId)) {
        throw new InvalidArgumentException('A target CV identifier is invalid.');
      }
      $this->validateId($targetId);
    }
    $targetIds = array_values(array_unique($targetIds));

    return $this->mutateRecords(function (&$records) use ($targetIds, $collection, $item) {
      foreach ($targetIds as $targetId) {
        if (!isset($records[$targetId])) {
          throw new InvalidArgumentException('A target CV does not exist.');
        }

        if (!array_key_exists($collection, $records[$targetId]['data'])) {
          $records[$targetId]['data'][$collection] = [];
        }
        if (!is_array($records[$targetId]['data'][$collection])) {
          throw new InvalidArgumentException('The CV section must be a list.');
        }

        $records[$targetId]['data'][$collection][] = $item;
        $records[$targetId] = $this->validateRecord($records[$targetId], $targetId);
      }

      return count($targetIds);
    });
  }

  public function delete($id)
  {
    if (in_array($id, ['cv', 'cv2'], true)) {
      throw new InvalidArgumentException('The primary CV pages cannot be deleted.');
    }

    $this->mutateRecords(function (&$records) use ($id) {
      if (!isset($records[$id])) {
        throw new InvalidArgumentException('The CV does not exist.');
      }

      unset($records[$id]);
      return null;
    });
  }

  public static function defaultSections()
  {
    $sections = [];
    foreach (self::SECTION_DEFAULTS as $section) {
      $section['visible_web'] = true;
      $section['visible_pdf'] = true;
      $sections[] = $section;
    }

    return $sections;
  }

  public static function defaultVisibility()
  {
    return [
      'profile_web' => true,
      'profile_pdf' => true,
      'contact_web' => true,
      'contact_pdf' => true,
    ];
  }

  private function seedRecords()
  {
    $records = [];
    foreach (['cv', 'cv2'] as $id) {
      $records[$id] = $this->validateRecord($this->newSeedRecord($id), $id);
    }

    return $records;
  }

  private function newSeedRecord($id)
  {
    return [
      'id' => $id,
      'data' => $this->seedData,
      'theme' => self::DEFAULT_THEME,
      'visibility' => self::defaultVisibility(),
      'sections' => self::defaultSections(),
    ];
  }

  private function validateRecord($record, $expectedId)
  {
    if (!is_array($record) || !isset($record['id'], $record['data'], $record['theme'], $record['visibility'], $record['sections']) || $record['id'] !== $expectedId || !is_array($record['data'])) {
      throw new RuntimeException('A CV record in storage is invalid.');
    }

    $this->validateId($record['id']);
    $data = $record['data'];
    foreach (['nom', 'metier', 'tagline', 'contact', 'experiences', 'experiences_complementaires', 'competences_groupes', 'langues', 'interets', 'formations'] as $key) {
      if (!array_key_exists($key, $data)) {
        throw new InvalidArgumentException('The CV content is missing the required "' . $key . '" field.');
      }
    }

    foreach (['nom', 'metier', 'tagline'] as $key) {
      if (!is_string($data[$key])) {
        throw new InvalidArgumentException('The CV field "' . $key . '" must be text.');
      }
    }

    foreach (['contact', 'experiences', 'experiences_complementaires', 'competences_groupes', 'langues', 'interets', 'formations'] as $key) {
      if (!is_array($data[$key])) {
        throw new InvalidArgumentException('The CV section "' . $key . '" must be a list or object.');
      }
    }

    $this->normalizeExperienceSettings($data);
    $record['data'] = $data;

    if (!is_array($record['theme']) || !is_array($record['visibility']) || !is_array($record['sections'])) {
      throw new InvalidArgumentException('The CV settings are invalid.');
    }

    foreach (self::DEFAULT_THEME as $key => $defaultColor) {
      if (!isset($record['theme'][$key]) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $record['theme'][$key])) {
        throw new InvalidArgumentException('The "' . $key . '" theme color must be a six-digit hexadecimal value.');
      }
    }

    foreach (self::defaultVisibility() as $key => $defaultValue) {
      if (!array_key_exists($key, $record['visibility']) || !is_bool($record['visibility'][$key])) {
        throw new InvalidArgumentException('A CV visibility setting is invalid.');
      }
    }

    $expectedSections = array_column(self::SECTION_DEFAULTS, 'id');
    $sectionIds = [];
    foreach ($record['sections'] as $section) {
      if (!is_array($section) || !isset($section['id'], $section['label'], $section['title'], $section['column'], $section['order'], $section['visible_web'], $section['visible_pdf'])) {
        throw new InvalidArgumentException('A CV section setting is incomplete.');
      }

      if (!in_array($section['id'], $expectedSections, true) || in_array($section['id'], $sectionIds, true)) {
        throw new InvalidArgumentException('A CV section identifier is invalid or duplicated.');
      }

      if (!is_string($section['title']) || trim($section['title']) === '' || strlen($section['title']) > 120) {
        throw new InvalidArgumentException('Section titles must contain between 1 and 120 characters.');
      }

      if (!in_array($section['column'], ['main', 'side'], true) || !is_numeric($section['order']) || !is_bool($section['visible_web']) || !is_bool($section['visible_pdf'])) {
        throw new InvalidArgumentException('A CV section setting is invalid.');
      }

      $sectionIds[] = $section['id'];
    }

    if (count($sectionIds) !== count($expectedSections)) {
      throw new InvalidArgumentException('All supported CV sections must be configured.');
    }

    return $record;
  }

  private function normalizeExperienceSettings(&$data)
  {
    $usedIds = [];
    $collections = [
      'experiences' => 'professional',
      'experiences_complementaires' => 'additional',
    ];

    foreach ($collections as $collection => $prefix) {
      foreach ($data[$collection] as $index => &$experience) {
        if (!is_array($experience) || !isset($experience['poste'], $experience['meta']) || !is_string($experience['poste']) || !is_string($experience['meta'])) {
          throw new InvalidArgumentException('Each experience must include a job title and date/employer text.');
        }

        if (!array_key_exists('id', $experience)) {
          $identity = $collection . "\0" . $index . "\0" . $experience['poste'] . "\0" . $experience['meta'];
          $experience['id'] = $prefix . '-' . substr(hash('sha256', $identity), 0, 16);
        }

        if (!is_string($experience['id']) || !preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $experience['id']) || isset($usedIds[$experience['id']])) {
          throw new InvalidArgumentException('Experience identifiers must be unique lowercase slugs.');
        }
        $usedIds[$experience['id']] = true;

        if (!array_key_exists('visible', $experience)) {
          $experience['visible'] = true;
        }
        if (!is_bool($experience['visible'])) {
          throw new InvalidArgumentException('Experience visibility must be a boolean.');
        }

        if (!array_key_exists('description_mode', $experience)) {
          $experience['description_mode'] = 'long';
        }
        if (!in_array($experience['description_mode'], ['short', 'long'], true)) {
          throw new InvalidArgumentException('Experience descriptions must use short or long mode.');
        }

        if (!array_key_exists('short_description', $experience)) {
          $experience['short_description'] = '';
        }
        if (!is_string($experience['short_description'])) {
          throw new InvalidArgumentException('Short experience descriptions must be text.');
        }

        if (!array_key_exists('taches', $experience)) {
          $experience['taches'] = [];
        }
        if (!is_array($experience['taches'])) {
          throw new InvalidArgumentException('Experience tasks must be a list.');
        }

        foreach ($experience['taches'] as $task) {
          if (!is_array($task) || !isset($task['texte']) || !is_string($task['texte']) || (array_key_exists('raw', $task) && !is_bool($task['raw']))) {
            throw new InvalidArgumentException('Each experience task must contain text and an optional boolean raw flag.');
          }
        }
      }
      unset($experience);
    }
  }

  private function validateId($id)
  {
    if (!is_string($id) || !preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $id)) {
      throw new InvalidArgumentException('CV identifiers may contain lowercase letters, numbers, and single hyphens.');
    }
  }

  private function mutateRecords($callback)
  {
    $directory = dirname($this->path);
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
      throw new RuntimeException('Unable to create the CV storage directory.');
    }

    $lock = fopen($this->path . '.lock', 'c');
    if ($lock === false) {
      throw new RuntimeException('Unable to open the CV storage lock.');
    }

    try {
      if (!flock($lock, LOCK_EX)) {
        throw new RuntimeException('Unable to lock the CV storage file.');
      }

      $records = $this->readRecords();
      $result = $callback($records);
      $this->writeRecords($records, $directory);
      return $result;
    } finally {
      flock($lock, LOCK_UN);
      fclose($lock);
    }
  }

  private function writeRecords($records, $directory)
  {
    $json = json_encode([
      'version' => 1,
      'cvs' => $records,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($json === false) {
      throw new RuntimeException('Unable to encode CV data as JSON.');
    }

    $temporaryPath = tempnam($directory, '.cvs-');
    if ($temporaryPath === false) {
      throw new RuntimeException('Unable to create a temporary CV storage file.');
    }

    try {
      $contents = $json . PHP_EOL;
      if (file_put_contents($temporaryPath, $contents, LOCK_EX) !== strlen($contents)) {
        throw new RuntimeException('Unable to write CV data to storage.');
      }

      if (!rename($temporaryPath, $this->path)) {
        throw new RuntimeException('Unable to replace the CV storage file.');
      }
    } finally {
      if (is_file($temporaryPath)) {
        unlink($temporaryPath);
      }
    }
  }
}
