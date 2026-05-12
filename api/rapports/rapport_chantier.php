<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';
require_once '../../vendor/autoload.php'; // DomPDF

use Dompdf\Dompdf;
use Dompdf\Options;

setCorsHeaders();
verifierToken();

$chantierId = $_GET['id'] ?? null;

if (!$chantierId) {
    http_response_code(400);
    echo json_encode(["erreur" => "ID du chantier manquant"]);
    exit();
}

$pdo = getConnection();

// Récupérer les infos du chantier
$stmt = $pdo->prepare("
    SELECT c.*, CONCAT(u.prenom, ' ', u.nom) as responsable_nom
    FROM chantiers c
    LEFT JOIN utilisateurs u ON c.responsable_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$chantierId]);
$chantier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$chantier) {
    http_response_code(404);
    echo json_encode(["erreur" => "Chantier introuvable"]);
    exit();
}

// Récupérer les tâches du chantier
$stmt2 = $pdo->prepare("
    SELECT t.*, CONCAT(e.prenom, ' ', e.nom) as employe_nom
    FROM taches t
    LEFT JOIN employes e ON t.employe_id = e.id
    WHERE t.chantier_id = ?
    ORDER BY FIELD(t.priorite,'Urgente','Haute','Normale','Basse'), t.date_fin ASC
");
$stmt2->execute([$chantierId]);
$taches = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// Calcul avancement
$total    = count($taches);
$termines = count(array_filter($taches, fn($t) => $t['statut'] === 'Termine'));
$avancement = $total > 0 ? round(($termines / $total) * 100) : 0;
$aujourdhui = date('d/m/Y');

// Couleurs selon statut et priorité
function couleurStatut($s) {
    return match($s) {
        'Termine'        => '#10b981',
        'En cours'       => '#3b82f6',
        'En verification'=> '#f59e0b',
        default          => '#94a3b8'
    };
}
function couleurPriorite($p) {
    return match($p) {
        'Urgente' => '#ef4444',
        'Haute'   => '#f59e0b',
        'Normale' => '#3b82f6',
        default   => '#10b981'
    };
}

// Générer les lignes du tableau des tâches
$lignesTaches = '';
foreach ($taches as $t) {
    $retard = ($t['date_fin'] && $t['date_fin'] < date('Y-m-d') && $t['statut'] !== 'Termine');
    $bgRetard = $retard ? 'background:#fff1f2;' : '';
    $lignesTaches .= "
    <tr style='{$bgRetard}'>
        <td>{$t['titre']}</td>
        <td><span style='background:" . couleurPriorite($t['priorite']) . "22;color:" . couleurPriorite($t['priorite']) . ";padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600'>{$t['priorite']}</span></td>
        <td><span style='background:" . couleurStatut($t['statut']) . "22;color:" . couleurStatut($t['statut']) . ";padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600'>{$t['statut']}</span></td>
        <td>" . ($t['employe_nom'] ?? '—') . "</td>
        <td>" . ($t['date_fin'] ? date('d/m/Y', strtotime($t['date_fin'])) : '—') . "</td>
        <td style='color:" . ($retard ? '#ef4444' : '#10b981') . ";font-weight:600'>" . ($retard ? '⚠ Retard' : '✓ OK') . "</td>
    </tr>";
}

// ─── HTML du PDF ──────────────────────────────────────────────
$html = "
<!DOCTYPE html>
<html>
<head>
<meta charset='UTF-8'>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: DejaVu Sans, sans-serif; color:#1e293b; font-size:13px; }

  .header { background:#1e293b; color:#fff; padding:30px 40px; }
  .header h1 { font-size:22px; margin-bottom:5px; }
  .header p  { color:#94a3b8; font-size:12px; }
  .badge-statut { display:inline-block; padding:4px 14px; border-radius:20px; font-size:11px; font-weight:600; }

  .body { padding:30px 40px; }

  .info-grid { display:table; width:100%; margin-bottom:25px; }
  .info-col  { display:table-cell; width:50%; vertical-align:top; }
  .info-box  { background:#f8fafc; border-radius:8px; padding:15px; border-left:4px solid #f59e0b; }
  .info-box h3 { color:#64748b; font-size:11px; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:8px; }
  .info-box p  { font-size:13px; color:#1e293b; font-weight:600; }

  .avancement-box { background:#f8fafc; border-radius:8px; padding:15px; margin-bottom:25px; }
  .avancement-box h3 { color:#64748b; font-size:11px; text-transform:uppercase; margin-bottom:10px; }
  .progress-bg { background:#e2e8f0; border-radius:6px; height:14px; }
  .progress-fill { background:#f59e0b; border-radius:6px; height:14px; }

  .kpi-grid { display:table; width:100%; margin-bottom:25px; border-spacing:10px; }
  .kpi-cell { display:table-cell; width:25%; text-align:center; background:#f8fafc; border-radius:8px; padding:15px 10px; }
  .kpi-val  { font-size:24px; font-weight:700; }
  .kpi-lbl  { font-size:11px; color:#64748b; margin-top:3px; }

  h2 { font-size:15px; color:#1e293b; margin-bottom:12px; padding-bottom:6px; border-bottom:2px solid #f59e0b; }

  table { width:100%; border-collapse:collapse; font-size:12px; }
  thead tr { background:#1e293b; color:#fff; }
  thead th { padding:9px 10px; text-align:left; font-weight:600; font-size:11px; }
  tbody tr { border-bottom:1px solid #f1f5f9; }
  tbody tr:nth-child(even) { background:#f8fafc; }
  tbody td { padding:9px 10px; }

  .footer { margin-top:30px; padding-top:15px; border-top:1px solid #e2e8f0; text-align:center; color:#94a3b8; font-size:11px; }
</style>
</head>
<body>

<!-- En-tête -->
<div class='header'>
  <h1>🏗 Rapport de Chantier</h1>
  <p>Généré le {$aujourdhui} &nbsp;|&nbsp; Document confidentiel</p>
</div>

<div class='body'>

  <!-- Infos chantier -->
  <div class='info-grid'>
    <div class='info-col' style='padding-right:10px'>
      <div class='info-box'>
        <h3>Chantier</h3>
        <p>{$chantier['nom']}</p>
        <p style='font-weight:400;color:#64748b;font-size:12px;margin-top:4px'>📍 " . ($chantier['localisation'] ?? 'Non définie') . "</p>
      </div>
    </div>
    <div class='info-col' style='padding-left:10px'>
      <div class='info-box'>
        <h3>Responsable &amp; Statut</h3>
        <p>{$chantier['responsable_nom']}</p>
        <span class='badge-statut' style='background:" . couleurStatut($chantier['statut']) . "22;color:" . couleurStatut($chantier['statut']) . ";margin-top:6px'>{$chantier['statut']}</span>
      </div>
    </div>
  </div>

  <!-- Avancement -->
  <div class='avancement-box'>
    <h3>Avancement global — {$avancement}%</h3>
    <div class='progress-bg'>
      <div class='progress-fill' style='width:{$avancement}%'></div>
    </div>
  </div>

  <!-- KPI -->
  <div class='kpi-grid'>
    <div class='kpi-cell'>
      <div class='kpi-val' style='color:#3b82f6'>{$total}</div>
      <div class='kpi-lbl'>Total tâches</div>
    </div>
    <div class='kpi-cell'>
      <div class='kpi-val' style='color:#10b981'>{$termines}</div>
      <div class='kpi-lbl'>Terminées</div>
    </div>
    <div class='kpi-cell'>
      <div class='kpi-val' style='color:#f59e0b'>" . count(array_filter($taches, fn($t) => $t['statut'] === 'En cours')) . "</div>
      <div class='kpi-lbl'>En cours</div>
    </div>
    <div class='kpi-cell'>
      <div class='kpi-val' style='color:#ef4444'>" . count(array_filter($taches, fn($t) => $t['date_fin'] && $t['date_fin'] < date('Y-m-d') && $t['statut'] !== 'Termine')) . "</div>
      <div class='kpi-lbl'>En retard</div>
    </div>
  </div>

  <!-- Tableau des tâches -->
  <h2>Détail des tâches</h2>
  <table>
    <thead>
      <tr>
        <th>Tâche</th>
        <th>Priorité</th>
        <th>Statut</th>
        <th>Assigné à</th>
        <th>Date limite</th>
        <th>État</th>
      </tr>
    </thead>
    <tbody>
      {$lignesTaches}
    </tbody>
  </table>

  <div class='footer'>
    Rapport généré automatiquement — Application de Gestion des Chantiers — {$aujourdhui}
  </div>

</div>
</body>
</html>";

// ─── Générer le PDF avec DomPDF ───────────────────────────────
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape'); // Paysage pour le tableau
$dompdf->render();

// Envoyer le PDF au navigateur
$nomFichier = "rapport_chantier_" . $chantierId . "_" . date('Ymd') . ".pdf";
$dompdf->stream($nomFichier, ["Attachment" => true]); // true = télécharger, false = afficher
?>