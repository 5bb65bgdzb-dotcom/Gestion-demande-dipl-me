<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$pdo = getPDO();
$idDemande = (int) ($_GET['demande'] ?? $_POST['demande'] ?? 0);

$stmt = $pdo->prepare('SELECT NumDemande, NumeroDemande, StatutDemande FROM demande WHERE NumDemande = :id');
$stmt->execute(['id' => $idDemande]);
$demande = $stmt->fetch();

if (!$demande) {
    setFlash('danger', 'Demande introuvable.');
    redirectTo('/demandes/liste.php');
}
if ($demande['StatutDemande'] !== STATUT_EN_ATTENTE) {
    setFlash('warning', 'Les pieces ne peuvent etre ajoutees que pour une demande "En attente".');
    redirectTo('/demandes/fiche.php?id=' . $idDemande);
}

$errors = [];
$old = ['TypePiece' => '', 'Description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['TypePiece'] = trim($_POST['TypePiece'] ?? '');
    $old['Description'] = trim($_POST['Description'] ?? '');

    if ($old['TypePiece'] === '') {
        $errors[] = 'Le type de piece est obligatoire.';
    }
    if (empty($_FILES['fichier']['name'])) {
        $errors[] = 'Veuillez selectionner un fichier a televerser.';
    }

    $cheminFichier = null;
    $nomFichier = null;

    if (empty($errors) && isset($_FILES['fichier']) && $_FILES['fichier']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['fichier'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Erreur lors du televersement du fichier.';
        } elseif ($file['size'] > UPLOAD_MAX_SIZE) {
            $errors[] = 'Le fichier depasse la taille maximale autorisee (5 Mo).';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, UPLOAD_ALLOWED_EXT, true)) {
                $errors[] = 'Extension de fichier non autorisee. Formats acceptes : ' . implode(', ', UPLOAD_ALLOWED_EXT) . '.';
            } else {
                $nomFichier = basename($file['name']);
                $cheminFichier = 'demande_' . $idDemande . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $cheminFichier)) {
                    $errors[] = 'Impossible d\'enregistrer le fichier sur le serveur.';
                }
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO piecejustificative (TypePiece, Description, NumDemande, NomFichier, CheminFichier)
             VALUES (:type, :desc, :id, :nom, :chemin)'
        );
        $stmt->execute([
            'type' => $old['TypePiece'], 'desc' => $old['Description'] ?: null,
            'id' => $idDemande, 'nom' => $nomFichier, 'chemin' => $cheminFichier,
        ]);
        setFlash('success', 'Piece justificative ajoutee avec succes.');
        redirectTo('/demandes/fiche.php?id=' . $idDemande);
    }
}

$pageTitle = 'Ajouter une piece justificative';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:680px;">
  <h2 class="card-title">Piece justificative pour la demande <?= e($demande['NumeroDemande']) ?></h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="demande" value="<?= $idDemande ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Type de piece *</label>
        <select name="TypePiece" required>
          <option value="">-- Choisir --</option>
          <?php foreach (['Carte d\'identite', 'Attestation de naissance', 'Photo passeport', 'Bulletin scolaire', 'Autre'] as $t): ?>
            <option value="<?= e($t) ?>" <?= $old['TypePiece'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Fichier (PDF, JPG, PNG - 5 Mo max) *</label>
        <input type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png" required>
      </div>
      <div class="form-group" style="grid-column: 1 / -1;">
        <label>Description</label>
        <textarea name="Description" rows="2"><?= e($old['Description']) ?></textarea>
      </div>
    </div>
    <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer la piece</button>
      <a class="btn btn-muted" href="<?= BASE_URL ?>/demandes/fiche.php?id=<?= $idDemande ?>">Annuler</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
