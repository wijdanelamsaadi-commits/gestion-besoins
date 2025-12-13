<?php
session_start();

// Inclure la connexion PDO et le modèle User
require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/../models/User.php";

// Initialisation du message d'erreur
$error = "";

// Vérifier si le formulaire a été soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'] ?? '';
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    // Connexion à la base
    $database = new Database();
    $db = $database->getConnection();

    // Création de l'objet User
    $user = new User($db);

    // Tentative de login
    if ($user->login($email, $mot_de_passe)) {
        // Connexion réussie : enregistrer les informations dans la session
        $_SESSION['user_id'] = $user->id;
        $_SESSION['nom'] = $user->nom;
        $_SESSION['prenom'] = $user->prenom;
        $_SESSION['role'] = $user->role;

        // Redirection vers le dashboard
        header("Location: ../dashboard.php");
        exit();
    } else {
        $error = "Email ou mot de passe incorrect, ou compte inactif.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-container {
            background: white;
            padding: 25px 35px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 350px;
        }
        h2 {
            text-align: center;
            color: #333;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-top: 8px;
            margin-bottom: 15px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }
        input[type="submit"] {
            width: 100%;
            padding: 10px;
            background: #73a1d2ff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background: #6c9ccfff;
        }
        .error {
            color: red;
            margin-bottom: 15px;
            text-align: center;
        }
        .forgot {
            text-align: center;
            margin-top: 10px;
        }
        .forgot a {
            text-decoration: none;
            color: #69a0dcff;
        }
    </style>
</head>
<body>
<div class="login-container">
    <h2>Connexion</h2>
    <?php if($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="">
        <label>Email :</label>
        <input type="email" name="email" required>
        <label>Mot de passe :</label>
        <input type="password" name="mot_de_passe" required>
        <input type="submit" value="Se connecter">
    </form>
    <div class="forgot">
        <a href="#">Mot de passe oublié ?</a>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
