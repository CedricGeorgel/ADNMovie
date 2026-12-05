<?php
/**
 * API_RESTORE_SESSION.PHP
 * Restaure la session depuis un token stocké en localStorage (fallback iOS PWA).
 * POST _pwa_token=<raw token>
 */
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once __DIR__ . '/../api/auth_helpers.php';
require_once __DIR__ . '/../functions/core_db.php';

start_persistent_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

// Session déjà active, rien à faire
if (isset($_SESSION['user_id'])) {
    echo json_encode(['success' => true]);
    exit;
}

$token = trim($_POST['_pwa_token'] ?? '');
if (strlen($token) < 10) {
    echo json_encode(['success' => false]);
    exit;
}

$row = db_fetch_one(
    'SELECT user_id, expires_at FROM remember_tokens WHERE token_hash = ? AND expires_at > NOW()',
    [hash('sha256', $token)]
);

if (!$row) {
    echo json_encode(['success' => false]);
    exit;
}

session_regenerate_id(true); // anti session-fixation, comme api_login / api_google_login
$_SESSION['user_id'] = $row['user_id'];

setcookie(session_name(), session_id(), auth_cookie_options(time() + SESSION_LIFETIME));

// Repose aussi le cookie remember_token si expiration < 15 jours
$remaining = strtotime($row['expires_at']) - time();
if ($remaining < REMEMBER_RENEW_BELOW) {
    set_remember_token($row['user_id']);
}

echo json_encode(['success' => true]);
