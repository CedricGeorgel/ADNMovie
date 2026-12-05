<?php
/**
 * API_EXPORT_RATINGS.PHP — Export CSV de toutes les notes d'un spécimen (films ET séries).
 *
 * Une ligne par contenu noté : titre, genres, appréciation, ses 8 critères, ses réponses
 * « plu / neutre / déplu », l'ADN communautaire du contenu et la date. Ouvrable dans Excel
 * (UTF-8 avec BOM, séparateur « ; »), et lisible tel quel pour analyser les résonances.
 *
 *   /api/api_export_ratings.php              → mes notes
 *   /api/api_export_ratings.php?user=<id>    → notes d'un autre spécimen (admin / superadmin)
 */
require_once __DIR__ . '/auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/auth_role_helper.php';
require_once __DIR__ . '/../functions/ratings_logic.php';   // CRITERIA

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Non connecté');
}

$userId = (string)$_SESSION['user_id'];
if (isset($_GET['user']) && $_GET['user'] !== $userId) {
    if (!has_role('admin')) { http_response_code(403); exit('Accès refusé'); }
    $userId = (string)$_GET['user'];
}

// ── ADN communautaire ─────────────────────────────────────────────────────────
$movieDna = [];
foreach (db_fetch_all(
    'SELECT md.movie_id, md.criterio, md.avg_score, md.sample_size FROM movie_dna md
     JOIN ratings r ON r.movie_id = md.movie_id AND r.user_id = ?', [$userId]) as $d) {
    $movieDna[(int)$d['movie_id']][$d['criterio']] = $d['avg_score'];
    $movieDna[(int)$d['movie_id']]['_n'] = max($movieDna[(int)$d['movie_id']]['_n'] ?? 0, (int)$d['sample_size']);
}
$seriesDna = [];
foreach (db_fetch_all(
    'SELECT sd.series_id, sd.criterio, sd.avg_score FROM series_dna sd
     JOIN series_ratings sr ON sr.series_id = sd.series_id AND sr.user_id = ?', [$userId]) as $d) {
    $seriesDna[(int)$d['series_id']][$d['criterio']] = $d['avg_score'];
}

// ── Notes ─────────────────────────────────────────────────────────────────────
$rows = [];
foreach (db_fetch_all(
    "SELECT 'film' AS type, r.movie_id AS tmdb_id, r.movie_id AS local_id, m.title, m.year, m.genres,
            m.director AS people, r.like_score, r.is_liked, r.scores, r.prefs, r.rated_at
     FROM ratings r LEFT JOIN movies m ON m.tmdb_id = r.movie_id
     WHERE r.user_id = ?", [$userId]) as $r) {
    $r['dna'] = $movieDna[(int)$r['local_id']] ?? [];
    $rows[] = $r;
}
foreach (db_fetch_all(
    "SELECT 'serie' AS type, s.tmdb_id, sr.series_id AS local_id, s.title, s.year, s.genres,
            s.creator AS people, sr.like_score, sr.is_liked, sr.scores, sr.prefs, sr.rated_at
     FROM series_ratings sr LEFT JOIN series s ON s.id = sr.series_id
     WHERE sr.user_id = ?", [$userId]) as $r) {
    $r['dna'] = $seriesDna[(int)$r['local_id']] ?? [];
    $rows[] = $r;
}
usort($rows, fn($a, $b) => strcmp((string)$b['rated_at'], (string)$a['rated_at']));

// ── CSV ───────────────────────────────────────────────────────────────────────
$genres = function ($raw): string {
    $g = is_string($raw) ? json_decode($raw, true) : $raw;
    if (!is_array($g)) return '';
    return implode(', ', array_map(fn($x) => is_array($x) ? ($x['name'] ?? '') : (string)$x, $g));
};
$num = fn($v) => $v === null || $v === '' ? '' : str_replace('.', ',', (string)round((float)$v, 2));

$header = ['type', 'tmdb_id', 'titre', 'annee', 'genres', 'realisateur_createur', 'appreciation', 'coup_de_coeur', 'note_le'];
foreach (CRITERIA as $c) $header[] = 'moi_' . $c;
foreach (CRITERIA as $c) $header[] = 'plu_' . $c;
foreach (CRITERIA as $c) $header[] = 'adn_' . $c;
$header[] = 'adn_nb_votes';

$filename = 'adnmovie_notes_' . preg_replace('/[^A-Za-z0-9_-]/', '', $userId) . '_' . date('Ymd') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM : accents corrects dans Excel
fputcsv($out, $header, ';', '"', '');
foreach ($rows as $r) {
    $scores = json_decode((string)$r['scores'], true) ?: [];
    $prefs  = json_decode((string)$r['prefs'], true) ?: [];
    $line = [
        $r['type'], $r['tmdb_id'], $r['title'] ?? '', $r['year'] ?? '', $genres($r['genres'] ?? null),
        $r['people'] ?? '', $r['like_score'] ?? '', (int)($r['is_liked'] ?? 0), $r['rated_at'] ?? '',
    ];
    foreach (CRITERIA as $c) $line[] = $num($scores[$c] ?? null);
    foreach (CRITERIA as $c) $line[] = array_key_exists($c, $prefs) && $prefs[$c] !== null ? (int)$prefs[$c] : '';
    foreach (CRITERIA as $c) $line[] = $num($r['dna'][$c] ?? null);
    $line[] = $r['dna']['_n'] ?? '';
    fputcsv($out, $line, ';', '"', '');
}
fclose($out);
