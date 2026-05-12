<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
verifierToken();

$pdo = getConnection();

// Tâches en retard sans notification aujourd'hui
$tachesEnRetard = $pdo->query("
    SELECT t.id, t.titre, t.date_fin, t.employe_id,
           c.responsable_id,
           e.utilisateur_id as employe_user_id
    FROM taches t
    JOIN chantiers c ON t.chantier_id = c.id
    LEFT JOIN employes e ON t.employe_id = e.id
    WHERE t.date_fin < CURDATE()
    AND t.statut != 'Termine'
");
$taches = $tachesEnRetard->fetchAll(PDO::FETCH_ASSOC);

$count = 0;
foreach ($taches as $tache) {
    // Verifier si notification deja envoyee aujourd'hui
    $check = $pdo->prepare("
        SELECT COUNT(*) FROM notifications
        WHERE tache_id = ?
        AND message LIKE '%depasse%'
        AND DATE(created_at) = CURDATE()
    ");
    $check->execute([$tache['id']]);
    if ($check->fetchColumn() > 0) continue;

    if ($tache['responsable_id']) {
        $pdo->prepare("
            INSERT INTO notifications (message, utilisateur_id, tache_id)
            VALUES (?, ?, ?)
        ")->execute([
            "La tache \"" . $tache['titre'] . "\" depasse sa date limite !",
            $tache['responsable_id'],
            $tache['id']
        ]);
        $count++;
    }

    if ($tache['employe_user_id'] && $tache['employe_user_id'] != $tache['responsable_id']) {
        $pdo->prepare("
            INSERT INTO notifications (message, utilisateur_id, tache_id)
            VALUES (?, ?, ?)
        ")->execute([
            "Votre tache \"" . $tache['titre'] . "\" depasse sa date limite !",
            $tache['employe_user_id'],
            $tache['id']
        ]);
        $count++;
    }
}

echo json_encode(["message" => "$count notification(s) creee(s)"]);
?>