<?php
// Chemin: demandes/traiter.php

session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    $demande = new Demande($db);
    
    $demande->id = $_POST['demande_id'];
    $nouveau_statut = $_POST['nouveau_statut'];
    $commentaire = isset($_POST['commentaire']) ? htmlspecialchars($_POST['commentaire']) : '';
    
    if($demande->updateStatut($nouveau_statut, $_SESSION['user_id'])) {
        // Créer une notification pour le demandeur
        $query_demandeur = "SELECT demandeur_id FROM demandes WHERE id = :id";
        $stmt = $db->prepare($query_demandeur);
        $stmt->bindParam(':id', $demande->id);
        $stmt->execute();
        $demandeur = $stmt->fetch();
        
        if($demandeur) {
            $message = "Le statut de votre demande #" . $demande->id . " a été mis à jour : " . str_replace('_', ' ', $nouveau_statut);
            $query_notif = "INSERT INTO notifications (user_id, demande_id, message, type) 
                           VALUES (:user_id, :demande_id, :message, 'statut_update')";
            $stmt_notif = $db->prepare($query_notif);
            $stmt_notif->execute([
                ':user_id' => $demandeur['demandeur_id'],
                ':demande_id' => $demande->id,
                ':message' => $message
            ]);
        }
        
        $_SESSION['success_message'] = "Le statut de la demande a été mis à jour avec succès.";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la mise à jour du statut.";
    }
}

header("Location: details.php?id=" . $_POST['demande_id']);
exit();
?>