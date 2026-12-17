<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * API_MUTATIONS.PHP — Laboratoire de mutation (voir functions/mutations_logic.php).
 * GET                          → état complet
 * POST JSON { action: ... }    → action puis état complet
 *   set       media, slot, id, params    pose un mutagène (ou une dose de purge)
 *   clear     media, slot                retire un mutagène
 *   reset                                 vide les ports (le délai de 24 h continue)
 *   apply                                 applique les côtés prêts pour 24 h
 *   purge     media                       purge CAS9 (trois doses posées)
 *   phenotype badge (ou null)             titre sous le pseudo
 *   side      media, on                   effets secondaires de cet ADN, activés ou coupés
 * Tout est vérifié côté serveur : niveau, badges, ports ouverts, délais.
 */
require_once 'auth_helpers.php';
start_persistent_session();
ini_set('display_errors', 0);
require_once __DIR__ . '/../functions/mutations_logic.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => __('commun.non_connecte')]));
}
$userId = (string)$_SESSION['user_id'];

try {
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $d      = json_decode(file_get_contents('php://input'), true) ?: [];
        $media  = (string)($d['media'] ?? '');
        $slot   = (int)($d['slot'] ?? -1);
        switch ($d['action'] ?? '') {
            case 'set':       $error = mut_set_port($userId, $media, $slot, (string)($d['id'] ?? ''), (array)($d['params'] ?? [])); break;
            case 'clear':     $error = mut_clear_port($userId, $media, $slot); break;
            case 'reset':     mut_reset($userId); break;
            case 'apply':     if (!mut_apply($userId)) $error = __('laboratoire.rien_appliquer_moment'); break;
            case 'purge':     $error = mut_purge($userId, $media); break;
            case 'side':      $error = mut_set_side_effects($userId, $media, !empty($d['on'])); break;
            case 'phenotype': $error = mut_set_phenotype($userId, isset($d['badge']) && $d['badge'] !== '' ? (string)$d['badge'] : null); break;
            default:          $error = __('laboratoire.action_inconnue');
        }
    }
    $out = ['success' => $error === null, 'state' => mut_state($userId)];
    if ($error !== null) { http_response_code(422); $out['message'] = $error; }
    echo json_encode($out);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => api_error_message($e)]);
}
