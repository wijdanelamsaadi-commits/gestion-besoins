<?php
// Chemin: diagnostic.php (À LA RACINE - pour déboguer)

session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/Database.php';
require_once 'models/Demande.php';

$database = new Database();
$db = $database->getConnection();

// Récupérer les informations de l'utilisateur connecté
$query_user = "SELECT * FROM users WHERE id = :user_id";
$stmt_user = $db->prepare($query_user);
$stmt_user->bindParam(':user_id', $_SESSION['user_id']);
$stmt_user->execute();
$current_user = $stmt_user->fetch();

// 1. Vérifier les employés de ce validateur
$query_employes = "SELECT id, nom, prenom, email, service, role, chef_id FROM users WHERE chef_id = :validateur_id";
$stmt_employes = $db->prepare($query_employes);
$stmt_employes->bindParam(':validateur_id', $_SESSION['user_id']);
$stmt_employes->execute();
$employes = $stmt_employes->fetchAll();

// 2. Vérifier toutes les demandes en attente
$query_all_demandes = "SELECT d.*, u.nom, u.prenom, u.chef_id 
                       FROM demandes d 
                       INNER JOIN users u ON d.demandeur_id = u.id 
                       WHERE d.statut = 'en_attente'
                       ORDER BY d.id DESC";
$stmt_all = $db->prepare($query_all_demandes);
$stmt_all->execute();
$all_demandes = $stmt_all->fetchAll();

// 3. Tester la requête exacte du modèle
$demande = new Demande($db);
$stmt_model = $demande->readByValidateur($_SESSION['user_id'], 'en_attente');
$demandes_model = $stmt_model->fetchAll();

// 4. Vérifier tous les utilisateurs
$query_all_users = "SELECT id, nom, prenom, role, chef_id FROM users ORDER BY role, id";
$stmt_all_users = $db->prepare($query_all_users);
$stmt_all_users->execute();
$all_users = $stmt_all_users->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostic - Gestion des Besoins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body class="bg-light">
    <?php include 'includes/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2 class="mb-4"><i class="bi bi-bug"></i> Page de Diagnostic</h2>
                
                <!-- Info utilisateur connecté -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">1. Informations de l'utilisateur connecté</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <tr>
                                <th>ID</th>
                                <td><?php echo $current_user['id']; ?></td>
                            </tr>
                            <tr>
                                <th>Nom complet</th>
                                <td><?php echo $current_user['prenom'] . ' ' . $current_user['nom']; ?></td>
                            </tr>
                            <tr>
                                <th>Rôle</th>
                                <td><span class="badge bg-info"><?php echo $current_user['role']; ?></span></td>
                            </tr>
                            <tr>
                                <th>Service</th>
                                <td><?php echo $current_user['service']; ?></td>
                            </tr>
                            <tr>
                                <th>Chef ID</th>
                                <td><?php echo $current_user['chef_id'] ?? 'NULL'; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Tous les utilisateurs -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">2. Tous les utilisateurs dans la base</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($all_users) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-sm">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Rôle</th>
                                        <th>Chef ID</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($all_users as $user): ?>
                                    <tr class="<?php echo $user['id'] == $_SESSION['user_id'] ? 'table-primary' : ''; ?>">
                                        <td><strong><?php echo $user['id']; ?></strong></td>
                                        <td><?php echo $user['nom']; ?></td>
                                        <td><?php echo $user['prenom']; ?></td>
                                        <td><span class="badge bg-secondary"><?php echo $user['role']; ?></span></td>
                                        <td>
                                            <?php 
                                            if($user['chef_id']) {
                                                echo '<span class="badge bg-warning text-dark">' . $user['chef_id'] . '</span>';
                                                if($user['chef_id'] == $_SESSION['user_id']) {
                                                    echo ' <i class="bi bi-arrow-left text-success"></i> <strong>Vous êtes son chef!</strong>';
                                                }
                                            } else {
                                                echo '<span class="text-muted">NULL</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning">Aucun utilisateur trouvé</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Employés sous supervision -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">3. Employés sous votre supervision (chef_id = <?php echo $_SESSION['user_id']; ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($employes) > 0): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> Vous supervisez <strong><?php echo count($employes); ?></strong> employé(s).
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Email</th>
                                        <th>Service</th>
                                        <th>Rôle</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($employes as $emp): ?>
                                    <tr>
                                        <td><?php echo $emp['id']; ?></td>
                                        <td><?php echo $emp['nom']; ?></td>
                                        <td><?php echo $emp['prenom']; ?></td>
                                        <td><?php echo $emp['email']; ?></td>
                                        <td><?php echo $emp['service']; ?></td>
                                        <td><span class="badge bg-primary"><?php echo $emp['role']; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle"></i> 
                            <strong>PROBLÈME IDENTIFIÉ :</strong> Aucun employé n'a son <code>chef_id</code> configuré avec votre ID (<?php echo $_SESSION['user_id']; ?>).
                            <hr>
                            <strong>Solution SQL :</strong><br>
                            <code>UPDATE users SET chef_id = <?php echo $_SESSION['user_id']; ?> WHERE id = [ID_DE_L_EMPLOYE];</code>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Toutes les demandes en attente -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">4. Toutes les demandes en attente (dans toute la base)</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($all_demandes) > 0): ?>
                        <div class="alert alert-info">
                            Il y a <strong><?php echo count($all_demandes); ?></strong> demande(s) en attente dans la base.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID Demande</th>
                                        <th>Titre</th>
                                        <th>Demandeur</th>
                                        <th>Chef ID du demandeur</th>
                                        <th>Vous pouvez la voir?</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($all_demandes as $dem): ?>
                                    <tr>
                                        <td><strong>#<?php echo $dem['id']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($dem['titre']); ?></td>
                                        <td><?php echo $dem['prenom'] . ' ' . $dem['nom']; ?></td>
                                        <td>
                                            <?php 
                                            if($dem['chef_id']) {
                                                echo '<span class="badge bg-info">' . $dem['chef_id'] . '</span>';
                                            } else {
                                                echo '<span class="badge bg-secondary">NULL</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if($dem['chef_id'] == $_SESSION['user_id']): ?>
                                                <span class="badge bg-success">✓ OUI</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">✗ NON</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-info-circle"></i> Aucune demande en attente dans la base de données.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Résultat de la requête du modèle -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">5. Résultat de la méthode readByValidateur() du modèle</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($demandes_model) > 0): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> Le modèle retourne <strong><?php echo count($demandes_model); ?></strong> demande(s).
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Titre</th>
                                        <th>Demandeur</th>
                                        <th>Service</th>
                                        <th>Type</th>
                                        <th>Urgence</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($demandes_model as $dm): ?>
                                    <tr>
                                        <td><strong>#<?php echo $dm['id']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($dm['titre']); ?></td>
                                        <td><?php echo $dm['demandeur_prenom'] . ' ' . $dm['demandeur_nom']; ?></td>
                                        <td><?php echo $dm['service']; ?></td>
                                        <td><span class="badge bg-secondary"><?php echo $dm['type_besoin']; ?></span></td>
                                        <td><span class="badge bg-warning"><?php echo $dm['urgence']; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-x-circle"></i> 
                            <strong>Le modèle ne retourne AUCUNE demande.</strong>
                            <hr>
                            <p><strong>Raison probable :</strong></p>
                            <ul>
                                <li>Aucun employé n'a <code>chef_id = <?php echo $_SESSION['user_id']; ?></code></li>
                                <li>OU les employés supervisés n'ont pas créé de demandes</li>
                                <li>OU les demandes ne sont pas au statut 'en_attente'</li>
                            </ul>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Diagnostic final -->
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-lightbulb"></i> Diagnostic final et solutions</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($employes) == 0): ?>
                        <div class="alert alert-danger">
                            <h5><i class="bi bi-1-circle"></i> Problème principal : Aucun employé sous votre supervision</h5>
                            <p><strong>Solution :</strong> Exécutez cette requête SQL dans phpMyAdmin :</p>
                            <div class="bg-dark text-white p-3 rounded">
                                <code style="color: #fff;">
                                -- Remplacez [ID_EMPLOYE] par l'ID d'un utilisateur demandeur<br>
                                UPDATE users SET chef_id = <?php echo $_SESSION['user_id']; ?> WHERE id = [ID_EMPLOYE];
                                </code>
                            </div>
                        </div>
                        <?php elseif(count($all_demandes) == 0): ?>
                        <div class="alert alert-warning">
                            <h5><i class="bi bi-2-circle"></i> Vous avez des employés, mais aucune demande n'existe</h5>
                            <p><strong>Solution :</strong> Connectez-vous avec un compte demandeur et créez une demande de test.</p>
                        </div>
                        <?php elseif(count($demandes_model) == 0): ?>
                        <div class="alert alert-info">
                            <h5><i class="bi bi-3-circle"></i> Des demandes existent mais ne correspondent pas à vos employés</h5>
                            <p>Les demandes en attente sont créées par des utilisateurs qui n'ont PAS <code>chef_id = <?php echo $_SESSION['user_id']; ?></code></p>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-success">
                            <h5><i class="bi bi-check-circle"></i> Tout fonctionne correctement !</h5>
                            <p>Vous devriez voir <?php echo count($demandes_model); ?> demande(s) sur la page "À valider".</p>
                            <a href="a_valider.php" class="btn btn-primary">Aller à "À valider"</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-3 text-center">
                    <a href="dashboard.php" class="btn btn-secondary">Retour au tableau de bord</a>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>