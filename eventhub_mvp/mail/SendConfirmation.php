<?php
// mail/SendConfirmation.php

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../config/db.php';

class SendConfirmation
{
    /**
     * Envoie l'email de confirmation d'inscription.
     */
    public static function send($pdo, $event, $name, $email, $token)
    {
        // 1. Chargement du template HTML
        $templatePath = __DIR__ . '/templates/confirmation.html';
        if (file_exists($templatePath)) {
            $html = file_get_contents($templatePath);
        } else {
            // Fallback si le fichier template est introuvable
            $html = "<h1>Confirmation d'inscription</h1><p>Bonjour {{PARTICIPANT_NAME}}, vous êtes inscrit à {{EVENT_TITLE}}.</p>";
        }

        // 2. Formatage de la date de l'événement
        $timestamp = strtotime($event['event_date']);
        $dateFormatee = date('d/m/Y', $timestamp) . ' à ' . date('H\hi', $timestamp);

        // 3. Construction des liens dynamiques
        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/eventhub_mvp';
        $ticketLink = $baseUrl . '/pdf/ticket.php?token=' . urlencode($token);
        $unsubscribeLink = $baseUrl . '/events/unsubscribe.php?token=' . urlencode($token);

        // 4. Remplacement des placeholders dans le template
        $html = str_replace('{{PARTICIPANT_NAME}}',  htmlspecialchars($name), $html);
        $html = str_replace('{{EVENT_TITLE}}',       htmlspecialchars($event['title']), $html);
        $html = str_replace('{{EVENT_DATE}}',        $dateFormatee, $html);
        $html = str_replace('{{EVENT_LOCATION}}',    htmlspecialchars($event['location']), $html);
        $html = str_replace('{{TICKET_LINK}}',       $ticketLink, $html);
        $html = str_replace('{{UNSUBSCRIBE_LINK}}',  $unsubscribeLink, $html);
        $html = str_replace('{{YEAR}}',              date('Y'), $html);

        // 5. Envoi avec PHPMailer
        try {
            $mail = createMailer();
            $mail->addAddress($email, $name);
            $mail->Subject = 'Votre inscription — ' . $event['title'];
            $mail->Body    = $html;
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>'], "\n", $html));
            
            $mail->send();
            return true;

        } catch (Exception $e) {
            // En cas d'échec, on log l'erreur en BDD pour la Partie 4
            logMailError($pdo, 'confirmation', $email, $e->getMessage());
            return false;
        }
    }
}
?>