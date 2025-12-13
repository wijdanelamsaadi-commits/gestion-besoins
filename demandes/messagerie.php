<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';
require_once '../models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();

$demandeModel = new Demande($db);
$messageModel = new Message($db);

// Récupérer l'ID de la demande
$demande_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($demande_id === 0) {
    $_SESSION['error'] = "ID de demande invalide";
    header("Location: mes_demandes.php");
    exit();
}

// Vérifier que la demande existe
$demandeModel->id = $demande_id;
$demande = $demandeModel->readOne();

if (!$demande) {
    $_SESSION['error'] = "Demande introuvable";
    header("Location: mes_demandes.php");
    exit();
}

// Vérifier les permissions
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

$canView = false;
if ($user_role === 'admin' || 
    $demande['demandeur_id'] == $user_id || 
    ($user_role === 'validateur')) {
    $canView = true;
}

if (!$canView) {
    $_SESSION['error'] = "Accès refusé";
    header("Location: mes_demandes.php");
    exit();
}

// Récupérer les participants possibles
$participants = $messageModel->getParticipants($demande_id);

// Compter les messages non lus
$unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie - Demande #<?php echo $demande_id; ?> - Tecnova</title>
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
           MESSAGING CARD
        ============================================ */

        .messaging-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .messaging-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 25px 30px;
            border-bottom: 2px solid #e0e0e0;
            background: linear-gradient(135deg, rgba(139, 107, 97, 0.05), rgba(194, 140, 140, 0.05));
        }

        .messaging-header-left h1 {
            font-size: 24px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0 0 8px 0;
        }

        .messaging-header-left h1 i {
            color: #c28c8c;
        }

        .demande-info {
            font-size: 14px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-success {
            background: linear-gradient(135deg, #5cb85c, #449d44);
            color: white;
        }

        .badge-warning {
            background: linear-gradient(135deg, #f0ad4e, #ec971f);
            color: white;
        }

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

        .btn-secondary {
            background: #ffffff;
            color: #8b6b61;
            border: 1px solid #c28c8c;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(194, 140, 140, 0.2);
        }

        .btn-primary {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(194, 140, 140, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #d9534f, #c9302c);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(217, 83, 79, 0.3);
        }

        /* ============================================
           CHAT CONTAINER
        ============================================ */

        .chat-container {
            height: 500px;
            overflow-y: auto;
            padding: 25px 30px;
            background: linear-gradient(to bottom, #f8f9fa, #ffffff);
            position: relative;
        }

        .chat-container::-webkit-scrollbar { width: 8px; }
        .chat-container::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 4px; }
        .chat-container::-webkit-scrollbar-thumb { background: #c28c8c; border-radius: 4px; }
        .chat-container::-webkit-scrollbar-thumb:hover { background: #8b6b61; }

        .message-date-divider {
            text-align: center;
            margin: 20px 0;
            position: relative;
        }

        .message-date-divider::before,
        .message-date-divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: linear-gradient(to right, transparent, #e0e0e0);
        }

        .message-date-divider::before { left: 0; }
        .message-date-divider::after { right: 0; background: linear-gradient(to left, transparent, #e0e0e0); }

        .message-date-divider span {
            background: #ffffff;
            padding: 4px 16px;
            border-radius: 20px;
            font-size: 12px;
            color: #999;
            border: 1px solid #e0e0e0;
            display: inline-block;
        }

        .message-item {
            margin-bottom: 20px;
            display: flex;
            animation: messageSlideIn 0.3s ease;
        }

        @keyframes messageSlideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message-item.sent {
            justify-content: flex-end;
        }

        .message-bubble {
            max-width: 70%;
            padding: 14px 18px;
            border-radius: 16px;
            word-wrap: break-word;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            position: relative;
        }

        .message-item.sent .message-bubble {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
            border-bottom-right-radius: 4px;
        }

        .message-item.received .message-bubble {
            background: white;
            border: 1px solid #e0e0e0;
            border-bottom-left-radius: 4px;
            color: #333;
        }

        .message-author {
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .message-item.sent .message-author {
            color: rgba(255, 255, 255, 0.9);
        }

        .message-item.received .message-author {
            color: #8b6b61;
        }

        .message-text {
            margin: 0;
            line-height: 1.5;
            font-size: 14px;
        }

        .message-meta {
            font-size: 11px;
            opacity: 0.7;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .message-attachment {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .message-item.received .message-attachment {
            border-top-color: #e0e0e0;
        }

        .attachment-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            text-decoration: none;
            color: inherit;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .message-item.received .attachment-link {
            background: #f8f9fa;
            color: #8b6b61;
            border: 1px solid #e0e0e0;
        }

        .attachment-link:hover {
            transform: translateX(3px);
        }

        .audio-message {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .message-item.received .audio-message {
            background: #f8f9fa;
        }

        .audio-play-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            color: inherit;
        }

        .message-item.received .audio-play-btn {
            background: #c28c8c;
            color: white;
        }

        .audio-play-btn:hover {
            transform: scale(1.1);
        }

        .audio-waveform {
            flex: 1;
            height: 32px;
            display: flex;
            align-items: center;
            gap: 2px;
        }

        .audio-waveform-bar {
            width: 3px;
            height: 100%;
            background: currentColor;
            opacity: 0.3;
            border-radius: 2px;
            animation: waveAnimation 1.2s ease-in-out infinite;
        }

        @keyframes waveAnimation {
            0%, 100% { height: 30%; }
            50% { height: 100%; }
        }

        .audio-duration {
            font-size: 12px;
            opacity: 0.8;
        }

        .chat-empty {
            text-align: center;
            padding: 80px 20px;
            color: #999;
        }

        .chat-empty i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
            color: #c28c8c;
        }

        .chat-empty p {
            font-size: 16px;
            margin: 10px 0 0;
        }

        .chat-loading {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #c28c8c;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* ============================================
           MESSAGE FORM
        ============================================ */

        .message-form-container {
            padding: 25px 30px;
            background: white;
            border-top: 2px solid #e0e0e0;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 2fr auto auto auto;
            gap: 12px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        label {
            font-size: 13px;
            font-weight: 500;
            color: #666;
            margin-bottom: 6px;
        }

        select, textarea {
            padding: 10px 14px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        select:focus, textarea:focus {
            outline: none;
            border-color: #c28c8c;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(194, 140, 140, 0.1);
        }

        textarea {
            resize: none;
            height: 60px;
        }

        .audio-record-btn {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            border: 2px solid #e0e0e0;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #8b6b61;
            position: relative;
        }

        .audio-record-btn:hover {
            border-color: #c28c8c;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(194, 140, 140, 0.2);
        }

        .audio-record-btn.recording {
            background: linear-gradient(135deg, #d9534f, #c9302c);
            border-color: #d9534f;
            color: white;
            animation: recordingPulse 1.5s ease-in-out infinite;
        }

        @keyframes recordingPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(217, 83, 79, 0.7); }
            50% { box-shadow: 0 0 0 10px rgba(217, 83, 79, 0); }
        }

        .recording-indicator {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 16px;
            height: 16px;
            background: #d9534f;
            border-radius: 50%;
            border: 3px solid white;
            animation: blinkIndicator 1s infinite;
        }

        @keyframes blinkIndicator {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        .file-input-wrapper {
            position: relative;
            width: 60px;
            height: 60px;
        }

        .file-input-btn {
            width: 100%;
            height: 100%;
            border-radius: 12px;
            border: 2px solid #e0e0e0;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #8b6b61;
        }

        .file-input-btn:hover {
            border-color: #c28c8c;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(194, 140, 140, 0.2);
        }

        input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            top: 0;
            left: 0;
        }

        .send-btn {
            width: 60px;
            height: 60px;
            border-radius: 12px;
        }

        /* ============================================
           AUDIO RECORDING MODAL
        ============================================ */

        .recording-modal {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            z-index: 1001;
            display: none;
            text-align: center;
            min-width: 400px;
        }

        .recording-modal.active {
            display: block;
            animation: modalFadeIn 0.3s ease;
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translate(-50%, -45%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        .recording-visual {
            width: 120px;
            height: 120px;
            margin: 0 auto 25px;
            border-radius: 50%;
            background: linear-gradient(135deg, #d9534f, #c9302c);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            animation: recordingPulse 1.5s ease-in-out infinite;
        }

        .recording-visual i {
            font-size: 48px;
            color: white;
        }

        .recording-time {
            font-size: 32px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            font-family: monospace;
        }

        .recording-status {
            font-size: 14px;
            color: #666;
            margin-bottom: 30px;
        }

        .recording-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 1000;
            display: none;
        }

        .modal-overlay.active {
            display: block;
        }

        /* ============================================
           ALERTS
        ============================================ */

        .alert {
            position: fixed;
            top: 100px;
            right: 20px;
            background: white;
            border-radius: 12px;
            padding: 16px 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 1100;
            min-width: 300px;
            animation: slideInRight 0.3s ease;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            border-left: 4px solid #5cb85c;
            color: #3d7a3d;
        }

        .alert-error {
            border-left: 4px solid #d9534f;
            color: #a94442;
        }

        .alert i {
            font-size: 24px;
            flex-shrink: 0;
        }

        /* ============================================
           RESPONSIVE
        ============================================ */

        @media (max-width: 768px) {
            .container {
                padding-top: 90px;
                padding-left: 10px;
                padding-right: 10px;
            }

            .top-bar {
                height: 70px;
                padding: 0 15px;
            }

            .user-details {
                display: none;
            }

            .logo img {
                height: 40px;
            }

            .sidebar {
                width: 300px;
                left: -300px;
            }

            .messaging-header {
                padding: 20px;
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .messaging-header-left h1 {
                font-size: 20px;
            }

            .chat-container {
                height: 400px;
                padding: 20px 15px;
            }

            .message-bubble {
                max-width: 85%;
            }

            .message-form-container {
                padding: 20px 15px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .audio-record-btn,
            .file-input-wrapper,
            .send-btn {
                width: 100%;
                height: 50px;
            }

            .recording-modal {
                min-width: 90%;
                max-width: 400px;
                padding: 30px 20px;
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
                    <span class="user-role"><?php echo ucfirst($_SESSION['role']); ?></span>
                </div>
            </div>
        </div>

        <div class="top-bar-right">
            <div class="logo-container">
                <div class="logo">
                    <img src="../assets/images/logo.png" alt="Tecnova Logo">
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div style="padding: 20px;">
            <h3 style="font-size: 16px; color: #8b6b61; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-list-ul"></i>
                Menu
            </h3>
        </div>

        <a href="../dashboard.php" class="sidebar-link">
            <i class="bi bi-house-door"></i>
            <span>Tableau de bord</span>
        </a>

        <?php if($_SESSION['role'] === 'demandeur'): ?>
        <a href="creer.php" class="sidebar-link">
            <i class="bi bi-plus-circle"></i>
            <span>Nouvelle demande</span>
        </a>
        <a href="mes_demandes.php" class="sidebar-link">
            <i class="bi bi-file-text"></i>
            <span>Mes demandes</span>
        </a>
        <?php endif; ?>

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

    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- Main Content -->
    <div class="container">
        <div class="messaging-card">
            <!-- Messaging Header -->
            <div class="messaging-header">
                <div class="messaging-header-left">
                    <h1>
                        <i class="bi bi-chat-dots-fill"></i>
                        Messagerie
                    </h1>
                    <div class="demande-info">
                        <span>Demande #<?php echo $demande_id; ?> : <?php echo htmlspecialchars($demande['titre']); ?></span>
                        <span class="badge badge-<?php echo $demande['statut'] == 'validee' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $demande['statut'])); ?>
                        </span>
                    </div>
                </div>
                <a href="details.php?id=<?php echo $demande_id; ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Retour aux détails
                </a>
            </div>

            <!-- Chat Container -->
            <div id="chatContainer" class="chat-container">
                <div class="chat-loading">
                    <div class="spinner"></div>
                    <p>Chargement des messages...</p>
                </div>
            </div>

            <!-- Message Form -->
            <div class="message-form-container">
                <form id="messageForm">
                    <input type="hidden" name="demande_id" value="<?php echo $demande_id; ?>">
                    <input type="hidden" name="audio_data" id="audioData">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="destinataire_id">Destinataire</label>
                            <select name="destinataire_id" id="destinataire_id" required>
                                <option value="">Sélectionner...</option>
                                <?php foreach($participants as $participant): ?>
                                    <?php if($participant['id'] != $user_id): ?>
                                    <option value="<?php echo $participant['id']; ?>">
                                        <?php echo htmlspecialchars($participant['prenom'] . ' ' . $participant['nom']); ?>
                                    </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="messageText">Message</label>
                            <textarea name="message" id="messageText" placeholder="Tapez votre message..."></textarea>
                        </div>

                        <button type="button" class="audio-record-btn" id="audioRecordBtn" title="Enregistrer un message vocal">
                            <i class="bi bi-mic-fill"></i>
                        </button>

                        <div class="file-input-wrapper">
                            <label for="piece_jointe" class="file-input-btn" title="Joindre un fichier">
                                <i class="bi bi-paperclip"></i>
                            </label>
                            <input type="file" name="piece_jointe" id="piece_jointe" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                        </div>

                        <button type="submit" class="btn btn-primary send-btn" id="sendBtn" title="Envoyer">
                            <i class="bi bi-send-fill"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Recording Modal -->
    <div class="modal-overlay" id="recordingOverlay"></div>
    <div class="recording-modal" id="recordingModal">
        <div class="recording-visual">
            <i class="bi bi-mic-fill"></i>
        </div>
        <div class="recording-time" id="recordingTime">00:00</div>
        <div class="recording-status">Enregistrement en cours...</div>
        <div class="recording-actions">
            <button type="button" class="btn btn-danger" onclick="cancelRecording()">
                <i class="bi bi-x-circle"></i>
                Annuler
            </button>
            <button type="button" class="btn btn-primary" onclick="stopRecording()">
                <i class="bi bi-check-circle"></i>
                Terminer
            </button>
        </div>
    </div>

    <script>
        const demandeId = <?php echo $demande_id; ?>;
        const currentUserId = <?php echo $user_id; ?>;
        let mediaRecorder;
        let audioChunks = [];
        let recordingInterval;
        let recordingStartTime;

        // ============================================
        // MESSAGING FUNCTIONS
        // ============================================

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        function loadMessages() {
            fetch(`../ajax/get_messages.php?demande_id=${demandeId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayMessages(data.messages);
                    } else {
                        console.error('Erreur:', data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur réseau:', error);
                    document.getElementById('chatContainer').innerHTML = `
                        <div class="chat-empty">
                            <i class="bi bi-exclamation-triangle"></i>
                            <p>Erreur lors du chargement des messages</p>
                        </div>
                    `;
                });
        }

        function displayMessages(messages) {
            const container = document.getElementById('chatContainer');
            
            if (messages.length === 0) {
                container.innerHTML = `
                    <div class="chat-empty">
                        <i class="bi bi-chat-dots"></i>
                        <p>Aucun message pour le moment</p>
                        <small>Soyez le premier à envoyer un message !</small>
                    </div>
                `;
                return;
            }
            
            let html = '';
            let lastDate = '';
            
            messages.forEach(msg => {
                const msgDate = new Date(msg.date_envoi);
                const dateStr = formatDate(msgDate);
                
                if (dateStr !== lastDate) {
                    html += `
                        <div class="message-date-divider">
                            <span>${dateStr}</span>
                        </div>
                    `;
                    lastDate = dateStr;
                }
                
                const isSent = msg.expediteur_id == currentUserId;
                const className = isSent ? 'sent' : 'received';
                const author = isSent ? 'Vous' : `${msg.expediteur_prenom} ${msg.expediteur_nom}`;
                
                html += `
                    <div class="message-item ${className}">
                        <div class="message-bubble">
                            <div class="message-author">
                                <i class="bi bi-person-circle"></i>
                                ${escapeHtml(author)}
                            </div>
                `;
                
                if (msg.audio_fichier) {
                    html += `
                        <div class="audio-message">
                            <button class="audio-play-btn" onclick="playAudio('${msg.audio_fichier}')">
                                <i class="bi bi-play-fill"></i>
                            </button>
                            <div class="audio-waveform">
                                ${generateWaveform(12)}
                            </div>
                            <span class="audio-duration">0:${Math.floor(Math.random() * 50) + 10}</span>
                        </div>
                    `;
                } else if (msg.message) {
                    html += `<p class="message-text">${escapeHtml(msg.message)}</p>`;
                }
                
                if (msg.piece_jointe) {
                    html += `
                        <div class="message-attachment">
                            <a href="../uploads/${msg.piece_jointe}" target="_blank" class="attachment-link">
                                <i class="bi bi-paperclip"></i>
                                ${msg.piece_jointe}
                            </a>
                        </div>
                    `;
                }
                
                html += `
                            <div class="message-meta">
                                <i class="bi bi-clock"></i>
                                ${formatTime(msgDate)}
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
            container.scrollTop = container.scrollHeight;
        }

        function generateWaveform(bars) {
            let html = '';
            for (let i = 0; i < bars; i++) {
                const height = 30 + Math.random() * 70;
                const delay = i * 0.1;
                html += `<div class="audio-waveform-bar" style="height: ${height}%; animation-delay: ${delay}s;"></div>`;
            }
            return html;
        }

        function playAudio(audioFile) {
            const audio = new Audio(`../uploads/${audioFile}`);
            audio.play();
        }

        // ============================================
        // AUDIO RECORDING FUNCTIONS
        // ============================================

        document.getElementById('audioRecordBtn').addEventListener('click', startRecording);

        async function startRecording() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                
                mediaRecorder = new MediaRecorder(stream);
                audioChunks = [];
                
                mediaRecorder.addEventListener('dataavailable', event => {
                    audioChunks.push(event.data);
                });
                
                mediaRecorder.addEventListener('stop', () => {
                    const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                    const reader = new FileReader();
                    reader.readAsDataURL(audioBlob);
                    reader.onloadend = () => {
                        document.getElementById('audioData').value = reader.result;
                    };
                    
                    stream.getTracks().forEach(track => track.stop());
                });
                
                mediaRecorder.start();
                
                // Show recording UI
                document.getElementById('audioRecordBtn').classList.add('recording');
                document.getElementById('audioRecordBtn').innerHTML = '<i class="bi bi-stop-fill"></i><div class="recording-indicator"></div>';
                document.getElementById('recordingModal').classList.add('active');
                document.getElementById('recordingOverlay').classList.add('active');
                
                // Start timer
                recordingStartTime = Date.now();
                updateRecordingTime();
                recordingInterval = setInterval(updateRecordingTime, 1000);
                
            } catch (error) {
                console.error('Erreur d\'accès au microphone:', error);
                showAlert('Impossible d\'accéder au microphone', 'error');
            }
        }

        function updateRecordingTime() {
            const elapsed = Math.floor((Date.now() - recordingStartTime) / 1000);
            const minutes = Math.floor(elapsed / 60).toString().padStart(2, '0');
            const seconds = (elapsed % 60).toString().padStart(2, '0');
            document.getElementById('recordingTime').textContent = `${minutes}:${seconds}`;
        }

        function stopRecording() {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
                clearInterval(recordingInterval);
                
                // Reset UI
                document.getElementById('audioRecordBtn').classList.remove('recording');
                document.getElementById('audioRecordBtn').innerHTML = '<i class="bi bi-mic-fill"></i>';
                document.getElementById('recordingModal').classList.remove('active');
                document.getElementById('recordingOverlay').classList.remove('active');
                
                showAlert('Message vocal enregistré. Cliquez sur Envoyer pour l\'envoyer.', 'success');
            }
        }

        function cancelRecording() {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
                clearInterval(recordingInterval);
                audioChunks = [];
                document.getElementById('audioData').value = '';
                
                // Reset UI
                document.getElementById('audioRecordBtn').classList.remove('recording');
                document.getElementById('audioRecordBtn').innerHTML = '<i class="bi bi-mic-fill"></i>';
                document.getElementById('recordingModal').classList.remove('active');
                document.getElementById('recordingOverlay').classList.remove('active');
            }
        }

        // ============================================
        // FORM SUBMISSION
        // ============================================

        document.getElementById('messageForm').addEventListener('submit', function(e) {
            e.preventDefault();
            sendMessage();
        });

        function sendMessage() {
            const form = document.getElementById('messageForm');
            const formData = new FormData(form);
            const sendBtn = document.getElementById('sendBtn');
            
            // Validate
            if (!formData.get('destinataire_id')) {
                showAlert('Veuillez sélectionner un destinataire', 'error');
                return;
            }
            
            if (!formData.get('message') && !formData.get('audio_data') && !formData.get('piece_jointe').name) {
                showAlert('Veuillez écrire un message, enregistrer un audio ou joindre un fichier', 'error');
                return;
            }
            
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<div class="spinner" style="width: 20px; height: 20px; border-width: 2px;"></div>';
            
            fetch('../ajax/send_message.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    form.reset();
                    document.getElementById('audioData').value = '';
                    loadMessages();
                    showAlert('Message envoyé avec succès', 'success');
                } else {
                    showAlert(data.message || 'Erreur lors de l\'envoi', 'error');
                }
            })
            .catch(error => {
                showAlert('Erreur réseau: ' + error, 'error');
            })
            .finally(() => {
                sendBtn.disabled = false;
                sendBtn.innerHTML = '<i class="bi bi-send-fill"></i>';
            });
        }

        // ============================================
        // UTILITY FUNCTIONS
        // ============================================

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(date) {
            const today = new Date();
            const yesterday = new Date(today);
            yesterday.setDate(yesterday.getDate() - 1);
            
            if (date.toDateString() === today.toDateString()) {
                return 'Aujourd\'hui';
            } else if (date.toDateString() === yesterday.toDateString()) {
                return 'Hier';
            } else {
                return date.toLocaleDateString('fr-FR', { 
                    day: 'numeric', 
                    month: 'long', 
                    year: date.getFullYear() !== today.getFullYear() ? 'numeric' : undefined
                });
            }
        }

        function formatTime(date) {
            return date.toLocaleTimeString('fr-FR', { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
        }

        function showAlert(message, type) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type}`;
            alert.innerHTML = `
                <i class="bi bi-${type === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'}"></i>
                <span>${message}</span>
            `;
            document.body.appendChild(alert);
            
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(100%)';
                setTimeout(() => alert.remove(), 300);
            }, 4000);
        }

        // ============================================
        // INITIALIZE
        // ============================================

        document.addEventListener('DOMContentLoaded', function() {
            loadMessages();
            setInterval(loadMessages, 10000); // Refresh every 10 seconds
        });
    </script>
</body>
</html>