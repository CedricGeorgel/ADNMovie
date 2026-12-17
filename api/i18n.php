<?php
/**
 * Dictionnaire des textes utilisés par le JavaScript, et la fonction __() côté navigateur.
 * Chargé par i18n_head() dans le <head> de chaque page : /api/i18n.php?l=fr&v=<version>
 */
require_once __DIR__ . '/../functions/i18n.php';

$lang = in_array($_GET['l'] ?? '', I18N_LANGS, true) ? $_GET['l'] : I18N_DEFAULT;
$dict = i18n_dict($lang);
$keys = is_file(__DIR__ . '/../lang/js_keys.php') ? (require __DIR__ . '/../lang/js_keys.php') : [];
$out = [];
foreach ($keys as $k) if (isset($dict[$k])) $out[$k] = $dict[$k];

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: public, max-age=31536000, immutable');
echo 'window.ADN_I18N=' . json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ";\n";
echo "window.ADN_LANG=" . json_encode($lang) . ";\n";
echo <<<'JS'
window.__ = function (k, v) {
    var s = Object.prototype.hasOwnProperty.call(window.ADN_I18N, k) ? window.ADN_I18N[k] : k;
    if (v) s = s.replace(/\{(\/?\w+)\}/g, function (m, n) { return Object.prototype.hasOwnProperty.call(v, n) ? String(v[n]) : m; });
    return s;
};
JS;
