<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);
$term = trim($_GET['term'] ?? '');

$resultats = [];
if (!$id && $term !== '') {
    $stmt = $pdo->prepare(
        "SELECT de.NumDemande, de.NumeroDemande, p.Nom, p.PostNom, p.Prenom
         FROM demande de JOIN demandeur d ON d.MatriElev = de.MatriElev JOIN personne p ON p.NumAct = d.NumAct
         WHERE de.NumeroDemande LIKE :t1 OR p.Nom LIKE :t2 OR p.Prenom LIKE :t3
         ORDER BY de.NumDemande DESC LIMIT 20"
    );
    $like = '%' . $term . '%';
    $stmt->execute(['t1' => $like, 't2' => $like, 't3' => $like]);
    $resultats = $stmt->fetchAll();
}

$demande = null;
$pieces = [];
if ($id) {
    $stmt = $pdo->prepare(
        "SELECT de.NumDemande, de.NumeroDemande, de.TypeDemande, de.StatutDemande,
                dm.MatriElev, p.Nom, p.PostNom, p.Prenom, p.DateNaissance,
                s.LibSex,
                ad.Avenue, ad.NumeroParcelle, ad.Quartier, ad.Commune,
                an.LibAnnee AS AnneeScolaireDiplome
         FROM demande de
         JOIN demandeur dm ON dm.MatriElev = de.MatriElev
         JOIN personne p ON p.NumAct = dm.NumAct
         LEFT JOIN sexe s ON s.CodSex = p.CodSex
         LEFT JOIN adresse ad ON ad.IdAdresse = p.IdAdresse
         LEFT JOIN (SELECT NumDemande, MAX(IdConcerner) AS MaxId FROM concerner1 GROUP BY NumDemande) latest
           ON latest.NumDemande = de.NumDemande
         LEFT JOIN concerner1 c ON c.IdConcerner = latest.MaxId
         LEFT JOIN anneescolaire an ON an.CodAnnee = c.CodAnnee
         WHERE de.NumDemande = :id"
    );
    $stmt->execute(['id' => $id]);
    $demande = $stmt->fetch();

    if ($demande) {
        $stmt = $pdo->prepare('SELECT NumPiece FROM piecejustificative WHERE NumDemande = :id ORDER BY NumPiece');
        $stmt->execute(['id' => $id]);
        $pieces = array_column($stmt->fetchAll(), 'NumPiece');
    }
}

$pageTitle = "Formulaire de demande d'un diplome";
require __DIR__ . '/../includes/header.php';
?>

<?php if (!$demande): ?>
<div class="card no-print">
  <h2 class="card-title">Etat de sortie n°5 - Formulaire de demande d'un diplome</h2>
  <p>Recherchez la demande (numero ou nom du demandeur) pour generer son formulaire.</p>
  <form method="get">
    <input type="text" name="term" placeholder="N° demande ou nom du demandeur" value="<?= e($term) ?>" style="min-width:300px;">
    <button class="btn" type="submit">Rechercher</button>
  </form>

  <?php if ($term !== ''): ?>
    <?php if (empty($resultats)): ?>
      <p class="empty-state">Aucune demande trouvee.</p>
    <?php else: ?>
      <table class="data-table" style="margin-top:14px;">
        <thead><tr><th>N° demande</th><th>Demandeur</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($resultats as $r): ?>
          <tr>
            <td><?= e($r['NumeroDemande']) ?></td>
            <td><?= e($r['Nom'].' '.$r['PostNom'].' '.$r['Prenom']) ?></td>
            <td><a class="btn btn-sm" href="?id=<?= $r['NumDemande'] ?>">Generer le formulaire</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php else: ?>

<div class="toolbar no-print">
  <a class="btn btn-outline" href="formulaire_demande.php">&larr; Nouvelle recherche</a>
  <div>
    <button class="btn btn-outline" type="button" onclick="window.print()">Imprimer</button>
    <a class="btn" href="pdf_formulaire_demande.php?id=<?= $id ?>" target="_blank">Telecharger PDF</a>
  </div>
</div>

<div class="card" style="max-width:820px;margin:0 auto;">
  <div class="report-header">
    <h2>Formulaire de demande d'un diplome</h2>
    <p>Demande N° <?= e($demande['NumeroDemande']) ?></p>
  </div>

  <div class="fiche-grid">
    <div class="fiche-section">
      <dl>
        <dt>Numero demandeur</dt><dd>D<?= str_pad((string)$demande['MatriElev'], 5, '0', STR_PAD_LEFT) ?></dd>
        <dt>Annee scolaire</dt><dd><?= e($demande['AnneeScolaireDiplome'] ?? '-') ?></dd>
        <dt>Type demande</dt><dd><?= e($demande['TypeDemande']) ?></dd>
        <dt>Sexe</dt><dd><?= e($demande['LibSex']) ?></dd>
        <dt>Statut demande</dt><dd><?= e($demande['StatutDemande']) ?></dd>
      </dl>
    </div>
    <div class="fiche-section">
      <dl>
        <dt>Annee scolaire diplome</dt><dd><?= e($demande['AnneeScolaireDiplome'] ?? '-') ?></dd>
        <dt>Nom demandeur</dt><dd><?= e($demande['Nom']) ?></dd>
        <dt>Post nom</dt><dd><?= e($demande['PostNom']) ?></dd>
        <dt>Prenom</dt><dd><?= e($demande['Prenom']) ?></dd>
        <dt>Date naissance</dt><dd><?= formatDate($demande['DateNaissance']) ?></dd>
        <dt>Numero piece(s) justificative(s)</dt>
        <dd><?= empty($pieces) ? '-' : implode(', ', array_map(fn($n) => 'N°' . $n, $pieces)) ?></dd>
      </dl>
    </div>
  </div>

  <div class="fiche-section" style="margin-top:14px;">
    <h3>Adresse du demandeur</h3>
    <dl>
      <dt>Avenue</dt><dd><?= e($demande['Avenue'] ?: '-') ?></dd>
      <dt>Numero parcelle</dt><dd><?= e($demande['NumeroParcelle'] ?: '-') ?></dd>
      <dt>Quartier</dt><dd><?= e($demande['Quartier'] ?: '-') ?></dd>
      <dt>Commune</dt><dd><?= e($demande['Commune'] ?: '-') ?></dd>
    </dl>
  </div>

  <p style="text-align:right;margin-top:40px;">Fait a Kinshasa, le ..... / ..... / ..........</p>
  <div class="fiche-grid" style="margin-top:30px;">
    <div style="text-align:center;">Signature de l'agent</div>
    <div style="text-align:center;">Signature du demandeur</div>
  </div>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
