<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$pdo = getConnection();

// Tous les utilisateurs sauf soi-même
$stmt = $pdo->prepare("
    SELECT u.id, u.nom, u.prenom, r.nom as role_nom,
           e.poste as poste_employe
    FROM utilisateurs u
    JOIN roles r ON u.role_id = r.id
    LEFT JOIN employes e ON e.utilisateur_id = u.id
    WHERE u.id != ?
    ORDER BY u.prenom, u.nom
");
$stmt->execute([$user['user_id']]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as &$u) {
    $u['affichage'] = ($u['poste_employe'] ?: $u['role_nom'])
                    . ' — ' . $u['prenom'] . ' ' . $u['nom'];
}

echo json_encode($users);
?>