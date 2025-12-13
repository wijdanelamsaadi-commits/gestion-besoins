<?php
// Chemin : config/Database.php
// Classe pour gérer la connexion à la base de données (Singleton)

class Database {
    // Informations de connexion
    private $host = "localhost";
    private $db_name = "gestion_besoins";
    private $username = "root";
    private $password = "";

    // Objet PDO
    private $conn;
    
    // Instance unique (Singleton)
    private static $instance = null;

    // Constructeur privé pour empêcher l'instanciation directe
    private function __construct() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);

        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }

    // Empêcher le clonage
    private function __clone() {}

    // Empêcher la désérialisation
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }

    // ✅ Méthode getInstance() pour obtenir l'instance unique
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // Méthode pour obtenir la connexion PDO
    public function getConnection() {
        return $this->conn;
    }
}
?>