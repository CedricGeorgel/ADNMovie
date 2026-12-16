<?php
/**
 * TEMP/eval_reco/make_prompt.php — Prompt pour un juge externe (Gemini…) à partir des notes VISIBLES des profils
 * (sheets.json de personas.php). Le juge ne voit que des codes et des notes, jamais le goût caché.
 * Chaque profil reçoit une demande de 6 films ET 6 séries.
 *
 * Usage : php TEMP/eval_reco/make_prompt.php --out=<dossier> > prompt.md
 */
if (php_sapi_name() !== 'cli') exit("CLI uniquement.\n");
$out    = getopt('', ['out:'])['out'] ?? exit("--out=<dossier> requis\n");
$sheets = json_decode(file_get_contents("$out/sheets.json"), true);
$ids    = array_keys($sheets);
$n      = count($ids);
$labels = ['complexite' => 'complex', 'previsibilite' => 'prévis', 'intensite' => 'émotion', 'malaise' => 'malaise',
           'stylisation' => 'stylis', 'dynamique' => 'rythme', 'depaysement' => 'dépays', 'coherence' => 'réel'];
$sign   = fn($v) => ($v >= 0 ? '+' : '') . (int)$v;

echo <<<TXT
Tu es un expert en cinéma et en séries. Je teste un moteur de recommandation et je veux comparer ses propositions aux tiennes.

## Le système de notation

Sur ce site, chaque spectateur note ce qu'il a vu de deux façons distinctes :

1. **Son appréciation globale**, de -10 (déteste) à +10 (adore). C'est son goût. Chaque spectateur a sa propre échelle : certains notent large, d'autres sévère, donc compare ses notes entre elles plutôt qu'à zéro.
2. **Une description de l'œuvre** sur 8 critères, de -10 à +10. Ces critères DÉCRIVENT l'œuvre telle qu'il l'a perçue ; ils ne disent pas s'il a aimé. Il ne remplit pas toujours les 8.
   - complex : -10 limpide → +10 complexe (effort pour suivre l'histoire)
   - prévis : -10 imprévisible → +10 prévisible
   - émotion : -10 distant → +10 bouleversant
   - malaise : -10 réconfortant → +10 dérangeant
   - stylis : -10 image brute, naturaliste → +10 très stylisée
   - rythme : -10 contemplatif → +10 haletant
   - dépays : -10 familier → +10 dépaysant
   - réel : -10 hors du réel (imaginaire) → +10 ancré dans le réel

Format d'une ligne : `appréciation | titre (année) | critères`. Les titres sont les titres français de TMDB. `[SÉRIE]` signale une série.

## Ta mission

Voici $n spectateurs, identifiés par un simple code. Pour chacun, déduis son goût à partir de ses notes (genres, ambiances, époques, réalisateurs, acteurs, niveau d'exigence…), puis recommande-lui **6 films** et **6 séries** qu'il n'a pas notés et qu'il aimerait le plus. Certains n'ont noté que des films : déduis quand même les séries qui leur plairaient.

Règles :
- uniquement des œuvres qui existent et figurent sur TMDB, avec leur **titre français TMDB** et leur **année de sortie** (pour une série : l'année de sa première saison) ;
- jamais une œuvre qu'il a déjà notée ;
- vise ce qu'il aimerait vraiment, pas forcément les classiques les plus célèbres ;
- ne pose pas de question, fais au mieux avec ce que tu as.

Réponds **uniquement** avec ce JSON, sans texte autour ni commentaire :

```json
{
  "{$ids[0]}": {"movie": ["Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)"], "tv": ["…6 séries…"]}
}
```
(avec les $n spectateurs, de {$ids[0]} à {$ids[$n - 1]})

## Les notes des $n spectateurs

TXT;

foreach ($sheets as $uid => $sh) {
    echo "\n### $uid\n";
    foreach ($sh['ratings'] as $r) {
        $crit = [];
        foreach ($labels as $c => $l) if (isset($r['scores'][$c]) && $r['scores'][$c] !== null) $crit[] = "$l " . $sign($r['scores'][$c]);
        printf("%s | %s%s (%s) | %s\n", $sign($r['like']), $r['type'] === 'tv' ? '[SÉRIE] ' : '', $r['title'], $r['year'] ?? '?', implode(', ', $crit));
    }
}
