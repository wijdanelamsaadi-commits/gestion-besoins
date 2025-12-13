<?php
// Chemin: admin/add_user.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';

// CORRECTION ICI - Utiliser getInstance()
$database = Database::getInstance();
$db = $database->getConnection();

$error = '';
$success = '';

// Récupérer les chefs
$query_chefs = "SELECT id, nom, prenom, role FROM users WHERE role IN ('validateur', 'admin') AND statut = 'actif' ORDER BY nom";
$stmt_chefs = $db->query($query_chefs);
$chefs = $stmt_chefs->fetchAll(PDO::FETCH_ASSOC);

// TRAITEMENT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $password = $_POST['mot_de_passe'];
    $role = $_POST['role'];
    $service = trim($_POST['service']);
    $chef_id = !empty($_POST['chef_id']) ? intval($_POST['chef_id']) : null;

    // Validation basique
    if (empty($nom) || empty($prenom) || empty($email) || empty($password) || empty($role) || empty($service)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        try {
            // Vérifier si l'email existe déjà
            $check_query = "SELECT id FROM users WHERE email = ?";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute([$email]);
            
            if ($check_stmt->fetch()) {
                $error = "Cet email est déjà utilisé.";
            } else {
                $query = "INSERT INTO users (nom, prenom, email, mot_de_passe, role, chef_id, service, statut) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, 'actif')";
                
                $stmt = $db->prepare($query);
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                
                $result = $stmt->execute([
                    $nom,
                    $prenom,
                    $email,
                    $hashed,
                    $role,
                    $chef_id,
                    $service
                ]);
                
                if ($result) {
                    header("Location: utilisateurs.php?success=created");
                    exit();
                } else {
                    $error = "Erreur lors de la création.";
                }
            }
        } catch (PDOException $e) {
            $error = "Erreur base de données: " . $e->getMessage();
        }
    }
}

$roles_labels = ['admin' => 'Administrateur', 'validateur' => 'Validateur', 'demandeur' => 'Demandeur'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un utilisateur - Tecnova</title>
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

/* CONTAINER */
.container {
    max-width: 900px;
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
    margin: 0;
    font-weight: 600;
}

.page-title h1 i {
    color: #c28c8c;
    font-size: 30px;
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

.alert-danger {
    border-color: #d9534f;
    background: #fef0f0;
    color: #a94442;
}

.alert i {
    font-size: 24px;
    flex-shrink: 0;
}

/* FORM CARD */
.form-card {
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 14px;
    color: #333;
    margin-bottom: 8px;
    font-weight: 500;
}

.form-group label i {
    color: #c28c8c;
    margin-right: 5px;
}

.form-control {
    padding: 12px 16px;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.form-control:focus {
    outline: none;
    border-color: #c28c8c;
    background: white;
    box-shadow: 0 0 0 3px rgba(194, 140, 140, 0.1);
}

.form-actions {
    display: flex;
    gap: 12px;
    padding-top: 20px;
    border-top: 1px solid #e0e0e0;
    margin-top: 20px;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .container {
        padding-top: 90px;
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

    .form-row {
        grid-template-columns: 1fr;
    }

    .page-title {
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
                    <span class="user-role">Administrateur</span>
                </div>
            </div>
        </div>
        
        <div class="top-bar-right">
            <a href="utilisateurs.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i>
                Retour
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

    <div class="container">
        <!-- Page Title -->
        <div class="page-title">
            <h1>
                <i class="bi bi-person-plus"></i>
                Ajouter un utilisateur
            </h1>
        </div>

        <!-- Error Alert -->
        <?php if($error): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Erreur !</strong>
                <p style="margin: 0;"><?php echo htmlspecialchars($error); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="form-card">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>
                            <i class="bi bi-person"></i>
                            Nom *
                        </label>
                        <input type="text" class="form-control" name="nom" required>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="bi bi-person"></i>
                            Prénom *
                        </label>
                        <input type="text" class="form-control" name="prenom" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>
                            <i class="bi bi-envelope"></i>
                            Email *
                        </label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="bi bi-lock"></i>
                            Mot de passe *
                        </label>
                        <input type="password" class="form-control" name="mot_de_passe" minlength="6" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>
                            <i class="bi bi-shield-check"></i>
                            Rôle *
                        </label>
                        <select class="form-control" name="role" required>
                            <option value="">-- Sélectionner --</option>
                            <option value="demandeur">Demandeur</option>
                            <option value="validateur">Validateur</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="bi bi-building"></i>
                            Service *
                        </label>
                        <input type="text" class="form-control" name="service" required>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label>
                        <i class="bi bi-person-badge"></i>
                        Chef hiérarchique (optionnel)
                    </label>
                    <select class="form-control" name="chef_id">
                        <option value="">-- Aucun --</option>
                        <?php foreach ($chefs as $chef): ?>
                            <option value="<?= $chef['id'] ?>">
                                <?= htmlspecialchars($chef['prenom'] . ' ' . $chef['nom'] . ' (' . ucfirst($chef['role']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i>
                        Créer l'utilisateur
                    </button>
                    <a href="utilisateurs.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i>
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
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