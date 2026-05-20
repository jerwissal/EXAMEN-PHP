<?php
// events/register.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../mail/SendConfirmation.php';

// Récupération des données POST JSON
$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!$data || empty($data['event_id']) || empty($data['name']) || empty($data['email'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données incomplètes.']);
    exit;
}

$eventId = (int)$data['event_id'];
$name    = trim($data['name']);
$email   = trim($data['email']);

try {
    // 1. Vérification de l'existence de l'événement et calcul de sa capacité actuelle
    $stmt = $pdo->prepare('
        SELECT e.*, COUNT(r.id) as registered_count 
        FROM events e 
        LEFT JOIN registrations r ON e.id = r.event_id 
        WHERE e.id = :id 
        GROUP BY e.id
    ');
    $stmt->execute([':id' => $eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Événement introuvable.']);
        exit;
    }

    if ($event['registered_count'] >= $event['capacity']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Désolé, cet événement est complet.']);
        exit;
    }

    // 2. Vérification si l'utilisateur n'est pas déjà inscrit à cet événement
    $checkReg = $pdo->prepare('SELECT id FROM registrations WHERE event_id = :event_id AND email = :email');
    $checkReg->execute([':event_id' => $eventId, ':email' => $email]);
    if ($checkReg->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Vous êtes déjà inscrit à cet événement.']);
        exit;
    }

    // 3. Génération d'un token cryptographique unique pour la désinscription
    $token = hash('sha256', $eventId . '-' . $email . '-' . uniqid(mt_rand(), true));

    // 4. Insertion de l'inscription en Base de données
    $insert = $pdo->prepare('
        INSERT INTO registrations (event_id, name, email, token, registration_date) 
        VALUES (:event_id, :name, :email, :token, NOW())
    ');
    $insert->execute([
        ':event_id' => $eventId,
        ':name'     => $name,
        ':email'    => $email,
        ':token'    => $token
    ]);
    
    $registrationId = $pdo->lastInsertId();

    // 5. Envoi de l'email de confirmation au participant
    $confirmSent = SendConfirmation::send($pdo, $event, $name, $email, $token);

    // 6. Gestion et détection du seuil des 80% (Alerte Organisateur)
    $newCount  = $event['registered_count'] + 1;
    $pct       = round(($newCount / $event['capacity']) * 100);
    $isFull    = ($newCount >= $event['capacity']);
    $alertSent = false;

    // Détection du seuil 80% avec verrou de sécurité en BDD pour éviter les doublons d'alertes
    if ($pct >= 80 && (int)$event['alert_sent'] === 0) {
        require_once __DIR__ . '/../mail/AlertMailer.php';
        
        // Envoi du mail d'alerte
        if (AlertMailer::sendCapacityAlert($pdo, $event)) {
            // On verrouille en BDD pour ne plus jamais renvoyer d'alerte pour cet événement
            $upd = $pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id');
            $upd->execute([':id' => $eventId]);
            $alertSent = true;
        }
    }

    // 7. Envoi de la réponse JSON au JavaScript frontal
    echo json_encode([
        'success'         => true,
        'registration_id' => $registrationId,
        'token'           => $token,
        'capacity_pct'    => $pct,
        'is_full'         => $isFull,
        'alert_sent'      => $alertSent,
        'message'         => 'Inscription réussie ! Un e-mail de confirmation vous a été envoyé.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur technique de base de données : ' . $e->getMessage()]);
}
?>