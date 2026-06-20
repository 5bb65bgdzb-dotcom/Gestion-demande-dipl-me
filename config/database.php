<?php
/**
 * Connexion PDO unique a la base demandediplome_db (MySQL/MariaDB sous XAMPP).
 * Toutes les requetes de l'application doivent utiliser cette instance
 * avec des requetes preparees (jamais de concatenation de valeurs utilisateur).
 */

require_once __DIR__ . '/constants.php';

define('DB_HOST', 'localhost');
define('DB_NAME', 'demandediplome_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Emulation activee pour autoriser la reutilisation d'un meme parametre nomme
            // plusieurs fois dans une requete (frequent dans les filtres de recherche).
            // Les valeurs restent liees (jamais concatenees) : aucune perte de protection
            // contre les injections SQL.
            PDO::ATTR_EMULATE_PREPARES   => true,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Erreur de connexion a la base de donnees. Verifiez que MySQL est demarre dans XAMPP.');
        }
    }

    return $pdo;
}
