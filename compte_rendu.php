<?php
session_start();
require_once 'config/database.php';

// Vérifier si l'utilisateur est connecté en tant que secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'secretaire') {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

// Récupérer les comptes rendus existants
$stmt = $conn->query("
    SELECT cr.*, s.nom as secretaire_nom, s.prenom as secretaire_prenom
    FROM comptes_rendus cr
    JOIN secretaires s ON cr.secretaire_id = s.id
    ORDER BY cr.date_creation DESC
");
$comptes_rendus = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = $_POST['titre'] ?? '';
    $contenu = $_POST['contenu'] ?? '';
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';

    if (empty($titre) || empty($contenu) || empty($date_debut) || empty($date_fin)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO comptes_rendus (
                    secretaire_id, 
                    titre, 
                    contenu, 
                    date_debut, 
                    date_fin, 
                    date_creation
                ) VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $_SESSION['user_id'],
                $titre,
                $contenu,
                $date_debut,
                $date_fin
            ]);
            
            $success = 'Compte rendu créé avec succès';
            
            // Rafraîchir la liste des comptes rendus
            header('Location: compte_rendu.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Erreur lors de la création du compte rendu';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compte Rendu - Gestion de Stock</title>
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
            border: none;
            border-radius: 15px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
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
                    <small>Secrétaire</small>
                </div>
                <nav>
                    <a href="dashboard_secretaire.php">
                        <i class="fas fa-home me-2"></i> Tableau de Bord
                    </a>
                    <a href="statistiques.php">
                        <i class="fas fa-chart-bar me-2"></i> Statistiques
                    </a>
                    <a href="historique.php">
                        <i class="fas fa-history me-2"></i> Historique
                    </a>
                    <a href="compte_rendu.php" class="active">
                        <i class="fas fa-file-alt me-2"></i> Compte Rendu
                    </a>
                    <a href="deconnexion.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
                    </a>
                </nav>
            </div>

            <!-- Contenu principal -->
            <div class="col-md-9 col-lg-10 content">
                <div class="row">
                    <!-- Formulaire de création -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-body">
                                <h5 class="card-title">Nouveau Compte Rendu</h5>

                                <?php if ($error): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>

                                <?php if ($success): ?>
                                    <div class="alert alert-success"><?php echo $success; ?></div>
                                <?php endif; ?>

                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="titre" class="form-label">Titre</label>
                                        <input type="text" class="form-control" id="titre" name="titre" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="date_debut" class="form-label">Date de début</label>
                                        <input type="date" class="form-control" id="date_debut" name="date_debut" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="date_fin" class="form-label">Date de fin</label>
                                        <input type="date" class="form-control" id="date_fin" name="date_fin" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="contenu" class="form-label">Contenu</label>
                                        <textarea class="form-control" id="contenu" name="contenu" rows="6" required></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-primary w-100">Créer le compte rendu</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Liste des comptes rendus -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Comptes Rendus</h5>
                                
                                <?php if (empty($comptes_rendus)): ?>
                                    <p class="text-muted">Aucun compte rendu disponible</p>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($comptes_rendus as $cr): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($cr['titre']); ?></h6>
                                                    <small class="text-muted">
                                                        Par <?php echo htmlspecialchars($cr['secretaire_prenom'] . ' ' . $cr['secretaire_nom']); ?> |
                                                        Du <?php echo date('d/m/Y', strtotime($cr['date_debut'])); ?> 
                                                        au <?php echo date('d/m/Y', strtotime($cr['date_fin'])); ?>
                                                    </small>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y H:i', strtotime($cr['date_creation'])); ?>
                                                </small>
                                            </div>
                                            <p class="mb-1 mt-2"><?php echo nl2br(htmlspecialchars($cr['contenu'])); ?></p>
                                        </div>
                                        <?php endforeach; ?>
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
</body>
</html> 