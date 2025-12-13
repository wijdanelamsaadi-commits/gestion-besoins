<?php
// Chemin: admin/supprimer_utilisateur.php

// Démarrer la session seulement si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier l'authentification admin
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/User.php';

// Vérifier que l'ID est fourni et valide
if (!isset($_GET['id']) || empty($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: utilisateurs.php?error=invalid_id");
    exit();
}

$user_id = intval($_GET['id']);

// Empêcher la suppression de son propre compte
if ($user_id == $_SESSION['user_id']) {
    header("Location: utilisateurs.php?error=selfdelete");
    exit();
}

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();
$user = new User($db);

// Vérifier que l'utilisateur existe avant de le supprimer
$user->id = $user_id;
$userData = $user->readOne();

if (!$userData) {
    header("Location: utilisateurs.php?error=notfound");
    exit();
}

// Confirmation de suppression (optionnel - via GET avec token CSRF)
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    // Vérifier le token CSRF si vous en utilisez un
    if (isset($_GET['token']) && $_GET['token'] === $_SESSION['csrf_token']) {
        // Supprimer l'utilisateur
        if ($user->delete()) {
            // Log de l'action (optionnel mais recommandé)
            error_log("Admin " . $_SESSION['user_id'] . " a supprimé l'utilisateur " . $user_id);
            
            header("Location: utilisateurs.php?success=deleted");
            exit();
        } else {
            header("Location: utilisateurs.php?error=deletefailed");
            exit();
        }
    } else {
        header("Location: utilisateurs.php?error=invalid_token");
        exit();
    }
}

// Générer un token CSRF pour la confirmation
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmer la suppression - Gestion des Besoins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f0f2f5;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .confirmation-card {
            max-width: 500px;
            margin: 100px auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 32px;
        }

        .warning-icon {
            font-size: 3rem;
            color: #e85b69ff;
            text-align: center;
            margin-bottom: 20px;
        }

        .user-info {
            background-color: #f8f9fa;
            padding: 16px;
            border-radius: 6px;
            margin: 20px 0;
        }

        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn {
            flex: 1;
        }
    </style>
</head>
<body>

<div class="confirmation-card">
    <div class="warning-icon">
        <i class="bi bi-exclamation-triangle"></i>
    </div>

    <h3 class="text-center mb-3">Confirmer la suppression</h3>
    
    <p class="text-center text-muted">
        Êtes-vous sûr de vouloir supprimer cet utilisateur ? Cette action est irréversible.
    </p>

    <div class="user-info">
        <p class="mb-2"><strong>Nom :</strong> <?= htmlspecialchars($userData['nom'] . ' ' . $userData['prenom']) ?></p>
        <p class="mb-2"><strong>Email :</strong> <?= htmlspecialchars($userData['email']) ?></p>
        <p class="mb-2"><strong>Rôle :</strong> <?= htmlspecialchars(ucfirst($userData['role'])) ?></p>
        <p class="mb-0"><strong>Service :</strong> <?= htmlspecialchars($userData['service']) ?></p>
    </div>

    <div class="alert alert-warning" role="alert">
        <i class="bi bi-info-circle"></i> 
        <strong>Attention :</strong> La suppression de cet utilisateur supprimera également toutes ses demandes associées.
    </div>

    <div class="btn-group">
        <a href="supprimer_utilisateur.php?id=<?= $user_id ?>&confirm=yes&token=<?= $_SESSION['csrf_token'] ?>" 
           class="btn btn-danger">
            <i class="bi bi-trash"></i> Confirmer la suppression
        </a>
        <a href="utilisateurs.php" class="btn btn-secondary">
            <i class="bi bi-x-circle"></i> Annuler
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>