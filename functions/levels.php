<?php
/**
 * FUNCTIONS/LEVELS.PHP
 * Niveau de séquence : caché pour l'instant, il servira à débloquer les mutagènes et les ports
 * du laboratoire. Plus une action aide la communauté, plus elle rapporte.
 * Référence de travail : base Notion « Mutagène » du projet ADNMovie.
 *
 * Rien n'est stocké : les points se recalculent depuis les tables existantes, donc le système
 * est rétroactif et ne demande aucune migration.
 *
 * Barème (SEQ_START points offerts au départ, pour que la jauge ne parte pas de zéro) :
 *   Note (film ou série)                               1   20 notes comptées par jour
 *   Défricheur : premier humain à noter ce contenu    +1   10 bonus comptés par jour
 *   Commentaire (fiche ou article, ≥ 60 caractères)    3   5 par jour, hors commentaires censurés
 *   Réponse reçue d'un autre membre                   +1   5 par commentaire
 *   Article public (≥ 3 films ou ≥ 500 caractères)    15   3 par semaine
 *   Commentaire d'un autre membre sous l'article      +2   10 par article
 *   Séance rejointe, une fois sa date passée            6
 *   Séance organisée, rejointe par ≥ 2 autres membres  15
 *   Filleul (functions/referral.php) qui note une 1re fois  5   sans plafond
 *   Filleul qui atteint 10 notes (Séquenceur)          +15   sans plafond
 *
 * Les Symbiotes (membres qui soutiennent le projet, users.is_symbiote) gagnent SEQ_SYMBIOTE_MULT fois
 * plus de points ; les points offerts au départ ne sont pas multipliés. Le rôle VIP n'y est pour rien.
 *
 * Seuils calés le 2026-12-17 sur les données réelles (TEMP/calcul_niveaux.php, retirée depuis).
 * Ce fichier ne dépend de la base qu'à l'appel de seq_activity() : ses constantes peuvent être lues sans elle.
 */

/** Compte robot qui note tous les films : jamais compté, ni comme membre ni comme premier noteur. */
const SEQ_ORACLE_ID = 'IA-ORACLE-001';

/** Points offerts à l'inscription. */
const SEQ_START = 10;

/** Multiplicateur des points gagnés pour les Symbiotes. */
const SEQ_SYMBIOTE_MULT = 2;

/** Seuil de points de chaque niveau (index 0 = niveau 1). Écarts croissants : rapide au début, plus lent à la fin. */
const SEQ_THRESHOLDS = [0, 20, 50, 100, 170, 260, 380, 550, 750, 1000];

const SEQ_NAMES = ['Échantillon', 'Culture', 'Isolat', 'Lignée', 'Variant', 'Mutant', 'Hybride', 'Chimère', 'Prototype', 'Archétype'];

/** Source => [points par action, plafond, période du plafond ('jour', 'semaine' ou 'unite' : par commentaire ou article)]. */
const SEQ_RULES = [
    'notes'    => [1, 20, 'jour'],
    'defrich'  => [1, 10, 'jour'],
    'comments' => [3, 5, 'jour'],
    'replies'  => [1, 5, 'unite'],
    'articles' => [15, 3, 'semaine'],
    'art_comm' => [2, 10, 'unite'],
    'seances'  => [6, null, null],
    'organise' => [15, null, null],
    'filleuls' => [5, null, null],
    'fil_seq'  => [15, null, null],
];

/** Notes du filleul qui comptent comme « Séquenceur débloqué » pour le parrain. */
const SEQ_REF_NOTES = 10;

/** Niveau qui débloque chaque mutagène (code FAMILLE-NN du laboratoire). */
// Aurum (AU-01 Catalyseur, AU-02 Fixateur, AU-03 Hybridation) : réservés aux Symbiotes, sans niveau.
const SEQ_UNLOCKS = [
    'EX-01' => 1, 'AX-03' => 1, 'AX-04' => 1,   // Phénotype, Silenceur, Mutation spontanée
    'FL-04' => 2, 'FL-03' => 2,                 // Souche B, Dose courte
    'FL-01' => 3, 'AX-02' => 3,                 // Datation, Allèle miroir
    'GN-01' => 4, 'GN-03' => 4,                 // Négatif, Greffe de genre
    'LN-02' => 5, 'FL-05' => 5,                 // Clonage, Entropie
    'AX-01' => 6,                               // Surexpression (le badge de trait choisit toujours l'axe et le sens)
    'FL-06' => 7,                               // Polarité (les badges ouvrent toujours chaque mode)
    'FL-02' => 8, 'GN-04' => 8,                 // Empreinte d'auteur, Rétromutation
    'EX-02' => 9,                               // Pigment
    'GN-02' => 10,                              // Génome de synthèse
];

/** Ports par côté (séries, films) selon le niveau : 1, puis 2 au niveau 3, puis 3 au niveau 6. */
const SEQ_PORTS = [1 => 1, 3 => 2, 6 => 3];

/**
 * Actions comptées d'un membre, plafonds appliqués : [source => nombre d'actions].
 * Résultat mis en cache pour la durée de la requête.
 */
function seq_activity(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    $zero = array_fill_keys(array_keys(SEQ_RULES), 0);
    if ($userId === SEQ_ORACLE_ID) return $cache[$userId] = $zero;

    require_once __DIR__ . '/core_db.php';
    $one = fn(string $sql, array $p) => (int)(db_fetch_one($sql, $p)['n'] ?? 0);
    $o = SEQ_ORACLE_ID;

    // Notes films + séries, par jour ; first = premier humain à avoir noté ce contenu
    $row = db_fetch_one("
        SELECT COALESCE(SUM(LEAST(n, 20)), 0) AS notes, COALESCE(SUM(LEAST(d, 10)), 0) AS defrich FROM (
            SELECT DATE(rated_at) AS jour, COUNT(*) AS n, SUM(first) AS d FROM (
                SELECT r.rated_at, (r.rated_at <= f.first_at) AS first
                  FROM ratings r
                  JOIN (SELECT movie_id, MIN(rated_at) AS first_at FROM ratings
                         WHERE user_id <> ? AND movie_id IN (SELECT movie_id FROM ratings WHERE user_id = ?)
                         GROUP BY movie_id) f ON f.movie_id = r.movie_id
                 WHERE r.user_id = ?
                UNION ALL
                SELECT s.rated_at, (s.rated_at <= f.first_at)
                  FROM series_ratings s
                  JOIN (SELECT series_id, MIN(rated_at) AS first_at FROM series_ratings
                         WHERE user_id <> ? AND series_id IN (SELECT series_id FROM series_ratings WHERE user_id = ?)
                         GROUP BY series_id) f ON f.series_id = s.series_id
                 WHERE s.user_id = ?
            ) a GROUP BY DATE(rated_at)
        ) b", [$o, $userId, $userId, $o, $userId, $userId]);

    $act = $zero;
    $act['notes']   = (int)($row['notes'] ?? 0);
    $act['defrich'] = (int)($row['defrich'] ?? 0);

    $act['comments'] = $one("
        SELECT COALESCE(SUM(LEAST(n, 5)), 0) AS n FROM (
            SELECT DATE(created_at) AS jour, COUNT(*) AS n FROM (
                SELECT created_at FROM movie_comments
                 WHERE user_id = ? AND COALESCE(is_censored, 0) = 0 AND CHAR_LENGTH(content) >= 60
                UNION ALL
                SELECT created_at FROM content_comments WHERE user_id = ? AND CHAR_LENGTH(body) >= 60
            ) c GROUP BY DATE(created_at)
        ) x", [$userId, $userId]);

    $act['replies'] = $one("
        SELECT COALESCE(SUM(LEAST(n, 5)), 0) AS n FROM (
            SELECT COUNT(*) AS n FROM movie_comments c JOIN movie_comments p ON p.id = c.parent_id
             WHERE p.user_id = ? AND c.user_id <> p.user_id AND COALESCE(c.is_censored, 0) = 0
             GROUP BY c.parent_id
            UNION ALL
            SELECT COUNT(*) FROM content_comments c JOIN content_comments p ON p.id = c.parent_id
             WHERE p.user_id = ? AND c.user_id <> p.user_id
             GROUP BY c.parent_id
        ) x", [$userId, $userId]);

    $act['articles'] = $one("
        SELECT COALESCE(SUM(LEAST(n, 3)), 0) AS n FROM (
            SELECT YEARWEEK(uc.created_at, 3) AS sem, COUNT(*) AS n FROM user_content uc
             WHERE uc.user_id = ? AND uc.is_public = 1
               AND ((SELECT COUNT(*) FROM user_content_items i WHERE i.content_id = uc.id) >= 3 OR CHAR_LENGTH(uc.body) >= 500)
             GROUP BY YEARWEEK(uc.created_at, 3)
        ) x", [$userId]);

    $act['art_comm'] = $one("
        SELECT COALESCE(SUM(LEAST(n, 10)), 0) AS n FROM (
            SELECT COUNT(*) AS n FROM content_comments cc JOIN user_content uc ON uc.id = cc.content_id
             WHERE uc.user_id = ? AND uc.is_public = 1 AND cc.user_id <> uc.user_id
             GROUP BY cc.content_id
        ) x", [$userId]);

    $act['seances'] = $one("
        SELECT COUNT(*) AS n FROM event_attendees a JOIN room_events e ON e.id = a.event_id
         WHERE a.user_id = ? AND e.event_date < CURDATE()", [$userId]);

    $act['organise'] = $one("
        SELECT COUNT(*) AS n FROM room_events e
         WHERE e.created_by = ? AND e.event_date < CURDATE()
           AND (SELECT COUNT(*) FROM event_attendees a WHERE a.event_id = e.id AND a.user_id <> e.created_by) >= 2", [$userId]);

    // Parrainage : filleuls qui ont noté au moins une fois, et ceux qui ont atteint SEQ_REF_NOTES notes
    // (colonne referred_by absente avant le bootstrap v10 : zéro)
    try {
        $ref = db_fetch_one("
            SELECT COALESCE(SUM(nb >= 1), 0) AS filleuls, COALESCE(SUM(nb >= ?), 0) AS fil_seq FROM (
                SELECT (SELECT COUNT(*) FROM ratings r WHERE r.user_id = f.id)
                     + (SELECT COUNT(*) FROM series_ratings s WHERE s.user_id = f.id) AS nb
                  FROM users f WHERE f.referred_by = ? AND f.id <> ?
            ) x", [SEQ_REF_NOTES, $userId, $userId]);
        $act['filleuls'] = (int)($ref['filleuls'] ?? 0);
        $act['fil_seq']  = (int)($ref['fil_seq'] ?? 0);
    } catch (Throwable $e) {
        // pas encore de parrainage en base
    }

    return $cache[$userId] = $act;
}

/** Total de points d'un ensemble d'actions (voir seq_activity), points offerts compris ; $mult multiplie les points gagnés. */
function seq_points_from(array $activity, int $mult = 1): int {
    $earned = 0;
    foreach (SEQ_RULES as $src => [$w]) $earned += ($activity[$src] ?? 0) * $w;
    return SEQ_START + $earned * $mult;
}

/** Multiplicateur de points du membre : SEQ_SYMBIOTE_MULT pour un Symbiote, 1 sinon. */
function seq_multiplier(string $userId): int {
    require_once __DIR__ . '/core_db.php';
    require_once __DIR__ . '/auth_role_helper.php';
    return user_is_symbiote($userId) ? SEQ_SYMBIOTE_MULT : 1;
}

function seq_points(string $userId): int {
    return seq_points_from(seq_activity($userId), seq_multiplier($userId));
}

/** Niveau (1 à 10) correspondant à un total de points. */
function seq_level(int $points): int {
    $level = 1;
    foreach (SEQ_THRESHOLDS as $i => $t) if ($points >= $t) $level = $i + 1;
    return $level;
}

/**
 * Où en est un membre : niveau, nom, points, seuils encadrants et avancement dans le niveau (0 à 1).
 * Au niveau 10, next vaut null et progress 1.
 */
function seq_progress(int $points): array {
    $level = seq_level($points);
    $from  = SEQ_THRESHOLDS[$level - 1];
    $next  = SEQ_THRESHOLDS[$level] ?? null;
    return [
        'level'    => $level,
        'name'     => SEQ_NAMES[$level - 1],
        'points'   => $points,
        'from'     => $from,
        'next'     => $next,
        'progress' => $next === null ? 1.0 : ($points - $from) / ($next - $from),
    ];
}

/** Ports d'injection par côté à ce niveau. */
function seq_ports(int $level): int {
    $ports = 1;
    foreach (SEQ_PORTS as $from => $n) if ($level >= $from) $ports = $n;
    return $ports;
}

/** Le mutagène (code FAMILLE-NN) est-il débloqué à ce niveau ? Un code inconnu reste verrouillé. */
function seq_unlocked(string $code, int $level): bool {
    return $level >= (SEQ_UNLOCKS[$code] ?? PHP_INT_MAX);
}

/**
 * Avancement vers le déblocage d'un mutagène, de 0 à 1, sans révéler le niveau requis :
 * c'est ce que la jauge « Séquence incomplète » affiche.
 */
function seq_unlock_progress(string $code, int $points): float {
    $need = SEQ_THRESHOLDS[(SEQ_UNLOCKS[$code] ?? 10) - 1];
    return $need <= 0 ? 1.0 : min(1.0, $points / $need);
}
