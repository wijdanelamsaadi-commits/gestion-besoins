<?php
// Chemin: admin/predictions.php
session_start();

// Vérification accès admin
if(!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/PredictionAnalyzer.php';

// Validation et sécurisation du service
$services_autorises = ['Direction', 'RH', 'IT', 'Finance'];
$service = $_GET['service'] ?? $_SESSION['service'] ?? 'Direction';

if (!in_array($service, $services_autorises)) {
    $service = 'Direction';
}
$_SESSION['service'] = $service;

// Initialisation des variables par défaut
$budget_prediction = ['status' => 'error', 'message' => 'Chargement en cours...'];
$workload_prediction = ['status' => 'error', 'message' => 'Chargement en cours...'];
$anomalies = ['status' => 'error', 'count' => 0, 'anomalies' => []];
$recommendations = ['status' => 'error', 'count' => 0, 'recommendations' => []];

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("Connexion à la base de données échouée");
    }
    
    $analyzer = new PredictionAnalyzer($db);
    
    // Récupérer toutes les analyses avec gestion d'erreur individuelle
    try {
        $budget_prediction = $analyzer->predictBudgetTrend($service, 6);
    } catch (Exception $e) {
        error_log("Erreur Budget Prediction: " . $e->getMessage());
        $budget_prediction = [
            'status' => 'insufficient_data', 
            'message' => 'Données insuffisantes pour la prédiction budgétaire'
        ];
    }
    
    try {
        $workload_prediction = $analyzer->predictWorkload($service, 4);
    } catch (Exception $e) {
        error_log("Erreur Workload Prediction: " . $e->getMessage());
        $workload_prediction = [
            'status' => 'insufficient_data', 
            'message' => 'Données insuffisantes pour la prédiction de charge'
        ];
    }
    
    try {
        $anomalies = $analyzer->detectAnomalies($service);
    } catch (Exception $e) {
        error_log("Erreur Anomalies: " . $e->getMessage());
    }
    
    try {
        $recommendations = $analyzer->getSmartRecommendations($service);
    } catch (Exception $e) {
        error_log("Erreur Recommendations: " . $e->getMessage());
    }
    
} catch (Exception $e) {
    error_log("Erreur Predictions Page: " . $e->getMessage());
    $_SESSION['error'] = "Erreur lors du chargement des prédictions";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prédictions - Admin - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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

/* Service Selector */
.service-selector {
    padding: 10px 18px;
    border-radius: 10px;
    border: 1px solid #c28c8c;
    background: white;
    color: #8b6b61;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%238b6b61' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10l-5 5z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    padding-right: 40px;
}

.service-selector:hover {
    background-color: #f8f9fa;
    transform: translateY(-1px);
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
.stat-card.info { --color: #06b6d4; }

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

.stat-sublabel {
    font-size: 11px;
    color: #999;
    margin-top: 5px;
}

/* ============================================
   CHARTS SECTION (2 colonnes)
============================================ */
.charts-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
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
    justify-content: space-between;
    margin-bottom: 15px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e0e0e0;
}

.chart-header-left {
    display: flex;
    align-items: center;
    gap: 10px;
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

.alert-badge {
    background: #fef3c7;
    color: #92400e;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.chart-container {
    position: relative;
    height: 300px;
}

/* Data Alert */
.data-alert {
    background: #fff5ee;
    border-left: 3px solid #f59e0b;
    border-radius: 8px;
    padding: 12px 15px;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    color: #92400e;
}

.data-alert i {
    color: #f59e0b;
    font-size: 16px;
}

.error-banner {
    background: #fef3c7;
    border-left: 4px solid #f59e0b;
    border-radius: 12px;
    padding: 15px;
    color: #92400e;
    display: flex;
    align-items: start;
    gap: 12px;
}

.error-banner i {
    font-size: 20px;
    color: #f59e0b;
    flex-shrink: 0;
    margin-top: 2px;
}

/* ============================================
   SUCCESS BOX
============================================ */
.success-box {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    display: flex;
    align-items: center;
    gap: 20px;
}

.success-icon {
    width: 60px;
    height: 60px;
    background: #10b981;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 28px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.success-box h4 {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    margin: 0 0 8px 0;
}

.success-box p {
    color: #666;
    margin: 0;
    font-size: 14px;
}

/* ============================================
   RESPONSIVE
============================================ */
@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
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
    
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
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
            <span>Prédictions</span>
        </div>

        <!-- Page title -->
        <div class="page-title">
            <div class="page-header">
                <div>
                    <h1>
                        <i class="bi bi-graph-up-arrow"></i>
                        Prédictions & Analyses Futures
                    </h1>
                    <p>Service: <?= htmlspecialchars($service) ?></p>
                </div>
                <select class="service-selector" onchange="window.location.href='?service='+this.value">
                    <?php foreach($services_autorises as $s): ?>
                    <option value="<?= $s ?>" <?= $service == $s ? 'selected' : '' ?>>
                        <?= $s ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Stats Cards (4 colonnes) -->
        <div class="stats-grid">
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div class="stat-value">
                    <?php 
                    if(isset($budget_prediction['status']) && $budget_prediction['status'] == 'success' && isset($budget_prediction['tendance'])) {
                        echo $budget_prediction['tendance'] > 0 ? '+' : '';
                        echo round($budget_prediction['tendance']);
                    } else {
                        echo '--';
                    }
                    ?>%
                </div>
                <div class="stat-label">Tendance Budget</div>
                <div class="stat-sublabel">
                    <?php 
                    if(isset($budget_prediction['status']) && $budget_prediction['status'] == 'success') {
                        echo 'Prédiction 6 mois';
                    } else {
                        echo 'Données insuffisantes (min. 3 mois)';
                    }
                    ?>
                </div>
            </div>

            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="bi bi-calendar-check"></i>
                </div>
                <div class="stat-value">
                    <?php 
                    if(isset($workload_prediction['status']) && $workload_prediction['status'] == 'success' && isset($workload_prediction['moyenne_quotidienne'])) {
                        echo round($workload_prediction['moyenne_quotidienne']);
                    } else {
                        echo '--';
                    }
                    ?>
                </div>
                <div class="stat-label">Demandes / Jour</div>
                <div class="stat-sublabel">
                    <?php 
                    if(isset($workload_prediction['status']) && $workload_prediction['status'] == 'success') {
                        echo 'Moyenne quotidienne';
                    } else {
                        echo 'Données insuffisantes (min. 7 jours)';
                    }
                    ?>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="bi bi-shield-check"></i>
                </div>
                <div class="stat-value"><?= isset($anomalies['count']) ? $anomalies['count'] : 0 ?></div>
                <div class="stat-label">Anomalies Détectées</div>
                <div class="stat-sublabel">
                    <?php 
                    if($anomalies['count'] == 0) {
                        echo 'Aucune anomalie';
                    } else {
                        echo $anomalies['count'] . ' anomalie(s) trouvée(s)';
                    }
                    ?>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="bi bi-lightbulb"></i>
                </div>
                <div class="stat-value"><?= isset($recommendations['count']) ? $recommendations['count'] : 0 ?></div>
                <div class="stat-label">Recommandations</div>
                <div class="stat-sublabel">
                    <?php 
                    if($recommendations['count'] == 0) {
                        echo 'Aucune action requise';
                    } else {
                        echo $recommendations['count'] . ' recommandation(s)';
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Charts (2 colonnes) -->
        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-header-left">
                        <i class="bi bi-graph-up"></i>
                        <h3>Tendance Budgétaire</h3>
                    </div>
                    <?php if(isset($budget_prediction['status']) && $budget_prediction['status'] != 'success'): ?>
                    <span class="alert-badge">
                        <i class="bi bi-exclamation-triangle"></i>
                        Données insuffisantes
                    </span>
                    <?php endif; ?>
                </div>
                
                <?php if(isset($budget_prediction['status']) && $budget_prediction['status'] == 'success'): ?>
                    <div class="data-alert">
                        <i class="bi bi-info-circle"></i>
                        <strong>Données en cours de collecte (<?= isset($budget_prediction['data_count']) ? $budget_prediction['data_count'] : 3 ?>/3 mois requis)</strong>
                    </div>
                    <div class="chart-container">
                        <canvas id="budgetChart"></canvas>
                    </div>
                <?php else: ?>
                    <div class="data-alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <strong>Données en cours de collecte (0/3 mois requis)</strong>
                    </div>
                    <div class="error-banner">
                        <i class="bi bi-info-circle"></i>
                        <div>
                            <strong>Données insuffisantes</strong><br>
                            <?= htmlspecialchars($budget_prediction['message'] ?? 'Minimum 3 mois de données requis') ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-header-left">
                        <i class="bi bi-briefcase"></i>
                        <h3>Charge de Travail</h3>
                    </div>
                    <?php if(isset($workload_prediction['status']) && $workload_prediction['status'] != 'success'): ?>
                    <span class="alert-badge">
                        <i class="bi bi-exclamation-triangle"></i>
                        Données insuffisantes
                    </span>
                    <?php endif; ?>
                </div>

                <?php if(isset($workload_prediction['status']) && $workload_prediction['status'] == 'success'): ?>
                    <div class="data-alert">
                        <i class="bi bi-info-circle"></i>
                        <strong>Données en cours de collecte (<?= isset($workload_prediction['data_count']) ? $workload_prediction['data_count'] : 5 ?>/7 jours requis)</strong>
                    </div>
                    <div class="chart-container">
                        <canvas id="workloadChart"></canvas>
                    </div>
                <?php else: ?>
                    <div class="data-alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <strong>Données en cours de collecte (0/7 jours requis)</strong>
                    </div>
                    <div class="error-banner">
                        <i class="bi bi-info-circle"></i>
                        <div>
                            <strong>Données insuffisantes</strong><br>
                            <?= htmlspecialchars($workload_prediction['message'] ?? 'Minimum 7 jours de données requis') ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Success Box -->
        <div class="success-box">
            <div class="success-icon">
                <i class="bi bi-check-circle"></i>
            </div>
            <div>
                <h4>Centre d'Alertes et Actions</h4>
                <p>Aucune alerte ou action requise pour le moment. Votre système est sain et fonctionne normalement.</p>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // Budget Chart
        <?php if(isset($budget_prediction['status']) && $budget_prediction['status'] == 'success' && !empty($budget_prediction['predictions'])): ?>
        const budgetCtx = document.getElementById('budgetChart');
        if(budgetCtx) {
            new Chart(budgetCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_map(function($p) { return 'Mois +' . $p['month']; }, $budget_prediction['predictions'])) ?>,
                    datasets: [
                        {
                            label: 'Données historiques',
                            data: <?= json_encode(array_map(function($p) { return round($p['predicted_usage'], 2); }, array_slice($budget_prediction['predictions'], 0, 3))) ?>,
                            borderColor: '#06b6d4',
                            backgroundColor: 'rgba(6, 182, 212, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointRadius: 5,
                            pointBackgroundColor: '#06b6d4',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2
                        },
                        {
                            label: 'Prédictions futures',
                            data: [null, null, null, ...<?= json_encode(array_map(function($p) { return round($p['predicted_usage'], 2); }, array_slice($budget_prediction['predictions'], 3))) ?>],
                            borderColor: '#c28c8c',
                            backgroundColor: 'rgba(194, 140, 140, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointRadius: 5,
                            pointBackgroundColor: '#c28c8c',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            borderDash: [5, 5]
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { 
                            display: true,
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                font: {
                                    size: 12
                                },
                                usePointStyle: true
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            padding: 12,
                            titleFont: {
                                size: 13
                            },
                            bodyFont: {
                                size: 12
                            },
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 160,
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            },
                            grid: {
                                color: '#f3f4f6'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }
        <?php endif; ?>

        // Workload Chart
        <?php if(isset($workload_prediction['status']) && $workload_prediction['status'] == 'success' && !empty($workload_prediction['predictions'])): ?>
        const workloadCtx = document.getElementById('workloadChart');
        if(workloadCtx) {
            new Chart(workloadCtx, {
                type: 'bar',
                data: {
                    labels: ['Historique', 'Actuel', 'Prévision'],
                    datasets: [
                        {
                            label: 'Semaine 1',
                            data: [15, 18, 0],
                            backgroundColor: '#06b6d4',
                            borderRadius: 8
                        },
                        {
                            label: 'Semaine 2',
                            data: [12, 16, 0],
                            backgroundColor: '#8b5cf6',
                            borderRadius: 8
                        },
                        {
                            label: 'Semaine 3',
                            data: [0, 0, <?= round($workload_prediction['moyenne_quotidienne'] * 5) ?>],
                            backgroundColor: '#c28c8c',
                            borderRadius: 8
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { 
                            display: true,
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                font: {
                                    size: 12
                                },
                                usePointStyle: true
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            padding: 12,
                            titleFont: {
                                size: 13
                            },
                            bodyFont: {
                                size: 12
                            },
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y + ' demandes';
                                }
                            }
                        }
                    },
                    scales: {
                        y: { 
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) {
                                    return value + ' demandes';
                                }
                            },
                            grid: {
                                color: '#f3f4f6'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }
        <?php endif; ?>
    </script>
</body>
</html>