<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET, ROLE_VERIFICATION, ROLE_CAISSE, ROLE_RETRAIT]);

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT de.*, dr.DateValeur, dm.MatriElev, p.Nom, p.PostNom, p.Prenom, q.LibQual,
            f.LibFrais, f.Montant AS MontantFrais,
            ag.MatriAg AS AgentValidationId, pa.Nom AS AgentNom, pa.Prenom AS AgentPrenom
     FROM demande de
     JOIN dateref dr ON dr.IdDate = de.IdDate
     JOIN demandeur dm ON dm.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = dm.NumAct
     LEFT JOIN qualite q ON q.CodQual = dm.CodQual
     LEFT JOIN frais f ON f.CodFrais = de.CodFrais
     LEFT JOIN agent ag ON ag.MatriAg = de.MatriAgValidation
     LEFT JOIN personne pa ON pa.NumAct = ag.NumAct
     WHERE de.NumDemande = :id'
);
$stmt->execute(['id' => $id]);
$demande = $stmt->fetch();

if (!$demande) {
    setFlash('danger', 'Demande introuvable.');
    redirectTo('/demandes/liste.php');
}

$pieces = $pdo->prepare('SELECT * FROM piecejustificative WHERE NumDemande = :id ORDER BY NumPiece');
$pieces->execute(['id' => $id]);
$pieces = $pieces->fetchAll();

$diplome = getDiplomeAssocie($pdo, $id);

$paiements = $pdo->prepare(
    'SELECT h.*, f.LibFrais FROM historiquepaiement h LEFT JOIN frais f ON f.CodFrais = h.CodFrais
     WHERE h.NumDemande = :id ORDER BY h.NumPaiement'
);
$paiements->execute(['id' => $id]);
$paiements = $paiements->fetchAll();

$montantPaye = montantPayePourDemande($pdo, $id);
$montantAttendu = montantAttenduPourDemande($pdo, $id);
$estPayee = isDemandePayee($pdo, $id);

$retrait = $pdo->prepare('SELECT * FROM retrait WHERE NumDemande = :id');
$retrait->execute(['id' => $id]);
$retrait = $retrait->fetch();

$badgeClass = [
    'En attente' => 'badge-attente', 'Validee' => 'badge-validee',
    'Rejetee' => 'badge-rejetee', 'Annulee' => 'badge-annulee',
];

$pageTitle = 'Etat d\'avancement - ' . $demande['NumeroDemande'];
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <a class="btn btn-outline" href="liste.php">&larr; Retour a la liste</a>
  <div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/rapports/formulaire_demande.php?id=<?= $id ?>" target="_blank">Imprimer le formulaire</a>
    <?php if ($demande['StatutDemande'] === STATUT_EN_ATTENTE && hasRole([ROLE_GUICHET])): ?>
      <a class="btn" href="modifier.php?id=<?= $id ?>">Modifier</a>
      <a class="btn btn-danger" href="annuler.php?id=<?= $id ?>" data-confirm="Annuler cette demande ?">Annuler</a>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <h2 class="card-title">Demande <?= e($demande['NumeroDemande']) ?>
    <span class="badge <?= $badgeClass[$demande['StatutDemande']] ?? '' ?>"><?= e($demande['StatutDemande']) ?></span>
  </h2>
  <div class="fiche-grid">
    <div class="fiche-section">
      <dl>
        <dt>Demandeur</dt><dd><?= e($demande['Nom'].' '.$demande['PostNom'].' '.$demande['Prenom']) ?> (<?= e($demande['LibQual']) ?>)</dd>
        <dt>Type de demande</dt><dd><?= e($demande['TypeDemande']) ?></dd>
        <dt>Date de la demande</dt><dd><?= formatDate($demande['DateValeur']) ?></dd>
        <dt>Description</dt><dd><?= e($demande['Description'] ?: '-') ?></dd>
      </dl>
    </div>
    <div class="fiche-section">
      <dl>
        <dt>Frais attendu</dt><dd><?= $demande['LibFrais'] ? e($demande['LibFrais']) . ' (' . formatMontant($demande['MontantFrais']) . ')' : '-' ?></dd>
        <dt>Montant paye / attendu</dt><dd><?= formatMontant($montantPaye) ?> / <?= formatMontant($montantAttendu) ?>
          <?= $estPayee ? '<span class="badge badge-validee">Paye</span>' : '<span class="badge badge-attente">Non paye</span>' ?></dd>
        <?php if ($demande['StatutDemande'] === STATUT_VALIDEE || $demande['StatutDemande'] === STATUT_REJETEE): ?>
        <dt>Traitee par</dt><dd><?= e(trim(($demande['AgentNom'] ?? '') . ' ' . ($demande['AgentPrenom'] ?? ''))) ?: '-' ?> le <?= formatDateHeure($demande['DateValidation']) ?></dd>
        <?php endif; ?>
        <?php if ($demande['StatutDemande'] === STATUT_REJETEE): ?>
        <dt>Motif de rejet</dt><dd><?= e($demande['MotifRejet']) ?></dd>
        <?php endif; ?>
      </dl>
    </div>
  </div>
</div>

<div class="fiche-grid">
  <div class="card fiche-section">
    <h3>Pieces justificatives (<?= count($pieces) ?>)</h3>
    <?php if (empty($pieces)): ?>
      <p class="empty-state">Aucune piece deposee.</p>
    <?php else: ?>
      <table class="data-table">
        <thead><tr><th>Type</th><th>Fichier</th><th>Depot</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($pieces as $pj): ?>
          <tr>
            <td><?= e($pj['TypePiece']) ?></td>
            <td><?= $pj['NomFichier'] ? e($pj['NomFichier']) : '-' ?></td>
            <td><?= formatDate($pj['DateDepot']) ?></td>
            <td>
              <?php if ($pj['CheminFichier']): ?><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/pieces/telecharger.php?id=<?= $pj['NumPiece'] ?>">Telecharger</a><?php endif; ?>
              <?php if (hasRole([ROLE_GUICHET]) && $demande['StatutDemande'] === STATUT_EN_ATTENTE): ?>
              <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/pieces/modifier.php?id=<?= $pj['NumPiece'] ?>">Modifier</a>
              <a class="btn btn-sm btn-danger" href="<?= BASE_URL ?>/pieces/supprimer.php?id=<?= $pj['NumPiece'] ?>" data-confirm="Supprimer cette piece ?">Supprimer</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
    <?php if (hasRole([ROLE_GUICHET]) && $demande['StatutDemande'] === STATUT_EN_ATTENTE): ?>
      <a class="btn btn-sm" style="margin-top:10px;" href="<?= BASE_URL ?>/pieces/ajouter.php?demande=<?= $id ?>">+ Ajouter une piece</a>
    <?php endif; ?>
  </div>

  <div class="card fiche-section">
    <h3>Diplome associe</h3>
    <?php if (!$diplome): ?>
      <p class="empty-state">Aucun diplome verifie/associe pour le moment.</p>
      <?php if (hasRole([ROLE_VERIFICATION]) && $demande['StatutDemande'] === STATUT_EN_ATTENTE): ?>
        <a class="btn btn-sm" href="verifier_diplome.php?id=<?= $id ?>">Verifier / associer un diplome</a>
      <?php endif; ?>
    <?php else: ?>
      <dl>
        <dt>N° diplome</dt><dd><?= $diplome['NumDiplome'] ?> (<?= e($diplome['CodeCandidat']) ?>)</dd>
        <dt>Beneficiaire</dt><dd><?= e($diplome['NomBenef'].' '.$diplome['PostNomBenef'].' '.$diplome['PrenomBenef']) ?></dd>
        <dt>Option / Section</dt><dd><?= e($diplome['OptionEtude']).' / '.e($diplome['SectionEtude']) ?></dd>
        <dt>Mention</dt><dd><?= e($diplome['Mention']) ?></dd>
        <dt>Statut de la verification</dt><dd><?= e($diplome['StatutVerification']) ?> le <?= formatDate($diplome['DateVerification']) ?></dd>
      </dl>
      <?php if (hasRole([ROLE_VERIFICATION]) && $demande['StatutDemande'] === STATUT_EN_ATTENTE): ?>
        <a class="btn btn-sm btn-outline" href="verifier_diplome.php?id=<?= $id ?>">Changer le diplome associe</a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<div class="fiche-grid">
  <div class="card fiche-section">
    <h3>Paiements</h3>
    <?php if (empty($paiements)): ?>
      <p class="empty-state">Aucun paiement enregistre.</p>
    <?php else: ?>
      <table class="data-table">
        <thead><tr><th>Recu</th><th>Frais</th><th>Montant</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($paiements as $pay): ?>
          <tr>
            <td><?= e($pay['NumRecu']) ?></td>
            <td><?= e($pay['LibFrais']) ?></td>
            <td><?= formatMontant($pay['MontantPaye']) ?></td>
            <td><?= formatDate($pay['DateCreation']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
    <?php if (hasRole([ROLE_CAISSE])): ?>
      <a class="btn btn-sm" style="margin-top:10px;" href="<?= BASE_URL ?>/paiements/ajouter.php?demande=<?= $id ?>">+ Enregistrer un paiement</a>
    <?php endif; ?>
  </div>

  <div class="card fiche-section">
    <h3>Retrait</h3>
    <?php if (!$retrait): ?>
      <p class="empty-state">Le diplome n'a pas encore ete retire.</p>
      <?php if (hasRole([ROLE_RETRAIT]) && $demande['StatutDemande'] === STATUT_VALIDEE): ?>
        <a class="btn btn-sm" href="<?= BASE_URL ?>/retraits/ajouter.php?demande=<?= $id ?>">Enregistrer le retrait</a>
      <?php endif; ?>
    <?php else: ?>
      <dl>
        <dt>Date de retrait</dt><dd><?= formatDate($retrait['DateCreation']) ?></dd>
        <dt>Retire par</dt><dd><?= e($retrait['NomRetirant']) ?></dd>
        <dt>Mode</dt><dd><?= e($retrait['ModeRetrait']) ?></dd>
      </dl>
    <?php endif; ?>
  </div>
</div>

<?php if (hasRole([ROLE_VERIFICATION]) && $demande['StatutDemande'] === STATUT_EN_ATTENTE): ?>
<div class="card">
  <h3 class="card-title">Validation de la demande</h3>
  <div class="toolbar">
    <form method="post" action="valider.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <button type="submit" class="btn btn-success" data-confirm="Valider definitivement cette demande ?">Valider la demande</button>
    </form>
    <form method="post" action="rejeter.php" style="display:flex;gap:8px;">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="text" name="motif" placeholder="Motif de rejet" required style="min-width:220px;">
      <button type="submit" class="btn btn-danger" data-confirm="Rejeter cette demande ?">Rejeter</button>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
