<?php
// Chemin: includes/navbar.php
// Design Moderne Bleu/Blanc avec Logo Vectoros

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

if(in_array($current_dir, ['admin', 'demandes'])) {
    $base_url = '../';
} else {
    $base_url = '';
}
?>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm" style="border-bottom: 2px solid #e5e7eb;">
    <div class="container-fluid px-4">
        <!-- Logo Vectoros -->
        <a class="navbar-brand d-flex align-items-center py-2" href="<?php echo $base_url; ?>dashboard.php" style="transition: all 0.3s ease;">
            <img src="<?php echo $base_url; ?>assets/images/vectoros-logo.png" 
                 alt="Vectoros Logo" 
                 class="logo-navbar"
                 style="width: 42px; height: 42px; margin-right: 12px; object-fit: contain;">
            
            <div>
                <span style="font-size: 1.25rem; font-weight: 700; color: #1e40af; letter-spacing: -0.5px;">Vectoros</span>
                <small style="display: block; font-size: 0.7rem; color: #9ca3af; margin-top: -2px; font-weight: 500;">Gestion des Besoins</small>
            </div>
        </a>
        
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <!-- Bouton Nouvelle Demande (Demandeur) -->
                <?php if($_SESSION['role'] == 'demandeur'): ?>
                <li class="nav-item">
                    <a class="btn btn-primary btn-sm d-flex align-items-center px-3 py-2" 
                       href="<?php echo $base_url; ?>demandes/nouvelle.php"
                       style="border-radius: 8px; font-weight: 500; gap: 6px;">
                        <i class="bi bi-plus-circle"></i>
                        <span>Nouvelle demande</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <!-- Notifications -->
                <li class="nav-item">
                    <a class="nav-link position-relative d-flex align-items-center justify-content-center" 
                       href="<?php echo $base_url; ?>notifications.php"
                       style="width: 40px; height: 40px; border-radius: 10px; transition: all 0.3s;">
                        <i class="bi bi-bell" style="font-size: 1.2rem; color: #6b7280;"></i>
                        <?php 
                        try {
                            if(!class_exists('Database')) require_once __DIR__ . '/../config/Database.php';
                            $db_nav = Database::getInstance();
                            $conn_nav = $db_nav->getConnection();
                            $stmt_nav = $conn_nav->prepare("SELECT COUNT(*) as nb FROM notifications WHERE user_id = ? AND lu = 0");
                            $stmt_nav->execute([$_SESSION['user_id']]);
                            $notif_count = $stmt_nav->fetch(PDO::FETCH_ASSOC)['nb'];
                            if($notif_count > 0): 
                        ?>
                        <span class="position-absolute badge rounded-pill bg-danger" 
                              style="top: 5px; right: 5px; font-size: 0.65rem; padding: 3px 6px;">
                            <?php echo $notif_count; ?>
                        </span>
                        <?php endif; } catch(Exception $e) {} ?>
                    </a>
                </li>
                
                <!-- Profil Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center px-3 py-2" 
                       href="#" 
                       role="button" 
                       data-bs-toggle="dropdown"
                       style="border-radius: 10px; transition: all 0.3s; background: #f9fafb;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" 
                                 style="width: 36px; height: 36px; background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%); color: white; font-weight: 600; font-size: 0.9rem;">
                                <?php echo strtoupper(substr($_SESSION['prenom'], 0, 1)); ?>
                            </div>
                            <div class="d-none d-lg-block text-start">
                                <div style="font-size: 0.875rem; font-weight: 600; color: #1f2937; line-height: 1.2;">
                                    <?php echo htmlspecialchars($_SESSION['prenom']); ?>
                                </div>
                                <small style="font-size: 0.7rem; color: #9ca3af;">
                                    <?php 
                                    echo match($_SESSION['role']) {
                                        'admin' => 'Administrateur',
                                        'validateur' => 'Validateur',
                                        'demandeur' => 'Demandeur',
                                        default => 'Utilisateur'
                                    };
                                    ?>
                                </small>
                            </div>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" style="border-radius: 12px; min-width: 220px;">
                        <li>
                            <a class="dropdown-item d-flex align-items-center py-2" href="<?php echo $base_url; ?>profil.php">
                                <i class="bi bi-person me-2 text-primary"></i>
                                <span>Mon Profil</span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="<?php echo $base_url; ?>logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>
                                <span>Déconnexion</span>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
/* Navbar Styles */
.navbar {
    backdrop-filter: blur(10px);
}

.navbar-brand:hover {
    transform: translateY(-2px);
}

.navbar-brand:hover .logo-navbar {
    transform: rotate(5deg) scale(1.05);
    transition: transform 0.3s ease;
}

.nav-link:hover {
    background: #f3f4f6 !important;
}

.dropdown-menu {
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dropdown-item {
    transition: all 0.2s ease;
    border-radius: 6px;
    margin: 2px 8px;
}

.dropdown-item:hover {
    background: #eff6ff;
    padding-left: 20px;
}

.btn-primary {
    background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
    border: none;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
}
</style>