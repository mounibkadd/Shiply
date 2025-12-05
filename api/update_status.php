<?php
session_start();
require_once '../database/config.php';
requireRole('livreur');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$livraison_id = $input['livraison_id'] ?? null;
$status = $input['status'] ?? null;

if (!$livraison_id || !$status) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

$allowed_statuses = ['en_cours', 'livree'];
if (!in_array($status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Statut non autorisé']);
    exit;
}

try {
    // Vérifier que le livreur est assigné à cette livraison
    $stmt = $pdo->prepare("
        SELECT id, id_client, statut 
        FROM livraisons 
        WHERE id = ? AND id_livreur = ?
    ");
    $stmt->execute([$livraison_id, $_SESSION['user_id']]);
    $livraison = $stmt->fetch();
    
    if (!$livraison) {
        echo json_encode(['success' => false, 'message' => 'Livraison non trouvée ou non assignée']);
        exit;
    }
    
    // Vérifier que le statut actuel permet cette transition
    if ($status === 'livree' && $livraison['statut'] !== 'en_cours') {
        echo json_encode(['success' => false, 'message' => 'Impossible de marquer comme livrée depuis ce statut']);
        exit;
    }
    
    // Mettre à jour le statut
    $update_data = [$status, $livraison_id];
    $sql = "UPDATE livraisons SET statut = ?";
    
    if ($status === 'livree') {
        $sql .= ", date_livraison = NOW()";
    }
    
    $sql .= " WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($update_data);
    
    // Créer une notification pour le client
    $titre = $status === 'livree' ? 'Livraison terminée' : 'Livraison en cours';
    $message = $status === 'livree' 
        ? 'Votre livraison #' . $livraison_id . ' a été livrée'
        : 'Votre livraison #' . $livraison_id . ' est maintenant en cours';
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (id_user, titre, message, type) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $livraison['id_client'],
        $titre,
        $message,
        $status === 'livree' ? 'success' : 'info'
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Statut mis à jour avec succès']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>
