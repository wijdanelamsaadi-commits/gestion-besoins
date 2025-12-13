<?php
// Chemin: ajax/get_recent_messages.php
// API pour récupérer les messages récents

session_start();
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit();
}

require_once '../config/Database.php';
require_once '../models/Message.php';

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    $messageModel = new Message($db);
    
    // Récupérer les 5 derniers messages reçus
    $query = "SELECT m.*, 
              d.id as demande_id, d.titre as demande_titre,
              u.nom as expediteur_nom, u.prenom as expediteur_prenom
              FROM messages m
              INNER JOIN demandes d ON m.demande_id = d.id
              INNER JOIN users u ON m.expediteur_id = u.id
              WHERE m.destinataire_id = :user_id
              ORDER BY m.date_envoi DESC
              LIMIT 5";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Compter les messages non lus
    $unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);
    
    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'unread_count' => $unread_count
    ]);
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur',
        'details' => $e->getMessage()
    ]);
}
?>