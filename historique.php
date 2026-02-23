<?php
session_start();
require_once 'config/database.php';

// Vérifier si l'utilisateur est connecté en tant que secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'secretaire') {
    header('Location: login.php');
    exit;
}

// Récupérer les données pour le graphique (6 derniers mois)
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

// Récupérer tous les mouvements avec pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Récupérer le nombre total de mouvements
$stmt = $conn->query("SELECT COUNT(*) as total FROM mouvements");
$total_mouvements = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_mouvements / $limit);

// Récupérer les mouvements pour la page courante
$stmt = $conn->prepare("
    SELECT m.*, p.nom as produit_nom, p.reference 
    FROM mouvements m 
    JOIN produits p ON m.produit_id = p.id 
    ORDER BY m.date_mouvement DESC 
    LIMIT ?, ?
");
$stmt->bindValue(1, $offset, PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->execute();
$mouvements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique - Gestion de Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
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
        .pagination {
            margin-top: 20px;
        }
        .pagination .page-link {
            color: #4e73df;
        }
        .pagination .page-item.active .page-link {
            background-color: #4e73df;
            border-color: #4e73df;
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
                    <a class="nav-link" href="dashboard_secretaire.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Tableau de bord
                    </a>
                    <a class="nav-link active" href="historique.php">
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
                    <h2>Historique des mouvements</h2>
                    <div>
                        <span class="text-muted">Bienvenue, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    </div>
                </div>

                <!-- Graphique d'évolution -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Évolution des mouvements sur 6 mois</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="evolutionChart"></canvas>
                    </div>
                </div>

                <!-- Tableau des mouvements -->
                <div class="table-container">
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
                                <?php foreach ($mouvements as $mouvement): ?>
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

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>" aria-label="Précédent">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>" aria-label="Suivant">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Configuration du graphique d'évolution
        const ctx = document.getElementById('evolutionChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($mois_labels); ?>,
                datasets: [{
                    label: 'Entrées',
                    data: <?php echo json_encode($entrees_data); ?>,
                    borderColor: '#1cc88a',
                    backgroundColor: 'rgba(28, 200, 138, 0.2)',
                    tension: 0.1,
                    fill: true
                }, {
                    label: 'Sorties',
                    data: <?php echo json_encode($sorties_data); ?>,
                    borderColor: '#e74a3b',
                    backgroundColor: 'rgba(231, 74, 59, 0.2)',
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