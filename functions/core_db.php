<?php
/**
 * CORE_DB.PHP - Fonctions d'accès à la base de données
 */

require_once __DIR__ . '/../config/settings.php';

// ─────────────────────────────────────────────────────────────────────────────
// HELPERS GÉNÉRIQUES
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Exécute une requête SELECT et retourne toutes les lignes.
 *
 * @param string $sql    Requête SQL avec placeholders
 * @param array  $params Paramètres liés
 * @return array
 */
function db_fetch_all(string $sql, array $params = []): array {
    $stmt = getPDO()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Exécute une requête SELECT et retourne une seule ligne.
 *
 * @param string $sql
 * @param array  $params
 * @return array|null
 */
function db_fetch_one(string $sql, array $params = []): ?array {
    $stmt = getPDO()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Exécute une requête INSERT / UPDATE / DELETE.
 * Retourne le nombre de lignes affectées.
 *
 * @param string $sql
 * @param array  $params
 * @return int
 */
function db_execute(string $sql, array $params = []): int {
    $stmt = getPDO()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Retourne le dernier ID auto-incrémenté inséré.
 * Utile si on ajoute un jour une table avec un INT AUTO_INCREMENT.
 *
 * @return string
 */
function db_last_id(): string {
    return getPDO()->lastInsertId();
}

// ─────────────────────────────────────────────────────────────────────────────
// HELPERS TRANSACTIONS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Démarre une transaction.
 * Remplace le pattern "lire JSON → modifier → sauvegarder"
 * qui n'était pas atomique.
 */
function db_begin(): void {
    getPDO()->beginTransaction();
}

/**
 * Valide la transaction courante.
 */
function db_commit(): void {
    getPDO()->commit();
}

/**
 * Annule la transaction courante en cas d'erreur.
 */
function db_rollback(): void {
    if (getPDO()->inTransaction()) {
        getPDO()->rollBack();
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// CRÉATION DE TABLES (si elles n'existent pas)
// ─────────────────────────────────────────────────────────────────────────────

// Création de la table user_series_follow si elle n'existe pas
try {
    getPDO()->exec("
        CREATE TABLE IF NOT EXISTS user_series_follow (
            user_id      VARCHAR(64) NOT NULL,
            series_id    INT UNSIGNED NOT NULL,
            is_ended     BOOLEAN NOT NULL DEFAULT 0,
            followed_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ended_at     TIMESTAMP NULL DEFAULT NULL,
            PRIMARY KEY (user_id, series_id),
            INDEX idx_series_ended (series_id, is_ended)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (Throwable $e) {
    // Log l'erreur si nécessaire, mais ne bloque pas le script
    error_log("Failed to create user_series_follow table: " . $e->getMessage());
}

// Création de la table series_now_airing si elle n'existe pas
try {
    getPDO()->exec("
        CREATE TABLE IF NOT EXISTS series_now_airing (
            tmdb_id        INT          NOT NULL,
            title          VARCHAR(500) NOT NULL,
            poster_path    VARCHAR(500) NULL DEFAULT NULL,
            first_air_date DATE         NULL DEFAULT NULL,
            overview       TEXT         NULL DEFAULT NULL,
            PRIMARY KEY (tmdb_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (Throwable $e) {
    error_log("Failed to create series_now_airing table: " . $e->getMessage());
}

// Création de la table series_dna si elle n'existe pas
try {
    getPDO()->exec("
        CREATE TABLE IF NOT EXISTS series_dna (
            series_id    INT          NOT NULL,
            criterio     VARCHAR(50)  NOT NULL,
            avg_score    FLOAT        DEFAULT 0,
            variance     FLOAT        DEFAULT 0,
            sample_size  INT          DEFAULT 0,
            PRIMARY KEY (series_id, criterio)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (Throwable $e) {
    error_log("Failed to create series_dna table: " . $e->getMessage());
}

// Création de la table watch_progress si elle n'existe pas
try {
    getPDO()->exec("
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (Throwable $e) {
    error_log("Failed to create watch_progress table: " . $e->getMessage());
}

// Colonnes TMDB stockées sur series (ajoutées si absentes)
try {
    $seriesCols = array_column(getPDO()->query("SHOW COLUMNS FROM series")->fetchAll(), 'Field');
    $wantedCols = [
        'total_seasons' => 'SMALLINT UNSIGNED NULL',
        'status'        => 'VARCHAR(50) NULL',
        'synopsis'      => 'TEXT NULL',
        'creator'       => 'VARCHAR(255) NULL',
        'genres'        => 'TEXT NULL',
        'cast_data'     => 'TEXT NULL',
    ];
    foreach ($wantedCols as $col => $def) {
        if (!in_array($col, $seriesCols, true)) {
            getPDO()->exec("ALTER TABLE series ADD COLUMN `$col` $def");
        }
    }
} catch (Throwable $e) {
    error_log("Failed to migrate series columns: " . $e->getMessage());
}

// Films : season/episode passent de NULL à 0 (MySQL autorise plusieurs NULL dans un UNIQUE KEY → doublons).
// Nettoyage unique : une seule ligne (la plus récente) par contenu, films en 0/0, puis index unique garanti.
try {
    $hasUniqueKey = (bool)db_fetch_one("SHOW INDEX FROM watch_progress WHERE Key_name = 'uk_user_content'");
    $hasNullMovie = (bool)db_fetch_one("SELECT 1 FROM watch_progress WHERE content_type = 'movie' AND season_number IS NULL LIMIT 1");
    if (!$hasUniqueKey || $hasNullMovie) {
        getPDO()->exec("
            DELETE wp FROM watch_progress wp
            JOIN watch_progress newer
              ON newer.user_id = wp.user_id AND newer.content_type = wp.content_type AND newer.tmdb_id = wp.tmdb_id
             AND (wp.content_type = 'movie'
                  OR (newer.season_number <=> wp.season_number AND newer.episode_number <=> wp.episode_number))
             AND (newer.updated_at > wp.updated_at OR (newer.updated_at = wp.updated_at AND newer.id > wp.id))
        ");
        getPDO()->exec("UPDATE watch_progress SET season_number = 0, episode_number = 0 WHERE content_type = 'movie'");
        if (!$hasUniqueKey) {
            getPDO()->exec("ALTER TABLE watch_progress ADD UNIQUE KEY uk_user_content (user_id, content_type, tmdb_id, season_number, episode_number)");
        }
    }
} catch (Throwable $e) {
    error_log("Failed to dedupe watch_progress: " . $e->getMessage());
}
// Création de la table series_episodes si elle n'existe pas
try {
    getPDO()->exec("
        CREATE TABLE IF NOT EXISTS series_episodes (
            series_id       INT UNSIGNED NOT NULL,
            season_number   SMALLINT UNSIGNED NOT NULL,
            episode_number  SMALLINT UNSIGNED NOT NULL,
            air_date        DATE NULL DEFAULT NULL,
            name            VARCHAR(255) NULL DEFAULT NULL,
            overview        TEXT NULL DEFAULT NULL,
            PRIMARY KEY (series_id, season_number, episode_number),
            INDEX idx_air_date (air_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (Throwable $e) {
    error_log("Failed to create series_episodes table: " . $e->getMessage());
}
