<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT NomFichier, CheminFichier FROM piecejustificative WHERE NumPiece = :id');
$stmt->execute(['id' => $id]);
$piece = $stmt->fetch();

if (!$piece || !$piece['CheminFichier']) {
    http_response_code(404);
    die('Fichier introuvable.');
}

$cheminDisque = UPLOAD_DIR . '/' . basename($piece['CheminFichier']);
if (!file_exists($cheminDisque)) {
    http_response_code(404);
    die('Fichier introuvable sur le serveur.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($cheminDisque) ?: 'application/octet-stream';
$nomTelecharge = $piece['NomFichier'] ?: basename($cheminDisque);

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $nomTelecharge . '"');
header('Content-Length: ' . filesize($cheminDisque));
readfile($cheminDisque);
exit;
