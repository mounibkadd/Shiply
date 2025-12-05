<?php
session_start();
require_once 'database/config.php';
requireRole('livreur');

$user_id = $_SESSION['user_id'];

// Récupérer les livraisons disponibles (en attente et sans offre de ce livreur)
$stmt = $pdo->prepare("
    SELECT l.*, u.nom as client_nom, u.ville as client_ville
    FROM livraisons l
    JOIN users u ON l.id_client = u.id
    WHERE l.statut = 'en_attente' 
    AND l.id NOT IN (SELECT id_livraison FROM offres WHERE id_livreur = ?)
    ORDER BY l.date_creation DESC
");
$stmt->execute([$user_id]);
$livraisons_disponibles = $stmt->fetchAll();

// Récupérer les offres du livreur
$stmt = $pdo->prepare("
    SELECT o.*, l.depart, l.destination, l.description, l.prix_client, u.nom as client_nom
    FROM offres o
    JOIN livraisons l ON o.id_livraison = l.id
    JOIN users u ON l.id_client = u.id
    WHERE o.id_livreur = ?
    ORDER BY o.date_creation DESC
");
$stmt->execute([$user_id]);
$mes_offres = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offres - Shiply</title>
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
                        <i class="fas fa-handshake me-2"></i>Offres
                    </h1>
                    <a href="dashboard_livreur.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                    </a>
                </div>
            </div>
        </div>

        <!-- Mes offres -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>Mes offres
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($mes_offres)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-handshake fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Vous n'avez encore fait aucune offre</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Livraison</th>
                                            <th>Client</th>
                                            <th>Destination</th>
                                            <th>Prix proposé</th>
                                            <th>Statut</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($mes_offres as $offre): ?>
                                            <tr>
                                                <td>#<?php echo $offre['id_livraison']; ?></td>
                                                <td><?php echo htmlspecialchars($offre['client_nom']); ?></td>
                                                <td><?php echo htmlspecialchars($offre['destination']); ?></td>
                                                <td><?php echo number_format($offre['prix_propose'], 2); ?> MAD</td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo match($offre['statut']) {
                                                            'en_attente' => 'warning',
                                                            'acceptee' => 'success',
                                                            'refusee' => 'danger',
                                                            default => 'secondary'
                                                        };
                                                    ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $offre['statut'])); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($offre['date_creation'])); ?></td>
                                                <td>
                                                    <a href="details_livraison.php?id=<?php echo $offre['id_livraison']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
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

        <!-- Livraisons disponibles -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-plus-circle me-2"></i>Livraisons disponibles
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($livraisons_disponibles)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Aucune livraison disponible pour le moment</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($livraisons_disponibles as $livraison): ?>
                                    <div class="col-lg-6 mb-4">
                                        <div class="livraison-card">
                                            <div class="livraison-header">
                                                <h6 class="mb-1">Livraison #<?php echo $livraison['id']; ?></h6>
                                                <span class="badge bg-warning">En attente</span>
                                            </div>
                                            <div class="livraison-details">
                                                <div class="row mb-2">
                                                    <div class="col-6">
                                                        <p class="mb-1">
                                                            <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                                            <strong>Départ:</strong>
                                                        </p>
                                                        <p class="text-muted small"><?php echo htmlspecialchars($livraison['depart']); ?></p>
                                                    </div>
                                                    <div class="col-6">
                                                        <p class="mb-1">
                                                            <i class="fas fa-flag-checkered text-success me-2"></i>
                                                            <strong>Destination:</strong>
                                                        </p>
                                                        <p class="text-muted small"><?php echo htmlspecialchars($livraison['destination']); ?></p>
                                                    </div>
                                                </div>
                                                
                                                <p class="mb-2">
                                                    <i class="fas fa-box me-2"></i>
                                                    <strong>Description:</strong> <?php echo htmlspecialchars($livraison['description']); ?>
                                                </p>
                                                
                                                <div class="row mb-2">
                                                    <div class="col-6">
                                        <p class="mb-1">
                                            <i class="fas fa-coins me-2"></i>
                                            <strong>Prix proposé:</strong> <?php echo number_format($livraison['prix_client'], 2); ?> MAD
                                        </p>
                                                    </div>
                                                    <div class="col-6">
                                                        <p class="mb-1">
                                                            <i class="fas fa-user me-2"></i>
                                                            <strong>Client:</strong> <?php echo htmlspecialchars($livraison['client_nom']); ?>
                                                        </p>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($livraison['poids']): ?>
                                                    <p class="mb-2">
                                                        <i class="fas fa-weight me-2"></i>
                                                        <strong>Poids:</strong> <?php echo $livraison['poids']; ?> kg
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <?php if ($livraison['dimensions']): ?>
                                                    <p class="mb-2">
                                                        <i class="fas fa-ruler me-2"></i>
                                                        <strong>Dimensions:</strong> <?php echo htmlspecialchars($livraison['dimensions']); ?>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <?php if ($livraison['instructions_speciales']): ?>
                                                    <p class="mb-2">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        <strong>Instructions:</strong> <?php echo htmlspecialchars($livraison['instructions_speciales']); ?>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <p class="mb-3 text-muted small">
                                                    <i class="fas fa-clock me-2"></i>
                                                    Publiée le <?php echo date('d/m/Y à H:i', strtotime($livraison['date_creation'])); ?>
                                                </p>
                                                
                                                <div class="livraison-actions">
                                                    <button class="btn btn-primary btn-sm" onclick="makeOffer(<?php echo $livraison['id']; ?>, <?php echo $livraison['prix_client']; ?>)">
                                                        <i class="fas fa-handshake me-1"></i>Faire une offre
                                                    </button>
                                                    <a href="details_livraison.php?id=<?php echo $livraison['id']; ?>" 
                                                       class="btn btn-outline-secondary btn-sm">
                                                        <i class="fas fa-eye me-1"></i>Détails
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour faire une offre -->
    <div class="modal fade" id="offerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Faire une offre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="offerForm">
                    <div class="modal-body">
                        <input type="hidden" id="livraison_id" name="livraison_id">
                        <div class="mb-3">
                            <label for="prix_propose" class="form-label">Prix proposé (MAD)</label>
                            <input type="number" step="0.01" class="form-control" id="prix_propose" name="prix_propose" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Message (optionnel)</label>
                            <textarea class="form-control" id="message" name="message" rows="3" 
                                      placeholder="Ajoutez un message pour le client..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Envoyer l'offre</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        function makeOffer(livraisonId, prixClient) {
            document.getElementById('livraison_id').value = livraisonId;
            document.getElementById('prix_propose').value = prixClient;
            new bootstrap.Modal(document.getElementById('offerModal')).show();
        }

        document.getElementById('offerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/make_offer.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('offerModal')).hide();
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        });
    </script>
</body>
</html>
