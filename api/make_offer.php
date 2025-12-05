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
$prix_propose = $input['prix_propose'] ?? null;
$message = $input['message'] ?? '';

if (!$livraison_id || !$prix_propose) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

try {
    // Vérifier que la livraison existe et est en attente
    $stmt = $pdo->prepare("SELECT id FROM livraisons WHERE id = ? AND statut = 'en_attente'");
    $stmt->execute([$livraison_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Livraison non trouvée ou non disponible']);
        exit;
    }

    // Vérifier que le livreur n'a pas déjà fait une offre
    $stmt = $pdo->prepare("SELECT id FROM offres WHERE id_livraison = ? AND id_livreur = ?");
    $stmt->execute([$livraison_id, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Vous avez déjà fait une offre pour cette livraison']);
        exit;
    }

    // Créer l'offre
    $stmt = $pdo->prepare("
        INSERT INTO offres (id_livraison, id_livreur, prix_propose, message) 
        VALUES (?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$livraison_id, $_SESSION['user_id'], $prix_propose, $message])) {
        // Créer une notification pour le client
        $stmt = $pdo->prepare("SELECT id_client FROM livraisons WHERE id = ?");
        $stmt->execute([$livraison_id]);
        $livraison = $stmt->fetch();
        
        if ($livraison) {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (id_user, titre, message, type) 
                VALUES (?, ?, ?, 'info')
            ");
            $stmt->execute([
                $livraison['id_client'],
                'Nouvelle offre reçue',
                'Un livreur a fait une offre pour votre livraison #' . $livraison_id
            ]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Offre envoyée avec succès']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la création de l\'offre']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>
