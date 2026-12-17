<?php
/**
 * API_ADMIN_UNPURGE.PHP
 * Annule la purge CAS9 d'un ADN (widget « Purges CAS9 » de l'admin) : les notes d'avant la purge
 * comptent de nouveau. Admin uniquement. Logique : functions/mutations_logic.php (mut_unpurge).
 * POST : target_id, media (film|serie)
 */
require_once 'auth_helpers.php';
start_persistent_session();
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/auth_role_helper.php';
require_once __DIR__ . '/../functions/mutations_logic.php';

header('Content-Type: application/json');

if (!has_role('admin')) {
    exit(json_encode(['success' => false, 'message' => 'Accès refusé']));
}

$targetId = (string)($_POST['target_id'] ?? '');
$media    = (string)($_POST['media'] ?? '');

if ($targetId === '' || !db_fetch_one('SELECT id FROM users WHERE id = ?', [$targetId])) {
    exit(json_encode(['success' => false, 'message' => 'Spécimen introuvable.']));
}

$error = mut_unpurge($targetId, $media);

echo json_encode($error === null
    ? ['success' => true, 'message' => 'Purge annulée : l\'ADN ' . ($media === 'film' ? 'films' : 'séries') . ' retrouve toutes ses notes.']
    : ['success' => false, 'message' => $error]);
