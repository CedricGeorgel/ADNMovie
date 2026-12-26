<?php
/**
 * LANG/FR.PHP : textes de l'interface en français, rangés par écran (référence des traductions).
 *
 * Une clé par texte. Le code les affiche avec __('section.cle') ou _h('section.cle') (functions/i18n.php),
 * le JavaScript avec __('section.cle') (api/i18n.php). En commentaire : où le texte est utilisé.
 * Une autre langue = un fichier lang/<langue>.php avec les mêmes clés ; une clé absente retombe sur le français.
 *
 * Conventions :
 *  - {nom} : valeur insérée par le code (pseudo, nombre, titre…). %s, %d : idem, format sprintf. À garder tels quels.
 *  - {a}…{/a}, {strong}…{/strong} : balise d'origine (lien, style) remise par le code. <strong>, <em>, <br> : mise en forme.
 *    À garder autour des mêmes mots.
 *  - Les blancs en début ou en fin de texte comptent (texte collé à une valeur).
 *  - « commun » regroupe les textes utilisés par plusieurs écrans (une seule traduction pour tous).
 *
 * Hors fichier : l'administration, la modération, les messages internes, les noms propres (ADN Movie, TMDB…)
 * et ce qui vient de la base (titres, synopsis, genres, notifications déjà envoyées).
 */

return [

    // ====================================================================================================
    // Textes partagés par plusieurs écrans : 123 textes
    // ====================================================================================================
    'commun' => [
        'decouvrez_resonances' => 'Découvrez vos résonances cinématographiques', // home.php:160, login.php:23, recommendations.php:139 (+12)
        'titre_onglet_2' => ' · ADN Movie', // fiche.php:166, fiche.php:259, fiche.php:293 (+3)
        'inconnu' => 'Inconnu', // fiche.php:401, user.php:553, rooms.php:65 (+3)
        'episode_suivant' => 'Épisode suivant →', // fiche.php:640, components/footer.php:21
        'erreur_survenue_veuillez_reessayer' => 'Une erreur est survenue. Veuillez réessayer.', // assets/js/fiche.js:64, assets/js/fiche.js:100, assets/js/user.js:113 (+11)
        'connexion_impossible_verifiez_reseau' => 'Connexion impossible. Vérifiez votre réseau et réessayez.', // assets/js/fiche.js:68, assets/js/fiche.js:104, assets/js/rate-panel.js:267
        'series' => 'séries', // recommendations.php:65, assets/js/mutagenes.js:1394
        'laboratoire' => 'Laboratoire', // recommendations.php:67, user.php:196
        'analyses' => 'Analyses', // recommendations.php:188, adn.php:114, user.php:145 (+1)
        'match' => '% MATCH', // recommendations.php:282, recommendations.php:335, api/api_mood.php:152
        'non_connecte' => 'Non connecté', // api/api_reco_refresh.php:17, api/api_update_profile.php:15, api/api_import_csv.php:17 (+29)
        'type_invalide' => 'Type invalide', // api/api_reco_refresh.php:26, api/api_reset_skipped.php:58
        'emotion' => 'Émotion', // mood.php:71, functions/criteria.php:44, functions/criteria.php:45
        'ancre_dans_reel' => 'Ancré dans le réel', // mood.php:94, functions/criteria.php:86
        'date_inconnue' => 'Date inconnue', // adn.php:28, user.php:33
        'specimen_trouve_dans_salle_sombre' => 'Spécimen trouvé dans une salle sombre de cinéma, l\'identification n\'a pas encore été faite, mais le spécimen semble se plaire sur un canapé devant un bon film.', // adn.php:30, user.php:35
        'specimen_depuis' => 'Spécimen depuis le {accountCreationDate}', // adn.php:107, user.php:134
        'liens' => 'Liens', // adn.php:110, user.php:139, assets/js/communaute.js:45
        'commentaires' => 'Commentaires', // adn.php:119, user.php:150, legal.php:207
        'archives' => 'Archives', // adn.php:124, user.php:155, assets/js/communaute.js:48
        'tisser_lien' => 'Tisser un lien', // adn.php:141, assets/js/communaute.js:58
        'demande_envoyee' => 'Demande envoyée', // adn.php:145, assets/js/communaute.js:59
        'annuler' => 'Annuler', // adn.php:148, user.php:659, user.php:674 (+3)
        'retirer' => 'Retirer', // adn.php:162, user.php:835, assets/js/user.js:200 (+4)
        'dossier_identification' => 'Dossier d\'identification', // adn.php:171, user.php:174
        'aucun_badge_enregistre' => 'Aucun badge enregistré.', // adn.php:245, user.php:231
        'archives_operateur' => 'ARCHIVES OPÉRATEUR', // adn.php:282, user.php:564
        'historique' => '✓ Historique', // adn.php:285, user.php:567
        'creations' => 'CRÉATIONS', // adn.php:314, user.php:576
        'nouveau' => '+ Nouveau', // adn.php:316, user.php:577
        'analyse_distinctions' => 'ANALYSE & DISTINCTIONS', // user.php:191, user.php:202, assets/js/mutagenes.js:1491
        'chargement' => 'Chargement…', // user.php:312, user.php:670, assets/js/user.js:148 (+6)
        'erreur_chargement' => 'Erreur de chargement.', // user.php:404, assets/js/user.js:152, assets/js/ui.js:746
        'watchlist' => '🔖 Watchlist', // user.php:568, collection.php:142
        'enregistrer' => 'Enregistrer', // user.php:658, user.php:673, user.php:727 (+3)
        'jan' => 'Jan', // api/api_renta_history.php:143, share-card.php:180
        'fev' => 'Fév', // api/api_renta_history.php:143, share-card.php:180
        'mar' => 'Mar', // api/api_renta_history.php:143, share-card.php:180
        'avr' => 'Avr', // api/api_renta_history.php:143, share-card.php:180
        'mai' => 'Mai', // api/api_renta_history.php:143, share-card.php:180
        'juin' => 'Juin', // api/api_renta_history.php:143, share-card.php:180
        'juil' => 'Juil', // api/api_renta_history.php:143, share-card.php:180
        'aout' => 'Août', // api/api_renta_history.php:143, share-card.php:180
        'sep' => 'Sep', // api/api_renta_history.php:143, share-card.php:180
        'oct' => 'Oct', // api/api_renta_history.php:143, share-card.php:180
        'nov' => 'Nov', // api/api_renta_history.php:143, share-card.php:180
        'dec' => 'Déc', // api/api_renta_history.php:143, share-card.php:180
        'titre_onglet' => '{pageTitle} · ADN Movie', // collection.php:106, content-edit.php:41
        'parametres_invalides' => 'Paramètres invalides', // api/api_friends.php:27, api/api_dm_post.php:31, api/api_roadmap.php:31 (+1)
        'action_inconnue' => 'Action inconnue', // api/api_friends.php:75, api/api_room_manage.php:172, api/api_content_comments.php:143 (+2)
        'modifier' => 'Modifier', // content-edit.php:35, event.php:218
        'type' => 'Type', // content-edit.php:70, legal.php:345
        'donnees_invalides' => 'Données invalides', // api/api_content_save.php:34, api/api_post_comment.php:28, api/api_signal.php:30 (+1)
        'acces_refuse' => 'Accès refusé', // api/api_content_save.php:49, api/api_room_manage.php:54, api/api_room_manage.php:80 (+12)
        'messages' => 'Messages', // chat.php:52, components/header.php:153, components/header.php:170
        'retour' => '← Retour', // chat.php:88, functions/auth_role_helper.php:73
        'envoyer' => 'Envoyer', // chat.php:119, session.php:201
        'quelqu_un' => 'Quelqu\'un', // api/api_dm_post.php:59, api/api_post_comment.php:56
        'rejoindre' => 'Rejoindre', // rooms.php:55, event.php:177
        'bientot' => 'Bientôt', // components/share-card.php:19, assets/js/mutagenes.js:918
        'catalyseur' => 'Catalyseur', // soutenir.php:26, assets/js/mutagenes.js:197
        'fixateur' => 'Fixateur', // soutenir.php:28, assets/js/mutagenes.js:200
        'anonyme' => 'Anonyme', // functions/kofi.php:123, components/comment.php:117, api/api_comments.php:48 (+1)
        'fermer' => 'Fermer', // components/footer.php:14, components/footer.php:25, assets/js/toast.js:48
        'films' => 'Films', // components/mutation-lab.php:81, components/mutation-lab.php:90, components/mutation-lab.php:109 (+3)
        'chercheur_sens' => 'Chercheur de Sens', // assets/js/mutagenes.js:40, functions/badges.php:138
        'esprit_lineaire' => 'Esprit Linéaire', // assets/js/mutagenes.js:40, functions/badges.php:142
        'algorithme_stable' => 'Algorithme Stable', // assets/js/mutagenes.js:40, functions/badges.php:146
        'chasseur_entropie' => 'Chasseur d\'Entropie', // assets/js/mutagenes.js:40, functions/badges.php:150
        'emetteur_empathique' => 'Émetteur Empathique', // assets/js/mutagenes.js:41, functions/badges.php:154
        'cur_silicium' => 'Cœur de Silicium', // assets/js/mutagenes.js:41, functions/badges.php:158
        'cobaye_angoisse' => 'Cobaye de l\'Angoisse', // assets/js/mutagenes.js:41, functions/badges.php:162
        'zone_confort' => 'Zone de Confort', // assets/js/mutagenes.js:41, functions/badges.php:166
        'esthete_radical' => 'Esthète Radical', // assets/js/mutagenes.js:42, functions/badges.php:170
        'puriste_du' => 'Puriste du Code', // assets/js/mutagenes.js:42, functions/badges.php:174
        'accro_adrenaline' => 'Accro à l\'Adrénaline', // assets/js/mutagenes.js:42, functions/badges.php:178
        'chrono_dilatateur' => 'Chrono-Dilatateur', // assets/js/mutagenes.js:42, functions/badges.php:182
        'explorateur_orbital' => 'Explorateur Orbital', // assets/js/mutagenes.js:43, functions/badges.php:186
        'gardien_sas' => 'Gardien du Sas', // assets/js/mutagenes.js:43, functions/badges.php:190
        'ancrage_terrestre' => 'Ancrage Terrestre', // assets/js/mutagenes.js:43, functions/badges.php:194
        'vibreur_etrange' => 'Vibreur de l\'Étrange', // assets/js/mutagenes.js:43, functions/badges.php:198
        'equilibre' => 'Équilibré', // assets/js/mutagenes.js:421, components/adn-chart.php:132
        'neutre' => 'Neutre', // components/rate-panel.php:127, components/radar-chart.php:118
        'mon_analyse' => 'Mon Analyse', // assets/js/rate-panel.js:118, assets/js/radars.js:109
        'serie' => 'Série', // components/adn-chart.php:154, components/movie-card.php:99
        'repondre' => 'Répondre', // components/comment.php:150, assets/js/ui.js:613
        'administrateur' => 'Administrateur', // api/api_comments.php:39, api/api_content_comments.php:65, assets/js/ui.js:557 (+1)
        'moderateur' => 'Modérateur', // api/api_comments.php:41, api/api_content_comments.php:66, assets/js/ui.js:559 (+1)
        'introuvable' => 'Introuvable', // api/api_content_comments.php:129, api/api_content_delete.php:22
        'aucune_archive_trouvee' => 'Aucune archive trouvée...', // assets/script.js:87
        'precedent' => 'Précédent', // assets/js/h-scroll.js:21
        'suivant' => 'Suivant', // assets/js/h-scroll.js:27
        'creer_seance' => 'CRÉER UNE SÉANCE', // assets/js/ui.js:47
        'nom_seance' => 'NOM DE LA SÉANCE', // assets/js/ui.js:50
        'privee' => 'Privée', // assets/js/ui.js:56
        'publique' => 'Publique', // assets/js/ui.js:60
        'lancer_seance' => 'Lancer la séance', // assets/js/ui.js:64
        'donnez_nom_seance' => 'Donnez un nom à votre séance.', // assets/js/ui.js:74
        'impossible_creer_seance' => 'Impossible de créer la séance.', // assets/js/ui.js:89
        'supprimer_compte_action_irreversible' => 'Supprimer votre compte ? Cette action est irréversible.', // assets/js/ui.js:97
        'derniere_chance_analyses_deviendront' => 'Dernière chance : Vos analyses deviendront anonymes. On y va ?', // assets/js/ui.js:98
        'alerte_sequence_instable_copiee' => 'ALERTE : Séquence instable copiée. L\'archive semble corrompue...', // assets/js/ui.js:123
        'lien_adn_copie' => 'Lien ADN copié !', // assets/js/ui.js:125
        'copiez_lien_manuellement' => 'Copiez ce lien manuellement :', // assets/js/ui.js:128
        'reduire' => 'Réduire', // assets/js/ui.js:158
        'dossier_encore_vierge_analyse_sera' => 'Le dossier est encore vierge. Votre analyse sera la première.', // assets/js/ui.js:237
        'dossier_encore_vierge_connectez' => 'Le dossier est encore vierge. Connectez-vous pour y déposer la première analyse.', // assets/js/ui.js:238
        'reponse_a' => 'Réponse à @', // assets/js/ui.js:309
        'purger_archive_toutes_notes' => 'Purger l\'archive et toutes ses notes ?', // assets/js/ui.js:342
        'action_irreversible_confirmer' => 'Action irréversible. Confirmer ?', // assets/js/ui.js:342
        'voulez_vraiment_supprimer' => 'Voulez-vous vraiment supprimer définitivement cette pensée ?', // assets/js/ui.js:360
        'impossible_supprimer' => 'Impossible de supprimer.', // assets/js/ui.js:372
        'aucune_notification' => 'Aucune notification.', // assets/js/ui.js:740
        'badge_debloque_anomalie_detectee' => '⬆⬆⬇⬇ BADGE DÉBLOQUÉ · ANOMALIE DÉTECTÉE', // assets/js/ui.js:919
        'decouverte' => 'Découverte', // components/movie-card.php:68
        'saison' => 'Saison {seasonNumber}', // components/movie-card.php:101
        'episode' => 'Épisode {episodeNumber}', // components/movie-card.php:103
        'retirer_film' => 'Retirer ce film', // components/movie-card.php:119
        'reconnexion' => 'Reconnexion…', // functions/auth.php:22
        'reconnexion_2' => 'reconnexion…', // functions/auth.php:24
        'role_requis' => 'Rôle requis :', // functions/auth_role_helper.php:72
        'soutient_projet' => 'Soutient le projet', // functions/auth_role_helper.php:121
        'symbiote' => 'Symbiote', // functions/auth_role_helper.php:121
        'specimen' => 'Spécimen', // functions/auth_role_helper.php (badge de rôle)
    ],

    // ====================================================================================================
    // En-tête, menu et barre de navigation (toutes les pages) : 19 textes
    // ====================================================================================================
    'entete' => [
        'fin_trimestre_generez_partagez_bilan' => 'Fin de trimestre — générez et partagez votre bilan cinématographique !', // components/header.php:25
        'voir_ma_carte' => 'Voir ma carte →', // components/header.php:28
        'annee_cine_prete' => 'Ton année ciné {year} est prête.', // components/header.php
        'la_decouvrir' => 'La découvrir →', // components/header.php
        'chercher_film_serie' => 'Chercher un film ou une série', // components/header.php:93
        'rechercher_film_serie' => 'Rechercher un film ou une série', // components/header.php:94
        'rechercher' => 'Rechercher', // components/header.php:99
        'notifications' => 'Notifications', // components/header.php:107, components/header.php:118
        'notifications_push' => 'Notifications push', // components/header.php:120
        'push' => '🔕 Push', // components/header.php:120
        'tout_lire' => 'Tout lire', // components/header.php:121
        'mon_profil' => 'Mon profil', // components/header.php:131
        'connexion' => 'Connexion', // components/header.php:135
        'ouvrir_menu' => 'Ouvrir le menu', // components/header.php:137
        'ouvrir_pleine_page' => 'Ouvrir en pleine page', // components/header.php:171
        'ecrire' => 'Écrire…', // components/header.php:202
        'aucune_conversation' => 'Aucune conversation.', // components/header.php:241
        'voir' => 'Voir →', // components/header.php:380
        'decouvrir' => 'Découvrir', // components/nav.php:7
        'sequencage_adn' => 'Séquençage ADN', // components/nav.php:13
        'menu_principal' => 'Menu principal', // components/nav.php:24
    ],

    // ====================================================================================================
    // Pied de page (toutes les pages) : 4 textes
    // ====================================================================================================
    'pied_de_page' => [
        'projet_passionne' => '© {x} Projet passionné', // components/footer.php:154
        'soutenir_projet' => 'Soutenir le projet', // components/footer.php:165
        'envoyer_ticket' => 'Envoyer un ticket', // components/footer.php:166
        'produit_utilise_api_tmdb_mais_ni' => 'Ce produit utilise l\'API TMDB mais n\'est ni approuvé ni certifié par TMDB.', // components/tmdb-attribution.php:9
    ],

    // ====================================================================================================
    // Recherche (barre du haut) : 10 textes
    // ====================================================================================================
    'recherche' => [
        'serie' => 'SÉRIE', // assets/js/search.js:17
        'affiner_recherche' => 'Affiner la recherche', // assets/js/search.js:47
        // Lettres des filtres : à déclarer aussi dans SEARCH_FILTERS (functions/utils.php)
        'filtre_serie' => 's:',
        'filtre_serie_nom' => 'série',
        'filtre_serie_exemple' => 's:Harry Potter',
        'filtre_film' => 'f:',
        'filtre_film_nom' => 'film',
        'filtre_film_exemple' => 'f:Dune a:2021',
        'filtre_annee' => 'a:',
        'filtre_annee_nom' => 'année',
        'filtre_annee_exemple' => 'Matrix a:1999',
        'filtre_realisateur' => 'r:',
        'filtre_realisateur_nom' => 'réalisateur',
        'filtre_realisateur_exemple' => 'r:Nolan',
        'filtre_acteur' => 'c:',
        'filtre_acteur_nom' => 'acteur',
        'filtre_acteur_exemple' => 'c:Brad Pitt a:2019',
        'titre_met_avant_mots_cles_combinent' => 'Le titre se met avant les filtres, ou juste après s: et f:. Les filtres se combinent entre eux.', // assets/js/search.js:51
        'film_serie' => 'Film ou série…', // assets/js/search.js:56
        'rechercher' => 'Rechercher…', // assets/js/search.js:56
        'recherche' => 'Recherche…', // assets/js/search.js:84
        'aucun_film_ni_serie_trouve' => 'Aucun film ni série trouvé.', // assets/js/search.js:91
        'recherche_echoue_reessaie' => 'La recherche a échoué, réessaie.', // assets/js/search.js:93
        'cliquer_proposer_vote' => 'Cliquer pour proposer au vote', // assets/js/search.js:131
    ],

    // ====================================================================================================
    // Page d'accueil des visiteurs (index.php) : 29 textes
    // ====================================================================================================
    'accueil' => [
        'adn_movie_decodez_cinema' => 'ADN Movie · Décodez votre cinéma', // index.php:16
        'cinema_ressemble_notez_avez_vecu' => 'Le cinéma qui vous ressemble : notez ce que vous avez vécu, le Séquenceur ADN trouve les films qui vous feront le même effet.', // index.php:23
        'projet_adn_movie' => 'PROJET : ADN Movie', // index.php:42
        'cinema_ressemble' => 'LE CINÉMA QUI VOUS RESSEMBLE.', // index.php:43
        'marre_propose_comedies_parce_avez' => 'Marre qu\'on vous propose des comédies parce que vous avez regardé un dessin animé&nbsp;? Nous aussi.<br><br> Ici, vous ne dites pas seulement si un film vous a plu&nbsp;: vous dites comment vous l\'avez vécu. Haletant ou contemplatif, réconfortant ou dérangeant, limpide ou complexe. Le Séquenceur ADN apprend ce qui compte vraiment pour vous, puis vous propose des films qui vous feront le même effet. Même s\'ils ne se ressemblent pas sur l\'affiche.', // index.php:45
        'explorer_bibliotheque' => 'EXPLORER LA BIBLIOTHÈQUE', // index.php:49
        'se_connecter' => 'SE CONNECTER', // index.php:51, index.php:90
        'installer_application' => 'INSTALLER L\'APPLICATION', // index.php:54
        'chaque_film_empreinte' => 'CHAQUE FILM <br>A UNE EMPREINTE.', // index.php:61
        'huit_traits_dessinent_complexite' => 'Huit traits la dessinent : complexité, prévisibilité, charge émotionnelle, malaise, stylisation, dynamique, dépaysement, ancrage dans le réel. Ce sont les spectateurs qui la tracent, film après film, en notant. Le Séquenceur cherche ensuite les films dont l\'empreinte rappelle celle de vos coups de cœur.', // index.php:62
        'comment_sequenceur_connait' => 'COMMENT LE SÉQUENCEUR VOUS CONNAÎT', // index.php:70
        'vous_notez' => 'Vous notez', // index.php:72
        'note_dire_si_avez_aime_quelques' => 'Une note pour dire si vous avez aimé, quelques curseurs pour dire comment vous l\'avez vécu. Pas besoin de tout remplir. Plus vous notez, plus il vise juste.', // index.php:72
        'apprend_compte' => 'Il apprend ce qui compte pour vous', // index.php:73
        'certains_jurent_suspense_autres' => 'Certains ne jurent que par le suspense, d\'autres par l\'émotion. Le Séquenceur repère ce qui fait monter vos notes et ce qui vous laisse indifférent. Il lit vos notes à votre échelle : chez un spectateur sévère, un 5 est déjà un coup de cœur.', // index.php:73
        'cherche_meme_effet' => 'Il cherche le même effet', // index.php:74
        'compare_empreinte_chaque_film_celle' => 'Il compare l\'empreinte de chaque film à celle de vos coups de cœur, et laisse de côté les navets et les films introuvables. Un film qui ne vous tente pas ? Dites-le, il en tient compte.', // index.php:74
        'six_propositions_variees' => 'Six propositions variées', // index.php:75
        'jamais_deux_films_meme_saga_ni_six' => 'Jamais deux films de la même saga, ni six films tirés du même coup de cœur. Une liste qui couvre toute la largeur de vos goûts, pas un seul de leurs recoins.', // index.php:75
        'pepite_meconnue' => 'Une pépite méconnue', // index.php:76
        'glisse_parmi_six_film_moins_connu' => 'Glissé parmi les six, un film moins connu qui vous correspond particulièrement. Le genre de perle qu\'aucune plateforme ne vous aurait montrée.', // index.php:76
        'un_pas_de_cote' => 'Un pas de côté', // index.php:77
        'parfois_film_garde_aimez_dans_autre' => 'Parfois, un film qui garde ce que vous aimez dans un autre emballage : le frisson d\'un polar, dans un film lent et lointain. De quoi découvrir sans vous perdre.', // index.php:77
        'notes_restent' => 'VOS NOTES RESTENT À VOUS.', // index.php:81
        'notes_servent_faire_tourner_adn' => 'Vos notes servent à faire tourner ADN Movie&nbsp;: vos recommandations et l\'empreinte des films. <strong>En aucun cas nous ne vendrons vos données</strong>, à qui que ce soit.', // index.php:82
        'dizaine_films_notes_suffit' => 'UNE DIZAINE DE FILMS NOTÉS SUFFIT.', // index.php:85
        'notez_avez_vu_sequenceur_allume_fait' => 'Notez ce que vous avez vu, le Séquenceur s\'allume et vous fait ses premières propositions. Et notez aussi vos déceptions : un film que vous n\'avez pas aimé lui en apprend autant qu\'un coup de cœur.', // index.php:86
        'commencer_noter' => 'COMMENCER À NOTER', // index.php:88
        'sequence_type' => 'SÉQUENCE TYPE', // assets/js/index.js:12
    ],

    // ====================================================================================================
    // Connexion (login.php) : 10 textes
    // ====================================================================================================
    'connexion' => [
        'titre_onglet_acces_systeme' => 'Accès Système · ADN Movie', // login.php:17
        'identifiez_initialiser_analyse' => 'Identifiez-vous pour initialiser l\'analyse de votre patrimoine cinématographique.', // login.php:44
        'accreditation_discord' => 'Accréditation Discord', // login.php:48
        'accreditation_google' => 'Accréditation Google', // login.php:52
        'protocoles_acces_securises_v2' => 'Protocoles d\'accès sécurisés • V2', // login.php:55
        'connexion_discord_impossible' => 'Connexion Discord impossible. Veuillez réessayer dans un instant.', // api/api_login.php:41
        'echec_profil_discord' => 'Echec profil Discord.', // api/api_login.php:51
        'connexion_impossible_veuillez' => 'Connexion impossible. Veuillez réessayer dans un instant.', // api/api_login.php:70, api/api_google_login.php:68
        'connexion_google_impossible_veuillez' => 'Connexion Google impossible. Veuillez réessayer dans un instant.', // api/api_google_login.php:41
        'echec_profil_google' => 'Echec profil Google.', // api/api_google_login.php:54
    ],

    // ====================================================================================================
    // Découvrir (home.php) : 27 textes
    // ====================================================================================================
    'decouvrir' => [
        'titre_onglet_decouvrir' => 'Découvrir · ADN Movie', // home.php:154
        'a_regarder' => '▶ À regarder', // home.php
        'watchlist_vide' => 'Rien à regarder pour le moment. Ajoutez des films et des séries à votre watchlist depuis leur fiche.', // home.php
        'trouver_film' => 'Trouver un film →', // home.php
        'terminer_lecture_retirer' => 'Terminer cette lecture : la retirer de « À regarder »', // home.php
        'terminer_lecture' => 'Terminer cette lecture', // home.php:246
        'a_jour' => 'À jour ✓', // home.php:257
        'vu_a' => 'Vu à {pct} %', // home.php:264
        'nouveaux_episodes' => 'Nouveaux épisodes', // home.php:288
        'series_suivez_7_derniers_jours' => 'Séries que vous suivez · 7 derniers jours', // home.php:289
        'moment_cinema' => 'En ce moment au cinéma', // home.php:311
        'films' => '{nowPlaying} films', // home.php:312
        'actu_series' => 'Actu séries', // home.php:328
        'nouveaux_episodes_14_derniers_jours' => 'Nouveaux épisodes des 14 derniers jours', // home.php:329
        'agite_communaute' => 'Ce qui agite la communauté', // home.php:349
        'avis_polarises_30_derniers_jours' => 'Les avis polarisés sur les 30 derniers jours', // home.php:350
        'souches_instables' => 'Souches Instables', // home.php:369
        'adn_fort_peu_votes_pepites_decouvrir' => 'Un ADN fort sur peu de votes, des pépites à découvrir', // home.php:370
        'adn_piliers' => 'ADN Piliers', // home.php:391
        'adn_fort_beaucoup_votes_voir' => 'Un ADN fort sur beaucoup de votes, à voir absolument !', // home.php:392
        'echec' => 'échec', // assets/js/cw-dismiss.js:40
        'impossible_terminer_lecture_moment' => 'Impossible de terminer cette lecture pour le moment. Réessayez dans un instant.', // assets/js/cw-dismiss.js:45
        'prochain_episode_venir' => 'Prochain épisode à venir', // functions/continue_watching.php:29
        'prochain_episode_imminent' => 'Prochain épisode imminent', // functions/continue_watching.php:31
        'prochain_episode_demain' => 'Prochain épisode demain', // functions/continue_watching.php:32
        'fevr' => 'févr.', // functions/continue_watching.php:33
        'aout' => 'août', // functions/continue_watching.php:33
        'dec' => 'déc.', // functions/continue_watching.php:33
        'prochain_episode' => 'Prochain épisode le ', // functions/continue_watching.php:34
    ],

    // ====================================================================================================
    // Fiche film, série, saison, épisode (fiche.php) : 68 textes
    // ====================================================================================================
    'fiche' => [
        'match_adn' => 'Match ADN', // fiche.php:39
        'points_forts' => 'Points forts', // fiche.php:44
        'points_friction' => 'Points de friction', // fiche.php:52
        'erreur_critique_impossible_charger' => 'Erreur critique : Impossible de charger les données de ce film.', // fiche.php:110
        'saison' => 'Saison ', // fiche.php:293, fiche.php:473
        'adn' => '
ADN : ', // fiche.php:348
        'note' => '
Note : ', // fiche.php:351
        'en_cours' => 'En cours', // fiche.php:378
        'terminee' => 'Terminée', // fiche.php:379, assets/js/fiche.js:90, assets/js/fiche.js:133
        'annulee' => 'Annulée', // fiche.php:380, fiche.php:381
        'en_production' => 'En production', // fiche.php:382
        'planifiee' => 'Planifiée', // fiche.php:383
        'pilote' => 'Pilote', // fiche.php:384
        'un_film_de' => 'Un film de ', // fiche.php:401
        'aucun_resume_disponible' => 'Aucun résumé disponible.', // fiche.php:407, fiche.php:443
        'signaler_film' => 'Signaler ce film', // fiche.php:413
        'une_serie_de' => 'Une série de ', // fiche.php:434
        'signaler_serie' => 'Signaler cette série', // fiche.php:451
        'retour_serie' => '← Retour à la série', // fiche.php:475
        'episode' => ' épisode', // fiche.php:478
        'saison_2' => '← Saison ', // fiche.php:494
        'serie' => '← Série', // fiche.php:495
        'note_applique_saisons_avez_encore' => 'Cette note s\'applique aux saisons que vous n\'avez pas encore notées une par une.', // fiche.php:528
        'fil_ariane' => 'Fil d\'ariane', // fiche.php:617
        'modifier_ma_note' => 'Modifier ma note', // fiche.php:630
        'dans_ma_watchlist' => '🔖 Dans ma watchlist', // fiche.php:636, assets/js/fiche.js:12, assets/js/fiche.js:33
        'ajouter_ma_watchlist' => '+ Ajouter à ma watchlist', // fiche.php:636, assets/js/fiche.js:15, assets/js/fiche.js:36
        'connecter_noter' => 'Se connecter pour noter', // fiche.php:643
        'appreciation_moyenne_communaute_10' => 'Appréciation moyenne de la communauté, de −10 à +10', // fiche.php:660
        'synopsis' => 'Synopsis', // fiche.php:674
        'la_saga' => 'La saga : ', // fiche.php:700
        'dans_meme_genre' => 'Dans le même genre', // fiche.php:703
        'purger_archive' => '⌫ Purger l\'archive', // fiche.php:712
        'archive' => 'Archive : #{view}', // fiche.php:714
        'suivi' => '✓ Suivi', // assets/js/fiche.js:61, assets/js/fiche.js:121
        'suivre' => '+ Suivre', // assets/js/fiche.js:61, assets/js/fiche.js:94, assets/js/fiche.js:121
        'marquer_comme_terminee' => 'Marquer comme terminée', // assets/js/fiche.js:90, assets/js/fiche.js:133
        'cette_serie' => 'cette série', // components/fiche-parts.php:12
        'cette_serie_2' => 'Cette série', // components/fiche-parts.php:12
        'de_la_serie' => 'de la série', // components/fiche-parts.php:12
        'noter_serie' => 'Noter cette série', // components/fiche-parts.php:12
        'cette_saison' => 'cette saison', // components/fiche-parts.php:13
        'cette_saison_2' => 'Cette saison', // components/fiche-parts.php:13
        'de_la_saison' => 'de la saison', // components/fiche-parts.php:13
        'noter_saison' => 'Noter cette saison', // components/fiche-parts.php:13
        'cet_episode' => 'cet épisode', // components/fiche-parts.php:14
        'cet_episode_2' => 'Cet épisode', // components/fiche-parts.php:14
        'de_l_episode' => 'de l\'épisode', // components/fiche-parts.php:14
        'noter_cet_episode' => 'Noter cet épisode', // components/fiche-parts.php:14
        'ce_film' => 'ce film', // components/fiche-parts.php:15
        'ce_film_2' => 'Ce film', // components/fiche-parts.php:15
        'du_film' => 'du film', // components/fiche-parts.php:15
        'noter_film' => 'Noter ce film', // components/fiche-parts.php:15
        'distribution' => 'Distribution', // components/fiche-parts.php:35
        'saisons' => 'Saisons', // components/fiche-parts.php:48
        'avez_note_saison' => 'Vous avez noté cette saison', // components/fiche-parts.php:58
        'episode_2' => '{x} épisode{x2}', // components/fiche-parts.php:61
        'notee' => 'Notée', // components/fiche-parts.php:63
        'a_noter' => 'À noter', // components/fiche-parts.php:63
        'episodes' => 'Épisodes', // components/fiche-parts.php:77
        'episode_3' => 'Épisode {ep}', // components/fiche-parts.php:90
        'ou_regarder' => 'OÙ REGARDER ?', // components/fiche-parts.php:155, components/watch-providers.php:183
        'streaming' => 'Streaming', // components/fiche-parts.php:158, components/watch-providers.php:191
        'achat_location' => 'Achat / Location', // components/fiche-parts.php:168, components/watch-providers.php:202
        'regarder_serie' => '▶ Regarder la série', // components/fiche-parts.php:194
        'non_disponible_streaming' => 'Non disponible en streaming actuellement.', // components/fiche-parts.php:208, components/watch-providers.php:156, components/watch-providers.php:186
        'lire_episode' => '▶ Lire l\'épisode', // components/fiche-parts.php:239
        'imdb_player' => '▶ IMDb Player', // components/watch-providers.php:216
    ],

    // ====================================================================================================
    // Panneau de notation : 42 textes
    // ====================================================================================================
    'notation' => [
        'decrivez_rarement_sequence_besoin' => 'Vous le décrivez rarement : votre séquence en a besoin.', // components/rate-panel.php:40
        'personne_encore_decrit' => 'Personne ne l\'a encore décrit pour ', // components/rate-panel.php:41
        'serez_premier' => ' : vous serez le premier.', // components/rate-panel.php:41
        'celui_decrivez_moins' => 'C\'est celui que vous décrivez le moins.', // components/rate-panel.php:42
        'retour_fiche' => '← Retour à la fiche', // components/rate-panel.php:64
        'etape_1_2' => 'Étape 1 sur 2', // components/rate-panel.php:65, assets/js/rate-panel.js:168
        'avez_pense' => 'Qu\'avez-vous pensé {x} ?', // components/rate-panel.php:73
        'placez_curseur_selon_ressenti_global' => 'Placez le curseur selon votre ressenti global.', // components/rate-panel.php:74
        'appreciation_globale_moins_10_plus' => 'Appréciation globale, de moins 10 à plus 10', // components/rate-panel.php:80
        'je_deteste' => 'Je déteste', // components/rate-panel.php:81
        'j_adore' => 'J\'adore', // components/rate-panel.php:81
        'continuer' => 'Continuer', // components/rate-panel.php:85
        'decrivez' => 'Décrivez {x}', // components/rate-panel.php:91
        'decrivez_moins_critere_autant' => 'Décrivez au moins un critère, et autant que vous le souhaitez : plus vous en décrivez, plus votre séquence s\'affine. Pour chacun, placez le curseur, puis dites si cela vous a plu. Il s\'agit de décrire l\'œuvre, pas de la juger.', // components/rate-panel.php:92
        'criteres' => 'Critères', // components/rate-panel.php:94
        'criteres_decrits' => 'critères décrits', // components/rate-panel.php:101, assets/js/rate-panel.js:195
        'critere_decrit' => 'critère décrit', // components/rate-panel.php:101, assets/js/rate-panel.js:195
        'propose_sequenceur' => 'Proposé par le Séquenceur.', // components/rate-panel.php:113
        'de_a' => '{x} : {x2} De {x3} à {x4}', // components/rate-panel.php:121
        'ca_m_deplu' => 'Ça m\'a déplu', // components/rate-panel.php:127
        'ca_m_plu' => 'Ça m\'a plu', // components/rate-panel.php:127
        'preselectionne_apres_appreciation' => 'Présélectionné d\'après votre appréciation globale.', // components/rate-panel.php:132
        'ne_s_applique_pas_a' => 'Ne s\'applique pas à {x}', // components/rate-panel.php:134
        'aucun_critere_choisi_instant' => 'Aucun critère choisi pour l\'instant.', // components/rate-panel.php:139
        'retour' => 'Retour', // components/rate-panel.php:142
        'enregistrer_ma_note' => 'Enregistrer ma note', // components/rate-panel.php:143
        'note_enregistree' => 'Note enregistrée', // components/rate-panel.php:149
        'adn_vient_evoluer' => 'Votre ADN vient d\'évoluer', // components/rate-panel.php:150
        'retour_fiche_2' => 'Retour à la fiche', // components/rate-panel.php:154
        'etape_2_2' => 'Étape 2 sur 2', // assets/js/rate-panel.js:169
        'termine' => 'Terminé', // assets/js/rate-panel.js:170
        'placez_curseur' => 'Placez le curseur « ', // assets/js/rate-panel.js:222
        'indiquez_applique' => ' », ou indiquez qu\'il ne s\'applique pas.', // assets/js/rate-panel.js:222
        'choisissez_moins_critere' => 'Choisissez au moins un critère.', // assets/js/rate-panel.js:228
        'erreur_survenue_veuillez_reessayer' => 'Une erreur est survenue. Veuillez réessayer dans un instant.', // assets/js/rate-panel.js:266
        'decrivez_moins_critere_enregistrer' => 'Décrivez au moins un critère pour enregistrer votre note.', // functions/ratings_logic.php:295
        'id_serie_manquant' => 'ID Série manquant', // api/api_rate.php:34, api/api_rate_episode.php:36, api/api_rate_series_full.php:36
        'serie_introuvable' => 'Série introuvable', // api/api_rate.php:39, api/api_rate_episode.php:41, api/api_rate_series_full.php:41
        'numero_saison_invalide' => 'Numéro de saison invalide', // api/api_rate.php:85, api/api_rate_episode.php:45
        'id_film_manquant' => 'ID Film manquant', // api/api_rate.php:196
        'numero_episode_invalide' => 'Numéro d\'épisode invalide', // api/api_rate_episode.php:49
        'aucune_saison_connue_serie_oracle' => 'Aucune saison connue pour cette série. ORACLE n\'a pas encore analysé cette série.', // api/api_rate_series_full.php:58
    ],

    // ====================================================================================================
    // Séquençage ADN, recommandations (recommendations.php) : 38 textes
    // ====================================================================================================
    'sequencage' => [
        'adn_mute_encore_h_02d' => 'ADN %s muté, encore %d h %02d', // recommendations.php:65
        'dispo_dans' => 'Dispo dans {daysLeft}j', // recommendations.php:119
        'adn_inchange' => 'ADN inchangé', // recommendations.php:119
        'titre_onglet_sequencage_adn' => 'Séquençage ADN · ADN Movie', // recommendations.php:133
        'sequencage_incomplet' => 'SÉQUENÇAGE INCOMPLET', // recommendations.php:182
        'analysez_films_series_dont_avez' => 'Analysez <strong>{RECO_UNLOCK_NOTES} films ou séries</strong>, dont <strong>{RECO_UNLOCK_LIKED} que vous avez aimés</strong>, en décrivant au fil de vos notes <strong>les {RECO_UNLOCK_AXES} critères</strong>, pour débloquer vos résonances.', // recommendations.php:184
        'contenus_aimes' => 'Contenus aimés', // recommendations.php:188
        'criteres_decrits' => 'Critères décrits', // recommendations.php:189
        'encore_jamais_decrit_sequenceur' => 'Encore jamais décrit{progress} : <strong>{progress2}</strong>. Le Séquenceur vous les proposera lors de vos prochaines notes.', // recommendations.php:202
        'films_series_comptent_ensemble' => 'Films et séries comptent ensemble. Un contenu est « aimé » à partir de {RECO_LIKED_MIN}/10.', // recommendations.php:208
        'completez_adn' => 'complétez votre ADN', // recommendations.php:210
        'precision_sequencage' => 'Précision du séquençage', // recommendations.php:218, recommendations.php:222
        'uniquement_depuis_mes_abonnements' => 'Uniquement depuis mes abonnements', // recommendations.php:234
        'renseignez_abonnements_voir' => 'Renseignez vos abonnements pour ne voir que ce qui est disponible chez vous →', // recommendations.php:239
        'analyse_films' => 'Analyse films…', // recommendations.php:248
        'resonances_films' => 'RÉSONANCES FILMS', // recommendations.php:256, recommendations.php:261
        'adn_insuffisant_base_profil_series' => 'ADN insuffisant — basé sur votre profil séries', // recommendations.php:258
        'recalibrer_resonances_films' => 'Recalibrer les résonances films', // recommendations.php:268
        'recalibrer' => 'Recalibrer', // recommendations.php:270, recommendations.php:325
        'aucune_resonance_film_disponible' => 'Aucune résonance film disponible sur vos abonnements.', // recommendations.php:276
        'aucune_resonance_film_detectee' => 'Aucune résonance film détectée.', // recommendations.php:276
        'analyse_series' => 'Analyse séries…', // recommendations.php:303
        'resonances_series' => 'RÉSONANCES SÉRIES', // recommendations.php:311, recommendations.php:316
        'adn_insuffisant_base_profil_films' => 'ADN insuffisant — basé sur votre profil films', // recommendations.php:313
        'recalibrer_resonances_series' => 'Recalibrer les résonances séries', // recommendations.php:323
        'aucune_resonance_serie_disponible' => 'Aucune résonance série disponible sur vos abonnements.', // recommendations.php:331
        'aucune_resonance_serie_detectee' => 'Aucune résonance série détectée.', // recommendations.php:331
        'ecarter_specimen_profil' => 'Écarter ce spécimen de votre profil ?', // assets/js/recommendations.js:26
        'recalibrage' => '↺ Recalibrage…', // assets/js/recommendations.js:57
        'erreur' => 'Erreur', // assets/js/recommendations.js:71
        'erreur_reseau' => '↺ Erreur réseau', // assets/js/recommendations.js:82
        'notez_aussi_deceptions_sequenceur' => 'Notez aussi vos déceptions : le Séquenceur apprend autant de ce qui vous a déplu que de vos coups de cœur.', // functions/similarity_core.php:918
        'encore_analyse_atteindre' => 'Encore %d analyse%s pour atteindre « %s ».', // functions/similarity_core.php:920
        'notez_aussi_deceptions_affine_plus' => 'Notez aussi vos déceptions : c\'est ce qui affine le plus votre séquence.', // functions/similarity_core.php:922
        'sequence_complete_chaque_analyse' => 'Votre séquence est complète. Chaque analyse en affine encore les nuances.', // functions/similarity_core.php:924
        'methode_invalide' => 'Méthode invalide', // api/api_reco_refresh.php:20
        'cooldown_actif_disponible_dans' => 'Cooldown actif — disponible dans {daysLeft}j', // api/api_reco_refresh.php:49
        'adn_inchange_depuis_dernier_refresh' => 'ADN inchangé depuis le dernier refresh', // api/api_reco_refresh.php:53
    ],

    // ====================================================================================================
    // Laboratoire de mutation : 273 textes
    // ====================================================================================================
    'laboratoire' => [
        'barres' => 'Barres', // components/mutation-lab.php:33, assets/js/mutagenes.js:516, assets/js/mutagenes.js:517 (+1)
        'reflets' => 'Reflets', // components/mutation-lab.php:33, assets/js/mutagenes.js:513, assets/js/mutagenes.js:514 (+1)
        'laboratoire_mutation' => 'Laboratoire de mutation', // components/mutation-lab.php:59
        'mutez_adn_24_h' => 'Mutez votre ADN pour 24 h', // components/mutation-lab.php:64
        'recos_changent_vrai_profil_reste' => 'Vos recos changent, votre vrai profil reste intact.', // components/mutation-lab.php:65
        'adn_pur' => 'ADN PUR', // components/mutation-lab.php:68, assets/js/mutagenes.js:1309
        'identifiant_sequence_jour_renouvele' => 'Identifiant de la séquence du jour, renouvelé à minuit', // components/mutation-lab.php:69
        'seq' => 'SÉQ. {seqId}', // components/mutation-lab.php:69
        'ressemblance_entre_adn_reel_adn_mute' => 'Ressemblance entre votre ADN réel et l\'ADN muté (même calcul que le comparateur ADN)', // components/mutation-lab.php:73
        'integrite' => 'Intégrité', // components/mutation-lab.php:74
        'series' => 'Séries', // components/mutation-lab.php:76, components/mutation-lab.php:89, components/mutation-lab.php:108 (+2)
        'mutagenes_forts_ont_contrepartie' => 'Les mutagènes forts ont une contrepartie. Coupez-la côté séries ou côté films, avant d\'appliquer.', // components/mutation-lab.php:86
        'effets_secondaires' => 'Effets secondaires', // components/mutation-lab.php:87
        'retire_tous_mutagenes_adn_reel_bouge' => 'Retire tous les mutagènes. Votre ADN réel ne bouge pas, le délai de 24 h continue.', // components/mutation-lab.php:93
        'reinitialiser' => 'Réinitialiser', // components/mutation-lab.php:95
        'ecart_genomique' => 'Écart génomique', // components/mutation-lab.php:105
        'adn_affiche' => 'ADN affiché', // components/mutation-lab.php:106
        'adn_reel' => '{i}{/i}ADN réel', // components/mutation-lab.php:115
        'adn_mute' => '{i}{/i}ADN muté', // components/mutation-lab.php:116
        'series_0_3' => 'SÉRIES {b}0/3{/b}', // components/mutation-lab.php:134
        'films_0_3' => 'FILMS {b}0/3{/b}', // components/mutation-lab.php:135
        'appliquer' => 'Appliquer', // components/mutation-lab.php:147, assets/js/mutagenes.js:1344
        'appliquer_valide_sequence_24_heures' => 'Appliquer valide la séquence pour 24 heures. Pour une purge, gardez le bouton enfoncé (clic ou touche Espace) pendant 7 secondes.', // components/mutation-lab.php:149
        'reserve' => 'Réserve', // components/mutation-lab.php:157
        'glissez_mutagene_dans_port_touchez' => 'Glissez un mutagène dans un port, ou touchez-le pour le régler.', // components/mutation-lab.php:160
        'filtrer_famille' => 'Filtrer par famille', // components/mutation-lab.php:161
        'journal_sequence' => 'Journal de séquence', // components/mutation-lab.php:168
        'un_lien' => 'un Lien', // assets/js/mutagenes.js:55
        'il_y_a_mois' => 'Il y a {x} mois', // assets/js/mutagenes.js:60
        'n10_notes_date' => '10 notes à cette date', // assets/js/mutagenes.js:61
        'notez_10_contenus_genre' => 'Notez 10 contenus du genre', // assets/js/mutagenes.js:66
        'annees' => 'Années {y}', // assets/js/mutagenes.js:68
        'native' => 'Native', // assets/js/mutagenes.js:70
        'cryo' => 'Cryo', // assets/js/mutagenes.js:71
        'spectre' => 'Spectre', // assets/js/mutagenes.js:72
        'ambre_fossile' => 'Ambre fossile', // assets/js/mutagenes.js:73
        'niveau_sequence_5' => 'Niveau de séquence 5', // assets/js/mutagenes.js:73
        'surexpression' => 'Surexpression', // assets/js/mutagenes.js:88
        'renforce_traits_axe_gagne_5_points' => 'Renforce un de vos traits : un axe gagne 5 points vers le pôle de votre badge.', // assets/js/mutagenes.js:89
        'axe_lie_perd_2_points' => 'un axe lié perd 2 points.', // assets/js/mutagenes.js:90
        'badge_trait_correspondant' => 'Badge du trait correspondant', // assets/js/mutagenes.js:91
        'vers' => 'Vers « {ampDir} »', // assets/js/mutagenes.js:93
        'badge_requis' => 'Badge requis : {BADGE_AXIS}', // assets/js/mutagenes.js:93
        'allele_miroir' => 'Allèle miroir', // assets/js/mutagenes.js:101
        'inverse_seul_axe_si_aimez_lent' => 'Inverse un seul axe : si vous aimez le lent, on vous propose du nerveux.', // assets/js/mutagenes.js:102
        'axe_lie_compte_moitie_moins' => 'un axe lié compte moitié moins.', // assets/js/mutagenes.js:103
        'compte_moitie_moins' => '{name} compte moitié moins', // assets/js/mutagenes.js:106
        'en_miroir' => '{name} en miroir', // assets/js/mutagenes.js:107
        'silenceur' => 'Silenceur', // assets/js/mutagenes.js:109
        'retire_axe_calcul_compte_plus_dans' => 'Retire un axe du calcul, il ne compte plus dans vos recos.', // assets/js/mutagenes.js:110
        'ignore' => '{name} ignoré', // assets/js/mutagenes.js:111
        'negatif' => 'Négatif', // assets/js/mutagenes.js:113
        'inverse_8_axes_propose_oppose_gouts' => 'Inverse les 8 axes : on vous propose l\'opposé de vos goûts.', // assets/js/mutagenes.js:114
        'n8_axes_miroir' => '8 axes en miroir', // assets/js/mutagenes.js:115
        'genome_synthese' => 'Génome de synthèse', // assets/js/mutagenes.js:117, functions/mutations_logic.php:665
        'reglez_meme_8_axes_adn_reel_touche' => 'Réglez vous-même les 8 axes. Votre ADN réel n\'est pas touché.', // assets/js/mutagenes.js:118
        'reglage_manuel_8_axes' => 'Réglage manuel des 8 axes', // assets/js/mutagenes.js:119
        'greffe_genre' => 'Greffe de genre', // assets/js/mutagenes.js:121
        'melange_adn_profil_type_genre' => 'Mélange votre ADN avec le profil type d\'un genre.', // assets/js/mutagenes.js:122
        'notez_10_contenus_meme_genre' => 'Notez 10 contenus d\'un même genre', // assets/js/mutagenes.js:122
        'genre' => 'Genre', // assets/js/mutagenes.js:123
        'autres_contenus_aimes_pesent_peu' => 'vos autres contenus aimés pèsent un peu moins.', // assets/js/mutagenes.js:124
        'autres_contenus_aimes_pesent_peu_2' => 'Vos autres contenus aimés pèsent un peu moins', // assets/js/mutagenes.js:128
        'datation' => 'Datation', // assets/js/mutagenes.js:132
        'privilegie_decennie_dans_recos' => 'Privilégie une décennie dans vos recos.', // assets/js/mutagenes.js:133
        'decennie' => 'Décennie', // assets/js/mutagenes.js:134
        'datation_2' => 'Datation : {label}', // assets/js/mutagenes.js:135
        'empreinte_auteur' => 'Empreinte d\'auteur', // assets/js/mutagenes.js:138
        'privilegie_realisateur_dont_avez' => 'Privilégie un réalisateur dont vous avez aimé des films : ses films non vus prennent jusqu\'à 2 places sur 6.', // assets/js/mutagenes.js:139
        'moins_recos_exploration' => 'moins de recos d\'exploration.', // assets/js/mutagenes.js:140, assets/js/mutagenes.js:155
        'aimer_moins_2_films_meme_realisateur' => 'Aimer au moins 2 films d\'un même réalisateur', // assets/js/mutagenes.js:141
        'realisateur' => 'Réalisateur', // assets/js/mutagenes.js:142
        'empreinte_places' => 'Empreinte : {opt}, {boost} places', // assets/js/mutagenes.js:144
        'moins_recos_exploration_2' => 'Moins de recos d\'exploration', // assets/js/mutagenes.js:145, assets/js/mutagenes.js:158
        'dose_courte' => 'Dose courte', // assets/js/mutagenes.js:149
        'uniquement_films_moins_90_min' => 'Uniquement des films de moins de 90 min.', // assets/js/mutagenes.js:150
        'dose_courte_moins_90_min' => 'Dose courte, moins de 90 min', // assets/js/mutagenes.js:151
        'moins_90_min' => 'Moins de 90 min', // assets/js/mutagenes.js:151
        'souche' => 'Souche B', // assets/js/mutagenes.js:153
        'plus_place_nanars_films_bancals_aime' => 'Plus de place aux nanars et aux films bancals qu\'on aime quand même.', // assets/js/mutagenes.js:154
        'souche_trois_places' => 'Souche B, trois places', // assets/js/mutagenes.js:157
        'souche_elargie' => 'Souche B élargie', // assets/js/mutagenes.js:157
        'place_elargie' => 'Place élargie', // assets/js/mutagenes.js:159
        'entropie' => 'Entropie', // assets/js/mutagenes.js:161
        'double_facteur_chaos_plus_recos_hors' => 'Double le Facteur Chaos : plus de recos hors de vos habitudes.', // assets/js/mutagenes.js:162
        'plus_place_serie' => 'plus de place « série B ».', // assets/js/mutagenes.js:163
        'facteur_chaos_3' => 'Facteur Chaos ×3', // assets/js/mutagenes.js:165
        'facteur_chaos_2' => 'Facteur Chaos ×2', // assets/js/mutagenes.js:165, assets/js/mutagenes.js:167
        'plus_place_serie_2' => 'Plus de place « série B »', // assets/js/mutagenes.js:166
        'mutation_spontanee' => 'Mutation spontanée', // assets/js/mutagenes.js:169
        'decale_axe_hasard_saurez_lequel' => 'Décale un axe au hasard. Vous saurez lequel demain.', // assets/js/mutagenes.js:170
        'n1_axe_decale_revele_demain' => '1 axe décalé, révélé demain', // assets/js/mutagenes.js:171
        'axe_jour' => 'Axe du jour : ██████', // assets/js/mutagenes.js:172
        'polarite' => 'Polarité', // assets/js/mutagenes.js:174
        'uniquement_films_divisent_uniquement' => 'Uniquement des films qui divisent, ou uniquement des films qui font l\'unanimité.', // assets/js/mutagenes.js:175
        'badges_anticonformiste_maitre' => 'Badges Anticonformiste / Maître du Consensus', // assets/js/mutagenes.js:175
        'mode' => 'Mode', // assets/js/mutagenes.js:177
        'discorde' => 'Discorde', // assets/js/mutagenes.js:179
        'badge_anticonformiste' => 'Badge Anticonformiste', // assets/js/mutagenes.js:179
        'unanimite' => 'Unanimité', // assets/js/mutagenes.js:180
        'badge_maitre_consensus' => 'Badge Maître du Consensus', // assets/js/mutagenes.js:180
        'discorde_films_divisent' => 'Discorde : films qui divisent', // assets/js/mutagenes.js:182
        'unanimite_films_rassemblent' => 'Unanimité : films qui rassemblent', // assets/js/mutagenes.js:182
        'films_divisent' => 'Films qui divisent', // assets/js/mutagenes.js:183
        'films_rassemblent' => 'Films qui rassemblent', // assets/js/mutagenes.js:183
        'clonage' => 'Clonage', // assets/js/mutagenes.js:185
        'empruntez_adn_lien_tel_quel_voir' => 'Empruntez l\'ADN d\'un Lien tel quel, pour voir ses recos. Ce que vous avez déjà vu reste écarté.', // assets/js/mutagenes.js:186
        'tisser_lien_specimen_dont_adn_public' => 'Tisser un lien avec un Spécimen dont l\'ADN est public', // assets/js/mutagenes.js:187, assets/js/mutagenes.js:205
        'sequence_liee' => 'Séquence liée', // assets/js/mutagenes.js:188, assets/js/mutagenes.js:206
        'recos_tirees_notes' => 'Recos tirées des notes de {label}', // assets/js/mutagenes.js:192
        'adn_de' => 'ADN de {label}', // assets/js/mutagenes.js:194
        'renforce_mutagenes_cote' => 'Renforce les mutagènes de ce côté : Surexpression +8, Mutation spontanée ±6, Greffe plus marquée, Souche B et Entropie ×3.', // assets/js/mutagenes.js:198
        'mutagenes_renforces' => 'Mutagènes renforcés', // assets/js/mutagenes.js:199
        'mutation_cote_tient_48_h_lieu_24_h' => 'La mutation de ce côté tient 48 h au lieu de 24 h.', // assets/js/mutagenes.js:201
        'mutation_fixee_48_h' => 'Mutation fixée 48 h', // assets/js/mutagenes.js:202
        'hybridation' => 'Hybridation', // assets/js/mutagenes.js:203
        'melange_adn_celui_lien_trouver_quoi' => 'Mélange votre ADN avec celui d\'un Lien, pour trouver quoi voir à deux. Suffit à faire une mutation.', // assets/js/mutagenes.js:204
        'notes_celles_poids_egal' => 'Vos notes et celles de {label}, à poids égal', // assets/js/mutagenes.js:210
        'hybridation_avec' => 'Hybridation avec {label}', // assets/js/mutagenes.js:212
        'purge' => 'Purge', // assets/js/mutagenes.js:214
        'efface_adn_series_films_repart_zero' => 'Efface votre ADN séries ou films, qui repart de zéro. Vos notes restent. Une fois tous les 30 jours par ADN.', // assets/js/mutagenes.js:215
        'dose_purge' => 'Dose de purge', // assets/js/mutagenes.js:216
        'retromutation' => 'Rétromutation', // assets/js/mutagenes.js:218
        'revenez_adn_3_6_12_mois_seules_notes' => 'Revenez à votre ADN d\'il y a 3, 6 ou 12 mois : seules vos notes d\'alors comptent.', // assets/js/mutagenes.js:219
        'avoir_10_notes_3_mois_plus' => 'Avoir 10 notes il y a 3 mois ou plus', // assets/js/mutagenes.js:220
        'revenir_a' => 'Revenir à', // assets/js/mutagenes.js:221
        'notes_mois_seulement' => 'Notes d\'il y a {opt} mois seulement', // assets/js/mutagenes.js:222
        'adn_mois' => 'ADN d\'il y a {opt} mois', // assets/js/mutagenes.js:223
        'phenotype' => 'Phénotype', // assets/js/mutagenes.js:225
        'affiche_sous_pseudo_titre_badges' => 'Affiche sous votre pseudo le titre d\'un de vos badges.', // assets/js/mutagenes.js:226
        'obtenir_badge' => 'Obtenir un badge', // assets/js/mutagenes.js:226
        'badge_affiche' => 'Badge affiché', // assets/js/mutagenes.js:227
        'pigment' => 'Pigment', // assets/js/mutagenes.js:231
        'change_couleur_helice_profil_public' => 'Change la couleur de votre hélice sur votre profil public.', // assets/js/mutagenes.js:232
        'paliers_niveau' => 'Paliers de niveau', // assets/js/mutagenes.js:232
        'souche_2' => 'Souche', // assets/js/mutagenes.js:233
        'tous' => 'Tous', // assets/js/mutagenes.js:239
        'axe_agit_seul_axe' => 'Axe : agit sur un seul axe', // assets/js/mutagenes.js:240
        'genome_reecrit_8_axes' => 'Génome : réécrit les 8 axes', // assets/js/mutagenes.js:241
        'lien_passe_adn_lien' => 'Lien : passe par l\'ADN d\'un lien', // assets/js/mutagenes.js:242
        'flux_filtre_recos_toucher_adn' => 'Flux : filtre les recos sans toucher l\'ADN', // assets/js/mutagenes.js:243
        'expression_cosmetique_port' => 'Expression : cosmétique, sans port', // assets/js/mutagenes.js:244
        'aurum_port_dore_reserve_symbiotes' => 'Aurum : port doré, réservé aux Symbiotes', // assets/js/mutagenes.js:245
        'n24_h_effet_fois_applique' => '24 h d\'effet, une fois appliqué', // assets/js/mutagenes.js:250
        'cote_series' => 'côté séries', // assets/js/mutagenes.js:256
        'cote_films' => 'côté films', // assets/js/mutagenes.js:256
        'liaison_sequenceur_perdue_reessayez' => 'Liaison avec le Séquenceur perdue, réessayez dans un instant.', // assets/js/mutagenes.js:305
        'manipulation_refusee_sequenceur' => 'Manipulation refusée par le Séquenceur', // assets/js/mutagenes.js:309
        'adn_mute_encore' => 'ADN {med} muté, encore {med2}', // assets/js/mutagenes.js:322
        'adn_nouvelle_mutation_dans' => 'ADN {med} : nouvelle mutation dans {med2}', // assets/js/mutagenes.js:323
        'ignore_sequenceur' => 'Ignoré par le Séquenceur', // assets/js/mutagenes.js:420
        'ignore_2' => 'IGNORÉ', // assets/js/mutagenes.js:425
        'ignore_3' => 'ignoré', // assets/js/mutagenes.js:578
        'serie' => 'Série {serie}', // assets/js/mutagenes.js:580
        'films' => 'Films {film}', // assets/js/mutagenes.js:580
        'pret' => 'PRÊT', // assets/js/mutagenes.js:628
        'port_scelle_sequence_incomplete' => 'Port scellé : séquence incomplète', // assets/js/mutagenes.js:655
        'port_scelle' => 'Port {med} {x} scellé', // assets/js/mutagenes.js:656
        'port_dore_mutagenes_aurum_seulement' => 'Port doré : mutagènes Aurum seulement', // assets/js/mutagenes.js:665
        'port_dore_libre' => 'Port doré {med} libre', // assets/js/mutagenes.js:666
        'port_libre' => 'Port {med} {x} libre', // assets/js/mutagenes.js:666
        'retirer' => 'Retirer {code} {med}', // assets/js/mutagenes.js:681
        'purge_3' => 'PURGE {med}/3', // assets/js/mutagenes.js:688
        'effet_secondaire' => 'Effet secondaire : {side}', // assets/js/mutagenes.js:913, assets/js/mutagenes.js:1185
        'sequence_incomplete' => 'Séquence incomplète', // assets/js/mutagenes.js:914
        'continuez_noter_commenter_completer' => 'Continuez à noter et à commenter pour la compléter.', // assets/js/mutagenes.js:914
        'deblocage' => 'Déblocage : {cond}', // assets/js/mutagenes.js:915
        'cours_synthese' => 'En cours de synthèse', // assets/js/mutagenes.js:916
        'verrouille' => 'Verrouillé', // assets/js/mutagenes.js:918
        'sur_disponibles' => '{unlocked} sur {itemEls} disponibles', // assets/js/mutagenes.js:932
        'series_films' => 'Séries, Films', // assets/js/mutagenes.js:947
        'exprime' => 'Exprimé', // assets/js/mutagenes.js:948
        'sans_port' => 'Sans port', // assets/js/mutagenes.js:949
        'axe_cible' => 'Axe ciblé', // assets/js/mutagenes.js:993
        'deblocage_2' => 'Déblocage : {cond}{progress}', // assets/js/mutagenes.js:1008
        'reglage_axes_10_10' => 'Réglage des axes (−10 à +10)', // assets/js/mutagenes.js:1016
        'exprimer_titre' => 'Exprimer ce titre', // assets/js/mutagenes.js:1033
        'appliquer_souche' => 'Appliquer la souche', // assets/js/mutagenes.js:1033
        'cosmetique_occupe_aucun_port' => 'Cosmétique, n\'occupe aucun port', // assets/js/mutagenes.js:1044
        'appliquer_sur' => 'Appliquer sur', // assets/js/mutagenes.js:1052
        'les_deux' => 'Les deux', // assets/js/mutagenes.js:1054
        'ne_s_applique_qu_aux' => '{name} ne s\'applique qu\'aux {media}', // assets/js/mutagenes.js:1058
        'injecter' => 'Injecter', // assets/js/mutagenes.js:1071
        'retirer_2' => 'Retirer {med}', // assets/js/mutagenes.js:1079
        'deja_injecte_cible' => 'Déjà injecté sur cette cible', // assets/js/mutagenes.js:1085
        'ports_pleins_retirez_mutagene' => 'Ports {med} pleins : retirez un mutagène', // assets/js/mutagenes.js:1086
        'adn_purger' => 'ADN à purger', // assets/js/mutagenes.js:1093
        'adn_deja_purge_recharge_dans_30' => 'ADN {med} déjà purgé, recharge dans 30 jours', // assets/js/mutagenes.js:1097
        'dose_3' => '{x} dose{x2} sur 3', // assets/js/mutagenes.js:1104
        'injecter_dose' => 'Injecter une dose', // assets/js/mutagenes.js:1106
        'adn_mute_reinitialisez_abord' => 'ADN {med} muté : réinitialisez d\'abord', // assets/js/mutagenes.js:1112, assets/js/mutagenes.js:1267
        'adn_recharge_dans_30_jours' => 'ADN {med} : recharge dans 30 jours', // assets/js/mutagenes.js:1112
        'maintenez_purger_helice' => 'Maintenez « Purger » sur l\'hélice', // assets/js/mutagenes.js:1112
        'purge_force_aussi_ports_scelles' => 'La purge force aussi les ports scellés', // assets/js/mutagenes.js:1112
        'en_cours' => 'En cours :', // assets/js/mutagenes.js:1131
        'aucun_port_libre' => '{tag}Aucun port libre', // assets/js/mutagenes.js:1133
        'ignore_4' => '{tag}<b>{name}</b> → ignoré', // assets/js/mutagenes.js:1135
        'effet_secondaire_2' => 'Effet secondaire : ', // assets/js/mutagenes.js:1139
        'axe_sera_decale_secret_revele_demain' => 'Un axe sera décalé en secret, révélé demain', // assets/js/mutagenes.js:1143
        'effet_secondaire_3' => 'Effet secondaire : {text}', // assets/js/mutagenes.js:1144
        'filtre' => 'Filtre : {text}', // assets/js/mutagenes.js:1144
        'autres_changements' => '… et {lines} autres changements', // assets/js/mutagenes.js:1146
        'aucun_changement_visible_sequence' => 'Aucun changement visible sur la séquence', // assets/js/mutagenes.js:1146
        'remplace' => '{code} remplacé {med}', // assets/js/mutagenes.js:1180
        'injecte' => '{code} injecté {med} : {params}', // assets/js/mutagenes.js:1181
        'effet_secondaire_4' => 'Effet secondaire : {name} {axis}{sd}', // assets/js/mutagenes.js:1184
        'retire' => '{code} retiré {med}', // assets/js/mutagenes.js:1217
        'reinitialisation_retrait_tous' => 'Réinitialisation : retrait de tous les mutagènes…', // assets/js/mutagenes.js:1234
        'sequence_reinitialisee_retour_adn' => 'Séquence réinitialisée, retour à l\'ADN pur', // assets/js/mutagenes.js:1237
        'nouvelle_mutation_possible_dans' => '{med} : nouvelle mutation possible dans {med2}', // assets/js/mutagenes.js:1238
        'phenotype_exprime' => 'Phénotype exprimé : {opt}', // assets/js/mutagenes.js:1248
        'phenotype_retire' => 'Phénotype retiré', // assets/js/mutagenes.js:1254
        'effets_secondaires_actifs_cliquez' => 'Effets secondaires actifs {med} : cliquez pour les couper', // assets/js/mutagenes.js:1268
        'effets_secondaires_coupes_cliquez' => 'Effets secondaires coupés {med} : cliquez pour les réactiver', // assets/js/mutagenes.js:1268
        'effets_secondaires_2' => 'Effets secondaires {on} {med}', // assets/js/mutagenes.js:1274
        'reactives' => 'réactivés', // assets/js/mutagenes.js:1274
        'coupes' => 'coupés', // assets/js/mutagenes.js:1274
        'mutation_active' => ', mutation active', // assets/js/mutagenes.js:1302
        'purge_prete' => 'PURGE PRÊTE', // assets/js/mutagenes.js:1305
        'purge_dose_3' => 'PURGE, DOSE {doses} SUR 3', // assets/js/mutagenes.js:1305
        'sequence_prete_appliquer' => 'SÉQUENCE PRÊTE, À APPLIQUER', // assets/js/mutagenes.js:1306
        'adn_mute_series_films' => 'ADN MUTÉ, SÉRIES {left}, FILMS {left2}', // assets/js/mutagenes.js:1307
        'adn_mute_encore_2' => 'ADN {live} MUTÉ, ENCORE {live2}', // assets/js/mutagenes.js:1308
        'series_films_2' => 'séries et films', // assets/js/mutagenes.js:1336
        'les_films' => 'les films', // assets/js/mutagenes.js:1336, assets/js/mutagenes.js:1344
        'les_series' => 'les séries', // assets/js/mutagenes.js:1336, assets/js/mutagenes.js:1344
        'appliquer_2' => 'Appliquer {ps}', // assets/js/mutagenes.js:1344
        'actifs' => 'actifs {med}', // assets/js/mutagenes.js:1349
        'dans' => 'dans {med}', // assets/js/mutagenes.js:1349
        'nouvelle_mutation' => 'Nouvelle mutation {one}', // assets/js/mutagenes.js:1351
        'series_films_3' => 'Séries {serie}, films {film}', // assets/js/mutagenes.js:1352
        'series_films_4' => 'Séries {one}, films {one2}', // assets/js/mutagenes.js:1352
        'mutes_encore' => '{busy} mutés, encore {busy2}', // assets/js/mutagenes.js:1353
        'nouvelle_mutation_dans' => '{busy} : nouvelle mutation dans {busy2}', // assets/js/mutagenes.js:1354
        'purge_dose_3_2' => 'Purge {med}, dose {med2} sur 3', // assets/js/mutagenes.js:1358
        'maintenez_enfonce' => 'Maintenez enfoncé', // assets/js/mutagenes.js:1360
        'purger' => 'Purger {purgeSides}', // assets/js/mutagenes.js:1360
        'purge_cours' => 'Purge en cours…', // assets/js/mutagenes.js:1361, assets/js/mutagenes.js:1432
        'placez_moins_mutagene_dans_port' => 'Placez au moins un mutagène dans un port', // assets/js/mutagenes.js:1364
        'mutation_appliquee_24_h_mutagene' => 'Mutation {med} appliquée pour 24 h, {x} mutagène{x2}. Vos recos {med2} sont recalculées.', // assets/js/mutagenes.js:1394
        'purge_effacement_adn' => 'PURGE : effacement de l\'ADN {sides}', // assets/js/mutagenes.js:1465
        'adn_remis_zero_prochaines_notes' => 'ADN remis à zéro, vos prochaines notes reconstruiront la séquence', // assets/js/mutagenes.js:1479
        'laboratoire_mutation_2' => 'LABORATOIRE DE MUTATION', // assets/js/mutagenes.js:1491
        'sequenceur_ligne' => 'Séquenceur en ligne', // assets/js/mutagenes.js:1547
        'adn_reel_charge_axes' => 'ADN réel chargé, {AXES} axes', // assets/js/mutagenes.js:1547
        'ports_injection_ouverts_series_films' => '{PORTS} ports d\'injection ouverts : {PORTS2} séries, {PORTS2} films', // assets/js/mutagenes.js:1547
        'axe_inconnu' => 'Axe inconnu.', // functions/mutations_logic.php:407
        'faut_badge_trait' => 'Il faut le badge de ce trait.', // functions/mutations_logic.php:408
        'decennie_inconnue' => 'Décennie inconnue.', // functions/mutations_logic.php:416
        'genre_encore_ouvert' => 'Genre pas encore ouvert.', // functions/mutations_logic.php:417
        'lien_disponible' => 'Ce Lien n\'est pas disponible.', // functions/mutations_logic.php:418
        'realisateur_inconnu' => 'Réalisateur inconnu.', // functions/mutations_logic.php:419
        'assez_notes_date' => 'Pas assez de notes à cette date.', // functions/mutations_logic.php:420
        'mode_verrouille' => 'Mode verrouillé.', // functions/mutations_logic.php:425
        'reglage_inconnu' => 'Réglage inconnu.', // functions/mutations_logic.php:427
        'port_inconnu' => 'Port inconnu.', // functions/mutations_logic.php:436, functions/mutations_logic.php:462
        'mutagene_inconnu' => 'Mutagène inconnu.', // functions/mutations_logic.php:438
        'mutagene_encore_disponible' => 'Ce mutagène n\'est pas encore disponible.', // functions/mutations_logic.php:439, functions/mutations_logic.php:575
        'mutagene_applique_cet_adn' => 'Ce mutagène ne s\'applique pas à cet ADN.', // functions/mutations_logic.php:440
        'mutation_active_reinitialisez_abord' => 'Mutation active : réinitialisez d\'abord.', // functions/mutations_logic.php:443, functions/mutations_logic.php:464, functions/mutations_logic.php:474 (+1)
        'port_dore_accepte_mutagenes_aurum' => 'Le port doré n\'accepte que les mutagènes Aurum, et eux seuls.', // functions/mutations_logic.php:444
        'purge_recharge_cet_adn' => 'Purge en recharge pour cet ADN.', // functions/mutations_logic.php:446, functions/mutations_logic.php:523
        'port_contient_deja_dose' => 'Ce port contient déjà une dose.', // functions/mutations_logic.php:447
        'nouvelle_mutation_possible_fin_delai' => 'Nouvelle mutation possible à la fin du délai de 24 h.', // functions/mutations_logic.php:450
        'port_scelle_2' => 'Port scellé.', // functions/mutations_logic.php:451
        'mutagene_deja_pose_cote' => 'Ce mutagène est déjà posé de ce côté.', // functions/mutations_logic.php:452
        'adn_inconnu' => 'ADN inconnu.', // functions/mutations_logic.php:472, functions/mutations_logic.php:519, functions/mutations_logic.php:562
        'faut_trois_doses_cote' => 'Il faut trois doses de ce côté.', // functions/mutations_logic.php:521
        'aucune_purge_cet_adn' => 'Aucune purge sur cet ADN.', // functions/mutations_logic.php:564
        'badge_non_obtenu' => 'Badge non obtenu.', // functions/mutations_logic.php:576
        'greffe' => 'Greffe : ', // functions/mutations_logic.php:672
        'rien_appliquer_moment' => 'Rien à appliquer pour le moment.', // api/api_mutations.php:38
        'action_inconnue' => 'Action inconnue.', // api/api_mutations.php:42
    ],

    // ====================================================================================================
    // Ce soir j'ai envie de… (mood.php) : 17 textes
    // ====================================================================================================
    'envie' => [
        'titre_onglet_soir_ai_envie' => 'Ce soir j\'ai envie de… · ADN Movie', // mood.php:17
        'sequenceur' => 'Séquenceur', // mood.php:41
        'anomalie' => 'Anomalie', // mood.php:42
        'energie' => 'Énergie', // mood.php:54
        'detente_totale' => 'Détente totale', // mood.php:59
        'pur_adrenaline' => 'Pur adrénaline', // mood.php:60
        'legerete_fun' => 'Légèreté & fun', // mood.php:76
        'profondeur_drame' => 'Profondeur & drame', // mood.php:77
        'realite' => 'Réalité', // mood.php:88
        'fantastique_evasion' => 'Fantastique & évasion', // mood.php:93
        'mes_abonnements_uniquement' => 'Mes abonnements uniquement', // mood.php:111
        'meilleure_correspondance' => 'Meilleure correspondance', // mood.php:114
        'aucun_film_correspondant_moment' => 'Aucun film correspondant pour le moment.', // mood.php:121
        'inversion_adn_cours_selection_films' => '&gt; INVERSION ADN EN COURS...<br> &gt; SÉLECTION : FILMS MASSIVEMENT APPRÉCIÉS<br> &gt; CORRESPONDANCE : ADN INVERSE DÉTECTÉE', // mood.php:133
        'anti_resonance' => 'ANTI-RÉSONANCE', // mood.php:137
        'films_contredisent_genome' => 'Ces films contredisent ton génome cinématographique, et pourtant, la communauté les adore.', // mood.php:138
        'aucune_anomalie_detectable_moment' => 'Aucune anomalie détectable pour le moment.', // mood.php:142
    ],

    // ====================================================================================================
    // Anomalie (anomaly.php) : 9 textes
    // ====================================================================================================
    'anomalie' => [
        'erreur_critique_0x0001_sequence' => 'ERREUR_CRITIQUE_0x0001 : SÉQUENCE_MANQUANTE', // anomaly.php:8
        'erreur_critique_0x0002_citoyen' => 'ERREUR_CRITIQUE_0x0002 : CITOYEN_SUPPRIMÉ', // anomaly.php:11
        'corruption_systeme' => '/// CORRUPTION_SYSTÈME ///', // anomaly.php:32
        'execution_diagnostique_echec' => '> EXÉCUTION DIAGNOSTIQUE...<br> > ÉCHEC. SECTEURS DÉFECTUEUX DÉTECTÉS.<br> > TENTATIVE DE RÉCUPÉRATION DU RADAR... [FAILED]<br> > FUITE DE DONNÉES EN COURS...', // anomaly.php:58
        'sequence_mise_jour_badge_vision' => '> SÉQUENCE MISE À JOUR : BADGE "VISION TROUBLE" DÉVERROUILLÉ.', // anomaly.php:64
        'retour_systeme_securise' => 'RETOUR AU SYSTÈME SÉCURISÉ', // anomaly.php:67
        'acces_refuse_connexion_requise' => '> ACCÈS REFUSÉ — Connexion requise pour accéder à l\'anomalie génomique.', // api/api_anomaly_mood.php:18
        'adn_insuffisant_analysez_davantage' => '> ADN INSUFFISANT — Analysez davantage de films pour calibrer votre génome.', // api/api_anomaly_mood.php:30, api/api_anomaly_mood.php:37
        'aime_anomalie' => '% aimé · ANOMALIE', // api/api_anomaly_mood.php:152
    ],

    // ====================================================================================================
    // Séquence ADN publique d'un Spécimen (adn.php) : 11 textes
    // ====================================================================================================
    'adn' => [
        'titre_onglet_sequence_adn' => '{targetUser} · Séquence ADN · ADN Movie', // adn.php:65
        'partager_sequence' => 'Partager cette séquence', // adn.php:132
        'accepter' => '✓ Accepter', // adn.php:152
        'refuser' => 'Refuser', // adn.php:155
        'message' => '💬 Message', // adn.php:159
        'resonance_genomique' => 'de résonance génomique', // adn.php:202
        'votre_adn' => 'Votre ADN', // adn.php:209
        'cet_operateur_verrouille_sequence' => '🔒 Cet opérateur a verrouillé sa séquence ADN.', // adn.php:274
        'coups_coeur' => '❤️ Coups de coeur', // adn.php:284
        'wishlist' => '🔖 Wishlist', // adn.php:287
        'archives_cet_operateur_sont' => '🔒 Les archives de cet opérateur sont classifiées.', // adn.php:294
    ],

    // ====================================================================================================
    // Radars et barres d'ADN : 18 textes
    // ====================================================================================================
    'graphiques_adn' => [
        'polarisant' => '⚡ Polarisant', // components/radar-chart.php:28
        'consensus' => '🤝 Consensus', // components/radar-chart.php:28
        'radar' => 'Radar', // components/radar-chart.php:35
        'curseurs' => 'Curseurs', // components/radar-chart.php:38
        'exporter_image' => 'Exporter en image', // components/radar-chart.php:50
        'communaute' => 'Communauté : {commu_val}', // components/radar-chart.php:82
        'non_evalue' => 'Non évalué', // components/radar-chart.php:82
        'mon_analyse' => 'Mon analyse : {user_val}', // components/radar-chart.php:86
        'mon_adn' => 'Mon ADN : {dna_val}', // components/radar-chart.php:91
        'moyenne_adn_movie' => 'Moyenne ADN Movie', // components/radar-chart.php:102, assets/js/radars.js:91
        'mon_analyse_2' => 'Mon analyse', // components/radar-chart.php:107
        'mon_adn_2' => 'Mon ADN', // components/radar-chart.php:113, assets/js/radars.js:59, assets/js/radars.js:91
        'non_evalue_2' => ' {label} : Non évalué', // assets/js/radars.js:152
        'aucune_mutation_structurelle' => 'Aucune mutation structurelle détectée.', // assets/js/radars.js:338
        'encore_donnees' => ') : pas encore de données', // components/adn-chart.php:118
        'penchant_net' => ') : pas de penchant net', // components/adn-chart.php:120
        'penche_vers' => ') : penche vers « ', // components/adn-chart.php:122
        'pas_de_donnees' => 'Pas de données', // components/adn-chart.php:137
    ],

    // ====================================================================================================
    // Profil et réglages (user.php) : 95 textes
    // ====================================================================================================
    'profil' => [
        'titre_onglet_profil_operateur' => '{user} · Profil Opérateur · ADN Movie', // user.php:92
        'editer_profil' => '✏️ Éditer le profil', // user.php:164
        'partager_mon_adn' => 'Partager mon ADN', // user.php:169
        'affichage_sequence' => 'Affichage de la séquence', // user.php:192
        'reinitialisation_sequence_bon_retour' => 'Réinitialisation de la séquence… Bon retour parmi nous, <strong>{user}</strong>.', // user.php:206
        'analyse_distinctions' => 'Analyse et distinctions', // user.php:211
        'abonnement_fait_moi' => 'L\'abonnement fait pour moi', // user.php:259
        'mois_ci' => 'Ce mois-ci', // user.php:281
        'savoir_plus' => 'En savoir plus', // user.php:283, user.php:296
        'mon_historique' => 'Mon historique', // user.php:285
        'avez_regarde_mois_ci_chaque' => 'Ce que vous avez regardé ce mois-ci sur chaque plateforme, comparé à ce que vous payez. Un abonnement est « rentable » si la valeur des films et séries notés ce mois-ci et disponibles dessus (aux prix moyens de la VOD) dépasse le prix mensuel. Valeur calculée sur la base de 4,99 € par film et 1,99 € par épisode, au plus une saison par série et par mois (prix moyens constatés en VOD : location d\'un film, achat d\'un épisode).', // user.php:288
        'pertinence_abonnements' => 'Pertinence de vos abonnements', // user.php:295
        'quelle_part_catalogue_disponible' => 'Quelle part du catalogue disponible sur chaque plateforme correspond à votre ADN cinéma, indépendamment de ce que vous avez regardé ce mois-ci. Un score élevé signifie que la plateforme est faite pour vous, même si vous ne l’utilisez pas encore assez.', // user.php:299
        'evolution_12_mois' => 'Évolution sur 12 mois', // user.php:309
        'aucune_donnee_disponible' => 'Aucune donnée disponible.', // user.php:365
        'correspondance_adn' => '{match_score}% de correspondance ADN{film_count}', // user.php:433
        'mois_economises' => ' €/mois économisés', // user.php:461
        'rentable' => '✓ Rentable', // user.php:476
        'correct' => '≈ Correct', // user.php:476
        'sous_utilise' => '✗ Sous-utilisé', // user.php:476
        'film' => '{nFilms} film{nFilms2}', // user.php:483
        'episode' => '{nEps} épisode{nEps2}', // user.php:484
        'films_disponibles_non_vus' => '{unseen_count} films disponibles non vus', // user.php:486
        'note_mois_ci' => '{parts} noté{watched_month} ce mois-ci · {rental_value} €', // user.php:487
        'resilier' => 'Résilier →', // user.php:489
        'aucun_evenement_planifie' => 'Aucun événement planifié.', // user.php:533
        'seances_actives' => 'SÉANCES ACTIVES', // user.php:544
        'ouvrir' => 'Ouvrir', // user.php:545
        'aucune_seance_active' => 'Aucune séance active.', // user.php:549
        'coup_coeur' => '❤️ Coup de coeur', // user.php:566
        'avez_encore_listes_ni_archives' => 'Vous n\'avez pas encore de listes ni d\'archives.', // user.php:591
        'voir_toutes_archives' => 'Voir toutes les archives →', // user.php:595
        'command_center' => '🛡️ Command Center', // user.php:608
        'moderation' => '🛡 Modération', // user.php:611
        'deconnexion' => 'Déconnexion', // user.php:616
        'supprimer_mon_compte' => 'Supprimer mon compte', // user.php:618
        'confidentialite' => 'CONFIDENTIALITÉ', // user.php:632
        'donnees' => 'DONNÉES', // user.php:634
        'apercu_avatar' => 'Aperçu de votre avatar', // user.php:642
        'cliquez_televerser' => 'Cliquez pour téléverser', // user.php:643
        'pseudo' => 'Pseudo', // user.php:646
        'description_narrative' => 'Description Narrative', // user.php:652
        'selectionnez_plateformes_auxquelles' => 'Sélectionnez les plateformes auxquelles vous êtes abonné.', // user.php:665
        'rechercher_plateforme' => 'Rechercher une plateforme...', // user.php:666
        'controlez_autres_operateurs_peuvent' => 'Contrôlez ce que les autres opérateurs peuvent voir sur votre profil public.', // user.php:680
        'sequence_adn_publique' => 'Séquence ADN publique', // user.php:684
        'radar_cinephile_visible_page_adn' => 'Votre radar cinéphile est visible sur la page ADN', // user.php:685
        'archives_publiques' => 'Archives publiques', // user.php:695
        'collections_coups_coeur_historique' => 'Vos collections (coups de coeur, historique) sont visibles', // user.php:696
        'liste_films_voir_visible_profil' => 'Votre liste de films à voir est visible sur votre profil', // user.php:707
        'creations_publiques' => 'Créations publiques', // user.php:717
        'listes_critiques_sont_visibles' => 'Vos listes et critiques sont visibles sur votre profil', // user.php:718
        'importez_historique_depuis' => 'Importez votre historique depuis <strong>SensCritique</strong>, <strong>TMDB</strong>, <strong>Letterboxd</strong> ou <strong>IMDb</strong>.<br> Les films importés sont marqués comme <em>vus</em> mais ne génèrent <strong>pas d\'ADN</strong>, seules vos notations construisent votre séquence.', // user.php:735
        'comment_exporter_senscritique' => '{strong}Comment exporter :{/strong} 🎬 <strong>SensCritique</strong> → {a}sensboxd.phileas.tv{/a} → Export CSV<br> 📋 <strong>TMDB</strong> → Compte → Exporter les notations (CSV)<br> 🎞️ <strong>Letterboxd</strong> → Settings → Import &amp; Export → Export Your Data<br> ⭐ <strong>IMDb</strong> → Your Ratings → ··· → Export', // user.php:740
        'deposer_fichier_csv_ici' => 'Déposer le fichier CSV ici', // user.php:749
        'cliquer_selectionner' => 'ou cliquer pour sélectionner', // user.php:750
        'analyse_cours' => 'Analyse en cours…', // user.php:757
        'toutes_mes_notes' => 'Toutes mes notes', // user.php:772
        'films_series_criteres_reponses_plu' => 'Films et séries, avec vos critères, vos réponses « plu / déplu » et l\'ADN de la communauté (CSV).', // user.php:773
        'sequencage_adn' => 'SÉQUENÇAGE ADN', // user.php:781
        'films_exclus_algo' => 'Films exclus de l\'algo', // user.php:785
        'remet_jeu_films_avez_rejetes_depuis' => 'Remet en jeu les films que vous avez rejetés (✕) depuis vos recommandations.', // user.php:786
        'reinitialiser' => 'RÉINITIALISER', // user.php:788, user.php:795
        'series_exclues_algo' => 'Séries exclues de l\'algo', // user.php:792
        'remet_jeu_series_avez_rejetees' => 'Remet en jeu les séries que vous avez rejetées (✕) depuis vos recommandations.', // user.php:793
        'aucun_lien_tisse_instant' => 'Aucun lien tissé pour l\'instant.', // user.php:823
        'message' => 'Message', // user.php:833
        'retirer_lien' => 'Retirer ce lien ?', // user.php:844
        'merci_fournir_fichier_csv' => 'Merci de fournir un fichier .csv.', // user.php:895
        'analyse_cours_peut_prendre_1_2_min' => 'Analyse en cours… (peut prendre 1-2 min selon la taille)', // user.php:900
        'import_termine' => '� Import {fmt} terminé', // user.php:917
        'films_importes' => '📥 <strong>{imported}</strong> films importés', // user.php:918
        'ignores_non_films' => '⏭ {skipped} ignorés (non-films)', // user.php:919
        'introuvables_tmdb' => '❓ {not_found} introuvables sur TMDB', // user.php:920
        'films_sont_marques_comme_vus_mais' => 'Ces films sont marqués comme vus mais {strong}ne génèrent pas d\'ADN{/strong}.<br> Notez vos films préférés via leur fiche pour construire votre séquence.', // user.php:922
        'erreur_reseau_delai_depasse' => '❌ Erreur réseau ou délai dépassé.', // user.php:929
        'remis_jeu' => '✓ {reset} remis en jeu', // assets/js/user.js:24
        'rien_reinitialiser' => '✓ Rien à réinitialiser', // assets/js/user.js:24
        'pseudo_requis' => 'Pseudo requis.', // assets/js/user.js:90
        'aucune_description_fournie' => 'Aucune description fournie.', // assets/js/user.js:109
        'impossible_sauvegarder' => 'Impossible de sauvegarder.', // assets/js/user.js:139, assets/js/user.js:255
        'prix_inconnu' => 'Prix inconnu', // assets/js/user.js:177
        'ajouter' => 'Ajouter', // assets/js/user.js:200, assets/js/user.js:226
        'aucune_plateforme_trouvee' => 'Aucune plateforme trouvée.', // assets/js/user.js:204
        'pseudo_peut_etre_vide' => 'Le pseudo ne peut pas être vide.', // api/api_update_profile.php:25
        'profil_introuvable' => 'Profil introuvable.', // api/api_update_profile.php:33
        'avatar_invalide_trop_lourd_max_8_mo' => 'Avatar invalide ou trop lourd (max 8 Mo).', // api/api_update_profile.php:82
        'format_image_non_reconnu' => 'Format d\'image non reconnu.', // api/api_update_profile.php:87
        'aucun_fichier_recu' => 'Aucun fichier reçu', // api/api_import_csv.php:24
        'impossible_lire_fichier' => 'Impossible de lire le fichier', // api/api_import_csv.php:30
        'fichier_csv_vide_invalide' => 'Fichier CSV vide ou invalide', // api/api_import_csv.php:37
        'prix_invalide' => 'Prix invalide', // api/api_update_platform_price.php:51
        'format_invalide' => 'Format invalide', // api/api_update_platforms.php:23
        'adn_insuffisant_notez_plus_films' => 'ADN insuffisant — notez plus de films.', // api/api_renta_recommend.php:29
        'methode_non_autorisee' => 'Méthode non autorisée', // api/api_anonymize.php:21
    ],

    // ====================================================================================================
    // Collection (collection.php) : 11 textes
    // ====================================================================================================
    'collection' => [
        'ma_collection' => 'Ma Collection', // collection.php:21
        'archives_de' => 'Archives de ', // collection.php:21
        'retrouvez_historique_coups_cur' => 'Retrouvez votre historique et vos coups de cœur.', // collection.php:22
        'exploration_registre' => 'Exploration du registre de ', // collection.php:22
        'filtrer_collection' => 'Filtrer cette collection...', // collection.php:134
        'likes' => '❤️ Likés', // collection.php:139
        'vus' => '✓ Vus', // collection.php:140
        'tout' => 'Tout', // collection.php:148
        'films' => '🎬 Films', // collection.php:149
        'series' => '📺 Séries', // collection.php:150
        'aucun_contenu_dans_categorie_moment' => 'Aucun contenu dans cette catégorie pour le moment.', // collection.php:156
    ],

    // ====================================================================================================
    // Communauté (communaute.php) : 26 textes
    // ====================================================================================================
    'communaute' => [
        'titre_onglet_communaute' => 'Communauté · ADN Movie', // communaute.php:169, communaute.php:174
        'decouvrez_specimens_plus_actifs' => 'Découvrez les spécimens les plus actifs de la communauté ADN Movie.', // communaute.php:175
        'rechercher_specimen_pseudo' => 'Rechercher un spécimen par pseudo…', // communaute.php:191
        'specimens_plus_actifs' => 'Spécimens les plus actifs', // communaute.php:195
        'resonances_adn' => 'RÉSONANCES ADN', // communaute.php:201
        'sequences_genomiques_presentent' => 'Ces séquences génomiques présentent une convergence supérieure à 80% avec la tienne. Un accord bilatéral est requis pour lever l\'anonymat.', // communaute.php:202
        'genomes_ayant_meme_adn_film' => 'Génomes ayant le même ADN de film', // communaute.php:205
        'lien_genomique_tisse_resonance' => 'Lien génomique tissé · {x}% de résonance', // communaute.php:219, communaute.php:264
        'genome_inconnu' => 'GÉNOME_INCONNU', // communaute.php:226, communaute.php:271
        'resonance_genomique' => '{x}% de résonance génomique', // communaute.php:227, communaute.php:272
        'resonance_adn_etablie' => 'Résonance ADN établie', // communaute.php:235, communaute.php:280, assets/js/communaute.js:178
        'annuler_synchronisation' => 'Annuler la synchronisation', // communaute.php:237, communaute.php:282, assets/js/communaute.js:204 (+2)
        'valider_synchronisation' => 'Valider la synchronisation', // communaute.php:239, communaute.php:284
        'synchroniser_adn' => 'Synchroniser les ADN', // communaute.php:241, communaute.php:286, assets/js/communaute.js:204 (+2)
        'genomes_ayant_meme_adn_serie' => 'Génomes ayant le même ADN de série', // communaute.php:250
        'archives_pensees' => 'Archives de pensées', // assets/js/communaute.js:47
        'accepter' => 'Accepter', // assets/js/communaute.js:60
        'lien_etabli' => 'Lien établi ✓', // assets/js/communaute.js:61
        'aucun_specimen_actif' => 'Aucun spécimen actif.', // assets/js/communaute.js:82
        'aucun_specimen_trouve' => 'Aucun spécimen trouvé.', // assets/js/communaute.js:110
        'resultats' => 'Résultats', // assets/js/communaute.js:114
        'reessayer' => 'Réessayer', // assets/js/communaute.js:144
        'lien_genomique_tisse_resonance_2' => 'Lien génomique tissé · {pct}% de résonance', // assets/js/communaute.js:173
        'un_specimen' => 'Un spécimen', // api/api_dna_match.php:50
        'action_invalide' => 'Action invalide', // api/api_dna_match.php:87
        'utilisateur_introuvable' => 'Utilisateur introuvable', // api/api_friends.php:34
    ],

    // ====================================================================================================
    // Archives, liste (archives.php) : 7 textes
    // ====================================================================================================
    'archives' => [
        'titre_onglet_archives' => 'Archives · ADN Movie', // archives.php:39, archives.php:51
        'listes_critiques_guides_cinema' => 'Listes, critiques et guides cinéma rédigés par la communauté ADN Movie. Découvrez les meilleures sélections et analyses de films.', // archives.php:43
        'titre_onglet_archives_listes_critiques_cinema' => 'Archives · Listes & Critiques Cinéma — ADN Movie', // archives.php:46
        'listes_critiques_guides_cinema_2' => 'Listes, critiques et guides cinéma rédigés par la communauté ADN Movie.', // archives.php:47
        'listes_critiques_guides_cinema_3' => 'Listes, critiques et guides cinéma de la communauté ADN Movie.', // archives.php:52
        'creer' => '+ Créer', // archives.php:68
        'aucun_contenu_moment_soyez_premier' => 'Aucun contenu pour le moment. Soyez le premier à publier.', // archives.php:74
    ],

    // ====================================================================================================
    // Archive, lecture (content.php) : 10 textes
    // ====================================================================================================
    'archive' => [
        'contenu_prive' => '🔒 Ce contenu est privé.', // content.php:37
        'archive' => 'Archive #{content}', // content.php:106
        'modifie_le' => '· modifié le {content}', // content.php:123
        'modifier' => '✏️ Modifier', // content.php:138
        'supprimer' => 'Supprimer', // content.php:144
        'selection_film' => 'SÉLECTION · {items} FILM{items2}', // content.php:158
        'aucune_reaction_enregistree' => 'Aucune réaction enregistrée.', // assets/js/content.js:10
        'reponse_a' => 'Réponse à @{username}', // assets/js/content.js:47
        'purger_commentaire' => 'Purger ce commentaire ?', // assets/js/content.js:61
        'supprimer_definitivement_contenu' => 'Supprimer définitivement ce contenu ?', // assets/js/content.js:74
    ],

    // ====================================================================================================
    // Archive, écriture (content-edit.php) : 21 textes
    // ====================================================================================================
    'archive_edition' => [
        'nouveau_contenu' => 'Nouveau contenu', // content-edit.php:35
        'critique' => 'Critique', // content-edit.php:73
        'liste' => 'Liste', // content-edit.php:75
        'guide' => 'Guide', // content-edit.php:79
        'titre' => 'Titre', // content-edit.php:84
        'mon_titre' => 'Mon titre…', // content-edit.php:86
        'texte' => 'Texte', // content-edit.php:93
        'ecrire' => 'Écrire', // content-edit.php:97
        'apercu' => 'Aperçu', // content-edit.php:101
        'ecrivez_texte_slug_citer_archive_id' => 'Écrivez votre texte… #slug pour citer une archive, /id ou //id pour un film/série (carte), @pseudo pour un utilisateur. Tableaux : | Col1 | Col2 |', // content-edit.php:109
        'gras_italique_titre_citation_liste' => '**gras** · *italique* · `code` · # Titre · > citation · - liste · | tableau |', // content-edit.php:111
        'films_liste' => 'Films de la liste', // content-edit.php:125
        'rechercher_film_ajouter' => 'Rechercher un film à ajouter…', // content-edit.php:127
        'commentaire_optionnel' => 'Commentaire optionnel…', // content-edit.php:138, assets/js/content-edit.js:91
        'visible_publiquement' => 'Visible publiquement', // content-edit.php:151
        'publier' => 'Publier', // content-edit.php:154
        'rien_afficher' => 'Rien à afficher.', // assets/js/content-edit.js:24
        'rendu_cours' => 'Rendu en cours…', // assets/js/content-edit.js:29
        'vide' => 'Vide.', // assets/js/content-edit.js:35
        'titre_obligatoire' => 'Le titre est obligatoire.', // assets/js/content-edit.js:109
        'erreur_lors_sauvegarde' => 'Erreur lors de la sauvegarde.', // assets/js/content-edit.js:133
    ],

    // ====================================================================================================
    // Commentaires et réactions : 10 textes
    // ====================================================================================================
    'commentaires' => [
        'archives_pensees' => 'ARCHIVES DE PENSÉES', // components/comment.php:182
        'partagez_analyse_film_archive' => 'Partagez votre analyse… (!# film, !## archive, @ mention)', // components/comment.php:207
        'transmettre' => 'Transmettre', // components/comment.php:217, components/comment.php:261
        'reactions' => 'RÉACTIONS', // components/comment.php:238
        'partagez_reaction_film_archive' => 'Partagez votre réaction… (!# film, !## archive, @ mention)', // components/comment.php:253
        'charger_plus' => 'Charger plus', // components/comment.php:269
        'session_expiree_veuillez_reconnecter' => 'Session expirée. Veuillez vous reconnecter.', // api/api_post_comment.php:12
        'id_invalide' => 'ID invalide.', // api/api_delete_comment.php:19
        'donnees_manquantes' => 'Données manquantes', // api/api_content_comments.php:98
        'contenu_introuvable' => 'Contenu introuvable', // api/api_content_comments.php:102
    ],

    // ====================================================================================================
    // Bouton Signaler : 11 textes
    // ====================================================================================================
    'signalement' => [
        'signaler_contenu' => 'Signaler ce contenu', // components/signal-btn.php:18
        'signaler' => 'Signaler', // components/signal-btn.php:19
        'signaler_contenu_2' => 'Signaler un contenu', // components/signal-btn.php:46
        'contenu_inapproprie_offensant' => 'Contenu inapproprié / offensant', // components/signal-btn.php:52, api/api_signal.php:38
        'spam_hors_sujet' => 'Spam ou hors-sujet', // components/signal-btn.php:53, api/api_signal.php:39
        'informations_incorrectes' => 'Informations incorrectes', // components/signal-btn.php:54, api/api_signal.php:40
        'autre' => 'Autre', // components/signal-btn.php:55, api/api_signal.php:41, api/api_signal.php:47
        'signalement_transmis' => 'Signalement transmis.', // components/signal-btn.php:78
        'moderateurs_vont_examiner_contenu' => 'Les modérateurs vont examiner ce contenu.', // components/signal-btn.php:79
        'operateur' => 'Opérateur', // api/api_signal.php:45
        'erreur_serveur' => 'Erreur serveur', // api/api_signal.php:64
    ],

    // ====================================================================================================
    // Messages privés (chat.php) : 9 textes
    // ====================================================================================================
    'messages' => [
        'titre_onglet_messages' => 'Messages · ADN Movie', // chat.php:38
        'aucune_conversation_moment' => 'Aucune conversation pour le moment.', // chat.php:60
        'voir_profil' => 'Voir le profil', // chat.php:95
        'ecrire_message' => 'Écrire un message…', // chat.php:118
        'selectionnez_conversation' => 'Sélectionnez une conversation', // chat.php:128
        'choisissez_lien_dans_liste_commencer' => 'Choisissez un lien dans la liste pour commencer à écrire.', // chat.php:129
        'aucun_message_dites_bonjour' => 'Aucun message. Dites bonjour !', // assets/js/chat_dm.js:47
        'devez_etre_amis_envoyer_message' => 'Vous devez être amis pour envoyer un message', // api/api_dm_post.php:38
        'envoye_message' => '{name} vous a envoyé un message', // api/api_dm_post.php:60
    ],

    // ====================================================================================================
    // Séances, liste (rooms.php) : 9 textes
    // ====================================================================================================
    'seances' => [
        'erreur_specimen_introuvable' => 'Erreur : Spécimen introuvable.', // rooms.php:17
        'titre_onglet_mes_seances' => 'Mes Séances · ADN Movie', // rooms.php:28
        'salon' => 'Code salon', // rooms.php:54
        'creer_salon' => 'Créer un salon', // rooms.php:57
        'aucune_seance_active_creez_utilisez' => 'Aucune séance active. Créez-en une ou utilisez un code d\'invitation.', // rooms.php:70
        'seances_publiques' => 'Séances publiques', // rooms.php:75
        'heberge_par' => '{strong} {room} {/strong} · Hébergé par', // components/room-card.php:19
        'public' => 'Public', // components/room-card.php:20
        'prive' => 'Privé', // components/room-card.php:20
    ],

    // ====================================================================================================
    // Séance de groupe (session.php) : 53 textes
    // ====================================================================================================
    'seance' => [
        'titre_onglet' => '{room} · ADN Movie', // session.php:60
        'seance_publique' => 'Séance Publique', // session.php:88
        'seance_privee' => 'Séance Privée', // session.php:88
        'texte' => 'Code : {roomId}', // session.php:90
        'ajouter_description' => 'Ajouter une description…', // session.php:94, session.php:259
        'participant' => '{memberCount} participant{memberCount2}', // session.php:110
        'creer_evenement' => 'Créer un évènement', // session.php:121
        'manager' => 'Manager', // session.php:122
        'scrutin' => 'Scrutin', // session.php:134, assets/js/session.js:38
        'transmission' => 'Transmission', // session.php:135
        'films_vote' => 'FILMS AU VOTE', // session.php:145
        'proposer_film' => 'Proposer un film...', // session.php:148
        'recents' => 'RÉCENTS', // session.php:153
        'aucun_film_propose_moment' => 'Aucun film proposé pour le moment...', // session.php:161
        'flux_communication' => 'Flux de communication', // session.php:182
        'message_mention' => 'Message… (@ mention)', // session.php:197
        'adn_groupe' => 'ADN GROUPÉ', // session.php:209
        'calcul_cours' => 'Calcul en cours...', // session.php:212, session.php:223
        'adn_groupe_2' => 'ADN Groupé', // session.php:221
        'donnees_adn_insuffisantes' => 'Données ADN insuffisantes.', // assets/js/session.js:16
        'aucun_film_disponible' => 'Aucun film disponible.', // assets/js/session.js:26
        'meilleure_correspondance_vote' => 'Meilleure correspondance au vote', // assets/js/session.js:39
        'catalogue' => 'Catalogue', // assets/js/session.js:40
        'meilleure_correspondance_catalogue' => 'Meilleure correspondance catalogue', // assets/js/session.js:41
        'retirer_film_scrutin' => 'Retirer ce film du scrutin ?', // assets/js/sessions.js:6
        'veuillez_saisir_seance_valide' => 'Veuillez saisir un code de séance valide.', // assets/js/sessions.js:27
        'invalide_acces_refuse' => 'Code invalide ou accès refusé.', // assets/js/sessions.js:40
        'votes' => '{title} ({votes} votes)', // assets/js/sessions.js:92
        'creer_evenement_2' => 'CRÉER UN ÉVÈNEMENT', // assets/js/sessions.js:98
        'date_heure' => 'DATE & HEURE', // assets/js/sessions.js:106
        'chez_marc' => 'Chez Marc...', // assets/js/sessions.js:114
        'lancer_invitation' => 'Lancer l\'invitation', // assets/js/sessions.js:117
        'exclure' => 'Exclure', // assets/js/sessions.js:177
        'bannir' => 'Bannir', // assets/js/sessions.js:178
        'gerer_seance' => 'GÉRER LA SÉANCE', // assets/js/sessions.js:189
        'etes_actuellement_seul_specimen' => 'Vous êtes actuellement le seul spécimen de cette séance.', // assets/js/sessions.js:191
        'cloturer_definitivement_seance' => 'Clôturer définitivement la séance', // assets/js/sessions.js:194
        'etes_certain_vouloir_exclure' => 'Êtes-vous certain de vouloir exclure ce spécimen ?', // assets/js/sessions.js:207
        'bannir_specimen_lui_interdira' => 'Bannir ce spécimen lui interdira de revenir. Confirmer ?', // assets/js/sessions.js:208
        'attention_cloturer_seance' => 'ATTENTION : Clôturer la séance est irréversible. Tout le monde sera expulsé. Continuer ?', // assets/js/sessions.js:209
        'supprimer_cet_evenement' => 'Supprimer cet événement définitivement ?', // assets/js/sessions.js:254
        'titre_inconnu' => 'Titre inconnu', // assets/js/sessions.js:316
        'aucun_resultat_trouve' => 'Aucun résultat trouvé.', // assets/js/sessions.js:335
        'ma_seance' => 'Ma Séance', // api/api_room_manage.php:28
        'room_introuvable' => 'Room introuvable', // api/api_room_manage.php:39
        'acces_refuse_utilisateur_banni' => 'Accès refusé ou utilisateur banni.', // api/api_room_manage.php:50
        'film_invalide' => 'Film invalide', // api/api_room_manage.php:56
        'film_introuvable' => 'Film introuvable', // api/api_room_manage.php:65
        'deja_propose' => 'Déjà proposé', // api/api_room_manage.php:68
        'evenement_introuvable' => 'Événement introuvable', // api/api_room_manage.php:131
        'id_evenement_manquant' => 'ID événement manquant', // api/api_room_manage.php:147, api/api_room_manage.php:163
        'seance_introuvable' => 'Séance introuvable', // api/api_group_adn.php:31
        'aucun_specimen_encore_note_films' => 'Aucun spécimen n\'a encore noté de films.', // api/api_group_adn.php:72
    ],

    // ====================================================================================================
    // Évènement de séance (event.php) : 27 textes
    // ====================================================================================================
    'evenement' => [
        'evenement' => 'Événement', // event.php:24, event.php:113
        'projection_de' => 'Projection de ', // event.php:25, event.php:114
        'titre_onglet' => '· ADN Movie', // event.php:37
        'lieu' => ' Lieu : ', // event.php:118
        'retour_seance' => '← Retour à la séance', // event.php:160
        'projection' => 'Projection', // event.php:168
        'seance' => 'Séance', // event.php:169, components/event-card.php:31, api/api_export_cal.php:33
        'vous_participez' => 'VOUS PARTICIPEZ ✓', // event.php:175
        'participer' => 'PARTICIPER ?', // event.php:175
        'se_desister' => 'Se désister', // event.php:177
        'ajouter_calendrier' => 'Ajouter au calendrier', // event.php:183
        'telecharger_ics' => 'Télécharger .ics', // event.php:186
        'lieu_2' => 'Lieu', // event.php:193
        'lien_salon' => 'Lien du salon', // event.php:195
        'gestion_hote' => 'Gestion Hôte', // event.php:216
        'supprimer_evenement' => 'Supprimer l\'évènement', // event.php:219
        'modifier_evenement' => 'Modifier l\'évènement', // event.php:229
        'heure' => 'Heure', // event.php:234
        'lieu_lien' => 'Lieu / Lien', // event.php:235
        'a_heure' => 'à', // event.php:172
        'participants' => 'Participants', // components/event-card.php:55
        'id_evenement_manquant' => 'ID événement manquant.', // api/api_export_cal.php:15
        'evenement_introuvable' => 'Événement introuvable.', // api/api_export_cal.php:25
        'non_defini' => 'Non défini', // api/api_export_cal.php:34
        'soiree_cine' => 'Soirée ciné : ', // api/api_export_cal.php:38
        'seance_cine_organisee_via_adn_movie' => 'Séance ciné organisée via ADN Movie.', // api/api_export_cal.php:46
        'film' => 'Film : ', // api/api_export_cal.php:47
        'lien' => 'Lien : ', // api/api_export_cal.php:57
    ],

    // ====================================================================================================
    // Carte à partager (share-card.php) : 98 textes
    // ====================================================================================================
    'carte_partage' => [
        'sequence_introuvable' => 'Séquence introuvable.', // share-card.php:86
        'esprit_cherche_sens_autres_voient' => 'Un esprit qui cherche le sens là où les autres voient le chaos.', // share-card.php:126, share-card-frame.php:75
        'clarte_narrative_comme_condition' => 'La clarté narrative comme condition du plaisir cinématographique.', // share-card.php:127, share-card-frame.php:75
        'cinema_comme_rituel_rassurant' => 'Le cinéma comme rituel rassurant, la surprise n\'est pas bienvenue.', // share-card.php:128, share-card-frame.php:76
        'cinema_comme_experience_emotionnelle' => 'Le cinéma comme expérience émotionnelle totale.', // share-card.php:129, share-card-frame.php:76
        'spectateur_veut_etre_traverse' => 'Un spectateur qui veut être traversé, pas simplement distrait.', // share-card.php:130, share-card-frame.php:77
        'cinema_comme_espace_contemplation' => 'Le cinéma comme espace de contemplation et de silence.', // share-card.php:131, share-card-frame.php:77
        'attire_zones_inconfort_seul_ecran' => 'Attiré par les zones d\'inconfort que seul l\'écran peut créer.', // share-card.php:132, share-card-frame.php:78
        'cinema_comme_refuge_jamais_comme' => 'Le cinéma comme refuge, jamais comme épreuve.', // share-card.php:133, share-card-frame.php:78
        'forme_comme_langage_image_comme' => 'La forme comme langage, l\'image comme pensée visible.', // share-card.php:134, share-card-frame.php:79
        'reel_brut_filtre_ni_artifice' => 'Le réel brut, sans filtre ni artifice esthétique.', // share-card.php:135, share-card-frame.php:79
        'adrenaline_narrative_comme_seul' => 'L\'adrénaline narrative comme seul carburant.', // share-card.php:136, share-card-frame.php:80
        'temps_suspendu_lenteur_comme' => 'Le temps suspendu, la lenteur comme révélation.', // share-card.php:137, share-card-frame.php:80
        'voyageur_mondes_seul_ecran_peut' => 'Un voyageur des mondes que seul l\'écran peut ouvrir.', // share-card.php:138, share-card-frame.php:81
        'familier_comme_terrain_exploration' => 'Le familier comme terrain de l\'exploration universelle.', // share-card.php:139, share-card-frame.php:81
        'logique_interne_recit_comme' => 'La logique interne du récit comme fondement du plaisir.', // share-card.php:140, share-card-frame.php:82
        'irreel_assume_coherence_convention' => 'L\'irréel assumé, la cohérence n\'est qu\'une convention.', // share-card.php:141, share-card-frame.php:82
        'profil_stable' => 'PROFIL STABLE', // share-card.php:163, share-card-frame.php:97
        'en_evolution' => 'EN ÉVOLUTION', // share-card.php:163, share-card-frame.php:97
        'en_mutation' => 'EN MUTATION', // share-card.php:163, share-card-frame.php:97
        'trait_dominant' => 'TRAIT DOMINANT', // share-card.php:244, share-card.php:413, share-card-frame.php:176 (+1)
        'titre_onglet_carte' => 'Carte — {username} · ADN Movie', // share-card.php:258
        'retour_profil' => '← Retour au profil', // share-card.php:268
        'generer_carte' => 'Générer une carte', // share-card.php:269
        'story' => 'Story', // share-card.php:272, share-card.php:430
        'carre' => 'Carré', // share-card.php:273, share-card.php:431
        'iframe' => 'Iframe', // share-card.php:275
        'analyse' => '{totalRated} analyse{totalRated2}', // share-card.php:298, share-card.php:344, share-card.php:387 (+3)
        'depuis_le' => 'depuis le {memberSince}', // share-card.php:299, share-card.php:345, share-card.php:388 (+3)
        'plus_aime' => '❤ Plus aimé', // share-card.php:315, share-card.php:357, share-card.php:400 (+3)
        'moins_aime' => '☠ Moins aimé', // share-card.php:316, share-card.php:358, share-card.php:401 (+3)
        'format' => 'Format', // share-card.php:428
        'a_coller' => 'Code à coller', // share-card.php:434
        'copier_le' => 'Copier le code', // share-card.php:443, assets/js/share-card.js:50
        'collez_dans_importe_quelle_page_html' => 'Collez ce code dans n\'importe quelle page HTML.', // share-card.php:445
        'telecharger_png' => '↓ Télécharger le PNG', // share-card.php:449, assets/js/share-card.js:133
        'patienter_chargement_images_avant' => 'Patienter le chargement des images avant de télécharger.', // share-card.php:450
        'titre_onglet' => '{username} · ADN Movie', // share-card-frame.php:197
        'copie' => '✓ Copié', // assets/js/share-card.js:49
        'generation_2' => 'Génération…', // assets/js/share-card.js:90
        'chargement_images' => 'Chargement des images…', // assets/js/share-card.js:92
        'image_generee_succes' => '✓ Image générée avec succès.', // assets/js/share-card.js:125
        'erreur_lors_generation' => 'Erreur lors de la génération.', // assets/js/share-card.js:128
        'pret_cliquez_generer' => 'Prêt — cliquez pour générer.', // assets/js/share-card.js:141
        'sequence_adn_recapitulatif' => 'Séquence ADN · Récapitulatif', // components/share-card.php:22
        'dans_jour' => 'Dans {daysLeft} jour{daysLeft2}', // components/share-card.php:23
        'disponible_25' => 'Disponible le 25 {period}', // components/share-card.php:24
        'voir_mon_adn' => 'Voir mon ADN', // components/share-card.php:25
        'sequence_cours_initialisation' => 'Séquence en cours d\'initialisation', // components/share-card.php:64
        'profil_inclassifiable' => 'Profil inclassifiable', // components/share-card.php:65
        'refuse_cinema_demande_rien' => 'Refuse le cinéma qui ne demande rien', // components/share-card.php:69
        'puzzle_avant_plaisir' => 'Le puzzle avant le plaisir', // components/share-card.php:69
        'prefere_clarte' => 'Préfère la clarté', // components/share-card.php:70
        'mefiant_envers_obscurantisme' => 'Méfiant envers l\'obscurantisme', // components/share-card.php:70
        'aime_anticiper_chaque_retournement' => 'Aime anticiper chaque retournement', // components/share-card.php:71
        'confort_dans_structure' => 'Confort dans la structure', // components/share-card.php:71
        'allergique_recit_previsible' => 'Allergique au récit prévisible', // components/share-card.php:72
        'aime_etre_pris_surprise' => 'Aime être pris par surprise', // components/share-card.php:72
        'cinema_comme_experience_emotionnelle_2' => 'Le cinéma comme expérience émotionnelle totale', // components/share-card.php:73
        'cherche_etre_emu' => 'Cherche à être ému', // components/share-card.php:73
        'observe_impliquer' => 'Observe sans s\'impliquer', // components/share-card.php:74
        'garde_distances' => 'Garde ses distances', // components/share-card.php:74
        'inconfort_comme_critere' => 'L\'inconfort comme critère', // components/share-card.php:75
        'attire_cinema_derange' => 'Attire le cinéma qui dérange', // components/share-card.php:75
        'cinema_comme_refuge' => 'Le cinéma comme refuge', // components/share-card.php:76
        'cherche_reconfort' => 'Cherche le réconfort', // components/share-card.php:76
        'voit_chaque_plan_comme_peinture' => 'Voit chaque plan comme une peinture', // components/share-card.php:77
        'esthetique_abord' => 'L\'esthétique d\'abord', // components/share-card.php:77
        'verite_brute_avant_tout' => 'La vérité brute avant tout', // components/share-card.php:78
        'mefiant_envers_films_trop_beaux' => 'Méfiant envers les films trop beaux', // components/share-card.php:78
        'veut_etre_tenu_haleine' => 'Veut être tenu en haleine', // components/share-card.php:79
        'rythme_prime' => 'Le rythme prime', // components/share-card.php:79
        'apprecie_lenteur' => 'Apprécie la lenteur', // components/share-card.php:80
        'temps_suspendu_comme_plaisir' => 'Le temps suspendu comme plaisir', // components/share-card.php:80
        'cinema_comme_passeport' => 'Le cinéma comme passeport', // components/share-card.php:81
        'cherche_fuir_dans_chaque_film' => 'Cherche à fuir dans chaque film', // components/share-card.php:81
        'prefere_familier' => 'Préfère le familier', // components/share-card.php:82
        'reste_ancre_dans_reel' => 'Reste ancré dans le réel', // components/share-card.php:82
        'exige_vraisemblance' => 'Exige la vraisemblance', // components/share-card.php:83
        'incoherence_sort_film' => 'L\'incohérence le sort du film', // components/share-card.php:83
        'accepte_irreel_conditions' => 'Accepte l\'irréel sans conditions', // components/share-card.php:84
        'impossible_derange' => 'L\'impossible ne le dérange pas', // components/share-card.php:84
        'profil_singulier' => 'Profil singulier', // components/share-card.php:87
        'mutation_forte' => 'Mutation forte', // components/share-card.php:94
        'evolution_moderee' => 'Évolution modérée', // components/share-card.php:94
        'profil_stable_2' => 'Profil stable', // components/share-card.php:94
        'titre_onglet_sequence_adn' => '{username} · Séquence ADN · ADN Movie', // components/share-card.php:121
        'sequence_adn_recapitulatif_2' => 'Séquence ADN · Récapitulatif {periodLabel}', // components/share-card.php:137
        'mode_previsualisation_admin' => '⚡ Mode prévisualisation admin', // components/share-card.php:138
        'carre_1_1' => 'Carré 1:1', // components/share-card.php:141
        'story_9_16' => 'Story 9:16', // components/share-card.php:142
        'film_mois' => '{moviesCount} film{moviesCount2} ce mois', // components/share-card.php:165
        'aime' => '❤ Aimé', // components/share-card.php:178
        'deteste' => '✕ Détesté', // components/share-card.php:187
        'trait_dominant_2' => 'Trait dominant', // components/share-card.php:202
        'telecharger_ma_sequence' => 'Télécharger ma séquence', // components/share-card.php:242, components/share-card.php:335
        'generation' => 'Génération...', // components/share-card.php:298
        'erreur' => 'Erreur : ', // components/share-card.php:332
    ],

    // ====================================================================================================
    // Soutenir le projet (soutenir.php) : 35 textes
    // ====================================================================================================
    'soutenir' => [
        'seq' => 'SÉQ', // soutenir.php:22
        'sequence_acceleree' => 'Séquence accélérée', // soutenir.php:22
        'sequence_complete_deux_fois_plus' => 'Ta séquence se complète deux fois plus vite : les mutagènes et les ports du laboratoire se débloquent plus tôt.', // soutenir.php:23
        'port_dore' => 'Port doré', // soutenir.php:24
        'port_plus_chaque_cote_helice_reserve' => 'Un port de plus de chaque côté de l\'hélice, réservé aux mutagènes Aurum.', // soutenir.php:25
        'renforce_autres_mutagenes_meme_cote' => 'Renforce les autres mutagènes du même côté : Surexpression, Mutation spontanée, Greffe de genre, Souche B et Entropie frappent plus fort.', // soutenir.php:27
        'mutation_tient_48_h_lieu_24_h' => 'Ta mutation tient 48 h au lieu de 24 h.', // soutenir.php:29
        'badge_symbiote' => 'Badge Symbiote', // soutenir.php:30
        'badge_dore_symbiote_cote_pseudo' => 'Un badge doré « Symbiote » à côté de ton pseudo, sur ton profil.', // soutenir.php:31
        'bientot' => 'BIENTÔT', // soutenir.php:32
        'helice_couleurs' => 'Hélice à tes couleurs', // soutenir.php:32
        'teinte_helice_rien_toi_visible' => 'Une teinte d\'hélice rien qu\'à toi, visible sur ton profil public.', // soutenir.php:33
        'titre_onglet_soutenir_projet' => 'Soutenir le projet - ADN Movie', // soutenir.php:40
        'soutenir_adn_movie' => 'Soutenir ADN Movie', // soutenir.php:45
        'projet_passionne_pub_petit_merci' => 'Un projet passionné, sans pub. Un petit merci pour celles et ceux qui le soutiennent.', // soutenir.php:46
        'soutenir_projet' => 'SOUTENIR LE PROJET', // soutenir.php:97
        'adn_movie_projet_passionne_pub' => 'ADN Movie est un projet passionné, sans pub et sans abonnement. Le faire tourner a un petit coût (serveur, données), alors si tu as envie de donner un coup de main, c\'est possible.', // soutenir.php:98
        'rien_obligatoire_tout_site_reste' => 'Rien n\'est obligatoire : tout le site reste ouvert à tous, que tu soutiennes ou non. C\'est juste notre façon de dire merci à celles et ceux qui le font. En biologie, la symbiose, c\'est quand deux organismes s\'aident l\'un l\'autre : celles et ceux qui soutiennent ADN Movie deviennent des {strong}Symbiotes{/strong}.', // soutenir.php:99
        'es_deja_symbiote_merci_vraiment' => 'Tu es déjà Symbiote. Merci, vraiment.', // soutenir.php:102
        'petit_cadeau_symbiotes' => 'Un petit cadeau pour les Symbiotes', // soutenir.php:105
        'comment_faire' => 'Comment faire', // soutenir.php:119
        'soutien_passe_ko_fi_montant_veux' => 'Le soutien passe par Ko-fi, du montant que tu veux. <strong>Écris ton pseudo ADN Movie dans le message</strong> (ou utilise la même adresse e-mail que ton compte) : ton statut Symbiote s\'active tout seul.', // soutenir.php:121
        'ton_pseudo' => 'Ton pseudo : {strong}{currentUser}{/strong}', // soutenir.php:124
        'encore_compte_cree_abord_puisse' => 'Pas encore de compte ? {a}Crée-le d\'abord{/a}, pour qu\'on puisse te reconnaître.', // soutenir.php:126
        'soutenir_ko_fi' => 'Soutenir sur Ko-fi', // soutenir.php:129, soutenir.php:161
        'ouvrir_ko_fi_dans_nouvel_onglet' => 'ou ouvrir Ko-fi dans un nouvel onglet', // soutenir.php:130
        'souci_statut_active_envoie_ticket' => 'Un souci, ou ton statut ne s\'est pas activé ? {a}Envoie-nous un ticket{/a}, on s\'en occupe. Et si tu préfères simplement noter des films et en parler autour de toi, c\'est déjà un très beau soutien.', // soutenir.php:136
        'soutenir_adn_movie_ko_fi' => 'Soutenir ADN Movie sur Ko-fi', // soutenir.php:156
        'fermer_ko_fi' => 'Fermer Ko-fi', // soutenir.php:161
        'soutien_ko_fi_traiter' => 'Soutien Ko-fi à traiter : ', // functions/kofi.php:123
        'paiement_introuvable' => 'Paiement introuvable.', // functions/kofi.php:140
        'paiement_deja_traite' => 'Ce paiement est déjà traité.', // functions/kofi.php:141
        'plusieurs_specimens_portent_pseudo' => 'Plusieurs Spécimens portent ce pseudo.', // functions/kofi.php:147
        'specimen_introuvable' => 'Spécimen introuvable.', // functions/kofi.php:147
        'merci_soutien_es_maintenant_symbiote' => 'Merci pour ton soutien ! Tu es maintenant Symbiote.', // functions/kofi.php:157
    ],

    // ====================================================================================================
    // Envoyer un ticket (report.php) : 13 textes
    // ====================================================================================================
    'ticket' => [
        'titre_trop_court_5_caracteres' => '❌ Le titre est trop court (5 caractères minimum).', // report.php:30
        'bug_report_transmis_merci_aider' => '✅ Bug report transmis. Merci de nous aider à améliorer le système !', // report.php:47
        'suggestion_envoyee_sera_etudiee' => '✅ Suggestion envoyée. Elle sera étudiée par l\'équipe !', // report.php:48
        'titre_onglet_rapport_systeme' => 'Rapport système · ADN Movie', // report.php:56
        'transmettez_donnees_protocole' => 'Transmettez vos données au protocole. Émetteur :', // report.php:79
        'bug_report' => '🐞 BUG REPORT', // report.php:86
        'feature_request' => '💡 FEATURE REQUEST', // report.php:88
        'titre_bug' => 'TITRE DU BUG', // report.php:104
        'decrivez_bug_passe_dans_quelles' => 'Décrivez le bug : que se passe-t-il ? Dans quelles conditions ? Sur quel appareil / navigateur ?', // report.php:114
        'signaler_bug' => '🐞 SIGNALER LE BUG', // report.php:119
        'titre_suggestion' => 'TITRE DE LA SUGGESTION', // report.php:129
        'decrivez_idee_detail_pourquoi_serait' => 'Décrivez votre idée en détail. Pourquoi serait-elle utile ?', // report.php:139
        'soumettre_suggestion' => '💡 SOUMETTRE LA SUGGESTION', // report.php:143
    ],

    // ====================================================================================================
    // Notifications et push : 23 textes
    // ====================================================================================================
    'notifications' => [
        'vous_a_mentionne' => '{fromUsername} vous a mentionné', // functions/notifications_logic.php:32
        'nouveau_message_dans_seance' => 'Nouveau message dans votre séance', // functions/notifications_logic.php:66
        'un_film' => 'un film', // functions/notifications_logic.php:94, functions/notifications_logic.php:278
        'une_serie' => 'une série', // functions/notifications_logic.php:96, functions/notifications_logic.php:278
        'une_saison' => 'une saison', // functions/notifications_logic.php:97
        'un_episode' => 'un épisode', // functions/notifications_logic.php:98
        'un_contenu' => 'un contenu', // functions/notifications_logic.php:99
        'mentionne_moderation' => '{fromUsername} a mentionné la modération', // functions/notifications_logic.php:125
        'nouvelle_analyse' => 'Nouvelle analyse sur « {movieTitle} »', // functions/notifications_logic.php:147
        'a_soumis_un' => '{reporterUsername} a soumis un {typeLabel} : {reportTitle}', // functions/notifications_logic.php:160
        'a_signale_un' => '{reporterUsername} a signalé un {label}', // functions/notifications_logic.php:180
        'souhaite_tisser_lien' => '{fromUsername} souhaite tisser un lien avec vous', // functions/notifications_logic.php:238
        'tisse_lien' => '{fromUsername} a tissé un lien avec vous', // functions/notifications_logic.php:251
        'un_specimen' => 'Un Spécimen', // functions/notifications_logic.php:281
        'note_dont_adn_resonne' => '{voterName} a noté {label} dont l\'ADN résonne à {pct}% avec le vôtre', // functions/notifications_logic.php:314
        'push_on' => '🔔 Push ON', // assets/js/push.js:55, assets/js/push.js:133
        'push_off' => '🔕 Push OFF', // assets/js/push.js:55, assets/js/push.js:107
        'desactiver_notifications_push' => 'Désactiver les notifications push', // assets/js/push.js:56, assets/js/push.js:134
        'activer_notifications_push' => 'Activer les notifications push', // assets/js/push.js:56, assets/js/push.js:108
        'notifications_push_sont_configurees' => 'Les notifications push ne sont pas configurées sur ce serveur.', // assets/js/push.js:71
        'a_l_instant' => 'À l\'instant', // api/api_notifications.php:71
        'votre_plateforme' => 'votre plateforme', // functions/series_logic.php:313
        'est_disponible_sur' => '« {title} » est disponible sur {providerName}', // functions/series_logic.php:314
    ],

    // ====================================================================================================
    // Badges : noms et descriptions : 66 textes
    // ====================================================================================================
    'badges' => [
        'pionnier' => 'Pionnier', // functions/badges.php:35
        'sujet_identifie_parmi_50_premiers' => 'Sujet identifié parmi les 50 premiers spécimens du réseau. Une souche originelle d\'une valeur inestimable.
Parmi les 50 premiers inscrits.', // functions/badges.php:36
        'identite_complete' => 'Identité Complète', // functions/badges.php:39
        'avatar_description_parametres_etes' => 'Avatar et description paramétrés. Vous n\'êtes plus une simple adresse IP anonyme.
Avoir téléversé votre propre avatar et rédigé votre description.', // functions/badges.php:40
        'hote_cluster' => 'Hôte du Cluster', // functions/badges.php:45
        'organisme_parasite_dominant_avez' => 'Organisme parasite dominant. Vous avez créé des nids de visionnage pour y attirer d\'autres congénères.
2 séances de visionnage créées.', // functions/badges.php:46
        'unite_sociale' => 'Unité Sociale', // functions/badges.php:49
        'instinct_gregaire_surdeveloppe_sujet' => 'Instinct grégaire surdéveloppé. Le sujet s\'épanouit au contact répété d\'autres colonies.
10 séances rejointes.', // functions/badges.php:50
        'passager_clandestin' => 'Passager Clandestin', // functions/badges.php:53
        'organisme_passif_survivez_dans' => 'Organisme passif. Vous survivez dans le groupe sans produire d\'énergie créative ni de retour synaptique.
Venir à une soirée sans avoir voté pour un film de la séance.', // functions/badges.php:54
        'influenceur' => 'Influenceur', // functions/badges.php:59
        'donnees_ont_influence_seances' => 'Vos données ont influencé les séances de visionnage du cluster. Leader d\'opinion détecté.
Avoir noté un film proposé dans l\'une de vos séances.', // functions/badges.php:60
        'anticonformiste' => 'Anticonformiste', // functions/badges.php:63
        'reponse_immunitaire_violente_face' => 'Réponse immunitaire violente face à la norme. Le sujet ne s\'alimente que d\'œuvres provoquant la division.
5 films aimés à fort indice de polarisation (> 1.5).', // functions/badges.php:64
        'maitre_consensus' => 'Maître du Consensus', // functions/badges.php:67
        'alignement_parfait_norme_algorithme' => 'Alignement parfait sur la norme. Votre algorithme de pensée s\'intègre sans friction.
5 films aimés à fort indice de consensus (< 0.5).', // functions/badges.php:68
        'resonance_parfaite' => 'Résonance Parfaite', // functions/badges.php:71
        'algorithme_predit_chacune_impulsions' => 'L\'algorithme a prédit chacune de vos impulsions nerveuses. Vous et la machine ne faites plus qu\'un seul système nerveux.
Avoir aimé une résonance affichée à 95 %.', // functions/badges.php:72
        'explorateur_failles' => 'Explorateur de Failles', // functions/badges.php:75
        'appetit_mutations_genetiques_etes' => 'Appétit pour les mutations génétiques. Vous vous êtes nourri d\'une donnée issue du Facteur Chaos.
Avoir noté une résonance issue de la sélection Chaos.', // functions/badges.php:76
        'sujet_eveille' => 'Sujet Éveillé', // functions/badges.php:81
        'ouverture_paupieres_fonctions' => 'Ouverture des paupières. Les fonctions vitales sont stables, le sujet commence à observer son environnement.
1 analyse effectuée.', // functions/badges.php:82
        'sequenceur_assidu' => 'Séquenceur Assidu', // functions/badges.php:85
        'metabolisme_accelere_conscience' => 'Le métabolisme s\'accélère. Une conscience rudimentaire commence à se former dans vos analyses.
25 analyses effectuées.', // functions/badges.php:86
        'archiviste' => 'Archiviste', // functions/badges.php:89
        'classification_cours_biais_cognitifs' => 'Classification en cours. Vos biais cognitifs deviennent statistiquement prévisibles.
50 analyses effectuées.', // functions/badges.php:90
        'grand_archiviste' => 'Grand Archiviste', // functions/badges.php:93
        'masse_critique_archives_validee' => 'Masse critique d\'archives validée. Votre empreinte profil est désormais indélébile.
100 analyses effectuées.', // functions/badges.php:94
        'maitre_donnees' => 'Maître des Données', // functions/badges.php:97
        'developpement_cerebral_hypertrophie' => 'Développement cérébral hypertrophié. Le sujet est devenu un centre nerveux de stockage.
150 analyses effectuées.', // functions/badges.php:98
        'memoire_vive' => 'Mémoire Vive', // functions/badges.php:101
        'capacite_absorption_visuelle' => 'Capacité d\'absorption visuelle terrifiante. Une fragmentation neuronale est inévitable à ce stade.
200 analyses effectuées.', // functions/badges.php:102
        'noctambule' => 'Noctambule', // functions/badges.php:107
        'predateur_nocturne_fonctions' => 'Prédateur nocturne. Vos fonctions cognitives n\'atteignent leur apogée qu\'une fois le soleil couché.
Plus de 50 % des analyses entre 22 h et 4 h (min. 10 analyses).', // functions/badges.php:108
        'chant_coq' => 'Au Chant du Coq', // functions/badges.php:111
        'metabolisme_matinal_recepteurs' => 'Métabolisme matinal. Vos récepteurs s\'activent avant l\'aube, quand le reste de la colonie dort encore.
Plus de 50 % des analyses entre 4 h et 9 h (min. 10 analyses).', // functions/badges.php:112
        'fantome_systeme' => 'Fantôme du Système', // functions/badges.php:115
        'longevite_exceptionnelle_sujet' => 'Longévité exceptionnelle. Ce sujet survit dans nos éprouvettes depuis plus de 6 mois sans aucun signe de rejet.
Compte de plus de 6 mois avec 10 analyses dans les 3 derniers mois.', // functions/badges.php:116
        'cinephile_hiver' => 'Cinéphile d\'Hiver', // functions/badges.php:119
        'hibernation_constatee_frenesie' => 'Pas d\'hibernation constatée. Une frénésie d\'analyse s\'empare du sujet dès que les températures chutent.
40 analyses au cours d\'un même hiver (déc., jan., fév.).', // functions/badges.php:120
        'cinephile_printemps' => 'Cinéphile de Printemps', // functions/badges.php:123
        'reveil_printanier_observe_eclosion' => 'Réveil printanier. On observe une éclosion massive de nouvelles données synaptiques dans vos registres.
40 analyses au cours d\'un même printemps (mar., avr., mai).', // functions/badges.php:124
        'cinephile_ete' => 'Cinéphile d\'Été', // functions/badges.php:127
        'resistance_chaleur_sujet_maintient' => 'Résistance à la chaleur. Le sujet maintient une activité intense malgré la surchauffe ambiante.
40 analyses au cours d\'un même été (juin, juil., août).', // functions/badges.php:128
        'cinephile_automne' => 'Cinéphile d\'Automne', // functions/badges.php:131
        'constitution_reserves_accumulez' => 'Constitution de réserves. Vous accumulez les archives avant la période de dormance cyclique.
40 analyses au cours d\'un même automne (sep., oct., nov.).', // functions/badges.php:132
        'obsession_structures_complexes_sujet' => 'Obsession pour les structures complexes. Le sujet ne s\'épanouit que lorsque son cerveau frôle la surchauffe.
Complexité ≥ 6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:139
        'besoin_sequences_simples_toute' => 'Besoin de séquences simples. Toute ambiguïté narrative est traitée comme une toxine par votre organisme.
Complexité ≤ −6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:143
        'besoin_predictibilite_tout_imprevu' => 'Besoin de prédictibilité. Tout imprévu est ressenti comme une erreur de codage génétique.
Prévisibilité ≥ 6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:147
        'instinct_traqueur_sujet_fascine' => 'Instinct de traqueur. Le sujet est fasciné par l\'incertitude et la résolution de mystères complexes.
Prévisibilité ≤ −6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:151
        'surcharge_emotionnelle_chronique' => 'Surcharge émotionnelle chronique. Vous absorbez la douleur et la joie des autres comme une éponge biologique.
Charge émotionnelle ≥ 6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:155
        'isolation_thermique_parfaite_systeme' => 'Isolation thermique parfaite. Votre système limbique semble être protégé par une couche de métal froid.
Charge émotionnelle ≤ −6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:159
        'addiction_stimuli_anxiogenes_glandes' => 'Addiction aux stimuli anxiogènes. Vos glandes surrénales semblent produire du cortisol en continu.
Malaise ≥ 6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:163
        'instinct_preservation_evitement' => 'Instinct de préservation. Évitement strict de tout pic d\'adrénaline pour maintenir un pouls stable.
Malaise ≤ −6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:167
        'hypertrophie_nerf_optique_sujet' => 'Hypertrophie du nerf optique. Le sujet pardonne toute carence narrative si la beauté du plan sature sa rétine.
Stylisation ≥ 6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:171
        'rejet_artifice_seule_structure_brute' => 'Rejet de l\'artifice. Seule la structure brute et la lumière naturelle parviennent à stimuler vos récepteurs.
Stylisation ≤ −6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:175
        'dependance_rythmes_cardiaques_eleves' => 'Dépendance aux rythmes cardiaques élevés. Votre métabolisme réclame des doses massives de tension.
Dynamique ≥ 6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:179
        'appreciation_cycles_lents_sujet' => 'Appréciation des cycles lents. Le sujet observe le temps s\'écouler.
Dynamique ≤ −6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:183
        'besoin_expansion_constant_sujet' => 'Besoin d\'expansion constant. Le sujet ne supporte pas le confinement et cherche sans cesse de nouveaux horizons.
Dépaysement ≥ 6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:187
        'sedentarite_securitaire_organisme' => 'Sédentarité sécuritaire. L\'organisme juge tout changement d\'environnement comme une menace potentielle.
Dépaysement ≤ −6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:191
        'besoin_vital_realisme_systeme_refuse' => 'Besoin vital de réalisme. Votre système refuse catégoriquement de quitter le plan physique.
Ancrage dans le réel ≥ 6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:195
        'tolerance_maximale_anomalies_gravite' => 'Tolérance maximale aux anomalies. La gravité est pour vous une variable facultative.
Ancrage dans le réel ≤ −6 sur au moins 10 notes de ce critère (films et séries).', // functions/badges.php:199
        'vision_trouble' => 'Vision Trouble', // functions/badges.php:204
        'exposition_repetee_radiations' => 'Exposition répétée aux radiations de l\'Anomalie. Vos capteurs visuels présentent des signes de corruption irréversibles.
3 visites de la page Anomalie.', // functions/badges.php:205
        'anomalie_detectee' => 'Anomalie Détectée', // functions/badges.php:208
        'signal_inconnu_traverse_interface' => 'Un signal inconnu a traversé l\'interface. Vous avez trouvé la fréquence interdite.
Code de corruption.', // functions/badges.php:209
    ],

    // ====================================================================================================
    // Les 8 critères (axes) de notation : 53 textes
    // ====================================================================================================
    'criteres' => [
        'complexite' => 'Complexité', // functions/criteria.php:28
        'complex' => 'Complex.', // functions/criteria.php:29
        'limpide' => 'Limpide', // functions/criteria.php:30
        'complexe' => 'Complexe', // functions/criteria.php:30
        'effort_demande_comprendre_histoire' => 'L\'effort demandé pour comprendre l\'histoire : récit limpide ou puzzle exigeant.', // functions/criteria.php:31
        'histoire_simple_suivre_complexe' => 'L\'histoire est-elle simple à suivre ou complexe ?', // functions/criteria.php:32
        'niveau_complexite_plu' => 'Ce niveau de complexité vous a-t-il plu ?', // functions/criteria.php:33
        'previsibilite' => 'Prévisibilité', // functions/criteria.php:36
        'previsib' => 'Prévisib.', // functions/criteria.php:36, functions/criteria.php:37
        'imprevisible' => 'Imprévisible', // functions/criteria.php:38
        'previsible' => 'Prévisible', // functions/criteria.php:38
        'part_surprise_retournements' => 'La part de surprise : retournements constants ou récit cousu de fil blanc.', // functions/criteria.php:39
        'peut_deviner_va_passer' => 'Peut-on deviner ce qui va se passer ?', // functions/criteria.php:40
        'niveau_previsibilite_plu' => 'Ce niveau de prévisibilité vous a-t-il plu ?', // functions/criteria.php:41
        'charge_emotionnelle' => 'Charge émotionnelle', // functions/criteria.php:44
        'distant' => 'Distant', // functions/criteria.php:46
        'bouleversant' => 'Bouleversant', // functions/criteria.php:46
        'force_emotions_mises_jeu_simple' => 'La force des émotions mises en jeu : de la simple mécanique des faits à l\'empathie profonde.', // functions/criteria.php:47
        'quel_point_emotions_sont_elles' => 'À quel point les émotions sont-elles fortes ?', // functions/criteria.php:48
        'niveau_emotion_plu' => 'Ce niveau d\'émotion vous a-t-il plu ?', // functions/criteria.php:49
        'malaise' => 'Malaise', // functions/criteria.php:52, functions/criteria.php:53
        'reconfortant' => 'Réconfortant', // functions/criteria.php:54
        'derangeant' => 'Dérangeant', // functions/criteria.php:54
        'degre_inconfort_cocon_rassurant' => 'Le degré d\'inconfort : un cocon rassurant ou une expérience abrasive.', // functions/criteria.php:55
        'plutot_reconfortant_derangeant' => 'Est-ce plutôt réconfortant ou dérangeant ?', // functions/criteria.php:56
        'niveau_malaise_plu' => 'Ce niveau de malaise vous a-t-il plu ?', // functions/criteria.php:57
        'stylisation' => 'Stylisation', // functions/criteria.php:60
        'stylise' => 'Stylisé', // functions/criteria.php:61
        'brut_naturaliste' => 'Brut / naturaliste', // functions/criteria.php:62
        'tres_stylise' => 'Très stylisé', // functions/criteria.php:62
        'degre_recherche_visuelle_capture' => 'Le degré de recherche visuelle : capture brute du réel ou composition travaillée.', // functions/criteria.php:63
        'image_brute_naturelle_tres_composee' => 'L\'image est-elle brute et naturelle, ou très composée ?', // functions/criteria.php:64
        'stylisation_plu' => 'Cette stylisation vous a-t-elle plu ?', // functions/criteria.php:65
        'dynamique' => 'Dynamique', // functions/criteria.php:68, functions/criteria.php:69
        'contemplatif' => 'Contemplatif', // functions/criteria.php:70
        'haletant' => 'Haletant', // functions/criteria.php:70
        'rythme_recit_contemplation_lente' => 'Le rythme du récit : contemplation lente ou cadence effrénée.', // functions/criteria.php:71
        'quel_rythme_recit' => 'Quel est le rythme du récit ?', // functions/criteria.php:72
        'rythme_plu' => 'Ce rythme vous a-t-il plu ?', // functions/criteria.php:73
        'depaysement' => 'Dépaysement', // functions/criteria.php:76
        'depays' => 'Dépays.', // functions/criteria.php:77
        'familier' => 'Familier', // functions/criteria.php:78
        'depaysant' => 'Dépaysant', // functions/criteria.php:78
        'capacite_transporter_ailleurs' => 'La capacité à transporter ailleurs : un univers familier ou une invitation au voyage.', // functions/criteria.php:79
        'quel_point_cela_emmene_ailleurs' => 'À quel point cela emmène-t-il ailleurs ?', // functions/criteria.php:80
        'niveau_depaysement_plu' => 'Ce niveau de dépaysement vous a-t-il plu ?', // functions/criteria.php:81
        'ancrage_dans_reel' => 'Ancrage dans le réel', // functions/criteria.php:84
        'ancrage_reel' => 'Ancrage réel', // functions/criteria.php:84
        'ancrage' => 'Ancrage', // functions/criteria.php:85
        'hors_reel' => 'Hors du réel', // functions/criteria.php:86
        'coherence_monde_reel_univers' => 'La cohérence avec le monde réel : univers imaginaire ou récit qui pourrait être vrai.', // functions/criteria.php:87
        'raconte_pourrait_arriver_dans_monde' => 'Ce qui est raconté pourrait-il arriver dans le monde réel ?', // functions/criteria.php:88
        'niveau_ancrage_dans_reel_plu' => 'Ce niveau d\'ancrage dans le réel vous a-t-il plu ?', // functions/criteria.php:89
    ],

    // ====================================================================================================
    // Autres messages renvoyés par le serveur : 6 textes
    // ====================================================================================================
    'messages_serveur' => [
        'reserve_vip' => 'Réservé aux VIP', // api/api_cw_dismiss.php:22, api/api_watch_progress.php:20
        'methode_non_supportee' => 'Méthode non supportée', // api/api_cw_dismiss.php:26, api/api_watch_progress.php:26
        'identifiant_manquant' => 'Identifiant manquant', // api/api_cw_dismiss.php:34
        'id_requis' => 'id requis.', // api/api_roadmap.php:63
        'id_manquant' => 'ID manquant', // api/api_watch_progress.php:37
        'origine_requete_non_autorisee' => 'Origine de la requête non autorisée.', // api/auth_helpers.php:67
    ],

    // ====================================================================================================
    // Mentions légales, confidentialité, cookies (legal.php) : 190 textes
    // ====================================================================================================
    'mentions_legales' => [
        'titre_onglet_mentions_legales' => 'Mentions légales · ADN Movie', // legal.php:18
        'cgu' => 'CGU', // legal.php:40
        'confidentialite_rgpd' => 'Confidentialité & RGPD', // legal.php:44
        'cookies' => 'Cookies', // legal.php:48
        'conditions_generales_utilisation' => 'Conditions Générales d\'Utilisation', // legal.php:57
        'derniere_mise_jour' => 'Dernière mise à jour : {lastUpdate}', // legal.php:58, legal.php:135, legal.php:328
        'date_maj_generale' => '4 mai 2026', // legal.php (CGU, confidentialité)
        'date_maj_cookies' => '18 décembre 2026', // legal.php (Cookies)
        'art_1_presentation_service' => 'Art. 1 — Présentation du service', // legal.php:61
        'adn_movie_accessible_adresse' => 'ADN Movie (accessible à l\'adresse <strong>adnmovie.fr</strong>) est une plateforme de découverte et de recommandation cinématographique éditée par <strong>Cédric Georgel</strong>, particulier domicilié à Strasbourg, France.', // legal.php:62
        'service_permet_utilisateurs_noter' => 'Le service permet à ses utilisateurs de noter des films selon plusieurs critères, de générer un profil cinématographique personnel (« ADN »), de recevoir des recommandations personnalisées et de partager des séances de visionnage avec d\'autres membres.', // legal.php:63
        'contact' => 'Contact : {a}{email}{/a}', // legal.php:64
        'art_2_acces_inscription' => 'Art. 2 — Accès et inscription', // legal.php:68
        'acces_service_conditionne_creation' => 'L\'accès au service est conditionné à la création d\'un compte via un fournisseur d\'identité tiers (Discord ou Google). En vous connectant, vous acceptez sans réserve les présentes CGU ainsi que les conditions d\'utilisation du fournisseur d\'identité choisi.', // legal.php:69
        'age_minimum_utilisation_service' => '<strong>Âge minimum :</strong> L\'utilisation du service est ouverte à toute personne âgée d\'au moins 13 ans. Les utilisateurs de moins de 16 ans doivent avoir obtenu l\'accord de leur représentant légal pour utiliser le service et pour le traitement de leurs données personnelles, conformément au RGPD.', // legal.php:70
        'inscrivant_declarez_avoir_pris' => 'En vous inscrivant, vous déclarez avoir pris connaissance des présentes CGU et les accepter.', // legal.php:71
        'art_3_utilisation_service' => 'Art. 3 — Utilisation du service', // legal.php:75
        'utilisant_adn_movie_engagez' => 'En utilisant ADN Movie, vous vous engagez à :', // legal.php:76
        'publier_contenus_illicites_injurieux' => 'Ne pas publier de contenus illicites, injurieux, diffamatoires, à caractère haineux, ou portant atteinte à des droits de tiers.', // legal.php:78
        'usurper_identite_autre_personne' => 'Ne pas usurper l\'identité d\'une autre personne.', // legal.php:79
        'tenter_acceder_fonctionnalites' => 'Ne pas tenter d\'accéder à des fonctionnalités ou données auxquelles vous n\'avez pas accès.', // legal.php:80
        'utiliser_service_fins_commerciales' => 'Ne pas utiliser le service à des fins commerciales sans accord préalable.', // legal.php:81
        'automatiser_acces_service_bots' => 'Ne pas automatiser l\'accès au service (bots, scrapers) sans autorisation écrite.', // legal.php:82
        'tout_manquement_regles_peut' => 'Tout manquement à ces règles peut entraîner la suspension ou la suppression immédiate de votre compte.', // legal.php:84
        'art_4_contenus_publies_utilisateurs' => 'Art. 4 — Contenus publiés par les utilisateurs', // legal.php:88
        'restez_proprietaire_contenus_publiez' => 'Vous restez propriétaire des contenus que vous publiez (listes, critiques, commentaires). En les publiant sur ADN Movie, vous accordez à Cédric Georgel une licence non exclusive, gratuite et mondiale pour les afficher, reproduire et distribuer dans le cadre du fonctionnement du service.', // legal.php:89
        'adn_movie_reserve_droit_moderer' => 'ADN Movie se réserve le droit de modérer, censurer ou supprimer tout contenu contraire aux présentes CGU, sans préavis ni indemnité.', // legal.php:90
        'donnees_cinematographiques_fiches' => 'Les données cinématographiques (fiches films, synopsis, affiches) proviennent de <strong>The Movie Database (TMDB)</strong>. ADN Movie ne revendique aucun droit sur ces données. <em>This product uses the TMDB API but is not endorsed or certified by TMDB.</em>', // legal.php:91
        'art_5_propriete_intellectuelle' => 'Art. 5 — Propriété intellectuelle', // legal.php:95
        'ensemble_service_source_interface' => 'L\'ensemble du service — code source, interface, logo, design, algorithme ADN — est la propriété exclusive de Cédric Georgel et est protégé par le droit d\'auteur.', // legal.php:96
        'toute_reproduction_copie' => 'Toute reproduction, copie ou exploitation, partielle ou totale, sans autorisation écrite préalable est interdite.', // legal.php:97
        'art_6_limitation_responsabilite' => 'Art. 6 — Limitation de responsabilité', // legal.php:101
        'adn_movie_service_fourni_etat' => 'ADN Movie est un service fourni en l\'état, sans garantie de disponibilité permanente. Cédric Georgel ne saurait être tenu responsable :', // legal.php:102
        'services_tiers_accessibles_via' => 'des services tiers accessibles via le service (Discord, Google, TMDB).', // legal.php:107
        'interruptions_dysfonctionnements' => 'des interruptions ou dysfonctionnements du service ;', // legal.php:109
        'dommages_directs_indirects' => 'des dommages directs ou indirects résultant de l\'utilisation ou de l\'impossibilité d\'utiliser le service ;', // legal.php:110
        'contenus_publies_utilisateurs' => 'des contenus publiés par les utilisateurs ;', // legal.php:111
        'art_8_suspension_suppression_compte' => 'Art. 8 — Suspension et suppression de compte', // legal.php:112
        'pouvez_demander_suppression_compte' => 'Vous pouvez demander la suppression de votre compte à tout moment en contactant {a}{email}{/a}. La suppression entraîne l\'anonymisation de vos données personnelles (votre pseudo et votre email sont effacés, vos contributions deviennent anonymes).', // legal.php:113
        'adn_movie_reserve_droit_suspendre' => 'ADN Movie se réserve le droit de suspendre ou supprimer tout compte en cas de violation des présentes CGU, sans préavis.', // legal.php:114
        'art_9_modifications_cgu' => 'Art. 9 — Modifications des CGU', // legal.php:118
        'presentes_cgu_peuvent_etre_modifiees' => 'Les présentes CGU peuvent être modifiées à tout moment. Les modifications entrent en vigueur dès leur publication sur cette page. En continuant à utiliser le service après modification, vous acceptez les nouvelles CGU.', // legal.php:119
        'art_10_droit_applicable' => 'Art. 10 — Droit applicable', // legal.php:123
        'presentes_cgu_sont_soumises_droit' => 'Les présentes CGU sont soumises au droit français. En cas de litige, et à défaut de résolution amiable, les tribunaux compétents de Strasbourg seront saisis.', // legal.php:124
        'politique_confidentialite_rgpd' => 'Politique de Confidentialité & RGPD', // legal.php:134
        'art_1_responsable_traitement' => 'Art. 1 — Responsable du traitement', // legal.php:138
        'responsable_traitement_donnees' => 'Le responsable du traitement des données personnelles collectées via ADN Movie est :', // legal.php:139
        'cedric_georgel_strasbourg_france' => '<strong>Cédric Georgel</strong><br> Strasbourg, France<br> {a}{email}{/a}', // legal.php:141
        'toute_question_relative_donnees' => 'Pour toute question relative à vos données personnelles ou pour exercer vos droits, contactez-nous à l\'adresse ci-dessus.', // legal.php:145
        'art_2_donnees_collectees' => 'Art. 2 — Données collectées', // legal.php:149
        'adn_movie_collecte_categories' => 'ADN Movie collecte les catégories de données suivantes :', // legal.php:150
        'n2_1_donnees_identification_compte' => '2.1 Données d\'identification (compte)', // legal.php:152
        'donnee' => 'Donnée', // legal.php:154, legal.php:168, legal.php:181 (+3)
        'source' => 'Source', // legal.php:154
        'finalite' => 'Finalité', // legal.php:154, legal.php:228, legal.php:347
        'identifiant_unique' => 'Identifiant unique', // legal.php:156
        'discord_google' => 'Discord ou Google', // legal.php:156, legal.php:157, legal.php:159
        'identifier_compte_maniere_permanente' => 'Identifier votre compte de manière permanente', // legal.php:156
        'nom_utilisateur' => 'Nom d\'utilisateur', // legal.php:157
        'affichage_public_plateforme' => 'Affichage public sur la plateforme', // legal.php:157
        'adresse_e_mail' => 'Adresse e-mail', // legal.php:158
        'discord_google_si_fournie' => 'Discord ou Google (si fournie)', // legal.php:158
        'contact_administratif_non_affiche' => 'Contact administratif, non affiché publiquement', // legal.php:158
        'photo_profil_avatar' => 'Photo de profil (avatar)', // legal.php:159
        'stockee_localement_nos_serveurs' => 'Stockée localement sur nos serveurs, affichée à côté de vos contributions', // legal.php:159
        'fournisseur_identite' => 'Fournisseur d\'identité', // legal.php:160
        'choix_lors_connexion' => 'Choix lors de la connexion', // legal.php:160
        'gestion_authentification' => 'Gestion de l\'authentification', // legal.php:160
        'date_inscription_derniere_connexion' => 'Date d\'inscription, dernière connexion', // legal.php:161
        'generees_automatiquement' => 'Générées automatiquement', // legal.php:161
        'gestion_compte' => 'Gestion du compte', // legal.php:161
        'n2_2_preferences_profil' => '2.2 Préférences et profil cinématographique (ADN)', // legal.php:165
        'donnee_centrale_service_notant_films' => 'C\'est la donnée centrale du service. En notant des films, vous alimentez votre <strong>ADN cinématographique</strong> — un profil de goûts structuré autour de huit critères : Complexité, Prévisibilité, Intensité, Malaise, Stylisation, Dynamique, Dépaysement, Cohérence.', // legal.php:166
        'detail' => 'Détail', // legal.php:168, legal.php:181, legal.php:192 (+2)
        'notes_films' => 'Notes de films', // legal.php:170
        'scores_detailles_critere_note' => 'Scores détaillés par critère, note d\'appréciation globale, date de notation, contexte (période, créneau horaire)', // legal.php:170
        'wishlist' => 'Wishlist', // legal.php:171
        'films_souhaitez_voir' => 'Films que vous souhaitez voir', // legal.php:171
        'adn_calcule_profil' => 'ADN calculé (profil)', // legal.php:172
        'scores_moyens_critere_variance' => 'Scores moyens par critère, variance, nombre de votes, catégorie primaire/secondaire', // legal.php:172
        'historique_adn' => 'Historique ADN', // legal.php:173
        'snapshots_evolution_profil_dans' => 'Snapshots de l\'évolution de votre profil dans le temps (mensuel, trimestriel, annuel)', // legal.php:173
        'plateformes_streaming' => 'Plateformes de streaming', // legal.php:174
        'abonnements_declarez_filtrer' => 'Abonnements que vous déclarez (pour filtrer les recommandations)', // legal.php:174
        'n2_3_donnees_comportementales' => '2.3 Données comportementales (algorithme de recommandation)', // legal.php:178
        'ameliorer_pertinence_recommandations' => 'Pour améliorer la pertinence de vos recommandations, ADN Movie enregistre vos interactions avec celles-ci :', // legal.php:179
        'resultat_recommandation' => 'Résultat d\'une recommandation', // legal.php:183
        'film_ignore_vu_aime' => 'Film ignoré, vu, ou aimé', // legal.php:183
        'score_pertinence_moment' => 'Score de pertinence au moment de la recommandation', // legal.php:184
        'valeur_calculee_algorithme' => 'Valeur calculée par l\'algorithme', // legal.php:184
        'position_affichee_dans_liste' => 'Position affichée dans la liste', // legal.php:185
        'analyser_effet_position' => 'Pour analyser l\'effet de position', // legal.php:185
        'taux_exploration' => 'Taux d\'exploration', // legal.php:186
        'proportion_recommandations_surprises' => 'Proportion de recommandations « surprises » vs proches de votre ADN', // legal.php:186
        'n2_4_donnees_sociales' => '2.4 Données sociales', // legal.php:190
        'seances_groupe_rooms' => 'Séances de groupe (rooms)', // legal.php:194
        'appartenance_role_hote_membre_date' => 'Appartenance, rôle (hôte/membre), date d\'adhésion', // legal.php:194
        'messages_chat' => 'Messages de chat', // legal.php:195
        'contenus_messages_echanges_dans' => 'Contenus des messages échangés dans les rooms', // legal.php:195
        'votes_propositions_films' => 'Votes et propositions de films', // legal.php:196
        'films_proposes_votes_exprimes_dans' => 'Films proposés et votes exprimés dans les séances', // legal.php:196
        'evenements' => 'Événements', // legal.php:197
        'evenements_visionnage_crees_rejoints' => 'Événements de visionnage créés ou rejoints', // legal.php:197
        'n2_5_contenus_crees' => '2.5 Contenus créés', // legal.php:201
        'listes_films' => 'Listes de films', // legal.php:205
        'titre_description_films_inclus' => 'Titre, description, films inclus, visibilité publique/privée', // legal.php:205
        'critiques' => 'Critiques', // legal.php:206
        'texte_libre_associe_film_visibilite' => 'Texte libre associé à un film, visibilité publique/privée', // legal.php:206
        'commentaires_fiches_films_contenus' => 'Commentaires sur les fiches films et sur les contenus d\'autres utilisateurs', // legal.php:207
        'n2_6_donnees_securite' => '2.6 Données de sécurité', // legal.php:211
        'duree_conservation' => 'Durée de conservation', // legal.php:213
        'adresse_ip' => 'Adresse IP', // legal.php:215
        'enregistree_lors_tentatives_acces' => 'Enregistrée lors de tentatives d\'accès à des pages protégées', // legal.php:215
        'page_visitee_role_requis' => 'Page visitée, rôle requis', // legal.php:216
        'associes_tentatives_acces' => 'Associés aux tentatives d\'accès', // legal.php:216
        'donnees_sont_utilisees_fins_securite' => 'Ces données ne sont utilisées qu\'à des fins de sécurité (détection d\'intrusions, abus) et ne sont jamais utilisées à des fins de profilage commercial.', // legal.php:219
        'n2_7_notifications_badges' => '2.7 Notifications et badges', // legal.php:221
        'conservons_historique_notifications' => 'Nous conservons l\'historique de vos notifications (mentions, réponses, messages) et les badges que vous avez obtenus, pour les afficher dans votre profil.', // legal.php:222
        'art_3_finalites_bases_legales' => 'Art. 3 — Finalités et bases légales du traitement', // legal.php:226
        'base_legale_rgpd_art_6' => 'Base légale (RGPD art. 6)', // legal.php:228
        'creation_gestion_compte' => 'Création et gestion de votre compte, authentification', // legal.php:231
        'execution_contrat' => 'Exécution du contrat', // legal.php:232, legal.php:240, legal.php:244
        'calcul_affichage_adn' => 'Calcul et affichage de votre ADN cinématographique', // legal.php:235
        'execution_contrat_fonctionnalite' => 'Exécution du contrat — fonctionnalité principale du service', // legal.php:236
        'generation_recommandations' => 'Génération de recommandations personnalisées', // legal.php:239
        'affichage_contenus_sociaux_seances' => 'Affichage des contenus sociaux (séances, chat, votes)', // legal.php:243
        'journaux_securite_adresses_ip' => 'Journaux de sécurité (adresses IP)', // legal.php:247
        'interet_legitime_protection_contre' => 'Intérêt légitime — protection contre les abus', // legal.php:248
        'amelioration_algorithme' => 'Amélioration de l\'algorithme de recommandation', // legal.php:251
        'interet_legitime_amelioration' => 'Intérêt légitime — amélioration du service', // legal.php:252
        'profilage_automatise_adn_movie' => '<strong>Profilage automatisé :</strong> ADN Movie effectue un traitement automatisé de vos données de notation pour calculer votre profil cinématographique et générer des recommandations. Ce traitement ne produit pas d\'effet juridique sur vous. Conformément à l\'article 21 du RGPD, vous avez le droit de vous opposer à ce traitement (voir Art. 6).', // legal.php:257
        'art_4_duree_conservation' => 'Art. 4 — Durée de conservation', // legal.php:261
        'categorie_donnees' => 'Catégorie de données', // legal.php:263
        'duree' => 'Durée', // legal.php:263, legal.php:346
        'donnees_compte_nom_email_avatar' => 'Données de compte (nom, email, avatar)', // legal.php:265
        'jusqu_suppression_anonymisation' => 'Jusqu\'à la suppression / anonymisation du compte', // legal.php:265
        'profil_adn_notes_wishlist' => 'Profil ADN, notes, wishlist', // legal.php:266
        'jusqu_suppression_compte' => 'Jusqu\'à la suppression du compte', // legal.php:266
        'messages_chat_contenus_crees' => 'Messages de chat, contenus créés', // legal.php:267
        'jusqu_suppression_compte_anonymises' => 'Jusqu\'à la suppression du compte (anonymisés, non supprimés, pour la cohérence des échanges)', // legal.php:267
        'journaux_securite_ip' => 'Journaux de sécurité (IP)', // legal.php:268
        'donnees_session_php_cookie' => 'Données de session PHP (cookie)', // legal.php:269
        'n30_jours_inactivite' => '30 jours d\'inactivité', // legal.php:269
        'lors_demande_suppression_compte' => 'Lors d\'une demande de suppression de compte, vos données identifiantes (nom, email, avatar) sont effacées et remplacées par un identifiant anonyme. Vos contributions restent visibles de façon anonyme afin de maintenir la cohérence du service.', // legal.php:272
        'art_5_destinataires_donnees' => 'Art. 5 — Destinataires des données', // legal.php:276
        'donnees_sont_jamais_vendues_tiers' => 'Vos données ne sont jamais vendues à des tiers.', // legal.php:277
        'elles_peuvent_etre_partagees' => 'Elles peuvent être partagées uniquement avec :', // legal.php:278
        'ovh_sas_hebergeur_serveurs_situes' => '<strong>OVH SAS</strong> (hébergeur) — serveurs situés en France, soumis au RGPD.', // legal.php:280
        'discord_inc_google_llc_uniquement' => '<strong>Discord Inc.</strong> / <strong>Google LLC</strong> — uniquement lors de l\'authentification OAuth. Ces sociétés sont soumises à leurs propres politiques de confidentialité.', // legal.php:281
        'the_movie_database_tmdb_recuperer' => '<strong>The Movie Database (TMDB)</strong> — pour récupérer les données cinématographiques. Aucune donnée personnelle n\'est transmise à TMDB.', // legal.php:282
        'existe_aucun_transfert_donnees_vers' => 'Il n\'existe aucun transfert de données vers des pays tiers en dehors de l\'UE/EEE, à l\'exception des données traitées par Discord (États-Unis, couvert par des clauses contractuelles types) et Google (États-Unis, couvert par le Privacy Shield / DPF).', // legal.php:285
        'art_6_droits' => 'Art. 6 — Vos droits', // legal.php:289
        'conformement_rgpd_disposez_droits' => 'Conformément au RGPD, vous disposez des droits suivants :', // legal.php:290
        'droit' => 'Droit', // legal.php:292
        'cela_signifie_concretement' => 'Ce que cela signifie concrètement', // legal.php:292
        'acces_art_15' => '<strong>Accès</strong> (art. 15)', // legal.php:294
        'obtenir_copie_toutes_donnees' => 'Obtenir une copie de toutes les données vous concernant.', // legal.php:294
        'rectification_art_16' => '<strong>Rectification</strong> (art. 16)', // legal.php:295
        'corriger_pseudo_description_depuis' => 'Corriger votre pseudo ou votre description depuis votre profil, ou nous contacter.', // legal.php:295
        'effacement_art_17' => '<strong>Effacement</strong> (art. 17)', // legal.php:296
        'demander_suppression_anonymisation' => 'Demander la suppression / anonymisation de votre compte et de vos données identifiantes.', // legal.php:296
        'limitation_art_18' => '<strong>Limitation</strong> (art. 18)', // legal.php:297
        'demander_suspension_traitement' => 'Demander la suspension du traitement de vos données.', // legal.php:297
        'portabilite_art_20' => '<strong>Portabilité</strong> (art. 20)', // legal.php:298
        'recevoir_donnees_dans_format' => 'Recevoir vos données dans un format structuré et lisible par machine.', // legal.php:298
        'opposition_art_21' => '<strong>Opposition</strong> (art. 21)', // legal.php:299
        'opposer_profilage_automatise' => 'Vous opposer au profilage automatisé et aux traitements fondés sur l\'intérêt légitime.', // legal.php:299
        'exercer_droits_contactez_repondrons' => 'Pour exercer l\'un de ces droits, contactez : {a}{email}{/a}. Nous répondrons dans un délai d\'un mois.', // legal.php:302
        'disposez_egalement_droit_introduire' => 'Vous disposez également du droit d\'introduire une réclamation auprès de la <strong>CNIL</strong> ({a}cnil.fr{/a}).', // legal.php:303
        'art_7_hebergement_securite' => 'Art. 7 — Hébergement et sécurité', // legal.php:307
        'hebergeur_ovh_sas_2_rue_kellermann' => '<strong>Hébergeur :</strong> OVH SAS — 2 rue Kellermann, 59100 Roubaix, France. Données hébergées en France.', // legal.php:308
        'mesures_securite_mises_place' => 'Les mesures de sécurité mises en place comprennent notamment :', // legal.php:309
        'connexions_chiffrees_https_tls' => 'Connexions chiffrées (HTTPS/TLS).', // legal.php:311
        'mots_passe_non_stockes' => 'Mots de passe non stockés (authentification déléguée à Discord et Google).', // legal.php:313
        'dossier_sessions_php_isole' => 'Dossier de sessions PHP isolé du répertoire web public.', // legal.php:314
        'journalisation_tentatives_acces' => 'Journalisation des tentatives d\'accès anormales.', // legal.php:315
        'cookies_session_flags' => 'Cookies de session avec flags <code>HttpOnly</code>, <code>Secure</code> et <code>SameSite=Lax</code>.', // legal.php:315
        'aucun_systeme_infaillible_cas' => 'Aucun système n\'est infaillible. En cas de violation de données susceptible d\'engendrer un risque pour vos droits et libertés, vous en serez informé dans les meilleurs délais.', // legal.php:317
        'gestion_cookies' => 'Gestion des Cookies', // legal.php:327
        'art_1_cookie' => 'Art. 1 — Qu\'est-ce qu\'un cookie ?', // legal.php:331
        'cookie_petit_fichier_texte_depose' => 'Un cookie est un petit fichier texte déposé sur votre navigateur lors de votre visite sur un site. Il permet au site de mémoriser des informations sur votre session (connexion, préférences, etc.).', // legal.php:332
        'reglementation_applicable_article_82' => 'La réglementation applicable est l\'article 82 de la loi Informatique et Libertés (transposant la directive ePrivacy) et les {a}recommandations de la CNIL{/a}.', // legal.php:336
        'art_2_cookies_utilises_adn_movie' => 'Art. 2 — Cookies utilisés par ADN Movie', // legal.php:337
        'actuellement' => 'Actuellement', // legal.php:339
        'adn_movie_utilise_deux_cookies' => 'ADN Movie n\'utilise <strong>que deux cookies</strong>, posés par le site lui-même : l\'un garde votre connexion, l\'autre votre choix de langue. Aucun cookie tiers, aucun cookie publicitaire, aucun traceur analytique.', // legal.php (Cookies, art. 2)
        'nom' => 'Nom', // legal.php:344
        'consentement_requis' => 'Consentement requis', // legal.php:348
        'technique_session' => 'Technique / Session', // legal.php:354
        'maintenir_connexion_entre_pages' => 'Maintenir votre connexion entre les pages. Sans ce cookie, vous seriez déconnecté à chaque navigation.', // legal.php:356
        'non_exempte' => 'Non — exempté', // legal.php:357
        'duree_30_jours' => '30 jours', // legal.php (Cookies, tableau)
        'langue_preference' => 'Préférence', // legal.php (Cookies, tableau)
        'duree_1_an' => '1 an', // legal.php (Cookies, tableau)
        'retenir_langue_choisie' => 'Retenir la langue choisie (français ou anglais) avec le lien du pied de page. Sans ce cookie, le site suit la langue de votre navigateur.', // legal.php (Cookies, tableau)
        'cookies_exemptes_consentement' => 'Ces deux cookies sont <strong>exemptés de consentement</strong> au sens de l\'article 82 de la loi Informatique et Libertés et des recommandations CNIL : le cookie de session est strictement nécessaire à la fourniture du service que vous avez expressément demandé, et le cookie de langue ne fait que retenir un choix d\'interface que vous avez fait vous-même.', // legal.php (Cookies, art. 2)
        'caracteristiques_techniques_cookie' => 'Caractéristiques techniques : les deux cookies portent les attributs <code>HttpOnly</code> (inaccessibles au JavaScript), <code>Secure</code> (transmis uniquement en HTTPS en production) et <code>SameSite=Lax</code> (protection contre les attaques CSRF). Le cookie de langue ne contient que « fr » ou « en ».', // legal.php (Cookies, art. 2)
        'art_3_gestion_cookies' => 'Art. 3 — Gestion de vos cookies', // legal.php (Cookies, art. 3)
        'pouvez_tout_moment_supprimer_cookie' => 'Vous pouvez à tout moment supprimer ces cookies depuis les paramètres de votre navigateur :', // legal.php (Cookies, art. 3)
        'chrome_parametres_confidentialite' => '<strong>Chrome :</strong> Paramètres → Confidentialité et sécurité → Cookies et autres données de site → Afficher tous les cookies', // legal.php:369
        'firefox_preferences_vie_privee' => '<strong>Firefox :</strong> Préférences → Vie privée et sécurité → Cookies et données de sites → Gérer les données', // legal.php:370
        'safari_preferences_confidentialite' => '<strong>Safari :</strong> Préférences → Confidentialité → Gérer les données de sites web', // legal.php:371
        'suppression_cookie_entraine' => 'La suppression du cookie de session entraîne votre déconnexion. Vos données et préférences restent sauvegardées sur nos serveurs et seront rechargées lors de votre prochaine connexion.', // legal.php (Cookies, art. 3)
        'suppression_cookie_langue' => 'La suppression du cookie de langue ramène simplement le site à la langue de votre navigateur.', // legal.php (Cookies, art. 3)
    ],

    // ====================================================================================================
    // Page introuvable (404) : 22 textes
    // ====================================================================================================
    'page_404' => [
        'titre_onglet_scene_coupee_montage_404' => 'Scène coupée au montage (404) · ADN Movie', // 404.php:14
        'scene_coupee_montage' => 'SCÈNE COUPÉE AU MONTAGE', // 404.php:40
        'desole_page_fait_partie_scenario' => 'Désolé, cette page ne fait pas partie du scénario. Elle a probablement été supprimée lors de la post-production ou n\'a jamais existé.', // 404.php:41
        'retourner_accueil' => 'RETOURNER À L\'ACCUEIL', // 404.php:42
        'n2eme_incident_detecte' => '2ème incident détecté', // assets/js/404.js:6
        'page_existe_deuxieme_constat_dossier' => 'Cette page n\'existe pas. Deuxième constat. Le dossier commence à s\'épaissir.', // assets/js/404.js:6
        'recidive_confirmee' => 'Récidive confirmée', // assets/js/404.js:8
        'revenez_souvent_ici_departement' => 'Vous revenez souvent ici… Le département archives note votre passage.', // assets/js/404.js:8
        'incident_4_signalement_automatique' => 'Incident #4 — Signalement automatique', // assets/js/404.js:10
        'peut_etre_cherchez_quelque_chose' => 'Peut-être cherchez-vous quelque chose qui n\'existe pas ? Certaines choses sont mieux oubliées.', // assets/js/404.js:10
        'dossier_classe_confidentiel' => 'Dossier classé confidentiel', // assets/js/404.js:12
        'bout_cinquieme_incident_demande_si' => 'Au bout du cinquième incident, on se demande si c\'est la page qui est perdue ou vous.', // assets/js/404.js:12
        'anomalie_persistante' => 'Anomalie persistante', // assets/js/404.js:14
        'sequence_ete_coupee_montage' => 'Cette séquence a été coupée au montage. Définitivement.', // assets/js/404.js:14
        'niveau_alerte_eleve' => 'Niveau d\'alerte : élevé', // assets/js/404.js:16
        'sept_passages_projectionniste' => 'Sept passages. Le projectionniste commence à vous reconnaître dans le noir.', // assets/js/404.js:16
        'faites_partie_decor_maintenant' => 'Vous faites partie du décor maintenant', // assets/js/404.js:18
        'page_existe_mais_si_peut_etre' => 'Cette page n\'existe pas, mais vous, si. C\'est peut-être suffisant.', // assets/js/404.js:18
        'protocole_fantome_active' => 'Protocole fantôme activé', // assets/js/404.js:20
        'neuf_visites_possible_soyez_meme' => 'Neuf visites. Il est possible que vous soyez vous-même une scène coupée.', // assets/js/404.js:20
        'acces_interdit_archives_perdues' => 'Accès interdit aux archives perdues', // assets/js/404.js:22
        'connaissez_cet_endroit_mieux' => 'Vous connaissez cet endroit mieux que ses créateurs. Ce n\'est pas rassurant.', // assets/js/404.js:22
    ],
    'wrapped' => [
        'titre_onglet' => 'Ton année ciné {year} · ADN Movie', // wrapped.php
        'og_titre' => 'L\'année ciné {year} de {pseudo}', // wrapped.php
        'og_description' => 'Son ADN cinéma de l\'année, écran par écran. Et toi, quel est le tien ?', // wrapped.php
        'fermer' => 'Fermer', // wrapped.php
        'specimen' => 'Spécimen {pseudo}', // wrapped.php
        'te_partage' => '{pseudo} te partage', // wrapped.php
        'annee_cine' => 'Ton année ciné', // wrapped.php
        'annee_cine_ami' => 'Son année ciné', // wrapped.php
        'image_titre' => 'Mon année ciné', // wrapped.php
        'intro' => 'Ta séquence de l\'année est prête. Touche pour la dérouler.', // wrapped.php
        'intro_ami' => 'Sa séquence de l\'année, écran par écran. Touche pour avancer.', // wrapped.php
        'a_note' => 'En {year}, tu as noté', // wrapped.php
        'a_note_ami' => 'En {year}, {pseudo} a noté', // wrapped.php
        'film' => 'film', // wrapped.php
        'films' => 'films', // wrapped.php
        'serie' => 'série', // wrapped.php
        'series' => 'séries', // wrapped.php
        'criteres' => 'et décrit {n} critères. Le Séquenceur te connaît bien.', // wrapped.php
        'criteres_ami' => 'et décrit {n} critères.', // wrapped.php
        'mois_top' => 'Ton mois le plus cinéphile : {mois}, {n} notes.', // wrapped.php
        'mois_top_ami' => 'Son mois le plus cinéphile : {mois}, {n} notes.', // wrapped.php
        'archetype' => 'Ton archétype de l\'année', // wrapped.php
        'archetype_ami' => 'Son archétype de l\'année', // wrapped.php
        'de_a' => 'De {from} à {to}', // wrapped.php
        'adn_mute' => 'Ton ADN a muté de {pct}', // wrapped.php
        'adn_mute_ami' => 'Son ADN a muté de {pct}', // wrapped.php
        'adn_ne' => 'Ton ADN est né cette année', // wrapped.php
        'adn_ne_ami' => 'Son ADN est né cette année', // wrapped.php
        'adn_ne_texte' => 'Chaque note a dessiné un peu plus ta séquence.', // wrapped.php
        'adn_ne_texte_ami' => 'Chaque note a dessiné un peu plus sa séquence.', // wrapped.php
        'radar_aria' => 'Radar de l\'ADN, du début de l\'année à aujourd\'hui', // wrapped.php
        'trait_bouge' => 'Le trait qui a le plus bougé : {trait}, de {from} à {to}.', // wrapped.php
        'extremes' => 'Les deux extrêmes de ton année', // wrapped.php
        'extremes_ami' => 'Les deux extrêmes de son année', // wrapped.php
        'coup_de_coeur_annee' => 'Ton coup de cœur de l\'année', // wrapped.php
        'coup_de_coeur_annee_ami' => 'Son coup de cœur de l\'année', // wrapped.php
        'coup_de_coeur' => 'Coup de cœur', // wrapped.php
        'deception' => 'Plus grosse déception', // wrapped.php
        'pepite' => 'Ta pépite', // wrapped.php
        'pepite_ami' => 'Sa pépite', // wrapped.php
        'pepite_note' => 'Tu lui as mis {note}.', // wrapped.php
        'pepite_note_ami' => '{pseudo} lui a mis {note}.', // wrapped.php
        'pepite_seul' => 'Tu es le seul Spécimen à l\'avoir noté. Fais-le tourner.', // wrapped.php
        'pepite_seul_ami' => '{pseudo} est le seul Spécimen à l\'avoir noté.', // wrapped.php
        'pepite_rares' => 'Seuls {n} Spécimens l\'ont noté.', // wrapped.php
        'gagnes_en' => 'Gagnés en {year}', // wrapped.php
        'n_badges' => '{n} badges', // wrapped.php
        'un_badge' => '1 badge', // wrapped.php
        'notes' => 'notes', // wrapped.php
        'mutation' => 'mutation', // wrapped.php
        'badges' => 'badges', // wrapped.php
        'et_toi' => 'Et toi, quel est ton ADN ciné ?', // wrapped.php
        'et_toi_court' => 'Et toi ?', // wrapped.php
        'partager' => 'Partager', // wrapped.php
        'telecharger' => 'Télécharger', // wrapped.php
        'copier_lien' => 'Copier le lien', // wrapped.php
        'lien_copie' => 'Lien copié', // wrapped.php
        'revoir' => 'Revoir', // wrapped.php
        'texte_partage' => 'Mon année ciné {year} sur ADN Movie :', // wrapped.php
        'compare_titre' => 'Ton ADN ressemble-t-il à celui de {pseudo} ?', // wrapped.php
        'compare_texte' => 'Compare vos séquences et découvre votre résonance génomique.', // wrapped.php
        'voir_resonance' => 'Voir notre résonance', // wrapped.php
        'voir_mon_annee' => 'Voir mon année', // wrapped.php
        'compatible_titre' => 'Es-tu compatible avec {pseudo} ?', // wrapped.php
        'compatible_texte' => 'Note 10 films : tu découvres ta résonance avec {pseudo}, et le Séquenceur te propose tes premiers films.', // wrapped.php
        'decouvrir_compatibilite' => 'Découvrir ma compatibilité', // wrapped.php
        'revoir_son_annee' => 'Revoir son année', // wrapped.php
        'aide' => 'Touche à droite pour avancer, à gauche pour revenir. Appui long : pause.', // wrapped.php
        'apercu_admin' => 'Aperçu admin : le bilan est ouvert aux membres du 20 décembre au 31 janvier.', // wrapped.php
        'mois_noms' => 'janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre', // wrapped.php
        'mois_initiales' => 'J|F|M|A|M|J|J|A|S|O|N|D', // wrapped.php
        'pas_assez_kicker' => 'Ton année ciné {year}', // wrapped.php
        'pas_assez_titre' => 'Ton bilan se prépare', // wrapped.php
        'pas_assez_texte' => 'Il faut au moins {n} notes cette année pour dérouler ton bilan. Tu en as {x}.', // wrapped.php
        'noter_des_films' => 'Noter des films', // wrapped.php
    ],
];
