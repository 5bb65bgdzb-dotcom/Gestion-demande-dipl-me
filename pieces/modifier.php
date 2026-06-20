<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM piecejustificative WHERE NumPiece = :id');
$stmt->execute(['id' => $id]);
$piece = $stmt->fetch();

if (!$piece) {
    setFlash('danger', 'Piece justificative introuvable.');
    redirectTo('/demandes/liste.php');
}

$errors = [];
$old = $piece;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $old['TypePiece'] = trim($_POST['TypePiece'] ?? '');
    $old['Description'] = trim($_POST['Description'] ?? '');

    if ($old['TypePiece'] === '') {
        $errors[] = 'Le type de piece est obligatoire.';
    }

    $cheminFichier = $piece['CheminFichier'];
    $nomFichier = $piece['NomFichier'];

    if (empty($errors) && !empty($_FILES['fichier']['name'])) {
        $file = $_FILES['fichier'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Erreur lors du televersement du fichier.';
        } elseif ($file['size'] > UPLOAD_MAX_SIZE) {
            $errors[] = 'Le fichier depasse la taille maximale autorisee (5 Mo).';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, UPLOAD_ALLOWED_EXT, true)) {
                $errors[] = 'Extension de fichier non autorisee.';
            } else {
                $ancienChemin = $cheminFichier;
                $nomFichier = basename($file['name']);
                $cheminFichier = 'demande_' . $piece['NumDemande'] . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $cheminFichier)) {
                    $errors[] = 'Impossible d\'enregistrer le nouveau fichier.';
                } elseif ($ancienChemin && file_exists(UPLOAD_DIR . '/' . $ancienChemin)) {
                    unlink(UPLOAD_DIR . '/' . $ancienChemin);
                }
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE piecejustificative SET TypePiece=:type, Description=:desc, NomFichier=:nom, CheminFichier=:chemin
             WHERE NumPiece=:id'
        );
        $stmt->execute([
            'type' => $old['TypePiece'], 'desc' => $old['Description'] ?: null,
            'nom' => $nomFichier, 'chemin' => $cheminFichier, 'id' => $id,
        ]);
        setFlash('success', 'Piece justificative modifiee avec succes.');
        redirectTo('/demandes/fiche.php?id=' . $piece['NumDemande']);
    }
}

$pageTitle = 'Modifier une piece justificative';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:680px;">
  <h2 class="card-title">Modification de la piece justificative</h2>

  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Type de piece *</label>
        <select name="TypePiece" required>
          <?php foreach (['Carte d\'identite', 'Attestation de naissance', 'Photo passeport', 'Bulletin scolaire', 'Autre'] as $t): ?>
            <option value="<?= e($t) ?>" <?= $old['TypePiece'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Remplacer le fichier (optionnel)</label>
        <input type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png">
        <span class="hint">Fichier actuel : <?= e($old['NomFichier'] ?? 'aucun') ?></span>
      </div>
      <div class="form-group" style="grid-column: 1 / -1;">
        <label>Description</label>
        <textarea name="Description" rows="2"><?= e($old['Description']) ?></textarea>
      </div>
    </div>
    <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
    <div class="form-actions">
      <button type="submit" class="btn">Enregistrer les modifications</button>
      <a class="btn btn-muted" href="<?= BASE_URL ?>/demandes/fiche.php?id=<?= $piece['NumDemande'] ?>">Annuler</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
