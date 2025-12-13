<?php
// demandes/modifier.php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'demandeur') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
require_once '../models/Demande.php';

$database = new Database();
$db = $database->getConnection();

if(!isset($_GET['id'])) {
    header("Location: ../dashboard.php");
    exit();
}

$demande = new Demande($db);
$demande->id = $_GET['id'];
$demande_data = $demande->readOne();

// Vérifier que la demande appartient à l'utilisateur et qu'elle est modifiable
if(!$demande_data || $demande_data['demandeur_id'] != $_SESSION['user_id'] || $demande_data['statut'] != 'en_attente') {
    header("Location: ../dashboard.php");
    exit();
}

$success = '';
$error = '';

// Récupérer les types de besoins
$query = "SELECT * FROM types_besoins WHERE actif = 1 ORDER BY libelle";
$stmt = $db->prepare($query);
$stmt->execute();
$types_besoins = $stmt->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $demande->type_besoin_id = $_POST['type_besoin_id'];
    $demande->titre = htmlspecialchars($_POST['titre']);
    $demande->description = htmlspecialchars($_POST['description']);
    $demande->urgence = $_POST['urgence'];
    
    if($demande->update()) {
        $success = "Demande modifiée avec succès !";
        header("refresh:2;url=details.php?id=" . $_GET['id']);
    } else {
        $error = "Erreur lors de la modification de la demande";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier la demande - Gestion des Besoins</title>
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
                    <h2><i class="bi bi-pencil"></i> Modifier la demande #<?php echo $demande_data['id']; ?></h2>
                    <a href="details.php?id=<?php echo $demande_data['id']; ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>

                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="type_besoin_id" class="form-label">Type de besoin *</label>
                                            <select class="form-select" id="type_besoin_id" name="type_besoin_id" required>
                                                <option value="">Sélectionnez un type</option>
                                                <?php foreach($types_besoins as $type): ?>
                                                    <option value="<?php echo $type['id']; ?>" 
                                                        <?php echo ($type['id'] == $demande_data['type_besoin_id']) ? 'selected' : ''; ?>>
                                                        <?php echo $type['libelle']; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label for="urgence" class="form-label">Urgence *</label>
                                            <select class="form-select" id="urgence" name="urgence" required>
                                                <option value="faible" <?php echo ($demande_data['urgence'] == 'faible') ? 'selected' : ''; ?>>Faible</option>
                                                <option value="moyenne" <?php echo ($demande_data['urgence'] == 'moyenne') ? 'selected' : ''; ?>>Moyenne</option>
                                                <option value="urgente" <?php echo ($demande_data['urgence'] == 'urgente') ? 'selected' : ''; ?>>Urgente</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="titre" class="form-label">Titre de la demande *</label>
                                        <input type="text" class="form-control" id="titre" name="titre" 
                                               value="<?php echo htmlspecialchars($demande_data['titre']); ?>" required>
                                    </div>

                                    <div class="mb-4">
                                        <label for="description" class="form-label">Description détaillée *</label>
                                        <textarea class="form-control" id="description" name="description" rows="5" required><?php echo htmlspecialchars($demande_data['description']); ?></textarea>
                                    </div>

                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="details.php?id=<?php echo $demande_data['id']; ?>" class="btn btn-secondary">
                                            <i class="bi bi-x-circle"></i> Annuler
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-check-circle"></i> Enregistrer les modifications
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h5><i class="bi bi-info-circle"></i> Information</h5>
                                <p class="mb-0">Vous ne pouvez modifier que les demandes qui sont encore en attente de validation.</p>
                            </div>
                        </div>

                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="mb-0">Informations de la demande</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-2">
                                    <strong>Créée le:</strong><br>
                                    <?php echo date('d/m/Y à H:i', strtotime($demande_data['date_creation'])); ?>
                                </p>
                                <p class="mb-0">
                                    <strong>Statut:</strong><br>
                                    <span class="badge bg-warning">En attente</span>
                                </p>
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