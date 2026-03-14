<?php
/**
 * Configuració del correu electrònic de suport.
 *
 * Aquest fitxer defineix els paràmetres necessaris per enviar correus
 * des del formulari de suport de l'aplicació.
 */

return [
  // Adreça del remitent utilitzada per a l'enviament
  'from_email' => 'no-reply@fakequest.com',
  
  // Adreça i nom del destinatari del correu de suport
  'to_email'   => 'suport@fakequest.com',
  'to_name'    => 'Suport FakeQuest',

  
  // ----------------------------
  // CONFIGURACIÓ SMTP
  // ----------------------------
  'host'       => 'smtp.hostinger.com',
  'username'   => 'suport@fakequest.com',
  'password'   => 'password_mail', // Modificar per valor real
  'port'       => 465,
  'encryption' => 'ssl',
];
