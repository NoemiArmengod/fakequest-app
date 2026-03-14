<?php
/**
 * Configuració de la integració amb WordPress.
 *
 * Aquest fitxer defineix els paràmetres necessaris perquè l'aplicació FakeQuest
 * pugui comunicar-se amb la instal·lació de WordPress associada al projecte.
 */

// Activa el tipat estricte per evitar conversions implícites de tipus.
declare(strict_types=1);

// URL base del lloc WordPress receptor.
// S'utilitza com a punt de destinació per a l'enviament de dades des de l'aplicació.
const WP_BASE = 'https://fakequest.com';


// Endpoint del plugin de WordPress encarregat de rebre les històries.
// Correspon a una ruta registrada mitjançant la REST API de WordPress.
const WP_PUBLISH_ENDPOINT = '/wp-json/fakequest/v1/histories';

// Clau secreta compartida entre l'aplicació FakeQuest i WordPress.
// S'utilitza com a mecanisme bàsic de validació de les peticions.
// Ha de tenir el mateix valor que la constant FAKEQUEST_API_SECRET
// definida al fitxer wp-config.php del WordPress receptor.
const FQ_SHARED_SECRET = 'shared_secret_wordpress'; // Modificar per valor real
