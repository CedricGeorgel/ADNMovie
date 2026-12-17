<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * API_WATCH_PROGRESS.PHP
 * Sauvegarde la progression de visionnement (postMessage vidsrc.sh).
 */
require_once 'auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/continue_watching.php';
require_once __DIR__ . '/../functions/auth_role_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    exit(json_encode(['success' => false, 'message' => __('commun.non_connecte')]));
}

if (!has_vip_access()) {
    http_response_code(403);
    exit(json_encode(['success' => false, 'message' => __('messages_serveur.reserve_vip')]));
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit(json_encode(['success' => false, 'message' => __('messages_serveur.methode_non_supportee')]));
}

$data = json_decode(file_get_contents('php://input'), true);

$type     = ($data['type'] ?? '') === 'tv' ? 'tv' : 'movie';
$tmdbId   = (int)($data['tmdb_id'] ?? 0);
$season   = isset($data['season'])  && $data['season']  !== null ? (int)$data['season']  : null;
$episode  = isset($data['episode']) && $data['episode'] !== null ? (int)$data['episode'] : null;

if (!$tmdbId) {
    exit(json_encode(['success' => false, 'message' => __('messages_serveur.id_manquant')]));
}

save_watch_progress(
    $userId, $type, $tmdbId, $season, $episode,
    (float)($data['progress'] ?? 0), (float)($data['duration'] ?? 0), (bool)($data['completed'] ?? false)
);

echo json_encode(['success' => true]);
