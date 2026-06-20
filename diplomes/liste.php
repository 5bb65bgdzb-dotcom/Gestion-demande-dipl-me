<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_VERIFICATION]);

$pdo = getPDO();

$search = trim($_GET['q'] ?? '');
$etat   = $_GET['etat'] ?? '';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$conditions = [];
$params = [];
if ($search !== '') {
    $conditions[] = '(di.CodeCandidat LIKE :term OR di.NomBenef LIKE :term OR di.PostNomBenef LIKE :term OR di.PrenomBenef LIKE :term)';
    $params['term'] = '%' . $search . '%';
}
if ($etat !== '') {
    $conditions[] = 'di.EtatDiplome = :etat';
    $params['etat'] = $etat;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM diplome di $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = (int) max(1, ceil($total / $perPage));

$stmt = $pdo->prepare(
    "SELECT di.*, c.LibClas, a.LibAnnee
     FROM diplome di
     LEFT JOIN classe c ON c.CodClas = di.CodClas
     LEFT JOIN anneescolaire a ON a.CodAnnee = di.CodAnnee
     $where
     ORDER BY di.NumDiplome DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$diplomes = $stmt->fetchAll();

$pageTitle = 'Diplomes';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <form method="get">
    <input type="text" name="q" placeholder="Code candidat ou nom du beneficiaire" value="<?= e($search) ?>" style="min-width:260px;">
    <select name="etat">
      <option value="">Tous les etats</option>
      <?php foreach (['Disponible', 'Retire', 'Indisponible'] as $s): ?>
        <option value="<?= $s ?>" <?= $etat === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline" type="submit">Filtrer</button>
    <?php if ($search !== '' || $etat !== ''): ?><a class="btn btn-muted" href="liste.php">Reinitialiser</a><?php endif; ?>
  </form>
  <a class="btn" href="ajouter.php">+ Ajouter un diplome</a>
</div>

<div class="card">
  <?php if (empty($diplomes)): ?>
    <p class="empty-state">Aucun diplome trouve.</p>
  <?php else: ?>
  <table class="data-table">
    <thead><tr><th>N°</th><th>Candidat</th><th>Beneficiaire</th><th>Option</th><th>Section</th><th>Mention</th><th>Classe</th><th>Annee</th><th>Etat</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($diplomes as $d): ?>
      <tr>
        <td><?= $d['NumDiplome'] ?></td>
        <td><?= e($d['CodeCandidat']) ?></td>
        <td><?= e($d['NomBenef'].' '.$d['PostNomBenef'].' '.$d['PrenomBenef']) ?></td>
        <td><?= e($d['OptionEtude']) ?></td>
        <td><?= e($d['SectionEtude']) ?></td>
        <td><?= e($d['Mention']) ?></td>
        <td><?= e($d['LibClas'] ?? '-') ?></td>
        <td><?= e($d['LibAnnee'] ?? $d['AnneeObtention']) ?></td>
        <td><span class="badge badge-<?= strtolower($d['EtatDiplome']) ?>"><?= e($d['EtatDiplome']) ?></span></td>
        <td>
          <a class="btn btn-sm btn-outline" href="fiche.php?id=<?= $d['NumDiplome'] ?>">Etat</a>
          <a class="btn btn-sm btn-outline" href="modifier.php?id=<?= $d['NumDiplome'] ?>">Modifier</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?= paginationLinks($page, $totalPages, array_filter(['q' => $search, 'etat' => $etat])) ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
