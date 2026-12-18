<?php
/**
 * I18N.PHP : textes de l'interface dans la langue du visiteur.
 *
 * Les textes sont rangés par écran dans lang/fr.php (référence) et lang/<langue>.php (mêmes clés).
 * Une clé absente d'une traduction retombe sur le français.
 *
 *   __('section.cle', ['nom' => $valeur])  texte brut (code PHP, texte avec balises de mise en forme)
 *   _h('section.cle', ['nom' => $valeur])  texte échappé pour le HTML ; les valeurs {nom} sont insérées
 *                                          telles quelles (à échapper avant, comme avant le branchement)
 *
 * Côté JavaScript, i18n_head() charge api/i18n.php, qui définit la même fonction __('section.cle', {nom: valeur}).
 *
 * Langue : cookie adn_lang, posé par ?lang=fr|en sur n'importe quelle page. Français par défaut.
 */

const I18N_LANGS   = ['fr', 'en'];
const I18N_DEFAULT = 'fr';
const I18N_COOKIE  = 'adn_lang';

/** Langue de la requête en cours. */
function i18n_lang(): string {
    static $lang = null;
    if ($lang !== null) return $lang;
    $asked = $_GET['lang'] ?? null;
    if (is_string($asked) && in_array($asked, I18N_LANGS, true)) {
        if (!headers_sent()) {
            setcookie(I18N_COOKIE, $asked, [
                'expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true,
                'secure' => function_exists('request_is_https') ? request_is_https()
                    : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
                       || str_contains(strtolower((string)($_SERVER['HTTP_CF_VISITOR'] ?? '')), '"scheme":"https"')),
            ]);
        }
        $_COOKIE[I18N_COOKIE] = $asked;
    }
    // Ordre : ?lang= (retenu en cookie), puis le cookie, puis la langue du navigateur, puis le français
    $c = $_COOKIE[I18N_COOKIE] ?? i18n_browser_lang($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    $lang = (is_string($c) && in_array($c, I18N_LANGS, true) && is_file(__DIR__ . "/../lang/$c.php")) ? $c : I18N_DEFAULT;
    return $lang;
}

/**
 * Langue tirée de l'en-tête Accept-Language du navigateur.
 * Pas d'en-tête (robots, aperçus de liens) : français. Le français demandé au moins autant que l'anglais : français.
 * Ni français ni anglais demandés (navigateur allemand, espagnol…) : anglais, plus lisible pour un visiteur étranger.
 */
function i18n_browser_lang(string $header): string {
    if (trim($header) === '') return I18N_DEFAULT;
    $best = [];   // langue => préférence la plus haute (q)
    foreach (explode(',', $header) as $i => $part) {
        $bits = explode(';', trim($part));
        $code = strtolower(substr(trim($bits[0]), 0, 2));
        if ($code === '' || $code === '*') continue;
        $q = 1.0;
        foreach (array_slice($bits, 1) as $b) if (preg_match('/^\s*q\s*=\s*([0-9.]+)/', $b, $m)) $q = (float)$m[1];
        if ($q <= 0) continue;
        $q -= $i * 0.0001;   // à préférence égale, l'ordre de l'en-tête départage
        $best[$code] = max($best[$code] ?? 0, $q);
    }
    $fr = $best['fr'] ?? 0; $en = $best['en'] ?? 0;
    if ($fr > 0 && $fr >= $en) return 'fr';
    if ($en > 0) return 'en';
    return $best ? 'en' : I18N_DEFAULT;
}

/** Dictionnaire à plat (« section.cle » => texte) d'une langue, complété par le français. */
function i18n_dict(?string $lang = null): array {
    static $cache = [];
    $lang = $lang ?? i18n_lang();
    if (isset($cache[$lang])) return $cache[$lang];
    $flat = function (string $l): array {
        $f = __DIR__ . "/../lang/$l.php";
        $d = is_file($f) ? (require $f) : [];
        $out = [];
        foreach ((array)$d as $sec => $keys) foreach ((array)$keys as $k => $v) $out["$sec.$k"] = (string)$v;
        return $out;
    };
    $dict = $flat(I18N_DEFAULT);
    if ($lang !== I18N_DEFAULT) $dict = array_replace($dict, array_filter($flat($lang), fn($v) => $v !== ''));
    return $cache[$lang] = $dict;
}

/** Remplit les {nom} d'un texte. */
function i18n_fill(string $s, array $vars): string {
    if (!$vars) return $s;
    $map = [];
    foreach ($vars as $k => $v) $map['{' . $k . '}'] = (string)$v;
    return strtr($s, $map);
}

/** Texte brut. */
function __(string $key, array $vars = []): string {
    $s = i18n_dict()[$key] ?? $key;
    return i18n_fill($s, $vars);
}

/** Texte échappé pour le HTML (les valeurs insérées ne sont pas ré-échappées). */
function _h(string $key, array $vars = []): string {
    $s = htmlspecialchars(i18n_dict()[$key] ?? $key, ENT_QUOTES, 'UTF-8');
    return i18n_fill($s, $vars);
}

/** Version des fichiers de langue (pour le cache du navigateur). */
function i18n_version(): string {
    $v = 0;
    foreach (glob(__DIR__ . '/../lang/*.php') ?: [] as $f) $v = max($v, (int)filemtime($f));
    return (string)$v;
}

/** Balise <script> du dictionnaire JavaScript, une seule fois par page (dans le <head>). */
function i18n_head(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    echo '<script src="/api/i18n.php?l=' . i18n_lang() . '&amp;v=' . i18n_version() . '"></script>';
}

/** Adresse de la page courante dans une autre langue (?lang=xx, le reste de l'adresse est gardé). */
function i18n_switch_url(string $lang): string {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = strtok($uri, '?');
    parse_str((string)parse_url($uri, PHP_URL_QUERY), $q);
    $q['lang'] = $lang;
    return $path . '?' . http_build_query($q);
}

/** Lien vers l'autre langue (pied de page) : « English » en français, « Français » en anglais. */
function i18n_switch_link(): string {
    $to = i18n_lang() === 'en' ? 'fr' : 'en';
    $label = $to === 'en' ? 'English' : 'Français';
    return '<a class="footer-no_hover" href="' . htmlspecialchars(i18n_switch_url($to), ENT_QUOTES) . '" hreflang="' . $to . '" lang="' . $to . '">' . $label . '</a>';
}

i18n_lang();   // pose le cookie tôt, avant toute sortie, si ?lang= est demandé
