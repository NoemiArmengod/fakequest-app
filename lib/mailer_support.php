<?php
/**
 * Enviament de correus de suport.
 *
 * Envia consultes generades a través del formulari de suport de l'aplicació.
 *
 * La configuració s'obté de /config/mail_support.php..
 */

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

// Carrega PHPMailer manualment
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Envia un correu de suport a l'adreça de suport definida a la configuració.
 *
 * @param array $payload ['name','email','message']
 * @return bool True si s'envia correctament; false en cas d'error.
 */
function fq_send_support_mail(array $payload): bool
{
  // Carrega la configuració SMTP i paràmetres del remitent específics de suport
  $cfg = require __DIR__ . '/../config/mail_support.php';

  // Normalitza els valors del formulari
  $name    = trim((string)($payload['name'] ?? ''));
  $email   = trim((string)($payload['email'] ?? ''));
  $message = trim((string)($payload['message'] ?? ''));

  // Assumpte del correu
  $subject = 'FakeQuest | Nova consulta de suport';

  // Cos del correu en text pla
  $body =
    "Nova consulta rebuda des del formulari de suport.\n\n" .
    "Nom: {$name}\n" .
    "Correu: {$email}\n\n" .
    "Missatge:\n{$message}\n";

    $mail = new PHPMailer(true);

  try {
      // ----------------------------
      // CONFIGURACIÓ SMTP
      // ----------------------------
      $mail->Host       = $cfg['host'];
      $mail->SMTPAuth   = true;
      $mail->Username   = $cfg['username'];
      $mail->Password   = $cfg['password'];
      $mail->SMTPSecure = $cfg['encryption']; 
      $mail->Port       = $cfg['port'];

      // Codificació
      $mail->CharSet = 'UTF-8';

     /**
     * En alguns proveïdors SMTP, el remitent (From) ha de coincidir amb el compte autenticat.
     * Per aquest motiu, s'utilitza el mateix username com a remitent tècnic.
     * La resposta de l'equip de suport es facilita mitjançant Reply-To.
     */
    $fromEmail = $mail->Username; 
    $mail->setFrom($fromEmail, 'Consulta de suport - ' . $name);

    // ----------------------------
    // DESTINATARI
    // ----------------------------
    $toEmail = (string)($cfg['to_email'] ?? 'suport@fakequest.com');
    $toName  = (string)($cfg['to_name'] ?? 'Suport FakeQuest');
    $mail->addAddress($toEmail, $toName);

    // Reply-To: adreça de l'usuari (per respondre directament)
    if ($email !== '') {
      $mail->addReplyTo($email, $name);
    }

    // ----------------------------
    // CONTINGUT
    // ----------------------------
    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->AltBody = $body;

    return $mail->send();

  } catch (Exception $e) {
      // Registre d'errors
      error_log('Mailer Error: ' . $mail->ErrorInfo);
      return false;
  }
}