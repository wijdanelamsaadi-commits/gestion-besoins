<?php
// Chemin: notifications.php (à la racine)
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/Database.php';

$database = Database::getInstance();
$db = $database->getConnection();

$success = '';
$error = '';

// Marquer une notification comme lue
if(isset($_GET['marquer_lu']) && isset($_GET['id'])) {
    $notif_id = intval($_GET['id']);
    $query = "UPDATE notifications SET lu = 1 WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $notif_id, ':user_id' => $_SESSION['user_id']]);
    
    if(isset($_GET['redirect'])) {
        header("Location: " . $_GET['redirect']);
        exit();
    }
}

// Marquer toutes comme lues
if(isset($_GET['marquer_toutes_lues'])) {
    $query = "UPDATE notifications SET lu = 1 WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $success = "Toutes les notifications ont été marquées comme lues";
}

// Supprimer une notification
if(isset($_GET['supprimer']) && isset($_GET['id'])) {
    $notif_id = intval($_GET['id']);
    $query = "DELETE FROM notifications WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $notif_id, ':user_id' => $_SESSION['user_id']]);
    $success = "Notification supprimée";
}

// Récupérer toutes les notifications de l'utilisateur
$query = "SELECT n.*, d.titre as demande_titre, d.statut as demande_statut
          FROM notifications n
          LEFT JOIN demandes d ON n.demande_id = d.id
          WHERE n.user_id = :user_id
          ORDER BY n.date_creation DESC";
$stmt = $db->prepare($query);
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

// Compter les non lues
$query_count = "SELECT COUNT(*) as non_lues FROM notifications WHERE user_id = :user_id AND lu = 0";
$stmt_count = $db->prepare($query_count);
$stmt_count->execute([':user_id' => $_SESSION['user_id']]);
$count_result = $stmt_count->fetch();
$non_lues = $count_result['non_lues'];

$roles = ['admin' => 'Administrateur', 'validateur' => 'Validateur', 'demandeur' => 'Demandeur'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Tecnova</title>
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
}

/* TOP BAR */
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

/* SIDEBAR */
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

/* BUTTONS */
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

.btn-sm {
    padding: 6px 12px;
    font-size: 12px;
}

.btn-outline-primary {
    background: transparent;
    border: 1px solid #8b6b61;
    color: #8b6b61;
}

.btn-outline-primary:hover {
    background: #8b6b61;
    color: white;
}

.btn-outline-success {
    background: transparent;
    border: 1px solid #5cb85c;
    color: #5cb85c;
}

.btn-outline-success:hover {
    background: #5cb85c;
    color: white;
}

.btn-outline-danger {
    background: transparent;
    border: 1px solid #d9534f;
    color: #d9534f;
}

.btn-outline-danger:hover {
    background: #d9534f;
    color: white;
}

/* CONTAINER */
.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 100px 20px 20px;
}

/* PAGE TITLE */
.page-title {
    background: rgba(255, 255, 255, 0.95);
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
    flex-wrap: wrap;
    gap: 15px;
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

.stats-badge {
    background: rgba(139, 107, 97, 0.1);
    color: #8b6b61;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 13px;
    border: 1px solid rgba(194, 140, 140, 0.3);
}

.stats-badge strong {
    font-weight: 600;
}

/* ALERTS */
.alert {
    background: white;
    border: 1px solid;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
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

.alert-danger {
    border-color: #d9534f;
    background: #fef0f0;
    color: #a94442;
}

.alert i {
    font-size: 24px;
    flex-shrink: 0;
}

/* NOTIFICATIONS CARD */
.card {
    background: rgba(255, 255, 255, 0.98);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e0e0e0;
}

.notification-item {
    padding: 20px;
    border-left: 4px solid transparent;
    border-bottom: 1px solid #f0f0f0;
    transition: all 0.3s;
}

.notification-item:last-child {
    border-bottom: none;
}

.notification-item:hover {
    background: #f8f9fa;
}

.notification-item.non-lue {
    background: linear-gradient(90deg, rgba(194, 140, 140, 0.08) 0%, transparent 100%);
    border-left-color: #c28c8c;
}

.notification-content {
    display: flex;
    gap: 15px;
    align-items: flex-start;
}

.notification-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
}

.icon-nouvelle {
    background: linear-gradient(135deg, #e3f2fd, #bbdefb);
    color: #1565c0;
}

.icon-validation {
    background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
    color: #2e7d32;
}

.icon-rejet {
    background: linear-gradient(135deg, #ffebee, #ffcdd2);
    color: #c62828;
}

.icon-commentaire {
    background: linear-gradient(135deg, #fff3e0, #ffe0b2);
    color: #e65100;
}

.icon-traitement {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
}

.icon-cloture {
    background: linear-gradient(135deg, #f3e5f5, #e1bee7);
    color: #6a1b9a;
}

.notification-details {
    flex: 1;
}

.notification-title {
    font-size: 15px;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.notification-time {
    color: #999;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.badge {
    padding: 4px 10px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 11px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.badge-new {
    background: linear-gradient(135deg, #c28c8c, #8b6b61);
    color: white;
}

.notification-actions {
    display: flex;
    gap: 8px;
}

.empty-state {
    text-align: center;
    padding: 60px 30px;
}

.empty-state i {
    font-size: 80px;
    color: rgba(139, 107, 97, 0.2);
    margin-bottom: 20px;
}

.empty-state h3 {
    color: #666;
    font-size: 22px;
    font-weight: 600;
    margin-bottom: 10px;
}

.empty-state p {
    color: #999;
    font-size: 15px;
}

/* RESPONSIVE */
@media (max-width: 968px) {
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

    .notification-content {
        flex-direction: column;
    }

    .notification-actions {
        width: 100%;
    }

    .notification-actions .btn {
        flex: 1;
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
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="bi bi-house-door"></i>
                Tableau de bord
            </a>
            <div class="logo-container">
                <img src="assets/images/logo.png" alt="Tecnova Logo">
            </div>
        </div>
    </div>

    <!-- Overlay -->
    <div class="overlay" id="overlay"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <a href="dashboard.php" class="sidebar-link">
            <i class="bi bi-house-door"></i>
            <span>Tableau de bord</span>
        </a>
        
        <?php if($_SESSION['role'] == 'demandeur'): ?>
        <a href="demandes/nouvelle.php" class="sidebar-link">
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
        <a href="admin/demandes.php" class="sidebar-link">
            <i class="bi bi-folder"></i>
            <span>Toutes les demandes</span>
        </a>
        <a href="admin/utilisateurs.php" class="sidebar-link">
            <i class="bi bi-people"></i>
            <span>Utilisateurs</span>
        </a>
        <a href="admin/types_besoins.php" class="sidebar-link">
            <i class="bi bi-tags"></i>
            <span>Types de besoins</span>
        </a>
        <a href="admin/statistiques.php" class="sidebar-link">
            <i class="bi bi-graph-up"></i>
            <span>Statistiques</span>
        </a>
        <a href="admin/predictions.php" class="sidebar-link">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Prédictions</span>
        </a>
        <?php endif; ?>
        
        <div style="margin: 20px 0; border-top: 1px solid rgba(0, 0, 0, 0.1);"></div>
        
        <a href="profil.php" class="sidebar-link">
            <i class="bi bi-person"></i>
            <span>Mon profil</span>
        </a>
        <a href="notifications.php" class="sidebar-link active">
            <i class="bi bi-bell"></i>
            <span>Notifications</span>
        </a>
        
        <a href="logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Déconnexion</span>
        </a>
    </aside>

    <div class="container">
        <!-- Page Title -->
        <div class="page-title">
            <div class="page-header">
                <div>
                    <h1>
                        <i class="bi bi-bell"></i>
                        Notifications
                    </h1>
                    <div class="stats-badge">
                        <?php echo count($notifications); ?> notification(s) au total
                        <?php if($non_lues > 0): ?>
                            • <strong><?php echo $non_lues; ?> non lue(s)</strong>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if($non_lues > 0): ?>
                    <a href="notifications.php?marquer_toutes_lues=1" class="btn btn-primary">
                        <i class="bi bi-check-all"></i> Tout marquer comme lu
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Messages -->
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i>
                <div>
                    <strong>Succès !</strong>
                    <p style="margin: 0;"><?php echo $success; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    <strong>Erreur !</strong>
                    <p style="margin: 0;"><?php echo $error; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Notifications List -->
        <div class="card">
            <?php if(count($notifications) > 0): ?>
                <?php foreach($notifications as $notif): ?>
                    <div class="notification-item <?php echo $notif['lu'] == 0 ? 'non-lue' : ''; ?>">
                        <div class="notification-content">
                            <?php
                            $icon_data = [
                                'nouvelle_demande' => ['class' => 'icon-nouvelle', 'icon' => 'bi-file-earmark-plus'],
                                'validation' => ['class' => 'icon-validation', 'icon' => 'bi-check-circle'],
                                'rejet' => ['class' => 'icon-rejet', 'icon' => 'bi-x-circle'],
                                'commentaire' => ['class' => 'icon-commentaire', 'icon' => 'bi-chat-left-text'],
                                'traitement' => ['class' => 'icon-traitement', 'icon' => 'bi-gear'],
                                'cloture' => ['class' => 'icon-cloture', 'icon' => 'bi-check-square']
                            ];
                            $icon_info = isset($icon_data[$notif['type']]) ? $icon_data[$notif['type']] : ['class' => 'icon-nouvelle', 'icon' => 'bi-bell'];
                            ?>
                            <div class="notification-icon <?php echo $icon_info['class']; ?>">
                                <i class="bi <?php echo $icon_info['icon']; ?>"></i>
                            </div>
                            <div class="notification-details">
                                <div class="notification-title">
                                    <?php echo htmlspecialchars($notif['message']); ?>
                                    <?php if($notif['lu'] == 0): ?>
                                        <span class="badge badge-new">
                                            <i class="bi bi-circle-fill" style="font-size: 8px;"></i> Nouveau
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="notification-time">
                                    <i class="bi bi-clock"></i>
                                    <?php 
                                    $date = new DateTime($notif['date_creation']);
                                    $maintenant = new DateTime();
                                    $diff = $maintenant->diff($date);
                                    
                                    if($diff->days == 0) {
                                        if($diff->h == 0) {
                                            if($diff->i == 0) {
                                                echo "À l'instant";
                                            } else {
                                                echo "Il y a " . $diff->i . " minute" . ($diff->i > 1 ? 's' : '');
                                            }
                                        } else {
                                            echo "Il y a " . $diff->h . " heure" . ($diff->h > 1 ? 's' : '');
                                        }
                                    } else if($diff->days == 1) {
                                        echo "Hier à " . $date->format('H:i');
                                    } else if($diff->days < 7) {
                                        echo "Il y a " . $diff->days . " jours";
                                    } else {
                                        echo $date->format('d/m/Y à H:i');
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="notification-actions">
                                <?php if($notif['demande_id']): ?>
                                    <a href="demandes/details.php?id=<?php echo $notif['demande_id']; ?>" 
                                       class="btn btn-sm btn-outline-primary"
                                       title="Voir la demande">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if($notif['lu'] == 0): ?>
                                    <a href="notifications.php?marquer_lu=1&id=<?php echo $notif['id']; ?>" 
                                       class="btn btn-sm btn-outline-success"
                                       title="Marquer comme lu">
                                        <i class="bi bi-check"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="notifications.php?supprimer=1&id=<?php echo $notif['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Supprimer cette notification ?')"
                                   title="Supprimer">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-bell-slash"></i>
                    <h3>Aucune notification</h3>
                    <p>Vous n'avez pas encore de notifications</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Simple et direct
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

        // Fermer les alertes après 5 secondes
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.3s';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            });
        }, 5000);
    </script>
</body>
</html>