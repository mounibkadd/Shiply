<?php
session_start();
require_once 'database/config.php';
requireRole('client');

$user_id = $_SESSION['user_id'];

// Statistiques du client
$stats = [];

// Nombre total de livraisons
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM livraisons WHERE id_client = ?");
$stmt->execute([$user_id]);
$stats['total_livraisons'] = $stmt->fetch()['total'];

// Livraisons en cours
$stmt = $pdo->prepare("SELECT COUNT(*) as en_cours FROM livraisons WHERE id_client = ? AND statut = 'en_cours'");
$stmt->execute([$user_id]);
$stats['en_cours'] = $stmt->fetch()['en_cours'];

// Livraisons terminées
$stmt = $pdo->prepare("SELECT COUNT(*) as terminees FROM livraisons WHERE id_client = ? AND statut = 'livree'");
$stmt->execute([$user_id]);
$stats['terminees'] = $stmt->fetch()['terminees'];

// Dernières livraisons
$stmt = $pdo->prepare("
    SELECT l.*, u.nom as livreur_nom, u.telephone as livreur_telephone
    FROM livraisons l 
    LEFT JOIN users u ON l.id_livreur = u.id 
    WHERE l.id_client = ? 
    ORDER BY l.date_creation DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$dernieres_livraisons = $stmt->fetchAll();

// Notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE id_user = ? 
    ORDER BY date_creation DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Client - Shiply</title>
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
                        <i class="fas fa-tachometer-alt me-2"></i>Tableau de bord
                    </h1>
                    <a href="add_livraison.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Nouvelle livraison
                    </a>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-primary">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo $stats['total_livraisons']; ?></h3>
                        <p>Total livraisons</p>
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
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo $stats['terminees']; ?></h3>
                        <p>Terminées</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-info">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stats-content">
                        <h3>4.8</h3>
                        <p>Note moyenne</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Dernières livraisons -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>Dernières livraisons
                        </h5>
                        <a href="mes_livraisons.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($dernieres_livraisons)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Aucune livraison pour le moment</p>
                                <a href="add_livraison.php" class="btn btn-primary">Créer ma première livraison</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Destination</th>
                                            <th>Livreur</th>
                                            <th>Statut</th>
                                            <th>Prix</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dernieres_livraisons as $livraison): ?>
                                            <tr>
                                                <td>#<?php echo $livraison['id']; ?></td>
                                                <td><?php echo htmlspecialchars($livraison['destination']); ?></td>
                                                <td>
                                                    <?php if ($livraison['livreur_nom']): ?>
                                                        <?php echo htmlspecialchars($livraison['livreur_nom']); ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">En attente</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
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
                                                </td>
                                                <td>
                                                    <?php if ($livraison['prix_final']): ?>
                                                        <?php echo number_format($livraison['prix_final'], 2); ?> MAD
                                                    <?php else: ?>
                                                        <?php echo number_format($livraison['prix_client'], 2); ?> MAD
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($livraison['date_creation'])); ?></td>
                                                <td>
                                                    <a href="details_livraison.php?id=<?php echo $livraison['id']; ?>" 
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

            <!-- Notifications -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-bell me-2"></i>Notifications
                        </h5>
                        <a href="notifications.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">Aucune notification</p>
                            </div>
                        <?php else: ?>
                            <div class="notification-list">
                                <?php foreach ($notifications as $notification): ?>
                                    <div class="notification-item <?php echo $notification['lu'] ? '' : 'unread'; ?>">
                                        <div class="notification-icon">
                                            <i class="fas fa-<?php 
                                                echo match($notification['type']) {
                                                    'info' => 'info-circle',
                                                    'success' => 'check-circle',
                                                    'warning' => 'exclamation-triangle',
                                                    'error' => 'times-circle',
                                                    default => 'bell'
                                                };
                                            ?> text-<?php echo $notification['type']; ?>"></i>
                                        </div>
                                        <div class="notification-content">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($notification['titre']); ?></h6>
                                            <p class="text-muted mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                            <small class="text-muted">
                                                <?php echo date('d/m/Y H:i', strtotime($notification['date_creation'])); ?>
                                            </small>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
