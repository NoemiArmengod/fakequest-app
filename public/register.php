<?php
/**
 * Pàgina pública de registre d’usuari.
 *
 * Responsabilitat:
 * - Mostrar el formulari de registre.
 * - Validar les dades d’entrada.
 * - Crear l’usuari a la base de dades com a “no verificat”.
 * - Generar un token de verificació i enviar-lo per correu electrònic.
 */

require_once __DIR__ . '/../config/db.php';  // Connexió a la base de dades de l'aplicació
require_once __DIR__ . '/../config/app.php'; // Configuració general de l'aplicació
require_once __DIR__ . '/../lib/mailer.php'; // Configuració d'enviament dels correus electrònics

// Base URL pública de l’aplicació
$baseUrl = rtrim(APP_BASE_PUBLIC, '/');

// Array on deserem els missatges d'error
$errors = [];

/**
 * Processament del registre.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

   // Validació d’email i lectura de contrasenyes
   $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
   $pass = $_POST['password'] ?? '';
   $pass2 = $_POST['repeat_password'] ?? '';

   // Acceptació de política de privacitat (obligatori)
   $acceptedPrivacy = !empty($_POST['politica-privacitat']);

   /**
     * Missatges d'error específics que es mostren a l'usuari.
     */
    if (!$email) {
        $errors[] = "El correu electrònic no és vàlid.";
    }
    if (strlen($pass) < 8) {
        $errors[] = "La contrasenya ha de tenir almenys 8 caràcters.";
    }
    if ($pass !== $pass2) {
        $errors[] = "Les contrasenyes no coincideixen.";
    }

    if (!$acceptedPrivacy) {
        $errors[] = "Cal acceptar la Política de privacitat i el tractament de les dades per continuar.";
    }

    /**
     * Si no hi ha errors
     */
    if (!$errors) {
        // 1. Comprovar si ja existeix l'usuari amb aquest correu
        $stmt = $pdo->prepare("SELECT id FROM fkq_users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Ja existeix un compte amb aquest correu.";
        } else {
            // 2. Generar token de verificació
            $token = bin2hex(random_bytes(32)); // cadena llarga aleatòria

            // 3. Generar el hash de la contrasenya
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            // 4. Inserir l'usuari com a NO verificat
            $stmt = $pdo->prepare("
                INSERT INTO fkq_users (email, password_hash, is_verified, verify_token, role)
                VALUES (?, ?, 0, ?, 'editor')
            ");
            $stmt->execute([$email, $hash, $token]);

            // 5. Construir l'enllaç de verificació
            $verificationLink = $baseUrl . "/verify.php?token=" . urlencode($token);

            // 6. Enviar correu de verificació
            $subject = "Verifica el teu compte a FakeQuest";
            $html = "
              <p>Hola,</p>
              <p>Per activar el compte, cal verificar el correu electrònic fent clic a aquest enllaç:</p>
              <p><a href='{$verificationLink}'>Verificar el compte</a></p>
              <p>Si no s'ha creat aquest compte, es pot ignorar aquest missatge.</p>
            ";

            $sent = send_email($email, '', $subject, $html);

            if ($sent) {
              // Registre complet: es redirigeix al login amb missatge informatiu
              header("Location: index.php?msg=register_ok");
              exit;
            }

            // Si falla l'enviament del mail, es retorna un error
            $errors[] = "El compte s'ha creat, però no s'ha pogut enviar el correu de verificació. Contacta amb suport.";
        }
    }

}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registre - FakeQuest</title>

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

    <section class="card auth-card" aria-label="Formulari de registre">
      <div class="auth-card__header">
        <h1 class="auth-card__title">Crear un nou compte</h1>
        <p class="auth-card__desc">Comença a crear històries i comparteix-les amb qui vulguis.</p>
      </div>

      <?php if (!empty($errors)): ?>
          <?php foreach ($errors as $e): ?>
            <p class="alert alert--error" role="alert"><?= htmlspecialchars($e) ?></p>
          <?php endforeach; ?>
      <?php endif; ?>

      <!-- Formulari de registre -->
      <!-- Nota: novalidate desactiva la validació nativa; s’utilitza validació al servidor. -->
      <form class="form auth-form" method="post" action="register.php" novalidate>
        <div class="form__field field-floating">
          <input class="input field-floating__input"
                 id="email" name="email" type="email"
                 placeholder=" " required autocomplete="email">
          <label class="field-floating__label" for="email">
            <i class="fa-solid fa-envelope"></i>
            Correu electrònic
          </label>
        </div>

        <div class="form__field field-floating field-password">
          <input class="input field-floating__input"
                 id="password" name="password" type="password"
                 placeholder=" " required autocomplete="new-password" minlength="8">
          <label class="field-floating__label" for="password">
            <i class="fa-solid fa-lock"></i>
            Contrasenya
          </label>
          <button type="button" class="password-toggle" aria-label="Mostrar o amagar contrasenya">
            <i class="fa-solid fa-eye"></i>
          </button>
        </div>

        <div class="form__field field-floating field-password">
          <input class="input field-floating__input"
                 id="repeat_password" name="repeat_password" type="password"
                 placeholder=" " required autocomplete="new-password" minlength="8">
          <label class="field-floating__label" for="repeat_password">
            <i class="fa-solid fa-lock"></i>
            Repeteix la contrasenya
          </label>
          <button type="button" class="password-toggle" aria-label="Mostrar o amagar contrasenya">
            <i class="fa-solid fa-eye"></i>
          </button>
        </div>
        <p class="form__help">La contrasenya ha de tenir com a mínim 8 caràcters.</p>

        <div class="form__row auth-form__row">
        <label class="check">
          <?php $accepted = !empty($_POST['politica-privacitat']); ?>
          <input class="check__input" type="checkbox" name="politica-privacitat" required <?= $accepted ? 'checked' : '' ?>>
          <span class="check__text">He llegit i accepto la Política de privacitat i el tractament de les meves dades.</span>
        </label>
      </div>

        <button class="btn btn--primary btn--block" type="submit">Registra't</button>
      </form>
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