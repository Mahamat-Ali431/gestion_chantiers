<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$pdo = getConnection();

// ✅ Filtre selon le rôle
if ((int)$user['role_id'] === 3) {
    $stmt = $pdo->prepare("
        SELECT c.*,
               CONCAT(u.prenom, ' ', u.nom) as responsable_nom
        FROM chantiers c
        LEFT JOIN utilisateurs u ON c.responsable_id = u.id
        WHERE c.responsable_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$user['user_id']]);
} else {
    $stmt = $pdo->query("
        SELECT c.*,
               CONCAT(u.prenom, ' ', u.nom) as responsable_nom
        FROM chantiers c
        LEFT JOIN utilisateurs u ON c.responsable_id = u.id
        ORDER BY c.created_at DESC
    ");
}

$chantiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Calcul du pourcentage selon les statuts des tâches
foreach ($chantiers as &$c) {
    $stmtT = $pdo->prepare("
        SELECT statut, COUNT(*) as nb
        FROM taches
        WHERE chantier_id = ?
        GROUP BY statut
    ");
    $stmtT->execute([$c['id']]);
    $taches = $stmtT->fetchAll(PDO::FETCH_ASSOC);

    $total = 0;
    $points = 0;

    foreach ($taches as $t) {
        $nb = (int)$t['nb'];
        $total += $nb;
        // ✅ Poids selon le statut de la tâche
        if ($t['statut'] === 'En cours')        $points += $nb * 33;
        if ($t['statut'] === 'En verification') $points += $nb * 66;
        if ($t['statut'] === 'Termine')         $points += $nb * 100;
        // 'A faire' = 0 points
    }

    $c['avancement'] = $total > 0 ? min(100, round($points / $total)) : 0;
    $c['total_taches'] = $total;
}

echo json_encode($chantiers);
?>