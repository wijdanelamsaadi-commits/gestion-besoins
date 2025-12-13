<?php
// Chemin: demandes/dupliquer.php
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'demandeur') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';

$database = Database::getInstance();
$db = $database->getConnection();
$demande = new Demande($db);

// Vérifier l'ID
if(!isset($_GET['id'])) {
    header("Location: ../dashboard.php");
    exit();
}

$demande->id = $_GET['id'];
$demande_data = $demande->readOne();

// Vérifier que la demande existe et appartient à l'utilisateur
if(!$demande_data || $demande_data['demandeur_id'] != $_SESSION['user_id']) {
    $_SESSION['error'] = "Demande non trouvée ou accès refusé.";
    header("Location: ../dashboard.php");
    exit();
}

// Traitement du formulaire
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $demande_dupliquee = new Demande($db);
    $demande_dupliquee->demandeur_id = $_SESSION['user_id'];
    $demande_dupliquee->type_besoin_id = $_POST['type_besoin_id'];
    $demande_dupliquee->titre = $_POST['titre'];
    $demande_dupliquee->description = $_POST['description'];
    $demande_dupliquee->urgence = $_POST['urgence'];
    
    if($demande_dupliquee->create()) {
        $_SESSION['success'] = "Demande dupliquée avec succès!";
        header("Location: details.php?id=" . $demande_dupliquee->id);
        exit();
    } else {
        $error = "Erreur lors de la duplication.";
    }
}

// Récupérer les types de besoins
$query_types = "SELECT * FROM types_besoins WHERE actif = 1";
$stmt_types = $db->prepare($query_types);
$stmt_types->execute();
$types_besoins = $stmt_types->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dupliquer une demande</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body class="bg-light">

<?php include '../includes/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-files"></i> Dupliquer une demande</h2>
                    <p class="text-muted">Créer une nouvelle demande basée sur #<?php echo $demande->id; ?></p>
                </div>
                <a href="../dashboard.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Retour
                </a>
            </div>

            <?php if(isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-clipboard-plus"></i> Nouvelle demande (dupliquée)</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label">Type de besoin <span class="text-danger">*</span></label>
                                    <select class="form-select" name="type_besoin_id" required>
                                        <option value="">Sélectionner...</option>
                                        <?php foreach($types_besoins as $type): ?>
                                        <option value="<?php echo $type['id']; ?>" <?php echo $type['id']==$demande_data['type_besoin_id']?'selected':''; ?>>
                                            <?php echo htmlspecialchars($type['libelle']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Titre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="titre" 
                                           value="[COPIE] <?php echo htmlspecialchars($demande_data['titre']); ?>" 
                                           required maxlength="200">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Description <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="description" rows="6" required><?php echo htmlspecialchars($demande_data['description']); ?></textarea>
                                    <div class="form-text">Vous pouvez modifier la description si nécessaire.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Niveau d'urgence <span class="text-danger">*</span></label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="urgence" value="faible" id="faible" <?php echo $demande_data['urgence']=='faible'?'checked':''; ?>>
                                            <label class="form-check-label" for="faible">
                                                <span class="badge bg-success">Faible</span>
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="urgence" value="moyenne" id="moyenne" <?php echo $demande_data['urgence']=='moyenne'?'checked':''; ?>>
                                            <label class="form-check-label" for="moyenne">
                                                <span class="badge bg-warning text-dark">Moyenne</span>
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="urgence" value="urgente" id="urgente" <?php echo $demande_data['urgence']=='urgente'?'checked':''; ?>>
                                            <label class="form-check-label" for="urgente">
                                                <span class="badge bg-danger">Urgente</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-between">
                                    <a href="../dashboard.php" class="btn btn-secondary">Annuler</a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Créer la demande
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-info">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="bi bi-info-circle"></i> Demande originale</h6>
                        </div>
                        <div class="card-body">
                            <p><strong>ID:</strong> #<?php echo $demande->id; ?></p>
                            <p><strong>Titre:</strong> <?php echo htmlspecialchars($demande_data['titre']); ?></p>
                            <p><strong>Type:</strong> <?php echo htmlspecialchars($demande_data['type_besoin']); ?></p>
                            <p><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($demande_data['date_creation'])); ?></p>
                            <a href="details.php?id=<?php echo $demande->id; ?>" class="btn btn-sm btn-outline-info">
                                <i class="bi bi-eye"></i> Voir l'original
                            </a>
                        </div>
                    </div>

                    <div class="card mt-3 border-warning">
                        <div class="card-header bg-warning">
                            <h6 class="mb-0"><i class="bi bi-lightbulb"></i> Conseil</h6>
                        </div>
                        <div class="card-body">
                            <p class="small mb-0">Pensez à modifier le titre pour différencier cette nouvelle demande de l'originale.</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>