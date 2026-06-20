<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_ADMIN]);

$pdo = getPDO();
$errors = [];
$old = [
    'Nom' => '', 'PostNom' => '', 'Prenom' => '', 'CodSex' => '', 'CodLieu' => '', 'IdAdresse' => '',
    'Contact' => '', 'CodFonct' => '', 'Login' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    foreach ($old as $key => $default) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = (string) ($_POST['MotDePasse'] ?? '');

    if ($old['Nom'] === '') { $errors[] = 'Le nom est obligatoire.'; }
    if ($old['Prenom'] === '') { $errors[] = 'Le prenom est obligatoire.'; }
    if ($old['CodSex'] === '') { $errors[] = 'Le sexe est obligatoire.'; }
    if ($old['CodFonct'] === '') { $errors[] = 'La fonction est obligatoire.'; }
    if ($old['Login'] === '') { $errors[] = 'L\'identifiant de connexion est obligatoire.'; }
    if (strlen($password) < 6) { $errors[] = 'Le mot de passe doit contenir au moins 6 caracteres.'; }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM agent WHERE Login = :login');
        $stmt->execute(['login' => $old['Login']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Cet identifiant de connexion est deja utilise.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO personne (Nom, PostNom, Prenom, CodSex, CodLieu, IdAdresse) VALUES (:nom, :postnom, :prenom, :sex, :lieu, :adresse)'
            );
            $stmt->execute([
                'nom' => $old['Nom'], 'postnom' => $old['PostNom'] ?: null, 'prenom' => $old['Prenom'],
                'sex' => $old['CodSex'], 'lieu' => $old['CodLieu'] ?: null, 'adresse' => $old['IdAdresse'] ?: null,
            ]);
            $numAct = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO agent (NumAct, CodFonct, Contact, Login, MotDePasse, Statut)
                 VALUES (:numact, :fonct, :contact, :login, :mdp, :statut)'
            );
            $stmt->execute([
                'numact' => $numAct, 'fonct' => $old['CodFonct'], 'contact' => $old['Contact'] ?: null,
                'login' => $old['Login'], 'mdp' => password_hash($password, PASSWORD_BCRYPT), 'statut' => 'Actif',
            ]);

            $pdo->commit();
            setFlash('success', 'Agent enregistre avec succes.');
            redirectTo('/agents/liste.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
        }
    }
}

$sexes    = $pdo->query('SELECT CodSex, LibSex FROM sexe ORDER BY LibSex')->fetchAll();
$lieux    = $pdo->query('SELECT CodLieu, LibLieu FROM lieu ORDER BY LibLieu')->fetchAll();
$adresses = $pdo->query('SELECT IdAdresse, LibAdresse FROM adresse ORDER BY LibAdresse')->fetchAll();
$fonctions = $pdo->query('SELECT CodFonct, LibFonct, Role FROM fonction ORDER BY LibFonct')->fetchAll();

$pageTitle = 'Ajouter un agent';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:780px;">
  <h2 class="card-title">Enregistrement d'un agent</h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group"><label>Nom *</label><input type="text" name="Nom" required value="<?= e($old['Nom']) ?>"></div>
      <div class="form-group"><label>Postnom</label><input type="text" name="PostNom" value="<?= e($old['PostNom']) ?>"></div>
      <div class="form-group"><label>Prenom *</label><input type="text" name="Prenom" required value="<?= e($old['Prenom']) ?>"></div>
      <div class="form-group">
        <label>Sexe *</label>
        <select name="CodSex" required><option value="">-- Choisir --</option><?= renderOptions($sexes, 'CodSex', 'LibSex', $old['CodSex']) ?></select>
      </div>
      <div class="form-group">
        <label>Lieu de naissance</label>
        <select name="CodLieu"><option value="">-- Choisir --</option><?= renderOptions($lieux, 'CodLieu', 'LibLieu', $old['CodLieu']) ?></select>
      </div>
      <div class="form-group">
        <label>Adresse</label>
        <select name="IdAdresse"><option value="">-- Choisir --</option><?= renderOptions($adresses, 'IdAdresse', 'LibAdresse', $old['IdAdresse']) ?></select>
      </div>
      <div class="form-group"><label>Contact (telephone)</label><input type="text" name="Contact" value="<?= e($old['Contact']) ?>"></div>
      <div class="form-group">
        <label>Fonction *</label>
        <select name="CodFonct" required>
          <option value="">-- Choisir --</option>
          <?php foreach ($fonctions as $f): ?>
            <option value="<?= $f['CodFonct'] ?>" <?= (string)$old['CodFonct']===(string)$f['CodFonct']?'selected':'' ?>>
              <?= e($f['LibFonct']) ?> (<?= e($f['Role']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Identifiant de connexion *</label><input type="text" name="Login" required value="<?= e($old['Login']) ?>"></div>
      <div class="form-group"><label>Mot de passe *</label><input type="password" name="MotDePasse" required></div>
    </div>
    <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer</button>
      <a class="btn btn-muted" href="liste.php">Annuler</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
