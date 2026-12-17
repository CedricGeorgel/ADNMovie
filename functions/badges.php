<?php
/**
 * FUNCTIONS/BADGES.PHP
 * Les badges : la liste (get_badge_library) et leur attribution (check_and_award_badges).
 * Référence de travail : base Notion « Succès » du projet ADNMovie.
 * Les badges obtenus sont rangés dans la table user_badges (user_id, badge_id, earned_at).
 */

require_once __DIR__ . '/core_db.php';

/** Texte affiché quand une personne n'a pas écrit de description (voir user.php / adn.php). */
const DEFAULT_PROFILE_DESCRIPTION = "Spécimen trouvé dans une salle sombre de cinéma, l'identification n'a pas encore été faite, mais le spécimen semble se plaire sur un canapé devant un bon film.";

/**
 * Score mémorisé (recommendation_feedback.score_at_reco, de 0 à 1) à partir duquel une résonance
 * s'affiche à 95 %, le maximum (voir reco_match_percent : 55 + score × 40, arrondi, plafonné à 95).
 */
const BADGE_PERFECT_RESONANCE_SCORE = 0.9875;

/** Traits ADN : goût moyen à atteindre sur un critère (échelle −10 / +10), et nombre de notes de ce critère. */
const BADGE_DNA_THRESHOLD = 6.0;
const BADGE_DNA_MIN_NOTES = 10;

/** Paliers de volume : nombre d'analyses => clé du badge. */
const BADGE_VOLUME_LEVELS = [1 => 'VOL_1', 25 => 'VOL_25', 50 => 'VOL_50', 100 => 'VOL_100', 150 => 'VOL_150', 200 => 'VOL_200'];

/**
 * Liste de tous les badges. La description tient en deux lignes séparées par \n :
 * le texte d'ambiance, puis la condition d'obtention (affichée en dessous dans l'infobulle).
 */
function get_badge_library(): array {
    return [
        // ── HISTORIQUE & STATUTS ──────────────────────────────────────────────────────
        'EARLY_ADOPTER' => [
            'label' => 'Pionnier', 'color' => '#9dffb0',
            'description' => "Sujet identifié parmi les 50 premiers spécimens du réseau. Une souche originelle d'une valeur inestimable.\nParmi les 50 premiers inscrits."
        ],
        'IDENTIFIED' => [
            'label' => 'Identité Complète', 'color' => '#40e0d0',
            'description' => "Avatar et description paramétrés. Vous n'êtes plus une simple adresse IP anonyme.\nAvoir téléversé votre propre avatar et rédigé votre description."
        ],

        // ── SÉANCES ───────────────────────────────────────────────────────────────────
        'HOST_CLUSTER' => [
            'label' => 'Hôte du Cluster', 'color' => '#a7c7e7',
            'description' => "Organisme parasite dominant. Vous avez créé des nids de visionnage pour y attirer d'autres congénères.\n2 séances de visionnage créées."
        ],
        'SOCIAL_UNIT' => [
            'label' => 'Unité Sociale', 'color' => '#9dffb0',
            'description' => "Instinct grégaire surdéveloppé. Le sujet s'épanouit au contact répété d'autres colonies.\n10 séances rejointes."
        ],
        'STOWAWAY' => [
            'label' => 'Passager Clandestin', 'color' => '#ff4d4d',
            'description' => "Organisme passif. Vous survivez dans le groupe sans produire d'énergie créative ni de retour synaptique.\nVenir à une soirée sans avoir voté pour un film de la séance."
        ],

        // ── ALGORITHME & COMPORTEMENT ─────────────────────────────────────────────────
        'CONSENSUS' => [
            'label' => 'Influenceur', 'color' => '#7fffd4',
            'description' => "Vos données ont influencé les séances de visionnage du cluster. Leader d'opinion détecté.\nAvoir noté un film proposé dans l'une de vos séances."
        ],
        'POLARIZED' => [
            'label' => 'Anticonformiste', 'color' => '#ffa500',
            'description' => "Réponse immunitaire violente face à la norme. Le sujet ne s'alimente que d'œuvres provoquant la division.\n5 films aimés à fort indice de polarisation (> 1.5)."
        ],
        'MASTER_CONSENSUS' => [
            'label' => 'Maître du Consensus', 'color' => '#B8A7E7',
            'description' => "Alignement parfait sur la norme. Votre algorithme de pensée s'intègre sans friction.\n5 films aimés à fort indice de consensus (< 0.5)."
        ],
        'PERFECT_RESONANCE' => [
            'label' => 'Résonance Parfaite', 'color' => '#ffd700',
            'description' => "L'algorithme a prédit chacune de vos impulsions nerveuses. Vous et la machine ne faites plus qu'un seul système nerveux.\nAvoir aimé une résonance affichée à 95 %."
        ],
        'CHAOS_EXPLORER' => [
            'label' => 'Explorateur de Failles', 'color' => '#ff0055',
            'description' => "Appétit pour les mutations génétiques. Vous vous êtes nourri d'une donnée issue du Facteur Chaos.\nAvoir noté une résonance issue de la sélection Chaos."
        ],

        // ── PALIERS DE VOLUME (films, saisons et épisodes analysés) ───────────────────
        'VOL_1' => [
            'label' => 'Sujet Éveillé', 'color' => '#a7c7e7',
            'description' => "Ouverture des paupières. Les fonctions vitales sont stables, le sujet commence à observer son environnement.\n1 analyse effectuée."
        ],
        'VOL_25' => [
            'label' => 'Séquenceur Assidu', 'color' => '#9dffb0',
            'description' => "Le métabolisme s'accélère. Une conscience rudimentaire commence à se former dans vos analyses.\n25 analyses effectuées."
        ],
        'VOL_50' => [
            'label' => 'Archiviste', 'color' => '#E8C07A',
            'description' => "Classification en cours. Vos biais cognitifs deviennent statistiquement prévisibles.\n50 analyses effectuées."
        ],
        'VOL_100' => [
            'label' => 'Grand Archiviste', 'color' => '#B8A7E7',
            'description' => "Masse critique d'archives validée. Votre empreinte profil est désormais indélébile.\n100 analyses effectuées."
        ],
        'VOL_150' => [
            'label' => 'Maître des Données', 'color' => '#ffd700',
            'description' => "Développement cérébral hypertrophié. Le sujet est devenu un centre nerveux de stockage.\n150 analyses effectuées."
        ],
        'VOL_200' => [
            'label' => 'Mémoire Vive', 'color' => '#40e0d0',
            'description' => "Capacité d'absorption visuelle terrifiante. Une fragmentation neuronale est inévitable à ce stade.\n200 analyses effectuées."
        ],

        // ── TEMPORALITÉ & SAISONS ─────────────────────────────────────────────────────
        'NIGHT_OWL' => [
            'label' => 'Noctambule', 'color' => '#B8A7E7',
            'description' => "Prédateur nocturne. Vos fonctions cognitives n'atteignent leur apogée qu'une fois le soleil couché.\nPlus de 50 % des analyses entre 22 h et 4 h (min. 10 analyses)."
        ],
        'EARLY_BIRD' => [
            'label' => 'Au Chant du Coq', 'color' => '#E8C07A',
            'description' => "Métabolisme matinal. Vos récepteurs s'activent avant l'aube, quand le reste de la colonie dort encore.\nPlus de 50 % des analyses entre 4 h et 9 h (min. 10 analyses)."
        ],
        'GHOST_SYSTEM' => [
            'label' => 'Fantôme du Système', 'color' => '#c0c0c0',
            'description' => "Longévité exceptionnelle. Ce sujet survit dans nos éprouvettes depuis plus de 6 mois sans aucun signe de rejet.\nCompte de plus de 6 mois avec 10 analyses dans les 3 derniers mois."
        ],
        'SEASON_WINTER' => [
            'label' => 'Cinéphile d\'Hiver', 'color' => '#a7c7e7',
            'description' => "Pas d'hibernation constatée. Une frénésie d'analyse s'empare du sujet dès que les températures chutent.\n40 analyses au cours d'un même hiver (déc., jan., fév.)."
        ],
        'SEASON_SPRING' => [
            'label' => 'Cinéphile de Printemps', 'color' => '#9dffb0',
            'description' => "Réveil printanier. On observe une éclosion massive de nouvelles données synaptiques dans vos registres.\n40 analyses au cours d'un même printemps (mar., avr., mai)."
        ],
        'SEASON_SUMMER' => [
            'label' => 'Cinéphile d\'Été', 'color' => '#ffd700',
            'description' => "Résistance à la chaleur. Le sujet maintient une activité intense malgré la surchauffe ambiante.\n40 analyses au cours d'un même été (juin, juil., août)."
        ],
        'SEASON_AUTUMN' => [
            'label' => 'Cinéphile d\'Automne', 'color' => '#E8C07A',
            'description' => "Constitution de réserves. Vous accumulez les archives avant la période de dormance cyclique.\n40 analyses au cours d'un même automne (sep., oct., nov.)."
        ],

        // ── ADN : TRAITS DE CARACTÈRE ─────────────────────────────────────────────────
        // Clés DNA_<critère>_POS / _NEG : POS = pôle +10 du critère dans criteria.php (ex. Prévisible), NEG = pôle −10.
        'DNA_COMPLEXITE_POS' => [
            'label' => 'Chercheur de Sens', 'color' => '#ff00ff',
            'description' => "Obsession pour les structures complexes. Le sujet ne s'épanouit que lorsque son cerveau frôle la surchauffe.\nComplexité ≥ 6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_COMPLEXITE_NEG' => [
            'label' => 'Esprit Linéaire', 'color' => '#a7c7e7',
            'description' => "Besoin de séquences simples. Toute ambiguïté narrative est traitée comme une toxine par votre organisme.\nComplexité ≤ −6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_PREVISIBILITE_POS' => [
            'label' => 'Algorithme Stable', 'color' => '#E8C07A',
            'description' => "Besoin de prédictibilité. Tout imprévu est ressenti comme une erreur de codage génétique.\nPrévisibilité ≥ 6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_PREVISIBILITE_NEG' => [
            'label' => 'Chasseur d\'Entropie', 'color' => '#B8A7E7',
            'description' => "Instinct de traqueur. Le sujet est fasciné par l'incertitude et la résolution de mystères complexes.\nPrévisibilité ≤ −6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_INTENSITE_POS' => [
            'label' => 'Émetteur Empathique', 'color' => '#ff6b6b',
            'description' => "Surcharge émotionnelle chronique. Vous absorbez la douleur et la joie des autres comme une éponge biologique.\nCharge émotionnelle ≥ 6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_INTENSITE_NEG' => [
            'label' => 'Cœur de Silicium', 'color' => '#a7c7e7',
            'description' => "Isolation thermique parfaite. Votre système limbique semble être protégé par une couche de métal froid.\nCharge émotionnelle ≤ −6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_MALAISE_POS' => [
            'label' => 'Cobaye de l\'Angoisse', 'color' => '#ff4d4d',
            'description' => "Addiction aux stimuli anxiogènes. Vos glandes surrénales semblent produire du cortisol en continu.\nMalaise ≥ 6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_MALAISE_NEG' => [
            'label' => 'Zone de Confort', 'color' => '#9dffb0',
            'description' => "Instinct de préservation. Évitement strict de tout pic d'adrénaline pour maintenir un pouls stable.\nMalaise ≤ −6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_STYLISATION_POS' => [
            'label' => 'Esthète Radical', 'color' => '#40e0d0',
            'description' => "Hypertrophie du nerf optique. Le sujet pardonne toute carence narrative si la beauté du plan sature sa rétine.\nStylisation ≥ 6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_STYLISATION_NEG' => [
            'label' => 'Puriste du Code', 'color' => '#c0c0c0',
            'description' => "Rejet de l'artifice. Seule la structure brute et la lumière naturelle parviennent à stimuler vos récepteurs.\nStylisation ≤ −6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_DYNAMIQUE_POS' => [
            'label' => 'Accro à l\'Adrénaline', 'color' => '#ff4500',
            'description' => "Dépendance aux rythmes cardiaques élevés. Votre métabolisme réclame des doses massives de tension.\nDynamique ≥ 6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_DYNAMIQUE_NEG' => [
            'label' => 'Chrono-Dilatateur', 'color' => '#a7c7e7',
            'description' => "Appréciation des cycles lents. Le sujet observe le temps s'écouler.\nDynamique ≤ −6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_DEPAYSEMENT_POS' => [
            'label' => 'Explorateur Orbital', 'color' => '#ffd700',
            'description' => "Besoin d'expansion constant. Le sujet ne supporte pas le confinement et cherche sans cesse de nouveaux horizons.\nDépaysement ≥ 6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_DEPAYSEMENT_NEG' => [
            'label' => 'Gardien du Sas', 'color' => '#c0c0c0',
            'description' => "Sédentarité sécuritaire. L'organisme juge tout changement d'environnement comme une menace potentielle.\nDépaysement ≤ −6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_COHERENCE_POS' => [
            'label' => 'Ancrage Terrestre', 'color' => '#E8C07A',
            'description' => "Besoin vital de réalisme. Votre système refuse catégoriquement de quitter le plan physique.\nAncrage dans le réel ≥ 6 sur au moins 10 notes de ce critère (films et séries)."
        ],
        'DNA_COHERENCE_NEG' => [
            'label' => 'Vibreur de l\'Étrange', 'color' => '#B8A7E7',
            'description' => "Tolérance maximale aux anomalies. La gravité est pour vous une variable facultative.\nAncrage dans le réel ≤ −6 sur au moins 10 notes de ce critère (films et séries)."
        ],

        // ── ANOMALIES (SECRET) ────────────────────────────────────────────────────────
        'ANOMALY_X3' => [
            'label' => 'Vision Trouble', 'color' => '#ff00ff',
            'description' => "Exposition répétée aux radiations de l'Anomalie. Vos capteurs visuels présentent des signes de corruption irréversibles.\n3 visites de la page Anomalie."
        ],
        'KONAMI' => [
            'label' => 'Anomalie Détectée', 'color' => '#ff0055',
            'description' => "Un signal inconnu a traversé l'interface. Vous avez trouvé la fréquence interdite.\nCode de corruption."
        ],
    ];
}

/**
 * Prépare les indicateurs « avatar / description réellement modifiés » (une seule fois,
 * témoin sessions_data/.identity_v1) :
 *  - crée users.is_avatar_modified ;
 *  - marque les avatars téléversés par la personne (le serveur y ajoute ?v=<timestamp> ;
 *    l'avatar importé depuis Google/Discord n'en a pas) ;
 *  - retire le drapeau « description modifiée » posé à tort (description vide ou identique au texte par défaut).
 * Ne retire aucun badge déjà attribué.
 */
function ensure_identity_flags(): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $dir    = __DIR__ . '/../sessions_data';
    $marker = $dir . '/.identity_v1';
    if (is_file($marker)) return;

    try {
        $has = db_fetch_one(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_avatar_modified'"
        );
        if (!$has) db_execute('ALTER TABLE users ADD COLUMN is_avatar_modified TINYINT(1) NOT NULL DEFAULT 0');

        db_execute("UPDATE users SET is_avatar_modified = 1 WHERE is_avatar_modified = 0 AND avatar LIKE '%?v=%'");
        db_execute(
            "UPDATE users SET is_description_modified = 0
             WHERE is_description_modified = 1
               AND (description IS NULL OR TRIM(description) = '' OR description = ?)",
            [DEFAULT_PROFILE_DESCRIPTION]
        );

        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents($marker, date('c') . "\n");
    } catch (Throwable $e) {
        error_log('ensure_identity_flags : ' . $e->getMessage());
    }
}

/**
 * Toutes les analyses d'un membre, une ligne par analyse avec sa date (rated_at) :
 *  - films notés ou marqués vus (ratings) ;
 *  - saisons notées (season_ratings avec des critères : les lignes techniques sans note ne comptent pas) ;
 *  - épisodes notés (episode_ratings) ;
 *  - séries marquées vues ou aimées sans aucune saison notée (series_ratings), comme un film vu.
 * Renvoie [sous-requête SQL à utiliser en FROM (...) a, paramètres].
 */
function badge_analyses_sql(string $userId): array {
    $sql = "SELECT rated_at FROM ratings WHERE user_id = ?
            UNION ALL
            SELECT rated_at FROM season_ratings WHERE user_id = ? AND scores IS NOT NULL
            UNION ALL
            SELECT rated_at FROM episode_ratings WHERE user_id = ? AND scores IS NOT NULL
            UNION ALL
            SELECT sr.rated_at FROM series_ratings sr
             WHERE sr.user_id = ?
               AND NOT EXISTS (SELECT 1 FROM season_ratings s2
                               WHERE s2.user_id = sr.user_id AND s2.series_id = sr.series_id AND s2.scores IS NOT NULL)";
    return [$sql, [$userId, $userId, $userId, $userId]];
}

/**
 * Condition SQL « la résonance rf a été notée » (films : movie_id > 0 ; séries : movie_id = −tmdb_id),
 * et, avec $liked, « notée ET aimée ».
 * S'utilise dans une requête où recommendation_feedback est aliasé rf.
 */
function badge_reco_rated_sql(bool $liked = false): string {
    $r  = $liked ? ' AND r.is_liked = 1'  : '';
    $sr = $liked ? ' AND sr.is_liked = 1' : '';
    return "(
        (rf.movie_id > 0 AND EXISTS (SELECT 1 FROM ratings r WHERE r.user_id = rf.user_id AND r.movie_id = rf.movie_id{$r}))
        OR
        (rf.movie_id < 0 AND EXISTS (SELECT 1 FROM series s JOIN series_ratings sr ON sr.series_id = s.id
                                     WHERE s.tmdb_id = -rf.movie_id AND sr.user_id = rf.user_id{$sr}))
    )";
}

/**
 * Condition SQL « Passager Clandestin » : le membre ea.user_id s'est marqué présent à une soirée déjà passée,
 * dans une séance où au moins 2 films étaient proposés, sans y avoir voté pour aucun film.
 * S'utilise dans une requête où event_attendees est aliasé ea et room_events re.
 */
const BADGE_STOWAWAY_SQL = "re.event_date < CURDATE()
    AND (SELECT COUNT(*) FROM room_proposals rp WHERE rp.room_id = re.room_id) >= 2
    AND NOT EXISTS (SELECT 1 FROM room_votes rv WHERE rv.room_id = re.room_id AND rv.user_id = ea.user_id)";

/**
 * Donne « Passager Clandestin » à tous les présents des soirées passées qui n'ont pas voté.
 * À appeler AVANT de purger les soirées passées (event.php, tâche 1 du cron) : après, la trace disparaît.
 */
function award_stowaway_badges(): int {
    try {
        return (int) db_execute(
            "INSERT IGNORE INTO user_badges (user_id, badge_id, earned_at)
             SELECT DISTINCT ea.user_id, 'STOWAWAY', NOW()
             FROM event_attendees ea JOIN room_events re ON re.id = ea.event_id
             WHERE " . BADGE_STOWAWAY_SQL
        );
    } catch (Throwable $e) {
        error_log('award_stowaway_badges : ' . $e->getMessage());
        return 0;
    }
}

/**
 * Badges de traits ADN que le membre mérite aujourd'hui.
 * Pour chaque critère, son goût combine ADN films (user_dna) et ADN séries (user_series_dna),
 * chacun pesé par son nombre de notes. Il faut au moins BADGE_DNA_MIN_NOTES notes de ce critère
 * et un goût moyen ≥ +BADGE_DNA_THRESHOLD (badge _POS) ou ≤ −BADGE_DNA_THRESHOLD (badge _NEG).
 * Les critères sont lus dans la liste des badges (clés DNA_<CRITÈRE>_POS).
 *
 * @return string[]  clés des badges
 */
function badge_dna_traits(string $userId): array {
    $sum = [];   // critère => somme des moyennes × nombre de notes
    $cnt = [];   // critère => nombre de notes
    foreach (['user_dna', 'user_series_dna'] as $table) {
        foreach (db_fetch_all("SELECT criterio, avg_score, vote_count FROM {$table} WHERE user_id = ?", [$userId]) as $row) {
            $n = (int)$row['vote_count'];
            if ($n <= 0) continue;
            $c = $row['criterio'];
            $sum[$c] = ($sum[$c] ?? 0) + (float)$row['avg_score'] * $n;
            $cnt[$c] = ($cnt[$c] ?? 0) + $n;
        }
    }

    $badges = [];
    foreach (array_keys(get_badge_library()) as $badgeId) {
        if (!preg_match('/^DNA_([A-Z]+)_POS$/', $badgeId, $m)) continue;
        $c = strtolower($m[1]);
        if (($cnt[$c] ?? 0) < BADGE_DNA_MIN_NOTES) continue;
        $taste = $sum[$c] / $cnt[$c];
        if ($taste >=  BADGE_DNA_THRESHOLD) $badges[] = "DNA_{$m[1]}_POS";
        if ($taste <= -BADGE_DNA_THRESHOLD) $badges[] = "DNA_{$m[1]}_NEG";
    }
    return $badges;
}

/**
 * Vérifie et attribue les badges mérités par un membre.
 *
 * @return array  Clés des badges attribués pendant cet appel
 */
function check_and_award_badges(string $userId): array {
    ensure_identity_flags();

    $ownedBadges = array_column(
        db_fetch_all('SELECT badge_id FROM user_badges WHERE user_id = ?', [$userId]),
        'badge_id'
    );
    $owns = fn(string $badgeId): bool => in_array($badgeId, $ownedBadges, true);

    $user = db_fetch_one(
        'SELECT avatar, username, created_at, is_description_modified, is_avatar_modified, anomaly_visits
         FROM users WHERE id = ?',
        [$userId]
    );
    if (!$user) return [];

    [$analysesSql, $analysesParams] = badge_analyses_sql($userId);
    $totalAnalyses = (int) db_fetch_one(
        "SELECT COUNT(*) AS cnt FROM ({$analysesSql}) a",
        $analysesParams
    )['cnt'];

    $newBadges = [];

    $award = function (string $badgeId) use ($userId, &$ownedBadges, &$newBadges): void {
        if (in_array($badgeId, $ownedBadges, true)) return;
        db_execute(
            'INSERT IGNORE INTO user_badges (user_id, badge_id, earned_at) VALUES (?, ?, NOW())',
            [$userId, $badgeId]
        );
        $ownedBadges[] = $badgeId;
        $newBadges[]   = $badgeId;
    };

    // ── HISTORIQUE & STATUTS ──────────────────────────────────────────────────
    if (!$owns('EARLY_ADOPTER')) {
        $rank = (int) db_fetch_one(
            'SELECT COUNT(*) AS `rank` FROM users WHERE created_at <= ?',
            [$user['created_at']]
        )['rank'];
        if ($rank <= 50) $award('EARLY_ADOPTER');
    }

    // Avatar téléversé ET description réellement écrite (l'avatar importé de Google/Discord ne compte pas)
    if (!empty($user['is_avatar_modified']) && !empty($user['is_description_modified']) && !empty($user['username'])) {
        $award('IDENTIFIED');
    }

    // ── ANOMALIES ─────────────────────────────────────────────────────────────
    // Le compteur est incrémenté par anomaly.php à chaque visite.
    if ((int)($user['anomaly_visits'] ?? 0) >= 3) $award('ANOMALY_X3');

    // ── PALIERS DE VOLUME ─────────────────────────────────────────────────────
    foreach (BADGE_VOLUME_LEVELS as $min => $badgeId) {
        if ($totalAnalyses >= $min) $award($badgeId);
    }

    // ── SÉANCES ───────────────────────────────────────────────────────────────
    if (!$owns('HOST_CLUSTER')) {
        $hosted = (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM rooms WHERE host_id = ?', [$userId])['cnt'];
        if ($hosted >= 2) $award('HOST_CLUSTER');
    }

    if (!$owns('SOCIAL_UNIT')) {
        $joined = (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM room_members WHERE user_id = ?', [$userId])['cnt'];
        if ($joined >= 10) $award('SOCIAL_UNIT');
    }

    if (!$owns('STOWAWAY')) {
        $stowaway = db_fetch_one(
            'SELECT 1 FROM event_attendees ea JOIN room_events re ON re.id = ea.event_id
             WHERE ea.user_id = ? AND ' . BADGE_STOWAWAY_SQL . ' LIMIT 1',
            [$userId]
        );
        if ($stowaway) $award('STOWAWAY');
    }

    // ── ALGORITHME & COMPORTEMENT ─────────────────────────────────────────────
    // Un film proposé dans une séance dont le membre fait partie (pas n'importe quelle séance du site)
    if (!$owns('CONSENSUS')) {
        $influence = db_fetch_one(
            'SELECT 1 FROM ratings r
             JOIN room_proposals rp ON rp.movie_id = r.movie_id
             JOIN room_members rm ON rm.room_id = rp.room_id AND rm.user_id = r.user_id AND rm.is_banned = 0
             WHERE r.user_id = ? LIMIT 1',
            [$userId]
        );
        if ($influence) $award('CONSENSUS');
    }

    if (!$owns('POLARIZED') || !$owns('MASTER_CONSENSUS')) {
        $polarStats = db_fetch_one(
            'SELECT
                SUM(CASE WHEN m.polarization_index > 1.5 THEN 1 ELSE 0 END) AS polar_count,
                SUM(CASE WHEN m.polarization_index < 0.5 THEN 1 ELSE 0 END) AS consensus_count
             FROM ratings r JOIN movies m ON m.tmdb_id = r.movie_id
             WHERE r.user_id = ? AND r.is_liked = 1',
            [$userId]
        );
        if (($polarStats['polar_count'] ?? 0) >= 5) $award('POLARIZED');
        if (($polarStats['consensus_count'] ?? 0) >= 5) $award('MASTER_CONSENSUS');
    }

    if (!$owns('CHAOS_EXPLORER')) {
        $chaos = db_fetch_one(
            'SELECT 1 FROM recommendation_feedback rf
             WHERE rf.user_id = ? AND rf.is_exploration = 1 AND ' . badge_reco_rated_sql() . ' LIMIT 1',
            [$userId]
        );
        if ($chaos) $award('CHAOS_EXPLORER');
    }

    if (!$owns('PERFECT_RESONANCE')) {
        $resonance = db_fetch_one(
            'SELECT 1 FROM recommendation_feedback rf
             WHERE rf.user_id = ? AND rf.score_at_reco >= ? AND ' . badge_reco_rated_sql(true) . ' LIMIT 1',
            [$userId, BADGE_PERFECT_RESONANCE_SCORE]
        );
        if ($resonance) $award('PERFECT_RESONANCE');
    }

    // ── TEMPORALITÉ & SAISONS ─────────────────────────────────────────────────
    if ($totalAnalyses >= 10 && (!$owns('NIGHT_OWL') || !$owns('EARLY_BIRD'))) {
        $timeStats = db_fetch_one(
            "SELECT
                SUM(CASE WHEN HOUR(rated_at) >= 22 OR HOUR(rated_at) < 4 THEN 1 ELSE 0 END) AS night_count,
                SUM(CASE WHEN HOUR(rated_at) >= 4 AND HOUR(rated_at) < 9 THEN 1 ELSE 0 END) AS morning_count
             FROM ({$analysesSql}) a",
            $analysesParams
        );
        if (($timeStats['night_count'] / $totalAnalyses) > 0.5) $award('NIGHT_OWL');
        if (($timeStats['morning_count'] / $totalAnalyses) > 0.5) $award('EARLY_BIRD');
    }

    if (!$owns('GHOST_SYSTEM')) {
        $ageInMonths = (int) db_fetch_one(
            'SELECT TIMESTAMPDIFF(MONTH, created_at, NOW()) AS months FROM users WHERE id = ?',
            [$userId]
        )['months'];
        if ($ageInMonths >= 6) {
            $recentActivity = (int) db_fetch_one(
                "SELECT COUNT(*) AS cnt FROM ({$analysesSql}) a WHERE rated_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)",
                $analysesParams
            )['cnt'];
            if ($recentActivity >= 10) $award('GHOST_SYSTEM');
        }
    }

    // Une saison = une année « saisonnière » : décembre compte avec janvier et février qui suivent,
    // pour que l'hiver ne soit pas coupé en deux par le changement d'année.
    $seasonBadges = ['WINTER' => 'SEASON_WINTER', 'SPRING' => 'SEASON_SPRING', 'SUMMER' => 'SEASON_SUMMER', 'AUTUMN' => 'SEASON_AUTUMN'];
    $missingSeasons = array_filter($seasonBadges, fn($badgeId) => !$owns($badgeId));
    if ($totalAnalyses >= 40 && $missingSeasons) {
        $seasonalData = db_fetch_all(
            "SELECT
                YEAR(rated_at) + (MONTH(rated_at) = 12) AS season_year,
                CASE
                    WHEN MONTH(rated_at) IN (12, 1, 2)  THEN 'WINTER'
                    WHEN MONTH(rated_at) IN (3, 4, 5)   THEN 'SPRING'
                    WHEN MONTH(rated_at) IN (6, 7, 8)   THEN 'SUMMER'
                    ELSE 'AUTUMN'
                END AS season,
                COUNT(*) AS cnt
             FROM ({$analysesSql}) a
             GROUP BY season_year, season
             HAVING cnt >= 40",
            $analysesParams
        );
        foreach ($seasonalData as $seasonRow) {
            if (isset($missingSeasons[$seasonRow['season']])) $award($missingSeasons[$seasonRow['season']]);
        }
    }

    // ── ADN : TRAITS DE CARACTÈRE ─────────────────────────────────────────────
    foreach (badge_dna_traits($userId) as $badgeId) $award($badgeId);

    return $newBadges;
}
