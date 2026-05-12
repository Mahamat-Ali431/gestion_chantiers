<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$pdo    = getConnection();
$roleId = (int)$user['role_id'];

// ✅ Admin (1), Directeur (2), RH (5) voient TOUS les engins
if (in_array($roleId, [1, 2, 5])) {
    $stmt = $pdo->query("
        SELECT e.*,
               emp.id        AS employe_id,
               emp.nom       AS employe_nom,
               emp.prenom    AS employe_prenom,
               emp.poste     AS employe_poste
        FROM engins e
        LEFT JOIN employes emp ON emp.id = e.employe_id
        ORDER BY e.type ASC
    ");
    $engins = $stmt->fetchAll(PDO::FETCH_ASSOC);

} elseif ($roleId === 3) {
    // ✅ Chef de Chantier voit tous les engins de ses chantiers
    $stmt = $pdo->prepare("
        SELECT DISTINCT e.*,
               emp.id        AS employe_id,
               emp.nom       AS employe_nom,
               emp.prenom    AS employe_prenom,
               emp.poste     AS employe_poste
        FROM engins e
        LEFT JOIN employes emp ON emp.id = e.employe_id
        LEFT JOIN affectations a ON a.engin_id = e.id
        LEFT JOIN chantiers c ON a.chantier_id = c.id
        WHERE c.responsable_id = ?
        OR e.employe_id IN (
            SELECT emp2.id FROM employes emp2
            WHERE emp2.utilisateur_id = ?
        )
        ORDER BY e.type ASC
    ");
    $stmt->execute([$user['user_id'], $user['user_id']]);
    $engins = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {
    // ✅ Employé normal : voit UNIQUEMENT l'engin qui lui est assigné
    $stmtEmp = $pdo->prepare("SELECT id FROM employes WHERE utilisateur_id = ?");
    $stmtEmp->execute([$user['user_id']]);
    $employe = $stmtEmp->fetch(PDO::FETCH_ASSOC);

    if (!$employe) {
        echo json_encode([]);
        exit();
    }

    $stmt = $pdo->prepare("
        SELECT e.*,
               emp.id        AS employe_id,
               emp.nom       AS employe_nom,
               emp.prenom    AS employe_prenom,
               emp.poste     AS employe_poste
        FROM engins e
        LEFT JOIN employes emp ON emp.id = e.employe_id
        WHERE e.employe_id = ?
    ");
    $stmt->execute([$employe['id']]);
    $engins = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Forcer les types
foreach ($engins as &$eng) {
    $eng['id']         = (int)$eng['id'];
    $eng['employe_id'] = $eng['employe_id'] ? (int)$eng['employe_id'] : null;
}

echo json_encode($engins);
?>