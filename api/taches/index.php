<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
verifierToken();

$chantierId = $_GET['chantier_id'] ?? null;

$pdo = getConnection();

if ($chantierId) {
    // Tâches d'un chantier spécifique
    $stmt = $pdo->prepare("
        SELECT t.*,
               CONCAT(e.prenom, ' ', e.nom) as employe_nom
        FROM taches t
        LEFT JOIN employes e ON t.employe_id = e.id
        WHERE t.chantier_id = ?
        ORDER BY 
            FIELD(t.priorite, 'Urgente','Haute','Normale','Basse'),
            t.date_fin ASC
    ");
    $stmt->execute([$chantierId]);
} else {
    // Toutes les tâches (pour tableau de bord)
    $stmt = $pdo->prepare("
        SELECT t.*,
               CONCAT(e.prenom, ' ', e.nom) as employe_nom,
               c.nom as chantier_nom
        FROM taches t
        LEFT JOIN employes e ON t.employe_id = e.id
        LEFT JOIN chantiers c ON t.chantier_id = c.id
        ORDER BY t.date_fin ASC
    ");
    $stmt->execute();
}

$taches = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Marquer les tâches en retard
$aujourdhui = date('Y-m-d');
foreach ($taches as &$t) {
    $t['en_retard'] = (
        $t['date_fin'] &&
        $t['date_fin'] < $aujourdhui &&
        $t['statut'] !== 'Termine'
    ) ? true : false;
}

echo json_encode($taches);
?>