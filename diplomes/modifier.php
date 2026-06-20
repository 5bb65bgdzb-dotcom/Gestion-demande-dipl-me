<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_VERIFICATION]);

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM diplome WHERE NumDiplome = :id');
$stmt->execute(['id' => $id]);
$diplome = $stmt->fetch();

if (!$diplome) {
    setFlash('danger', 'Diplome introuvable.');
    redirectTo('/diplomes/liste.php');
}

$errors = [];
$old = $diplome;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    foreach (['CodeCandidat', 'NomBenef', 'PostNomBenef', 'PrenomBenef', 'OptionEtude', 'SectionEtude', 'Mention', 'AnneeObtention', 'CodClas', 'CodAnnee', 'EtatDiplome'] as $key) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    if ($old['CodeCandidat'] === '') { $errors[] = 'Le code candidat est obligatoire.'; }
    if ($old['NomBenef'] === '') { $errors[] = 'Le nom du beneficiaire est obligatoire.'; }
    if (!in_array($old['EtatDiplome'], [DIPLOME_DISPONIBLE, DIPLOME_RETIRE, DIPLOME_INDISPONIBLE], true)) {
        $errors[] = 'Etat du diplome invalide.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE diplome SET OptionEtude=:opt, SectionEtude=:sec, Mention=:mention, AnneeObtention=:anneeobt,
                                 EtatDiplome=:etat, CodeCandidat=:code, CodClas=:clas, CodAnnee=:annee,
                                 NomBenef=:nom, PostNomBenef=:postnom, PrenomBenef=:prenom
             WHERE NumDiplome = :id'
        );
        $stmt->execute([
            'opt' => $old['OptionEtude'] ?: null, 'sec' => $old['SectionEtude'] ?: null,
            'mention' => $old['Mention'] ?: null, 'anneeobt' => $old['AnneeObtention'] ?: null,
            'etat' => $old['EtatDiplome'], 'code' => $old['CodeCandidat'],
            'clas' => $old['CodClas'] ?: null, 'annee' => $old['CodAnnee'] ?: null,
            'nom' => $old['NomBenef'], 'postnom' => $old['PostNomBenef'] ?: null, 'prenom' => $old['PrenomBenef'] ?: null,
            'id' => $id,
        ]);
        setFlash('success', 'Diplome modifie avec succes.');
        redirectTo('/diplomes/fiche.php?id=' . $id);
    }
}

$classes = $pdo->query('SELECT CodClas, LibClas FROM classe ORDER BY LibClas')->fetchAll();
$annees  = $pdo->query('SELECT CodAnnee, LibAnnee FROM anneescolaire ORDER BY LibAnnee')->fetchAll();

$pageTitle = 'Modifier le diplome';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:820px;">
  <h2 class="card-title">Modification du diplome #<?= $id ?></h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Code candidat *</label>
        <input type="text" name="CodeCandidat" required value="<?= e($old['CodeCandidat']) ?>">
      </div>
      <div class="form-group">
        <label>Nom du beneficiaire *</label>
        <input type="text" name="NomBenef" required value="<?= e($old['NomBenef']) ?>">
      </div>
      <div class="form-group">
        <label>Postnom du beneficiaire</label>
        <input type="text" name="PostNomBenef" value="<?= e($old['PostNomBenef']) ?>">
      </div>
      <div class="form-group">
        <label>Prenom du beneficiaire</label>
        <input type="text" name="PrenomBenef" value="<?= e($old['PrenomBenef']) ?>">
      </div>
      <div class="form-group">
        <label>Option d'etude</label>
        <input type="text" name="OptionEtude" value="<?= e($old['OptionEtude']) ?>">
      </div>
      <div class="form-group">
        <label>Section</label>
        <input type="text" name="SectionEtude" value="<?= e($old['SectionEtude']) ?>">
      </div>
      <div class="form-group">
        <label>Mention</label>
        <input type="text" name="Mention" value="<?= e($old['Mention']) ?>">
      </div>
      <div class="form-group">
        <label>Annee d'obtention *</label>
        <input type="text" data-type="number" name="AnneeObtention" required value="<?= e($old['AnneeObtention']) ?>">
      </div>
      <div class="form-group">
        <label>Classe</label>
        <select name="CodClas">
          <option value="">-- Choisir --</option>
          <?= renderOptions($classes, 'CodClas', 'LibClas', $old['CodClas']) ?>
        </select>
      </div>
      <div class="form-group">
        <label>Annee scolaire</label>
        <select name="CodAnnee">
          <option value="">-- Choisir --</option>
          <?= renderOptions($annees, 'CodAnnee', 'LibAnnee', $old['CodAnnee']) ?>
        </select>
      </div>
      <div class="form-group">
        <label>Etat *</label>
        <select name="EtatDiplome" required>
          <?php foreach ([DIPLOME_DISPONIBLE, DIPLOME_RETIRE, DIPLOME_INDISPONIBLE] as $s): ?>
            <option value="<?= $s ?>" <?= $old['EtatDiplome'] === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer les modifications</button>
      <a class="btn btn-muted" href="fiche.php?id=<?= $id ?>">Annuler</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
