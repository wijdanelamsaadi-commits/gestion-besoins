<?php
// Chemin: includes/sidebar.php
// VERSION AVEC VOTRE IMAGE LOGO

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Si on est dans un sous-dossier (admin, demandes), remonter d'un niveau
if(in_array($current_dir, ['admin', 'demandes'])) {
    $base_url = '../';
} else {
    $base_url = '';
}
?>
<nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-white sidebar border-end">
    <div class="position-sticky pt-3">
        <!-- Logo Vectoros en haut du sidebar -->
        <div class="text-center mb-4 pb-3 border-bottom">
            <a href="<?php echo $base_url; ?>dashboard.php" class="text-decoration-none">
                <!-- VOTRE IMAGE LOGO ICI -->
                <img src="<?php echo $base_url; ?>assets/images/vectoros-logo.png" 
                     alt="Vectoros Logo" 
                     class="logo-sidebar"
                     style="width: 60px; height: 60px; margin-bottom: 10px; object-fit: contain;">
                
                <div style="font-size: 1.1rem; font-weight: 700; color: #1e40af; letter-spacing: -0.5px;">Vectoros</div>
                <small style="font-size: 0.7rem; color: #6b7280;">Gestion des Besoins</small>
            </a>
        </div>
        
        <ul class="nav flex-column">
            <!-- TABLEAU DE BORD - Tous les rôles -->
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" 
                   href="<?php echo $base_url; ?>dashboard.php">
                    <i class="bi bi-house-door"></i> Tableau de bord
                </a>
            </li>
            
            <!-- DEMANDEUR -->
            <?php if($_SESSION['role'] == 'demandeur'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'nouvelle.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>demandes/nouvelle.php">
                        <i class="bi bi-plus-circle"></i> Nouvelle demande
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'mes_demandes.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>demandes/mes_demandes.php">
                        <i class="bi bi-file-earmark-text"></i> Mes demandes
                    </a>
                </li>
            <?php endif; ?>
            
            <!-- VALIDATEUR -->
            <?php if($_SESSION['role'] == 'validateur'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'a_valider.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>demandes/a_valider.php">
                        <i class="bi bi-clipboard-check"></i> À valider
                        <?php
                        try {
                            if(!class_exists('Database')) {
                                require_once __DIR__ . '/../config/Database.php';
                            }
                            if(!class_exists('Demande')) {
                                require_once __DIR__ . '/../models/Demande.php';
                            }
                            
                            $db_sidebar = Database::getInstance();
                            $conn_sidebar = $db_sidebar->getConnection();
                            $demande_sidebar = new Demande($conn_sidebar);
                            $stats_sidebar = $demande_sidebar->getStatistiques($_SESSION['user_id'], $_SESSION['role']);
                            
                            if(isset($stats_sidebar['en_attente']) && $stats_sidebar['en_attente'] > 0):
                        ?>
                        <span class="badge bg-warning text-dark rounded-pill float-end">
                            <?php echo $stats_sidebar['en_attente']; ?>
                        </span>
                        <?php 
                            endif;
                        } catch(Exception $e) {
                            error_log("Erreur sidebar stats: " . $e->getMessage());
                        }
                        ?>
                    </a>
                </li>
            <?php endif; ?>
            
            <!-- ADMIN -->
            <?php if($_SESSION['role'] == 'admin'): ?>
                <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-3 mb-1 text-muted">
                    <span>ADMINISTRATION</span>
                </h6>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'demandes.php' && $current_dir == 'admin') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>admin/demandes.php">
                        <i class="bi bi-file-earmark-text"></i> Toutes les demandes
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'utilisateurs.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>admin/utilisateurs.php">
                        <i class="bi bi-people"></i> Utilisateurs
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'types_besoins.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>admin/types_besoins.php">
                        <i class="bi bi-tags"></i> Types de besoins
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'statistiques.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>admin/statistiques.php">
                        <i class="bi bi-graph-up"></i> Statistiques
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'predictions.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>admin/predictions.php">
                        <i class="bi bi-graph-up-arrow"></i> Prédictions
                    </a>
                </li>
            <?php endif; ?>
        </ul>
        
        <hr class="my-3">
        
        <!-- SECTION COMPTE -->
        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mb-1 text-muted">
            <span>MON COMPTE</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'notifications.php') ? 'active' : ''; ?>" 
                   href="<?php echo $base_url; ?>notifications.php">
                    <i class="bi bi-bell"></i> Notifications
                    <?php 
                    try {
                        if(!class_exists('Database')) {
                            require_once __DIR__ . '/../config/Database.php';
                        }
                        $db_notif = Database::getInstance();
                        $conn_notif = $db_notif->getConnection();
                        $stmt_notif = $conn_notif->prepare("SELECT COUNT(*) as nb FROM notifications WHERE user_id = ? AND lu = 0");
                        $stmt_notif->execute([$_SESSION['user_id']]);
                        $notif_count = $stmt_notif->fetch(PDO::FETCH_ASSOC)['nb'];
                        
                        if($notif_count > 0): 
                    ?>
                    <span class="badge bg-danger rounded-pill float-end">
                        <?php echo $notif_count; ?>
                    </span>
                    <?php 
                        endif;
                    } catch(Exception $e) {
                        error_log("Erreur sidebar notifications: " . $e->getMessage());
                    }
                    ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'profil.php') ? 'active' : ''; ?>" 
                   href="<?php echo $base_url; ?>profil.php">
                    <i class="bi bi-person"></i> Mon profil
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="<?php echo $base_url; ?>logout.php">
                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                </a>
            </li>
        </ul>
    </div>
</nav>

<style>
.sidebar {
    min-height: calc(100vh - 56px);
    box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
    overflow-y: auto;
}

.sidebar-heading {
    font-size: .75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
}

.sidebar .nav-link {
    font-weight: 500;
    color: #4b5563;
    padding: 0.75rem 1rem;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    border-left: 3px solid transparent;
    border-radius: 0 8px 8px 0;
    margin: 2px 8px 2px 0;
}

.sidebar .nav-link:hover {
    color: #1e40af;
    background: linear-gradient(90deg, rgba(30, 64, 175, 0.05) 0%, rgba(6, 182, 212, 0.05) 100%);
    text-decoration: none;
    border-left-color: #06b6d4;
}

.sidebar .nav-link.active {
    color: #1e40af;
    background: linear-gradient(90deg, rgba(30, 64, 175, 0.1) 0%, rgba(6, 182, 212, 0.1) 100%);
    border-left-color: #1e40af;
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(30, 64, 175, 0.15);
}

.sidebar .nav-link i {
    margin-right: 0.75rem;
    font-size: 1.1rem;
    width: 20px;
    text-align: center;
}

.sidebar .badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    margin-left: auto;
}

.sidebar hr {
    border-color: rgba(0, 0, 0, 0.08);
}

/* Logo hover effect */
.logo-sidebar {
    transition: transform 0.3s ease, filter 0.3s ease;
}

.sidebar a[href*="dashboard.php"]:hover .logo-sidebar {
    transform: scale(1.1) rotate(5deg);
    filter: brightness(1.1);
}

/* Amélioration mobile */
@media (max-width: 767.98px) {
    .sidebar {
        position: fixed;
        top: 56px;
        bottom: 0;
        left: -100%;
        transition: left 0.3s ease;
        z-index: 1000;
        width: 260px;
    }
    
    .sidebar.show {
        left: 0;
    }
}
</style>