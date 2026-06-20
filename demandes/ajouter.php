<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$pdo = getPDO();
$errors = [];
$old = ['MatriElev' => $_GET['demandeur'] ?? '', 'TypeDemande' => 'Delivrance', 'Description' => '', 'CodFrais' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['MatriElev']   = $_POST['MatriElev'] ?? '';
    $old['TypeDemande'] = $_POST['TypeDemande'] ?? '';
    $old['Description'] = trim($_POST['Description'] ?? '');
    $old['CodFrais']    = $_POST['CodFrais'] ?? '';

    if ($old['MatriElev'] === '') { $errors[] = 'Veuillez choisir le demandeur.'; }
    if (!in_array($old['TypeDemande'], ['Delivrance', 'Duplicata'], true)) { $errors[] = 'Type de demande invalide.'; }
    if ($old['CodFrais'] === '') { $errors[] = 'Veuillez choisir le frais attendu pour cette demande.'; }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $idDate = getOrCreateDate($pdo, date('Y-m-d'));

            $stmt = $pdo->prepare(
                'INSERT INTO demande (Description, IdDate, MatriElev, TypeDemande, StatutDemande, CodFrais)
                 VALUES (:desc, :iddate, :matri, :type, :statut, :frais)'
            );
            $stmt->execute([
                'desc' => $old['Description'] ?: null,
                'iddate' => $idDate,
                'matri' => $old['MatriElev'],
                'type' => $old['TypeDemande'],
                'statut' => STATUT_EN_ATTENTE,
                'frais' => $old['CodFrais'],
            ]);
            $numDemande = (int) $pdo->lastInsertId();

            $numero = generateNumeroDemande($numDemande);
            $pdo->prepare('UPDATE demande SET NumeroDemande = :num WHERE NumDemande = :id')
                ->execute(['num' => $numero, 'id' => $numDemande]);

            $pdo->commit();
            setFlash('success', 'Demande ' . $numero . ' enregistree. Ajoutez maintenant les pieces justificatives.');
            redirectTo('/demandes/fiche.php?id=' . $numDemande);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
        }
    }
}

$demandeurs = $pdo->query(
    "SELECT d.MatriElev, p.Nom, p.PostNom, p.Prenom
     FROM demandeur d JOIN personne p ON p.NumAct = d.NumAct ORDER BY p.Nom"
)->fetchAll();
$frais = $pdo->query('SELECT CodFrais, LibFrais, Montant FROM frais ORDER BY LibFrais')->fetchAll();

$pageTitle = 'Nouvelle demande';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:760px;">
  <h2 class="card-title">Enregistrement d'une demande</h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <?php if (empty($demandeurs)): ?>
    <p class="empty-state">Aucun demandeur enregistre. <a href="<?= BASE_URL ?>/demandeurs/ajouter.php">Ajoutez d'abord un demandeur</a>.</p>
  <?php else: ?>
  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Demandeur *</label>
        <select name="MatriElev" required>
          <option value="">-- Choisir --</option>
          <?php foreach ($demandeurs as $d): ?>
            <option value="<?= $d['MatriElev'] ?>" <?= (string)$old['MatriElev'] === (string)$d['MatriElev'] ? 'selected' : '' ?>>
              D<?= str_pad((string)$d['MatriElev'], 5, '0', STR_PAD_LEFT) ?> - <?= e($d['Nom'].' '.$d['PostNom'].' '.$d['Prenom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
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
          <option value="">-- Choisir --</option>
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
    <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer la demande</button>
      <a class="btn btn-muted" href="liste.php">Annuler</a>
    </div>
  </form>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
