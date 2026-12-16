<?php
/**
 * TEMP/eval_reco/personas.php — Crée des spécimens FICTIFS pour évaluer le Séquenceur.
 *
 * À LANCER UNIQUEMENT SUR UNE COPIE LOCALE DE LA BASE (jamais en prod) : écrit dans users et ratings.
 * Chaque profil a un goût CACHÉ (genres, critères ADN, notoriété, époque, + des « marottes » tirées au
 * hasard : réalisateurs, acteur, genre détesté). Ses notes sont générées à partir de ce goût, avec du bruit.
 * Le goût caché sert ensuite de vérité terrain pour noter les recos (voir score.php).
 *
 * Usage : php TEMP/eval_reco/personas.php --out=<dossier>     (recrée les profils à l'identique : graine fixe)
 * Sorties : <out>/truth.json (goût caché, NE PAS montrer aux juges), <out>/sheets.json (notes visibles)
 */
if (php_sapi_name() !== 'cli') exit("CLI uniquement.\n");
require_once __DIR__ . '/../../config/settings.php';
require_once __DIR__ . '/../../functions/core_db.php';
require_once __DIR__ . '/../../functions/recommendation_logic.php';
require_once __DIR__ . '/../../functions/ratings_logic.php';
require_once __DIR__ . '/lib.php';

$out = getopt('', ['out:'])['out'] ?? exit("--out=<dossier> requis\n");
@mkdir($out, 0777, true);
if (DB_NAME !== 'adnmovie_eval') exit("Refus : la base n'est pas la copie d'évaluation (DB_NAME = " . DB_NAME . ").\n");

mt_srand(20261216);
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
    $uid = sprintf('EVAL-PERSONA-%02d', $i + 1);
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
                            VALUES (?, ?, ?, ?, ?, ?, NOW() - INTERVAL ? DAY)',
                           [$uid, $pool[$k]['id'], json_encode($scores), $like, $like > 0 ? 1 : 0, round($filled / 8, 2), mt_rand(1, 300)]);
            } else {
                db_execute('INSERT INTO series_ratings (user_id, series_id, scores, like_score, is_liked, rating_weight, rated_at)
                            VALUES (?, ?, ?, ?, ?, ?, NOW() - INTERVAL ? DAY)',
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
