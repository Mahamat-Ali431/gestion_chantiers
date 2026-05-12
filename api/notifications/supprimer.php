<?php
require_once '../config.php';
require_once '../auth_check.php';

$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND utilisateur_id = ?");
    $stmt->execute([$id, $user['id']]);
}
echo json_encode(['ok' => true]);