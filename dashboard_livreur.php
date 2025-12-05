<?php
session_start();
require_once 'database/config.php';
requireRole('livreur');

$user_id = $_SESSION['user_id'];

// Statistiques du livreur
$stats = [];

// Nombre total de missions
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM livraisons WHERE id_livreur = ?");
$stmt->execute([$user_id]);
$stats['total_missions'] = $stmt->fetch()['total'];

// Missions en cours
$stmt = $pdo->prepare("SELECT COUNT(*) as en_cours FROM livraisons WHERE id_livreur = ? AND statut = 'en_cours'");
$stmt->execute([$user_id]);
$stats['en_cours'] = $stmt->fetch()['en_cours'];

// Missions terminées
$stmt = $pdo->prepare("SELECT COUNT(*) as terminees FROM livraisons WHERE id_livreur = ? AND statut = 'livree'");
$stmt->execute([$user_id]);
$stats['terminees'] = $stmt->fetch()['terminees'];

// Revenus totaux
$stmt = $pdo->prepare("SELECT SUM(prix_final) as revenus FROM livraisons WHERE id_livreur = ? AND statut = 'livree'");
$stmt->execute([$user_id]);
$stats['revenus'] = $stmt->fetch()['revenus'] ?? 0;

// Note moyenne
$stmt = $pdo->prepare("SELECT AVG(note) as note_moyenne FROM evaluations WHERE id_livreur = ?");
$stmt->execute([$user_id]);
$stats['note_moyenne'] = $stmt->fetch()['note_moyenne'] ?? 0;

// Missions en cours
$stmt = $pdo->prepare("
    SELECT l.*, u.nom as client_nom, u.telephone as client_telephone
    FROM livraisons l 
    JOIN users u ON l.id_client = u.id 
    WHERE l.id_livreur = ? AND l.statut = 'en_cours'
    ORDER BY l.date_creation DESC
");
$stmt->execute([$user_id]);
$missions_en_cours = $stmt->fetchAll();

// Offres en attente
$stmt = $pdo->prepare("
    SELECT o.*, l.depart, l.destination, l.description, l.prix_client, u.nom as client_nom
    FROM offres o
    JOIN livraisons l ON o.id_livraison = l.id
    JOIN users u ON l.id_client = u.id
    WHERE o.id_livreur = ? AND o.statut = 'en_attente'
    ORDER BY o.date_creation DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$offres_en_attente = $stmt->fetchAll();

// Nouvelles demandes disponibles
$stmt = $pdo->prepare("
    SELECT l.*, u.nom as client_nom, u.ville as client_ville
    FROM livraisons l
    JOIN users u ON l.id_client = u.id
    WHERE l.statut = 'en_attente' 
    AND l.id NOT IN (SELECT id_livraison FROM offres WHERE id_livreur = ?)
    ORDER BY l.date_creation DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$nouvelles_demandes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Livreur - Shiply</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-tachometer-alt me-2"></i>Tableau de bord Livreur
                    </h1>
                    <a href="offres.php" class="btn btn-primary">
                        <i class="fas fa-handshake me-2"></i>Voir les offres
                    </a>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-primary">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo $stats['total_missions']; ?></h3>
                        <p>Total missions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo $stats['en_cours']; ?></h3>
                        <p>En cours</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-success">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($stats['revenus'], 0); ?> MAD</h3>
                        <p>Revenus</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-info">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($stats['note_moyenne'], 1); ?></h3>
                        <p>Note moyenne</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Missions en cours -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-truck-loading me-2"></i>Missions en cours
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($missions_en_cours)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-truck fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Aucune mission en cours</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($missions_en_cours as $mission): ?>
                                <div class="mission-card">
                                    <div class="mission-header">
                                        <h6 class="mb-1">Mission #<?php echo $mission['id']; ?></h6>
                                        <span class="badge bg-info">En cours</span>
                                    </div>
                                    <div class="mission-details">
                                        <p class="mb-1">
                                            <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                            <?php echo htmlspecialchars($mission['depart']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <i class="fas fa-flag-checkered text-success me-2"></i>
                                            <?php echo htmlspecialchars($mission['destination']); ?>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-user me-2"></i>
                                            Client: <?php echo htmlspecialchars($mission['client_nom']); ?>
                                        </p>
                                        <div class="mission-actions">
                                            <a href="details_livraison.php?id=<?php echo $mission['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i>Détails
                                            </a>
                                            <button class="btn btn-sm btn-success" onclick="updateStatus(<?php echo $mission['id']; ?>, 'livree')">
                                                <i class="fas fa-check me-1"></i>Marquer livrée
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Nouvelles demandes -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-plus-circle me-2"></i>Nouvelles demandes
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($nouvelles_demandes)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Aucune nouvelle demande</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($nouvelles_demandes as $demande): ?>
                                <div class="demande-card">
                                    <div class="demande-header">
                                        <h6 class="mb-1">Demande #<?php echo $demande['id']; ?></h6>
                                        <span class="badge bg-warning">En attente</span>
                                    </div>
                                    <div class="demande-details">
                                        <p class="mb-1">
                                            <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                            <?php echo htmlspecialchars($demande['depart']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <i class="fas fa-flag-checkered text-success me-2"></i>
                                            <?php echo htmlspecialchars($demande['destination']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <i class="fas fa-coins me-2"></i>
                                            Prix proposé: <?php echo number_format($demande['prix_client'], 2); ?> MAD
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-user me-2"></i>
                                            Client: <?php echo htmlspecialchars($demande['client_nom']); ?>
                                        </p>
                                        <div class="demande-actions">
                                            <button class="btn btn-sm btn-primary" onclick="makeOffer(<?php echo $demande['id']; ?>)">
                                                <i class="fas fa-handshake me-1"></i>Faire une offre
                                            </button>
                                            <a href="details_livraison.php?id=<?php echo $demande['id']; ?>" 
                                               class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-eye me-1"></i>Détails
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Offres en attente -->
        <?php if (!empty($offres_en_attente)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>Mes offres en attente
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Livraison</th>
                                        <th>Client</th>
                                        <th>Prix proposé</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($offres_en_attente as $offre): ?>
                                        <tr>
                                            <td>#<?php echo $offre['id_livraison']; ?></td>
                                            <td><?php echo htmlspecialchars($offre['client_nom']); ?></td>
                                            <td><?php echo number_format($offre['prix_propose'], 2); ?> MAD</td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($offre['date_creation'])); ?></td>
                                            <td>
                                                <span class="badge bg-warning">En attente</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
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
                            <textarea class="form-control" id="message" name="message" rows="3"></textarea>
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
        function makeOffer(livraisonId) {
            document.getElementById('livraison_id').value = livraisonId;
            new bootstrap.Modal(document.getElementById('offerModal')).show();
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
