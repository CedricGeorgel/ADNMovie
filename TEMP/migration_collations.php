<?php
/**
 * TEMP/migration_collations.php — Uniformise la collation de la base (utf8mb4_unicode_ci).
 * À exécuter UNE SEULE FOIS, puis à supprimer.
 *
 * POURQUOI : la base mélange deux « collations » (règles de tri des accents/majuscules) :
 * utf8mb4_unicode_ci et utf8mb4_0900_ai_ci. Ça provoque des erreurs rares
 * (« Illegal mix of collations ») quand deux tables sont comparées.
 *
 * SÉCURITÉ : réservé aux admins (ou à la ligne de commande). Par défaut c'est un
 * SIMULATION : rien n'est modifié. Pour appliquer, il faut confirmer avoir fait une
 * sauvegarde de la base.
 *
 * Usage web (connecté en admin) :
 *   /TEMP/migration_collations.php                       → simulation (liste ce qui sera fait)
 *   /TEMP/migration_collations.php?apply=1&sauvegarde=ok → applique
 * Usage terminal :
 *   php TEMP/migration_collations.php            (simulation)
 *   php TEMP/migration_collations.php --apply --sauvegarde=ok
 */

$isCli = (php_sapi_name() === 'cli');

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';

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
    $apply     = isset($_GET['apply']) && $_GET['apply'] === '1';
    $sauvegarde = ($_GET['sauvegarde'] ?? '') === 'ok';
} else {
    $apply      = in_array('--apply', $argv ?? [], true);
    $sauvegarde = in_array('--sauvegarde=ok', $argv ?? [], true);
}

const TARGET_CHARSET   = 'utf8mb4';
const TARGET_COLLATION = 'utf8mb4_unicode_ci';

set_time_limit(0);
$pdo = getPDO();

$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
$dbColl = $pdo->query('SELECT DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = DATABASE()')->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT TABLE_NAME, TABLE_COLLATION, TABLE_ROWS
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
     ORDER BY TABLE_NAME"
);
$stmt->execute();
$tables = $stmt->fetchAll();

// Colonnes dont la collation diffère de la cible (une table peut avoir un défaut correct
// mais des colonnes restées dans l'ancienne collation)
$stmt = $pdo->prepare(
    "SELECT TABLE_NAME, COLUMN_NAME, COLLATION_NAME
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND COLLATION_NAME IS NOT NULL AND COLLATION_NAME <> ?"
);
$stmt->execute([TARGET_COLLATION]);
$badColsByTable = [];
foreach ($stmt->fetchAll() as $c) $badColsByTable[$c['TABLE_NAME']][] = $c['COLUMN_NAME'] . ' (' . $c['COLLATION_NAME'] . ')';

$todo = [];
foreach ($tables as $t) {
    $name = $t['TABLE_NAME'];
    if ($t['TABLE_COLLATION'] !== TARGET_COLLATION || !empty($badColsByTable[$name])) $todo[] = $t;
}

// Clés étrangères (liens entre tables) touchant une table à convertir : MySQL/MariaDB refusent
// de changer la collation d'une colonne liée tant que le lien existe. On les retire le temps
// de la conversion, puis on les recrée à l'identique.
$todoNames = array_column($todo, 'TABLE_NAME');
$fks = [];
if ($todoNames) {
    $rows = $pdo->query(
        "SELECT k.CONSTRAINT_NAME, k.TABLE_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME,
                k.ORDINAL_POSITION, r.UPDATE_RULE, r.DELETE_RULE
         FROM information_schema.KEY_COLUMN_USAGE k
         JOIN information_schema.REFERENTIAL_CONSTRAINTS r
           ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
              AND r.TABLE_NAME = k.TABLE_NAME
         WHERE k.TABLE_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL
         ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION"
    )->fetchAll();
    foreach ($rows as $r) {
        $key = $r['TABLE_NAME'] . '|' . $r['CONSTRAINT_NAME'];
        if (!isset($fks[$key])) {
            $fks[$key] = ['name' => $r['CONSTRAINT_NAME'], 'table' => $r['TABLE_NAME'], 'ref' => $r['REFERENCED_TABLE_NAME'],
                          'cols' => [], 'refcols' => [], 'on_update' => $r['UPDATE_RULE'], 'on_delete' => $r['DELETE_RULE']];
        }
        $fks[$key]['cols'][]    = $r['COLUMN_NAME'];
        $fks[$key]['refcols'][] = $r['REFERENCED_COLUMN_NAME'];
    }
    // on ne garde que les liens dont au moins une des deux tables est à convertir
    $fks = array_filter($fks, fn($f) => in_array($f['table'], $todoNames, true) || in_array($f['ref'], $todoNames, true));
}
$q = fn(array $cols) => implode(', ', array_map(fn($c) => "`{$c}`", $cols));
$fkDrop = fn(array $f) => "ALTER TABLE `{$f['table']}` DROP FOREIGN KEY `{$f['name']}`";
$fkAdd  = fn(array $f) => "ALTER TABLE `{$f['table']}` ADD CONSTRAINT `{$f['name']}` FOREIGN KEY (" . $q($f['cols']) . ")"
                        . " REFERENCES `{$f['ref']}` (" . $q($f['refcols']) . ") ON DELETE {$f['on_delete']} ON UPDATE {$f['on_update']}";

echo "=== Uniformisation des collations — base « {$dbName} » ===\n";
echo "Collation par défaut de la base : {$dbColl}  →  cible : " . TARGET_COLLATION . "\n";
echo count($tables) . " tables au total, " . count($todo) . " à convertir.\n\n";

foreach ($todo as $t) {
    $n = $t['TABLE_NAME'];
    $extra = !empty($badColsByTable[$n]) ? '  | colonnes : ' . implode(', ', $badColsByTable[$n]) : '';
    printf("  %-28s %-22s ~%s lignes%s\n", $n, $t['TABLE_COLLATION'], $t['TABLE_ROWS'], $extra);
}
echo "\n";
if ($fks) echo count($fks) . " lien(s) entre tables seront retirés puis recréés à l'identique pendant la conversion.\n\n";

if (!$apply) {
    echo "MODE SIMULATION : rien n'a été modifié.\n";
    echo "Pour appliquer : faites d'abord une sauvegarde de la base, puis ajoutez\n";
    echo $isCli ? "  --apply --sauvegarde=ok\n" : "  ?apply=1&sauvegarde=ok\n";
    exit(0);
}
if (!$sauvegarde) {
    echo "REFUSÉ : confirmez la sauvegarde de la base (sauvegarde=ok) avant d'appliquer.\n";
    exit(1);
}
if (!$todo) {
    echo "Rien à faire : tout est déjà en " . TARGET_COLLATION . ".\n";
} else {
    // Filet de sécurité : les commandes qui recréent les liens sont affichées AVANT d'être retirés
    if ($fks) {
        echo "--- SQL de restauration des liens (à exécuter à la main si le script s'interrompt) ---\n";
        foreach ($fks as $f) echo $fkAdd($f) . ";\n";
        echo "---------------------------------------------------------------------------------\n\n";
        foreach ($fks as $f) {
            try { $pdo->exec($fkDrop($f)); echo "  [lien retiré] {$f['table']}.{$f['name']}\n"; }
            catch (Throwable $e) { echo "  [ÉCHEC retrait] {$f['table']}.{$f['name']} : " . $e->getMessage() . "\n"; }
        }
        echo "\n";
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $ok = 0; $ko = 0;
    foreach ($todo as $t) {
        $n = $t['TABLE_NAME'];
        $t0 = microtime(true);
        try {
            $pdo->exec("ALTER TABLE `{$n}` CONVERT TO CHARACTER SET " . TARGET_CHARSET . " COLLATE " . TARGET_COLLATION);
            printf("  [OK]    %-28s %.2f s\n", $n, microtime(true) - $t0);
            $ok++;
        } catch (Throwable $e) {
            printf("  [ÉCHEC] %-28s %s\n", $n, $e->getMessage());
            $ko++;
        }
        flush();
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    echo "\nTerminé : {$ok} table(s) convertie(s), {$ko} échec(s).\n";

    // Recréation des liens, quel que soit le résultat des conversions
    if ($fks) {
        echo "\n";
        $fkKo = 0;
        foreach ($fks as $f) {
            try { $pdo->exec($fkAdd($f)); echo "  [lien recréé] {$f['table']}.{$f['name']}\n"; }
            catch (Throwable $e) { $fkKo++; echo "  [ÉCHEC recréation] {$f['table']}.{$f['name']} : " . $e->getMessage() . "\n"; }
        }
        if ($fkKo) echo "\n!!! {$fkKo} lien(s) NON recréé(s) : exécutez les commandes « SQL de restauration » affichées plus haut.\n";
    }
}

// Les futures tables créées sans collation explicite héritent de la base
try {
    $pdo->exec("ALTER DATABASE `{$dbName}` CHARACTER SET " . TARGET_CHARSET . " COLLATE " . TARGET_COLLATION);
    echo "Collation par défaut de la base : " . TARGET_COLLATION . " [OK]\n";
} catch (Throwable $e) {
    echo "Collation par défaut de la base : non modifiée (" . $e->getMessage() . ")\n";
}
echo "\nÀ FAIRE ENSUITE : supprimez ce fichier (TEMP/migration_collations.php).\n";
