<?php
// Chemin: models/User.php
// VERSION CORRIGÉE ET STABLE

class User {
    private $conn;
    private $table = "users";

    public $id;
    public $nom;
    public $prenom;
    public $email;
    public $mot_de_passe;
    public $role;
    public $chef_id;
    public $service;
    public $statut;

    public function __construct($db) {
        $this->conn = $db;
    }

    /* -----------------------------------
        AUTHENTIFICATION
    ----------------------------------- */
    public function login($email, $password) {
        try {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE email = :email AND statut = 'actif'
                      LIMIT 1";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if ($stmt->rowCount() == 1) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (password_verify($password, $row['mot_de_passe'])) {
                    $this->id       = $row['id'];
                    $this->nom      = $row['nom'];
                    $this->prenom   = $row['prenom'];
                    $this->email    = $row['email'];
                    $this->role     = $row['role'];
                    $this->chef_id  = $row['chef_id'];
                    $this->service  = $row['service'];

                    return true;
                }
            }
            return false;

        } catch (PDOException $e) {
            error_log("Erreur login: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        CREER UN UTILISATEUR
    ----------------------------------- */
    public function create() {
        try {
            $query = "INSERT INTO " . $this->table . "
                      (nom, prenom, email, mot_de_passe, role, chef_id, service, statut)
                      VALUES (:nom, :prenom, :email, :password, :role, :chef_id, :service, 'actif')";

            $stmt = $this->conn->prepare($query);

            $this->nom      = htmlspecialchars(strip_tags($this->nom));
            $this->prenom   = htmlspecialchars(strip_tags($this->prenom));
            $this->email    = htmlspecialchars(strip_tags($this->email));
            $this->service  = htmlspecialchars(strip_tags($this->service));

            $hashed_password = password_hash($this->mot_de_passe, PASSWORD_DEFAULT);

            $stmt->bindParam(':nom', $this->nom);
            $stmt->bindParam(':prenom', $this->prenom);
            $stmt->bindParam(':email', $this->email);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':role', $this->role);

            if ($this->chef_id === null || $this->chef_id === "" || $this->chef_id == 0) {
                $stmt->bindValue(':chef_id', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':chef_id', $this->chef_id, PDO::PARAM_INT);
            }

            $stmt->bindParam(':service', $this->service);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("Erreur création utilisateur: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        LIRE TOUS LES UTILISATEURS
    ----------------------------------- */
    public function read() {
        try {
            $query = "SELECT u.*, 
                        c.nom as chef_nom, 
                        c.prenom as chef_prenom
                      FROM " . $this->table . " u
                      LEFT JOIN " . $this->table . " c ON u.chef_id = c.id
                      ORDER BY u.nom ASC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            return $stmt;

        } catch (PDOException $e) {
            error_log("Erreur read utilisateurs: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        LIRE UN UTILISATEUR PAR ID
    ----------------------------------- */
    public function readOne() {
        try {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE id = :id LIMIT 1";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() == 1) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                $this->nom          = $row['nom'];
                $this->prenom       = $row['prenom'];
                $this->email        = $row['email'];
                $this->role         = $row['role'];
                $this->chef_id      = $row['chef_id'];
                $this->service      = $row['service'];
                $this->statut       = $row['statut'];
                $this->mot_de_passe = $row['mot_de_passe'];

                return $row;
            }
            return false;

        } catch (PDOException $e) {
            error_log("Erreur readOne: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        UPDATE UTILISATEUR (profil)
    ----------------------------------- */
    public function update() {
        try {
            $query = "UPDATE " . $this->table . "
                      SET nom = :nom,
                          prenom = :prenom,
                          email = :email,
                          service = :service
                      WHERE id = :id";

            $stmt = $this->conn->prepare($query);

            $this->nom      = htmlspecialchars(strip_tags($this->nom));
            $this->prenom   = htmlspecialchars(strip_tags($this->prenom));
            $this->email    = htmlspecialchars(strip_tags($this->email));
            $this->service  = htmlspecialchars(strip_tags($this->service));

            $stmt->bindParam(':nom', $this->nom);
            $stmt->bindParam(':prenom', $this->prenom);
            $stmt->bindParam(':email', $this->email);
            $stmt->bindParam(':service', $this->service);
            $stmt->bindParam(':id', $this->id);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("Erreur update: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        UPDATE UTILISATEUR (admin)
    ----------------------------------- */
    public function updateAdmin() {
        try {
            $query = "UPDATE " . $this->table . "
                      SET nom = :nom,
                          prenom = :prenom,
                          email = :email,
                          role = :role,
                          chef_id = :chef_id,
                          service = :service,
                          statut = :statut
                      WHERE id = :id";

            $stmt = $this->conn->prepare($query);

            $this->nom      = htmlspecialchars(strip_tags($this->nom));
            $this->prenom   = htmlspecialchars(strip_tags($this->prenom));
            $this->email    = htmlspecialchars(strip_tags($this->email));
            $this->service  = htmlspecialchars(strip_tags($this->service));

            $stmt->bindParam(':nom', $this->nom);
            $stmt->bindParam(':prenom', $this->prenom);
            $stmt->bindParam(':email', $this->email);
            $stmt->bindParam(':role', $this->role);

            if ($this->chef_id === null || $this->chef_id === "" || $this->chef_id == 0) {
                $stmt->bindValue(':chef_id', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':chef_id', $this->chef_id, PDO::PARAM_INT);
            }

            $stmt->bindParam(':service', $this->service);
            $stmt->bindParam(':statut', $this->statut);
            $stmt->bindParam(':id', $this->id);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("Erreur updateAdmin: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        UPDATE MOT DE PASSE
    ----------------------------------- */
    public function updatePassword($nouveau_mdp) {
        try {
            $query = "UPDATE " . $this->table . "
                      SET mot_de_passe = :mdp
                      WHERE id = :id";

            $stmt = $this->conn->prepare($query);

            $hashed = password_hash($nouveau_mdp, PASSWORD_DEFAULT);

            $stmt->bindParam(':mdp', $hashed);
            $stmt->bindParam(':id', $this->id);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("Erreur updatePassword: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        SUPPRIMER UTILISATEUR
    ----------------------------------- */
    public function delete() {
        try {
            $stmt = $this->conn->prepare("DELETE FROM " . $this->table . " WHERE id = :id");
            $stmt->bindParam(':id', $this->id);
            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("Erreur delete: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        LISTE VALIDATEURS
    ----------------------------------- */
    public function getValidateurs() {
        try {
            $q = "SELECT id, nom, prenom, role, email
                  FROM " . $this->table . "
                  WHERE role IN ('admin', 'validateur') AND statut = 'actif'
                  ORDER BY nom ASC";

            $stmt = $this->conn->prepare($q);
            $stmt->execute();
            return $stmt;

        } catch (PDOException $e) {
            error_log("Erreur getValidateurs: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        EMPLOYÉS D’UN CHEF
    ----------------------------------- */
    public function getEmployes($chef_id) {
        try {
            $q = "SELECT * FROM " . $this->table . "
                  WHERE chef_id = :c AND statut = 'actif'
                  ORDER BY nom ASC";

            $stmt = $this->conn->prepare($q);
            $stmt->bindParam(':c', $chef_id);
            $stmt->execute();

            return $stmt;

        } catch (PDOException $e) {
            error_log("Erreur getEmployes: " . $e->getMessage());
            return false;
        }
    }

    /* -----------------------------------
        VÉRIFIER EMAIL
    ----------------------------------- */
    public function emailExists($email, $exclude_id = null) {
        try {
            $q = "SELECT id FROM " . $this->table . " 
                  WHERE email = :email";

            if ($exclude_id !== null) {
                $q .= " AND id != :ex";
            }

            $q .= " LIMIT 1";

            $stmt = $this->conn->prepare($q);
            $stmt->bindParam(':email', $email);

            if ($exclude_id !== null) {
                $stmt->bindParam(':ex', $exclude_id);
            }

            $stmt->execute();
            return $stmt->rowCount() > 0;

        } catch (PDOException $e) {
            error_log("Erreur emailExists: " . $e->getMessage());
            return false;
        }
    }
}
?>
