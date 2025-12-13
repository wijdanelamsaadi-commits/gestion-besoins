<?php
// Chemin: demandes/generer_certificat_pdf.php
// Génération PDF du certificat avec TCPDF

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Si TCPDF installé via Composer

// OU inclure TCPDF manuellement si téléchargé
// require_once __DIR__ . '/../libs/tcpdf/tcpdf.php';

use TCPDF;

$database = Database::getInstance();
$pdo = $database->getConnection();

if (!isset($_GET['id'])) {
    die("ID manquant.");
}

$id = intval($_GET['id']);

// Récupérer les données de la demande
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

// Préparer les données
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

// Générer le QR Code
$qr_text = "CERT:" . $data['certificat_numero'] . "|ID:" . $data['id'] . "|HASH:" . substr($data['signature_hash'], 0, 16);
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=10&data=" . urlencode($qr_text);

// Télécharger le QR code
$qr_image_data = @file_get_contents($qr_url);
if ($qr_image_data === false) {
    $qr_image_data = null;
}

// ==========================================
// CRÉATION DU PDF AVEC TCPDF
// ==========================================

class MYPDF extends TCPDF {
    public function Header() {
        // Header personnalisé
        $this->SetFillColor(102, 126, 234);
        $this->Rect(0, 0, 210, 40, 'F');
        
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('helvetica', 'B', 24);
        $this->SetY(12);
        $this->Cell(0, 10, '🛡️ CERTIFICAT DE VALIDATION', 0, 1, 'C');
        
        $this->SetFont('helvetica', '', 12);
        $this->Cell(0, 8, 'Document officiel avec signature électronique', 0, 1, 'C');
    }
    
    public function Footer() {
        $this->SetY(-20);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 5, 'Document généré le ' . date('d/m/Y à H:i:s'), 0, 1, 'C');
        $this->Cell(0, 5, 'Système de Gestion des Besoins - Confidentiel', 0, 1, 'C');
        $this->Cell(0, 5, 'Ce certificat est légalement valable et protégé par cryptographie', 0, 1, 'C');
    }
}

$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Métadonnées du document
$pdf->SetCreator('Système Gestion Besoins');
$pdf->SetAuthor('Système de Validation');
$pdf->SetTitle('Certificat Signature - Demande #' . $id);
$pdf->SetSubject('Certificat de signature électronique');
$pdf->SetKeywords('certificat, signature, validation, demande');

// Marges
$pdf->SetMargins(15, 50, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(TRUE, 25);

// Ajouter une page
$pdf->AddPage();

// Badge de statut
$pdf->SetFillColor(hexdec(substr($statut['color'], 1, 2)), 
                    hexdec(substr($statut['color'], 3, 2)), 
                    hexdec(substr($statut['color'], 5, 2)));
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->SetXY(75, 45);
$pdf->Cell(60, 8, $statut['label'], 0, 1, 'C', true);

$pdf->Ln(10);

// Section Informations de la demande
$pdf->SetFillColor(248, 249, 250);
$pdf->SetTextColor(102, 126, 234);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, '📋 Informations de la Demande', 0, 1, 'L', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', '', 10);
$pdf->Ln(3);

// Tableau d'informations
$info_data = [
    ['ID Demande', '#' . $data['id']],
    ['Demandeur', $data['prenom_demandeur'] . ' ' . $data['nom_demandeur']],
    ['Email', $data['email_demandeur']],
    ['Service', $data['service_demandeur']],
    ['Titre', $data['titre']],
    ['Type de besoin', $data['type_besoin']],
    ['Date de création', $date_creation],
    ['Date de signature', $date_signature]
];

foreach ($info_data as $row) {
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(50, 8, $row[0] . ' :', 0, 0, 'L');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->MultiCell(0, 8, $row[1], 0, 'L');
}

$pdf->Ln(5);

// Section Signature électronique
$pdf->SetFillColor(248, 249, 250);
$pdf->SetTextColor(102, 126, 234);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, '🔐 Signature Électronique', 0, 1, 'L', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(50, 8, 'Numéro de certificat :', 0, 0, 'L');
$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor(102, 126, 234);
$pdf->Cell(0, 8, $data['certificat_numero'], 0, 1, 'L');

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(50, 8, 'IP de signature :', 0, 0, 'L');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 8, $data['signature_ip'], 0, 1, 'L');

$pdf->Ln(3);

// Hash dans une boîte spéciale
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'Empreinte numérique SHA-256 :', 0, 1, 'L');

$pdf->SetFillColor(11, 18, 32);
$pdf->SetTextColor(0, 255, 106);
$pdf->SetFont('courier', '', 8);
$pdf->MultiCell(0, 5, $data['signature_hash'], 1, 'L', true, 1);

$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(5);

// Note de sécurité
$pdf->SetFillColor(255, 243, 205);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 8, '⚠️ Note de Sécurité', 0, 1, 'L', true);
$pdf->SetFont('helvetica', '', 9);
$pdf->SetFillColor(255, 243, 205);
$pdf->MultiCell(0, 5, "Ce certificat atteste que la demande a été validée et signée électroniquement. L'empreinte numérique SHA-256 garantit l'authenticité et l'intégrité de ce document. Toute modification rendrait la signature invalide.", 0, 'L', true);

$pdf->Ln(8);

// Section QR Code
$pdf->SetFillColor(102, 126, 234);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, '📱 QR Code de Vérification', 0, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', '', 10);
$pdf->Ln(3);

$pdf->Cell(0, 6, 'Scannez ce code avec votre smartphone pour vérifier instantanément', 0, 1, 'C');
$pdf->Cell(0, 6, "l'authenticité de ce certificat", 0, 1, 'C');

$pdf->Ln(3);

// Ajouter l'image QR Code
if ($qr_image_data) {
    $qr_temp = tempnam(sys_get_temp_dir(), 'qr_') . '.png';
    file_put_contents($qr_temp, $qr_image_data);
    
    $pdf->Image($qr_temp, 80, $pdf->GetY(), 50, 50, 'PNG', '', '', false, 300, '', false, false, 1);
    
    unlink($qr_temp);
    
    $pdf->SetY($pdf->GetY() + 52);
} else {
    $pdf->Cell(0, 50, '[QR Code non disponible]', 1, 1, 'C');
}

$pdf->SetFont('helvetica', 'B', 9);
$pdf->Cell(0, 6, 'Certificat : ' . $data['certificat_numero'], 0, 1, 'C');
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 6, 'Demande #' . $data['id'], 0, 1, 'C');

// Génération et téléchargement du PDF
$pdf->Output('Certificat_Demande_' . $id . '_' . date('Ymd') . '.pdf', 'D');
?>