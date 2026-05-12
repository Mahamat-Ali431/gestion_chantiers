<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['destinataire_id']) || empty($body['sujet']) || empty($body['contenu'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "Destinataire, sujet et contenu obligatoires"]);
    exit();
}

$pdo = getConnection();
$stmt = $pdo->prepare("
    INSERT INTO messages (expediteur_id, destinataire_id, sujet, contenu)
    VALUES (?, ?, ?, ?)
");
$stmt->execute([
    $user['user_id'],
    $body['destinataire_id'],
    $body['sujet'],
    $body['contenu']
]);

http_response_code(201);
echo json_encode(["message" => "Message envoye"]);
?>