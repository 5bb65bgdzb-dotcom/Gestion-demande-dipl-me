<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$codQual = $_GET['qualite'] ?? '';

$where = '';
$params = [];
if ($codQual !== '') {
    $where = 'WHERE q.CodQual = :qual';
    $params['qual'] = $codQual;
}

$stmt = $pdo->prepare(
    "SELECT q.CodQual, q.LibQual, d.MatriElev, p.Nom, p.PostNom, p.Prenom, s.LibSex, p.Telephone, a.LibAdresse
     FROM demandeur d
     JOIN personne p ON p.NumAct = d.NumAct
     JOIN qualite q ON q.CodQual = d.CodQual
     LEFT JOIN sexe s ON s.CodSex = p.CodSex
     LEFT JOIN adresse a ON a.IdAdresse = p.IdAdresse
     $where
     ORDER BY q.LibQual, p.Nom, p.PostNom"
);
$stmt->execute($params);
$lignes = $stmt->fetchAll();

$groupes = [];
foreach ($lignes as $l) {
    $groupes[$l['CodQual']]['libelle'] = $l['LibQual'];
    $groupes[$l['CodQual']]['rows'][] = $l;
}

$qualites = $pdo->query('SELECT CodQual, LibQual FROM qualite ORDER BY LibQual')->fetchAll();

$pageTitle = 'Liste des demandeurs par qualite';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar no-print">
  <form method="get">
    <select name="qualite">
      <option value="">Toutes les qualites</option>
      <?php foreach ($qualites as $q): ?>
        <option value="<?= $q['CodQual'] ?>" <?= (string)$codQual === (string)$q['CodQual'] ? 'selected' : '' ?>><?= e($q['LibQual']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline" type="submit">Filtrer</button>
    <?php if ($codQual !== ''): ?><a class="btn btn-muted" href="liste_demandeurs_qualite.php">Reinitialiser</a><?php endif; ?>
  </form>
  <div>
    <button class="btn btn-outline" type="button" onclick="window.print()">Imprimer</button>
    <a class="btn" href="pdf_liste_demandeurs_qualite.php?qualite=<?= e($codQual) ?>" target="_blank">Telecharger PDF</a>
  </div>
</div>

<div class="card">
  <div class="report-header">
    <h2>Etat de sortie n°4 - Liste des demandeurs par qualite</h2>
  </div>

  <?php if (empty($groupes)): ?>
    <p class="empty-state">Aucun demandeur trouve.</p>
  <?php else: ?>
    <?php foreach ($groupes as $codQ => $groupe): ?>
      <p style="margin-bottom:4px;"><strong>Code qualite :</strong> <?= e((string) $codQ) ?> &nbsp;&nbsp;
         <strong>Libelle qualite :</strong> <?= e($groupe['libelle']) ?></p>
      <table class="data-table" style="margin-bottom:18px;">
        <thead>
          <tr><th>N° demandeur</th><th>Nom demandeur</th><th>Postnom</th><th>Prenom</th><th>Sexe</th><th>Telephone</th><th>Adresse</th></tr>
        </thead>
        <tbody>
          <?php foreach ($groupe['rows'] as $r): ?>
          <tr>
            <td>D<?= str_pad((string)$r['MatriElev'], 5, '0', STR_PAD_LEFT) ?></td>
            <td><?= e($r['Nom']) ?></td>
            <td><?= e($r['PostNom']) ?></td>
            <td><?= e($r['Prenom']) ?></td>
            <td><?= e($r['LibSex']) ?></td>
            <td><?= e($r['Telephone'] ?: '-') ?></td>
            <td><?= e($r['LibAdresse'] ?: '-') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="6">Nombre total demandeur/qualite</td><td><?= count($groupe['rows']) ?></td></tr>
        </tfoot>
      </table>
    <?php endforeach; ?>
    <div class="card" style="background:#f1f5f9;">
      <strong>Total general : <?= count($lignes) ?> demandeur(s)</strong>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
