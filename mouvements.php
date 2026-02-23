<?php
session_start();
require_once 'config/database.php';

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Traitement du formulaire d'ajout de mouvement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();

        // Mise à jour de la quantité du produit
        $stmt = $conn->prepare("UPDATE produits SET quantite = quantite + :quantite WHERE id = :produit_id");
        $quantite = $_POST['type_mouvement'] === 'entree' ? $_POST['quantite'] : -$_POST['quantite'];
        $stmt->execute([
            'quantite' => $quantite,
            'produit_id' => $_POST['produit_id']
        ]);

        // Enregistrement du mouvement
        $stmt = $conn->prepare("INSERT INTO mouvements (produit_id, type_mouvement, quantite, date_mouvement, utilisateur_id, commentaire) 
                              VALUES (:produit_id, :type_mouvement, :quantite, NOW(), :user_id, :commentaire)");
        
        $stmt->execute([
            'produit_id' => $_POST['produit_id'],
            'type_mouvement' => $_POST['type_mouvement'],
            'quantite' => $_POST['quantite'],
            'user_id' => $_SESSION['user_id'],
            'commentaire' => $_POST['commentaire']
        ]);

        $conn->commit();
        header('Location: mouvements.php');
        exit;
    } catch (PDOException $e) {
        $conn->rollBack();
        $error = "Erreur lors de l'enregistrement du mouvement : " . $e->getMessage();
    }
}

// Récupération des produits pour le formulaire
$stmt = $conn->query("SELECT id, nom, reference FROM produits ORDER BY nom");
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupération des mouvements
$stmt = $conn->query("SELECT m.*, p.nom as produit_nom, p.reference, u.nom as utilisateur_nom 
                     FROM mouvements m 
                     JOIN produits p ON m.produit_id = p.id 
                     JOIN users u ON m.utilisateur_id = u.id 
                     ORDER BY m.date_mouvement DESC");
$mouvements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mouvements de Stock - Gestion de Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #4e73df;
            color: white;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            display: block;
        }
        .sidebar a:hover {
            background: rgba(255,255,255,0.1);
        }
        .content {
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 sidebar">
                <div class="p-3">
                    <h4>Gestion Stock</h4>
                </div>
                <nav>
                    <a href="index.php">
                        <i class="fas fa-home me-2"></i> Accueil
                    </a>
                    <a href="ajouter_produit.php">
                        <i class="fas fa-plus me-2"></i> Ajouter Produit
                    </a>
                    <a href="mouvements.php" class="active">
                        <i class="fas fa-exchange-alt me-2"></i> Mouvements
                    </a>
                    <a href="deconnexion.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
                    </a>
                </nav>
            </div>

            <!-- Contenu principal -->
            <div class="col-md-9 col-lg-10 content">
                <div class="row">
                    <!-- Formulaire d'ajout de mouvement -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h2>Nouveau Mouvement</h2>
                            </div>
                            <div class="card-body">
                                <?php if (isset($error)): ?>
                                <div class="alert alert-danger">
                                    <?php echo htmlspecialchars($error); ?>
                                </div>
                                <?php endif; ?>

                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="produit_id" class="form-label">Produit</label>
                                        <select class="form-select" id="produit_id" name="produit_id" required>
                                            <option value="">Sélectionner un produit</option>
                                            <?php foreach ($produits as $produit): ?>
                                            <option value="<?php echo $produit['id']; ?>">
                                                <?php echo htmlspecialchars($produit['nom'] . ' (' . $produit['reference'] . ')'); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="type_mouvement" class="form-label">Type de mouvement</label>
                                        <select class="form-select" id="type_mouvement" name="type_mouvement" required>
                                            <option value="entree">Entrée</option>
                                            <option value="sortie">Sortie</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="quantite" class="form-label">Quantité</label>
                                        <input type="number" class="form-control" id="quantite" name="quantite" required min="1">
                                    </div>

                                    <div class="mb-3">
                                        <label for="commentaire" class="form-label">Commentaire</label>
                                        <textarea class="form-control" id="commentaire" name="commentaire" rows="3"></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Liste des mouvements -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h2>Historique des Mouvements</h2>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Produit</th>
                                                <th>Type</th>
                                                <th>Quantité</th>
                                                <th>Utilisateur</th>
                                                <th>Commentaire</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($mouvements as $mouvement): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y H:i', strtotime($mouvement['date_mouvement'])); ?></td>
                                                <td><?php echo htmlspecialchars($mouvement['produit_nom'] . ' (' . $mouvement['reference'] . ')'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $mouvement['type_mouvement'] === 'entree' ? 'success' : 'danger'; ?>">
                                                        <?php echo $mouvement['type_mouvement'] === 'entree' ? 'Entrée' : 'Sortie'; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $mouvement['quantite']; ?></td>
                                                <td><?php echo htmlspecialchars($mouvement['utilisateur_nom']); ?></td>
                                                <td><?php echo htmlspecialchars($mouvement['commentaire']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 