<?php
// api/stats.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/db.php';

try {
    // 1. Nombre total d'événements
    $stmt = $pdo->query('SELECT COUNT(*) FROM events');
    $totalEvents = (int)$stmt->fetchColumn();

    // 2. Nombre total d'inscriptions sur la plateforme
    $stmt = $pdo->query('SELECT COUNT(*) FROM registrations');
    $totalRegistrations = (int)$stmt->fetchColumn();

    // 3. Calcul du taux de remplissage global moyen
    // Formule : (Somme des inscrits par événement / Somme des capacités totales) * 100
    $stmt = $pdo->query('
        SELECT 
            IFNULL(SUM(capacity), 0) as total_capacity,
            (SELECT COUNT(*) FROM registrations) as total_regs
        FROM events
    ');
    $capacities = $stmt->fetch();
    
    $globalFillPct = 0;
    if ($capacities && $capacities['total_capacity'] > 0) {
        $globalFillPct = round(($capacities['total_regs'] / $capacities['total_capacity']) * 100, 1);
    }

    // 4. Top 3 des événements les plus populaires
    $stmt = $pdo->query('
        SELECT e.id, e.title, e.capacity, COUNT(r.id) as registered_count
        FROM events e
        LEFT JOIN registrations r ON e.id = r.event_id
        GROUP BY e.id
        ORDER BY registered_count DESC, e.title ASC
        LIMIT 3
    ');
    $topEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Envoi de la réponse JSON au Dashboard JavaScript
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_events'         => $totalEvents,
            'total_registrations'  => $totalRegistrations,
            'global_fill_percentage'=> $globalFillPct,
            'top_events'           => $topEvents
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du calcul des KPIs : ' . $e->getMessage()
    ]);
}
?>