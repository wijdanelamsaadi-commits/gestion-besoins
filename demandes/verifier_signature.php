<?php
// Chemin: demandes/verifier_signature.php

session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/SignatureElectronique.php';
$database = Database::getInstance();
$db = $database->getConnection();
$signatureModel = new SignatureElectronique($db);

$demande_id = $_GET['id'] ?? null;
$resultat_verification = null;
$historique = [];

if ($demande_id) {
    // Récupérer les infos de la demande
    $query = "SELECT d.*, d.signature_hash, d.signature_date, d.certificat_numero,
                     u.nom, u.prenom, u.email, t.libelle as type_besoin
              FROM demandes d
              INNER JOIN users u ON d.demandeur_id = u.id
              INNER JOIN types_besoins t ON d.type_besoin_id = t.id
              WHERE d.id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $demande_id);
    $stmt->execute();
    $demande = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($demande && $demande['signature_hash']) {
        // Vérifier la signature
        $resultat_verification = $signatureModel->verifierSignature($demande_id, $demande['signature_hash']);
        
        // Récupérer l'historique complet
        $historique = $signatureModel->getHistoriqueSignatures($demande_id);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification Signature - Demande #<?= $demande_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .verification-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .signature-valide {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
        }
        .signature-invalide {
            background: linear-gradient(135deg, #dc3545 0%, #f8534e 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
        }
        .hash-display {
            font-family: 'Courier New', monospace;
            background: rgba(0,0,0,0.1);
            padding: 15px;
            border-radius: 8px;
            word-break: break-all;
            font-size: 0.9rem;
        }
        .timeline {
            position: relative;
            padding-left: 30px;
            border-left: 3px solid #dee2e6;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -36px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #0d6efd;
            border: 3px solid #fff;
            box-shadow: 0 0 0 3px #dee2e6;
        }
        .certificat-badge {
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 8px;
            border-left: 4px solid #0d6efd;
            margin: 10px 0;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body class="bg-light">
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <h2><i class="bi bi-shield-check"></i> Vérification de Signature Électronique</h2>
                    <div>
                        <button onclick="window.print()" class="btn btn-primary me-2">
                            <i class="bi bi-printer"></i> Imprimer
                        </button>
                        <a href="details.php?id=<?= $demande_id ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>

                <?php if(!$demande): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> Demande introuvable ou non signée.
                    </div>
                <?php else: ?>

                <!-- Résultat de la vérification -->
                <div class="card verification-card mb-4">
                    <?php if($resultat_verification && $resultat_verification['valide']): ?>
                        <div class="signature-valide">
                            <div class="mb-3">
                                <i class="bi bi-patch-check-fill" style="font-size: 4rem;"></i>
                            </div>
                            <h3>✓ Signature Valide et Intègre</h3>
                            <p class="mb-0">Cette demande est authentique et n'a pas été modifiée</p>
                        </div>
                    <?php else: ?>
                        <div class="signature-invalide">
                            <div class="mb-3">
                                <i class="bi bi-x-octagon-fill" style="font-size: 4rem;"></i>
                            </div>
                            <h3>✗ Signature Invalide</h3>
                            <p class="mb-0">
                                <?= $resultat_verification['message'] ?? 'Impossible de vérifier la signature' ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Informations de la demande -->
                <div class="card verification-card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> Informations de la Demande</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>ID Demande:</strong> #<?= $demande['id'] ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Type:</strong> <?= htmlspecialchars($demande['type_besoin']) ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Demandeur:</strong> 
                                <?= htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']) ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Email:</strong> <?= htmlspecialchars($demande['email']) ?>
                            </div>
                            <div class="col-12 mb-3">
                                <strong>Titre:</strong> <?= htmlspecialchars($demande['titre']) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Certificat de signature -->
                <div class="card verification-card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-award"></i> Certificat de Signature</h5>
                    </div>
                    <div class="card-body">
                        <div class="certificat-badge">
                            <strong><i class="bi bi-patch-check"></i> Numéro de Certificat:</strong><br>
                            <code><?= htmlspecialchars($demande['certificat_numero']) ?></code>
                        </div>
                        
                        <div class="certificat-badge">
                            <strong><i class="bi bi-calendar-check"></i> Date de Signature:</strong><br>
                            <?= date('d/m/Y à H:i:s', strtotime($demande['signature_date'])) ?>
                        </div>
                        
                        <div class="mt-3">
                            <strong><i class="bi bi-fingerprint"></i> Empreinte Numérique (SHA-256):</strong>
                            <div class="hash-display mt-2">
                                <?= htmlspecialchars($demande['signature_hash']) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Historique des signatures -->
                <?php if(count($historique) > 0): ?>
                <div class="card verification-card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history"></i> Historique des Signatures
                            <span class="badge bg-dark"><?= count($historique) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <?php foreach($historique as $sig): ?>
                            <div class="timeline-item">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1">
                                                    <span class="badge bg-primary">
                                                        <?= ucfirst($sig['type_action']) ?>
                                                    </span>
                                                </h6>
                                                <p class="mb-0 text-muted small">
                                                    <i class="bi bi-person"></i> 
                                                    <?= htmlspecialchars($sig['prenom'] . ' ' . $sig['nom']) ?>
                                                    (<?= htmlspecialchars($sig['role']) ?>)
                                                </p>
                                            </div>
                                            <small class="text-muted">
                                                <?= date('d/m/Y H:i', strtotime($sig['date_signature'])) ?>
                                            </small>
                                        </div>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="bi bi-shield-lock"></i> 
                                                Certificat: <code><?= htmlspecialchars($sig['certificat_numero']) ?></code>
                                            </small>
                                        </div>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="bi bi-geo-alt"></i> 
                                                IP: <?= htmlspecialchars($sig['ip_address']) ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>