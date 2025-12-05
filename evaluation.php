<?php
session_start();
require_once 'database/config.php';
requireRole('client');

$livraison_id = $_GET['livraison_id'] ?? null;

if (!$livraison_id) {
    redirect('dashboard_client.php');
}

// Récupérer les détails de la livraison
$stmt = $pdo->prepare("
    SELECT l.*, d.nom as livreur_nom, d.id as livreur_id
    FROM livraisons l 
    JOIN users d ON l.id_livreur = d.id 
    WHERE l.id = ? AND l.id_client = ? AND l.statut = 'livree'
");
$stmt->execute([$livraison_id, $_SESSION['user_id']]);
$livraison = $stmt->fetch();

if (!$livraison) {
    redirect('dashboard_client.php');
}

// Vérifier si une évaluation existe déjà
$stmt = $pdo->prepare("
    SELECT * FROM evaluations 
    WHERE id_client = ? AND id_livreur = ? AND id_livraison = ?
");
$stmt->execute([$_SESSION['user_id'], $livraison['livreur_id'], $livraison_id]);
$existing_evaluation = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note = intval($_POST['note']);
    $commentaire = sanitizeInput($_POST['commentaire']);
    
    if ($note < 1 || $note > 5) {
        $error = 'La note doit être entre 1 et 5.';
    } else {
        if ($existing_evaluation) {
            // Mettre à jour l'évaluation existante
            $stmt = $pdo->prepare("
                UPDATE evaluations 
                SET note = ?, commentaire = ?, date_creation = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$note, $commentaire, $existing_evaluation['id']]);
            $success = 'Évaluation mise à jour avec succès !';
        } else {
            // Créer une nouvelle évaluation
            $stmt = $pdo->prepare("
                INSERT INTO evaluations (id_client, id_livreur, id_livraison, note, commentaire) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $livraison['livreur_id'], $livraison_id, $note, $commentaire]);
            $success = 'Évaluation envoyée avec succès !';
        }
        
        // Rediriger après 2 secondes
        header("refresh:2;url=dashboard_client.php");
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Évaluer la livraison - Shiply</title>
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
                            <i class="fas fa-star me-2"></i>Évaluer la livraison #<?php echo $livraison['id']; ?>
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

                        <!-- Informations sur la livraison -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6><i class="fas fa-truck me-2"></i>Livreur</h6>
                                <p class="text-muted"><?php echo htmlspecialchars($livraison['livreur_nom']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-flag-checkered me-2"></i>Destination</h6>
                                <p class="text-muted"><?php echo htmlspecialchars($livraison['destination']); ?></p>
                            </div>
                        </div>

                        <form method="POST">
                            <div class="mb-4">
                                <label class="form-label">
                                    <i class="fas fa-star me-2"></i>Note (obligatoire)
                                </label>
                                <div class="rating-container">
                                    <div class="rating-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <input type="radio" id="star<?php echo $i; ?>" name="note" value="<?php echo $i; ?>" 
                                                   <?php echo ($existing_evaluation && $existing_evaluation['note'] == $i) ? 'checked' : ''; ?>>
                                            <label for="star<?php echo $i; ?>" class="star">
                                                <i class="fas fa-star"></i>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                    <div class="rating-labels">
                                        <span class="rating-label">Très mauvais</span>
                                        <span class="rating-label">Excellent</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="commentaire" class="form-label">
                                    <i class="fas fa-comment me-2"></i>Commentaire (optionnel)
                                </label>
                                <textarea class="form-control" id="commentaire" name="commentaire" rows="4" 
                                          placeholder="Partagez votre expérience avec ce livreur..."><?php echo htmlspecialchars($existing_evaluation['commentaire'] ?? ''); ?></textarea>
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Information :</strong> Votre évaluation aide les autres clients à choisir leurs livreurs et permet aux livreurs d'améliorer leurs services.
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="dashboard_client.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Retour
                                </a>
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-star me-2"></i>
                                    <?php echo $existing_evaluation ? 'Mettre à jour l\'évaluation' : 'Envoyer l\'évaluation'; ?>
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
    <script>
        // Gestion des étoiles de notation
        const stars = document.querySelectorAll('.rating-stars input[type="radio"]');
        const starLabels = document.querySelectorAll('.rating-stars label');
        
        stars.forEach((star, index) => {
            star.addEventListener('change', function() {
                // Mettre à jour l'affichage des étoiles
                starLabels.forEach((label, labelIndex) => {
                    if (labelIndex < index + 1) {
                        label.classList.add('active');
                    } else {
                        label.classList.remove('active');
                    }
                });
            });
        });
        
        // Initialiser l'affichage si une note est déjà sélectionnée
        const checkedStar = document.querySelector('.rating-stars input[type="radio"]:checked');
        if (checkedStar) {
            checkedStar.dispatchEvent(new Event('change'));
        }
    </script>
</body>
</html>
