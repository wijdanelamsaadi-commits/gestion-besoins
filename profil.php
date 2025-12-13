<?php
session_start();
require_once "config/Database.php";
require_once "models/User.php";

if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$database = Database::getInstance();
$db = $database->getConnection();

$user = new User($db);
$user->id = $_SESSION['user_id'];
$currentUser = $user->readOne();

$success = "";
$error = "";

// Mettre à jour les infos personnelles
if(isset($_POST['update_info'])) {
    $user->nom = $_POST['nom'];
    $user->prenom = $_POST['prenom'];
    $user->email = $_POST['email'];
    $user->service = $_POST['service'];

    if ($user->emailExists($user->email, $user->id)) {
        $error = "Cet email est déjà utilisé !";
    } else {
        if ($user->update()) {
            $success = "Informations mises à jour avec succès !";
            $_SESSION['nom'] = $user->nom;
            $_SESSION['prenom'] = $user->prenom;
            $currentUser = $user->readOne();
        } else {
            $error = "Erreur lors de la mise à jour.";
        }
    }
}

// Modifier mot de passe
if(isset($_POST['update_password'])) {
    $ancien = $_POST['old_password'];
    $nouveau = $_POST['new_password'];
    $confirme = $_POST['confirm_password'];

    if(!password_verify($ancien, $currentUser['mot_de_passe'])) {
        $error = "Ancien mot de passe incorrect !";
    } elseif($nouveau !== $confirme) {
        $error = "Les mots de passe ne correspondent pas !";
    } elseif(strlen($nouveau) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères !";
    } else {
        if($user->updatePassword($nouveau)) {
            $success = "Mot de passe modifié avec succès.";
        } else {
            $error = "Erreur lors de la mise à jour du mot de passe.";
        }
    }
}

// Photo
if(isset($_POST['upload_photo']) && isset($_FILES['photo'])) {
    $photo = $_FILES['photo'];
    
    if($photo['error'] == 4) {
        $error = "Veuillez sélectionner une photo.";
    } elseif($photo['error'] == 0) {
        $upload_dir = "uploads/photos/";
        
        if(!is_dir($upload_dir)) {
            if(!mkdir($upload_dir, 0777, true)) {
                $error = "Impossible de créer le dossier uploads/photos/";
            }
        }
        
        if(!$error) {
            $ext = strtolower(pathinfo($photo['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif'];
            
            if($photo['size'] > 5242880) {
                $error = "La photo ne doit pas dépasser 5 Mo.";
            } elseif(!in_array($ext, $allowed)) {
                $error = "Format non supporté. Utilisez JPG, PNG ou GIF.";
            } else {
                $new_name = "user_".$user->id."_".time().".".$ext;
                $path = $upload_dir.$new_name;
                
                if(move_uploaded_file($photo['tmp_name'], $path)){
                    if(!empty($currentUser['photo'])) {
                        $old_file = $upload_dir.$currentUser['photo'];
                        if(file_exists($old_file)) @unlink($old_file);
                    }
                    
                    $stmt = $db->prepare("UPDATE users SET photo=:p WHERE id=:id");
                    $stmt->bindParam(':p', $new_name);
                    $stmt->bindParam(':id', $user->id);
                    
                    if($stmt->execute()) {
                        $success = "Photo mise à jour avec succès !";
                        $currentUser = $user->readOne();
                    } else {
                        $error = "Erreur lors de la mise à jour de la base de données.";
                        @unlink($path);
                    }
                } else {
                    $error = "Erreur lors de l'upload.";
                }
            }
        }
    }
}

// Supprimer photo
if(isset($_POST['delete_photo'])){
    if(!empty($currentUser['photo'])) {
        $file = "uploads/photos/".$currentUser['photo'];
        if(file_exists($file)) @unlink($file);
    }
    $stmt = $db->prepare("UPDATE users SET photo=NULL WHERE id=:id");
    $stmt->bindParam(':id', $user->id);
    
    if($stmt->execute()) {
        $success = "Photo supprimée avec succès !";
        $currentUser = $user->readOne();
    } else {
        $error = "Erreur lors de la suppression de la photo.";
    }
}

$roles = ['admin' => 'Administrateur', 'validateur' => 'Validateur', 'demandeur' => 'Demandeur'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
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

.btn-primary {
    background: linear-gradient(135deg, #8b6b61, #c28c8c);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(194, 140, 140, 0.3);
}

.btn-success {
    background: linear-gradient(135deg, #5cb85c, #4cae4c);
    color: white;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(92, 184, 92, 0.3);
}

.btn-warning {
    background: linear-gradient(135deg, #f0ad4e, #ec971f);
    color: white;
}

.btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(240, 173, 78, 0.3);
}

.btn-danger {
    background: #ffffff;
    color: #d9534f;
    border: 1px solid #d9534f;
}

.btn-danger:hover {
    background: #fef0f0;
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

/* ============================================
   PROFILE SECTION
============================================ */
.profile-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
    max-width: 1000px;
    margin: 0 auto;
}

.profile-header-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.profile-banner {
    height: 180px;
    background: linear-gradient(135deg, #8b6b61, #c28c8c);
    position: relative;
}

.profile-main-info {
    padding: 0 30px 30px;
    position: relative;
}

.profile-photo-container {
    position: relative;
    margin-top: -80px;
    margin-bottom: 20px;
    width: 150px;
}

.profile-photo-container:hover .photo-overlay {
    opacity: 1;
}

.profile-photo {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid #ffffff;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    display: block;
    background: #e9ecef;
    cursor: pointer;
    transition: all 0.3s;
}

.profile-photo:hover {
    opacity: 0.9;
}

.photo-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s;
    cursor: pointer;
}

.photo-overlay-text {
    color: white;
    font-size: 12px;
    font-weight: 500;
    text-align: center;
    line-height: 1.4;
}

.photo-overlay-text i {
    display: block;
    font-size: 24px;
    margin-bottom: 5px;
}

.edit-photo-btn {
    position: absolute;
    bottom: 5px;
    right: 5px;
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: #333333;
    border: 3px solid #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.2);
    color: white;
}

.edit-photo-btn:hover {
    background: #8b6b61;
    transform: scale(1.1);
}

.edit-photo-btn i {
    font-size: 20px;
}

.profile-name-section {
    margin-bottom: 15px;
}

.profile-name {
    font-size: 28px;
    font-weight: 600;
    color: #333;
    margin: 0 0 5px 0;
}

.profile-headline {
    font-size: 16px;
    color: #666;
    margin: 0 0 8px 0;
}

.profile-meta {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    color: #666;
    font-size: 14px;
    margin-bottom: 20px;
}

.profile-meta-item {
    display: flex;
    align-items: center;
    gap: 6px;
}

.profile-meta-item i {
    color: #c28c8c;
}

.profile-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* Section Cards */
.section-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid #e0e0e0;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.section-title {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.section-title i {
    color: #c28c8c;
    font-size: 20px;
}

.about-text {
    line-height: 1.6;
    color: #666;
    font-size: 14px;
}

.details-grid {
    display: grid;
    gap: 15px;
}

.detail-row {
    display: grid;
    grid-template-columns: 140px 1fr;
    gap: 15px;
    align-items: start;
    padding: 12px 0;
    border-bottom: 1px solid #f3f4f6;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    font-weight: 600;
    color: #333;
    font-size: 14px;
}

.detail-value {
    color: #666;
    font-size: 14px;
}

/* Badge */
.badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
    border: 1px solid;
}

.badge-primary { 
    background: rgba(194, 140, 140, 0.15); 
    border-color: rgba(194, 140, 140, 0.4); 
    color: #8b6b61; 
}

.badge-success { 
    background: rgba(92, 184, 92, 0.15); 
    border-color: rgba(92, 184, 92, 0.4); 
    color: #3d7a3d; 
}

/* Alerts */
.alert {
    background: #ffffff;
    border: 1px solid;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    display: flex;
    align-items: start;
    gap: 15px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    animation: slideIn 0.5s ease;
}

@keyframes slideIn {
    from { transform: translateX(-20px); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

.alert-success {
    border-color: #5cb85c;
    background: #f0f9f0;
    color: #3d7a3d;
}

.alert-error {
    border-color: #d9534f;
    background: #fef0f0;
    color: #a94442;
}

.alert i {
    font-size: 24px;
    flex-shrink: 0;
}

.alert-info {
    background: rgba(194, 140, 140, 0.1);
    border: 1px solid rgba(194, 140, 140, 0.3);
    border-left: 4px solid #c28c8c;
    color: #666;
}

.alert-info strong {
    color: #8b6b61;
}

/* ============================================
   MODAL
============================================ */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(5px);
    z-index: 1001;
    align-items: center;
    justify-content: center;
}

.modal.active {
    display: flex;
}

.modal-content {
    background: #ffffff;
    border-radius: 15px;
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
    animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
    from { transform: translateY(-50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.modal-header {
    padding: 25px 30px;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    font-size: 20px;
    color: #333;
    font-weight: 600;
}

.modal-close {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    border: none;
    background: #f8f9fa;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.modal-close:hover {
    background: #e0e0e0;
    transform: rotate(90deg);
}

.modal-body {
    padding: 30px;
}

/* Form Elements */
.form-group {
    margin-bottom: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
    font-size: 14px;
}

label i {
    color: #c28c8c;
    margin-right: 5px;
}

input[type="text"],
input[type="email"],
input[type="password"],
input[type="file"] {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: #f8f9fa;
    color: #333;
}

input[type="text"]:focus,
input[type="email"]:focus,
input[type="password"]:focus {
    outline: none;
    border-color: #c28c8c;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(194, 140, 140, 0.1);
}

small {
    display: block;
    color: #666;
    font-size: 12px;
    margin-top: 5px;
}

/* ============================================
   RESPONSIVE
============================================ */
@media (max-width: 968px) {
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

    .profile-grid {
        max-width: 100%;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .profile-name {
        font-size: 24px;
    }

    .profile-actions {
        flex-direction: column;
    }

    .profile-actions .btn {
        width: 100%;
    }

    .detail-row {
        grid-template-columns: 1fr;
        gap: 5px;
    }

    .modal-content {
        width: 95%;
        margin: 20px;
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
        
        <a href="profil.php" class="sidebar-link active">
            <i class="bi bi-person"></i>
            <span>Mon profil</span>
        </a>
        <a href="Notifications.php" class="sidebar-link">
            <i class="bi bi-house-door"></i>
            <span>Notifications</span>
        </a>
        
        <a href="logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Déconnexion</span>
        </a>
    </aside>
    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <div class="container">
        
        <!-- Page Title -->
        <div class="page-title">
            <div class="page-header">
                <div>
                    <h1>
                        <i class="bi bi-person-circle"></i>
                        Mon Profil
                    </h1>
                    <p>Gérez vos informations personnelles et paramètres</p>
                </div>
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
        <div class="alert alert-error">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Erreur !</strong>
                <p style="margin: 0;"><?php echo $error; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="profile-grid">
            <!-- Profile Header Card -->
            <div class="profile-header-card">
                <div class="profile-banner"></div>
                <div class="profile-main-info">
                    <div class="profile-photo-container" onclick="openModal('photoModal')">
                        <?php 
                        $photo_src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTUwIiBoZWlnaHQ9IjE1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTUwIiBoZWlnaHQ9IjE1MCIgZmlsbD0iI2U5ZWNlZiIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LXNpemU9IjYwIiBmaWxsPSIjOGI2YjYxIiBmb250LWZhbWlseT0iQXJpYWwiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj4/PC90ZXh0Pjwvc3ZnPg==';
                        
                        if(!empty($currentUser['photo'])) {
                            $photo_path = 'uploads/photos/'.htmlspecialchars($currentUser['photo']);
                            if(file_exists($photo_path)) $photo_src = $photo_path;
                        }
                        ?>
                        <img src="<?php echo $photo_src; ?>" class="profile-photo" alt="Photo" id="profileImage">
                        <div class="photo-overlay">
                            <div class="photo-overlay-text">
                                <i class="bi bi-camera"></i>
                                Ajouter ou modifier<br>votre photo
                            </div>
                        </div>
                        <div class="edit-photo-btn">
                            <i class="bi bi-camera"></i>
                        </div>
                    </div>

                    <div class="profile-name-section">
                        <h2 class="profile-name">
                            <?php echo htmlspecialchars($currentUser['prenom'].' '.$currentUser['nom']); ?>
                        </h2>
                        <p class="profile-headline">
                            <?php echo $roles[$currentUser['role']] ?? ucfirst($currentUser['role']); ?>
                            <?php if(!empty($currentUser['service'])): ?>
                                - <?php echo htmlspecialchars($currentUser['service']); ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="profile-meta">
                        <div class="profile-meta-item">
                            <i class="bi bi-envelope"></i>
                            <?php echo htmlspecialchars($currentUser['email']); ?>
                        </div>
                        <?php if(!empty($currentUser['service'])): ?>
                        <div class="profile-meta-item">
                            <i class="bi bi-building"></i>
                            <?php echo htmlspecialchars($currentUser['service']); ?>
                        </div>
                        <?php endif; ?>
                        <div class="profile-meta-item">
                            <i class="bi bi-shield-check"></i>
                            <?php echo ucfirst($currentUser['statut']); ?>
                        </div>
                    </div>

                    <div class="profile-actions">
                        <button onclick="openModal('editModal')" class="btn btn-primary">
                            <i class="bi bi-pencil"></i>
                            Modifier le profil
                        </button>
                        <button onclick="openModal('passwordModal')" class="btn btn-secondary">
                            <i class="bi bi-key"></i>
                            Changer le mot de passe
                        </button>
                    </div>
                </div>
            </div>

            <!-- About Section -->
            <div class="section-card">
                <h3 class="section-title">
                    <i class="bi bi-info-circle"></i>
                    À propos
                </h3>
                <div class="about-text">
                    <p>Membre de l'équipe Tecnova depuis la création du compte. 
                    Accès aux fonctionnalités de <?php echo strtolower($roles[$currentUser['role']] ?? $currentUser['role']); ?> 
                    pour la gestion des demandes internes.</p>
                </div>
            </div>

            <!-- Details Section -->
            <div class="section-card">
                <h3 class="section-title">
                    <i class="bi bi-card-list"></i>
                    Détails du compte
                </h3>
                <div class="details-grid">
                    <div class="detail-row">
                        <div class="detail-label">Nom complet</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($currentUser['prenom'].' '.$currentUser['nom']); ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Email</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($currentUser['email']); ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Service</div>
                        <div class="detail-value">
                            <?php echo !empty($currentUser['service']) ? htmlspecialchars($currentUser['service']) : 'Non spécifié'; ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Rôle</div>
                        <div class="detail-value">
                            <span class="badge badge-primary">
                                <?php echo $roles[$currentUser['role']] ?? ucfirst($currentUser['role']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Statut</div>
                        <div class="detail-value">
                            <span class="badge badge-success">
                                <i class="bi bi-check-circle"></i>
                                <?php echo ucfirst($currentUser['statut']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Edit Profile -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Modifier mes informations</h3>
                <button class="modal-close" onclick="closeModal('editModal')">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="bi bi-person"></i> Nom *</label>
                            <input type="text" name="nom" value="<?php echo htmlspecialchars($currentUser['nom'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="bi bi-person"></i> Prénom *</label>
                            <input type="text" name="prenom" value="<?php echo htmlspecialchars($currentUser['prenom'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="bi bi-envelope"></i> Email *</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>" required>
                        <small><i class="bi bi-info-circle"></i> Utilisé pour la connexion</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="bi bi-building"></i> Service</label>
                        <input type="text" name="service" value="<?php echo htmlspecialchars($currentUser['service'] ?? ''); ?>" placeholder="Ex: RH, IT, Finance...">
                    </div>
                    
                    <button type="submit" name="update_info" class="btn btn-success" style="width: 100%;">
                        <i class="bi bi-check-circle"></i>
                        Enregistrer les modifications
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Change Password -->
    <div class="modal" id="passwordModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Modifier le mot de passe</h3>
                <button class="modal-close" onclick="closeModal('passwordModal')">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info" style="margin-bottom: 20px;">
                    <i class="bi bi-shield-lock"></i>
                    <div>
                        <strong>Sécurité</strong>
                        <p style="margin: 0;">Utilisez un mot de passe fort (minimum 6 caractères)</p>
                    </div>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label><i class="bi bi-lock"></i> Ancien mot de passe *</label>
                        <input type="password" name="old_password" required autocomplete="current-password">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="bi bi-lock-fill"></i> Nouveau mot de passe *</label>
                        <input type="password" name="new_password" required minlength="6" autocomplete="new-password">
                        <small>Minimum 6 caractères</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="bi bi-lock-fill"></i> Confirmer le mot de passe *</label>
                        <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password">
                    </div>
                    
                    <button type="submit" name="update_password" class="btn btn-warning" style="width: 100%;">
                        <i class="bi bi-shield-check"></i>
                        Changer le mot de passe
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Change Photo -->
    <div class="modal" id="photoModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Photo de profil</h3>
                <button class="modal-close" onclick="closeModal('photoModal')">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="modal-body">
                <div style="text-align: center; margin-bottom: 25px;">
                    <img src="<?php echo $photo_src; ?>" style="width: 150px; height: 150px; border-radius: 50%; border: 4px solid #c28c8c; object-fit: cover;" id="previewImage">
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label><i class="bi bi-cloud-upload"></i> Choisir une nouvelle photo</label>
                        <input type="file" name="photo" id="photoInput" accept="image/*">
                        <small>JPG, PNG, GIF (max 5MB)</small>
                    </div>
                    <button type="submit" name="upload_photo" class="btn btn-primary" style="width: 100%;">
                        <i class="bi bi-upload"></i>
                        Changer la photo
                    </button>
                </form>
                
                <?php if(!empty($currentUser['photo'])): ?>
                <form method="POST" style="margin-top: 15px;" onsubmit="return confirm('Supprimer cette photo ?');">
                    <button type="submit" name="delete_photo" class="btn btn-danger" style="width: 100%;">
                        <i class="bi bi-trash"></i>
                        Supprimer la photo
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Close modal on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(this.id);
                }
            });
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(modal => {
                    closeModal(modal.id);
                });
            }
        });

        // Prévisualisation image
        document.getElementById('photoInput')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 5242880) {
                    alert('La photo ne doit pas dépasser 5 Mo');
                    this.value = '';
                    return;
                }
                
                const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format non supporté. Utilisez JPG, PNG ou GIF.');
                    this.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewImg = document.getElementById('previewImage');
                    const profileImg = document.getElementById('profileImage');
                    if(previewImg) previewImg.src = e.target.result;
                    if(profileImg) profileImg.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });

        // Close alerts automatically
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                if(!alert.classList.contains('alert-info')) {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => alert.remove(), 300);
                }
            });
        }, 5000);

        // Card animations on load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.profile-header-card, .section-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>