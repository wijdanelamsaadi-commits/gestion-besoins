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

$demande_model = new Demande($db);
$message_model = new Message($db);

// Compter les messages non lus
$unread_count = $message_model->countUnreadForUser($_SESSION['user_id']);

// Récupérer l'ID de la demande
$demande_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($demande_id === 0) {
    $_SESSION['error'] = "ID de demande invalide";
    header("Location: ../dashboard.php");
    exit();
}

// Récupérer la demande
$demande_model->id = $demande_id;
$demande = $demande_model->readOne();

if (!$demande) {
    $_SESSION['error'] = "Demande introuvable";
    header("Location: ../dashboard.php");
    exit();
}

// Vérifier les permissions
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

$canView = false;
$canEdit = false;

if ($user_role === 'admin') {
    $canView = true;
    $canEdit = false;
} elseif ($demande['demandeur_id'] == $user_id) {
    $canView = true;
    $canEdit = ($demande['statut'] === 'en_attente');
} elseif ($user_role === 'validateur') {
    $stmt_check = $db->prepare("SELECT chef_id FROM users WHERE id = ?");
    $stmt_check->execute([$demande['demandeur_id']]);
    $demandeur_data = $stmt_check->fetch(PDO::FETCH_ASSOC);
    
    if ($demandeur_data && $demandeur_data['chef_id'] == $user_id) {
        $canView = true;
        $canEdit = false;
    }
}

if (!$canView) {
    $_SESSION['error'] = "Accès refusé";
    header("Location: ../dashboard.php");
    exit();
}

// Récupérer les pièces jointes
$query_pj = "SELECT * FROM pieces_jointes WHERE demande_id = ? ORDER BY date_upload DESC";
$stmt_pj = $db->prepare($query_pj);
$stmt_pj->execute([$demande_id]);
$pieces_jointes = $stmt_pj->fetchAll(PDO::FETCH_ASSOC);

// Récupérer l'historique
$historique = $demande_model->getHistorique($demande_id);

// Messages flash
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande #<?php echo $demande_id; ?> - Tecnova</title>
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
            max-width: 1400px;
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

        .signature-badge {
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

        .btn-validate {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
        }

        .btn-validate:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 107, 97, 0.3);
        }

        .btn-reject {
            background: linear-gradient(135deg, #6d6d6d, #8b8b8b);
            color: white;
        }

        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(109, 109, 109, 0.3);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f0ad4e, #ec971f);
            color: white;
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(240, 173, 78, 0.3);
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

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #c28c8c;
        }

        .info-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #666;
            font-weight: 600;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .info-value {
            font-size: 15px;
            color: #333;
            font-weight: 500;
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

        .badge-primary { background: rgba(194, 140, 140, 0.15); border-color: rgba(194, 140, 140, 0.4); color: #8b6b61; }
        .badge-warning { background: rgba(240, 173, 78, 0.15); border-color: rgba(240, 173, 78, 0.4); color: #8a6d3b; }
        .badge-success { background: rgba(139, 107, 97, 0.15); border-color: rgba(139, 107, 97, 0.4); color: #5d4a42; }
        .badge-danger { background: rgba(109, 109, 109, 0.15); border-color: rgba(109, 109, 109, 0.4); color: #555; }
        .badge-info { background: rgba(91, 192, 222, 0.15); border-color: rgba(91, 192, 222, 0.4); color: #31708f; }
        .badge-secondary { background: rgba(108, 117, 125, 0.15); border-color: rgba(108, 117, 125, 0.4); color: #555; }

        /* Timeline historique */
        .timeline-item {
            padding: 15px;
            border-left: 3px solid #c28c8c;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 0 10px 10px 0;
            transition: all 0.2s ease;
        }

        .timeline-item:hover {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        /* Pièces jointes */
        .attachment-item {
            padding: 15px;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 12px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            color: #333;
        }

        .attachment-item:hover {
            border-color: #c28c8c;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            transform: translateX(5px);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
            color: #ccc;
        }

        .empty-state h3 {
            color: #666;
        }

        /* Row layout */
        .row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin: 0 -10px;
        }

        .col-lg-8 {
            flex: 0 0 calc(66.666% - 10px);
            max-width: calc(66.666% - 10px);
            padding: 0 10px;
        }

        .col-lg-4 {
            flex: 0 0 calc(33.333% - 10px);
            max-width: calc(33.333% - 10px);
            padding: 0 10px;
        }

        .d-flex {
            display: flex;
        }

        .flex-wrap {
            flex-wrap: wrap;
        }

        .gap-2 {
            gap: 10px;
        }

        .gap-3 {
            gap: 15px;
        }

        .justify-content-between {
            justify-content: space-between;
        }

        .align-items-start {
            align-items: flex-start;
        }

        .align-items-center {
            align-items: center;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .col-lg-8, .col-lg-4 {
                flex: 0 0 100%;
                max-width: 100%;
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

            .info-grid {
                grid-template-columns: 1fr;
            }

            .page-title {
                font-size: 20px;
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
                    <span class="user-role"><?php echo ucfirst($_SESSION['role']); ?></span>
                </div>
            </div>
        </div>

        <div class="top-bar-right">
            <div class="action-buttons">
                <a href="../dashboard.php" class="btn btn-secondary" style="padding: 10px 18px;">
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

   <!-- Sidebar avec Messages -->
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
        
        <a href="creer.php" class="sidebar-link active">
            <i class="bi bi-plus-circle"></i>
            <span>Nouvelle demande</span>
        </a>
        
        <a href="mes_demandes.php" class="sidebar-link">
            <i class="bi bi-file-text"></i>
            <span>Mes demandes</span>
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
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <div class="page-title">
                        <i class="bi bi-file-earmark-text"></i>
                        Demande #<?php echo $demande_id; ?>
                        
                        <?php if(!empty($demande['signature_hash']) && $demande['statut'] == 'validee'): ?>
                            <span class="signature-badge">
                                <i class="bi bi-shield-check"></i> Signée électroniquement
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="page-subtitle">
                        <i class="bi bi-calendar3"></i>
                        Créée le <?php echo date('d/m/Y à H:i', strtotime($demande['date_creation'])); ?>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if($canEdit): ?>
                        <a href="modifier.php?id=<?php echo $demande_id; ?>" class="btn btn-warning">
                            <i class="bi bi-pencil"></i> Modifier
                        </a>
                    <?php endif; ?>
                    
                    <?php if($user_role == 'validateur' && $demande['statut'] == 'en_attente'): ?>
                        <a href="../validateur/valider.php?id=<?php echo $demande_id; ?>" class="btn btn-validate">
                            <i class="bi bi-check-circle"></i> Valider
                        </a>
                        <a href="../validateur/rejeter.php?id=<?php echo $demande_id; ?>" class="btn btn-reject">
                            <i class="bi bi-x-circle"></i> Rejeter
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Messages flash -->
        <?php if($success_message): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i>
                <div>
                    <strong>Succès !</strong>
                    <p style="margin: 8px 0 0 0;"><?php echo $success_message; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if($error_message): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    <strong>Erreur !</strong>
                    <p style="margin: 8px 0 0 0;"><?php echo $error_message; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Colonne principale -->
            <div class="col-lg-8">
                <!-- Informations principales -->
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-info-circle-fill"></i>
                        Informations principales
                    </div>
                    
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="bi bi-person"></i> Demandeur
                                </div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($demande['demandeur_prenom'] . ' ' . $demande['demandeur_nom']); ?>
                                    <div style="color: #999; font-size: 12px; margin-top: 5px;">
                                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($demande['demandeur_email']); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">
                                    <i class="bi bi-building"></i> Service
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($demande['service']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">
                                    <i class="bi bi-tag"></i> Type de besoin
                                </div>
                                <div class="info-value">
                                    <span class="badge badge-secondary"><?php echo htmlspecialchars($demande['type_besoin']); ?></span>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">
                                    <i class="bi bi-exclamation-triangle"></i> Urgence
                                </div>
                                <div class="info-value">
                                    <span class="badge badge-<?php 
                                        echo $demande['urgence'] == 'urgente' ? 'danger' : 
                                            ($demande['urgence'] == 'moyenne' ? 'warning' : 'success'); 
                                    ?>">
                                        <?php echo ucfirst($demande['urgence']); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">
                                    <i class="bi bi-flag"></i> Statut
                                </div>
                                <div class="info-value">
                                    <?php
                                    $statut_class = [
                                        'en_attente' => 'warning',
                                        'validee' => 'success',
                                        'rejetee' => 'danger'
                                    ];
                                    ?>
                                    <span class="badge badge-<?php echo $statut_class[$demande['statut']] ?? 'secondary'; ?>">
                                        <i class="bi bi-circle-fill" style="font-size: 8px;"></i>
                                        <?php echo ucfirst(str_replace('_', ' ', $demande['statut'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 25px;">
                            <div style="margin-bottom: 20px;">
                                <div class="info-label">TITRE</div>
                                <div class="info-value"><?php echo htmlspecialchars($demande['titre']); ?></div>
                            </div>

                            <div>
                                <div class="info-label">DESCRIPTION</div>
                                <div class="info-value" style="white-space: pre-wrap; line-height: 1.7;">
                                    <?php echo htmlspecialchars($demande['description']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pièces jointes -->
                <?php if(count($pieces_jointes) > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-paperclip"></i>
                        Pièces jointes (<?php echo count($pieces_jointes); ?>)
                    </div>
                    <div class="card-body">
                        <?php foreach($pieces_jointes as $pj): ?>
                        <a href="../<?php echo htmlspecialchars($pj['chemin_fichier']); ?>" 
                           target="_blank" 
                           class="attachment-item">
                            <div class="d-flex align-items-center gap-3">
                                <i class="bi bi-file-earmark" style="font-size: 32px; color: #c28c8c;"></i>
                                <div>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($pj['nom_fichier']); ?></div>
                                    <div style="color: #999; font-size: 12px;">
                                        <?php echo round($pj['taille'] / 1024, 2); ?> KB • 
                                        <?php echo date('d/m/Y', strtotime($pj['date_upload'])); ?>
                                    </div>
                                </div>
                            </div>
                            <i class="bi bi-download" style="font-size: 24px; color: #c28c8c;"></i>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Colonne latérale -->
            <div class="col-lg-4">
                <!-- Historique -->
                <div class="card">
                    <div class="card-header" style="background: linear-gradient(135deg, #f0ad4e, #ec971f); color: white; border: none;">
                        <i class="bi bi-clock-history"></i>
                        Historique
                    </div>
                    <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                        <?php if($historique && $historique->rowCount() > 0): ?>
                            <?php while($row = $historique->fetch(PDO::FETCH_ASSOC)): ?>
                            <div class="timeline-item">
                                <div style="font-weight: bold; color: #c28c8c; margin-bottom: 6px;">
                                    <i class="bi bi-person-circle"></i>
                                    <?php echo htmlspecialchars($row['prenom'] . ' ' . $row['nom']); ?>
                                </div>
                                <p style="margin-bottom: 5px;"><?php echo htmlspecialchars($row['action']); ?></p>
                                <?php if($row['details']): ?>
                                    <p style="margin-bottom: 5px; font-size: 12px; color: #999; font-style: italic;">
                                        <?php echo htmlspecialchars($row['details']); ?>
                                    </p>
                                <?php endif; ?>
                                <div style="font-size: 12px; color: #999;">
                                    <i class="bi bi-clock"></i> 
                                    <?php echo date('d/m/Y H:i', strtotime($row['date_action'])); ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-clock-history"></i>
                                <h3>Aucun historique</h3>
                                <p>Il n'y a aucun historique disponible.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        // Charger les messages récents pour la sidebar
        function loadRecentMessages() {
            fetch('../api/get_recent_messages.php')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('messagesContainer');
                    
                    if(data.success && data.messages && data.messages.length > 0) {
                        container.innerHTML = data.messages.map(msg => `
                            <a href="details.php?id=${msg.demande_id}" 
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
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            loadRecentMessages();
            setInterval(loadRecentMessages, 30000);
        });
    </script>
</body>
</html>