<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$id = (int) ($_GET['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT StatutDemande FROM demande WHERE NumDemande = :id');
$stmt->execute(['id' => $id]);
$statut = $stmt->fetchColumn();

if ($statut === false) {
    setFlash('danger', 'Demande introuvable.');
    redirectTo('/demandes/liste.php');
}
if (in_array($statut, [STATUT_ANNULEE, STATUT_REJETEE], true)) {
    setFlash('warning', 'Cette demande est deja cloturee.');
    redirectTo('/demandes/fiche.php?id=' . $id);
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM retrait WHERE NumDemande = :id');
$stmt->execute(['id' => $id]);
if ((int) $stmt->fetchColumn() > 0) {
    setFlash('danger', 'Impossible d\'annuler : le diplome de cette demande a deja ete retire.');
    redirectTo('/demandes/fiche.php?id=' . $id);
}

$pdo->prepare('UPDATE demande SET StatutDemande = :s WHERE NumDemande = :id')
    ->execute(['s' => STATUT_ANNULEE, 'id' => $id]);

setFlash('success', 'Demande annulee.');
redirectTo('/demandes/fiche.php?id=' . $id);
