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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes à valider - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
/* ============================================
   CSS MODERNISÉ POUR A_VALIDER.PHP
============================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body::before {
    content: '';
    position: fixed;
    inset: 0;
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
    overflow-x: hidden;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
    padding-top: 100px;
}

/* ============================================
   BARRE SUPÉRIEURE FIXE
============================================ */

.menu-btn {
    position: fixed;
    top: 15px;
    left: 15px;
    z-index: 1000;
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
    transition: 0.3s;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.menu-btn:hover {
    transform: scale(1.05);
}

.breadcrumb-nav {
    position: fixed;
    top: 15px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1000;
    background: rgba(255,255,255,0.95);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 12px 25px;
    display: flex;
    gap: 8px;
}

/* ============================================
   ✅ LOGO CORRIGÉ DÉFINITIVEMENT
============================================ */

.logo-container {
    position: fixed;
    top: 15px;
    right: 15px;
    z-index: 1000;
    display: flex;
    align-items: center;
    padding: 6px 12px;
    background: rgba(255,255,255,0.95);
    border-radius: 12px;
    border: 1px solid #e0e0e0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.logo img {
    height: 60px !important;
    max-height: 60px !important;
    width: auto !important;
    object-fit: contain;
}

/* ✅ Mobile */
@media (max-width: 768px) {
    .logo img {
        height: 38px !important;
        max-height: 38px !important;
    }

    .logo-container {
        padding: 5px 10px;
    }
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
    background: #fff;
    border-right: 1px solid #e0e0e0;
    padding: 90px 0 20px;
    transition: left 0.3s ease;
    z-index: 999;
    overflow-y: auto;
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
}

.sidebar-link:hover {
    background: #f0e6e6;
    color: #8b6b61;
}

.overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 998;
    display: none;
}

.overlay.active {
    display: block;
}

/* ============================================
   TITRE PAGE
============================================ */

.page-title {
    background: rgba(255,255,255,0.95);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 20px;
}

/* ============================================
   STATS
============================================ */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
}

.stat-card {
    background: rgba(255,255,255,0.95);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 20px;
}

/* ============================================
   TABLE
============================================ */

.table-card {
    background: rgba(255,255,255,0.95);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 25px;
}

table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 8px;
}

/* ============================================
   RESPONSIVE GLOBAL
============================================ */

@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(2,1fr);
    }
}

@media (max-width: 768px) {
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
    <!-- Menu Button -->
    <div class="menu-btn" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </div>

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
        <a href="../logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Déconnexion</span>
        </a>
    </aside>

    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <div class="container">
        <!-- Header avec logo -->
        <div class="header">
            <div class="logo-container">
                <div class="logo">
                    <img src="../assets/images/logo.png" alt="Tecnova Logo">
                </div>
            </div>
        </div>

        <!-- Breadcrumb -->
        <div class="breadcrumb-nav">
            <a href="../dashboard.php">
                <i class="bi bi-house-door"></i>
                Accueil
            </a>
            <span>/</span>
            <span>Demandes à valider</span>
        </div>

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
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }
    </script>
</body>
</html>