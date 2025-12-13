<?php
// Chemin: models/Message.php
// Modèle pour gérer les messages de la messagerie avec audio

class Message {
    private $conn;
    private $table = "messages";

    public $id;
    public $demande_id;
    public $expediteur_id;
    public $destinataire_id;
    public $message;
    public $piece_jointe;
    public $audio_fichier;
    public $duree_audio;
    public $lu;
    public $date_envoi;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer un message
    public function create() {
        try {
            $query = "INSERT INTO " . $this->table . " 
                      (demande_id, expediteur_id, destinataire_id, message, piece_jointe, audio_fichier, duree_audio, lu, date_envoi) 
                      VALUES (:demande_id, :expediteur_id, :destinataire_id, :message, :piece_jointe, :audio_fichier, :duree_audio, 0, NOW())";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(':demande_id', $this->demande_id);
            $stmt->bindParam(':expediteur_id', $this->expediteur_id);
            $stmt->bindParam(':destinataire_id', $this->destinataire_id);
            $stmt->bindParam(':message', $this->message);
            $stmt->bindParam(':piece_jointe', $this->piece_jointe);
            $stmt->bindParam(':audio_fichier', $this->audio_fichier);
            $stmt->bindParam(':duree_audio', $this->duree_audio);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur create message: " . $e->getMessage());
            return false;
        }
    }

    // Récupérer les messages d'une demande
    public function getMessagesByDemande($demande_id) {
        try {
            // Vérifier si les colonnes audio existent
            $check_query = "SHOW COLUMNS FROM " . $this->table . " LIKE 'audio_fichier'";
            $stmt_check = $this->conn->prepare($check_query);
            $stmt_check->execute();
            $has_audio = $stmt_check->rowCount() > 0;
            
            if ($has_audio) {
                $query = "SELECT m.*,
                                 u1.nom as expediteur_nom, u1.prenom as expediteur_prenom, u1.email as expediteur_email,
                                 u2.nom as destinataire_nom, u2.prenom as destinataire_prenom, u2.email as destinataire_email
                          FROM " . $this->table . " m
                          INNER JOIN users u1 ON m.expediteur_id = u1.id
                          INNER JOIN users u2 ON m.destinataire_id = u2.id
                          WHERE m.demande_id = :demande_id
                          ORDER BY m.date_envoi ASC";
            } else {
                // Fallback si les colonnes audio n'existent pas encore
                $query = "SELECT m.*,
                                 NULL as audio_fichier,
                                 NULL as duree_audio,
                                 u1.nom as expediteur_nom, u1.prenom as expediteur_prenom, u1.email as expediteur_email,
                                 u2.nom as destinataire_nom, u2.prenom as destinataire_prenom, u2.email as destinataire_email
                          FROM " . $this->table . " m
                          INNER JOIN users u1 ON m.expediteur_id = u1.id
                          INNER JOIN users u2 ON m.destinataire_id = u2.id
                          WHERE m.demande_id = :demande_id
                          ORDER BY m.date_envoi ASC";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':demande_id', $demande_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("Query executed for demande_id=" . $demande_id . ", rows=" . count($result));
            
            return $result ? $result : [];
        } catch (PDOException $e) {
            error_log("Erreur getMessagesByDemande: " . $e->getMessage());
            return [];
        }
    }

    // Marquer un message comme lu
    public function markAsRead($message_id) {
        try {
            $query = "UPDATE " . $this->table . " SET lu = 1 WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $message_id);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur markAsRead: " . $e->getMessage());
            return false;
        }
    }

    // Marquer tous les messages d'une demande comme lus pour un utilisateur
    public function markAllAsReadForUser($demande_id, $user_id) {
        try {
            $query = "UPDATE " . $this->table . " 
                      SET lu = 1 
                      WHERE demande_id = :demande_id 
                      AND destinataire_id = :user_id 
                      AND lu = 0";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':demande_id', $demande_id);
            $stmt->bindParam(':user_id', $user_id);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur markAllAsReadForUser: " . $e->getMessage());
            return false;
        }
    }

    // Compter les messages non lus pour un utilisateur
    public function countUnreadForUser($user_id, $demande_id = null) {
        try {
            $query = "SELECT COUNT(*) as total 
                      FROM " . $this->table . " 
                      WHERE destinataire_id = :user_id AND lu = 0";
            
            if ($demande_id !== null) {
                $query .= " AND demande_id = :demande_id";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($demande_id !== null) {
                $stmt->bindParam(':demande_id', $demande_id);
            }
            
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['total'];
        } catch (PDOException $e) {
            error_log("Erreur countUnreadForUser: " . $e->getMessage());
            return 0;
        }
    }

    // Supprimer un message (et ses fichiers associés)
    public function delete() {
        try {
            // Récupérer les fichiers avant suppression
            $query = "SELECT piece_jointe, audio_fichier FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Supprimer de la base
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id);
            $success = $stmt->execute();
            
            // Supprimer les fichiers si la suppression DB a réussi
            if ($success && $row) {
                if ($row['piece_jointe'] && file_exists('../uploads/' . $row['piece_jointe'])) {
                    unlink('../uploads/' . $row['piece_jointe']);
                }
                if (isset($row['audio_fichier']) && $row['audio_fichier'] && file_exists('../uploads/' . $row['audio_fichier'])) {
                    unlink('../uploads/' . $row['audio_fichier']);
                }
            }
            
            return $success;
        } catch (PDOException $e) {
            error_log("Erreur delete message: " . $e->getMessage());
            return false;
        }
    }

    // Récupérer les participants d'une demande (pour la messagerie)
    public function getParticipants($demande_id) {
        try {
            $query = "SELECT DISTINCT 
                        u.id, u.nom, u.prenom, u.email, u.role
                      FROM users u
                      WHERE u.id IN (
                        -- Le demandeur
                        SELECT demandeur_id FROM demandes WHERE id = :demande_id1
                        
                        UNION
                        
                        -- Le chef du demandeur (validateur)
                        SELECT u2.chef_id 
                        FROM users u2 
                        INNER JOIN demandes d ON u2.id = d.demandeur_id 
                        WHERE d.id = :demande_id2 AND u2.chef_id IS NOT NULL
                        
                        UNION
                        
                        -- Les admins
                        SELECT id FROM users WHERE role = 'admin'
                      )
                      ORDER BY 
                        CASE u.role 
                            WHEN 'admin' THEN 1 
                            WHEN 'validateur' THEN 2 
                            WHEN 'demandeur' THEN 3 
                        END, 
                        u.nom, u.prenom";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':demande_id1', $demande_id, PDO::PARAM_INT);
            $stmt->bindParam(':demande_id2', $demande_id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur getParticipants: " . $e->getMessage());
            return [];
        }
    }
}
?>