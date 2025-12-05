<?php
session_start();
require_once '../database/config.php';
requireRole('admin');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$user_id = $input['user_id'] ?? null;
$status = $input['status'] ?? null;

if (!$user_id || !$status) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

$allowed_statuses = ['actif', 'inactif', 'suspendu'];
if (!in_array($status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Statut non autorisé']);
    exit;
}

try {
    // Vérifier que l'utilisateur existe
    $stmt = $pdo->prepare("SELECT id, nom, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur non trouvé']);
        exit;
    }
    
    // Mettre à jour le statut
    $stmt = $pdo->prepare("UPDATE users SET statut = ? WHERE id = ?");
    $stmt->execute([$status, $user_id]);
    
    // Créer une notification pour l'utilisateur
    $titre = 'Statut de compte modifié';
    $message = 'Votre statut de compte a été modifié en: ' . ucfirst($status);
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (id_user, titre, message, type) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $user_id,
        $titre,
        $message,
        $status === 'actif' ? 'success' : 'warning'
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Statut utilisateur mis à jour avec succès']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>
