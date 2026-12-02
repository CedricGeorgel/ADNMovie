<?php
require_once '../functions/utils.php';
header('Content-Type: application/json');

$tmdbId  = (int)($_GET['tmdb_id'] ?? 0);
$season  = (int)($_GET['season']  ?? 0);
$episode = (int)($_GET['episode'] ?? 0);

if (!$tmdbId || !$season || !$episode) { echo 'null'; exit; }

$next = find_next_episode($tmdbId, $season, $episode);

echo $next ? json_encode([$next['season'], $next['episode']]) : 'null';
