<?php
/**
 * FUNCTIONS/REFERRAL.PHP
 * Parrainage, discret : rien ne l'annonce sur le site, comme le niveau de séquence.
 *
 * 1. Chaque membre a un code (users.ref_code, créé à la première demande), ajouté en `?r=` aux liens
 *    qu'il partage (« Partager cette séquence », bouton de partage du profil).
 * 2. Un visiteur non connecté qui arrive avec `?r=` garde ce code REF_COOKIE_DAYS jours dans un cookie
 *    (premier lien suivi = parrain, il n'est pas remplacé par un lien suivant).
 * 3. À la création de son compte (api/auth_helpers.php, upsert_user), le parrain est noté dans
 *    users.referred_by, une seule fois. Les comptes existants ne sont jamais rattachés.
 * 4. Les points du parrain se recalculent dans functions/levels.php : +5 quand le filleul note pour la
 *    première fois, +15 de plus à sa 10e note (Séquenceur). Pas de plafond.
 */

const REF_COOKIE      = 'adn_ref';
const REF_COOKIE_DAYS = 30;
const REF_CODE_RE     = '/^[a-z0-9]{6,16}$/';

/** Code de parrainage du membre, créé au besoin. Chaîne vide si la base n'est pas prête (avant le bootstrap v10). */
function ref_code_for(string $userId): string {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    require_once __DIR__ . '/core_db.php';
    try {
        $code = (string)(db_fetch_one('SELECT ref_code FROM users WHERE id = ?', [$userId])['ref_code'] ?? '');
        for ($try = 0; $code === '' && $try < 5; $try++) {
            $candidate = substr(base_convert(bin2hex(random_bytes(6)), 16, 36), 0, 8);
            if (strlen($candidate) < 6) continue;
            try {
                db_execute('UPDATE users SET ref_code = ? WHERE id = ? AND ref_code IS NULL', [$candidate, $userId]);
            } catch (Throwable $e) {
                continue;   // code déjà pris (index unique) : on en tire un autre
            }
            $code = (string)(db_fetch_one('SELECT ref_code FROM users WHERE id = ?', [$userId])['ref_code'] ?? '');
        }
        return $cache[$userId] = $code;
    } catch (Throwable $e) {
        return $cache[$userId] = '';
    }
}

/**
 * Garde le code `?r=` d'un visiteur non connecté (appelé au démarrage de la session, sans base).
 * Un cookie déjà posé n'est pas remplacé.
 */
function ref_capture(): void {
    $code = strtolower((string)($_GET['r'] ?? ''));
    if ($code === '' || !preg_match(REF_CODE_RE, $code)) return;
    if (!empty($_SESSION['user_id']) || !empty($_COOKIE[REF_COOKIE]) || headers_sent()) return;
    setcookie(REF_COOKIE, $code, auth_cookie_options(time() + REF_COOKIE_DAYS * 86400));
    $_COOKIE[REF_COOKIE] = $code;
}

/** Rattache un compte qui vient d'être créé à son parrain (cookie), puis efface le cookie. Sans échec. */
function ref_attach(string $newUserId): void {
    $code = strtolower((string)($_COOKIE[REF_COOKIE] ?? ''));
    if ($code === '') return;
    if (!headers_sent()) setcookie(REF_COOKIE, '', auth_cookie_options(time() - 3600));
    unset($_COOKIE[REF_COOKIE]);
    if (!preg_match(REF_CODE_RE, $code)) return;
    try {
        require_once __DIR__ . '/core_db.php';
        $sponsor = db_fetch_one('SELECT id FROM users WHERE ref_code = ?', [$code])['id'] ?? null;
        if ($sponsor === null || $sponsor === $newUserId) return;
        db_execute('UPDATE users SET referred_by = ? WHERE id = ? AND referred_by IS NULL', [$sponsor, $newUserId]);
    } catch (Throwable $e) {
        error_log('ref_attach : ' . $e->getMessage());
    }
}
