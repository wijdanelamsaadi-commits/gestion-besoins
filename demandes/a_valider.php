<?php
// Chemin: demandes/a_valider.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'validateur') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';

$database = Database::getInstance();
$db = $database->getConnection();
$demande = new Demande($db);

// Filtre statut (par défaut : en_attente)
$filtre_statut = isset($_GET['statut']) ? $_GET['statut'] : 'en_attente';

// Récupérer les demandes avec filtre
$stmt = $demande->readByValidateur($_SESSION['user_id'], $filtre_statut);
$demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques globales (toutes les demandes)
$stmt_all = $demande->readByValidateur($_SESSION['user_id'], null);
$toutes_demandes = $stmt_all->fetchAll(PDO::FETCH_ASSOC);

$stats_total = count($toutes_demandes);
$stats_en_attente = count(array_filter($toutes_demandes, fn($d) => $d['statut'] === 'en_attente'));
$stats_validee = count(array_filter($toutes_demandes, fn($d) => $d['statut'] === 'validee'));
$stats_rejetee = count(array_filter($toutes_demandes, fn($d) => $d['statut'] === 'rejetee'));

$roles = ['admin' => 'Administrateur', 'validateur' => 'Validateur', 'demandeur' => 'Demandeur'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes à valider - Tecnova</title>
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
}

/* ============================================
   TOP BAR - IDENTIQUE À PROFIL ET NOTIFICATIONS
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

button.menu-btn {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: white;
    border: 2px solid #8b6b61;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 24px;
    color: #8b6b61;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(139, 107, 97, 0.2);
}

button.menu-btn:hover {
    background: #8b6b61;
    color: white;
    transform: scale(1.05);
}

button.menu-btn:active {
    transform: scale(0.95);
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
    border: 1px solid #c28c8c;
}

.top-bar-right {
    display: flex;
    align-items: center;
    gap: 15px;
}

.logo-container img {
    height: 50px;
}

/* ============================================
   SIDEBAR - IDENTIQUE À PROFIL ET NOTIFICATIONS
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

.sidebar.show {
    left: 0;
}

.sidebar::-webkit-scrollbar { width: 6px; }
.sidebar::-webkit-scrollbar-track { background: #f1f1f1; }
.sidebar::-webkit-scrollbar-thumb { background: #c28c8c; border-radius: 3px; }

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
    z-index: 998;
    display: none;
}

.overlay.show {
    display: block;
}

/* ============================================
   BUTTONS
============================================ */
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
}

.btn-secondary {
    background: white;
    color: #8b6b61;
    border: 1px solid #c28c8c;
}

.btn-secondary:hover {
    background: #f8f9fa;
}

.btn-primary {
    background: linear-gradient(135deg, #8b6b61, #c28c8c);
    color: white;
    border: none;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(194, 140, 140, 0.3);
}

/* ============================================
   CONTAINER
============================================ */
.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 100px 20px 20px;
}

/* ============================================
   PAGE TITLE
============================================ */
.page-title {
    background: rgba(255, 255, 255, 0.95);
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
    color: var(--accent);
}

.stat-value {
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 5px;
    color: #333;
}

.stat-label {
    font-size: 13px;
    color: #666;
    font-weight: 500;
}

/* ============================================
   FILTER SECTION
============================================ */
.filter-card {
    background: rgba(255, 255, 255, 0.95);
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

.filter-header h3 {
    font-size: 16px;
    font-weight: 600;
    margin: 0;
}

.filter-row {
    display: grid;
    grid-template-columns: 1fr 1fr auto auto;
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

.form-select {
    padding: 10px 14px;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    font-size: 13px;
    background: #f8f9fa;
    color: #333;
    cursor: pointer;
    transition: all 0.3s ease;
}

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

.btn-icon.success {
    border-color: #5cb85c;
    color: #3d7a3d;
}

.btn-icon.success:hover {
    background: #d4edda;
}

.btn-icon.danger {
    border-color: #d9534f;
    color: #a94442;
}

.btn-icon.danger:hover {
    background: #f8d7da;
}

.btn-icon.ai {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    border-color: #f093fb;
}

.btn-icon.ai:hover {
    background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
    transform: scale(1.15);
    box-shadow: 0 4px 15px rgba(245, 87, 108, 0.4);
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
}

.empty-state h3 {
    color: #666;
    margin-bottom: 8px;
    font-size: 18px;
}

/* ============================================
   GUIDE CARD
============================================ */
.guide-card {
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.guide-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    color: #8b6b61;
}

.guide-header h3 {
    font-size: 17px;
    margin: 0;
    font-weight: 600;
}

.guide-steps {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.guide-step {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 12px;
    background: #f8f9fa;
    border-radius: 10px;
    border: 1px solid #e0e0e0;
}

.guide-step i {
    font-size: 22px;
    color: #c28c8c;
}

.guide-step strong {
    color: #333;
    font-size: 13px;
}

.guide-step p {
    font-size: 12px;
    color: #666;
    margin: 0;
}

.guide-alert {
    background: rgba(91, 192, 222, 0.1);
    border: 1px solid rgba(91, 192, 222, 0.3);
    border-radius: 10px;
    padding: 15px;
    margin-top: 15px;
}

.guide-alert h4 {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #31708f;
    font-size: 14px;
    margin-bottom: 8px;
}

.guide-alert ul {
    margin: 8px 0 0 18px;
    color: #31708f;
}

.guide-alert li {
    margin-bottom: 4px;
    font-size: 12px;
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
        padding-left: 15px;
        padding-right: 15px;
    }

    .top-bar {
        height: 70px;
    }

    .user-details {
        display: none;
    }

    .logo-container {
        display: none;
    }

    .sidebar {
        width: 300px;
        left: -300px;
    }

    .filter-row {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .guide-steps {
        grid-template-columns: 1fr;
    }
}
    </style>
</head>
<body>
    <!-- Top Bar -->
    <div class="top-bar">
        <div class="top-bar-left">
            <button type="button" class="menu-btn" id="menuBtn">
                <i class="bi bi-list"></i>
            </button>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['prenom'], 0, 1) . substr($_SESSION['nom'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <div class="user-name">
                        <?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?>
                    </div>
                    <span class="user-role">
                        <?php echo $roles[$_SESSION['role']] ?? ucfirst($_SESSION['role']); ?>
                    </span>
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

    <!-- Overlay -->
    <div class="overlay" id="overlay"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <a href="../dashboard.php" class="sidebar-link">
            <i class="bi bi-house-door"></i>
            <span>Tableau de bord</span>
        </a>
        <a href="a_valider.php" class="sidebar-link active">
            <i class="bi bi-check-circle"></i>
            <span>À valider</span>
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

    <div class="container">
        <!-- Page title -->
        <div class="page-title">
            <h1>
                <i class="bi bi-clipboard-check"></i>
                Demandes à valider
            </h1>
            <p>Gérez les demandes de votre équipe avec l'aide de l'intelligence artificielle</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_total ?></div>
                <div class="stat-label">Total des demandes</div>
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

        <!-- Filtres -->
        <div class="filter-card">
            <div class="filter-header">
                <i class="bi bi-funnel"></i>
                <h3>Filtrer les demandes</h3>
            </div>
            <form method="GET">
                <div class="filter-row">
                    <div class="form-group">
                        <label>Filtrer par statut</label>
                        <select class="form-select" name="statut" onchange="this.form.submit()">
                            <option value="">Tous les statuts</option>
                            <option value="en_attente" <?= $filtre_statut==='en_attente'?'selected':'' ?>>En attente</option>
                            <option value="en_validation" <?= $filtre_statut==='en_validation'?'selected':'' ?>>En validation</option>
                            <option value="validee" <?= $filtre_statut==='validee'?'selected':'' ?>>Validée</option>
                            <option value="rejetee" <?= $filtre_statut==='rejetee'?'selected':'' ?>>Rejetée</option>
                        </select>
                    </div>
                    <div></div>
                    <a href="a_valider.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Réinitialiser
                    </a>
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="bi bi-printer"></i> Imprimer
                    </button>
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
                                <td><strong style="color: #c28c8c;">#<?= $row['id'] ?></strong></td>
                                <td>
                                    <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" 
                                         title="<?= htmlspecialchars($row['titre']) ?>">
                                        <?= htmlspecialchars($row['titre']) ?>
                                    </div>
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
                                        <?php if ($row['statut'] == 'en_attente'): ?>
                                        <a href="analyse_decision.php?id=<?= $row['id'] ?>" 
                                           class="btn-icon ai" 
                                           title="Analyse IA">
                                            <i class="bi bi-brain"></i>
                                        </a>
                                        <?php endif; ?>
                                        
                                        <a href="details.php?id=<?= $row['id'] ?>" 
                                           class="btn-icon" 
                                           title="Voir détails">
                                            <i class="bi bi-file-text"></i>
                                        </a>
                                        
                                        <?php if ($row['statut'] == 'en_attente'): ?>
                                        <a href="valider.php?id=<?= $row['id'] ?>" 
                                           class="btn-icon success" 
                                           title="Valider">
                                            <i class="bi bi-check2-circle"></i>
                                        </a>
                                        <a href="rejeter.php?id=<?= $row['id'] ?>" 
                                           class="btn-icon danger" 
                                           title="Rejeter">
                                            <i class="bi bi-x-octagon"></i>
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
                        <?php if(!empty($filtre_statut)): ?>
                            Aucune demande avec le statut "<?= ucfirst(str_replace('_', ' ', $filtre_statut)) ?>".
                        <?php else: ?>
                            Aucune demande à valider pour le moment.
                        <?php endif; ?>
                    </p>
                    <a href="a_valider.php" class="btn btn-primary" style="margin-top: 20px;">
                        <i class="bi bi-arrow-clockwise"></i> Actualiser
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Guide de validation -->
        <div class="guide-card">
            <div class="guide-header">
                <i class="bi bi-info-circle"></i>
                <h3>Guide de validation avec IA</h3>
            </div>
            
            <div class="guide-steps">
                <div class="guide-step">
                    <i class="bi bi-brain"></i>
                    <strong>Analyser (IA)</strong>
                    <p>Obtenez une recommandation intelligente basée sur des données</p>
                </div>
                <div class="guide-step">
                    <i class="bi bi-file-text"></i>
                    <strong>Détails</strong>
                    <p>Consultez tous les détails et la messagerie</p>
                </div>
                <div class="guide-step">
                    <i class="bi bi-check2-circle"></i>
                    <strong>Valider</strong>
                    <p>Approuver les demandes justifiées</p>
                </div>
                <div class="guide-step">
                    <i class="bi bi-x-octagon"></i>
                    <strong>Rejeter</strong>
                    <p>Refuser avec un motif explicite</p>
                </div>
            </div>
            
            <div class="guide-alert">
                <h4>
                    <i class="bi bi-lightbulb-fill"></i>
                    Nouveau : Analyse IA intelligente
                </h4>
                <p style="margin-bottom: 10px; color: #31708f;">
                    Utilisez le bouton "Analyser" pour obtenir une recommandation basée sur :
                </p>
                <ul>
                    <li>L'impact budgétaire et la cohérence financière</li>
                    <li>L'historique des demandes similaires</li>
                    <li>La performance et la fiabilité du demandeur</li>
                    <li>La charge actuelle du service</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        // Simple et direct - identique aux autres pages
        const menuBtn = document.getElementById('menuBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        menuBtn.onclick = function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        };

        overlay.onclick = function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        };
    </script>
</body>
</html>