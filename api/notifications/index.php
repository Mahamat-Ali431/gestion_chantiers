<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$pdo = getConnection();

$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE utilisateur_id = ? 
    ORDER BY created_at DESC 
    LIMIT 20
");
$stmt->execute([$user['user_id']]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>