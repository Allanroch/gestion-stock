<?php
session_start();
require_once 'config/database.php';

// Vérifier si l'utilisateur est connecté en tant que secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'secretaire') {
    header('Location: login.php');
    exit;
}

// Récupérer la valeur totale du stock
$stmt = $conn->query("SELECT SUM(quantite * prix_achat) as total FROM produits");
$total_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Récupérer le nombre total de produits
$stmt = $conn->query("SELECT COUNT(*) as total FROM produits");
$total_produits = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Récupérer le nombre de produits en stock faible
$stmt = $conn->query("SELECT COUNT(*) as total FROM produits WHERE quantite < 10");
$stock_faible = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Récupérer les 10 derniers mouvements
$stmt = $conn->query("
    SELECT m.*, p.nom as produit_nom, p.reference 
    FROM mouvements m 
    JOIN produits p ON m.produit_id = p.id 
    ORDER BY m.date_mouvement DESC 
    LIMIT 10
");
$derniers_mouvements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Secrétaire - Gestion de Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #4e73df;
            color: white;
            padding: 20px;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.8);
            padding: 10px 15px;
            margin: 5px 0;
            border-radius: 5px;
        }
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,.1);
            color: white;
        }
        .sidebar .nav-link.active {
            background: white;
            color: #4e73df;
        }
        .main-content {
            padding: 20px;
        }
        .stat-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 20px;
        }
        .stat-card .card-body {
            padding: 1.25rem;
        }
        .stat-card .stat-icon {
            font-size: 2rem;
            color: #4e73df;
        }
        .stat-card .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .stat-card .stat-label {
            color: #858796;
            font-size: 0.9rem;
        }
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            padding: 20px;
        }
        .table th {
            background: #f8f9fc;
            border-bottom: 2px solid #e3e6f0;
        }
        .badge-entree {
            background: #1cc88a;
        }
        .badge-sortie {
            background: #e74a3b;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <h4 class="mb-4">Gestion de Stock</h4>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="dashboard_secretaire.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Tableau de bord
                    </a>
                    <a class="nav-link" href="historique.php">
                        <i class="fas fa-history me-2"></i> Historique
                    </a>
                    <a class="nav-link" href="comptes_rendus.php">
                        <i class="fas fa-file-alt me-2"></i> Comptes rendus
                    </a>
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Tableau de Bord</h2>
                    <div>
                        <span class="text-muted">Bienvenue, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-xl-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="stat-value"><?php echo number_format($total_stock, 0, ',', ' '); ?> FCFA</div>
                                        <div class="stat-label">Valeur totale du stock</div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-dollar-sign"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="stat-value"><?php echo $total_produits; ?></div>
                                        <div class="stat-label">Total des produits</div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-boxes"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="stat-value"><?php echo $stock_faible; ?></div>
                                        <div class="stat-label">Produits en stock faible</div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Movements -->
                <div class="table-container mt-4">
                    <h4 class="mb-3">Derniers mouvements</h4>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Produit</th>
                                    <th>Référence</th>
                                    <th>Type</th>
                                    <th>Quantité</th>
                                    <th>Commentaire</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($derniers_mouvements as $mouvement): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($mouvement['date_mouvement'])); ?></td>
                                    <td><?php echo htmlspecialchars($mouvement['produit_nom']); ?></td>
                                    <td><?php echo htmlspecialchars($mouvement['reference']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $mouvement['type_mouvement'] === 'entree' ? 'badge-entree' : 'badge-sortie'; ?>">
                                            <?php echo $mouvement['type_mouvement'] === 'entree' ? 'Entrée' : 'Sortie'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $mouvement['quantite']; ?></td>
                                    <td><?php echo htmlspecialchars($mouvement['commentaire'] ?? ''); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 