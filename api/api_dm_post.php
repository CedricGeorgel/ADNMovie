<?php
require_once __DIR__ . '/../functions/i18n.php';
require_once __DIR__ . '/../config/features.php';
require_feature('dm');
/**
 * API_DM_POST.PHP
 * Envoie un message direct à un ami.
 *
 * POST {to: userId, message: text}
 * Returns : {success: bool}
 */

require_once 'auth_helpers.php';
start_persistent_session();
header('Content-Type: application/json');
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/utils.php';
require_once __DIR__ . '/../functions/friends_logic.php';
require_once __DIR__ . '/../functions/moderation.php';

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    echo json_encode(['success' => false, 'error' => __('commun.non_connecte')]);
    exit;
}

$toId      = trim($_POST['to'] ?? '');
$text      = trim($_POST['message'] ?? '');
$replyToId = (int)($_POST['reply_to_id'] ?? 0) ?: null;

if (!$toId || empty($text) || $toId === $userId) {
    echo json_encode(['success' => false, 'error' => __('commun.parametres_invalides')]);
    exit;
}

// Vérifie que les deux utilisateurs sont amis (statut accepté)
$status = get_friendship_status($userId, $toId);
if ($status !== 'accepted') {
    echo json_encode(['success' => false, 'error' => __('messages.devez_etre_amis_envoyer_message')]);
    exit;
}

$text      = censor_content($text)['content'];
$encrypted = chat_encrypt($text);

if ($replyToId) {
    $ref = db_fetch_one('SELECT id FROM direct_messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)', [$replyToId, $userId, $userId]);
    if (!$ref) $replyToId = null;
}

db_execute(
    "INSERT INTO direct_messages (sender_id, receiver_id, body, reply_to_id, is_read, sent_at)
     VALUES (?, ?, ?, ?, 0, NOW())",
    [$userId, $toId, $encrypted, $replyToId]
);

try {
    require_once __DIR__ . '/../functions/push_logic.php';
    $sender = db_fetch_one('SELECT username FROM users WHERE id = ?', [$userId]);
    $name   = $sender['username'] ?? __('commun.quelqu_un');
    send_push_to_user($toId, 'ADN Movie', __('messages.envoye_message', ['name' => $name]), "chat.php?with={$userId}");
} catch (Throwable) {}

echo json_encode(['success' => true]);
