<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['id'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "ID manquant"]);
    exit();
}

$pdo  = getConnection();
$id   = (int)$body['id'];

// Récupérer ancien statut
$ancien = $pdo->prepare("SELECT statut, nom FROM chantiers WHERE id = ?");
$ancien->execute([$id]);
$chantierActuel = $ancien->fetch(PDO::FETCH_ASSOC);

$champs  = [];
$valeurs = [];
$permis  = ['nom','localisation','date_debut','date_fin_prevue','statut','responsable_id'];

foreach ($permis as $champ) {
    if (isset($body[$champ])) {
        $champs[]  = "$champ = ?";
        $valeurs[] = $body[$champ];
    }
}

if (empty($champs)) {
    http_response_code(400);
    echo json_encode(["erreur" => "Aucun champ a modifier"]);
    exit();
}

$valeurs[] = $id;
$pdo->prepare("UPDATE chantiers SET " . implode(', ', $champs) . " WHERE id = ?")
    ->execute($valeurs);

// ✅ Notification si chantier suspendu
if (isset($body['statut']) && $body['statut'] === 'Suspendu'
    && $chantierActuel && $chantierActuel['statut'] !== 'Suspendu') {

    $employes = $pdo->prepare("
        SELECT DISTINCT e.utilisateur_id
        FROM taches t
        JOIN employes e ON t.employe_id = e.id
        WHERE t.chantier_id = ?
        AND e.utilisateur_id IS NOT NULL
    ");
    $employes->execute([$id]);
    $listeIds = $employes->fetchAll(PDO::FETCH_COLUMN);

    if ($chantierActuel['responsable_id'] ?? null) {
        $listeIds[] = $chantierActuel['responsable_id'];
    }

    foreach (array_unique($listeIds) as $userId) {
        $pdo->prepare("
            INSERT INTO notifications (message, utilisateur_id, tache_id)
            VALUES (?, ?, NULL)
        ")->execute([
            "Le chantier \"" . $chantierActuel['nom'] . "\" a ete suspendu.",
            $userId
        ]);
    }
}

echo json_encode(["message" => "Chantier mis a jour"]);
?>