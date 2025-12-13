<?php
// Chemin: admin/types_besoins.php
// STYLE MODERNE UNIFIÉ AVEC DASHBOARD

session_start();

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();

// Compter les messages non lus
$messageModel = new Message($db);
$unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);

$success = '';
$error = '';

// Activer/désactiver la signature obligatoire
if (isset($_POST['toggle_signature'])) {
    $id = $_POST['type_id'];
    $nouveau_statut = $_POST['signature_actuelle'] == 1 ? 0 : 1;
    
    $query = "UPDATE types_besoins SET signature_obligatoire = :statut WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':statut', $nouveau_statut, PDO::PARAM_INT);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        $success = $nouveau_statut == 1 
            ? "Signature électronique activée avec succès !" 
            : "Signature électronique désactivée.";
    } else {
        $error = "Erreur lors de la mise à jour.";
    }
}

// Récupérer tous les types
$query = "SELECT * FROM types_besoins ORDER BY libelle";
$stmt = $db->prepare($query);
$stmt->execute();
$types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$total_types = count($types);
$types_actifs = count(array_filter($types, fn($t) => $t['actif'] == 1));
$types_signature = count(array_filter($types, fn($t) => $t['signature_obligatoire'] == 1));
$types_inactifs = $total_types - $types_actifs;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Types de Besoins - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
/* ============================================
   STYLE UNIFIÉ AVEC DASHBOARD
============================================ */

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
   TOP BAR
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

.btn {
    padding: 10px 18px;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

.btn-primary {
    background: linear-gradient(135deg, #8b6b61, #c28c8c);
    color: white;
    box-shadow: 0 2px 8px rgba(139, 107, 97, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(194, 140, 140, 0.4);
}

.btn-secondary {
    background: #ffffff;
    color: #8b6b61;
    border: 1px solid #c28c8c;
}

.btn-secondary:hover {
    background: #f8f9fa;
    transform: translateY(-1px);
}

.logo img {
    height: 50px;
    width: auto;
}

/* ============================================
   SIDEBAR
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

.sidebar.active {
    left: 0;
}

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

.sidebar-link:hover,
.sidebar-link.active {
    background: #f0e6e6;
    color: #8b6b61;
}

.sidebar-link i {
    font-size: 20px;
    width: 24px;
    text-align: center;
}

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

.overlay.active {
    display: block;
}

/* ============================================
   PAGE TITLE
============================================ */

.page-title {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.page-title h1 {
    font-size: 26px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 8px;
    font-weight: 600;
}

.page-title h1 i {
    color: #c28c8c;
    font-size: 30px;
}

.page-title p {
    color: #666;
    margin: 0;
    font-size: 14px;
}

/* ============================================
   ALERTS
============================================ */

.alert {
    background: #ffffff;
    border: 1px solid;
    border-radius: 12px;
    padding: 16px 20px;
    margin-bottom: 20px;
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
    font-size: 22px;
}

/* ============================================
   STATS CARDS
============================================ */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.stat-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 20px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--accent);
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.stat-card.primary {
    --accent: #c28c8c;
}

.stat-card.success {
    --accent: #5cb85c;
}

.stat-card.info {
    --accent: #667eea;
}

.stat-card.secondary {
    --accent: #6c757d;
}

.stat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.stat-icon {
    width: 45px;
    height: 45px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    background: #f8f9fa;
    color: #8b6b61;
}

.stat-value {
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 5px;
    color: #333;
    line-height: 1;
}

.stat-label {
    font-size: 13px;
    color: #666;
    font-weight: 500;
}

/* ============================================
   INFO BOX
============================================ */

.info-box {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #5bc0de;
    border-left: 4px solid #5bc0de;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.info-box h6 {
    color: #31708f;
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.info-box ul {
    margin: 0;
    padding-left: 20px;
    color: #666;
}

.info-box li {
    margin-bottom: 8px;
    font-size: 13px;
}

/* ============================================
   TYPE CARDS GRID
============================================ */

.types-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.type-card {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    border: 2px solid #e0e0e0;
    border-left: 4px solid #c28c8c;
    border-radius: 12px;
    padding: 20px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.type-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
    border-color: #c28c8c;
}

.type-card.signature-active {
    border-left-color: #667eea;
    border: 2px solid #667eea;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(102, 126, 234, 0.08));
}

.type-card-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 15px;
}

.type-card-title {
    font-size: 18px;
    font-weight: 600;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
}

.type-card-title i {
    color: #8b6b61;
    font-size: 22px;
}

.signature-badge {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 5px;
    animation: pulse-badge 2s infinite;
}

@keyframes pulse-badge {
    0%, 100% {
        transform: scale(1);
        box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.4);
    }
    50% {
        transform: scale(1.05);
        box-shadow: 0 0 0 8px rgba(102, 126, 234, 0);
    }
}

.type-card-description {
    color: #2c2c2c;
    font-size: 14px;
    margin-bottom: 15px;
    line-height: 1.6;
    font-weight: 400;
}

.type-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 2px solid #e0e0e0;
}

.type-card-status {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 700;
    border: 2px solid;
}

.status-actif {
    background: #d4edda;
    border-color: #5cb85c;
    color: #155724;
}

.status-inactif {
    background: #f8d7da;
    border-color: #d9534f;
    color: #721c24;
}

.btn-toggle {
    padding: 8px 16px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-toggle-on {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
}

.btn-toggle-on:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.btn-toggle-off {
    background: #f8f9fa;
    color: #666;
    border: 1px solid #e0e0e0;
}

.btn-toggle-off:hover {
    background: #e9ecef;
}

.type-card-note {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 2px solid #e0e0e0;
    font-size: 13px;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    gap: 6px;
    font-weight: 500;
}

.type-card-note i {
    color: #667eea;
    font-size: 16px;
}

.empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #999;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 12px;
    border: 1px solid #e0e0e0;
}

.empty-state i {
    font-size: 60px;
    margin-bottom: 18px;
    opacity: 0.3;
    color: #ccc;
}

.empty-state h3 {
    color: #666;
    font-size: 18px;
    margin-bottom: 8px;
}

/* ============================================
   RESPONSIVE
============================================ */

@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .container {
        padding-top: 90px;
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

    .stats-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .types-grid {
        grid-template-columns: 1fr;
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
                    <?php echo strtoupper(substr($_SESSION['prenom'], 0, 1) . substr($_SESSION['nom'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <div class="user-name">
                        <?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?>
                    </div>
                    <span class="user-role">Administrateur</span>
                </div>
            </div>
        </div>

        <div class="top-bar-right">
            <div class="action-buttons">
                <a href="../dashboard.php" class="btn btn-secondary">
                    <i class="bi bi-house-door"></i>
                    Tableau de bord
                </a>
            </div>

            <div class="logo">
                <img src="../assets/images/logo.png" alt="Tecnova Logo">
            </div>
        </div>
    </div>

  <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-section">
            <div class="sidebar-section-title">ADMINISTRATION</div>
        </div>

        <a href="../dashboard.php" class="sidebar-link">
            <i class="bi bi-house-door"></i>
            <span>Tableau de bord</span>
        </a>

        <a href="demandes.php" class="sidebar-link">
            <i class="bi bi-file-text"></i>
            <span>Toutes les demandes</span>
        </a>

        <a href="utilisateurs.php" class="sidebar-link active">
            <i class="bi bi-people"></i>
            <span>Utilisateurs</span>
        </a>

        <a href="types_besoins.php" class="sidebar-link">
            <i class="bi bi-tags"></i>
            <span>Types de besoins</span>
        </a>

        <a href="statistiques.php" class="sidebar-link">
            <i class="bi bi-graph-up"></i>
            <span>Statistiques</span>
        </a>

        <a href="predictions.php" class="sidebar-link">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Prédictions</span>
        </a>

        <div style="margin: 20px 0; border-top: 1px solid rgba(0, 0, 0, 0.1);"></div>

        <a href="../profil.php" class="sidebar-link">
            <i class="bi bi-person"></i>
            <span>Mon profil</span>
        </a>
        
        <a href="../notifications.php" class="sidebar-link">
            <i class="bi bi-bell"></i>
            <span>Notifications</span>
        </a>

        <a href="../logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Déconnexion</span>
        </a>
    </aside>
    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- Container principal -->
    <div class="container">
        <!-- Page Title -->
        <div class="page-title">
            <h1>
                <i class="bi bi-tags"></i>
                Gestion des Types de Besoins
            </h1>
            <p>Configuration de la signature électronique par type de besoin</p>
        </div>

        <!-- Messages -->
        <?php if($success): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i>
            <div>
                <strong>Succès !</strong>
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if($error): ?>
        <div class="alert alert-error">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Erreur !</strong>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-tags"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $total_types; ?></div>
                <div class="stat-label">Total types</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $types_actifs; ?></div>
                <div class="stat-label">Types actifs</div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $types_signature; ?></div>
                <div class="stat-label">Avec signature</div>
            </div>

            <div class="stat-card secondary">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $types_inactifs; ?></div>
                <div class="stat-label">Types inactifs</div>
            </div>
        </div>

        <!-- Info Box -->
        <div class="info-box">
            <h6>
                <i class="bi bi-info-circle-fill"></i>
                À propos de la signature électronique
            </h6>
            <ul>
                <li>Les demandes avec signature obligatoire génèrent une empreinte SHA-256 unique</li>
                <li>Un certificat numérique est créé automatiquement pour chaque signature</li>
                <li>L'intégrité des données est garantie et vérifiable à tout moment</li>
                <li>Toutes les signatures sont tracées (adresse IP, date/heure, utilisateur)</li>
            </ul>
        </div>

        <!-- Types Grid -->
        <?php if(count($types) > 0): ?>
        <div class="types-grid">
            <?php foreach($types as $type): ?>
            <div class="type-card <?php echo $type['signature_obligatoire'] == 1 ? 'signature-active' : ''; ?>">
                <div class="type-card-header">
                    <h3 class="type-card-title">
                        <i class="bi bi-tag-fill"></i>
                        <?php echo htmlspecialchars($type['libelle']); ?>
                    </h3>
                    <?php if($type['signature_obligatoire'] == 1): ?>
                    <span class="signature-badge">
                        <i class="bi bi-shield-check"></i>
                        Signée
                    </span>
                    <?php endif; ?>
                </div>

                <?php if(!empty($type['description'])): ?>
                <p class="type-card-description">
                    <?php echo htmlspecialchars($type['description']); ?>
                </p>
                <?php endif; ?>

                <div class="type-card-footer">
                    <span class="type-card-status status-<?php echo $type['actif'] == 1 ? 'actif' : 'inactif'; ?>">
                        <?php echo $type['actif'] == 1 ? 'Actif' : 'Inactif'; ?>
                    </span>

                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="type_id" value="<?php echo $type['id']; ?>">
                        <input type="hidden" name="signature_actuelle" value="<?php echo $type['signature_obligatoire']; ?>">
                        
                        <?php if($type['signature_obligatoire'] == 1): ?>
                            <button type="submit" 
                                    name="toggle_signature" 
                                    class="btn-toggle btn-toggle-off"
                                    onclick="return confirm('Désactiver la signature électronique pour ce type de besoin ?')">
                                <i class="bi bi-shield-x"></i>
                                Désactiver
                            </button>
                        <?php else: ?>
                            <button type="submit" 
                                    name="toggle_signature" 
                                    class="btn-toggle btn-toggle-on">
                                <i class="bi bi-shield-check"></i>
                                Activer
                            </button>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if($type['signature_obligatoire'] == 1): ?>
                <div class="type-card-note">
                    <i class="bi bi-fingerprint"></i>
                    Toutes les demandes de ce type seront signées électroniquement
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h3>Aucun type de besoin</h3>
            <p>Il n'y a aucun type de besoin configuré. Ajoutez-en via la base de données.</p>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // Close alerts automatiquement après 5 secondes
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.style.display = 'none', 500);
            }, 5000);
        });
    </script>
</body>
</html>