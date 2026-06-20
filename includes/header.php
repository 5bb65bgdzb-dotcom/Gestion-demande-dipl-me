<?php
/**
 * En-tete HTML commun. Chaque page definit $pageTitle avant d'inclure ce fichier.
 * Suppose que includes/auth.php a deja ete charge (session + RBAC).
 */
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Gestion des diplomes d\'Etat';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> - Diplomes d'Etat</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/print.css" media="print">
</head>
<body>
<div class="app-layout">
<?php if (isLoggedIn()): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
<?php endif; ?>
  <div class="app-main">
    <?php if (isLoggedIn()): ?>
    <header class="topbar no-print">
      <button id="burger" class="burger" type="button" aria-label="Menu">&#9776;</button>
      <h1 class="page-title"><?= e($pageTitle) ?></h1>
      <div class="topbar-user">
        <span><?= e($_SESSION['agent_nom'] ?? '') ?> <small>(<?= e($_SESSION['agent_fonct'] ?? '') ?>)</small></span>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-sm btn-outline">Deconnexion</a>
      </div>
    </header>
    <?php endif; ?>
    <main class="content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
