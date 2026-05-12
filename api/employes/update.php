<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

if (!isAdmin($user)) {
    http_response_code(403);
    echo json_encode(["erreur" => "Acces refuse"]);
    exit();
}

$body = json_decode(file_get_contents("php://input"), true);
$pdo  = getConnection();

$stmt = $pdo->prepare("UPDATE employes SET nom=?, prenom=?, poste=?, telephone=? WHERE id=?");
$stmt->execute([
    $body['nom']       ?? '',
    $body['prenom']    ?? '',
    $body['poste']     ?? null,
    $body['telephone'] ?? null,
    $body['id']
]);

// ✅ Mettre à jour le role_id selon le nouveau poste
$poste = $body['poste'] ?? '';
if ($poste === 'Directeur')        $roleId = 2;
elseif ($poste === 'Chef de Chantier') $roleId = 3;
elseif ($poste === 'Responsable RH')   $roleId = 5;
else $roleId = 4;

// Trouver le utilisateur_id lié
$stmtU = $pdo->prepare("SELECT utilisateur_id FROM employes WHERE id = ?");
$stmtU->execute([$body['id']]);
$emp = $stmtU->fetch(PDO::FETCH_ASSOC);
if ($emp && $emp['utilisateur_id']) {
    $pdo->prepare("UPDATE utilisateurs SET role_id = ? WHERE id = ?")
        ->execute([$roleId, $emp['utilisateur_id']]);
}

echo json_encode(["message" => "Employe modifie"]);
?>