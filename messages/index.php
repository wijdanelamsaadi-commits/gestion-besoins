<?php
// Chemin: messages/index.php
// Page complète de visualisation des messages

session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();
$messageModel = new Message($db);

// Récupérer toutes les demandes avec messages pour cet utilisateur
$query = "SELECT DISTINCT d.id, d.titre, d.statut, d.urgence, d.date_creation,
          (SELECT COUNT(*) FROM messages m 
           WHERE m.demande_id = d.id 
           AND m.destinataire_id = :user_id 
           AND m.lu = 0) as unread_count,
          (SELECT message FROM messages m 
           WHERE m.demande_id = d.id 
           ORDER BY m.date_envoi DESC LIMIT 1) as last_message,
          (SELECT date_envoi FROM messages m 
           WHERE m.demande_id = d.id 
           ORDER BY m.date_envoi DESC LIMIT 1) as last_message_date
          FROM demandes d
          WHERE EXISTS (
              SELECT 1 FROM messages m 
              WHERE m.demande_id = d.id 
              AND (m.destinataire_id = :user_id2 OR m.expediteur_id = :user_id3)
          )
          ORDER BY last_message_date DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->bindParam(':user_id2', $_SESSION['user_id']);
$stmt->bindParam(':user_id3', $_SESSION['user_id']);
$stmt->execute();
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter le total de messages non lus
$unread_total = $messageModel->countUnreadForUser($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Tecnova</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('../assets/images/arriereplan.png') center center fixed;
            background-size: cover;
            opacity: 0.5;
            z-index: -1;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: transparent;
            color: #333;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header h1 {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 28px;
            color: #333;
            margin: 0;
        }

        .header h1 i {
            color: #c28c8c;
        }

        .unread-badge {
            background: linear-gradient(135deg, #d9534f, #c9302c);
            color: white;
            padding: 8px 18px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .logo-header {
            width: 120px;
            height: auto;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(194, 140, 140, 0.3);
        }

        .conversations-grid {
            display: grid;
            gap: 20px;
        }

        .conversation-card {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .conversation-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            border-color: #c28c8c;
        }

        .conversation-card.unread {
            background: linear-gradient(135deg, #fff9f9, #ffeded);
            border-left: 4px solid #d9534f;
        }

        .conversation-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .conversation-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .conversation-title h3 {
            font-size: 18px;
            color: #333;
        }

        .conversation-id {
            color: #c28c8c;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid;
        }

        .badge-danger { 
            background: rgba(217, 83, 79, 0.15); 
            border-color: rgba(217, 83, 79, 0.4); 
            color: #a94442; 
        }
        
        .badge-warning { 
            background: rgba(240, 173, 78, 0.15); 
            border-color: rgba(240, 173, 78, 0.4); 
            color: #8a6d3b; 
        }
        
        .badge-success { 
            background: rgba(92, 184, 92, 0.15); 
            border-color: rgba(92, 184, 92, 0.4); 
            color: #3d7a3d; 
        }

        .conversation-badges {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .last-message {
            color: #666;
            font-size: 14px;
            margin-bottom: 12px;
            padding-left: 30px;
            position: relative;
        }

        .last-message i {
            position: absolute;
            left: 0;
            top: 2px;
            color: #c28c8c;
            font-size: 18px;
        }

        .conversation-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }

        .conversation-date {
            font-size: 13px;
            color: #999;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .unread-indicator {
            background: linear-gradient(135deg, #d9534f, #c9302c);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #999;
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .empty-state i {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.3;
            color: #ccc;
        }

        .empty-state h3 {
            color: #666;
            margin-bottom: 10px;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .header-left {
                flex-direction: column;
                width: 100%;
            }

            .logo-header {
                width: 80px;
                order: -1;
            }

            .conversation-header {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div>
                    <h1>
                        <i class="bi bi-chat-dots-fill"></i>
                        Mes messages
                    </h1>
                    <?php if($unread_total > 0): ?>
                        <span class="unread-badge">
                            <?php echo $unread_total; ?> message<?php echo $unread_total > 1 ? 's' : ''; ?> non lu<?php echo $unread_total > 1 ? 's' : ''; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <a href="../dashboard.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i>
                    Retour au tableau de bord
                </a>
            </div>
            <img src="../assets/images/logo.png" alt="Tecnova Logo" class="logo-header">
        </div>

        <div class="conversations-grid">
            <?php if(count($conversations) > 0): ?>
                <?php foreach($conversations as $conv): ?>
                    <a href="../demandes/details.php?id=<?php echo $conv['id']; ?>" 
                       class="conversation-card <?php echo $conv['unread_count'] > 0 ? 'unread' : ''; ?>">
                        
                        <div class="conversation-header">
                            <div class="conversation-title">
                                <span class="conversation-id">#<?php echo $conv['id']; ?></span>
                                <h3><?php echo htmlspecialchars($conv['titre']); ?></h3>
                            </div>
                            
                            <div class="conversation-badges">
                                <?php
                                $urgence_class = [
                                    'urgente' => 'danger',
                                    'moyenne' => 'warning',
                                    'normale' => 'success'
                                ];
                                $statut_class = [
                                    'en_attente' => 'warning',
                                    'validee' => 'success',
                                    'rejetee' => 'danger'
                                ];
                                ?>
                                <span class="badge badge-<?php echo $urgence_class[$conv['urgence']] ?? 'success'; ?>">
                                    <?php echo ucfirst($conv['urgence']); ?>
                                </span>
                                <span class="badge badge-<?php echo $statut_class[$conv['statut']] ?? 'secondary'; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $conv['statut'])); ?>
                                </span>
                            </div>
                        </div>

                        <?php if($conv['last_message']): ?>
                            <div class="last-message">
                                <i class="bi bi-chat-left-text"></i>
                                <?php 
                                $preview = htmlspecialchars($conv['last_message']);
                                echo strlen($preview) > 100 ? substr($preview, 0, 100) . '...' : $preview;
                                ?>
                            </div>
                        <?php endif; ?>

                        <div class="conversation-footer">
                            <div class="conversation-date">
                                <i class="bi bi-clock"></i>
                                <?php 
                                $date = new DateTime($conv['last_message_date'] ?? $conv['date_creation']);
                                $now = new DateTime();
                                $diff = $now->diff($date);
                                
                                if($diff->days == 0) {
                                    echo "Aujourd'hui " . $date->format('H:i');
                                } elseif($diff->days == 1) {
                                    echo "Hier " . $date->format('H:i');
                                } else {
                                    echo $date->format('d/m/Y H:i');
                                }
                                ?>
                            </div>
                            
                            <?php if($conv['unread_count'] > 0): ?>
                                <div class="unread-indicator">
                                    <i class="bi bi-envelope-fill"></i>
                                    <?php echo $conv['unread_count']; ?> nouveau<?php echo $conv['unread_count'] > 1 ? 'x' : ''; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-chat-dots"></i>
                    <h3>Aucune conversation</h3>
                    <p>Vous n'avez pas encore de messages.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>