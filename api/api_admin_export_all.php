<?php
/**
 * API_ADMIN_EXPORT_ALL.PHP — Exports de TOUS les spécimens (Oracle exclu), pour analyser le Séquenceur.
 * Réservé aux admins / superadmins. Lecture seule. Spécimens identifiés par leur seul identifiant.
 *
 *   ?type=notes       → toutes les notes (films + séries) : critères, plu/déplu, ADN communauté
 *   ?type=resonances  → ce que le Séquenceur recommande à chacun AUJOURD'HUI (10 films, catalogue complet,
 *                       exploration et « série B » comprises et signalées ici seulement), avec l'ADN et l'audience TMDB
 *   ?type=gout        → goût appris de chacun : point neutre, importance et sens de chaque critère
 */
require_once __DIR__ . '/auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../functions/auth_role_helper.php';
require_once __DIR__ . '/../functions/export_logic.php';
require_once __DIR__ . '/../functions/recommendation_logic.php';

require_role('admin');   // admin ET superadmin
@set_time_limit(0);

$type = $_GET['type'] ?? 'notes';
$date = date('Ymd');

if ($type === 'notes') {
    $rows = export_ratings_rows(null);
    $out  = export_csv_start("adnmovie_notes_tous_{$date}.csv");
    export_ratings_write($out, $rows);
    fclose($out);
    exit;
}

// Spécimens avec au moins 5 contenus notés (sous le seuil de déverrouillage RECO_UNLOCK_NOTES : utile pour l'analyse)
$users = array_column(db_fetch_all(
    "SELECT user_id FROM (
         SELECT user_id FROM ratings WHERE like_score IS NOT NULL AND user_id <> ?
         UNION ALL
         SELECT user_id FROM series_ratings WHERE like_score IS NOT NULL AND user_id <> ?
     ) t GROUP BY user_id HAVING COUNT(*) >= 5 ORDER BY user_id",
    [EXPORT_ORACLE_ID, EXPORT_ORACLE_ID]
), 'user_id');

while (ob_get_level() > 0) ob_end_flush();   // les lignes partent au fil du calcul (évite un délai dépassé)

if ($type === 'resonances') {
    $pool = reco_pool_index();
    $out  = export_csv_start("adnmovie_resonances_tous_{$date}.csv");
    $header = ['user_id', 'rang', 'exploration', 'serie_b', 'tmdb_id', 'titre', 'annee', 'genres', 'realisateur', 'match_pct', 'tmdb_note', 'tmdb_votes'];
    foreach (CRITERIA as $c) $header[] = 'adn_' . $c;
    $header[] = 'adn_nb_votes';
    export_put($out, $header);
    foreach ($users as $uid) {
        foreach (_reco_select((string)$uid, 'movie', 10, null, false) as $pos => $r) {   // liste réelle, jamais mutée
            $item = $pool['movie:' . (int)$r['id']] ?? [];
            $line = [$uid, $pos + 1, $r['is_exploration'] ? 1 : 0, !empty($r['is_serie_b']) ? 1 : 0, $r['id'], $r['title'], $r['year'] ?? '',
                     implode(', ', $item['genres'] ?? []), $item['people'] ?? '', reco_match_percent((float)$r['score']),
                     export_num($item['tmdb_avg'] ?? null), $item['tmdb_votes'] ?? ''];
            foreach (CRITERIA as $c) $line[] = export_num($item['dna'][$c] ?? null);
            $line[] = !empty($item['samples']) ? max($item['samples']) : '';
            export_put($out, $line);
        }
        fflush($out); flush();
    }
    fclose($out);
    exit;
}

if ($type === 'gout') {
    $out = export_csv_start("adnmovie_gout_tous_{$date}.csv");
    $header = ['user_id', 'nb_notes', 'mediane', 'point_neutre', 'moins_aimes', 'confiance'];
    $crits = array_merge(CRITERIA, [RECO_FAME_KEY]);   // + critère caché « notoriété »
    foreach ($crits as $c) { $header[] = 'importance_' . $c; $header[] = 'sens_' . $c; }
    export_put($out, $header);
    foreach ($users as $uid) {
        $nb = reco_neighbours((string)$uid);
        if (!$nb) continue;
        $likes = array_column($nb, 'like'); sort($likes);
        $m = count($likes);
        $median = $m % 2 ? $likes[intdiv($m, 2)] : ($likes[$m / 2 - 1] + $likes[$m / 2]) / 2;
        $opt = reco_user_options((string)$uid, $nb);
        $line = [$uid, $m, export_num($median), export_num(min($median, 5.0)),
                 $opt['confidence']['low'] ?? '', export_num($opt['confidence']['alpha'] ?? null)];
        foreach ($crits as $c) {
            $line[] = export_num($opt['weights'][$c] ?? null);
            $line[] = export_num($opt['taste_model'][$c]['r'] ?? null);
        }
        export_put($out, $line);
    }
    fclose($out);
    exit;
}

http_response_code(400);
echo 'type inconnu (notes | resonances | gout)';
