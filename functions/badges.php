<?php
require_once __DIR__ . '/i18n.php';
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
            'label' => __('badges.pionnier'), 'color' => '#9dffb0',
            'description' => __('badges.sujet_identifie_parmi_50_premiers')
        ],
        'IDENTIFIED' => [
            'label' => __('badges.identite_complete'), 'color' => '#40e0d0',
            'description' => __('badges.avatar_description_parametres_etes')
        ],

        // ── SÉANCES ───────────────────────────────────────────────────────────────────
        'HOST_CLUSTER' => [
            'label' => __('badges.hote_cluster'), 'color' => '#a7c7e7',
            'description' => __('badges.organisme_parasite_dominant_avez')
        ],
        'SOCIAL_UNIT' => [
            'label' => __('badges.unite_sociale'), 'color' => '#9dffb0',
            'description' => __('badges.instinct_gregaire_surdeveloppe_sujet')
        ],
        'STOWAWAY' => [
            'label' => __('badges.passager_clandestin'), 'color' => '#ff4d4d',
            'description' => __('badges.organisme_passif_survivez_dans')
        ],

        // ── ALGORITHME & COMPORTEMENT ─────────────────────────────────────────────────
        'CONSENSUS' => [
            'label' => __('badges.influenceur'), 'color' => '#7fffd4',
            'description' => __('badges.donnees_ont_influence_seances')
        ],
        'POLARIZED' => [
            'label' => __('badges.anticonformiste'), 'color' => '#ffa500',
            'description' => __('badges.reponse_immunitaire_violente_face')
        ],
        'MASTER_CONSENSUS' => [
            'label' => __('badges.maitre_consensus'), 'color' => '#B8A7E7',
            'description' => __('badges.alignement_parfait_norme_algorithme')
        ],
        'PERFECT_RESONANCE' => [
            'label' => __('badges.resonance_parfaite'), 'color' => '#ffd700',
            'description' => __('badges.algorithme_predit_chacune_impulsions')
        ],
        'CHAOS_EXPLORER' => [
            'label' => __('badges.explorateur_failles'), 'color' => '#ff0055',
            'description' => __('badges.appetit_mutations_genetiques_etes')
        ],

        // ── PALIERS DE VOLUME (films, saisons et épisodes analysés) ───────────────────
        'VOL_1' => [
            'label' => __('badges.sujet_eveille'), 'color' => '#a7c7e7',
            'description' => __('badges.ouverture_paupieres_fonctions')
        ],
        'VOL_25' => [
            'label' => __('badges.sequenceur_assidu'), 'color' => '#9dffb0',
            'description' => __('badges.metabolisme_accelere_conscience')
        ],
        'VOL_50' => [
            'label' => __('badges.archiviste'), 'color' => '#E8C07A',
            'description' => __('badges.classification_cours_biais_cognitifs')
        ],
        'VOL_100' => [
            'label' => __('badges.grand_archiviste'), 'color' => '#B8A7E7',
            'description' => __('badges.masse_critique_archives_validee')
        ],
        'VOL_150' => [
            'label' => __('badges.maitre_donnees'), 'color' => '#ffd700',
            'description' => __('badges.developpement_cerebral_hypertrophie')
        ],
        'VOL_200' => [
            'label' => __('badges.memoire_vive'), 'color' => '#40e0d0',
            'description' => __('badges.capacite_absorption_visuelle')
        ],

        // ── TEMPORALITÉ & SAISONS ─────────────────────────────────────────────────────
        'NIGHT_OWL' => [
            'label' => __('badges.noctambule'), 'color' => '#B8A7E7',
            'description' => __('badges.predateur_nocturne_fonctions')
        ],
        'EARLY_BIRD' => [
            'label' => __('badges.chant_coq'), 'color' => '#E8C07A',
            'description' => __('badges.metabolisme_matinal_recepteurs')
        ],
        'GHOST_SYSTEM' => [
            'label' => __('badges.fantome_systeme'), 'color' => '#c0c0c0',
            'description' => __('badges.longevite_exceptionnelle_sujet')
        ],
        'SEASON_WINTER' => [
            'label' => __('badges.cinephile_hiver'), 'color' => '#a7c7e7',
            'description' => __('badges.hibernation_constatee_frenesie')
        ],
        'SEASON_SPRING' => [
            'label' => __('badges.cinephile_printemps'), 'color' => '#9dffb0',
            'description' => __('badges.reveil_printanier_observe_eclosion')
        ],
        'SEASON_SUMMER' => [
            'label' => __('badges.cinephile_ete'), 'color' => '#ffd700',
            'description' => __('badges.resistance_chaleur_sujet_maintient')
        ],
        'SEASON_AUTUMN' => [
            'label' => __('badges.cinephile_automne'), 'color' => '#E8C07A',
            'description' => __('badges.constitution_reserves_accumulez')
        ],

        // ── ADN : TRAITS DE CARACTÈRE ─────────────────────────────────────────────────
        // Clés DNA_<critère>_POS / _NEG : POS = pôle +10 du critère dans criteria.php (ex. Prévisible), NEG = pôle −10.
        'DNA_COMPLEXITE_POS' => [
            'label' => __('commun.chercheur_sens'), 'color' => '#ff00ff',
            'description' => __('badges.obsession_structures_complexes_sujet')
        ],
        'DNA_COMPLEXITE_NEG' => [
            'label' => __('commun.esprit_lineaire'), 'color' => '#a7c7e7',
            'description' => __('badges.besoin_sequences_simples_toute')
        ],
        'DNA_PREVISIBILITE_POS' => [
            'label' => __('commun.algorithme_stable'), 'color' => '#E8C07A',
            'description' => __('badges.besoin_predictibilite_tout_imprevu')
        ],
        'DNA_PREVISIBILITE_NEG' => [
            'label' => __('commun.chasseur_entropie'), 'color' => '#B8A7E7',
            'description' => __('badges.instinct_traqueur_sujet_fascine')
        ],
        'DNA_INTENSITE_POS' => [
            'label' => __('commun.emetteur_empathique'), 'color' => '#ff6b6b',
            'description' => __('badges.surcharge_emotionnelle_chronique')
        ],
        'DNA_INTENSITE_NEG' => [
            'label' => __('commun.cur_silicium'), 'color' => '#a7c7e7',
            'description' => __('badges.isolation_thermique_parfaite_systeme')
        ],
        'DNA_MALAISE_POS' => [
            'label' => __('commun.cobaye_angoisse'), 'color' => '#ff4d4d',
            'description' => __('badges.addiction_stimuli_anxiogenes_glandes')
        ],
        'DNA_MALAISE_NEG' => [
            'label' => __('commun.zone_confort'), 'color' => '#9dffb0',
            'description' => __('badges.instinct_preservation_evitement')
        ],
        'DNA_STYLISATION_POS' => [
            'label' => __('commun.esthete_radical'), 'color' => '#40e0d0',
            'description' => __('badges.hypertrophie_nerf_optique_sujet')
        ],
        'DNA_STYLISATION_NEG' => [
            'label' => __('commun.puriste_du'), 'color' => '#c0c0c0',
            'description' => __('badges.rejet_artifice_seule_structure_brute')
        ],
        'DNA_DYNAMIQUE_POS' => [
            'label' => __('commun.accro_adrenaline'), 'color' => '#ff4500',
            'description' => __('badges.dependance_rythmes_cardiaques_eleves')
        ],
        'DNA_DYNAMIQUE_NEG' => [
            'label' => __('commun.chrono_dilatateur'), 'color' => '#a7c7e7',
            'description' => __('badges.appreciation_cycles_lents_sujet')
        ],
        'DNA_DEPAYSEMENT_POS' => [
            'label' => __('commun.explorateur_orbital'), 'color' => '#ffd700',
            'description' => __('badges.besoin_expansion_constant_sujet')
        ],
        'DNA_DEPAYSEMENT_NEG' => [
            'label' => __('commun.gardien_sas'), 'color' => '#c0c0c0',
            'description' => __('badges.sedentarite_securitaire_organisme')
        ],
        'DNA_COHERENCE_POS' => [
            'label' => __('commun.ancrage_terrestre'), 'color' => '#E8C07A',
            'description' => __('badges.besoin_vital_realisme_systeme_refuse')
        ],
        'DNA_COHERENCE_NEG' => [
            'label' => __('commun.vibreur_etrange'), 'color' => '#B8A7E7',
            'description' => __('badges.tolerance_maximale_anomalies_gravite')
        ],

        // ── ANOMALIES (SECRET) ────────────────────────────────────────────────────────
        'ANOMALY_X3' => [
            'label' => __('badges.vision_trouble'), 'color' => '#ff00ff',
            'description' => __('badges.exposition_repetee_radiations')
        ],
        'KONAMI' => [
            'label' => __('badges.anomalie_detectee'), 'color' => '#ff0055',
            'description' => __('badges.signal_inconnu_traverse_interface')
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
