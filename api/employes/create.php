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

if (empty($body['nom']) || empty($body['prenom'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "Nom et prenom obligatoires"]);
    exit();
}

$pdo = getConnection();

$poste = $body['poste'] ?? '';

// ✅ Role selon le poste
if ($poste === 'Directeur') {
    $roleId = 2;
} elseif ($poste === 'Chef de Chantier') {
    $roleId = 3;
} elseif ($poste === 'Responsable RH') {
    $roleId = 5;
} else {
    $roleId = 4;
}

$motDePasseHash = password_hash(
    !empty($body['password']) ? $body['password'] : 'chantier123',
    PASSWORD_DEFAULT
);

$pdo->beginTransaction();
try {
    $u = $pdo->prepare("
        INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    $u->execute([$body['nom'], $body['prenom'], $body['email'] ?? null, $motDePasseHash, $roleId]);
    $utilisateurId = $pdo->lastInsertId();

    $e = $pdo->prepare("
        INSERT INTO employes (nom, prenom, poste, competences, telephone, utilisateur_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $e->execute([
        $body['nom'], $body['prenom'], $poste,
        $body['competences'] ?? null,
        $body['telephone']   ?? null,
        $utilisateurId
    ]);

    $pdo->commit();
    http_response_code(201);
    echo json_encode(["message" => "Employe cree", "role_id" => $roleId]);
} catch (Exception $ex) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["erreur" => $ex->getMessage()]);
}
?>