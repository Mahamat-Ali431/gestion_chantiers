<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
verifierToken();

$pdo = getConnection();

$stmt = $pdo->query("
    SELECT e.*,
           COUNT(t.id) as nb_taches_actives
    FROM employes e
    LEFT JOIN taches t ON t.employe_id = e.id 
                       AND t.statut != 'Termine'
    GROUP BY e.id
    ORDER BY e.nom, e.prenom
");

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>