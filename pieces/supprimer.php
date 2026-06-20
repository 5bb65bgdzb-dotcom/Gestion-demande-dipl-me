<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_GUICHET]);

$id = (int) ($_GET['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT * FROM piecejustificative WHERE NumPiece = :id');
$stmt->execute(['id' => $id]);
$piece = $stmt->fetch();

if (!$piece) {
    setFlash('danger', 'Piece justificative introuvable.');
    redirectTo('/demandes/liste.php');
}

$pdo->prepare('DELETE FROM piecejustificative WHERE NumPiece = :id')->execute(['id' => $id]);

if ($piece['CheminFichier'] && file_exists(UPLOAD_DIR . '/' . $piece['CheminFichier'])) {
    unlink(UPLOAD_DIR . '/' . $piece['CheminFichier']);
}

setFlash('success', 'Piece justificative supprimee.');
redirectTo('/demandes/fiche.php?id=' . $piece['NumDemande']);
