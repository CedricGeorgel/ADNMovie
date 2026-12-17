<?php
require_once __DIR__ . '/../functions/i18n.php';
require_once 'auth_helpers.php';
start_persistent_session();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => __('commun.non_connecte')]);
    exit;
}

$userId = $_SESSION['user_id'];
$type   = $_POST['type'] ?? ''; // algo_movies | algo_series

switch ($type) {
    case 'algo_movies':
        // recommendation_feedback : movie_id > 0 = films
        $count = (int)(db_fetch_one(
            "SELECT COUNT(*) AS n FROM recommendation_feedback WHERE user_id = ? AND movie_id > 0 AND outcome = 'skipped'",
            [$userId]
        )['n'] ?? 0);
        // Rendus à nouveau proposables, puis recalcul des résonances (avant : réactivés EN PLUS
        // des 6 résonances en cours → plus de 6 cartes, ordre incohérent)
        db_execute(
            "UPDATE recommendation_feedback SET outcome = 'pending', outcome_at = NULL, is_active = 0
             WHERE user_id = ? AND movie_id > 0 AND outcome = 'skipped'",
            [$userId]
        );
        db_execute(
            "UPDATE recommendation_feedback SET is_active = 0 WHERE user_id = ? AND movie_id > 0 AND is_active = 1",
            [$userId]
        );
        echo json_encode(['success' => true, 'reset' => $count]);
        break;

    case 'algo_series':
        // recommendation_feedback : movie_id < 0 = séries
        $count = (int)(db_fetch_one(
            "SELECT COUNT(*) AS n FROM recommendation_feedback WHERE user_id = ? AND movie_id < 0 AND outcome = 'skipped'",
            [$userId]
        )['n'] ?? 0);
        // Rendus à nouveau proposables, puis recalcul des résonances (avant : réactivés EN PLUS
        // des 6 résonances en cours → plus de 6 cartes, ordre incohérent)
        db_execute(
            "UPDATE recommendation_feedback SET outcome = 'pending', outcome_at = NULL, is_active = 0
             WHERE user_id = ? AND movie_id < 0 AND outcome = 'skipped'",
            [$userId]
        );
        db_execute(
            "UPDATE recommendation_feedback SET is_active = 0 WHERE user_id = ? AND movie_id < 0 AND is_active = 1",
            [$userId]
        );
        echo json_encode(['success' => true, 'reset' => $count]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => __('commun.type_invalide')]);
}
