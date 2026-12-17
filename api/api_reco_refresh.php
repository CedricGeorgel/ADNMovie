<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * API_RECO_REFRESH.PHP
 * POST type=film|series
 * Vérifie : ADN changé + cooldown 7 jours
 * Action   : invalide les recos pending, log le refresh
 */
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once __DIR__ . '/../api/auth_helpers.php';
require_once __DIR__ . '/../functions/core_db.php';

start_persistent_session();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => __('commun.non_connecte')]); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => __('sequencage.methode_invalide')]); exit;
}

$userId = $_SESSION['user_id'];
$type   = $_POST['type'] ?? '';
if (!in_array($type, ['film', 'series'])) {
    echo json_encode(['success' => false, 'message' => __('commun.type_invalide')]); exit;
}

// ── Hash ADN actuel ───────────────────────────────────────────────────────────
$table      = ($type === 'series') ? 'user_series_dna' : 'user_dna';
$adnRows    = db_fetch_all(
    "SELECT criterio, avg_score FROM {$table} WHERE user_id = ? ORDER BY criterio",
    [$userId]
);
$currentHash = md5(json_encode($adnRows));

// ── Dernier refresh ───────────────────────────────────────────────────────────
$last = db_fetch_one(
    "SELECT refreshed_at, adn_hash FROM reco_refresh_log
     WHERE user_id = ? AND type = ? ORDER BY refreshed_at DESC LIMIT 1",
    [$userId, $type]
);

$cooldownOk = !$last || (strtotime($last['refreshed_at']) + 7 * 24 * 3600) <= time();
$adnChanged = !$last || $last['adn_hash'] !== $currentHash;

if (!$cooldownOk) {
    $daysLeft = (int)ceil((strtotime($last['refreshed_at']) + 7 * 24 * 3600 - time()) / 86400);
    echo json_encode(['success' => false, 'message' => __('sequencage.cooldown_actif_disponible_dans', ['daysLeft' => $daysLeft])]);
    exit;
}
if (!$adnChanged) {
    echo json_encode(['success' => false, 'message' => __('sequencage.adn_inchange_depuis_dernier_refresh')]);
    exit;
}

// ── Invalide les recos pending ────────────────────────────────────────────────
$movieIdFilter = ($type === 'film') ? 'movie_id > 0' : 'movie_id < 0';
db_execute(
    "UPDATE recommendation_feedback SET is_active = 0
     WHERE user_id = ? AND {$movieIdFilter} AND outcome = 'pending'",
    [$userId]
);

// ── Log le refresh ────────────────────────────────────────────────────────────
db_execute(
    "INSERT INTO reco_refresh_log (user_id, type, adn_hash) VALUES (?, ?, ?)",
    [$userId, $type, $currentHash]
);

echo json_encode(['success' => true]);
