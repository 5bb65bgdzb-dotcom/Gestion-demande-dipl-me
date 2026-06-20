<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_RETRAIT]);

$pdo = getPDO();

$dateDebut = $_GET['debut'] ?? '';
$dateFin   = $_GET['fin'] ?? '';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$conditions = [];
$params = [];
if ($dateDebut !== '') { $conditions[] = 'dr.DateValeur >= :debut'; $params['debut'] = $dateDebut; }
if ($dateFin !== '')   { $conditions[] = 'dr.DateValeur <= :fin';   $params['fin'] = $dateFin; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$base = "FROM retrait r
         JOIN demande de ON de.NumDemande = r.NumDemande
         JOIN demandeur d ON d.MatriElev = de.MatriElev
         JOIN personne p ON p.NumAct = d.NumAct
         LEFT JOIN dateref dr ON dr.IdDate = r.IdDate
         LEFT JOIN concerner1 c ON c.NumDemande = de.NumDemande
         LEFT JOIN diplome di ON di.NumDiplome = c.NumDiplome
         $where";

$countStmt = $pdo->prepare("SELECT COUNT(DISTINCT r.NumRetrait) $base");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = (int) max(1, ceil($total / $perPage));

$stmt = $pdo->prepare(
    "SELECT DISTINCT r.NumRetrait, r.ModeRetrait, r.NomRetirant, dr.DateValeur, de.NumeroDemande,
            p.Nom, p.PostNom, p.Prenom, di.NumDiplome, di.CodeCandidat
     $base ORDER BY r.NumRetrait DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$retraits = $stmt->fetchAll();

$pageTitle = 'Historique des retraits';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <form method="get">
    <input type="date" name="debut" value="<?= e($dateDebut) ?>">
    <input type="date" name="fin" value="<?= e($dateFin) ?>">
    <button class="btn btn-outline" type="submit">Filtrer</button>
    <?php if ($dateDebut !== '' || $dateFin !== ''): ?><a class="btn btn-muted" href="liste.php">Reinitialiser</a><?php endif; ?>
  </form>
  <a class="btn" href="ajouter.php">+ Enregistrer un retrait</a>
</div>

<div class="card">
  <?php if (empty($retraits)): ?>
    <p class="empty-state">Aucun retrait enregistre.</p>
  <?php else: ?>
  <table class="data-table">
    <thead><tr><th>N°</th><th>Demande</th><th>Diplome</th><th>Beneficiaire</th><th>Retire par</th><th>Mode</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($retraits as $row): ?>
      <tr>
        <td><?= $row['NumRetrait'] ?></td>
        <td><?= e($row['NumeroDemande']) ?></td>
        <td><?= e($row['NumDiplome'] . ' (' . $row['CodeCandidat'] . ')') ?></td>
        <td><?= e($row['Nom'].' '.$row['PostNom'].' '.$row['Prenom']) ?></td>
        <td><?= e($row['NomRetirant']) ?></td>
        <td><?= e($row['ModeRetrait']) ?></td>
        <td><?= formatDate($row['DateValeur']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="7">Total des retraits affiches : <?= count($retraits) ?> / <?= $total ?></td></tr></tfoot>
  </table>
  <?= paginationLinks($page, $totalPages, array_filter(['debut' => $dateDebut, 'fin' => $dateFin])) ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
