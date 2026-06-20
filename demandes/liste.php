<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET, ROLE_VERIFICATION]);

$pdo = getPDO();

$search  = trim($_GET['q'] ?? '');
$statut  = $_GET['statut'] ?? '';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$conditions = [];
$params = [];
if ($search !== '') {
    $conditions[] = '(de.NumeroDemande LIKE :term OR p.Nom LIKE :term OR p.Prenom LIKE :term)';
    $params['term'] = '%' . $search . '%';
}
if ($statut !== '') {
    $conditions[] = 'de.StatutDemande = :statut';
    $params['statut'] = $statut;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$base = "FROM demande de
         JOIN demandeur d ON d.MatriElev = de.MatriElev
         JOIN personne p ON p.NumAct = d.NumAct
         $where";

$countStmt = $pdo->prepare("SELECT COUNT(*) $base");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = (int) max(1, ceil($total / $perPage));

$stmt = $pdo->prepare(
    "SELECT de.NumDemande, de.NumeroDemande, de.TypeDemande, de.StatutDemande, de.DateCreation,
            p.Nom, p.PostNom, p.Prenom
     $base
     ORDER BY de.NumDemande DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$demandes = $stmt->fetchAll();

$badgeClass = [
    'En attente' => 'badge-attente', 'Validee' => 'badge-validee',
    'Rejetee' => 'badge-rejetee', 'Annulee' => 'badge-annulee',
];

$pageTitle = 'Demandes';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <form method="get">
    <input type="text" name="q" placeholder="N° demande ou nom du demandeur" value="<?= e($search) ?>" style="min-width:240px;">
    <select name="statut">
      <option value="">Tous les statuts</option>
      <?php foreach (['En attente', 'Validee', 'Rejetee', 'Annulee'] as $s): ?>
        <option value="<?= $s ?>" <?= $statut === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline" type="submit">Filtrer</button>
    <?php if ($search !== '' || $statut !== ''): ?><a class="btn btn-muted" href="liste.php">Reinitialiser</a><?php endif; ?>
  </form>
  <?php if (hasRole([ROLE_GUICHET])): ?><a class="btn" href="ajouter.php">+ Nouvelle demande</a><?php endif; ?>
</div>

<div class="card">
  <?php if (empty($demandes)): ?>
    <p class="empty-state">Aucune demande trouvee.</p>
  <?php else: ?>
  <table class="data-table">
    <thead><tr><th>N° demande</th><th>Demandeur</th><th>Type</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($demandes as $row): ?>
      <tr>
        <td><?= e($row['NumeroDemande'] ?? ('#' . $row['NumDemande'])) ?></td>
        <td><?= e($row['Nom'] . ' ' . $row['PostNom'] . ' ' . $row['Prenom']) ?></td>
        <td><?= e($row['TypeDemande']) ?></td>
        <td><span class="badge <?= $badgeClass[$row['StatutDemande']] ?? '' ?>"><?= e($row['StatutDemande']) ?></span></td>
        <td><?= formatDate($row['DateCreation']) ?></td>
        <td><a class="btn btn-sm btn-outline" href="fiche.php?id=<?= $row['NumDemande'] ?>">Etat d'avancement</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?= paginationLinks($page, $totalPages, array_filter(['q' => $search, 'statut' => $statut])) ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
