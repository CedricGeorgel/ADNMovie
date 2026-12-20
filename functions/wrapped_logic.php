<?php
/**
 * FUNCTIONS/WRAPPED_LOGIC.PHP
 * « Ton année ciné » (Wrapped) : bilan annuel d'un membre, affiché par wrapped.php en format story.
 *
 * Ouvert du 20 décembre au 31 janvier (bilan de l'année qui se termine), toute l'année pour les admins.
 * Les formules reprennent celles du site :
 *   - goût par critère : moyenne films + séries pondérée par le nombre de notes (badge_dna_traits) ;
 *   - archétype : badge DNA_<CRITÈRE>_<POS|NEG> du trait le plus marqué, phrase de la carte de partage ;
 *   - mutation : distance entre la photo mensuelle la plus ancienne de l'année et l'ADN films actuel
 *     (get_dna_mutation_rate) ;
 *   - jumeau : résonance génomique (cosinus des ADN films, comme adn.php) avec chacun de ses Liens.
 * Le niveau et les points restent cachés : rien ici ne les montre.
 */
require_once __DIR__ . '/core_db.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/criteria.php';
require_once __DIR__ . '/badges.php';

const WRAPPED_OPEN_DAY  = 20;   // ouverture le 20 décembre
const WRAPPED_MIN_NOTES = 5;    // notes dans l'année (films + séries) pour avoir un bilan
const WRAPPED_GEM_MIN   = 7;    // pépite : note de goût minimale
const WRAPPED_GEM_MAX_RATERS = 10;
const WRAPPED_CRITERIA  = ['complexite', 'previsibilite', 'intensite', 'malaise', 'stylisation', 'dynamique', 'depaysement', 'coherence'];

/** Année dont le bilan est ouvert à cette date, ou null hors période. */
function wrapped_open_year(?DateTimeImmutable $now = null): ?int {
    $now = $now ?? new DateTimeImmutable('now');
    $m = (int)$now->format('n');
    $d = (int)$now->format('j');
    if ($m === 12 && $d >= WRAPPED_OPEN_DAY) return (int)$now->format('Y');
    if ($m === 1) return (int)$now->format('Y') - 1;
    return null;
}

/** Année affichée : celle de la période ouverte ; hors période, l'année en cours pour un admin (aperçu), sinon null. */
function wrapped_year_for(bool $isAdmin): ?int {
    $y = wrapped_open_year();
    if ($y !== null) return $y;
    return $isAdmin ? (int)date('Y') : null;
}

/** Nombre de notes (films + séries) du membre pendant l'année. */
function wrapped_note_count(string $userId, int $year): int {
    [$from, $to] = wrapped_bounds($year);
    $row = db_fetch_one(
        'SELECT (SELECT COUNT(*) FROM ratings WHERE user_id = ? AND rated_at BETWEEN ? AND ?)
              + (SELECT COUNT(*) FROM series_ratings WHERE user_id = ? AND rated_at BETWEEN ? AND ?) AS n',
        [$userId, $from, $to, $userId, $from, $to]
    );
    return (int)($row['n'] ?? 0);
}

function wrapped_bounds(int $year): array {
    return ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"];
}

/** Résonance génomique (0-100) entre deux ADN, formule de adn.php. Null si l'un est vide. */
function wrapped_resonance(array $a, array $b): ?float {
    $dot = $na = $nb = 0.0;
    foreach (WRAPPED_CRITERIA as $c) {
        $x = (float)($a[$c] ?? 0); $y = (float)($b[$c] ?? 0);
        $dot += $x * $y; $na += $x * $x; $nb += $y * $y;
    }
    if ($na <= 0 || $nb <= 0) return null;
    return round(($dot / (sqrt($na) * sqrt($nb)) + 1) / 2 * 100, 1);
}

/** ADN films d'un membre : critère => score (−10..+10). */
function wrapped_film_dna(string $userId): array {
    $rows = db_fetch_all('SELECT criterio, avg_score FROM user_dna WHERE user_id = ? AND avg_score IS NOT NULL', [$userId]);
    return array_map('floatval', array_column($rows, 'avg_score', 'criterio'));
}

/**
 * Toutes les données du bilan. $public : vue d'un visiteur (le jumeau, qui nommerait un autre membre, est retiré).
 * Les écrans sans données sont absents (clé à null).
 */
function wrapped_data(string $userId, int $year, bool $public = false): array {
    [$from, $to] = wrapped_bounds($year);
    $names = criteria_field('name');

    // ── Notes de l'année ──────────────────────────────────────────────────────
    $films = db_fetch_all(
        'SELECT r.movie_id AS id, r.like_score, r.scores, r.rated_at, m.title, m.poster, m.year
         FROM ratings r JOIN movies m ON m.tmdb_id = r.movie_id
         WHERE r.user_id = ? AND r.rated_at BETWEEN ? AND ?',
        [$userId, $from, $to]
    );
    $series = db_fetch_all(
        'SELECT s.id, r.like_score, r.scores, r.rated_at, s.title, s.poster, s.year, s.tmdb_id
         FROM series_ratings r JOIN series s ON s.id = r.series_id
         WHERE r.user_id = ? AND r.rated_at BETWEEN ? AND ?',
        [$userId, $from, $to]
    );

    $months = array_fill(0, 12, 0);
    $criteriaCount = 0;
    foreach ([$films, $series] as $list) {
        foreach ($list as $r) {
            $months[(int)date('n', strtotime($r['rated_at'])) - 1]++;
            $sc = json_decode((string)$r['scores'], true);
            if (is_array($sc)) $criteriaCount += count(array_filter($sc, fn($v) => $v !== null && $v !== ''));
        }
    }
    $topMonth = array_search(max($months), $months, true);

    // ── Goût par critère (films + séries pondérés) et archétype ──────────────
    $sum = $cnt = [];
    foreach (['user_dna', 'user_series_dna'] as $table) {
        foreach (db_fetch_all("SELECT criterio, avg_score, vote_count FROM {$table} WHERE user_id = ?", [$userId]) as $row) {
            $n = (int)$row['vote_count'];
            if ($n <= 0) continue;
            $sum[$row['criterio']] = ($sum[$row['criterio']] ?? 0) + (float)$row['avg_score'] * $n;
            $cnt[$row['criterio']] = ($cnt[$row['criterio']] ?? 0) + $n;
        }
    }
    $taste = [];
    foreach (WRAPPED_CRITERIA as $c) if (!empty($cnt[$c])) $taste[$c] = $sum[$c] / $cnt[$c];
    uasort($taste, fn($a, $b) => abs($b) <=> abs($a));

    $archetype = null;
    if ($taste) {
        $dom = array_key_first($taste);
        $pos = $taste[$dom] >= 0;
        $lib = get_badge_library();
        $badge = $lib['DNA_' . strtoupper($dom) . '_' . ($pos ? 'POS' : 'NEG')] ?? null;
        $archetype = [
            'name'   => $badge['label'] ?? $names[$dom],
            'color'  => $badge['color'] ?? '#A7C7E7',
            'phrase' => wrapped_trait_phrase($dom, $pos),
            'traits' => array_map(
                fn($c) => ['name' => $names[$c], 'value' => round($taste[$c], 1)],
                array_slice(array_keys($taste), 0, 3)
            ),
        ];
    }

    // ── Mutation : photo la plus ancienne de l'année → ADN films actuel ───────
    $now = wrapped_film_dna($userId);
    $mutation = null;
    if ($now) {
        $snap = db_fetch_one(
            "SELECT MIN(period_key) AS k FROM user_dna_history
             WHERE user_id = ? AND snapshot_type = 'monthly' AND period_key LIKE ? AND avg_score IS NOT NULL",
            [$userId, $year . '-%']
        );
        $fromKey = $snap['k'] ?? null;
        $start = [];
        if ($fromKey) {
            $rows = db_fetch_all(
                "SELECT criterio, avg_score FROM user_dna_history
                 WHERE user_id = ? AND snapshot_type = 'monthly' AND period_key = ? AND avg_score IS NOT NULL",
                [$userId, $fromKey]
            );
            $start = array_map('floatval', array_column($rows, 'avg_score', 'criterio'));
        }
        $fromVals = $toVals = [];
        $sumSq = 0.0; $moved = null; $movedBy = 0.0;
        foreach (WRAPPED_CRITERIA as $c) {
            $a = $start[$c] ?? 0.0; $b = $now[$c] ?? 0.0;
            $fromVals[] = round($a, 2); $toVals[] = round($b, 2);
            $sumSq += ($b - $a) ** 2;
            if (abs($b - $a) > $movedBy) { $movedBy = abs($b - $a); $moved = $c; }
        }
        $mutation = [
            'born'       => !$start,                                   // aucune photo cette année : l'ADN est né cette année
            'from_month' => $fromKey ? (int)substr($fromKey, 5, 2) : 1,
            'pct'        => $start ? (int)round(min(100, sqrt($sumSq) / sqrt(8 * 400) * 100)) : null,
            'from'       => $fromVals,
            'to'         => $toVals,
            'moved'      => ($start && $moved && $movedBy >= 0.5)
                ? ['name' => $names[$moved], 'from' => round($start[$moved] ?? 0, 1), 'to' => round($now[$moved] ?? 0, 1)]
                : null,
        ];
    }

    // ── Coup de cœur, déception, pépite ──────────────────────────────────────
    $all = [];
    foreach ($films as $f)  if ($f['like_score'] !== null) $all[] = wrapped_item($f, 'film');
    foreach ($series as $s) if ($s['like_score'] !== null) $all[] = wrapped_item($s, 'serie');
    usort($all, fn($a, $b) => [$b['like'], $b['rated_at']] <=> [$a['like'], $a['rated_at']]);
    $loved = ($all && $all[0]['like'] > 0) ? $all[0] : null;
    $last  = $all ? $all[count($all) - 1] : null;
    $hated = ($last && $last['like'] < 0 && $last !== $loved) ? $last : null;

    $gem = null;
    $gemIds = array_values(array_filter(array_map(
        fn($f) => ((int)$f['like_score'] >= WRAPPED_GEM_MIN && (!$loved || $loved['kind'] !== 'film' || (int)$f['id'] !== $loved['id'])) ? (int)$f['id'] : null,
        $films
    )));
    if ($gemIds) {
        $in = implode(',', array_fill(0, count($gemIds), '?'));
        $raters = array_column(db_fetch_all(
            "SELECT movie_id, COUNT(DISTINCT user_id) AS n FROM ratings WHERE movie_id IN ($in) GROUP BY movie_id", $gemIds
        ), 'n', 'movie_id');
        $best = null;
        foreach ($films as $f) {
            if (!in_array((int)$f['id'], $gemIds, true)) continue;
            $n = (int)($raters[$f['id']] ?? 1);
            if ($n > WRAPPED_GEM_MAX_RATERS) continue;
            if ($best === null || [$n, -$f['like_score']] < [$best['raters'], -$best['like']]) {
                $best = wrapped_item($f, 'film') + ['raters' => $n];
            }
        }
        $gem = $best;
    }

    // ── Jumeau ADN parmi les Liens (pas en vue publique) ─────────────────────
    $twin = null;
    if (!$public && $now) {
        foreach (get_friends_for_wrapped($userId) as $fr) {
            $pct = wrapped_resonance($now, wrapped_film_dna($fr['id']));
            if ($pct !== null && ($twin === null || $pct > $twin['pct'])) {
                $twin = ['id' => $fr['id'], 'name' => $fr['username'], 'avatar' => $fr['avatar'], 'pct' => $pct];
            }
        }
        if ($twin) $twin['common'] = wrapped_common_trait($now, wrapped_film_dna($twin['id']));
    }

    // ── Badges de l'année ────────────────────────────────────────────────────
    $lib = get_badge_library();
    $badges = [];
    foreach (db_fetch_all(
        'SELECT badge_id FROM user_badges WHERE user_id = ? AND earned_at BETWEEN ? AND ? ORDER BY earned_at ASC',
        [$userId, $from, $to]
    ) as $b) {
        if (isset($lib[$b['badge_id']])) $badges[] = ['name' => $lib[$b['badge_id']]['label'], 'color' => $lib[$b['badge_id']]['color']];
    }

    return [
        'year'       => $year,
        'films'      => count($films),
        'series'     => count($series),
        'criteria'   => $criteriaCount,
        'months'     => $months,
        'top_month'  => max($months) > 0 ? $topMonth + 1 : null,
        'archetype'  => $archetype,
        'mutation'   => $mutation,
        'loved'      => $loved,
        'hated'      => $hated,
        'gem'        => $gem,
        'twin'       => $twin,
        'has_links'  => $public ? null : (bool)db_fetch_one("SELECT 1 FROM friendships WHERE (requester_id = ? OR addressee_id = ?) AND status = 'accepted' LIMIT 1", [$userId, $userId]),
        'badges'     => $badges,
        'radar'      => $now ? array_map(fn($c) => round($now[$c] ?? 0, 2), WRAPPED_CRITERIA) : null,
    ];
}

function wrapped_item(array $r, string $kind): array {
    return [
        'id'       => (int)$r['id'],
        'kind'     => $kind,
        'title'    => (string)$r['title'],
        'poster'   => (string)($r['poster'] ?? ''),
        'year'     => $r['year'] ? (int)$r['year'] : null,
        'like'     => (int)$r['like_score'],
        'rated_at' => (string)$r['rated_at'],
        'url'      => $kind === 'film' ? 'fiche.php?id=' . (int)$r['id'] : 'fiche.php?type=tv&id=' . (int)($r['tmdb_id'] ?? 0),
    ];
}

/** Liens acceptés (même requête que get_friends, sans dépendre de friends_logic.php). */
function get_friends_for_wrapped(string $userId): array {
    return db_fetch_all(
        "SELECT u.id, u.username, u.avatar
         FROM friendships f
         JOIN users u ON ((f.requester_id = ? AND u.id = f.addressee_id) OR (f.addressee_id = ? AND u.id = f.requester_id))
         WHERE f.status = 'accepted' AND u.is_anonymized = 0",
        [$userId, $userId]
    );
}

/** Le trait le plus marqué que deux ADN partagent (même signe), pour la phrase du jumeau. */
function wrapped_common_trait(array $a, array $b): ?string {
    $best = null; $bestV = 0.0;
    foreach (WRAPPED_CRITERIA as $c) {
        $x = (float)($a[$c] ?? 0); $y = (float)($b[$c] ?? 0);
        if ($x * $y <= 0) continue;
        $v = min(abs($x), abs($y));
        if ($v > $bestV) { $bestV = $v; $best = $c; }
    }
    if ($best === null || $bestV < 1) return null;
    $d = criteria_defs()[$best];
    return __('wrapped.jumeau_commun', ['pole' => mb_strtolower(($a[$best] ?? 0) >= 0 ? $d['pos'] : $d['neg'])]);
}

/** Phrase de profil du trait dominant (textes de la carte de partage). */
function wrapped_trait_phrase(string $c, bool $pos): string {
    $k = [
        'complexite'    => ['esprit_cherche_sens_autres_voient', 'clarte_narrative_comme_condition'],
        'previsibilite' => ['cinema_comme_rituel_rassurant', 'cinema_comme_experience_emotionnelle'],
        'intensite'     => ['spectateur_veut_etre_traverse', 'cinema_comme_espace_contemplation'],
        'malaise'       => ['attire_zones_inconfort_seul_ecran', 'cinema_comme_refuge_jamais_comme'],
        'stylisation'   => ['forme_comme_langage_image_comme', 'reel_brut_filtre_ni_artifice'],
        'dynamique'     => ['adrenaline_narrative_comme_seul', 'temps_suspendu_lenteur_comme'],
        'depaysement'   => ['voyageur_mondes_seul_ecran_peut', 'familier_comme_terrain_exploration'],
        'coherence'     => ['logique_interne_recit_comme', 'irreel_assume_coherence_convention'],
    ][$c] ?? null;
    return $k ? __('carte_partage.' . $k[$pos ? 0 : 1]) : '';
}
