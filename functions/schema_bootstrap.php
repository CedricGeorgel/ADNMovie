<?php
/**
 * SCHEMA_BOOTSTRAP.PHP
 * Création / migration idempotente du schéma, exécutée UNE SEULE FOIS par version
 * au lieu d'à chaque requête (avant : CREATE/ALTER TABLE dans core_db, header,
 * recommendations, api_chat_post, api_update_profile… et un ALTER TABLE ... CONVERT
 * sur users/ratings/series à chaque calcul de reco).
 *
 * Fonctionnement : un fichier témoin `sessions_data/.schema_v<N>` est posé après
 * succès. Pour rejouer (nouvelle migration) : incrémenter SCHEMA_BOOTSTRAP_VERSION
 * ou supprimer le fichier témoin. Si le témoin ne peut pas être écrit, le bootstrap
 * rejoue à chaque requête (comportement d'avant, jamais plus lent).
 */

const SCHEMA_BOOTSTRAP_VERSION = 3;

function schema_bootstrap_once(): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $dir    = __DIR__ . '/../sessions_data';
    $marker = $dir . '/.schema_v' . SCHEMA_BOOTSTRAP_VERSION;
    if (is_file($marker)) return;

    $pdo = getPDO();
    $ok  = true;

    $run = function (string $label, string $sql) use ($pdo, &$ok): void {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            $ok = false;
            error_log("schema_bootstrap [$label] : " . $e->getMessage());
        }
    };

    $addColumn = function (string $table, string $column, string $definition) use ($pdo, &$ok): void {
        try {
            $stmt = $pdo->prepare(
                "SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
            );
            $stmt->execute([$table, $column]);
            if (!$stmt->fetchColumn()) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        } catch (Throwable $e) {
            $ok = false;
            error_log("schema_bootstrap [{$table}.{$column}] : " . $e->getMessage());
        }
    };

    // ── Tables ────────────────────────────────────────────────────────────────
    $run('user_series_follow', "
        CREATE TABLE IF NOT EXISTS user_series_follow (
            user_id      VARCHAR(64) NOT NULL,
            series_id    INT UNSIGNED NOT NULL,
            is_ended     BOOLEAN NOT NULL DEFAULT 0,
            followed_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ended_at     TIMESTAMP NULL DEFAULT NULL,
            PRIMARY KEY (user_id, series_id),
            INDEX idx_series_ended (series_id, is_ended)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $run('series_now_airing', "
        CREATE TABLE IF NOT EXISTS series_now_airing (
            tmdb_id        INT          NOT NULL,
            title          VARCHAR(500) NOT NULL,
            poster_path    VARCHAR(500) NULL DEFAULT NULL,
            first_air_date DATE         NULL DEFAULT NULL,
            overview       TEXT         NULL DEFAULT NULL,
            PRIMARY KEY (tmdb_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $run('series_dna', "
        CREATE TABLE IF NOT EXISTS series_dna (
            series_id    INT          NOT NULL,
            criterio     VARCHAR(50)  NOT NULL,
            avg_score    FLOAT        DEFAULT 0,
            variance     FLOAT        DEFAULT 0,
            sample_size  INT          DEFAULT 0,
            PRIMARY KEY (series_id, criterio)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $run('series_episodes', "
        CREATE TABLE IF NOT EXISTS series_episodes (
            series_id       INT UNSIGNED NOT NULL,
            season_number   SMALLINT UNSIGNED NOT NULL,
            episode_number  SMALLINT UNSIGNED NOT NULL,
            air_date        DATE NULL DEFAULT NULL,
            name            VARCHAR(255) NULL DEFAULT NULL,
            overview        TEXT NULL DEFAULT NULL,
            PRIMARY KEY (series_id, season_number, episode_number),
            INDEX idx_air_date (air_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $run('watch_progress', "
        CREATE TABLE IF NOT EXISTS watch_progress (
            id             INT AUTO_INCREMENT PRIMARY KEY,
            user_id        VARCHAR(64)        NOT NULL,
            content_type   ENUM('movie','tv') NOT NULL,
            tmdb_id        INT                NOT NULL,
            season_number  SMALLINT           NULL,
            episode_number SMALLINT           NULL,
            progress       FLOAT              DEFAULT 0,
            duration       FLOAT              DEFAULT 0,
            completed      TINYINT(1)         DEFAULT 0,
            updated_at     TIMESTAMP          DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_user_content (user_id, content_type, tmdb_id, season_number, episode_number),
            INDEX idx_user_updated (user_id, updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $run('reco_refresh_log', "
        CREATE TABLE IF NOT EXISTS reco_refresh_log (
            id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id      VARCHAR(64)           NOT NULL,
            type         ENUM('film','series') NOT NULL,
            refreshed_at TIMESTAMP             NOT NULL DEFAULT CURRENT_TIMESTAMP,
            adn_hash     VARCHAR(32)           NOT NULL,
            INDEX idx_user_type (user_id, type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $run('site_banner', "
        CREATE TABLE IF NOT EXISTS site_banner (
            id        TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            message   TEXT             NOT NULL DEFAULT '',
            color     VARCHAR(20)      NOT NULL DEFAULT 'blue',
            is_active TINYINT(1)       NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ── Colonnes ──────────────────────────────────────────────────────────────
    $addColumn('room_messages', 'reply_to_id',           'INT NULL DEFAULT NULL');
    $addColumn('direct_messages','reply_to_id',          'INT NULL DEFAULT NULL');
    $addColumn('users',         'banner_color1',         'VARCHAR(7) NULL DEFAULT NULL');
    $addColumn('users',         'banner_color2',         'VARCHAR(7) NULL DEFAULT NULL');
    $addColumn('movies',        'youtube_id',            'VARCHAR(20) NULL DEFAULT NULL');
    $addColumn('series',        'youtube_id',            'VARCHAR(20) NULL DEFAULT NULL');
    $addColumn('series',        'providers_data',        'TEXT NULL DEFAULT NULL');
    $addColumn('series',        'providers_updated_at',  'DATETIME NULL DEFAULT NULL');
    $addColumn('series',        'total_seasons',         'SMALLINT UNSIGNED NULL');
    $addColumn('series',        'status',                'VARCHAR(50) NULL');
    $addColumn('series',        'synopsis',              'TEXT NULL');
    $addColumn('series',        'creator',               'VARCHAR(255) NULL');
    $addColumn('series',        'genres',                'TEXT NULL');
    $addColumn('series',        'cast_data',             'TEXT NULL');

    // Réponses du membre « ça m'a plu / neutre / ça m'a déplu » par critère (v3).
    // Elles disent si le membre a AIMÉ chaque trait décrit dans scores : voir rating_orientation().
    $addColumn('ratings',         'prefs', 'JSON NULL');
    $addColumn('season_ratings',  'prefs', 'JSON NULL');
    $addColumn('episode_ratings', 'prefs', 'JSON NULL');
    $addColumn('series_ratings',  'prefs', 'JSON NULL');

    // ── Recommandations : FK bloquant les movie_id négatifs (séries) + collations ──
    // (ancien _ensure_reco_schema, qui tournait à chaque calcul de reco)
    try {
        $pdo->exec("ALTER TABLE recommendation_feedback DROP FOREIGN KEY recommendation_feedback_ibfk_2");
    } catch (Throwable $e) {
        // FK déjà supprimée : normal
    }
    foreach (['recommendation_feedback', 'series_ratings', 'series', 'ratings', 'users'] as $t) {
        try {
            $pdo->exec("ALTER TABLE `{$t}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            // Non bloquant (table absente, etc.) : on journalise sans empêcher le témoin
            error_log("schema_bootstrap [collation {$t}] : " . $e->getMessage());
        }
    }

    // ── watch_progress : films en season/episode 0/0 + index unique garanti ──
    // (MySQL autorise plusieurs NULL dans un UNIQUE KEY → doublons). Nettoyage unique :
    // une seule ligne (la plus récente) par contenu. Conditionnel, donc rejouable sans risque.
    try {
        $hasUniqueKey = (bool)$pdo->query("SHOW INDEX FROM watch_progress WHERE Key_name = 'uk_user_content'")->fetch();
        $hasNullMovie = (bool)$pdo->query("SELECT 1 FROM watch_progress WHERE content_type = 'movie' AND season_number IS NULL LIMIT 1")->fetch();
        if (!$hasUniqueKey || $hasNullMovie) {
            $pdo->exec("
                DELETE wp FROM watch_progress wp
                JOIN watch_progress newer
                  ON newer.user_id = wp.user_id AND newer.content_type = wp.content_type AND newer.tmdb_id = wp.tmdb_id
                 AND (wp.content_type = 'movie'
                      OR (newer.season_number <=> wp.season_number AND newer.episode_number <=> wp.episode_number))
                 AND (newer.updated_at > wp.updated_at OR (newer.updated_at = wp.updated_at AND newer.id > wp.id))
            ");
            $pdo->exec("UPDATE watch_progress SET season_number = 0, episode_number = 0 WHERE content_type = 'movie'");
            if (!$hasUniqueKey) {
                $pdo->exec("ALTER TABLE watch_progress ADD UNIQUE KEY uk_user_content (user_id, content_type, tmdb_id, season_number, episode_number)");
            }
        }
    } catch (Throwable $e) {
        $ok = false;
        error_log('schema_bootstrap [watch_progress dedupe] : ' . $e->getMessage());
    }

    // ── Témoin : seulement si tout a réussi ───────────────────────────────────
    if ($ok) {
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents($marker, date('c') . "\n");
    }
}
