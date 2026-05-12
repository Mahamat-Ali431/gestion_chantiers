<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$pdo = getConnection();

$stmt = $pdo->prepare("UPDATE notifications SET lu = 1 WHERE utilisateur_id = ?");
$stmt->execute([$user['user_id']]);

echo json_encode(["message" => "Notifications marquées comme lues"]);
?>