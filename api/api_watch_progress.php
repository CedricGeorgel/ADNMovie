<?php
/**
 * API_WATCH_PROGRESS.PHP
 * Sauvegarde la progression de visionnement (postMessage vidsrc.sh).
 */
require_once 'auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    exit(json_encode(['success' => false, 'message' => 'Non connecté']));
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit(json_encode(['success' => false, 'message' => 'Méthode non supportée']));
}

$data = json_decode(file_get_contents('php://input'), true);

$type      = ($data['type'] ?? '') === 'tv' ? 'tv' : 'movie';
$tmdbId    = (int)($data['tmdb_id'] ?? 0);
// Pour les films, on utilise 0 (pas NULL) afin que le UNIQUE KEY (user, type, tmdb, season, episode) fonctionne.
// MySQL traite deux NULL comme des valeurs distinctes dans un index unique → chaque update créerait une nouvelle ligne.
$season    = ($type === 'movie') ? 0 : (isset($data['season'])  && $data['season']  !== null ? (int)$data['season']  : null);
$episode   = ($type === 'movie') ? 0 : (isset($data['episode']) && $data['episode'] !== null ? (int)$data['episode'] : null);
$progress  = (float)($data['progress']  ?? 0);
$duration  = (float)($data['duration']  ?? 0);
$completed = (int)(bool)($data['completed'] ?? 0);

// Film : auto-complétion à 95%+ (fin des crédits)
if ($type === 'movie' && !$completed && $duration > 0 && ($progress / $duration) >= 0.95) {
    $completed = 1;
}

if (!$tmdbId) {
    exit(json_encode(['success' => false, 'message' => 'ID manquant']));
}

db_execute("
    INSERT INTO watch_progress
        (user_id, content_type, tmdb_id, season_number, episode_number, progress, duration, completed)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        progress   = VALUES(progress),
        duration   = VALUES(duration),
        completed  = GREATEST(completed, VALUES(completed)),
        updated_at = CURRENT_TIMESTAMP
", [$userId, $type, $tmdbId, $season, $episode, $progress, $duration, $completed]);

echo json_encode(['success' => true]);
