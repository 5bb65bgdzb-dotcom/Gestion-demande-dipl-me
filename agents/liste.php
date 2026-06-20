<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_ADMIN]);

$pdo = getPDO();
$search = trim($_GET['q'] ?? '');

$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE p.Nom LIKE :term OR p.Prenom LIKE :term OR a.Login LIKE :term';
    $params['term'] = '%' . $search . '%';
}

$stmt = $pdo->prepare(
    "SELECT a.MatriAg, a.Login, a.Statut, a.Contact, p.Nom, p.PostNom, p.Prenom, f.LibFonct, f.Role
     FROM agent a JOIN personne p ON p.NumAct = a.NumAct JOIN fonction f ON f.CodFonct = a.CodFonct
     $where ORDER BY p.Nom"
);
$stmt->execute($params);
$agents = $stmt->fetchAll();

$pageTitle = 'Agents';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <form method="get">
    <input type="text" name="q" placeholder="Nom, prenom ou identifiant" value="<?= e($search) ?>" style="min-width:240px;">
    <button class="btn btn-outline" type="submit">Rechercher</button>
    <?php if ($search !== ''): ?><a class="btn btn-muted" href="liste.php">Reinitialiser</a><?php endif; ?>
  </form>
  <a class="btn" href="ajouter.php">+ Ajouter un agent</a>
</div>

<div class="card">
  <?php if (empty($agents)): ?>
    <p class="empty-state">Aucun agent trouve.</p>
  <?php else: ?>
  <table class="data-table">
    <thead><tr><th>Matricule</th><th>Nom complet</th><th>Fonction</th><th>Identifiant</th><th>Contact</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($agents as $a): ?>
      <tr>
        <td>AG<?= str_pad((string)$a['MatriAg'], 4, '0', STR_PAD_LEFT) ?></td>
        <td><?= e($a['Nom'].' '.$a['PostNom'].' '.$a['Prenom']) ?></td>
        <td><?= e($a['LibFonct']) ?> <small>(<?= e($a['Role']) ?>)</small></td>
        <td><?= e($a['Login']) ?></td>
        <td><?= e($a['Contact']) ?></td>
        <td><span class="badge <?= $a['Statut']==='Actif' ? 'badge-validee' : 'badge-annulee' ?>"><?= e($a['Statut']) ?></span></td>
        <td>
          <a class="btn btn-sm btn-outline" href="modifier.php?id=<?= $a['MatriAg'] ?>">Modifier</a>
          <a class="btn btn-sm btn-danger" href="supprimer.php?id=<?= $a['MatriAg'] ?>" data-confirm="Supprimer cet agent ?">Supprimer</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
