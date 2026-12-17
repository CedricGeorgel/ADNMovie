<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * API_SKIP_RECO.PHP
 * Marque une recommandation comme "skippée" (Pas intéressé).
 * Déclenche un recalcul des recos au prochain chargement.
 */
require_once 'auth_helpers.php'; 
start_persistent_session();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => __('commun.non_connecte')]);
    exit;
}

$userId  = $_SESSION['user_id'];
$movieId = (int)($_POST['movie_id'] ?? 0);

if ($movieId === 0) {
    echo json_encode(['success' => false, 'message' => 'movie_id manquant']);
    exit;
}

// Upsert : la carte peut venir de la liste « abonnements », calculée à la volée et non mémorisée
$rows = db_execute(
    "INSERT INTO recommendation_feedback
         (user_id, movie_id, recommended_at, score_at_reco, is_exploration, slot_position, is_active, outcome, outcome_at)
     VALUES (?, ?, NOW(), 0, 0, 0, 0, 'skipped', NOW())
     ON DUPLICATE KEY UPDATE
         outcome    = IF(outcome IN ('pending', 'skipped'), 'skipped', outcome),
         outcome_at = IF(outcome = 'skipped', NOW(), outcome_at),
         is_active  = 0",
    [$userId, $movieId]
);

echo json_encode(['success' => true, 'skipped' => $rows > 0]);