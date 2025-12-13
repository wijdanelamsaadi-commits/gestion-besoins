<?php
session_start();
header('Content-Type: application/json');

require_once '../config/Database.php';
require_once '../models/Message.php';
require_once '../models/Demande.php';

// Vérifier authentification
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit();
}

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("Connexion base de données échouée");
    }
    
    $messageModel = new Message($db);
    $demandeModel = new Demande($db);
    
    $demande_id = isset($_GET['demande_id']) ? intval($_GET['demande_id']) : 0;
    
    if ($demande_id === 0) {
        echo json_encode(['success' => false, 'message' => 'ID demande invalide']);
        exit();
    }
    
    // Vérifier la demande existe
    $demandeModel->id = $demande_id;
    $demande = $demandeModel->readOne();
    
    if (!$demande) {
        echo json_encode(['success' => false, 'message' => 'Demande introuvable']);
        exit();
    }
    
    // Vérifier permissions (Admin, Demandeur, Validateur)
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];
    $canView = false;
    
    if ($user_role === 'admin') {
        $canView = true;
    } elseif ($demande['demandeur_id'] == $user_id) {
        $canView = true;
    } elseif ($user_role === 'validateur') {
        $stmt = $db->prepare("SELECT chef_id FROM users WHERE id = ?");
        $stmt->execute([$demande['demandeur_id']]);
        $demandeur_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($demandeur_data && $demandeur_data['chef_id'] == $user_id) {
            $canView = true;
        }
    }
    
    if (!$canView) {
        echo json_encode(['success' => false, 'message' => 'Permission refusée']);
        exit();
    }
    
    // Récupérer les messages avec informations expéditeur/destinataire
    $query = "SELECT m.*, 
              e.nom as expediteur_nom, e.prenom as expediteur_prenom,
              d.nom as destinataire_nom, d.prenom as destinataire_prenom
              FROM messages m
              LEFT JOIN users e ON m.expediteur_id = e.id
              LEFT JOIN users d ON m.destinataire_id = d.id
              WHERE m.demande_id = ?
              ORDER BY m.date_envoi ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$demande_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Marquer comme lus les messages destinés à l'utilisateur courant
    $queryUpdate = "UPDATE messages 
                    SET lu = 1 
                    WHERE demande_id = ? 
                    AND destinataire_id = ? 
                    AND lu = 0";
    $stmtUpdate = $db->prepare($queryUpdate);
    $stmtUpdate->execute([$demande_id, $user_id]);
    
    // Formater la réponse
    $formatted = [];
    foreach ($messages as $msg) {
        $formatted[] = [
            'id' => (int)$msg['id'],
            'demande_id' => (int)$msg['demande_id'],
            'expediteur_id' => (int)$msg['expediteur_id'],
            'expediteur_nom' => $msg['expediteur_nom'] ?? '',
            'expediteur_prenom' => $msg['expediteur_prenom'] ?? '',
            'destinataire_id' => (int)$msg['destinataire_id'],
            'destinataire_nom' => $msg['destinataire_nom'] ?? '',
            'destinataire_prenom' => $msg['destinataire_prenom'] ?? '',
            'message' => $msg['message'] ?? '',
            'piece_jointe' => $msg['piece_jointe'] ?? null,
            'audio_fichier' => $msg['audio_fichier'] ?? null,
            'duree_audio' => isset($msg['duree_audio']) ? (int)$msg['duree_audio'] : null,
            'lu' => (bool)$msg['lu'],
            'date_envoi' => $msg['date_envoi']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $formatted,
        'total' => count($formatted)
    ]);
    
} catch (Exception $e) {
    error_log("Erreur get_messages.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
?>