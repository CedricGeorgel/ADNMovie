<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * API_EXPORT_RATINGS.PHP — Export CSV de toutes les notes d'un spécimen (films ET séries).
 *
 * Une ligne par contenu noté : titre, genres, appréciation, ses 8 critères, ses réponses
 * « plu / neutre / déplu », l'ADN communautaire du contenu et la date. Ouvrable dans Excel
 * (UTF-8 avec BOM, séparateur « ; »), et lisible tel quel pour analyser les résonances.
 *
 *   /api/api_export_ratings.php              → mes notes
 *   /api/api_export_ratings.php?user=<id>    → notes d'un autre spécimen (admin / superadmin)
 * Tous les spécimens d'un coup : /api/api_admin_export_all.php (admin).
 */
require_once __DIR__ . '/auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../functions/auth_role_helper.php';
require_once __DIR__ . '/../functions/export_logic.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit(__('commun.non_connecte'));
}

$userId = (string)$_SESSION['user_id'];
if (isset($_GET['user']) && $_GET['user'] !== $userId) {
    if (!has_role('admin')) { http_response_code(403); exit(__('commun.acces_refuse')); }
    $userId = (string)$_GET['user'];
}

$rows = export_ratings_rows($userId);
$out  = export_csv_start('adnmovie_notes_' . preg_replace('/[^A-Za-z0-9_-]/', '', $userId) . '_' . date('Ymd') . '.csv');
export_ratings_write($out, $rows);
fclose($out);
