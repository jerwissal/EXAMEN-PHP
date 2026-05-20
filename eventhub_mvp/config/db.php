<?php
// config/db.php

// 1. Définition des paramètres de connexion à la base de données
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'eventhub_db');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// 2. Initialisation de la variable de connexion globale
$pdo = null;

try {
    // Création de l'instance PDO sans aucun typage strict qui pourrait bloquer l'ancien PHP
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false
        )
    );
} catch (PDOException $e) {
    // Si la connexion échoue, on affiche l'erreur proprement pour débugger
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>