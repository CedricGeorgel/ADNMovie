<?php
/**
 * SETTINGS.PHP — Configuration publique (peut être commité).
 * Les secrets (clés API, mots de passe) sont dans config/secrets.php.
 */

// Jamais d'erreurs affichées au visiteur (chemins, requêtes) — elles vont dans le log PHP.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

define('SITE_NAME',            'ADN Movie');
define('SITE_URL',             'https://adnmovie.fr');
define('LEGAL_CONTACT_EMAIL',  'contact@adnmovie.fr');

require_once __DIR__ . '/features.php';

$secretsFile = __DIR__ . '/secrets.php';
if (!file_exists($secretsFile)) {
    die('Fichier secrets.php manquant. Copier secrets.example.php et remplir les valeurs.');
}
require_once $secretsFile;

// TMDB_API_KEY doit être définie dans config/secrets.php.
// Garde-fou : évite un fatal "constante indéfinie" si elle y manque encore.
if (!defined('TMDB_API_KEY')) {
    error_log('TMDB_API_KEY manquante dans config/secrets.php');
    define('TMDB_API_KEY', '');
}

/**
 * Retourne une connexion PDO singleton.
 * $fresh = true : jette la connexion courante et en ouvre une nouvelle (scripts longs, après « server has gone away »).
 */
function getPDO(bool $fresh = false): PDO {
    static $pdo = null;
    if ($fresh) $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]
        );
    }
    return $pdo;
}
