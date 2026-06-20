<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_VERIFICATION]);

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT di.*, c.LibClas, a.LibAnnee FROM diplome di
     LEFT JOIN classe c ON c.CodClas = di.CodClas
     LEFT JOIN anneescolaire a ON a.CodAnnee = di.CodAnnee
     WHERE di.NumDiplome = :id'
);
$stmt->execute(['id' => $id]);
$diplome = $stmt->fetch();

if (!$diplome) {
    setFlash('danger', 'Diplome introuvable.');
    redirectTo('/diplomes/liste.php');
}

$stmt = $pdo->prepare(
    'SELECT c.*, de.NumeroDemande, de.StatutDemande, p.Nom, p.PostNom, p.Prenom
     FROM concerner1 c
     JOIN demande de ON de.NumDemande = c.NumDemande
     JOIN demandeur d ON d.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = d.NumAct
     WHERE c.NumDiplome = :id ORDER BY c.IdConcerner DESC'
);
$stmt->execute(['id' => $id]);
$historique = $stmt->fetchAll();

$pageTitle = 'Etat du diplome';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <a class="btn btn-outline" href="liste.php">&larr; Retour a la liste</a>
  <a class="btn" href="modifier.php?id=<?= $id ?>">Modifier</a>
</div>

<div class="card">
  <h2 class="card-title">Diplome #<?= $id ?>
    <span class="badge badge-<?= strtolower($diplome['EtatDiplome']) ?>"><?= e($diplome['EtatDiplome']) ?></span>
  </h2>
  <div class="fiche-grid">
    <div class="fiche-section">
      <dl>
        <dt>Code candidat</dt><dd><?= e($diplome['CodeCandidat']) ?></dd>
        <dt>Beneficiaire</dt><dd><?= e($diplome['NomBenef'].' '.$diplome['PostNomBenef'].' '.$diplome['PrenomBenef']) ?></dd>
        <dt>Option / Section</dt><dd><?= e($diplome['OptionEtude']) ?> / <?= e($diplome['SectionEtude']) ?></dd>
        <dt>Mention</dt><dd><?= e($diplome['Mention']) ?></dd>
      </dl>
    </div>
    <div class="fiche-section">
      <dl>
        <dt>Classe</dt><dd><?= e($diplome['LibClas'] ?? '-') ?></dd>
        <dt>Annee scolaire</dt><dd><?= e($diplome['LibAnnee'] ?? '-') ?></dd>
        <dt>Annee d'obtention</dt><dd><?= e($diplome['AnneeObtention']) ?></dd>
        <dt>Disponibilite</dt>
        <dd><?= $diplome['EtatDiplome'] === DIPLOME_DISPONIBLE
              ? '<span class="badge badge-validee">Disponible pour retrait</span>'
              : '<span class="badge badge-rejetee">Non disponible</span>' ?></dd>
      </dl>
    </div>
  </div>
</div>

<div class="card">
  <h3 class="card-title">Historique des demandes associees</h3>
  <?php if (empty($historique)): ?>
    <p class="empty-state">Aucune demande n'a encore ete associee a ce diplome.</p>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>N° demande</th><th>Demandeur</th><th>Statut demande</th><th>Verification</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($historique as $h): ?>
        <tr>
          <td><?= e($h['NumeroDemande']) ?></td>
          <td><?= e($h['Nom'].' '.$h['PostNom'].' '.$h['Prenom']) ?></td>
          <td><?= e($h['StatutDemande']) ?></td>
          <td><?= e($h['StatutVerification']) ?></td>
          <td><?= formatDate($h['DateVerification']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
