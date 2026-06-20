<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$id = (int) ($_GET['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT NumAct FROM demandeur WHERE MatriElev = :id');
$stmt->execute(['id' => $id]);
$demandeur = $stmt->fetch();

if (!$demandeur) {
    setFlash('danger', 'Demandeur introuvable.');
    redirectTo('/demandeurs/liste.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM demande WHERE MatriElev = :id');
$stmt->execute(['id' => $id]);
$nbDemandes = (int) $stmt->fetchColumn();

if ($nbDemandes > 0) {
    setFlash('danger', 'Impossible de supprimer ce demandeur : il possede ' . $nbDemandes . ' demande(s) liee(s).');
    redirectTo('/demandeurs/liste.php');
}

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM demandeur WHERE MatriElev = :id')->execute(['id' => $id]);
    $pdo->prepare('DELETE FROM personne WHERE NumAct = :numact')->execute(['numact' => $demandeur['NumAct']]);
    $pdo->commit();
    setFlash('success', 'Demandeur supprime avec succes.');
} catch (PDOException $e) {
    $pdo->rollBack();
    setFlash('danger', 'Erreur lors de la suppression : ' . $e->getMessage());
}

redirectTo('/demandeurs/liste.php');
