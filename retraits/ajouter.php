<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_RETRAIT]);

$pdo = getPDO();
$idDemandePreselect = (int) ($_GET['demande'] ?? 0);
$errors = [];
$old = ['NumDemande' => $idDemandePreselect ?: '', 'NomRetirant' => '', 'PieceIdentiteRetirant' => '', 'ModeRetrait' => 'Sur place'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['NumDemande']            = $_POST['NumDemande'] ?? '';
    $old['NomRetirant']           = trim($_POST['NomRetirant'] ?? '');
    $old['PieceIdentiteRetirant'] = trim($_POST['PieceIdentiteRetirant'] ?? '');
    $old['ModeRetrait']           = $_POST['ModeRetrait'] ?? '';

    if ($old['NumDemande'] === '') { $errors[] = 'Veuillez choisir la demande concernee.'; }
    if ($old['NomRetirant'] === '') { $errors[] = 'Le nom de la personne qui retire le diplome est obligatoire.'; }
    if ($old['PieceIdentiteRetirant'] === '') { $errors[] = 'La piece d\'identite du retirant est obligatoire.'; }

    $demande = null;
    $diplome = null;

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT * FROM demande WHERE NumDemande = :id');
        $stmt->execute(['id' => $old['NumDemande']]);
        $demande = $stmt->fetch();

        if (!$demande) {
            $errors[] = 'Demande introuvable.';
        } else {
            // Regle metier : le retrait n'est possible qu'apres validation et paiement complet.
            if ($demande['StatutDemande'] !== STATUT_VALIDEE) {
                $errors[] = 'Le retrait n\'est autorise que pour une demande validee.';
            }
            if (!isDemandePayee($pdo, (int) $old['NumDemande'])) {
                $errors[] = 'Le retrait n\'est autorise qu\'apres paiement complet des frais.';
            }

            $diplome = getDiplomeAssocie($pdo, (int) $old['NumDemande']);
            if (!$diplome) {
                $errors[] = 'Aucun diplome associe a cette demande.';
            } elseif ($diplome['EtatDiplome'] === DIPLOME_RETIRE) {
                $errors[] = 'Ce diplome a deja ete retire.';
            } elseif ($diplome['EtatDiplome'] !== DIPLOME_DISPONIBLE) {
                $errors[] = 'Ce diplome n\'est pas disponible pour le retrait (' . $diplome['EtatDiplome'] . ').';
            }

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM retrait WHERE NumDemande = :id');
            $stmt->execute(['id' => $old['NumDemande']]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'Un retrait a deja ete enregistre pour cette demande.';
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $idDate = getOrCreateDate($pdo, date('Y-m-d'));

            $stmt = $pdo->prepare(
                'INSERT INTO retrait (ModeRetrait, IdDate, NumDemande, MatriAg, NomRetirant, PieceIdentiteRetirant)
                 VALUES (:mode, :iddate, :demande, :agent, :nom, :piece)'
            );
            $stmt->execute([
                'mode' => $old['ModeRetrait'], 'iddate' => $idDate, 'demande' => $old['NumDemande'],
                'agent' => currentAgentId(), 'nom' => $old['NomRetirant'], 'piece' => $old['PieceIdentiteRetirant'],
            ]);

            $pdo->prepare('UPDATE diplome SET EtatDiplome = :etat WHERE NumDiplome = :id')
                ->execute(['etat' => DIPLOME_RETIRE, 'id' => $diplome['NumDiplome']]);

            $pdo->commit();
            setFlash('success', 'Retrait enregistre avec succes. Le diplome est marque comme retire.');
            redirectTo('/retraits/liste.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
        }
    }
}

$demandesEligibles = $pdo->query(
    "SELECT de.NumDemande, de.NumeroDemande, p.Nom, p.PostNom, p.Prenom
     FROM demande de
     JOIN demandeur d ON d.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = d.NumAct
     WHERE de.StatutDemande = 'Validee'
       AND NOT EXISTS (SELECT 1 FROM retrait r WHERE r.NumDemande = de.NumDemande)
     ORDER BY de.NumDemande DESC"
)->fetchAll();

$pageTitle = 'Enregistrer un retrait';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:720px;">
  <h2 class="card-title">Enregistrement d'un retrait</h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <?php if (empty($demandesEligibles)): ?>
    <p class="empty-state">Aucune demande validee et non retiree n'est actuellement disponible pour un retrait.</p>
  <?php else: ?>
  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Demande validee *</label>
        <select name="NumDemande" required>
          <option value="">-- Choisir --</option>
          <?php foreach ($demandesEligibles as $d): ?>
            <option value="<?= $d['NumDemande'] ?>" <?= (string)$old['NumDemande'] === (string)$d['NumDemande'] ? 'selected' : '' ?>>
              <?= e($d['NumeroDemande']) ?> - <?= e($d['Nom'].' '.$d['PostNom'].' '.$d['Prenom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <span class="hint">Seules les demandes validees, payees et non encore retirees sont proposees.</span>
      </div>
      <div class="form-group">
        <label>Mode de retrait *</label>
        <select name="ModeRetrait" required>
          <option value="Sur place" <?= $old['ModeRetrait']==='Sur place'?'selected':'' ?>>Sur place</option>
          <option value="Mandataire" <?= $old['ModeRetrait']==='Mandataire'?'selected':'' ?>>Par mandataire</option>
        </select>
      </div>
      <div class="form-group">
        <label>Nom complet du retirant *</label>
        <input type="text" name="NomRetirant" required value="<?= e($old['NomRetirant']) ?>">
      </div>
      <div class="form-group">
        <label>Piece d'identite du retirant *</label>
        <input type="text" name="PieceIdentiteRetirant" required value="<?= e($old['PieceIdentiteRetirant']) ?>">
      </div>
    </div>
    <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer le retrait</button>
      <a class="btn btn-muted" href="liste.php">Annuler</a>
    </div>
  </form>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
