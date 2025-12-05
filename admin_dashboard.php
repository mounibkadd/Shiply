<?php
session_start();
require_once 'database/config.php';
requireRole('admin');

// Statistiques générales
$stats = [];

// Nombre total d'utilisateurs
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE statut = 'actif'");
$stats['total_users'] = $stmt->fetch()['total'];

// Nombre de clients
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'client' AND statut = 'actif'");
$stats['clients'] = $stmt->fetch()['total'];

// Nombre de livreurs
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'livreur' AND statut = 'actif'");
$stats['livreurs'] = $stmt->fetch()['total'];

// Nombre total de livraisons
$stmt = $pdo->query("SELECT COUNT(*) as total FROM livraisons");
$stats['total_livraisons'] = $stmt->fetch()['total'];

// Livraisons en cours
$stmt = $pdo->query("SELECT COUNT(*) as en_cours FROM livraisons WHERE statut = 'en_cours'");
$stats['livraisons_en_cours'] = $stmt->fetch()['en_cours'];

// Livraisons terminées
$stmt = $pdo->query("SELECT COUNT(*) as terminees FROM livraisons WHERE statut = 'livree'");
$stats['livraisons_terminees'] = $stmt->fetch()['terminees'];

// Revenus totaux (somme des prix finaux)
$stmt = $pdo->query("SELECT SUM(prix_final) as revenus FROM livraisons WHERE statut = 'livree'");
$stats['revenus_totaux'] = $stmt->fetch()['revenus'] ?? 0;

// Dernières livraisons
$stmt = $pdo->query("
    SELECT l.*, 
           c.nom as client_nom, 
           d.nom as livreur_nom
    FROM livraisons l 
    LEFT JOIN users c ON l.id_client = c.id 
    LEFT JOIN users d ON l.id_livreur = d.id 
    ORDER BY l.date_creation DESC 
    LIMIT 10
");
$dernieres_livraisons = $stmt->fetchAll();

// Utilisateurs récents
$stmt = $pdo->query("
    SELECT * FROM users 
    WHERE statut = 'actif' 
    ORDER BY date_creation DESC 
    LIMIT 10
");
$utilisateurs_recents = $stmt->fetchAll();

// Livraisons par statut (pour le graphique)
$stmt = $pdo->query("
    SELECT statut, COUNT(*) as count 
    FROM livraisons 
    GROUP BY statut
");
$livraisons_par_statut = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Shiply</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-cogs me-2"></i>Administration
                    </h1>
                    <div>
                        <a href="admin_users.php" class="btn btn-outline-primary me-2">
                            <i class="fas fa-users me-2"></i>Gérer les utilisateurs
                        </a>
                        <a href="admin_livraisons.php" class="btn btn-outline-primary">
                            <i class="fas fa-shipping-fast me-2"></i>Gérer les livraisons
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques principales -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo $stats['total_users']; ?></h3>
                        <p>Utilisateurs actifs</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-success">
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
                        <h3><?php echo $stats['livraisons_en_cours']; ?></h3>
                        <p>En cours</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="stats-icon bg-info">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($stats['revenus_totaux'], 0); ?> MAD</h3>
                        <p>Revenus totaux</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Détail des utilisateurs -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-user fa-3x text-primary mb-3"></i>
                        <h4><?php echo $stats['clients']; ?></h4>
                        <p class="text-muted">Clients</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-truck fa-3x text-success mb-3"></i>
                        <h4><?php echo $stats['livreurs']; ?></h4>
                        <p class="text-muted">Livreurs</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-check-circle fa-3x text-info mb-3"></i>
                        <h4><?php echo $stats['livraisons_terminees']; ?></h4>
                        <p class="text-muted">Livraisons terminées</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Graphique des livraisons -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-pie me-2"></i>Répartition des livraisons
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="livraisonsChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Dernières livraisons -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>Dernières livraisons
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Client</th>
                                        <th>Livreur</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dernieres_livraisons as $livraison): ?>
                                        <tr>
                                            <td>#<?php echo $livraison['id']; ?></td>
                                            <td><?php echo htmlspecialchars($livraison['client_nom']); ?></td>
                                            <td>
                                                <?php if ($livraison['livreur_nom']): ?>
                                                    <?php echo htmlspecialchars($livraison['livreur_nom']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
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
                                            <td><?php echo date('d/m/Y', strtotime($livraison['date_creation'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Utilisateurs récents -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-user-plus me-2"></i>Utilisateurs récents
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Email</th>
                                        <th>Rôle</th>
                                        <th>Ville</th>
                                        <th>Statut</th>
                                        <th>Date d'inscription</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($utilisateurs_recents as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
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
                                            </td>
                                            <td><?php echo htmlspecialchars($user['ville']); ?></td>
                                            <td>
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
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($user['date_creation'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="editUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-<?php echo $user['statut'] === 'actif' ? 'warning' : 'success'; ?>" 
                                                        onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['statut']; ?>')">
                                                    <i class="fas fa-<?php echo $user['statut'] === 'actif' ? 'pause' : 'play'; ?>"></i>
                                                </button>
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Graphique des livraisons
        const ctx = document.getElementById('livraisonsChart').getContext('2d');
        const livraisonsData = <?php echo json_encode($livraisons_par_statut); ?>;
        
        const labels = livraisonsData.map(item => {
            const statusMap = {
                'en_attente': 'En attente',
                'en_cours': 'En cours',
                'livree': 'Livrée',
                'annulee': 'Annulée'
            };
            return statusMap[item.statut] || item.statut;
        });
        
        const data = livraisonsData.map(item => item.count);
        const colors = ['#ffc107', '#17a2b8', '#28a745', '#dc3545'];
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        function editUser(userId) {
            // Rediriger vers la page d'édition de l'utilisateur
            window.location.href = 'admin_edit_user.php?id=' + userId;
        }

        function toggleUserStatus(userId, currentStatus) {
            const newStatus = currentStatus === 'actif' ? 'inactif' : 'actif';
            const action = newStatus === 'actif' ? 'activer' : 'désactiver';
            
            if (confirm(`Êtes-vous sûr de vouloir ${action} cet utilisateur ?`)) {
                fetch('api/toggle_user_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: userId,
                        status: newStatus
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
    </script>
</body>
</html>
