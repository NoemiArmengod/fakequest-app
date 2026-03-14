<?php
/**
 * Pàgina d’inici de sessió.
 *
 * Responsabilitat:
 * - Mostrar el formulari de login.
 * - Validar credencials contra la base de dades.
 * - Verificar que el compte estigui activat (is_verified).
 * - Crear la sessió d’usuari i redirigir al panell intern.
 *
 */

session_start();
require_once __DIR__ . '/../config/db.php'; // Connexió a la base de dades de l'aplicació

// Inicialitzem les variables que mostraran els missatges segons el seu tipus
$error = null;
$info = null;

/**
 * En funció de la resposta que rebem, mostrarem un tipus de missatge o un altre.
 */

$msg = $_GET['msg'] ?? null;

if ($msg === 'register_ok') {
    $info = "El compte s'ha creat correctament. Per accedir-hi, revisa el correu electrònic i verifica el compte.";
}
if ($msg === 'verify_missing') {
    $error = "L'enllaç de verificació no és correcte. Revisa el correu i torna a fer clic a l'enllaç.";
}
if ($msg === 'verify_invalid') {
    $error = "Enllaç de verificació invàlid o ja utilitzat.";
}
if ($msg === 'reset_ok') {
    $info = "Contrasenya actualitzada. Ja es pot iniciar sessió.";
}

/**
 * Processa l’inici de sessió:
 * - Valida email i contrasenya.
 * - Recupera usuari i hash.
 * - Verifica contrasenya amb password_verify().
 * - Bloqueja accés si el compte no està verificat.
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   // Validació de correu i lectura segura de la contrasenya
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $pass = $_POST['password'] ?? '';

    if ($email && $pass) {
       // Consulta a la base de dades si el mail introduït és d'un usuari
        $stmt = $pdo->prepare("SELECT id, password_hash, is_verified, role FROM fkq_users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Si l'usuari existeix, verifica la contrasenya
        if ($user && password_verify($pass, $user['password_hash'])) {

            // Comprova si el compte ha estat verificat
            if ((int)$user['is_verified'] !== 1) {
                $error = "El compte encara no ha estat verificat. Revisa el teu correu electrònic i fes clic a l'enllaç de verificació.";
            } else {
                // Si el login és correcte, crea una sessió
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = $user['role'];

                // Redirecció al panell intern (dashboard)
                header('Location: pages/dashboard.php');
                exit;
            }
        } else {
          // Missatge d'error genèric (no revelem si el mail existeix)
            $error = "Dades d'accés incorrectes.";
        }
    }  else {
        // Feedback bàsic quan falten dades o el mail no és vàlid
        $error = "Cal informar un correu electrònic vàlid i una contrasenya.";
    }
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inici de sessió - FakeQuest</title>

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

  <section class="card auth-card" aria-label="Formulari d'inici de sessió">
    <div class="auth-card__header">
      <h1 class="auth-card__title">Inicia sessió</h1>
      <p class="auth-card__desc">Accedeix a les eines de creació i gestiona els teus continguts.</p>
    </div>

    <?php if ($info): ?>
      <p class="alert alert--success" role="status">
        <?= htmlspecialchars($info) ?>
      </p>
    <?php endif; ?>

    <?php if ($error): ?>
      <p class="alert alert--error" role="alert">
        <?= htmlspecialchars($error) ?>
      </p>
    <?php endif; ?>

    <!-- Formulari d’inici de sessió -->
    <!-- Nota: novalidate desactiva la validació nativa; s’utilitza validació al servidor. -->
    <form class="form auth-form" method="post" action="index.php" novalidate>
      <div class="form__field field-floating">
        <input class="input field-floating__input" id="email" name="email" type="email" placeholder=" " required autocomplete="email">
        <label class="field-floating__label" for="email">
          <i class="fa-solid fa-envelope"></i>
          Correu electrònic
        </label>
      </div>


      <div class="form__field field-floating field-password">
          <input class="input field-floating__input" id="password" name="password" type="password" placeholder=" " required autocomplete="current-password">
          <label class="field-floating__label" for="password">
            <i class="fa-solid fa-lock"></i>
            Contrasenya
          </label>
          <!-- Botó per mostrar/amagar la contrasenya (gestionat per password-toggle.js) -->
          <button type="button" class="password-toggle" aria-label="Mostrar o amagar contrasenya">
            <i class="fa-solid fa-eye"></i>
          </button>
      </div>

      <button class="btn btn--primary btn--block" type="submit">Accedir</button>

      <div class="auth-links">
        <a class="link link--muted" href="lost-password.php">Has oblidat la contrasenya?</a>
      </div>
    </form>
  </section>

  <p class="auth__footer">
    No estàs registrat? <a class="link link--primary" href="register.php">Crear un compte</a>
  </p>
</main>


<!-- JAVASCRIPT -->
<!-- Script específic per al toggle de la contrasenya en aquesta pantalla -->
<script src="assets/js/password-toggle.js"></script>

</body>
</html>