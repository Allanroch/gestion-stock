<?php
session_start();
require_once 'config/database.php';

// Vérifier si l'utilisateur est connecté en tant que secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'secretaire') {
    header('Location: login.php');
    exit;
}

// Traitement du formulaire de création de compte rendu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = $_POST['titre'] ?? '';
    $contenu = $_POST['contenu'] ?? '';
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $date_creation = date('Y-m-d H:i:s');
    $secretaire_id = $_SESSION['user_id'];

    if (!empty($titre) && !empty($contenu) && !empty($date_debut) && !empty($date_fin)) {
        try {
            $stmt = $conn->prepare("INSERT INTO comptes_rendus (secretaire_id, titre, contenu, date_debut, date_fin, date_creation) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$secretaire_id, $titre, $contenu, $date_debut, $date_fin, $date_creation]);
            $success_message = "Le compte rendu a été créé avec succès.";
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la création du compte rendu.";
        }
    } else {
        $error_message = "Veuillez remplir tous les champs obligatoires.";
    }
}

// Récupérer tous les comptes rendus
$stmt = $conn->query("
    SELECT cr.*, s.nom, s.prenom 
    FROM comptes_rendus cr 
    JOIN secretaires s ON cr.secretaire_id = s.id 
    ORDER BY cr.date_creation DESC
");
$comptes_rendus = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comptes Rendus - Gestion de Stock</title>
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
        .compte-rendu-card {
            transition: transform 0.2s;
        }
        .compte-rendu-card:hover {
            transform: translateY(-5px);
        }
        .btn-primary {
            background-color: #4e73df;
            border-color: #4e73df;
        }
        .btn-primary:hover {
            background-color: #2e59d9;
            border-color: #2653d4;
        }
        .date-range {
            font-size: 0.9rem;
            color: #6c757d;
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
                    <a class="nav-link" href="historique.php">
                        <i class="fas fa-history me-2"></i> Historique
                    </a>
                    <a class="nav-link active" href="comptes_rendus.php">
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
                    <h2>Comptes Rendus</h2>
                    <div>
                        <span class="text-muted">Bienvenue, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    </div>
                </div>

                <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Formulaire de création de compte rendu -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Créer un nouveau compte rendu</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="titre" class="form-label">Titre</label>
                                    <input type="text" class="form-control" id="titre" name="titre" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="date_debut" class="form-label">Date de début</label>
                                    <input type="date" class="form-control" id="date_debut" name="date_debut" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="date_fin" class="form-label">Date de fin</label>
                                    <input type="date" class="form-control" id="date_fin" name="date_fin" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="contenu" class="form-label">Contenu</label>
                                <textarea class="form-control" id="contenu" name="contenu" rows="5" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Enregistrer
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Liste des comptes rendus -->
                <div class="row">
                    <?php foreach ($comptes_rendus as $cr): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card compte-rendu-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><?php echo htmlspecialchars($cr['titre']); ?></h5>
                                <small class="text-muted">
                                    <?php echo date('d/m/Y H:i', strtotime($cr['date_creation'])); ?>
                                </small>
                            </div>
                            <div class="card-body">
                                <div class="date-range mb-3">
                                    <i class="fas fa-calendar-alt me-2"></i>
                                    Du <?php echo date('d/m/Y', strtotime($cr['date_debut'])); ?> 
                                    au <?php echo date('d/m/Y', strtotime($cr['date_fin'])); ?>
                                </div>
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($cr['contenu'])); ?></p>
                                <div class="text-muted">
                                    <small>
                                        Rédigé par <?php echo htmlspecialchars($cr['prenom'] . ' ' . $cr['nom']); ?>
                                    </small>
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
    <script>
        // Validation des dates
        document.getElementById('date_fin').addEventListener('change', function() {
            var dateDebut = document.getElementById('date_debut').value;
            var dateFin = this.value;
            
            if (dateDebut && dateFin && dateFin < dateDebut) {
                alert('La date de fin doit être postérieure à la date de début');
                this.value = '';
            }
        });
    </script>
</body>
</html> 