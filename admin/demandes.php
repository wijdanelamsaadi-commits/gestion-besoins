<?php
// Chemin: admin/demandes.php
// Page de gestion des demandes pour administrateur - Style unifié

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';

$database = Database::getInstance();
$db = $database->getConnection();
$demande = new Demande($db);

// Filtre statut (optionnel)
$filtre_statut = isset($_GET['statut']) ? $_GET['statut'] : '';
$filtre_urgence = isset($_GET['urgence']) ? $_GET['urgence'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Récupérer les demandes
if (!empty($search)) {
    $stmt = $demande->search($search);
} else {
    $stmt = $demande->read();
}
$demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Appliquer les filtres côté PHP si nécessaire
if (!empty($filtre_statut)) {
    $demandes = array_filter($demandes, function($d) use ($filtre_statut) {
        return $d['statut'] === $filtre_statut;
    });
}

if (!empty($filtre_urgence)) {
    $demandes = array_filter($demandes, function($d) use ($filtre_urgence) {
        return $d['urgence'] === $filtre_urgence;
    });
}

// Statistiques globales
$stats = $demande->getStatistiques(null, 'admin');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des demandes - Admin - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
/* ============================================
   ADMIN DEMANDES CSS - Style unifié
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
    flex: 0 0 auto;
}

/* Zone centrale pour le bouton Accueil */
.top-bar-center {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
}

/* Logo à droite */
.top-bar-right {
    display: flex;
    align-items: center;
    gap: 15px;
    flex: 0 0 auto;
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
}

.menu-btn:hover {
    background: white;
    transform: scale(1.05);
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

./* ✅ FORÇAGE TOTAL DE LA TAILLE DU LOGO */

.logo-container {
    position: fixed;
    top: 10px;
    right: 20px;
    z-index: 999999;
}

.logo-container img {
    height: 60px !important;
    max-height: 60px !important;
    width: auto !important;
    max-width: 150px !important;
    object-fit: contain !important;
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
    color: var(--accent);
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

/* ============================================
   FILTER SECTION
============================================ */

.filter-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.filter-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    color: #8b6b61;
}

.filter-header i {
    font-size: 20px;
}

.filter-header h3 {
    font-size: 16px;
    font-weight: 600;
    margin: 0;
}

.filter-row {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto auto;
    gap: 12px;
    align-items: end;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-size: 13px;
    color: #666;
    margin-bottom: 6px;
    font-weight: 500;
}

.form-input,
.form-select {
    padding: 10px 14px;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    font-size: 13px;
    background: #f8f9fa;
    color: #333;
    transition: all 0.3s ease;
}

.form-input:hover,
.form-input:focus,
.form-select:hover,
.form-select:focus {
    border-color: #c28c8c;
    background: #fff;
    outline: none;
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
    margin-bottom: 30px;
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
    margin: 0;
    font-weight: 600;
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

.badge-primary { 
    background: rgba(194, 140, 140, 0.15); 
    border-color: rgba(194, 140, 140, 0.4); 
    color: #8b6b61; 
}

.badge-warning { 
    background: rgba(240, 173, 78, 0.15); 
    border-color: rgba(240, 173, 78, 0.4); 
    color: #8a6d3b; 
}

.badge-success { 
    background: rgba(92, 184, 92, 0.15); 
    border-color: rgba(92, 184, 92, 0.4); 
    color: #3d7a3d; 
}

.badge-danger { 
    background: rgba(217, 83, 79, 0.15); 
    border-color: rgba(217, 83, 79, 0.4); 
    color: #a94442; 
}

.badge-info { 
    background: rgba(91, 192, 222, 0.15); 
    border-color: rgba(91, 192, 222, 0.4); 
    color: #31708f; 
}

.badge-secondary { 
    background: rgba(108, 117, 125, 0.15); 
    border-color: rgba(108, 117, 125, 0.4); 
    color: #555; 
}

/* ============================================
   BUTTON ICONS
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
    color: #a94442;
}

.btn-icon.danger:hover {
    background: #f8d7da;
}

/* ============================================
   EMPTY STATE
============================================ */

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
    margin-bottom: 8px;
    font-size: 18px;
}

/* ============================================
   RESPONSIVE
============================================ */

@media (max-width: 1200px) {
    .stats-grid { 
        grid-template-columns: repeat(2, 1fr); 
    }
    
    .filter-row { 
        grid-template-columns: 1fr 1fr; 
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
    
    .top-bar-center {
        flex: 0 0 auto;
    }
    
    .filter-row { 
        grid-template-columns: 1fr; 
    }
    
    .stats-grid { 
        grid-template-columns: 1fr; 
        gap: 12px; 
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
            <span>Gestion des demandes</span>
        </div>

        <!-- Page title -->
        <div class="page-title">
            <h1>
                <i class="bi bi-folder-open"></i>
                Gestion des demandes
            </h1>
            <p>Vue complète de toutes les demandes du système</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['total'] ?? 0 ?></div>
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
                <div class="stat-value"><?= $stats['en_attente'] ?? 0 ?></div>
                <div class="stat-label">En attente</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: <?= ($stats['total'] > 0 ? ($stats['en_attente']/$stats['total'])*100 : 0) ?>%;"></div>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['validee'] ?? 0 ?></div>
                <div class="stat-label">Validées</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: <?= ($stats['total'] > 0 ? ($stats['validee']/$stats['total'])*100 : 0) ?>%;"></div>
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['rejetee'] ?? 0 ?></div>
                <div class="stat-label">Rejetées</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: <?= ($stats['total'] > 0 ? ($stats['rejetee']/$stats['total'])*100 : 0) ?>%;"></div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filter-card">
            <div class="filter-header">
                <i class="bi bi-funnel"></i>
                <h3>Filtrer et rechercher</h3>
            </div>
            <form method="GET">
                <div class="filter-row">
                    <div class="form-group">
                        <label>Rechercher</label>
                        <input type="text" name="search" class="form-input" 
                               placeholder="Titre, description..." 
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="form-group">
                        <label>Statut</label>
                        <select class="form-select" name="statut">
                            <option value="">Tous</option>
                            <option value="en_attente" <?= $filtre_statut==='en_attente'?'selected':'' ?>>En attente</option>
                            <option value="en_validation" <?= $filtre_statut==='en_validation'?'selected':'' ?>>En validation</option>
                            <option value="validee" <?= $filtre_statut==='validee'?'selected':'' ?>>Validée</option>
                            <option value="rejetee" <?= $filtre_statut==='rejetee'?'selected':'' ?>>Rejetée</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Urgence</label>
                        <select class="form-select" name="urgence">
                            <option value="">Toutes</option>
                            <option value="urgente" <?= $filtre_urgence==='urgente'?'selected':'' ?>>Urgente</option>
                            <option value="moyenne" <?= $filtre_urgence==='moyenne'?'selected':'' ?>>Moyenne</option>
                            <option value="faible" <?= $filtre_urgence==='faible'?'selected':'' ?>>Faible</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Rechercher
                    </button>
                    <a href="demandes.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>

        <!-- Tableau des demandes -->
        <div class="table-card">
            <div class="table-header">
                <h2>
                    <i class="bi bi-list-task"></i>
                    Liste des demandes (<?= count($demandes) ?>)
                </h2>
                <button onclick="window.print()" class="btn btn-secondary">
                    <i class="bi bi-printer"></i> Imprimer
                </button>
            </div>

            <?php if (count($demandes) > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Titre</th>
                                <th>Demandeur</th>
                                <th>Service</th>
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
                                    <strong style="color: #c28c8c;">#<?= $row['id'] ?></strong>
                                    <?php if(!empty($row['signature_hash'])): ?>
                                    <br><span class="badge badge-info">
                                        <i class="bi bi-shield-check"></i> Signée
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" 
                                         title="<?= htmlspecialchars($row['titre']) ?>">
                                        <?= htmlspecialchars($row['titre']) ?>
                                    </div>
                                </td>
                                <td>
                                    <small style="color: #666;">
                                        <?= htmlspecialchars($row['demandeur_prenom'] . ' ' . $row['demandeur_nom']) ?>
                                    </small>
                                </td>
                                <td>
                                    <small style="color: #666;">
                                        <?= htmlspecialchars($row['service']) ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge badge-secondary">
                                        <?= htmlspecialchars($row['type_besoin']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $row['urgence'] == 'urgente' ? 'danger' : 
                                            ($row['urgence'] == 'moyenne' ? 'warning' : 'success'); 
                                    ?>">
                                        <?= ucfirst($row['urgence']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $statut_class = [
                                        'en_attente' => 'warning',
                                        'en_validation' => 'info',
                                        'validee' => 'success',
                                        'rejetee' => 'danger'
                                    ];
                                    $class = $statut_class[$row['statut']] ?? 'secondary';
                                    $label = str_replace('_', ' ', $row['statut']);
                                    ?>
                                    <span class="badge badge-<?= $class ?>">
                                        <?= ucfirst($label) ?>
                                    </span>
                                </td>
                                <td>
                                    <small style="color: #999;">
                                        <?= date('d/m/Y', strtotime($row['date_creation'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <a href="../demandes/details.php?id=<?= $row['id'] ?>" 
                                           class="btn-icon" 
                                           title="Voir détails">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if($row['statut'] == 'en_attente'): ?>
                                        <a href="delete_demande.php?id=<?= $row['id'] ?>" 
                                           class="btn-icon danger" 
                                           title="Supprimer"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette demande ?')">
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
                    <h3>Aucune demande</h3>
                    <p>
                        <?php if(!empty($search)): ?>
                            Aucune demande ne correspond à votre recherche "<?= htmlspecialchars($search) ?>".
                        <?php elseif(!empty($filtre_statut) || !empty($filtre_urgence)): ?>
                            Aucune demande ne correspond aux filtres sélectionnés.
                        <?php else: ?>
                            Aucune demande n'a été créée pour le moment.
                        <?php endif; ?>
                    </p>
                    <a href="demandes.php" class="btn btn-primary" style="margin-top: 20px;">
                        <i class="bi bi-arrow-clockwise"></i> Réinitialiser les filtres
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }
    </script>
</body>
</html>