<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_ADMIN]);

$id = (int) ($_GET['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT NumAct FROM agent WHERE MatriAg = :id');
$stmt->execute(['id' => $id]);
$agent = $stmt->fetch();

if (!$agent) {
    setFlash('danger', 'Agent introuvable.');
    redirectTo('/agents/liste.php');
}
if ($id === currentAgentId()) {
    setFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
    redirectTo('/agents/liste.php');
}

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM agent WHERE MatriAg = :id')->execute(['id' => $id]);
    $pdo->prepare('DELETE FROM personne WHERE NumAct = :numact')->execute(['numact' => $agent['NumAct']]);
    $pdo->commit();
    setFlash('success', 'Agent supprime avec succes.');
} catch (PDOException $e) {
    $pdo->rollBack();
    setFlash('danger', 'Impossible de supprimer cet agent : il est reference dans l\'historique (paiements, retraits ou validations). Desactivez-le plutot via "Modifier".');
}

redirectTo('/agents/liste.php');
