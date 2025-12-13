<?php
// Chemin: fix_database_calls.php
// Script pour corriger automatiquement tous les appels à Database

$files_to_fix = [
    'admin/statistiques.php',
    'admin/demandes.php',
    'admin/types_besoins.php',
    'admin/utilisateurs.php',
    'notifications.php',
    'demandes/nouvelle.php'
];

$count_fixed = 0;

foreach ($files_to_fix as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Remplacer new Database() par Database::getInstance()
        $new_content = str_replace(
            '$database = new Database();',
            '$database = Database::getInstance();',
            $content,
            $count
        );
        
        if ($count > 0) {
            file_put_contents($file, $new_content);
            echo "✅ Corrigé: $file ($count remplacement(s))<br>";
            $count_fixed += $count;
        } else {
            echo "⚠️ Aucun changement: $file<br>";
        }
    } else {
        echo "❌ Fichier introuvable: $file<br>";
    }
}

echo "<br><strong>Total: $count_fixed fichier(s) corrigé(s)</strong>";
?>