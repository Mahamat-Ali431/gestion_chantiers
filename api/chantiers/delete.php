<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

if (!in_array($user['role_id'], [1, 2])) {
    http_response_code(403);
    echo json_encode(["erreur" => "Acces refuse"]);
    exit();
}

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['id'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "ID manquant"]);
    exit();
}

$pdo = getConnection();
$id  = (int)$body['id'];

try {
    $pdo->beginTransaction();

    // 1. Recuperer les IDs des taches du chantier
    $stmtTaches = $pdo->prepare("SELECT id FROM taches WHERE chantier_id = ?");
    $stmtTaches->execute([$id]);
    $tacheIds = $stmtTaches->fetchAll(PDO::FETCH_COLUMN);

    // 2. Supprimer les commentaires de ces taches
    if (!empty($tacheIds)) {
        $placeholders = implode(',', array_fill(0, count($tacheIds), '?'));
        $pdo->prepare("DELETE FROM commentaires WHERE tache_id IN ($placeholders)")
            ->execute($tacheIds);
        $pdo->prepare("DELETE FROM notifications WHERE tache_id IN ($placeholders)")
            ->execute($tacheIds);
    }

    // 3. Supprimer les taches du chantier
    $pdo->prepare("DELETE FROM taches WHERE chantier_id = ?")->execute([$id]);

    // 4. Supprimer les affectations du chantier
    $pdo->prepare("DELETE FROM affectations WHERE chantier_id = ?")->execute([$id]);

    // 5. Supprimer le chantier
    $pdo->prepare("DELETE FROM chantiers WHERE id = ?")->execute([$id]);

    $pdo->commit();
    echo json_encode(["message" => "Chantier supprime avec succes"]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["erreur" => $e->getMessage()]);
}
?>