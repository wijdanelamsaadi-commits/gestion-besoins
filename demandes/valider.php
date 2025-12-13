<?php
// valider.php - Avec signature électronique
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'validateur') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';
require_once '../models/SignatureElectronique.php';
require_once '../models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();
$demande = new Demande($db);
$signatureModel = new SignatureElectronique($db);

// Compter les messages non lus
$messageModel = new Message($db);
$unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);

$id = $_GET['id'] ?? null;
$success = '';
$error = '';
$signature_info = null;

if(!$id) {
    header("Location: a_valider.php");
    exit();
}

// Récupérer les infos de la demande
$demande->id = $id;
$info = $demande->readOne();

if(!$info) {
    die("Demande introuvable");
}

// Vérifier que le validateur est bien le chef du demandeur
$query_check = "SELECT chef_id FROM users WHERE id = :demandeur_id";
$stmt_check = $db->prepare($query_check);
$stmt_check->bindParam(':demandeur_id', $info['demandeur_id']);
$stmt_check->execute();
$chef = $stmt_check->fetch();

if(!$chef || $chef['chef_id'] != $_SESSION['user_id']) {
    die("Vous n'êtes pas autorisé à valider cette demande");
}

// Traitement de la validation
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['valider'])) {
    $commentaire = trim($_POST['commentaire'] ?? '');
    
    try {
        $db->beginTransaction();
        
        if($demande->updateStatut('validee', $_SESSION['user_id'])) {
            
            $data_signature = [
                'demande_id' => $id,
                'user_id' => $_SESSION['user_id'],
                'type_action' => 'validation',
                'contenu' => json_encode([
                    'demande_id' => $id,
                    'titre' => $info['titre'],
                    'demandeur_id' => $info['demandeur_id'],
                    'validateur_id' => $_SESSION['user_id'],
                    'date_validation' => date('Y-m-d H:i:s'),
                    'commentaire' => $commentaire
                ])
            ];
            
            $resultat_signature = $signatureModel->genererSignature($data_signature);
            
            if($resultat_signature['success']) {
                $signature_info = $resultat_signature;
                
                $query_val = "INSERT INTO validations (demande_id, validateur_id, decision, commentaire) 
                              VALUES (:demande_id, :validateur_id, 'approuvee', :commentaire)";
                $stmt_val = $db->prepare($query_val);
                $stmt_val->execute([
                    ':demande_id' => $id,
                    ':validateur_id' => $_SESSION['user_id'],
                    ':commentaire' => $commentaire
                ]);
                
                $query_notif = "INSERT INTO notifications (user_id, demande_id, message, type) 
                                VALUES (:user_id, :demande_id, :message, 'validation')";
                $stmt_notif = $db->prepare($query_notif);
                $stmt_notif->execute([
                    ':user_id' => $info['demandeur_id'],
                    ':demande_id' => $id,
                    ':message' => "Votre demande #$id a été validée et signée électroniquement"
                ]);
                
                $db->commit();
                $success = "✅ Demande validée et signée électroniquement avec succès !";
            } else {
                $db->rollBack();
                $error = "Erreur lors de la génération de la signature : " . $resultat_signature['error'];
            }
        } else {
            $db->rollBack();
            $error = "Erreur lors de la validation";
        }
    } catch(Exception $e) {
        $db->rollBack();
        $error = "Erreur : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Valider la demande #<?= $id ?> - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('../assets/images/arriereplan.png') center center fixed;
            background-size: cover;
            opacity: 0.5;
            z-index: -1;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: transparent;
            color: #333;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        .container {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            padding-top: 100px;
        }

        /* ============================================
           BARRE SUPÉRIEURE FIXE
        ============================================ */

        .top-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 80px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #e0e0e0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .top-bar-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .menu-btn {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 24px;
            color: #8b6b61;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            position: relative;
            text-decoration: none;
        }

        .menu-btn:hover {
            background: white;
            transform: scale(1.05);
        }

        .menu-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            background: linear-gradient(135deg, #d9534f, #c9302c);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            border: 3px solid white;
            box-shadow: 0 2px 8px rgba(217, 83, 79, 0.5);
            animation: pulse-badge 2s infinite;
        }

        @keyframes pulse-badge {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.15); }
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
            border: 3px solid rgba(194, 140, 140, 0.2);
            box-shadow: 0 2px 8px rgba(139, 107, 97, 0.3);
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-size: 15px;
            font-weight: 600;
            color: #333;
        }

        .user-role {
            font-size: 12px;
            color: #8b6b61;
            background: rgba(139, 107, 97, 0.1);
            padding: 2px 10px;
            border-radius: 12px;
            display: inline-block;
            margin-top: 2px;
            border: 1px solid #c28c8c;
        }

        .top-bar-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .logo-container {
            display: flex;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo img {
            height: 50px;
            width: auto;
        }

        /* ============================================
           SIDEBAR & OVERLAY
        ============================================ */

        .sidebar {
            position: fixed;
            top: 0;
            left: -350px;
            width: 350px;
            height: 100vh;
            background: #ffffff;
            border-right: 1px solid #e0e0e0;
            padding: 90px 0 20px;
            transition: left 0.3s ease;
            z-index: 999;
            overflow-y: auto;
            box-shadow: 2px 0 12px rgba(0, 0, 0, 0.15);
        }

        .sidebar.active { left: 0; }
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-track { background: #f1f1f1; }
        .sidebar::-webkit-scrollbar-thumb { background: #c28c8c; border-radius: 3px; }

        .sidebar-section {
            padding: 0 20px;
            margin-bottom: 25px;
        }

        .sidebar-section-title {
            font-size: 12px;
            font-weight: bold;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            padding: 0 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .unread-badge-title {
            background: linear-gradient(135deg, #d9534f, #c9302c);
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }

        .message-preview {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .message-preview:hover {
            background: white;
            border-color: #c28c8c;
            transform: translateX(5px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .message-preview.unread {
            background: linear-gradient(135deg, #fff3f3, #ffe9e9);
            border-color: #d9534f;
            border-left: 4px solid #d9534f;
        }

        .message-preview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .message-sender {
            font-weight: 600;
            font-size: 13px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .message-sender i { color: #c28c8c; }
        .message-time { font-size: 11px; color: #999; }

        .message-content {
            font-size: 12px;
            color: #666;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            margin-bottom: 6px;
        }

        .message-demande {
            font-size: 11px;
            color: #8b6b61;
            background: rgba(194, 140, 140, 0.1);
            padding: 3px 8px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .messages-empty {
            text-align: center;
            padding: 30px 20px;
            color: #999;
        }

        .messages-empty i { font-size: 48px; margin-bottom: 15px; opacity: 0.3; }
        .messages-empty p { font-size: 13px; margin: 0; }

        .btn-view-all-messages {
            display: block;
            text-align: center;
            padding: 12px;
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            margin: 15px 0;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-view-all-messages:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(194, 140, 140, 0.3);
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            color: #666;
            text-decoration: none;
            border-radius: 10px;
            margin: 5px 20px;
            transition: all 0.3s ease;
        }

        .sidebar-link:hover, .sidebar-link.active {
            background: #f0e6e6;
            color: #8b6b61;
        }

        .sidebar-link i { font-size: 20px; width: 24px; text-align: center; }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 998;
            display: none;
        }

        .overlay.active { display: block; }

        /* ============================================
           PAGE CONTENT
        ============================================ */

        .page-header-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .page-subtitle {
            color: #666;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .validation-badge {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 3px 10px rgba(139, 107, 97, 0.3);
        }

        /* Boutons */
        .btn {
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(194, 140, 140, 0.3);
        }

        .btn-secondary {
            background: #ffffff;
            color: #8b6b61;
            border: 2px solid #c28c8c;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
        }

        /* Alerts */
        .alert {
            background: #ffffff;
            border: 1px solid;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: start;
            gap: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .alert-success {
            border-color: #8b6b61;
            background: linear-gradient(135deg, #f5f1ef, #faf8f7);
            color: #5d4a42;
        }

        .alert-danger {
            border-color: #d9534f;
            background: #fef0f0;
            color: #a94442;
        }

        .alert-info {
            border-color: #8b6b61;
            background: #f8f5f3;
            color: #5d4a42;
        }

        .alert i {
            font-size: 24px;
        }

        /* Cards */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px 25px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            border-bottom: 1px solid #e0e0e0;
        }

        .card-body {
            padding: 25px;
        }

        /* Info section */
        .info-section {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #666;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-value {
            color: #333;
            font-weight: 500;
            text-align: right;
        }

        /* Description box */
        .description-box {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            max-height: 200px;
            overflow-y: auto;
        }

        .description-box h3 {
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #666;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .description-box p {
            color: #333;
            line-height: 1.7;
            white-space: pre-wrap;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid;
        }

        .badge-secondary {
            background: rgba(108, 117, 125, 0.15);
            border-color: rgba(108, 117, 125, 0.4);
            color: #555;
        }

        .badge-warning {
            background: rgba(240, 173, 78, 0.15);
            border-color: rgba(240, 173, 78, 0.4);
            color: #8a6d3b;
        }

        .badge-danger {
            background: rgba(217, 83, 79, 0.15);
            border-color: rgba(217, 83, 79, 0.4);
            color: #a94442;
        }

        .badge-success {
            background: rgba(139, 107, 97, 0.15);
            border-color: rgba(139, 107, 97, 0.4);
            color: #5d4a42;
        }

        /* Form */
        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
            resize: vertical;
        }

        .form-control:focus {
            border-color: #c28c8c;
            box-shadow: 0 0 0 3px rgba(194, 140, 140, 0.1);
            outline: none;
        }

        /* Signature preview */
        .signature-preview {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin: 25px 0;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .signature-preview h5 {
            font-size: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .signature-row {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .signature-col {
            flex: 1;
            min-width: 250px;
        }

        .hash-display {
            font-family: 'Courier New', monospace;
            background: rgba(0, 0, 0, 0.2);
            padding: 15px;
            border-radius: 8px;
            word-break: break-all;
            font-size: 13px;
            margin-top: 10px;
            line-height: 1.6;
        }

        .signature-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn-light {
            background: white;
            color: #8b6b61;
            border: 2px solid white;
        }

        .btn-light:hover {
            background: rgba(255, 255, 255, 0.9);
        }

        .btn-outline-light {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .btn-group .btn {
            flex: 1;
        }

        /* Info card */
        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .info-card h6 {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-card ul {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }

        .info-card ul li {
            padding: 8px 0;
            color: #666;
            font-size: 14px;
        }

        .info-card hr {
            border: none;
            border-top: 1px solid #e0e0e0;
            margin: 20px 0;
        }

        /* Layout */
        .row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .col-lg-8 {
            flex: 0 0 calc(66.666% - 10px);
            max-width: calc(66.666% - 10px);
        }

        .col-lg-4 {
            flex: 0 0 calc(33.333% - 10px);
            max-width: calc(33.333% - 10px);
        }

        @media (max-width: 992px) {
            .col-lg-8,
            .col-lg-4 {
                flex: 0 0 100%;
                max-width: 100%;
            }

            .signature-row {
                flex-direction: column;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
                padding-top: 90px;
            }

            .top-bar {
                height: 70px;
                padding: 0 15px;
            }

            .user-details { display: none; }

            .logo img {
                height: 40px;
            }

            .page-title {
                font-size: 20px;
            }

            .btn-group {
                flex-direction: column;
            }
            
            .sidebar { 
                width: 300px; 
                left: -300px; 
            }
        }
    </style>
</head>
<body>
    <!-- Top Bar -->
    <div class="top-bar">
        <div class="top-bar-left">
            <div class="menu-btn" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
                <?php if($unread_count > 0): ?>
                    <span class="menu-badge"><?php echo $unread_count > 9 ? '9+' : $unread_count; ?></span>
                <?php endif; ?>
            </div>

            <div class="user-info">
                <div class="user-avatar">
                    <?php 
                    $avatar_path = '../assets/images/avatars/' . $_SESSION['user_id'] . '.jpg';
                    if(file_exists($avatar_path)): 
                    ?>
                        <img src="<?php echo $avatar_path; ?>" alt="Avatar">
                    <?php elseif(isset($_SESSION['avatar']) && !empty($_SESSION['avatar']) && file_exists('../' . $_SESSION['avatar'])): ?>
                        <img src="<?php echo '../' . htmlspecialchars($_SESSION['avatar']); ?>" alt="Avatar">
                    <?php else: ?>
                        <?php echo strtoupper(substr($_SESSION['prenom'], 0, 1) . substr($_SESSION['nom'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div class="user-details">
                    <div class="user-name">
                        <?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?> 
                    </div>
                    <span class="user-role">Validateur</span>
                </div>
            </div>
        </div>

        <div class="top-bar-right">
            <div class="action-buttons">
                <a href="a_valider.php" class="btn btn-secondary" style="padding: 10px 18px;">
                    <i class="bi bi-arrow-left"></i>
                    Retour
                </a>
            </div>
            
            <div class="logo-container">
                <div class="logo">
                    <img src="../assets/images/logo.png" alt="Tecnova Logo">
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-section">
            <div class="sidebar-section-title">
                <span><i class="bi bi-chat-dots-fill"></i> Messages</span>
                <?php if($unread_count > 0): ?>
                    <span class="unread-badge-title"><?php echo $unread_count; ?> non lu(s)</span>
                <?php endif; ?>
            </div>
            
            <div id="messagesContainer">
                <div style="text-align: center; padding: 20px; color: #999;">
                    <i class="bi bi-hourglass-split" style="font-size: 20px;"></i>
                    <p style="margin-top: 10px; font-size: 12px;">Chargement...</p>
                </div>
            </div>

            <a href="../messages/index.php" class="btn-view-all-messages">
                <i class="bi bi-envelope-open"></i> Voir tous les messages
            </a>
        </div>

        <div style="margin: 20px; border-top: 1px solid rgba(0,0,0,0.1);"></div>

        <a href="../dashboard.php" class="sidebar-link">
            <i class="bi bi-house-door"></i>
            <span>Tableau de bord</span>
        </a>
        
        <a href="a_valider.php" class="sidebar-link">
            <i class="bi bi-check-circle"></i>
            <span>À valider</span>
        </a>
        
        <div style="margin: 20px 0; border-top: 1px solid rgba(0, 0, 0, 0.1);"></div>
        
        <a href="../profil.php" class="sidebar-link">
            <i class="bi bi-person"></i>
            <span>Mon profil</span>
        </a>
        
        <a href="../logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Déconnexion</span>
        </a>
    </aside>

    <!-- Overlay -->
    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header-card">
            <div class="page-title">
                <i class="bi bi-check-circle-fill"></i>
                Validation de la demande #<?= $id ?>
                <span class="validation-badge">
                    <i class="bi bi-shield-fill-check"></i> Signature électronique
                </span>
            </div>
            <div class="page-subtitle">
                <i class="bi bi-info-circle-fill"></i>
                Cette action générera une signature électronique certifiée
            </div>
        </div>

        <!-- Alerts -->
        <?php if($success): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i>
            <div style="flex: 1;">
                <strong>Succès !</strong>
                <p style="margin: 8px 0 0 0;"><?php echo $success; ?></p>

                <?php if($signature_info): ?>
                <div class="signature-preview">
                    <h5><i class="bi bi-shield-check"></i> Signature Électronique Générée</h5>
                    
                    <div class="signature-row">
                        <div class="signature-col">
                            <strong>📜 Certificat:</strong><br>
                            <code style="color: #fff; font-size: 14px;"><?= htmlspecialchars($signature_info['certificat']) ?></code>
                        </div>
                        <div class="signature-col">
                            <strong>📅 Date:</strong><br>
                            <span style="font-size: 14px;"><?= $signature_info['timestamp'] ?></span>
                        </div>
                    </div>

                    <div style="margin-top: 20px;">
                        <strong>🔐 Empreinte SHA-256:</strong>
                        <div class="hash-display">
                            <?= htmlspecialchars($signature_info['hash']) ?>
                        </div>
                    </div>

                    <div class="signature-actions">
                        <a href="telecharger_certificat.php?id=<?= $id ?>" class="btn btn-light" target="_blank">
                            <i class="bi bi-download"></i> Télécharger le certificat
                        </a>
                        <a href="details.php?id=<?= $id ?>" class="btn btn-outline-light">
                            <i class="bi bi-eye"></i> Voir la demande
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($error): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Erreur !</strong>
                <p style="margin: 8px 0 0 0;"><?php echo $error; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if(!$success): ?>
        <div class="row">
            <div class="col-lg-8">
                <!-- Informations de la demande -->
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-file-earmark-text"></i>
                        Informations de la demande
                    </div>
                    <div class="card-body">
                        <div class="info-section">
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="bi bi-card-heading"></i> Titre
                                </span>
                                <span class="info-value"><?= htmlspecialchars($info['titre']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="bi bi-tag"></i> Type
                                </span>
                                <span class="info-value">
                                    <span class="badge badge-secondary"><?= htmlspecialchars($info['type_besoin']) ?></span>
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="bi bi-exclamation-triangle"></i> Urgence
                                </span>
                                <span class="info-value">
                                    <span class="badge badge-<?= $info['urgence'] == 'urgente' ? 'danger' : ($info['urgence'] == 'moyenne' ? 'warning' : 'success') ?>">
                                        <?= ucfirst($info['urgence']) ?>
                                    </span>
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="bi bi-person"></i> Demandeur
                                </span>
                                <span class="info-value">
                                    <?= htmlspecialchars($info['demandeur_prenom'] . ' ' . $info['demandeur_nom']) ?>
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">
                                    <i class="bi bi-calendar"></i> Date
                                </span>
                                <span class="info-value">
                                    <?= date('d/m/Y H:i', strtotime($info['date_creation'])) ?>
                                </span>
                            </div>
                        </div>

                        <div class="description-box">
                            <h3>
                                <i class="bi bi-file-text"></i>
                                Description
                            </h3>
                            <p><?= nl2br(htmlspecialchars($info['description'])) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Formulaire de validation -->
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-check-circle"></i> Formulaire de validation
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="bi bi-shield-check"></i>
                            <div>
                                <strong>Signature électronique automatique</strong>
                                <p style="margin: 10px 0 0 0; font-size: 14px;">
                                    En validant, vous générez automatiquement :<br>
                                    • Une empreinte numérique SHA-256<br>
                                    • Un certificat unique et traçable<br>
                                    • Un horodatage précis de la validation<br>
                                    • Une preuve légale téléchargeable
                                </p>
                            </div>
                        </div>

                        <form method="POST">
                            <div class="form-group">
                                <label for="commentaire" class="form-label">
                                    <i class="bi bi-chat-left-text"></i>
                                    Commentaire (optionnel)
                                </label>
                                <textarea class="form-control" id="commentaire" name="commentaire" rows="4" 
                                          placeholder="Ajoutez un commentaire sur cette validation..."></textarea>
                            </div>

                            <div class="btn-group">
                                <button type="submit" name="valider" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Valider et signer électroniquement
                                </button>
                                <a href="a_valider.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Annuler
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Informations -->
                <div class="info-card">
                    <h6><i class="bi bi-info-circle"></i> À propos</h6>
                    
                    <p style="font-weight: 600; margin-bottom: 10px;">Qu'est-ce qu'une signature électronique ?</p>
                    <p style="font-size: 14px; color: #666; margin-bottom: 15px;">
                        La signature électronique garantit :
                    </p>
                    <ul>
                        <li><strong>Authenticité</strong> : preuve que c'est bien vous</li>
                        <li><strong>Intégrité</strong> : aucune modification possible</li>
                        <li><strong>Non-répudiation</strong> : action irréversible</li>
                        <li><strong>Traçabilité</strong> : horodatage précis</li>
                    </ul>
                    
                    <hr>
                    
                    <p style="font-size: 13px; color: #999; margin: 0;">
                        <i class="bi bi-clock-history"></i>
                        Date actuelle : <?= date('d/m/Y H:i:s') ?><br>
                        <i class="bi bi-geo-alt"></i>
                        Votre IP : <?= $_SERVER['REMOTE_ADDR'] ?>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if($success): ?>
    <script>
        setTimeout(() => {
            window.location.href = 'a_valider.php';
        }, 8000);
    </script>
    <?php endif; ?>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        // Charger les messages au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            loadRecentMessages();
        });

        function loadRecentMessages() {
            fetch('../api/get_recent_messages.php')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('messagesContainer');
                    
                    if(data.success && data.messages && data.messages.length > 0) {
                        container.innerHTML = data.messages.map(msg => `
                            <a href="../messages/conversation.php?demande_id=${msg.demande_id}" 
                               class="message-preview ${msg.lu == 0 ? 'unread' : ''}">
                                <div class="message-preview-header">
                                    <span class="message-sender">
                                        <i class="bi bi-person-circle"></i>
                                        ${escapeHtml(msg.expediteur_nom)}
                                    </span>
                                    <span class="message-time">${msg.date_relative}</span>
                                </div>
                                <div class="message-content">${escapeHtml(msg.contenu)}</div>
                                <div class="message-demande">
                                    <i class="bi bi-file-earmark-text"></i>
                                    Demande #${msg.demande_id}
                                </div>
                            </a>
                        `).join('');
                    } else {
                        container.innerHTML = `
                            <div class="messages-empty">
                                <i class="bi bi-inbox"></i>
                                <p>Aucun message récent</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    document.getElementById('messagesContainer').innerHTML = `
                        <div class="messages-empty">
                            <i class="bi bi-exclamation-circle"></i>
                            <p>Erreur de chargement</p>
                        </div>
                    `;
                });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>