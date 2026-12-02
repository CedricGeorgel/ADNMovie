<?php
/**
 * TEMP/recalcul_adn.php — Recalcule l'ADN de tous les membres avec la nouvelle règle.
 * À exécuter UNE SEULE FOIS, après la mise en ligne, puis à supprimer.
 *
 * POURQUOI : l'ADN d'un membre était la moyenne des critères décrits sur les films qu'il avait
 * notés, sans tenir compte de ce qu'il en pensait. Désormais un trait détesté éloigne l'ADN de
 * la valeur décrite. Pour les anciennes notes (sans réponse « plu / neutre / déplu »), le goût
 * est déduit de l'appréciation globale (appréciation / 10).
 * Sans ce script, l'ADN d'un membre ne change qu'à sa prochaine note.
 *
 * SÉCURITÉ : réservé aux admins (ou à la ligne de commande). Par défaut c'est une SIMULATION :
 * tout est recalculé puis ANNULÉ (rien n'est enregistré) et le script affiche l'avant/après.
 * Pour appliquer, il faut confirmer avoir fait une sauvegarde de la base.
 *
 * Usage web (connecté en admin) :
 *   /TEMP/recalcul_adn.php                        → simulation (avant/après, rien n'est modifié)
 *   /TEMP/recalcul_adn.php?apply=1&sauvegarde=ok  → applique
 * Usage terminal :
 *   php TEMP/recalcul_adn.php
 *   php TEMP/recalcul_adn.php --apply --sauvegarde=ok
 */

$isCli = (php_sapi_name() === 'cli');

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/ratings_logic.php';
require_once __DIR__ . '/../functions/series_aggregate_logic.php';

if (!$isCli) {
    require_once __DIR__ . '/../api/auth_helpers.php';
    start_persistent_session();
    $me = isset($_SESSION['user_id'])
        ? db_fetch_one('SELECT role FROM users WHERE id = ?', [$_SESSION['user_id']])
        : null;
    if (!$me || $me['role'] !== 'admin') {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit("Accès refusé.\n");
    }
    header('Content-Type: text/plain; charset=utf-8');
    $apply      = isset($_GET['apply']) && $_GET['apply'] === '1';
    $sauvegarde = ($_GET['sauvegarde'] ?? '') === 'ok';
} else {
    $apply      = in_array('--apply', $argv ?? [], true);
    $sauvegarde = in_array('--sauvegarde=ok', $argv ?? [], true);
}

set_time_limit(0);
$pdo = getPDO();

if ($apply && !$sauvegarde) {
    echo "REFUSÉ : confirmez la sauvegarde de la base (sauvegarde=ok) avant d'appliquer.\n";
    exit(1);
}

$snapshot = function (string $table, string $userId): array {
    $rows = db_fetch_all("SELECT criterio, avg_score FROM {$table} WHERE user_id = ?", [$userId]);
    return array_column($rows, 'avg_score', 'criterio');
};

// Tous les membres qui ont au moins une note (film ou série)
$users = array_column(db_fetch_all(
    "SELECT user_id FROM ratings WHERE scores IS NOT NULL
     UNION
     SELECT user_id FROM series_ratings WHERE scores IS NOT NULL
     ORDER BY user_id"
), 'user_id');
// L'Oracle n'est pas un vrai membre : son « goût » n'a pas de sens
$users = array_values(array_filter($users, fn($u) => $u !== 'IA-ORACLE-001'));

echo "=== Recalcul de l'ADN — " . ($apply ? "APPLICATION" : "SIMULATION (rien n'est enregistré)") . " ===\n";
echo count($users) . " membre(s) avec au moins une note.\n\n";

$pdo->beginTransaction();
$report  = [];
$errors  = 0;
try {
    foreach ($users as $uid) {
        $beforeF = $snapshot('user_dna', $uid);
        $beforeS = $snapshot('user_series_dna', $uid);
        try {
            update_user_dna($uid);
            update_user_series_dna($uid);
        } catch (Throwable $e) {
            $errors++;
            echo "  [ÉCHEC] {$uid} : " . $e->getMessage() . "\n";
            continue;
        }
        $afterF = $snapshot('user_dna', $uid);
        $afterS = $snapshot('user_series_dna', $uid);

        $maxDelta = 0.0; $changed = [];
        foreach ([['film', $beforeF, $afterF], ['série', $beforeS, $afterS]] as [$kind, $b, $a]) {
            foreach (array_unique(array_merge(array_keys($b), array_keys($a))) as $c) {
                $vb = isset($b[$c]) ? (float)$b[$c] : null;
                $va = isset($a[$c]) ? (float)$a[$c] : null;
                $d  = abs(($va ?? 0) - ($vb ?? 0));
                if ($d >= 0.05) {
                    $changed[] = sprintf('%s %s %s → %s', $kind, $c, $vb === null ? '—' : round($vb, 1), $va === null ? '—' : round($va, 1));
                    $maxDelta = max($maxDelta, $d);
                }
            }
        }
        $report[] = ['user' => $uid, 'max' => $maxDelta, 'changed' => $changed];
    }

    if ($apply && !$errors) {
        $pdo->commit();
        echo "Modifications ENREGISTRÉES.\n\n";
    } else {
        $pdo->rollBack();
        echo $apply ? "Des échecs sont survenus : tout a été ANNULÉ.\n\n" : "Simulation : tout a été ANNULÉ.\n\n";
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "ERREUR : " . $e->getMessage() . " — tout a été ANNULÉ.\n";
    exit(1);
}

// ── Rapport ─────────────────────────────────────────────────────────────────
$moved = array_filter($report, fn($r) => $r['max'] >= 0.05);
usort($moved, fn($a, $b) => $b['max'] <=> $a['max']);
echo count($moved) . " membre(s) dont l'ADN change, " . (count($report) - count($moved)) . " inchangé(s)";
echo $errors ? ", {$errors} échec(s)" : '';
echo ".\n";
if ($moved) {
    $avg = array_sum(array_column($moved, 'max')) / count($moved);
    printf("Plus forte variation moyenne par membre : %.1f point(s) sur l'échelle −10 / +10.\n\n", $avg);
    echo "Les 10 membres les plus touchés (identifiant, plus forte variation, détail) :\n";
    foreach (array_slice($moved, 0, 10) as $r) {
        printf("  %-24s %4.1f   %s\n", mb_substr($r['user'], 0, 24), $r['max'], implode(' ; ', array_slice($r['changed'], 0, 4)));
    }
}
echo "\n";
if (!$apply) {
    echo "Pour appliquer : faites d'abord une sauvegarde de la base, puis ajoutez\n";
    echo $isCli ? "  --apply --sauvegarde=ok\n" : "  ?apply=1&sauvegarde=ok\n";
} else {
    echo "À FAIRE ENSUITE : supprimez ce fichier (TEMP/recalcul_adn.php).\n";
}
