<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT d.MatriElev, d.CodQual, p.NumAct, p.Nom, p.PostNom, p.Prenom, p.CodSex, p.CodLieu, p.IdAdresse,
            p.Telephone, p.DateNaissance
     FROM demandeur d JOIN personne p ON p.NumAct = d.NumAct
     WHERE d.MatriElev = :id'
);
$stmt->execute(['id' => $id]);
$demandeur = $stmt->fetch();

if (!$demandeur) {
    setFlash('danger', 'Demandeur introuvable.');
    redirectTo('/demandeurs/liste.php');
}

$errors = [];
$old = $demandeur;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['Nom']       = trim($_POST['Nom'] ?? '');
    $old['PostNom']   = trim($_POST['PostNom'] ?? '');
    $old['Prenom']    = trim($_POST['Prenom'] ?? '');
    $old['CodSex']    = $_POST['CodSex'] ?? '';
    $old['CodLieu']   = $_POST['CodLieu'] ?? '';
    $old['IdAdresse'] = $_POST['IdAdresse'] ?? '';
    $old['CodQual']   = $_POST['CodQual'] ?? '';
    $old['Telephone'] = trim($_POST['Telephone'] ?? '');
    $old['DateNaissance'] = trim($_POST['DateNaissance'] ?? '');

    if ($old['Nom'] === '') { $errors[] = 'Le nom est obligatoire.'; }
    if ($old['Prenom'] === '') { $errors[] = 'Le prenom est obligatoire.'; }
    if ($old['CodSex'] === '') { $errors[] = 'Le sexe est obligatoire.'; }
    if ($old['CodQual'] === '') { $errors[] = 'La qualite du demandeur est obligatoire.'; }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'UPDATE personne SET Nom=:nom, PostNom=:postnom, Prenom=:prenom, CodSex=:sex, CodLieu=:lieu, IdAdresse=:adresse,
                                     Telephone=:tel, DateNaissance=:naiss
                 WHERE NumAct = :numact'
            );
            $stmt->execute([
                'nom' => $old['Nom'], 'postnom' => $old['PostNom'] ?: null, 'prenom' => $old['Prenom'],
                'sex' => $old['CodSex'], 'lieu' => $old['CodLieu'] ?: null, 'adresse' => $old['IdAdresse'] ?: null,
                'tel' => $old['Telephone'] ?: null, 'naiss' => $old['DateNaissance'] ?: null,
                'numact' => $demandeur['NumAct'],
            ]);

            $stmt = $pdo->prepare('UPDATE demandeur SET CodQual = :qual WHERE MatriElev = :id');
            $stmt->execute(['qual' => $old['CodQual'], 'id' => $id]);

            $pdo->commit();
            setFlash('success', 'Demandeur modifie avec succes.');
            redirectTo('/demandeurs/liste.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Erreur lors de la modification : ' . $e->getMessage();
        }
    }
}

$sexes    = $pdo->query('SELECT CodSex, LibSex FROM sexe ORDER BY LibSex')->fetchAll();
$lieux    = $pdo->query('SELECT CodLieu, LibLieu FROM lieu ORDER BY LibLieu')->fetchAll();
$adresses = $pdo->query('SELECT IdAdresse, LibAdresse FROM adresse ORDER BY LibAdresse')->fetchAll();
$qualites = $pdo->query('SELECT CodQual, LibQual FROM qualite ORDER BY LibQual')->fetchAll();

$pageTitle = 'Modifier un demandeur';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:760px;">
  <h2 class="card-title">Modification du demandeur D<?= str_pad((string)$id, 5, '0', STR_PAD_LEFT) ?></h2>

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
          <?= renderOptions($qualites, 'CodQual', 'LibQual', $old['CodQual']) ?>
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
