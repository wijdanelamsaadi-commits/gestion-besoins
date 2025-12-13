<?php
// FICHIER DE TEST - À placer dans ajax/test_messages.php
session_start();
header('Content-Type: application/json');

// Test 1: Vérifier la session
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'test' => 'ERREUR',
        'probleme' => 'Session non définie',
        'session' => $_SESSION
    ]);
    exit();
}

// Test 2: Vérifier la connexion BDD
try {
    require_once '../config/Database.php';
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    if (!$db) {
        echo json_encode([
            'test' => 'ERREUR',
            'probleme' => 'Connexion BDD échouée'
        ]);
        exit();
    }
} catch (Exception $e) {
    echo json_encode([
        'test' => 'ERREUR',
        'probleme' => 'Exception Database',
        'message' => $e->getMessage()
    ]);
    exit();
}

// Test 3: Vérifier le demande_id
$demande_id = isset($_GET['demande_id']) ? intval($_GET['demande_id']) : 0;

if ($demande_id === 0) {
    echo json_encode([
        'test' => 'ERREUR',
        'probleme' => 'demande_id invalide',
        'get' => $_GET
    ]);
    exit();
}

// Test 4: Vérifier que la demande existe
try {
    $stmt = $db->prepare("SELECT id, demandeur_id FROM demandes WHERE id = ?");
    $stmt->execute([$demande_id]);
    $demande = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$demande) {
        echo json_encode([
            'test' => 'ERREUR',
            'probleme' => 'Demande introuvable',
            'demande_id' => $demande_id
        ]);
        exit();
    }
} catch (Exception $e) {
    echo json_encode([
        'test' => 'ERREUR',
        'probleme' => 'Erreur SQL demande',
        'message' => $e->getMessage()
    ]);
    exit();
}

// Test 5: Vérifier la table messages
try {
    $stmt = $db->query("SHOW TABLES LIKE 'messages'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        echo json_encode([
            'test' => 'ERREUR',
            'probleme' => 'Table messages n\'existe pas',
            'conseil' => 'Exécutez le SQL de création de table'
        ]);
        exit();
    }
} catch (Exception $e) {
    echo json_encode([
        'test' => 'ERREUR',
        'probleme' => 'Erreur vérification table',
        'message' => $e->getMessage()
    ]);
    exit();
}

// Test 6: Récupérer les messages
try {
    $query = "SELECT m.*, 
              e.nom as expediteur_nom, e.prenom as expediteur_prenom,
              d.nom as destinataire_nom, d.prenom as destinataire_prenom
              FROM messages m
              LEFT JOIN users e ON m.expediteur_id = e.id
              LEFT JOIN users d ON m.destinataire_id = d.id
              WHERE m.demande_id = ?
              ORDER BY m.date_envoi ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$demande_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'test' => 'SUCCÈS ✓',
        'user_id' => $_SESSION['user_id'],
        'demande_id' => $demande_id,
        'demande' => $demande,
        'nombre_messages' => count($messages),
        'messages' => $messages,
        'tout_fonctionne' => true
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'test' => 'ERREUR',
        'probleme' => 'Erreur SELECT messages',
        'message' => $e->getMessage(),
        'query' => $query ?? 'non définie'
    ]);
    exit();
}
?>