<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * API_RATE_SERIES_FULL.PHP — Notation d'une série complète
 *
 * Applique la même note sur toutes les saisons connues dans season_ratings
 * (peu importe le user qui les a notées), en préservant les notes que
 * l'utilisateur courant a déjà saisies manuellement.
 *
 * Logique d'insertion : INSERT IGNORE sur (user_id, series_id, season_number)
 * → si l'user a déjà une ligne pour cette saison, on ne touche pas à sa note.
 * → si la saison n'existe que chez ORACLE (ou d'autres users), on crée la ligne.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/utils.php';
require_once __DIR__ . '/../functions/ratings_logic.php';
require_once __DIR__ . '/../functions/series_aggregate_logic.php';
require_once __DIR__ . '/../functions/notifications_logic.php';
require_once __DIR__ . '/../functions/badges.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => __('commun.non_connecte')]);
    exit;
}

$userId   = $_SESSION['user_id'];
$criteria = CRITERIA;

// ── Paramètres ────────────────────────────────────────────────────────────────
$seriesId = (int)($_POST['series_id'] ?? 0);

if (!$seriesId) {
    echo json_encode(['success' => false, 'message' => __('notation.id_serie_manquant')]);
    exit;
}
// Identifiant interne envoyé par la fiche : la série doit exister
if (!db_fetch_one('SELECT 1 FROM series WHERE id = ?', [$seriesId])) {
    echo json_encode(['success' => false, 'message' => __('notation.serie_introuvable')]);
    exit;
}

// ── Lecture du formulaire ─────────────────────────────────────────────────────
['scores' => $finalScores, 'filled' => $filledCount, 'like_score' => $likeScore, 'is_liked' => $isLiked,
 'weight' => $weight, 'prefs_json' => $prefsJson] = rating_form_read_or_exit($_POST, $criteria);

// ── Récupérer les saisons connues pour cette série ────────────────────────────
// On prend les season_number distincts présents dans season_ratings,
// peu importe le user (ORACLE ou autres).
$knownSeasons = db_fetch_all(
    'SELECT DISTINCT season_number FROM season_ratings WHERE series_id = ? ORDER BY season_number ASC',
    [$seriesId]
);

if (empty($knownSeasons)) {
    echo json_encode(['success' => false, 'message' => __('notation.aucune_saison_connue_serie_oracle')]);
    exit;
}

// Contexte temporel
[$slot, $period] = rating_time_context();

$scoresJson = json_encode($finalScores);
$insertedCount = 0;

try {
    db_begin();

    foreach ($knownSeasons as $row) {
        $seasonNumber = (int)$row['season_number'];

        // INSERT IGNORE : si l'user a déjà noté cette saison, on ne touche pas
        $result = db_execute(
            'INSERT IGNORE INTO season_ratings
                (user_id, series_id, season_number, scores, prefs, like_score, is_liked,
                 rating_weight, context_period, context_slot, rated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [$userId, $seriesId, $seasonNumber, $scoresJson, $prefsJson,
             $likeScore, $isLiked ? 1 : 0, $weight, $period, $slot]
        );

        // db_execute retourne le nombre de lignes affectées
        if ($result > 0) $insertedCount++;
    }

    // Recalcul de l'agrégat série pour cet user
    _recalc_series_aggregate($userId, $seriesId);

    // Mise à jour ADN série utilisateur
    update_user_series_dna($userId);

    // Mise à jour ADN collectif de la série
    update_series_dna($seriesId);

    // Stats agrégées sur la table series
    $mDna = db_fetch_all('SELECT variance FROM series_dna WHERE series_id = ?', [$seriesId]);
    $totalVar = 0;
    foreach ($mDna as $md) { $totalVar += (float)$md['variance']; }
    $polarization = count($mDna) > 0 ? round($totalVar / count($mDna), 2) : 0;

    $voteCount = (int)(db_fetch_one(
        'SELECT COUNT(DISTINCT user_id) as cnt FROM season_ratings WHERE series_id = ? AND scores IS NOT NULL',
        [$seriesId]
    )['cnt'] ?? 0);

    db_execute(
        'UPDATE series SET total_votes = ?, polarization_index = ? WHERE id = ?',
        [$voteCount, $polarization, $seriesId]
    );

    // Mise à jour exploration_rate utilisateur
    $totalRated = (int)(db_fetch_one(
        'SELECT (SELECT COUNT(*) FROM ratings WHERE user_id = ?)
              + (SELECT COUNT(DISTINCT series_id) FROM season_ratings WHERE user_id = ?)
         AS cnt',
        [$userId, $userId]
    )['cnt'] ?? 0);
    $explorationRate = $totalRated > 0 ? round(1 / (1 + log($totalRated)), 2) : 0.15;
    db_execute('UPDATE users SET exploration_rate = ? WHERE id = ?', [$explorationRate, $userId]);

    // Retour ADN pour le radar de mutation
    $userDnaRows = db_fetch_all(
        'SELECT criterio, avg_score FROM user_series_dna WHERE user_id = ?',
        [$userId]
    );
    $pDna = [];
    foreach ($userDnaRows as $ud) {
        $pDna[$ud['criterio']] = round($ud['avg_score'], 2);
    }

    db_commit();

} catch (Exception $e) {
    db_rollback();
    echo json_encode(['success' => false, 'message' => api_error_message($e)]);
    exit;
}

check_and_award_badges($userId);
try { refresh_user_backdrop($userId); } catch (\Throwable $ignored) {}

echo json_encode([
    'success'        => true,
    'dna'            => $pDna,
    'seasons_total'  => count($knownSeasons),
    'seasons_added'  => $insertedCount,
    'seasons_kept'   => count($knownSeasons) - $insertedCount,
]);