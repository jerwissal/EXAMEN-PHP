<?php
// api/events.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/db.php';

// Lecture des paramètres
$page    = isset($_GET['page'])    ? (int)$_GET['page']    : 1;
$perPage = isset($_GET['per_page'])? (int)$_GET['per_page']: 6;
if ($page < 1) $page = 1;
if ($perPage < 1) $perPage = 6;

$offset = ($page - 1) * $perPage;

try {
    // 1. Requête principale avec calcul des places restantes
    $sql = "SELECT e.*, COUNT(r.id) as registered_count, (e.capacity - COUNT(r.id)) as available_places 
            FROM events e 
            LEFT JOIN registrations r ON e.id = r.event_id 
            GROUP BY e.id 
            ORDER BY e.event_date ASC 
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Requête de décompte total (pour que le JS sache combien il y a de pages au total)
    $totalStmt = $pdo->query("SELECT COUNT(*) FROM events");
    $totalEvents = (int)$totalStmt->fetchColumn();
    $totalPages  = ceil($totalEvents / $perPage);

    echo json_encode([
        'success'      => true,
        'events'       => $events,
        'pagination'   => [
            'current_page' => $page,
            'per_page'     => $perPage,
            'total_events' => $totalEvents,
            'total_pages'  => $totalPages
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>