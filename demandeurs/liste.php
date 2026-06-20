<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$pdo = getPDO();

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE p.Nom LIKE :term OR p.PostNom LIKE :term OR p.Prenom LIKE :term OR d.MatriElev = :exact';
    $params['term'] = '%' . $search . '%';
    $params['exact'] = $search;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM demandeur d JOIN personne p ON p.NumAct = d.NumAct $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = (int) max(1, ceil($total / $perPage));

$sql = "SELECT d.MatriElev, p.Nom, p.PostNom, p.Prenom, s.LibSex, q.LibQual, l.LibLieu,
               (SELECT COUNT(*) FROM demande dm WHERE dm.MatriElev = d.MatriElev) AS NbDemandes
        FROM demandeur d
        JOIN personne p ON p.NumAct = d.NumAct
        LEFT JOIN sexe s ON s.CodSex = p.CodSex
        LEFT JOIN qualite q ON q.CodQual = d.CodQual
        LEFT JOIN lieu l ON l.CodLieu = p.CodLieu
        $where
        ORDER BY p.Nom, p.PostNom
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$demandeurs = $stmt->fetchAll();

$pageTitle = 'Demandeurs';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <form method="get">
    <input type="text" name="q" placeholder="Rechercher par nom, postnom, prenom ou matricule" value="<?= e($search) ?>" style="min-width:280px;">
    <button class="btn btn-outline" type="submit">Rechercher</button>
    <?php if ($search !== ''): ?><a class="btn btn-muted" href="liste.php">Reinitialiser</a><?php endif; ?>
  </form>
  <a class="btn" href="ajouter.php">+ Ajouter un demandeur</a>
</div>

<div class="card">
  <?php if (empty($demandeurs)): ?>
    <p class="empty-state">Aucun demandeur trouve.</p>
  <?php else: ?>
  <table class="data-table">
    <thead>
      <tr>
        <th>Matricule</th><th>Nom</th><th>Postnom</th><th>Prenom</th>
        <th>Sexe</th><th>Lieu de naissance</th><th>Qualite</th><th>Demandes</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($demandeurs as $row): ?>
      <tr>
        <td>D<?= str_pad((string)$row['MatriElev'], 5, '0', STR_PAD_LEFT) ?></td>
        <td><?= e($row['Nom']) ?></td>
        <td><?= e($row['PostNom']) ?></td>
        <td><?= e($row['Prenom']) ?></td>
        <td><?= e($row['LibSex']) ?></td>
        <td><?= e($row['LibLieu']) ?></td>
        <td><?= e($row['LibQual']) ?></td>
        <td><?= (int) $row['NbDemandes'] ?></td>
        <td>
          <a class="btn btn-sm btn-outline" href="fiche.php?id=<?= (int)$row['MatriElev'] ?>">Fiche</a>
          <a class="btn btn-sm btn-outline" href="modifier.php?id=<?= (int)$row['MatriElev'] ?>">Modifier</a>
          <a class="btn btn-sm btn-danger" href="supprimer.php?id=<?= (int)$row['MatriElev'] ?>"
             data-confirm="Supprimer ce demandeur ? Cette action est irreversible.">Supprimer</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?= paginationLinks($page, $totalPages, $search !== '' ? ['q' => $search] : []) ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
