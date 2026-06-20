<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();

$totalDemandeurs = (int) $pdo->query('SELECT COUNT(*) FROM demandeur')->fetchColumn();
$totalDemandes   = (int) $pdo->query('SELECT COUNT(*) FROM demande')->fetchColumn();
$totalDiplomes   = (int) $pdo->query('SELECT COUNT(*) FROM diplome')->fetchColumn();
$diplomesRetires = (int) $pdo->query("SELECT COUNT(*) FROM diplome WHERE EtatDiplome = 'Retire'")->fetchColumn();
$diplomesNonRetires = $totalDiplomes - $diplomesRetires;
$totalEncaisse   = (float) $pdo->query('SELECT COALESCE(SUM(MontantPaye), 0) FROM historiquepaiement')->fetchColumn();
$demandesAttente = (int) $pdo->query("SELECT COUNT(*) FROM demande WHERE StatutDemande = 'En attente'")->fetchColumn();
$demandesValidees = (int) $pdo->query("SELECT COUNT(*) FROM demande WHERE StatutDemande = 'Validee'")->fetchColumn();
$demandesRejetees = (int) $pdo->query("SELECT COUNT(*) FROM demande WHERE StatutDemande = 'Rejetee'")->fetchColumn();

$pageTitle = 'Tableau de bord';
require __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-value"><?= $totalDemandeurs ?></div>
    <div class="stat-label">Demandeurs enregistres</div>
  </div>
  <div class="stat-card">
    <div class="stat-value"><?= $totalDemandes ?></div>
    <div class="stat-label">Demandes enregistrees</div>
  </div>
  <div class="stat-card">
    <div class="stat-value"><?= $totalDiplomes ?></div>
    <div class="stat-label">Diplomes en base</div>
  </div>
  <div class="stat-card success">
    <div class="stat-value"><?= $diplomesRetires ?></div>
    <div class="stat-label">Diplomes retires</div>
  </div>
  <div class="stat-card warning">
    <div class="stat-value"><?= $diplomesNonRetires ?></div>
    <div class="stat-label">Diplomes non retires</div>
  </div>
  <div class="stat-card success">
    <div class="stat-value"><?= formatMontant($totalEncaisse) ?></div>
    <div class="stat-label">Total des paiements encaisses</div>
  </div>
  <div class="stat-card warning">
    <div class="stat-value"><?= $demandesAttente ?></div>
    <div class="stat-label">Demandes en attente</div>
  </div>
  <div class="stat-card success">
    <div class="stat-value"><?= $demandesValidees ?></div>
    <div class="stat-label">Demandes validees</div>
  </div>
  <div class="stat-card danger">
    <div class="stat-value"><?= $demandesRejetees ?></div>
    <div class="stat-label">Demandes rejetees</div>
  </div>
</div>

<div class="card">
  <h2 class="card-title">Acces rapide</h2>
  <div class="toolbar">
    <?php if (hasRole([ROLE_GUICHET])): ?><a class="btn" href="<?= BASE_URL ?>/demandeurs/ajouter.php">+ Nouveau demandeur</a><?php endif; ?>
    <?php if (hasRole([ROLE_GUICHET])): ?><a class="btn" href="<?= BASE_URL ?>/demandes/ajouter.php">+ Nouvelle demande</a><?php endif; ?>
    <?php if (hasRole([ROLE_VERIFICATION])): ?><a class="btn" href="<?= BASE_URL ?>/diplomes/liste.php">Verifier un diplome</a><?php endif; ?>
    <?php if (hasRole([ROLE_CAISSE])): ?><a class="btn" href="<?= BASE_URL ?>/paiements/ajouter.php">Encaisser un paiement</a><?php endif; ?>
    <?php if (hasRole([ROLE_RETRAIT])): ?><a class="btn" href="<?= BASE_URL ?>/retraits/ajouter.php">Enregistrer un retrait</a><?php endif; ?>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/rapports/index.php">Voir les etats de sortie</a>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
