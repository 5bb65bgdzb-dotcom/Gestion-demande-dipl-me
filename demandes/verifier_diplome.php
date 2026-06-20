<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_VERIFICATION]);

$pdo = getPDO();
$idDemande = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT de.*, p.Nom, p.PostNom, p.Prenom
     FROM demande de JOIN demandeur d ON d.MatriElev = de.MatriElev JOIN personne p ON p.NumAct = d.NumAct
     WHERE de.NumDemande = :id'
);
$stmt->execute(['id' => $idDemande]);
$demande = $stmt->fetch();

if (!$demande) {
    setFlash('danger', 'Demande introuvable.');
    redirectTo('/demandes/liste.php');
}

$errors = [];

// --- Association d'un diplome trouve ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['associer_diplome'])) {
    requireValidCsrf();
    $numDiplome = (int) $_POST['NumDiplome'];

    $stmt = $pdo->prepare('SELECT * FROM diplome WHERE NumDiplome = :id');
    $stmt->execute(['id' => $numDiplome]);
    $diplome = $stmt->fetch();

    if (!$diplome) {
        $errors[] = 'Diplome introuvable.';
    } elseif ($diplome['EtatDiplome'] === DIPLOME_RETIRE) {
        $errors[] = 'Ce diplome a deja ete retire et ne peut pas etre associe a une nouvelle demande.';
    } else {
        $statutVerif = $diplome['EtatDiplome'] === DIPLOME_DISPONIBLE ? 'Disponible' : 'Indisponible';
        $stmt = $pdo->prepare(
            'INSERT INTO concerner1 (NumDemande, NumDiplome, CodClas, CodAnnee, DateVerification, StatutVerification, Observation)
             VALUES (:dem, :dip, :clas, :annee, CURDATE(), :statut, :obs)'
        );
        $stmt->execute([
            'dem' => $idDemande, 'dip' => $numDiplome,
            'clas' => $diplome['CodClas'], 'annee' => $diplome['CodAnnee'],
            'statut' => $statutVerif,
            'obs' => trim($_POST['Observation'] ?? '') ?: null,
        ]);
        setFlash('success', 'Diplome associe a la demande (statut : ' . $statutVerif . ').');
        redirectTo('/demandes/fiche.php?id=' . $idDemande);
    }
}

// --- Recherche de diplome ---
$term = trim($_GET['term'] ?? '');
$resultats = [];
if ($term !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM diplome
         WHERE CodeCandidat LIKE :t1 OR NomBenef LIKE :t2 OR PostNomBenef LIKE :t3 OR PrenomBenef LIKE :t4
         ORDER BY NumDiplome DESC LIMIT 20"
    );
    $like = '%' . $term . '%';
    $stmt->execute(['t1' => $like, 't2' => $like, 't3' => $like, 't4' => $like]);
    $resultats = $stmt->fetchAll();
}

$pageTitle = 'Verification du diplome';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <a class="btn btn-outline" href="fiche.php?id=<?= $idDemande ?>">&larr; Retour a la demande</a>
</div>

<div class="card">
  <h2 class="card-title">Demande <?= e($demande['NumeroDemande']) ?> - <?= e($demande['Nom'].' '.$demande['PostNom'].' '.$demande['Prenom']) ?></h2>
  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
  <p>Recherchez le diplome correspondant au candidat (code candidat ou nom du beneficiaire) afin de verifier son existence et de l'associer a cette demande.</p>

  <form method="get">
    <input type="hidden" name="id" value="<?= $idDemande ?>">
    <input type="text" name="term" placeholder="Code candidat ou nom du beneficiaire" value="<?= e($term) ?>" style="min-width:300px;">
    <button class="btn" type="submit">Rechercher</button>
  </form>
</div>

<?php if ($term !== ''): ?>
<div class="card">
  <h3 class="card-title">Resultats de la recherche</h3>
  <?php if (empty($resultats)): ?>
    <p class="empty-state">Aucun diplome trouve pour ce critere. La demande ne peut pas etre validee tant qu'un diplome n'est pas identifie.</p>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>N°</th><th>Candidat</th><th>Option</th><th>Section</th><th>Mention</th><th>Annee</th><th>Etat</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($resultats as $dip): ?>
        <tr>
          <td><?= $dip['NumDiplome'] ?></td>
          <td><?= e($dip['CodeCandidat']) ?> - <?= e($dip['NomBenef'].' '.$dip['PostNomBenef'].' '.$dip['PrenomBenef']) ?></td>
          <td><?= e($dip['OptionEtude']) ?></td>
          <td><?= e($dip['SectionEtude']) ?></td>
          <td><?= e($dip['Mention']) ?></td>
          <td><?= e($dip['AnneeObtention']) ?></td>
          <td><span class="badge badge-<?= strtolower($dip['EtatDiplome']) ?>"><?= e($dip['EtatDiplome']) ?></span></td>
          <td>
            <form method="post" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="id" value="<?= $idDemande ?>">
              <input type="hidden" name="NumDiplome" value="<?= $dip['NumDiplome'] ?>">
              <button type="submit" name="associer_diplome" value="1" class="btn btn-sm"
                <?= $dip['EtatDiplome'] === 'Retire' ? 'disabled' : '' ?>
                data-confirm="Associer ce diplome a la demande <?= e($demande['NumeroDemande']) ?> ?">Associer</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
