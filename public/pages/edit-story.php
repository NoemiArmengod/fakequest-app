<?php
/**
 * Pàgina interna: edit-story.php
 * 
 * Aquesta pàgina forma part de l’àrea privada i hereta la protecció d’accés del layout (layout.php)
 *
 * Responsabilitat:
 * - Permetre crear una història nova o editar una història existent.
 * - Gestionar l’estructura narrativa (dilemes i desenllaços) i les seves imatges.
 * - Desar com a esborrany sense validació estricta.
 * - Validar i publicar amb comprovacions completes i sincronització externa.
 */

// Context de pàgina per al layout
$pageTitle  = 'Crear una nova història';
$activeMenu = 'stories';

// CSS específic d’aquesta pàgina
$extraCss = [
  '../assets/css/edit-story.css',
];

require_once __DIR__ . '/../../config/db.php';         // Connexió a la base de dades de l'aplicació
require_once __DIR__ . '/../../config/app.php';        // Configuració global de l'aplicació
require_once __DIR__ . '/../layout.php'; // Layout base de l'àrea privada (estructura i control d’accés)
require_once __DIR__ . '/../../lib/image_upload.php';  // Utilitat de pujada i validació d’imatges

$userId = (int) $_SESSION['user_id']; // ID de l'usuari autenticat

// Recuperem la ID de la història si l'havíem desat anteriorment i la volem editar
$storyId = isset($_GET['id']) ? (int) $_GET['id'] : 0; 

// Inicialitzem les variables que mostraran els missatges segons el seu tipus
$errors = [];

// Indicador de desat per mostrar un missatge de confirmació a la pantalla
$saved  = isset($_GET['saved']) ? (int) $_GET['saved'] : 0;


// -----------------------------------------------------------------------------
// Si esten editant una història existent, se’n recuperen les dades.
// La consulta filtra també per user_id per garantir que només es pot editar
// una història propietat de l’usuari autenticat.
// -----------------------------------------------------------------------------

$story = null;

if ($storyId > 0) {
  $stmt = $pdo->prepare("SELECT * FROM fkq_stories WHERE id = :id AND user_id = :uid LIMIT 1");
  $stmt->execute([':id' => $storyId, ':uid' => $userId]);
  $story = $stmt->fetch(PDO::FETCH_ASSOC);

  // Si no existeix o no pertany a l’usuari, es retorna un 404 amb un missatge neutre.
  if (!$story) {
    http_response_code(404);
    exit("No s'ha pogut accedir a la història.");
  }
}

// Mostrem l'estat de la història (si és un esborrany o ja està publicada)
$storyStatus = 'draft';
$publishedAt = null;

if ($story) {
  $storyStatus = $story['status'] ?? 'draft';
  $publishedAt = $story['published_at'] ?? null;
}

// -----------------------------------------------------------------------------
// Preparem les dades per ompli el formulari
// -----------------------------------------------------------------------------
$formValue = [
  'title'       => '',
  'description' => '',
];

$dilemes = [];
$endings = [];
$storyCoverUrl = null; 

// Si estem editant una història, carreguem els valors des de la base de dades
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $story) {
  $formValue['title'] = (string)($story['title'] ?? '');
  $formValue['description'] = (string)($story['description'] ?? '');

  // URL de la portada guardada (si n’hi ha)
  $storyCoverUrl = trim((string)($story['cover_path'] ?? ''));
  if ($storyCoverUrl === '') $storyCoverUrl = null;


  // Estructura narrativa (dilemes i desenllaços) guardada en JSON
  $structure = [];
  if (!empty($story['structure_json'])) {
    $decoded = json_decode($story['structure_json'], true);
    if (is_array($decoded)) {
      $structure = $decoded;
    }
  }

  $dilemes = isset($structure['dilemmas']) && is_array($structure['dilemmas']) ? $structure['dilemmas'] : [];
  $endings = isset($structure['endings']) && is_array($structure['endings']) ? $structure['endings'] : [];
}

// Si és una història nova, recuperem els valos introduïts per l'usuari en el formulari
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $formValue['title'] = trim($_POST['story_title'] ?? '');
  $formValue['description'] = trim($_POST['story_description'] ?? '');

  $storyCoverUrl = trim($_POST['story_cover_existing'] ?? ($storyCoverUrl ?? ''));
  if ($storyCoverUrl === '') $storyCoverUrl = null;

  $dilemes = (isset($_POST['dilemes']) && is_array($_POST['dilemes'])) ? $_POST['dilemes'] : [];
  $endings = (isset($_POST['endings']) && is_array($_POST['endings'])) ? $_POST['endings'] : [];

  // Normalitza índexs de choices (evita 1/2, forats, etc.)
  foreach ($dilemes as &$d) {
    if (isset($d['choices']) && is_array($d['choices'])) {
      $d['choices'] = array_values($d['choices']);
    } else {
      $d['choices'] = [];
    }
  }
  unset($d);
}

// Valors per defecte (història nova o estructura buida)
if (!is_array($dilemes) || count($dilemes) === 0) {
  $dilemes = [[
    'title' => '',
    'image' => '',
    'content' => '',
    'question' => '',
    'choices' => [
      ['text' => '', 'target' => ''],
      ['text' => '', 'target' => ''],
    ],
  ]];
}

if (!is_array($endings) || count($endings) === 0) {
  $endings = [[
    'title' => '',
    'content' => '',
    'type' => 'positive',
    'image' => null,
  ]];
}

// -----------------------------------------------------------------------------
// Accions del botons
// -----------------------------------------------------------------------------
// - "desar" crea una versió esborrany (amb estatus draft) sense validar camps.
// - "publicar": valida els camps obligatoris i modifica l'estatus a la base de dades (published).
// - Si la història és nova, primer obtenim una ID real perr desar les imatges.
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  /**
   * Acció d’enviament del formulari:
   * - "desar": desat d’esborrany (sense validació estricta).
   * - "publicar": publicació amb validació completa.
   */
  $action   = $_POST['submit_action'] ?? 'save';
  $validate = ($action === 'publish');  // Només es valida quan l’usuari intenta publicar

  /**
   * Títol mínim per a esborrany.
   */
  $draftTitle = trim($formValue['title'] ?? '');
  if ($draftTitle === '') {
    $draftTitle = 'Esborrany sense títol';
  }

  // ---------------------------------------------------------------------------
  // Validacions bàsiques (només en publicar)
  // ---------------------------------------------------------------------------
  // - Es valida que la història tingui títol.
  // - Es valida que hi hagi com a mínim un dilema i un desenllaç.
  // - En mode esborrany, aquestes validacions no s’apliquen.
  // ---------------------------------------------------------------------------

  if ($validate) {
    if ($formValue['title'] === '') {
      $errors[] = [
        'label' => 'Història',
        'message' => 'El nom de la història és obligatori.'
      ];
    }
    if (!is_array($dilemes) || count($dilemes) < 1) {
      $errors[] = [
        'label' => 'Punts de decisió',
        'message' => 'Cal afegir almenys un dilema o punt de decisió.'
      ];
    }
    if (!is_array($endings) || count($endings) < 1) {
      $errors[] = [
        'label' => 'Desenllaços',
        'message' => 'Cal afegir almenys un desenllaç.'
      ];
    }
  }

// ---------------------------------------------------------------------------
// Normalització i validació de dilemes (punts de decisió)
// ---------------------------------------------------------------------------
// Objectiu:
// - Convertir l’entrada del formulari ($dilemes) a una estructura consistent ($dilemesNet).
// - Netejar i tipar valors (trim) per evitar espais en blanc i dades inconsistents.
// - Preparar un format de JSON estable per desar-lo a la base de dades.
// - Si l’acció és "publicar", aplicar validacions per garantir una història publicable.
//
// Criteri de validació (només en publicar):
// - Contingut i pregunta del dilema són obligatoris.
// - El botó 1 és obligatori: ha de tenir text i destí (target).
// - El botó 2 és opcional, però si s’omple una part (text o destí), cal omplir l’altra.
// ---------------------------------------------------------------------------

  $dilemesNet = [];

  foreach ($dilemes as $i => $d) {

    // Camps del bloc
    $existingImage = trim($d['image'] ?? '');
    $dTitle   = trim($d['title'] ?? '');
    $content  = trim($d['content'] ?? '');
    $question = trim($d['question'] ?? '');
    $choices = array_values($d['choices'] ?? []);
    $btn1Text   = trim($choices[0]['text'] ?? '');
    $btn1Target = trim($choices[0]['target'] ?? '');
    $btn2Text   = trim($choices[1]['text'] ?? '');
    $btn2Target = trim($choices[1]['target'] ?? '');

    $dLabel = $dTitle !== '' ? '“' . $dTitle . '”' : 'Dilema ' . ($i + 1);

    // Validació per publicar
    if ($validate) {
      if ($content === '') {
        $errors[] = [
          'label' => $dLabel,
          'message' => "has d'afegir el contingut."
        ];
      }
      if ($question === '') {
        $errors[] = [
          'label' => $dLabel,
          'message' => "has d'afegir una decisió clau."
        ];
      }
      if ($btn1Text === '' || $btn1Target === '') {
        $errors[] = [
          'label' => $dLabel,
          'message' => "el primer botó és obligatori i has de posar text i l'enllaç."
        ];
      }

      // Botó 2: opcional, però coherent (text <-> target)
      if (($btn2Text !== '' && $btn2Target === '') || ($btn2Text === '' && $btn2Target !== '')) {
        $errors[] = [
          'label' => $dLabel,
          'message' => "revisa les opcions del segon botó perquè hi hagi text i enllaç."
        ];
      }
    }

    // Estructura normalitzada del bloc (preparada pel JSON)
    $dilemesNet[] = [
      'title' => ($dTitle !== '' ? $dTitle : null),
      'image' => ($existingImage !== '' ? $existingImage : null),
      'content' => $content,
      'question' => $question,
      'choices' => [
        ['text' => $btn1Text, 'target' => $btn1Target],
        [
          'text' => ($btn2Text !== '' ? $btn2Text : null),
          'target' => ($btn2Target !== '' ? $btn2Target : null),
        ],
      ],
    ];
  }

// ---------------------------------------------------------------------------
// Normalització i validació de desenllaços (endings)
// ---------------------------------------------------------------------------
// Objectiu:
// - Convertir l’entrada del formulari ($endings) a una estructura consistent ($endingsNet).
// - Netejar valors (trim) per evitar espais sobrants i dades inconsistents.
// - Preparar un format de JSON estable per desar-lo a la base de dades.
// - Validar únicament quan l’acció és "publicar" (en mode esborrany es permet contingut incomplet).
//
// Criteri de validació (només en publicar):
// - El contingut del desenllaç és obligatori.
// - El tipus de desenllaç ha de tenir un valor.
// ---------------------------------------------------------------------------
 
  $endingsNet = [];

  foreach ($endings as $i => $e) {

    // Camps del bloc
    $existingEndingImage = trim($e['image'] ?? '');
    $eTitle   = trim($e['title'] ?? '');
    $eContent = trim($e['content'] ?? '');
    $eType    = trim($e['type'] ?? 'positive');

    $eLabel = $eTitle !== '' ? '“' . $eTitle . '”' : 'Desenllaç ' . ($i + 1);

    // Validació per publicar
    if ($validate) {
      if ($eContent === '') {
        $errors[] = [
          'label' => $eLabel,
          'message' => "has d'afegir el contingut."
        ];
      }
      if (!in_array($eType, ['positive', 'negative'], true)) {
        $errors[] = [
          'label' => $eLabel,
          'message' => "has de seleccionar un tipus de desenllaç: positiu o negatiu."
        ];
      }
    }

    // Estructura normalitzada del bloc (preparada pel JSON)
    $endingsNet[] = [
      'title' => $eTitle,
      'content' => $eContent,
      'type' => $eType,
      'image' => ($existingEndingImage !== '' ? $existingEndingImage : null),
    ];
  }

// ---------------------------------------------------------------------------
// Validació de destinacions (targets) dels botons dels dilemes
// ---------------------------------------------------------------------------
// Objectiu:
// - Garantir que els valors “target” dels botons apunten a un element existent.
// - Evitar referències trencades quan l’usuari elimina dilemes o desenllaços.
// - Validar únicament en publicar.
//
// Criteri:
// - El botó 1 és obligatori i sempre ha de tenir target vàlid (ja validat al bloc anterior).
// - El botó 2 pot ser opcional: si no hi ha target (null/buit), no es valida.
// ---------------------------------------------------------------------------

  if ($validate && empty($errors)) {

    // Nombre total de dilemes i desenllaços disponibles després de la normalització
    $maxD = count($dilemesNet);
    $maxE = count($endingsNet);

    foreach ($dilemesNet as $i => $d) {
      $baseLabel = ($d['title'] ?? null) ? '“' . $d['title'] . '”' : 'Dilema ' . ($i + 1);

      foreach ($d['choices'] as $k => $btn) {
        $t = $btn['target'] ?? '';

        // Botó 2 pot ser null → saltar
        if (!$t) {
          continue;
        }

        // Validació del format del target.
        if (!preg_match('/^(dilema|ending):(\\d+)$/', $t, $m)) {
          $errors[] = [
            'label' => $baseLabel,
            'message' => "Botó " . ($k + 1) . ": el destí seleccionat no és vàlid. Torna a seleccionar-lo."
          ];
          continue;
        }

        $kind = $m[1];        // "dilema" o "ending"
        $idx  = (int) $m[2];  // índex (0-based)

        // Comprovació de rang: l’índex ha d’existir dins el conjunt actual
        if ($kind === 'dilema' && ($idx < 0 || $idx >= $maxD)) {
          $errors[] = [
            'label' => $baseLabel,
            'message' => "Botó " . ($k + 1) . ": el destí apunta a un dilema que ja no existeix. Selecciona'n un altre."
          ];
        }

        if ($kind === 'ending' && ($idx < 0 || $idx >= $maxE)) {
          $errors[] = [
            'label' => $baseLabel,
            'message' => "Botó " . ($k + 1) . ": el destí apunta a un desenllaç que ja no existeix. Selecciona'n un altre."
          ];
        }
      }
    }
  }


// -----------------------------------------------------------------------------
// Desat de la història
// -----------------------------------------------------------------------------
// Objectiu:
// - Garantir que el desat de la història.
// - Si la història és nova, crear primer el registre per obtenir una ID.
// - Gestionar uploads (portada, imatges de dilemes i desenllaços) i actualitzar el JSON d’estructura.
// - Desar com a "draft" per defecte, preservant "published" si la història ja estava publicada.
// -----------------------------------------------------------------------------

$pdo->beginTransaction();

try {
  /**
   * Estructura mínima:
   * - S’utilitza com a valor per defecte si el JSON final falla o no es pot generar.
   * - Evita desar structure_json en blanc i facilita la consistència del model.
   */

  $emptyStructure = json_encode([
      'version'  => 1,
      'dilemmas' => [],
      'endings'  => []
    ], JSON_UNESCAPED_UNICODE);


  // ---------------------------------------------------------------------------
  // Creació inicial (només si la història és nova)
  // ---------------------------------------------------------------------------
  if ($storyId <= 0) {

    $stmt = $pdo->prepare("
      INSERT INTO fkq_stories (user_id, title, description, status, cover_path, structure_json, published_at)
      VALUES (:uid, :title, :descr, 'draft', NULL, :json, NULL)
    ");
    $stmt->execute([
      ':uid'   => $userId,
      ':title' => $draftTitle,
      ':descr' => ($formValue['description'] !== '' ? $formValue['description'] : null),
      ':json'  => $emptyStructure,
    ]);
    $storyId = (int) $pdo->lastInsertId();
  }

  // ---------------------------------------------------------------------------
  // Preparació de rutes d’uploads (amb ID real)
  // ---------------------------------------------------------------------------

  $uploadsAbs = __DIR__ . '/../uploads/stories/' . $storyId;
  $uploadsUrl = '../uploads/stories/' . $storyId;

  // Portada: si se’n puja una nova, substitueix la portada existent
  if (!empty($_FILES['story_cover'])) {
    $newCover = upload_image($_FILES['story_cover'], $uploadsAbs, $uploadsUrl, 'cover');
    if ($newCover) {
      $storyCoverUrl = $newCover;
    }
  }

  // Imatges de dilemes: si se’n puja una nova, s’actualitza el camp "image"
  foreach ($dilemesNet as $i => &$d) {
    $f = get_nested_file($_FILES, 'dilemes', (int)$i, 'image');
    if ($f) {
      $url = upload_image($f, $uploadsAbs, $uploadsUrl, 'dilema_' . $i);
       if ($url) {
        $d['image'] = $url;
       }
    }
  }
  unset($d);

  // Imatges de desenllaços: si se’n puja una nova, s’actualitza el camp "image"
  foreach ($endingsNet as $i => &$e) {
    $f = get_nested_file($_FILES, 'endings', (int)$i, 'image');
    if ($f) {
      $url = upload_image($f, $uploadsAbs, $uploadsUrl, 'ending_' . $i);
      if ($url) {
        $e['image'] = $url;
      }
    }
  }
  unset($e);

  // ---------------------------------------------------------------------------
  // Construcció del JSON d’estructura (persistència)
  // ---------------------------------------------------------------------------
  $structure = [
    'version'  => 1,
    'dilemmas' => $dilemesNet,
    'endings'  => $endingsNet,
  ];
  $json = json_encode($structure, JSON_UNESCAPED_UNICODE);

  // Si falla la generació del JSON, s’utilitza l’estructura mínima
  if ($json === false || $json === null || $json === '') {
    $json = $emptyStructure;
  }

  // Es manté l’estat normalitzat per omplir de nou el formularo, si cal
  $dilemes = $dilemesNet;
  $endings = $endingsNet;

  // ---------------------------------------------------------------------------
  // Desat: Actualització de la història
  // ---------------------------------------------------------------------------
  // Criteri:
  // - Es desa sempre com a draft, excepte si la història ja estava publicada.
  // - Si estava publicada, es preserva status=published i published_at.
  // ---------------------------------------------------------------------------

  $stmt = $pdo->prepare("
  UPDATE fkq_stories
  SET title = :title,
      description = :descr,
      cover_path = :cover_path,
      structure_json = :json,
      status = CASE
        WHEN status = 'published' THEN 'published'
        ELSE 'draft'
      END,
      published_at = CASE
        WHEN status = 'published' THEN published_at
        ELSE NULL
      END
  WHERE id = :id AND user_id = :uid
");


  $stmt->execute([
    ':title'      => $draftTitle,
    ':descr'      => ($formValue['description'] !== '' ? $formValue['description'] : null),
    ':cover_path' => $storyCoverUrl,
    ':json'       => $json,
    ':id'         => $storyId,
    ':uid'        => $userId,
  ]);

// -----------------------------------------------------------------------------
// Publicació de la història
// -----------------------------------------------------------------------------
// Criteri:
// - Si l’usuari prem "Publicar" i la validació ha passat, s’actualitza l’estat a 'published'.
// - El camp published_at s’inicialitza només la primera vegada per conservar
//   la data de primera publicació en publicacions posteriors.
// -----------------------------------------------------------------------------

  if ($action === 'publish' && empty($errors)) {
    
    // Data de publicació
    $publishedAt = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("
      UPDATE fkq_stories
      SET status = 'published',
          published_at = CASE
            WHEN published_at IS NULL THEN :published_at
            ELSE published_at
          END
      WHERE id = :id AND user_id = :uid
    ");
    $stmt->execute([
      ':published_at' => $publishedAt,
      ':id'  => $storyId,
      ':uid' => $userId,
    ]);
  }

  // Confirmació de la transacció: a partir d’aquest punt, els canvis ja són persistents.
  $pdo->commit();

// -----------------------------------------------------------------------------
// Sincronització externa (WordPress)
// -----------------------------------------------------------------------------
// - Després de publicar, es fa una crida HTTP a l’endpoint de sincronització.
// -----------------------------------------------------------------------------

  if ($action === 'publish' && empty($errors)) {
    try {
      // Sincronització externa
      $publishUrl = PUBLISH_ENDPOINT;

      $payload = json_encode(['story_id' => (int)$storyId], JSON_UNESCAPED_UNICODE);

      $ctx = stream_context_create([
        'http' => [
          'method'  => 'POST',
          'header'  => "Content-Type: application/json\r\nAccept: application/json\r\n",
          'content' => $payload,
          'timeout' => PUBLISH_TIMEOUT,
        ],
      ]);

      // Execució de la crida HTTP a l’endpoint de sincronització.
      // Els avisos de PHP es silencien amb @ en cas d'error de xarxa
      // La gestió d'errors es fa manualment a partir del valor de retorn
      $resp = @file_get_contents($publishUrl, false, $ctx);

      // Si no es pot enviar, es desa l'error en un log
      if ($resp === false) {
        error_log("[FakeQuest] Sincronització WP fallida: sense resposta (story_id={$storyId})");
      } else {
        $decoded = json_decode($resp, true);
        if (!is_array($decoded) || empty($decoded['ok'])) {
          error_log("[FakeQuest] Sincronització WP fallida: " . $resp);
        }
      }
    } catch (Throwable $e) {
      error_log("[FakeQuest] Excepció en sincronització WP: " . $e->getMessage());
    }

    // Redirecció per mostrar el missatge a l'usuari
    header("Location: edit-story.php?id={$storyId}&saved=1");
    exit;
  }

  if ($action === 'save') {
    // Redirecció per mostrar el missatge a l'usuari
    header("Location: edit-story.php?id={$storyId}&saved=1");
    exit;
  }

} catch (Throwable $ex) {
  // Revertir canvis si alguna part del procés de desat falla
  $pdo->rollBack();

  // Missatge d'error que es mostrarà a la pantalla
  $errors[] = [
    'label' => 'Error',
    'message' => "No s'ha pogut desar la història. Torna-ho a provar."
  ];
}
}
?>


<div class="layout-header">
  <div>
    <h1 class="layout-title">Crear una nova història</h1>
    <p class="layout-subtitle">
      Crea i edita una història interactiva basada en decisions i conseqüències, definint punts de decisió i diferents desenllaços.
    </p>
  </div>
</div>

<section class="layout-content-2-col story" aria-label="Editor d'històries">

  <div class="story__form">
    <?php if (!empty($errors)): ?>
      <div class="alert alert--error">
        <div class="errors">
          <?php foreach ($errors as $error): ?>
              <p><strong><?= htmlspecialchars($error['label']) ?>:</strong> <?= htmlspecialchars($error['message']) ?></p>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($saved): ?>
      <div class="alert alert--success">
        <strong>Desat.</strong> La teva història s'ha desat correctament.
      </div>
    <?php endif; ?>


      <form class="form story-form" method="post" action="edit-story.php<?= $storyId ? '?id=' . $storyId : '' ?>" enctype="multipart/form-data" novalidate>

      <!-- CAPÇALERA: Aquí l'usuari afegeix la informació principal de la història, com el títol, la descripció i una imatge principal. -->
       <div class="statusStory">
          <?php 
           if($storyStatus != 'published') {?>
              <p><strong>Pendent de publicar.</strong> Aquesta història encara no està publicada.</p>
           <?php } else { ?>
              <p><strong>Història publicada.</strong> Aquesta història ja és visible per als usuaris.</p>
           <?php } ?> 
       </div>
      <div class="story-card story-card--main">
          <div class="story-card__left" aria-label="Imatge principal de la història">
            <div class="image-field">
              <label class="form__label" for="story_title">Imatge principal</label>
              <?php if (!empty($storyCoverUrl)): ?>
                <img id="storyCoverImg" class="image-field__img" src="<?= htmlspecialchars($storyCoverUrl) ?>" alt="Imatge principal">
              <?php else: ?>
                <img id="storyCoverImg" class="image-field__img" src="../assets/images/img-placeholder.png" alt="Previsualització de la imatge" aria-hidden="true">
              <?php endif; ?>
              <input class="image-field__input" type="file" name="story_cover" id="story_cover" accept="image/*"  data-preview="storyCoverImg" aria-describedby="story_cover_help">
              <input type="hidden" name="story_cover_existing" value="<?= htmlspecialchars($storyCoverUrl ?? '') ?>">
              <p id="story_cover_help" class="form__help">Formats recomanats: JPG o PNG.</p>
            </div>
          </div>

          <div class="story-card__right">
            <div class="form__field">
              <label class="form__label" for="story_title">Nom de la història</label>
              <input class="input" id="story_title" name="story_title" type="text" required maxlength="120" autocomplete="off" value="<?= htmlspecialchars($formValue['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form__field form__field--textarea">
              <label class="form__label" for="story_description">Descripció</label>
              <textarea class="input" id="story_description" name="story_description" rows="7" maxlength="1000"><?= htmlspecialchars($formValue['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
          </div>
      </div>

      <!-- DILEMES o Punts de decisió: Aquí hi ha els nodes narratius de la història. -->
              
      <section class="dilemes">
      <h2 class="section-title">Punts de decisió</h2>

      <div class="dilemes__list" data-dilemes-list>
        <?php foreach ($dilemes as $i => $dilema): ?>
          <?php
            $num = $i + 1;
            $openAttr = ($i === 0) ? 'open' : '';
            $thumbUrl = !empty($dilema['image']) ? $dilema['image'] : '';
          ?>

          <details class="editor-item" <?= $openAttr ?> data-dilema>
            <summary class="editor-item__summary">
              <div class="editor-item__summary-left">
                <div class="editor-item__thumb" aria-hidden="true">
                  <?php if ($thumbUrl): ?>
                    <img id="dilemaThumb_<?= $i ?>" src="<?= htmlspecialchars($thumbUrl) ?>" alt="">
                  <?php else: ?>
                    <img id="dilemaThumb_<?= $i ?>" src="../assets/images/img-placeholder-small.jpg" alt="Imatge principal del dilema" aria-hidden="true">
                  <?php endif; ?>
                </div>


               <?php $dilemaTitle = trim((string)($dilema['title'] ?? '')); ?>

                <div class="editor-item__title">
                  <h3>
                    <?= $dilemaTitle !== '' ? htmlspecialchars($dilemaTitle) : 'Dilema ' . $num ?>
                  </h3>
                </div>

              </div>

              <div class="editor-item__summary-actions">
                <button class="icon-btn" type="button" title="Editar" data-action="edit" aria-label="Editar dilema">
                  <i class="fa-solid fa-pen-to-square"></i>
                </button>
                <button class="icon-btn icon-btn--eliminar" type="button" data-action="remove" title="Esborrar" aria-label="Esborrar dilema">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </div>
            </summary>

            <div class="editor-item__content">

              <div class="image-field__row">
                <label class="form__label" for="dilemes_<?= $i ?>_image">Imatge</label>
                <p id="pujar-imatge-<?= $i ?>" class="form__description">Afegeix una imatge principal.</p>  
                <?php if ($thumbUrl): ?>
                  <img id="dilemaImg_<?= $i ?>" class="image-field__img" src="<?= htmlspecialchars($thumbUrl) ?>" alt="Previsualització de la imatge">
                <?php else: ?>
                  <img id="dilemaImg_<?= $i ?>" class="image-field__img" src="../assets/images/img-placeholder-big.jpg" alt="Imatge principal del dilema" aria-hidden="true">
                <?php endif; ?>
                <input id="dilemes_<?= $i ?>_image" name="dilemes[<?= $i ?>][image]" class="form__input" type="file" accept="image/*" data-preview="dilemaImg_<?= $i ?>,dilemaThumb_<?= $i ?>" aria-describedby="pujar-imatge-<?= $i ?>">
                <input type="hidden" name="dilemes[<?= $i ?>][image]" value="<?= htmlspecialchars($thumbUrl ?? '') ?>">
                <p class="form__help">Formats recomanats: JPG o PNG.</p>
              </div>   
              
              <div class="form__group">
                <label class="form__label" for="dilemes_<?= $i ?>_title">Títol del dilema</label>
                <p id="titol-dilema-<?= $i ?>" class="form__description">
                  Escriu un títol curt per identificar aquest punt de decisió.
                </p>
                <input id="dilemes_<?= $i ?>_title" name="dilemes[<?= $i ?>][title]" class="input" type="text" value="<?= htmlspecialchars($dilema['title'] ?? '') ?>" aria-describedby="titol-dilema-<?= $i ?>" data-dilema-title autocomplete="off">
              </div>


              <div class="form__group">
                <label class="form__label" for="dilemes_<?= $i ?>_content">Contingut</label>
                <p id="contingut-dilema-<?= $i ?>" class="form__description">Escriu el contingut del dilema.</p>
                <textarea id="dilemes_<?= $i ?>_content" name="dilemes[<?= $i ?>][content]" class="input" rows="7" aria-describedby="contingut-dilema-<?= $i ?>"><?= htmlspecialchars($dilema['content'] ?? '') ?></textarea>
              </div>

              <div class="form__group">
                <label class="form__label" for="dilemes_<?= $i ?>_question">Dilema</label>
                <p id="pregunta-dilema-<?= $i ?>" class="form__description">Escriu la pregunta que haurà de contestar l'usuari.</p>
                <input id="dilemes_<?= $i ?>_question" name="dilemes[<?= $i ?>][question]" class="input" type="text" value="<?= htmlspecialchars($dilema['question'] ?? '') ?>" aria-describedby="pregunta-dilema-<?= $i ?>">
              </div>

              <div class="choices">
                <p class="choices_intro"><span>Decisions de l'usuari.</span> Aquestes opcions determinen el camí de la història. Escriu el text de cada decisió i indica a quin dilema o desenllaç condueix.</p>
                <?php for ($c = 0; $c < 2; $c++): ?>
                  <?php $num = $c + 1; ?>
                  <div class="choice">
                    <div>
                      <label class="form__label" for="dilemes_<?= $i ?>_choice_<?= $c ?>_text">Botó <?= $num ?></label>
                      <p id="btn-dilema-<?= $i ?>-<?= $c ?>" class="form__description">Escriu el text del botó <?= $num ?>.</p>
                      <input id="dilemes_<?= $i ?>_choice_<?= $c ?>_text" name="dilemes[<?= $i ?>][choices][<?= $c ?>][text]" class="input" type="text" value="<?= htmlspecialchars($dilema['choices'][$c]['text'] ?? '') ?>" aria-describedby="btn-dilema-<?= $i ?>-<?= $c ?>">
                    </div>

                    <div>
                      <label class="form__label" for="dilemes_<?= $i ?>_choice_<?= $c ?>_target">Enllaç del botó <?= $num ?></label>
                      <p class="form__description">Selecciona l'enllaç del botó <?= $num ?>.</p>

                      <?php $currentTarget = $dilema['choices'][$c]['target'] ?? ''; ?>

                      <select id="dilemes_<?= $i ?>_choice_<?= $c ?>_target" name="dilemes[<?= $i ?>][choices][<?= $c ?>][target]" class="select">
                        <option value="">— Selecciona —</option>
                        <!-- Es mostren els dilemes existents com a destí -->
                        <?php foreach ($dilemes as $j => $d2): ?>
                          <?php if ($j === $i) continue; ?>
                          <?php
                            $d2Title = trim((string)($d2['title'] ?? ''));
                            $d2Label = $d2Title !== '' ? $d2Title : 'Dilema ' . ($j + 1);
                          ?>
                          <option value="dilema:<?= $j ?>" <?= $currentTarget === "dilema:$j" ? 'selected' : '' ?> data-target-dilema-index="<?= $j ?>">
                            <?= htmlspecialchars($d2Label) ?>
                          </option>
                        <?php endforeach; ?>
                        <?php foreach ($endings as $eIdx => $e2): ?>
                          <?php
                           $eTitle = trim((string)($e2['title'] ?? ''));
                           $eLabel = $eTitle !== '' ? $eTitle : 'Desenllaç ' . ($eIdx + 1);
                           $val = "ending:$eIdx";
                        ?>
                        <option value="<?= $val ?>" <?= $currentTarget === $val ? 'selected' : '' ?>>
                          <?= htmlspecialchars($eLabel) ?>
                        </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                <?php endfor; ?>
              </div>

            </div>
          </details>
        <?php endforeach; ?>
      </div>
  <button class="btn btn--primary" type="button" data-action="add-dilema">+ Afegir dilema</button>
</section>

 <!-- DESENLLAÇOS: Aquí l'usuari, crear possibles desenllaços per a cada fil narratiu. -->

 <section class="endings">
    <h2 class="section-title">Desenllaços</h2>

  <div class="endings__list" data-endings-list>
    <?php foreach ($endings as $i => $ending): ?>
      <?php
        $num = $i + 1;
        $endingTitle = trim((string)($ending['title'] ?? ''));
        $summaryTitle = $endingTitle !== '' ? $endingTitle : 'Desenllaç ' . $num;

        $endingImgUrl = $ending['image'] ?? '';
      ?>

      <details class="editor-item" data-ending <?= $i === 0 ? 'open' : '' ?>>
        <summary class="editor-item__summary">
          <div class="editor-item__summary-left">
           <div class="editor-item__thumb" aria-hidden="true">
              <?php if ($endingImgUrl): ?>
                <img id="endingThumb_<?= $i ?>" src="<?= htmlspecialchars($endingImgUrl) ?>" alt="">
              <?php else: ?>
                <img id="endingThumb_<?= $i ?>" src="../assets/images/img-placeholder-small.jpg" alt="Imatge principal del desenllaç" aria-hidden="true">
              <?php endif; ?>
            </div>
            <div class="editor-item__title">
              <h3><?= htmlspecialchars($summaryTitle) ?></h3>
            </div>
          </div>

          <div class="editor-item__summary-actions">
            <button type="button" class="icon-btn" data-action="edit" aria-label="Editar desenllaç">
              <i class="fa-solid fa-pen-to-square"></i>
            </button>
            <button type="button" class="icon-btn icon-btn--eliminar" data-action="remove" aria-label="Esborrar desenllaç">
              <i class="fa-solid fa-trash"></i>
            </button>
          </div>
        </summary>

        <div class="editor-item__content">

          <div class="image-field__row">
            <label class="form__label" for="endings_<?= $i ?>_image">Imatge</label>
            <p class="form__description" id="pujar-imatge-ending-<?= $i ?>">Afegeix una imatge.</p>

             <?php if ($endingImgUrl): ?>
                <img id="endingImg_<?= $i ?>" class="image-field__img" src="<?= htmlspecialchars($endingImgUrl) ?>" alt="Previsualització de la imatge">
             <?php else: ?>
               <img id="endingImg_<?= $i ?>" class="image-field__img" src="../assets/images/img-placeholder-big.jpg" alt="Imatge principal del desenllaç" aria-hidden="true">
             <?php endif; ?>
              <input id="endings_<?= $i ?>_image" name="endings[<?= $i ?>][image]" type="file" class="form__input" accept="image/*" aria-describedby="pujar-imatge-ending-<?= $i ?>" data-ending-image data-preview="endingImg_<?= $i ?>,endingThumb_<?= $i ?>">
              <input type="hidden" name="endings[<?= $i ?>][image]" value="<?= htmlspecialchars($endingImg ?? ($ending['image'] ?? '')) ?>">

              <p class="form__help">Formats recomanats: JPG o PNG.</p>
          </div>

          <div class="form__group">
            <label class="form__label" for="endings_<?= $i ?>_title">Títol</label>
            <p class="form__description" id="titol-ending-<?= $i ?>">Escriu un títol curt per identificar aquest desenllaç.</p>

            <input id="endings_<?= $i ?>_title" name="endings[<?= $i ?>][title]" class="input" type="text" value="<?= htmlspecialchars($ending['title'] ?? '') ?>" aria-describedby="titol-ending-<?= $i ?>" data-ending-title autocomplete="off">
          </div>

          <div class="form__group">
            <label class="form__label" for="endings_<?= $i ?>_content">Contingut</label>
            <p class="form__description" id="contingut-ending-<?= $i ?>">Escriu el contingut del desenllaç.</p>

            <textarea id="endings_<?= $i ?>_content" name="endings[<?= $i ?>][content]" class="input" rows="7" aria-describedby="contingut-ending-<?= $i ?>" ><?= htmlspecialchars($ending['content'] ?? '') ?></textarea>
          </div>

          <div class="form__group">
            <p class="form__label">Tipus de desenllaç</p>

            <?php $type = ($ending['type'] ?? 'positive'); ?>

            <label class="radio">
              <input type="radio" name="endings[<?= $i ?>][type]" value="positive" <?= $type === 'positive' ? 'checked' : '' ?>>
              Positiu
            </label>

            <label class="radio">
              <input type="radio" name="endings[<?= $i ?>][type]" value="negative" <?= $type === 'negative' ? 'checked' : '' ?>>
              Negatiu
            </label>
          </div>

        </div>
      </details>
    <?php endforeach; ?>
  </div>

  <button type="button" class="btn btn--primary" data-add-ending>+ Afegir desenllaç</button>
</section>


<!-- BOTONS D'ACCIÓ DEL FORMULARI PER EDITAR UNA HISTÒRIA -->
      <div class="story-actions">
        <button type="submit" name="submit_action" value="save" class="btn btn--secondary btn--block">
          <i class="fa-regular fa-floppy-disk"></i>
          Desar
        </button>
        <button type="submit" name="submit_action" value="publish" class="btn btn--primary btn--block">
         <i class="fa-solid fa-cloud-arrow-up"></i>
          Publicar
        </button>
      </div>

    </form>
  </div>

  <!-- Columna dreta del layout (CTA) -->
  <div class="cta__videotutorial">
    <h2 class="cta__videotutorial-title">Aprèn a crear històries interactives</h2>
    <p class="cta__videotutorial-content">Descobreix pas a pas com estructurar i publicar una història amb el nostre editor.</p>
    <a class="cta__videotutorial-button" href="videotutorial.php">
      <i class="fa-regular fa-circle-play" aria-hidden="true"></i>
      Vídeotutorial
    </a>
  </div>

</section>

<!-- 
Plantilles de blocs dinàmics de l’editor
Serveixen com a base per a la creació de nous dilemes i desenllaços.
 -->
<?php include __DIR__ . '/templates/tpl-dilema.php'; ?>
<?php include __DIR__ . '/templates/tpl-ending.php'; ?>

<!-- JAVASCRIPT -->
<!-- Permet mostrar una preview de la imatge quan l'usuari l'afegeix en un input del tipus "file" -->
<script src="../assets/js/image-preview.js"></script> 
<!-- Gestiona totes les accions del formulari (afegir blocs, editar, esborrar...) -->
<script src="../assets/js/editor-actions.js"></script>

<?php
require_once __DIR__ . '/../layout-footer.php'; // Tancament de l'estructura (layout)