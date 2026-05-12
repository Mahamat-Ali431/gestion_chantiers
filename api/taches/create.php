<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['titre']) || empty($body['chantier_id'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "Titre et chantier obligatoires"]);
    exit();
}

$pdo = getConnection();

$stmt = $pdo->prepare("
    INSERT INTO taches (titre, description, date_debut, date_fin, priorite, statut, chantier_id, employe_id)
    VALUES (?, ?, ?, ?, ?, 'A faire', ?, ?)
");
$stmt->execute([
    $body['titre'],
    $body['description'] ?? null,
    $body['date_debut']  ?? null,
    $body['date_fin']    ?? null,
    $body['priorite']    ?? 'Normale',
    $body['chantier_id'],
    $body['employe_id']  ?? null
]);

$newId = $pdo->lastInsertId();

// Notification à l'employé assigné
if (!empty($body['employe_id'])) {
    $stmtEmp = $pdo->prepare("SELECT utilisateur_id FROM employes WHERE id = ?");
    $stmtEmp->execute([$body['employe_id']]);
    $employe = $stmtEmp->fetch(PDO::FETCH_ASSOC);

    if ($employe && $employe['utilisateur_id']) {
        $pdo->prepare("
            INSERT INTO notifications (message, utilisateur_id, tache_id)
            VALUES (?, ?, ?)
        ")->execute([
            "📋 Une nouvelle tache vous a ete assignee : \"" . $body['titre'] . "\"",
            $employe['utilisateur_id'],
            $newId
        ]);
    }
}

http_response_code(201);
echo json_encode(["message" => "Tache creee", "id" => $newId]);
?>