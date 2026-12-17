<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * API_CW_DISMISS.PHP
 * Termine une lecture « Continuer à regarder » : la carte (film ou série entière) disparaît
 * tant que le membre ne regarde rien de plus récent. Rien n'est supprimé de la progression.
 * POST JSON : { type: 'movie'|'tv', tmdb_id: int }
 */
require_once 'auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/continue_watching.php';
require_once __DIR__ . '/../functions/auth_role_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => __('commun.non_connecte')]));
}
if (!has_vip_access()) {
    http_response_code(403);
    exit(json_encode(['success' => false, 'message' => __('messages_serveur.reserve_vip')]));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => __('messages_serveur.methode_non_supportee')]));
}

$data   = json_decode(file_get_contents('php://input'), true);
$type   = ($data['type'] ?? '') === 'tv' ? 'tv' : 'movie';
$tmdbId = (int)($data['tmdb_id'] ?? 0);
if ($tmdbId <= 0) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => __('messages_serveur.identifiant_manquant')]));
}

try {
    dismiss_continue_watching($_SESSION['user_id'], $type, $tmdbId);
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => api_error_message($e)]);
}
