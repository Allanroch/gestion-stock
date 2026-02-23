<?php
session_start();
require_once 'config/database.php';

$error = '';
$user_type = 'admin'; // Par défaut, on affiche le formulaire admin

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? 'admin';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        try {
            if ($user_type === 'admin') {
                $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND mot_de_passe = ?");
                $stmt->execute([$email, $password]);
            } else {
                $stmt = $conn->prepare("SELECT * FROM secretaires WHERE email = ? AND password = ?");
                $stmt->execute([$email, $password]);
            }
            
            $user = $stmt->fetch();

            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_type'] = $user_type;
                $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
                
                // Rediriger vers la bonne page selon le type d'utilisateur
                if ($user_type === 'admin') {
                    header('Location: index.php');
                } else {
                    header('Location: dashboard_secretaire.php');
                }
                exit;
            } else {
                $error = 'Email ou mot de passe incorrect';
            }
        } catch (PDOException $e) {
            $error = 'Erreur de connexion: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gestion de Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #4e73df;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .login-container {
            max-width: 500px;
            width: 100%;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .card-header {
            background: #4e73df;
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
        }
        .card-header h4 {
            margin: 0;
            font-size: 1.5rem;
        }
        .card-header p {
            margin: 5px 0 0 0;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .btn-primary {
            background: #4e73df;
            border: none;
            padding: 10px;
        }
        .btn-primary:hover {
            background: #2e59d9;
        }
        .form-control {
            padding: 10px;
        }
        .register-link {
            text-align: center;
            margin-top: 15px;
        }
        .register-link a {
            color: #4e73df;
            text-decoration: none;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
        .user-type-selector {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .user-type-btn {
            flex: 1;
            padding: 10px;
            border: 2px solid #4e73df;
            background: white;
            color: #4e73df;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .user-type-btn.active {
            background: #4e73df;
            color: white;
        }
        .form-container {
            display: none;
        }
        .form-container.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="text-center mb-4" style="position: absolute; top: 20px; left: 0; right: 0;">
        <h1 style="color: white; font-size: 2.5rem; font-weight: bold; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
            <i class="fas fa-boxes"></i> Gestion de Stock
        </h1>
    </div>
    <div class="login-container">
        <div class="card">
            <div class="card-header text-center">
                <h4 class="mb-0">Connexion</h4>
                <p>Connectez-vous à votre compte</p>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="user-type-selector">
                    <div class="user-type-btn <?php echo $user_type === 'admin' ? 'active' : ''; ?>" onclick="changeUserType('admin')">
                        <i class="fas fa-user-shield"></i> Administrateur
                    </div>
                    <div class="user-type-btn <?php echo $user_type === 'secretaire' ? 'active' : ''; ?>" onclick="changeUserType('secretaire')">
                        <i class="fas fa-user-tie"></i> Secrétaire
                    </div>
                </div>

                <form id="adminForm" method="POST" action="" class="form-container <?php echo $user_type === 'admin' ? 'active' : ''; ?>">
                    <input type="hidden" name="user_type" value="admin">
                    <div class="mb-3">
                        <label for="admin_email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="admin_email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="admin_password" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="admin_password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Se connecter</button>
                    <div class="register-link">
                        <a href="inscription.php">Créer un compte administrateur</a>
                    </div>
                </form>

                <form id="secretaireForm" method="POST" action="" class="form-container <?php echo $user_type === 'secretaire' ? 'active' : ''; ?>">
                    <input type="hidden" name="user_type" value="secretaire">
                    <div class="mb-3">
                        <label for="secretaire_email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="secretaire_email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="secretaire_password" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="secretaire_password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Se connecter</button>
                    <div class="register-link">
                        <a href="inscription_secretaire.php">Créer un compte secrétaire</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeUserType(type) {
            // Mettre à jour les boutons
            document.querySelectorAll('.user-type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.currentTarget.classList.add('active');

            // Mettre à jour les formulaires
            document.querySelectorAll('.form-container').forEach(form => {
                form.classList.remove('active');
            });
            document.getElementById(type + 'Form').classList.add('active');

            // Effacer les champs du formulaire inactif
            const inactiveForm = type === 'admin' ? 'secretaire' : 'admin';
            document.getElementById(inactiveForm + '_email').value = '';
            document.getElementById(inactiveForm + '_password').value = '';
        }
    </script>
</body>
</html> 