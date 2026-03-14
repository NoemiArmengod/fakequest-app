<?php
/**
 * Recuperació de contrasenya.
 *
 * Responsabilitat:
 * - Permetre sol·licitar un enllaç de restabliment de contrasenya.
 * - Validar el token rebut per correu i definir una nova contrasenya.
 *
 * Seguretat:
 * - Es mostra sempre un missatge neutre en la sol·licitud per evitar l’enumeració d’usuaris.
 * - El token de restabliment és aleatori, d’un sol ús.
 * - Un cop usada la URL, el token es neteja de la base de dades.
 */

require_once __DIR__ . '/../config/db.php';  // Connexió a la base de dades de l'aplicació
require_once __DIR__ . '/../config/app.php'; // Configuració general de l'aplicació
require_once __DIR__ . '/../lib/mailer.php'; // Configuració d'enviament dels correus electrònics

// Base URL pública de l’aplicació
$baseUrl = rtrim(APP_BASE_PUBLIC, '/');

// Inicialitzem les variables que mostraran els missatges segons el seu tipus
$errors = [];
$info = null;

/**
 * Token rebut per activar el mode "reset".
 */
$token = isset($_GET['token']) ? trim((string)$_GET['token']) : null;

/**
 * Valida la política mínima de contrasenya (longitud mínima).
 */
function is_strong_enough(string $password): bool {
    return mb_strlen($password) >= 8;
}

/**
 * Processament de la sol·licitud.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // Determina quin formulari s'està enviant (sol·licitud d'enllaç o restabliment de contrasenya)
  $action = $_POST['action'] ?? '';

    /**
     * Sol·licitud d'enllaç per restablir la contrasenya
     */
    if ($action === 'request') {
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

        // Missatge neutre sempre (evita enumeració d’usuaris)
        $info = "S'ha enviat un enllaç per restablir la contrasenya.";

        // Si l'usuari ha posat un mail correcte.
        if ($email) {
          // Validem l'existència del correu a la base de dades
          $stmt = $pdo->prepare("SELECT id, is_verified FROM fkq_users WHERE email = ? LIMIT 1");
          $stmt->execute([$email]);
          $user = $stmt->fetch(PDO::FETCH_ASSOC);

          // Si tot és correcte, enviem mail amb URL pel restabliment de contrasenya.
          if ($user) {
            $resetToken = bin2hex(random_bytes(32));
            $expires = (new DateTime('+24 hours'))->format('Y-m-d H:i:s');

            $upd = $pdo->prepare("UPDATE fkq_users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $upd->execute([$resetToken, $expires, $user['id']]);

            $resetLink = $baseUrl . "/lost-password.php?token=" . urlencode($resetToken);

            $subject = "Restablir la contrasenya a FakeQuest";
            $html = "
              <p>Hola,</p>
              <p>S'ha sol·licitat un restabliment de contrasenya per al teu compte.</p>
              <p><a href='{$resetLink}'>Crear una nova contrasenya</a></p>
              <p>Aquest enllaç caduca en 24 hores.</p>
              <p>Si no s'ha sol·licitat aquest canvi, es pot ignorar aquest missatge.</p>
            ";
               
              send_email($email, '', $subject, $html);
            }
        }
    }

     /**
     * Formulari de restabliment de contrasenya
     */
    if ($action === 'reset') {
      
      // Valida el token i les contrasenyes.
      $tokenPost = trim((string)($_POST['token'] ?? ''));
      $pass = (string)($_POST['password'] ?? '');
      $pass2 = (string)($_POST['password2'] ?? '');

      // Missatge s'error
      if ($tokenPost === '') {
        $errors[] = "Enllaç de restabliment invàlid.";
      }
      
      if (!is_strong_enough($pass)) {
        $errors[] = "La contrasenya ha de tenir almenys 8 caràcters.";
      }
      
      if ($pass !== $pass2) {
        $errors[] = "Les contrasenyes no coincideixen.";
      }

      // Si no hi ha errors
        if (!$errors) {
        
          // Recupera usuari i data de caducitat associats al token
          $stmt = $pdo->prepare("
            SELECT id, reset_expires
            FROM fkq_users
            WHERE reset_token = ?
            LIMIT 1
          ");
          $stmt->execute([$tokenPost]);
          $user = $stmt->fetch(PDO::FETCH_ASSOC);

          // Missatge si hi ha un error a les dades
          if (!$user) {
            $errors[] = "Enllaç de restabliment invàlid o ja utilitzat.";
          } else {
            // Validació de caducitat
            $expStr = $user['reset_expires'] ?? null;
            $exp = $expStr ? new DateTime($expStr) : new DateTime('2000-01-01 00:00:00');
            $now = new DateTime();

            if ($now > $exp) {
              $errors[] = "Enllaç caducat. Cal sol·licitar de nou el restabliment.";
            } else {
              
              // Genera nou hash i invalida el token d’un sol ús
              $hash = password_hash($pass, PASSWORD_DEFAULT);

              $upd = $pdo->prepare("
                UPDATE fkq_users
                SET password_hash = ?, reset_token = NULL, reset_expires = NULL
                WHERE id = ?
              ");
              
              $upd->execute([$hash, $user['id']]);

              // Redirecció a inici de sessió amb missatge de confirmació
              header("Location: index.php?msg=reset_ok");
              exit;
            }
          }
        }
        // mantenir el token per re-render del formulari
        $token = $tokenPost;
    }
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Recuperar contrasenya - FakeQuest</title>

 <!-- ESTILS -->
 <!-- Llibraria Fontawesome per icones -->
 <link rel="stylesheet" href="assets/css/vendor/fontawesome.css">

 <!-- Fulles d'estil de l'aplicació -->
 <link rel="stylesheet" href="assets/css/main.css">
 <link rel="stylesheet" href="assets/css/auth.css">

 <!-- TIPOGRAFIA -->
 <link rel="preconnect" href="https://fonts.googleapis.com">
 <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
 <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;700&display=swap" rel="stylesheet">

</head>

<body class="page-auth">
<main class="auth">
  <header class="auth__brand" aria-label="FakeQuest">
    <img class="auth__logo" src="assets/images/FakeQuest_logo_vertical.png" alt="Logotip de FakeQuest" width="250" height="160">
  </header>

  <section class="card auth-card" aria-label="Recuperació de contrasenya">
    <div class="auth-card__header">
      <?php if (!$token): ?>
        <h1 class="auth-card__title">Has oblidat la contrasenya?</h1>
        <p class="auth-card__desc">Introdueix el correu electrònic i s'enviarà un enllaç per crear una contrasenya nova.</p>
      <?php else: ?>
        <h1 class="auth-card__title">Crear una nova contrasenya</h1>
        <p class="auth-card__desc">Escriu una nova contrasenya per accedir al compte.</p>
      <?php endif; ?>
    </div>

    <?php if ($info): ?>
      <p class="alert alert--success" role="status"><?= htmlspecialchars($info) ?></p>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <?php foreach ($errors as $e): ?>
        <p class="alert alert--error" role="alert"><?= htmlspecialchars($e) ?></p>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!$token): ?>

      <!-- Formulari de sol·licitud d'enllaça per crear una nova contrasenya -->
      <!-- Nota: novalidate desactiva la validació nativa; s’utilitza validació al servidor. -->
      <form class="form auth-form" method="post" action="lost-password.php" novalidate>
        <input type="hidden" name="action" value="request">

        <div class="form__field field-floating">
          <input class="input field-floating__input" id="email" name="email" type="email" placeholder=" " required autocomplete="email">
          <label class="field-floating__label" for="email">
            <i class="fa-solid fa-envelope"></i>
            Correu electrònic
          </label>
        </div>
        <button class="btn btn--primary btn--block" type="submit">Enviar enllaç</button>
      </form>

    <?php else: ?>
      <!-- Formulari de restabliment de nova contrasenya -->
      <!-- Nota: novalidate desactiva la validació nativa; s’utilitza validació al servidor. -->
      <form class="form auth-form" method="post" action="lost-password.php" novalidate>
        <input type="hidden" name="action" value="reset">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <div class="form__field field-floating field-password">
          <input class="input field-floating__input" id="password" name="password" type="password" placeholder=" " required minlength="8" autocomplete="new-password">
          <label class="field-floating__label" for="password">
            <i class="fa-solid fa-lock"></i>
            Nova contrasenya
          </label>
          <button type="button" class="password-toggle" aria-label="Mostrar o amagar contrasenya">
            <i class="fa-solid fa-eye"></i>
          </button>
        </div>

        <div class="form__field field-floating field-password">
          <input class="input field-floating__input" id="password2" name="password2" type="password" placeholder=" " required minlength="8" autocomplete="new-password">
          <label class="field-floating__label" for="password2">
            <i class="fa-solid fa-lock"></i>
            Repeteix la contrasenya
          </label>
          <button type="button" class="password-toggle" aria-label="Mostrar o amagar contrasenya">
            <i class="fa-solid fa-eye"></i>
          </button>
        </div>

        <button class="btn btn--primary btn--block" type="submit">Desar contrasenya</button>
      </form>
    <?php endif; ?>
  </section>
   <p class="auth__footer">
    Ja tens un compte? <a class="link link--primary" href="index.php">Inicia sessió</a>
  </p>
</main>

<!-- JAVASCRIPT -->
<!-- Script específic per al toggle de la contrasenya en aquesta pantalla -->
<script src="assets/js/password-toggle.js"></script>
</body>
</html>