<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_VERIFICATION]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('/demandes/liste.php');
}
requireValidCsrf();

$id = (int) ($_POST['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT StatutDemande FROM demande WHERE NumDemande = :id');
$stmt->execute(['id' => $id]);
$statut = $stmt->fetchColumn();

if ($statut === false) {
    setFlash('danger', 'Demande introuvable.');
    redirectTo('/demandes/liste.php');
}
if ($statut !== STATUT_EN_ATTENTE) {
    setFlash('warning', 'Seule une demande "En attente" peut etre validee.');
    redirectTo('/demandes/fiche.php?id=' . $id);
}

$diplome = getDiplomeAssocie($pdo, $id);
if (!$diplome || $diplome['StatutVerification'] !== 'Disponible') {
    setFlash('danger', 'Validation impossible : aucun diplome disponible n\'est associe a cette demande. Effectuez la verification/association du diplome.');
    redirectTo('/demandes/fiche.php?id=' . $id);
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM piecejustificative WHERE NumDemande = :id');
$stmt->execute(['id' => $id]);
$nbPieces = (int) $stmt->fetchColumn();

if ($nbPieces < 1) {
    setFlash('danger', 'Validation impossible : aucune piece justificative n\'a ete deposee pour cette demande.');
    redirectTo('/demandes/fiche.php?id=' . $id);
}

$pdo->prepare(
    'UPDATE demande SET StatutDemande=:s, MatriAgValidation=:agent, DateValidation=NOW(), MotifRejet=NULL WHERE NumDemande=:id'
)->execute(['s' => STATUT_VALIDEE, 'agent' => currentAgentId(), 'id' => $id]);

setFlash('success', 'Demande validee avec succes.');
redirectTo('/demandes/fiche.php?id=' . $id);
