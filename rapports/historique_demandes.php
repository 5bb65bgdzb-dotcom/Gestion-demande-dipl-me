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
    "SELECT de.NumDemande, de.NumeroDemande, de.TypeDemande, de.StatutDemande, dr.DateValeur,
            p.Nom, p.PostNom, p.Prenom
     FROM demande de
     JOIN dateref dr ON dr.IdDate = de.IdDate
     JOIN demandeur d ON d.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = d.NumAct
     $where
     ORDER BY dr.DateValeur, de.NumDemande"
);
$stmt->execute($params);
$lignes = $stmt->fetchAll();

// Regroupement par date pour afficher le total des demandes par date.
$groupes = [];
foreach ($lignes as $l) {
    $groupes[$l['DateValeur']][] = $l;
}

$pageTitle = 'Historique des demandes par date';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar no-print">
  <form method="get">
    <label>Du <input type="date" name="debut" value="<?= e($dateDebut) ?>"></label>
    <label>Au <input type="date" name="fin" value="<?= e($dateFin) ?>"></label>
    <button class="btn btn-outline" type="submit">Filtrer</button>
    <?php if ($dateDebut !== '' || $dateFin !== ''): ?><a class="btn btn-muted" href="historique_demandes.php">Reinitialiser</a><?php endif; ?>
  </form>
  <div>
    <button class="btn btn-outline" type="button" onclick="window.print()">Imprimer</button>
    <a class="btn" href="pdf_historique_demandes.php?<?= http_build_query(['debut' => $dateDebut, 'fin' => $dateFin]) ?>" target="_blank">Telecharger PDF</a>
  </div>
</div>

<div class="card">
  <div class="report-header">
    <h2>Etat de sortie n°1 - Historique des demandes par date</h2>
    <p><?= $dateDebut || $dateFin ? 'Periode : ' . ($dateDebut ? formatDate($dateDebut) : '...') . ' au ' . ($dateFin ? formatDate($dateFin) : '...') : 'Toutes periodes' ?></p>
  </div>

  <?php if (empty($lignes)): ?>
    <p class="empty-state">Aucune demande trouvee pour cette periode.</p>
  <?php else: ?>
    <table class="data-table">
      <thead>
        <tr><th>N° demande</th><th>Date demande</th><th>Type</th><th>Statut</th><th>Nom</th><th>Postnom</th><th>Prenom</th></tr>
      </thead>
      <tbody>
        <?php foreach ($groupes as $date => $demandesDuJour): ?>
          <?php foreach ($demandesDuJour as $l): ?>
          <tr>
            <td><?= e($l['NumeroDemande']) ?></td>
            <td><?= formatDate($l['DateValeur']) ?></td>
            <td><?= e($l['TypeDemande']) ?></td>
            <td><?= e($l['StatutDemande']) ?></td>
            <td><?= e($l['Nom']) ?></td>
            <td><?= e($l['PostNom']) ?></td>
            <td><?= e($l['Prenom']) ?></td>
          </tr>
          <?php endforeach; ?>
          <tr style="background:#f1f5f9;font-weight:600;">
            <td colspan="6">Total des demandes au <?= formatDate($date) ?></td>
            <td><?= count($demandesDuJour) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="6">Total general des demandes</td><td><?= count($lignes) ?></td></tr>
      </tfoot>
    </table>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
