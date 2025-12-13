<?php
// Chemin: config/init.php
// Fichier d'initialisation - À inclure en début de chaque page

// Démarrer la session si pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Charger les constantes
require_once __DIR__ . '/constants.php';

// Charger les fonctions utilitaires
require_once __DIR__ . '/../includes/helpers.php';

// Charger la connexion base de données
require_once __DIR__ . '/Database.php';

// Gestion des erreurs
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/errors.log');

// Fonction d'auto-chargement des classes
spl_autoload_register(function ($class) {
    $modelFile = __DIR__ . '/../models/' . $class . '.php';
    if (file_exists($modelFile)) {
        require_once $modelFile;
    }
});

// Créer le dossier logs s'il n'existe pas
$logsDir = __DIR__ . '/../logs';
if (!is_dir($logsDir)) {
    mkdir($logsDir, 0777, true);
}

// Nettoyage automatique des vieilles notifications (1 fois par jour)
if (!isset($_SESSION['last_cleanup']) || 
    (time() - $_SESSION['last_cleanup']) > 86400) {
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        cleanOldNotifications($db, 30);
        $_SESSION['last_cleanup'] = time();
    } catch (Exception $e) {
        error_log("Erreur nettoyage: " . $e->getMessage());
    }
}

// Fonction pour vérifier la maintenance
function isMaintenanceMode() {
    return file_exists(__DIR__ . '/../maintenance.flag');
}

// Rediriger vers la page de maintenance si activé
if (isMaintenanceMode() && 
    !in_array($_SERVER['SCRIPT_NAME'], ['/maintenance.php', '/admin/maintenance.php'])) {
    
    if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
        header('Location: /maintenance.php');
        exit();
    }
}
?>