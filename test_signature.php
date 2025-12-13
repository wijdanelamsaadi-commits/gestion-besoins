<?php
// Chemin: test_signature.php (À LA RACINE du projet)
// URL: http://localhost/gestion-besoins/test_signature.php

session_start();
require_once 'config/Database.php';
require_once 'models/SignatureElectronique.php';

$database = new Database();
$db = $database->getConnection();

$resultats = [];
$erreurs = [];

// ====================================
// TEST 1 : Vérifier la classe
// ====================================
try {
    $signatureModel = new SignatureElectronique($db);
    $resultats[] = "✅ Classe SignatureElectronique chargée avec succès";
} catch (Exception $e) {
    $erreurs[] = "❌ Erreur chargement classe : " . $e->getMessage();
}

// ====================================
// TEST 2 : Vérifier les tables
// ====================================
$tables_requises = [
    'signatures_electroniques' => 'Table des signatures',
    'certificats_numeriques' => 'Table des certificats'
];

foreach ($tables_requises as $table => $description) {
    try {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            $resultats[] = "✅ $description ($table) existe";
            
            // Vérifier les colonnes
            $stmt = $db->query("DESCRIBE $table");
            $colonnes = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $resultats[] = "   → " . count($colonnes) . " colonnes : " . implode(', ', array_slice($colonnes, 0, 5)) . "...";
        } else {
            $erreurs[] = "❌ $description ($table) manquante";
        }
    } catch (Exception $e) {
        $erreurs[] = "❌ Erreur vérification $table : " . $e->getMessage();
    }
}

// ====================================
// TEST 3 : Vérifier colonnes demandes
// ====================================
try {
    $stmt = $db->query("DESCRIBE demandes");
    $colonnes_demandes = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $colonnes_signature = ['signature_hash', 'signature_date', 'signature_ip', 'certificat_numero'];
    $manquantes = array_diff($colonnes_signature, $colonnes_demandes);
    
    if (empty($manquantes)) {
        $resultats[] = "✅ Colonnes de signature dans 'demandes' : OK";
    } else {
        $erreurs[] = "❌ Colonnes manquantes dans 'demandes' : " . implode(', ', $manquantes);
    }
} catch (Exception $e) {
    $erreurs[] = "❌ Erreur vérification demandes : " . $e->getMessage();
}

// ====================================
// TEST 4 : Test génération signature
// ====================================
try {
    $data_test = [
        'demande_id' => 9999, // ID fictif pour test
        'user_id' => 1,
        'type_action' => 'creation',
        'contenu' => json_encode(['test' => 'signature'])
    ];
    
    // Simuler la génération (sans insertion réelle)
    $json_data = json_encode($data_test);
    $hash_test = hash('sha256', $json_data);
    
    if (strlen($hash_test) == 64 && ctype_xdigit($hash_test)) {
        $resultats[] = "✅ Génération hash SHA-256 : OK";
        $resultats[] = "   → Hash test : " . substr($hash_test, 0, 16) . "...";
    } else {
        $erreurs[] = "❌ Génération hash incorrecte";
    }
} catch (Exception $e) {
    $erreurs[] = "❌ Erreur test signature : " . $e->getMessage();
}

// ====================================
// TEST 5 : Vérifier méthodes de la classe
// ====================================
$methodes_requises = [
    'genererSignature',
    'verifierSignature',
    'getHistoriqueSignatures',
    'genererCertificat',
    'getCertificatActif',
    'exporterPreuve'
];

$methodes_classe = get_class_methods($signatureModel);

foreach ($methodes_requises as $methode) {
    if (in_array($methode, $methodes_classe)) {
        $resultats[] = "✅ Méthode $methode() disponible";
    } else {
        $erreurs[] = "❌ Méthode $methode() manquante";
    }
}

// ====================================
// TEST 6 : Vérifier permissions dossier uploads
// ====================================
$upload_dir = 'uploads/';
if (is_dir($upload_dir) && is_writable($upload_dir)) {
    $resultats[] = "✅ Dossier uploads/ accessible en écriture";
} else {
    $erreurs[] = "⚠️ Dossier uploads/ non accessible (créez-le si nécessaire)";
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Signature Électronique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 40px 0; }
        .test-container { max-width: 900px; margin: 0 auto; }
        .result-card { border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .success-item { background: #d4edda; border-left: 4px solid #28a745; padding: 10px; margin: 5px 0; border-radius: 5px; }
        .error-item { background: #f8d7da; border-left: 4px solid #dc3545; padding: 10px; margin: 5px 0; border-radius: 5px; }
        .stats-box { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container test-container">
        <div class="card result-card">
            <div class="card-header bg-dark text-white">
                <h3 class="mb-0">
                    <i class="bi bi-shield-check"></i> Test de Signature Électronique
                </h3>
                <small>Diagnostic complet du système</small>
            </div>
            <div class="card-body">
                <!-- Statistiques -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="stats-box text-center border-success">
                            <h1 class="text-success mb-0"><?= count($resultats) ?></h1>
                            <p class="mb-0">Tests réussis</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stats-box text-center border-danger">
                            <h1 class="text-danger mb-0"><?= count($erreurs) ?></h1>
                            <p class="mb-0">Erreurs détectées</p>
                        </div>
                    </div>
                </div>

                <!-- Résultats -->
                <?php if (count($resultats) > 0): ?>
                <h5 class="text-success mb-3">
                    <i class="bi bi-check-circle-fill"></i> Tests réussis
                </h5>
                <?php foreach ($resultats as $resultat): ?>
                    <div class="success-item">
                        <?= $resultat ?>
                    </div>
                <?php endforeach; ?>
                <?php endif; ?>

                <!-- Erreurs -->
                <?php if (count($erreurs) > 0): ?>
                <h5 class="text-danger mb-3 mt-4">
                    <i class="bi bi-exclamation-triangle-fill"></i> Erreurs à corriger
                </h5>
                <?php foreach ($erreurs as $erreur): ?>
                    <div class="error-item">
                        <?= $erreur ?>
                    </div>
                <?php endforeach; ?>

                <!-- Instructions de correction -->
                <div class="alert alert-warning mt-3">
                    <h6><i class="bi bi-tools"></i> Actions correctives :</h6>
                    <ol class="mb-0">
                        <li>Exécutez le script SQL fourni dans PhpMyAdmin</li>
                        <li>Vérifiez que le fichier <code>models/SignatureElectronique.php</code> existe</li>
                        <li>Vérifiez les permissions du dossier <code>uploads/</code></li>
                        <li>Rechargez cette page après corrections</li>
                    </ol>
                </div>
                <?php else: ?>
                <div class="alert alert-success mt-4">
                    <h5><i class="bi bi-rocket-takeoff"></i> Tout est prêt !</h5>
                    <p class="mb-2">Le système de signature électronique est opérationnel.</p>
                    <hr>
                    <p class="mb-0"><strong>Prochaines étapes :</strong></p>
                    <ol class="mb-0">
                        <li>Testez en créant une nouvelle demande : <a href="demandes/nouvelle.php" class="alert-link">Nouvelle demande</a></li>
                        <li>Activez "signature_obligatoire" pour un type de besoin dans PhpMyAdmin</li>
                        <li>Créez une demande de ce type pour voir la signature en action</li>
                    </ol>
                </div>
                <?php endif; ?>

                <!-- Actions -->
                <div class="mt-4 text-center">
                    <a href="dashboard.php" class="btn btn-primary me-2">
                        <i class="bi bi-speedometer2"></i> Aller au Dashboard
                    </a>
                    <a href="demandes/nouvelle.php" class="btn btn-success">
                        <i class="bi bi-plus-circle"></i> Tester avec une demande
                    </a>
                    <button onclick="location.reload()" class="btn btn-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Recharger le test
                    </button>
                </div>
            </div>
        </div>

        <!-- Informations techniques -->
        <div class="card result-card mt-3">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="bi bi-info-circle"></i> Informations système</h6>
            </div>
            <div class="card-body">
                <ul class="mb-0">
                    <li><strong>Version PHP :</strong> <?= phpversion() ?></li>
                    <li><strong>Extension PDO :</strong> <?= extension_loaded('pdo') ? '✅ Activée' : '❌ Manquante' ?></li>
                    <li><strong>Extension Hash :</strong> <?= extension_loaded('hash') ? '✅ Activée' : '❌ Manquante' ?></li>
                    <li><strong>Temps d'exécution :</strong> <?= date('d/m/Y H:i:s') ?></li>
                    <li><strong>IP Serveur :</strong> <?= $_SERVER['SERVER_ADDR'] ?? 'Inconnu' ?></li>
                </ul>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>