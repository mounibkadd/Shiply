<?php
session_start();
require_once 'database/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Récupérer les informations de l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = sanitizeInput($_POST['nom']);
    $email = sanitizeInput($_POST['email']);
    $ville = sanitizeInput($_POST['ville']);
    $telephone = sanitizeInput($_POST['telephone']);
    $adresse = sanitizeInput($_POST['adresse']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($nom) || empty($email) || empty($ville)) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } else {
        // Vérifier si l'email est déjà utilisé par un autre utilisateur
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $error = 'Cette adresse email est déjà utilisée.';
        } else {
            // Mettre à jour les informations
            $update_data = [$nom, $email, $ville, $telephone, $adresse, $user_id];
            $sql = "UPDATE users SET nom = ?, email = ?, ville = ?, telephone = ?, adresse = ?";
            
            // Vérifier si un nouveau mot de passe est fourni
            if (!empty($new_password)) {
                if (empty($current_password)) {
                    $error = 'Veuillez saisir votre mot de passe actuel pour le changer.';
                } elseif (!password_verify($current_password, $user['mot_de_passe'])) {
                    $error = 'Mot de passe actuel incorrect.';
                } elseif ($new_password !== $confirm_password) {
                    $error = 'Les nouveaux mots de passe ne correspondent pas.';
                } elseif (strlen($new_password) < 6) {
                    $error = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $sql .= ", mot_de_passe = ?";
                    $update_data[] = $hashed_password;
                }
            }
            
            if (empty($error)) {
                $sql .= " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute($update_data)) {
                    $success = 'Profil mis à jour avec succès !';
                    // Mettre à jour la session
                    $_SESSION['nom'] = $nom;
                    $_SESSION['email'] = $email;
                    $_SESSION['ville'] = $ville;
                } else {
                    $error = 'Erreur lors de la mise à jour du profil.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - Shiply</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-user me-2"></i>Mon profil
                    </h1>
                    <a href="<?php echo getUserRole() === 'client' ? 'dashboard_client.php' : 'dashboard_livreur.php'; ?>" 
                       class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour
                    </a>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-edit me-2"></i>Informations personnelles
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nom" class="form-label">
                                        <i class="fas fa-user me-2"></i>Nom complet *
                                    </label>
                                    <input type="text" class="form-control" id="nom" name="nom" 
                                           value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope me-2"></i>Email *
                                    </label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="ville" class="form-label">
                                        <i class="fas fa-map-marker-alt me-2"></i>Ville *
                                    </label>
                                    <input type="text" class="form-control" id="ville" name="ville" 
                                           value="<?php echo htmlspecialchars($user['ville']); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="telephone" class="form-label">
                                        <i class="fas fa-phone me-2"></i>Téléphone
                                    </label>
                                    <input type="tel" class="form-control" id="telephone" name="telephone" 
                                           value="<?php echo htmlspecialchars($user['telephone'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="adresse" class="form-label">
                                    <i class="fas fa-home me-2"></i>Adresse
                                </label>
                                <textarea class="form-control" id="adresse" name="adresse" rows="3"><?php echo htmlspecialchars($user['adresse'] ?? ''); ?></textarea>
                            </div>

                            <hr class="my-4">

                            <h6 class="mb-3">
                                <i class="fas fa-lock me-2"></i>Changer le mot de passe
                            </h6>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="current_password" class="form-label">Mot de passe actuel</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="new_password" class="form-label">Nouveau mot de passe</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="confirm_password" class="form-label">Confirmer le nouveau mot de passe</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Information :</strong> Laissez les champs de mot de passe vides si vous ne souhaitez pas le changer.
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Mettre à jour le profil
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>Informations du compte
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6><i class="fas fa-user-tag me-2"></i>Rôle</h6>
                            <span class="badge bg-<?php 
                                echo match($user['role']) {
                                    'client' => 'primary',
                                    'livreur' => 'success',
                                    'admin' => 'danger',
                                    default => 'secondary'
                                };
                            ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </div>

                        <div class="mb-3">
                            <h6><i class="fas fa-circle me-2"></i>Statut</h6>
                            <span class="badge bg-<?php 
                                echo match($user['statut']) {
                                    'actif' => 'success',
                                    'inactif' => 'warning',
                                    'suspendu' => 'danger',
                                    default => 'secondary'
                                };
                            ?>">
                                <?php echo ucfirst($user['statut']); ?>
                            </span>
                        </div>

                        <div class="mb-3">
                            <h6><i class="fas fa-calendar me-2"></i>Membre depuis</h6>
                            <p class="text-muted"><?php echo date('d/m/Y', strtotime($user['date_creation'])); ?></p>
                        </div>

                        <?php if ($user['derniere_connexion']): ?>
                        <div class="mb-3">
                            <h6><i class="fas fa-clock me-2"></i>Dernière connexion</h6>
                            <p class="text-muted"><?php echo date('d/m/Y à H:i', strtotime($user['derniere_connexion'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
