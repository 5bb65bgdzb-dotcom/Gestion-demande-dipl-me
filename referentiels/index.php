<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_ADMIN]);

$pdo = getPDO();

// Whitelist des tables de reference administrables (jamais alimente par l'utilisateur).
$referentiels = [
    'sexe'          => ['table' => 'sexe', 'pk' => 'CodSex', 'label' => 'Sexe',
                         'fields' => [['name' => 'LibSex', 'label' => 'Libelle', 'type' => 'text']]],
    'lieu'          => ['table' => 'lieu', 'pk' => 'CodLieu', 'label' => 'Lieu de naissance',
                         'fields' => [['name' => 'LibLieu', 'label' => 'Libelle', 'type' => 'text']]],
    'adresse'       => ['table' => 'adresse', 'pk' => 'IdAdresse', 'label' => 'Adresse',
                         'fields' => [
                             ['name' => 'Avenue', 'label' => 'Avenue', 'type' => 'text', 'required' => false],
                             ['name' => 'NumeroParcelle', 'label' => 'N° parcelle', 'type' => 'text', 'required' => false],
                             ['name' => 'Quartier', 'label' => 'Quartier', 'type' => 'text', 'required' => false],
                             ['name' => 'Commune', 'label' => 'Commune', 'type' => 'text', 'required' => false],
                         ]],
    'qualite'       => ['table' => 'qualite', 'pk' => 'CodQual', 'label' => 'Qualite du demandeur',
                         'fields' => [['name' => 'LibQual', 'label' => 'Libelle', 'type' => 'text']]],
    'fonction'      => ['table' => 'fonction', 'pk' => 'CodFonct', 'label' => 'Fonction des agents',
                         'fields' => [
                             ['name' => 'LibFonct', 'label' => 'Libelle', 'type' => 'text'],
                             ['name' => 'Role', 'label' => 'Role applicatif', 'type' => 'select',
                              'options' => ['admin', 'guichet', 'verification', 'caisse', 'retrait']],
                         ]],
    'frais'         => ['table' => 'frais', 'pk' => 'CodFrais', 'label' => 'Frais',
                         'fields' => [
                             ['name' => 'LibFrais', 'label' => 'Libelle', 'type' => 'text'],
                             ['name' => 'Montant', 'label' => 'Montant ($)', 'type' => 'number'],
                         ]],
    'classe'        => ['table' => 'classe', 'pk' => 'CodClas', 'label' => 'Classe',
                         'fields' => [['name' => 'LibClas', 'label' => 'Libelle', 'type' => 'text']]],
    'anneescolaire' => ['table' => 'anneescolaire', 'pk' => 'CodAnnee', 'label' => 'Annee scolaire',
                         'fields' => [['name' => 'LibAnnee', 'label' => 'Libelle', 'type' => 'text']]],
];

$type = $_GET['type'] ?? $_POST['type'] ?? 'sexe';
if (!isset($referentiels[$type])) {
    $type = 'sexe';
}
$conf = $referentiels[$type];
$table = $conf['table'];
$pk = $conf['pk'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM $table WHERE $pk = :id")->execute(['id' => $id]);
            setFlash('success', 'Element supprime.');
        } catch (PDOException $e) {
            setFlash('danger', 'Suppression impossible : cet element est utilise ailleurs dans l\'application.');
        }
        redirectTo('/referentiels/index.php?type=' . $type);
    }

    $values = [];
    foreach ($conf['fields'] as $field) {
        $val = trim($_POST[$field['name']] ?? '');
        if ($val === '' && ($field['required'] ?? true)) {
            $errors[] = $field['label'] . ' est obligatoire.';
        }
        $values[$field['name']] = $val;
    }

    // L'adresse est saisie sous forme de champs structures ; LibAdresse (colonne
    // obligatoire, utilisee partout ailleurs pour l'affichage) est derive automatiquement.
    if ($type === 'adresse' && empty($errors)) {
        $libelle = trim(implode(', ', array_filter([
            $values['Avenue'] !== '' ? 'Av. ' . $values['Avenue'] : '',
            $values['NumeroParcelle'] !== '' ? 'n° ' . $values['NumeroParcelle'] : '',
            $values['Quartier'] !== '' ? 'Q. ' . $values['Quartier'] : '',
            $values['Commune'] !== '' ? 'Commune de ' . $values['Commune'] : '',
        ])));
        if ($libelle === '') {
            $errors[] = 'Veuillez renseigner au moins un champ de l\'adresse.';
        } else {
            $values['LibAdresse'] = $libelle;
        }
    }

    if (empty($errors)) {
        if ($action === 'create') {
            $cols = implode(', ', array_keys($values));
            $placeholders = implode(', ', array_map(fn($c) => ':' . $c, array_keys($values)));
            $pdo->prepare("INSERT INTO $table ($cols) VALUES ($placeholders)")->execute($values);
            setFlash('success', 'Element ajoute avec succes.');
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $set = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($values)));
            $values['id'] = $id;
            $pdo->prepare("UPDATE $table SET $set WHERE $pk = :id")->execute($values);
            setFlash('success', 'Element modifie avec succes.');
        }
        redirectTo('/referentiels/index.php?type=' . $type);
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE $pk = :id");
    $stmt->execute(['id' => $editId]);
    $editRow = $stmt->fetch();
}

$rows = $pdo->query("SELECT * FROM $table ORDER BY $pk DESC")->fetchAll();

$pageTitle = 'Referentiels - ' . $conf['label'];
require __DIR__ . '/../includes/header.php';
?>

<div class="tabs">
  <?php foreach ($referentiels as $key => $c): ?>
    <a class="<?= $key === $type ? 'active' : '' ?>" href="?type=<?= $key ?>"><?= e($c['label']) ?></a>
  <?php endforeach; ?>
</div>

<div class="fiche-grid">
  <div class="card fiche-section">
    <h3><?= $editRow ? 'Modifier' : 'Ajouter' ?> - <?= e($conf['label']) ?></h3>

    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post" class="needs-validation" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="type" value="<?= e($type) ?>">
      <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
      <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow[$pk] ?>"><?php endif; ?>
      <div class="form-grid">
        <?php foreach ($conf['fields'] as $field): $req = $field['required'] ?? true; ?>
          <div class="form-group">
            <label><?= e($field['label']) ?><?= $req ? ' *' : '' ?></label>
            <?php if ($field['type'] === 'select'): ?>
              <select name="<?= $field['name'] ?>" <?= $req ? 'required' : '' ?>>
                <?php foreach ($field['options'] as $opt): ?>
                  <option value="<?= e($opt) ?>" <?= ($editRow[$field['name']] ?? '') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <input type="text" <?= $field['type'] === 'number' ? 'data-type="number"' : '' ?> name="<?= $field['name'] ?>" <?= $req ? 'required' : '' ?>
                     value="<?= e($editRow[$field['name']] ?? '') ?>">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
      <div class="form-actions">
        <button type="submit" class="btn"><?= $editRow ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($editRow): ?><a class="btn btn-muted" href="?type=<?= $type ?>">Annuler</a><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="card fiche-section">
    <h3>Liste - <?= e($conf['label']) ?></h3>
    <?php if (empty($rows)): ?>
      <p class="empty-state">Aucun element enregistre.</p>
    <?php else: ?>
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <?php foreach ($conf['fields'] as $field): ?><th><?= e($field['label']) ?></th><?php endforeach; ?>
            <?php if ($type === 'adresse'): ?><th>Libelle complet</th><?php endif; ?>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
          <tr>
            <td><?= $row[$pk] ?></td>
            <?php foreach ($conf['fields'] as $field): ?>
              <td><?= e($field['name'] === 'Montant' ? formatMontant($row[$field['name']]) : $row[$field['name']]) ?></td>
            <?php endforeach; ?>
            <?php if ($type === 'adresse'): ?><td><?= e($row['LibAdresse']) ?></td><?php endif; ?>
            <td>
              <a class="btn btn-sm btn-outline" href="?type=<?= $type ?>&edit=<?= $row[$pk] ?>">Modifier</a>
              <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="type" value="<?= e($type) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row[$pk] ?>">
                <button type="submit" class="btn btn-sm btn-danger" data-confirm="Supprimer cet element ?">Supprimer</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
