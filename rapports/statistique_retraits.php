<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$dateDebut = $_GET['debut'] ?? '';
$dateFin   = $_GET['fin'] ?? '';

$conditions = [];
$params = [];
if ($dateDebut !== '') { $conditions[] = 'dr.DateValeur >= :debut'; $params['debut'] = $dateDebut; }
if ($dateFin !== '')   { $conditions[] = 'dr.DateValeur <= :fin';   $params['fin'] = $dateFin; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$stmt = $pdo->prepare(
    "SELECT dr.DateValeur AS DateRetrait, di.NumDiplome, di.NomBenef, di.PostNomBenef, di.PrenomBenef,
            di.OptionEtude, di.SectionEtude, di.Mention
     FROM retrait r
     JOIN dateref dr ON dr.IdDate = r.IdDate
     JOIN demande de ON de.NumDemande = r.NumDemande
     JOIN (SELECT NumDemande, MAX(IdConcerner) AS MaxId FROM concerner1 GROUP BY NumDemande) latest
       ON latest.NumDemande = de.NumDemande
     JOIN concerner1 c ON c.IdConcerner = latest.MaxId
     JOIN diplome di ON di.NumDiplome = c.NumDiplome
     $where
     ORDER BY dr.DateValeur, di.NumDiplome"
);
$stmt->execute($params);
$lignes = $stmt->fetchAll();

$pageTitle = 'Statistique des diplomes retires';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar no-print">
  <form method="get">
    <label>Du <input type="date" name="debut" value="<?= e($dateDebut) ?>"></label>
    <label>Au <input type="date" name="fin" value="<?= e($dateFin) ?>"></label>
    <button class="btn btn-outline" type="submit">Filtrer</button>
    <?php if ($dateDebut !== '' || $dateFin !== ''): ?><a class="btn btn-muted" href="statistique_retraits.php">Reinitialiser</a><?php endif; ?>
  </form>
  <div>
    <button class="btn btn-outline" type="button" onclick="window.print()">Imprimer</button>
    <a class="btn" href="pdf_statistique_retraits.php?<?= http_build_query(['debut' => $dateDebut, 'fin' => $dateFin]) ?>" target="_blank">Telecharger PDF</a>
  </div>
</div>

<div class="card">
  <div class="report-header">
    <h2>Etat de sortie n°2 - Statistique des diplomes retires</h2>
    <p><?= $dateDebut || $dateFin ? 'Periode : ' . ($dateDebut ? formatDate($dateDebut) : '...') . ' au ' . ($dateFin ? formatDate($dateFin) : '...') : 'Toutes periodes' ?></p>
  </div>

  <?php if (empty($lignes)): ?>
    <p class="empty-state">Aucun diplome retire pour cette periode.</p>
  <?php else: ?>
    <table class="data-table">
      <thead>
        <tr><th>Date retrait</th><th>N° diplome</th><th>Nom du beneficiaire</th><th>Option</th><th>Section</th><th>Mention</th></tr>
      </thead>
      <tbody>
        <?php foreach ($lignes as $l): ?>
        <tr>
          <td><?= formatDate($l['DateRetrait']) ?></td>
          <td><?= $l['NumDiplome'] ?></td>
          <td><?= e($l['NomBenef'].' '.$l['PostNomBenef'].' '.$l['PrenomBenef']) ?></td>
          <td><?= e($l['OptionEtude']) ?></td>
          <td><?= e($l['SectionEtude']) ?></td>
          <td><?= e($l['Mention']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="5">Total des diplomes retires</td><td><?= count($lignes) ?></td></tr>
      </tfoot>
    </table>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
