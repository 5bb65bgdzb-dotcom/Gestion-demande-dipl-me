<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirectTo('/dashboard/index.php');
}

$errors = [];
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $login = trim($_POST['login'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $errors[] = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } else {
        $agent = attemptLogin($login, $password);
        if ($agent === null) {
            $errors[] = 'Identifiant, mot de passe incorrect ou compte inactif.';
        } else {
            loginAgent($agent);
            redirectTo('/dashboard/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion - Diplomes d'Etat</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-wrapper">
  <div class="login-card">
    <h1>Delivrance des diplomes d'Etat<br><small>Connexion agent</small></h1>

    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="needs-validation" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <div class="form-group">
        <label for="login">Identifiant</label>
        <input type="text" id="login" name="login" required value="<?= e($login) ?>" autofocus>
      </div>
      <div class="form-group" style="margin-top:12px;">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required>
      </div>
      <div class="form-error-summary error" style="display:none;margin-top:8px;"></div>
      <div class="form-actions">
        <button type="submit" class="btn" style="width:100%;">Se connecter</button>
      </div>
    </form>

    <div class="demo-accounts">
      Comptes de demonstration : <code>admin/admin123</code>, <code>guichet1/agent123</code>,
      <code>verif1/agent123</code>, <code>caisse1/agent123</code>, <code>retrait1/agent123</code>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
