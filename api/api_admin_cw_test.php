<?php
/**
 * API_ADMIN_CW_TEST.PHP
 * Banc de test "Continuer à regarder" sur le compte de l'admin connecté.
 * POST { action: "run" | "reset" | "status" }
 *   run    : sauvegarde la progression réelle des contenus de test, injecte les scénarios,
 *            puis compare le résultat de get_continue_watching() aux attentes.
 *   reset  : supprime les données de test et restaure la progression sauvegardée.
 */
require_once __DIR__ . '/auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../functions/utils.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/continue_watching.php';

header('Content-Type: application/json');
require_role('admin');
set_time_limit(120);

$userId = $_SESSION['user_id'];
$action = (json_decode(file_get_contents('php://input'), true) ?: [])['action'] ?? '';

getPDO()->exec("
    CREATE TABLE IF NOT EXISTS admin_cw_test_state (
        user_id    VARCHAR(64) NOT NULL PRIMARY KEY,
        state      LONGTEXT    NOT NULL,
        created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

function cwt_state(string $userId): ?array {
    $row = db_fetch_one('SELECT state FROM admin_cw_test_state WHERE user_id = ?', [$userId]);
    return $row ? json_decode($row['state'], true) : null;
}

/** Appel TMDB brut, sans cache (on veut l'état du jour). */
function cwt_tmdb(string $path): ?array {
    $sep = strpos($path, '?') !== false ? '&' : '?';
    $res = @file_get_contents("https://api.themoviedb.org/3/{$path}{$sep}api_key=" . TMDB_API_KEY . '&language=fr-FR');
    return $res ? json_decode($res, true) : null;
}

/** Vide le cache TMDB d'une série pour que get_continue_watching() voie les données fraîches. */
function cwt_clear_cache(int $tmdbId): void {
    foreach (glob(sys_get_temp_dir() . "/adnmovie_tmdb_{series_{$tmdbId},season_{$tmdbId}_*}.json", GLOB_BRACE) ?: [] as $f) @unlink($f);
}

function cwt_reset(string $userId): array {
    $state = cwt_state($userId);
    if (!$state) return ['ok' => true, 'message' => 'Aucun test en cours'];

    foreach ($state['contents'] as [$type, $tmdbId]) {
        db_execute('DELETE FROM watch_progress WHERE user_id = ? AND content_type = ? AND tmdb_id = ?', [$userId, $type, $tmdbId]);
    }
    foreach ($state['backup'] as $r) {
        db_execute(
            'INSERT INTO watch_progress (user_id, content_type, tmdb_id, season_number, episode_number, progress, duration, completed, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $r['content_type'], $r['tmdb_id'], $r['season_number'], $r['episode_number'],
             $r['progress'], $r['duration'], $r['completed'], $r['updated_at']]
        );
    }
    // Séries ajoutées au catalogue uniquement pour le test
    foreach ($state['created_series'] as $tmdbId) {
        db_execute('DELETE FROM series WHERE tmdb_id = ?', [$tmdbId]);
    }
    db_execute('DELETE FROM admin_cw_test_state WHERE user_id = ?', [$userId]);

    return ['ok' => true, 'message' => count($state['contents']) . ' contenus nettoyés, ' . count($state['backup']) . ' lignes restaurées'];
}

/** Première série d'une liste dont le statut TMDB correspond. */
function cwt_pick_by_status(array $candidates, array $statuses, array $exclude): ?array {
    foreach ($candidates as $id) {
        if (in_array($id, $exclude, true)) continue;
        $s = cwt_tmdb("tv/{$id}");
        if ($s && in_array($s['status'] ?? '', $statuses, true)) return $s;
    }
    return null;
}

/** Séries en cours de diffusion, détails complets. */
function cwt_on_the_air(): array {
    $shows = [];
    foreach ([1, 2] as $page) {
        foreach (cwt_tmdb("tv/on_the_air?page={$page}")['results'] ?? [] as $r) {
            $s = cwt_tmdb("tv/{$r['id']}");
            if ($s && ($s['status'] ?? '') === 'Returning Series' && !empty($s['last_episode_to_air'])) $shows[] = $s;
            if (count($shows) >= 15) break 2;
        }
    }
    return $shows;
}

function cwt_last_ep_of_season(int $tmdbId, int $season): ?int {
    $eps = array_filter(array_map('intval', array_column(fetch_tmdb_season($tmdbId, $season)['episodes'] ?? [], 'episode_number')), fn($n) => $n > 0);
    return $eps ? max($eps) : null;
}

function cwt_run(string $userId): array {
    if (cwt_state($userId)) cwt_reset($userId);

    $today     = date('Y-m-d');
    $scenarios = [];
    $used      = [];

    // ── Films ────────────────────────────────────────────────────────────────
    $movies = db_fetch_all('SELECT tmdb_id, title FROM movies ORDER BY tmdb_id LIMIT 2');
    if (count($movies) === 2) {
        [$mA, $mB] = $movies;
        $scenarios[] = ['key' => 'film_progress', 'label' => 'Film en cours (3 sauvegardes : 10 %, 30 %, 40 %)',
            'type' => 'movie', 'tmdb_id' => (int)$mA['tmdb_id'], 'title' => $mA['title'],
            'saves' => [[0, 0, 600, 6000, false], [0, 0, 1800, 6000, false], [0, 0, 2400, 6000, false]],
            'expect' => ['card' => true, 'progress' => 2400, 'rows' => 1]];
        $scenarios[] = ['key' => 'film_95', 'label' => 'Film à 96 % → terminé automatiquement',
            'type' => 'movie', 'tmdb_id' => (int)$mB['tmdb_id'], 'title' => $mB['title'],
            'saves' => [[0, 0, 5760, 6000, false]],
            'expect' => ['card' => false, 'completed' => true, 'rows' => 1]];
    }

    // ── Séries terminées (statut fixe sur TMDB) ──────────────────────────────
    $ended    = [1396, 1399, 87108, 2316, 70523, 4607, 1408, 19885];
    $canceled = [1437, 69851, 67744, 1405, 63333, 61889];

    $s = cwt_pick_by_status($ended, ['Ended'], $used);
    if ($s) {
        $used[] = $s['id'];
        $scenarios[] = ['key' => 'ep_in_progress', 'label' => 'Épisode en cours (S01E02 à 40 %)',
            'type' => 'tv', 'tmdb_id' => $s['id'], 'title' => $s['name'],
            'saves' => [[1, 2, 1200, 3000, false]],
            'expect' => ['card' => true, 'season' => 1, 'episode' => 2, 'is_next' => 0, 'progress' => 1200]];
    }

    $s = cwt_pick_by_status($ended, ['Ended'], $used);
    if ($s) {
        $used[] = $s['id'];
        $scenarios[] = ['key' => 'next_in_season', 'label' => 'S01E03 terminé → propose S01E04',
            'type' => 'tv', 'tmdb_id' => $s['id'], 'title' => $s['name'],
            'saves' => [[1, 3, 3000, 3000, true]],
            'expect' => ['card' => true, 'season' => 1, 'episode' => 4, 'is_next' => 1]];
    }

    $s = cwt_pick_by_status($ended, ['Ended'], $used);
    if ($s && ($s['number_of_seasons'] ?? 0) >= 2 && ($last = cwt_last_ep_of_season($s['id'], 1))) {
        $used[] = $s['id'];
        $scenarios[] = ['key' => 'next_season', 'label' => "Dernier épisode de la saison 1 (S01E{$last}) terminé → propose S02E01",
            'type' => 'tv', 'tmdb_id' => $s['id'], 'title' => $s['name'],
            'saves' => [[1, $last, 3000, 3000, true]],
            'expect' => ['card' => true, 'season' => 2, 'episode' => 1, 'is_next' => 1]];
    }

    $s = cwt_pick_by_status($ended, ['Ended'], $used);
    if ($s && !empty($s['last_episode_to_air'])) {
        $used[] = $s['id'];
        $l = $s['last_episode_to_air'];
        $scenarios[] = ['key' => 'ended_finished', 'label' => "Série terminée : dernier épisode (S{$l['season_number']}E{$l['episode_number']}) vu → retirée",
            'type' => 'tv', 'tmdb_id' => $s['id'], 'title' => $s['name'],
            'saves' => [[(int)$l['season_number'], (int)$l['episode_number'], 3000, 3000, true]],
            'expect' => ['card' => false]];
    }

    $s = cwt_pick_by_status($canceled, ['Canceled', 'Cancelled'], $used);
    if ($s && !empty($s['last_episode_to_air'])) {
        $used[] = $s['id'];
        $l = $s['last_episode_to_air'];
        $scenarios[] = ['key' => 'canceled_finished', 'label' => "Série annulée : dernier épisode (S{$l['season_number']}E{$l['episode_number']}) vu → retirée",
            'type' => 'tv', 'tmdb_id' => $s['id'], 'title' => $s['name'],
            'saves' => [[(int)$l['season_number'], (int)$l['episode_number'], 3000, 3000, true]],
            'expect' => ['card' => false]];
    }

    // ── Séries en cours de diffusion ────────────────────────────────────────
    $airing = cwt_on_the_air();
    $limit  = date('Y-m-d', strtotime('-' . (CW_NEW_EPISODE_DAYS - 1) . ' days'));

    foreach ($airing as $a) {
        $l = $a['last_episode_to_air'];
        if (in_array($a['id'], $used, true) || (int)$l['episode_number'] < 2 || (int)$l['season_number'] < 1) continue;
        if (($l['air_date'] ?? '') < $limit || ($l['air_date'] ?? '') > $today) continue;
        $used[] = $a['id'];
        $prev = (int)$l['episode_number'] - 1;
        $scenarios[] = ['key' => 'new_episode_glow', 'label' => "Nouvel épisode sorti le {$l['air_date']} : S{$l['season_number']}E{$prev} vu → S{$l['season_number']}E{$l['episode_number']} avec glow",
            'type' => 'tv', 'tmdb_id' => $a['id'], 'title' => $a['name'],
            'saves' => [[(int)$l['season_number'], $prev, 3000, 3000, true]],
            'expect' => ['card' => true, 'season' => (int)$l['season_number'], 'episode' => (int)$l['episode_number'], 'is_next' => 1, 'is_new_episode' => 1]];
        break;
    }

    foreach ($airing as $a) {
        $l = $a['last_episode_to_air'];
        if (in_array($a['id'], $used, true) || (int)$l['season_number'] < 1) continue;
        $next = $a['next_episode_to_air']['air_date'] ?? null;
        if ($next !== null && $next <= $today) continue;
        $used[] = $a['id'];
        $scenarios[] = ['key' => 'returning_waiting', 'label' => "Série en cours : dernier épisode diffusé (S{$l['season_number']}E{$l['episode_number']}) vu → en attente ⏳",
            'type' => 'tv', 'tmdb_id' => $a['id'], 'title' => $a['name'],
            'saves' => [[(int)$l['season_number'], (int)$l['episode_number'], 3000, 3000, true]],
            'expect' => ['card' => true, 'season' => (int)$l['season_number'], 'episode' => (int)$l['episode_number'], 'is_waiting' => 1]];
        break;
    }

    // ── Sauvegarde de l'existant puis injection ─────────────────────────────
    $contents = array_map(fn($sc) => [$sc['type'], $sc['tmdb_id']], $scenarios);
    $backup   = [];
    $created  = [];
    foreach ($contents as [$type, $tmdbId]) {
        array_push($backup, ...db_fetch_all(
            'SELECT * FROM watch_progress WHERE user_id = ? AND content_type = ? AND tmdb_id = ?', [$userId, $type, $tmdbId]
        ));
        db_execute('DELETE FROM watch_progress WHERE user_id = ? AND content_type = ? AND tmdb_id = ?', [$userId, $type, $tmdbId]);
        if ($type === 'tv') {
            if (!db_fetch_one('SELECT 1 FROM series WHERE tmdb_id = ?', [$tmdbId])) $created[] = $tmdbId;
            cwt_clear_cache($tmdbId);
            if ($data = fetch_tmdb_series($tmdbId)) upsert_series_metadata($tmdbId, $data);
        }
    }
    db_execute('INSERT INTO admin_cw_test_state (user_id, state) VALUES (?, ?)', [
        $userId, json_encode(['contents' => $contents, 'backup' => $backup, 'created_series' => $created]),
    ]);

    foreach ($scenarios as $sc) {
        foreach ($sc['saves'] as [$season, $episode, $progress, $duration, $completed]) {
            save_watch_progress($userId, $sc['type'], $sc['tmdb_id'], $season, $episode, $progress, $duration, $completed);
        }
    }

    // ── Vérification ────────────────────────────────────────────────────────
    $cards   = get_continue_watching($userId, 100);
    $results = [];
    foreach ($scenarios as $sc) {
        $card = null;
        foreach ($cards as $c) {
            if ($c['content_type'] === $sc['type'] && (int)$c['tmdb_id'] === $sc['tmdb_id']) { $card = $c; break; }
        }
        $rows = db_fetch_all('SELECT completed FROM watch_progress WHERE user_id = ? AND content_type = ? AND tmdb_id = ?',
            [$userId, $sc['type'], $sc['tmdb_id']]);

        $errors = [];
        $e = $sc['expect'];
        if ($e['card'] && !$card)  $errors[] = 'carte absente';
        if (!$e['card'] && $card)  $errors[] = 'carte présente alors qu\'elle devrait être retirée';
        if ($card) {
            foreach (['season' => 'season_number', 'episode' => 'episode_number', 'is_next' => 'is_next',
                      'is_waiting' => 'is_waiting', 'is_new_episode' => 'is_new_episode', 'progress' => 'progress'] as $k => $col) {
                if (isset($e[$k]) && (int)$card[$col] !== (int)$e[$k]) $errors[] = "{$k} = {$card[$col]} (attendu {$e[$k]})";
            }
        }
        if (isset($e['rows']) && count($rows) !== $e['rows']) $errors[] = count($rows) . ' lignes en base (attendu ' . $e['rows'] . ')';
        if (!empty($e['completed']) && empty($rows[0]['completed'])) $errors[] = 'non marqué terminé';

        $got = !$card ? 'aucune carte' : (
            $card['content_type'] === 'movie'
                ? 'carte film, progression ' . (int)$card['progress'] . ' s'
                : sprintf('carte S%02dE%02d', $card['season_number'], $card['episode_number'])
                  . ($card['is_waiting'] ? ' · en attente ⏳' : '')
                  . ($card['is_next'] ? ' · SUIVANT' : '')
                  . ($card['is_new_episode'] ? ' · NOUVEAU (glow)' : '')
                  . ((int)$card['progress'] > 0 ? ' · ' . (int)$card['progress'] . ' s' : '')
        );

        $results[] = ['key' => $sc['key'], 'label' => $sc['label'], 'title' => $sc['title'],
                      'tmdb_id' => $sc['tmdb_id'], 'type' => $sc['type'],
                      'got' => $got, 'pass' => !$errors, 'errors' => $errors];
    }

    $planned = ['film_progress', 'film_95', 'ep_in_progress', 'next_in_season', 'next_season',
                'ended_finished', 'canceled_finished', 'new_episode_glow', 'returning_waiting'];
    $skipped = array_values(array_diff($planned, array_column($results, 'key')));

    return ['ok' => true, 'results' => $results, 'skipped' => $skipped];
}

switch ($action) {
    case 'run':    echo json_encode(cwt_run($userId), JSON_UNESCAPED_UNICODE); break;
    case 'reset':  echo json_encode(cwt_reset($userId), JSON_UNESCAPED_UNICODE); break;
    case 'status': echo json_encode(['ok' => true, 'active' => (bool)cwt_state($userId)]); break;
    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'action inconnue']);
}
