<?php
session_start();
require_once 'config/database.php';

// Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Valeur totale du stock
$stmt = $conn->query("SELECT SUM(quantite * prix_achat) as valeur_totale FROM produits");
$valeur_totale = $stmt->fetch(PDO::FETCH_ASSOC)['valeur_totale'] ?? 0;

// Nombre total de produits
$stmt = $conn->query("SELECT COUNT(*) as total_produits FROM produits");
$total_produits = $stmt->fetch(PDO::FETCH_ASSOC)['total_produits'] ?? 0;

// Produits les plus vendus (sorties)
$stmt = $conn->query("
    SELECT 
        p.id,
        p.nom, 
        p.reference, 
        p.quantite as stock_actuel,
        COALESCE(SUM(CASE WHEN m.type_mouvement = 'sortie' THEN m.quantite ELSE 0 END), 0) as total_sorties,
        COALESCE(SUM(CASE WHEN m.type_mouvement = 'entree' THEN m.quantite ELSE 0 END), 0) as total_entrees
    FROM produits p
    LEFT JOIN mouvements m ON p.id = m.produit_id
    GROUP BY p.id, p.nom, p.reference, p.quantite
    ORDER BY total_sorties DESC, p.nom ASC
    LIMIT 5
");
$produits_plus_vendus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pour le débogage
error_log("Nombre de produits trouvés : " . count($produits_plus_vendus));
foreach ($produits_plus_vendus as $produit) {
    error_log("Produit : " . $produit['nom'] . " - Sorties : " . $produit['total_sorties'] . " - Entrées : " . $produit['total_entrees']);
}

// Alertes de stock bas (moins de 10 unités)
$stmt = $conn->query("
    SELECT * FROM produits 
    WHERE quantite < 10 
    ORDER BY quantite ASC
");
$stock_bas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mouvements des 6 derniers mois
$stmt = $conn->query("
    SELECT 
        DATE_FORMAT(date_mouvement, '%Y-%m') as mois,
        type_mouvement,
        SUM(quantite) as total
    FROM mouvements
    WHERE date_mouvement >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(date_mouvement, '%Y-%m'), type_mouvement
    ORDER BY mois ASC
");
$mouvements_mensuels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Préparation des données pour le graphique
$mois_labels = [];
$entrees_data = [];
$sorties_data = [];

$mois_courant = date('Y-m');
for ($i = 5; $i >= 0; $i--) {
    $mois = date('Y-m', strtotime("-$i months"));
    $mois_labels[] = date('M Y', strtotime($mois));
    
    $entrees = 0;
    $sorties = 0;
    foreach ($mouvements_mensuels as $mouvement) {
        if ($mouvement['mois'] === $mois) {
            if ($mouvement['type_mouvement'] === 'entree') {
                $entrees = $mouvement['total'];
            } else {
                $sorties = $mouvement['total'];
            }
        }
    }
    $entrees_data[] = $entrees;
    $sorties_data[] = $sorties;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Gestion de Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .stat-card {
            border-radius: 15px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .refresh-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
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
                    <a href="statistiques.php" class="active">
                        <i class="fas fa-chart-bar me-2"></i> Statistiques
                    </a>
                    <a href="deconnexion.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
                    </a>
                </nav>
            </div>

            <!-- Contenu principal -->
            <div class="col-md-9 col-lg-10 content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Tableau de Bord</h2>
                    <div>
                        <span class="text-muted me-3">Dernière mise à jour : <?php echo date('d/m/Y H:i'); ?></span>
                        <a href="statistiques.php" class="btn btn-primary">
                            <i class="fas fa-sync-alt me-2"></i>Rafraîchir
                        </a>
                    </div>
                </div>

                <!-- Cartes de statistiques -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <h5 class="card-title">Valeur Totale du Stock</h5>
                                <h3 class="mb-0"><?php echo number_format($valeur_totale, 0, ',', ' '); ?> FCFA</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title">Nombre Total de Produits</h5>
                                <h3 class="mb-0"><?php echo $total_produits; ?> produits</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <h5 class="card-title">Produits en Stock Bas</h5>
                                <h3 class="mb-0"><?php echo count($stock_bas); ?> produits</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Graphique des mouvements -->
                    <div class="col-md-8 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Mouvements des 6 derniers mois</h5>
                                <canvas id="mouvementsChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Produits les plus vendus -->
                    <div class="col-md-4 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Top 5 des Produits Vendus</h5>
                                <?php if (empty($produits_plus_vendus)): ?>
                                <p class="text-muted">Aucune vente enregistrée</p>
                                <?php else: ?>
                                <div class="list-group">
                                    <?php foreach ($produits_plus_vendus as $produit): ?>
                                    <div class="list-group-item">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($produit['nom']); ?></h6>
                                        <small class="text-muted">Réf: <?php echo htmlspecialchars($produit['reference']); ?></small>
                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <div>
                                                <span class="badge bg-success me-2">
                                                    <i class="fas fa-arrow-up"></i> <?php echo $produit['total_entrees']; ?> entrées
                                                </span>
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-arrow-down"></i> <?php echo $produit['total_sorties']; ?> sorties
                                                </span>
                                            </div>
                                            <span class="badge bg-info">
                                                Stock: <?php echo $produit['stock_actuel']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alertes de stock bas -->
                <div class="row">
                    <div class="col-12">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Alertes de Stock Bas</h5>
                                <?php if (empty($stock_bas)): ?>
                                <p class="text-success">Aucune alerte de stock bas</p>
                                <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Produit</th>
                                                <th>Référence</th>
                                                <th>Quantité</th>
                                                <th>Prix</th>
                                                <th>Valeur</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($stock_bas as $produit): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($produit['nom']); ?></td>
                                                <td><?php echo htmlspecialchars($produit['reference']); ?></td>
                                                <td>
                                                    <span class="badge bg-danger">
                                                        <?php echo $produit['quantite']; ?> unités
                                                    </span>
                                                </td>
                                                <td><?php echo number_format($produit['prix_achat'], 0, ',', ' '); ?> FCFA</td>
                                                <td><?php echo number_format($produit['quantite'] * $produit['prix_achat'], 0, ',', ' '); ?> FCFA</td>
                                                <td>
                                                    <a href="mouvements.php?produit=<?php echo $produit['id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-plus me-1"></i> Réapprovisionner
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Configuration du graphique des mouvements
        const ctx = document.getElementById('mouvementsChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($mois_labels); ?>,
                datasets: [{
                    label: 'Entrées',
                    data: <?php echo json_encode($entrees_data); ?>,
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1,
                    fill: true
                }, {
                    label: 'Sorties',
                    data: <?php echo json_encode($sorties_data); ?>,
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    tension: 0.1,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Évolution des mouvements de stock'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Quantité'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Mois'
                        }
                    }
                }
            }
        });
    </script>
</body>
</html> 