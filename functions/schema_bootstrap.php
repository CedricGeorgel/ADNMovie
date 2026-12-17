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
 *
 * v4 : recalcul unique de l'ADN des membres (voir adn_recalc_once), avec sauvegarde.
 * v5 : table cw_dismissed (« Continuer à regarder » : lectures que le membre a terminées à la main).
 * v6 : nouveau moteur de résonances (voisins notés) → on oublie les résonances calculées par l'ancien.
 * v7 : recommendation_feedback.outcome accepte 'rated' (écrit par api_rate.php depuis toujours) ; et comme
 *      tout le bootstrap rejoue, la remise à zéro v6 recalcule les résonances avec l'accord au radar.
 * v8 : audience TMDB (note, nombre de votes, date de sortie) sur movies / series pour le Séquenceur ;
 *      remplie à l'import, par TEMP/nuit_tmdb.php et par TEMP/backfill_audience.php. Résonances recalculées.
 * v9 : laboratoire de mutation (functions/mutations_logic.php) : table user_mutations (un état par membre
 *      et par ADN, séries ou films) et users.phenotype_badge (titre sous le pseudo, mutagène EX-01).
 * v10 : users.is_symbiote, statut des membres qui soutiennent le projet (soutenir.php), séparé du rôle
 *      VIP : points de séquence ×2, port doré et mutagènes Aurum, badge Symbiote.
 *      Parrainage (functions/referral.php) : users.ref_code (code du lien partagé) et users.referred_by.
 * v11 : user_mutations.side_effects, effets secondaires des mutagènes coupés ou non par le membre (par ADN).
 * v12 : users.signup_src, d'où vient le membre (functions/acquisition.php, onglet Indicateurs de l'admin).
 */

const SCHEMA_BOOTSTRAP_VERSION = 12;

function schema_bootstrap_once(): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $dir    = __DIR__ . '/../sessions_data';
    series_ghosts_cleanup_once($dir); // indépendant de la version : ne relance pas les autres migrations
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

    // « Continuer à regarder » : le membre met fin à une lecture qu'il ne veut pas poursuivre.
    // On ne touche pas à watch_progress : la carte est masquée tant qu'il n'a rien regardé de plus récent.
    $run('cw_dismissed', "
        CREATE TABLE IF NOT EXISTS cw_dismissed (
            user_id      VARCHAR(64)        NOT NULL,
            content_type ENUM('movie','tv') NOT NULL,
            tmdb_id      INT                NOT NULL,
            dismissed_at TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, content_type, tmdb_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $run('site_banner', "
        CREATE TABLE IF NOT EXISTS site_banner (
            id        TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            message   TEXT             NOT NULL DEFAULT '',
            color     VARCHAR(20)      NOT NULL DEFAULT 'blue',
            is_active TINYINT(1)       NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Laboratoire de mutation (v9) : une ligne par membre et par ADN.
    // ports : 3 emplacements, chacun null ou {"id": mutagène, "params": {...}}.
    // applied_at : mutation validée (« Appliquer ») ; elle dure 24 h.
    // cooldown_until : après une réinitialisation, pas de nouvelle mutation avant cette date.
    // purged_at : purge CAS9, les notes d'avant cette date ne comptent plus pour cet ADN ni pour les recos.
    $run('user_mutations', "
        CREATE TABLE IF NOT EXISTS user_mutations (
            user_id          VARCHAR(64)           NOT NULL,
            media            ENUM('serie','film')  NOT NULL,
            ports            JSON                  NULL,
            applied_at       DATETIME              NULL DEFAULT NULL,
            cooldown_until   DATETIME              NULL DEFAULT NULL,
            purged_at        DATETIME              NULL DEFAULT NULL,
            purge_lock_until DATETIME              NULL DEFAULT NULL,
            updated_at       TIMESTAMP             NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, media)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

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

    // Audience TMDB (v8) : qualité, notoriété, films / séries pas encore sortis
    $addColumn('movies', 'tmdb_vote_average', 'DECIMAL(3,1) NULL');
    $addColumn('movies', 'tmdb_vote_count',   'INT NULL');
    $addColumn('movies', 'release_date',      'DATE NULL');
    $addColumn('series', 'tmdb_vote_average', 'DECIMAL(3,1) NULL');
    $addColumn('series', 'tmdb_vote_count',   'INT NULL');
    $addColumn('series', 'first_air_date',    'DATE NULL');
    // Phénotype (v9) : badge dont le titre s'affiche sous le pseudo
    $addColumn('users', 'phenotype_badge', 'VARCHAR(50) NULL DEFAULT NULL');
    // Symbiote (v10) : soutien du projet, attribué depuis l'admin (indépendant du rôle)
    $addColumn('users', 'is_symbiote', 'TINYINT(1) NOT NULL DEFAULT 0');
    // Parrainage (v10) : code du lien partagé, et parrain du compte
    $addColumn('users', 'ref_code', 'VARCHAR(16) NULL DEFAULT NULL');
    $addColumn('users', 'referred_by', 'VARCHAR(64) NULL DEFAULT NULL');
    // Laboratoire (v11) : effets secondaires activés (1) ou coupés (0), par ADN
    $addColumn('user_mutations', 'side_effects', 'TINYINT(1) NOT NULL DEFAULT 1');
    // Acquisition (v12) : source de l'inscription (NULL = compte créé avant le suivi)
    $addColumn('users', 'signup_src', 'VARCHAR(48) NULL DEFAULT NULL');
    foreach (['uk_users_ref_code' => 'ADD UNIQUE KEY uk_users_ref_code (ref_code)',
              'idx_users_referred_by' => 'ADD KEY idx_users_referred_by (referred_by)',
              'idx_users_signup_src' => 'ADD KEY idx_users_signup_src (signup_src)'] as $key => $ddl) {
        try {
            if (!$pdo->query("SHOW INDEX FROM users WHERE Key_name = " . $pdo->quote($key))->fetch()) {
                $pdo->exec("ALTER TABLE users {$ddl}");
            }
        } catch (Throwable $e) {
            $ok = false;
            error_log("schema_bootstrap [users {$key}] : " . $e->getMessage());
        }
    }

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

    // ── v6 : résonances recalculées par le nouveau moteur à la prochaine visite ──
    // (les « pending » actives venaient de l'ancien algo : Shrek chez un fan d'horreur, cartes en double…)
    // Une seule fois : une base déjà passée en v6 ou plus ne la refait pas à chaque nouvelle version
    // (sinon toutes les recos en attente du site sautaient à chaque migration).
    if (!glob($dir . '/.schema_v{6,7,8,9,10,11}', GLOB_BRACE)) {
        $run('reco_reset_v6', "UPDATE recommendation_feedback SET is_active = 0 WHERE is_active = 1 AND outcome = 'pending'");
    }

    // ── v7 : outcome = 'rated' (film recommandé puis noté) ──────────────────────
    // api_rate.php écrivait 'rated', absent de l'ENUM : selon le mode SQL, la valeur devenait '' (vide).
    // On ajoute 'rated' en CONSERVANT les valeurs existantes, puis on récupère ces lignes vides
    // (seul api_rate.php produisait une valeur hors liste).
    try {
        $colType = (string)$pdo->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'recommendation_feedback' AND COLUMN_NAME = 'outcome'"
        )->fetchColumn();
        if ($colType !== '' && stripos($colType, "'rated'") === false && preg_match_all("/'((?:[^']|'')*)'/", $colType, $m)) {
            $values = array_merge($m[1], ['rated']);
            $enum   = implode(',', array_map(fn($v) => $pdo->quote(str_replace("''", "'", $v)), $values));
            $pdo->exec("ALTER TABLE recommendation_feedback MODIFY outcome ENUM({$enum}) NULL DEFAULT 'pending'");
        }
        $pdo->exec("UPDATE recommendation_feedback SET outcome = 'rated' WHERE outcome = ''");
    } catch (Throwable $e) {
        $ok = false;
        error_log('schema_bootstrap [recommendation_feedback.outcome rated] : ' . $e->getMessage());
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

    // ── Recalcul unique de l'ADN des membres (v4) ─────────────────────────────
    // Seulement si le schéma est complet (la colonne prefs doit exister). Si une autre requête
    // est déjà en train de le faire, on ne pose pas le témoin : la suivante vérifiera.
    $recalcBusy = false;
    if ($ok) {
        $recalcBusy = !adn_recalc_once($dir);
    }

    // ── Témoin : seulement si tout a réussi ───────────────────────────────────
    if ($ok && !$recalcBusy) {
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents($marker, date('c') . "\n");
    }
}

/**
 * Supprime UNE FOIS les « séries fantômes » créées par api_rate.php (saison) et api_rate_episode.php :
 * ils faisaient INSERT IGNORE INTO series (tmdb_id …) avec l'identifiant INTERNE de la série, d'où des lignes
 * sans titre dont le tmdb_id vaut l'id d'une autre série. Corrigé le 06/12/2026.
 *
 * Ne touche qu'aux lignes : sans titre, sans affiche, sans résumé, dont le tmdb_id correspond à l'id d'une
 * série existante, et que rien ne référence (notes, ADN, envies, suivis, résonances).
 * Sauvegarde avant suppression dans bak_series_ghosts_v1 (jamais écrasée). Retour arrière (phpMyAdmin) :
 *   INSERT INTO series SELECT * FROM bak_series_ghosts_v1;
 * Témoin : sessions_data/.series_ghosts_v1 (avec le nombre et la liste des lignes supprimées).
 */
function series_ghosts_cleanup_once(string $dir): void {
    $marker = $dir . '/.series_ghosts_v1';
    if (is_file($marker)) return;
    try {
        $pdo = getPDO();
        $ids = $pdo->query(
            "SELECT g.id FROM series g
             JOIN series real_s ON real_s.id = g.tmdb_id AND real_s.id <> g.id
             WHERE (g.title IS NULL OR g.title = '') AND (g.poster IS NULL OR g.poster = '') AND g.synopsis IS NULL
               AND NOT EXISTS (SELECT 1 FROM series_ratings  x WHERE x.series_id = g.id)
               AND NOT EXISTS (SELECT 1 FROM season_ratings  x WHERE x.series_id = g.id)
               AND NOT EXISTS (SELECT 1 FROM episode_ratings x WHERE x.series_id = g.id)
               AND NOT EXISTS (SELECT 1 FROM series_dna      x WHERE x.series_id = g.id)
               AND NOT EXISTS (SELECT 1 FROM user_wishlist   x WHERE x.series_id = g.id)
               AND NOT EXISTS (SELECT 1 FROM user_series_follow x WHERE x.series_id = g.id)
               AND NOT EXISTS (SELECT 1 FROM recommendation_feedback x WHERE x.movie_id = -g.id)"
        )->fetchAll(PDO::FETCH_COLUMN);
        $ids = array_map('intval', $ids);

        if ($ids) {
            $in = implode(',', $ids); // entiers issus de la base
            $exists = $pdo->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bak_series_ghosts_v1'")->fetchColumn();
            if (!$exists) {
                $pdo->exec("CREATE TABLE bak_series_ghosts_v1 AS SELECT * FROM series WHERE id IN ({$in})");
            } else {
                $pdo->exec("INSERT IGNORE INTO bak_series_ghosts_v1 SELECT * FROM series WHERE id IN ({$in})");
            }
            $pdo->exec("DELETE FROM series WHERE id IN ({$in})");
        }
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents($marker, date('c') . ' — ' . count($ids) . " série(s) fantôme(s) supprimée(s)" . ($ids ? ' : ' . implode(', ', $ids) : '') . "\n");
        if ($ids) error_log('series_ghosts_cleanup_once : ' . count($ids) . ' série(s) fantôme(s) supprimée(s), sauvegarde bak_series_ghosts_v1');
    } catch (Throwable $e) {
        // Témoin posé quand même (avec l'erreur) : un échec ne doit pas relancer la requête à chaque visite.
        // Pour rejouer : supprimer sessions_data/.series_ghosts_v1.
        error_log('series_ghosts_cleanup_once : ' . $e->getMessage());
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents($marker, date('c') . ' — échec : ' . $e->getMessage() . "\n");
    }
}

/**
 * Recalcule UNE FOIS l'ADN de tous les membres avec la règle « goût » (voir ratings_logic.php) :
 * les anciennes notes sont déduites de l'appréciation globale (like_score / 10).
 * Sans cela, l'ADN d'un membre ne change qu'à sa prochaine note.
 *
 * Garanties :
 *  - rejouable sans risque : le recalcul repart toujours des notes, il n'additionne rien ;
 *  - sauvegarde des anciennes valeurs dans bak_user_dna_v4 / bak_user_series_dna_v4 (créées une seule
 *    fois, jamais écrasées) → retour arrière possible, voir le mode d'emploi plus bas ;
 *  - un membre en échec n'empêche pas les autres (journalisé), l'Oracle est ignoré ;
 *  - un verrou empêche deux requêtes simultanées de le faire en même temps.
 *
 * Retour arrière (à faire dans phpMyAdmin) :
 *   DELETE FROM user_dna;        INSERT INTO user_dna        SELECT * FROM bak_user_dna_v4;
 *   DELETE FROM user_series_dna; INSERT INTO user_series_dna SELECT * FROM bak_user_series_dna_v4;
 *
 * @return bool false si une autre requête est en train de le faire (rien n'est fait), true sinon.
 */
function adn_recalc_once(string $dir): bool {
    $marker = $dir . '/.adn_recalc_v1';
    if (is_file($marker)) return true;

    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $lock = @fopen($dir . '/.adn_recalc.lock', 'c');
    if ($lock === false) {
        // Pas de verrou possible (dossier non inscriptible) : mieux vaut ne rien faire que risquer un doublon.
        error_log('adn_recalc_once : verrou impossible, recalcul ignoré (lancer TEMP/recalcul_adn.php).');
        return true;
    }
    if (!flock($lock, LOCK_EX | LOCK_NB)) { fclose($lock); return false; }

    $failures = 0; $done = 0; $t0 = microtime(true);
    try {
        if (is_file($marker)) return true;          // un autre processus vient de finir
        @set_time_limit(300);
        require_once __DIR__ . '/ratings_logic.php';
        require_once __DIR__ . '/series_aggregate_logic.php';
        $pdo = getPDO();

        // Sauvegarde (créée une seule fois : on ne l'écrase jamais, même si on rejoue)
        foreach (['user_dna' => 'bak_user_dna_v4', 'user_series_dna' => 'bak_user_series_dna_v4'] as $src => $bak) {
            $exists = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
            $exists->execute([$bak]);
            if (!$exists->fetchColumn()) {
                $pdo->exec("CREATE TABLE `{$bak}` AS SELECT * FROM `{$src}`");
            }
        }

        $users = array_column(db_fetch_all(
            "SELECT user_id FROM ratings WHERE scores IS NOT NULL
             UNION
             SELECT user_id FROM series_ratings WHERE scores IS NOT NULL"
        ), 'user_id');

        foreach ($users as $uid) {
            if ($uid === 'IA-ORACLE-001') continue;   // pas un vrai membre
            try {
                update_user_dna($uid);
                update_user_series_dna((string)$uid);
                $done++;
            } catch (Throwable $e) {
                $failures++;
                error_log("adn_recalc_once [{$uid}] : " . $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        $failures++;
        error_log('adn_recalc_once : ' . $e->getMessage());
    } finally {
        // Témoin posé même en cas d'échecs partiels : on ne retente pas à chaque visite.
        // Les échecs sont dans le journal d'erreurs ; TEMP/recalcul_adn.php permet de rejouer à la main.
        if (!is_file($marker)) {
            @file_put_contents($marker, sprintf("%s — %d membre(s) recalculé(s), %d échec(s), %.1f s\n",
                date('c'), $done, $failures, microtime(true) - $t0));
        }
        flock($lock, LOCK_UN); fclose($lock);
    }
    error_log(sprintf('adn_recalc_once : %d membre(s) recalculé(s), %d échec(s).', $done, $failures));
    return true;
}
