<?php
// Chemin: models/Validation.php

class Validation {
    private $conn;
    private $table = "validations";

    public $id;
    public $demande_id;
    public $validateur_id;
    public $decision;
    public $commentaire;
    public $date_validation;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer une validation
    public function create() {
        try {
            // Vérifier que le validateur est bien le chef du demandeur
            $query_check = "SELECT d.demandeur_id, u.chef_id 
                           FROM demandes d
                           INNER JOIN users u ON d.demandeur_id = u.id
                           WHERE d.id = :demande_id AND u.chef_id = :validateur_id";
            
            $stmt_check = $this->conn->prepare($query_check);
            $stmt_check->bindParam(':demande_id', $this->demande_id);
            $stmt_check->bindParam(':validateur_id', $this->validateur_id);
            $stmt_check->execute();
            
            if($stmt_check->rowCount() == 0) {
                return false; // Pas autorisé
            }

            // Commencer la transaction
            $this->conn->beginTransaction();

            // Insérer la validation
            $query = "INSERT INTO " . $this->table . " 
                      (demande_id, validateur_id, decision, commentaire) 
                      VALUES (:demande_id, :validateur_id, :decision, :commentaire)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':demande_id', $this->demande_id);
            $stmt->bindParam(':validateur_id', $this->validateur_id);
            $stmt->bindParam(':decision', $this->decision);
            $stmt->bindParam(':commentaire', $this->commentaire);
            
            if(!$stmt->execute()) {
                $this->conn->rollBack();
                return false;
            }

            // Mettre à jour le statut de la demande
            $nouveau_statut = ($this->decision == 'approuvee') ? 'validee' : 'rejetee';
            $query_update = "UPDATE demandes SET statut = :statut WHERE id = :demande_id";
            $stmt_update = $this->conn->prepare($query_update);
            $stmt_update->bindParam(':statut', $nouveau_statut);
            $stmt_update->bindParam(':demande_id', $this->demande_id);
            
            if(!$stmt_update->execute()) {
                $this->conn->rollBack();
                return false;
            }

            // Ajouter à l'historique
            $action = ($this->decision == 'approuvee') ? "Demande validée" : "Demande rejetée";
            $query_hist = "INSERT INTO historique (demande_id, user_id, action, details) 
                          VALUES (:demande_id, :user_id, :action, :details)";
            $stmt_hist = $this->conn->prepare($query_hist);
            $stmt_hist->bindParam(':demande_id', $this->demande_id);
            $stmt_hist->bindParam(':user_id', $this->validateur_id);
            $stmt_hist->bindParam(':action', $action);
            $stmt_hist->bindParam(':details', $this->commentaire);
            $stmt_hist->execute();

            // Créer une notification pour le demandeur (si la table existe)
            try {
                $query_notif = "INSERT INTO notifications (user_id, demande_id, message, type) 
                               SELECT d.demandeur_id, d.id, :message, :type
                               FROM demandes d WHERE d.id = :demande_id";
                $stmt_notif = $this->conn->prepare($query_notif);
                $message = ($this->decision == 'approuvee') 
                    ? "Votre demande a été approuvée" 
                    : "Votre demande a été rejetée";
                $type = ($this->decision == 'approuvee') ? 'validation' : 'rejet';
                $stmt_notif->bindParam(':message', $message);
                $stmt_notif->bindParam(':type', $type);
                $stmt_notif->bindParam(':demande_id', $this->demande_id);
                $stmt_notif->execute();
            } catch(Exception $e) {
                // Si la table notifications n'existe pas, continuer quand même
            }

            // Valider la transaction
            $this->conn->commit();
            return true;

        } catch(Exception $e) {
            if($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Erreur validation: " . $e->getMessage());
            return false;
        }
    }

    // Vérifier si une validation existe déjà
    public function validationExists($demande_id, $validateur_id) {
        $query = "SELECT id FROM " . $this->table . " 
                  WHERE demande_id = :demande_id AND validateur_id = :validateur_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':demande_id', $demande_id);
        $stmt->bindParam(':validateur_id', $validateur_id);
        $stmt->execute();
        
        return ($stmt->rowCount() > 0);
    }

    // Obtenir les validations d'une demande
    public function getByDemande($demande_id) {
        $query = "SELECT v.*, u.nom, u.prenom, u.email 
                  FROM " . $this->table . " v
                  INNER JOIN users u ON v.validateur_id = u.id
                  WHERE v.demande_id = :demande_id
                  ORDER BY v.date_validation DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':demande_id', $demande_id);
        $stmt->execute();
        return $stmt;
    }

    // Obtenir une validation par ID
    public function readOne() {
        $query = "SELECT v.*, u.nom as validateur_nom, u.prenom as validateur_prenom 
                  FROM " . $this->table . " v
                  INNER JOIN users u ON v.validateur_id = u.id
                  WHERE v.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return $stmt->fetch();
        }
        return false;
    }
}
?>