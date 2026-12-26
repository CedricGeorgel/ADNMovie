<?php
/**
 * SIMILARITY_LOGIC.PHP
 * Partie « branchée » du moteur de similarité : chargement BDD, sagas (collections TMDB).
 * Le calcul lui-même est dans similarity_core.php (pur, testable).
 */

require_once __DIR__ . '/core_db.php';
require_once __DIR__ . '/api_tmdb.php';
require_once __DIR__ . '/similarity_core.php';

// ─────────────────────────────────────────────────────────────────────────────
// SCHÉMA (migration paresseuse, idempotente — évite de rejouer tout schema_bootstrap)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Garantit la présence de movies.collection_id / collection_name.
 * collection_id : NULL = pas encore vérifié · 0 = film hors saga · >0 = id collection TMDB.
 * Retourne false si les colonnes sont inutilisables (le code appelant doit alors se dégrader).
 */
function sim_ensure_collection_schema(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $have = array_column(db_fetch_all(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movies'
               AND COLUMN_NAME IN ('collection_id', 'collection_name')"
        ), 'COLUMN_NAME');
        if (!in_array('collection_id', $have, true)) {
            db_execute("ALTER TABLE movies ADD COLUMN collection_id INT NULL DEFAULT NULL");
        }
        if (!in_array('collection_name', $have, true)) {
            db_execute("ALTER TABLE movies ADD COLUMN collection_name VARCHAR(255) NULL DEFAULT NULL");
        }
        $ok = true;
    } catch (Throwable $e) {
        error_log('sim_ensure_collection_schema : ' . $e->getMessage());
        $ok = false;
    }
    return $ok;
}

// ─────────────────────────────────────────────────────────────────────────────
// SAGAS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Mémorise la saga d'un film (0 = hors saga). N'écrase jamais une valeur déjà connue.
 */
function saga_store(int $tmdbId, ?array $collection): void {
    if (!sim_ensure_collection_schema()) return;
    db_execute(
        'UPDATE movies SET collection_id = ?, collection_name = ? WHERE tmdb_id = ?',
        [$collection ? (int)$collection['id'] : 0, $collection ? ($collection['name'] ?: null) : null, $tmdbId]
    );
}

/**
 * Ajoute à la BDD les films d'une saga qui n'y sont pas encore (1 seule requête, aucun appel TMDB).
 * Fiche légère : synopsis reste NULL. Le cron (similar_complete_batch) ou la première visite
 * la complétera via get_movie_smart() : détails, casting, plateformes et note de l'Oracle.
 */
function saga_import_missing(array $collection, array $knownIds): void {
    $values = [];
    foreach ($collection['parts'] as $p) {
        if (in_array($p['id'], $knownIds, true) || $p['title'] === '') continue;
        array_push($values, $p['id'], $p['title'], $p['poster'], $p['year'], (int)$collection['id'], $collection['name'] ?: null);
    }
    if (!$values) return;
    try {
        $rows = implode(', ', array_fill(0, intdiv(count($values), 6), '(?, ?, ?, ?, ?, ?, NOW())'));
        db_execute(
            "INSERT IGNORE INTO movies (tmdb_id, title, poster, year, collection_id, collection_name, created_at) VALUES {$rows}",
            $values
        );
    } catch (Throwable $e) {
        error_log('saga_import_missing : ' . $e->getMessage());
    }
}

/**
 * Saga d'un film : tous les AUTRES films de la collection TMDB, dans l'ordre chronologique.
 * Fonctionne même si les autres films ne sont pas encore en base (ils y entreront au clic).
 *
 * Résolution paresseuse : au premier passage on interroge TMDB (1 appel) et on mémorise ;
 * ensuite c'est une simple lecture BDD + cache fichier 7 jours de la collection.
 *
 * @return array|null ['id', 'name', 'position', 'total', 'parts' => [['id','title','poster','year'], ...]]
 */
/**
 * Nom de saga prêt à être précédé de « La saga : » : TMDB ajoute souvent « Collection » ou « - Saga »
 * à la fin du nom, ce qui donnerait « La saga : X - Saga ».
 */
function saga_display_name(string $name): string {
    $clean = trim(preg_replace('/\s*(?:[-–—:]\s*)?(?:Saga|Collection)\s*$/iu', '', trim($name)));
    return $clean !== '' ? $clean : trim($name);
}

function get_movie_saga(int $tmdbId): ?array {
    if (!sim_ensure_collection_schema()) return null;

    $row = db_fetch_one('SELECT collection_id FROM movies WHERE tmdb_id = ?', [$tmdbId]);
    if (!$row) return null;

    if ($row['collection_id'] === null) {
        $tmdb = fetch_tmdb_movie($tmdbId);
        if (!$tmdb) return null;              // réseau KO : on réessaiera, on ne mémorise rien
        saga_store($tmdbId, $tmdb['collection'] ?? null);
        $collectionId = (int)($tmdb['collection']['id'] ?? 0);
    } else {
        $collectionId = (int)$row['collection_id'];
    }
    if ($collectionId <= 0) return null;

    $collection = fetch_tmdb_collection($collectionId);
    if (!$collection || count($collection['parts']) < 2) return null;

    $parts = $collection['parts'];
    // Chronologique ; les films sans date (annoncés) en dernier
    usort($parts, function ($a, $b) {
        $da = $a['release_date'] !== '' ? $a['release_date'] : '9999-12-31';
        $db = $b['release_date'] !== '' ? $b['release_date'] : '9999-12-31';
        return [$da, $a['id']] <=> [$db, $b['id']];
    });

    // Rang du film courant dans la saga (information conservée, plus affichée)
    $position = 0;
    foreach ($parts as $i => $p) { if ($p['id'] === $tmdbId) { $position = $i + 1; break; } }

    // Préfère titre/poster locaux (poster mis en cache disque) pour les films déjà en base,
    // et profite du passage pour mémoriser la saga de ces films (backfill gratuit).
    $ids = array_column($parts, 'id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $local = [];
    foreach (db_fetch_all("SELECT tmdb_id, title, poster, year, collection_id FROM movies WHERE tmdb_id IN ($ph)", $ids) as $r) {
        $local[(int)$r['tmdb_id']] = $r;
    }
    $toTag = [];
    foreach ($local as $id => $r) { if ($r['collection_id'] === null) $toTag[] = $id; }
    if ($toTag) {
        $ph2 = implode(',', array_fill(0, count($toTag), '?'));
        db_execute(
            "UPDATE movies SET collection_id = ?, collection_name = ? WHERE tmdb_id IN ($ph2) AND collection_id IS NULL",
            array_merge([$collectionId, $collection['name'] ?: null], $toTag)
        );
    }

    saga_import_missing($collection, array_keys($local));

    // Tous les films de la saga, par date de sortie, y compris celui qu'on regarde
    $out = [];
    foreach ($parts as $p) {
        $l = $local[$p['id']] ?? null;
        $out[] = [
            'id'           => $p['id'],
            'title'        => ($l && !empty($l['title']))  ? $l['title']  : $p['title'],
            'poster'       => ($l && !empty($l['poster'])) ? $l['poster'] : $p['poster'],
            'year'         => ($l && !empty($l['year']))   ? (int)$l['year'] : $p['year'],
            'content_type' => 'movie',
        ];
    }

    return [
        'id'       => $collectionId,
        'name'     => saga_display_name((string)$collection['name']),
        'position' => $position,
        'total'    => count($parts),
        'parts'    => $out,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// IMPORT DES FILMS SIMILAIRES (cron)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Condition SQL d'une fiche « légère » : ajoutée automatiquement (saga, similaires), en attente de ses détails
 * et de l'Oracle.
 */
const MOVIE_LIGHT_SQL = '(synopsis IS NULL AND COALESCE(total_votes, 0) = 0)';

/**
 * Garantit les colonnes de l'import :
 *   similar_fetched_at  similaires demandés à TMDB (NULL = pas encore)
 *   auto_imported_at    fiche complétée et notée par le cron, pas par une visite (NULL = vraie fiche)
 */
function similar_ensure_schema(): void {
    static $done = false;
    if ($done) return;
    $have = array_column(db_fetch_all(
        "SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movies' AND COLUMN_NAME IN ('similar_fetched_at', 'auto_imported_at')"
    ), 'COLUMN_NAME');
    foreach (['similar_fetched_at', 'auto_imported_at'] as $col) {
        if (!in_array($col, $have, true)) db_execute("ALTER TABLE movies ADD COLUMN {$col} DATETIME NULL DEFAULT NULL");
    }
    $done = true;
}

/** Requête TMDB des films recommandés. ['status' => int, 'results' => array] */
function similar_fetch_tmdb(int $tmdbId): array {
    $ch = curl_init("https://api.themoviedb.org/3/movie/{$tmdbId}/recommendations?api_key=" . TMDB_API_KEY . '&language=fr-FR');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_USERAGENT      => 'AdnMovie-App/2.0',
    ]);
    $body   = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $data   = is_string($body) ? json_decode($body, true) : null;
    if ($status === 200 && !is_array($data)) $status = 0;
    return ['status' => $status, 'results' => $data['results'] ?? []];
}

/** Nombre de fiches légères en attente de leurs détails et de l'Oracle. */
function similar_pending(): int {
    return (int)db_fetch_one('SELECT COUNT(*) AS n FROM movies WHERE ' . MOVIE_LIGHT_SQL)['n'];
}

/**
 * Un passage du cron : cherche des films similaires jusqu'à avoir de quoi remplir le lot, puis complète
 * et fait noter le lot par l'Oracle. Récursif d'un passage à l'autre : les films importés seront explorés
 * à leur tour, après les vraies fiches, les plus connus d'abord.
 * S'arrête au quota du jour, au bout de $maxSeconds, ou dès que TMDB répond mal (429, panne).
 *
 * @param callable|null $fetch    similaires d'un film (remplaçable pour les tests)
 * @param callable|null $complete détails + Oracle d'un film (idem)
 * @return array ['explored' => int, 'added' => int, 'rated' => int, 'pending' => int, 'stop' => string]
 */
function similar_import_batch(int $perRun, int $perDay, int $maxMovies, int $maxSeconds, ?callable $fetch = null, ?callable $complete = null): array {
    $out = ['explored' => 0, 'added' => 0, 'rated' => 0, 'pending' => 0, 'stop' => 'lot terminé'];
    if ($perRun <= 0 || $perDay <= 0) return ['stop' => 'désactivé'] + $out;
    similar_ensure_schema();
    $deadline = microtime(true) + $maxSeconds;

    $today = (int)db_fetch_one('SELECT COUNT(*) AS n FROM movies WHERE auto_imported_at >= CURDATE()')['n'];
    $limit = min($perRun, $perDay - $today);
    if ($limit <= 0) return ['stop' => 'quota du jour atteint', 'pending' => similar_pending()] + $out;

    // On ne cherche que ce qu'on pourra noter : la file d'attente ne grossit pas indéfiniment
    $missing = $limit - similar_pending();
    if ($missing > 0) $out = similar_explore($missing, $maxMovies, $deadline, $fetch ?? 'similar_fetch_tmdb') + $out;
    if (!str_starts_with($out['stop'], 'TMDB')) {
        $done = similar_complete_batch($limit, $deadline, $complete ?? fn(int $id) => get_movie_smart($id, false), $fetch ?? 'similar_fetch_tmdb');
        $out['rated'] = $done['rated'];
        if ($done['stop'] !== '') $out['stop'] = $done['stop'];
    }
    $out['pending'] = similar_pending();
    return $out;
}

/** Ajoute en fiches légères les similaires de films pas encore explorés, jusqu'à $wanted nouveaux films. */
function similar_explore(int $wanted, int $maxMovies, float $deadline, callable $fetch): array {
    $out   = ['explored' => 0, 'added' => 0, 'stop' => 'lot terminé'];
    $count = (int)db_fetch_one('SELECT COUNT(*) AS n FROM movies')['n'];

    $hasAudience = sim_has_audience_columns();
    $fame  = $hasAudience ? 'COALESCE(tmdb_vote_count, 0) DESC,' : '';
    $queue = db_fetch_all(
        "SELECT tmdb_id FROM movies WHERE similar_fetched_at IS NULL AND tmdb_id > 0
         ORDER BY (auto_imported_at IS NOT NULL OR synopsis IS NULL) ASC, total_votes DESC, {$fame} tmdb_id ASC LIMIT 50"
    );
    $cols = 'tmdb_id, title, poster, year, created_at' . ($hasAudience ? ', tmdb_vote_average, tmdb_vote_count, release_date' : '');
    $row  = '(?, ?, ?, ?, NOW()' . ($hasAudience ? ', ?, ?, ?' : '') . ')';

    foreach ($queue as $q) {
        if ($out['added'] >= $wanted)        break;
        if ($count >= $maxMovies)            { $out['stop'] = 'plafond de films atteint'; break; }
        if (microtime(true) >= $deadline)    { $out['stop'] = 'temps écoulé'; break; }

        $id  = (int)$q['tmdb_id'];
        $res = $fetch($id);
        // Film disparu de TMDB (404) : marqué comme exploré. Autre échec : on s'arrête, il sera retenté.
        if ($res['status'] !== 200 && $res['status'] !== 404) { $out['stop'] = "TMDB HTTP {$res['status']}"; break; }

        $values = []; $n = 0;
        foreach ($res['results'] as $r) {
            // Sans affiche, pour adultes ou quasi inconnu (< 50 votes TMDB) : la place est comptée, on laisse
            if (empty($r['id']) || empty($r['title']) || empty($r['poster_path']) || !empty($r['adult'])) continue;
            if ((int)($r['vote_count'] ?? 0) < 50) continue;
            if ($count + $n >= $maxMovies) break;
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($r['release_date'] ?? '')) ? $r['release_date'] : null;
            array_push($values, (int)$r['id'], mb_substr($r['title'], 0, 255), 'https://image.tmdb.org/t/p/w500' . $r['poster_path'],
                       $date ? (int)substr($date, 0, 4) : null);
            if ($hasAudience) array_push($values, (float)($r['vote_average'] ?? 0), (int)$r['vote_count'], $date);
            $n++;
        }
        if ($n) {
            $added = db_execute("INSERT IGNORE INTO movies ({$cols}) VALUES " . implode(', ', array_fill(0, $n, $row)), $values);
            $out['added'] += $added;
            $count        += $added;
        }
        db_execute('UPDATE movies SET similar_fetched_at = NOW() WHERE tmdb_id = ?', [$id]);
        $out['explored']++;
        usleep(100_000);
    }
    return $out;
}

/** Complète des fiches légères (détails, plateformes, saga) et les fait noter par l'Oracle, les plus connues d'abord. */
function similar_complete_batch(int $limit, float $deadline, callable $complete, callable $fetch): array {
    $fame = sim_has_audience_columns() ? 'COALESCE(tmdb_vote_count, 0) DESC,' : '';
    $ids  = array_column(db_fetch_all(
        'SELECT tmdb_id FROM movies WHERE ' . MOVIE_LIGHT_SQL . " AND tmdb_id > 0 ORDER BY {$fame} tmdb_id ASC LIMIT {$limit}"
    ), 'tmdb_id');

    $rated = 0;
    foreach ($ids as $id) {
        if (microtime(true) >= $deadline) return ['rated' => $rated, 'stop' => 'temps écoulé'];
        $id = (int)$id;
        $complete($id);

        $row = db_fetch_one('SELECT synopsis FROM movies WHERE tmdb_id = ?', [$id]);
        if ($row && $row['synopsis'] === null) {
            // Détails non reçus : film disparu de TMDB → sorti de la file ; sinon panne → on s'arrête
            $status = $fetch($id)['status'];
            if ($status !== 404) return ['rated' => $rated, 'stop' => "TMDB : détails du film {$id} non reçus"];
            db_execute("UPDATE movies SET synopsis = '', similar_fetched_at = NOW() WHERE tmdb_id = ?", [$id]);
            continue;
        }
        db_execute('UPDATE movies SET auto_imported_at = NOW() WHERE tmdb_id = ?', [$id]);
        if (db_fetch_one("SELECT 1 FROM ratings WHERE movie_id = ? AND user_id = 'IA-ORACLE-001'", [$id])) $rated++;
        usleep(100_000);
    }
    return ['rated' => $rated, 'stop' => ''];
}

// ─────────────────────────────────────────────────────────────────────────────
// CHARGEMENT DU POOL DE CANDIDATS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Pool de candidats (films + séries) avec ADN + métadonnées, mis en cache 10 min :
 * avant, chaque page de fiche relisait TOUTE la table d'ADN.
 * Les exclusions (contenu courant) sont appliquées après le cache.
 */
/** Les colonnes d'audience TMDB (migration v8) sont-elles présentes ? */
function sim_has_audience_columns(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $n = (int)(db_fetch_one(
            "SELECT COUNT(*) AS n FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('movies', 'series')
               AND COLUMN_NAME IN ('tmdb_vote_average', 'tmdb_vote_count', 'release_date', 'first_air_date')"
        )['n'] ?? 0);
        return $ok = ($n >= 6);
    } catch (Throwable $e) {
        return $ok = false;
    }
}

function sim_load_pool(): array {
    $cacheFile = sys_get_temp_dir() . '/adnmovie_sim_pool_v2.json';   // v2 : audience TMDB + appréciation Oracle
    if (is_file($cacheFile) && time() - filemtime($cacheFile) < 600) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached)) return $cached;
    }

    $hasCollections = sim_ensure_collection_schema();
    $hasAudience    = sim_has_audience_columns();
    $pool = [];

    // Appréciation de l'Oracle = note TMDB convertie (repli « qualité » tant que l'audience n'est pas remplie)
    $oracleMovie = array_column(db_fetch_all(
        "SELECT movie_id, like_score FROM ratings WHERE user_id = 'IA-ORACLE-001' AND like_score IS NOT NULL"), 'like_score', 'movie_id');
    $oracleSeries = array_column(db_fetch_all(
        "SELECT series_id, like_score FROM series_ratings WHERE user_id = 'IA-ORACLE-001' AND like_score IS NOT NULL"), 'like_score', 'series_id');

    // ── Films ────────────────────────────────────────────────────────────────
    $dnaByMovie = [];
    foreach (db_fetch_all('SELECT movie_id, criterio, avg_score, sample_size FROM movie_dna') as $r) {
        $mid = (int)$r['movie_id'];
        $dnaByMovie[$mid]['dna'][$r['criterio']]     = (float)$r['avg_score'];
        $dnaByMovie[$mid]['samples'][$r['criterio']] = (int)$r['sample_size'];
    }
    $colSql = $hasCollections ? ', collection_id' : ', NULL AS collection_id';
    $audSql = $hasAudience ? ', tmdb_vote_average, tmdb_vote_count, release_date' : ', NULL AS tmdb_vote_average, NULL AS tmdb_vote_count, NULL AS release_date';
    foreach (db_fetch_all(
        "SELECT tmdb_id, title, poster, year, director, genres, total_votes, runtime {$colSql} {$audSql}
         FROM movies WHERE title IS NOT NULL AND title <> ''"
    ) as $m) {
        $id = (int)$m['tmdb_id'];
        if (empty($dnaByMovie[$id]) || count($dnaByMovie[$id]['dna']) < SIM_MIN_CRITERIA) continue;
        $pool[] = [
            'key' => 'movie:' . $id, 'type' => 'movie', 'id' => $id, 'local_id' => $id,
            'title' => $m['title'], 'poster' => $m['poster'], 'year' => $m['year'] ? (int)$m['year'] : null,
            'people' => $m['director'], 'genres' => sim_normalize_genres($m['genres']),
            'votes' => (int)$m['total_votes'], 'collection_id' => (int)($m['collection_id'] ?? 0),
            'dna' => $dnaByMovie[$id]['dna'], 'samples' => $dnaByMovie[$id]['samples'],
            'runtime'     => (int)($m['runtime'] ?? 0),
            'release'     => $m['release_date'] ?: null,
            'tmdb_avg'    => $m['tmdb_vote_average'] !== null ? (float)$m['tmdb_vote_average'] : null,
            'tmdb_votes'  => $m['tmdb_vote_count'] !== null ? (int)$m['tmdb_vote_count'] : null,
            'oracle_like' => isset($oracleMovie[$id]) ? (int)$oracleMovie[$id] : null,
        ];
    }
    unset($dnaByMovie);

    // ── Séries ───────────────────────────────────────────────────────────────
    $dnaBySeries = [];
    foreach (db_fetch_all('SELECT series_id, criterio, avg_score FROM series_dna') as $r) {
        $dnaBySeries[(int)$r['series_id']][$r['criterio']] = (float)$r['avg_score'];
    }
    $audSqlS = $hasAudience ? ', tmdb_vote_average, tmdb_vote_count, first_air_date' : ', NULL AS tmdb_vote_average, NULL AS tmdb_vote_count, NULL AS first_air_date';
    foreach (db_fetch_all(
        "SELECT id, tmdb_id, title, poster, year, creator, genres, total_votes {$audSqlS}
         FROM series WHERE title IS NOT NULL AND title <> ''"
    ) as $s) {
        $lid = (int)$s['id'];
        if (empty($dnaBySeries[$lid]) || count($dnaBySeries[$lid]) < SIM_MIN_CRITERIA) continue;
        $pool[] = [
            'key' => 'tv:' . $lid, 'type' => 'tv', 'id' => (int)$s['tmdb_id'], 'local_id' => $lid,
            'title' => $s['title'], 'poster' => $s['poster'], 'year' => $s['year'] ? (int)$s['year'] : null,
            'people' => $s['creator'], 'genres' => sim_normalize_genres($s['genres']),
            'votes' => (int)$s['total_votes'], 'collection_id' => 0,
            'dna' => $dnaBySeries[$lid], 'samples' => [],
            'runtime'     => 0,
            'release'     => $s['first_air_date'] ?: null,
            'tmdb_avg'    => $s['tmdb_vote_average'] !== null ? (float)$s['tmdb_vote_average'] : null,
            'tmdb_votes'  => $s['tmdb_vote_count'] !== null ? (int)$s['tmdb_vote_count'] : null,
            'oracle_like' => isset($oracleSeries[$lid]) ? (int)$oracleSeries[$lid] : null,
        ];
    }

    if (!empty($pool)) @file_put_contents($cacheFile, json_encode($pool));
    return $pool;
}

/**
 * « Dans le même genre » — moteur hybride (ADN + genres + réalisateur + époque + confiance).
 *
 * @param array $ref  ['type' => 'movie'|'tv', 'dna' => [...], 'genres' => [...], 'people' => ?string,
 *                     'year' => ?int, 'collection_id' => ?int]
 * @return array [['id'=>tmdb_id, 'title', 'poster', 'year', 'content_type'], ...]
 */
function get_similar_content_hybrid(array $ref, int $excludeMovieTmdbId = 0, int $excludeSeriesLocalId = 0, int $limit = 12): array {
    if (count($ref['dna'] ?? []) < SIM_MIN_CRITERIA) return [];
    $ref['genres'] = sim_normalize_genres($ref['genres'] ?? []);

    $candidates = array_values(array_filter(sim_load_pool(), function ($c) use ($excludeMovieTmdbId, $excludeSeriesLocalId) {
        if ($c['type'] === 'movie' && $c['id'] === $excludeMovieTmdbId) return false;
        if ($c['type'] === 'tv'    && $c['local_id'] === $excludeSeriesLocalId) return false;
        return true;
    }));

    $ranked = sim_rank($ref, $candidates, $limit);

    return array_map(fn($c) => [
        'id'           => $c['id'],
        'title'        => $c['title'],
        'poster'       => $c['poster'],
        'year'         => $c['year'],
        'content_type' => $c['type'],
    ], $ranked);
}
