<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
verifierToken();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["erreur" => "Methode non autorisee"]);
    exit();
}

$body = json_decode(file_get_contents("php://input"), true);

if (empty($body['id'])) {
    http_response_code(400);
    echo json_encode(["erreur" => "ID de la tache manquant"]);
    exit();
}

$pdo = getConnection();

$champs  = [];
$valeurs = [];
$permis  = ['titre', 'description', 'date_debut', 'date_fin', 'priorite', 'statut', 'employe_id'];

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

$valeurs[] = $body['id'];
$stmt = $pdo->prepare("UPDATE taches SET " . implode(', ', $champs) . " WHERE id = ?");
$stmt->execute($valeurs);

// Récupérer les infos complètes de la tâche
$tacheInfo = $pdo->prepare("
    SELECT t.titre, t.date_fin, t.employe_id,
           c.responsable_id, c.nom as chantier_nom,
           e.utilisateur_id as employe_user_id
    FROM taches t
    JOIN chantiers c ON t.chantier_id = c.id
    LEFT JOIN employes e ON t.employe_id = e.id
    WHERE t.id = ?
");
$tacheInfo->execute([$body['id']]);
$data = $tacheInfo->fetch(PDO::FETCH_ASSOC);

if ($data) {

    // ✅ Notification 1 — Tâche terminée → notifier le responsable du chantier
    if (isset($body['statut']) && $body['statut'] === 'Termine') {
        if ($data['responsable_id']) {
            $pdo->prepare("
                INSERT INTO notifications (message, utilisateur_id, tache_id)
                VALUES (?, ?, ?)
            ")->execute([
                "✅ La tache \"" . $data['titre'] . "\" a ete marquee comme terminee.",
                $data['responsable_id'],
                $body['id']
            ]);
        }
    }

    // ✅ Notification 2 — Tâche en retard → notifier le responsable ET l'employé
    if (isset($body['statut']) && $body['statut'] !== 'Termine') {
        if ($data['date_fin'] && $data['date_fin'] < date('Y-m-d')) {
            // Notifier le responsable du chantier
            if ($data['responsable_id']) {
                $pdo->prepare("
                    INSERT INTO notifications (message, utilisateur_id, tache_id)
                    VALUES (?, ?, ?)
                ")->execute([
                    "⚠️ La tache \"" . $data['titre'] . "\" depasse sa date limite !",
                    $data['responsable_id'],
                    $body['id']
                ]);
            }
            // Notifier aussi l'employé assigné
            if ($data['employe_user_id']) {
                $pdo->prepare("
                    INSERT INTO notifications (message, utilisateur_id, tache_id)
                    VALUES (?, ?, ?)
                ")->execute([
                    "⚠️ Votre tache \"" . $data['titre'] . "\" depasse sa date limite !",
                    $data['employe_user_id'],
                    $body['id']
                ]);
            }
        }
    }

    // ✅ Notification 3 — Tâche réassignée à un nouvel employé
    if (isset($body['employe_id']) && !empty($body['employe_id'])) {
        $stmtEmp = $pdo->prepare("SELECT utilisateur_id FROM employes WHERE id = ?");
        $stmtEmp->execute([$body['employe_id']]);
        $newEmp = $stmtEmp->fetch(PDO::FETCH_ASSOC);

        if ($newEmp && $newEmp['utilisateur_id']) {
            $pdo->prepare("
                INSERT INTO notifications (message, utilisateur_id, tache_id)
                VALUES (?, ?, ?)
            ")->execute([
                "📋 La tache \"" . $data['titre'] . "\" vous a ete assignee.",
                $newEmp['utilisateur_id'],
                $body['id']
            ]);
        }
    }
}

echo json_encode(["message" => "Tache mise a jour"]);
?>