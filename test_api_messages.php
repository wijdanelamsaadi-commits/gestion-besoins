<?php
session_start();
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Test API Messages</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .section { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .ok { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        pre { background: #f0f0f0; padding: 10px; border-radius: 4px; overflow-x: auto; }
        button { background: #0d6efd; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0b5ed7; }
        #result { margin-top: 20px; }
    </style>
</head>
<body>

<h1>🧪 Test API Messages - Demande #20</h1>

<div class="section">
    <h2>📋 Session</h2>
    <?php if (isset($_SESSION['user_id'])): ?>
        <p class="ok">✅ Session active</p>
        <ul>
            <li>User ID: <strong><?php echo $_SESSION['user_id']; ?></strong></li>
            <li>Role: <strong><?php echo $_SESSION['role']; ?></strong></li>
            <li>Nom: <strong><?php echo $_SESSION['prenom'] . ' ' . $_SESSION['nom']; ?></strong></li>
        </ul>
    <?php else: ?>
        <p class="error">❌ Session non active</p>
    <?php endif; ?>
</div>

<div class="section">
    <h2>🗄️ Base de données</h2>
    <?php
    try {
        require_once 'config/Database.php';
        $database = Database::getInstance();
        $db = $database->getConnection();
        
        if ($db) {
            echo "<p class='ok'>✅ Connexion database OK</p>";
            
            // Test table messages
            $stmt = $db->query("SHOW TABLES LIKE 'messages'");
            if ($stmt->rowCount() > 0) {
                echo "<p class='ok'>✅ Table 'messages' existe</p>";
                
                // Vérifier les colonnes
                $stmt = $db->query("SHOW COLUMNS FROM messages");
                $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                echo "<p class='info'>Colonnes: " . implode(", ", $columns) . "</p>";
                
                // Compter les messages
                $stmt = $db->query("SELECT COUNT(*) as total FROM messages");
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                echo "<p class='info'>Total messages dans la base: <strong>" . $row['total'] . "</strong></p>";
                
                // Messages pour demande 20
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM messages WHERE demande_id = 20");
                $stmt->execute();
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                echo "<p class='info'>Messages pour demande #20: <strong>" . $row['total'] . "</strong></p>";
                
                if ($row['total'] == 0) {
                    echo "<p class='error'>⚠️ Aucun message pour la demande #20</p>";
                    echo "<button onclick='createTestMessage()'>Créer un message de test</button>";
                }
            } else {
                echo "<p class='error'>❌ Table 'messages' n'existe pas</p>";
            }
            
            // Vérifier la demande 20
            $stmt = $db->prepare("SELECT * FROM demandes WHERE id = 20");
            $stmt->execute();
            $demande = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($demande) {
                echo "<p class='ok'>✅ Demande #20 existe</p>";
                echo "<ul>";
                echo "<li>Titre: " . htmlspecialchars($demande['titre']) . "</li>";
                echo "<li>Demandeur ID: " . $demande['demandeur_id'] . "</li>";
                echo "<li>Statut: " . $demande['statut'] . "</li>";
                echo "</ul>";
            } else {
                echo "<p class='error'>❌ Demande #20 n'existe pas</p>";
            }
            
        } else {
            echo "<p class='error'>❌ Connexion database échouée</p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ Erreur: " . $e->getMessage() . "</p>";
    }
    ?>
</div>

<div class="section">
    <h2>🔌 Test API get_messages.php</h2>
    <button onclick="testGetMessages()">Tester GET Messages</button>
    <button onclick="testGetMessagesRaw()">Voir Réponse Brute</button>
    <div id="result"></div>
</div>

<div class="section">
    <h2>📤 Test Envoi Message</h2>
    <form id="testForm">
        <p>
            <label>Destinataire ID:</label>
            <input type="number" name="destinataire_id" value="2" required>
            <small>(Utilisez un ID valide de votre base)</small>
        </p>
        <p>
            <label>Message:</label><br>
            <textarea name="message" rows="3" style="width: 100%;">Message de test 😊 depuis le script de diagnostic</textarea>
        </p>
        <button type="button" onclick="testSendMessage()">Envoyer Message Test</button>
    </form>
    <div id="sendResult"></div>
</div>

<script>
function testGetMessages() {
    document.getElementById('result').innerHTML = '<p>⏳ Chargement...</p>';
    
    fetch('ajax/get_messages.php?demande_id=20')
        .then(response => response.json())
        .then(data => {
            let html = '<h3>Résultat:</h3><pre>' + JSON.stringify(data, null, 2) + '</pre>';
            
            if (data.success) {
                html += '<p class="ok">✅ Succès ! Nombre de messages: ' + data.total + '</p>';
                
                if (data.messages && data.messages.length > 0) {
                    html += '<h4>Messages:</h4><table border="1" cellpadding="5" style="width:100%; border-collapse: collapse;">';
                    html += '<tr><th>ID</th><th>De</th><th>À</th><th>Message</th><th>Date</th></tr>';
                    data.messages.forEach(msg => {
                        html += '<tr>';
                        html += '<td>' + msg.id + '</td>';
                        html += '<td>' + msg.expediteur_prenom + ' ' + msg.expediteur_nom + '</td>';
                        html += '<td>' + msg.destinataire_prenom + ' ' + msg.destinataire_nom + '</td>';
                        html += '<td>' + (msg.message || '<em>Message audio</em>') + '</td>';
                        html += '<td>' + msg.date_envoi + '</td>';
                        html += '</tr>';
                    });
                    html += '</table>';
                }
            } else {
                html += '<p class="error">❌ Erreur: ' + data.message + '</p>';
            }
            
            document.getElementById('result').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('result').innerHTML = '<p class="error">❌ Erreur: ' + error + '</p>';
        });
}

function testGetMessagesRaw() {
    document.getElementById('result').innerHTML = '<p>⏳ Chargement...</p>';
    
    fetch('ajax/get_messages.php?demande_id=20')
        .then(response => response.text())
        .then(text => {
            document.getElementById('result').innerHTML = '<h3>Réponse brute:</h3><pre>' + text + '</pre>';
        })
        .catch(error => {
            document.getElementById('result').innerHTML = '<p class="error">❌ Erreur: ' + error + '</p>';
        });
}

function testSendMessage() {
    const form = document.getElementById('testForm');
    const formData = new FormData();
    formData.append('demande_id', '20');
    formData.append('destinataire_id', form.destinataire_id.value);
    formData.append('message', form.message.value);
    
    document.getElementById('sendResult').innerHTML = '<p>⏳ Envoi...</p>';
    
    fetch('ajax/send_message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        let html = '<h3>Résultat envoi:</h3><pre>' + JSON.stringify(data, null, 2) + '</pre>';
        
        if (data.success) {
            html += '<p class="ok">✅ Message envoyé avec succès !</p>';
            html += '<button onclick="testGetMessages()">Recharger les messages</button>';
        } else {
            html += '<p class="error">❌ Erreur: ' + data.message + '</p>';
        }
        
        document.getElementById('sendResult').innerHTML = html;
    })
    .catch(error => {
        document.getElementById('sendResult').innerHTML = '<p class="error">❌ Erreur: ' + error + '</p>';
    });
}

function createTestMessage() {
    if (confirm('Créer un message de test pour la demande #20 ?')) {
        const formData = new FormData();
        formData.append('demande_id', '20');
        formData.append('destinataire_id', '2'); // Changez si nécessaire
        formData.append('message', 'Message de test initial 👋');
        
        fetch('ajax/send_message.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('✅ Message créé avec succès !');
                location.reload();
            } else {
                alert('❌ Erreur: ' + data.message);
            }
        });
    }
}
</script>

</body>
</html>