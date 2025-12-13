<?php
// Chemin: clear_dompdf_cache.php
// Exécutez ce fichier UNE FOIS pour nettoyer le cache Dompdf

$cacheDirs = [
    __DIR__ . '/vendor/dompdf/dompdf/lib/fonts',
    sys_get_temp_dir() . '/dompdf'
];

foreach ($cacheDirs as $dir) {
    if (is_dir($dir)) {
        $files = glob($dir . '/*');
        foreach ($files as $file) {
            if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
                @unlink($file);
                echo "Supprimé: $file<br>";
            }
        }
        echo "✅ Cache nettoyé: $dir<br>";
    }
}

echo "<br><strong>Cache nettoyé avec succès ! Vous pouvez maintenant essayer de télécharger le certificat.</strong>";
?>