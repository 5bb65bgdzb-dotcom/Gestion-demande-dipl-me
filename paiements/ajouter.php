<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_CAISSE]);

$pdo = getPDO();
$idDemandePreselect = (int) ($_GET['demande'] ?? 0);
$errors = [];
$old = ['NumDemande' => $idDemandePreselect ?: '', 'CodFrais' => '', 'MontantPaye' => '', 'ModePaiement' => 'Especes'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['NumDemande']   = $_POST['NumDemande'] ?? '';
    $old['CodFrais']     = $_POST['CodFrais'] ?? '';
    $old['MontantPaye']  = trim($_POST['MontantPaye'] ?? '');
    $old['ModePaiement'] = $_POST['ModePaiement'] ?? '';

    if ($old['NumDemande'] === '') { $errors[] = 'Veuillez choisir la demande concernee.'; }
    if ($old['CodFrais'] === '') { $errors[] = 'Veuillez choisir le frais concerne.'; }
    if ($old['MontantPaye'] === '' || !is_numeric(str_replace(',', '.', $old['MontantPaye'])) || (float) $old['MontantPaye'] <= 0) {
        $errors[] = 'Le montant paye doit etre un nombre positif.';
    }
    if (!in_array($old['ModePaiement'], ['Especes', 'Mobile Money', 'Banque'], true)) {
        $errors[] = 'Mode de paiement invalide.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT StatutDemande FROM demande WHERE NumDemande = :id');
        $stmt->execute(['id' => $old['NumDemande']]);
        $statutDemande = $stmt->fetchColumn();
        if ($statutDemande === false) {
            $errors[] = 'Demande introuvable.';
        } elseif (in_array($statutDemande, [STATUT_REJETEE, STATUT_ANNULEE], true)) {
            $errors[] = 'Impossible d\'encaisser un paiement pour une demande rejetee ou annulee.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $idDate = getOrCreateDate($pdo, date('Y-m-d'));

            $stmt = $pdo->prepare(
                'INSERT INTO historiquepaiement (MontantPaye, NumRecu, NumDemande, CodFrais, IdDate, MatriAg, ModePaiement)
                 VALUES (:montant, NULL, :demande, :frais, :iddate, :agent, :mode)'
            );
            $stmt->execute([
                'montant' => str_replace(',', '.', $old['MontantPaye']),
                'demande' => $old['NumDemande'], 'frais' => $old['CodFrais'],
                'iddate' => $idDate, 'agent' => currentAgentId(), 'mode' => $old['ModePaiement'],
            ]);
            $numPaiement = (int) $pdo->lastInsertId();

            $numRecu = generateNumeroRecu($numPaiement);
            $pdo->prepare('UPDATE historiquepaiement SET NumRecu = :num WHERE NumPaiement = :id')
                ->execute(['num' => $numRecu, 'id' => $numPaiement]);

            $pdo->commit();
            setFlash('success', 'Paiement enregistre. Recu ' . $numRecu . '.');
            redirectTo('/paiements/recu_pdf.php?id=' . $numPaiement);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
        }
    }
}

$demandes = $pdo->query(
    "SELECT de.NumDemande, de.NumeroDemande, p.Nom, p.PostNom, p.Prenom
     FROM demande de JOIN demandeur d ON d.MatriElev = de.MatriElev JOIN personne p ON p.NumAct = d.NumAct
     WHERE de.StatutDemande NOT IN ('Rejetee', 'Annulee') ORDER BY de.NumDemande DESC"
)->fetchAll();
$frais = $pdo->query('SELECT CodFrais, LibFrais, Montant FROM frais ORDER BY LibFrais')->fetchAll();

$pageTitle = 'Enregistrer un paiement';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:720px;">
  <h2 class="card-title">Enregistrement d'un paiement</h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Demande *</label>
        <select name="NumDemande" required>
          <option value="">-- Choisir --</option>
          <?php foreach ($demandes as $d): ?>
            <option value="<?= $d['NumDemande'] ?>" <?= (string)$old['NumDemande'] === (string)$d['NumDemande'] ? 'selected' : '' ?>>
              <?= e($d['NumeroDemande']) ?> - <?= e($d['Nom'].' '.$d['PostNom'].' '.$d['Prenom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Frais concerne *</label>
        <select name="CodFrais" required>
          <option value="">-- Choisir --</option>
          <?php foreach ($frais as $f): ?>
            <option value="<?= $f['CodFrais'] ?>" <?= (string)$old['CodFrais']===(string)$f['CodFrais']?'selected':'' ?>
              data-montant="<?= $f['Montant'] ?>">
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
      <button type="submit" class="btn">Encaisser le paiement</button>
      <a class="btn btn-muted" href="liste.php">Annuler</a>
    </div>
  </form>
</div>

<script>
document.querySelector('select[name="CodFrais"]').addEventListener('change', function () {
  var opt = this.options[this.selectedIndex];
  var montant = opt.getAttribute('data-montant');
  if (montant) { document.querySelector('input[name="MontantPaye"]').value = montant; }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
