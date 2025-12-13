<?php
// Chemin: demandes/voir_certificat.php
// Page de visualisation avec boutons de téléchargement améliorés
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

// Générer le QR Code avec l'API externe
$qr_text = "CERT:" . $data['certificat_numero'] . "|ID:" . $data['id'] . "|HASH:" . substr($data['signature_hash'], 0, 16);
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=10&data=" . urlencode($qr_text);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat de Signature - Demande #<?= $id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .certificate-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .certificate-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
        }
        
        .certificate-header h1 {
            font-size: 32px;
            font-weight: 700;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .certificate-header .subtitle {
            margin-top: 10px;
            opacity: 0.9;
            font-size: 16px;
        }
        
        .badge-status {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 25px;
            background: white;
            font-weight: bold;
            margin-top: 15px;
        }
        
        .certificate-body {
            padding: 40px;
        }
        
        .action-buttons {
            position: sticky;
            top: 20px;
            z-index: 1000;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            flex-wrap: wrap;
            padding: 20px;
            background: rgba(255,255,255,0.95);
            border-radius: 15px;
            margin-bottom: 20px;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn-custom {
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }
        
        .btn-download-pdf {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }
        
        .btn-download-pdf:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(231, 76, 60, 0.4);
            color: white;
        }
        
        .btn-download-html {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-download-html:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .btn-print {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-print:hover {
            background: #667eea;
            color: white;
        }
        
        .btn-verify {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        
        .btn-verify:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.4);
            color: white;
        }
        
        .info-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            border-left: 5px solid #667eea;
            margin-bottom: 25px;
        }
        
        .info-section h3 {
            color: #667eea;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
            width: 180px;
            flex-shrink: 0;
        }
        
        .info-value {
            color: #333;
            flex: 1;
        }
        
        .hash-box {
            background: #0b1220;
            color: #00ff6a;
            padding: 20px;
            border-radius: 10px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            word-break: break-all;
            border: 2px solid #00ff6a;
            margin-top: 15px;
        }
        
        .qr-section {
            text-align: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin: 30px 0;
        }
        
        .qr-section h3 {
            color: white;
            margin-bottom: 20px;
            font-size: 24px;
        }
        
        .qr-code-box {
            background: white;
            padding: 20px;
            border-radius: 15px;
            display: inline-block;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .qr-code-box img {
            width: 200px;
            height: 200px;
            display: block;
        }
        
        .warning-box {
            background: #fff3cd;
            border-left: 5px solid #ffc107;
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
        }
        
        .footer-info {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-top: 3px solid #667eea;
            color: #666;
            font-size: 14px;
        }
        
        /* Animation pour le bouton de téléchargement */
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(231, 76, 60, 0); }
            100% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0); }
        }
        
        .btn-download-pdf:not(:hover) {
            animation: pulse 2s infinite;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .action-buttons {
                display: none !important;
            }
            .certificate-container {
                box-shadow: none;
                border: 3px solid #667eea;
            }
        }
        
        @media (max-width: 768px) {
            .action-buttons {
                position: static;
                flex-direction: column;
            }
            .info-row {
                flex-direction: column;
            }
            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }
            .btn-custom {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="certificate-container">
        <!-- Boutons d'action -->
        <div class="action-buttons">
            <!-- NOUVEAU : Bouton de téléchargement PDF -->
            <a href="telecharger_certificat_pdf.php?id=<?= $id ?>" 
               class="btn btn-custom btn-download-pdf" 
               target="_blank"
               title="Télécharger au format PDF">
                <i class="bi bi-file-pdf"></i>
                Télécharger PDF
            </a>
            
            <!-- Bouton HTML original -->
            <a href="telecharger_certificat.php?id=<?= $id ?>" 
               class="btn btn-custom btn-download-html" 
               target="_blank"
               title="Version HTML imprimable">
                <i class="bi bi-file-earmark-code"></i>
                Version HTML
            </a>
            
            <!-- Bouton Imprimer -->
            <button onclick="window.print()" 
                    class="btn btn-custom btn-print"
                    title="Imprimer ce certificat">
                <i class="bi bi-printer"></i>
                Imprimer
            </button>
            
            <!-- Bouton Vérifier -->
            <a href="verifier_signature.php?id=<?= $id ?>" 
               class="btn btn-custom btn-verify"
               title="Vérifier l'authenticité">
                <i class="bi bi-shield-check"></i>
                Vérifier
            </a>
            
            <!-- Bouton Retour -->
            <a href="details.php?id=<?= $id ?>" 
               class="btn btn-custom btn-secondary"
               title="Retour aux détails">
                <i class="bi bi-arrow-left"></i>
                Retour
            </a>
        </div>

        <!-- En-tête du certificat -->
        <div class="certificate-header">
            <h1>🛡️ CERTIFICAT DE VALIDATION</h1>
            <p class="subtitle">Document officiel avec signature électronique</p>
            <span class="badge-status" style="color: <?= $statut['color'] ?>;">
                <?= $statut['label'] ?>
            </span>
        </div>

        <!-- Corps du certificat -->
        <div class="certificate-body">
            <!-- Informations de la demande -->
            <div class="info-section">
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
            <div class="info-section">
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
                
                <div style="margin-top: 20px;">
                    <strong>Empreinte numérique SHA-256 :</strong>
                    <div class="hash-box"><?= htmlspecialchars($data['signature_hash']) ?></div>
                </div>
            </div>

            <!-- Warning -->
            <div class="warning-box">
                <strong><i class="bi bi-exclamation-triangle"></i> Note de Sécurité</strong><br>
                Ce certificat atteste que la demande a été validée et signée électroniquement. 
                L'empreinte numérique SHA-256 garantit l'authenticité et l'intégrité de ce document.
                Toute modification rendrait la signature invalide.
            </div>

            <!-- QR Code -->
            <div class="qr-section">
                <h3>📱 QR Code de Vérification</h3>
                <p style="font-size: 16px; margin-bottom: 20px;">
                    Scannez ce code avec votre smartphone pour vérifier<br>
                    instantanément l'authenticité de ce certificat
                </p>
                <div class="qr-code-box">
                    <img src="<?= $qr_url ?>" alt="QR Code de vérification">
                </div>
                <p style="font-size: 14px; margin-top: 20px; opacity: 0.9;">
                    <strong>Certificat : <?= htmlspecialchars($data['certificat_numero']) ?></strong><br>
                    Demande #<?= $data['id'] ?>
                </p>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer-info">
            <strong>Document généré le <?= $date_generation ?></strong><br>
            Système de Gestion des Besoins - Confidentiel<br>
            <em>Ce certificat est légalement valable et protégé par cryptographie</em>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Raccourcis clavier
        document.addEventListener('keydown', function(e) {
            // Ctrl+P ou Cmd+P : Imprimer
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            
            // Ctrl+D ou Cmd+D : Télécharger PDF
            if ((e.ctrlKey || e.metaKey) && e.key === 'd') {
                e.preventDefault();
                window.location.href = 'telecharger_certificat_pdf.php?id=<?= $id ?>';
            }
        });
        
        // Notification de succès
        console.log('✅ Certificat chargé avec succès');
        console.log('📥 Raccourcis disponibles:');
        console.log('   - Ctrl/Cmd + P : Imprimer');
        console.log('   - Ctrl/Cmd + D : Télécharger PDF');
    </script>
</body>
</html>