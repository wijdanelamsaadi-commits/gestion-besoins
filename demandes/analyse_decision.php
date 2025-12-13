<?php
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SESSION['role'] != 'validateur' && $_SESSION['role'] != 'admin') {
    $_SESSION['error'] = "Accès refusé";
    header("Location: ../dashboard.php");
    exit();
}

if(!isset($_GET['id'])) {
    $_SESSION['error'] = "ID manquant";
    header("Location: ../dashboard.php");
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/DecisionAnalyzer.php';

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    if(!$db) throw new Exception("Connexion échouée");
} catch(Exception $e) {
    die("Erreur: " . $e->getMessage());
}

$demande_id = intval($_GET['id']);

try {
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
    $stmt->bindParam(':demande_id', $demande_id, PDO::PARAM_INT);
    $stmt->execute();

    if($stmt->rowCount() == 0) {
        $_SESSION['error'] = "Demande introuvable";
        header("Location: ../dashboard.php");
        exit();
    }

    $demande = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur SQL : " . $e->getMessage());
}

$recommendation = null;
$error_message = null;

try {
    $analyzer = new DecisionAnalyzer($db);
    $recommendation = $analyzer->getFinalRecommendation(
        $demande_id, 
        $demande['demandeur_id'], 
        $demande['demandeur_service']
    );
} catch (Exception $e) {
    error_log("Erreur analyse: " . $e->getMessage());
    $error_message = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse IA - Demande #<?php echo $demande['id']; ?> - Tecnova</title>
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
            position: relative;
            overflow-x: hidden;
        }

        .container {
            position: relative;
            z-index: 1;
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header avec logo */
        .header {
            text-align: center;
            padding: 30px 0 40px;
        }

        .logo-container {
            display: inline-block;
            background: #f5f5f5;
            padding: 30px 60px;
            border-radius: 20px;
            border: 1px solid #e0e0e0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .logo img {
            height: 60px;
            width: auto;
        }

        /* Menu Button */
        .menu-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: #ffffff;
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
            background: #f8f9fa;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: -300px;
            width: 300px;
            height: 100vh;
            background: #ffffff;
            border-right: 1px solid #e0e0e0;
            padding: 80px 20px 20px;
            transition: left 0.3s ease;
            z-index: 999;
            overflow-y: auto;
            box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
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
            margin-bottom: 5px;
            transition: all 0.3s ease;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: #f0e6e6;
            color: #8b6b61;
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

        /* Main Card */
        .main-card {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            padding: 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header-custom {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
            padding: 40px;
            position: relative;
        }

        .card-header-custom h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .card-header-custom .subtitle {
            font-size: 16px;
            opacity: 0.95;
            margin-bottom: 15px;
        }

        .badge-custom {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            font-weight: 600;
            font-size: 14px;
        }

        .demandeur-info {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .demandeur-info small {
            display: block;
            opacity: 0.8;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .demandeur-info strong {
            display: block;
            font-size: 18px;
            font-weight: 600;
        }

        /* Decision Card */
        .decision-card {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        /* Score Section */
        .score-section {
            text-align: center;
        }

        .score-circle {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            position: relative;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }

        .score-circle.high {
            background: linear-gradient(135deg, #8b6b61 0%, #6b4f47 100%);
        }

        .score-circle.medium {
            background: linear-gradient(135deg, #c28c8c 0%, #a07070 100%);
        }

        .score-circle.low {
            background: linear-gradient(135deg, #d4a5a5 0%, #b88a8a 100%);
        }

        .score-value {
            font-size: 48px;
            font-weight: 800;
            color: white;
            line-height: 1;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .score-label {
            font-size: 14px;
            color: rgba(255,255,255,0.9);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 8px;
        }

        .score-subtitle {
            color: #666;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        /* Decision Icon Box */
        .decision-icon-box {
            display: flex;
            align-items: center;
            gap: 25px;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
        }

        .decision-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            flex-shrink: 0;
        }

        .decision-icon.approve {
            background: linear-gradient(135deg, #8b6b61, #6b4f47);
        }

        .decision-icon.conditional {
            background: linear-gradient(135deg, #c28c8c, #a07070);
        }

        .decision-icon.reject {
            background: linear-gradient(135deg, #d4a5a5, #b88a8a);
        }

        .decision-text h3 {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin: 0 0 8px 0;
        }

        .decision-text p {
            color: #666;
            font-size: 15px;
            margin: 0;
        }

        /* Bilan Box */
        .bilan-box {
            background: linear-gradient(135deg, rgba(139, 107, 97, 0.1), rgba(194, 140, 140, 0.1));
            border: 1px solid rgba(194, 140, 140, 0.3);
            border-radius: 15px;
            padding: 30px;
            margin: 30px 0;
            position: relative;
        }

        .bilan-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            border-radius: 15px 0 0 15px;
        }

        .bilan-box h4 {
            color: #8b6b61;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .bilan-box p {
            color: #333;
            font-size: 16px;
            line-height: 1.7;
            margin: 0;
        }

        /* Conditions Box */
        .conditions-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid #f0ad4e;
            border-radius: 15px;
            padding: 30px;
            margin: 30px 0;
            box-shadow: 0 8px 20px rgba(240, 173, 78, 0.15);
        }

        .conditions-box h5 {
            color: #8a6d3b;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .condition-item {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 15px;
            display: flex;
            align-items: start;
            gap: 15px;
            border-left: 4px solid #f0ad4e;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .condition-item:hover {
            transform: translateX(5px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        }

        .condition-number {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #f0ad4e, #d97706);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(240, 173, 78, 0.3);
        }

        .condition-text {
            flex: 1;
            color: #333;
            font-size: 15px;
            line-height: 1.6;
        }

        /* Criteria Card */
        .criteria-card {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .criteria-card h3 {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Score Detail Item */
        .score-detail-item {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            border-left: 6px solid #e0e0e0;
            transition: all 0.3s ease;
        }

        .score-detail-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }

        .score-detail-item.excellent {
            border-left-color: #8b6b61;
            background: linear-gradient(135deg, rgba(139, 107, 97, 0.1), rgba(107, 79, 71, 0.1));
        }

        .score-detail-item.good {
            border-left-color: #c28c8c;
            background: linear-gradient(135deg, rgba(194, 140, 140, 0.1), rgba(160, 112, 112, 0.1));
        }

        .score-detail-item.medium {
            border-left-color: #d4a5a5;
            background: linear-gradient(135deg, rgba(212, 165, 165, 0.1), rgba(184, 138, 138, 0.1));
        }

        .score-detail-item.poor {
            border-left-color: #e5c4c4;
            background: linear-gradient(135deg, rgba(229, 196, 196, 0.1), rgba(205, 170, 170, 0.1));
        }

        .score-detail-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .score-detail-header h5 {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin: 0;
        }

        .score-detail-points {
            font-size: 20px;
            font-weight: 800;
            color: #8b6b61;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .score-detail-points .max {
            font-size: 16px;
            color: #666;
            font-weight: 600;
        }

        /* Progress Bar */
        .progress-bar-custom {
            height: 12px;
            background: #e0e0e0;
            border-radius: 50px;
            overflow: hidden;
            margin: 15px 0;
            position: relative;
        }

        .progress-fill {
            height: 100%;
            border-radius: 50px;
            position: relative;
            transition: width 1s ease;
        }

        .progress-fill.excellent {
            background: linear-gradient(90deg, #8b6b61, #6b4f47);
        }

        .progress-fill.good {
            background: linear-gradient(90deg, #c28c8c, #a07070);
        }

        .progress-fill.medium {
            background: linear-gradient(90deg, #d4a5a5, #b88a8a);
        }

        .progress-fill.poor {
            background: linear-gradient(90deg, #e5c4c4, #cdaaaa);
        }

        .score-justification {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-top: 12px;
            padding-left: 15px;
            border-left: 3px solid #e0e0e0;
        }

        /* Action Card */
        .action-card {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .action-card h3 {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            text-align: center;
            margin-bottom: 15px;
        }

        .action-subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 35px;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .btn-action {
            padding: 30px 20px;
            border-radius: 15px;
            border: none;
            font-weight: 700;
            font-size: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-action:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.2);
        }

        .btn-action i {
            font-size: 40px;
        }

        .btn-approve {
            background: linear-gradient(135deg, #8b6b61, #6b4f47);
            color: white;
        }

        .btn-reject {
            background: linear-gradient(135deg, #d4a5a5, #b88a8a);
            color: white;
        }

        .btn-back {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
        }

        /* Alert */
        .alert {
            background: #ffffff;
            border: 1px solid;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: start;
            gap: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .alert-danger {
            border-color: #d4a5a5;
            background: #fef5f5;
            color: #8b6b61;
        }

        .alert i {
            font-size: 24px;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .action-buttons {
                grid-template-columns: 1fr;
            }

            .decision-icon-box {
                flex-direction: column;
                text-align: center;
            }

            .container {
                padding: 15px;
            }

            .logo img {
                height: 100px;
            }
        }

        @media (max-width: 768px) {
            .card-header-custom {
                padding: 25px;
            }

            .decision-card,
            .criteria-card,
            .action-card {
                padding: 25px;
            }

            .score-circle {
                width: 150px;
                height: 150px;
            }

            .score-value {
                font-size: 36px;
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
        
        <?php if($_SESSION['role'] == 'demandeur'): ?>
        <a href="creer.php" class="sidebar-link">
            <i class="bi bi-plus-circle"></i>
            <span>Nouvelle demande</span>
        </a>
        <a href="mes_demandes.php" class="sidebar-link">
            <i class="bi bi-file-text"></i>
            <span>Mes demandes</span>
        </a>
        <?php endif; ?>
        
        <?php if($_SESSION['role'] == 'validateur'): ?>
        <a href="a_valider.php" class="sidebar-link">
            <i class="bi bi-check-circle"></i>
            <span>À valider</span>
        </a>
        <?php endif; ?>
        
        <?php if($_SESSION['role'] == 'admin'): ?>
        <a href="../admin/users.php" class="sidebar-link">
            <i class="bi bi-people"></i>
            <span>Utilisateurs</span>
        </a>
        <a href="../admin/demandes.php" class="sidebar-link">
            <i class="bi bi-folder"></i>
            <span>Toutes les demandes</span>
        </a>
        <a href="../admin/statistiques.php" class="sidebar-link">
            <i class="bi bi-graph-up"></i>
            <span>Statistiques</span>
        </a>
        <?php endif; ?>
        
        <div style="margin: 20px 0; border-top: 1px solid #e0e0e0;"></div>
        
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
                <img src="../assets/images/logo.png" alt="Tecnova Logo">
            </div>
        </div>

        <!-- Header Card -->
        <div class="main-card">
            <div class="card-header-custom">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <h1><i class="bi bi-cpu"></i> Analyse Décisionnelle IA</h1>
                        <p class="subtitle">
                            Demande #<?php echo $demande['id']; ?> - <?php echo htmlspecialchars($demande['titre']); ?>
                        </p>
                        <span class="badge-custom">
                            <i class="bi bi-tag"></i> <?php echo htmlspecialchars($demande['type_besoin']); ?>
                        </span>
                    </div>
                    <div class="col-lg-4">
                        <div class="demandeur-info">
                            <small>DEMANDEUR</small>
                            <strong><?php echo htmlspecialchars($demande['demandeur_prenom'] . ' ' . $demande['demandeur_nom']); ?></strong>
                            <small class="mt-2 d-block"><i class="bi bi-building"></i> <?php echo htmlspecialchars($demande['demandeur_service']); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if($error_message): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Erreur :</strong> <?php echo htmlspecialchars($error_message); ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($recommendation): ?>
        
        <!-- Decision Card -->
        <div class="decision-card">
            <div class="row align-items-center">
                <div class="col-lg-4">
                    <div class="score-section">
                        <div class="score-circle <?php 
                            echo $recommendation['pourcentage'] >= 70 ? 'high' : 
                                ($recommendation['pourcentage'] >= 51 ? 'medium' : 'low'); 
                        ?>">
                            <span class="score-value"><?php echo $recommendation['pourcentage']; ?>%</span>
                            <span class="score-label">Confiance</span>
                        </div>
                        <p class="score-subtitle"><?php echo $recommendation['score']; ?> / <?php echo $recommendation['max_score']; ?> points</p>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <div class="decision-icon-box">
                        <div class="decision-icon <?php echo $recommendation['decision']; ?>">
                            <i class="bi bi-<?php echo $recommendation['decision_icon']; ?>"></i>
                        </div>
                        <div class="decision-text">
                            <h3><?php echo $recommendation['decision_text']; ?></h3>
                            <p>Recommandation basée sur l'analyse de 4 critères essentiels</p>
                        </div>
                    </div>
                    
                    <div class="bilan-box">
                        <h4><i class="bi bi-clipboard-check"></i> Bilan de l'Analyse</h4>
                        <p><?php echo htmlspecialchars($recommendation['bilan_final']); ?></p>
                    </div>
                </div>
            </div>
            
            <?php if(!empty($recommendation['conditions'])): ?>
            <div class="conditions-box">
                <h5><i class="bi bi-exclamation-triangle-fill"></i> Conditions Recommandées</h5>
                <?php foreach($recommendation['conditions'] as $index => $condition): ?>
                <div class="condition-item">
                    <div class="condition-number"><?php echo $index + 1; ?></div>
                    <div class="condition-text"><?php echo htmlspecialchars($condition); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Criteria Card -->
        <div class="criteria-card">
            <h3><i class="bi bi-bar-chart-fill"></i> Détail des Critères d'Évaluation</h3>
            
            <?php foreach($recommendation['score_details'] as $detail): ?>
            <div class="score-detail-item <?php 
                echo $detail['pourcentage'] >= 80 ? 'excellent' : 
                    ($detail['pourcentage'] >= 60 ? 'good' : 
                    ($detail['pourcentage'] >= 40 ? 'medium' : 'poor')); 
            ?>">
                <div class="score-detail-header">
                    <h5><?php echo $detail['critere']; ?></h5>
                    <div class="score-detail-points">
                        <?php echo $detail['score']; ?>
                        <span class="max">/ <?php echo $detail['max']; ?></span>
                    </div>
                </div>
                
                <div class="progress-bar-custom">
                    <div class="progress-fill <?php 
                        echo $detail['pourcentage'] >= 80 ? 'excellent' : 
                            ($detail['pourcentage'] >= 60 ? 'good' : 
                            ($detail['pourcentage'] >= 40 ? 'medium' : 'poor')); 
                    ?>" style="width: <?php echo $detail['pourcentage']; ?>%;">
                    </div>
                </div>
                
                <div class="score-justification">
                    <?php echo $detail['justification']; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Action Card -->
        <div class="action-card">
            <h3>Décision Finale</h3>
            <p class="action-subtitle">Choisissez l'action à entreprendre pour cette demande</p>
            
            <div class="action-buttons">
                <a href="valider.php?id=<?php echo $demande['id']; ?>" class="btn-action btn-approve">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Valider</span>
                </a>
                <a href="rejeter.php?id=<?php echo $demande['id']; ?>" class="btn-action btn-reject">
                    <i class="bi bi-x-circle-fill"></i>
                    <span>Rejeter</span>
                </a>
                <a href="details.php?id=<?php echo $demande['id']; ?>" class="btn-action btn-back">
                    <i class="bi bi-arrow-left-circle-fill"></i>
                    <span>Retour</span>
                </a>
            </div>
        </div>
        
        <?php endif; ?>

    </div>

    <script>
        // Toggle sidebar
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // Animation des barres de progression au chargement
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                document.querySelectorAll('.progress-fill').forEach(bar => {
                    const width = bar.style.width;
                    bar.style.width = '0';
                    setTimeout(() => {
                        bar.style.width = width;
                    }, 100);
                });
            }, 500);
        });
    </script>

</body>
</html>