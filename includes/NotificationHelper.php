<?php
// Chemin : includes/NotificationHelper.php
// Classe helper pour les notifications

class NotificationHelper {
    
    /**
     * Envoyer une notification dans la base de données
     */
    public static function sendNotification($user_id, $message, $type = 'info') {
        try {
            $database = Database::getInstance();
            $db = $database->getConnection();
            
            $query = "INSERT INTO notifications (user_id, message, type, lu, date_creation) 
                      VALUES (:user_id, :message, :type, 0, NOW())";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':type', $type);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Erreur NotificationHelper::sendNotification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envoyer un email (optionnel - nécessite configuration serveur mail)
     */
    public static function sendEmail($to, $subject, $message) {
        // Configuration email
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: noreply@gestion-besoins.local" . "\r\n";
        
        try {
            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("Erreur NotificationHelper::sendEmail: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les notifications d'un utilisateur
     */
    public static function getUserNotifications($user_id, $limit = 10) {
        try {
            $database = Database::getInstance();
            $db = $database->getConnection();
            
            $query = "SELECT * FROM notifications 
                      WHERE user_id = :user_id 
                      ORDER BY date_creation DESC 
                      LIMIT :limit";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erreur NotificationHelper::getUserNotifications: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Marquer une notification comme lue
     */
    public static function markAsRead($notification_id) {
        try {
            $database = Database::getInstance();
            $db = $database->getConnection();
            
            $query = "UPDATE notifications SET lu = 1 WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $notification_id);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Erreur NotificationHelper::markAsRead: " . $e->getMessage());
            return false;
        }
    }
}
?>