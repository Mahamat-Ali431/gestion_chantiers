<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';

setCorsHeaders();
verifierToken();

$id = $_GET['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode(["erreur" => "ID manquant"]);
    exit();
}

$pdo = getConnection();

$stmt = $pdo->prepare("
    SELECT c.*, 
           CONCAT(u.prenom, ' ', u.nom) as responsable_nom
    FROM chantiers c
    LEFT JOIN utilisateurs u ON c.responsable_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$chantier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$chantier) {
    http_response_code(404);
    echo json_encode(["erreur" => "Chantier introuvable"]);
    exit();
}

echo json_encode($chantier);
?>