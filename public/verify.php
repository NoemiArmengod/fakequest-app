<?php
/**
 * Verificació de compte d’usuari.
 *
 * Responsabilitat:
 * - Validar el token de verificació rebut per correu electrònic.
 * - Activar el compte (is_verified = 1).
 * - Eliminar el token per evitar reutilitzacions.
 * - Iniciar sessió automàticament després de la verificació.
 * - Redirigir l’usuari al panell (dashboard).
 *
 * Flux:
 * 1. Rep el token de verificació per GET.
 * 2. Busca l’usuari associat al token.
 * 3. Marca el compte com a verificat i invalida el token.
 * 4. Crea sessió automàtica.
 * 5. Redirigeix al dashboard.
 */

session_start();
require_once __DIR__ . '/../config/db.php'; // Connexió a la base de dades de l'aplicació

/**
 * Obtenció del token de verificació des de la URL.
 */
$token = $_GET['token'] ?? null;

// Si no existeix, es redirigeix a la pantalla de login amb missatge d’error.
if (!$token) {
    header("Location: index.php?msg=verify_missing");
    exit;
}

/**
 * Cerca de l’usuari associat al token.
 */
$stmt = $pdo->prepare("
    SELECT id, email, role
    FROM fkq_users
    WHERE verify_token = ?
    LIMIT 1
");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

/**
 * Activació del compte.
 * Si troba un usuari amb el mateix token:
 * - Es marca l’usuari com a verificat.
 * - S’elimina el token per impedir reutilitzacions.
*/
if ($user) {
    $stmt = $pdo->prepare("
        UPDATE fkq_users
        SET is_verified = 1,
            verify_token = NULL
        WHERE id = ?
    ");
    $stmt->execute([$user['id']]);

     /**
     * Creació de la sessió automàtica. L'usuari accedeix directament al dashboard
     */
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    header("Location: pages/dashboard.php?msg=verified");
    exit;

} else {
     /**
     * Si el token és invàlid, inexistent o ja utilitzat. 
     * Redirigeix a la pantalla d’inici de sessió amb un missatge d'error.
     */
    header("Location: index.php?msg=verify_invalid");
    exit;
}