<?php
session_start();
require_once 'config/database.php';

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Vérification de l'ID du produit
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = $_GET['id'];

// Récupération des informations du produit
$stmt = $conn->prepare("SELECT * FROM produits WHERE id = :id");
$stmt->execute(['id' => $id]);
$produit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produit) {
    header('Location: index.php');
    exit;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $conn->prepare("UPDATE produits SET 
            reference = :reference,
            nom = :nom,
            description = :description,
            prix_achat = :prix_achat
            WHERE id = :id");
        
        $stmt->execute([
            'reference' => $_POST['reference'],
            'nom' => $_POST['nom'],
            'description' => $_POST['description'],
            'prix_achat' => $_POST['prix_achat'],
            'id' => $id
        ]);

        $_SESSION['success'] = "Le produit a été modifié avec succès.";
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        $error = "Erreur lors de la modification : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Produit - Gestion de Stock</title>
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
                    <a href="mouvements.php">
                        <i class="fas fa-exchange-alt me-2"></i> Mouvements
                    </a>
                    <a href="statistiques.php">
                        <i class="fas fa-chart-bar me-2"></i> Statistiques
                    </a>
                    <a href="deconnexion.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
                    </a>
                </nav>
            </div>

            <!-- Contenu principal -->
            <div class="col-md-9 col-lg-10 content">
                <div class="card">
                    <div class="card-header">
                        <h2>Modifier le Produit</h2>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                        <div class="alert alert-danger">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="reference" class="form-label">Référence</label>
                                <input type="text" class="form-control" id="reference" name="reference" required
                                       value="<?php echo htmlspecialchars($produit['reference']); ?>">
                            </div>

                            <div class="mb-3">
                                <label for="nom" class="form-label">Nom du produit</label>
                                <input type="text" class="form-control" id="nom" name="nom" required
                                       value="<?php echo htmlspecialchars($produit['nom']); ?>">
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($produit['description']); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="prix_achat" class="form-label">Prix d'achat (FCFA)</label>
                                <input type="number" class="form-control" id="prix_achat" name="prix_achat" required step="1" min="0"
                                       value="<?php echo $produit['prix_achat']; ?>">
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-secondary">Retour</a>
                                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 