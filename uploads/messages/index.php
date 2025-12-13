<?php
// Fichier: messages/index.php
// Page pour voir tous les messages de l'utilisateur

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Récupérer toutes les demandes avec messages
$query = "SELECT DISTINCT 
          d.id as demande_id,
          d.titre,
          d.statut,
          d.urgence,
          d.date_creation,
          u.nom as demandeur_nom,
          u.prenom as demandeur_prenom,
          (SELECT COUNT(*) FROM messages WHERE demande_id = d.id AND destinataire_id = :user_id AND lu = 0) as unread_count,
          (SELECT date_envoi FROM messages WHERE demande_id = d.id ORDER BY date_envoi DESC LIMIT 1) as last_message_date,
          (SELECT message FROM messages WHERE demande_id = d.id ORDER BY date_envoi DESC LIMIT 1) as last_message
          FROM demandes d
          INNER JOIN users u ON d.demandeur_id = u.id
          WHERE d.id IN (
              SELECT DISTINCT demande_id 
              FROM messages 
              WHERE expediteur_id = :user_id2 OR destinataire_id = :user_id3
          )
          ORDER BY last_message_date DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':user_id2', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':user_id3', $user_id, PDO::PARAM_INT);
$stmt->execute();
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Messages - Tecnova</title>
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
            text-align: center;
            padding: 30px 0 40px;
        }

        .logo-container {
            display: inline-block;
            background: #f5f5f5;
            padding: 30px 60px;
            border-radius: 20px;
            border: 1px solid #e0e0e0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .logo img {
            height: 150px;
            width: auto;
        }

        .menu-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 24px;
            color: #8b6b61;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .page-header {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .conversations-grid {
            display: grid;
            gap: 15px;
        }

        .conversation-card {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
            position: relative;
        }

        .conversation-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border-color: #c28c8c;
        }

        .conversation-card.unread {
            background: linear-gradient(135deg, #fff9f9, #fff3f3);
            border-left: 5px solid #d9534f;
        }

        .conversation-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .conversation-info h3 {
            font-size: 18px;
            color: #333;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .conversation-meta {
            font-size: 12px;
            color: #999;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .conversation-preview {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .conversation-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .unread-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #d9534f, #c9302c);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            box-shadow: 0 3px 10px rgba(217, 83, 79, 0.3);
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #999;
        }

        .empty-state i {
            font-size: 80px;
            margin-bottom: 25px;
            opacity: 0.3;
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

        .btn-secondary {
            background: #ffffff;
            color: #8b6b61;
            border: 1px solid #c28c8c;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
        }
    </style>
</head>
<body>

<div class="menu-btn" onclick="window.location.href='../dashboard.php'">
    <i class="bi bi-arrow-left"></i>
</div>

<div class="container">
    <div class="header">
        <div class="logo-container">
            <div class="logo">
                <img src="../assets/images/logo.png" alt="Tecnova Logo">
            </div>
        </div>
    </div>

    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <div class="page-title">
                <i class="bi bi-chat-dots-fill"></i>
                Mes Messages
                <?php 
                $total_unread = array_sum(array_column($conversations, 'unread_count'));
                if ($total_unread > 0): 
                ?>
                    <span class="badge badge-danger">
                        <?php echo $total_unread; ?> non lu(s)
                    </span>
                <?php endif; ?>
            </div>
            <a href="../dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Retour au tableau de bord
            </a>
        </div>
    </div>

    <div class="conversations-grid">
        <?php if (count($conversations) > 0): ?>
            <?php foreach ($conversations as $conv): ?>
                <a href="../demandes/details.php?id=<?php echo $conv['demande_id']; ?>" 
                   class="conversation-card <?php echo $conv['unread_count'] > 0 ? 'unread' : ''; ?>">
                    
                    <?php if ($conv['unread_count'] > 0): ?>
                        <div class="unread-badge">
                            <i class="bi bi-envelope-fill"></i>
                            <?php echo $conv['unread_count']; ?> nouveau<?php echo $conv['unread_count'] > 1 ? 'x' : ''; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="conversation-header">
                        <div class="conversation-info">
                            <h3>
                                <i class="bi bi-folder2"></i>
                                <?php echo htmlspecialchars($conv['titre']); ?>
                            </h3>
                            <div class="conversation-meta">
                                <span>
                                    <i class="bi bi-person"></i>
                                    <?php echo htmlspecialchars($conv['demandeur_prenom'] . ' ' . $conv['demandeur_nom']); ?>
                                </span>
                                <span>
                                    <i class="bi bi-hash"></i>
                                    Demande #<?php echo $conv['demande_id']; ?>
                                </span>
                                <?php if ($conv['last_message_date']): ?>
                                <span>
                                    <i class="bi bi-clock"></i>
                                    <?php 
                                    $date = new DateTime($conv['last_message_date']);
                                    echo $date->format('d/m/Y H:i');
                                    ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($conv['last_message']): ?>
                    <div class="conversation-preview">
                        <i class="bi bi-chat-left-text"></i>
                        <?php echo htmlspecialchars(substr($conv['last_message'], 0, 100)); ?>
                        <?php if (strlen($conv['last_message']) > 100) echo '...'; ?>
                    </div>
                    <?php endif; ?>

                    <div class="conversation-footer">
                        <div style="display: flex; gap: 10px;">
                            <span class="badge badge-<?php 
                                echo $conv['urgence'] == 'urgente' ? 'danger' : 
                                    ($conv['urgence'] == 'moyenne' ? 'warning' : 'success'); 
                            ?>">
                                <?php echo ucfirst($conv['urgence']); ?>
                            </span>
                            <span class="badge badge-<?php 
                                echo $conv['statut'] == 'validee' ? 'success' : 
                                    ($conv['statut'] == 'rejetee' ? 'danger' : 'warning'); 
                            ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $conv['statut'])); ?>
                            </span>
                        </div>
                        <div style="color: #c28c8c; font-weight: 500;">
                            <i class="bi bi-arrow-right-circle"></i>
                            Ouvrir la conversation
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-chat-dots"></i>
                <h3>Aucun message</h3>
                <p>Vous n'avez pas encore de conversations.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>