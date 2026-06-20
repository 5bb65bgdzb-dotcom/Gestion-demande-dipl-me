<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$codAnnee = $_GET['annee'] ?? '';

$where = '';
$params = [];
if ($codAnnee !== '') {
    $where = 'WHERE c.CodAnnee = :annee';
    $params['annee'] = $codAnnee;
}

$stmt = $pdo->prepare(
    "SELECT h.NumPaiement, dr.DateValeur AS DatePaiement, h.NumRecu, h.MontantPaye,
            p.Nom, p.PostNom, p.Prenom, f.LibFrais, an.LibAnnee
     FROM historiquepaiement h
     JOIN dateref dr ON dr.IdDate = h.IdDate
     JOIN demande de ON de.NumDemande = h.NumDemande
     JOIN demandeur d ON d.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = d.NumAct
     LEFT JOIN frais f ON f.CodFrais = h.CodFrais
     LEFT JOIN (SELECT NumDemande, MAX(IdConcerner) AS MaxId FROM concerner1 GROUP BY NumDemande) latest
       ON latest.NumDemande = de.NumDemande
     LEFT JOIN concerner1 c ON c.IdConcerner = latest.MaxId
     LEFT JOIN anneescolaire an ON an.CodAnnee = c.CodAnnee
     $where
     ORDER BY dr.DateValeur, h.NumPaiement"
);
$stmt->execute($params);
$lignes = $stmt->fetchAll();

$totalEncaisse = array_sum(array_column($lignes, 'MontantPaye'));
$annees = $pdo->query('SELECT CodAnnee, LibAnnee FROM anneescolaire ORDER BY LibAnnee')->fetchAll();

$pageTitle = 'Historique des paiements par annee scolaire';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar no-print">
  <form method="get">
    <select name="annee">
      <option value="">Toutes les annees scolaires</option>
      <?php foreach ($annees as $a): ?>
        <option value="<?= $a['CodAnnee'] ?>" <?= (string)$codAnnee === (string)$a['CodAnnee'] ? 'selected' : '' ?>><?= e($a['LibAnnee']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline" type="submit">Filtrer</button>
    <?php if ($codAnnee !== ''): ?><a class="btn btn-muted" href="historique_paiements.php">Reinitialiser</a><?php endif; ?>
  </form>
  <div>
    <button class="btn btn-outline" type="button" onclick="window.print()">Imprimer</button>
    <a class="btn" href="pdf_historique_paiements.php?annee=<?= e($codAnnee) ?>" target="_blank">Telecharger PDF</a>
  </div>
</div>

<div class="card">
  <div class="report-header">
    <h2>Etat de sortie n°3 - Historique des paiements par annee scolaire</h2>
    <p><?= $codAnnee !== '' ? 'Annee scolaire selectionnee' : 'Toutes les annees scolaires' ?></p>
  </div>

  <?php if (empty($lignes)): ?>
    <p class="empty-state">Aucun paiement trouve pour ce critere.</p>
  <?php else: ?>
    <table class="data-table">
      <thead>
        <tr><th>N° paiement</th><th>Date paiement</th><th>N° recu</th><th>Nom demandeur</th><th>Montant paye</th><th>Frais concerne</th><th>Annee scolaire</th></tr>
      </thead>
      <tbody>
        <?php foreach ($lignes as $l): ?>
        <tr>
          <td><?= $l['NumPaiement'] ?></td>
          <td><?= formatDate($l['DatePaiement']) ?></td>
          <td><?= e($l['NumRecu']) ?></td>
          <td><?= e($l['Nom'].' '.$l['PostNom'].' '.$l['Prenom']) ?></td>
          <td><?= formatMontant($l['MontantPaye']) ?></td>
          <td><?= e($l['LibFrais']) ?></td>
          <td><?= e($l['LibAnnee'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="4">Total des montants encaisses</td><td><?= formatMontant($totalEncaisse) ?></td><td colspan="2"></td></tr>
      </tfoot>
    </table>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
