# Évaluation du Séquenceur — 16/12/2026

Copie de la base de prod du 16/12 (00 h 54) chargée dans une base locale jetable. Rien n'a été écrit en prod.

## 1. Backtest sur les vrais membres

On cache une note, on demande au Séquenceur de la prédire à partir des autres, et on recommence pour chaque note (« leave-one-out »). Ont été testés les **9 membres ayant au moins 5 contenus notés**, soit **189 notes**.

| Réglage | AUC coups de cœur | AUC médiane | P@6 |
|---|---|---|---|
| **Réglage actuel (en ligne)** | **0,718** | **0,828** | **54 %** |
| Sans plafond sur l'axe caché « notoriété » | 0,713 | 0,824 | 52 % |
| Sans les sagas | 0,710 | 0,822 | 52 % |
| Genres 0,27 | 0,701 | 0,801 | 54 % |
| Sans qualité × notoriété | 0,699 | 0,817 | 52 % |
| Avec exigence de contraste | 0,699 | 0,799 | 52 % |
| Ancien moteur (avant le goût appris) | 0,605 | 0,682 | 43 % |

Comment lire ce tableau :
- **AUC coups de cœur** : chance que le Séquenceur classe un coup de cœur du membre devant un de ses ratés. 0,5 = hasard, 1 = parfait.
- **AUC médiane** : même mesure, avec les notes au-dessus de la médiane du membre contre celles en dessous.
- **P@6** : part des 6 contenus classés en tête que le membre a notés au-dessus de sa médiane. Un tirage au hasard en donne 36 %.

**Le réglage actuel est le meilleur de toutes les variantes testées**, et il améliore nettement l'ancien moteur. Avec 9 membres, les petits écarts entre variantes (± 0,02) relèvent du bruit.

## 2. Profils fictifs

### Comment ils sont construits

12 profils ont été créés dans la copie locale. Chacun a un **goût caché**, qui sert de vérité pour noter toutes les listes de recos :
- une partie visible, qui définit l'archétype : genres, critères ADN, notoriété, époque ;
- trois marottes tirées au hasard et que personne n'a vues : 2 réalisateurs, 1 acteur, 1 genre détesté.

Chaque profil a noté de 6 à 40 contenus. Ses choix suivent son goût, avec des titres connus et du bruit, à la manière d'un vrai spectateur.

### Comment les listes sont notées

Chaque liste de 6 recos est notée d'après le goût caché, parmi les contenus que le profil n'a pas vus :
- **z** : intérêt moyen pour lui (0 = contenu moyen, +2 = excellent) ;
- **centile** : 100 = le meilleur contenu possible pour lui ;
- **top 50** : nombre de recos qui figurent parmi ses 50 meilleurs contenus non vus.

### Films (moyenne des 12 profils)

| Liste | z | Centile | Dans son top 50 |
|---|---|---|---|
| Claude (pas totalement à l'aveugle, voir les limites) | +2,41 | 98,1 | 2,6 / 6 |
| **Séquenceur** (6 cartes, comme sur le site) | **+2,15** | **95,7** | **1,8 / 6** |
| Gemini (à l'aveugle : il ne voit que des codes et des notes) | +1,92 | 92,4 | 1,3 / 6 |
| Les mieux notés de TMDB (même liste pour tous) | +0,90 | 75,4 | 0,7 / 6 |
| Hasard parmi les titres connus | −0,04 | 50,0 | 0,1 / 6 |

Séries (seul le profil Sériephile SF est concerné) : Claude 96,9, Gemini 94,5, Séquenceur 88,0.

**Ce que montre Gemini :**
- **Le Séquenceur fait mieux sur 9 profils sur 12**, dont Polar noir et Cinéphile contemplatif presque à égalité. Gemini l'emporte nettement sur Western et guerre (99,4 contre 89,7) et sur Nouveau venu (98,5 contre 95,6), et de peu sur Frissons.
- **Gemini commet les erreurs d'un juge qui ne voit que des titres :**
  - il propose *Mulholland Drive* et *La Jetée* au profil Documentaires ;
  - il propose *Avant toi* sous son titre anglais (*Me Before You*) à un profil qui l'a déjà noté +10 ;
  - 4 de ses titres n'existent pas dans le catalogue.

  Le Séquenceur, lui, ne propose jamais un contenu déjà vu ni hors catalogue.
- Pour être équitable, j'ai rattaché à leur titre français 4 titres que Gemini avait mal nommés (par exemple *Le Jour de la marmotte* pour *Un jour sans fin*).

### Détail par type de carte du Séquenceur

| Type de carte | Films : centile | Films : votes TMDB (médiane) | Séries : centile | Séries : moins de 100 votes |
|---|---|---|---|---|
| Classique | **98,5** | 3 401 | 92,3 | 20 % |
| Série B | 91,6 | 854 | 75,2 | **63 %** |
| Exploration | 78,3 | 5 513 | 76,0 | 14 % |

**Les cartes classiques sont meilleures que mes propres recos** (98,5 contre 98,1). Tout l'écart vient des cartes spéciales. C'est en partie voulu, puisque l'exploration échange de la précision contre de la découverte, mais plusieurs ratés évitables apparaissent ci-dessous.

## 3. Points faibles constatés

1. **Série B de mauvaise qualité, surtout en séries.** Exemples :
   - *Les Pierrafeu à Rock Vegas* (4,8/10 sur TMDB) proposé au profil Feel-good ;
   - *Judge Judy* proposé au profil Polar noir ;
   - *Le Poltergeist d'Enfield* (33 votes) proposé à l'Éclectique exigeant, alors qu'il se classe au 1er centile de son goût.

   → **Piste** : un plancher de qualité (TMDB ≥ 6,5) et de notoriété pour les séries (≥ 150 votes) avant de retenir une série B.
2. **Effet tunnel.** L'Éclectique exigeant aime des films de tous genres. Comme il a noté *Ennio* (+7), il reçoit 5 documentaires musicaux, dont 2 sur BTS.

   → **Piste** : une contrainte de diversité, avec au plus 2 cartes proches du même film noté, et des genres variés.
3. **Suites et doublons empilés.** Exemples :
   - *Scream 2* et *Scream 4* ;
   - *After 1* et *After 2* ;
   - deux *Resident Evil* ;
   - *Star Wars IV* et *VI* ;
   - *Life on Mars* 2006 et son remake de 2008 dans la même liste.

   → **Piste** : au plus 1 carte par saga (`collection_id`), et un dédoublonnage par titre.
4. **Séries trop confidentielles pour les profils de niche.** Les 6 séries proposées au profil Documentaires ont toutes moins de 70 votes sur TMDB.
5. **Les séries recommandées à partir des seuls films notés sont moins justes** (centile 88 contre 96). C'est attendu, et acceptable.
6. **Exploration parfois hors sujet.** Exemples :
   - *Le Prince de Bel-Air* pour le profil Western et guerre ;
   - *Wonder Woman* pour le même profil ;
   - *On s'fait la valise, docteur ?* pour le profil Polar noir.

   L'exploration reste au moins à 50 % du meilleur score, mais ce seuil laisse passer des écarts francs.

Le Nouveau venu, avec seulement 6 notes, obtient déjà de bonnes recos (centile 95,6). Sur le site, il resterait pourtant bloqué jusqu'à 10 notes (`RECO_UNLOCK_NOTES`).

## 4. Corrections et nouvelle mesure

Mêmes profils, mêmes graines, mêmes vraies notes.

| Mesure | Avant | Après |
|---|---|---|
| Films, centile moyen des 6 recos | 95,7 | **97,0** |
| Séries, centile moyen | 88,0 | **89,5** |
| Cartes classiques (films) | 98,5 | 98,3 |
| Série B (films) | 91,6 | **94,7** |
| Série B (séries) | 75,2 | **79,8** |
| Exploration (films) | 78,3 | **84,8** |
| Backtest vrais membres (AUC pics / médiane / P@6) | 0,718 / 0,828 / 54 % | 0,718 / 0,828 / 54 % |

Pour comparaison, Claude obtient 98,1 et Gemini 92,4 sur les films. Le Séquenceur passe donc devant Gemini nettement et se rapproche de Claude.

Ce qui a changé (`functions/similarity_core.php`, `functions/recommendation_logic.php`) :
1. **Une carte par saga**, et pas deux contenus de même titre. Cela s'applique aux résonances, à la série B et à l'exploration (`reco_diversity_take`).
2. **Au plus 2 cartes rattachées au même coup de cœur** (`RECO_PER_ANCHOR_CAP`).
3. **Plafond par genre, calibré sur ce que le membre aime dans ce type** (`reco_genre_caps`) :
   - un amateur de documentaires garde 5 documentaires ;
   - un éclectique qui en aime quelques-uns en garde 2.

   Le plafond se calcule par type : calculé sur films et séries mélangés, il sortait *Cérémonie des Oscars* ou *After Life* chez un fan d'anime. Si la liste reste trop courte, elle est complétée sans ces plafonds.
4. **Série B : note TMDB ≥ 6/10** (`RECO_B_MIN_QUALITY`). Un seuil à 6,5 écartait l'horreur de niche, qui tourne autour de 6,4.
5. **Séries : au moins 50 votes TMDB** pour être recommandées (`RECO_MIN_TV_VOTES`).
6. **Exploration plus fidèle** (`RECO_EXPLORE_MIN_RATIO` 0,5 → 0,65). Elle ne s'active plus dans un type où le membre a moins de 5 notes (`RECO_EXPLORE_MIN_TYPE_NOTES`) : *Young Sheldon* et *Naruto* étaient proposés à des cinéphiles qui notent peu de séries.

Chez les 9 vrais membres, environ 4 cartes sur 6 restent identiques. Les changements visibles :
- *Star Wars IV* n'accompagne plus *Le Retour du Jedi* ;
- *Le Retour du roi* n'accompagne plus *La Communauté de l'anneau* ;
- le fan de polars à énigmes reçoit *3 Billboards* et *American History X* au lieu de 4 thrillers mystère.

Ce qui reste : l'exploration de séries ne tient presque plus qu'au profil Sériephile, et une seule de ses cartes est passable (centile 49). Le profil Western et guerre n'a plus d'exploration en séries plutôt qu'une mauvaise. Je préfère ce compromis, conforme à la règle « mieux vaut 3 justes que 6 dont 3 fausses ».

## 5. Limites de l'exercice

- **Le goût caché s'appuie en partie sur l'ADN de l'Oracle**, que le Séquenceur utilise aussi. Il part donc avec un avantage sur les juges humains ou IA, qui ne voient que les titres.
- **Je ne suis pas un juge à l'aveugle**, puisque j'ai écrit les archétypes. Seules les marottes tirées au hasard m'étaient inconnues. Gemini, lui, ne voit que des codes et des notes : c'est le juge le plus aveugle des trois.
- **9 vrais membres, c'est peu.** Le backtest dit « nettement mieux que le hasard et que l'ancien moteur », sans permettre d'affiner davantage.

## 6. Fichiers

Tout est dans `TEMP/eval_reco/` (scripts one-shot, à lancer uniquement sur la copie locale) :
- `personas.php` crée les profils fictifs ;
- `run.php` calcule les recos du Séquenceur et des références ;
- `score_lists.php` note une liste externe (Claude, Gemini) ;
- `prompt_gemini.md` est le prompt à envoyer à Gemini.
