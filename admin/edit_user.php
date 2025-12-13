<?php
// Chemin: admin/modifier_utilisateur.php
// VERSION CORRIGÉE - Gestion complète des erreurs

session_start();

// Vérifier l'authentification admin
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/User.php';

// Vérifier que l'ID est fourni
if (!isset($_GET['id']) || empty($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: utilisateurs.php?error=invalid_id");
    exit();
}

$user_id = intval($_GET['id']);

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

// Récupérer les informations de l'utilisateur
$user->id = $user_id;
$userData = $user->readOne();

if (!$userData) {
    header("Location: utilisateurs.php?error=notfound");
    exit();
}

// Récupérer la liste des chefs
$stmt_chefs = $user->getValidateurs();
$chefs = $stmt_chefs ? $stmt_chefs->fetchAll(PDO::FETCH_ASSOC) : [];

$error = '';
$success = '';

// TRAITEMENT DU FORMULAIRE
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $service = trim($_POST['service']);
    $chef_id = !empty($_POST['chef_id']) ? intval($_POST['chef_id']) : null;
    $statut = $_POST['statut'];

    // Validation
    if (empty($nom) || empty($prenom) || empty($email) || empty($role) || empty($service)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format d'email invalide.";
    } else {
        // Mise à jour de l'utilisateur
        $user->id = $user_id;
        $user->nom = $nom;
        $user->prenom = $prenom;
        $user->email = $email;
        $user->role = $role;
        $user->service = $service;
        $user->chef_id = $chef_id;
        $user->statut = $statut;

        try {
            if ($user->updateAdmin()) {
                header("Location: utilisateurs.php?success=updated");
                exit();
            } else {
                $error = "Erreur lors de la modification de l'utilisateur. L'email existe peut-être déjà.";
            }
        } catch (Exception $e) {
            $error = "Erreur de base de données : " . $e->getMessage();
            error_log("Erreur modification utilisateur: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un utilisateur - Gestion des Besoins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .form-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .required-field::after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body class="bg-light">

<!-- Navbar -->
<?php include '../includes/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <!-- En-tête -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-pencil"></i> Modifier un utilisateur</h2>
                    <p class="text-muted">Modifier les informations de l'utilisateur #<?php echo $user_id; ?></p>
                </div>
                <a href="utilisateurs.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Retour à la liste
                </a>
            </div>

            <!-- Messages d'erreur -->
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <strong>Erreur :</strong> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Formulaire -->
            <div class="card form-card">
                <div class="card-body p-4">
                    <form method="POST" action="" id="editUserForm">
                        <div class="row">
                            <!-- Nom -->
                            <div class="col-md-6 mb-3">
                                <label for="nom" class="form-label required-field">Nom</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="nom" 
                                       name="nom" 
                                       value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : htmlspecialchars($userData['nom']); ?>" 
                                       required>
                            </div>

                            <!-- Prénom -->
                            <div class="col-md-6 mb-3">
                                <label for="prenom" class="form-label required-field">Prénom</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="prenom" 
                                       name="prenom" 
                                       value="<?php echo isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : htmlspecialchars($userData['prenom']); ?>" 
                                       required>
                            </div>

                            <!-- Email -->
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label required-field">Email</label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : htmlspecialchars($userData['email']); ?>" 
                                       required>
                            </div>

                            <!-- Rôle -->
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label required-field">Rôle</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="demandeur" <?php echo ($userData['role'] == 'demandeur') ? 'selected' : ''; ?>>
                                        Demandeur (Employé)
                                    </option>
                                    <option value="validateur" <?php echo ($userData['role'] == 'validateur') ? 'selected' : ''; ?>>
                                        Validateur (Chef)
                                    </option>
                                    <option value="admin" <?php echo ($userData['role'] == 'admin') ? 'selected' : ''; ?>>
                                        Administrateur
                                    </option>
                                </select>
                            </div>

                            <!-- Service -->
                            <div class="col-md-6 mb-3">
                                <label for="service" class="form-label required-field">Service</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="service" 
                                       name="service" 
                                       value="<?php echo isset($_POST['service']) ? htmlspecialchars($_POST['service']) : htmlspecialchars($userData['service']); ?>" 
                                       required>
                            </div>

                            <!-- Statut -->
                            <div class="col-md-6 mb-3">
                                <label for="statut" class="form-label required-field">Statut</label>
                                <select class="form-select" id="statut" name="statut" required>
                                    <option value="actif" <?php echo ($userData['statut'] == 'actif') ? 'selected' : ''; ?>>
                                        Actif
                                    </option>
                                    <option value="inactif" <?php echo ($userData['statut'] == 'inactif') ? 'selected' : ''; ?>>
                                        Inactif
                                    </option>
                                </select>
                            </div>

                            <!-- Chef hiérarchique -->
                            <div class="col-md-12 mb-4">
                                <label for="chef_id" class="form-label">Chef hiérarchique (optionnel)</label>
                                <select class="form-select" id="chef_id" name="chef_id">
                                    <option value="">-- Aucun chef --</option>
                                    <?php foreach ($chefs as $chef): ?>
                                        <?php if($chef['id'] != $user_id): // Empêcher qu'un utilisateur soit son propre chef ?>
                                        <option value="<?php echo $chef['id']; ?>" 
                                                <?php echo ($userData['chef_id'] == $chef['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($chef['prenom'] . ' ' . $chef['nom'] . ' - ' . ucfirst($chef['role'])); ?>
                                        </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Sélectionnez le responsable hiérarchique de cet utilisateur</small>
                            </div>
                        </div>

                        <hr>

                        <!-- Boutons d'action -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Enregistrer les modifications
                            </button>
                            <a href="utilisateurs.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Annuler
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Changer le mot de passe -->
            <div class="card mt-3">
                <div class="card-header bg-warning">
                    <h5 class="mb-0"><i class="bi bi-key"></i> Réinitialiser le mot de passe</h5>
                </div>
                <div class="card-body">
                    <p>Pour modifier le mot de passe de cet utilisateur, créez une page dédiée ou ajoutez cette fonctionnalité.</p>
                    <button class="btn btn-warning" onclick="alert('Fonctionnalité à implémenter')">
                        <i class="bi bi-key"></i> Changer le mot de passe
                    </button>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Validation avant soumission
document.getElementById('editUserForm').addEventListener('submit', function(e) {
    const nom = document.getElementById('nom').value.trim();
    const prenom = document.getElementById('prenom').value.trim();
    const email = document.getElementById('email').value.trim();
    
    if (!nom || !prenom || !email) {
        alert('Veuillez remplir tous les champs obligatoires.');
        e.preventDefault();
        return false;
    }
    
    // Validation email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Veuillez entrer un email valide.');
        e.preventDefault();
        return false;
    }
    
    return true;
});
</script>
</body>
</html>