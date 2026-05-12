<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['ancien_mdp']) || empty($body['nouveau_mdp'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "Champs obligatoires manquants"]);
    exit();
}

$pdo = getConnection();

// Vérifier l'ancien mot de passe
$stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
$stmt->execute([$user['user_id']]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$u || !password_verify($body['ancien_mdp'], $u['mot_de_passe'])) {
    http_response_code(401);
    echo json_encode(["erreur" => "Ancien mot de passe incorrect"]);
    exit();
}

// Mettre à jour
$nouveauHash = password_hash($body['nouveau_mdp'], PASSWORD_DEFAULT);
$stmt2 = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?");
$stmt2->execute([$nouveauHash, $user['user_id']]);

echo json_encode(["message" => "Mot de passe changé avec succès"]);
?>