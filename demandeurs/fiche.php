<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET, ROLE_VERIFICATION]);

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT d.MatriElev, p.Nom, p.PostNom, p.Prenom, p.Telephone, p.DateNaissance,
            s.LibSex, l.LibLieu, a.LibAdresse, q.LibQual
     FROM demandeur d
     JOIN personne p ON p.NumAct = d.NumAct
     LEFT JOIN sexe s ON s.CodSex = p.CodSex
     LEFT JOIN lieu l ON l.CodLieu = p.CodLieu
     LEFT JOIN adresse a ON a.IdAdresse = p.IdAdresse
     LEFT JOIN qualite q ON q.CodQual = d.CodQual
     WHERE d.MatriElev = :id'
);
$stmt->execute(['id' => $id]);
$demandeur = $stmt->fetch();

if (!$demandeur) {
    setFlash('danger', 'Demandeur introuvable.');
    redirectTo('/demandeurs/liste.php');
}

$stmt = $pdo->prepare(
    "SELECT NumDemande, NumeroDemande, TypeDemande, StatutDemande, DateCreation
     FROM demande WHERE MatriElev = :id ORDER BY NumDemande DESC"
);
$stmt->execute(['id' => $id]);
$demandes = $stmt->fetchAll();

$badgeClass = [
    'En attente' => 'badge-attente', 'Validee' => 'badge-validee',
    'Rejetee' => 'badge-rejetee', 'Annulee' => 'badge-annulee',
];

$pageTitle = 'Fiche demandeur';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
  <a class="btn btn-outline" href="liste.php">&larr; Retour a la liste</a>
  <a class="btn" href="modifier.php?id=<?= $id ?>">Modifier ce demandeur</a>
</div>

<div class="fiche-grid">
  <div class="card fiche-section">
    <h3>Identite</h3>
    <dl>
      <dt>Matricule</dt><dd>D<?= str_pad((string)$id, 5, '0', STR_PAD_LEFT) ?></dd>
      <dt>Nom complet</dt><dd><?= e($demandeur['Nom'] . ' ' . $demandeur['PostNom'] . ' ' . $demandeur['Prenom']) ?></dd>
      <dt>Sexe</dt><dd><?= e($demandeur['LibSex']) ?></dd>
      <dt>Date de naissance</dt><dd><?= formatDate($demandeur['DateNaissance']) ?></dd>
      <dt>Lieu de naissance</dt><dd><?= e($demandeur['LibLieu'] ?? '-') ?></dd>
      <dt>Telephone</dt><dd><?= e($demandeur['Telephone'] ?? '-') ?></dd>
      <dt>Adresse</dt><dd><?= e($demandeur['LibAdresse'] ?? '-') ?></dd>
      <dt>Qualite</dt><dd><?= e($demandeur['LibQual']) ?></dd>
    </dl>
  </div>

  <div class="card fiche-section">
    <h3>Demandes introduites (<?= count($demandes) ?>)</h3>
    <?php if (empty($demandes)): ?>
      <p class="empty-state">Aucune demande pour ce demandeur.</p>
    <?php else: ?>
      <table class="data-table">
        <thead><tr><th>N°</th><th>Type</th><th>Statut</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($demandes as $dem): ?>
          <tr>
            <td><?= e($dem['NumeroDemande'] ?? ('#' . $dem['NumDemande'])) ?></td>
            <td><?= e($dem['TypeDemande']) ?></td>
            <td><span class="badge <?= $badgeClass[$dem['StatutDemande']] ?? '' ?>"><?= e($dem['StatutDemande']) ?></span></td>
            <td><?= formatDate($dem['DateCreation']) ?></td>
            <td><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/demandes/fiche.php?id=<?= $dem['NumDemande'] ?>">Voir</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
