<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$userConnecte = verifierToken();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["erreur" => "Méthode non autorisée"]);
    exit();
}

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['contenu']) || empty($body['tache_id'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "Contenu et tâche obligatoires"]);
    exit();
}

$pdo = getConnection();

// Trouver l'employé lié à cet utilisateur
$emp = $pdo->prepare("SELECT id FROM employes WHERE utilisateur_id = ?");
$emp->execute([$userConnecte['user_id']]);
$employe = $emp->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    INSERT INTO commentaires (contenu, tache_id, employe_id)
    VALUES (?, ?, ?)
");
$stmt->execute([
    $body['contenu'],
    $body['tache_id'],
    $employe['id'] ?? null
]);

echo json_encode(["message" => "Commentaire ajouté"]);
?>