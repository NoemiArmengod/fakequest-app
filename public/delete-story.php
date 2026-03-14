<?php
/**
 * Eliminació d’una història.
 *
 * Responsabilitat:
 * - Eliminar una història existent de la base de dades.
 * - Garantir que només l’usuari propietari pugui eliminar-la.
 * - Redirigir de nou al panell amb missatge informatiu.
 */

require_once __DIR__ . '/../config/db.php';  // Connexió a la base de dades de l'aplicació
require_once __DIR__ . '/../config/app.php'; // Configuració general de l'aplicació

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

// Identificadors d'usuari i d'història
$userId  = (int) $_SESSION['user_id'];
$storyId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

/**
 * Validació de l’ID de la història.
 * Si no és vàlid, es redirigeix al panell sense fer cap acció.
 */
if ($storyId <= 0) {
  header('Location: dashboard.php');
  exit;
}

/**
 * Eliminació condicionada:
 * - La història només s’elimina si pertany a l’usuari autenticat.
 */
$stmt = $pdo->prepare("
  DELETE FROM fkq_stories
  WHERE id = :id AND user_id = :uid
");
$stmt->execute([
  ':id'  => $storyId,
  ':uid' => $userId
]);

/**
 * Redirecció al panell amb paràmetre informatiu.
 * Aquest paràmetre permet mostrar un missatge a la pantalla.
 */
header('Location: ' . APP_BASE_PUBLIC . '/pages/dashboard.php?deleted=1');
exit;
