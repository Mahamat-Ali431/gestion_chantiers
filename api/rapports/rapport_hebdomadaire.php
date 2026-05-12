<?php
require_once '../../config/database.php';
require_once '../../middleware/auth.php';
require_once '../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

setCorsHeaders();
verifierToken();

$pdo = getConnection();

$debutSemaine = date('Y-m-d', strtotime('monday this week'));
$finSemaine   = date('Y-m-d', strtotime('sunday this week'));

$stmt = $pdo->prepare("
    SELECT t.*, 
           c.nom as chantier_nom,
           CONCAT(e.prenom, ' ', e.nom) as employe_nom
    FROM taches t
    JOIN chantiers c ON t.chantier_id = c.id
    LEFT JOIN employes e ON t.employe_id = e.id
    WHERE t.date_fin BETWEEN ? AND ?
    ORDER BY t.date_fin ASC
");
$stmt->execute([$debutSemaine, $finSemaine]);
$taches = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(statut = 'Termine') as terminees,
        SUM(statut = 'En cours') as en_cours,
        SUM(date_fin < CURDATE() AND statut != 'Termine') as en_retard
    FROM taches
")->fetch(PDO::FETCH_ASSOC);

$aujourdhui   = date('d/m/Y');
$semaineLabel = date('d/m', strtotime($debutSemaine)) . ' - ' . date('d/m/Y', strtotime($finSemaine));

$lignes = '';
foreach ($taches as $t) {
    $retard  = $t['date_fin'] < date('Y-m-d') && $t['statut'] !== 'Termine';
    $bgColor = $retard ? "background:#fff1f2;" : "";

    if ($t['priorite'] === 'Urgente') {
        $prioriteStyle = 'background:#fee2e2;color:#dc2626';
    } elseif ($t['priorite'] === 'Haute') {
        $prioriteStyle = 'background:#fef3c7;color:#d97706';
    } else {
        $prioriteStyle = 'background:#dbeafe;color:#2563eb';
    }

    if ($t['statut'] === 'Termine') {
        $statutStyle = 'background:#d1fae5;color:#059669';
    } elseif ($t['statut'] === 'En cours') {
        $statutStyle = 'background:#dbeafe;color:#2563eb';
    } else {
        $statutStyle = 'background:#f1f5f9;color:#64748b';
    }

    $dateFormatee = date('d/m/Y', strtotime($t['date_fin']));
    $employe = $t['employe_nom'] ? $t['employe_nom'] : '-';

    $lignes .= "
    <tr style='{$bgColor}'>
        <td><strong>{$t['titre']}</strong></td>
        <td>{$t['chantier_nom']}</td>
        <td>{$employe}</td>
        <td><span style='{$prioriteStyle};padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600'>{$t['priorite']}</span></td>
        <td><span style='{$statutStyle};padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600'>{$t['statut']}</span></td>
        <td style='color:" . ($retard ? '#dc2626' : '#1e293b') . ";font-weight:" . ($retard ? '700' : '400') . "'>{$dateFormatee}</td>
    </tr>";
}

$tableauTaches = '';
if (empty($taches)) {
    $tableauTaches = "<p style='color:#64748b;text-align:center;padding:20px'>Aucune tache cette semaine.</p>";
} else {
    $tableauTaches = "
    <table>
        <thead><tr>
            <th>Tache</th>
            <th>Chantier</th>
            <th>Employe</th>
            <th>Priorite</th>
            <th>Statut</th>
            <th>Date limite</th>
        </tr></thead>
        <tbody>{$lignes}</tbody>
    </table>";
}

$html = "
<!DOCTYPE html>
<html>
<head>
<meta charset='UTF-8'>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: DejaVu Sans, sans-serif; color:#1e293b; font-size:13px; }
  .header { background:#1e293b; color:#fff; padding:30px 40px; }
  .header h1 { font-size:20px; }
  .header p  { color:#94a3b8; font-size:12px; margin-top:5px; }
  .body { padding:30px 40px; }
  .kpi-grid { display:table; width:100%; margin-bottom:25px; }
  .kpi-cell { display:table-cell; width:25%; text-align:center; background:#f8fafc; border-radius:8px; padding:15px; }
  .kpi-val  { font-size:28px; font-weight:700; }
  .kpi-lbl  { font-size:11px; color:#64748b; margin-top:4px; }
  h2 { font-size:15px; margin-bottom:12px; padding-bottom:6px; border-bottom:2px solid #f59e0b; }
  table { width:100%; border-collapse:collapse; font-size:12px; }
  thead tr { background:#1e293b; color:#fff; }
  thead th { padding:9px 10px; text-align:left; font-size:11px; }
  tbody tr { border-bottom:1px solid #f1f5f9; }
  tbody tr:nth-child(even) { background:#f8fafc; }
  tbody td { padding:9px 10px; }
  .footer { margin-top:30px; text-align:center; color:#94a3b8; font-size:11px; border-top:1px solid #e2e8f0; padding-top:15px; }
</style>
</head>
<body>
<div class='header'>
  <h1>Rapport Hebdomadaire</h1>
  <p>Semaine du {$semaineLabel} | Genere le {$aujourdhui}</p>
</div>
<div class='body'>
  <div class='kpi-grid'>
    <div class='kpi-cell'><div class='kpi-val' style='color:#3b82f6'>{$stats['total']}</div><div class='kpi-lbl'>Total taches</div></div>
    <div class='kpi-cell'><div class='kpi-val' style='color:#10b981'>{$stats['terminees']}</div><div class='kpi-lbl'>Terminees</div></div>
    <div class='kpi-cell'><div class='kpi-val' style='color:#f59e0b'>{$stats['en_cours']}</div><div class='kpi-lbl'>En cours</div></div>
    <div class='kpi-cell'><div class='kpi-val' style='color:#ef4444'>{$stats['en_retard']}</div><div class='kpi-lbl'>En retard</div></div>
  </div>
  <h2>Taches de la semaine</h2>
  {$tableauTaches}
  <div class='footer'>Rapport Hebdomadaire - Application de Gestion des Chantiers - {$aujourdhui}</div>
</div>
</body>
</html>";

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("rapport_hebdomadaire_" . date('Ymd') . ".pdf", ["Attachment" => true]);
?>