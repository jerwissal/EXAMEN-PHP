<?php
// pdf/ticket.php
require_once __DIR__ . '/../config/db.php';

// Ajuste ce chemin pour pointer vers l'autoloader dans ton dossier mPDF extrait
require_once __DIR__ . '/../lib/mpdf/src/Mpdf.php';
function generateTicketPDF($pdo, $registrationId, $token, $output = 'D', $filePath = '')
{
    // 1. Récupération des données
    $stmt = $pdo->prepare('
        SELECT r.*, e.title, e.event_date, e.location, e.category 
        FROM registrations r 
        JOIN events e ON r.event_id = e.id 
        WHERE r.id = :rid AND r.token = :token
    ');
    $stmt->execute([':rid' => $registrationId, ':token' => $token]);
    $data = $stmt->fetch();

    if (!$data) {
        http_response_code(404);
        die('Inscription introuvable.');
    }

    // 2. Création du template HTML / CSS pour le Ticket
    $html = '
    <style>
        .ticket-box {
            border: 2px dashed #cbd5e1;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #ffffff;
            max-width: 600px;
            margin: auto;
        }
        .header {
            background: #0f1f3d;
            color: #ffffff;
            padding: 15px;
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 20px;
        }
        .title { font-size: 22px; font-weight: bold; color: #0f1f3d; margin-bottom: 10px; }
        .details { color: #64748b; font-size: 14px; margin-bottom: 20px; line-height: 1.6; }
        .participant { background: #f8fafc; padding: 10px; border-left: 4px solid #2563eb; font-weight: bold; }
        .qr-section { text-align: center; margin-top: 20px; }
    </style>

    <div class="ticket-box">
        <div class="header">EVENTHUR PRO — ACCÈS OFFICIEL</div>
        
        <div class="title">' . htmlspecialchars($data['title']) . '</div>
        
        <div class="details">
            <strong>Date :</strong> ' . date('d/m/Y à H\hi', strtotime($data['event_date'])) . '<br>
            <strong>Lieu :</strong> ' . htmlspecialchars($data['location']) . '<br>
            <strong>Catégorie :</strong> ' . strtoupper($data['category']) . '
        </div>

        <div class="participant">
            Auditeur : ' . htmlspecialchars($data['name']) . ' (' . htmlspecialchars($data['email']) . ')
        </div>

        <div class="qr-section">
            <barcode code="' . $token . '" type="QR" class="barcode" size="1.2" error="M" />
            <p style="color:#94a3b8; font-size:11px; margin-top:5px;">Scannez ce code à l\'entrée</p>
        </div>
    </div>
    ';

    // 3. Initialisation de mPDF et rendu
    $mpdf = new \Mpdf\Mpdf();
    $mpdf->WriteHTML($html);

    if ($output === 'F') {
        $mpdf->Output($filePath, \Mpdf\Output\Destination::FILE);
        return true;
    } else {
        $mpdf->Output('ticket_' . $registrationId . '.pdf', \Mpdf\Output\Destination::DOWNLOAD);
        exit;
    }
}

// Appel direct URL
if (isset($_GET['token']) && isset($_GET['id'])) {
    generateTicketPDF($pdo, (int)$_GET['id'], $_GET['token'], 'D');
}