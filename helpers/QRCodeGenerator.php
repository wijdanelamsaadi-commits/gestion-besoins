<?php
// Chemin: helpers/QRCodeGenerator.php
// Générateur de QR Code SANS dépendances externes
// Utilise des APIs gratuites

class QRCodeGenerator {
    
    private $apiEndpoint = 'https://api.qrserver.com/v1/create-qr-code/';
    private $size = 300;
    private $errorCorrection = 'L'; // L, M, Q, H
    
    /**
     * Configure la taille du QR code
     */
    public function setSize($size) {
        $this->size = $size;
        return $this;
    }
    
    /**
     * Configure le niveau de correction d'erreur
     * L = 7%, M = 15%, Q = 25%, H = 30%
     */
    public function setErrorCorrection($level) {
        $this->errorCorrection = strtoupper($level);
        return $this;
    }
    
    /**
     * Génère l'URL du QR code
     */
    public function getURL($data, $format = 'png') {
        $params = [
            'size' => $this->size . 'x' . $this->size,
            'data' => $data,
            'format' => $format,
            'ecc' => $this->errorCorrection
        ];
        
        return $this->apiEndpoint . '?' . http_build_query($params);
    }
    
    /**
     * Génère un QR code en Base64 pour intégration directe
     */
    public function getBase64($data, $format = 'png') {
        $url = $this->getURL($data, $format);
        
        // Utiliser cURL pour plus de fiabilité
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $imageData = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200 && $imageData !== false) {
                return 'data:image/' . $format . ';base64,' . base64_encode($imageData);
            }
        }
        
        // Fallback avec file_get_contents
        $imageData = @file_get_contents($url);
        if ($imageData !== false) {
            return 'data:image/' . $format . ';base64,' . base64_encode($imageData);
        }
        
        return null;
    }
    
    /**
     * Génère un QR code coloré
     */
    public function getColoredURL($data, $color = '000000', $bgcolor = 'FFFFFF') {
        $params = [
            'size' => $this->size . 'x' . $this->size,
            'data' => $data,
            'color' => $color,
            'bgcolor' => $bgcolor,
            'ecc' => $this->errorCorrection
        ];
        
        return $this->apiEndpoint . '?' . http_build_query($params);
    }
    
    /**
     * Télécharge et sauvegarde le QR code localement
     */
    public function save($data, $filepath, $format = 'png') {
        $url = $this->getURL($data, $format);
        
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $imageData = curl_exec($ch);
            curl_close($ch);
        } else {
            $imageData = @file_get_contents($url);
        }
        
        if ($imageData !== false) {
            // Créer le dossier si nécessaire
            $dir = dirname($filepath);
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            
            return file_put_contents($filepath, $imageData) !== false;
        }
        
        return false;
    }
    
    /**
     * Génère un QR code SVG (vectoriel)
     */
    public function getSVG($data) {
        $params = [
            'size' => $this->size . 'x' . $this->size,
            'data' => $data,
            'format' => 'svg',
            'ecc' => $this->errorCorrection
        ];
        
        $url = $this->apiEndpoint . '?' . http_build_query($params);
        $svg = @file_get_contents($url);
        
        return $svg;
    }
    
    /**
     * Génère un tag HTML <img> prêt à l'emploi
     */
    public function getImageTag($data, $alt = 'QR Code', $class = '') {
        $url = $this->getURL($data);
        return sprintf(
            '<img src="%s" alt="%s" class="%s" width="%d" height="%d">',
            htmlspecialchars($url),
            htmlspecialchars($alt),
            htmlspecialchars($class),
            $this->size,
            $this->size
        );
    }
    
    /**
     * Vérifie si l'API est accessible
     */
    public function testConnection() {
        $url = $this->getURL('test');
        $headers = @get_headers($url);
        return $headers && strpos($headers[0], '200') !== false;
    }
    
    /**
     * Génère un QR code avec marges personnalisées
     */
    public function getURLWithMargin($data, $margin = 0) {
        $params = [
            'size' => $this->size . 'x' . $this->size,
            'data' => $data,
            'margin' => $margin,
            'ecc' => $this->errorCorrection
        ];
        
        return $this->apiEndpoint . '?' . http_build_query($params);
    }
}

