<?php
// mail/AlertMailer.php

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../config/db.php';

class AlertMailer
{
    /**
     * Envoie l'email d'alerte de capacité à l'organisateur.
     */
    public static function sendCapacityAlert($pdo, $event)
    {
        $registered = $event['registered_count'] + 1; // On compte l'inscription en cours
        $capacity   = $event['capacity'];
        $pct        = round(($registered / $capacity) * 100);

        // 1. Chargement du template d'alerte
        $templatePath = __DIR__ . '/templates/alert.html';
        if (file_exists($templatePath)) {
            $html = file_get_contents($templatePath);
        } else {
            $html = "<h1>Alerte Capacité</h1><p>L'événement {{EVENT_TITLE}} a atteint {{FILL_PCT}}%.</p>";
        }

        // 2. Préparation des variables et liens
        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/eventhub_mvp';
        $dashboardLink = $baseUrl . '/index.html'; // Lien vers le dashboard d'accueil

        $html = str_replace('{{ORGANIZER_NAME}}',  'Organisateur', htmlspecialchars($html));
        $html = str_replace('{{EVENT_TITLE}}',     htmlspecialchars($event['title']), $html);
        $html = str_replace('{{FILL_PCT}}',        $pct, $html);
        $html = str_replace('{{REGISTERED}}',      $registered, $html);
        $html = str_replace('{{CAPACITY}}',        $capacity, $html);
        $html = str_replace('{{DASHBOARD_LINK}}',  $dashboardLink, $html);

        try {
            $mail = createMailer();
            $mail->addAddress($event['organizer_email']);
            $mail->Subject = '⚠️ Alerte capacité — ' . $event['title'];
            $mail->Body    = $html;
            $mail->AltBody = strip_tags($html);
            
            // --- SECTION PDF (Désactivée temporairement en attendant la Partie 3) ---
            // require_once __DIR__ . '/../pdf/report.php';
            // $tempPdf = sys_get_temp_dir() . '/report_event_' . $event['id'] . '.pdf';
            // generateReportPDF($pdo, $event['id'], 'F', $tempPdf);
            // $mail->addAttachment($tempPdf, 'rapport_' . $event['id'] . '.pdf');
            
            $mail->send();

            // Nettoyage du fichier temporaire si existant
            if (isset($tempPdf) && file_exists($tempPdf)) {
                @unlink($tempPdf);
            }

            return true;

        } catch (Exception $e) {
            logMailError($pdo, 'capacity_alert', $event['organizer_email'], $e->getMessage());
            return false;
        }
    }
}
?>