<?php
session_start();
header('Content-Type: application/json');

require_once '../config/Database.php';
require_once '../models/Message.php';
require_once '../models/Demande.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $messageModel = new Message($db);
    $demandeModel = new Demande($db);
    
    $demande_id = isset($_POST['demande_id']) ? intval($_POST['demande_id']) : 0;
    $destinataire_id = isset($_POST['destinataire_id']) ? intval($_POST['destinataire_id']) : 0;
    $message_text = isset($_POST['message']) ? trim($_POST['message']) : '';
    $audio_blob = isset($_POST['audio_blob']) ? $_POST['audio_blob'] : '';
    
    if ($demande_id === 0 || $destinataire_id === 0) {
        echo json_encode(['success' => false, 'message' => 'Données invalides']);
        exit();
    }
    
    if (empty($message_text) && empty($audio_blob) && (!isset($_FILES['piece_jointe']) || $_FILES['piece_jointe']['error'] === UPLOAD_ERR_NO_FILE)) {
        echo json_encode(['success' => false, 'message' => 'Message, audio ou fichier requis']);
        exit();
    }
    
    // Vérifier la demande
    $demandeModel->id = $demande_id;
    $demande = $demandeModel->readOne();
    
    if (!$demande) {
        echo json_encode(['success' => false, 'message' => 'Demande introuvable']);
        exit();
    }
    
    // Vérifier permissions
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];
    
    $canSend = ($user_role === 'admin' || $demande['demandeur_id'] == $user_id || $user_role === 'validateur');
    
    if (!$canSend) {
        echo json_encode(['success' => false, 'message' => 'Permission refusée']);
        exit();
    }
    
    // Créer dossier uploads
    if (!file_exists('../uploads')) {
        mkdir('../uploads', 0777, true);
    }
    
    // Gestion fichier
    $piece_jointe = null;
    if (isset($_FILES['piece_jointe']) && $_FILES['piece_jointe']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['piece_jointe']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed) && $_FILES['piece_jointe']['size'] <= 5242880) {
            $filename = 'msg_file_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['piece_jointe']['tmp_name'], '../uploads/' . $filename)) {
                $piece_jointe = $filename;
            }
        }
    }
    
    // Gestion audio
    $audio_fichier = null;
    $duree_audio = null;
    if (!empty($audio_blob)) {
        $audio_data = explode(',', $audio_blob);
        if (count($audio_data) === 2) {
            $audio_decoded = base64_decode($audio_data[1]);
            if ($audio_decoded !== false && strlen($audio_decoded) <= 10485760) {
                $audio_filename = 'msg_audio_' . time() . '_' . uniqid() . '.webm';
                if (file_put_contents('../uploads/' . $audio_filename, $audio_decoded)) {
                    $audio_fichier = $audio_filename;
                    $duree_audio = round(filesize('../uploads/' . $audio_filename) / 16000);
                }
            }
        }
    }
    
    // Créer le message
    $messageModel->demande_id = $demande_id;
    $messageModel->expediteur_id = $user_id;
    $messageModel->destinataire_id = $destinataire_id;
    $messageModel->message = $message_text;
    $messageModel->piece_jointe = $piece_jointe;
    $messageModel->audio_fichier = $audio_fichier;
    $messageModel->duree_audio = $duree_audio;
    
    if ($messageModel->create()) {
        echo json_encode([
            'success' => true,
            'message' => 'Message envoyé avec succès',
            'data' => [
                'demande_id' => $demande_id,
                'piece_jointe' => $piece_jointe,
                'audio_fichier' => $audio_fichier
            ]
        ]);
    } else {
        if ($piece_jointe && file_exists('../uploads/' . $piece_jointe)) {
            unlink('../uploads/' . $piece_jointe);
        }
        if ($audio_fichier && file_exists('../uploads/' . $audio_fichier)) {
            unlink('../uploads/' . $audio_fichier);
        }
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'envoi']);
    }
    
} catch (Exception $e) {
    error_log("Erreur send_message.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>