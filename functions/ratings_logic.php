<?php
require_once __DIR__ . '/i18n.php';
/**
 * RATINGS_LOGIC.PHP - V3 HYBRIDE
 * Restaure la compatibilité totale avec l'interface et intègre la Variance/Momentum.
 */

require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/criteria.php'; // noms, pôles et questions des 8 critères

const CRITERIA = ['complexite', 'previsibilite', 'intensite', 'malaise', 'stylisation', 'dynamique', 'depaysement', 'coherence'];

const TEMPORAL_LAMBDA = 0.01;

// ─────────────────────────────────────────────────────────────────────────────
// FILM
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Récupère les stats d'un film (Moyennes, Variance, Polarisation)
 */
function get_movie_stats($movieId): array {
    $stats = [
        'averages'        => array_fill(0, 8, 0),
        'count'           => 0,
        'user_note'       => null,
        'user_note_assoc' => null,
        'polarization'    => 0,
    ];

    $movie = db_fetch_one(
        'SELECT total_votes, polarization_index FROM movies WHERE tmdb_id = ?',
        [$movieId]
    );

    if ($movie) {
        $stats['count']       = $movie['total_votes'];
        $stats['polarization']= $movie['polarization_index'];
    }

    $dnaRows = db_fetch_all(
        'SELECT criterio, avg_score FROM movie_dna WHERE movie_id = ?',
        [$movieId]
    );

    $dnaMap = array_column($dnaRows, 'avg_score', 'criterio');
    foreach (CRITERIA as $index => $c) {
        $stats['averages'][$index] = $dnaMap[$c] ?? 0;
    }

    if (isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];
        $rating = db_fetch_one(
            'SELECT scores FROM ratings WHERE user_id = ? AND movie_id = ?',
            [$userId, $movieId]
        );

        if ($rating) {
            $scores = json_decode($rating['scores'], true);
            $stats['user_note_assoc'] = $scores;
            $stats['user_note'] = [];
            foreach (CRITERIA as $c) {
                $stats['user_note'][] = $scores[$c] ?? 0;
            }
        }
    }

    return $stats;
}

/**
 * V3 : Mise à jour de l'ADN du FILM
 */
function update_movie_dna($movieId) {
    $ratings = db_fetch_all(
        "SELECT scores FROM ratings WHERE movie_id = ? AND scores IS NOT NULL",
        [$movieId]
    );
    if (empty($ratings)) return false;

    $stats = [];
    foreach ($ratings as $r) {
        $data = json_decode($r['scores'], true);
        if ($data) {
            foreach (CRITERIA as $c) {
                if (isset($data[$c]) && $data[$c] !== null) {
                    $stats[$c][] = (float) $data[$c];
                }
            }
        }
    }

    foreach (CRITERIA as $c) {
        if (!isset($stats[$c])) continue;
        $vals = $stats[$c];
        $n    = count($vals);
        $avg  = array_sum($vals) / $n;
        $sumSq = 0;
        foreach ($vals as $v) $sumSq += pow($v - $avg, 2);
        $variance = $sumSq / $n;

        db_execute(
            "INSERT INTO movie_dna (movie_id, criterio, avg_score, variance, sample_size)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
             avg_score = VALUES(avg_score), variance = VALUES(variance), sample_size = VALUES(sample_size)",
            [$movieId, $c, $avg, $variance, $n]
        );
    }
    return true;
}

// ─────────────────────────────────────────────────────────────────────────────
// UTILISATEUR
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Récupère le profil ADN série de l'utilisateur (user_series_dna).
 * Même structure de retour que get_user_adn().
 */
function get_user_series_adn(string $userId): array {
    $rows = db_fetch_all(
        'SELECT criterio, avg_score, strength, vote_count, variance, min_score, max_score
         FROM user_series_dna WHERE user_id = ?',
        [$userId]
    );
    if (empty($rows)) return ['scores' => array_fill(0, 8, 0), 'count' => 0, 'stats' => []];

    $dnaMap = [];
    $stats  = [];
    foreach ($rows as $row) {
        $dnaMap[$row['criterio']] = $row;
        $stats[$row['criterio']]  = [
            'avg' => (float)$row['avg_score'],
            'min' => (float)$row['min_score'],
            'max' => (float)$row['max_score'],
        ];
    }

    $scores = [];
    foreach (CRITERIA as $c) {
        $scores[] = $dnaMap[$c]['avg_score'] ?? 0;
    }

    return [
        'scores' => $scores,
        'count'  => max(array_column($rows, 'vote_count')),
        'stats'  => $stats,
    ];
}

/**
 * Récupère le profil ADN de l'utilisateur.
 * Retourne scores, variances, stats (min/avg/max par critère), meta.
 */
function get_user_adn($userId): array {
    $rows = db_fetch_all(
        'SELECT criterio, avg_score, strength, vote_count, variance, min_score, max_score
         FROM user_dna
         WHERE user_id = ?',
        [$userId]
    );

    if (empty($rows)) {
        return ['scores' => array_fill(0, 8, 0), 'count' => 0, 'meta' => [], 'variances' => [], 'stats' => []];
    }

    $dnaMap    = [];
    $variances = [];
    $stats     = [];

    foreach ($rows as $row) {
        $dnaMap[$row['criterio']] = $row;
        $variances[$row['criterio']] = $row['variance'];
        $stats[$row['criterio']] = [
            'avg' => (float) $row['avg_score'],
            'min' => (float) $row['min_score'],
            'max' => (float) $row['max_score'],
        ];
    }

    $scores = [];
    foreach (CRITERIA as $c) {
        $scores[] = $dnaMap[$c]['avg_score'] ?? 0;
    }

    $totalRated = max(array_column($rows, 'vote_count'));

    $primaryDna   = [];
    $secondaryDna = [];
    foreach ($dnaMap as $criterio => $row) {
        if ($row['strength'] === 'primary') {
            $primaryDna[$criterio] = $row['avg_score'];
        } else {
            $secondaryDna[$criterio] = $row['avg_score'];
        }
    }

    return [
        'scores'    => $scores,
        'count'     => $totalRated,
        'variances' => $variances,
        'stats'     => $stats,
        'meta'      => [
            'primary_dna'   => $primaryDna,
            'secondary_dna' => $secondaryDna,
            'total_rated'   => $totalRated,
        ],
    ];
}

/**
 * Orientation d'une note pour un critère : dans quelle mesure le membre a AIMÉ ce trait du
 * contenu, de -1 (« ça m'a déplu ») à +1 (« ça m'a plu »).
 *
 * Les critères (scores) DÉCRIVENT le contenu ; ils ne disent pas si le membre apprécie cette
 * caractéristique. L'ADN d'un membre doit refléter son GOÛT : un trait aimé le rapproche de la
 * valeur décrite, un trait détesté l'en éloigne (valeur inversée).
 *
 *   1. réponse explicite du membre (colonne prefs) : +1 plu / 0 neutre / -1 déplu
 *      (ou la moyenne de ses réponses pour une saison ou une série agrégée) ;
 *   2. à défaut (anciennes notes) : déduite de l'appréciation globale, like_score / 10 ;
 *   3. à défaut : +1 (comportement historique, avant cette règle).
 *
 * @param array $row  ligne de ratings / season_ratings / series_ratings (prefs, like_score)
 */
function rating_orientation(array $row, string $criterion): float {
    $prefs = $row['prefs'] ?? null;
    if (is_string($prefs)) $prefs = json_decode($prefs, true);
    if (is_array($prefs) && array_key_exists($criterion, $prefs) && $prefs[$criterion] !== null && $prefs[$criterion] !== '') {
        return max(-1.0, min(1.0, (float)$prefs[$criterion]));
    }
    if (isset($row['like_score']) && $row['like_score'] !== '') {
        return max(-1.0, min(1.0, ((float)$row['like_score']) / 10.0));
    }
    return 1.0;
}

/**
 * Contribution d'une note à l'ADN du membre pour un critère.
 * @return array{0: float, 1: float}|null  [valeur orientée, intensité 0..1], null si neutre / absente
 */
function oriented_score(array $row, string $criterion, $score): ?array {
    if ($score === null || $score === '') return null;
    $f = rating_orientation($row, $criterion);
    if (abs($f) < 0.001) return null;
    return [$f > 0 ? (float)$score : -(float)$score, abs($f)];
}

/**
 * Lit les réponses du membre « ça m'a plu / neutre / ça m'a déplu » envoyées par le formulaire
 * de notation (champ prefs[critère] = 1 | 0 | -1). Seuls les critères effectivement notés
 * sont conservés. Retourne null si le formulaire n'en envoie aucune : l'orientation sera
 * alors déduite de l'appréciation globale (voir rating_orientation).
 */
function parse_rating_prefs(array $post, array $finalScores): ?array {
    $raw = $post['prefs'] ?? null;
    if (!is_array($raw)) return null;
    $out = [];
    foreach (CRITERIA as $c) {
        if (($finalScores[$c] ?? null) === null) continue;
        if (!isset($raw[$c])) continue;
        $v = (int)$raw[$c];
        $out[$c] = $v > 0 ? 1 : ($v < 0 ? -1 : 0);
    }
    return $out ?: null;
}

/**
 * Lit le formulaire de notation commun aux films, saisons, séries et épisodes :
 * critères cochés (active_scores[c]) et leur valeur (scores[c]), appréciation globale
 * (like_active / like_score, bornée à [-10, 10]) et réponses « plu / neutre / déplu ».
 * Répond en JSON puis arrête si aucun critère n'est décrit (une appréciation seule ne dit
 * rien de l'œuvre).
 *
 * @return array{scores: array, filled: int, like_score: ?int, is_liked: bool, weight: float, prefs_json: ?string}
 */
function rating_form_read_or_exit(array $post, array $criteria): array {
    $activeScores = $post['active_scores'] ?? [];
    $rawScores    = $post['scores']        ?? [];

    $likeScore = null;
    if (isset($post['like_active']) && $post['like_active'] === '1' && isset($post['like_score'])) {
        $likeScore = max(-10, min(10, (int)$post['like_score']));
    }

    $finalScores = [];
    $filledCount = 0;
    foreach ($criteria as $c) {
        $val = isset($activeScores[$c]) ? (float)($rawScores[$c] ?? 0) : null;
        $finalScores[$c] = $val;
        if ($val !== null) $filledCount++;
    }

    if ($filledCount === 0) {
        echo json_encode(['success' => false, 'message' => __('notation.decrivez_moins_critere_enregistrer')]);
        exit;
    }

    $prefs = parse_rating_prefs($post, $finalScores);
    return [
        'scores'     => $finalScores,
        'filled'     => $filledCount,
        'like_score' => $likeScore,
        'is_liked'   => $likeScore !== null && $likeScore > 0,
        'weight'     => round($filledCount / count($criteria), 2),
        'prefs_json' => $prefs ? json_encode($prefs) : null,
    ];
}

/**
 * Contexte temporel d'une note : [créneau, période].
 * Créneau : journee (5 h – 18 h), soiree (18 h – 23 h), nuit. Période : weekend (sam./dim.) ou semaine.
 */
function rating_time_context(): array {
    $h = (int)date('G');
    $d = (int)date('N');
    $slot   = ($h >= 5 && $h < 18) ? 'journee' : (($h >= 18 && $h < 23) ? 'soiree' : 'nuit');
    $period = ($d >= 6) ? 'weekend' : 'semaine';
    return [$slot, $period];
}

/**
 * ADN d'un membre calculé à partir de ses notes, sans toucher à la base (pur).
 * Valeur orientée par le goût (oriented_score) ; poids = e^(-TEMPORAL_LAMBDA * jours) x intensité de l'avis.
 * Sert à update_user_dna() et au backtest des résonances (ADN recalculé sans le film testé).
 *
 * @param array $ratings lignes ratings : scores (JSON), rated_at, like_score, prefs
 * @return array [criterio => ['avg', 'var', 'min', 'max', 'n']]
 */
function compute_user_dna_stats(array $ratings, ?int $now = null): array {
    $now   = $now ?? time();
    $stats = [];
    foreach ($ratings as $r) {
        $data = is_array($r['scores']) ? $r['scores'] : json_decode((string)$r['scores'], true);
        if (!$data) continue;
        $daysSince  = ($now - strtotime((string)$r['rated_at'])) / 86400;
        $timeWeight = exp(-TEMPORAL_LAMBDA * $daysSince);

        foreach (CRITERIA as $c) {
            if (!isset($data[$c])) continue;
            // valeur orientée par le goût du membre ; poids = ancienneté x intensité de l'avis
            $o = oriented_score($r, $c, $data[$c]);
            if ($o === null) continue;
            $stats[$c][] = ['val' => $o[0], 'w' => $timeWeight * $o[1]];
        }
    }

    $out = [];
    foreach ($stats as $c => $entries) {
        $totalWeight = array_sum(array_column($entries, 'w'));
        if ($totalWeight <= 0) continue;

        $avg = 0.0;
        foreach ($entries as $e) { $avg += $e['val'] * $e['w']; }
        $avg /= $totalWeight;

        $sumSq = 0.0;
        foreach ($entries as $e) { $sumSq += $e['w'] * pow($e['val'] - $avg, 2); }

        $allVals = array_column($entries, 'val');
        $out[$c] = ['avg' => $avg, 'var' => $sumSq / $totalWeight, 'min' => min($allVals), 'max' => max($allVals), 'n' => count($entries)];
    }
    return $out;
}

/**
 * V3 : Mise à jour de l'ADN UTILISATEUR avec décroissance temporelle.
 * Formule : poids = e^(-TEMPORAL_LAMBDA * jours_écoulés)
 */
/** Date de la dernière purge CAS9 de cet ADN ('film' | 'serie'), ou null (voir mutations_logic.php). */
function _dna_purged_since(string $userId, string $media): ?string {
    require_once __DIR__ . '/mutations_logic.php';
    return mut_purged_at($userId, $media);
}

function update_user_dna($userId) {
    // Purge CAS9 (laboratoire de mutation) : les notes d'avant la purge ne comptent plus
    $since = _dna_purged_since((string)$userId, 'film');
    $ratings = db_fetch_all(
        "SELECT scores, rated_at, like_score, prefs FROM ratings WHERE user_id = ? AND scores IS NOT NULL" . ($since ? ' AND rated_at >= ?' : ''),
        $since ? [$userId, $since] : [$userId]
    );
    if (empty($ratings)) {
        if ($since) {   // ADN purgé et rien de noté depuis : ADN vide
            db_execute('DELETE FROM user_dna WHERE user_id = ?', [$userId]);
            db_execute('DELETE FROM user_dna_recent WHERE user_id = ?', [$userId]);
        }
        return false;
    }

    $stats = compute_user_dna_stats($ratings);

    foreach (CRITERIA as $c) {
        if (empty($stats[$c])) {
            db_execute('DELETE FROM user_dna WHERE user_id = ? AND criterio = ?', [$userId, $c]);
            continue;
        }
        $st       = $stats[$c];
        $strength = abs($st['avg']) >= 4 ? 'primary' : 'secondary';

        db_execute(
            "INSERT INTO user_dna (user_id, criterio, avg_score, strength, vote_count, variance, min_score, max_score, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                avg_score = VALUES(avg_score), strength = VALUES(strength), vote_count = VALUES(vote_count),
                variance = VALUES(variance), min_score = VALUES(min_score), max_score = VALUES(max_score), updated_at = NOW()",
            [$userId, $c, $st['avg'], $strength, $st['n'], $st['var'], $st['min'], $st['max']]
        );
    }

    // Momentum (10 derniers votes), orienté de la même façon
    $recent = db_fetch_all(
        "SELECT scores, like_score, prefs FROM ratings WHERE user_id = ?" . ($since ? ' AND rated_at >= ?' : '') . " ORDER BY rated_at DESC LIMIT 10",
        $since ? [$userId, $since] : [$userId]
    );
    $recent_data = [];
    foreach ($recent as $r) {
        $data = json_decode($r['scores'], true);
        if (!$data) continue;
        foreach (CRITERIA as $c) {
            if (!isset($data[$c])) continue;
            $o = oriented_score($r, $c, $data[$c]);
            if ($o !== null) $recent_data[$c][] = $o;
        }
    }
    foreach (CRITERIA as $c) {
        if (empty($recent_data[$c])) continue;
        $wSum = array_sum(array_column($recent_data[$c], 1));
        $sum  = 0.0;
        foreach ($recent_data[$c] as $o) { $sum += $o[0] * $o[1]; }
        db_execute(
            "INSERT INTO user_dna_recent (user_id, criterio, recent_avg, sample_size)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE recent_avg = VALUES(recent_avg), sample_size = VALUES(sample_size)",
            [$userId, $c, $wSum > 0 ? $sum / $wSum : 0.0, count($recent_data[$c])]
        );
    }

    return true;
}

// ─────────────────────────────────────────────────────────────────────────────
// RATINGS
// ─────────────────────────────────────────────────────────────────────────────

// ─────────────────────────────────────────────────────────────────────────────
// SÉRIE & SAISON
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Récupère les stats d'une série à partir de son tmdb_id.
 * Même structure que get_movie_stats() pour être compatible avec renderRadarChart().
 */
function get_series_stats_by_tmdb(int $tmdbId): array {
    $stats = [
        'averages'        => array_fill(0, 8, 0),
        'count'           => 0,
        'user_note'       => null,
        'user_note_assoc' => null,
        'polarization'    => 0,
    ];

    $series = db_fetch_one(
        'SELECT id, total_votes, polarization_index FROM series WHERE tmdb_id = ?',
        [$tmdbId]
    );
    if (!$series) return $stats;

    $seriesId              = (int)$series['id'];
    $stats['count']        = (int)$series['total_votes'];
    $stats['polarization'] = (float)$series['polarization_index'];

    // Calcul des moyennes à la volée depuis series_ratings
    $ratings = db_fetch_all(
        'SELECT scores FROM series_ratings WHERE series_id = ? AND scores IS NOT NULL',
        [$seriesId]
    );

    if (!empty($ratings)) {
        $sums = array_fill_keys(CRITERIA, 0.0);
        $cnts = array_fill_keys(CRITERIA, 0);
        foreach ($ratings as $r) {
            $data = json_decode($r['scores'], true);
            if (!is_array($data)) continue;
            foreach (CRITERIA as $c) {
                if (isset($data[$c]) && $data[$c] !== null) {
                    $sums[$c] += (float)$data[$c];
                    $cnts[$c]++;
                }
            }
        }
        foreach (CRITERIA as $i => $c) {
            $stats['averages'][$i] = $cnts[$c] > 0 ? $sums[$c] / $cnts[$c] : 0;
        }
    }

    // Note de l'utilisateur connecté
    if (isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];
        $rating = db_fetch_one(
            'SELECT scores FROM series_ratings WHERE user_id = ? AND series_id = ?',
            [$userId, $seriesId]
        );
        if ($rating) {
            $scores = json_decode($rating['scores'], true);
            $stats['user_note_assoc'] = $scores;
            $stats['user_note'] = [];
            foreach (CRITERIA as $c) {
                $stats['user_note'][] = $scores[$c] ?? 0;
            }
        }
    }

    return $stats;
}

/**
 * Récupère les stats d'une saison spécifique.
 * Indispensable pour l'affichage de la fiche saison (radar chart).
 */
function get_season_stats(int $seriesId, int $seasonNumber): array {
    $stats = [
        'averages'        => array_fill(0, 8, 0),
        'count'           => 0,
        'polarization'    => 0,
    ];

    $ratings = db_fetch_all(
        'SELECT scores, rating_weight, like_score FROM season_ratings WHERE series_id = ? AND season_number = ? AND scores IS NOT NULL',
        [$seriesId, $seasonNumber]
    );

    if (empty($ratings)) {
        return $stats;
    }

    $stats['count'] = count($ratings);

    $sums = array_fill_keys(CRITERIA, 0.0);
    $cnts = array_fill_keys(CRITERIA, 0);
    $likes = [];

    foreach ($ratings as $r) {
        $data = json_decode($r['scores'], true);
        if (!is_array($data)) continue;

        $w = (float)($r['rating_weight'] ?? 1.0);
        if ($w <= 0) $w = 1.0;

        foreach (CRITERIA as $c) {
            if (isset($data[$c]) && $data[$c] !== null) {
                $sums[$c] += (float)$data[$c] * $w;
                $cnts[$c] += $w;
            }
        }
        if ($r['like_score'] !== null) {
            $likes[] = (int)$r['like_score'];
        }
    }

    foreach (CRITERIA as $i => $c) {
        $stats['averages'][$i] = $cnts[$c] > 0 ? round($sums[$c] / $cnts[$c], 1) : 0;
    }

    if (count($likes) > 1) {
        $meanLike = array_sum($likes) / count($likes);
        $varSum = 0;
        foreach ($likes as $l) {
            $varSum += pow($l - $meanLike, 2);
        }
        $stats['polarization'] = round(sqrt($varSum / count($likes)), 2);
    }

    return $stats;
}

function get_episode_stats(int $seriesId, int $seasonNumber, int $episodeNumber): array {
    $stats = ['averages' => array_fill(0, 8, 0), 'count' => 0, 'polarization' => 0];

    $ratings = db_fetch_all(
        'SELECT scores, like_score FROM episode_ratings
         WHERE series_id = ? AND season_number = ? AND episode_number = ? AND scores IS NOT NULL',
        [$seriesId, $seasonNumber, $episodeNumber]
    );

    if (empty($ratings)) return $stats;

    $stats['count'] = count($ratings);
    $sums = array_fill_keys(CRITERIA, 0.0);
    $cnts = array_fill_keys(CRITERIA, 0);
    $likes = [];

    foreach ($ratings as $r) {
        $data = json_decode($r['scores'], true);
        if (!is_array($data)) continue;
        foreach (CRITERIA as $c) {
            if (isset($data[$c]) && $data[$c] !== null) {
                $sums[$c] += (float)$data[$c];
                $cnts[$c]++;
            }
        }
        if ($r['like_score'] !== null) $likes[] = (int)$r['like_score'];
    }

    foreach (CRITERIA as $i => $c) {
        $stats['averages'][$i] = $cnts[$c] > 0 ? round($sums[$c] / $cnts[$c], 1) : 0;
    }

    if (count($likes) > 1) {
        $mean = array_sum($likes) / count($likes);
        $varSum = array_sum(array_map(fn($l) => pow($l - $mean, 2), $likes));
        $stats['polarization'] = round(sqrt($varSum / count($likes)), 2);
    }

    return $stats;
}

/**
 * Met à jour l'ADN série d'un utilisateur (user_series_dna).
 * Miroir de update_user_dna() mais pour les séries.
 */
function update_user_series_dna(string $userId): void {
    $since = _dna_purged_since($userId, 'serie');   // purge CAS9 : voir update_user_dna()
    $ratings = db_fetch_all(
        'SELECT scores, rating_weight, like_score, prefs FROM series_ratings WHERE user_id = ? AND scores IS NOT NULL' . ($since ? ' AND rated_at >= ?' : ''),
        $since ? [$userId, $since] : [$userId]
    );
    if (empty($ratings)) {
        if ($since) db_execute('DELETE FROM user_series_dna WHERE user_id = ?', [$userId]);
        return;
    }

    $vals_by_crit = array_fill_keys(CRITERIA, []);
    $w_by_crit    = array_fill_keys(CRITERIA, []);

    foreach ($ratings as $r) {
        $data = json_decode($r['scores'], true);
        if (!is_array($data)) continue;
        $w = (float)($r['rating_weight'] ?? 1.0);
        foreach (CRITERIA as $c) {
            if (!isset($data[$c])) continue;
            // valeur orientée par le goût du membre ; poids = poids de la note x intensité de l'avis
            $o = oriented_score($r, $c, $data[$c]);
            if ($o === null) continue;
            $vals_by_crit[$c][] = $o[0];
            $w_by_crit[$c][]    = $w * $o[1];
        }
    }

    foreach (CRITERIA as $c) {
        $vals = $vals_by_crit[$c];
        $ws   = $w_by_crit[$c];
        $n    = count($vals);
        if ($n === 0) {
            db_execute('DELETE FROM user_series_dna WHERE user_id = ? AND criterio = ?', [$userId, $c]);
            continue;
        }

        $wSum = array_sum($ws);
        if ($wSum <= 0) continue;
        $avg  = array_sum(array_map(fn($v, $w) => $v * $w, $vals, $ws)) / $wSum;
        $mean = array_sum($vals) / $n;
        $variance = $n > 1
            ? array_sum(array_map(fn($v) => ($v - $mean) ** 2, $vals)) / $n
            : 0.0;
        $strength = abs($avg) >= 5 ? 'primary' : 'secondary';

        db_execute(
            'INSERT INTO user_series_dna
                (user_id, criterio, avg_score, strength, vote_count, variance, min_score, max_score)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                avg_score  = VALUES(avg_score),  strength   = VALUES(strength),
                vote_count = VALUES(vote_count),  variance   = VALUES(variance),
                min_score  = VALUES(min_score),   max_score  = VALUES(max_score)',
            [$userId, $c, round($avg, 4), $strength, $n, round($variance, 4), min($vals), max($vals)]
        );
    }
}

function refresh_user_backdrop(string $userId): void {
    $row = db_fetch_one(
        "SELECT m.poster FROM ratings r
         JOIN movies m ON m.tmdb_id = r.movie_id
         WHERE r.user_id = ? AND m.poster IS NOT NULL AND m.poster != ''
         ORDER BY COALESCE(r.like_score, 0) DESC, r.rated_at DESC
         LIMIT 1",
        [$userId]
    );
    db_execute(
        "UPDATE users SET backdrop_poster = ? WHERE id = ?",
        [$row['poster'] ?? null, $userId]
    );
}
// ─────────────────────────────────────────────────────────────────────────────
// MATCH ADN
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Calcule la compatibilité entre l'ADN utilisateur et celui d'un contenu.
 * user/content : [criterio => score] sur l'échelle -10/+10.
 *
 * Retourne :
 *   global  : int 0-100 (coverage score : alignement directionnel pondéré)
 *   genes   : array de ['key', 'label', 'score' (0-100), 'user', 'content']
 */
function compute_dna_match(array $user, array $content): array
{
    $labels = criteria_field('name');

    // Global : coverage linéaire + soustraction explicite des frictions.
    // - Alignement (mêmes signes) : on comptabilise le min des deux intensités
    // - Friction (signes opposés)  : on SOUSTRAIT le min des deux intensités
    //   → un point de friction est doublement pénalisé : n'alimente pas l'aligné ET le réduit.
    $magnitude = 0.0;
    foreach ($user as $v) $magnitude += abs((float)$v);
    $global = 0;
    if ($magnitude > 0.001) {
        $aligned = 0.0;
        $friction = 0.0;
        foreach ($user as $k => $uv) {
            $uv = (float)$uv;
            if (abs($uv) < 0.001) continue;
            $cv = (float)($content[$k] ?? 0);
            if ($uv > 0 && $cv > 0)         $aligned  += min($uv, $cv);
            elseif ($uv < 0 && $cv < 0)     $aligned  += min(abs($uv), abs($cv));
            elseif ($uv * $cv < -0.01)       $friction += min(abs($uv), abs($cv));
        }
        $global = (int)round(max(0, ($aligned - $friction) / $magnitude * 100));
    }

    // Par gène : proximité linéaire sur échelle [-10,+10] (écart max = 20)
    $genes = [];
    foreach (CRITERIA as $k) {
        $uv  = (float)($user[$k]    ?? 0);
        $cv  = (float)($content[$k] ?? 0);
        $pct = (int)max(0, round((20 - abs($uv - $cv)) / 20 * 100));
        $genes[] = ['key' => $k, 'label' => $labels[$k], 'score' => $pct,
                    'user' => round($uv, 1), 'content' => round($cv, 1)];
    }

    return ['global' => $global, 'genes' => $genes];
}

/**
 * Retourne les N contenus (films + séries) les plus proches d'un contenu de référence.
 * Délègue au moteur hybride (functions/similarity_logic.php) : ADN + genres + réalisateur
 * + époque + confiance statistique, avec plafond par saga.
 *
 * @param array $refDna              ['criterio' => avg_score, ...]
 * @param int   $excludeMovieTmdbId  tmdb_id du film courant à exclure
 * @param int   $excludeSeriesLocalId id local de la série courante à exclure
 * @param int   $limit
 * @param array $meta                ['type','genres','people','year','collection_id'] du contenu courant
 * @return array  [['id'=>tmdb_id, 'title', 'poster', 'year', 'content_type'], ...]
 */
function get_similar_content_by_dna(array $refDna, int $excludeMovieTmdbId = 0, int $excludeSeriesLocalId = 0, int $limit = 12, array $meta = []): array {
    require_once __DIR__ . '/similarity_logic.php';
    $ref = $meta + ['type' => $excludeSeriesLocalId > 0 ? 'tv' : 'movie'];
    $ref['dna'] = array_map('floatval', $refDna);
    return get_similar_content_hybrid($ref, $excludeMovieTmdbId, $excludeSeriesLocalId, $limit);
}

// ─────────────────────────────────────────────────────────────────────────────
// CRITÈRE PROPOSÉ PAR LE SÉQUENCEUR À LA NOTATION
// ─────────────────────────────────────────────────────────────────────────────
// Chaque note décrit au moins 1 critère au choix (longtemps 1 à 3 au plus) : le radar repose souvent sur 2-3 critères par
// contenu, toujours les mêmes, et les contenus peu notés n'ont que l'ADN estimé par l'Oracle. Le Séquenceur
// propose (et met en avant) UN critère par note, dans cet ordre :
//   1. un critère que le spécimen ne décrit presque jamais (son radar en a besoin) ;
//   2. sinon un critère que personne n'a encore décrit pour ce contenu ;
//   3. sinon le critère qu'il décrit le moins.
// Il est présélectionné ; on peut répondre « ne s'applique pas à ce film » (jamais de réponse forcée au hasard).

// rating_pick_axis() (choix pur, testable sans base) est dans functions/criteria.php.

/**
 * Critère proposé pour une notation (lecture seule).
 * @param string $kind 'movie' | 'tv' | 'season' | 'episode'
 * @param int    $contentId tmdb_id (film) ou id local de la série
 */
function rating_axis_for(string $userId, string $kind, int $contentId, array $existingScores = []): ?array {
    try {
        $count = function (array $rows): array {
            $n = [];
            foreach ($rows as $r) {
                $s = json_decode((string)$r['scores'], true) ?: [];
                foreach (CRITERIA as $c) if (isset($s[$c]) && $s[$c] !== null && $s[$c] !== '') $n[$c] = ($n[$c] ?? 0) + 1;
            }
            return $n;
        };
        if ($kind === 'movie') {
            $user    = $count(db_fetch_all('SELECT scores FROM ratings WHERE user_id = ? AND scores IS NOT NULL', [$userId]));
            $content = $count(db_fetch_all("SELECT scores FROM ratings WHERE movie_id = ? AND user_id <> 'IA-ORACLE-001' AND scores IS NOT NULL", [$contentId]));
        } else {
            $user    = $count(db_fetch_all('SELECT scores FROM series_ratings WHERE user_id = ? AND scores IS NOT NULL', [$userId]));
            $content = $count(db_fetch_all("SELECT scores FROM series_ratings WHERE series_id = ? AND user_id <> 'IA-ORACLE-001' AND scores IS NOT NULL", [$contentId]));
        }
        $filled = array_keys(array_filter($existingScores, fn($v) => $v !== null && $v !== ''));
        return rating_pick_axis($user, $content, $filled, $contentId);
    } catch (Throwable $e) {
        error_log('rating_axis_for : ' . $e->getMessage());
        return null;   // jamais bloquant pour la notation
    }
}
