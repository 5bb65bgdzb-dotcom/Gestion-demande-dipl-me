<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_CAISSE]);

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM historiquepaiement WHERE NumPaiement = :id');
$stmt->execute(['id' => $id]);
$paiement = $stmt->fetch();

if (!$paiement) {
    setFlash('danger', 'Paiement introuvable.');
    redirectTo('/paiements/liste.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM retrait WHERE NumDemande = :id');
$stmt->execute(['id' => $paiement['NumDemande']]);
if ((int) $stmt->fetchColumn() > 0) {
    setFlash('danger', 'Ce paiement ne peut plus etre modifie : le diplome a deja ete retire.');
    redirectTo('/paiements/liste.php');
}

$errors = [];
$old = $paiement;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['CodFrais']     = $_POST['CodFrais'] ?? '';
    $old['MontantPaye']  = trim($_POST['MontantPaye'] ?? '');
    $old['ModePaiement'] = $_POST['ModePaiement'] ?? '';

    if ($old['CodFrais'] === '') { $errors[] = 'Veuillez choisir le frais concerne.'; }
    if ($old['MontantPaye'] === '' || !is_numeric(str_replace(',', '.', $old['MontantPaye'])) || (float) $old['MontantPaye'] <= 0) {
        $errors[] = 'Le montant paye doit etre un nombre positif.';
    }
    if (!in_array($old['ModePaiement'], ['Especes', 'Mobile Money', 'Banque'], true)) {
        $errors[] = 'Mode de paiement invalide.';
    }

    if (empty($errors)) {
        $pdo->prepare(
            'UPDATE historiquepaiement SET CodFrais=:frais, MontantPaye=:montant, ModePaiement=:mode WHERE NumPaiement=:id'
        )->execute([
            'frais' => $old['CodFrais'], 'montant' => str_replace(',', '.', $old['MontantPaye']),
            'mode' => $old['ModePaiement'], 'id' => $id,
        ]);
        setFlash('success', 'Paiement modifie avec succes.');
        redirectTo('/paiements/liste.php');
    }
}

$frais = $pdo->query('SELECT CodFrais, LibFrais, Montant FROM frais ORDER BY LibFrais')->fetchAll();

$pageTitle = 'Modifier le paiement';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:680px;">
  <h2 class="card-title">Modification du paiement <?= e($paiement['NumRecu']) ?></h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Frais concerne *</label>
        <select name="CodFrais" required>
          <?php foreach ($frais as $f): ?>
            <option value="<?= $f['CodFrais'] ?>" <?= (string)$old['CodFrais']===(string)$f['CodFrais']?'selected':'' ?>>
              <?= e($f['LibFrais']) ?> (<?= formatMontant($f['Montant']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Montant paye *</label>
        <input type="text" data-type="number" name="MontantPaye" required value="<?= e($old['MontantPaye']) ?>">
      </div>
      <div class="form-group">
        <label>Mode de paiement *</label>
        <select name="ModePaiement" required>
          <?php foreach (['Especes', 'Mobile Money', 'Banque'] as $m): ?>
            <option value="<?= $m ?>" <?= $old['ModePaiement']===$m?'selected':'' ?>><?= $m ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer les modifications</button>
      <a class="btn btn-muted" href="liste.php">Annuler</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
