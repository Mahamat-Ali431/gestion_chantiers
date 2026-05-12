<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

if (!peutGererChantiers($user)) {
    http_response_code(403);
    echo json_encode(["erreur" => "Acces refuse"]);
    exit();
}

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['nom'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "Nom obligatoire"]);
    exit();
}

$pdo = getConnection();

$respId = !empty($body['responsable_id']) ? (int)$body['responsable_id'] : null;

$stmt = $pdo->prepare("
    INSERT INTO chantiers (nom, localisation, date_debut, date_fin_prevue, responsable_id, statut)
    VALUES (?, ?, ?, ?, ?, 'En attente')
");
$stmt->execute([
    $body['nom'],
    $body['localisation']    ?? null,
    $body['date_debut']      ?? null,
    $body['date_fin_prevue'] ?? null,
    $respId
]);

http_response_code(201);
echo json_encode(["message" => "Chantier cree", "id" => $pdo->lastInsertId()]);
?>