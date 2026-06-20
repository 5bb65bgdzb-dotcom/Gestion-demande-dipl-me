<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_VERIFICATION]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('/demandes/liste.php');
}
requireValidCsrf();

$id = (int) ($_POST['id'] ?? 0);
$motif = trim($_POST['motif'] ?? '');
$pdo = getPDO();

if ($motif === '') {
    setFlash('danger', 'Le motif de rejet est obligatoire.');
    redirectTo('/demandes/fiche.php?id=' . $id);
}

$stmt = $pdo->prepare('SELECT StatutDemande FROM demande WHERE NumDemande = :id');
$stmt->execute(['id' => $id]);
$statut = $stmt->fetchColumn();

if ($statut === false) {
    setFlash('danger', 'Demande introuvable.');
    redirectTo('/demandes/liste.php');
}
if ($statut !== STATUT_EN_ATTENTE) {
    setFlash('warning', 'Seule une demande "En attente" peut etre rejetee.');
    redirectTo('/demandes/fiche.php?id=' . $id);
}

$pdo->prepare(
    'UPDATE demande SET StatutDemande=:s, MotifRejet=:motif, MatriAgValidation=:agent, DateValidation=NOW() WHERE NumDemande=:id'
)->execute(['s' => STATUT_REJETEE, 'motif' => $motif, 'agent' => currentAgentId(), 'id' => $id]);

setFlash('success', 'Demande rejetee.');
redirectTo('/demandes/fiche.php?id=' . $id);
