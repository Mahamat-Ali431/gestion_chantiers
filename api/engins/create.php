<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

// ✅ Admin (1), Directeur (2), Chef Chantier (3), RH (5)
if (!in_array($user['role_id'], [1, 2, 3, 5])) {
    http_response_code(403);
    echo json_encode(["erreur" => "Acces refuse"]);
    exit();
}

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['type']) || empty($body['immatriculation'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "Type et immatriculation obligatoires"]);
    exit();
}

$pdo = getConnection();
$stmt = $pdo->prepare("
    INSERT INTO engins (type, marque, immatriculation, etat)
    VALUES (?, ?, ?, ?)
");
$stmt->execute([
    $body['type'],
    $body['marque']          ?? null,
    $body['immatriculation'],
    $body['etat']            ?? 'Disponible'
]);

http_response_code(201);
echo json_encode(["message" => "Engin ajoute", "id" => $pdo->lastInsertId()]);
?>