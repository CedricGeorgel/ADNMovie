<?php
/**
 * API_ADMIN_BACKTEST_RECO.PHP — Accès web au backtest des résonances (TEMP/backtest_reco.php).
 * Le dossier TEMP/ est interdit au web (TEMP/.htaccess) : cette page, réservée aux admins et
 * superadmins, exécute le script à sa place. Lecture seule, rien n'est écrit en base.
 *
 *   /api/api_admin_backtest_reco.php
 *   /api/api_admin_backtest_reco.php?user=<id>&titre=shrek
 *
 * À supprimer avec TEMP/backtest_reco.php une fois les réglages arrêtés.
 */
require_once __DIR__ . '/auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/auth_role_helper.php';

require_role('admin');   // admin ET superadmin (hiérarchie des rôles)

$script = __DIR__ . '/../TEMP/backtest_reco.php';
if (!is_file($script)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit("TEMP/backtest_reco.php n'est pas sur le serveur : il faut le déployer avec cette page.\n");
}
require $script;
