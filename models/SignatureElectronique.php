<?php
// Chemin: models/SignatureElectronique.php

class SignatureElectronique {
    private $conn;
    private $table = "signatures_electroniques";
    private $table_certificats = "certificats_numeriques";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Génère une signature électronique SHA-256
     * 
     * @param array $data Données à signer (demande_id, user_id, contenu, etc.)
     * @return array [hash, certificat, timestamp]
     */
    public function genererSignature($data) {
        try {
            // Préparer les données pour signature
            $timestamp = microtime(true);
            $donnees_a_signer = [
                'demande_id' => $data['demande_id'],
                'user_id' => $data['user_id'],
                'type_action' => $data['type_action'],
                'contenu' => $data['contenu'] ?? '',
                'timestamp' => $timestamp,
                'ip' => $this->getClientIP(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            ];
            
            // Convertir en JSON
            $json_data = json_encode($donnees_a_signer, JSON_UNESCAPED_UNICODE);
            
            // Générer le hash SHA-256
            $signature_hash = hash('sha256', $json_data);
            
            // Générer un numéro de certificat unique
            $certificat_numero = $this->genererNumeroCertificat($data['user_id'], $timestamp);
            
            // Enregistrer la signature en base
            $query = "INSERT INTO " . $this->table . " 
                      (demande_id, user_id, type_action, signature_hash, certificat_numero, 
                       donnees_signees, ip_address, user_agent)
                      VALUES (:demande_id, :user_id, :type_action, :signature_hash, 
                              :certificat, :donnees, :ip, :user_agent)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':demande_id', $data['demande_id'], PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $data['user_id'], PDO::PARAM_INT);
            $stmt->bindParam(':type_action', $data['type_action']);
            $stmt->bindParam(':signature_hash', $signature_hash);
            $stmt->bindParam(':certificat', $certificat_numero);
            $stmt->bindParam(':donnees', $json_data);
            $stmt->bindParam(':ip', $donnees_a_signer['ip']);
            $stmt->bindParam(':user_agent', $donnees_a_signer['user_agent']);
            
            if ($stmt->execute()) {
                // Mettre à jour la demande avec la signature
                $this->updateDemandeSignature($data['demande_id'], $signature_hash, $certificat_numero);
                
                return [
                    'success' => true,
                    'hash' => $signature_hash,
                    'certificat' => $certificat_numero,
                    'timestamp' => date('Y-m-d H:i:s', $timestamp),
                    'donnees_signees' => $donnees_a_signer
                ];
            }
            
            return ['success' => false, 'error' => 'Échec enregistrement signature'];
            
        } catch (Exception $e) {
            error_log("Erreur génération signature: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Vérifie la validité d'une signature
     */
    public function verifierSignature($demande_id, $signature_hash) {
        try {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE demande_id = :demande_id 
                      AND signature_hash = :hash 
                      ORDER BY date_signature DESC LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':demande_id', $demande_id);
            $stmt->bindParam(':hash', $signature_hash);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $signature = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Vérifier l'intégrité
                $donnees_originales = json_decode($signature['donnees_signees'], true);
                $hash_recalcule = hash('sha256', $signature['donnees_signees']);
                
                if ($hash_recalcule === $signature_hash) {
                    return [
                        'valide' => true,
                        'signature' => $signature,
                        'message' => 'Signature valide et intègre'
                    ];
                } else {
                    return [
                        'valide' => false,
                        'message' => 'Signature altérée ou corrompue'
                    ];
                }
            }
            
            return [
                'valide' => false,
                'message' => 'Signature introuvable'
            ];
            
        } catch (Exception $e) {
            return [
                'valide' => false,
                'message' => 'Erreur vérification: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Récupère l'historique des signatures d'une demande
     */
    public function getHistoriqueSignatures($demande_id) {
        $query = "SELECT se.*, u.nom, u.prenom, u.email, u.role
                  FROM " . $this->table . " se
                  INNER JOIN users u ON se.user_id = u.id
                  WHERE se.demande_id = :demande_id
                  ORDER BY se.date_signature DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':demande_id', $demande_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Génère un certificat numérique pour un utilisateur
     */
    public function genererCertificat($user_id, $duree_validite_jours = 365) {
        try {
            // Vérifier si l'utilisateur a déjà un certificat actif
            $cert_existant = $this->getCertificatActif($user_id);
            if ($cert_existant) {
                return [
                    'success' => false,
                    'message' => 'Certificat actif existant',
                    'certificat' => $cert_existant
                ];
            }
            
            // Générer une paire de clés (simplifiée pour cet exemple)
            $cle_publique = $this->genererClePublique($user_id);
            $numero_certificat = 'CERT-' . strtoupper(bin2hex(random_bytes(8)));
            $date_expiration = date('Y-m-d H:i:s', strtotime("+{$duree_validite_jours} days"));
            
            $query = "INSERT INTO " . $this->table_certificats . " 
                      (user_id, numero_certificat, cle_publique, date_expiration)
                      VALUES (:user_id, :numero, :cle, :expiration)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':numero', $numero_certificat);
            $stmt->bindParam(':cle', $cle_publique);
            $stmt->bindParam(':expiration', $date_expiration);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'numero_certificat' => $numero_certificat,
                    'date_expiration' => $date_expiration
                ];
            }
            
            return ['success' => false, 'message' => 'Échec création certificat'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Récupère le certificat actif d'un utilisateur
     */
    public function getCertificatActif($user_id) {
        $query = "SELECT * FROM " . $this->table_certificats . " 
                  WHERE user_id = :user_id 
                  AND statut = 'actif' 
                  AND date_expiration > NOW()
                  ORDER BY date_emission DESC LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Génère un numéro de certificat unique
     */
    private function genererNumeroCertificat($user_id, $timestamp) {
        $random = bin2hex(random_bytes(4));
        return sprintf(
            'SIGN-%04d-%s-%s',
            $user_id,
            date('YmdHis', $timestamp),
            strtoupper($random)
        );
    }
    
    /**
     * Génère une clé publique (simplifiée)
     */
    private function genererClePublique($user_id) {
        return base64_encode(hash('sha256', $user_id . microtime(true) . random_bytes(32)));
    }
    
    /**
     * Met à jour la demande avec les infos de signature
     */
    private function updateDemandeSignature($demande_id, $hash, $certificat) {
        $query = "UPDATE demandes 
                  SET signature_hash = :hash,
                      signature_date = NOW(),
                      signature_ip = :ip,
                      certificat_numero = :cert
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hash', $hash);
        $stmt->bindParam(':ip', $this->getClientIP());
        $stmt->bindParam(':cert', $certificat);
        $stmt->bindParam(':id', $demande_id);
        
        return $stmt->execute();
    }
    
    /**
     * Récupère l'IP du client
     */
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
    }
    
    /**
     * Exporte un certificat de preuve
     */
    public function exporterPreuve($demande_id) {
        $signatures = $this->getHistoriqueSignatures($demande_id);
        
        $preuve = [
            'demande_id' => $demande_id,
            'date_export' => date('Y-m-d H:i:s'),
            'nombre_signatures' => count($signatures),
            'signatures' => $signatures,
            'emetteur' => 'Système Gestion Besoins',
            'hash_global' => hash('sha256', json_encode($signatures))
        ];
        
        return json_encode($preuve, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
?>