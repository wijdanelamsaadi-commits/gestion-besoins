<?php
// Chemin: demandes/nouvelle.php
// Design Tecnova - Style Dashboard unifié

session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'demandeur') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';
require_once '../models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();

$success = '';
$error = '';

// Compter les messages non lus
$messageModel = new Message($db);
$unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);

// Récupérer les types de besoins
$query = "SELECT id, libelle FROM types_besoins WHERE actif = 1 ORDER BY libelle";
$stmt = $db->prepare($query);
$stmt->execute();
$types_besoins = $stmt->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $demande = new Demande($db);
        $demande->demandeur_id = $_SESSION['user_id'];
        $demande->type_besoin_id = $_POST['type_besoin_id'] ?? null;
        $demande->titre = trim($_POST['titre'] ?? '');
        $demande->description = trim($_POST['description'] ?? '');
        $demande->urgence = $_POST['urgence'] ?? 'moyenne';
        
        if (empty($demande->titre) || empty($demande->description) || empty($demande->type_besoin_id)) {
            $error = "Veuillez remplir tous les champs obligatoires.";
        }
        
        if (empty($error) && $demande->create()) {
            // Gérer les pièces jointes
            if(isset($_FILES['pieces_jointes']) && !empty($_FILES['pieces_jointes']['name'][0])) {
                $upload_dir = '../uploads/';
                if(!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $total_files = count($_FILES['pieces_jointes']['name']);
                for($i = 0; $i < $total_files; $i++) {
                    if($_FILES['pieces_jointes']['error'][$i] == 0) {
                        $filename = time() . '_' . $i . '_' . basename($_FILES['pieces_jointes']['name'][$i]);
                        $filepath_db = 'uploads/' . $filename;
                        $filepath_fs = $upload_dir . $filename;
                        
                        if(move_uploaded_file($_FILES['pieces_jointes']['tmp_name'][$i], $filepath_fs)) {
                            $query_file = "INSERT INTO pieces_jointes (demande_id, nom_fichier, chemin_fichier, taille, type_mime) 
                                           VALUES (:demande_id, :nom, :chemin, :taille, :type)";
                            $stmt_file = $db->prepare($query_file);
                            $stmt_file->execute([
                                ':demande_id' => $demande->id,
                                ':nom' => $_FILES['pieces_jointes']['name'][$i],
                                ':chemin' => $filepath_db,
                                ':taille' => $_FILES['pieces_jointes']['size'][$i],
                                ':type' => $_FILES['pieces_jointes']['type'][$i]
                            ]);
                        }
                    }
                }
            }
            
            // Notification chef
            if(!empty($_SESSION['chef_id'])) {
                $query_notif = "INSERT INTO notifications (user_id, demande_id, message, type) 
                                VALUES (:user_id, :demande_id, :message, 'nouvelle_demande')";
                $stmt_notif = $db->prepare($query_notif);
                $stmt_notif->execute([
                    ':user_id' => $_SESSION['chef_id'],
                    ':demande_id' => $demande->id,
                    ':message' => "Nouvelle demande #" . $demande->id . " de " . $_SESSION['prenom'] . " " . $_SESSION['nom']
                ]);
            }
            
            $success = "Demande créée avec succès !";
            header("refresh:2;url=../dashboard.php");
        } else if (empty($error)) {
            $error = "Erreur lors de la création de la demande.";
        }
    } catch(Exception $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle demande - Tecnova</title>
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
           FORM CARD
        ============================================ */

        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }

        .form-header h1 {
            font-size: 28px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }

        .form-header h1 i {
            color: #c28c8c;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
            font-size: 14px;
        }

        label .required {
            color: #d9534f;
        }

        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f8f9fa;
            color: #333;
        }

        input[type="text"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #c28c8c;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(194, 140, 140, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed #e0e0e0;
            border-radius: 10px;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        input[type="file"]:hover {
            border-color: #c28c8c;
            background: #ffffff;
        }

        .btn {
            padding: 12px 28px;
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
            border: 1px solid #c28c8c;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #e0e0e0;
        }

        /* ============================================
           ALERTS
        ============================================ */

        .alert {
            background: #ffffff;
            border: 1px solid;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: start;
            gap: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .alert-success {
            border-color: #5cb85c;
            background: #f0f9f0;
            color: #3d7a3d;
        }

        .alert-error {
            border-color: #d9534f;
            background: #fef0f0;
            color: #a94442;
        }

        .alert i {
            font-size: 24px;
            flex-shrink: 0;
        }

        .alert-content {
            flex: 1;
        }

        .alert strong {
            display: block;
            margin-bottom: 5px;
        }

        .info-box {
            background: rgba(194, 140, 140, 0.1);
            border: 1px solid rgba(194, 140, 140, 0.3);
            border-left: 4px solid #c28c8c;
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
            display: flex;
            gap: 15px;
        }

        .info-box i {
            color: #8b6b61;
            font-size: 24px;
            flex-shrink: 0;
        }

        .info-box strong {
            display: block;
            margin-bottom: 5px;
            color: #8b6b61;
        }

        /* ============================================
           RESPONSIVE
        ============================================ */

        @media (max-width: 768px) {
            .container { padding-top: 90px; }
            
            .top-bar {
                height: 70px;
                padding: 0 15px;
            }
            
            .user-details { display: none; }
            
            .logo img { height: 40px; }
            
            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }
            
            .btn { 
                padding: 8px 14px; 
                font-size: 12px; 
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }

            .form-card {
                padding: 25px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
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
                        <?php 
                        $heure = date('H');
                        if($heure < 12) echo "Bonjour";
                        elseif($heure < 18) echo "Bon après-midi";
                        else echo "Bonsoir";
                        ?>, <?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?> 
                    </div>
                    <span class="user-role">Demandeur</span>
                </div>
            </div>
        </div>

        <div class="top-bar-right">
            <div class="action-buttons">
                <a href="../dashboard.php" class="btn btn-secondary">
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

    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <div class="container">
        <?php if($success): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i>
            <div class="alert-content">
                <strong>Succès !</strong>
                <p><?php echo $success; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if($error): ?>
        <div class="alert alert-error">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div class="alert-content">
                <strong>Erreur !</strong>
                <p><?php echo $error; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="form-card">
            <div class="form-header">
                <h1>
                    <i class="bi bi-plus-circle"></i>
                    Nouvelle demande
                </h1>
            </div>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="type_besoin_id">
                            Type de besoin <span class="required">*</span>
                        </label>
                        <select id="type_besoin_id" name="type_besoin_id" required>
                            <option value="">Sélectionnez un type</option>
                            <?php foreach($types_besoins as $type): ?>
                                <option value="<?php echo $type['id']; ?>">
                                    <?php echo htmlspecialchars($type['libelle']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="urgence">
                            Urgence <span class="required">*</span>
                        </label>
                        <select id="urgence" name="urgence" required>
                            <option value="faible">Faible</option>
                            <option value="moyenne" selected>Moyenne</option>
                            <option value="urgente">Urgente</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="titre">
                        Titre de la demande <span class="required">*</span>
                    </label>
                    <input type="text" id="titre" name="titre" 
                           placeholder="Ex: Besoin d'un nouvel ordinateur portable" required>
                </div>

                <div class="form-group">
                    <label for="description">
                        Description détaillée <span class="required">*</span>
                    </label>
                    <textarea id="description" name="description" 
                              placeholder="Décrivez votre besoin en détail..." required></textarea>
                </div>

                <div class="form-group">
                    <label for="pieces_jointes">
                        Pièces jointes (optionnel)
                    </label>
                    <input type="file" id="pieces_jointes" name="pieces_jointes[]" multiple>
                    <small style="color: #666; display: block; margin-top: 8px;">
                        <i class="bi bi-info-circle"></i> Vous pouvez joindre plusieurs fichiers
                    </small>
                </div>

                <div class="info-box">
                    <i class="bi bi-shield-check"></i>
                    <div>
                        <strong>À propos de la signature électronique</strong>
                        <p style="margin: 0; color: #666; font-size: 14px;">
                            Votre demande sera automatiquement signée électroniquement (certificat SHA-256) 
                            lorsque votre chef la validera. Cette signature garantit l'authenticité et la traçabilité.
                        </p>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="../dashboard.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i>
                        Annuler
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i>
                        Créer la demande
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        function loadRecentMessages() {
            fetch('../ajax/get_recent_messages.php')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('messagesContainer');
                    
                    if (data.success && data.messages && data.messages.length > 0) {
                        let html = '';
                        
                        data.messages.forEach(msg => {
                            const isUnread = !msg.lu;
                            const timeAgo = formatTimeAgo(msg.date_envoi);
                            
                            let contentPreview = '';
                            if (msg.message) {
                                contentPreview = escapeHtml(msg.message.substring(0, 60));
                                if (msg.message.length > 60) contentPreview += '...';
                            } else if (msg.audio_fichier) {
                                contentPreview = '🎤 Message vocal';
                            } else if (msg.piece_jointe) {
                                contentPreview = '📎 Fichier joint';
                            } else {
                                contentPreview = 'Message';
                            }
                            
                            html += `
                                <a href="../demandes/details.php?id=${msg.demande_id}" 
                                   class="message-preview ${isUnread ? 'unread' : ''}">
                                    <div class="message-preview-header">
                                        <div class="message-sender">
                                            <i class="bi bi-person-circle"></i>
                                            ${escapeHtml(msg.expediteur_prenom)} ${escapeHtml(msg.expediteur_nom)}
                                        </div>
                                        <div class="message-time">${timeAgo}</div>
                                    </div>
                                    <div class="message-content">
                                        ${contentPreview}
                                    </div>
                                    <div class="message-demande">
                                        <i class="bi bi-folder2"></i> Demande #${msg.demande_id}
                                    </div>
                                </a>
                            `;
                        });
                        
                        container.innerHTML = html;
                        updateMenuBadge(data.unread_count);
                        
                    } else {
                        container.innerHTML = `
                            <div class="messages-empty">
                                <i class="bi bi-chat-dots"></i>
                                <p>Aucun message récent</p>
                            </div>
                        `;
                        updateMenuBadge(0);
                    }
                })
                .catch(error => {
                    console.error('Erreur chargement messages:', error);
                    document.getElementById('messagesContainer').innerHTML = `
                        <div class="messages-empty">
                            <i class="bi bi-exclamation-triangle"></i>
                            <p>Erreur de chargement</p>
                        </div>
                    `;
                });
        }

        function updateMenuBadge(count) {
            const menuBtn = document.querySelector('.menu-btn');
            let badge = menuBtn.querySelector('.menu-badge');
            
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'menu-badge';
                    menuBtn.appendChild(badge);
                }
                badge.textContent = count > 9 ? '9+' : count;
            } else {
                if (badge) {
                    badge.remove();
                }
            }
        }

        function formatTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);
            const diffHours = Math.floor(diffMs / 3600000);
            const diffDays = Math.floor(diffMs / 86400000);
            
            if (diffMins < 1) return 'À l\'instant';
            if (diffMins < 60) return `Il y a ${diffMins} min`;
            if (diffHours < 24) return `Il y a ${diffHours}h`;
            if (diffDays < 7) return `Il y a ${diffDays}j`;
            
            return date.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' });
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        document.addEventListener('DOMContentLoaded', function() {
            loadRecentMessages();
            setInterval(loadRecentMessages, 30000);
        });
    </script>
</body>
</html>