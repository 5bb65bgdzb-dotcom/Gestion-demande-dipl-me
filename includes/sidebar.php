<?php
/**
 * Menu de navigation lateral, filtre selon le role de l'agent connecte.
 */
$navItems = [
    ['label' => 'Tableau de bord',        'url' => '/dashboard/index.php',     'roles' => null],
    ['label' => 'Demandeurs',             'url' => '/demandeurs/liste.php',    'roles' => [ROLE_GUICHET]],
    ['label' => 'Demandes',               'url' => '/demandes/liste.php',      'roles' => [ROLE_GUICHET, ROLE_VERIFICATION]],
    ['label' => 'Diplomes',               'url' => '/diplomes/liste.php',      'roles' => [ROLE_VERIFICATION]],
    ['label' => 'Paiements',              'url' => '/paiements/liste.php',     'roles' => [ROLE_CAISSE]],
    ['label' => 'Retraits',               'url' => '/retraits/liste.php',      'roles' => [ROLE_RETRAIT]],
    ['label' => 'Agents',                 'url' => '/agents/liste.php',        'roles' => [ROLE_ADMIN]],
    ['label' => 'Referentiels',           'url' => '/referentiels/index.php',  'roles' => [ROLE_ADMIN]],
    ['label' => 'Etats de sortie',        'url' => '/rapports/index.php',      'roles' => null],
];
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
?>
<nav class="sidebar no-print" id="sidebar">
  <div class="sidebar-brand">
    <span>Diplomes d'Etat</span>
  </div>
  <ul class="sidebar-nav">
    <?php foreach ($navItems as $item): ?>
      <?php if ($item['roles'] !== null && !hasRole($item['roles'])) { continue; } ?>
      <li class="<?= str_contains($currentUri, $item['url']) ? 'active' : '' ?>">
        <a href="<?= BASE_URL . $item['url'] ?>"><?= e($item['label']) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>
</nav>
