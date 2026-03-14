<?php
/**
 * Enviament de correus general de l'aplicació.
 *
 * Aquest fitxer encapsula la configuració SMTP i l'enviament de correus automàtics
 * del sistema com son la verificació de compte i el restabliment de contrasenya).
 *
 * La configuració s'obté de /config/mail.php.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Carrega PHPMailer manualment
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

/**
 * Envia un correu electrònic utilitzant SMTP (PHPMailer).
 *
 * @param string $toEmail   Adreça del destinatari
 * @param string $toName    Nom del destinatari (opcional)
 * @param string $subject   Assumpte del correu
 * @param string $htmlBody  Cos del correu en HTML
 * @param string $textBody  Cos del correu en text pla (opcional)
 *
 * @return bool True si s'envia correctament; false en cas d'error.
 */
function send_email(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $textBody = ''
): bool {

    // Carrega la configuració SMTP i paràmetres del remitent
    $cfg = require __DIR__ . '/../config/mail.php';

    $mail = new PHPMailer(true);

    try {
        // ----------------------------
        // CONFIGURACIÓ SMTP
        // ----------------------------
        $mail->isSMTP();
        $mail->Host       = $cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['username'];
        $mail->Password   = $cfg['password'];
        $mail->SMTPSecure = $cfg['encryption'];
        $mail->Port       = $cfg['port'];

        // Codificació
        $mail->CharSet = 'UTF-8';

        // ----------------------------
        // REMITENT I REPLY-TO
        // ----------------------------
        $mail->setFrom($cfg['from_email'], $cfg['from_name']);

        // Permet que l'usuari respongui directament a una adreça de suport
        if (!empty($cfg['reply_to'])) {
            $mail->addReplyTo($cfg['reply_to'], $cfg['from_name']);
        }

        // ----------------------------
        // DESTINATARI
        // ----------------------------
        $mail->addAddress($toEmail, $toName ?: $toEmail);

        // ----------------------------
        // CONTINGUT
        // ----------------------------
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody ?: strip_tags($htmlBody);

        return $mail->send();

    } catch (Exception $e) {
        // Registre d'errors
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}
