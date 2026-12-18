<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * AUTH_HELPERS.PHP
 * Fonctions partagées entre api_login.php et api_google_login.php
 */

require_once __DIR__ . '/../functions/referral.php';
require_once __DIR__ . '/../functions/acquisition.php';

// ── Durée de session : 30 jours ───────────────────────────────
const SESSION_LIFETIME = 60 * 60 * 24 * 30; // 30 jours en secondes
// Le remember_token n'est renouvelé que s'il lui reste moins de 15 jours
const REMEMBER_RENEW_BELOW = 60 * 60 * 24 * 15;

/**
 * Vrai si le visiteur est en HTTPS. Derrière Cloudflare, Apache peut recevoir la requête
 * en http : le schéma réel du visiteur est alors dans X-Forwarded-Proto (cf. .htaccess).
 * Un client qui forgerait cet en-tête n'obtiendrait que des cookies Secure pour lui-même.
 */
function request_is_https(): bool {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') return true;
    // Derrière Cloudflare, X-Forwarded-Proto peut être réécrit par l'hébergeur : CF-Visitor garde le protocole du visiteur
    return str_contains(strtolower((string)($_SERVER['HTTP_CF_VISITOR'] ?? '')), '"scheme":"https"');
}

/**
 * Options communes des cookies de connexion (session et remember_token).
 * $expires : horodatage d'expiration (passé pour effacer le cookie).
 */
function auth_cookie_options(int $expires): array {
    return [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => request_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

/**
 * Protection CSRF : toute requête qui modifie l'état (hors GET/HEAD/OPTIONS) doit
 * venir de notre propre site. On compare l'en-tête Origin (ou à défaut Referer)
 * avec l'hôte de la requête. Les navigateurs envoient toujours Origin sur un POST
 * cross-site ; une requête sans Origin ni Referer n'est pas un navigateur piégé
 * par une page tierce (curl, cron…) et reste acceptée.
 */
function enforce_same_origin(): void {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) return;

    $source = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    if ($source === '') return;

    $parts = parse_url($source);
    $host  = strtolower((string)($parts['host'] ?? ''));
    if ($host !== '' && isset($parts['port'])) $host .= ':' . $parts['port'];

    $allowed = [strtolower((string)($_SERVER['HTTP_HOST'] ?? ''))];
    if (defined('SITE_URL')) {
        $siteHost = parse_url(SITE_URL, PHP_URL_HOST);
        if ($siteHost) $allowed[] = strtolower($siteHost);
    }

    if ($host !== '' && in_array($host, $allowed, true)) return;

    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => __('messages_serveur.origine_requete_non_autorisee')]);
    exit;
}

/**
 * Message d'erreur sûr à renvoyer au client. Journalise toujours le détail.
 * Les erreurs techniques (PDO, Error PHP) sont masquées ; les exceptions
 * « métier » lancées volontairement (new Exception('Accès refusé')) restent visibles.
 */
function api_error_message(Throwable $e, string $fallback = 'Une erreur est survenue. Veuillez réessayer dans un instant.'): string {
    error_log(get_class($e) . ' : ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    if ($e instanceof PDOException || $e instanceof Error || $e instanceof ErrorException) {
        return $fallback;
    }
    return $e->getMessage();
}

/**
 * Configure et démarre une session longue durée.
 * Si la session est vide mais qu'un remember_token valide existe, restaure la session.
 */
function start_persistent_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    enforce_same_origin();

    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);

    $savePath = __DIR__ . '/../sessions_data';
    if (!is_dir($savePath)) mkdir($savePath, 0700, true);
    $htaccess = $savePath . '/.htaccess';
    if (!file_exists($htaccess)) file_put_contents($htaccess, "Deny from all\n");
    session_save_path($savePath);

    $cookie = auth_cookie_options(0);
    unset($cookie['expires']);
    session_set_cookie_params(['lifetime' => SESSION_LIFETIME] + $cookie);

    session_start();

    if (!isset($_SESSION['user_id'])) {
        // Session vide : tente de restaurer depuis le remember_token cookie
        restore_session_from_token();
    }

    ref_capture();   // lien de parrainage (?r=) d'un visiteur non connecté
    acq_capture();   // d'où il vient (?src=, ou site de provenance), pour l'onglet Indicateurs de l'admin
}

/**
 * OAuth : génère un `state` aléatoire lié à la session (anti login-CSRF).
 */
function oauth_state_issue(string $provider): string {
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state_' . $provider] = $state;
    return $state;
}

/**
 * OAuth : vérifie le `state` renvoyé par le fournisseur. À usage unique.
 */
function oauth_state_check(string $provider): bool {
    $key      = 'oauth_state_' . $provider;
    $expected = $_SESSION[$key] ?? '';
    unset($_SESSION[$key]);
    $got = $_GET['state'] ?? '';
    return is_string($expected) && $expected !== '' && is_string($got) && hash_equals($expected, $got);
}

/**
 * Génère un token persistant, le stocke en DB et pose le cookie.
 * Appelé juste après le login.
 */
function set_remember_token(string $userId): void {
    if (!function_exists('db_execute')) {
        require_once __DIR__ . '/../functions/core_db.php';
    }

    $token     = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expires   = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);

    // Supprime les anciens tokens de cet utilisateur et les tokens expirés
    db_execute(
        'DELETE FROM remember_tokens WHERE user_id = ? OR expires_at < NOW()',
        [$userId]
    );
    db_execute(
        'INSERT INTO remember_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
        [$userId, $tokenHash, $expires]
    );

    setcookie('remember_token', $token, auth_cookie_options(time() + SESSION_LIFETIME));
}

/**
 * Si un remember_token valide est présent dans les cookies, restaure la session.
 * Renouvelle le token seulement si l'expiration approche (< 15 jours restants)
 * pour éviter les race conditions avec les requêtes AJAX concurrentes.
 */
function restore_session_from_token(): void {
    $token = $_COOKIE['remember_token'] ?? '';
    if (empty($token)) return;

    if (!function_exists('db_fetch_one')) {
        require_once __DIR__ . '/../functions/core_db.php';
    }

    $row = db_fetch_one(
        'SELECT user_id, expires_at FROM remember_tokens WHERE token_hash = ? AND expires_at > NOW()',
        [hash('sha256', $token)]
    );

    if (!$row) {
        // Token inconnu ou expiré — on ne touche pas au cookie ici pour éviter
        // d'effacer un token valide posé par une requête concurrente (race condition)
        return;
    }

    $_SESSION['user_id'] = $row['user_id'];

    // Renouvelle le cookie de session
    setcookie(session_name(), session_id(), auth_cookie_options(time() + SESSION_LIFETIME));

    // Renouvelle le remember_token seulement si expiration < 15 jours
    // (évite la race condition : on ne détruit pas le token actif entre deux requêtes)
    $remaining = strtotime($row['expires_at']) - time();
    if ($remaining < REMEMBER_RENEW_BELOW) {
        set_remember_token($row['user_id']);
    }
}

/**
 * Supprime le remember token de la DB et du cookie.
 * Appelé lors du logout.
 */
function clear_remember_token(): void {
    $token = $_COOKIE['remember_token'] ?? '';
    if (!empty($token)) {
        if (!function_exists('db_execute')) {
            require_once __DIR__ . '/../functions/core_db.php';
        }
        db_execute(
            'DELETE FROM remember_tokens WHERE token_hash = ?',
            [hash('sha256', $token)]
        );
        setcookie('remember_token', '', auth_cookie_options(time() - 3600));
    }
}

/**
 * Télécharge et stocke localement l'avatar depuis une URL distante.
 */
function upsert_avatar_from_url(string $uid, ?string $remoteUrl): string {
    $fallback = 'assets/avatars/default-avatar.png';
    if (!$remoteUrl) return $fallback;

    $urlPath = parse_url($remoteUrl, PHP_URL_PATH);
    $ext     = strtolower(pathinfo($urlPath, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) $ext = 'png';

    $avatarDir     = __DIR__ . '/../assets/avatars/';
    $fullLocalPath = $avatarDir . $uid . '.' . $ext;

    if (!is_dir($avatarDir)) mkdir($avatarDir, 0775, true);

    foreach (['png', 'jpg', 'jpeg', 'gif', 'webp'] as $oldExt) {
        if ($oldExt !== $ext && file_exists($avatarDir . $uid . '.' . $oldExt)) {
            unlink($avatarDir . $uid . '.' . $oldExt);
        }
    }

    $ch = curl_init($remoteUrl);
    $fp = fopen($fullLocalPath, 'wb');
    curl_setopt_array($ch, [
        CURLOPT_FILE           => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'ADNMovie-App/2.0',
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    curl_exec($ch);
    $error    = curl_errno($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fp);

    if (!$error && $httpCode === 200 && file_exists($fullLocalPath) && filesize($fullLocalPath) > 1024) {
        $imageData = file_get_contents($fullLocalPath);
        if (@imagecreatefromstring($imageData) === false) {
            unlink($fullLocalPath);
            return $fallback;
        }
        return 'assets/avatars/' . $uid . '.' . $ext;
    }

    if (file_exists($fullLocalPath)) unlink($fullLocalPath);
    return $fallback;
}

/**
 * Crée ou met à jour un utilisateur en BDD.
 * Retourne true si l'utilisateur était absent depuis plus de 30 jours.
 */
function upsert_user(string $uid, string $username, ?string $email, string $avatar, string $provider): bool {
    $existing    = db_fetch_one('SELECT last_login FROM users WHERE id = ?', [$uid]);
    $wasInactive = $existing !== null
        && !empty($existing['last_login'])
        && strtotime($existing['last_login']) < strtotime('-30 days');

    db_execute(
        'INSERT INTO users (id, username, email, avatar, provider, created_at, last_login)
         VALUES (?, ?, ?, ?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE
             avatar     = VALUES(avatar),
             last_login = NOW(),
             username   = IF(username = "" OR username IS NULL, VALUES(username), username),
             email      = COALESCE(VALUES(email), email)',
        [$uid, $username, $email, $avatar, $provider]
    );

    if ($existing === null) {   // nouveau compte
        ref_attach($uid);   // parrain éventuel (functions/referral.php)
        acq_attach($uid);   // source de l'inscription (functions/acquisition.php)
    }

    return $wasInactive;
}