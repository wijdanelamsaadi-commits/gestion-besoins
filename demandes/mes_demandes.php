<?php
// Chemin: demandes/mes_demandes.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'demandeur') {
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

$stmt = $demande->readByUser($_SESSION['user_id']);
$toutes_demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques sur toutes les demandes
$stats_total = count($toutes_demandes);
$stats_en_attente = count(array_filter($toutes_demandes, fn($d) => $d['statut'] === 'en_attente'));
$stats_validee = count(array_filter($toutes_demandes, fn($d) => $d['statut'] === 'validee'));
$stats_rejetee = count(array_filter($toutes_demandes, fn($d) => $d['statut'] === 'rejetee'));

// Filtres
$filtre_statut = isset($_GET['statut']) ? $_GET['statut'] : '';
$demandes = $toutes_demandes;

if (!empty($filtre_statut)) {
    $demandes = array_filter($toutes_demandes, function($d) use ($filtre_statut) {
        return $d['statut'] === $filtre_statut;
    });
    $demandes = array_values($demandes); // Réindexer le tableau
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes demandes - Tecnova</title>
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

/* ============================================
   FILTER CARD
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

.filter-row {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 15px;
    align-items: end;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
    font-size: 14px;
}

select {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: #f8f9fa;
    color: #333;
}

select:focus {
    outline: none;
    border-color: #c28c8c;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(194, 140, 140, 0.1);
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
    margin-bottom: 25px;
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

.btn-icon.warning {
    border-color: #f0ad4e;
    color: #8a6d3b;
}

.btn-icon.warning:hover {
    background: #fef9f0;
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
    margin-bottom: 10px;
}

/* ============================================
   INFO BOX
============================================ */

.info-box {
    background: rgba(194, 140, 140, 0.1);
    border: 1px solid rgba(194, 140, 140, 0.3);
    border-left: 4px solid #c28c8c;
    border-radius: 10px;
    padding: 20px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.info-item {
    display: flex;
    gap: 12px;
}

.info-item i {
    color: #c28c8c;
    font-size: 20px;
    flex-shrink: 0;
}

.info-item strong {
    display: block;
    color: #333;
    margin-bottom: 3px;
    font-size: 14px;
}

.info-item p {
    margin: 0;
    font-size: 13px;
    color: #666;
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

    .filter-row {
        grid-template-columns: 1fr;
    }

    .sidebar {
        width: 300px;
        left: -300px;
    }

    .action-buttons {
        flex-direction: column;
        gap: 5px;
    }

    .btn {
        padding: 8px 14px;
        font-size: 12px;
    }
}

@media print {
    .top-bar, .sidebar, .overlay, .filter-card, .info-box {
        display: none !important;
    }

    .container {
        padding-top: 20px;
    }

    body::before {
        display: none;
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
                    <span class="user-role">Demandeur</span>
                </div>
            </div>
        </div>

        <div class="top-bar-right">
            <div class="action-buttons">
                <a href="creer.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i>
                    Nouvelle demande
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
        <a href="../dashboard.php" class="sidebar-link">
            <i class="bi bi-house-door"></i>
            <span>Tableau de bord</span>
        </a>
        
        <a href="creer.php" class="sidebar-link">
            <i class="bi bi-plus-circle"></i>
            <span>Nouvelle demande</span>
        </a>
        
        <a href="mes_demandes.php" class="sidebar-link active">
            <i class="bi bi-file-text"></i>
            <span>Mes demandes</span>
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
        <!-- Page Title -->
        <div class="page-title">
            <div class="page-title-left">
                <h1>
                    <i class="bi bi-file-earmark-text"></i>
                    Mes demandes
                </h1>
                <p>Consultez et gérez toutes vos demandes personnelles</p>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_total ?></div>
                <div class="stat-label">Total</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-clock"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_en_attente ?></div>
                <div class="stat-label">En attente</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_validee ?></div>
                <div class="stat-label">Validées</div>
            </div>

            <div class="stat-card danger">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_rejetee ?></div>
                <div class="stat-label">Rejetées</div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-card">
            <form method="GET">
                <div class="filter-row">
                    <div>
                        <label for="statut">Filtrer par statut</label>
                        <select id="statut" name="statut" onchange="this.form.submit()">
                            <option value="">Tous les statuts</option>
                            <option value="en_attente" <?= $filtre_statut==='en_attente'?'selected':'' ?>>En attente</option>
                            <option value="en_validation" <?= $filtre_statut==='en_validation'?'selected':'' ?>>En validation</option>
                            <option value="validee" <?= $filtre_statut==='validee'?'selected':'' ?>>Validée</option>
                            <option value="rejetee" <?= $filtre_statut==='rejetee'?'selected':'' ?>>Rejetée</option>
                            <option value="en_traitement" <?= $filtre_statut==='en_traitement'?'selected':'' ?>>En traitement</option>
                            <option value="traitee" <?= $filtre_statut==='traitee'?'selected':'' ?>>Traitée</option>
                        </select>
                    </div>
                    <a href="mes_demandes.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i>
                        Réinitialiser
                    </a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="table-card">
            <div class="table-header">
                <h2>
                    <i class="bi bi-list-ul"></i>
                    Historique de mes demandes (<?= count($demandes) ?>)
                </h2>
                <button class="btn btn-secondary" onclick="window.print()">
                    <i class="bi bi-printer"></i>
                    Imprimer
                </button>
            </div>

            <?php if (count($demandes) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Titre</th>
                            <th>Type</th>
                            <th>Urgence</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($demandes as $row): ?>
                        <tr>
                            <td><strong style="color: #c28c8c;">#<?= $row['id'] ?></strong></td>
                            <td>
                                <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" 
                                     title="<?= htmlspecialchars($row['titre']) ?>">
                                    <?= htmlspecialchars($row['titre']) ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-secondary">
                                    <?= htmlspecialchars($row['type_besoin']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?= $row['urgence'] == 'urgente' ? 'danger' : ($row['urgence'] == 'moyenne' ? 'warning' : 'success') ?>">
                                    <?= ucfirst($row['urgence']) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $statut_class = [
                                    'en_attente' => 'warning',
                                    'en_validation' => 'info',
                                    'validee' => 'success',
                                    'rejetee' => 'danger',
                                    'en_traitement' => 'primary',
                                    'traitee' => 'secondary'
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
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 8px; justify-content: center;">
                                    <a href="details.php?id=<?= $row['id'] ?>" class="btn-icon" title="Voir">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($row['statut'] == 'en_attente'): ?>
                                    <a href="modifier.php?id=<?= $row['id'] ?>" class="btn-icon warning" title="Modifier">
                                        <i class="bi bi-pencil"></i>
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
                <h3>Aucune demande trouvée</h3>
                <p>
                    <?php if(!empty($filtre_statut)): ?>
                        Aucune demande avec le statut "<?= ucfirst(str_replace('_', ' ', $filtre_statut)) ?>".
                        <br><br>
                        <a href="mes_demandes.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i>
                            Voir toutes mes demandes
                        </a>
                    <?php else: ?>
                        Vous n'avez pas encore créé de demande.
                        <br><br>
                       
                    <?php endif; ?>
                </p>
            </div>
            <?php endif; ?>
        </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }
    </script>
</body>
</html>