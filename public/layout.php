<?php
/**
 * Layout base de l’àrea privada.
 *
 * Dona l'estructura a totes les pàgines internes de l'aplicació, un cop l'usuari inicia la sessió
 *
 * Variables esperades (definides a cada pàgina abans d’incloure el layout):
 * - $pageTitle  (string)  Títol de la pàgina.
 * - $activeMenu (string)  Identificador del menú actiu (p. ex. 'stories', 'account', 'support'...).
 * - $extraCss   (array)   Llista opcional de rutes CSS addicionals.
 *
 */

// Inicia sessió només si encara no s’ha iniciat.
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

/**
 * Protecció d’accés:
 * Si no hi ha sessió d’usuari, es redirigeix a l’inici de sessió públic.
 */
if (!isset($_SESSION['user_id'])) {
  header('Location: /index.php');
  exit;
}

// Variables de pàgina (valors per defecte si la pàgina no les defineix)
$pageTitle  = $pageTitle  ?? 'Panell';
$activeMenu = $activeMenu ?? '';
$userEmail  = $_SESSION['user_email'] ?? '';
?>

<!DOCTYPE html>
<html lang="ca">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?> - FakeQuest</title>

  <!-- Favicons -->
  <link rel="icon" href="../assets/images/favicon/favicon.ico" type="image/x-icon">
  <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon/favicon-16x16.png">
  <link rel="icon" type="image/png" sizes="512x512" href="../assets/images/favicon/favicon-512x512.png">
  <link rel="apple-touch-icon" href="../assets/images/favicon/apple-touch-icon.png">

  <!-- ESTILS -->
  <!-- Llibraria Fontawesome per icones -->
  <link rel="stylesheet" href="../assets/css/vendor/fontawesome.css">

  <!-- Fulles d'estil de l'aplicació -->
  <link rel="stylesheet" href="../assets/css/main.css">
  <link rel="stylesheet" href="../assets/css/layout.css">

  <!-- CSS addicional específic per pàgina (opcional) -->
  <?php if (!empty($extraCss) && is_array($extraCss)): ?>
    <?php foreach ($extraCss as $cssPath): ?>
      <link rel="stylesheet" href="<?= htmlspecialchars($cssPath) ?>">
    <?php endforeach; ?>
  <?php endif; ?>

</head>

<!-- Header per a dispositius mòbils -->
<header class="layout-topbar">
  <div class="layout-brand"> 
    <img src="../assets/images/FakeQuest_logo_horitzontal.png" alt="Logo FakeQuest per mòbil" class="layout-brand__logo">
  </div>
  <button class="layout-burger" type="button" aria-label="Obrir menú" aria-controls="layoutSidebar" aria-expanded="false" >
    <i class="fa-solid fa-bars" aria-hidden="true"></i>
  </button>
</header>

<body class="layout">
  <!-- Overlay per a mòbil (es mostra quan el menú lateral està obert) -->
  <div class="layout-overlay" data-overlay hidden></div>

  <div class="layout-shell">
    <!-- Barra lateral de navegació -->
    <aside class="layout-sidebar" id="layoutSidebar">
      <div class="layout-sidebar__brand" aria-label="FakeQuest">
        <img src="../assets/images/FakeQuest_logo_horitzontal_blanc.png" alt="Logo FakeQuest sidebar" class="layout-sidebar__logo">
      </div>

      <nav class="layout-nav" aria-label="Menú principal">
        <a class="layout-nav__item <?= $activeMenu === 'stories' ? 'is-active' : '' ?>" href="dashboard.php">
          <i class="fa-solid fa-bookmark"></i>
          <span>Les meves històries</span>
        </a>

        <a class="layout-nav__item <?= $activeMenu === 'account' ? 'is-active' : '' ?>" href="account.php">
          <i class="fa-solid fa-user"></i>
          <span>El meu compte</span>
        </a>

        <a class="layout-nav__item <?= $activeMenu === 'videotutorial' ? 'is-active' : '' ?>" href="videotutorial.php">
          <i class="fa-solid fa-circle-play"></i>
          <span>Videotutorial</span>
        </a>

        <a class="layout-nav__item <?= $activeMenu === 'support' ? 'is-active' : '' ?>" href="support.php">
          <i class="fa-solid fa-life-ring"></i>
          <span>Suport</span>
        </a>
      </nav>

      <div class="layout-sidebar__footer">
        <a class="layout-logout" href="../logout.php">
          <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
          <span>Tancar sessió</span>
        </a>
      </div>
    </aside>

     <!-- Contingut central: s'obre aquí i es tanca a layout-footer.php -->
    <main class="layout-main">
