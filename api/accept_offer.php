<?php
session_start();
require_once '../database/config.php';
requireRole('client');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$offre_id = $input['offre_id'] ?? null;

if (!$offre_id) {
    echo json_encode(['success' => false, 'message' => 'ID d\'offre manquant']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Récupérer l'offre et vérifier les permissions
    $stmt = $pdo->prepare("
        SELECT o.*, l.id_client, l.id as livraison_id
        FROM offres o
        JOIN livraisons l ON o.id_livraison = l.id
        WHERE o.id = ? AND l.id_client = ? AND o.statut = 'en_attente'
    ");
    $stmt->execute([$offre_id, $_SESSION['user_id']]);
    $offre = $stmt->fetch();
    
    if (!$offre) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Offre non trouvée ou non disponible']);
        exit;
    }
    
    // Accepter l'offre
    $stmt = $pdo->prepare("UPDATE offres SET statut = 'acceptee' WHERE id = ?");
    $stmt->execute([$offre_id]);
    
    // Refuser toutes les autres offres pour cette livraison
    $stmt = $pdo->prepare("
        UPDATE offres 
        SET statut = 'refusee' 
        WHERE id_livraison = ? AND id != ? AND statut = 'en_attente'
    ");
    $stmt->execute([$offre['livraison_id'], $offre_id]);
    
    // Mettre à jour la livraison
    $stmt = $pdo->prepare("
        UPDATE livraisons 
        SET id_livreur = ?, prix_final = ?, statut = 'en_cours' 
        WHERE id = ?
    ");
    $stmt->execute([$offre['id_livreur'], $offre['prix_propose'], $offre['livraison_id']]);
    
    // Créer une notification pour le livreur
    $stmt = $pdo->prepare("
        INSERT INTO notifications (id_user, titre, message, type) 
        VALUES (?, ?, ?, 'success')
    ");
    $stmt->execute([
        $offre['id_livreur'],
        'Offre acceptée',
        'Votre offre pour la livraison #' . $offre['livraison_id'] . ' a été acceptée'
    ]);
    
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Offre acceptée avec succès']);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>
