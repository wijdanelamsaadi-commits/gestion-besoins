<?php
/**
 * Script de mise à jour de la base de données
 * Ajoute la colonne photo à la table users
 * À exécuter UNE SEULE FOIS puis à supprimer
 */

require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Mise à jour Base de Données</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
</head>
<body class='bg-light'>
<div class='container mt-5'>
    <div class='card shadow'>
        <div class='card-header bg-primary text-white'>
            <h3 class='mb-0'><i class='bi bi-database'></i> Mise à jour de la base de données</h3>
        </div>
        <div class='card-body'>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h5>Vérification de la structure...</h5>";
    
    // Vérifier si la colonne photo existe déjà
    $check_query = "SHOW COLUMNS FROM users LIKE 'photo'";
    $stmt = $db->query($check_query);
    
    if($stmt->rowCount() > 0) {
        echo "<div class='alert alert-info'>
                <i class='bi bi-info-circle'></i> La colonne 'photo' existe déjà dans la table users.
              </div>";
    } else {
        echo "<div class='alert alert-warning'>
                <i class='bi bi-exclamation-triangle'></i> La colonne 'photo' n'existe pas. Ajout en cours...
              </div>";
        
        // Ajouter la colonne photo
        $alter_query = "ALTER TABLE users ADD COLUMN photo VARCHAR(255) NULL DEFAULT NULL AFTER service";
        $db->exec($alter_query);
        
        echo "<div class='alert alert-success'>
                <i class='bi bi-check-circle'></i> ✓ Colonne 'photo' ajoutée avec succès !
              </div>";
    }
    
    // Afficher la structure actuelle de la table
    echo "<h5 class='mt-4'>Structure actuelle de la table 'users' :</h5>";
    $desc_query = "DESCRIBE users";
    $stmt = $db->query($desc_query);
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<div class='table-responsive'>";
    echo "<table class='table table-bordered table-striped'>";
    echo "<thead class='table-dark'>
            <tr>
                <th>Colonne</th>
                <th>Type</th>
                <th>Null</th>
                <th>Clé</th>
                <th>Défaut</th>
                <th>Extra</th>
            </tr>
          </thead>
          <tbody>";
    
    foreach($columns as $col) {
        $highlight = ($col['Field'] == 'photo') ? 'table-success' : '';
        echo "<tr class='$highlight'>";
        echo "<td><strong>{$col['Field']}</strong></td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "<td>{$col['Extra']}</td>";
        echo "</tr>";
    }
    
    echo "</tbody></table></div>";
    
    // Créer le dossier uploads si nécessaire
    echo "<h5 class='mt-4'>Vérification des dossiers :</h5>";
    
    $upload_dir = "uploads/photos/";
    if(!is_dir($upload_dir)) {
        if(mkdir($upload_dir, 0777, true)) {
            echo "<div class='alert alert-success'>
                    <i class='bi bi-check-circle'></i> ✓ Dossier '$upload_dir' créé avec succès !
                  </div>";
        } else {
            echo "<div class='alert alert-danger'>
                    <i class='bi bi-x-circle'></i> ✗ Impossible de créer le dossier '$upload_dir'
                  </div>";
        }
    } else {
        echo "<div class='alert alert-info'>
                <i class='bi bi-info-circle'></i> Le dossier '$upload_dir' existe déjà.
              </div>";
    }
    
    // Vérifier les permissions
    if(is_writable($upload_dir)) {
        echo "<div class='alert alert-success'>
                <i class='bi bi-check-circle'></i> ✓ Le dossier '$upload_dir' est accessible en écriture.
              </div>";
    } else {
        echo "<div class='alert alert-danger'>
                <i class='bi bi-x-circle'></i> ✗ Le dossier '$upload_dir' n'est PAS accessible en écriture !<br>
                <small>Sous Windows/XAMPP, clic droit > Propriétés > Sécurité > Modifier les permissions</small>
              </div>";
    }
    
    echo "<div class='alert alert-success mt-4'>
            <h5><i class='bi bi-check-circle-fill'></i> Mise à jour terminée !</h5>
            <hr>
            <p class='mb-0'>Vous pouvez maintenant :</p>
            <ol>
                <li>Supprimer ce fichier (update_database.php)</li>
                <li>Accéder à votre <a href='profil.php' class='alert-link'>page de profil</a></li>
                <li>Uploader votre photo de profil</li>
            </ol>
          </div>";
    
} catch(PDOException $e) {
    echo "<div class='alert alert-danger'>
            <i class='bi bi-x-circle'></i> <strong>Erreur :</strong> " . $e->getMessage() . "
          </div>";
    
    echo "<div class='alert alert-warning'>
            <h5>Solution alternative :</h5>
            <p>Exécutez cette requête SQL manuellement dans phpMyAdmin :</p>
            <pre class='bg-dark text-white p-3 rounded'>ALTER TABLE users ADD COLUMN photo VARCHAR(255) NULL DEFAULT NULL AFTER service;</pre>
          </div>";
}

echo "  </div>
    </div>
</div>
</body>
</html>";
?>