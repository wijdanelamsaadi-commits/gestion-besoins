<?php
// Chemin: admin/delete_demande.php
// Suppression de demande par l'admin

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "ID de demande manquant.";
    header("Location: demandes.php");
    exit();
}

$database = Database::getInstance();
$db = $database->getConnection();
$demande = new Demande($db);

$demande->id = $_GET['id'];
$row = $demande->readOne();

if (!$row) {
    $_SESSION['error'] = "Demande introuvable.";
    header("Location: demandes.php");
    exit();
}

if ($row['statut'] !== 'en_attente') {
    $_SESSION['error'] = "Seules les demandes en attente peuvent être supprimées.";
    header("Location: demandes.php");
    exit();
}

if ($demande->delete()) {
    $_SESSION['success'] = "Demande #" . $demande->id . " supprimée avec succès.";
} else {
    $_SESSION['error'] = "Erreur lors de la suppression de la demande.";
}

header("Location: demandes.php");
exit();
?>