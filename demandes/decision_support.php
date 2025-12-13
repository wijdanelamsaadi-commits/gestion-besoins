<?php
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SESSION['role'] != 'validateur' && $_SESSION['role'] != 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

if(!isset($_GET['id'])) {
    header("Location: ../dashboard.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/DecisionAnalyzer.php';

$database = Database::getInstance();
$db = $database->getConnection();

$demande_id = intval($_GET['id']);

$query = "SELECT d.*, 
          t.libelle as type_besoin,
          u.nom as demandeur_nom,
          u.prenom as demandeur_prenom,
          u.service as demandeur_service,
          u.id as demandeur_id
          FROM demandes d
          INNER JOIN types_besoins t ON d.type_besoin_id = t.id
          INNER JOIN users u ON d.demandeur_id = u.id
          WHERE d.id = :demande_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':demande_id', $demande_id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    header("Location: ../dashboard.php");
    exit();
}

$demande = $stmt->fetch(PDO::FETCH_ASSOC);

$analyzer = new DecisionAnalyzer($db);
$recommendation = $analyzer->getFinalRecommendation(
    $demande_id, 
    $demande['demandeur_id'], 
    $demande['demandeur_service']
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse Décisionnelle - Demande #<?php echo $demande['id']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #1e40af;
            --success: #059669;
            --warning: #d97706;
            --danger: #dc2626;
            --dark: #1f2937;
            --light: #f9fafb;
            --border: #e5e7eb;
        }
        
        body {
            background: #f3f4f6;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--dark);
            line-height: 1.6;
        }
        
        .decision-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        /* Header Section */
        .page-header {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary);
        }
        
        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .page-header .subtitle {
            color: #6b7280;
            font-size: 0.95rem;
        }
        
        .badge-status {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Executive Summary */
        .executive-summary {
            background: white;
            border-radius: 12px;
            padding: 35px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .summary-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border);
        }
        
        .summary-header h2 {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
            color: var(--dark);
        }
        
        .summary-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .summary-icon.approve { background: linear-gradient(135deg, var(--success), #047857); }
        .summary-icon.conditional { background: linear-gradient(135deg, var(--warning), #b45309); }
        .summary-icon.reject { background: linear-gradient(135deg, var(--danger), #b91c1c); }
        
        .recommendation-text {
            font-size: 1.15rem;
            line-height: 1.7;
            color: #374151;
        }
        
        .recommendation-text strong {
            color: var(--dark);
            font-weight: 700;
        }
        
        .confidence-bar {
            margin-top: 25px;
        }
        
        .confidence-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            color: #6b7280;
        }
        
        .progress-custom {
            height: 12px;
            border-radius: 10px;
            background: #e5e7eb;
            overflow: hidden;
        }
        
        .progress-bar-custom {
            height: 100%;
            border-radius: 10px;
            transition: width 0.6s ease;
        }
        
        /* Analysis Grid */
        .analysis-section {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .analysis-card {
            background: white;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-top: 3px solid;
            transition: all 0.3s ease;
        }
        
        .analysis-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }
        
        .analysis-card.budget-card { border-top-color: #3b82f6; }
        .analysis-card.performance-card { border-top-color: #8b5cf6; }
        .analysis-card.history-card { border-top-color: #06b6d4; }
        .analysis-card.workload-card { border-top-color: #f59e0b; }
        
        .card-header-pro {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .card-icon {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
        }
        
        .budget-card .card-icon { background: #3b82f6; }
        .performance-card .card-icon { background: #8b5cf6; }
        .history-card .card-icon { background: #06b6d4; }
        .workload-card .card-icon { background: #f59e0b; }
        
        .card-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark);
            margin: 0;
        }
        
        .metric-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .metric-row:last-child {
            border-bottom: none;
        }
        
        .metric-label {
            font-size: 0.9rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .metric-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-warning {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .status-info {
            background: #dbeafe;
            color: #1e40af;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Conditions Panel */
        .conditions-panel {
            background: #fffbeb;
            border: 2px solid #fbbf24;
            border-radius: 12px;
            padding: 25px;
            margin-top: 25px;
        }
        
        .conditions-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            font-weight: 700;
            color: #92400e;
            font-size: 1.05rem;
        }
        
        .condition-item-pro {
            background: white;
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 10px;
            display: flex;
            align-items: start;
            gap: 12px;
            border-left: 3px solid #fbbf24;
        }
        
        .condition-number {
            width: 24px;
            height: 24px;
            background: #fbbf24;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        
        /* Action Panel */
        .action-panel {
            background: white;
            border-radius: 12px;
            padding: 35px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .action-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .action-header h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .action-header p {
            color: #6b7280;
            font-size: 0.95rem;
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
        }
        
        .btn-action-pro {
            padding: 18px 30px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            font-size: 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
        }
        
        .btn-action-pro:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        }
        
        .btn-action-pro i {
            font-size: 2rem;
        }
        
        .btn-approve-pro {
            background: linear-gradient(135deg, var(--success), #047857);
            color: white;
        }
        
        .btn-reject-pro {
            background: linear-gradient(135deg, var(--danger), #b91c1c);
            color: white;
        }
        
        .btn-back-pro {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .analysis-section {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="decision-wrapper">
                
                <!-- Page Header -->
                <div class="page-header">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h1>Analyse Décisionnelle</h1>
                            <p class="subtitle mb-2">
                                Demande #<?php echo $demande['id']; ?> - <?php echo htmlspecialchars($demande['titre']); ?>
                            </p>
                            <span class="badge-status" style="background: #dbeafe; color: #1e40af;">
                                <?php echo htmlspecialchars($demande['type_besoin']); ?>
                            </span>
                        </div>
                        <div class="text-end">
                            <div class="mb-2" style="font-size: 0.85rem; color: #6b7280;">DEMANDEUR</div>
                            <div style="font-weight: 600;">
                                <?php echo htmlspecialchars($demande['demandeur_prenom'] . ' ' . $demande['demandeur_nom']); ?>
                            </div>
                            <div style="font-size: 0.9rem; color: #6b7280;">
                                <?php echo htmlspecialchars($demande['demandeur_service']); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Executive Summary -->
                <div class="executive-summary">
                    <div class="summary-header">
                        <div class="summary-icon <?php echo $recommendation['decision']; ?>">
                            <i class="bi bi-<?php echo $recommendation['decision_icon']; ?>"></i>
                        </div>
                        <h2>Recommandation Système</h2>
                    </div>
                    
                    <p class="recommendation-text">
                        Sur la base d'une analyse approfondie de <strong><?php echo $recommendation['max_score']; ?> critères</strong>, 
                        le système recommande de <strong><?php echo strtolower($recommendation['decision_text']); ?></strong> cette demande.
                        Cette recommandation s'appuie sur l'évaluation du budget, de l'historique des demandes similaires, 
                        de la performance du demandeur et de la charge actuelle du service.
                    </p>
                    
                    <div class="confidence-bar">
                        <div class="confidence-label">
                            <span>Niveau de confiance</span>
                            <span><strong><?php echo $recommendation['pourcentage']; ?>%</strong></span>
                        </div>
                        <div class="progress-custom">
                            <div class="progress-bar-custom" style="width: <?php echo $recommendation['pourcentage']; ?>%; background: <?php 
                                echo $recommendation['pourcentage'] >= 75 ? 'linear-gradient(90deg, var(--success), #047857)' : 
                                    ($recommendation['pourcentage'] >= 50 ? 'linear-gradient(90deg, var(--warning), #b45309)' : 
                                    'linear-gradient(90deg, var(--danger), #b91c1c)');
                            ?>;"></div>
                        </div>
                    </div>
                    
                    <?php if(!empty($recommendation['conditions'])): ?>
                    <div class="conditions-panel">
                        <div class="conditions-header">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span>Conditions Recommandées</span>
                        </div>
                        <?php foreach($recommendation['conditions'] as $index => $condition): ?>
                        <div class="condition-item-pro">
                            <div class="condition-number"><?php echo $index + 1; ?></div>
                            <div><?php echo htmlspecialchars($condition); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Analysis Section -->
                <div class="analysis-section">
                    
                    <!-- Budget Analysis -->
                    <?php if($recommendation['budget'] && $recommendation['budget']['status'] == 'success'): ?>
                    <div class="analysis-card budget-card">
                        <div class="card-header-pro">
                            <div class="card-icon">
                                <i class="bi bi-wallet2"></i>
                            </div>
                            <h3 class="card-title">Impact Budgétaire</h3>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Montant demandé</span>
                            <span class="metric-value"><?php echo number_format($recommendation['budget']['montant'], 2); ?> DH</span>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Budget utilisé</span>
                            <span class="metric-value"><?php echo $recommendation['budget']['pourcentage_utilise']; ?>%</span>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Budget restant</span>
                            <span class="metric-value"><?php echo number_format($recommendation['budget']['nouveau_restant'], 2); ?> DH</span>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Niveau de risque</span>
                            <span class="status-indicator status-<?php echo $recommendation['budget']['risk_color']; ?>">
                                <i class="bi bi-shield-fill"></i>
                                <?php echo strtoupper($recommendation['budget']['risk_level']); ?>
                            </span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Performance Analysis -->
                    <?php if($recommendation['performance']['status'] == 'success'): ?>
                    <div class="analysis-card performance-card">
                        <div class="card-header-pro">
                            <div class="card-icon">
                                <i class="bi bi-person-badge"></i>
                            </div>
                            <h3 class="card-title">Performance du Demandeur</h3>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Demandes totales</span>
                            <span class="metric-value"><?php echo $recommendation['performance']['total_demandes']; ?></span>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Taux d'acceptation</span>
                            <span class="metric-value"><?php echo $recommendation['performance']['taux_acceptation']; ?>%</span>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Taux de complétion</span>
                            <span class="metric-value"><?php echo $recommendation['performance']['taux_completion']; ?>%</span>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Évaluation</span>
                            <span class="status-indicator status-<?php echo $recommendation['performance']['badge_color']; ?>">
                                <i class="bi bi-star-fill"></i>
                                <?php echo strtoupper($recommendation['performance']['evaluation']); ?>
                            </span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Historical Analysis -->
                    <?php if($recommendation['similar'] && $recommendation['similar']['total'] > 0): ?>
                    <div class="analysis-card history-card">
                        <div class="card-header-pro">
                            <div class="card-icon">
                                <i class="bi bi-clock-history"></i>
                            </div>
                            <h3 class="card-title">Analyse Historique</h3>
                        </div>
                        
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value" style="color: #06b6d4;">
                                    <?php echo $recommendation['similar']['total']; ?>
                                </div>
                                <div class="stat-label">Total</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" style="color: var(--success);">
                                    <?php echo $recommendation['similar']['acceptees']; ?>
                                </div>
                                <div class="stat-label">Acceptées</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" style="color: var(--danger);">
                                    <?php echo $recommendation['similar']['refusees']; ?>
                                </div>
                                <div class="stat-label">Refusées</div>
                            </div>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Taux de succès</span>
                            <span class="metric-value"><?php echo $recommendation['similar']['taux_succes']; ?>%</span>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Montant moyen</span>
                            <span class="metric-value"><?php echo number_format($recommendation['similar']['montant_moyen'], 2); ?> DH</span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Workload Analysis -->
                    <div class="analysis-card workload-card">
                        <div class="card-header-pro">
                            <div class="card-icon">
                                <i class="bi bi-diagram-3"></i>
                            </div>
                            <h3 class="card-title">Charge du Service</h3>
                        </div>
                        
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value" style="color: #3b82f6;">
                                    <?php echo $recommendation['team_load']['en_attente']; ?>
                                </div>
                                <div class="stat-label">En Attente</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" style="color: #f59e0b;">
                                    <?php echo $recommendation['team_load']['en_traitement']; ?>
                                </div>
                                <div class="stat-label">En Traitement</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value" style="color: #8b5cf6;">
                                    <?php echo $recommendation['team_load']['total_en_cours']; ?>
                                </div>
                                <div class="stat-label">Total</div>
                            </div>
                        </div>
                        
                        <div class="metric-row">
                            <span class="metric-label">Niveau de charge</span>
                            <span class="status-indicator status-<?php echo $recommendation['team_load']['couleur']; ?>">
                                <i class="bi bi-speedometer2"></i>
                                <?php echo strtoupper($recommendation['team_load']['niveau']); ?>
                            </span>
                        </div>
                    </div>
                    
                </div>

                <!-- Action Panel -->
                <div class="action-panel">
                    <div class="action-header">
                        <h3>Décision Finale</h3>
                        <p>Choisissez l'action à entreprendre pour cette demande</p>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="valider.php?id=<?php echo $demande['id']; ?>" class="btn-action-pro btn-approve-pro">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Valider</span>
                        </a>
                        <a href="rejeter.php?id=<?php echo $demande['id']; ?>" class="btn-action-pro btn-reject-pro">
                            <i class="bi bi-x-circle-fill"></i>
                            <span>Rejeter</span>
                        </a>
                        <a href="details.php?id=<?php echo $demande['id']; ?>" class="btn-action-pro btn-back-pro">
                            <i class="bi bi-arrow-left-circle-fill"></i>
                            <span>Retour</span>
                        </a>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>