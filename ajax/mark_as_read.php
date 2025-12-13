<?php
session_start();
header('Content-Type: application/json');

require_once '../config/Database.php';
require_once '../models/Message.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit();
}

// Vérifier la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

try {
    // ✅ CORRECTION: Utiliser getInstance()
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $messageModel = new Message($db);
    
    // Récupérer les données
    $demande_id = isset($_POST['demande_id']) ? intval($_POST['demande_id']) : 0;
    $message_id = isset($_POST['message_id']) ? intval($_POST['message_id']) : null;
    
    // Validation
    if ($demande_id === 0) {
        echo json_encode(['success' => false, 'message' => 'ID demande invalide']);
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    
    // Si message_id est fourni, marquer un seul message
    if ($message_id !== null) {
        // Vérifier que le message appartient à l'utilisateur (destinataire)
        $stmt = $db->prepare("SELECT destinataire_id FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $msg = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$msg) {
            echo json_encode(['success' => false, 'message' => 'Message introuvable']);
            exit();
        }
        
        if ($msg['destinataire_id'] != $user_id) {
            echo json_encode(['success' => false, 'message' => 'Permission refusée']);
            exit();
        }
        
        if ($messageModel->markAsRead($message_id)) {
            echo json_encode(['success' => true, 'message' => 'Message marqué comme lu']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
        }
    } else {
        // Marquer tous les messages de la demande comme lus
        if ($messageModel->markAllAsReadForUser($demande_id, $user_id)) {
            echo json_encode(['success' => true, 'message' => 'Messages marqués comme lus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
        }
    }
    
} catch (Exception $e) {
    error_log("Erreur mark_as_read.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>