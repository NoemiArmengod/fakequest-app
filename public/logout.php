<?php
/**
 * Tancament de sessió (logout).
 *
 * Responsabilitat:
 * - Eliminar totes les dades de sessió de l’usuari autenticat.
 * - Destruir completament la sessió activa.
 * - Redirigir l’usuari a la pàgina d’inici de sessió.
 *
 */

session_start();

/**
 * Elimina totes les variables associades a la sessió actual.
 */
session_unset();

/**
 * Destrueix la sessió i invalida l’identificador de sessió al servidor.
 */
session_destroy();

/**
 * Redirecció a la pàgina d'inici de sessió.
 */
header('Location: index.php');
exit;