<?php
session_start();
require_once 'database/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Marquer toutes les notifications comme lues
if (isset($_GET['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET lu = 1 WHERE id_user = ?");
    $stmt->execute([$user_id]);
    redirect('notifications.php');
}

// Récupérer toutes les notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE id_user = ? 
    ORDER BY date_creation DESC
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Compter les notifications non lues
$stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM notifications WHERE id_user = ? AND lu = 0");
$stmt->execute([$user_id]);
$unread_count = $stmt->fetch()['unread'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Shiply</title>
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
                        <i class="fas fa-bell me-2"></i>Notifications
                        <?php if ($unread_count > 0): ?>
                            <span class="badge bg-danger"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </h1>
                    <?php if ($unread_count > 0): ?>
                        <a href="?mark_all_read=1" class="btn btn-outline-primary">
                            <i class="fas fa-check-double me-2"></i>Marquer tout comme lu
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Aucune notification</h5>
                                <p class="text-muted">Vous n'avez pas encore de notifications.</p>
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
                                                <?php echo date('d/m/Y à H:i', strtotime($notification['date_creation'])); ?>
                                            </small>
                                        </div>
                                        <?php if (!$notification['lu']): ?>
                                            <div class="notification-actions">
                                                <span class="badge bg-primary">Nouveau</span>
                                            </div>
                                        <?php endif; ?>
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
