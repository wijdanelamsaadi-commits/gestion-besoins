<?php
/**
 * Script de génération de données - Version adaptée à votre structure
 */

// Configuration base de données
$host = 'localhost';
$dbname = 'gestion_besoins';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h2>✅ Connexion à la base de données réussie</h2>";
} catch(PDOException $e) {
    die("<h2>❌ Erreur de connexion: " . $e->getMessage() . "</h2>");
}

// Styles CSS
echo "<style>
    body { font-family: 'Segoe UI', Arial; padding: 20px; background: #f5f5f5; }
    .success { color: #10b981; margin: 10px 0; font-weight: 600; }
    .info { color: #06b6d4; margin: 10px 0; }
    .warning { color: #f59e0b; margin: 10px 0; }
    .error { color: #ef4444; margin: 10px 0; font-weight: 600; }
    .card { background: white; padding: 20px; border-radius: 10px; margin: 10px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
    .progress { background: #e5e7eb; height: 20px; border-radius: 10px; overflow: hidden; margin: 10px 0; }
    .progress-bar { background: #10b981; height: 100%; transition: width 0.3s; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e5e7eb; }
    th { background: #f9fafb; font-weight: 600; }
    .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; margin-right: 10px; font-size: 14px; }
    .btn-primary { background: #06b6d4; color: white; }
    .btn-success { background: #10b981; color: white; }
</style>";

echo "<div class='card'>";
echo "<h1>🚀 Génération de données de test</h1>";
echo "<p class='info'>Adaptation à votre structure réelle de base de données</p>";
echo "</div>";

// Statistiques
$stats = [
    'demandes' => 0,
    'budgets' => 0,
    'errors' => 0
];

// ============================================
// 1. ANALYSE DE LA STRUCTURE RÉELLE
// ============================================
echo "<div class='card'>";
echo "<h3>🔍 Étape 1: Analyse de la structure</h3>";

// Analyser la table demandes
try {
    $stmt = $pdo->query("DESCRIBE demandes");
    $demandes_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='success'>✓ Structure de la table 'demandes':</p>";
    echo "<ul>";
    foreach($demandes_columns as $col) {
        echo "<li><strong>{$col['Field']}</strong> ({$col['Type']})</li>";
    }
    echo "</ul>";
} catch(Exception $e) {
    echo "<p class='error'>❌ Erreur: " . $e->getMessage() . "</p>";
}

// Vérifier les utilisateurs/demandeurs
try {
    $stmt = $pdo->query("SELECT id FROM demandes LIMIT 1");
    $sample = $stmt->fetch();
    
    // Essayer de trouver la table des utilisateurs
    $tables = $pdo->query("SHOW TABLES LIKE '%user%' OR SHOW TABLES LIKE '%demandeur%'")->fetchAll();
    
    echo "<p class='info'>📋 Tables trouvées: " . count($tables) . "</p>";
} catch(Exception $e) {
    echo "<p class='warning'>⚠️ Pas de table utilisateur trouvée</p>";
}

// Récupérer les types de besoins
try {
    $result = $pdo->query("SELECT id, libelle FROM types_besoins WHERE actif = 1");
    $types_besoins = $result->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='success'>✓ " . count($types_besoins) . " types de besoins trouvés</p>";
} catch(Exception $e) {
    echo "<p class='error'>❌ Erreur types: " . $e->getMessage() . "</p>";
    die("</div>");
}

echo "</div>";

// ============================================
// 2. CRÉATION DE LA TABLE BUDGET_TRACKING
// ============================================
echo "<div class='card'>";
echo "<h3>💰 Étape 2: Table budget_tracking</h3>";

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'budget_tracking'");
    $table_exists = $stmt->fetch();
    
    if(!$table_exists) {
        echo "<p class='warning'>⚠️ Création de la table budget_tracking...</p>";
        
        $sql = "CREATE TABLE IF NOT EXISTS budget_tracking (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mois DATE NOT NULL,
            budget_total DECIMAL(12,2) DEFAULT 0,
            depenses DECIMAL(12,2) DEFAULT 0,
            pourcentage DECIMAL(5,2) DEFAULT 0,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_month (mois)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $pdo->exec($sql);
        echo "<p class='success'>✓ Table créée</p>";
    } else {
        // Vérifier la structure existante
        $stmt = $pdo->query("DESCRIBE budget_tracking");
        $budget_cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<p class='success'>✓ Table budget_tracking existe</p>";
        echo "<p class='info'>Colonnes: " . implode(', ', $budget_cols) . "</p>";
    }
} catch(Exception $e) {
    echo "<p class='error'>❌ Erreur: " . $e->getMessage() . "</p>";
}

echo "</div>";

// ============================================
// 3. GÉNÉRATION DES DEMANDES
// ============================================
echo "<div class='card'>";
echo "<h3>📝 Étape 3: Génération des demandes</h3>";

$statuts = ['en_attente', 'en_cours', 'approuve', 'refuse'];
$urgences = ['basse', 'normale', 'haute', 'urgente'];

$months = 6;
$startDate = strtotime("-$months months");
$demandesPerDay = 3; // Réduit pour éviter trop d'erreurs
$totalDays = $months * 30;

echo "<p class='info'>Génération sur $totalDays jours...</p>";
echo "<div class='progress'><div class='progress-bar' id='progressBar' style='width: 0%'></div></div>";
echo "<p id='progressText' class='info'>Démarrage...</p>";

echo "<script>
function updateProgress(current, total, created) {
    var percent = Math.round((current / total) * 100);
    document.getElementById('progressBar').style.width = percent + '%';
    document.getElementById('progressText').innerHTML = 'Progression: ' + percent + '% - ' + created + ' demandes créées';
}
</script>";

flush();
ob_flush();

for($day = 0; $day < $totalDays; $day++) {
    $currentDate = date('Y-m-d H:i:s', strtotime("+$day days", $startDate));
    
    for($i = 0; $i < $demandesPerDay; $i++) {
        $type = $types_besoins[array_rand($types_besoins)];
        $type_id = $type['id'];
        $type_libelle = $type['libelle'];
        
        // Montants selon le type
        $montantRanges = [
            'Matériel' => [500, 3000],
            'Logiciel' => [100, 1500],
            'Service' => [200, 2000],
            'Formation' => [500, 2500],
            'Autre' => [100, 1000]
        ];
        
        $range = $montantRanges[$type_libelle] ?? [100, 1000];
        $montant = rand($range[0], $range[1]);
        
        $statut = $statuts[array_rand($statuts)];
        $urgence = $urgences[array_rand($urgences)];
        
        try {
            // Utiliser demandeur_id = 1 par défaut
            $sql = "INSERT INTO demandes (
                demandeur_id,
                type_besoin_id,
                titre,
                description,
                montant,
                urgence,
                statut,
                date_creation,
                date_modification
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                1, // demandeur_id par défaut
                $type_id,
                "Demande $type_libelle " . date('d/m/Y', strtotime($currentDate)),
                "Description automatique - Type: $type_libelle - Montant: $montant €",
                $montant,
                $urgence,
                $statut,
                $currentDate,
                $currentDate
            ]);
            
            $stats['demandes']++;
            
        } catch(Exception $e) {
            $stats['errors']++;
            // Ignorer les erreurs silencieusement
        }
    }
    
    // Mise à jour tous les 10 jours
    if($day % 10 == 0 || $day == $totalDays - 1) {
        echo "<script>updateProgress($day, $totalDays, {$stats['demandes']});</script>";
        flush();
        ob_flush();
    }
}

echo "<p class='success'>✓ {$stats['demandes']} demandes créées</p>";
if($stats['errors'] > 0) {
    echo "<p class='info'>({$stats['errors']} entrées ignorées)</p>";
}
echo "</div>";

// ============================================
// 4. CRÉATION TABLE SERVICES
// ============================================
echo "<div class='card'>";
echo "<h3>🏢 Étape 4: Table services</h3>";

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'services'");
    if(!$stmt->fetch()) {
        echo "<p class='warning'>⚠️ Création de la table services...</p>";
        
        $sql = "CREATE TABLE services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            actif TINYINT(1) DEFAULT 1,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $pdo->exec($sql);
        
        // Insérer les services de base
        $services_base = [
            ['Direction', 'Direction générale'],
            ['RH', 'Ressources Humaines'],
            ['IT', 'Informatique et Technologies'],
            ['Finance', 'Finance et Comptabilité'],
            ['Commercial', 'Service Commercial'],
            ['Logistique', 'Logistique et Supply Chain']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO services (nom, description) VALUES (?, ?)");
        foreach($services_base as $service) {
            $stmt->execute($service);
        }
        
        echo "<p class='success'>✓ Table services créée avec " . count($services_base) . " services</p>";
    } else {
        echo "<p class='success'>✓ Table services existe déjà</p>";
    }
} catch(Exception $e) {
    echo "<p class='error'>❌ Erreur: " . $e->getMessage() . "</p>";
}

echo "</div>";

// ============================================
// 5. BUDGET TRACKING PAR SERVICE
// ============================================
echo "<div class='card'>";
echo "<h3>💰 Étape 5: Génération de l'historique budgétaire (6 mois)</h3>";

try {
    // Récupérer tous les services
    $services = $pdo->query("SELECT id, nom FROM services WHERE actif = 1")->fetchAll(PDO::FETCH_ASSOC);
    
    if(empty($services)) {
        throw new Exception("Aucun service trouvé");
    }
    
    echo "<p class='info'>Génération pour " . count($services) . " services sur $months mois...</p>";
    
    foreach($services as $service) {
        for($month = 0; $month < $months; $month++) {
            $mois = (int)date('m', strtotime("+$month months", $startDate));
            $annee = (int)date('Y', strtotime("+$month months", $startDate));
            
            // Budget initial variable selon le service
            $budgetRanges = [
                'Direction' => [80000, 120000],
                'RH' => [40000, 70000],
                'IT' => [60000, 100000],
                'Finance' => [50000, 80000],
                'Commercial' => [45000, 75000],
                'Logistique' => [35000, 65000]
            ];
            
            $range = $budgetRanges[$service['nom']] ?? [30000, 60000];
            $budget_initial = rand($range[0], $range[1]);
            
            // Budget utilisé (60-95% du budget initial)
            $taux = rand(60, 95);
            $budget_utilise = ($budget_initial * $taux) / 100;
            
            try {
                $sql = "INSERT INTO budget_tracking (service, budget_initial, budget_utilise, mois, annee)
                        VALUES (?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                            budget_initial = VALUES(budget_initial),
                            budget_utilise = VALUES(budget_utilise)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $service['nom'],
                    $budget_initial,
                    $budget_utilise,
                    $mois,
                    $annee
                ]);
                
                $stats['budgets']++;
            } catch(Exception $e) {
                // Ignorer les doublons
            }
        }
        
        echo "<p class='success'>✓ Budget créé pour {$service['nom']}</p>";
    }
    
    echo "<p class='success'><strong>✓ {$stats['budgets']} entrées budgétaires créées</strong></p>";
    
} catch(Exception $e) {
    echo "<p class='error'>❌ Erreur: " . $e->getMessage() . "</p>";
}

echo "</div>";

// ============================================
// 6. STATISTIQUES BUDGÉTAIRES
// ============================================
echo "<div class='card'>";
echo "<h3>📊 Statistiques budgétaires</h3>";

try {
    $services = $pdo->query("SELECT nom FROM services WHERE actif = 1")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<table>";
    echo "<tr><th>Service</th><th>Budget Total</th><th>Utilisé</th><th>Disponible</th></tr>";
    
    foreach($services as $service_nom) {
        $stmt = $pdo->prepare("
            SELECT 
                SUM(budget_initial) as total_budget,
                SUM(budget_utilise) as total_utilise
            FROM budget_tracking
            WHERE service = ?
        ");
        $stmt->execute([$service_nom]);
        $data = $stmt->fetch();
        
        $budget = $data['total_budget'] ?? 0;
        $utilise = $data['total_utilise'] ?? 0;
        $disponible = $budget - $utilise;
        
        echo "<tr>";
        echo "<td><strong>$service_nom</strong></td>";
        echo "<td>" . number_format($budget, 0, ',', ' ') . " €</td>";
        echo "<td>" . number_format($utilise, 0, ',', ' ') . " €</td>";
        echo "<td>" . number_format($disponible, 0, ',', ' ') . " €</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
} catch(Exception $e) {
    echo "<p class='error'>❌ Erreur stats: " . $e->getMessage() . "</p>";
}

echo "</div>";

// ============================================
// 7. RÉSUMÉ
// ============================================
echo "<div class='card'>";
echo "<h3>📊 Résumé</h3>";
echo "<table>";
echo "<tr><th>Élément</th><th>Quantité</th></tr>";
echo "<tr><td>Demandes créées</td><td>{$stats['demandes']}</td></tr>";
echo "<tr><td>Mois de budget</td><td>{$stats['budgets']}</td></tr>";
echo "<tr><td>Période</td><td>$months mois</td></tr>";
echo "</table>";
echo "</div>";

// ============================================
// 8. STATISTIQUES
// ============================================
echo "<div class='card'>";
echo "<h3>📈 Statistiques par type</h3>";

foreach($types_besoins as $type) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as nb, COALESCE(SUM(montant), 0) as total
        FROM demandes 
        WHERE type_besoin_id = ?
    ");
    $stmt->execute([$type['id']]);
    $data = $stmt->fetch();
    
    echo "<div style='padding: 8px; background: #f9fafb; margin: 5px 0; border-radius: 5px;'>";
    echo "<strong>{$type['libelle']}</strong>: ";
    echo "{$data['nb']} demandes - ";
    echo number_format($data['total'], 2, ',', ' ') . " €";
    echo "</div>";
}

echo "</div>";

// ============================================
// 9. INSTRUCTIONS FINALES
// ============================================
echo "<div class='card' style='background: #ecfdf5; border-left: 4px solid #10b981;'>";
echo "<h3>✅ Génération terminée!</h3>";
echo "<p><strong>Prochaines étapes:</strong></p>";
echo "<ol>";
echo "<li>Vérifiez que les données apparaissent dans votre application</li>";
echo "<li>Testez la page de prédictions</li>";
echo "<li>Supprimez ce fichier après utilisation</li>";
echo "</ol>";
echo "</div>";

?>