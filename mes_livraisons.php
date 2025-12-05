<?php
session_start();
require_once 'database/config.php';
requireRole('client');

$user_id = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all';

// Construire la requête selon le filtre
$where_clause = "WHERE l.id_client = ?";
$params = [$user_id];

if ($filter !== 'all') {
    $where_clause .= " AND l.statut = ?";
    $params[] = $filter;
}

$stmt = $pdo->prepare("
    SELECT l.*, 
           d.nom as livreur_nom, 
           d.telephone as livreur_telephone,
           e.note, e.commentaire as evaluation_commentaire
    FROM livraisons l 
    LEFT JOIN users d ON l.id_livreur = d.id 
    LEFT JOIN evaluations e ON l.id = e.id_livraison AND e.id_client = ?
    $where_clause
    ORDER BY l.date_creation DESC
");
$params = array_merge([$user_id], $params);
$stmt->execute($params);
$livraisons = $stmt->fetchAll();

// Statistiques
$stats = [
    'total' => 0,
    'en_attente' => 0,
    'en_cours' => 0,
    'livree' => 0,
    'annulee' => 0
];

foreach ($livraisons as $livraison) {
    $stats['total']++;
    $stats[$livraison['statut']]++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes livraisons - Shiply</title>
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
                        <i class="fas fa-shipping-fast me-2"></i>Mes livraisons
                    </h1>
                    <a href="add_livraison.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Nouvelle livraison
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2">
                            <a href="?filter=all" class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?> btn-sm">
                                Toutes (<?php echo $stats['total']; ?>)
                            </a>
                            <a href="?filter=en_attente" class="btn btn-<?php echo $filter === 'en_attente' ? 'warning' : 'outline-warning'; ?> btn-sm">
                                En attente (<?php echo $stats['en_attente']; ?>)
                            </a>
                            <a href="?filter=en_cours" class="btn btn-<?php echo $filter === 'en_cours' ? 'info' : 'outline-info'; ?> btn-sm">
                                En cours (<?php echo $stats['en_cours']; ?>)
                            </a>
                            <a href="?filter=livree" class="btn btn-<?php echo $filter === 'livree' ? 'success' : 'outline-success'; ?> btn-sm">
                                Livrées (<?php echo $stats['livree']; ?>)
                            </a>
                            <a href="?filter=annulee" class="btn btn-<?php echo $filter === 'annulee' ? 'danger' : 'outline-danger'; ?> btn-sm">
                                Annulées (<?php echo $stats['annulee']; ?>)
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des livraisons -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($livraisons)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Aucune livraison</h5>
                                <p class="text-muted">
                                    <?php if ($filter === 'all'): ?>
                                        Vous n'avez encore créé aucune livraison.
                                    <?php else: ?>
                                        Aucune livraison avec ce statut.
                                    <?php endif; ?>
                                </p>
                                <?php if ($filter === 'all'): ?>
                                    <a href="add_livraison.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Créer ma première livraison
                                    </a>
                                <?php endif; ?>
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
                                            <th>Évaluation</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($livraisons as $livraison): ?>
                                            <tr>
                                                <td>#<?php echo $livraison['id']; ?></td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($livraison['destination']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($livraison['depart']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($livraison['livreur_nom']): ?>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($livraison['livreur_nom']); ?></strong>
                                                            <?php if ($livraison['livreur_telephone']): ?>
                                                                <br>
                                                                <small class="text-muted">
                                                                    <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($livraison['livreur_telephone']); ?>
                                                                </small>
                                                            <?php endif; ?>
                                                        </div>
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
                                                        <strong><?php echo number_format($livraison['prix_final'], 2); ?> MAD</strong>
                                                        <br>
                                                        <small class="text-muted">(proposé: <?php echo number_format($livraison['prix_client'], 2); ?> MAD)</small>
                                                    <?php else: ?>
                                                        <?php echo number_format($livraison['prix_client'], 2); ?> MAD
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo date('d/m/Y', strtotime($livraison['date_creation'])); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo date('H:i', strtotime($livraison['date_creation'])); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($livraison['note']): ?>
                                                        <div class="rating-display">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i class="fas fa-star <?php echo $i <= $livraison['note'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                            <?php endfor; ?>
                                                            <br>
                                                            <small class="text-muted"><?php echo $livraison['note']; ?>/5</small>
                                                        </div>
                                                    <?php elseif ($livraison['statut'] === 'livree'): ?>
                                                        <a href="evaluation.php?livraison_id=<?php echo $livraison['id']; ?>" 
                                                           class="btn btn-sm btn-outline-warning">
                                                            <i class="fas fa-star me-1"></i>Évaluer
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
