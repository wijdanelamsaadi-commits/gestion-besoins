<?php
// Chemin: demandes/telecharger_certificat_pdf.php
// VERSION SIMPLE - Génération PDF sans bibliothèque externe
// Utilise l'impression navigateur vers PDF

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . '/../config/Database.php';

$database = Database::getInstance();
$pdo = $database->getConnection();

if (!isset($_GET['id'])) {
    die("ID manquant.");
}

$id = intval($_GET['id']);

$sql = "
    SELECT d.*, 
           u.nom AS nom_demandeur,
           u.prenom AS prenom_demandeur,
           u.email AS email_demandeur,
           u.service AS service_demandeur,
           t.libelle AS type_besoin
    FROM demandes d
    INNER JOIN users u ON u.id = d.demandeur_id
    LEFT JOIN types_besoins t ON d.type_besoin_id = t.id
    WHERE d.id = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Certificat introuvable.");
}

if (empty($data['signature_hash'])) {
    die("Cette demande n'a pas été signée électroniquement.");
}

$statutBadge = [
    'en_attente' => ['label' => 'En attente', 'color' => '#ffc107'],
    'validee' => ['label' => 'Validée', 'color' => '#28a745'],
    'rejetee' => ['label' => 'Rejetée', 'color' => '#dc3545'],
    'en_traitement' => ['label' => 'En traitement', 'color' => '#007bff']
];

$statut = $statutBadge[$data['statut']] ?? ['label' => 'Inconnu', 'color' => '#6c757d'];

$date_creation = date('d/m/Y à H:i', strtotime($data['date_creation']));
$date_signature = date('d/m/Y à H:i', strtotime($data['signature_date']));
$date_generation = date('d/m/Y à H:i:s');

// QR Code
$qr_text = "CERT:" . $data['certificat_numero'] . "|ID:" . $data['id'] . "|HASH:" . substr($data['signature_hash'], 0, 16);
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=10&data=" . urlencode($qr_text);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Certificat #<?= $id ?> - Téléchargement PDF</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: white;
            color: #1a1a1a;
            line-height: 1.6;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }
        
        .header .subtitle {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .badge-status {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            background: white;
            color: <?= $statut['color'] ?>;
            font-weight: bold;
            margin-top: 15px;
        }
        
        .section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            border-left: 5px solid #667eea;
            margin-bottom: 25px;
        }
        
        .section h3 {
            color: #667eea;
            font-size: 18px;
            margin-bottom: 15px;
        }
        
        .info-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .info-row:last-child { border-bottom: none; }
        
        .info-label {
            font-weight: 600;
            width: 200px;
            color: #555;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        .hash-box {
            background: #0b1220;
            color: #00ff6a;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 11px;
            word-break: break-all;
            border: 2px solid #00ff6a;
            margin-top: 10px;
        }
        
        .qr-section {
            text-align: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin: 25px 0;
        }
        
        .qr-box {
            background: white;
            padding: 15px;
            border-radius: 10px;
            display: inline-block;
            margin-top: 15px;
        }
        
        .qr-box img {
            width: 200px;
            height: 200px;
        }
        
        .warning {
            background: #fff3cd;
            border-left: 5px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 13px;
            border-top: 2px solid #667eea;
            margin-top: 30px;
        }
        
        .no-print {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            margin-left: 10px;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .container { max-width: 100%; }
            .header { border-radius: 0; }
        }
        
        @page {
            size: A4;
            margin: 1cm;
        }
    </style>
</head>
<body>
    <!-- Boutons d'action (cachés à l'impression) -->
    <div class="no-print">
        <button onclick="window.print()" class="btn">
            📥 Télécharger PDF
        </button>
        <a href="voir_certificat.php?id=<?= $id ?>" class="btn btn-secondary">
            ← Retour
        </a>
    </div>

    <div class="container">
        <!-- En-tête -->
        <div class="header">
            <h1>🛡️ CERTIFICAT DE VALIDATION</h1>
            <p class="subtitle">Document officiel avec signature électronique</p>
            <span class="badge-status"><?= $statut['label'] ?></span>
        </div>

        <!-- Informations de la demande -->
        <div class="section">
            <h3>📋 Informations de la Demande</h3>
            
            <div class="info-row">
                <span class="info-label">ID Demande :</span>
                <span class="info-value">#<?= $data['id'] ?></span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Demandeur :</span>
                <span class="info-value"><?= htmlspecialchars($data['prenom_demandeur'] . ' ' . $data['nom_demandeur']) ?></span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Email :</span>
                <span class="info-value"><?= htmlspecialchars($data['email_demandeur']) ?></span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Service :</span>
                <span class="info-value"><?= htmlspecialchars($data['service_demandeur']) ?></span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Titre :</span>
                <span class="info-value"><?= htmlspecialchars($data['titre']) ?></span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Type de besoin :</span>
                <span class="info-value"><?= htmlspecialchars($data['type_besoin']) ?></span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Date de création :</span>
                <span class="info-value"><?= $date_creation ?></span>
            </div>
            
            <div class="info-row">
                <span class="info-label">Date de signature :</span>
                <span class="info-value"><strong><?= $date_signature ?></strong></span>
            </div>
        </div>

        <!-- Signature électronique -->
        <div class="section">
            <h3>🔐 Signature Électronique</h3>
            
            <div class="info-row">
                <span class="info-label">Numéro de certificat :</span>
                <span class="info-value" style="color: #667eea; font-weight: bold;">
                    <?= htmlspecialchars($data['certificat_numero']) ?>
                </span>
            </div>
            
            <div class="info-row">
                <span class="info-label">IP de signature :</span>
                <span class="info-value"><?= htmlspecialchars($data['signature_ip']) ?></span>
            </div>
            
            <div style="margin-top: 15px;">
                <strong>Empreinte numérique SHA-256 :</strong>
                <div class="hash-box"><?= htmlspecialchars($data['signature_hash']) ?></div>
            </div>
        </div>

        <!-- Warning -->
        <div class="warning">
            <strong>⚠️ Note de Sécurité</strong><br>
            Ce certificat atteste que la demande a été validée et signée électroniquement. 
            L'empreinte numérique SHA-256 garantit l'authenticité et l'intégrité de ce document.
            Toute modification rendrait la signature invalide.
        </div>

        <!-- QR Code -->
        <div class="qr-section">
            <h3 style="margin-bottom: 10px;">📱 QR Code de Vérification</h3>
            <p style="font-size: 14px;">
                Scannez ce code avec votre smartphone pour vérifier<br>
                instantanément l'authenticité de ce certificat
            </p>
            <div class="qr-box">
                <img src="<?= $qr_url ?>" alt="QR Code">
            </div>
            <p style="font-size: 13px; margin-top: 15px;">
                <strong>Certificat : <?= htmlspecialchars($data['certificat_numero']) ?></strong><br>
                Demande #<?= $data['id'] ?>
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <strong>Document généré le <?= $date_generation ?></strong><br>
            Système de Gestion des Besoins - Confidentiel<br>
            <em>Ce certificat est légalement valable et protégé par cryptographie</em>
        </div>
    </div>

    <script>
        // Auto-téléchargement optionnel
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('auto') === '1') {
            setTimeout(() => {
                window.print();
            }, 500);
        }
    </script>
</body>
</html>