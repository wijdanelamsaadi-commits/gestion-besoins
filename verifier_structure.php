<?php
// Placer ce fichier à la RACINE du projet: gestion-besoins/verifier_structure.php
// Accéder via: http://localhost/gestion-besoins/verifier_structure.php

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vérification Structure</title>
    <style>
        body {
            font-family: 'Consolas', monospace;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: rgba(0,0,0,0.8);
            padding: 30px;
            border-radius: 10px;
        }
        h1 { color: #61dafb; border-bottom: 2px solid #61dafb; padding-bottom: 10px; }
        h2 { color: #ffa500; margin-top: 30px; }
        .success { color: #00ff00; }
        .error { color: #ff6b6b; }
        .warning { color: #ffa500; }
        .file { margin: 5px 0; padding: 5px; background: rgba(255,255,255,0.1); }
        pre { background: #1e1e1e; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .box { background: rgba(255,255,255,0.05); padding: 15px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
<div class="container">

<h1>🔍 VÉRIFICATION STRUCTURE DU PROJET</h1>

<?php
echo "<div class='box'>";
echo "<strong>📍 Chemin actuel du script:</strong><br>";
echo "<code>" . __FILE__ . "</code><br><br>";
echo "<strong>🌐 URL d'accès:</strong><br>";
echo "<code>" . "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "</code>";
echo "</div>";

// Structure attendue
$structure = [
    'admin' => [
        'utilisateurs.php',
        'ajouter_utilisateur.php',
        'modifier_utilisateur.php',
        'supprimer_utilisateur.php',
        'demandes.php',
        'types_besoins.php',
        'statistiques.php'
    ],
    'config' => [
        'Database.php'
    ],
    'models' => [
        'User.php',
        'Demande.php'
    ],
    'includes' => [
        'navbar.php',
        'sidebar.php'
    ],
    'demandes' => [
        'nouvelle.php',
        'mes_demandes.php',
        'details.php',
        'a_valider.php',
        'valider.php'
    ],
    'root' => [
        'index.php',
        'dashboard.php',
        'login.php',
        'logout.php',
        'profil.php'
    ]
];

echo "<h2>📂 STRUCTURE DES DOSSIERS</h2>";

// Vérifier chaque dossier
foreach ($structure as $folder => $files) {
    if ($folder === 'root') {
        echo "<h3 class='warning'>📁 Racine du projet</h3>";
        $path = __DIR__;
    } else {
        echo "<h3 class='warning'>📁 Dossier: $folder/</h3>";
        $path = __DIR__ . DIRECTORY_SEPARATOR . $folder;
    }
    
    if ($folder !== 'root' && !is_dir($path)) {
        echo "<div class='error'>❌ Dossier '$folder' INTROUVABLE</div>";
        echo "<div class='file'>Chemin attendu: $path</div>";
        continue;
    }
    
    echo "<div class='success'>✅ Dossier existe</div>";
    
    foreach ($files as $file) {
        $filepath = ($folder === 'root') 
            ? $path . DIRECTORY_SEPARATOR . $file
            : $path . DIRECTORY_SEPARATOR . $file;
        
        if (file_exists($filepath)) {
            $size = filesize($filepath);
            $perms = substr(sprintf('%o', fileperms($filepath)), -4);
            echo "<div class='file success'>✓ $file (Taille: $size octets, Perms: $perms)</div>";
        } else {
            echo "<div class='file error'>✗ $file MANQUANT</div>";
            echo "<div class='file' style='margin-left:20px'>Chemin: $filepath</div>";
        }
    }
}

// Liste TOUS les fichiers réellement présents
echo "<h2>📋 FICHIERS RÉELLEMENT PRÉSENTS</h2>";

function scanDirectory($dir, $prefix = '') {
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $path = $dir . DIRECTORY_SEPARATOR . $file;
        
        if (is_dir($path)) {
            echo "<div class='warning'>📁 $prefix$file/</div>";
            scanDirectory($path, $prefix . '  ');
        } else {
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            $icon = in_array($ext, ['php', 'html']) ? '📄' : '📎';
            echo "<div class='file'>$icon $prefix$file</div>";
        }
    }
}

echo "<div class='box'>";
scanDirectory(__DIR__);
echo "</div>";

// Test d'inclusion
echo "<h2>🔗 TEST D'INCLUSION</h2>";

$includes_to_test = [
    'config/Database.php',
    'models/User.php',
    'includes/navbar.php',
    'includes/sidebar.php'
];

foreach ($includes_to_test as $inc) {
    $fullpath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $inc);
    if (file_exists($fullpath)) {
        echo "<div class='success'>✅ $inc - Accessible</div>";
        
        // Test de syntaxe
        $output = [];
        $return_var = 0;
        exec("php -l \"$fullpath\" 2>&1", $output, $return_var);
        
        if ($return_var === 0) {
            echo "<div class='file success'>  └─ Syntaxe PHP valide</div>";
        } else {
            echo "<div class='file error'>  └─ ERREUR DE SYNTAXE:</div>";
            echo "<pre>" . implode("\n", $output) . "</pre>";
        }
    } else {
        echo "<div class='error'>❌ $inc - INTROUVABLE</div>";
        echo "<div class='file'>Chemin: $fullpath</div>";
    }
}

// Informations serveur
echo "<h2>⚙️ CONFIGURATION SERVEUR</h2>";
echo "<div class='box'>";
echo "<strong>PHP Version:</strong> " . phpversion() . "<br>";
echo "<strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "<strong>Script Filename:</strong> " . $_SERVER['SCRIPT_FILENAME'] . "<br>";
echo "<strong>Server Software:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "</div>";

// Test de connexion DB
echo "<h2>🗄️ TEST CONNEXION BASE DE DONNÉES</h2>";
if (file_exists(__DIR__ . '/config/Database.php')) {
    try {
        require_once __DIR__ . '/config/Database.php';
        $database = new Database();
        $db = $database->getConnection();
        
        if ($db) {
            echo "<div class='success'>✅ Connexion DB réussie</div>";
            
            // Tester la table users
            $stmt = $db->query("SHOW TABLES LIKE 'users'");
            if ($stmt->rowCount() > 0) {
                echo "<div class='success'>✅ Table 'users' existe</div>";
                
                // Compter les utilisateurs
                $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
                echo "<div class='file'>📊 Nombre d'utilisateurs: $count</div>";
            } else {
                echo "<div class='error'>❌ Table 'users' INTROUVABLE</div>";
            }
        } else {
            echo "<div class='error'>❌ Échec connexion DB</div>";
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ ERREUR DB: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
} else {
    echo "<div class='error'>❌ Fichier Database.php introuvable</div>";
}

// URLs à tester
echo "<h2>🔗 URLS À TESTER</h2>";
$base_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
$base_url = rtrim($base_url, '/');

$urls_to_test = [
    '' => 'Page d\'accueil',
    '/admin/utilisateurs.php' => 'Gestion utilisateurs',
    '/admin/ajouter_utilisateur.php' => 'Ajouter utilisateur',
    '/dashboard.php' => 'Tableau de bord'
];

echo "<div class='box'>";
foreach ($urls_to_test as $path => $label) {
    $full_url = $base_url . $path;
    echo "<strong>$label:</strong><br>";
    echo "<a href='$full_url' target='_blank' style='color:#61dafb'>$full_url</a><br><br>";
}
echo "</div>";

?>

<h2>📝 RÉSUMÉ</h2>
<div class='box'>
    <p><strong>✅ Si tous les tests passent:</strong> Les fichiers sont bien là</p>
    <p><strong>❌ Si des fichiers manquent:</strong> Créez-les aux bons emplacements</p>
    <p><strong>🔗 Cliquez sur les URLs ci-dessus</strong> pour tester l'accès à chaque page</p>
    <p><strong>📧 Si le problème persiste:</strong> Envoyez-moi une capture de CETTE page complète</p>
</div>

</div>
</body>
</html>