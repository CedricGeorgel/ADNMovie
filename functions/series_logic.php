<?php
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/formatting.php'; // content_url()
/**
 * functions/series_logic.php
 * Logique métier pour les séries : détection nouveaux épisodes + notifications.
 */

if (!function_exists('db_fetch_all')) {
    require_once __DIR__ . '/core_db.php';
}

/**
 * Vérifie les nouveaux épisodes pour toutes les séries suivies
 * et envoie une notification aux followers concernés.
 *
 * Appelée par cron_master.php — tâche 10.
 * La fenêtre de détection est J-1 → J (pour couvrir un cron quotidien).
 */
/**
 * Mode diagnostic : simule la tâche 10 sur une fenêtre de dates arbitraire
 * sans rien écrire ni envoyer. Retourne un rapport lisible.
 *
 * @param string $from  Date de début YYYY-MM-DD (défaut : hier)
 * @param string $to    Date de fin   YYYY-MM-DD (défaut : aujourd'hui)
 */
function diagnose_episodes(string $from = '', string $to = ''): void
{
    if (!defined('TMDB_API_KEY') || empty(TMDB_API_KEY)) {
        echo "[Diagnostic] Clé TMDB_API_KEY manquante.\n"; return;
    }
    $windowStart = $from ?: date('Y-m-d', strtotime('-1 day'));
    $windowEnd   = $to   ?: date('Y-m-d');

    echo "[Diagnostic] Fenêtre : {$windowStart} → {$windowEnd}\n\n";

    $series = db_fetch_all(
        'SELECT DISTINCT s.id AS series_id, s.tmdb_id, s.title, s.total_seasons
         FROM user_wishlist w
         JOIN series s ON s.id = w.series_id
         WHERE w.content_type = \'series\'', []
    );

    if (empty($series)) { echo "[Diagnostic] Aucune série en watchlist.\n"; return; }
    echo "[Diagnostic] " . count($series) . " série(s) en watchlist.\n\n";

    foreach ($series as $serie) {
        $seriesId     = (int)$serie['series_id'];
        $tmdbId       = (int)$serie['tmdb_id'];
        $title        = $serie['title'];
        $totalSaisons = (int)($serie['total_seasons'] ?? 1);

        echo "  — {$title} (tmdb:{$tmdbId}, saisons BDD: {$totalSaisons})\n";

        // Scan détaillé saison par saison pour voir ce que TMDB retourne
        if (!function_exists('fetch_tmdb_season')) {
            require_once __DIR__ . '/api_tmdb.php';
        }
        for ($s = max(1, $totalSaisons - 1); $s <= $totalSaisons; $s++) {
            $seasonData = fetch_tmdb_season($tmdbId, $s);
            if (!$seasonData) { echo "    S{$s} → TMDB KO\n"; continue; }
            foreach ($seasonData['episodes'] ?? [] as $ep) {
                $airDate  = $ep['air_date'] ?? '?';
                $overview = trim($ep['overview'] ?? '');
                $inWindow = ($airDate >= $windowStart && $airDate <= $windowEnd);
                if ($inWindow || ($airDate >= $windowStart && $airDate <= date('Y-m-d', strtotime($windowEnd . ' +3 days')))) {
                    $flag = $inWindow ? ($overview !== '' ? '✓' : '⚠ no overview') : '(hors fenêtre)';
                    echo "    S{$s}E{$ep['episode_number']} air:{$airDate} overview:" . ($overview !== '' ? 'oui' : 'vide') . " → {$flag}\n";
                }
            }
        }

        $eps = _fetch_new_episodes_from_tmdb($tmdbId, $totalSaisons, $windowStart, $windowEnd);

        $followers = db_fetch_all(
            'SELECT user_id FROM user_wishlist WHERE series_id = ? AND content_type = \'series\'',
            [$seriesId]
        );
        $followerIds = array_column($followers, 'user_id');

        if (empty($eps)) {
            echo "  ○ {$title} — aucun épisode retenu après filtres\n\n";
            continue;
        }

        foreach ($eps as $ep) {
            $epLabel    = 'S' . str_pad($ep['season'], 2, '0', STR_PAD_LEFT)
                        . 'E' . str_pad($ep['episode'], 2, '0', STR_PAD_LEFT);
            $sourceId   = "ep_{$seriesId}_{$ep['season']}_{$ep['episode']}";
            echo "  ✓ {$title} · {$epLabel}" . ($ep['name'] ? " — {$ep['name']}" : '') . " ({$ep['air_date']})\n";
            echo "    → " . count($followerIds) . " user(s) à notifier : [" . implode(', ', $followerIds) . "]\n";
            foreach ($followerIds as $uid) {
                $already = db_fetch_one(
                    'SELECT 1 FROM notifications WHERE user_id = ? AND source_id = ? AND type = "new_episode"',
                    [$uid, $sourceId]
                );
                echo "    · user {$uid} — " . ($already ? '⚠ déjà notifié' : '✉ sera notifié') . "\n";
            }
        }
        echo "\n";
    }
    echo "[Diagnostic] Terminé — aucune notification envoyée.\n";
}

function check_new_episodes_and_notify(): void
{
    if (!defined('TMDB_API_KEY') || empty(TMDB_API_KEY)) {
        echo "[Tâche 10] Clé TMDB_API_KEY manquante — abandon.\n";
        return;
    }

    if (!function_exists('send_push_to_user')) {
        require_once __DIR__ . '/push_logic.php';
    }

    // Fenêtre : hier → aujourd'hui inclus
    // On exclut demain pour ne pas notifier des épisodes pré-remplis par TMDB avant diffusion.
    $windowStart = date('Y-m-d', strtotime('-1 day'));
    $windowEnd   = date('Y-m-d');

    // Séries présentes dans au moins une watchlist utilisateur
    $seriesWithFollowers = db_fetch_all(
        'SELECT DISTINCT s.id AS series_id, s.tmdb_id, s.title, s.total_seasons
         FROM user_wishlist w
         JOIN series s ON s.id = w.series_id
         WHERE w.content_type = \'series\'',
        []
    );

    if (empty($seriesWithFollowers)) {
        echo "[Tâche 10] Aucune série en watchlist.\n";
        return;
    }

    echo "[Tâche 10] " . count($seriesWithFollowers) . " série(s) à vérifier.\n";

    foreach ($seriesWithFollowers as $serie) {
        $seriesId     = (int)$serie['series_id'];
        $tmdbId       = (int)$serie['tmdb_id'];
        $title        = $serie['title'];
        $totalSaisons = max(1, (int)($serie['total_seasons'] ?? 1));

        // Récupère les épisodes récents depuis TMDB pour chaque saison
        $newEpisodes = _fetch_new_episodes_from_tmdb($tmdbId, $totalSaisons, $windowStart, $windowEnd);

        if (empty($newEpisodes)) {
            continue;
        }

        // Mise à jour / insertion des épisodes en BDD
        foreach ($newEpisodes as $ep) {
            _upsert_episode($seriesId, $ep);
        }

        // Utilisateurs ayant cette série en watchlist
        $followers = db_fetch_all(
            'SELECT user_id FROM user_wishlist WHERE series_id = ? AND content_type = \'series\'',
            [$seriesId]
        );

        foreach ($newEpisodes as $ep) {
            $epLabel  = 'S' . str_pad($ep['season'], 2, '0', STR_PAD_LEFT)
                      . 'E' . str_pad($ep['episode'], 2, '0', STR_PAD_LEFT);
            $epTitle  = $ep['name'] ? " — {$ep['name']}" : '';
            $notifTitle = "{$title} · {$epLabel}{$epTitle}";
            $notifLink  = '/' . content_url('tv', (int)$tmdbId, (int)$ep['season'], (int)$ep['episode']);
            // source_id unique par épisode pour éviter les doublons
            $sourceId = "ep_{$seriesId}_{$ep['season']}_{$ep['episode']}";

            foreach ($followers as $follower) {
                $userId = $follower['user_id'];

                // Vérifier si la notif existe déjà (idempotence)
                $alreadyNotified = db_fetch_one(
                    'SELECT 1 FROM notifications WHERE user_id = ? AND source_id = ? AND type = "new_episode"',
                    [$userId, $sourceId]
                );
                if ($alreadyNotified) continue;

                db_execute(
                    'INSERT INTO notifications (user_id, type, source_id, title, link, is_read, created_at)
                     VALUES (?, "new_episode", ?, ?, ?, 0, NOW())',
                    [$userId, $sourceId, $notifTitle, $notifLink]
                );
                send_push_to_user($userId, 'ADN Movie', $notifTitle, $notifLink);

                echo "[Tâche 10] Nouveau : {$notifTitle} → user {$userId}\n";
            }
        }
    }

    echo "[Tâche 10] Vérification terminée.\n";
}

/**
 * Récupère les épisodes diffusés entre $windowStart et $windowEnd
 * pour toutes les saisons d'une série TMDB.
 *
 * Utilise fetch_tmdb_season() de api_tmdb.php pour chaque saison.
 * On ne frappe TMDB que pour les saisons dont au moins un épisode
 * pourrait être dans la fenêtre — on ne peut pas le savoir à l'avance,
 * donc on interroge toutes les saisons du 1 au $totalSaisons.
 *
 * @return array  Liste de tableaux ['season', 'episode', 'name', 'air_date']
 */
function _fetch_new_episodes_from_tmdb(int $tmdbId, int $totalSaisons, string $windowStart, string $windowEnd): array
{
    if (!function_exists('fetch_tmdb_season')) {
        require_once __DIR__ . '/api_tmdb.php';
    }

    $newEpisodes = [];

    // Minimum 1 saison même si total_seasons = 0 en BDD
    $totalSaisons = max(1, $totalSaisons);

    for ($s = 1; $s <= $totalSaisons; $s++) {
        $seasonData = fetch_tmdb_season($tmdbId, $s);
        if (!$seasonData || empty($seasonData['episodes'])) continue;

        foreach ($seasonData['episodes'] as $ep) {
            $airDate = $ep['air_date'] ?? null;
            if (!$airDate) continue;
            // Seul filtre : la date de diffusion est dans la fenêtre.
            // On ne filtre PAS sur l'overview : TMDB peut ne pas avoir
            // encore traduit le synopsis en FR le jour même de la diffusion.
            if ($airDate < $windowStart || $airDate > $windowEnd) continue;
            $newEpisodes[] = [
                'season'   => $s,
                'episode'  => $ep['episode_number'],
                'name'     => $ep['name'] ?? '',
                'air_date' => $airDate,
            ];
        }
    }

    return $newEpisodes;
}

/**
 * Insère ou met à jour un épisode dans series_episodes.
 * Appelée après détection d'un nouvel épisode pour garder la BDD à jour.
 *
 * @param int   $seriesId  ID local (table series)
 * @param array $ep        ['season', 'episode', 'name', 'air_date']
 */
function _upsert_episode(int $seriesId, array $ep): void
{
    db_execute(
        'INSERT INTO series_episodes (series_id, season_number, episode_number, air_date, name)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
             air_date = VALUES(air_date),
             name     = VALUES(name)',
        [$seriesId, $ep['season'], $ep['episode'], $ep['air_date'], $ep['name']]
    );
}

/**
 * Tâche 11 : Watchlist films × providers abonnés.
 * Pour chaque film en wishlist d'un utilisateur, si ce film est disponible
 * en flatrate sur une plateforme à laquelle l'utilisateur est abonné,
 * on envoie une notification (une seule fois par couple film+provider).
 */
function check_watchlist_provider_and_notify(): void
{
    if (!function_exists('send_push_to_user')) {
        require_once __DIR__ . '/push_logic.php';
    }

    // Films en wishlist avec leurs données providers et les plateformes de l'utilisateur
    $rows = db_fetch_all(
        "SELECT
             w.user_id, w.movie_id,
             m.title, m.providers_data,
             u.user_platforms
         FROM user_wishlist w
         JOIN movies m ON m.tmdb_id = w.movie_id
         JOIN users u ON CONVERT(u.id USING utf8mb4)       COLLATE utf8mb4_unicode_ci
                       = CONVERT(w.user_id USING utf8mb4)  COLLATE utf8mb4_unicode_ci
         WHERE CONVERT(w.content_type USING utf8mb4) COLLATE utf8mb4_unicode_ci = 'movie'
           AND m.providers_data IS NOT NULL
           AND m.providers_data != '[]'
           AND u.user_platforms IS NOT NULL
           AND u.user_platforms != '[]'"
    );

    $notified = 0;

    foreach ($rows as $row) {
        $userId        = $row['user_id'];
        $movieId       = (int)$row['movie_id'];
        $title         = $row['title'];
        $subscribedIds = array_map('intval', json_decode($row['user_platforms'] ?? '[]', true) ?: []);
        if (empty($subscribedIds)) continue;

        $providers = json_decode($row['providers_data'], true) ?: [];
        $flatrate  = $providers['flatrate'] ?? [];
        if (empty($flatrate)) continue;

        foreach ($flatrate as $p) {
            $providerId = (int)$p['provider_id'];
            if (!in_array($providerId, $subscribedIds, true)) continue;

            $sourceId = "wp_{$movieId}_{$providerId}";

            // Idempotence : une seule notif par film+provider
            $already = db_fetch_one(
                'SELECT 1 FROM notifications WHERE user_id = ? AND source_id = ? AND type = "watchlist_provider"',
                [$userId, $sourceId]
            );
            if ($already) continue;

            $providerName = $p['provider_name'] ?? __('notifications.votre_plateforme');
            $notifTitle   = __('notifications.est_disponible_sur', ['title' => $title, 'providerName' => $providerName]);
            $notifLink    = '/' . content_url('movie', (int)$movieId);

            db_execute(
                'INSERT INTO notifications (user_id, type, source_id, title, link, is_read, created_at)
                 VALUES (?, "watchlist_provider", ?, ?, ?, 0, NOW())',
                [$userId, $sourceId, $notifTitle, $notifLink]
            );
            send_push_to_user($userId, 'ADN Movie', $notifTitle, $notifLink);

            echo "[Tâche 11] Nouveau : {$notifTitle} → user {$userId}\n";
            $notified++;
        }
    }

    echo "[Tâche 11] Vérification watchlist terminée ($notified notifications envoyées).\n";
}
