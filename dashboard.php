<?php
// Chemin: dashboard.php
// Design Tecnova - Version avec bouton messagerie dans actions

session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/Database.php';
require_once 'models/Demande.php';
require_once 'models/User.php';
require_once 'models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();
$demande = new Demande($db);

// Compter les messages non lus
$messageModel = new Message($db);
$unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);

// Statistiques
$stats = $demande->getStatistiques($_SESSION['user_id'], $_SESSION['role']);

// Statistiques avancées
$query_stats = "SELECT 
    COUNT(CASE WHEN urgence = 'urgente' AND statut = 'en_attente' THEN 1 END) as urgentes,
    COUNT(CASE WHEN DATE(date_creation) = CURDATE() THEN 1 END) as aujourdhui,
    COUNT(CASE WHEN DATE(date_creation) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as cette_semaine
FROM demandes";

if($_SESSION['role'] == 'demandeur') {
    $query_stats .= " WHERE demandeur_id = :user_id";
} elseif($_SESSION['role'] == 'validateur') {
    $query_stats .= " WHERE demandeur_id IN (SELECT id FROM users WHERE chef_id = :user_id)";
}

$stmt_stats = $db->prepare($query_stats);
if($_SESSION['role'] != 'admin') {
    $stmt_stats->bindParam(':user_id', $_SESSION['user_id']);
}
$stmt_stats->execute();
$stats_avancees = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// Messages
$success_message = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error_message = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

// Récupérer les demandes
if($_SESSION['role'] == 'demandeur') {
    $query = "SELECT d.*, t.libelle as type_besoin,
              d.signature_hash, d.signature_date, d.certificat_numero, d.statut
              FROM demandes d
              INNER JOIN types_besoins t ON d.type_besoin_id = t.id
              WHERE d.demandeur_id = :user_id
              ORDER BY d.date_creation DESC LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
} elseif($_SESSION['role'] == 'validateur') {
    $query = "SELECT d.*, 
              u.nom as demandeur_nom, u.prenom as demandeur_prenom,
              t.libelle as type_besoin,
              d.signature_hash, d.signature_date, d.certificat_numero, d.statut
              FROM demandes d
              INNER JOIN users u ON d.demandeur_id = u.id
              INNER JOIN types_besoins t ON d.type_besoin_id = t.id
              WHERE u.chef_id = :user_id AND d.statut = 'en_attente'
              ORDER BY CASE d.urgence WHEN 'urgente' THEN 1 WHEN 'moyenne' THEN 2 ELSE 3 END,
                       d.date_creation DESC LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
} else {
    $query = "SELECT d.*, 
              u.nom as demandeur_nom, u.prenom as demandeur_prenom,
              t.libelle as type_besoin,
              d.signature_hash, d.signature_date, d.certificat_numero, d.statut
              FROM demandes d
              INNER JOIN users u ON d.demandeur_id = u.id
              INNER JOIN types_besoins t ON d.type_besoin_id = t.id
              ORDER BY d.date_creation DESC LIMIT 10";
    $stmt = $db->prepare($query);
}

$stmt->execute();
$demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
/* ============================================
   DASHBOARD CSS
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
    background: url('assets/images/arriereplan.png') center center fixed;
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

/* Menu button */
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

/* User info */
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

/* Logo à droite */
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
   STATS CARDS
============================================ */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 20px;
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

.stat-card.primary { --accent: #c28c8c; }
.stat-card.warning { --accent: #f0ad4e; }
.stat-card.success { --accent: #5cb85c; }
.stat-card.danger { --accent: #d9534f; }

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

.stat-progress {
    height: 3px;
    background: #f0f0f0;
    border-radius: 2px;
    margin-top: 12px;
    overflow: hidden;
}

.stat-progress-bar {
    height: 100%;
    background: var(--accent);
    border-radius: 2px;
    transition: width 0.5s ease;
}

/* Secondary stats */
.secondary-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.secondary-stat {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}

.secondary-stat:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
}

.secondary-stat i { 
    font-size: 30px; 
    color: #c28c8c; 
}

.secondary-stat-value { 
    font-size: 26px; 
    font-weight: bold; 
    color: #333; 
    line-height: 1;
}

.secondary-stat-label { 
    font-size: 12px; 
    color: #666; 
    margin-top: 2px;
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

.alert-success { border-color: #5cb85c; background: #f0f9f0; color: #3d7a3d; }
.alert-warning { border-color: #f0ad4e; background: #fef9f0; color: #8a6d3b; }
.alert-error { border-color: #d9534f; background: #fef0f0; color: #a94442; }
.alert i { font-size: 22px; }

/* ============================================
   TABLE
============================================ */

.table-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e0e0e0;
}

.table-header h2 {
    font-size: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #333;
    font-weight: 600;
    margin: 0;
}

.table-responsive { overflow-x: auto; }

table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 8px;
}

th {
    text-align: left;
    padding: 10px 12px;
    font-size: 12px;
    color: #666;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

td {
    padding: 14px 12px;
    background: #f8f9fa;
    border-top: 1px solid #e0e0e0;
    border-bottom: 1px solid #e0e0e0;
    color: #333;
    font-size: 13px;
}

td:first-child { border-left: 1px solid #e0e0e0; border-radius: 8px 0 0 8px; }
td:last-child { border-right: 1px solid #e0e0e0; border-radius: 0 8px 8px 0; }
tr:hover td { background: #f0f0f0; }

/* Badges */
.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    border: 1px solid;
}

.badge-primary { background: rgba(194, 140, 140, 0.15); border-color: rgba(194, 140, 140, 0.4); color: #8b6b61; }
.badge-warning { background: rgba(240, 173, 78, 0.15); border-color: rgba(240, 173, 78, 0.4); color: #8a6d3b; }
.badge-success { background: rgba(92, 184, 92, 0.15); border-color: rgba(92, 184, 92, 0.4); color: #3d7a3d; }
.badge-danger { background: rgba(217, 83, 79, 0.15); border-color: rgba(217, 83, 79, 0.4); color: #a94442; }
.badge-info { background: rgba(91, 192, 222, 0.15); border-color: rgba(91, 192, 222, 0.4); color: #31708f; }
.badge-secondary { background: rgba(108, 117, 125, 0.15); border-color: rgba(108, 117, 125, 0.4); color: #555; }

.btn-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 1px solid #c28c8c;
    background: #ffffff;
    color: #8b6b61;
    text-decoration: none;
}

.btn-icon:hover {
    transform: scale(1.08);
    background: #f0e6e6;
}

.empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #999;
}

.empty-state i { font-size: 60px; margin-bottom: 18px; opacity: 0.3; color: #ccc; }
.empty-state h3 { color: #666; font-size: 18px; }

/* ============================================
   RESPONSIVE
============================================ */

@media (max-width: 1200px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}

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
    
    .stats-grid { 
        grid-template-columns: 1fr; 
        gap: 12px; 
    }
    
    .secondary-stats { 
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
            <!-- Menu Button avec Badge -->
            <div class="menu-btn" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
                <?php if($unread_count > 0): ?>
                    <span class="menu-badge"><?php echo $unread_count > 9 ? '9+' : $unread_count; ?></span>
                <?php endif; ?>
            </div>

            <!-- User info -->
            <div class="user-info">
                <div class="user-avatar">
                    <?php 
                    $avatar_path = 'assets/images/avatars/' . $_SESSION['user_id'] . '.jpg';
                    if(file_exists($avatar_path)): 
                    ?>
                        <img src="<?php echo $avatar_path; ?>" alt="Avatar">
                    <?php elseif(isset($_SESSION['avatar']) && !empty($_SESSION['avatar']) && file_exists($_SESSION['avatar'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['avatar']); ?>" alt="Avatar">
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
                    <span class="user-role">
                        <?php 
                        if($_SESSION['role'] == 'validateur') echo 'Validateur';
                        elseif($_SESSION['role'] == 'admin') echo 'Administrateur';
                        else echo 'Demandeur';
                        ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="top-bar-right">
            <div class="action-buttons">
                <?php if($_SESSION['role'] == 'demandeur'): ?>
                <a href="demandes/creer.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i>
                    Créer une demande
                </a>
                <?php endif; ?>
                <a href="profil.php" class="btn btn-secondary">
                    <i class="bi bi-person"></i>
                    Mon profil
                </a>
            </div>
            
            <!-- Logo Tecnova -->
            <div class="logo-container">
                <div class="logo">
                    <img src="assets/images/logo.png" alt="Tecnova Logo">
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar avec Messages -->
    <aside class="sidebar" id="sidebar">
        <!-- SECTION MESSAGES -->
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

            <a href="messages/index.php" class="btn-view-all-messages">
                <i class="bi bi-envelope-open"></i> Voir tous les messages
            </a>
        </div>

        <div style="margin: 20px; border-top: 1px solid rgba(0,0,0,0.1);"></div>

        <!-- LIENS NAVIGATION -->
        <a href="dashboard.php" class="sidebar-link active">
            <i class="bi bi-house-door"></i>
            <span>Tableau de bord</span>
        </a>
        
        <?php if($_SESSION['role'] == 'demandeur'): ?>
        <a href="demandes/creer.php" class="sidebar-link">
            <i class="bi bi-plus-circle"></i>
            <span>Nouvelle demande</span>
        </a>
        <a href="demandes/mes_demandes.php" class="sidebar-link">
            <i class="bi bi-file-text"></i>
            <span>Mes demandes</span>
        </a>
        <?php endif; ?>
        
        <?php if($_SESSION['role'] == 'validateur'): ?>
        <a href="demandes/a_valider.php" class="sidebar-link">
            <i class="bi bi-check-circle"></i>
            <span>À valider</span>
        </a>
        <?php endif; ?>
        
        <?php if($_SESSION['role'] == 'admin'): ?>
        <a href="admin/utilisateurs.php" class="sidebar-link">
            <i class="bi bi-people"></i>
            <span>Utilisateurs</span>
        </a>
        <a href="admin/demandes.php" class="sidebar-link">
            <i class="bi bi-folder"></i>
            <span>Toutes les demandes</span>
        </a>
        <a href="admin/types_besoins.php" class="sidebar-link">
            <i class="bi bi-tags"></i>
            <span>Types de besoins</span>
        </a>
        <a href="admin/predictions.php" class="sidebar-link">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Prédictions</span>
        </a>
        <a href="admin/statistiques.php" class="sidebar-link">
            <i class="bi bi-graph-up"></i>
            <span>Statistiques</span>
        </a>
        <?php endif; ?>
        
        <div style="margin: 20px 0; border-top: 1px solid rgba(0, 0, 0, 0.1);"></div>
        
        <a href="profil.php" class="sidebar-link">
            <i class="bi bi-person"></i>
            <span>Mon profil</span>
        </a>
        <a href="notifications.php" class="sidebar-link">
            <i class="bi bi-bell"></i>
            <span>Notifications</span>
        </a>
        
        <a href="logout.php" class="sidebar-link">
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
                <i class="bi bi-speedometer2"></i>
                Tableau de bord
            </h1>
            <p>Vue d'ensemble de vos demandes et activités</p>
        </div>

        <!-- Messages d'alerte -->
        <?php if($success_message): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i>
            <div>
                <strong>Succès !</strong>
                <p><?php echo $success_message; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if($error_message): ?>
        <div class="alert alert-error">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Erreur !</strong>
                <p><?php echo $error_message; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if($stats_avancees['urgentes'] > 0 && $_SESSION['role'] != 'demandeur'): ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Attention !</strong>
                <p>Vous avez <strong><?php echo $stats_avancees['urgentes']; ?></strong> demande(s) urgente(s) en attente.</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats grid -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-label">Total des demandes</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: 100%;"></div>
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-clock"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['en_attente'] ?? 0; ?></div>
                <div class="stat-label">En attente</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: <?php echo ($stats['total'] > 0 ? ($stats['en_attente']/$stats['total'])*100 : 0); ?>%;"></div>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['validee'] ?? 0; ?></div>
                <div class="stat-label">Validées</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: <?php echo ($stats['total'] > 0 ? ($stats['validee']/$stats['total'])*100 : 0); ?>%;"></div>
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['rejetee'] ?? 0; ?></div>
                <div class="stat-label">Rejetées</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: <?php echo ($stats['total'] > 0 ? ($stats['rejetee']/$stats['total'])*100 : 0); ?>%;"></div>
                </div>
            </div>
        </div>

        <!-- Secondary stats -->
        <div class="secondary-stats">
            <div class="secondary-stat">
                <i class="bi bi-calendar-check"></i>
                <div>
                    <div class="secondary-stat-label">Aujourd'hui</div>
                    <div class="secondary-stat-value"><?php echo $stats_avancees['aujourdhui']; ?></div>
                </div>
            </div>
            <div class="secondary-stat">
                <i class="bi bi-calendar-week"></i>
                <div>
                    <div class="secondary-stat-label">Cette semaine</div>
                    <div class="secondary-stat-value"><?php echo $stats_avancees['cette_semaine']; ?></div>
                </div>
            </div>
            <div class="secondary-stat">
                <i class="bi bi-exclamation-triangle"></i>
                <div>
                    <div class="secondary-stat-label">Urgentes</div>
                    <div class="secondary-stat-value"><?php echo $stats_avancees['urgentes']; ?></div>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="table-card">
            <div class="table-header">
                <h2>
                    <i class="bi bi-list-task"></i>
                    <?php 
                    if($_SESSION['role'] == 'demandeur') echo 'Mes dernières demandes';
                    elseif($_SESSION['role'] == 'validateur') echo 'Demandes à valider';
                    else echo 'Dernières demandes';
                    ?>
                </h2>
                <a href="<?php 
                    if($_SESSION['role'] == 'demandeur') echo 'demandes/mes_demandes.php';
                    elseif($_SESSION['role'] == 'validateur') echo 'demandes/a_valider.php';
                    else echo 'admin/demandes.php';
                ?>" class="btn btn-secondary">
                    Voir tout <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <?php if(count($demandes) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Titre</th>
                            <?php if($_SESSION['role'] != 'demandeur'): ?>
                            <th>Demandeur</th>
                            <?php endif; ?>
                            <th>Type</th>
                            <th>Urgence</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($demandes as $row): ?>
                        <tr>
                            <td>
                                <strong style="color: #c28c8c;">#<?php echo $row['id']; ?></strong>
                                <?php if(!empty($row['signature_hash']) && $row['statut'] == 'validee'): ?>
                                <br><span class="badge badge-info">
                                    <i class="bi bi-shield-check"></i> Signée
                                </span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['titre']); ?></td>
                            <?php if($_SESSION['role'] != 'demandeur'): ?>
                            <td>
                                <small style="color: #999;">
                                    <?php echo htmlspecialchars($row['demandeur_prenom'] . ' ' . $row['demandeur_nom']); ?>
                                </small>
                            </td>
                            <?php endif; ?>
                            <td>
                                <span class="badge badge-secondary">
                                    <?php echo htmlspecialchars($row['type_besoin']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $row['urgence'] == 'urgente' ? 'danger' : 
                                        ($row['urgence'] == 'moyenne' ? 'warning' : 'success'); 
                                ?>">
                                    <?php echo ucfirst($row['urgence']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $statut_class = [
                                    'en_attente' => 'warning',
                                    'validee' => 'success',
                                    'rejetee' => 'danger'
                                ];
                                $statut_icon = [
                                    'en_attente' => 'clock',
                                    'validee' => 'check-circle',
                                    'rejetee' => 'x-circle'
                                ];
                                ?>
                                <span class="badge badge-<?php echo $statut_class[$row['statut']] ?? 'secondary'; ?>">
                                    <i class="bi bi-<?php echo $statut_icon[$row['statut']] ?? 'circle'; ?>"></i>
                                    <?php echo ucfirst(str_replace('_', ' ', $row['statut'])); ?>
                                </span>
                            </td>
                            <td>
                                <small style="color: #999;">
                                    <?php echo date('d/m/Y', strtotime($row['date_creation'])); ?>
                                </small>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <a href="demandes/details.php?id=<?php echo $row['id']; ?>" 
                                       class="btn-icon" title="Voir détails">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="demandes/messagerie.php?id=<?php echo $row['id']; ?>" 
   class="btn-icon" title="Messagerie">
    <i class="bi bi-chat-dots"></i>
</a>
                                    <?php if($_SESSION['role']=='validateur' && $row['statut']=='en_attente'): ?>
                                    <a href="demandes/valider.php?id=<?php echo $row['id']; ?>" 
                                       class="btn-icon" title="Valider">
                                        <i class="bi bi-check"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h3>Aucune demande</h3>
                <p>Il n'y a aucune demande à afficher pour le moment.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // Close alerts
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => alert.style.display = 'none', 5000);
        });

        // MESSAGERIE: Charger les messages récents
        function loadRecentMessages() {
            fetch('ajax/get_recent_messages.php')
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
                                <a href="demandes/details.php?id=${msg.demande_id}" 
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

        // Charger au démarrage et recharger périodiquement
        document.addEventListener('DOMContentLoaded', function() {
            loadRecentMessages();
            setInterval(loadRecentMessages, 30000); // Toutes les 30 secondes
        });
    </script>
</body>
</html>