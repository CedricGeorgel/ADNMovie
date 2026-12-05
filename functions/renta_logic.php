<?php
/**
 * RENTA_LOGIC.PHP
 * Valeur des séries dans la rentabilité des abonnements (« Ce mois-ci » et historique sur 12 mois).
 *
 * Une série se compte à l'épisode, au prix moyen d'un épisode acheté à l'unité en VOD :
 *   - épisode noté            → 1 épisode
 *   - saison notée directement → tous ses épisodes
 *   - série notée sans saison ni épisode ce mois-là → une saison
 * Plafond : au plus une saison par série et par mois. Noter une série entière, c'est souvent rattraper
 * un visionnage ancien, et sans plafond une seule note ferait passer un abonnement « rentable » pour longtemps.
 *
 * Quand un épisode est noté, la ligne de sa saison est recalculée (rated_at = maintenant) : une saison
 * qui a des épisodes notés n'est donc jamais comptée comme « saison notée directement ».
 */

require_once __DIR__ . '/core_db.php';

const RENTA_EPISODE_PRICE   = 1.99; // prix moyen d'un épisode acheté à l'unité (boutiques VOD : 1,99 – 2,99 €)
const RENTA_SEASON_DEFAULT  = 10;   // nombre d'épisodes supposé quand la taille de la saison est inconnue

/**
 * Épisodes comptés par mois et par série pour un membre, depuis $since (YYYY-MM-DD).
 *
 * @return array<string, array<int, int>> [ 'YYYY-MM' => [ series_id (local) => épisodes ] ]
 */
function renta_series_episodes_by_month(string $userId, string $since): array {
    // Taille connue des saisons (toutes lignes confondues, l'Oracle compris)
    $seasonSize = [];
    foreach (db_fetch_all(
        'SELECT sr.series_id, sr.season_number, MAX(sr.total_episodes) AS n
         FROM season_ratings sr
         WHERE sr.total_episodes > 0
           AND sr.series_id IN (
               SELECT series_id FROM season_ratings  WHERE user_id = ? AND rated_at >= ?
               UNION SELECT series_id FROM episode_ratings WHERE user_id = ? AND rated_at >= ?
               UNION SELECT series_id FROM series_ratings  WHERE user_id = ? AND rated_at >= ?)
         GROUP BY sr.series_id, sr.season_number',
        [$userId, $since, $userId, $since, $userId, $since]
    ) as $r) {
        $seasonSize[(int)$r['series_id']][(int)$r['season_number']] = (int)$r['n'];
    }
    $sizeOf = function (int $seriesId, ?int $season) use ($seasonSize): int {
        $sizes = $seasonSize[$seriesId] ?? [];
        if ($season !== null && isset($sizes[$season])) return $sizes[$season];
        return $sizes ? (int)round(array_sum($sizes) / count($sizes)) : RENTA_SEASON_DEFAULT;
    };

    $episodes = []; // [mois][série] => épisodes
    $cap      = []; // [mois][série] => plafond (taille de la plus grande saison concernée)
    $add = function (string $month, int $seriesId, int $count, int $size) use (&$episodes, &$cap): void {
        $episodes[$month][$seriesId] = ($episodes[$month][$seriesId] ?? 0) + $count;
        $cap[$month][$seriesId]      = max($cap[$month][$seriesId] ?? 0, $size);
    };

    // Saisons qui ont des épisodes notés : elles se comptent épisode par épisode
    $byEpisodes = [];
    foreach (db_fetch_all(
        'SELECT DISTINCT series_id, season_number FROM episode_ratings WHERE user_id = ?', [$userId]
    ) as $r) {
        $byEpisodes[(int)$r['series_id'] . ':' . (int)$r['season_number']] = true;
    }

    // 1. Épisodes notés
    foreach (db_fetch_all(
        "SELECT series_id, season_number, DATE_FORMAT(rated_at, '%Y-%m') AS m, COUNT(*) AS n
         FROM episode_ratings WHERE user_id = ? AND rated_at >= ?
         GROUP BY series_id, season_number, m",
        [$userId, $since]
    ) as $r) {
        $sid = (int)$r['series_id'];
        $add($r['m'], $sid, (int)$r['n'], $sizeOf($sid, (int)$r['season_number']));
    }

    // 2. Saisons notées directement (y compris par « noter la série entière »)
    foreach (db_fetch_all(
        "SELECT series_id, season_number, DATE_FORMAT(rated_at, '%Y-%m') AS m
         FROM season_ratings WHERE user_id = ? AND rated_at >= ?",
        [$userId, $since]
    ) as $r) {
        $sid = (int)$r['series_id'];
        $sn  = (int)$r['season_number'];
        if (isset($byEpisodes[$sid . ':' . $sn])) continue;
        $size = $sizeOf($sid, $sn);
        $add($r['m'], $sid, $size, $size);
    }

    // 3. Série notée sans saison ni épisode ce mois-là → une saison
    foreach (db_fetch_all(
        "SELECT series_id, DATE_FORMAT(rated_at, '%Y-%m') AS m
         FROM series_ratings WHERE user_id = ? AND rated_at >= ?",
        [$userId, $since]
    ) as $r) {
        $sid = (int)$r['series_id'];
        if (isset($episodes[$r['m']][$sid])) continue;
        $size = $sizeOf($sid, null);
        $add($r['m'], $sid, $size, $size);
    }

    // Plafond : au plus une saison par série et par mois
    foreach ($episodes as $month => $bySeries) {
        foreach ($bySeries as $sid => $n) {
            $episodes[$month][$sid] = min($n, $cap[$month][$sid]);
        }
    }
    return $episodes;
}

/**
 * Plateformes (flatrate) de chaque série, par identifiant local.
 *
 * @param int[] $seriesIds
 * @return array<int, int[]> [ series_id => [ provider_id, … ] ]
 */
function renta_series_providers(array $seriesIds): array {
    $seriesIds = array_values(array_unique(array_map('intval', $seriesIds)));
    if (!$seriesIds) return [];
    $in  = implode(',', array_fill(0, count($seriesIds), '?'));
    $out = [];
    foreach (db_fetch_all("SELECT id, providers_data FROM series WHERE id IN ({$in}) AND providers_data IS NOT NULL", $seriesIds) as $s) {
        $data = json_decode($s['providers_data'], true) ?: [];
        $out[(int)$s['id']] = array_map('intval', array_column($data['flatrate'] ?? [], 'provider_id'));
    }
    return $out;
}
