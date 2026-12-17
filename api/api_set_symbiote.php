<?php
/**
 * API_SET_SYMBIOTE.PHP
 * Donne ou retire le statut Symbiote (membre qui soutient le projet, voir soutenir.php). Admin uniquement.
 * Indépendant du rôle : un Symbiote garde son rôle (spécimen, VIP, modérateur…).
 * Effets : points de séquence ×2 (functions/levels.php), port doré et mutagènes Aurum
 * (functions/mutations_logic.php), badge Symbiote sur le profil.
 * POST : target_id, symbiote (0|1)
 */
require_once 'auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/auth_role_helper.php';

header('Content-Type: application/json');

if (!has_role('admin')) {
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

$targetId = $_POST['target_id'] ?? '';
$value    = (int)($_POST['symbiote'] ?? 0) === 1 ? 1 : 0;

if (!$targetId || !db_fetch_one('SELECT id FROM users WHERE id = ?', [$targetId])) {
    echo json_encode(['success' => false, 'message' => 'Spécimen introuvable']);
    exit;
}

db_execute('UPDATE users SET is_symbiote = ? WHERE id = ?', [$value, $targetId]);

echo json_encode([
    'success'  => true,
    'symbiote' => (bool)$value,
    'message'  => $value ? 'Statut Symbiote attribué.' : 'Statut Symbiote retiré.',
]);
