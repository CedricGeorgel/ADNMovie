<?php
/**
 * API_KOFI_RESOLVE.PHP
 * Règle un paiement Ko-fi que le webhook n'a pas su rattacher (widget « Soutiens Ko-fi » de l'admin).
 * Admin uniquement. Logique : functions/kofi.php (kofi_resolve).
 * POST : id, action (assign|ignore), username (pour assign)
 */
require_once 'auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/auth_role_helper.php';
require_once __DIR__ . '/../functions/kofi.php';

header('Content-Type: application/json');

if (!has_role('admin')) {
    exit(json_encode(['success' => false, 'message' => 'Accès refusé']));
}

$id       = (int)($_POST['id'] ?? 0);
$action   = $_POST['action'] ?? '';
$username = trim((string)($_POST['username'] ?? ''));

if ($action === 'assign' && $username === '') {
    exit(json_encode(['success' => false, 'message' => 'Indique le pseudo du Spécimen.']));
}
if (!in_array($action, ['assign', 'ignore'], true)) {
    exit(json_encode(['success' => false, 'message' => 'Action inconnue.']));
}

$error = kofi_resolve($id, $action === 'assign' ? $username : null);

echo json_encode($error === null
    ? ['success' => true, 'message' => $action === 'assign' ? 'Statut Symbiote attribué.' : 'Paiement écarté.']
    : ['success' => false, 'message' => $error]);
