<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['id'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "ID manquant"]);
    exit();
}

$pdo = getConnection();

// ✅ Seulement l'expéditeur ou le destinataire peut supprimer
$stmt = $pdo->prepare("
    DELETE FROM messages 
    WHERE id = ? 
    AND (expediteur_id = ? OR destinataire_id = ?)
");
$stmt->execute([$body['id'], $user['user_id'], $user['user_id']]);

if ($stmt->rowCount() === 0) {
    http_response_code(403);
    echo json_encode(["erreur" => "Non autorise"]);
    exit();
}

echo json_encode(["message" => "Message supprime"]);
?>