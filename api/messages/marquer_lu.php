<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$body = json_decode(file_get_contents("php://input"), true);
$pdo  = getConnection();

$stmt = $pdo->prepare("UPDATE messages SET lu = 1 WHERE id = ? AND destinataire_id = ?");
$stmt->execute([$body['id'], $user['user_id']]);

echo json_encode(["message" => "Marque comme lu"]);
?>