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

## 5. Contre-épreuve : 12 nouveaux profils

Les corrections ont été réglées sur les 12 premiers profils. Pour vérifier qu'elles tiennent ailleurs, 12 autres archétypes ont été générés avec une autre graine (`personas.php --set=2`) :
- comédies romantiques ;
- SF cérébrale ;
- mélomane ;
- soirées en famille ;
- fresques historiques ;
- action années 80-90, avec 8 notes seulement ;
- fantasy ;
- thriller psychologique ;
- sériephile anime ;
- sériephile comédie ;
- âge d'or hollywoodien ;
- critique sévère, qui note en moyenne +0,5.

| Moyenne des 12 profils | Ancien moteur | Nouveau moteur | Top qualité TMDB | Hasard |
|---|---|---|---|---|
| Films | 93,3 | **93,9** | 78,8 | 47,5 |
| Séries | 83,3 | **86,0** | 68,2 | 54,1 |

Le gain tient, plus modeste sur les films. C'est attendu : le premier jeu avait servi au réglage.
- **Progressent nettement** :
  - Critique sévère, films : 91,2 → 97,1 ;
  - Mélomane, séries : 78,7 → 86,1 ;
  - Action 80-90, séries : 44,8 → 62,2 ;
  - Sériephile comédie, séries : 78,0 → 88,9.
- **Reculent** :
  - Action 80-90, films : 89,8 → 85,4. Le profil n'a que 8 notes et aime des sagas (une seule carte par saga désormais) ; le goût caché ne récompense pas la variété ;
  - Fresques historiques, séries : 84,0 → 74,8 ;
  - Critique sévère, séries : 79,6 → 76,5.
- **Point faible restant : la série B en séries** (centile 63). Les séries sont mieux notées que les films sur TMDB, donc un plancher à 6/10 est trop bas pour elles : *Somewhere Between* (6,4) tombe au 23e centile chez le critique sévère. Piste : un plancher propre aux séries, vers 7/10. Il faudra le valider sur un troisième jeu, et non sur celui-ci.

### Gemini sur le jeu 2

Gemini a reçu `prompt_gemini_2.md`, à l'aveugle (codes et notes seulement, 6 films et 6 séries par profil). Je n'ai pas fait de liste moi-même cette fois : j'ai écrit ces archétypes, je ne serais pas un juge honnête.

Ses titres ont été retrouvés dans le catalogue, avec 15 titres anglais ramenés au titre français TMDB (*Il était temps*, *Les Soprano*, *Sur écoute*…).
- Absents du catalogue : *Populaire*, *Fosse/Verdon*, *La Maison hibou*, *Over the Garden Wall*.
- Déjà noté par le profil, donc ignoré : *Dans ses yeux*.
- Titre déformé et corrigé : « Le fabuleux voyage de Lola » pour *Cours, Lola, cours*.

| Moyenne des 12 profils | Séquenceur (nouveau) | Séquenceur (ancien) | Gemini |
|---|---|---|---|
| Films | **93,9** | 93,3 | 92,8 |
| Séries | **86,0** | 83,3 | 84,6 |

Le Séquenceur bat Gemini :
- en films sur 7 profils sur 12 ;
- en séries sur 8 sur 12.

L'ancien moteur était derrière Gemini en séries ; le nouveau passe devant.

**Gemini gagne nettement sur les profils « canon »** :

| Profil | Gemini | Séquenceur |
|---|---|---|
| Âge d'or hollywoodien, films | 97,4 | 87,4 |
| Âge d'or hollywoodien, séries | 88,6 | 75,8 |
| Critique sévère, séries | 95,7 | 76,5 |
| Fresques historiques, séries | 93,1 | 74,8 |

Ce sont des goûts portés par la qualité, et une série B à 6/10 y coûte cher. Cela recoupe la piste d'un plancher de série B plus haut pour les séries.

**Le Séquenceur gagne nettement** quand le goût est un mélange d'ambiances plutôt qu'un canon :

| Profil | Séquenceur | Gemini |
|---|---|---|
| Mélomane, films | 93,2 | 68,0 |
| Fantasy, séries | 93,2 | 77,4 |
| SF cérébrale, séries | 96,3 | 85,1 |
| Thriller psychologique, séries | 97,5 | 89,4 |

## 6. Seuil de série B propre aux séries, et troisième jeu

Sur TMDB, les séries sont bien mieux notées que les films : médiane 7,5 contre 6,7.
- Le seuil de 6/10 écartait 18 % des films, mais seulement 2 % des séries.
- Nouveau seuil pour les séries : `RECO_B_MIN_QUALITY_TV` = 7. Il en écarte 21 %, une proportion comparable.
- Sur le jeu 2, où le problème avait été repéré, les séries passent de 86,0 à 88,4.

Pour vérifier sans biais, un troisième jeu de 12 archétypes a été créé (`personas.php --set=3`), avec une autre graine :
- humour absurde ;
- drame social réaliste ;
- espionnage ;
- films d'ados ;
- space opera ;
- comédie dramatique indé ;
- Nouvel Hollywood ;
- débutant à 10 notes ;
- spectateur indulgent (moyenne +7,8) ;
- sériephile documentaires ;
- sériephile polars ;
- sériephile romance.

| Moyenne des 12 profils | Ancien moteur | Corrections (commit 9aabebd) | + seuil séries | Top qualité TMDB | Hasard |
|---|---|---|---|---|---|
| Films | 90,6 | **91,8** | **91,8** | 70,0 | 49,0 |
| Séries | 82,9 | 88,4 | **89,5** | 63,5 | 56,6 |

**Bilan sur trois jeux indépendants**, ancien → nouveau moteur :

| Jeu | Films | Séries |
|---|---|---|
| Jeu 1 | 95,7 → 97,0 | 88,0 → 89,5 |
| Jeu 2 | 93,3 → 93,9 | 83,3 → 88,4 |
| Jeu 3 | 90,6 → 91,8 | 82,9 → 89,5 |

Le gain est toujours dans le même sens. Il est fort sur les séries (+6 points sur les deux jeux de contrôle) et plus faible sur les films.

Les plus fortes progressions du jeu 3 :

| Profil | Ancien | Nouveau |
|---|---|---|
| Humour absurde, films | 77,2 | 91,5 |
| Humour absurde, séries | 70,2 | 88,1 |
| Spectateur indulgent, séries | 65,3 | 86,5 |
| Débutant, films | 91,6 | 98,6 |
| Space opera, séries | 84,2 | 95,6 |

Ce qui reste faible :
- **L'exploration de films** tombe parfois à côté : centile 63 sur 5 cartes.
  - *Les Maîtres du temps* (animation) pour l'amateur d'espionnage : 11e centile.
  - *Monte et descend* (comédie de 1956) pour les films d'ados : 18e centile.
- **Nouvel Hollywood, films : 89,6 → 80,7.**
  - Le plafond par genre a déjà rempli les 5 places du drame. La série B ne peut donc plus être *Susana la perverse* (un drame, 89e centile).
  - Elle tombe sur *Trafficked*, que rien ne retient : ce film n'a aucun genre dans le catalogue et échappe au plafond. Résultat : 37e centile.
  - Pistes : exclure de la série B un film sans genre, ou ne pas appliquer le plafond par genre à la série B. À vérifier sur un quatrième jeu, pas sur celui-ci.
- **Espionnage et films d'ados** restent vers 75-79, en films comme en séries.

## 7. Quatrième jeu et bilan sur les 48 profils

Un quatrième jeu de 12 archétypes a été créé (`personas.php --set=4`) :
- auteurs asiatiques et violence stylisée, deux profils portés par leurs réalisateurs ;
- comédies musicales ;
- survie et catastrophe ;
- biopics ;
- animation adulte ;
- horreur atmosphérique ;
- films de casse ;
- cinéma expérimental ;
- débutant horreur à 10 notes ;
- sériephile grand public ;
- sériephile jeunesse animée.

Les 4 jeux cohabitent dans la base locale : l'ADN du catalogue ne dépend pas de leurs notes. Les jeux 1 et 2, recréés, sont identiques à l'octet près.

Deux correctifs supplémentaires ont été réglés sur les jeux 1 à 3, puis vérifiés sur le jeu 4 :
1. **Série B et exploration écartent les contenus sans genre renseigné.** C'est le cas de *Trafficked* chez le profil Nouvel Hollywood.
2. **L'exploration garde au moins la moitié de ses genres dans ce que le membre aime** (`RECO_EXPLORE_GENRE_SHARE` = 0,5). Exemple écarté : *Les Maîtres du temps*, de l'animation, pour un amateur d'espionnage. Un genre nouveau reste possible, comme de la SF-thriller pour un amateur de thrillers : c'est le principe du « cheval de Troie ».

Le jeu 4 a révélé un défaut des corrections du premier jour : **le plafond par genre était trop serré** pour un profil centré sur un genre. Le fan d'animation adulte n'avait droit qu'à 4 animations, et *Moonwalker* (62e centile) prenait la sixième place. La marge passe de +1 à +2 (`RECO_GENRE_CAP_MARGIN`). Le profil éclectique reçoit 3 documentaires, contre 2 avec +1 et 5 avec l'ancien moteur.

Centile moyen des 6 recos :

| Version | Films j1-j3 | Films j4 | Films 48 | Séries j1-j3 | Séries j4 | Séries 48 | Exploration films | Série B séries |
|---|---|---|---|---|---|---|---|---|
| Ancien moteur | 93,2 | 93,2 | 93,2 | 84,7 | 83,1 | 84,3 | 76,0 | 71,1 |
| Commit 9aabebd | 94,2 | 92,7 | 93,8 | 88,0 | 84,4 | 87,1 | 74,7 | 72,4 |
| + seuil séries | 94,2 | 92,7 | 93,8 | 89,8 | 84,8 | 88,5 | 74,7 | 73,4 |
| + sans genre, exploration 0,5 | 94,7 | 92,9 | 94,3 | 89,8 | 84,8 | 88,5 | 79,4 | 73,4 |
| **+ marge de genre 2 (retenu)** | **94,8** | **93,7** | **94,5** | **89,8** | **85,1** | **88,6** | **79,4** | **75,0** |
| Variante : exploration 100 % genres aimés | 95,3 | 94,1 | 95,0 | 89,9 | 85,1 | 88,7 | 84,7 | 75,0 |

Sur les 48 profils, le moteur retenu passe de 93,2 à 94,5 en films et de 84,3 à 88,6 en séries. Sur le jeu 4, qui n'a servi à aucun réglage, il passe de 93,2 à 93,7 en films et de 83,1 à 85,1 en séries.

La variante « exploration 100 % genres aimés » obtient le meilleur score, mais elle n'est pas retenue. Elle n'autorise plus aucun genre nouveau, ce qui supprime l'idée même d'exploration. Et ce test la favorise mécaniquement : le goût caché des profils est fixé par genres, donc toute découverte hors genre y est pénalisée, alors qu'un vrai spectateur peut l'apprécier.

Vrais membres :
- backtest inchangé (AUC 0,718 / 0,828, P@6 54 %) ;
- 69 cartes sur 108 identiques à l'ancien moteur.

Reste faible :
- le Débutant horreur (10 notes), à 85 en films et 68 en séries ;
- la Violence stylisée en séries (66, contre 43 avec l'ancien moteur) ;
- les Biopics en séries (77).

Peu de notes ou un goût porté par des réalisateurs de cinéma se transposent mal aux séries.

## 8. Limites de l'exercice

- **Le goût caché s'appuie en partie sur l'ADN de l'Oracle**, que le Séquenceur utilise aussi. Il part donc avec un avantage sur les juges humains ou IA, qui ne voient que les titres.
- **Je ne suis pas un juge à l'aveugle**, puisque j'ai écrit les archétypes. Seules les marottes tirées au hasard m'étaient inconnues. Gemini, lui, ne voit que des codes et des notes : c'est le juge le plus aveugle des trois.
- **9 vrais membres, c'est peu.** Le backtest dit « nettement mieux que le hasard et que l'ancien moteur », sans permettre d'affiner davantage.

## 9. Fichiers

Tout est dans `TEMP/eval_reco/` (scripts one-shot, à lancer uniquement sur la copie locale) :
- `personas.php` crée les profils fictifs ;
- `run.php` calcule les recos du Séquenceur et des références ;
- `score_lists.php` note une liste externe (Claude, Gemini) ;
- `prompt_gemini.md` et `prompt_gemini_2.md` sont les prompts envoyés à Gemini (jeux 1 et 2) ;
- `make_prompt.php` génère un prompt à partir des notes d'un jeu de profils.
