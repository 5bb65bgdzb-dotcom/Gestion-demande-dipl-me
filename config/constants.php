<?php
/**
 * Constantes globales de l'application.
 */

// URL de base du projet sous XAMPP (sans slash final)
define('BASE_URL', '/DemandeDiplomes');

// Chemin disque racine du projet (sans slash final)
define('BASE_PATH', dirname(__DIR__));

// Dossier de stockage des pieces justificatives
define('UPLOAD_DIR', BASE_PATH . '/uploads/pieces');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5 Mo
define('UPLOAD_ALLOWED_EXT', ['pdf', 'jpg', 'jpeg', 'png']);

// Roles applicatifs (doivent correspondre a fonction.Role en base)
define('ROLE_ADMIN', 'admin');
define('ROLE_GUICHET', 'guichet');
define('ROLE_VERIFICATION', 'verification');
define('ROLE_CAISSE', 'caisse');
define('ROLE_RETRAIT', 'retrait');

// Statuts d'une demande
define('STATUT_EN_ATTENTE', 'En attente');
define('STATUT_VALIDEE', 'Validee');
define('STATUT_REJETEE', 'Rejetee');
define('STATUT_ANNULEE', 'Annulee');

// Etats d'un diplome
define('DIPLOME_DISPONIBLE', 'Disponible');
define('DIPLOME_RETIRE', 'Retire');
define('DIPLOME_INDISPONIBLE', 'Indisponible');

// Nom de la session PHP
define('SESSION_NAME', 'demandediplome_session');
