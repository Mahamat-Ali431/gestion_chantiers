<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

if (!isAdmin($user)) {
    http_response_code(403);
    echo json_encode(["erreur" => "Acces refuse"]);
    exit();
}

$body = json_decode(file_get_contents("php://input"), true);
if (empty($body['id'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "ID manquant"]);
    exit();
}

$pdo = getConnection();
$id  = (int)$body['id'];

try {
    $pdo->beginTransaction();

    // 1. Trouver l'utilisateur lié
    $stmt = $pdo->prepare("SELECT utilisateur_id FROM employes WHERE id = ?");
    $stmt->execute([$id]);
    $employe = $stmt->fetch(PDO::FETCH_ASSOC);
    $userId  = $employe['utilisateur_id'] ?? null;

    // 2. Supprimer les commentaires de l'employé
    $pdo->prepare("DELETE FROM commentaires WHERE employe_id = ?")->execute([$id]);

    // 3. Désassigner les tâches
    $pdo->prepare("UPDATE taches SET employe_id = NULL WHERE employe_id = ?")->execute([$id]);

    // 4. Supprimer les affectations
    $pdo->prepare("DELETE FROM affectations WHERE employe_id = ?")->execute([$id]);

    // 5. Supprimer l'employé
    $pdo->prepare("DELETE FROM employes WHERE id = ?")->execute([$id]);

    if ($userId) {
        // 6. Supprimer les notifications
        $pdo->prepare("DELETE FROM notifications WHERE utilisateur_id = ?")->execute([$userId]);

        // 7. ✅ Supprimer les messages envoyés ET reçus
        $pdo->prepare("DELETE FROM messages WHERE expediteur_id = ? OR destinataire_id = ?")->execute([$userId, $userId]);

        // 8. Supprimer le compte utilisateur
        $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?")->execute([$userId]);
    }

    $pdo->commit();
    echo json_encode(["message" => "Employe supprime avec succes"]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["erreur" => $e->getMessage()]);
}
?>