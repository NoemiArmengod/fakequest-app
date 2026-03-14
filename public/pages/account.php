<?php
/**
 * Pàgina interna: account.php
 *
 * Aquesta pàgina forma part de l’àrea privada i hereta la protecció d’accés del layout (layout.php)
 * 
 * Responsabilitat:
 * - Mostrar les dades del compte (correu electrònic) i permetre actualitzar-les.
 * - Permetre el canvi de contrasenya de manera segura.
 *
 * Seguretat:
 * - L’accés està restringit a usuaris autenticats (controlat pel layout).
 * - Qualsevol canvi (email i/o contrasenya) exigeix la contrasenya actual.
 * - Es valida que el correu sigui únic abans d’actualitzar-lo.
 *
 */

// Context de pàgina per al layout
$pageTitle  = 'El meu compte';
$activeMenu = 'account';

require_once __DIR__ . '/../layout.php';        // Layout base de l'àrea privada (estructura i control d’accés)
require_once __DIR__ . '/../../config/db.php';  // Connexió a la base de dades de l'aplicació

$userId = (int)($_SESSION['user_id'] ?? 0); // ID de l'usuari autenticat

// Inicialitzem les variables que mostraran els missatges segons el seu tipus
$errors = [];
$success = false;

/**
 * Càrrega de dades actuals del compte.
 */
$stmt = $pdo->prepare("SELECT email, password_hash FROM fkq_users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  // Missatge de error si no s'ha pogut trobar l'usuari
  $errors[] = "No s'ha pogut carregar la informació del compte.";
  $currentEmail = '';
} else {
  // Si hem trobat l'usuari, desem el seu mail
  $currentEmail = (string)$user['email'];
}

/**
 * Iniciem una array que mostrarà els valors que l'usuari ha introduït en el formulari
 * i no és el mateix que el de la base de dades. 
 * Si es recarrega la pàgina, l'usuari no haurà de tornar a introduir les mateixes dades.
 * 
 */
$formValue = [
  'email' => $currentEmail,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {

  $formValue['email'] = trim((string)($_POST['email'] ?? ''));
  $currentPassword = (string)($_POST['current_password'] ?? '');
  $newPassword     = (string)($_POST['new_password'] ?? '');
  $repeatPassword  = (string)($_POST['repeat_password'] ?? '');

  // Validació de l’email.
  if ($formValue['email'] === '') {
    $errors[] = "Si us plau, indica un correu electrònic.";
  } elseif (!filter_var($formValue['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Si us plau, has d'indicar un correu electrònic vàlid.";
  }

  // Determinació dels canvis sol·licitats.
  $emailChanged  = ($formValue['email'] !== '' && $formValue['email'] !== $currentEmail);
  $passProvided  = (trim($newPassword) !== '');
  $hasChanges    = $emailChanged || $passProvided;

  // Validació de la nova contrasenya (només si se n’ha indicat una).
  if ($passProvided) {
    if (mb_strlen($newPassword) < 8) {
      $errors[] = "La nova contrasenya ha de tenir com a mínim 8 caràcters.";
    }
    if (trim($repeatPassword) === '') {
      $errors[] = "Si us plau, repeteix la nova contrasenya.";
    } elseif ($newPassword !== $repeatPassword) {
      $errors[] = "La nova contrasenya i la repetició no coincideixen.";
    }
  }

  //  Verificació de la contrasenya actual quan hi ha canvis.
  if ($hasChanges) {
    if (trim($currentPassword) === '') {
      $errors[] = "Per seguretat, cal indicar la contrasenya actual per desar els canvis.";
    } elseif (!password_verify($currentPassword, (string)$user['password_hash'])) {
      $errors[] = "La contrasenya actual no és correcta.";
    }
  }

  // Comprovació d’email únic si s’està canviant.
  if (empty($errors) && $emailChanged) {
    $stmt = $pdo->prepare("SELECT id FROM fkq_users WHERE email = ? LIMIT 1");
    $stmt->execute([$formValue['email']]);
    $exists = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($exists) {
      $errors[] = "Aquest correu electrònic ja està registrat.";
    }
  }

  // Actualització dels canvis a la base de dades
  if (empty($errors) && $hasChanges) {
    try {
      if ($passProvided) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
          UPDATE fkq_users
          SET email = ?, password_hash = ?
          WHERE id = ?
          LIMIT 1
        ");
        $stmt->execute([$formValue['email'], $hash, $userId]);
      } elseif ($emailChanged) {
        $stmt = $pdo->prepare("
          UPDATE fkq_users
          SET email = ?
          WHERE id = ?
          LIMIT 1
        ");
        $stmt->execute([$formValue['email'], $userId]);
      }

      // Actualització de sessió i variables locals si canvia l’email
      if ($emailChanged) {
        $_SESSION['user_email'] = $formValue['email'];
        $currentEmail = $formValue['email'];
      }

      $success = true;

      // Neteja de camps sensibles després de desar
      $currentPassword = $newPassword = $repeatPassword = '';
    } catch (Throwable $e) {
      $errors[] = "No s'han pogut desar els canvis. Torna-ho a provar.";
    }
  }

  // Missatge informatiu si no s’ha detectat cap canvi.
  if (empty($errors) && !$hasChanges) {
    $errors[] = "No s'ha detectat cap canvi per desar.";
  }
}
?>

<div class="layout-header">
  <div>
    <h1 class="layout-title">El meu compte</h1>
    <p class="layout-subtitle">Gestiona i actualitza la informació del teu compte.</p>
  </div>
</div>

<section class="layout-content" aria-label="Formulari del compte">

  <?php if ($success): ?>
    <p class="alert alert--success" role="status" aria-live="polite">
      <strong>Desat.</strong> Els canvis s'han aplicat correctament.
    </p>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <?php foreach ($errors as $e): ?>
      <p class="alert alert--error" role="alert"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Formulari per canviar les dades del compte -->
  <!-- Nota: novalidate desactiva la validació nativa; s’utilitza validació al servidor. -->
  <form class="form" method="post" action="account.php" novalidate>
    <div class="form__field field-floating">
      <input class="input field-floating__input" id="email" name="email" type="email" placeholder=" " required autocomplete="email" value="<?= htmlspecialchars($formValue['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
      <label class="field-floating__label" for="email">
        <i class="fa-solid fa-envelope"></i>
        Correu electrònic
      </label>
    </div>

    <div class="form__field field-floating field-password">
      <input class="input field-floating__input" id="current_password" name="current_password" type="password" placeholder=" " autocomplete="current-password">
      <label class="field-floating__label" for="current_password">
        <i class="fa-solid fa-lock"></i>
        Contrasenya actual
      </label>
      <button type="button" class="password-toggle" aria-label="Mostrar o amagar contrasenya">
        <i class="fa-solid fa-eye"></i>
      </button>
    </div>

    <div class="form__field field-floating field-password">
      <input class="input field-floating__input" id="new_password" name="new_password" type="password" placeholder=" " autocomplete="new-password">
      <label class="field-floating__label" for="new_password">
        <i class="fa-solid fa-key"></i>
        Nova contrasenya
      </label>
      <button type="button" class="password-toggle" aria-label="Mostrar o amagar contrasenya">
        <i class="fa-solid fa-eye"></i>
      </button>
    </div>

    <div class="form__field field-floating field-password">
      <input class="input field-floating__input" id="repeat_password" name="repeat_password" type="password" placeholder=" " autocomplete="new-password">
      <label class="field-floating__label" for="repeat_password">
        <i class="fa-solid fa-key"></i>
        Repeteix la nova contrasenya
      </label>
      <button type="button" class="password-toggle" aria-label="Mostrar o amagar contrasenya">
        <i class="fa-solid fa-eye"></i>
      </button>
    </div>
    <p class="form__help">La contrasenya ha de tenir com a mínim 8 caràcters.</p>

    <button class="btn btn--secondary btn--block" type="submit">
      <i class="fa-regular fa-floppy-disk"></i>
      Desar
    </button>

  </form>
</section>

<!-- JAVASCRIPT -->
<!-- Script específic per al toggle de la contrasenya en aquesta pantalla -->
<script src="../assets/js/password-toggle.js"></script>

<?php
require_once __DIR__ . '/../layout-footer.php'; // Tancament de l'estructura (layout)
