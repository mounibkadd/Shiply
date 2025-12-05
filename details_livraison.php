<?php
session_start();
require_once 'database/config.php';
requireLogin();

$livraison_id = $_GET['id'] ?? null;

if (!$livraison_id) {
    redirect('index.php');
}

// Récupérer les détails de la livraison
$stmt = $pdo->prepare("
    SELECT l.*, 
           c.nom as client_nom, c.email as client_email, c.telephone as client_telephone,
           d.nom as livreur_nom, d.email as livreur_email, d.telephone as livreur_telephone
    FROM livraisons l 
    LEFT JOIN users c ON l.id_client = c.id 
    LEFT JOIN users d ON l.id_livreur = d.id 
    WHERE l.id = ?
");
$stmt->execute([$livraison_id]);
$livraison = $stmt->fetch();

if (!$livraison) {
    redirect('index.php');
}

// Vérifier les permissions
$user_role = getUserRole();
$user_id = $_SESSION['user_id'];

if ($user_role !== 'admin' && $livraison['id_client'] !== $user_id && $livraison['id_livreur'] !== $user_id) {
    redirect('index.php');
}

// Récupérer les offres pour cette livraison
$stmt = $pdo->prepare("
    SELECT o.*, u.nom as livreur_nom, u.telephone as livreur_telephone
    FROM offres o
    JOIN users u ON o.id_livreur = u.id
    WHERE o.id_livraison = ?
    ORDER BY o.date_creation DESC
");
$stmt->execute([$livraison_id]);
$offres = $stmt->fetchAll();

// Actions possibles
$can_make_offer = ($user_role === 'livreur' && $livraison['statut'] === 'en_attente' && $livraison['id_client'] !== $user_id);
$can_accept_offer = ($user_role === 'client' && $livraison['statut'] === 'en_attente' && $livraison['id_client'] === $user_id);
$can_update_status = ($user_role === 'livreur' && $livraison['id_livreur'] === $user_id && $livraison['statut'] === 'en_cours');
$can_evaluate = ($user_role === 'client' && $livraison['id_client'] === $user_id && $livraison['statut'] === 'livree');

// Vérifier si le livreur a déjà fait une offre
$has_my_offer = false;
if ($user_role === 'livreur') {
    foreach ($offres as $offre) {
        if ($offre['id_livreur'] === $user_id) {
            $has_my_offer = true;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails livraison #<?php echo $livraison['id']; ?> - Shiply</title>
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
                        <i class="fas fa-shipping-fast me-2"></i>Livraison #<?php echo $livraison['id']; ?>
                    </h1>
                    <div>
                        <a href="<?php echo getUserRole() === 'client' ? 'dashboard_client.php' : 'dashboard_livreur.php'; ?>" 
                           class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Retour
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Informations principales -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>Détails de la livraison
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6><i class="fas fa-map-marker-alt text-danger me-2"></i>Adresse de départ</h6>
                                <p class="text-muted"><?php echo htmlspecialchars($livraison['depart']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-flag-checkered text-success me-2"></i>Adresse de destination</h6>
                                <p class="text-muted"><?php echo htmlspecialchars($livraison['destination']); ?></p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h6><i class="fas fa-box me-2"></i>Description du colis</h6>
                            <p class="text-muted"><?php echo htmlspecialchars($livraison['description']); ?></p>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <h6><i class="fas fa-coins me-2"></i>Prix proposé</h6>
                                <p class="text-muted"><?php echo number_format($livraison['prix_client'], 2); ?> MAD</p>
                            </div>
                            <?php if ($livraison['prix_final']): ?>
                            <div class="col-md-4">
                                <h6><i class="fas fa-handshake me-2"></i>Prix final</h6>
                                <p class="text-muted"><?php echo number_format($livraison['prix_final'], 2); ?> MAD</p>
                            </div>
                            <?php endif; ?>
                            <div class="col-md-4">
                                <h6><i class="fas fa-tag me-2"></i>Statut</h6>
                                <span class="badge bg-<?php 
                                    echo match($livraison['statut']) {
                                        'en_attente' => 'warning',
                                        'en_cours' => 'info',
                                        'livree' => 'success',
                                        'annulee' => 'danger',
                                        default => 'secondary'
                                    };
                                ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $livraison['statut'])); ?>
                                </span>
                            </div>
                        </div>

                        <?php if ($livraison['poids']): ?>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6><i class="fas fa-weight me-2"></i>Poids</h6>
                                <p class="text-muted"><?php echo $livraison['poids']; ?> kg</p>
                            </div>
                            <?php if ($livraison['dimensions']): ?>
                            <div class="col-md-6">
                                <h6><i class="fas fa-ruler me-2"></i>Dimensions</h6>
                                <p class="text-muted"><?php echo htmlspecialchars($livraison['dimensions']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php if ($livraison['instructions_speciales']): ?>
                        <div class="mb-3">
                            <h6><i class="fas fa-info-circle me-2"></i>Instructions spéciales</h6>
                            <p class="text-muted"><?php echo htmlspecialchars($livraison['instructions_speciales']); ?></p>
                        </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="fas fa-calendar me-2"></i>Date de création</h6>
                                <p class="text-muted"><?php echo date('d/m/Y à H:i', strtotime($livraison['date_creation'])); ?></p>
                            </div>
                            <?php if ($livraison['date_livraison']): ?>
                            <div class="col-md-6">
                                <h6><i class="fas fa-check-circle me-2"></i>Date de livraison</h6>
                                <p class="text-muted"><?php echo date('d/m/Y à H:i', strtotime($livraison['date_livraison'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <?php if ($can_make_offer && !$has_my_offer): ?>
                <div class="card mt-4">
                    <div class="card-body text-center">
                        <h5 class="mb-3">Faire une offre</h5>
                        <p class="text-muted mb-3">Proposez votre prix pour cette livraison</p>
                        <button class="btn btn-primary" onclick="makeOffer(<?php echo $livraison['id']; ?>, <?php echo $livraison['prix_client']; ?>)">
                            <i class="fas fa-handshake me-2"></i>Faire une offre
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($can_update_status): ?>
                <div class="card mt-4">
                    <div class="card-body text-center">
                        <h5 class="mb-3">Mettre à jour le statut</h5>
                        <p class="text-muted mb-3">Marquez cette livraison comme livrée</p>
                        <button class="btn btn-success" onclick="updateStatus(<?php echo $livraison['id']; ?>, 'livree')">
                            <i class="fas fa-check me-2"></i>Marquer comme livrée
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($can_evaluate): ?>
                <div class="card mt-4">
                    <div class="card-body text-center">
                        <h5 class="mb-3">Évaluer le livreur</h5>
                        <p class="text-muted mb-3">Donnez votre avis sur cette livraison</p>
                        <a href="evaluation.php?livraison_id=<?php echo $livraison['id']; ?>" class="btn btn-warning">
                            <i class="fas fa-star me-2"></i>Évaluer
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Informations des parties -->
            <div class="col-lg-4 mb-4">
                <!-- Client -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-user me-2"></i>Client
                        </h6>
                    </div>
                    <div class="card-body">
                        <h6><?php echo htmlspecialchars($livraison['client_nom']); ?></h6>
                        <p class="text-muted mb-1">
                            <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($livraison['client_email']); ?>
                        </p>
                        <?php if ($livraison['client_telephone']): ?>
                        <p class="text-muted">
                            <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($livraison['client_telephone']); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Livreur -->
                <?php if ($livraison['livreur_nom']): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-truck me-2"></i>Livreur
                        </h6>
                    </div>
                    <div class="card-body">
                        <h6><?php echo htmlspecialchars($livraison['livreur_nom']); ?></h6>
                        <p class="text-muted mb-1">
                            <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($livraison['livreur_email']); ?>
                        </p>
                        <?php if ($livraison['livreur_telephone']): ?>
                        <p class="text-muted">
                            <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($livraison['livreur_telephone']); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Offres -->
                <?php if (!empty($offres)): ?>
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-handshake me-2"></i>Offres (<?php echo count($offres); ?>)
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($offres as $offre): ?>
                            <div class="offre-item <?php echo $offre['statut'] === 'acceptee' ? 'accepted' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($offre['livreur_nom']); ?></h6>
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
                                </div>
                                <p class="text-primary fw-bold mb-1"><?php echo number_format($offre['prix_propose'], 2); ?> MAD</p>
                                <?php if ($offre['message']): ?>
                                <p class="text-muted small mb-2"><?php echo htmlspecialchars($offre['message']); ?></p>
                                <?php endif; ?>
                                <small class="text-muted">
                                    <?php echo date('d/m/Y H:i', strtotime($offre['date_creation'])); ?>
                                </small>
                                <?php if ($can_accept_offer && $offre['statut'] === 'en_attente'): ?>
                                <div class="mt-2">
                                    <button class="btn btn-sm btn-success" onclick="acceptOffer(<?php echo $offre['id']; ?>)">
                                        <i class="fas fa-check me-1"></i>Accepter
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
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

        function acceptOffer(offreId) {
            if (confirm('Êtes-vous sûr de vouloir accepter cette offre ?')) {
                fetch('api/accept_offer.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        offre_id: offreId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        }

        function updateStatus(livraisonId, status) {
            if (confirm('Êtes-vous sûr de vouloir marquer cette livraison comme livrée ?')) {
                fetch('api/update_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        livraison_id: livraisonId,
                        status: status
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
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
