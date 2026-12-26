<?php
/**
 * FEATURES.PHP — Interrupteurs de fonctionnalités.
 *
 * Pour réactiver une fonctionnalité : passer sa ligne à true.
 * Éteinte, elle disparaît de l'écran ET le serveur refuse les requêtes qui lui sont
 * adressées (même si quelqu'un connaît l'adresse d'un endpoint).
 *
 * Fichier public, sans secret : peut être commité.
 */

// Commentaires sous les fiches : films, séries, saisons, épisodes.
// (La suppression d'un commentaire existant par la modération reste possible.)
const FEATURE_COMMENTS = true;

// Commentaires sous les contenus de la communauté (Archives), à retravailler avant de les rouvrir.
const FEATURE_CONTENT_COMMENTS = false;

// Chat des séances de groupe.
const FEATURE_CHAT = false;

// Messages privés entre membres (bulle de messages, page « Messages »).
const FEATURE_DM = false;

// Import automatique des films similaires (TMDB) par le cron, notés par l'Oracle.
// 1 film importé ≈ 3 requêtes TMDB. Un quota à 0 éteint l'import.
const SIMILAR_IMPORT_PER_DAY    = 1000;  // films notés par jour, tous passages du cron confondus
const SIMILAR_IMPORT_PER_RUN    = 60;    // films notés par passage du cron
// Plafond de la table movies : les recommandations chargent tous les films notés en mémoire.
// Ne pas l'augmenter sans vérifier le memory_limit PHP de l'hébergement.
const SIMILAR_IMPORT_MAX_MOVIES = 8000;

/**
 * Indique si une fonctionnalité est active : 'comments' | 'content_comments' | 'chat' | 'dm'.
 * Une clé inconnue est considérée comme désactivée (comportement sûr).
 */
function feature_enabled(string $name): bool {
    switch ($name) {
        case 'comments':         return FEATURE_COMMENTS;
        case 'content_comments': return FEATURE_CONTENT_COMMENTS;
        case 'chat':     return FEATURE_CHAT;
        case 'dm':       return FEATURE_DM;
        default:         return false;
    }
}

/**
 * À appeler en tête d'un endpoint API : répond en JSON puis arrête si la
 * fonctionnalité est éteinte.
 */
function require_feature(string $name): void {
    if (feature_enabled($name)) return;
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'  => false,
        'message'  => 'Cette fonctionnalité est désactivée pour le moment.',
        'comments' => [],
        'messages' => [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
