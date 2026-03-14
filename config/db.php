<?php
/**
 * Configuració de la connexió a la base de dades.
 */


// ----------------------------
// CONFIGURACIÓ ENTORN LOCAL
// ----------------------------
// $DB_HOST = 'localhost';
// $DB_NAME = 'database_name';
// $DB_USER = 'root';
// $DB_PASS = ''; // a XAMPP normalment és buit


// ----------------------------
// CONFIGURACIÓ ENTORN PRODUCCIÓ
// ----------------------------
$DB_HOST = 'localhost';
$DB_NAME = 'database_name';
$DB_USER = 'database_user';
$DB_PASS = 'database_password'; 


// ----------------------------
// CONNEXIÓ A LA BASE DE DADES
// ----------------------------
try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Error de connexió: ' . $e->getMessage());
}
