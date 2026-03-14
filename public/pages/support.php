<?php
/**
 * Pàgina interna: support.php
 * 
 * Aquesta pàgina forma part de l’àrea privada i hereta la protecció d’accés del layout (layout.php)
 *
 * Responsabilitat:
 * - Mostrar un formulari de contacte per enviar consultes a l’equip de suport.
 * - Validar els camps del formulari.
 * - Enviar el missatge mitjançant el mòdul de correu de suport.
 * - Mostrar feedback d’enviament correcte o d’error.
 */

// Context de pàgina per al layout
$pageTitle  = 'Suport';
$activeMenu = 'support';

require_once __DIR__ . '/../layout.php';                // Layout base de l'àrea privada (estructura i control d’accés)
require_once __DIR__ . '/../../lib/mailer_support.php'; // Configuració d'enviament dels correus electrònics a suport

// Inicialitzem les variables que mostraran els missatges segons el seu tipus
$errors  = [];
$success = false;

/**
 * Iniciem una array que mostrarà els valors que l'usuari ha introduït en el formulari. 
 * Si es recarrega la pàgina, l'usuari no haurà de tornar a introduir les mateixes dades.
 * 
 * S'inicialitzen amb valors buits per defecte.
 */
$formValue = [
  'name'    => '',
  'email'   => '',
  'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // Normalització d’entrada
  $formValue['name']    = trim((string)($_POST['name'] ?? ''));
  $formValue['email']   = trim((string)($_POST['email'] ?? ''));
  $formValue['message'] = trim((string)($_POST['message'] ?? ''));

  /**
  * Validació del formulari.
  */
  if ($formValue['name'] === '') {
    $errors[] = "Si us plau, indica el teu nom.";
  }

  if (!filter_var($formValue['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Si us plau, has d'indicar un correu electrònic vàlid.";
  }

  if ($formValue['message'] === '') {
    $errors[] = "Si us plau, explica'ns la teva consulta perquè et puguem ajudar.";
  }

  /**
  * Enviament del correu a suport.
  */
  if (empty($errors)) {
    $sent = fq_send_support_mail($formValue);

    // Si l’enviament és correcte, es mostra confirmació i es netegen els camps.
    if ($sent) {
      $success = true;

      $formValue = ['name' => '', 'email' => '', 'message' => ''];
    } else {
      // Si falla, es mostra un missatge d’error.
      $errors[] = "No s'ha pogut enviar el missatge. Posa't en contacte amb nosaltres en el mail suport@fakequest.com.";
    }
  }
}
?>

<div class="layout-header">
  <div>
    <h1 class="layout-title">Suport</h1>
    <p class="layout-subtitle">Envia'ns la teva consulta i ens posarem en contacte amb tu al més aviat possible.</p>
  </div>
</div>

<section class="layout-content-2-col" aria-label="Formulari de suport">

  <div class="support__form">
    <?php if ($success): ?>
      <p class="alert alert--success" role="status" aria-live="polite">
        <strong>Enviat.</strong> Hem rebut el teu missatge correctament. En breu et donarem resposta.
      </p>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <?php foreach ($errors as $e): ?>
        <p class="alert alert--error" role="alert"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endforeach; ?>
    <?php endif; ?>

    <!-- Formulari de suport -->
    <!-- Nota: novalidate desactiva la validació nativa; s’utilitza validació al servidor. -->
    <form class="form" method="post" action="support.php" novalidate>
      <div class="form__field field-floating">
        <input class="input field-floating__input" id="name" name="name" type="text" placeholder=" " required autocomplete="name" value="<?= htmlspecialchars($formValue['name'], ENT_QUOTES, 'UTF-8') ?>">
        <label class="field-floating__label" for="name">
          <i class="fa-solid fa-user"></i>
          Nom
        </label>
      </div>

      <div class="form__field field-floating">
        <input class="input field-floating__input" id="email" name="email" type="email" placeholder=" " required autocomplete="email" value="<?= htmlspecialchars($formValue['email'], ENT_QUOTES, 'UTF-8') ?>">
        <label class="field-floating__label" for="email">
          <i class="fa-solid fa-envelope"></i>
          Correu electrònic
        </label>
      </div>

      <div class="form__field form__field--textarea field-floating">
        <textarea class="input field-floating__input" id="message" name="message" placeholder=" " required style="height:auto; min-height: 140px; padding-top: 18px;"><?= htmlspecialchars($formValue['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
        <label class="field-floating__label" for="message">
          <i class="fa-solid fa-message"></i>
          Missatge
        </label>
      </div>

      <button class="btn btn--secondary btn--block" type="submit">
        <i class="fa-solid fa-paper-plane"></i>
        Enviar
      </button>
    </form>
  </div>

  <div class="cta__videotutorial">
    <h2 class="cta__videotutorial-title">Aprèn a crear històries interactives</h2>
    <p class="cta__videotutorial-content">Descobreix pas a pas com estructurar i publicar una història amb el nostre editor.</p>
    <a class="cta__videotutorial-button" href="videotutorial.php">
      <i class="fa-regular fa-circle-play"></i>
          Vídeotutorial
    </a>
  </div>

</section>

<?php
require_once __DIR__ . '/../layout-footer.php'; // Tancament de l'estructura (layout)
