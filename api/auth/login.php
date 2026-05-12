<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["erreur" => "Methode non autorisee"]);
    exit();
}

$body     = json_decode(file_get_contents("php://input"), true);
$email    = trim($body['email']    ?? '');
$password = trim($body['password'] ?? '');

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(["erreur" => "Email et mot de passe requis"]);
    exit();
}

$pdo = getConnection();

$stmt = $pdo->prepare("
    SELECT u.*, r.nom as role_nom,
           e.poste as poste_employe,
           e.id as employe_id
    FROM utilisateurs u
    JOIN roles r ON u.role_id = r.id
    LEFT JOIN employes e ON e.utilisateur_id = u.id
    WHERE u.email = ?
");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['mot_de_passe'])) {
    http_response_code(401);
    echo json_encode(["erreur" => "Email ou mot de passe incorrect"]);
    exit();
}

$token = creerToken($user['id'], $user['role_id']);

// ✅ Poste affiché = poste métier si employé, sinon le nom du rôle
$posteAffiche = !empty($user['poste_employe'])
    ? $user['poste_employe']
    : $user['role_nom'];

echo json_encode([
    "token" => $token,
    "user"  => [
        "id"         => $user['id'],
        "nom"        => $user['nom'],
        "prenom"     => $user['prenom'],
        "email"      => $user['email'],
        "role"       => $user['role_nom'],
        "poste"      => $posteAffiche,   // ✅ nouveau
        "employe_id" => $user['employe_id']
    ]
]);
?>