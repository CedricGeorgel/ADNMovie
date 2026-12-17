<?php
/**
 * API/KOFI_WEBHOOK.PHP
 * Adresse à donner à Ko-fi (Settings > API > Webhook URL) : https://adnmovie.fr/api/kofi_webhook.php
 *
 * Ko-fi envoie un POST (form-urlencoded) avec un champ `data` : le paiement en JSON, dont
 * verification_token, message_id, type, from_name, message, amount, currency, email.
 * Le jeton est comparé à KOFI_VERIFICATION_TOKEN (config/secrets.php). Traitement : functions/kofi.php.
 * Ko-fi attend une réponse 200 ; sans elle il renvoie le paiement plus tard (sans effet : message_id unique).
 *
 * Pas de session ici : c'est Ko-fi qui appelle, pas un navigateur.
 */
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/kofi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false]));
}

if (!defined('KOFI_VERIFICATION_TOKEN') || KOFI_VERIFICATION_TOKEN === '') {
    error_log('kofi_webhook : KOFI_VERIFICATION_TOKEN manquant dans config/secrets.php');
    http_response_code(503);
    exit(json_encode(['success' => false]));
}

$payment = json_decode((string)($_POST['data'] ?? ''), true);
if (!is_array($payment) || !hash_equals((string)KOFI_VERIFICATION_TOKEN, (string)($payment['verification_token'] ?? ''))) {
    http_response_code(403);
    exit(json_encode(['success' => false]));
}

try {
    $result = kofi_handle_payment($payment);
} catch (Throwable $e) {
    error_log('kofi_webhook : ' . $e->getMessage());
    http_response_code(500);   // Ko-fi réessaiera
    exit(json_encode(['success' => false]));
}

echo json_encode(['success' => true, 'status' => $result['status']]);
