<?php
// Tests CLI du moteur pur (aucune BDD) : php TEMP/test_similarity.php
require __DIR__ . '/../functions/similarity_core.php';
require __DIR__ . '/../functions/criteria.php';   // rating_pick_axis (critère proposé à la notation)

$fails = 0;
function check(string $name, bool $cond, string $info = ''): void {
    global $fails; if (!$cond) $fails++;
    echo ($cond ? '  ok   ' : '  FAIL ') . $name . ($info ? "  [$info]" : '') . "\n";
}
$crit = ['complexite','previsibilite','intensite','malaise','stylisation','dynamique','depaysement','coherence'];
$dna = fn(array $v) => array_combine($crit, $v);
$mk = fn($key, $genres, $v, $o = []) => $o + ['key'=>$key,'type'=>'movie','genres'=>$genres,'dna'=>$dna($v),
        'samples'=>array_fill_keys($crit, 8),'people'=>null,'year'=>2005,'votes'=>30,'collection_id'=>0];

$hp1 = ['type'=>'movie','genres'=>['Aventure','Fantastique','Familial'],'people'=>'Chris Columbus','year'=>2001,
        'collection_id'=>1241,'dna'=>$dna([2,6,3,-3,5,4,8,-2])];

echo "Ranking « Dans le même genre » (réf. Harry Potter 1)\n";
$cands = [
  $mk('hp2',    ['Aventure','Fantastique'], [2,6,3,-3,5,4,8,-2], ['collection_id'=>1241,'people'=>'Chris Columbus']),
  $mk('narnia', ['Aventure','Fantastique','Familial'], [1,5,2,-3,5,4,8,-1], ['year'=>2005]),
  $mk('lotr',   ['Aventure','Fantastique'], [3,3,5,0,6,5,9,-3], ['year'=>2001,'collection_id'=>119]),
  $mk('lotr2',  ['Aventure','Fantastique'], [3,3,5,0,6,5,9,-3], ['year'=>2002,'collection_id'=>119]),
  $mk('lotr3',  ['Aventure','Fantastique'], [3,3,5,0,6,5,9,-3], ['year'=>2003,'collection_id'=>119]),
  $mk('horror', ['Horreur','Thriller'],     [2,6,3,-3,5,4,8,-2]),          // ADN quasi identique, mauvais genre
  $mk('drama',  ['Drame'],                  [-8,-6,7,8,-5,-7,-9,9]),         // aux antipodes
  $mk('sparse', ['Aventure','Fantastique'], [2,6,3,-3,5,4,8,-2], ['samples'=>array_fill_keys($crit,1),'votes'=>1]),
];
$ranked = sim_rank($hp1, $cands, 12);
$keys = array_column($ranked, 'key');
echo '  → ' . implode(', ', array_map(fn($c) => $c['key'].' '.round($c['sim_score'],2), $ranked)) . "\n";

check('la saga de référence est exclue du carrousel générique', !in_array('hp2', $keys));
check('Narnia (même univers/genres/ADN) est #1', ($keys[0] ?? '') === 'narnia');
check('film à ADN identique mais genre opposé est derrière les fantasy', array_search('horror',$keys) === false || array_search('horror',$keys) > array_search('narnia',$keys));
check('contenu aux antipodes écarté (seuil)', !in_array('drama', $keys));
check('plafond par saga (max 2 Seigneur des Anneaux)', count(array_filter($keys, fn($k) => str_starts_with($k,'lotr'))) <= SIM_PER_COLLECTION_CAP);
$s1 = sim_score($hp1, $cands[7])['score']; $s2 = sim_score($hp1, $mk('full',['Aventure','Fantastique'],[2,6,3,-3,5,4,8,-2]))['score'];
check('ADN d\'un seul vote atténué vs ADN solide', $s1 < $s2, round($s1,3).' < '.round($s2,3));

echo "\nCritères manquants\n";
$partial = $mk('p', ['Aventure'], [2,6,3,-3,5,4,8,-2]); $partial['dna'] = array_slice($partial['dna'], 0, 5, true);
check('comparaison sur critères communs (pas de 0 implicite)', sim_dna_similarity($hp1['dna'], $partial['dna'], array_fill_keys($crit, 8)) > 0.9);
check('moins de 4 critères communs → pas de score', sim_dna_similarity($hp1['dna'], array_slice($partial['dna'],0,3,true)) === null);

echo "\nGenres\n";
check('normalisation séries TMDB', sim_normalize_genres(['Sci-Fi & Fantasy']) === ['science-fiction','fantastique']);
check('JSON string accepté', sim_normalize_genres('["Drame","Action"]') === ['drame','action']);
check('genres vides → null (poids redistribué)', sim_genre_similarity([], ['drame']) === null);

echo "\nRecommandations personnelles (voisins notés)\n";
// Spécimen qui n'a noté que de l'horreur, et l'a aimée
$n = fn($key, $g, $v, $like, $o = []) => $mk($key, $g, $v, $o) + ['like' => $like];
$horrorFan = [
  $n('halloween',  ['Horreur','Thriller'], [-4, 5, 3, 6, 2, 5, 0, 1], 8, ['people'=>'John Carpenter']),
  $n('scream',     ['Horreur','Mystère'],  [-2, 3, 3, 5, 3, 6, 0, 1], 7),
  $n('conjuring',  ['Horreur'],            [-1, 4, 5, 7, 4, 4, 1, 2], 9),
  $n('hereditary', ['Horreur','Drame'],    [ 4,-3, 6, 9, 6, 1, 0, 3], 6),
  $n('texas',      ['Horreur'],            [-5, 5, 2, 8, 1, 6, 0, 2], 6),
];
$cand = [
  'shrek'      => $mk('shrek',  ['Animation','Comédie','Fantastique','Familial'], [-7, 7, 2,-6, 6, 4, 7,-6], ['votes'=>40,'samples'=>array_fill_keys($crit, 25)]),
  'shrek_style'=> $mk('shrek2', ['Animation','Familial'], [-3, 4, 2,-3, 7, 5, 4,-2]),   // proche par la stylisation seule
  'slasher'    => $mk('friday', ['Horreur'], [-4, 5, 2, 7, 1, 6, 0, 1]),
  'insidious'  => $mk('insid',  ['Horreur','Thriller'], [-1, 3, 5, 7, 4, 4, 1, 2]),
  'drame'      => $mk('drame',  ['Drame'], [ 1, 0, 7, 2,-2,-3,-4, 8]),
];
$r = reco_rank($cand, $horrorFan, 6);
$keys = array_column($r, 'key');
echo '  → ' . implode(', ', array_map(fn($c) => $c['key'].' '.round($c['reco']['score'],2), $r)) . "\n";
check('Shrek jamais recommandé à un fan d\'horreur', !in_array('shrek', $keys) && !in_array('shrek2', $keys), 'shrek='.round(reco_predict($cand['shrek'], $horrorFan)['score'],2).' shrek2='.round(reco_predict($cand['shrek_style'], $horrorFan)['score'],2));
check('les films d\'horreur sortent en tête', array_slice($keys, 0, 2) == ['insid','friday'] || array_slice($keys, 0, 2) == ['friday','insid']);
check('drame social écarté', !in_array('drame', $keys));
$p = reco_predict($cand['slasher'], $horrorFan);
check('raison = un film aimé proche', in_array($horrorFan[$p['anchor']]['key'], ['halloween','texas','scream']), $horrorFan[$p['anchor']]['key'] ?? '-');

// Même ADN, mais le spécimen a détesté ces films → rien à recommander dans cette zone
$hater = array_map(fn($x) => ['like' => -7] + $x, $horrorFan);
check('voisins détestés → score négatif', reco_predict($cand['slasher'], $hater)['score'] < 0);
check('voisins détestés → pas recommandé', reco_rank([$cand['slasher']], $hater, 6) === []);

// Goût mixte : il aime le surnaturel, déteste le gore
$mixed = [
  $n('conjuring', ['Horreur'], [-1, 4, 5, 7, 4, 4, 1, 2], 9),
  $n('insid0',    ['Horreur'], [-1, 3, 5, 6, 4, 4, 1, 2], 8),
  $n('annabelle', ['Horreur'], [-2, 5, 4, 7, 3, 4, 1, 2], 7),
  $n('texas',     ['Horreur'], [-5, 6, 1, 9, 0, 7,-1, 3], -8),
  $n('saw',       ['Horreur'], [-3, 4, 1, 9,-1, 7,-1, 3], -6),
  $n('hostel',    ['Horreur'], [-5, 6, 0, 9, 0, 6, 0, 3], -7),
];
$sup  = reco_predict($cand['insidious'], $mixed)['score'];
$gore = reco_predict($mk('gore', ['Horreur'], [-4, 6, 1, 9, 0, 7, 0, 3]), $mixed)['score'];
check('il distingue surnaturel aimé et gore détesté', $sup > 0.2 && $gore < 0, round($sup,2).' / '.round($gore,2));

// Un seul film voisin proche (coïncidence) ne suffit pas
$lone = [$n('one', ['Horreur'], [-4, 5, 3, 6, 2, 5, 0, 1], 10)];
check('un seul voisin ne fait pas une recommandation forte', reco_predict($cand['slasher'], $lone)['score'] < 0.4);

echo "\nGoût appris (cas réel : Ghibli aimés, animation américaine décevante, note médiane ≈ 4)\n";
// Échelle personnelle centrée sur 4 : un 3 est un « bof », pas un « aimé »
$rel = reco_relative_likes([['like' => 4], ['like' => 3], ['like' => 8], ['like' => 4], ['like' => 0], ['like' => 5]]);
check('note relative : un 3 est négatif pour qui note autour de 4', $rel[1]['w'] < 0 && $rel[2]['w'] > 0.5, round($rel[1]['w'], 2) . ' / ' . round($rel[2]['w'], 2));

// ADN : [complexité, prévisibilité, intensité, malaise, stylisation, dynamique, dépaysement, cohérence]
$cinephile = reco_relative_likes([
  $n('porco',    ['Animation','Aventure'],    [ 1, 1, 3,-1, 7, 5, 9, 0], 8),
  $n('chateau',  ['Animation','Fantastique'], [ 1, 1, 1, 0, 8, 0, 8,-1], 8),
  $n('mononoke', ['Animation','Aventure'],    [ 1, 2, 7,-1, 9,-7, 8, 1], 8),
  $n('seven',    ['Thriller','Crime'],        [ 5,-1, 6, 8, 4, 5, 0, 4], 8),
  $n('nocountry',['Thriller','Crime'],        [ 1, 1, 2, 7, 7, 4, 3, 4], 8),
  $n('ratatouille',['Animation','Familial'],  [-3, 5, 3,-4, 5, 3, 6,-2], 3),
  $n('luck',     ['Animation','Familial'],    [-3, 5, 4,-2, 5, 4, 6,-3], -2),
  $n('vicev',    ['Animation','Familial'],    [-1, 5, 9,-2, 8, 4, 5, 0], 4),
  $n('americanpie',['Comédie'],               [-3, 7, 6,-3, 3, 1,-2, 3], -3),
  $n('brice',    ['Comédie'],                 [-4, 5, 4,-6, 2, 3, 2, 5], -2),
  $n('fightclub',['Thriller'],                [ 4,-1, 2, 8,-2, 3, 5, 2], 4),
  $n('incendies',['Drame','Guerre'],          [ 6, 1, 6, 1, 3, 1, 2, 6], 9),
]);
$W = reco_learn_weights($cinephile);
$M = reco_taste_model($cinephile);
$opt = ['weights' => $W, 'taste_model' => $M];
check('critère décisif appris : la prévisibilité pèse plus que le rythme', $W['previsibilite'] > 1.5 * $W['dynamique'], round($W['previsibilite'], 2) . ' vs ' . round($W['dynamique'], 2));
check('sens appris : moins c\'est prévisible, plus il aime', $M['previsibilite']['r'] < 0, round($M['previsibilite']['r'], 2));
$kiki  = $mk('kiki',  ['Animation','Familial'], [ 0, 1, 4,-1, 8, 2, 8, 0]);   // Ghibli : imprévisible, stylisé
$pixar = $mk('pixar', ['Animation','Familial'], [-2, 6, 5,-3, 6, 4, 6,-1]);   // studio américain : prévisible
$zod   = $mk('zodiac',['Thriller','Crime'],     [ 6,-2, 4, 6, 3, 2,-1, 7]);
$rk = array_column(reco_rank(['kiki' => $kiki, 'pixar' => $pixar, 'zodiac' => $zod], $cinephile, 6, $opt), 'key');
echo '  → ' . implode(', ', $rk) . "\n";
check('« animation » ne veut rien dire : le Ghibli passe, le Pixar non', in_array('kiki', $rk) && !in_array('pixar', $rk));
check('le thriller dans la lignée est recommandé', in_array('zodiac', $rk));
check('page jamais vide : des notes modestes produisent quand même un classement', count(reco_rank([$kiki, $zod], $cinephile, 6, $opt)) >= 1);
check('accord au radar : critères insuffisants → neutre', reco_profile_fit(['malaise' => 3], ['malaise' => ['avg' => 2, 'var' => 4]]) === null);

echo "\nExploration : seulement avec un cœur fiable\n";
$horrorOpt = reco_options_from_neighbours(reco_relative_likes($horrorFan));
$alien = $mk('alien', ['Science-Fiction','Action'], [-2, 4, 4, 7, 4, 5, 2, 2]);
check('5 notes : pas d\'exploration (goût pas encore connu)', reco_explore($cand + ['alien' => $alien], reco_relative_likes($horrorFan), 2, [], $horrorOpt) === []);
check('pas de cœur tranché (tous les critères autour de 1) → pas d\'exploration',
      reco_explore_core(array_fill(0, 20, ['dna' => []]), array_fill_keys(['a','b','c','d'], 1.0)) === null);

echo "\nExploration par l'ADN : même cœur, autre emballage\n";
// Décisifs : imprévisibilité et malaise. Indifférents : rythme, dépaysement (et le reste, constant).
// ADN : [complexité, prévisibilité, intensité, malaise, stylisation, dynamique, dépaysement, cohérence]
$tfRows = [];
foreach ([[-6, 8, 6, 0], [-5, 7, 2, 2], [-4, 9, 7,-1], [-6, 8, 4, 1], [-5, 9, 3, 0], [-4, 7, 6, 2], [-6, 9, 5,-1], [-5, 8, 2, 1]] as $k => [$pr, $ma, $dy, $de])
    $tfRows[] = $n("l$k", ['Thriller'], [2, $pr, 5, $ma, 3, $dy, $de, 5], 9 - $k % 2);
foreach ([[6,-3, 6, 1], [5,-2, 3, 0], [7,-4, 5, 2], [4,-1, 2,-1], [6,-2, 4, 1], [5,-3, 7, 0], [7,-1, 3, 2], [4,-4, 5,-1]] as $k => [$pr, $ma, $dy, $de])
    $tfRows[] = $n("d$k", ['Comédie'], [2, $pr, 5, $ma, 3, $dy, $de, 5], 1 + $k % 2);
$thrillerFan = reco_relative_likes($tfRows);   // 16 notes : assez pour connaître son cœur
$to = reco_options_from_neighbours($thrillerFan);
$dec = array_keys(array_filter($to['weights'], fn($w) => $w >= 1.0));
sort($dec);
check('critères décisifs appris : imprévisibilité et malaise', $dec === ['malaise', 'previsibilite'], implode(', ', $dec));
check('16 notes, critères tranchés → cœur fiable', reco_explore_core($thrillerFan, $to['weights']) !== null);
$exC = [
  'polar'   => $mk('polar',   ['Thriller'], [2,-5,5, 8,3, 5, 0,5]),   // le même film, encore : pas une exploration
  'cheval'  => $mk('cheval',  ['Science-Fiction', 'Thriller'], [2,-5,5, 8,3,-6, 9,5]),   // même cœur, lent et dépaysant, un genre nouveau
  'ailleurs' => $mk('ailleurs', ['Animation'], [2,-5,5, 8,3,-6, 9,5]),     // même cœur, mais un genre qu'il ne regarde jamais
  'western' => $mk('western', ['Western'],  [2, 6,5, 1,3, 4, 7,5]),   // emballage nouveau, mais cœur infidèle
];
$ex = array_column(reco_explore($exC, $thrillerFan, 2, [], $to), 'key');
echo '  → ' . (implode(', ', $ex) ?: '(aucun)') . "\n";
check('cheval de Troie : même cœur (imprévisible, dérangeant), emballage nouveau (lent, dépaysant)', in_array('cheval', $ex));
check('un énième polar identique n\'est pas une exploration', !in_array('polar', $ex));
check('pas d\'exploration entièrement hors de ses genres (moins de la moitié des genres déjà aimés)', !in_array('ailleurs', $ex));
check('un western prévisible n\'est pas une exploration (étiquette nouvelle, cœur infidèle)', !in_array('western', $ex));
check('nouveauté : 0 pour un emballage déjà aimé, élevée pour un emballage inédit',
      reco_explore_novelty($exC['polar'], $thrillerFan, ['dynamique', 'depaysement']) < 0.1
      && reco_explore_novelty($exC['cheval'], $thrillerFan, ['dynamique', 'depaysement']) > 0.8);
$sagaC = ['suite' => $mk('suite', ['Science-Fiction'], [2,-5,5, 8,3,-6, 9,5], ['collection_id' => 42])];
check('la suite d\'une saga notée n\'est jamais une exploration', reco_explore($sagaC, $thrillerFan, 2, [], ['sagas' => [42 => 0.8]] + $to) === []);

echo "\nCatalogue : sorti, long métrage, connu, bien noté\n";
$today = '2026-12-05';
$dnaA  = [ 5,-4, 7, 8, 3, 3,-3, 8];
check('pas encore sorti (date future) → écarté', !reco_is_eligible(['release' => '2027-03-01', 'year' => 2027], $today));
check('sans date ni année (projet « Untitled ») → écarté', !reco_is_eligible(['year' => null], $today));
check('court-métrage (1 min) → écarté', !reco_is_eligible(['year' => 1900, 'runtime' => 1], $today));
check('confidentiel (8 votes TMDB) → écarté', !reco_is_eligible(['year' => 1973, 'tmdb_votes' => 8], $today));
check('classique connu → recommandable', reco_is_eligible(['year' => 2007, 'runtime' => 157, 'tmdb_votes' => 12000, 'release' => '2007-05-17'], $today));
check('durée inconnue (0) → acceptée', reco_is_eligible(['year' => 2010, 'runtime' => 0], $today));
$classic = $mk('zodiac',  ['Thriller'], $dnaA, ['tmdb_avg' => 7.7, 'tmdb_votes' => 11000]);
$obscure = $mk('bmovie',  ['Thriller'], $dnaA, ['tmdb_avg' => 5.8, 'tmdb_votes' => 40]);
$unknown = $mk('inconnu', ['Thriller'], $dnaA, ['oracle_like' => 4]);   // pas d'audience : repli sur l'Oracle
$rk = array_column(reco_rank([$obscure, $unknown, $classic], $cinephile, 6, $opt), 'key');
echo '  → ' . implode(', ', $rk) . "\n";
check('à ressemblance égale, le classique reconnu passe devant la série B', ($rk[0] ?? '') === 'zodiac');
check('qualité × notoriété : 0,35 < série B < film inconnu < classique ≤ 1',
      reco_audience_factor($obscure) < reco_audience_factor($unknown) && reco_audience_factor($unknown) < reco_audience_factor($classic) && reco_audience_factor($classic) <= 1.0,
      round(reco_audience_factor($obscure), 2) . ' / ' . round(reco_audience_factor($unknown), 2) . ' / ' . round(reco_audience_factor($classic), 2));
check('backtest : audience désactivable', count(reco_rank([$mk('x', ['Thriller'], $dnaA, ['year' => null])], $cinephile, 6, $opt + ['audience' => false])) === 1);

echo "\nSagas\n";
$sagaFan = reco_relative_likes([
  $n('lotr2',  ['Aventure','Fantastique'], [ 1, 2, 6, 1, 7, 6, 9,-2], 9, ['collection_id' => 119]),
  $n('retour', ['Aventure','Comédie'],     [ 0, 4, 4,-2, 5, 6, 6, 0], 8),
  $n('momie',  ['Aventure','Action'],      [-2, 5, 3, 0, 4, 7, 7,-3], 7),
  $n('saw',    ['Horreur'],                [ 0, 2, 2, 9, 2, 6, 0, 2], 1, ['collection_id' => 2906]),
  $n('pianiste',['Drame','Guerre'],        [ 3, 0, 9, 7, 3, 1, 1, 9], 7),
]);
$so = reco_options_from_neighbours($sagaFan);
$lotr1 = $mk('lotr1', ['Aventure','Fantastique'], [ 1, 2, 5, 0, 7, 5, 9,-1], ['collection_id' => 119]);
$twin  = $mk('twin',  ['Aventure','Fantastique'], [ 1, 2, 5, 0, 7, 5, 9,-1]);
$saw2  = $mk('saw2',  ['Horreur'],                [ 0, 2, 2, 9, 2, 6, 0, 2], ['collection_id' => 2906]);
$pl = reco_predict($lotr1, $sagaFan, $so); $pt = reco_predict($twin, $sagaFan, $so); $ps = reco_predict($saw2, $sagaFan, $so);
check('suite d\'un film aimé : bonus (La Communauté pour qui a aimé Les Deux Tours)', $pl['saga'] > 0.1 && $pl['score'] > $pt['score'], round($pl['score'], 2) . ' > ' . round($pt['score'], 2));
check('suite d\'un film détesté : malus', $ps['saga'] < 0, round($ps['saga'], 2));

echo "\nSérie B et mélange des cartes\n";
// Fan d'horreur de niche : le film qui résonne le plus est peu connu ; des drames populaires le doublent
$nicheFan = reco_relative_likes([
  $n('incant',  ['Horreur'], [ 1,-3, 5, 9, 4, 3, 2, 1], 9),
  $n('sadness', ['Horreur'], [ 0,-2, 6, 9, 3, 6, 1, 1], 8),
  $n('bakemono',['Horreur'], [ 1,-1, 4, 8, 5, 3, 2, 0], 6),
  $n('wolf',    ['Horreur'], [ 0,-2, 5, 9, 3, 7, 1, 1], 8),
  $n('drama',   ['Drame'],   [ 2, 1, 6, 4, 1, 2,-2, 6], 6),
]);
$no = reco_options_from_neighbours($nicheFan);
$cands = [
  $mk('j-horreur', ['Horreur'], [ 1,-3, 5, 9, 4, 4, 2, 1], ['tmdb_avg' => 6.4, 'tmdb_votes' => 90]),   // niche, résonne fort
  $mk('drame1',    ['Drame'],   [ 2, 0, 6, 5, 1, 3,-1, 5], ['tmdb_avg' => 8.0, 'tmdb_votes' => 9000]),
  $mk('drame2',    ['Drame'],   [ 2, 1, 6, 5, 2, 2,-1, 5], ['tmdb_avg' => 7.9, 'tmdb_votes' => 7000]),
  $mk('thriller',  ['Thriller'],[ 1,-1, 5, 7, 2, 4, 0, 3], ['tmdb_avg' => 7.6, 'tmdb_votes' => 5000]),
];
$sc   = reco_score_candidates($cands, $nicheFan, $no);
$main = reco_rank_scored($sc, 6, $no);
$top2 = array_slice($main, 0, 2);
$b    = reco_pick_serie_b($sc, $top2);
echo '  → liste : ' . implode(', ', array_column($main, 'key')) . ' ; série B : ' . ($b['key'] ?? '—') . "\n";
check('notoriété adoucie : une niche qui résonne fort reste dans la liste', in_array('j-horreur', array_column($main, 'key')));
$taken = array_values(array_filter($sc, fn($c) => $c['key'] !== 'j-horreur'));   // les classiques retenus sans elle
$b2 = reco_pick_serie_b($sc, array_slice($taken, 0, 1));
check('la série B récupère la niche quand les classiques l\'ont évincée', ($b2['key'] ?? '') === 'j-horreur',
      ($b2['key'] ?? '—') . ', qualité × notoriété ' . round($b2['reco']['audience'] ?? 0, 2) . ', résonance brute ' . round($b2['reco']['raw'] ?? 0, 2));
check('pas de série B si rien de modeste ne résonne assez', reco_pick_serie_b($sc, [['key' => 'x', 'collection_id' => 0, 'reco' => ['raw' => 99, 'score' => 99]]]) === null);

$cards = ['A', 'B', 'C', 'D', 'x1', 'x2'];
$posSeen = []; $firstSeen = [];
for ($k = 1; $k <= 60; $k++) {
    $seed = $k * 7919;
    $r = function (int $min, int $max) use (&$seed): int { $seed = ($seed * 1103515245 + 12345) & 0x7fffffff; return $min + $seed % ($max - $min + 1); };
    $out = reco_shuffle($cards, $r);
    if (count($out) !== 6 || array_diff($cards, $out)) { check('mélange sans perte ni doublon', false); break; }
    foreach ($out as $pos => $v) if ($v[0] === 'x') $posSeen[$pos] = true;
    $firstSeen[$out[0]] = true;
}
ksort($posSeen);
check('les cartes spéciales tombent à toutes les positions', count($posSeen) === 6, 'positions vues : ' . implode(',', array_map(fn($p) => $p + 1, array_keys($posSeen))));
check('la 1re carte n\'est pas toujours la meilleure (rien à déduire de l\'ordre)', count($firstSeen) >= 4, count($firstSeen) . ' cartes différentes en tête');
$s1 = 42; $s2 = 42;
$r1 = function (int $a, int $b) use (&$s1): int { $s1 = ($s1 * 1103515245 + 12345) & 0x7fffffff; return $a + $s1 % ($b - $a + 1); };
$r2 = function (int $a, int $b) use (&$s2): int { $s2 = ($s2 * 1103515245 + 12345) & 0x7fffffff; return $a + $s2 % ($b - $a + 1); };
check('même graine → même ordre (stable au rechargement)', reco_shuffle($cards, $r1) === reco_shuffle($cards, $r2));

echo "\nCritère caché « notoriété »\n";
$fm = fn($votes, $type = 'movie') => reco_hidden_fame(['tmdb_votes' => $votes, 'type' => $type]);
check('échelle films : 10 votes ≈ −9, 2 000 ≈ 0, 1 million ≈ +10', $fm(10) < -8 && abs($fm(2000)) < 0.5 && $fm(1000000) > 9.5,
      round($fm(10), 1) . ' / ' . round($fm(2000), 1) . ' / ' . round($fm(1000000), 1));
check('échelle séries : 200 votes ≈ 0 (une série suivie a moins de votes qu\'un film)', abs($fm(200, 'tv')) < 0.5 && $fm(30000, 'tv') > 8);
check('votes inconnus → critère absent', reco_hidden_fame(['tmdb_votes' => null]) === null);

// Deux spécimens, mêmes ADN « visibles », goûts opposés sur la notoriété
$mkf = fn($key, $dna, $votes, $like = null) => reco_with_hidden_fame($mk($key, ['Drame'], $dna, ['tmdb_votes' => $votes, 'tmdb_avg' => 7.0]) + ($like !== null ? ['like' => $like] : []));
$v = [[2, 0, 6, 5, 3, 2, 1, 4], [3,-1, 5, 6, 2, 3, 0, 4], [2, 1, 6, 4, 3, 2, 1, 5], [1, 0, 7, 5, 4, 1, 2, 4], [2,-1, 6, 5, 3, 2, 1, 3], [3, 0, 5, 6, 2, 2, 0, 4]];
$nicheLover = reco_relative_likes([
  $mkf('n1', $v[0], 60, 9), $mkf('n2', $v[1], 120, 9), $mkf('n3', $v[2], 80, 8),
  $mkf('b1', $v[3], 900000, 2), $mkf('b2', $v[4], 500000, 1), $mkf('b3', $v[5], 700000, 3),
]);
$blockLover = array_map(fn($x) => ['like' => 10 - $x['like']] + $x, $nicheLover);
$blockLover = reco_relative_likes($blockLover);
$confid = $mkf('confid', [2, 0, 6, 5, 3, 2, 1, 4], 150);
$bb     = $mkf('bb',     [2, 0, 6, 5, 3, 2, 1, 4], 800000);
$on = reco_options_from_neighbours($nicheLover);
$ob = reco_options_from_neighbours($blockLover);
check('appris : le fan de confidentiel préfère les films peu connus', ($on['taste_model'][RECO_FAME_KEY]['r'] ?? 0) < 0, round($on['taste_model'][RECO_FAME_KEY]['r'] ?? 0, 2));
check('appris : le fan de blockbusters préfère les films connus', ($ob['taste_model'][RECO_FAME_KEY]['r'] ?? 0) > 0, round($ob['taste_model'][RECO_FAME_KEY]['r'] ?? 0, 2));
$rn = array_column(reco_rank([$confid, $bb], $nicheLover, 6, $on), 'key');
$rb = array_column(reco_rank([$confid, $bb], $blockLover, 6, $ob), 'key');
echo '  → fan de confidentiel : ' . implode(', ', $rn) . ' ; fan de blockbusters : ' . implode(', ', $rb) . "\n";
check('à ADN identique, le fan de confidentiel reçoit d\'abord le film peu connu', ($rn[0] ?? '') === 'confid');
check('… et le fan de blockbusters, le blockbuster', ($rb[0] ?? '') === 'bb');

// Cas réel (…7041) : fan d'anime peu connus, la notoriété est son critère le plus « discriminant »
$animeFan = reco_relative_likes([
  $mkf('violet',  [ 0, 2, 6, 0, 6,-1, 5, 4], 140, 10), $mkf('abyss', [ 3, 0, 7, 5, 5, 4, 7, 0], 90, 10),
  $mkf('euph',    [ 1, 1, 3, 0, 7, 1, 6, 1], 25, 10),  $mkf('liz',   [ 1, 1, 4, 0, 7, 0, 5, 1], 60, 10),
  $mkf('bttf',    [ 1, 3, 3,-2, 4, 6, 6,-1], 22000, 8), $mkf('mono', [ 1, 2, 7,-1, 9,-7, 8, 1], 9000, -5),
  $mkf('chateau', [ 1, 1, 1, 0, 8, 0, 8,-1], 9500, 0),
]);
$raw = reco_options_from_neighbours($animeFan, false);
$cap = reco_options_from_neighbours($animeFan);
check('plafond : la notoriété ne pèse jamais plus qu\'un critère moyen', ($cap['weights'][RECO_FAME_KEY] ?? 0) <= 1.0,
      'sans plafond ' . round($raw['weights'][RECO_FAME_KEY] ?? 0, 2) . ' → ' . round($cap['weights'][RECO_FAME_KEY] ?? 0, 2));
$anime   = $mkf('anime-proche', [ 1, 1, 5, 0, 7, 0, 6, 2], 400);         // ADN de ses anime, un peu plus connu
$comedie = $mkf('comedie-1956', [-1, 5, 5,-5, 3, 1, 3, 4], 30);           // ADN hors sujet, très confidentiel
$rc = array_column(reco_rank([$comedie, $anime], $animeFan, 6, $cap), 'key');
echo '  → fan d\'anime, avec plafond : ' . implode(', ', $rc) . "\n";
check('avec plafond, l\'anime proche passe devant la comédie obscure hors sujet', ($rc[0] ?? '') === 'anime-proche');

echo "\nGenres à petit poids : départager des films d'ADN identique\n";
$tie = function (array $fan, array $genresA, array $genresB, array $dna) use ($mk) {
    $o = reco_options_from_neighbours($fan);
    $a = $mk('A', $genresA, $dna, ['tmdb_votes' => 900, 'tmdb_avg' => 7.2]);
    $b = $mk('B', $genresB, $dna, ['tmdb_votes' => 900, 'tmdb_avg' => 7.2]);
    return array_column(reco_rank([$b, $a], $fan, 6, $o), 'key')[0] ?? '';
};
$feelGood = reco_relative_likes([
  $n('victoires', ['Comédie'],                    [-3, 5, 4,-4, 2, 3, 0, 4], 10),
  $n('avengers',  ['Action','Science-Fiction'],   [ 0, 2, 4, 0, 1, 7, 6,-1], 7),
  $n('parrain',   ['Drame','Crime'],              [ 5,-2, 7, 6, 4, 1,-1, 7], 3),
  $n('ryan',      ['Guerre','Drame'],             [ 3, 0, 9, 8, 3, 6, 0, 8], 0),
  $n('lamome',    ['Musique','Drame'],            [ 1, 2, 8, 3, 3, 2, 0, 7], 7),
]);
check('…1512 : comédie adulte plutôt que film pour enfants d\'ADN identique',
      $tie($feelGood, ['Comédie'], ['Animation','Familial','Comédie'], [-3, 5, 4,-3, 2, 3, 1, 4]) === 'A');
check('…7041 : anime plutôt que comédie romantique d\'ADN identique',
      $tie($animeFan, ['Animation','Drame','Musique'], ['Comédie','Romance'], [ 1, 1, 4, 0, 7, 0, 5, 1]) === 'A');
$asianHorror = reco_relative_likes([
  $n('incant',  ['Horreur'],            [ 1,-3, 5, 9, 4, 3, 2, 1], 9),
  $n('sadness', ['Horreur','Thriller'], [ 0,-2, 6, 9, 3, 6, 1, 1], 8),
  $n('wolf',    ['Action','Horreur'],   [ 0,-2, 5, 9, 3, 7, 1, 1], 8),
  $n('bakem',   ['Horreur'],            [ 1,-1, 4, 8, 5, 3, 2, 0], 6),
  $n('evil',    ['Horreur','Thriller'], [ 1,-2, 5, 8, 4, 4, 1, 1], 6),
]);
check('…5917 : film d\'horreur plutôt que drame criminel d\'ADN identique',
      $tie($asianHorror, ['Horreur','Mystère'], ['Crime','Drame'], [ 1,-2, 5, 8, 4, 4, 1, 1]) === 'A');
$far = reco_rank([$mk('shrek', ['Animation','Comédie','Familial'], [-7, 7, 2,-6, 7, 4, 7,-6])], $horrorFan, 6, reco_options_from_neighbours(reco_relative_likes($horrorFan)));
check('les genres ne font pas recommander un film d\'ADN lointain (Shrek reste loin du fan d\'horreur)', $far === [] || $far[0]['reco']['score'] < 0.1);

echo "\nContraste (désactivé en production, testé tel quel) : on n'apprend pas un goût de deux films\n";
$mkL = fn(array $likes) => array_map(fn($l) => ['like' => $l], $likes);
$c3384 = reco_learning_confidence($mkL(array_merge(array_fill(0, 13, 10), [8, -6])), true);
check('treize 10, un 8 et un −6 : 2 « moins aimés » → rien appris', $c3384['low'] === 2 && $c3384['alpha'] == 0.0, 'confiance ' . $c3384['alpha']);
$cGen = reco_learning_confidence($mkL([6, 6, 6, 8, 8, 8, 8, 9, 9, 10]), true);
check('notateur généreux : ses 6 comptent comme « moins aimés » (relatif à sa médiane)', $cGen['low'] === 3 && $cGen['alpha'] > 0.3, 'confiance ' . round($cGen['alpha'], 2));
$cHarsh = reco_learning_confidence($mkL([4, 4, 5, 7, 8, 9, 3, 2, 0, 4, 5, 6, 7, 4, 2, 8, 9, 1, 4, 5]), true);
check('notateur exigeant, beaucoup de contraste : bonne confiance', $cHarsh['low'] >= 5 && $cHarsh['alpha'] > 0.5, $cHarsh['low'] . ' moins aimés, confiance ' . round($cHarsh['alpha'], 2));
$flat = reco_options_from_neighbours(reco_relative_likes(array_map(fn($x) => ['like' => $x[1]] + $x[0], [
  [$mk('a', ['Action'], [1, 2, 3, 4, 5, 6, 7, 8]), 10], [$mk('b', ['Action'], [2, 3, 4, 5, 6, 7, 8, 9]), 10],
  [$mk('c', ['Action'], [0, 1, 2, 3, 4, 5, 6, 7]), 10], [$mk('d', ['Action'], [3, 4, 5, 6, 7, 8, 9, 9]), 10],
  [$mk('e', ['Action'], [1, 1, 1, 1, 1, 1, 1, 1]), 10], [$mk('f', ['Comédie'], [-5, 5, 0, -5, 9, 2, 8, -6]), -6],
])), true, true);
check('exigence de contraste désactivée par défaut', RECO_CONTRAST_ENABLED === false && reco_learning_confidence($mkL(array_merge(array_fill(0, 13, 10), [8, -6])))['alpha'] > 0);
check('sans contraste : critères à égalité et aucune direction (pas de règle tirée d\'un seul film)',
      max(array_map(fn($w) => abs($w - 1), $flat['weights'] ?: [1])) < 1e-9 && max(array_map(fn($p) => abs($p['r']), $flat['taste_model'] ?: [['r' => 0]])) < 1e-9);

echo "\nDéverrouillage et précision du séquençage\n";
$nb = fn(array $likes) => array_map(fn($l) => ['like' => $l], $likes);
$p9  = reco_sequencing_progress($nb([8, 9, 7, 6, 8, 9, 10, 7, 8]));
$p10 = reco_sequencing_progress($nb([8, 9, 7, 6, 8, 9, 10, 7, 8, 9]));
$pl  = reco_sequencing_progress($nb([2, 3, 4, 1, 0, 4, 3, 2, 6, 5]));
check('9 contenus : verrouillé', !$p9['unlocked']);
check('10 contenus dont 3 aimés : déverrouillé', $p10['unlocked']);
check('10 contenus mais seulement 2 aimés : verrouillé (un premier pool a besoin de films aimés)', !$pl['unlocked'], $pl['liked'] . ' aimés');
$pAll = reco_sequencing_progress($nb([8, 9, 8, 9, 8, 9, 8, 9, 8, 9]));
check('que des coups de cœur : le message encourage à noter ses déceptions', $pAll['deceptions'] === 0 && str_contains($pAll['nudge'], 'déceptions'));
check('notateur généreux : ses 6 et 7 comptent comme déceptions (relatif à sa médiane)', $p10['deceptions'] === 3, $p10['nudge']);
$big = reco_sequencing_progress($nb(array_merge(array_fill(0, 40, 8), [2, 3, 1, 0, 2, 4, 3, 1])));
check('avec des déceptions : précision plus haute qu\'à nombre égal sans elles',
      $big['percent'] > reco_precision_percent(48, 0), $big['percent'] . ' % contre ' . reco_precision_percent(48, 0) . ' %');
check('paliers : amorcé → en cours → avancé → complète', reco_sequencing_progress($nb(array_merge(array_fill(0, 60, 8), array_fill(0, 8, 0))))['level'] === 'Séquence complète');
check('prochaine étape chiffrée quand elle est atteignable', $big['next'] === null || $big['to_next'] !== null);
$axesAll  = array_fill_keys(['complexite','previsibilite','intensite','malaise','stylisation','dynamique','depaysement','coherence'], 2);
$axes7    = ['coherence' => 0] + $axesAll;
$ten      = $nb([8, 9, 7, 6, 8, 9, 10, 7, 8, 9]);
check('10 contenus, 3 aimés, 8 critères décrits : déverrouillé', reco_sequencing_progress($ten, $axesAll)['unlocked']);
$p7 = reco_sequencing_progress($ten, $axes7);
check('… mais un critère jamais décrit : verrouillé, et on dit lequel', !$p7['unlocked'] && $p7['axes'] === 7 && $p7['axes_missing'] === ['coherence'], implode(',', $p7['axes_missing']));

echo "\nCritère proposé à la notation\n";
$crits = array_keys(criteria_defs());
$userC = ['malaise' => 30, 'previsibilite' => 28, 'stylisation' => 25, 'intensite' => 20, 'complexite' => 18, 'depaysement' => 8, 'dynamique' => 3, 'coherence' => 2];
$ax = rating_pick_axis($userC, [], [], 129);
check('1. un critère que le spécimen décrit rarement', $ax['key'] === 'coherence' && $ax['reason'] === 'user', json_encode($ax));
$userC['coherence'] = 6;
check('… qui change à mesure qu\'il le décrit (rotation naturelle)', rating_pick_axis($userC, [], [], 129)['key'] === 'dynamique');
$even = array_fill_keys($crits, 10);
$ax2 = rating_pick_axis($even, array_fill_keys(array_diff($crits, ['coherence']), 2), [], 7);
check('2. sinon un critère jamais décrit pour ce contenu', $ax2['key'] === 'coherence' && $ax2['reason'] === 'content', json_encode($ax2));
$seen = [];
for ($id = 1; $id <= 16; $id++) $seen[rating_pick_axis($even, array_fill_keys($crits, 3), [], $id)['key']] = true;
check('3. sinon rotation : les 8 critères reviennent d\'un contenu à l\'autre', count($seen) === 8, count($seen) . ' critères vus');
check('jamais un critère déjà décrit pour ce contenu', rating_pick_axis($userC, [], ['dynamique', 'coherence'], 1)['key'] !== 'dynamique');
check('tout décrit → rien à proposer', rating_pick_axis($userC, [], $crits, 1) === null);

// Perf : 5000 candidats × 200 voisins
$big = []; mt_srand(1);
for ($i = 0; $i < 200; $i++) $big[] = $n("n$i", ['Horreur','Drame','Comédie'][$i%3] ? [['Horreur','Drame','Comédie'][$i%3]] : [], array_map(fn() => mt_rand(-10,10), $crit), mt_rand(-10,10));
$cands = []; for ($i = 0; $i < 5000; $i++) $cands[] = $mk("c$i", [['Horreur','Drame','Comédie','Action'][$i%4]], array_map(fn() => mt_rand(-10,10), $crit));
$t = microtime(true); reco_rank($cands, $big, 6); $dt = microtime(true) - $t;
check('5000 × 200 en moins de 4 s', $dt < 4, round($dt, 2) . ' s');

echo "\n" . ($fails ? "{$fails} ÉCHEC(S)\n" : "Tout est vert\n");
exit($fails ? 1 : 0);
