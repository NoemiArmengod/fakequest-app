<?php
/**
 * Configuració bàsica de l'aplicació.
 *
 * Aquest fitxer centralitza valors globals utilitzats per construir rutes i URLs
 * tant en entorn local com en producció.
 */

// Activa el tipat estricte per evitar conversions implícites de tipus.
declare(strict_types=1);

// URL base per a l'entorn de desenvolupament (local).
// S'utilitza per generar enllaços i rutes absolutes quan l'aplicació s'executa en local.
const APP_BASE_LOCAL = 'http://localhost/fakequest2/public/';

// URL base per a l'entorn de producció (servidor públic).
// S'utilitza per generar enllaços i rutes absolutes quan l'aplicació està desplegada.
const APP_BASE_PUBLIC = 'https://app.fakequest.com';

// Endpoint de sincronització externa
const PUBLISH_ENDPOINT = 'https://app.fakequest.com/api/publish.php';
const PUBLISH_TIMEOUT  = 8;