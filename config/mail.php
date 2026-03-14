<?php
/**
 * Configuració general del correu electrònic de l'aplicació.
 *
 * Aquest fitxer defineix els paràmetres utilitzats per a l'enviament de correus automàtics
 * com son la verificació de compte i el restabliment de contrasenya.
 */

return [
  // Adreça i nom del remitent principal de l'aplicació
  'from_email' => 'no-reply@fakequest.com',
  'from_name'  => 'FakeQuest',

  // Adreça utilitzada com a resposta per part de l'usuari
  'reply_to'   => 'suport@fakequest.com',

  
  // ----------------------------
  // CONFIGURACIÓ SMTP
  // ----------------------------
  'host'       => 'smtp.hostinger.com',
  'username'   => 'no-reply@fakequest.com',
  'password'   => 'password_mail', // Modificar per valor real
  'port'       => 465,
  'encryption' => 'ssl',
];
