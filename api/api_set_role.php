<?php
/**
 * API_SET_ROLE.PHP
 * Modifie le rôle d'un utilisateur (admin uniquement).
 * Le rôle admin (nommer ou rétrograder) est réservé au superadmin.
 * POST : target_id, role (user|vip|moderator|admin)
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
$newRole  = $_POST['role']      ?? '';

$allowedRoles = ['user', 'vip', 'moderator', 'admin'];
if (!$targetId || !in_array($newRole, $allowedRoles, true)) {
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
    exit;
}

$target = db_fetch_one('SELECT id, role FROM users WHERE id = ?', [$targetId]);
if (!$target) {
    echo json_encode(['success' => false, 'message' => 'Spécimen introuvable']);
    exit;
}

if ($target['role'] === 'superadmin') {
    echo json_encode(['success' => false, 'message' => 'Le rôle superadmin ne peut pas être modifié ici.']);
    exit;
}

// Nommer un administrateur, ou changer le rôle d'un administrateur : réservé au superadmin.
if (($newRole === 'admin' || $target['role'] === 'admin') && !has_role('superadmin')) {
    echo json_encode(['success' => false, 'message' => 'Seul le superadmin peut nommer ou rétrograder un administrateur.']);
    exit;
}

db_execute('UPDATE users SET role = ? WHERE id = ?', [$newRole, $targetId]);

echo json_encode([
    'success' => true,
    'message' => 'Rôle mis à jour.',
    'role'    => $newRole,
]);
