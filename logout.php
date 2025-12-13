<?php
// Chemin: logout.php
// Gestion de la déconnexion

session_start();

// Détruire toutes les variables de session
$_SESSION = array();

// Détruire le cookie de session si présent
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-42000, '/');
}

// Détruire la session
session_destroy();

// Rediriger vers la page de connexion avec message
header("Location: index.php?logout=success");
exit();
?>