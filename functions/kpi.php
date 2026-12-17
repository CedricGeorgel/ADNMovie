<?php
/**
 * FUNCTIONS/KPI.PHP
 * Indicateurs de l'onglet « Indicateurs » de l'admin (admin_kpi.php). Tout vient de la base, sans traceur :
 * un membre « actif » est un membre qui a noté (film ou série) dans la période.
 *
 * Membres : comptes non anonymisés, hors Oracle. Les notes d'un compte anonymisé ne comptent plus.
 * Fenêtres glissantes (7 jours, 30 jours…) comparées à la fenêtre d'avant de même durée. Les cohortes ne sont
 * mesurées qu'une fois leur fenêtre finie (activation : 7 jours après l'inscription, rétention S4 : 35 jours).
 *
 * Chaque bloc est calculé à part : une table absente ou une requête en échec laisse ce bloc à null
 * (« indisponible » à l'écran) sans casser les autres.
 */

require_once __DIR__ . '/core_db.php';

const KPI_DAY          = 86400;
const KPI_ACTIVATION_N = 10;   // notes (avec appréciation) pour débloquer le Séquenceur
const KPI_ORACLE       = 'IA-ORACLE-001';

/** Tous les indicateurs de la page, bloc par bloc. */
function kpi_all(): array {
    $now  = time();
    $data = kpi_load();
    $out  = ['now' => $now, 'loaded' => $data !== null];
    if ($data === null) return $out;
    foreach (['headline', 'weekly', 'funnel', 'cohorts', 'sources', 'sponsors', 'engagement', 'recos', 'support'] as $block) {
        try {
            $out[$block] = ('kpi_' . $block)($data, $now);
        } catch (Throwable $e) {
            error_log("kpi [{$block}] : " . $e->getMessage());
            $out[$block] = null;
        }
    }
    return $out;
}

/**
 * Membres et notes, une fois.
 * users[id] = [name, created, src, sponsor] ; notes[id] = timestamps triés ; tenth[id] = date de la 10e note.
 */
function kpi_load(): ?array {
    try {
        try {
            $rows = db_fetch_all('SELECT id, username, created_at, signup_src, referred_by FROM users WHERE is_anonymized = 0 AND id <> ?', [KPI_ORACLE]);
        } catch (Throwable $e) {   // avant le bootstrap v12 (ou v10) : sans source ni parrain
            $rows = db_fetch_all('SELECT id, username, created_at FROM users WHERE is_anonymized = 0 AND id <> ?', [KPI_ORACLE]);
        }
        $users = [];
        foreach ($rows as $r) {
            $users[$r['id']] = ['name' => (string)$r['username'], 'created' => strtotime((string)$r['created_at']) ?: 0,
                                'src' => $r['signup_src'] ?? null, 'sponsor' => $r['referred_by'] ?? null];
        }
        $notes = []; $liked = []; $films = 0; $series = 0; $seriesWeek = [];
        $ratingRows = [
            ['film', db_fetch_all('SELECT user_id, rated_at, like_score FROM ratings WHERE rated_at IS NOT NULL')],
            ['serie', db_fetch_all('SELECT user_id, rated_at, like_score FROM series_ratings WHERE rated_at IS NOT NULL')],
        ];
        $byType = ['film' => [], 'serie' => []];
        foreach ($ratingRows as [$type, $list]) {
            foreach ($list as $r) {
                $u = $r['user_id'];
                if (!isset($users[$u])) continue;
                $t = strtotime((string)$r['rated_at']);
                if (!$t) continue;
                $notes[$u][] = $t;
                $byType[$type][] = $t;
                if ($r['like_score'] !== null) $liked[$u][] = $t;
            }
        }
        $tenth = [];
        foreach ($notes as $u => &$list) sort($list);
        unset($list);
        foreach ($liked as $u => $list) {
            sort($list);
            if (count($list) >= KPI_ACTIVATION_N) $tenth[$u] = $list[KPI_ACTIVATION_N - 1];
        }
        return ['users' => $users, 'notes' => $notes, 'tenth' => $tenth, 'byType' => $byType];
    } catch (Throwable $e) {
        error_log('kpi_load : ' . $e->getMessage());
        return null;
    }
}

/* ── Outils ─────────────────────────────────────────────────────────────── */

/** Le membre a-t-il noté dans [from, to) ? */
function kpi_noted(array $d, string $u, int $from, int $to): bool {
    foreach ($d['notes'][$u] ?? [] as $t) {
        if ($t >= $to) return false;
        if ($t >= $from) return true;
    }
    return false;
}

/** Membres ayant noté dans [from, to). */
function kpi_active(array $d, int $from, int $to): array {
    $out = [];
    foreach ($d['notes'] as $u => $list) if (kpi_noted($d, $u, $from, $to)) $out[$u] = true;
    return $out;
}

/** Notes dans [from, to). */
function kpi_count_notes(array $d, int $from, int $to): int {
    $n = 0;
    foreach ($d['byType'] as $list) foreach ($list as $t) if ($t >= $from && $t < $to) $n++;
    return $n;
}

/** Membres inscrits dans [from, to). */
function kpi_signups(array $d, int $from, int $to): array {
    return array_filter($d['users'], fn($m) => $m['created'] >= $from && $m['created'] < $to);
}

/** Part (0..1) d'une cohorte qui remplit une condition, avec sa taille. */
function kpi_share(array $cohort, callable $test): array {
    $n = count($cohort);
    if ($n === 0) return ['value' => null, 'n' => 0];
    $ok = 0;
    foreach ($cohort as $u => $m) if ($test($u, $m)) $ok++;
    return ['value' => $ok / $n, 'n' => $n, 'ok' => $ok];
}

/** Lundi 00:00 de la semaine du timestamp. */
function kpi_monday(int $t): int {
    return strtotime('monday this week', strtotime(date('Y-m-d', $t)));
}

/* ── Blocs ──────────────────────────────────────────────────────────────── */

/** Les chiffres clés, chacun comparé à la période d'avant. */
function kpi_headline(array $d, int $now): array {
    $D = KPI_DAY;
    $activated = fn($u, $m) => isset($d['tenth'][$u]) && $d['tenth'][$u] < $m['created'] + 7 * $D;
    $back = fn(int $k) => fn($u, $m) => kpi_noted($d, $u, $m['created'] + 7 * $k * $D, $m['created'] + 7 * ($k + 1) * $D);
    $sponsored = function (int $from, int $to) use ($d) {
        $c = kpi_signups($d, $from, $to);
        return kpi_share($c, fn($u, $m) => !empty($m['sponsor']));
    };
    return [
        'active'  => ['value' => count(kpi_active($d, $now - 7 * $D, $now)), 'prev' => count(kpi_active($d, $now - 14 * $D, $now - 7 * $D))],
        'signups' => ['value' => count(kpi_signups($d, $now - 7 * $D, $now)), 'prev' => count(kpi_signups($d, $now - 14 * $D, $now - 7 * $D))],
        'notes'   => ['value' => kpi_count_notes($d, $now - 7 * $D, $now), 'prev' => kpi_count_notes($d, $now - 14 * $D, $now - 7 * $D)],
        // inscrits depuis au moins 7 jours, sur 30 jours
        'activation' => ['cur' => kpi_share(kpi_signups($d, $now - 37 * $D, $now - 7 * $D), $activated),
                         'old' => kpi_share(kpi_signups($d, $now - 67 * $D, $now - 37 * $D), $activated)],
        'ret1' => ['cur' => kpi_share(kpi_signups($d, $now - 44 * $D, $now - 14 * $D), $back(1)),
                   'old' => kpi_share(kpi_signups($d, $now - 74 * $D, $now - 44 * $D), $back(1))],
        'ret4' => ['cur' => kpi_share(kpi_signups($d, $now - 65 * $D, $now - 35 * $D), $back(4)),
                   'old' => kpi_share(kpi_signups($d, $now - 95 * $D, $now - 65 * $D), $back(4))],
        'sponsored' => ['cur' => $sponsored($now - 30 * $D, $now), 'old' => $sponsored($now - 60 * $D, $now - 30 * $D)],
    ];
}

/** 12 dernières semaines (lundi à dimanche) : inscriptions, membres actifs, notes. La dernière est en cours. */
function kpi_weekly(array $d, int $now): array {
    $weeks = [];
    $start = kpi_monday($now) - 11 * 7 * KPI_DAY;
    for ($i = 0; $i < 12; $i++) {
        $from = $start + $i * 7 * KPI_DAY;
        $to   = $from + 7 * KPI_DAY;
        $weeks[] = ['from' => $from, 'current' => $i === 11,
                    'signups' => count(kpi_signups($d, $from, $to)),
                    'active'  => count(kpi_active($d, $from, $to)),
                    'notes'   => kpi_count_notes($d, $from, $to)];
    }
    return $weeks;
}

/** Parcours des inscrits des 90 derniers jours. */
function kpi_funnel(array $d, int $now): array {
    $D = KPI_DAY;
    $c = kpi_signups($d, $now - 90 * $D, $now);
    $count = fn(callable $test) => count(array_filter(array_keys($c), fn($u) => $test($u, $c[$u])));
    return [
        'n' => count($c),
        'steps' => [
            ['label' => 'Inscrits', 'value' => count($c)],
            ['label' => 'Première note', 'value' => $count(fn($u) => !empty($d['notes'][$u]))],
            ['label' => '10 notes (Séquenceur)', 'value' => $count(fn($u) => isset($d['tenth'][$u]))],
            ['label' => 'Revenu après sa 1re semaine', 'value' => $count(fn($u, $m) => kpi_noted($d, $u, $m['created'] + 7 * $D, PHP_INT_MAX))],
            ['label' => 'Actif ces 7 jours', 'value' => $count(fn($u) => kpi_noted($d, $u, $now - 7 * $D, PHP_INT_MAX))],
        ],
    ];
}

/** Cohortes par semaine d'inscription (10 dernières) : part qui note dans chacune des 4 semaines suivantes. */
function kpi_cohorts(array $d, int $now): array {
    $D = KPI_DAY;
    $rows = [];
    $start = kpi_monday($now) - 9 * 7 * $D;
    for ($i = 0; $i < 10; $i++) {
        $from = $start + $i * 7 * $D;
        $c = kpi_signups($d, $from, $from + 7 * $D);
        $row = ['from' => $from, 'n' => count($c),
                'first' => kpi_share($c, fn($u) => !empty($d['notes'][$u]))['value'],
                'tenth' => kpi_share($c, fn($u) => isset($d['tenth'][$u]))['value'], 'weeks' => []];
        for ($k = 1; $k <= 4; $k++) {
            // mesurable quand la semaine k est finie pour toute la cohorte (inscrits jusqu'au dimanche)
            $row['weeks'][$k] = $from + 7 * $D + 7 * ($k + 1) * $D <= $now
                ? kpi_share($c, fn($u, $m) => kpi_noted($d, $u, $m['created'] + 7 * $k * $D, $m['created'] + 7 * ($k + 1) * $D))['value']
                : false;
        }
        $rows[] = $row;
    }
    return array_reverse($rows);   // la plus récente en haut
}

/** Sources des inscrits des 90 derniers jours. */
function kpi_sources(array $d, int $now): array {
    $D = KPI_DAY;
    $c = kpi_signups($d, $now - 90 * $D, $now);
    $out = [];
    foreach ($c as $u => $m) {
        $src = $m['src'] ?? '';
        $key = $src === '' || $src === null ? 'avant le suivi' : $src;
        $out[$key] ??= ['label' => $key, 'n' => 0, 'sponsored' => 0, 'tenth' => 0, 'active' => 0];
        $out[$key]['n']++;
        if (!empty($m['sponsor'])) $out[$key]['sponsored']++;
        if (isset($d['tenth'][$u])) $out[$key]['tenth']++;
        if (kpi_noted($d, $u, $now - 7 * $D, PHP_INT_MAX)) $out[$key]['active']++;
    }
    usort($out, fn($a, $b) => $b['n'] <=> $a['n'] ?: strcmp($a['label'], $b['label']));
    return $out;
}

/** Parrains : filleuls, filleuls arrivés au Séquenceur, filleuls actifs (7 jours). Les 10 premiers. */
function kpi_sponsors(array $d, int $now): array {
    $out = [];
    foreach ($d['users'] as $u => $m) {
        $s = $m['sponsor'] ?? null;
        if (!$s || !isset($d['users'][$s])) continue;
        $out[$s] ??= ['name' => $d['users'][$s]['name'], 'id' => $s, 'n' => 0, 'tenth' => 0, 'active' => 0];
        $out[$s]['n']++;
        if (isset($d['tenth'][$u])) $out[$s]['tenth']++;
        if (kpi_noted($d, $u, $now - 7 * KPI_DAY, PHP_INT_MAX)) $out[$s]['active']++;
    }
    usort($out, fn($a, $b) => $b['n'] <=> $a['n'] ?: $b['tenth'] <=> $a['tenth']);
    return array_slice($out, 0, 10);
}

/** Engagement sur 7 jours, comparé aux 7 jours d'avant. */
function kpi_engagement(array $d, int $now): array {
    $D = KPI_DAY;
    $cur = kpi_active($d, $now - 7 * $D, $now);
    $old = kpi_active($d, $now - 14 * $D, $now - 7 * $D);
    $old2 = kpi_active($d, $now - 21 * $D, $now - 14 * $D);
    $count = function (string $sql, int $from, int $to): ?int {
        try { return (int)(db_fetch_one($sql, [date('Y-m-d H:i:s', $from), date('Y-m-d H:i:s', $to)])['n'] ?? 0); }
        catch (Throwable $e) { return null; }
    };
    $pair = fn(string $sql) => ['value' => $count($sql, $now - 7 * $D, $now), 'prev' => $count($sql, $now - 14 * $D, $now - 7 * $D)];
    $series = fn(int $from, int $to) => count(array_filter($d['byType']['serie'], fn($t) => $t >= $from && $t < $to));
    $notesCur = kpi_count_notes($d, $now - 7 * $D, $now);
    $notesOld = kpi_count_notes($d, $now - 14 * $D, $now - 7 * $D);
    $kept = fn(array $a, array $b) => $b ? count(array_intersect_key($a, $b)) / count($b) : null;
    // commentaires des fiches (movie_comments) et des listes (content_comments)
    $mc = $pair('SELECT COUNT(*) AS n FROM movie_comments WHERE created_at >= ? AND created_at < ?');
    $cc = $pair('SELECT COUNT(*) AS n FROM content_comments WHERE created_at >= ? AND created_at < ?');
    $add = fn(?int $a, ?int $b) => $a === null && $b === null ? null : (int)$a + (int)$b;
    return [
        'per_active' => ['value' => $cur ? $notesCur / count($cur) : null, 'prev' => $old ? $notesOld / count($old) : null],
        'series_share' => ['value' => $notesCur ? $series($now - 7 * $D, $now) / $notesCur : null,
                           'prev' => $notesOld ? $series($now - 14 * $D, $now - 7 * $D) / $notesOld : null],
        // actifs la semaine d'avant qui ont encore noté cette semaine
        'kept' => ['value' => $kept($cur, $old), 'prev' => $kept($old, $old2)],
        'comments'  => ['value' => $add($mc['value'], $cc['value']), 'prev' => $add($mc['prev'], $cc['prev'])],
        'links'     => $pair("SELECT COUNT(*) AS n FROM friendships WHERE status = 'accepted' AND created_at >= ? AND created_at < ?"),
        'wishlist'  => $pair('SELECT COUNT(*) AS n FROM user_wishlist WHERE added_at >= ? AND added_at < ?'),
        'lab' => kpi_lab($now),
    ];
}

/** Laboratoire de mutation : mutations en cours, membres qui l'ont utilisé, purges des 30 derniers jours. */
function kpi_lab(int $now): ?array {
    try {
        return [
            'live'   => (int)db_fetch_one('SELECT COUNT(DISTINCT user_id) AS n FROM user_mutations WHERE applied_at >= ?',
                                          [date('Y-m-d H:i:s', $now - 2 * KPI_DAY)])['n'],
            'users'  => (int)db_fetch_one('SELECT COUNT(DISTINCT user_id) AS n FROM user_mutations
                                           WHERE applied_at IS NOT NULL OR purged_at IS NOT NULL OR cooldown_until IS NOT NULL')['n'],
            'purges' => (int)db_fetch_one('SELECT COUNT(*) AS n FROM user_mutations WHERE purged_at >= ?',
                                          [date('Y-m-d H:i:s', $now - 30 * KPI_DAY)])['n'],
        ];
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Recos proposées il y a 7 à 37 jours (le temps de les voir) : part notées ensuite, part aimées, part écartées ;
 * classiques et exploration à part.
 */
function kpi_recos(array $d, int $now): array {
    $from = date('Y-m-d H:i:s', $now - 37 * KPI_DAY);
    $to   = date('Y-m-d H:i:s', $now - 7 * KPI_DAY);
    $rows = db_fetch_all('SELECT user_id, movie_id, recommended_at, is_exploration, outcome FROM recommendation_feedback
                          WHERE recommended_at >= ? AND recommended_at < ?', [$from, $to]);
    // notes postérieures à la reco : films par tmdb_id, séries par tmdb_id (movie_id négatif côté recos)
    $film = []; $serie = [];
    foreach (db_fetch_all('SELECT user_id, movie_id, rated_at, is_liked FROM ratings WHERE rated_at >= ?', [$from]) as $r) {
        $film[$r['user_id'] . '|' . $r['movie_id']] = [strtotime($r['rated_at']), (int)$r['is_liked']];
    }
    try {
        foreach (db_fetch_all('SELECT sr.user_id, s.tmdb_id, MIN(sr.rated_at) AS rated_at, MAX(sr.is_liked) AS is_liked
                                 FROM series_ratings sr JOIN series s ON s.id = sr.series_id
                                WHERE sr.rated_at >= ? GROUP BY sr.user_id, s.tmdb_id', [$from]) as $r) {
            $serie[$r['user_id'] . '|' . $r['tmdb_id']] = [strtotime($r['rated_at']), (int)$r['is_liked']];
        }
    } catch (Throwable $e) {
        // séries indisponibles : seules les recos de films sont mesurées
    }
    $sum = ['all' => ['n' => 0, 'rated' => 0, 'liked' => 0, 'skipped' => 0],
            'classic' => ['n' => 0, 'rated' => 0, 'liked' => 0, 'skipped' => 0],
            'explore' => ['n' => 0, 'rated' => 0, 'liked' => 0, 'skipped' => 0]];
    foreach ($rows as $r) {
        if (!isset($d['users'][$r['user_id']])) continue;
        $id   = (int)$r['movie_id'];
        $hit  = $id > 0 ? ($film[$r['user_id'] . '|' . $id] ?? null) : ($serie[$r['user_id'] . '|' . (-$id)] ?? null);
        $rated = $hit && $hit[0] >= strtotime($r['recommended_at']);
        foreach (['all', $r['is_exploration'] ? 'explore' : 'classic'] as $k) {
            $sum[$k]['n']++;
            if ($rated) { $sum[$k]['rated']++; if ($hit[1]) $sum[$k]['liked']++; }
            if ($r['outcome'] === 'skipped') $sum[$k]['skipped']++;
        }
    }
    return $sum;
}

/** Soutien : Symbiotes et dons Ko-fi (ce mois, le mois dernier, au total), par devise. */
function kpi_support(array $d, int $now): array {
    $out = ['symbiotes' => null, 'month' => [], 'last' => [], 'total' => [], 'count' => 0];
    try { $out['symbiotes'] = (int)db_fetch_one('SELECT COUNT(*) AS n FROM users WHERE is_symbiote = 1 AND is_anonymized = 0')['n']; }
    catch (Throwable $e) {}
    try {
        $month = strtotime(date('Y-m-01', $now));
        $last  = strtotime(date('Y-m-01', $month - KPI_DAY));
        foreach (db_fetch_all("SELECT amount, currency, created_at FROM kofi_payments WHERE matched_by <> 'ecarte'") as $p) {
            $cur = strtoupper($p['currency'] ?: 'EUR');
            $amt = (float)str_replace(',', '.', (string)$p['amount']);
            $t   = strtotime($p['created_at']);
            $out['total'][$cur] = ($out['total'][$cur] ?? 0) + $amt;
            if ($t >= $month) $out['month'][$cur] = ($out['month'][$cur] ?? 0) + $amt;
            elseif ($t >= $last) $out['last'][$cur] = ($out['last'][$cur] ?? 0) + $amt;
            $out['count']++;
        }
    } catch (Throwable $e) {
        // pas encore de paiement Ko-fi : table absente
    }
    return $out;
}
