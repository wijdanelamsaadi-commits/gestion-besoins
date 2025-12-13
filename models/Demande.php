<?php
// Chemin: models/Demande.php
// VERSION CORRIGÉE COMPLÈTE

class Demande {
    private $conn;
    private $table = "demandes";

    public $id;
    public $demandeur_id;
    public $type_besoin_id;
    public $titre;
    public $description;
    public $urgence;
    public $statut;
    public $date_creation;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer une demande
    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  (demandeur_id, type_besoin_id, titre, description, urgence, statut) 
                  VALUES (:demandeur_id, :type_besoin_id, :titre, :description, :urgence, 'en_attente')";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':demandeur_id', $this->demandeur_id);
        $stmt->bindParam(':type_besoin_id', $this->type_besoin_id);
        $stmt->bindParam(':titre', $this->titre);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':urgence', $this->urgence);
        
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            $this->ajouterHistorique($this->id, $this->demandeur_id, "Création de la demande");
            return true;
        }
        return false;
    }

    // Lire toutes les demandes
    public function read() {
        $query = "SELECT d.*, 
                         u.nom as demandeur_nom, u.prenom as demandeur_prenom, u.service,
                         t.libelle as type_besoin
                  FROM " . $this->table . " d
                  INNER JOIN users u ON d.demandeur_id = u.id
                  INNER JOIN types_besoins t ON d.type_besoin_id = t.id
                  ORDER BY d.date_creation DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Lire les demandes d'un utilisateur
    public function readByUser($user_id) {
        $query = "SELECT d.*, t.libelle as type_besoin
                  FROM " . $this->table . " d
                  INNER JOIN types_besoins t ON d.type_besoin_id = t.id
                  WHERE d.demandeur_id = :user_id
                  ORDER BY d.date_creation DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt;
    }

    // CORRECTION : Méthode readByValidateur avec gestion du filtre statut
    public function readByValidateur($validateur_id, $statut = null) {
        // Requête de base
        $query = "SELECT 
                    d.id,
                    d.demandeur_id,
                    d.type_besoin_id,
                    d.titre,
                    d.description,
                    d.urgence,
                    d.statut,
                    d.date_creation,
                    u.nom as demandeur_nom, 
                    u.prenom as demandeur_prenom,
                    u.service,
                    t.libelle as type_besoin
                  FROM " . $this->table . " d
                  INNER JOIN users u ON d.demandeur_id = u.id
                  INNER JOIN types_besoins t ON d.type_besoin_id = t.id
                  WHERE u.chef_id = :validateur_id";
        
        // Ajouter le filtre de statut si spécifié
        if ($statut !== null) {
            $query .= " AND d.statut = :statut";
        }
        
        // Tri par priorité
        $query .= " ORDER BY 
                    CASE 
                        WHEN d.statut = 'en_attente' THEN 1
                        WHEN d.statut = 'en_validation' THEN 2
                        ELSE 3
                    END,
                    CASE d.urgence 
                        WHEN 'urgente' THEN 1 
                        WHEN 'moyenne' THEN 2 
                        WHEN 'faible' THEN 3 
                    END,
                    d.date_creation DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':validateur_id', $validateur_id, PDO::PARAM_INT);
        
        // Ajouter le paramètre statut si nécessaire
        if ($statut !== null) {
            $stmt->bindParam(':statut', $statut, PDO::PARAM_STR);
        }
        
        $stmt->execute();
        
        return $stmt;
    }

    // Lire une demande par ID
    public function readOne() {
        $query = "SELECT d.*, 
                         u.nom as demandeur_nom, u.prenom as demandeur_prenom, u.email as demandeur_email, u.service,
                         t.libelle as type_besoin, t.description as type_description
                  FROM " . $this->table . " d
                  INNER JOIN users u ON d.demandeur_id = u.id
                  INNER JOIN types_besoins t ON d.type_besoin_id = t.id
                  WHERE d.id = :id
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->demandeur_id = $row['demandeur_id'];
            $this->type_besoin_id = $row['type_besoin_id'];
            $this->titre = $row['titre'];
            $this->description = $row['description'];
            $this->urgence = $row['urgence'];
            $this->statut = $row['statut'];
            $this->date_creation = $row['date_creation'];
            return $row;
        }
        return false;
    }

    // Mettre à jour une demande
    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET type_besoin_id = :type_besoin_id, titre = :titre, 
                      description = :description, urgence = :urgence
                  WHERE id = :id AND statut = 'en_attente'";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':type_besoin_id', $this->type_besoin_id);
        $stmt->bindParam(':titre', $this->titre);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':urgence', $this->urgence);
        $stmt->bindParam(':id', $this->id);
        
        return $stmt->execute();
    }

    // Mettre à jour le statut
    public function updateStatut($nouveau_statut, $user_id) {
        $query = "UPDATE " . $this->table . " SET statut = :statut WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':statut', $nouveau_statut);
        $stmt->bindParam(':id', $this->id);
        
        if($stmt->execute()) {
            $this->ajouterHistorique($this->id, $user_id, "Changement de statut vers: " . $nouveau_statut);
            return true;
        }
        return false;
    }

    // Supprimer une demande
    public function delete() {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id AND statut = 'en_attente'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        return $stmt->execute();
    }

    // Obtenir les statistiques
    public function getStatistiques($user_id = null, $role = null) {
        $where = "";
        if($role == 'demandeur' && $user_id) {
            $where = "WHERE demandeur_id = " . intval($user_id);
        } elseif($role == 'validateur' && $user_id) {
            $where = "WHERE demandeur_id IN (SELECT id FROM users WHERE chef_id = " . intval($user_id) . ")";
        }
        
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
                    SUM(CASE WHEN statut = 'en_validation' THEN 1 ELSE 0 END) as en_validation,
                    SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as validee,
                    SUM(CASE WHEN statut = 'rejetee' THEN 1 ELSE 0 END) as rejetee,
                    SUM(CASE WHEN statut = 'en_traitement' THEN 1 ELSE 0 END) as en_traitement,
                    SUM(CASE WHEN statut = 'traitee' THEN 1 ELSE 0 END) as traitee
                  FROM " . $this->table . " " . $where;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch();
    }

    // Ajouter à l'historique
    private function ajouterHistorique($demande_id, $user_id, $action, $details = null) {
        try {
            $query = "INSERT INTO historique (demande_id, user_id, action, details) 
                      VALUES (:demande_id, :user_id, :action, :details)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':demande_id', $demande_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':details', $details);
            $stmt->execute();
        } catch(Exception $e) {
            // Silencieux si erreur d'historique
        }
    }

    // Obtenir l'historique d'une demande
    public function getHistorique($demande_id) {
        $query = "SELECT h.*, u.nom, u.prenom 
                  FROM historique h
                  INNER JOIN users u ON h.user_id = u.id
                  WHERE h.demande_id = :demande_id
                  ORDER BY h.date_action DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':demande_id', $demande_id);
        $stmt->execute();
        return $stmt;
    }
}
?>