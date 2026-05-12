<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

// ✅ Admin (1), Directeur (2), RH (5)
if (!in_array($user['role_id'], [1, 2, 5])) {
    http_response_code(403);
    echo json_encode(["erreur" => "Acces refuse"]);
    exit();
}

$body = json_decode(file_get_contents("php://input"), true);
$pdo  = getConnection();

$stmt = $pdo->prepare("DELETE FROM engins WHERE id = ?");
$stmt->execute([$body['id']]);

echo json_encode(["message" => "Engin supprime"]);
?>