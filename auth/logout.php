<?php
require_once __DIR__ . '/../includes/auth.php';

logoutAgent();
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
