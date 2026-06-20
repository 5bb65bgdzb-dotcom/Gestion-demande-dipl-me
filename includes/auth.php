<?php
/**
 * Authentification, gestion de session et controle d'acces par role (RBAC).
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

/**
 * Authentifie un agent par login/mot de passe.
 * Retourne les infos de l'agent (incluant identite et role) ou null si echec.
 */
function attemptLogin(string $login, string $password): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare(
        'SELECT a.MatriAg, a.Login, a.MotDePasse, a.Statut,
                p.Nom, p.PostNom, p.Prenom,
                f.CodFonct, f.LibFonct, f.Role
         FROM agent a
         JOIN personne p ON p.NumAct = a.NumAct
         JOIN fonction f ON f.CodFonct = a.CodFonct
         WHERE a.Login = :login'
    );
    $stmt->execute(['login' => $login]);
    $agent = $stmt->fetch();

    if (!$agent || $agent['Statut'] !== 'Actif') {
        return null;
    }
    if (!password_verify($password, (string) $agent['MotDePasse'])) {
        return null;
    }

    return $agent;
}

function loginAgent(array $agent): void
{
    session_regenerate_id(true);
    $_SESSION['agent_id']     = (int) $agent['MatriAg'];
    $_SESSION['agent_login']  = $agent['Login'];
    $_SESSION['agent_nom']    = trim($agent['Nom'] . ' ' . $agent['PostNom'] . ' ' . $agent['Prenom']);
    $_SESSION['agent_fonct']  = $agent['LibFonct'];
    $_SESSION['agent_role']   = $agent['Role'];
}

function logoutAgent(): void
{
    $_SESSION = [];
    session_destroy();
}

function isLoggedIn(): bool
{
    return isset($_SESSION['agent_id']);
}

function currentAgentId(): ?int
{
    return $_SESSION['agent_id'] ?? null;
}

function currentRole(): ?string
{
    return $_SESSION['agent_role'] ?? null;
}

/** Redirige vers le login si l'utilisateur n'est pas connecte. */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

/**
 * Exige que l'agent connecte possede l'un des roles donnes.
 * Le role 'admin' a toujours acces (bypass).
 */
function requireRole(array $roles): void
{
    requireLogin();
    if (currentRole() === ROLE_ADMIN) {
        return;
    }
    if (!in_array(currentRole(), $roles, true)) {
        http_response_code(403);
        echo "<h2>Acces refuse</h2><p>Vous n'avez pas les droits necessaires pour acceder a cette page.</p>";
        echo '<p><a href="' . BASE_URL . '/dashboard/index.php">Retour au tableau de bord</a></p>';
        exit;
    }
}

/** Verifie (sans interrompre la requete) si l'agent connecte a l'un des roles donnes. */
function hasRole(array $roles): bool
{
    return isLoggedIn() && (currentRole() === ROLE_ADMIN || in_array(currentRole(), $roles, true));
}

/** Genere (une fois) et retourne le jeton CSRF de la session courante. */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Verifie le jeton CSRF soumis par un formulaire. */
function verifyCsrf(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Stoppe la requete si le jeton CSRF est invalide (a appeler sur chaque POST). */
function requireValidCsrf(): void
{
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        die('Jeton de securite invalide. Veuillez recharger la page et reessayer.');
    }
}
