<?php
require_once __DIR__ . '/functions/i18n.php';
require_once 'functions/utils.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';

$currentUser = isset($_SESSION['user_id']) ? get_user_by_id($_SESSION['user_id']) : null;
$tab         = in_array($_GET['tab'] ?? '', ['cgu', 'confidentialite', 'cookies'])
               ? $_GET['tab']
               : 'cgu';
$lastUpdate  = __('mentions_legales.date_maj_generale');
$email       = LEGAL_CONTACT_EMAIL;
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <title><?= _h('mentions_legales.titre_onglet_mentions_legales') ?></title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="ADN Movie">
    <meta property="og:description" content="<?= _h('commun.decouvrez_resonances') ?>">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
</head>
<body class="page-legal">
<div class="container">
    <?php renderHeader($currentUser); ?>

    <main class="legal-wrap">

        <nav class="legal-tabs">
            <a href="legal.php?tab=cgu"
               class="legal-tab <?= $tab === 'cgu' ? 'active' : '' ?>">
               <?= _h('mentions_legales.cgu') ?>

            </a>
            <a href="legal.php?tab=confidentialite"
               class="legal-tab <?= $tab === 'confidentialite' ? 'active' : '' ?>">
               <?= _h('mentions_legales.confidentialite_rgpd') ?>

            </a>
            <a href="legal.php?tab=cookies"
               class="legal-tab <?= $tab === 'cookies' ? 'active' : '' ?>">
               <?= _h('mentions_legales.cookies') ?>

            </a>
        </nav>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- CGU                                                            -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <section class="legal-section <?= $tab === 'cgu' ? 'active' : '' ?>">

            <h1 class="legal-h1"><?= _h('mentions_legales.conditions_generales_utilisation') ?></h1>
            <p class="legal-meta"><?= _h('mentions_legales.derniere_mise_jour', ['lastUpdate' => $lastUpdate]) ?></p>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_1_presentation_service') ?></h2>
                <p><?= __('mentions_legales.adn_movie_accessible_adresse') ?></p>
                <p><?= _h('mentions_legales.service_permet_utilisateurs_noter') ?></p>
                <p><?= __('mentions_legales.contact', ['a' => ('<a href="mailto:' . (h($email)) . '" class="legal-link">'), 'email' => h($email), '/a' => '</a>']) ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_2_acces_inscription') ?></h2>
                <p><?= _h('mentions_legales.acces_service_conditionne_creation') ?></p>
                <p><?= __('mentions_legales.age_minimum_utilisation_service') ?></p>
                <p><?= _h('mentions_legales.inscrivant_declarez_avoir_pris') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_3_utilisation_service') ?></h2>
                <p><?= _h('mentions_legales.utilisant_adn_movie_engagez') ?></p>
                <ul>
                    <li><?= _h('mentions_legales.publier_contenus_illicites_injurieux') ?></li>
                    <li><?= _h('mentions_legales.usurper_identite_autre_personne') ?></li>
                    <li><?= _h('mentions_legales.tenter_acceder_fonctionnalites') ?></li>
                    <li><?= _h('mentions_legales.utiliser_service_fins_commerciales') ?></li>
                    <li><?= _h('mentions_legales.automatiser_acces_service_bots') ?></li>
                </ul>
                <p><?= _h('mentions_legales.tout_manquement_regles_peut') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_4_contenus_publies_utilisateurs') ?></h2>
                <p><?= _h('mentions_legales.restez_proprietaire_contenus_publiez') ?></p>
                <p><?= _h('mentions_legales.adn_movie_reserve_droit_moderer') ?></p>
                <p><?= __('mentions_legales.donnees_cinematographiques_fiches') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_5_propriete_intellectuelle') ?></h2>
                <p><?= _h('mentions_legales.ensemble_service_source_interface') ?></p>
                <p><?= _h('mentions_legales.toute_reproduction_copie') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_6_limitation_responsabilite') ?></h2>
                <p><?= _h('mentions_legales.adn_movie_service_fourni_etat') ?></p>
                <ul>
                    <li><?= _h('mentions_legales.interruptions_dysfonctionnements') ?></li>
                    <li><?= _h('mentions_legales.dommages_directs_indirects') ?></li>
                    <li><?= _h('mentions_legales.contenus_publies_utilisateurs') ?></li>
                    <li><?= _h('mentions_legales.services_tiers_accessibles_via') ?></li>
                </ul>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_8_suspension_suppression_compte') ?></h2>
                <p><?= __('mentions_legales.pouvez_demander_suppression_compte', ['a' => ('<a href="mailto:' . (h($email)) . '" class="legal-link">'), 'email' => h($email), '/a' => '</a>']) ?></p>
                <p><?= _h('mentions_legales.adn_movie_reserve_droit_suspendre') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_9_modifications_cgu') ?></h2>
                <p><?= _h('mentions_legales.presentes_cgu_peuvent_etre_modifiees') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_10_droit_applicable') ?></h2>
                <p><?= _h('mentions_legales.presentes_cgu_sont_soumises_droit') ?></p>
            </div>

        </section>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- CONFIDENTIALITÉ & RGPD                                        -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <section class="legal-section <?= $tab === 'confidentialite' ? 'active' : '' ?>">

            <h1 class="legal-h1"><?= _h('mentions_legales.politique_confidentialite_rgpd') ?></h1>
            <p class="legal-meta"><?= _h('mentions_legales.derniere_mise_jour', ['lastUpdate' => $lastUpdate]) ?></p>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_1_responsable_traitement') ?></h2>
                <p><?= _h('mentions_legales.responsable_traitement_donnees') ?></p>
                <div class="legal-highlight">
                    <p><?= __('mentions_legales.cedric_georgel_strasbourg_france', ['a' => ('<a href="mailto:' . (h($email)) . '" class="legal-link">'), 'email' => h($email), '/a' => '</a>']) ?></p>
                </div>
                <p><?= _h('mentions_legales.toute_question_relative_donnees') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_2_donnees_collectees') ?></h2>
                <p><?= _h('mentions_legales.adn_movie_collecte_categories') ?></p>

                <h3><?= _h('mentions_legales.n2_1_donnees_identification_compte') ?></h3>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.donnee') ?></th><th><?= _h('mentions_legales.source') ?></th><th><?= _h('mentions_legales.finalite') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= _h('mentions_legales.identifiant_unique') ?></td><td><?= _h('mentions_legales.discord_google') ?></td><td><?= _h('mentions_legales.identifier_compte_maniere_permanente') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.nom_utilisateur') ?></td><td><?= _h('mentions_legales.discord_google') ?></td><td><?= _h('mentions_legales.affichage_public_plateforme') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.adresse_e_mail') ?></td><td><?= _h('mentions_legales.discord_google_si_fournie') ?></td><td><?= _h('mentions_legales.contact_administratif_non_affiche') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.photo_profil_avatar') ?></td><td><?= _h('mentions_legales.discord_google') ?></td><td><?= _h('mentions_legales.stockee_localement_nos_serveurs') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.fournisseur_identite') ?></td><td><?= _h('mentions_legales.choix_lors_connexion') ?></td><td><?= _h('mentions_legales.gestion_authentification') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.date_inscription_derniere_connexion') ?></td><td><?= _h('mentions_legales.generees_automatiquement') ?></td><td><?= _h('mentions_legales.gestion_compte') ?></td></tr>
                    </tbody>
                </table>

                <h3><?= _h('mentions_legales.n2_2_preferences_profil') ?></h3>
                <p><?= __('mentions_legales.donnee_centrale_service_notant_films') ?></p>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.donnee') ?></th><th><?= _h('mentions_legales.detail') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= _h('mentions_legales.notes_films') ?></td><td><?= _h('mentions_legales.scores_detailles_critere_note') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.wishlist') ?></td><td><?= _h('mentions_legales.films_souhaitez_voir') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.adn_calcule_profil') ?></td><td><?= _h('mentions_legales.scores_moyens_critere_variance') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.historique_adn') ?></td><td><?= _h('mentions_legales.snapshots_evolution_profil_dans') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.plateformes_streaming') ?></td><td><?= _h('mentions_legales.abonnements_declarez_filtrer') ?></td></tr>
                    </tbody>
                </table>

                <h3><?= _h('mentions_legales.n2_3_donnees_comportementales') ?></h3>
                <p><?= _h('mentions_legales.ameliorer_pertinence_recommandations') ?></p>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.donnee') ?></th><th><?= _h('mentions_legales.detail') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= _h('mentions_legales.resultat_recommandation') ?></td><td><?= _h('mentions_legales.film_ignore_vu_aime') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.score_pertinence_moment') ?></td><td><?= _h('mentions_legales.valeur_calculee_algorithme') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.position_affichee_dans_liste') ?></td><td><?= _h('mentions_legales.analyser_effet_position') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.taux_exploration') ?></td><td><?= _h('mentions_legales.proportion_recommandations_surprises') ?></td></tr>
                    </tbody>
                </table>

                <h3><?= _h('mentions_legales.n2_4_donnees_sociales') ?></h3>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.donnee') ?></th><th><?= _h('mentions_legales.detail') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= _h('mentions_legales.seances_groupe_rooms') ?></td><td><?= _h('mentions_legales.appartenance_role_hote_membre_date') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.messages_chat') ?></td><td><?= _h('mentions_legales.contenus_messages_echanges_dans') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.votes_propositions_films') ?></td><td><?= _h('mentions_legales.films_proposes_votes_exprimes_dans') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.evenements') ?></td><td><?= _h('mentions_legales.evenements_visionnage_crees_rejoints') ?></td></tr>
                    </tbody>
                </table>

                <h3><?= _h('mentions_legales.n2_5_contenus_crees') ?></h3>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.donnee') ?></th><th><?= _h('mentions_legales.detail') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= _h('mentions_legales.listes_films') ?></td><td><?= _h('mentions_legales.titre_description_films_inclus') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.critiques') ?></td><td><?= _h('mentions_legales.texte_libre_associe_film_visibilite') ?></td></tr>
                        <tr><td><?= _h('commun.commentaires') ?></td><td><?= _h('mentions_legales.commentaires_fiches_films_contenus') ?></td></tr>
                    </tbody>
                </table>

                <h3><?= _h('mentions_legales.n2_6_donnees_securite') ?></h3>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.donnee') ?></th><th><?= _h('mentions_legales.detail') ?></th><th><?= _h('mentions_legales.duree_conservation') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= _h('mentions_legales.adresse_ip') ?></td><td><?= _h('mentions_legales.enregistree_lors_tentatives_acces') ?></td><td>12 mois</td></tr>
                        <tr><td><?= _h('mentions_legales.page_visitee_role_requis') ?></td><td><?= _h('mentions_legales.associes_tentatives_acces') ?></td><td>12 mois</td></tr>
                    </tbody>
                </table>
                <p><?= _h('mentions_legales.donnees_sont_utilisees_fins_securite') ?></p>

                <h3><?= _h('mentions_legales.n2_7_notifications_badges') ?></h3>
                <p><?= _h('mentions_legales.conservons_historique_notifications') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_3_finalites_bases_legales') ?></h2>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.finalite') ?></th><th><?= _h('mentions_legales.base_legale_rgpd_art_6') ?></th></tr></thead>
                    <tbody>
                        <tr>
                            <td><?= _h('mentions_legales.creation_gestion_compte') ?></td>
                            <td><span class="legal-tag tag-blue">6.1.b</span> <?= _h('mentions_legales.execution_contrat') ?></td>
                        </tr>
                        <tr>
                            <td><?= _h('mentions_legales.calcul_affichage_adn') ?></td>
                            <td><span class="legal-tag tag-blue">6.1.b</span> <?= _h('mentions_legales.execution_contrat_fonctionnalite') ?></td>
                        </tr>
                        <tr>
                            <td><?= _h('mentions_legales.generation_recommandations') ?></td>
                            <td><span class="legal-tag tag-blue">6.1.b</span> <?= _h('mentions_legales.execution_contrat') ?></td>
                        </tr>
                        <tr>
                            <td><?= _h('mentions_legales.affichage_contenus_sociaux_seances') ?></td>
                            <td><span class="legal-tag tag-blue">6.1.b</span> <?= _h('mentions_legales.execution_contrat') ?></td>
                        </tr>
                        <tr>
                            <td><?= _h('mentions_legales.journaux_securite_adresses_ip') ?></td>
                            <td><span class="legal-tag tag-green">6.1.f</span> <?= _h('mentions_legales.interet_legitime_protection_contre') ?></td>
                        </tr>
                        <tr>
                            <td><?= _h('mentions_legales.amelioration_algorithme') ?></td>
                            <td><span class="legal-tag tag-green">6.1.f</span> <?= _h('mentions_legales.interet_legitime_amelioration') ?></td>
                        </tr>

                    </tbody>
                </table>
                <p><?= __('mentions_legales.profilage_automatise_adn_movie') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_4_duree_conservation') ?></h2>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.categorie_donnees') ?></th><th><?= _h('mentions_legales.duree') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= _h('mentions_legales.donnees_compte_nom_email_avatar') ?></td><td><?= _h('mentions_legales.jusqu_suppression_anonymisation') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.profil_adn_notes_wishlist') ?></td><td><?= _h('mentions_legales.jusqu_suppression_compte') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.messages_chat_contenus_crees') ?></td><td><?= _h('mentions_legales.jusqu_suppression_compte_anonymises') ?></td></tr>
                        <tr><td><?= _h('mentions_legales.journaux_securite_ip') ?></td><td>12 mois glissants</td></tr>
                        <tr><td><?= _h('mentions_legales.donnees_session_php_cookie') ?></td><td><?= _h('mentions_legales.n30_jours_inactivite') ?></td></tr>
                    </tbody>
                </table>
                <p><?= _h('mentions_legales.lors_demande_suppression_compte') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_5_destinataires_donnees') ?></h2>
                <p><?= _h('mentions_legales.donnees_sont_jamais_vendues_tiers') ?></p>
                <p><?= _h('mentions_legales.elles_peuvent_etre_partagees') ?></p>
                <ul>
                    <li><?= __('mentions_legales.ovh_sas_hebergeur_serveurs_situes') ?></li>
                    <li><?= __('mentions_legales.discord_inc_google_llc_uniquement') ?></li>
                    <li><?= __('mentions_legales.the_movie_database_tmdb_recuperer') ?></li>

                </ul>
                <p><?= _h('mentions_legales.existe_aucun_transfert_donnees_vers') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_6_droits') ?></h2>
                <p><?= _h('mentions_legales.conformement_rgpd_disposez_droits') ?></p>
                <table class="legal-table">
                    <thead><tr><th><?= _h('mentions_legales.droit') ?></th><th><?= _h('mentions_legales.cela_signifie_concretement') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= __('mentions_legales.acces_art_15') ?></td><td><?= _h('mentions_legales.obtenir_copie_toutes_donnees') ?></td></tr>
                        <tr><td><?= __('mentions_legales.rectification_art_16') ?></td><td><?= _h('mentions_legales.corriger_pseudo_description_depuis') ?></td></tr>
                        <tr><td><?= __('mentions_legales.effacement_art_17') ?></td><td><?= _h('mentions_legales.demander_suppression_anonymisation') ?></td></tr>
                        <tr><td><?= __('mentions_legales.limitation_art_18') ?></td><td><?= _h('mentions_legales.demander_suspension_traitement') ?></td></tr>
                        <tr><td><?= __('mentions_legales.portabilite_art_20') ?></td><td><?= _h('mentions_legales.recevoir_donnees_dans_format') ?></td></tr>
                        <tr><td><?= __('mentions_legales.opposition_art_21') ?></td><td><?= _h('mentions_legales.opposer_profilage_automatise') ?></td></tr>
                    </tbody>
                </table>
                <p><?= __('mentions_legales.exercer_droits_contactez_repondrons', ['a' => ('<a href="mailto:' . (h($email)) . '" class="legal-link">'), 'email' => h($email), '/a' => '</a>']) ?></p>
                <p><?= __('mentions_legales.disposez_egalement_droit_introduire', ['a' => '<a href="https://www.cnil.fr" class="legal-link" target="_blank" rel="noopener">', '/a' => '</a>']) ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_7_hebergement_securite') ?></h2>
                <p><?= __('mentions_legales.hebergeur_ovh_sas_2_rue_kellermann') ?></p>
                <p><?= _h('mentions_legales.mesures_securite_mises_place') ?></p>
                <ul>
                    <li><?= _h('mentions_legales.connexions_chiffrees_https_tls') ?></li>
                    <li><?= __('mentions_legales.cookies_session_flags') ?></li>
                    <li><?= _h('mentions_legales.mots_passe_non_stockes') ?></li>
                    <li><?= _h('mentions_legales.dossier_sessions_php_isole') ?></li>
                    <li><?= _h('mentions_legales.journalisation_tentatives_acces') ?></li>
                </ul>
                <p><?= _h('mentions_legales.aucun_systeme_infaillible_cas') ?></p>
            </div>

        </section>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- COOKIES                                                        -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <section class="legal-section <?= $tab === 'cookies' ? 'active' : '' ?>">

            <h1 class="legal-h1"><?= _h('mentions_legales.gestion_cookies') ?></h1>
            <p class="legal-meta"><?= _h('mentions_legales.derniere_mise_jour', ['lastUpdate' => __('mentions_legales.date_maj_cookies')]) ?></p>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_1_cookie') ?></h2>
                <p><?= _h('mentions_legales.cookie_petit_fichier_texte_depose') ?></p>
                <p><?= _h('mentions_legales.reglementation_applicable_article_82', ['a' => '<a href="https://www.cnil.fr/fr/cookies-et-traceurs-que-dit-la-loi" class="legal-link" target="_blank" rel="noopener">', '/a' => '</a>']) ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_2_cookies_utilises_adn_movie') ?></h2>
                <div class="legal-highlight">
                    <p><span class="legal-tag tag-green"><?= _h('mentions_legales.actuellement') ?></span> <?= __('mentions_legales.adn_movie_utilise_deux_cookies') ?></p>
                </div>
                <table class="legal-table">
                    <thead>
                        <tr>
                            <th><?= _h('mentions_legales.nom') ?></th>
                            <th><?= _h('commun.type') ?></th>
                            <th><?= _h('mentions_legales.duree') ?></th>
                            <th><?= _h('mentions_legales.finalite') ?></th>
                            <th><?= _h('mentions_legales.consentement_requis') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>PHPSESSID</code></td>
                            <td><?= _h('mentions_legales.technique_session') ?></td>
                            <td><?= _h('mentions_legales.duree_30_jours') ?></td>
                            <td><?= _h('mentions_legales.maintenir_connexion_entre_pages') ?></td>
                            <td><span class="legal-tag tag-green"><?= _h('mentions_legales.non_exempte') ?></span></td>
                        </tr>
                        <tr>
                            <td><code>adn_lang</code></td>
                            <td><?= _h('mentions_legales.langue_preference') ?></td>
                            <td><?= _h('mentions_legales.duree_1_an') ?></td>
                            <td><?= _h('mentions_legales.retenir_langue_choisie') ?></td>
                            <td><span class="legal-tag tag-green"><?= _h('mentions_legales.non_exempte') ?></span></td>
                        </tr>
                    </tbody>
                </table>
                <p><?= __('mentions_legales.cookies_exemptes_consentement') ?></p>
                <p><?= __('mentions_legales.caracteristiques_techniques_cookie') ?></p>
            </div>

            <div class="legal-article">
                <h2><?= _h('mentions_legales.art_3_gestion_cookies') ?></h2>
                <p><?= _h('mentions_legales.pouvez_tout_moment_supprimer_cookie') ?></p>
                <ul>
                    <li><?= __('mentions_legales.chrome_parametres_confidentialite') ?></li>
                    <li><?= __('mentions_legales.firefox_preferences_vie_privee') ?></li>
                    <li><?= __('mentions_legales.safari_preferences_confidentialite') ?></li>
                </ul>
                <p><?= _h('mentions_legales.suppression_cookie_entraine') ?></p>
                <p><?= _h('mentions_legales.suppression_cookie_langue') ?></p>
            </div>


        </section>

    </main>
</div>

<?php renderFooter(); ?>
</body>
</html>
