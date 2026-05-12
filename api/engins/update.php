<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user   = verifierToken();
$roleId = (int)$user['role_id'];

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['id'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "ID manquant"]);
    exit();
}

$pdo = getConnection();
$id  = (int)$body['id'];

// Récupérer l'engin avec l'utilisateur lié à l'employé assigné
$ancien = $pdo->prepare("
    SELECT e.*,
           emp.utilisateur_id as employe_user_id
    FROM engins e
    LEFT JOIN employes emp ON emp.id = e.employe_id
    WHERE e.id = ?
");
$ancien->execute([$id]);
$enginActuel = $ancien->fetch(PDO::FETCH_ASSOC);

if (!$enginActuel) {
    http_response_code(404);
    echo json_encode(["erreur" => "Engin non trouve"]);
    exit();
}

// ✅ Changer l'état — UNIQUEMENT l'employé assigné à cet engin
if (isset($body['etat'])) {

    $estEmployeAssigne = (
        $enginActuel['employe_user_id'] !== null &&
        (int)$enginActuel['employe_user_id'] === (int)$user['user_id']
    );

    // ❌ Admin, RH, Directeur ne peuvent PAS changer l'état
    if (!$estEmployeAssigne) {
        http_response_code(403);
        echo json_encode([
            "erreur" => "Seul l'employe assigne a cet engin peut modifier son etat"
        ]);
        exit();
    }

    $pdo->prepare("UPDATE engins SET etat = ? WHERE id = ?")
        ->execute([$body['etat'], $id]);

    // ✅ Notification panne → Admin (1) et RH (5) seulement
    if ($body['etat'] === 'En panne' && $enginActuel['etat'] !== 'En panne') {
        $nomEngin = $enginActuel['type']
                  . ($enginActuel['marque'] ? ' ' . $enginActuel['marque'] : '')
                  . ' (' . $enginActuel['immatriculation'] . ')';

        $admins = $pdo->prepare("
            SELECT id FROM utilisateurs WHERE role_id IN (1, 5)
        ");
        $admins->execute();
        foreach ($admins->fetchAll(PDO::FETCH_COLUMN) as $userId) {
            $pdo->prepare("
                INSERT INTO notifications (message, utilisateur_id, tache_id)
                VALUES (?, ?, NULL)
            ")->execute([
                "🔧 L'engin " . $nomEngin . " signale une panne !",
                $userId
            ]);
        }
    }
}

// ✅ Affecter un employé — Admin (1) et RH (5) UNIQUEMENT
if (array_key_exists('employe_id', $body)) {
    if (!in_array($roleId, [1, 5])) {
        http_response_code(403);
        echo json_encode(["erreur" => "Seuls Admin et RH peuvent affecter un engin"]);
        exit();
    }

    $empId = ($body['employe_id'] === '' || $body['employe_id'] === null)
             ? null
             : (int)$body['employe_id'];

    $pdo->prepare("UPDATE engins SET employe_id = ? WHERE id = ?")
        ->execute([$empId, $id]);

    // Remettre l'état à Disponible si désaffectation
    if ($empId === null) {
        $pdo->prepare("UPDATE engins SET etat = 'Disponible' WHERE id = ?")
            ->execute([$id]);
    }
}

echo json_encode(["message" => "Engin mis a jour"]);
?>