<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$pdo = getConnection();

// Messages reçus + envoyés
$stmt = $pdo->prepare("
    SELECT m.*,
           CONCAT(exp.prenom, ' ', exp.nom) as expediteur_nom,
           CONCAT(dest.prenom, ' ', dest.nom) as destinataire_nom
    FROM messages m
    JOIN utilisateurs exp  ON m.expediteur_id  = exp.id
    JOIN utilisateurs dest ON m.destinataire_id = dest.id
    WHERE m.expediteur_id = ? OR m.destinataire_id = ?
    ORDER BY m.created_at DESC
");
$stmt->execute([$user['user_id'], $user['user_id']]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>