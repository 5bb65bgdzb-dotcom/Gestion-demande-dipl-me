<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pageTitle = 'Etats de sortie';
require __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
  <div class="card">
    <h3 class="card-title">1. Historique des demandes par date</h3>
    <p>Liste de toutes les demandes introduites, filtrable par periode, avec le total des demandes par date.</p>
    <a class="btn" href="historique_demandes.php">Consulter</a>
  </div>
  <div class="card">
    <h3 class="card-title">2. Statistique des diplomes retires</h3>
    <p>Liste des diplomes retires a une date donnee, avec le total des diplomes retires.</p>
    <a class="btn" href="statistique_retraits.php">Consulter</a>
  </div>
  <div class="card">
    <h3 class="card-title">3. Historique des paiements par annee scolaire</h3>
    <p>Liste des paiements encaisses pour une annee scolaire donnee, avec le total des montants encaisses.</p>
    <a class="btn" href="historique_paiements.php">Consulter</a>
  </div>
  <div class="card">
    <h3 class="card-title">4. Liste des demandeurs par qualite</h3>
    <p>Liste de tous les demandeurs regroupes par qualite, avec le total par qualite et le total general.</p>
    <a class="btn" href="liste_demandeurs_qualite.php">Consulter</a>
  </div>
  <div class="card">
    <h3 class="card-title">5. Formulaire de demande d'un diplome</h3>
    <p>Formulaire imprimable recapitulant une demande precise (identite, adresse, pieces deposees).</p>
    <a class="btn" href="formulaire_demande.php">Generer</a>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
