<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_CAISSE]);

$pdo = getPDO();

$search  = trim($_GET['q'] ?? '');
$dateDebut = $_GET['debut'] ?? '';
$dateFin   = $_GET['fin'] ?? '';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$conditions = [];
$params = [];
if ($search !== '') {
    $conditions[] = '(h.NumRecu LIKE :term OR de.NumeroDemande LIKE :term OR p.Nom LIKE :term)';
    $params['term'] = '%' . $search . '%';
}
if ($dateDebut !== '') {
    $conditions[] = 'dr.DateValeur >= :debut';
    $params['debut'] = $dateDebut;
}
if ($dateFin !== '') {
    $conditions[] = 'dr.DateValeur <= :fin';
    $params['fin'] = $dateFin;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$base = "FROM historiquepaiement h
         JOIN demande de ON de.NumDemande = h.NumDemande
         JOIN demandeur d ON d.MatriElev = de.MatriElev
         JOIN personne p ON p.NumAct = d.NumAct
         LEFT JOIN frais f ON f.CodFrais = h.CodFrais
         LEFT JOIN dateref dr ON dr.IdDate = h.IdDate
         $where";

$countStmt = $pdo->prepare("SELECT COUNT(*) $base");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = (int) max(1, ceil($total / $perPage));

$stmt = $pdo->prepare(
    "SELECT h.*, de.NumeroDemande, f.LibFrais, p.Nom, p.PostNom, p.Prenom, dr.DateValeur
     $base ORDER BY h.NumPaiement DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$paiements = $stmt->fetchAll();

$sumStmt = $pdo->prepare("SELECT COALESCE(SUM(h.MontantPaye),0) $base");
$sumStmt->execute($params);
$sommeTotale = (float) $sumStmt->fetchColumn();

$pageTitle = 'Paiements';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <form method="get">
    <input type="text" name="q" placeholder="N° recu, demande ou nom" value="<?= e($search) ?>" style="min-width:220px;">
    <input type="date" name="debut" value="<?= e($dateDebut) ?>">
    <input type="date" name="fin" value="<?= e($dateFin) ?>">
    <button class="btn btn-outline" type="submit">Filtrer</button>
    <?php if ($search !== '' || $dateDebut !== '' || $dateFin !== ''): ?><a class="btn btn-muted" href="liste.php">Reinitialiser</a><?php endif; ?>
  </form>
  <a class="btn" href="ajouter.php">+ Enregistrer un paiement</a>
</div>

<div class="card">
  <?php if (empty($paiements)): ?>
    <p class="empty-state">Aucun paiement trouve.</p>
  <?php else: ?>
  <table class="data-table">
    <thead><tr><th>N° recu</th><th>Demande</th><th>Demandeur</th><th>Frais</th><th>Montant</th><th>Mode</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($paiements as $row): ?>
      <tr>
        <td><?= e($row['NumRecu']) ?></td>
        <td><?= e($row['NumeroDemande']) ?></td>
        <td><?= e($row['Nom'].' '.$row['PostNom'].' '.$row['Prenom']) ?></td>
        <td><?= e($row['LibFrais']) ?></td>
        <td><?= formatMontant($row['MontantPaye']) ?></td>
        <td><?= e($row['ModePaiement']) ?></td>
        <td><?= formatDate($row['DateValeur']) ?></td>
        <td>
          <a class="btn btn-sm btn-outline" href="recu_pdf.php?id=<?= $row['NumPaiement'] ?>" target="_blank">Recu PDF</a>
          <a class="btn btn-sm btn-outline" href="modifier.php?id=<?= $row['NumPaiement'] ?>">Modifier</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="4">Total de la selection</td><td><?= formatMontant($sommeTotale) ?></td><td colspan="3"></td></tr></tfoot>
  </table>
  <?= paginationLinks($page, $totalPages, array_filter(['q' => $search, 'debut' => $dateDebut, 'fin' => $dateFin])) ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
