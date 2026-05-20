<?php
// Inclusion obligatoire de la configuration de la base de données
require_once __DIR__ . '/../config/db.php';

/**
 * Crée un événement de manière sécurisée en base de données.
 *
 * @param PDO $pdo L'instance de connexion PDO
 * @param array $data Les données issues du formulaire
 * @return bool True si l'insertion a réussi, False sinon
 */
function createEvent($pdo, $data) {
    try {
        // CORRECTION 1 : Utilisation d'une requête préparée avec des marqueurs nominatifs (:title, :date...)
        // Cela sépare strictement le code SQL des données utilisateur et neutralise à 100% les injections SQL.
        // CORRECTION 2 : Correction des erreurs de syntaxe de la chaîne (virgules manquantes, parenthèses mal fermées).
        $sql = "INSERT INTO events (title, date, capacity, category_id) 
                VALUES (:title, :date, :capacity, :category_id)";
        
        $stmt = $pdo->prepare($sql);
        
        // CORRECTION 3 : Sécurisation et typage strict des données avec bindValue()
        // On s'assure que la capacité et la catégorie sont bien traitées comme des entiers (PARAM_INT).
        $stmt->bindValue(':title', $data['title'], PDO::PARAM_STR);
        $stmt->bindValue(':date', $data['date'], PDO::PARAM_STR);
        $stmt->bindValue(':capacity', (int)$data['capacity'], PDO::PARAM_INT);
        $stmt->bindValue(':category_id', (int)$data['category_id'], PDO::PARAM_INT);
        
        // CORRECTION 4 : On exécute la requête et on capture le booléen de statut réel renvoyé par PDO.
        // Au lieu de faire un "return true" arbitraire, la fonction renvoie le vrai état de succès.
        return $stmt->execute();
        
    } catch (PDOException $e) {
        // CORRECTION 5 : Gestion propre des erreurs en mode production (on log l'erreur sans casser l'UX)
        error_log("Erreur lors de la création de l'événement : " . $e->getMessage());
        return false;
    }
}

// --- LOGIQUE DE TRAITEMENT DU FORMULAIRE (Si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification basique des champs requis
    if (!empty($_POST['title']) && !empty($_POST['date']) && !empty($_POST['capacity']) && !empty($_POST['category_id'])) {
        
        $result = createEvent($pdo, $_POST);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Événement créé avec succès !']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur technique lors de l\'enregistrement.']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Veuillez remplir tous les champs obligatoires.']);
    }
    exit;
}
?>