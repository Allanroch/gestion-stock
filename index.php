<?php
session_start();
require_once 'config/database.php';

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Traitement de la suppression
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM produits WHERE id = :id");
        $stmt->execute(['id' => $_GET['delete']]);
        $_SESSION['success'] = "Le produit a été supprimé avec succès.";
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        $error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// Récupération des produits
$stmt = $conn->query("SELECT * FROM produits ORDER BY nom");
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de Stock</title>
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
        .card {
            transition: transform 0.2s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .btn-action {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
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
                    <a href="index.php" class="active">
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
                <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo htmlspecialchars($_SESSION['success']);
                    unset($_SESSION['success']);
                    ?>
                </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Liste des Produits</h2>
                    <a href="ajouter_produit.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i> Nouveau Produit
                    </a>
                </div>

                <div class="row">
                    <?php foreach ($produits as $produit): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($produit['nom']); ?></h5>
                                <p class="card-text">
                                    <strong>Référence:</strong> <?php echo htmlspecialchars($produit['reference']); ?><br>
                                    <strong>Quantité:</strong> <?php echo $produit['quantite']; ?><br>
                                    <strong>Prix:</strong> <?php echo number_format($produit['prix_achat'], 0, ',', ' '); ?> FCFA
                                </p>
                                <div class="d-flex justify-content-between">
                                    <a href="modifier_produit.php?id=<?php echo $produit['id']; ?>" class="btn btn-warning btn-action">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <a href="mouvements.php?produit=<?php echo $produit['id']; ?>" class="btn btn-info btn-action">
                                        <i class="fas fa-exchange-alt"></i> Mouvements
                                    </a>
                                    <a href="index.php?delete=<?php echo $produit['id']; ?>" class="btn btn-danger btn-action" 
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 