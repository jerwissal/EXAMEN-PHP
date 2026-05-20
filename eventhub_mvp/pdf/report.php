<?php
// pdf/report.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/mpdf/src/Mpdf.php';
function generateReportPDF($pdo, $eventId, $output = 'D', $filePath = '')
{
    // 1. Récupération des statistiques globales
    $stmt = $pdo->prepare('
        SELECT e.*, COUNT(r.id) AS registered_count 
        FROM events e 
        LEFT JOIN registrations r ON e.id = r.event_id 
        WHERE e.id = :id 
        GROUP BY e.id
    ');
    $stmt->execute([':id' => $eventId]);
    $event = $stmt->fetch();

    if (!$event) { die('Événement introuvable.'); }

    // 2. Récupération de la liste des inscrits
    $stmt = $pdo->prepare('SELECT name, email, registration_date FROM registrations WHERE event_id = :id ORDER BY name ASC');
    $stmt->execute([':id' => $eventId]);
    $registrations = $stmt->fetchAll();

    $pct = round(($event['registered_count'] / $event['capacity']) * 100);

    // 3. Construction du document en HTML
    $html = '
    <style>
        body { font-family: sans-serif; color: #1e293b; }
        .header { background: #0f1f3d; color: white; padding: 20px; margin-bottom: 20px; }
        .kpi-box { background: #f1f5f9; padding: 15px; width: 30%; float: left; margin-right: 3%; text-align: center; border-radius: 5px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 30px; }
        .table th { background: #0f1f3d; color: white; padding: 10px; text-align: left; }
        .table td { padding: 10px; border: 1px solid #cbd5e1; }
    </style>

    <div class="header">
        <h1>RAPPORT DE GESTION</h1>
        <p>Événement : ' . htmlspecialchars($event['title']) . '</p>
    </div>

    <div>
        <div class="kpi-box">
            <h3>Remplissage</h3>
            <h2 style="color:#2563eb;">' . $pct . '%</h2>
        </div>
        <div class="kpi-box">
            <h3>Inscrits</h3>
            <h2 style="color:#16a34a;">' . $event['registered_count'] . ' / ' . $event['capacity'] . '</h2>
        </div>
        <div class="kpi-box" style="margin-right:0;">
            <h3>Disponibles</h3>
            <h2 style="color:#ea580c;">' . ($event['capacity'] - $event['registered_count']) . '</h2>
        </div>
    </div>
    <div style="clear:both;"></div>

    <h2>Liste des participants inscrits</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Nom Complet</th>
                <th>Adresse Email</th>
            </tr>
        </thead>
        <tbody>';
        
    if (empty($registrations)) {
        $html .= '<tr><td colspan="2" style="text-align:center; color:#94a3b8;">Aucun inscrit pour le moment.</td></tr>';
    } else {
        foreach ($registrations as $reg) {
            $html .= '<tr>
                        <td>' . htmlspecialchars($reg['name']) . '</td>
                        <td>' . htmlspecialchars($reg['email']) . '</td>
                      </tr>';
        }
    }

    $html .= '</tbody></table>';

    // 4. Initialisation de mPDF et rendu
    $mpdf = new \Mpdf\Mpdf();
    $mpdf->WriteHTML($html);

    if ($output === 'F') {
        $mpdf->Output($filePath, \Mpdf\Output\Destination::FILE);
        return true;
    } else {
        $mpdf->Output('rapport_evenement_' . $eventId . '.pdf', \Mpdf\Output\Destination::DOWNLOAD);
        exit;
    }
}

// Appel direct URL
if (isset($_GET['event_id'])) {
    generateReportPDF($pdo, (int)$_GET['event_id'], 'D');
}