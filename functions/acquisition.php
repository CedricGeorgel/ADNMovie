<?php
/**
 * FUNCTIONS/ACQUISITION.PHP
 * D'où viennent les nouveaux membres (onglet « Indicateurs » de l'admin, admin_kpi.php).
 *
 * 1. Un visiteur non connecté garde sa source ACQ_COOKIE_DAYS jours dans un cookie, la première vue
 *    seulement (un lien suivi ensuite ne la remplace pas) :
 *      - `?src=reddit` (ou `?utm_source=`) dans le lien : à mettre sur les liens publiés soi-même ;
 *      - sinon le site d'où il arrive (reddit.com, google.com, t.co…), lu dans le Referer ;
 *      - sinon rien : il sera compté « direct ».
 * 2. À la création de son compte (api/auth_helpers.php, upsert_user), la source est notée dans
 *    users.signup_src, une seule fois. NULL = compte créé avant le suivi (bootstrap v12).
 * Pas de donnée personnelle : un nom de site ou d'étiquette, rien d'autre.
 */

const ACQ_COOKIE      = 'adn_src';
const ACQ_COOKIE_DAYS = 30;
const ACQ_SRC_RE      = '/^[a-z0-9][a-z0-9._-]{0,47}$/';
const ACQ_DIRECT      = 'direct';
// Pages de connexion : jamais une source (le retour d'une connexion Google n'est pas une arrivée)
const ACQ_IGNORED_HOSTS = ['accounts.google.com', 'accounts.youtube.com', 'appleid.apple.com', 'discord.com', 'github.com'];

/** Nom de site lisible depuis une URL de provenance, ou '' (même site, connexion, illisible). */
function acq_host(string $referer): string {
    $host = strtolower((string)parse_url($referer, PHP_URL_HOST));
    if ($host === '') return '';
    $host = preg_replace('/^(www|m|l|lm|old|mobile)\./', '', $host);
    $own  = strtolower(preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    $own  = preg_replace('/:\d+$/', '', $own);
    if ($own !== '' && ($host === $own || str_ends_with($host, '.' . $own))) return '';
    if (in_array($host, ACQ_IGNORED_HOSTS, true)) return '';
    // Familles de sites regroupées : google.fr, google.com… → google
    if (preg_match('/(^|\.)google\.[a-z.]+$/', $host)) return 'google';
    if (preg_match('/(^|\.)bing\.com$/', $host))         return 'bing';
    if (preg_match('/(^|\.)duckduckgo\.com$/', $host))   return 'duckduckgo';
    if (preg_match('/(^|\.)(facebook|fb)\.com$/', $host)) return 'facebook';
    if (preg_match('/(^|\.)instagram\.com$/', $host))    return 'instagram';
    if (preg_match('/(^|\.)reddit\.com$/', $host))       return 'reddit';
    if (in_array($host, ['t.co', 'x.com', 'twitter.com'], true)) return 'x';
    if (preg_match('/(^|\.)tiktok\.com$/', $host))       return 'tiktok';
    if (preg_match('/(^|\.)youtube\.com$/', $host) || $host === 'youtu.be') return 'youtube';
    if (preg_match('/(^|\.)discord(app)?\.(com|gg)$/', $host)) return 'discord';
    return preg_match(ACQ_SRC_RE, $host) ? $host : '';
}

/** Garde la source d'un visiteur non connecté (appelé au démarrage de la session, sans base). */
function acq_capture(): void {
    if (!empty($_SESSION['user_id']) || !empty($_COOKIE[ACQ_COOKIE]) || headers_sent()) return;
    $src = strtolower(trim((string)($_GET['src'] ?? $_GET['utm_source'] ?? '')));
    if ($src === '' || !preg_match(ACQ_SRC_RE, $src)) $src = acq_host((string)($_SERVER['HTTP_REFERER'] ?? ''));
    if ($src === '') return;
    setcookie(ACQ_COOKIE, $src, auth_cookie_options(time() + ACQ_COOKIE_DAYS * 86400));
    $_COOKIE[ACQ_COOKIE] = $src;
}

/** Note la source d'un compte qui vient d'être créé (ou « direct »), puis efface le cookie. Sans échec. */
function acq_attach(string $newUserId): void {
    $src = strtolower((string)($_COOKIE[ACQ_COOKIE] ?? ''));
    if ($src !== '') {
        if (!headers_sent()) setcookie(ACQ_COOKIE, '', auth_cookie_options(time() - 3600));
        unset($_COOKIE[ACQ_COOKIE]);
    }
    if ($src === '' || !preg_match(ACQ_SRC_RE, $src)) $src = ACQ_DIRECT;
    try {
        require_once __DIR__ . '/core_db.php';
        db_execute('UPDATE users SET signup_src = ? WHERE id = ? AND signup_src IS NULL', [$src, $newUserId]);
    } catch (Throwable $e) {
        error_log('acq_attach : ' . $e->getMessage());
    }
}
