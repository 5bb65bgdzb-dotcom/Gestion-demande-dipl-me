<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM demande WHERE NumDemande = :id');
$stmt->execute(['id' => $id]);
$demande = $stmt->fetch();

if (!$demande) {
    setFlash('danger', 'Demande introuvable.');
    redirectTo('/demandes/liste.php');
}
if ($demande['StatutDemande'] !== STATUT_EN_ATTENTE) {
    setFlash('warning', 'Seules les demandes "En attente" peuvent etre modifiees.');
    redirectTo('/demandes/fiche.php?id=' . $id);
}

$errors = [];
$old = $demande;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['TypeDemande'] = $_POST['TypeDemande'] ?? '';
    $old['Description'] = trim($_POST['Description'] ?? '');
    $old['CodFrais']    = $_POST['CodFrais'] ?? '';

    if (!in_array($old['TypeDemande'], ['Delivrance', 'Duplicata'], true)) { $errors[] = 'Type de demande invalide.'; }
    if ($old['CodFrais'] === '') { $errors[] = 'Veuillez choisir le frais attendu.'; }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE demande SET TypeDemande=:type, Description=:desc, CodFrais=:frais WHERE NumDemande=:id'
        );
        $stmt->execute([
            'type' => $old['TypeDemande'], 'desc' => $old['Description'] ?: null,
            'frais' => $old['CodFrais'], 'id' => $id,
        ]);
        setFlash('success', 'Demande modifiee avec succes.');
        redirectTo('/demandes/fiche.php?id=' . $id);
    }
}

$frais = $pdo->query('SELECT CodFrais, LibFrais, Montant FROM frais ORDER BY LibFrais')->fetchAll();

$pageTitle = 'Modifier la demande';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:760px;">
  <h2 class="card-title">Modification de la demande <?= e($demande['NumeroDemande']) ?></h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Type de demande *</label>
        <select name="TypeDemande" required>
          <option value="Delivrance" <?= $old['TypeDemande']==='Delivrance'?'selected':'' ?>>Delivrance</option>
          <option value="Duplicata" <?= $old['TypeDemande']==='Duplicata'?'selected':'' ?>>Duplicata</option>
        </select>
      </div>
      <div class="form-group">
        <label>Frais attendu *</label>
        <select name="CodFrais" required>
          <?php foreach ($frais as $f): ?>
            <option value="<?= $f['CodFrais'] ?>" <?= (string)$old['CodFrais']===(string)$f['CodFrais']?'selected':'' ?>>
              <?= e($f['LibFrais']) ?> (<?= formatMontant($f['Montant']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="grid-column: 1 / -1;">
        <label>Description / motif</label>
        <textarea name="Description" rows="3"><?= e($old['Description']) ?></textarea>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer les modifications</button>
      <a class="btn btn-muted" href="fiche.php?id=<?= $id ?>">Annuler</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
