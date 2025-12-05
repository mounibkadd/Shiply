<?php
session_start();
require_once 'database/config.php';
requireRole('client');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $depart = sanitizeInput($_POST['depart']);
    $destination = sanitizeInput($_POST['destination']);
    $description = sanitizeInput($_POST['description']);
    $prix_client = floatval($_POST['prix_client']);
    $poids = floatval($_POST['poids']);
    $dimensions = sanitizeInput($_POST['dimensions']);
    $instructions = sanitizeInput($_POST['instructions_speciales']);
    
    // Validation
    if (empty($depart) || empty($destination) || empty($description) || $prix_client <= 0) {
        $error = 'Veuillez remplir tous les champs obligatoires avec des valeurs valides.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO livraisons (id_client, depart, destination, description, prix_client, poids, dimensions, instructions_speciales) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$_SESSION['user_id'], $depart, $destination, $description, $prix_client, $poids, $dimensions, $instructions])) {
            $success = 'Livraison créée avec succès ! Les livreurs peuvent maintenant faire des offres.';
            // Rediriger vers le tableau de bord après 2 secondes
            header("refresh:2;url=dashboard_client.php");
        } else {
            $error = 'Erreur lors de la création de la livraison.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle livraison - Shiply</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-plus-circle me-2"></i>Nouvelle livraison
                        </h4>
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
                                    <label for="depart" class="form-label">
                                        <i class="fas fa-map-marker-alt text-danger me-2"></i>Adresse de départ *
                                    </label>
                                    <input type="text" class="form-control" id="depart" name="depart" 
                                           value="<?php echo htmlspecialchars($depart ?? ''); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="destination" class="form-label">
                                        <i class="fas fa-flag-checkered text-success me-2"></i>Adresse de destination *
                                    </label>
                                    <input type="text" class="form-control" id="destination" name="destination" 
                                           value="<?php echo htmlspecialchars($destination ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">
                                    <i class="fas fa-box me-2"></i>Description du colis *
                                </label>
                                <textarea class="form-control" id="description" name="description" rows="3" 
                                          placeholder="Décrivez le contenu de votre colis..." required><?php echo htmlspecialchars($description ?? ''); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="prix_client" class="form-label">
                                        <i class="fas fa-coins me-2"></i>Prix proposé (MAD) *
                                    </label>
                                    <input type="number" step="0.01" class="form-control" id="prix_client" name="prix_client" 
                                           value="<?php echo $prix_client ?? ''; ?>" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="poids" class="form-label">
                                        <i class="fas fa-weight me-2"></i>Poids (kg)
                                    </label>
                                    <input type="number" step="0.1" class="form-control" id="poids" name="poids" 
                                           value="<?php echo $poids ?? ''; ?>">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="dimensions" class="form-label">
                                        <i class="fas fa-ruler me-2"></i>Dimensions (L x l x H)
                                    </label>
                                    <input type="text" class="form-control" id="dimensions" name="dimensions" 
                                           placeholder="ex: 30x20x10" value="<?php echo htmlspecialchars($dimensions ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="instructions_speciales" class="form-label">
                                    <i class="fas fa-info-circle me-2"></i>Instructions spéciales
                                </label>
                                <textarea class="form-control" id="instructions_speciales" name="instructions_speciales" rows="2" 
                                          placeholder="Instructions particulières pour le livreur..."><?php echo htmlspecialchars($instructions ?? ''); ?></textarea>
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Information :</strong> Une fois votre livraison publiée, les livreurs pourront faire des offres. 
                                Vous recevrez une notification pour chaque nouvelle offre et pourrez choisir le livreur qui vous convient le mieux.
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="dashboard_client.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Retour
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>Publier la livraison
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
