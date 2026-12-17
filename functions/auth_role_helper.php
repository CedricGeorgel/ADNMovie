<?php
require_once __DIR__ . '/i18n.php';
/**
 * FUNCTIONS/AUTH_ROLE_HELPER.PHP
 * Fonctions de vérification des rôles basées sur le champ `role` en BDD.
 *
 * Hiérarchie des rôles (du plus faible au plus fort) :
 *   user < moderator < admin < superadmin
 *
 * Usage :
 *   require_role('admin');           // Arrête avec 403 si pas admin+
 *   if (has_role('moderator')) ...   // Check booléen sans arrêter
 *   current_role()                   // Retourne le rôle actuel
 */

// Durée (secondes) pendant laquelle le rôle lu en BDD est réutilisé depuis la session.
const ROLE_CACHE_TTL = 300;

const ROLE_HIERARCHY =['user' => 0, 'vip' => 0, 'moderator' => 1, 'admin' => 2, 'superadmin' => 3];

// Configuration visuelle par rôle
const ROLE_CONFIG = [
    'user'       => ['label' => 'Spécimen',       'color' => '#A7C7E7', 'bg' => 'rgba(167,199,231,0.12)', 'border' => 'rgba(167,199,231,0.35)'],
    'vip'        => ['label' => 'VIP',            'color' => '#f0c27f', 'bg' => 'rgba(240,194,127,0.12)', 'border' => 'rgba(240,194,127,0.35)'],
    'moderator'  => ['label' => 'Modérateur',     'color' => '#6ee7b7', 'bg' => 'rgba(110,231,183,0.12)', 'border' => 'rgba(110,231,183,0.35)'],
    'admin'      => ['label' => 'Administrateur', 'color' => '#f87171', 'bg' => 'rgba(248,113,113,0.12)', 'border' => 'rgba(248,113,113,0.35)'],
    'superadmin' => ['label' => 'Administrateur', 'color' => '#f87171', 'bg' => 'rgba(248,113,113,0.12)', 'border' => 'rgba(248,113,113,0.35)'],
];

/**
 * Retourne le rôle de l'utilisateur connecté.
 */
function current_role(): string {
    if (!isset($_SESSION['user_id'])) return 'guest';

    // Cache court : la session dure 30 jours, un rôle retiré (ou un compte supprimé)
    // doit cesser de donner accès rapidement, pas à l'expiration de la session.
    if (isset($_SESSION['user_role'], $_SESSION['user_role_at'])
        && time() - (int)$_SESSION['user_role_at'] < ROLE_CACHE_TTL) {
        return $_SESSION['user_role'];
    }

    $row = db_fetch_one('SELECT role FROM users WHERE id = ?', [$_SESSION['user_id']]);
    $role = $row['role'] ?? 'user';

    $_SESSION['user_role']    = $role;
    $_SESSION['user_role_at'] = time();
    return $role;
}

/**
 * Vérifie si l'utilisateur connecté a au moins le rôle demandé.
 */
function has_role(string $minRole): bool {
    $current      = current_role();
    $currentLevel  = ROLE_HIERARCHY[$current]  ?? 0;
    $requiredLevel = ROLE_HIERARCHY[$minRole]   ?? 0;
    return $currentLevel >= $requiredLevel;
}

/**
 * Exige un rôle minimum. Logue la tentative et arrête avec 403 si insuffisant.
 */
function require_role(string $minRole): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php'); exit;
    }
    if (!has_role($minRole)) {
        _log_access_attempt($minRole);
        http_response_code(403);
        die(('<div style="font-family:monospace;background:#0a0a0f;color:#f87171;padding:60px;text-align:center;">
            <h2>' . _h('commun.acces_refuse') . '</h2>
            <p style="color:#64748b;">' . _h('commun.role_requis') . ' ') . htmlspecialchars($minRole) . ('</p>
            <a href="index.php" style="color:#A7C7E7;">' . _h('commun.retour') . '</a>
        </div>'));
    }
}

/**
 * Vérifie si l'utilisateur a accès aux fonctionnalités VIP (vip, moderator, admin, superadmin).
 */
function has_vip_access(): bool {
    return in_array(current_role(), ['vip', 'moderator', 'admin', 'superadmin'], true);
}

/**
 * Invalide le cache du rôle en session.
 * À appeler après un changement de rôle en BDD.
 */
function invalidate_role_cache(): void {
    unset($_SESSION['user_role'], $_SESSION['user_role_at']);
}

/**
 * Retourne le HTML du badge de rôle (Spécimen / Modérateur / Administrateur).
 */
function render_role_badge(string $role): string {
    $cfg = ROLE_CONFIG[$role] ?? ROLE_CONFIG['user'];
    return '<span style="background:' . $cfg['bg'] . ';color:' . $cfg['color'] . ';border:1px solid ' . $cfg['border'] . ';padding:4px 10px;border-radius:6px;font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;">'
         . htmlspecialchars(['user' => __('commun.specimen'), 'moderator' => __('commun.moderateur'), 'admin' => __('commun.administrateur'), 'superadmin' => __('commun.administrateur')][$role] ?? $cfg['label'])
         . '</span>';
}

/**
 * Le membre est-il Symbiote (il soutient le projet, voir soutenir.php) ? Indépendant du rôle.
 * Sans échec : colonne absente (avant le bootstrap v10) → false.
 */
function user_is_symbiote(string $userId): bool {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    try {
        $r = db_fetch_one('SELECT is_symbiote FROM users WHERE id = ?', [$userId]);
        return $cache[$userId] = !empty($r['is_symbiote']);
    } catch (Throwable $e) {
        return $cache[$userId] = false;
    }
}

/** Badge doré « Symbiote », affiché à côté du badge de rôle. Vide si le membre n'est pas Symbiote. */
function render_symbiote_badge(?array $user): string {
    if (empty($user['is_symbiote'])) return '';
    return (' <span title="' . _h('commun.soutient_projet') . '" style="background:rgba(240,194,127,0.12);color:#f0c27f;border:1px solid rgba(240,194,127,0.35);padding:4px 10px;border-radius:6px;font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;">' . _h('commun.symbiote') . '</span>');
}

/**
 * Retourne le HTML du bouclier de rôle (admin/modérateur) à afficher inline.
 * Vide pour les utilisateurs simples.
 */
function role_shield_html(string $role): string {
    if ($role === 'admin' || $role === 'superadmin') {
        return ('<span title="' . _h('commun.administrateur') . '" style="color:#f87171;font-size:0.75em;margin-left:4px;line-height:1;vertical-align:middle;">🛡</span>');
    }
    if ($role === 'moderator') {
        return ('<span title="' . _h('commun.moderateur') . '" style="color:#6ee7b7;font-size:0.75em;margin-left:4px;line-height:1;vertical-align:middle;">🛡</span>');
    }
    return '';
}

/**
 * Logue une tentative d'accès non autorisée d'un utilisateur connecté.
 */
function _log_access_attempt(string $requiredRole): void {
    if (!function_exists('db_execute') || !function_exists('db_fetch_all')) return;
    $userId = $_SESSION['user_id'] ?? null;
    $page   = basename($_SERVER['SCRIPT_NAME'] ?? 'inconnu');
    $ip     = $_SERVER['REMOTE_ADDR'] ?? null;
    try {
        db_execute(
            'INSERT INTO access_attempts (user_id, page, required_role, ip, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$userId, $page, $requiredRole, $ip]
        );
        // Notification aux admins
        $admins = db_fetch_all("SELECT id FROM users WHERE role IN ('admin','superadmin')");
        foreach ($admins as $admin) {
            if ($admin['id'] === $userId) continue;
            db_execute(
                "INSERT INTO notifications (user_id, type, source_id, title, link, is_read, created_at)
                 VALUES (?, 'report', ?, ?, 'admin.php', 0, NOW())",
                [$admin['id'], $page . '_' . time(), "⛔ Accès bloqué : {$page} (rôle requis : {$requiredRole})"]
            );
        }
    } catch (\Throwable $e) {
        error_log('access_attempt log failed: ' . $e->getMessage());
    }
}
