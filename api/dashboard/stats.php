<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
$user = verifierToken();

$pdo    = getConnection();
$roleId = (int)$user['role_id'];

// Chantiers
$chantiers = $pdo->query("
    SELECT statut, COUNT(*) as total FROM chantiers GROUP BY statut
")->fetchAll(PDO::FETCH_ASSOC);

$chantiersActifs = (int)$pdo->query("
    SELECT COUNT(*) FROM chantiers WHERE statut = 'En cours'
")->fetchColumn();

// Tâches
$taches = $pdo->query("
    SELECT statut, COUNT(*) as total FROM taches GROUP BY statut
")->fetchAll(PDO::FETCH_ASSOC);

$tachesEnCours = (int)$pdo->query("
    SELECT COUNT(*) FROM taches WHERE statut = 'En cours'
")->fetchColumn();

// Retards
$retards = $pdo->query("
    SELECT t.titre, t.date_fin, c.nom as chantier,
           CONCAT(e.prenom, ' ', e.nom) as employe
    FROM taches t
    JOIN chantiers c ON t.chantier_id = c.id
    LEFT JOIN employes e ON t.employe_id = e.id
    WHERE t.date_fin < CURDATE()
    AND t.statut != 'Termine'
    ORDER BY t.date_fin ASC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Employés
$nb_employes = null;
if (in_array($roleId, [1, 2, 5])) {
    $nb_employes = (int)$pdo->query("SELECT COUNT(*) FROM employes")->fetchColumn();
}

// ✅ Stats engins (Admin, RH uniquement)
$engins_stats = null;
if (in_array($roleId, [1, 5])) {
    $engins_stats = $pdo->query("
        SELECT
            e.id, e.type, e.marque, e.immatriculation, e.etat,
            CONCAT(emp.prenom, ' ', emp.nom) AS employe_nom,
            emp.poste AS employe_poste
        FROM engins e
        LEFT JOIN employes emp ON emp.id = e.employe_id
        ORDER BY e.etat ASC, e.type ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode([
    "chantiers"        => $chantiers,
    "chantiers_actifs" => $chantiersActifs,
    "taches"           => $taches,
    "taches_en_cours"  => $tachesEnCours,
    "retards"          => $retards,
    "nb_employes"      => $nb_employes,
    "engins_stats"     => $engins_stats,    // ✅ nouveau
]);
?>