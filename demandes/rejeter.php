
<?php
// rejeter.php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'validateur') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';
require_once '../models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();
$demande = new Demande($db);

// Compter les messages non lus
$messageModel = new Message($db);
$unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);

$demande_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($demande_id === 0) {
    $_SESSION['error'] = "ID de demande invalide";
    header("Location: ../dashboard.php");
    exit();
}

// Récupérer la demande
$demande->id = $demande_id;
$demande_data = $demande->readOne();

if(!$demande_data) {
    $_SESSION['error'] = "Demande introuvable";
    header("Location: ../dashboard.php");
    exit();
}

// Vérifier les permissions
$stmt = $db->prepare("SELECT chef_id FROM users WHERE id = ?");
$stmt->execute([$demande_data['demandeur_id']]);
$demandeur = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$demandeur || $demandeur['chef_id'] != $_SESSION['user_id']) {
    $_SESSION['error'] = "Vous n'avez pas l'autorisation de rejeter cette demande";
    header("Location: ../dashboard.php");
    exit();
}

if($demande_data['statut'] != 'en_attente') {
    $_SESSION['error'] = "Cette demande a déjà été traitée";
    header("Location: details.php?id=" . $demande_id);
    exit();
}

// Traitement du formulaire
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $motif = trim($_POST['motif'] ?? '');
    
    if(empty($motif)) {
        $error = "Le motif de rejet est obligatoire";
    } else {
        if($demande->rejeter($_SESSION['user_id'], $motif)) {
            $_SESSION['success'] = "Demande rejetée avec succès";
            header("Location: details.php?id=" . $demande_id);
            exit();
        } else {
            $error = "Erreur lors du rejet";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rejeter la demande #<?php echo $demande_id; ?> - Tecnova</title>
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
            max-width: 900px;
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

        .rejection-badge {
            background: linear-gradient(135deg, #6d6d6d, #8b8b8b);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 3px 10px rgba(109, 109, 109, 0.3);
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 20px;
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
            padding: 30px;
        }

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
        }

        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid;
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

        .warning-box {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            border: 2px solid #f0ad4e;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: start;
            gap: 15px;
        }

        .warning-box i {
            font-size: 32px;
            color: #8a6d3b;
            flex-shrink: 0;
        }

        .warning-box-content h3 {
            color: #8a6d3b;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .warning-box-content p {
            color: #856404;
            font-size: 14px;
            line-height: 1.6;
        }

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

        .form-label .required {
            color: #d9534f;
            font-size: 16px;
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

        .form-control.error {
            border-color: #d9534f;
        }

        .alert {
            background: #ffffff;
            border: 1px solid;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .alert-error {
            border-color: #d9534f;
            background: #fef0f0;
            color: #a94442;
        }

        .alert i {
            font-size: 20px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .btn {
            flex: 1;
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6d6d6d, #8b8b8b);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(109, 109, 109, 0.3);
        }

        .btn-secondary {
            background: #ffffff;
            color: #8b6b61;
            border: 2px solid #c28c8c;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
        }

        @media (max-width: 768px) {
            .container { padding-top: 90px; }
            
            .top-bar {
                height: 70px;
                padding: 0 15px;
            }
            
            .user-details { display: none; }
            
            .logo img { height: 40px; }
            
            .btn-group {
                flex-direction: column;
            }

            .info-row {
                flex-direction: column;
                gap: 8px;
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
                    <span class="user-role">Validateur</span>
                </div>
            </div>
        </div>

        <div class="top-bar-right">
            <div class="action-buttons">
                <a href="details.php?id=<?php echo $demande_id; ?>" class="btn btn-secondary" style="padding: 10px 18px;">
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

        <!-- Card de rejet -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-file-earmark-x-fill"></i>
                Formulaire de rejet
            </div>

            <div class="card-body">
                <?php if(isset($error)): ?>
                <div class="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?php echo $error; ?></span>
                </div>
                <?php endif; ?>

                <!-- Warning -->
                <div class="warning-box">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div class="warning-box-content">
                        <h3>Action irréversible</h3>
                        <p>Le rejet de cette demande est définitif. Le demandeur sera notifié et devra créer une nouvelle demande si nécessaire. Veuillez fournir un motif clair et détaillé pour justifier votre décision.</p>
                    </div>
                </div>

                <!-- Informations de la demande -->
                <div class="info-section">
                    <div class="info-row">
                        <span class="info-label">
                            <i class="bi bi-person"></i> Demandeur
                        </span>
                        <span class="info-value">
                            <?php echo htmlspecialchars($demande_data['demandeur_prenom'] . ' ' . $demande_data['demandeur_nom']); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">
                            <i class="bi bi-calendar"></i> Date
                        </span>
                        <span class="info-value">
                            <?php echo date('d/m/Y à H:i', strtotime($demande_data['date_creation'])); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">
                            <i class="bi bi-tag"></i> Type
                        </span>
                        <span class="info-value">
                            <?php echo htmlspecialchars($demande_data['type_besoin']); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">
                            <i class="bi bi-exclamation-triangle"></i> Urgence
                        </span>
                        <span class="info-value">
                            <span class="badge badge-<?php 
                                echo $demande_data['urgence'] == 'urgente' ? 'danger' : 
                                    ($demande_data['urgence'] == 'moyenne' ? 'warning' : 'success'); 
                            ?>">
                                <?php echo ucfirst($demande_data['urgence']); ?>
                            </span>
                        </span>
                    </div>
                </div>

                <!-- Description -->
                <div class="description-box">
                    <h3>
                        <i class="bi bi-file-text"></i>
                        Titre: <?php echo htmlspecialchars($demande_data['titre']); ?>
                    </h3>
                    <p><?php echo htmlspecialchars($demande_data['description']); ?></p>
                </div>

                <!-- Formulaire -->
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-chat-left-text"></i>
                            Motif du rejet
                            <span class="required">*</span>
                        </label>
                        <textarea name="motif" class="form-control <?php echo isset($error) ? 'error' : ''; ?>" 
                                  rows="5" required
                                  placeholder="Expliquez clairement les raisons du rejet de cette demande..."></textarea>
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-x-circle-fill"></i>
                            Confirmer le rejet
                        </button>
                        <a href="details.php?id=<?php echo $demande_id; ?>" class="btn btn-secondary">
                            <i class="bi bi-arrow-left-circle-fill"></i>
                            Annuler
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>