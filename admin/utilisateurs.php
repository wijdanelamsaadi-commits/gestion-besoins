<?php
// Chemin: admin/utilisateurs.php
// STYLE MODERNE UNIFIÉ AVEC DASHBOARD

session_start();

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/User.php';
require_once '../models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();
$user = new User($db);

// Compter les messages non lus
$messageModel = new Message($db);
$unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);

// Messages
$success = '';
$error = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'created': $success = "Utilisateur créé avec succès !"; break;
        case 'updated': $success = "Utilisateur modifié avec succès !"; break;
        case 'deleted': $success = "Utilisateur supprimé avec succès !"; break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id': $error = "ID utilisateur invalide."; break;
        case 'selfdelete': $error = "Vous ne pouvez pas supprimer votre propre compte."; break;
        case 'notfound': $error = "Utilisateur introuvable."; break;
        case 'deletefailed': $error = "Échec de la suppression."; break;
    }
}

// Récupérer tous les utilisateurs
$stmt = $user->read();
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$total = count($utilisateurs);
$admins = count(array_filter($utilisateurs, fn($u) => strtolower($u['role']) == 'admin'));
$validateurs = count(array_filter($utilisateurs, fn($u) => strtolower($u['role']) == 'validateur'));
$demandeurs = count(array_filter($utilisateurs, fn($u) => strtolower($u['role']) == 'demandeur'));
$actifs = count(array_filter($utilisateurs, fn($u) => $u['statut'] == 'actif'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - Tecnova</title>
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
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.page-title-left h1 {
    font-size: 26px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 8px;
    font-weight: 600;
}

.page-title-left h1 i {
    color: #c28c8c;
    font-size: 30px;
}

.page-title-left p {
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

.stat-card.danger {
    --accent: #d9534f;
}

.stat-card.info {
    --accent: #5bc0de;
}

.stat-card.success {
    --accent: #5cb85c;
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
   SEARCH BAR
============================================ */

.search-bar {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 15px 20px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.search-bar i {
    font-size: 20px;
    color: #8b6b61;
}

.search-bar input {
    flex: 1;
    border: none;
    outline: none;
    font-size: 14px;
    background: transparent;
}

.search-bar input::placeholder {
    color: #999;
}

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

.table-responsive {
    overflow-x: auto;
}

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

td:first-child {
    border-left: 1px solid #e0e0e0;
    border-radius: 8px 0 0 8px;
}

td:last-child {
    border-right: 1px solid #e0e0e0;
    border-radius: 0 8px 8px 0;
}

tr:hover td {
    background: #f0f0f0;
}

.user-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-cell-avatar {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    background: linear-gradient(135deg, #8b6b61, #c28c8c);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 13px;
}

/* ============================================
   BADGES
============================================ */

.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    border: 1px solid;
}

.badge-admin {
    background: rgba(217, 83, 79, 0.15);
    border-color: rgba(217, 83, 79, 0.4);
    color: #a94442;
}

.badge-validateur {
    background: rgba(91, 192, 222, 0.15);
    border-color: rgba(91, 192, 222, 0.4);
    color: #31708f;
}

.badge-demandeur {
    background: rgba(108, 117, 125, 0.15);
    border-color: rgba(108, 117, 125, 0.4);
    color: #555;
}

.badge-actif {
    background: rgba(92, 184, 92, 0.15);
    border-color: rgba(92, 184, 92, 0.4);
    color: #3d7a3d;
}

.badge-inactif {
    background: rgba(108, 117, 125, 0.15);
    border-color: rgba(108, 117, 125, 0.4);
    color: #555;
}

/* ============================================
   BUTTONS
============================================ */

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

.btn-icon.danger {
    border-color: #d9534f;
    color: #d9534f;
}

.btn-icon.danger:hover {
    background: #fef0f0;
}

.empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #999;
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

    .page-title {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .sidebar {
        width: 300px;
        left: -300px;
    }

    .table-responsive {
        overflow-x: scroll;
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
                <a href="add_user.php" class="btn btn-primary">
                    <i class="bi bi-person-plus"></i>
                    Ajouter un utilisateur
                </a>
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
            <div class="page-title-left">
                <h1>
                    <i class="bi bi-people"></i>
                    Gestion des Utilisateurs
                </h1>
                <p>Administrez les comptes utilisateurs de l'application</p>
            </div>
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
                        <i class="bi bi-people"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $total; ?></div>
                <div class="stat-label">Total utilisateurs</div>
            </div>

            <div class="stat-card danger">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $admins; ?></div>
                <div class="stat-label">Administrateurs</div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-clipboard-check"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $validateurs; ?></div>
                <div class="stat-label">Validateurs</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $actifs; ?></div>
                <div class="stat-label">Comptes actifs</div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="search-bar">
            <i class="bi bi-search"></i>
            <input type="text" id="searchInput" placeholder="Rechercher un utilisateur par nom, email, rôle...">
        </div>

        <!-- Table -->
        <div class="table-card">
            <div class="table-header">
                <h2>
                    <i class="bi bi-list-ul"></i>
                    Liste des utilisateurs (<?php echo $total; ?>)
                </h2>
            </div>

            <?php if(count($utilisateurs) > 0): ?>
            <div class="table-responsive">
                <table id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Utilisateur</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Service</th>
                            <th>Chef</th>
                            <th>Statut</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($utilisateurs as $u): ?>
                        <tr>
                            <td><strong style="color: #c28c8c;">#<?php echo $u['id']; ?></strong></td>
                            <td>
                                <div class="user-cell">
                                    <div class="user-cell-avatar">
                                        <?php echo strtoupper(substr($u['prenom'], 0, 1) . substr($u['nom'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?></strong>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo strtolower($u['role']); ?>">
                                    <?php echo ucfirst($u['role']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($u['service']); ?></td>
                            <td>
                                <?php 
                                if(isset($u['chef_nom']) && $u['chef_nom']) {
                                    echo '<small style="color: #666;">' . htmlspecialchars($u['chef_prenom'] . ' ' . $u['chef_nom']) . '</small>';
                                } else {
                                    echo '<span style="color: #999;">-</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $u['statut']; ?>">
                                    <?php echo ucfirst($u['statut']); ?>
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 8px; justify-content: center;">
                                    <a href="edit_user.php?id=<?php echo $u['id']; ?>" 
                                       class="btn-icon" 
                                       title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if($u['id'] != $_SESSION['user_id']): ?>
                                    <a href="delete_user.php?id=<?php echo $u['id']; ?>" 
                                       class="btn-icon danger" 
                                       title="Supprimer"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                        <i class="bi bi-trash"></i>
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
                <h3>Aucun utilisateur</h3>
                <p>Il n'y a aucun utilisateur à afficher pour le moment.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // Recherche en temps réel
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('#usersTable tbody tr');
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchValue) ? '' : 'none';
            });
        });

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