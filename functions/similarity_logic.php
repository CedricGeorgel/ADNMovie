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
