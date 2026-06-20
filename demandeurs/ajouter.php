<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$pdo = getPDO();
$errors = [];
$old = ['Nom' => '', 'PostNom' => '', 'Prenom' => '', 'CodSex' => '', 'CodLieu' => '', 'IdAdresse' => '', 'CodQual' => '', 'Telephone' => '', 'DateNaissance' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old = [
        'Nom'           => trim($_POST['Nom'] ?? ''),
        'PostNom'       => trim($_POST['PostNom'] ?? ''),
        'Prenom'        => trim($_POST['Prenom'] ?? ''),
        'CodSex'        => $_POST['CodSex'] ?? '',
        'CodLieu'       => $_POST['CodLieu'] ?? '',
        'IdAdresse'     => $_POST['IdAdresse'] ?? '',
        'CodQual'       => $_POST['CodQual'] ?? '',
        'Telephone'     => trim($_POST['Telephone'] ?? ''),
        'DateNaissance' => trim($_POST['DateNaissance'] ?? ''),
    ];

    if ($old['Nom'] === '') { $errors[] = 'Le nom est obligatoire.'; }
    if ($old['Prenom'] === '') { $errors[] = 'Le prenom est obligatoire.'; }
    if ($old['CodSex'] === '') { $errors[] = 'Le sexe est obligatoire.'; }
    if ($old['CodQual'] === '') { $errors[] = 'La qualite du demandeur est obligatoire.'; }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO personne (Nom, PostNom, Prenom, CodSex, CodLieu, IdAdresse, Telephone, DateNaissance)
                 VALUES (:nom, :postnom, :prenom, :sex, :lieu, :adresse, :tel, :naiss)'
            );
            $stmt->execute([
                'nom'     => $old['Nom'],
                'postnom' => $old['PostNom'] ?: null,
                'prenom'  => $old['Prenom'],
                'sex'     => $old['CodSex'],
                'lieu'    => $old['CodLieu'] ?: null,
                'adresse' => $old['IdAdresse'] ?: null,
                'tel'     => $old['Telephone'] ?: null,
                'naiss'   => $old['DateNaissance'] ?: null,
            ]);
            $numAct = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare('INSERT INTO demandeur (NumAct, CodQual) VALUES (:numact, :qual)');
            $stmt->execute(['numact' => $numAct, 'qual' => $old['CodQual']]);

            $pdo->commit();
            setFlash('success', 'Demandeur enregistre avec succes.');
            redirectTo('/demandeurs/liste.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
        }
    }
}

$sexes    = $pdo->query('SELECT CodSex, LibSex FROM sexe ORDER BY LibSex')->fetchAll();
$lieux    = $pdo->query('SELECT CodLieu, LibLieu FROM lieu ORDER BY LibLieu')->fetchAll();
$adresses = $pdo->query('SELECT IdAdresse, LibAdresse FROM adresse ORDER BY LibAdresse')->fetchAll();
$qualites = $pdo->query('SELECT CodQual, LibQual FROM qualite ORDER BY LibQual')->fetchAll();

$pageTitle = 'Ajouter un demandeur';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:760px;">
  <h2 class="card-title">Enregistrement d'un demandeur</h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Nom *</label>
        <input type="text" name="Nom" required value="<?= e($old['Nom']) ?>">
      </div>
      <div class="form-group">
        <label>Postnom</label>
        <input type="text" name="PostNom" value="<?= e($old['PostNom']) ?>">
      </div>
      <div class="form-group">
        <label>Prenom *</label>
        <input type="text" name="Prenom" required value="<?= e($old['Prenom']) ?>">
      </div>
      <div class="form-group">
        <label>Sexe *</label>
        <select name="CodSex" required>
          <option value="">-- Choisir --</option>
          <?= renderOptions($sexes, 'CodSex', 'LibSex', $old['CodSex']) ?>
        </select>
      </div>
      <div class="form-group">
        <label>Date de naissance</label>
        <input type="date" name="DateNaissance" value="<?= e($old['DateNaissance']) ?>">
      </div>
      <div class="form-group">
        <label>Lieu de naissance</label>
        <select name="CodLieu">
          <option value="">-- Choisir --</option>
          <?= renderOptions($lieux, 'CodLieu', 'LibLieu', $old['CodLieu']) ?>
        </select>
      </div>
      <div class="form-group">
        <label>Telephone</label>
        <input type="text" name="Telephone" value="<?= e($old['Telephone']) ?>">
      </div>
      <div class="form-group">
        <label>Adresse</label>
        <select name="IdAdresse">
          <option value="">-- Choisir --</option>
          <?= renderOptions($adresses, 'IdAdresse', 'LibAdresse', $old['IdAdresse']) ?>
        </select>
      </div>
      <div class="form-group">
        <label>Qualite du demandeur *</label>
        <select name="CodQual" required>
          <option value="">-- Choisir --</option>
          <?= renderOptions($qualites, 'CodQual', 'LibQual', $old['CodQual']) ?>
        </select>
        <span class="hint">Lui-meme, pere, mere, tuteur, mandataire...</span>
      </div>
    </div>
    <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer</button>
      <a class="btn btn-muted" href="liste.php">Annuler</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
