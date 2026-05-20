<?php
// config/mailer.php

// ── TODO 2.0 — Renseigne ici tes paramètres SMTP (Mailtrap recommandé) ──
if (!defined('SMTP_HOST'))       define('SMTP_HOST',       'sandbox.smtp.mailtrap.io'); 
if (!defined('SMTP_PORT'))       define('SMTP_PORT',       2525);                        
if (!defined('SMTP_USER'))       define('SMTP_USER',       'TON_USER_MAILTRAP');        
if (!defined('SMTP_PASS'))       define('SMTP_PASS',       'TON_PASS_MAILTRAP');        
if (!defined('SMTP_FROM_NAME'))  define('SMTP_FROM_NAME',  'EventHub Pro — ENSA Marrakech');
if (!defined('SMTP_ENCRYPTION')) define('SMTP_ENCRYPTION', 'tls');                      

// Chargement de PHPMailer (Adapté selon la structure classique ou Composer)
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} else {
    require_once __DIR__ . '/../lib/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/../lib/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/../lib/PHPMailer/src/SMTP.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Crée et configure une instance PHPMailer
 */
function createMailer()
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = SMTP_ENCRYPTION;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
    $mail->isHTML(true);

    return $mail;
}

/**
 * Enregistre une erreur d'email en base de données.
 */
function logMailError($pdo, $type, $to, $error)
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO mail_logs (type, recipient, error_message, logged_at) 
             VALUES (:type, :recipient, :error, NOW())'
        );
        $stmt->execute([
            ':type'      => $type,
            ':recipient' => $to,
            ':error'     => $error
        ]);
    } catch (PDOException $e) {
        // En cas d'échec ultime, on écrit dans le fichier d'erreur d'EasyPHP
        error_log("Impossible de logger l'erreur mail : " . $e->getMessage());
    }
}
?>