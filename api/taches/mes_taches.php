<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$pdo = getConnection();

// ✅ Chercher la fiche employé liée à cet utilisateur
$stmtEmp = $pdo->prepare("SELECT id FROM employes WHERE utilisateur_id = ?");
$stmtEmp->execute([$user['user_id']]);
$employe = $stmtEmp->fetch(PDO::FETCH_ASSOC);

if (!$employe) {
    // Pas de fiche employé (ex: Admin pur) → tableau vide
    echo json_encode([]);
    exit();
}

// ✅ Récupérer TOUTES les tâches assignées à cet employé
$stmt = $pdo->prepare("
    SELECT t.*,
           c.nom as chantier_nom
    FROM taches t
    LEFT JOIN chantiers c ON t.chantier_id = c.id
    WHERE t.employe_id = ?
    ORDER BY
        FIELD(t.priorite, 'Urgente', 'Haute', 'Normale', 'Basse'),
        t.date_fin ASC
");
$stmt->execute([$employe['id']]);
$taches = $stmt->fetchAll(PDO::FETCH_ASSOC);

$aujourdhui = date('Y-m-d');
foreach ($taches as &$t) {
    $t['en_retard'] = (
        !empty($t['date_fin']) &&
        $t['date_fin'] < $aujourdhui &&
        $t['statut'] !== 'Termine'
    );
}

echo json_encode($taches);
?>