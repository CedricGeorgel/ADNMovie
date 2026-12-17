<?php
require_once __DIR__ . '/i18n.php';
/**
 * MUTATIONS_LOGIC.PHP — Laboratoire de mutation (page ADN, onglet « Laboratoire »).
 *
 * Chaque membre a deux ADN, séries et films, et pour chacun 3 ports où poser des mutagènes.
 * Une mutation se prépare (ports remplis), puis s'applique (« Appliquer ») pour 24 h, une fois
 * par 24 h et par ADN. Elle ne change QUE les résonances (recos) de cet ADN : l'ADN affiché,
 * la compatibilité avec les autres et les badges restent calculés sur l'ADN réel.
 *
 * Le Séquenceur ne lit pas directement les barres de l'ADN : il compare les candidats aux contenus
 * que le membre a notés (« voisins »), et suit son goût appris. Les mutagènes agissent donc là :
 *   AX / GN : transforment l'ADN des voisins (miroir, poussée, silence…) avant le calcul ;
 *   FL      : filtrent ou dosent les candidats (décennie, durée, polarisation, série B, exploration).
 * Voir mut_apply_to_engine().
 *
 * Purge CAS9 : trois doses dans les ports d'un côté, puis un maintien de 7 s. Les notes antérieures
 * à la purge restent dans l'historique mais ne comptent plus pour cet ADN ni pour les recos
 * (mut_purged_at, lu par ratings_logic.php et recommendation_logic.php). Une purge tous les 30 jours par ADN.
 *
 * Liens : Clonage (LN-02) emprunte les notes d'un Lien (ami accepté dont l'ADN est public) ; Hybridation
 * (AU-03) mélange les siennes aux vôtres. Le Lien n'est jamais prévenu et ses notes ne sont pas montrées.
 * Empreinte d'auteur (FL-02, films) : un réalisateur dont le membre a aimé des films ; ses films non vus prennent
 * jusqu'à 2 places sur 6 (3 avec le Catalyseur), ceux qui résonnent le plus d'abord.
 * Rétromutation (GN-04) : seules les notes d'avant (3, 6 ou 12 mois) comptent, purge comprise.
 *
 * Aurum (AU), réservé aux Symbiotes (et au staff) : un 4e port par côté, le port doré, qui n'accepte que les
 * mutagènes AU, et que ceux-ci. Catalyseur (AU-01) renforce les autres mutagènes du côté ; Fixateur
 * (AU-02) fait tenir la mutation 48 h ; Hybridation (AU-03, voir plus haut). Catalyseur et Fixateur seuls
 * ne font pas une mutation ('core' : l'Hybridation, si). Invisibles pour les autres.
 *
 * Effets secondaires : les mutagènes forts ont une contrepartie (voir mut_apply_to_engine), que le membre
 * peut couper pour chaque ADN (user_mutations.side_effects) tant qu'aucune mutation n'est active.
 *   Surexpression : l'axe lié bouge de 2 points dans l'autre sens.   Allèle miroir : l'axe lié compte moitié moins.
 *   Greffe de genre : vos autres contenus aimés pèsent un peu moins.  Empreinte d'auteur, Souche B : moins d'exploration.
 *   Entropie : la place « série B » disparaît.
 */

require_once __DIR__ . '/core_db.php';
require_once __DIR__ . '/levels.php';

const MUT_MEDIA        = ['serie', 'film'];
const MUT_SLOTS        = 4;            // 3 ports ordinaires (0 à 2) + le port doré (3)
const MUT_GOLD         = 3;            // index du port doré, réservé aux mutagènes AU
const MUT_DURATION     = 86400;        // une mutation dure 24 h…
const MUT_DURATION_FIX = 2 * 86400;    // …48 h avec le Fixateur (AU-02)
const MUT_STAFF_ROLES  = ['moderator', 'admin', 'superadmin'];   // le staff a aussi l'Aurum (tests, modération)
const MUT_PURGE_DOSES  = 3;
const MUT_PURGE_LOCK   = 30 * 86400;   // une purge tous les 30 jours par ADN
const MUT_AXES         = ['complexite', 'previsibilite', 'intensite', 'malaise', 'stylisation', 'dynamique', 'depaysement', 'coherence'];
const MUT_GENRE_MIN    = 10;           // Greffe de genre : un genre s'ouvre après 10 notes dans ce genre
const MUT_DECADES      = [1950, 1960, 1970, 1980, 1990, 2000, 2010, 2020];

const MUT_RETRO        = [3, 6, 12];   // Rétromutation : mois en arrière proposés
const MUT_RETRO_MIN    = 10;           // notes nécessaires avant la date pour revenir en arrière
const MUT_AUTHOR_MIN   = 2;            // Empreinte d'auteur : films aimés de ce réalisateur

// Effets secondaires : l'axe lié de chaque axe (Surexpression : −2 dans l'autre sens ; Allèle miroir : poids divisé par 2)
const MUT_SIDE = ['complexite' => 'dynamique', 'previsibilite' => 'malaise', 'intensite' => 'coherence', 'malaise' => 'complexite',
                  'stylisation' => 'coherence', 'dynamique' => 'complexite', 'depaysement' => 'previsibilite', 'coherence' => 'depaysement'];

/**
 * Catalogue serveur. prio : ordre d'application (remplacements → mélanges → inversions → axe par axe → filtres).
 * config : null | 'axis' | 'options' | 'sculpt'. media : null (les deux) ou ['film'].
 * soon : visible mais pas encore injectable. expr : cosmétique, sans port. hidden : non affiché.
 * gold : Aurum, port doré seulement, Symbiotes (et staff) seulement. core : compte comme une mutation à lui seul.
 */
function mut_catalog(): array {
    return [
        'amp'   => ['code' => 'AX-01', 'fam' => 'axes',   'prio' => 3, 'config' => 'axis'],
        'inv'   => ['code' => 'AX-02', 'fam' => 'axes',   'prio' => 4, 'config' => 'axis'],
        'neu'   => ['code' => 'AX-03', 'fam' => 'axes',   'prio' => 6, 'config' => 'axis'],
        'rnd'   => ['code' => 'AX-04', 'fam' => 'axes',   'prio' => 5, 'config' => null],
        'ant'   => ['code' => 'GN-01', 'fam' => 'genome', 'prio' => 2, 'config' => null],
        'scu'   => ['code' => 'GN-02', 'fam' => 'genome', 'prio' => 0, 'config' => 'sculpt'],
        'gen'   => ['code' => 'GN-03', 'fam' => 'genome', 'prio' => 1, 'config' => 'options'],
        'reg'   => ['code' => 'GN-04', 'fam' => 'genome', 'prio' => 0, 'config' => 'options'],
        'emp'   => ['code' => 'LN-02', 'fam' => 'liens',  'prio' => 0, 'config' => 'options'],
        'epo'   => ['code' => 'FL-01', 'fam' => 'flux',   'prio' => 7, 'config' => 'options'],
        'sig'   => ['code' => 'FL-02', 'fam' => 'flux',   'prio' => 1, 'config' => 'options', 'media' => ['film']],
        'fmt'   => ['code' => 'FL-03', 'fam' => 'flux',   'prio' => 7, 'config' => null, 'media' => ['film']],
        'srb'   => ['code' => 'FL-04', 'fam' => 'flux',   'prio' => 7, 'config' => null],
        'ins'   => ['code' => 'FL-05', 'fam' => 'flux',   'prio' => 7, 'config' => null],
        'pol'   => ['code' => 'FL-06', 'fam' => 'flux',   'prio' => 7, 'config' => 'options', 'media' => ['film']],
        'mrk'   => ['code' => 'EX-01', 'fam' => 'expr',   'prio' => 9, 'config' => 'options', 'expr' => true],
        'stn'   => ['code' => 'EX-02', 'fam' => 'expr',   'prio' => 9, 'config' => 'options', 'expr' => true, 'hidden' => true],
        'cat'   => ['code' => 'AU-01', 'fam' => 'aurum',  'prio' => -1, 'config' => null, 'gold' => true],
        'fix'   => ['code' => 'AU-02', 'fam' => 'aurum',  'prio' => -1, 'config' => null, 'gold' => true],
        'fus'   => ['code' => 'AU-03', 'fam' => 'aurum',  'prio' => 1, 'config' => 'options', 'gold' => true, 'core' => true],
        'purge' => ['code' => 'CAS9',  'fam' => 'purge',  'prio' => 99, 'config' => null, 'purge' => true],
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// CONTEXTE DU MEMBRE (niveau, badges, genres)
// ─────────────────────────────────────────────────────────────────────────────

/** Badges obtenus : [badge_id => true]. */
function mut_badges(string $userId): array {
    static $cache = [];
    return $cache[$userId] ??= array_fill_keys(array_column(
        db_fetch_all('SELECT badge_id FROM user_badges WHERE user_id = ?', [$userId]), 'badge_id'), true);
}

/** Sens de la Surexpression sur un axe : +1 / −1 selon le badge de trait obtenu, 0 sans badge. */
function mut_amp_dir(string $userId, string $axis): int {
    $b = mut_badges($userId);
    $k = 'DNA_' . strtoupper($axis);
    return isset($b[$k . '_POS']) ? 1 : (isset($b[$k . '_NEG']) ? -1 : 0);
}

/** Accès aux mutagènes Aurum et au port doré : Symbiote, ou staff. Le rôle VIP n'y est pour rien. */
function mut_aurum(string $userId): bool {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    require_once __DIR__ . '/auth_role_helper.php';
    return $cache[$userId] = user_is_symbiote($userId)
        || in_array(db_fetch_one('SELECT role FROM users WHERE id = ?', [$userId])['role'] ?? null, MUT_STAFF_ROLES, true);
}

/** Niveau de séquence (caché) : ['level', 'points', 'ports', ...]. */
function mut_seq(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    $points = seq_points($userId);
    $p = seq_progress($points);
    $p['points'] = $points;
    $p['ports']  = seq_ports($p['level']);
    return $cache[$userId] = $p;
}

/**
 * Notes du membre par genre (films + séries confondus), pour ouvrir les genres de la Greffe.
 * @return array [genre => nombre de notes]
 */
function mut_genre_counts(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    require_once __DIR__ . '/similarity_logic.php';
    $counts = [];
    $add = function (?string $raw) use (&$counts) { foreach (sim_normalize_genres($raw) as $g) $counts[$g] = ($counts[$g] ?? 0) + 1; };
    foreach (db_fetch_all('SELECT m.genres FROM ratings r JOIN movies m ON m.tmdb_id = r.movie_id WHERE r.user_id = ?', [$userId]) as $r) $add($r['genres']);
    foreach (db_fetch_all('SELECT s.genres FROM series_ratings r JOIN series s ON s.id = r.series_id WHERE r.user_id = ?', [$userId]) as $r) $add($r['genres']);
    arsort($counts);
    return $cache[$userId] = $counts;
}

/**
 * Liens utilisables par Clonage et Hybridation : amis acceptés, non anonymisés, dont l'ADN est public.
 * @return array [user_id => pseudo]
 */
function mut_friends(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    $out = [];
    try {
        $rows = db_fetch_all("SELECT u.id, u.username, u.privacy_settings FROM friendships f
                               JOIN users u ON u.id = IF(f.requester_id = ?, f.addressee_id, f.requester_id)
                              WHERE (f.requester_id = ? OR f.addressee_id = ?) AND f.status = 'accepted'
                                AND COALESCE(u.is_anonymized, 0) = 0
                              ORDER BY u.username", [$userId, $userId, $userId]);
        foreach ($rows as $r) {
            $priv = json_decode((string)($r['privacy_settings'] ?? ''), true) ?: [];
            if (($priv['adn_public'] ?? true) === false) continue;
            $out[$r['id']] = (string)$r['username'];
        }
    } catch (Throwable $e) {
        // pas de table des Liens : aucun
    }
    return $cache[$userId] = $out;
}

/**
 * Réalisateurs dont le membre a aimé au moins MUT_AUTHOR_MIN films (Empreinte d'auteur).
 * @return array [nom normalisé => ['label' => nom affiché, 'count' => films aimés]], du plus aimé au moins aimé
 */
function mut_authors(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    require_once __DIR__ . '/recommendation_logic.php';
    $out = [];
    foreach (reco_neighbours($userId) as $n) {
        if (($n['type'] ?? '') !== 'movie' || ($n['w'] ?? 0) < 0.3) continue;
        $key = sim_normalize_people($n['people'] ?? null);
        if ($key === '') continue;
        $out[$key] ??= ['label' => trim((string)$n['people']), 'count' => 0];
        $out[$key]['count']++;
    }
    $out = array_filter($out, fn($a) => $a['count'] >= MUT_AUTHOR_MIN);
    uasort($out, fn($a, $b) => $b['count'] <=> $a['count'] ?: strcmp($a['label'], $b['label']));
    return $cache[$userId] = array_slice($out, 0, 16, true);
}

/** Rétromutation : notes (films et séries) antérieures à chaque date proposée. @return array [mois => nombre] */
function mut_retro_counts(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    $out = [];
    foreach (MUT_RETRO as $months) {
        $cut = date('Y-m-d H:i:s', strtotime("-{$months} months"));
        $out[$months] = (int)(db_fetch_one('SELECT
              (SELECT COUNT(*) FROM ratings WHERE user_id = ? AND like_score IS NOT NULL AND rated_at <= ?)
            + (SELECT COUNT(*) FROM series_ratings WHERE user_id = ? AND like_score IS NOT NULL AND rated_at <= ?) AS n',
            [$userId, $cut, $userId, $cut])['n'] ?? 0);
    }
    return $cache[$userId] = $out;
}

/**
 * Le mutagène est-il disponible pour ce membre ? Renvoie null si oui, sinon la raison :
 * 'seq' (niveau insuffisant, jamais révélé), 'badge' (condition non remplie : badge, Lien, auteur, notes),
 * 'soon', 'aurum' (Aurum hors Symbiote, jamais affiché).
 */
function mut_lock(string $userId, string $id): ?string {
    $m = mut_catalog()[$id] ?? null;
    if (!$m) return 'soon';
    if (!empty($m['purge'])) return null;
    if (!empty($m['gold'])) {
        if (!mut_aurum($userId)) return 'aurum';
        return $id === 'fus' && !mut_friends($userId) ? 'badge' : null;
    }
    if (!seq_unlocked($m['code'], mut_seq($userId)['level'])) return 'seq';
    if ($id === 'amp' && !array_filter(MUT_AXES, fn($a) => mut_amp_dir($userId, $a) !== 0)) return 'badge';
    if ($id === 'pol') { $b = mut_badges($userId); if (!isset($b['POLARIZED']) && !isset($b['MASTER_CONSENSUS'])) return 'badge'; }
    if ($id === 'emp' && !mut_friends($userId)) return 'badge';
    if ($id === 'sig' && !mut_authors($userId)) return 'badge';
    if ($id === 'reg' && !array_filter(mut_retro_counts($userId), fn($n) => $n >= MUT_RETRO_MIN)) return 'badge';
    if (!empty($m['soon'])) return 'soon';
    return null;
}

// ─────────────────────────────────────────────────────────────────────────────
// ÉTAT
// ─────────────────────────────────────────────────────────────────────────────

/** Ligne brute d'un ADN (créée à vide si absente), mutation expirée nettoyée au passage. */
function mut_row(string $userId, string $media): array {
    $row = db_fetch_one('SELECT * FROM user_mutations WHERE user_id = ? AND media = ?', [$userId, $media]);
    if (!$row) {
        $row = ['user_id' => $userId, 'media' => $media, 'ports' => null, 'applied_at' => null,
                'cooldown_until' => null, 'purged_at' => null, 'purge_lock_until' => null, 'side_effects' => 1];
    }
    $row['ports'] = array_pad(array_slice(json_decode((string)($row['ports'] ?? ''), true) ?: [], 0, MUT_SLOTS), MUT_SLOTS, null);
    $row['side_effects'] = (int)($row['side_effects'] ?? 1) ? 1 : 0;   // colonne absente avant le bootstrap v11 : actifs

    // Fin de la mutation (24 h, 48 h avec le Fixateur) : les mutagènes s'éteignent, les ports se vident
    if ($row['applied_at'] && strtotime($row['applied_at']) + mut_duration($row) <= time()) {
        $row['applied_at'] = null;
        $row['ports'] = array_fill(0, MUT_SLOTS, null);
        mut_save($row);
        mut_invalidate_recos($userId, $media);
    }
    return $row;
}

/** Durée de la mutation de cet ADN : 48 h si le Fixateur est posé, 24 h sinon. */
function mut_duration(array $row): int {
    foreach ($row['ports'] as $p) if ($p && $p['id'] === 'fix') return MUT_DURATION_FIX;
    return MUT_DURATION;
}

function mut_save(array $row): void {
    $GLOBALS['__mut_cache'] = [];   // purge et mutation actives relues après chaque écriture
    try {
        db_execute('INSERT INTO user_mutations (user_id, media, ports, applied_at, cooldown_until, purged_at, purge_lock_until, side_effects)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE ports = VALUES(ports), applied_at = VALUES(applied_at), cooldown_until = VALUES(cooldown_until),
                                            purged_at = VALUES(purged_at), purge_lock_until = VALUES(purge_lock_until), side_effects = VALUES(side_effects)',
            [$row['user_id'], $row['media'], json_encode(array_values($row['ports'])), $row['applied_at'], $row['cooldown_until'],
             $row['purged_at'], $row['purge_lock_until'], (int)($row['side_effects'] ?? 1)]);
        return;
    } catch (Throwable $e) {
        // colonne side_effects absente (avant le bootstrap v11) : on enregistre le reste
    }
    db_execute(
        "INSERT INTO user_mutations (user_id, media, ports, applied_at, cooldown_until, purged_at, purge_lock_until)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE ports = VALUES(ports), applied_at = VALUES(applied_at), cooldown_until = VALUES(cooldown_until),
                                 purged_at = VALUES(purged_at), purge_lock_until = VALUES(purge_lock_until)",
        [$row['user_id'], $row['media'], json_encode(array_values($row['ports'])), $row['applied_at'], $row['cooldown_until'],
         $row['purged_at'], $row['purge_lock_until']]
    );
}

/**
 * Date de la dernière purge d'un ADN ('serie' | 'film'), ou null. Lue par le calcul de l'ADN et le Séquenceur :
 * les notes antérieures ne comptent plus. Sans échec : table absente → null.
 */
function mut_purged_at(string $userId, string $media): ?string {
    $cache = &$GLOBALS['__mut_cache'];
    $k = 'purged|' . $userId . '|' . $media;
    if (is_array($cache) && array_key_exists($k, $cache)) return $cache[$k];
    try {
        $r = db_fetch_one('SELECT purged_at FROM user_mutations WHERE user_id = ? AND media = ?', [$userId, $media]);
        return $cache[$k] = $r['purged_at'] ?? null;
    } catch (Throwable $e) {
        return $cache[$k] = null;
    }
}

/** Mutagènes actifs (appliqués, dans les 24 h) d'un ADN, triés par priorité ; [] si aucune mutation. */
function mut_active(string $userId, string $media): array {
    $cache = &$GLOBALS['__mut_cache'];
    $k = 'active|' . $userId . '|' . $media;
    if (isset($cache[$k])) return $cache[$k];
    try { $row = mut_row($userId, $media); } catch (Throwable $e) { return $cache[$k] = []; }
    if (!$row['applied_at']) return $cache[$k] = [];
    $cat = mut_catalog();
    $list = array_values(array_filter($row['ports'], fn($p) => $p && isset($cat[$p['id']]) && empty($cat[$p['id']]['purge'])));
    usort($list, fn($a, $b) => $cat[$a['id']]['prio'] <=> $cat[$b['id']]['prio']);
    return $cache[$k] = $list;
}

/** Effets secondaires actifs pour cet ADN ? (oui par défaut) */
function mut_side_effects_on(string $userId, string $media): bool {
    try { return (bool)mut_row($userId, $media)['side_effects']; } catch (Throwable $e) { return true; }
}

/** Fin de la mutation active de cet ADN (timestamp), ou null. Sans échec : table absente → null. */
function mut_active_until(string $userId, string $media): ?int {
    try { $row = mut_row($userId, $media); } catch (Throwable $e) { return null; }
    return $row['applied_at'] ? strtotime($row['applied_at']) + mut_duration($row) : null;
}

/** Les recos mémorisées de cet ADN sont à recalculer (après une purge, ou à la fin d'une mutation). */
function mut_invalidate_recos(string $userId, string $media): void {
    $sign = $media === 'film' ? 'movie_id > 0' : 'movie_id < 0';
    db_execute("UPDATE recommendation_feedback SET is_active = 0 WHERE user_id = ? AND {$sign} AND is_active = 1 AND outcome = 'pending'", [$userId]);
}

/** Côté occupé : mutation active, ou délai de 24 h après une réinitialisation. */
function mut_busy(array $row): bool {
    return (bool)$row['applied_at'] || ($row['cooldown_until'] && strtotime($row['cooldown_until']) > time());
}

function mut_doses(array $row): int {
    return count(array_filter($row['ports'], fn($p) => $p && $p['id'] === 'purge'));
}

/** État complet pour la page (les deux ADN, le niveau, les verrous, les options). */
function mut_state(string $userId): array {
    $cat  = mut_catalog();
    $seq  = mut_seq($userId);
    $out  = ['ports_open' => $seq['ports'], 'aurum' => mut_aurum($userId), 'sides' => [], 'items' => [], 'now' => time()];
    foreach (MUT_MEDIA as $media) {
        $r = mut_row($userId, $media);
        $out['sides'][$media] = [
            'ports'            => $r['ports'],
            'applied_until'    => $r['applied_at'] ? strtotime($r['applied_at']) + mut_duration($r) : null,
            'cooldown_until'   => $r['cooldown_until'] && strtotime($r['cooldown_until']) > time() ? strtotime($r['cooldown_until']) : null,
            'purge_lock_until' => $r['purge_lock_until'] && strtotime($r['purge_lock_until']) > time() ? strtotime($r['purge_lock_until']) : null,
            'side_effects'     => (bool)$r['side_effects'],
        ];
    }
    foreach ($cat as $id => $m) {
        if (!empty($m['hidden'])) continue;
        $lock = mut_lock($userId, $id);
        if ($lock === 'aurum') continue;   // Aurum : invisible hors Symbiotes
        $out['items'][$id] = ['lock' => $lock, 'progress' => $lock === 'seq' ? seq_unlock_progress($m['code'], $seq['points']) : null];
    }
    // Options des réglages
    $out['amp_dirs'] = array_combine(MUT_AXES, array_map(fn($a) => mut_amp_dir($userId, $a), MUT_AXES));
    $b = mut_badges($userId);
    $out['pol'] = ['disc' => isset($b['POLARIZED']), 'unan' => isset($b['MASTER_CONSENSUS'])];
    // Genres de la Greffe : profil type (aperçu des barres) pour ceux qui sont ouverts
    $out['genres'] = [];
    $pool = null;
    foreach (mut_genre_counts($userId) as $g => $n) {
        $open = $n >= MUT_GENRE_MIN;
        if ($open && $pool === null) { require_once __DIR__ . '/recommendation_logic.php'; $pool = reco_pool_index(); }
        $dna = $open ? array_map(fn($v) => round($v, 1), mut_genre_dna($pool, $g, null)) : null;
        $out['genres'][] = ['value' => $g, 'count' => $n, 'open' => $open, 'adn' => $dna ?: null];
    }
    $out['decades'] = MUT_DECADES;
    // Liens (Clonage, Hybridation) avec leurs deux ADN, pour l'aperçu des barres
    $out['friends'] = [];
    $friends = mut_friends($userId);
    if ($friends) {
        require_once __DIR__ . '/ratings_logic.php';
        foreach ($friends as $fid => $name) {
            $f = get_user_adn($fid)['scores'] ?? [];
            $sr = get_user_series_adn($fid)['scores'] ?? [];
            // ADN vide de ce côté (rien noté) : pas d'aperçu, plutôt qu'un ADN à zéro
            $bars = fn($sc) => array_filter($sc, fn($v) => (float)$v != 0.0)
                ? array_combine(MUT_AXES, array_map(fn($i) => round((float)($sc[$i] ?? 0), 1), range(0, 7))) : null;
            $out['friends'][] = ['value' => (string)$fid, 'label' => $name, 'film' => $bars($f), 'serie' => $bars($sr)];
        }
    }
    $out['authors'] = [];
    foreach (mut_authors($userId) as $key => $a) $out['authors'][] = ['value' => $key, 'label' => $a['label'], 'count' => $a['count']];
    $out['retro'] = [];
    foreach (mut_retro_counts($userId) as $months => $n) $out['retro'][] = ['value' => $months, 'count' => $n, 'open' => $n >= MUT_RETRO_MIN];
    $u = db_fetch_one('SELECT phenotype_badge FROM users WHERE id = ?', [$userId]);
    $out['phenotype'] = $u['phenotype_badge'] ?? null;
    return $out;
}

// ─────────────────────────────────────────────────────────────────────────────
// ACTIONS (toutes vérifiées ici : le navigateur n'est jamais cru sur parole)
// ─────────────────────────────────────────────────────────────────────────────

/** Réglage valide pour ce mutagène ? Renvoie les paramètres nettoyés, ou une chaîne d'erreur. */
function mut_clean_params(string $userId, string $id, array $params) {
    $m = mut_catalog()[$id];
    switch ($m['config']) {
        case 'axis':
            $axis = (string)($params['axis'] ?? '');
            if (!in_array($axis, MUT_AXES, true)) return __('laboratoire.axe_inconnu');
            if ($id === 'amp' && mut_amp_dir($userId, $axis) === 0) return __('laboratoire.faut_badge_trait');
            return ['axis' => $axis];
        case 'sculpt':
            $values = [];
            foreach (MUT_AXES as $a) $values[$a] = max(-10.0, min(10.0, round((float)($params['values'][$a] ?? 0), 1)));
            return ['values' => $values];
        case 'options':
            $opt = (string)($params['opt'] ?? '');
            if ($id === 'epo') return in_array((int)$opt, MUT_DECADES, true) ? ['opt' => (int)$opt] : __('laboratoire.decennie_inconnue');
            if ($id === 'gen') return (mut_genre_counts($userId)[$opt] ?? 0) >= MUT_GENRE_MIN ? ['opt' => $opt] : __('laboratoire.genre_encore_ouvert');
            if ($id === 'emp' || $id === 'fus') return isset(mut_friends($userId)[$opt]) ? ['opt' => $opt] : __('laboratoire.lien_disponible');
            if ($id === 'sig') return isset(mut_authors($userId)[$opt]) ? ['opt' => $opt] : __('laboratoire.realisateur_inconnu');
            if ($id === 'reg') return (mut_retro_counts($userId)[(int)$opt] ?? 0) >= MUT_RETRO_MIN ? ['opt' => (int)$opt] : __('laboratoire.assez_notes_date');
            if ($id === 'pol') {
                $b = mut_badges($userId);
                if ($opt === 'disc' && isset($b['POLARIZED'])) return ['opt' => 'disc'];
                if ($opt === 'unan' && isset($b['MASTER_CONSENSUS'])) return ['opt' => 'unan'];
                return __('laboratoire.mode_verrouille');
            }
            return __('laboratoire.reglage_inconnu');
        default:
            return [];
    }
}

/** Pose un mutagène dans un port. Renvoie null si c'est fait, sinon le message d'erreur. */
function mut_set_port(string $userId, string $media, int $slot, string $id, array $params): ?string {
    $cat = mut_catalog();
    if (!in_array($media, MUT_MEDIA, true) || $slot < 0 || $slot >= MUT_SLOTS) return __('laboratoire.port_inconnu');
    $m = $cat[$id] ?? null;
    if (!$m || !empty($m['expr']) || !empty($m['hidden'])) return __('laboratoire.mutagene_inconnu');
    if (mut_lock($userId, $id)) return __('laboratoire.mutagene_encore_disponible');
    if (!empty($m['media']) && !in_array($media, $m['media'], true)) return __('laboratoire.mutagene_applique_cet_adn');

    $row = mut_row($userId, $media);
    if ($row['applied_at']) return __('laboratoire.mutation_active_reinitialisez_abord');
    if (!empty($m['gold']) !== ($slot === MUT_GOLD)) return __('laboratoire.port_dore_accepte_mutagenes_aurum');
    if (!empty($m['purge'])) {
        if ($row['purge_lock_until'] && strtotime($row['purge_lock_until']) > time()) return __('laboratoire.purge_recharge_cet_adn');
        if (($row['ports'][$slot]['id'] ?? null) === 'purge') return __('laboratoire.port_contient_deja_dose');
        // la purge force aussi les ports scellés
    } else {
        if (mut_busy($row)) return __('laboratoire.nouvelle_mutation_possible_fin_delai');
        if (empty($m['gold']) && $slot >= mut_seq($userId)['ports']) return __('laboratoire.port_scelle_2');
        foreach ($row['ports'] as $i => $p) if ($p && $p['id'] === $id && $i !== $slot) return __('laboratoire.mutagene_deja_pose_cote');
    }
    $clean = mut_clean_params($userId, $id, $params);
    if (is_string($clean)) return $clean;
    $row['ports'][$slot] = ['id' => $id, 'params' => $clean];
    mut_save($row);
    return null;
}

function mut_clear_port(string $userId, string $media, int $slot): ?string {
    if (!in_array($media, MUT_MEDIA, true) || $slot < 0 || $slot >= MUT_SLOTS) return __('laboratoire.port_inconnu');
    $row = mut_row($userId, $media);
    if ($row['applied_at']) return __('laboratoire.mutation_active_reinitialisez_abord');
    $row['ports'][$slot] = null;
    mut_save($row);
    return null;
}

/** Effets secondaires de cet ADN, activés ou coupés (pas pendant une mutation active). */
function mut_set_side_effects(string $userId, string $media, bool $on): ?string {
    if (!in_array($media, MUT_MEDIA, true)) return __('laboratoire.adn_inconnu');
    $row = mut_row($userId, $media);
    if ($row['applied_at']) return __('laboratoire.mutation_active_reinitialisez_abord');
    $row['side_effects'] = $on ? 1 : 0;
    mut_save($row);
    return null;
}

/** Vide tous les ports. Une mutation active s'arrête, mais son délai de 24 h continue de courir. */
function mut_reset(string $userId): void {
    foreach (MUT_MEDIA as $media) {
        $row = mut_row($userId, $media);
        $wasApplied = (bool)$row['applied_at'];
        if ($wasApplied) {
            $row['cooldown_until'] = date('Y-m-d H:i:s', strtotime($row['applied_at']) + mut_duration($row));
            $row['applied_at'] = null;
        }
        $row['ports'] = array_fill(0, MUT_SLOTS, null);
        mut_save($row);
        if ($wasApplied) mut_invalidate_recos($userId, $media);
    }
}

/** Mutagènes qui font une mutation (ni dose de purge, ni Catalyseur ou Fixateur seuls) : sans eux, rien à appliquer. */
function mut_core(array $ports): array {
    $cat = mut_catalog();
    return array_filter($ports, fn($p) => $p && empty($cat[$p['id']]['purge']) && (empty($cat[$p['id']]['gold']) || !empty($cat[$p['id']]['core'])));
}

/** Applique les côtés prêts (mutagènes posés, pas de dose de purge, pas de délai). Renvoie les côtés appliqués. */
function mut_apply(string $userId): array {
    $done = [];
    foreach (MUT_MEDIA as $media) {
        $row = mut_row($userId, $media);
        if (!mut_core($row['ports']) || mut_busy($row) || mut_doses($row) > 0) continue;
        // revérifie chaque mutagène (niveau, badge ou statut Symbiote perdus entre-temps)
        foreach ($row['ports'] as $i => $p) if ($p && mut_lock($userId, $p['id'])) $row['ports'][$i] = null;
        if (!mut_core($row['ports'])) { mut_save($row); continue; }
        $row['applied_at'] = date('Y-m-d H:i:s');
        mut_save($row);
        $done[] = $media;
    }
    return $done;
}

/** Purge CAS9 d'un ADN : trois doses posées, pas de mutation active, pas de recharge en cours. */
function mut_purge(string $userId, string $media): ?string {
    if (!in_array($media, MUT_MEDIA, true)) return __('laboratoire.adn_inconnu');
    $row = mut_row($userId, $media);
    if (mut_doses($row) < MUT_PURGE_DOSES) return __('laboratoire.faut_trois_doses_cote');
    if ($row['applied_at']) return __('laboratoire.mutation_active_reinitialisez_abord');
    if ($row['purge_lock_until'] && strtotime($row['purge_lock_until']) > time()) return __('laboratoire.purge_recharge_cet_adn');
    $row['purged_at']        = date('Y-m-d H:i:s');
    $row['purge_lock_until'] = date('Y-m-d H:i:s', time() + MUT_PURGE_LOCK);
    $row['ports']            = array_fill(0, MUT_SLOTS, null);
    mut_save($row);

    // ADN recalculé sans les notes d'avant, recos à refaire
    require_once __DIR__ . '/ratings_logic.php';
    if ($media === 'film') update_user_dna($userId); else update_user_series_dna($userId);
    mut_invalidate_recos($userId, $media);
    return null;
}

/**
 * Purges CAS9 en place (widget « Purges CAS9 » de l'admin), les plus récentes d'abord, avec le nombre de notes
 * qu'elles font ignorer.
 */
function mut_purges(int $limit = 50): array {
    try {
        $rows = db_fetch_all('SELECT m.user_id, m.media, m.purged_at, m.purge_lock_until, u.username
                                FROM user_mutations m LEFT JOIN users u ON u.id = m.user_id
                               WHERE m.purged_at IS NOT NULL ORDER BY m.purged_at DESC LIMIT ' . max(1, $limit));
    } catch (Throwable $e) {
        return [];
    }
    foreach ($rows as &$r) {
        $table = $r['media'] === 'film' ? 'ratings' : 'series_ratings';
        $r['hidden'] = (int)(db_fetch_one("SELECT COUNT(*) AS n FROM {$table} WHERE user_id = ? AND rated_at < ?",
                                          [$r['user_id'], $r['purged_at']])['n'] ?? 0);
    }
    unset($r);
    return $rows;
}

/**
 * Annule une purge CAS9 (admin) : les notes d'avant comptent de nouveau, ADN et recos recalculés.
 * Les notes n'ont jamais été effacées. La recharge de 30 jours reste : pas de nouvelle purge tout de suite.
 */
function mut_unpurge(string $userId, string $media): ?string {
    if (!in_array($media, MUT_MEDIA, true)) return __('laboratoire.adn_inconnu');
    $row = mut_row($userId, $media);
    if (!$row['purged_at']) return __('laboratoire.aucune_purge_cet_adn');
    $row['purged_at'] = null;
    mut_save($row);
    require_once __DIR__ . '/ratings_logic.php';
    if ($media === 'film') update_user_dna($userId); else update_user_series_dna($userId);
    mut_invalidate_recos($userId, $media);
    return null;
}

/** Phénotype : badge dont le titre s'affiche sous le pseudo (null pour l'enlever). */
function mut_set_phenotype(string $userId, ?string $badgeId): ?string {
    if (mut_lock($userId, 'mrk')) return __('laboratoire.mutagene_encore_disponible');
    if ($badgeId !== null && !isset(mut_badges($userId)[$badgeId])) return __('laboratoire.badge_non_obtenu');
    db_execute('UPDATE users SET phenotype_badge = ? WHERE id = ?', [$badgeId, $userId]);
    return null;
}

// ─────────────────────────────────────────────────────────────────────────────
// SÉQUENCEUR : effet des mutagènes actifs sur le calcul des résonances
// ─────────────────────────────────────────────────────────────────────────────

/** Axe de la Mutation spontanée : tiré une fois par jour et par membre, jamais affiché. */
function mut_random_axis(string $userId): array {
    $h = crc32($userId . '|' . date('Y-m-d'));
    return ['axis' => MUT_AXES[$h % count(MUT_AXES)], 'delta' => ($h >> 8) % 2 ? 4.0 : -4.0];
}

/** ADN moyen d'un genre (contenus du même type, ou tous si $type est null), pour la Greffe de genre. */
function mut_genre_dna(array $pool, string $genre, ?string $type): array {
    $sum = []; $n = [];
    foreach ($pool as $c) {
        if (($type !== null && $c['type'] !== $type) || !in_array($genre, $c['genres'] ?? [], true)) continue;
        foreach ($c['dna'] as $k => $v) { $sum[$k] = ($sum[$k] ?? 0) + $v; $n[$k] = ($n[$k] ?? 0) + 1; }
    }
    $out = [];
    foreach ($sum as $k => $v) $out[$k] = $v / $n[$k];
    return $out;
}

/** Bornes de polarisation (quart le plus clivant / quart le plus unanime) parmi les films notés par la communauté. */
function mut_polarization_index(): array {
    static $idx = null;
    if ($idx !== null) return $idx;
    $vals = [];
    foreach (db_fetch_all('SELECT tmdb_id, polarization_index FROM movies WHERE polarization_index IS NOT NULL AND total_votes >= 3') as $r) {
        $vals[(int)$r['tmdb_id']] = (float)$r['polarization_index'];
    }
    $sorted = array_values($vals);
    sort($sorted);
    $n = count($sorted);
    return $idx = ['map' => $vals,
                   'low'  => $n ? $sorted[(int)floor($n * 0.25)] : 0.0,
                   'high' => $n ? $sorted[(int)min($n - 1, floor($n * 0.75))] : 0.0];
}

/**
 * Applique les mutagènes actifs au calcul : renvoie [$neighbours, $candidates, $opt, $extra] transformés.
 * $extra : ['explore_factor' => float, 'serie_b' => int] pour _reco_select.
 * Appelé seulement si mut_active() n'est pas vide.
 */
function mut_apply_to_engine(string $userId, string $type, array $muts, array $neighbours, array $candidates, array $pool): array {
    $extra   = ['explore_factor' => 1.0, 'serie_b' => 1, 'synthetic' => false, 'silenced' => [], 'dampened' => [], 'author' => null];
    $boost   = false;   // Catalyseur (AU-01), appliqué en premier (prio −1)
    $side    = mut_side_effects_on($userId, $type === 'movie' ? 'film' : 'serie');   // contreparties (coupables par le membre)
    $lessExplore = 0;   // effets secondaires : exploration divisée par 2 à chaque fois
    $lessSerieB  = 0;
    $shift   = function (array &$ns, string $axis, float $d) { foreach ($ns as &$n) if (isset($n['dna'][$axis])) $n['dna'][$axis] = max(-10.0, min(10.0, $n['dna'][$axis] + $d)); unset($n); };
    $mirror  = function (array &$ns, string $axis) { foreach ($ns as &$n) if (isset($n['dna'][$axis])) $n['dna'][$axis] = -$n['dna'][$axis]; unset($n); };

    foreach ($muts as $p) {
        $par = $p['params'] ?? [];
        switch ($p['id']) {
            case 'cat':   // Catalyseur : les mutagènes suivants frappent plus fort
                $boost = true;
                break;
            case 'reg':   // Rétromutation : seules les notes d'avant comptent (purge comprise)
                require_once __DIR__ . '/recommendation_logic.php';
                $neighbours = reco_neighbours_until($userId, date('Y-m-d H:i:s', strtotime('-' . (int)($par['opt'] ?? 3) . ' months')));
                break;
            case 'emp':   // Clonage : les notes du Lien à la place des vôtres (ce que vous avez vu reste exclu)
                if (isset(mut_friends($userId)[(string)($par['opt'] ?? '')])) {
                    require_once __DIR__ . '/recommendation_logic.php';
                    $neighbours = reco_neighbours((string)$par['opt']);
                }
                break;
            case 'fus':   // Hybridation : vos notes et celles du Lien, à poids égal
                if (isset(mut_friends($userId)[(string)($par['opt'] ?? '')])) {
                    require_once __DIR__ . '/recommendation_logic.php';
                    $theirs = reco_neighbours((string)$par['opt']);
                    $mine   = array_sum(array_map(fn($n) => abs((float)($n['w'] ?? 0)), $neighbours));
                    $other  = array_sum(array_map(fn($n) => abs((float)($n['w'] ?? 0)), $theirs));
                    $k = ($mine > 0 && $other > 0) ? $mine / $other : 1.0;
                    foreach ($theirs as $n) { if (isset($n['w'])) $n['w'] *= $k; $neighbours[] = $n; }
                }
                break;
            case 'sig':   // Empreinte d'auteur : ses films non vus prennent jusqu'à 2 places (3 avec le Catalyseur)
                $who = (string)($par['opt'] ?? '');
                if ($who !== '') $extra['author'] = ['who' => $who, 'slots' => $boost ? 3 : 2];
                if ($side) $lessExplore++;
                break;
            case 'scu':   // Génome de synthèse : un seul voisin, l'ADN réglé à la main
                $neighbours = [['key' => 'synthetic', 'type' => $type, 'id' => 0, 'title' => __('laboratoire.genome_synthese'),
                                'dna' => $par['values'] ?? [], 'samples' => [], 'genres' => [], 'people' => null, 'like' => 10, 'w' => 1.0]];
                $extra['synthetic'] = true;
                break;
            case 'gen':   // Greffe de genre : le profil type du genre s'ajoute aux contenus aimés
                $dna = mut_genre_dna($pool, (string)($par['opt'] ?? ''), $type);
                if (count($dna) >= 4) {
                    $graft = ['key' => 'graft', 'type' => $type, 'id' => 0, 'title' => __('laboratoire.greffe') . ($par['opt'] ?? ''),
                              'dna' => $dna, 'samples' => [], 'genres' => [(string)$par['opt']], 'people' => null, 'like' => 10, 'w' => 1.0];
                    // poids comparable à un tiers des contenus aimés : le genre pèse sans tout écraser
                    $copies = max(1, (int)round(count(array_filter($neighbours, fn($n) => ($n['w'] ?? 0) > 0.3)) / 3));
                    if ($boost) $copies *= 2;   // Catalyseur : le genre pèse deux fois plus
                    if ($side) foreach ($neighbours as &$n) { if (isset($n['w'])) $n['w'] *= 0.85; } unset($n);   // effet secondaire
                    for ($i = 0; $i < $copies; $i++) $neighbours[] = $graft;
                }
                break;
            case 'ant':   // Négatif : les 8 axes en miroir
                foreach (MUT_AXES as $a) $mirror($neighbours, $a);
                break;
            case 'amp':   // Surexpression : +5 vers le pôle du badge, −2 sur l'axe lié (+8 / −3 avec le Catalyseur)
                $a = (string)($par['axis'] ?? '');
                $d = mut_amp_dir($userId, $a);
                if ($d !== 0) {
                    $shift($neighbours, $a, ($boost ? 8.0 : 5.0) * $d);
                    if ($side) $shift($neighbours, MUT_SIDE[$a], ($boost ? -3.0 : -2.0) * $d);   // effet secondaire
                }
                break;
            case 'inv':   // Allèle miroir : un axe (effet secondaire : l'axe lié compte moitié moins)
                $a = (string)($par['axis'] ?? '');
                $mirror($neighbours, $a);
                if ($side && isset(MUT_SIDE[$a])) $extra['dampened'][] = MUT_SIDE[$a];
                break;
            case 'rnd':   // Mutation spontanée : un axe du jour décalé de ±4 (±6 avec le Catalyseur)
                $r = mut_random_axis($userId);
                $shift($neighbours, $r['axis'], $r['delta'] * ($boost ? 1.5 : 1.0));
                break;
            case 'neu':   // Silenceur : l'axe ne compte plus
                $extra['silenced'][] = (string)($par['axis'] ?? '');
                break;
            case 'epo':   // Datation : une décennie
                $from = (int)($par['opt'] ?? 0);
                $candidates = array_filter($candidates, fn($c) => $c['year'] && $c['year'] >= $from && $c['year'] < $from + 10);
                break;
            case 'fmt':   // Dose courte : films de moins de 90 min (durée connue)
                $candidates = array_filter($candidates, fn($c) => ($c['runtime'] ?? 0) > 0 && $c['runtime'] < 90);
                break;
            case 'pol':   // Polarité : le quart le plus clivant, ou le plus unanime
                $pi = mut_polarization_index();
                $disc = ($par['opt'] ?? '') === 'disc';
                $candidates = array_filter($candidates, function ($c) use ($pi, $disc) {
                    $v = $pi['map'][$c['id']] ?? null;
                    return $c['type'] === 'movie' && $v !== null && ($disc ? $v >= $pi['high'] : $v <= $pi['low']);
                });
                break;
            case 'srb':   // Souche B : deux places pour les films modestes qui résonnent (trois avec le Catalyseur)
                $extra['serie_b'] = $boost ? 3 : 2;
                if ($side) $lessExplore++;   // effet secondaire : moins d'exploration
                break;
            case 'ins':   // Entropie : deux fois plus d'exploration (trois avec le Catalyseur)
                $extra['explore_factor'] = $boost ? 3.0 : 2.0;
                if ($side) $lessSerieB++;    // effet secondaire : la place « série B » disparaît
                break;
        }
    }
    $extra['explore_factor'] *= 0.5 ** $lessExplore;
    $extra['serie_b'] = max(0, $extra['serie_b'] - $lessSerieB);
    return [$neighbours, $candidates, $extra];
}
