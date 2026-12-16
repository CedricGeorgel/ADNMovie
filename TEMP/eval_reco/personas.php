<?php
/**
 * TEMP/eval_reco/personas.php — Crée des spécimens FICTIFS pour évaluer le Séquenceur.
 *
 * À LANCER UNIQUEMENT SUR UNE COPIE LOCALE DE LA BASE (jamais en prod) : écrit dans users et ratings.
 * Chaque profil a un goût CACHÉ (genres, critères ADN, notoriété, époque, + des « marottes » tirées au
 * hasard : réalisateurs, acteur, genre détesté). Ses notes sont générées à partir de ce goût, avec du bruit.
 * Le goût caché sert ensuite de vérité terrain pour noter les recos (voir score.php).
 *
 * Usage : php TEMP/eval_reco/personas.php --out=<dossier> [--set=2]   (recrée les profils à l'identique : graine fixe)
 * --set=1 : EVAL-PERSONA-01..12 (jeu ayant servi à régler le moteur le 16/12/2026)
 * --set=2 : EVAL-P2-01..12, 12 autres archétypes et une autre graine (contrôle : le réglage tient-il ailleurs ?)
 * --set=3 : EVAL-P3-01..12, encore 12 autres (contrôle du plancher de série B propre aux séries, réglé sur le jeu 2)
 * --set=4 : EVAL-P4-01..12, encore 12 autres (contrôle des correctifs réglés sur les jeux 1 à 3)
 * Les jeux peuvent coexister dans la base : l'ADN du catalogue (movie_dna) ne dépend pas de leurs notes.
 * Sorties : <out>/truth.json (goût caché, NE PAS montrer aux juges), <out>/sheets.json (notes visibles)
 */
if (php_sapi_name() !== 'cli') exit("CLI uniquement.\n");
require_once __DIR__ . '/../../config/settings.php';
require_once __DIR__ . '/../../functions/core_db.php';
require_once __DIR__ . '/../../functions/recommendation_logic.php';
require_once __DIR__ . '/../../functions/ratings_logic.php';
require_once __DIR__ . '/lib.php';

$args = getopt('', ['out:', 'set:']);
$out  = $args['out'] ?? exit("--out=<dossier> requis\n");
$set  = (int)($args['set'] ?? 1);
@mkdir($out, 0777, true);
if (DB_NAME !== 'adnmovie_eval') exit("Refus : la base n'est pas la copie d'évaluation (DB_NAME = " . DB_NAME . ").\n");

mt_srand($set === 1 ? 20261216 : 20261216 + $set);
$pool  = reco_pool_index();
$cast  = eval_load_cast();

// ── Archétypes (partie « visible » du goût : ce qu'un humain devinerait en lisant les notes) ──────────
$personas = [
  ['slug' => 'frissons',     'name' => 'Frissons',            'n' => 30, 'min_votes' => 100, 'bias' => 1,
   'genres' => ['horreur' => 2.0, 'thriller' => 0.8, 'mystère' => 0.5, 'comédie' => -0.8, 'familial' => -1.5, 'romance' => -1.0],
   'dna' => ['malaise' => [8, 1.0], 'intensite' => [5, 0.4]], 'pop' => 0.0, 'quality' => 0.4],
  ['slug' => 'ghibli',       'name' => 'Ailleurs animés',     'n' => 25, 'min_votes' => 150, 'bias' => 2,
   'genres' => ['animation' => 2.0, 'fantastique' => 0.8, 'familial' => 0.6, 'horreur' => -1.5, 'guerre' => -0.5],
   'dna' => ['depaysement' => [7, 1.0], 'coherence' => [-6, 0.7], 'malaise' => [-3, 0.5]], 'pop' => 0.0, 'quality' => 0.6],
  ['slug' => 'doc',          'name' => 'Documentaires',       'n' => 20, 'min_votes' => 30,  'bias' => 1,
   'genres' => ['documentaire' => 2.5, 'histoire' => 0.8, 'musique' => 0.5, 'action' => -1.0, 'science-fiction' => -0.8, 'animation' => -0.6],
   'dna' => ['coherence' => [9, 1.2], 'stylisation' => [-3, 0.3]], 'pop' => -0.3, 'quality' => 0.6],
  ['slug' => 'blockbuster',  'name' => 'Grand spectacle',     'n' => 35, 'min_votes' => 1000, 'bias' => 2,
   'genres' => ['action' => 1.2, 'aventure' => 1.2, 'science-fiction' => 1.0, 'fantastique' => 0.6, 'drame' => -0.6, 'documentaire' => -2.0, 'romance' => -0.6],
   'dna' => ['dynamique' => [8, 1.0], 'complexite' => [-2, 0.5], 'previsibilite' => [2, 0.2]], 'pop' => 0.8, 'quality' => 0.3],
  ['slug' => 'feelgood',     'name' => 'Feel-good',           'n' => 30, 'min_votes' => 300, 'bias' => 2,
   'genres' => ['comédie' => 1.5, 'romance' => 0.7, 'familial' => 0.6, 'horreur' => -2.0, 'guerre' => -1.5, 'crime' => -0.5],
   'dna' => ['malaise' => [-7, 1.2], 'intensite' => [3, 0.3], 'previsibilite' => [3, 0.3]], 'pop' => 0.3, 'quality' => 0.3],
  ['slug' => 'contemplatif', 'name' => 'Cinéphile contemplatif', 'n' => 40, 'min_votes' => 80, 'bias' => 0,
   'genres' => ['drame' => 1.0, 'histoire' => 0.3, 'action' => -1.2, 'science-fiction' => -0.3, 'animation' => -0.5, 'familial' => -1.0],
   'dna' => ['dynamique' => [-6, 1.0], 'stylisation' => [6, 0.8], 'complexite' => [5, 0.5]], 'pop' => -0.6, 'quality' => 1.0, 'era' => [-1990, 0.6]],
  ['slug' => 'puzzle',       'name' => 'Casse-tête',          'n' => 30, 'min_votes' => 500, 'bias' => 1,
   'genres' => ['thriller' => 1.2, 'mystère' => 1.0, 'crime' => 0.8, 'science-fiction' => 0.6, 'comédie' => -0.6, 'familial' => -1.0, 'romance' => -0.8],
   'dna' => ['complexite' => [8, 1.2], 'previsibilite' => [-8, 1.0]], 'pop' => 0.0, 'quality' => 0.5],
  ['slug' => 'eclectique',   'name' => 'Éclectique exigeant', 'n' => 40, 'min_votes' => 300, 'bias' => 0,
   'genres' => [], 'dna' => [], 'pop' => 0.0, 'quality' => 1.8],
  ['slug' => 'nouveau',      'name' => 'Nouveau venu',        'n' => 6,  'min_votes' => 1500, 'bias' => 2,
   'genres' => ['romance' => 1.2, 'drame' => 0.8, 'comédie' => 0.4, 'horreur' => -1.5, 'science-fiction' => -0.6],
   'dna' => ['intensite' => [7, 1.0], 'malaise' => [-2, 0.4]], 'pop' => 0.5, 'quality' => 0.4],
  ['slug' => 'western',      'name' => 'Western et guerre',   'n' => 25, 'min_votes' => 100, 'bias' => 1,
   'genres' => ['western' => 2.0, 'guerre' => 1.5, 'histoire' => 0.8, 'animation' => -1.5, 'romance' => -0.5, 'familial' => -0.8],
   'dna' => ['coherence' => [5, 0.6]], 'pop' => 0.0, 'quality' => 0.5, 'era' => [-1985, 0.8]],
  ['slug' => 'seriephile',   'name' => 'Sériephile SF',       'n' => 20, 'n_movies' => 5, 'min_votes' => 200, 'bias' => 1, 'type' => 'tv',
   'genres' => ['science-fiction & fantastique' => 2.0, 'science-fiction' => 1.5, 'drame' => 0.5, 'mystère' => 0.5, 'reality' => -3.0, 'talk' => -3.0, 'soap' => -3.0, 'comédie' => -0.3],
   'dna' => ['depaysement' => [7, 1.0], 'complexite' => [5, 0.6]], 'pop' => 0.2, 'quality' => 0.6],
  ['slug' => 'polarnoir',    'name' => 'Polar noir',          'n' => 30, 'min_votes' => 200, 'bias' => 0,
   'genres' => ['crime' => 1.2, 'thriller' => 1.0, 'drame' => 0.5, 'familial' => -1.5, 'animation' => -1.0, 'comédie' => -0.5],
   'dna' => ['malaise' => [6, 0.8], 'intensite' => [6, 0.6], 'stylisation' => [5, 0.4]], 'pop' => 0.0, 'quality' => 0.5,
   'people' => ['Park Chan-wook' => 1.5, 'Bong Joon-ho' => 1.5, 'Na Hong-jin' => 1.5, 'Kim Jee-woon' => 1.2]],
];

if ($set === 2) $personas = [
  ['slug' => 'romcom',      'name' => 'Comédies romantiques',  'n' => 28, 'min_votes' => 500, 'bias' => 2,
   'genres' => ['romance' => 1.8, 'comédie' => 1.2, 'drame' => 0.2, 'horreur' => -2.0, 'guerre' => -1.2, 'science-fiction' => -0.8],
   'dna' => ['malaise' => [-6, 1.0], 'intensite' => [5, 0.5]], 'pop' => 0.4, 'quality' => 0.3],
  ['slug' => 'scifi',       'name' => 'SF cérébrale',          'n' => 30, 'min_votes' => 300, 'bias' => 1,
   'genres' => ['science-fiction' => 2.0, 'mystère' => 0.6, 'drame' => 0.3, 'comédie' => -0.6, 'familial' => -1.2, 'action' => -0.4],
   'dna' => ['complexite' => [7, 1.0], 'dynamique' => [-3, 0.6], 'coherence' => [-5, 0.4]], 'pop' => 0.0, 'quality' => 0.7],
  ['slug' => 'musique',     'name' => 'Mélomane',              'n' => 22, 'min_votes' => 80, 'bias' => 1,
   'genres' => ['musique' => 2.2, 'drame' => 0.5, 'documentaire' => 0.4, 'horreur' => -1.5, 'action' => -0.8],
   'dna' => ['intensite' => [7, 0.8], 'stylisation' => [4, 0.4]], 'pop' => 0.0, 'quality' => 0.6],
  ['slug' => 'enfants',     'name' => 'Soirées en famille',    'n' => 30, 'min_votes' => 800, 'bias' => 2,
   'genres' => ['familial' => 2.0, 'animation' => 1.2, 'comédie' => 0.6, 'aventure' => 0.4, 'horreur' => -3.0, 'crime' => -1.5, 'thriller' => -1.5, 'guerre' => -1.5],
   'dna' => ['malaise' => [-8, 1.2], 'complexite' => [-4, 0.4]], 'pop' => 0.8, 'quality' => 0.3],
  ['slug' => 'histoire',    'name' => 'Fresques historiques',  'n' => 28, 'min_votes' => 200, 'bias' => 1,
   'genres' => ['histoire' => 2.0, 'guerre' => 0.6, 'drame' => 0.6, 'animation' => -1.2, 'horreur' => -1.0, 'comédie' => -0.5],
   'dna' => ['coherence' => [7, 0.9], 'depaysement' => [5, 0.5]], 'pop' => 0.0, 'quality' => 0.8],
  ['slug' => 'action80',    'name' => 'Action années 80-90',   'n' => 8,  'min_votes' => 800, 'bias' => 2,
   'genres' => ['action' => 2.0, 'thriller' => 0.6, 'aventure' => 0.4, 'romance' => -1.0, 'documentaire' => -2.0, 'animation' => -1.0],
   'dna' => ['dynamique' => [8, 1.0]], 'pop' => 0.6, 'quality' => 0.2, 'era' => [-1999, 1.0]],
  ['slug' => 'fantasy',     'name' => 'Fantasy et merveilleux', 'n' => 30, 'min_votes' => 300, 'bias' => 1,
   'genres' => ['fantastique' => 2.0, 'aventure' => 1.0, 'animation' => 0.3, 'crime' => -1.0, 'documentaire' => -1.5, 'western' => -1.0],
   'dna' => ['depaysement' => [8, 1.0], 'coherence' => [-8, 0.8]], 'pop' => 0.3, 'quality' => 0.5],
  ['slug' => 'psycho',      'name' => 'Thriller psychologique', 'n' => 32, 'min_votes' => 300, 'bias' => 0,
   'genres' => ['thriller' => 1.5, 'drame' => 0.6, 'mystère' => 0.6, 'comédie' => -1.0, 'familial' => -1.5, 'animation' => -1.0],
   'dna' => ['malaise' => [7, 1.0], 'complexite' => [5, 0.5], 'dynamique' => [-2, 0.4]], 'pop' => 0.0, 'quality' => 0.6],
  ['slug' => 'anime',       'name' => 'Sériephile anime',      'n' => 20, 'n_movies' => 6, 'min_votes' => 150, 'bias' => 2, 'type' => 'tv',
   'genres' => ['animation' => 2.0, 'action' => 0.6, 'aventure' => 0.6, 'science-fiction & fantastique' => 0.5, 'reality' => -3.0, 'talk' => -3.0, 'soap' => -3.0, 'documentaire' => -1.5],
   'dna' => ['depaysement' => [6, 0.6], 'intensite' => [6, 0.6]], 'pop' => 0.2, 'quality' => 0.6],
  ['slug' => 'sitcom',      'name' => 'Sériephile comédie',    'n' => 18, 'n_movies' => 8, 'min_votes' => 150, 'bias' => 1, 'type' => 'tv',
   'genres' => ['comédie' => 2.0, 'familial' => 0.3, 'crime' => -0.8, 'documentaire' => -1.5, 'reality' => -2.0, 'animation' => -0.5],
   'dna' => ['malaise' => [-5, 0.8], 'dynamique' => [4, 0.4]], 'pop' => 0.3, 'quality' => 0.5],
  ['slug' => 'classique',   'name' => 'Âge d\'or hollywoodien', 'n' => 30, 'min_votes' => 150, 'bias' => 1,
   'genres' => ['drame' => 0.8, 'romance' => 0.6, 'crime' => 0.6, 'comédie' => 0.3, 'horreur' => -1.0, 'science-fiction' => -1.0, 'animation' => -1.0],
   'dna' => ['stylisation' => [3, 0.3]], 'pop' => -0.2, 'quality' => 1.2, 'era' => [-1965, 1.5]],
  ['slug' => 'severe',      'name' => 'Critique sévère',       'n' => 35, 'min_votes' => 400, 'bias' => -3,
   'genres' => ['crime' => 0.8, 'drame' => 0.8, 'thriller' => 0.4, 'familial' => -1.0, 'comédie' => -0.4],
   'dna' => ['complexite' => [6, 0.6], 'previsibilite' => [-6, 0.6]], 'pop' => -0.2, 'quality' => 1.6],
];

if ($set === 3) $personas = [
  ['slug' => 'absurde',     'name' => 'Humour absurde',        'n' => 28, 'min_votes' => 400, 'bias' => 1,
   'genres' => ['comédie' => 2.0, 'aventure' => 0.3, 'drame' => -0.8, 'guerre' => -1.2, 'documentaire' => -1.5, 'romance' => -0.6],
   'dna' => ['coherence' => [-4, 0.6], 'dynamique' => [4, 0.4], 'stylisation' => [5, 0.4]], 'pop' => 0.3, 'quality' => 0.4],
  ['slug' => 'social',      'name' => 'Drame social réaliste', 'n' => 30, 'min_votes' => 100, 'bias' => 0,
   'genres' => ['drame' => 1.5, 'histoire' => 0.2, 'science-fiction' => -1.2, 'fantastique' => -1.2, 'animation' => -1.0, 'action' => -0.8],
   'dna' => ['coherence' => [8, 1.0], 'stylisation' => [-5, 0.7], 'intensite' => [6, 0.5]], 'pop' => -0.4, 'quality' => 0.8],
  ['slug' => 'espionnage',  'name' => 'Espionnage et complots', 'n' => 30, 'min_votes' => 500, 'bias' => 1,
   'genres' => ['thriller' => 1.2, 'mystère' => 0.6, 'action' => 0.6, 'crime' => 0.4, 'animation' => -1.5, 'familial' => -1.5, 'romance' => -0.6],
   'dna' => ['complexite' => [5, 0.7], 'coherence' => [5, 0.5]], 'pop' => 0.5, 'quality' => 0.5],
  ['slug' => 'ados',        'name' => 'Films d\'ados',         'n' => 26, 'min_votes' => 800, 'bias' => 2,
   'genres' => ['comédie' => 1.0, 'romance' => 0.8, 'drame' => 0.3, 'guerre' => -1.5, 'western' => -1.5, 'histoire' => -1.0, 'documentaire' => -1.5],
   'dna' => ['previsibilite' => [4, 0.5], 'malaise' => [-3, 0.4]], 'pop' => 0.8, 'quality' => 0.0, 'era' => [2000, 0.8]],
  ['slug' => 'docs_tv',     'name' => 'Sériephile documentaires', 'n' => 18, 'n_movies' => 6, 'min_votes' => 60, 'bias' => 1, 'type' => 'tv',
   'genres' => ['documentaire' => 2.5, 'histoire' => 0.5, 'reality' => -1.5, 'soap' => -2.0, 'animation' => -1.0, 'science-fiction & fantastique' => -1.0],
   'dna' => ['coherence' => [9, 1.0]], 'pop' => 0.0, 'quality' => 0.7],
  ['slug' => 'polar_tv',    'name' => 'Sériephile polars',     'n' => 22, 'n_movies' => 6, 'min_votes' => 150, 'bias' => 1, 'type' => 'tv',
   'genres' => ['crime' => 2.0, 'mystère' => 0.8, 'drame' => 0.5, 'comédie' => -0.6, 'animation' => -1.0, 'reality' => -2.0, 'familial' => -1.5],
   'dna' => ['malaise' => [5, 0.7], 'coherence' => [6, 0.5]], 'pop' => 0.2, 'quality' => 0.6],
  ['slug' => 'spaceopera',  'name' => 'Space opera',           'n' => 28, 'min_votes' => 600, 'bias' => 2,
   'genres' => ['science-fiction' => 1.2, 'aventure' => 1.2, 'action' => 0.6, 'drame' => -0.5, 'romance' => -0.8, 'documentaire' => -2.0],
   'dna' => ['depaysement' => [9, 1.0], 'dynamique' => [5, 0.5]], 'pop' => 0.6, 'quality' => 0.4],
  ['slug' => 'inde',        'name' => 'Comédie dramatique indé', 'n' => 32, 'min_votes' => 150, 'bias' => 1,
   'genres' => ['comédie' => 1.0, 'drame' => 1.0, 'romance' => 0.3, 'action' => -1.2, 'horreur' => -1.2, 'science-fiction' => -0.8],
   'dna' => ['intensite' => [5, 0.6], 'stylisation' => [4, 0.4]], 'pop' => -0.8, 'quality' => 0.8],
  ['slug' => 'romance_tv',  'name' => 'Sériephile romance',    'n' => 20, 'n_movies' => 6, 'min_votes' => 150, 'bias' => 2, 'type' => 'tv',
   'genres' => ['drame' => 1.5, 'comédie' => 0.6, 'crime' => -0.8, 'science-fiction & fantastique' => -0.6, 'reality' => -2.0, 'documentaire' => -1.5],
   'dna' => ['intensite' => [8, 1.0], 'malaise' => [-4, 0.6]], 'pop' => 0.0, 'quality' => 0.5],
  ['slug' => 'indulgent',   'name' => 'Spectateur indulgent',  'n' => 35, 'min_votes' => 1000, 'bias' => 5,
   'genres' => ['action' => 0.6, 'comédie' => 0.6, 'aventure' => 0.4, 'documentaire' => -1.0, 'horreur' => -0.8],
   'dna' => ['dynamique' => [5, 0.5]], 'pop' => 1.0, 'quality' => 0.3],
  ['slug' => 'debutant',    'name' => 'Débutant',              'n' => 10, 'min_votes' => 3000, 'bias' => 2,
   'genres' => ['aventure' => 1.0, 'comédie' => 0.8, 'animation' => 0.4, 'horreur' => -1.5, 'drame' => -0.4],
   'dna' => ['malaise' => [-4, 0.5]], 'pop' => 1.0, 'quality' => 0.4],
  ['slug' => 'nouvelhollywood', 'name' => 'Nouvel Hollywood',  'n' => 32, 'min_votes' => 200, 'bias' => 1,
   'genres' => ['drame' => 0.8, 'crime' => 0.8, 'thriller' => 0.6, 'animation' => -1.5, 'familial' => -1.5, 'fantastique' => -0.8],
   'dna' => ['stylisation' => [4, 0.5], 'malaise' => [4, 0.4]], 'pop' => 0.0, 'quality' => 1.0, 'era' => [-1985, 1.2]],
];

if ($set === 4) $personas = [
  ['slug' => 'asie',        'name' => 'Auteurs asiatiques',    'n' => 30, 'min_votes' => 80, 'bias' => 1,
   'genres' => ['drame' => 1.2, 'romance' => 0.4, 'action' => -0.8, 'science-fiction' => -1.0, 'animation' => -0.5, 'familial' => -1.0],
   'dna' => ['dynamique' => [-5, 0.7], 'stylisation' => [5, 0.5]], 'pop' => -0.4, 'quality' => 0.8,
   'people' => ['Hong Sang-soo' => 1.5, 'Lee Chang-dong' => 1.5, 'Kore-eda' => 1.5, 'Wong Kar-wai' => 1.5, 'Hou Hsiao-hsien' => 1.2, 'Ozu' => 1.2]],
  ['slug' => 'musical',     'name' => 'Comédies musicales',    'n' => 26, 'min_votes' => 200, 'bias' => 2,
   'genres' => ['musique' => 1.5, 'romance' => 0.6, 'comédie' => 0.6, 'horreur' => -2.0, 'guerre' => -1.2, 'crime' => -0.6],
   'dna' => ['stylisation' => [7, 0.8], 'malaise' => [-5, 0.7]], 'pop' => 0.3, 'quality' => 0.4],
  ['slug' => 'survie',      'name' => 'Survie et catastrophe', 'n' => 28, 'min_votes' => 500, 'bias' => 1,
   'genres' => ['aventure' => 1.0, 'thriller' => 1.0, 'action' => 0.5, 'drame' => 0.3, 'comédie' => -0.8, 'romance' => -0.6, 'animation' => -1.0],
   'dna' => ['intensite' => [8, 0.8], 'dynamique' => [6, 0.6]], 'pop' => 0.5, 'quality' => 0.4],
  ['slug' => 'biopic',      'name' => 'Biopics',               'n' => 28, 'min_votes' => 300, 'bias' => 1,
   'genres' => ['histoire' => 1.2, 'drame' => 1.0, 'musique' => 0.4, 'fantastique' => -1.2, 'science-fiction' => -1.2, 'horreur' => -1.5, 'animation' => -1.0],
   'dna' => ['coherence' => [9, 1.0], 'intensite' => [5, 0.5]], 'pop' => 0.2, 'quality' => 0.6],
  ['slug' => 'anim_adulte', 'name' => 'Animation adulte',      'n' => 26, 'min_votes' => 150, 'bias' => 1,
   'genres' => ['animation' => 1.5, 'drame' => 0.6, 'science-fiction' => 0.5, 'familial' => -1.5, 'comédie' => -0.3],
   'dna' => ['complexite' => [5, 0.7], 'malaise' => [3, 0.4]], 'pop' => 0.0, 'quality' => 0.7],
  ['slug' => 'horreur_atmo', 'name' => 'Horreur atmosphérique', 'n' => 30, 'min_votes' => 150, 'bias' => 0,
   'genres' => ['horreur' => 1.5, 'mystère' => 0.8, 'drame' => 0.4, 'action' => -0.8, 'comédie' => -1.0, 'familial' => -1.5],
   'dna' => ['dynamique' => [-4, 0.7], 'stylisation' => [6, 0.6], 'malaise' => [8, 0.6]], 'pop' => 0.0, 'quality' => 0.6],
  ['slug' => 'casse',       'name' => 'Films de casse',        'n' => 28, 'min_votes' => 500, 'bias' => 1,
   'genres' => ['crime' => 1.5, 'thriller' => 0.6, 'comédie' => 0.5, 'horreur' => -1.0, 'romance' => -0.5, 'animation' => -1.0],
   'dna' => ['dynamique' => [6, 0.6], 'complexite' => [4, 0.5]], 'pop' => 0.5, 'quality' => 0.4],
  ['slug' => 'tarantino',   'name' => 'Violence stylisée',     'n' => 30, 'min_votes' => 300, 'bias' => 1,
   'genres' => ['crime' => 1.0, 'action' => 0.6, 'thriller' => 0.5, 'western' => 0.4, 'romance' => -0.8, 'familial' => -1.5, 'animation' => -1.0],
   'dna' => ['stylisation' => [8, 0.8], 'malaise' => [4, 0.4]], 'pop' => 0.2, 'quality' => 0.5,
   'people' => ['Quentin Tarantino' => 1.5, 'Guy Ritchie' => 1.0, 'Robert Rodriguez' => 1.0, 'Park Chan-wook' => 1.0]],
  ['slug' => 'grandpublic_tv', 'name' => 'Sériephile grand public', 'n' => 25, 'n_movies' => 10, 'min_votes' => 500, 'bias' => 2, 'type' => 'tv',
   'genres' => ['drame' => 0.6, 'crime' => 0.6, 'comédie' => 0.6, 'action' => 0.5, 'science-fiction & fantastique' => 0.5, 'reality' => -2.0, 'talk' => -2.0, 'documentaire' => -1.0],
   'dna' => ['dynamique' => [4, 0.4]], 'pop' => 1.2, 'quality' => 0.4],
  ['slug' => 'jeunesse_tv', 'name' => 'Sériephile jeunesse animée', 'n' => 18, 'n_movies' => 6, 'min_votes' => 100, 'bias' => 2, 'type' => 'tv',
   'genres' => ['animation' => 1.5, 'familial' => 1.2, 'comédie' => 0.6, 'crime' => -1.5, 'drame' => -0.5, 'reality' => -2.0],
   'dna' => ['malaise' => [-6, 1.0]], 'pop' => 0.3, 'quality' => 0.4],
  ['slug' => 'experimental', 'name' => 'Cinéma expérimental',  'n' => 30, 'min_votes' => 30, 'bias' => 0,
   'genres' => ['drame' => 0.6, 'documentaire' => 0.4, 'fantastique' => 0.3, 'action' => -1.2, 'comédie' => -0.6, 'familial' => -1.5],
   'dna' => ['stylisation' => [8, 1.0], 'coherence' => [-3, 0.4], 'complexite' => [7, 0.5]], 'pop' => -1.5, 'quality' => 0.8],
  ['slug' => 'debutant_horreur', 'name' => 'Débutant horreur', 'n' => 10, 'min_votes' => 2000, 'bias' => 2,
   'genres' => ['horreur' => 1.5, 'thriller' => 0.6, 'mystère' => 0.3, 'romance' => -1.0, 'animation' => -1.0, 'documentaire' => -2.0],
   'dna' => ['malaise' => [6, 0.8]], 'pop' => 1.0, 'quality' => 0.3],
];

// ── Marottes cachées tirées au hasard (un humain ne peut les deviner qu'en lisant finement les notes) ──
$allGenres = ['drame', 'comédie', 'action', 'aventure', 'animation', 'crime', 'thriller', 'romance', 'familial', 'horreur',
              'mystère', 'science-fiction', 'fantastique', 'documentaire', 'guerre', 'histoire', 'musique', 'western'];
foreach ($personas as &$p) {
    $p['type'] ??= 'movie';
    $p['noise'] = 1.0 + mt_rand(0, 100) / 100;               // 1 à 2 points de bruit sur l'appréciation
    // Pré-goût (sans marottes) pour choisir des marottes plausibles dans SON univers
    $pre = eval_rank_pool($pool, $p, $cast);
    $top = array_slice($pre, 0, 300);
    $dirs = array_values(array_unique(array_filter(array_map(fn($k) => $pool[$k]['people'] ?? null, $top))));
    shuffle($dirs);
    foreach (array_slice($dirs, 0, 2) as $d) $p['people'][$d] = ($p['people'][$d] ?? 0) + 1.0;
    $actors = [];
    foreach ($top as $k) foreach (array_slice($cast[$pool[$k]['id']] ?? [], 0, 3) as $a) $actors[$a] = ($actors[$a] ?? 0) + 1;
    $actors = array_keys(array_filter($actors, fn($n) => $n >= 2));
    shuffle($actors);
    if ($actors) $p['actors'] = [$actors[0] => 0.8];
    $free = array_values(array_diff($allGenres, array_keys($p['genres'])));
    shuffle($free);
    $p['genres'][$free[0]] = ($p['genres'][$free[0]] ?? 0) - 0.8;   // genre détesté en secret
}
unset($p);

// ── Génération des notes ─────────────────────────────────────────────────────
$truth = [];
$sheets = [];
foreach ($personas as $i => $p) {
    $uid = sprintf($set === 1 ? 'EVAL-PERSONA-%02d' : 'EVAL-P%d-%02d', ...($set === 1 ? [$i + 1] : [$set, $i + 1]));
    db_execute('DELETE FROM ratings WHERE user_id = ?', [$uid]);
    db_execute('DELETE FROM series_ratings WHERE user_id = ?', [$uid]);
    db_execute('DELETE FROM recommendation_feedback WHERE user_id = ?', [$uid]);
    db_execute('DELETE FROM users WHERE id = ?', [$uid]);
    db_execute("INSERT INTO users (id, username, role, exploration_rate, created_at) VALUES (?, ?, 'user', 0.15, NOW())",
               [$uid, 'Profil test · ' . $p['name']]);

    $util = eval_utilities($pool, $p, $cast);                     // [key => z] pour films ET séries
    $rated = [];
    $plan = $p['type'] === 'tv' ? ['tv' => $p['n'], 'movie' => $p['n_movies'] ?? 0] : ['movie' => $p['n'], 'tv' => 0];
    foreach ($plan as $type => $n) {
        if ($n <= 0) continue;
        // Ce qu'il a vu : surtout ce qui lui plaît, mais aussi des titres connus (tout le monde voit des succès)
        $cands = [];
        foreach ($util[$type] as $k => $z) {
            $v = (int)($pool[$k]['tmdb_votes'] ?? 0);
            if ($v < max($p['min_votes'], 50)) continue;
            $cands[$k] = exp(1.1 * $z) * log10(max(10, $v));
        }
        foreach (eval_weighted_sample($cands, $n) as $k) {
            $z = $util[$type][$k];
            $like = (int)max(-10, min(10, round($p['bias'] + 2.8 * $z + eval_gauss() * $p['noise'])));
            $scores = [];
            foreach (CRITERIA as $c) {
                $d = $pool[$k]['dna'][$c] ?? null;
                $scores[$c] = ($d === null || mt_rand(0, 99) < 20) ? null : (float)max(-10, min(10, round($d + eval_gauss() * 2)));
            }
            $filled = count(array_filter($scores, fn($s) => $s !== null));
            if ($filled === 0) { $c = CRITERIA[mt_rand(0, 7)]; $scores[$c] = (float)round($pool[$k]['dna'][$c] ?? 0); $filled = 1; }
            if ($type === 'movie') {
                db_execute('INSERT INTO ratings (user_id, movie_id, scores, like_score, is_liked, rating_weight, rated_at)
                            VALUES (?, ?, ?, ?, ?, ?, CURDATE() + INTERVAL 12 HOUR - INTERVAL ? DAY)',
                           [$uid, $pool[$k]['id'], json_encode($scores), $like, $like > 0 ? 1 : 0, round($filled / 8, 2), mt_rand(1, 300)]);
            } else {
                db_execute('INSERT INTO series_ratings (user_id, series_id, scores, like_score, is_liked, rating_weight, rated_at)
                            VALUES (?, ?, ?, ?, ?, ?, CURDATE() + INTERVAL 12 HOUR - INTERVAL ? DAY)',
                           [$uid, $pool[$k]['local_id'], json_encode($scores), $like, $like > 0 ? 1 : 0, round($filled / 8, 2), mt_rand(1, 300)]);
            }
            $rated[] = ['key' => $k, 'type' => $type, 'title' => $pool[$k]['title'], 'year' => $pool[$k]['year'],
                        'genres' => $pool[$k]['genres'], 'people' => $pool[$k]['people'], 'like' => $like, 'scores' => $scores];
        }
    }
    usort($rated, fn($a, $b) => $b['like'] <=> $a['like']);
    $sheets[$uid] = ['name' => $p['name'], 'ratings' => $rated];
    $truth[$uid]  = ['persona' => $p, 'z' => $util];
    printf("%s  %-26s %2d notes, appréciation moyenne %+.1f\n", $uid, $p['name'], count($rated),
           array_sum(array_column($rated, 'like')) / max(1, count($rated)));
}

file_put_contents("$out/truth.json", json_encode($truth));
file_put_contents("$out/sheets.json", json_encode($sheets, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo "\nÉcrit : $out/truth.json (caché) et $out/sheets.json\n";
