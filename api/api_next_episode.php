<?php
require_once '../functions/utils.php';
header('Content-Type: application/json');

$tmdbId  = (int)($_GET['tmdb_id'] ?? 0);
$season  = (int)($_GET['season']  ?? 0);
$episode = (int)($_GET['episode'] ?? 0);

if (!$tmdbId || !$season || !$episode) { echo 'null'; exit; }

$sRow = db_fetch_one('SELECT id FROM series WHERE tmdb_id = ?', [$tmdbId]);
if (!$sRow) { echo 'null'; exit; }

$next = db_fetch_one(
    "SELECT season_number, episode_number FROM series_episodes
     WHERE series_id = ?
       AND (season_number > ? OR (season_number = ? AND episode_number > ?))
     ORDER BY season_number ASC, episode_number ASC LIMIT 1",
    [(int)$sRow['id'], $season, $season, $episode]
);

echo $next
    ? json_encode([(int)$next['season_number'], (int)$next['episode_number']])
    : 'null';
