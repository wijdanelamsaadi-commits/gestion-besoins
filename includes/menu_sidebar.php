<?php
// Fichier: includes/menu_sidebar.php
// Menu burger avec badge de messages non lus

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/Database.php';
require_once 'models/Message.php';

$database = Database::getInstance();
$db = $database->getConnection();
$messageModel = new Message($db);

// Compter les messages non lus
$unread_count = $messageModel->countUnreadForUser($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        /* Menu Button avec Badge */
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
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .menu-btn:hover {
            background: #f8f9fa;
            transform: scale(1.05);
        }

        .menu-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: linear-gradient(135deg, #d9534f, #c9302c);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
            border: 2px solid white;
            box-shadow: 0 2px 6px rgba(217, 83, 79, 0.4);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: -350px;
            width: 350px;
            height: 100vh;
            background: #ffffff;
            border-right: 1px solid #e0e0e0;
            padding: 80px 0 20px;
            transition: left 0.3s ease;
            z-index: 999;
            overflow-y: auto;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
        }

        .sidebar.active {
            left: 0;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: #c28c8c;
            border-radius: 3px;
        }

        /* Section Messages dans le sidebar */
        .sidebar-section {
            padding: 0 20px;
            margin-bottom: 25px;
        }

        .sidebar-section-title {
            font-size: 12px;
            font-weight: bold;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            padding: 0 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .unread-badge {
            background: linear-gradient(135deg, #d9534f, #c9302c);
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }

        /* Messages Preview */
        .message-preview {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .message-preview:hover {
            background: white;
            border-color: #c28c8c;
            transform: translateX(5px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .message-preview.unread {
            background: linear-gradient(135deg, #fff3f3, #ffe9e9);
            border-color: #d9534f;
            border-left: 4px solid #d9534f;
        }

        .message-preview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .message-sender {
            font-weight: 600;
            font-size: 13px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .message-sender i {
            color: #c28c8c;
        }

        .message-time {
            font-size: 11px;
            color: #999;
        }

        .message-content {
            font-size: 12px;
            color: #666;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            margin-bottom: 6px;
        }

        .message-demande {
            font-size: 11px;
            color: #8b6b61;
            background: rgba(194, 140, 140, 0.1);
            padding: 3px 8px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* Liens sidebar */
        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            color: #666;
            text-decoration: none;
            border-radius: 10px;
            margin: 5px 20px;
            transition: all 0.3s ease;
            position: relative;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: #f0e6e6;
            color: #8b6b61;
        }

        .sidebar-link i {
            font-size: 20px;
            width: 24px;
            text-align: center;
        }

        .sidebar-link .badge {
            position: absolute;
            right: 15px;
            background: #d9534f;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: bold;
        }

        .sidebar-divider {
            margin: 20px 20px;
            border-top: 1px solid #e0e0e0;
        }

        /* Overlay */
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 998;
            display: none;
            transition: opacity 0.3s ease;
        }

        .overlay.active {
            display: block;
        }

        /* Empty State */
        .messages-empty {
            text-align: center;
            padding: 30px 20px;
            color: #999;
        }

        .messages-empty i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        .messages-empty p {
            font-size: 13px;
            margin: 0;
        }

        /* Bouton Voir Tout */
        .btn-view-all {
            display: block;
            text-align: center;
            padding: 12px;
            background: linear-gradient(135deg, #8b6b61, #c28c8c);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            margin: 15px 20px;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-view-all:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(194, 140, 140, 0.3);
        }
    </style>
</head>
<body>

<!-- Menu Button avec Badge -->
<div class="menu-btn" onclick="toggleSidebar()">
    <i class="bi bi-list"></i>
    <?php if($unread_count > 0): ?>
        <span class="menu-badge"><?php echo $unread_count > 9 ? '9+' : $unread_count; ?></span>
    <?php endif; ?>
</div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <!-- Section Messages -->
    <div class="sidebar-section">
        <div class="sidebar-section-title">
            <span><i class="bi bi-chat-dots-fill"></i> Messages</span>
            <?php if($unread_count > 0): ?>
                <span class="unread-badge"><?php echo $unread_count; ?> non lu(s)</span>
            <?php endif; ?>
        </div>
        
        <div id="messagesContainer">
            <div style="text-align: center; padding: 20px; color: #999;">
                <i class="bi bi-hourglass-split" style="font-size: 20px;"></i>
                <p style="margin-top: 10px; font-size: 12px;">Chargement...</p>
            </div>
        </div>

        <a href="messages/index.php" class="btn-view-all">
            <i class="bi bi-envelope-open"></i> Voir tous les messages
        </a>
    </div>

    <div class="sidebar-divider"></div>

    <!-- Liens de Navigation -->
    <a href="dashboard.php" class="sidebar-link active">
        <i class="bi bi-house-door"></i>
        <span>Tableau de bord</span>
    </a>
    
    <?php if($_SESSION['role'] == 'demandeur'): ?>
    <a href="demandes/creer.php" class="sidebar-link">
        <i class="bi bi-plus-circle"></i>
        <span>Nouvelle demande</span>
    </a>
    <a href="demandes/mes_demandes.php" class="sidebar-link">
        <i class="bi bi-file-text"></i>
        <span>Mes demandes</span>
    </a>
    <?php endif; ?>
    
    <?php if($_SESSION['role'] == 'validateur'): ?>
    <a href="demandes/a_valider.php" class="sidebar-link">
        <i class="bi bi-check-circle"></i>
        <span>À valider</span>
    </a>
    <?php endif; ?>
    
    <?php if($_SESSION['role'] == 'admin'): ?>
    <a href="admin/users.php" class="sidebar-link">
        <i class="bi bi-people"></i>
        <span>Utilisateurs</span>
    </a>
    <a href="admin/demandes.php" class="sidebar-link">
        <i class="bi bi-folder"></i>
        <span>Toutes les demandes</span>
    </a>
    <a href="admin/statistiques.php" class="sidebar-link">
        <i class="bi bi-graph-up"></i>
        <span>Statistiques</span>
    </a>
    <?php endif; ?>
    
    <div class="sidebar-divider"></div>
    
    <a href="profil.php" class="sidebar-link">
        <i class="bi bi-person"></i>
        <span>Mon profil</span>
    </a>
    <a href="logout.php" class="sidebar-link">
        <i class="bi bi-box-arrow-right"></i>
        <span>Déconnexion</span>
    </a>
</aside>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('overlay').classList.toggle('active');
}

// Charger les messages récents
function loadRecentMessages() {
    fetch('ajax/get_recent_messages.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('messagesContainer');
            
            if (data.success && data.messages && data.messages.length > 0) {
                let html = '';
                
                data.messages.forEach(msg => {
                    const isUnread = !msg.lu;
                    const timeAgo = formatTimeAgo(msg.date_envoi);
                    
                    html += `
                        <a href="demandes/details.php?id=${msg.demande_id}" 
                           class="message-preview ${isUnread ? 'unread' : ''}">
                            <div class="message-preview-header">
                                <div class="message-sender">
                                    <i class="bi bi-person-circle"></i>
                                    ${escapeHtml(msg.expediteur_prenom)} ${escapeHtml(msg.expediteur_nom)}
                                </div>
                                <div class="message-time">${timeAgo}</div>
                            </div>
                            <div class="message-content">
                                ${msg.message ? escapeHtml(msg.message) : 
                                  (msg.audio_fichier ? '🎤 Message vocal' : 
                                  '📎 Fichier joint')}
                            </div>
                            <div class="message-demande">
                                <i class="bi bi-folder2"></i> Demande #${msg.demande_id}
                            </div>
                        </a>
                    `;
                });
                
                container.innerHTML = html;
            } else {
                container.innerHTML = `
                    <div class="messages-empty">
                        <i class="bi bi-chat-dots"></i>
                        <p>Aucun message récent</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            document.getElementById('messagesContainer').innerHTML = `
                <div class="messages-empty">
                    <i class="bi bi-exclamation-triangle"></i>
                    <p>Erreur de chargement</p>
                </div>
            `;
        });
}

// Formater le temps écoulé
function formatTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) return 'À l\'instant';
    if (diffMins < 60) return `Il y a ${diffMins} min`;
    if (diffHours < 24) return `Il y a ${diffHours}h`;
    if (diffDays < 7) return `Il y a ${diffDays}j`;
    
    return date.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Charger au démarrage
document.addEventListener('DOMContentLoaded', function() {
    loadRecentMessages();
    
    // Recharger toutes les 30 secondes
    setInterval(loadRecentMessages, 30000);
});
</script>
</body>
</html>: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
    exit();
}