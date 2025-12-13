<?php
// Chemin: admin/statistiques.php

session_start();

// Vérifier l'authentification admin
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';

$database = Database::getInstance();
$db = $database->getConnection();
$demande = new Demande($db);

// STATISTIQUES GÉNÉRALES
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
    SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as validee,
    SUM(CASE WHEN statut = 'rejetee' THEN 1 ELSE 0 END) as rejetee,
    SUM(CASE WHEN statut = 'traitee' THEN 1 ELSE 0 END) as traitee,
    SUM(CASE WHEN urgence = 'urgente' THEN 1 ELSE 0 END) as urgente,
    SUM(CASE WHEN urgence = 'moyenne' THEN 1 ELSE 0 END) as moyenne,
    SUM(CASE WHEN urgence = 'faible' THEN 1 ELSE 0 END) as faible
FROM demandes";
$stmt = $db->query($stats_query);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// STATISTIQUES PAR TYPE DE BESOIN
$types_query = "SELECT 
    t.libelle,
    COUNT(d.id) as nombre
FROM types_besoins t
LEFT JOIN demandes d ON t.id = d.type_besoin_id
GROUP BY t.id, t.libelle
ORDER BY nombre DESC";
$stmt_types = $db->query($types_query);
$stats_types = $stmt_types->fetchAll(PDO::FETCH_ASSOC);

// STATISTIQUES PAR SERVICE
$services_query = "SELECT 
    u.service,
    COUNT(d.id) as nombre
FROM users u
LEFT JOIN demandes d ON u.id = d.demandeur_id
WHERE u.service IS NOT NULL AND u.service != ''
GROUP BY u.service
ORDER BY nombre DESC
LIMIT 10";
$stmt_services = $db->query($services_query);
$stats_services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);

// DEMANDES RÉCENTES (30 derniers jours)
$recentes_query = "SELECT 
    DATE(date_creation) as date,
    COUNT(*) as nombre
FROM demandes
WHERE date_creation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY DATE(date_creation)
ORDER BY date DESC
LIMIT 30";
$stmt_recentes = $db->query($recentes_query);
$stats_recentes = $stmt_recentes->fetchAll(PDO::FETCH_ASSOC);

// TOP 5 DEMANDEURS
$top_demandeurs_query = "SELECT 
    u.prenom,
    u.nom,
    u.service,
    COUNT(d.id) as nombre_demandes
FROM users u
INNER JOIN demandes d ON u.id = d.demandeur_id
GROUP BY u.id, u.prenom, u.nom, u.service
ORDER BY nombre_demandes DESC
LIMIT 5";
$stmt_top = $db->query($top_demandeurs_query);
$top_demandeurs = $stmt_top->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Admin - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
/* ============================================
   RESET & BASE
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
}

.menu-btn:hover {
    background: white;
    transform: scale(1.05);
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

.btn-secondary {
    background: #ffffff;
    color: #8b6b61;
    border: 1px solid #c28c8c;
}

.btn-secondary:hover {
    background: #f8f9fa;
    transform: translateY(-1px);
}

.logo-container img {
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

.sidebar::-webkit-scrollbar { 
    width: 6px; 
}

.sidebar::-webkit-scrollbar-track { 
    background: #f1f1f1; 
}

.sidebar::-webkit-scrollbar-thumb { 
    background: #c28c8c; 
    border-radius: 3px; 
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
   BREADCRUMB
============================================ */
.breadcrumb-nav {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 12px 20px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.breadcrumb-nav a {
    color: #8b6b61;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 14px;
    transition: color 0.3s ease;
}

.breadcrumb-nav a:hover {
    color: #c28c8c;
}

.breadcrumb-nav span {
    color: #999;
    font-size: 14px;
}

/* ============================================
   PAGE HEADER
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

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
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
   STATS CARDS (4 colonnes)
============================================ */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 30px;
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
    bottom: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--color);
}

.stat-card.primary { --color: #c28c8c; }
.stat-card.warning { --color: #f59e0b; }
.stat-card.success { --color: #10b981; }
.stat-card.danger { --color: #ef4444; }

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.stat-icon {
    width: 45px;
    height: 45px;
    border-radius: 10px;
    background: #f8f9fa;
    color: var(--color);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    margin-bottom: 10px;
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
   DETAIL SECTION (3 colonnes)
============================================ */
.detail-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 30px;
}

.detail-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.detail-card-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e0e0e0;
}

.detail-card-header i {
    font-size: 20px;
    color: #8b6b61;
}

.detail-card-header h3 {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin: 0;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f3f4f6;
}

.stat-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.stat-item-label {
    font-size: 14px;
    color: #6b7280;
}

.stat-item-value {
    font-size: 16px;
    font-weight: 600;
    color: #111827;
}

.stat-item-value.danger { color: #ef4444; }
.stat-item-value.warning { color: #f59e0b; }
.stat-item-value.success { color: #10b981; }

/* Progress bars */
.progress-bar-wrapper {
    margin-top: 8px;
}

.progress-bar-custom {
    height: 8px;
    background: #f3f4f6;
    border-radius: 4px;
    overflow: hidden;
    margin-top: 6px;
}

.progress-fill {
    height: 100%;
    border-radius: 4px;
    transition: width 0.5s ease;
}

.progress-fill.danger { background: #ef4444; }
.progress-fill.warning { background: #f59e0b; }
.progress-fill.success { background: #10b981; }
.progress-fill.primary { background: #c28c8c; }

/* ============================================
   CHARTS SECTION (2 colonnes)
============================================ */
.charts-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 15px;
    margin-bottom: 30px;
}

.chart-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.chart-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e0e0e0;
}

.chart-header i {
    font-size: 20px;
    color: #8b6b61;
}

.chart-header h3 {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin: 0;
}

.chart-container {
    position: relative;
    height: 300px;
}

/* ============================================
   TABLE SECTION
============================================ */
.table-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    margin-bottom: 30px;
}

.table-card-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e0e0e0;
}

.table-card-header i {
    font-size: 20px;
    color: #8b6b61;
}

.table-card-header h3 {
    font-size: 18px;
    font-weight: 600;
    color: #333;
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

.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
}

.badge-primary {
    background: rgba(194, 140, 140, 0.1);
    color: #8b6b61;
}

/* ============================================
   RESPONSIVE
============================================ */
@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .charts-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .container {
        padding-top: 90px;
        padding-left: 15px;
        padding-right: 15px;
    }
    
    .top-bar {
        height: 70px;
        padding: 0 15px;
    }
    
    .user-details {
        display: none;
    }
    
    .stats-grid {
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
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['prenom'], 0, 1) . substr($_SESSION['nom'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <div class="user-name">
                        <?= htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?>
                    </div>
                    <span class="user-role">Administrateur</span>
                </div>
            </div>
        </div>
        
        <div class="top-bar-right">
            <a href="../dashboard.php" class="btn btn-secondary">
                <i class="bi bi-house-door"></i>
                Tableau de bord
            </a>
            <div class="logo-container">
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


    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb-nav">
            <a href="../dashboard.php">
                <i class="bi bi-house-door"></i>
                Accueil
            </a>
            <span>/</span>
            <span>Administration</span>
            <span>/</span>
            <span>Statistiques</span>
        </div>

        <!-- Page title -->
        <div class="page-title">
            <div class="page-header">
                <div>
                    <h1>
                        <i class="bi bi-graph-up"></i>
                        Statistiques
                    </h1>
                    <p>Vue complète de toutes les demandes du système</p>
                </div>
                <button onclick="window.print()" class="btn btn-secondary">
                    <i class="bi bi-printer"></i> Imprimer
                </button>
            </div>
        </div>

        <!-- Stats Cards (4 colonnes) -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total des demandes</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="bi bi-clock"></i>
                </div>
                <div class="stat-value"><?= $stats['en_attente'] ?></div>
                <div class="stat-label">En attente</div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-value"><?= $stats['validee'] ?></div>
                <div class="stat-label">Validées</div>
            </div>

            <div class="stat-card danger">
                <div class="stat-icon">
                    <i class="bi bi-x-circle"></i>
                </div>
                <div class="stat-value"><?= $stats['rejetee'] ?></div>
                <div class="stat-label">Rejetées</div>
            </div>
        </div>

        <!-- Detail Cards (3 colonnes) -->
        <div class="detail-grid">
            <!-- Répartition par urgence -->
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="bi bi-exclamation-triangle"></i>
                    <h3>Répartition par urgence</h3>
                </div>
                <div class="stat-item">
                    <span class="stat-item-label">Urgente</span>
                    <span class="stat-item-value danger"><?= $stats['urgente'] ?></span>
                </div>
                <div class="progress-bar-wrapper">
                    <div class="progress-bar-custom">
                        <div class="progress-fill danger" style="width: <?= $stats['total'] > 0 ? ($stats['urgente']/$stats['total'])*100 : 0 ?>%;"></div>
                    </div>
                </div>
                
                <div class="stat-item">
                    <span class="stat-item-label">Moyenne</span>
                    <span class="stat-item-value warning"><?= $stats['moyenne'] ?></span>
                </div>
                <div class="progress-bar-wrapper">
                    <div class="progress-bar-custom">
                        <div class="progress-fill warning" style="width: <?= $stats['total'] > 0 ? ($stats['moyenne']/$stats['total'])*100 : 0 ?>%;"></div>
                    </div>
                </div>
                
                <div class="stat-item">
                    <span class="stat-item-label">Faible</span>
                    <span class="stat-item-value success"><?= $stats['faible'] ?></span>
                </div>
                <div class="progress-bar-wrapper">
                    <div class="progress-bar-custom">
                        <div class="progress-fill success" style="width: <?= $stats['total'] > 0 ? ($stats['faible']/$stats['total'])*100 : 0 ?>%;"></div>
                    </div>
                </div>
            </div>

            <!-- Top types de besoins -->
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="bi bi-tag"></i>
                    <h3>Top types de besoins</h3>
                </div>
                <?php 
                $top_types = array_slice($stats_types, 0, 5);
                foreach($top_types as $type): 
                ?>
                <div class="stat-item">
                    <span class="stat-item-label"><?= htmlspecialchars($type['libelle']) ?></span>
                    <span class="stat-item-value"><?= $type['nombre'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Top services -->
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="bi bi-building"></i>
                    <h3>Top services</h3>
                </div>
                <?php 
                $top_services = array_slice($stats_services, 0, 5);
                foreach($top_services as $service): 
                ?>
                <div class="stat-item">
                    <span class="stat-item-label"><?= htmlspecialchars($service['service']) ?></span>
                    <span class="stat-item-value"><?= $service['nombre'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Charts (2 colonnes) -->
        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <i class="bi bi-calendar-event"></i>
                    <h3>Évolution des demandes (30 derniers jours)</h3>
                </div>
                <div class="chart-container">
                    <canvas id="recentesChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <i class="bi bi-pie-chart"></i>
                    <h3>Répartition par statut</h3>
                </div>
                <div class="chart-container">
                    <canvas id="statutChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top demandeurs -->
        <div class="table-card">
            <div class="table-card-header">
                <i class="bi bi-trophy"></i>
                <h3>Top 5 des demandeurs</h3>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Rang</th>
                            <th>Nom</th>
                            <th>Service</th>
                            <th>Nombre de demandes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $rang = 1;
                        foreach($top_demandeurs as $demandeur): 
                        ?>
                        <tr>
                            <td><strong>#<?= $rang++ ?></strong></td>
                            <td><?= htmlspecialchars($demandeur['prenom'] . ' ' . $demandeur['nom']) ?></td>
                            <td>
                                <span class="badge badge-primary">
                                    <?= htmlspecialchars($demandeur['service']) ?>
                                </span>
                            </td>
                            <td><strong><?= $demandeur['nombre_demandes'] ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // --- Données PHP pour Chart.js ---
        const stats_data = <?php echo json_encode($stats); ?>;
        const stats_recentes_data = <?php echo json_encode($stats_recentes); ?>;

        // 1. Graphique: Répartition par statut (Doughnut Chart)
        const statut_ctx = document.getElementById('statutChart');
        if (statut_ctx) {
            new Chart(statut_ctx, {
                type: 'doughnut',
                data: {
                    labels: ['En attente', 'Validées', 'Rejetées', 'Traitées'],
                    datasets: [{
                        label: 'Nombre de demandes',
                        data: [stats_data.en_attente, stats_data.validee, stats_data.rejetee, stats_data.traitee],
                        backgroundColor: ['#f59e0b', '#10b981', '#ef4444', '#06b6d4'],
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        }
                    }
                }
            });
        }

        // 2. Graphique: Évolution des demandes récentes (Line Chart)
        const recentes_ctx = document.getElementById('recentesChart');
        if (recentes_ctx && stats_recentes_data.length > 0) {
            const dates = stats_recentes_data.map(item => item.date).reverse();
            const nombres = stats_recentes_data.map(item => item.nombre).reverse();

            new Chart(recentes_ctx, {
                type: 'line',
                data: {
                    labels: dates,
                    datasets: [{
                        label: 'Nouvelles demandes par jour',
                        data: nombres,
                        borderColor: '#c28c8c',
                        backgroundColor: 'rgba(194, 140, 140, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Nombre de demandes'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Date'
                            },
                            ticks: {
                                maxTicksLimit: 10 
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>