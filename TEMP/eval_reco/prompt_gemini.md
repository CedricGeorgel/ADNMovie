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

Voici 12 spectateurs, identifiés par un simple code. Pour chacun, déduis son goût à partir de ses notes (genres, ambiances, époques, réalisateurs, acteurs, niveau d'exigence…), puis recommande-lui **6 films** qu'il n'a pas notés et qu'il aimerait le plus. Pour **EVAL-PERSONA-11**, recommande en plus **6 séries**.

Règles :
- uniquement des œuvres qui existent et figurent sur TMDB, avec leur **titre français TMDB** et leur **année de sortie** ;
- jamais une œuvre qu'il a déjà notée ;
- vise ce qu'il aimerait vraiment, pas forcément les classiques les plus célèbres ;
- ne pose pas de question, fais au mieux avec ce que tu as.

Réponds **uniquement** avec ce JSON, sans texte autour ni commentaire :

```json
{
  "EVAL-PERSONA-01": {"movie": ["Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)"]},
  "EVAL-PERSONA-11": {"movie": ["…6 films…"], "tv": ["…6 séries…"]}
}
```
(avec les 12 spectateurs, de EVAL-PERSONA-01 à EVAL-PERSONA-12)

## Les notes des 12 spectateurs

### EVAL-PERSONA-01
+9 | Crawl (2019) | complex +5, prévis -4, émotion +5, malaise +5, stylis +1, dépays +2, réel +5
+9 | Le Secret des Marrowbone (2017) | complex -2, prévis +1, émotion +4, malaise +6, stylis +0, rythme +3, dépays -3, réel +2
+8 | Le désosseur de cadavres (1959) | prévis -1, émotion +0, malaise +2, stylis +8, rythme +4, dépays +3
+8 | Dust Bunny (2025) | complex +0, prévis +6, malaise +5, stylis +5, dépays +3, réel -2
+7 | Paranormal Activity (2009) | complex +3, prévis -5, émotion +3, malaise +6, stylis +5, rythme +3, réel +3
+7 | Scream (1996) | complex +2, prévis +2, émotion +3, malaise +6, stylis +2, rythme +4, dépays -2
+6 | Délivre-nous du mal (2014) | complex +2, prévis -1, émotion +6, malaise +7, stylis +3, rythme +4, dépays -1
+6 | Retour à Silent Hill (2026) | complex +3, émotion +10, malaise +7, stylis +0, rythme +1, réel +3
+5 | Watchmen : Les Gardiens (2009) | prévis +2, émotion +7, rythme +3, réel -2
+5 | Hurlements II (1985) | complex -1, prévis +2, émotion +1, malaise +5, stylis +1
+4 | Le Village des damnés (1995) | prévis -2, émotion +4, stylis +1, dépays +3, réel -2
+4 | Identity (2003) | prévis -3, malaise +6, stylis -3, rythme +4, réel +3
+3 | Tenet (2020) | complex +2, prévis -2, émotion +2, stylis +2, rythme +9, dépays +4, réel +0
+3 | Ben-Hur (1959) | complex +3, émotion +7, malaise +5, stylis +6, rythme +5, dépays +3, réel +0
+3 | Bagdad Café (1987) | complex +4, émotion +6, malaise -1, stylis +4, dépays +3, réel +4
+3 | Transcendance (2014) | complex +2, prévis -7, émotion +5, malaise +6, stylis +0, rythme -1, dépays +2, réel -2
+2 | Exodus (1960) | complex +1, prévis +5, malaise +5, stylis +0, rythme +5, réel +6
+2 | La Liste de Schindler (1993) | complex +2, émotion +10, stylis +3, rythme -1, dépays +8, réel +10
+2 | No Country for Old Men (2007) | émotion -1, malaise +7, stylis +7, rythme +7, réel +7
+2 | Vampire… vous avez dit vampire ? (1985) | complex +0, prévis +0, émotion +0, malaise +7, rythme +0, dépays +2, réel +0
+2 | Honey Don't! (2025) | complex +6, prévis -1, émotion -2, malaise +8, stylis +5, rythme +2, dépays -1
+2 | Dernier caprice (1961) | complex +7, prévis +6, émotion +9, malaise +6, stylis +6, rythme -3, dépays +1, réel +8
+1 | Messagères de guerre (2024) | complex +1, émotion +9, malaise +7, stylis +0, rythme +2, dépays +4, réel +10
+1 | Le Salaire de la peur (1953) | complex +5, prévis +1, émotion +8, malaise +1, stylis +2, rythme +0, dépays +4, réel +1
+0 | The Girl Next Door (2007) | complex +0, prévis +4, émotion +9, malaise +9, stylis +3, rythme +4, réel +3
+0 | Kickboxer 3 : L'Art de la guerre (1992) | complex +1, prévis +2, émotion -1, malaise +2, rythme +8, dépays +1, réel +0
+0 | L'amour ne s'achète pas (1987) | complex +1, prévis +8, émotion +2, malaise -6, stylis +3, rythme +1, dépays +3, réel +2
-1 | Wonder Woman 1984 (2020) | complex -3, prévis +1, malaise +4, stylis +2, rythme +10, dépays +6, réel +0
-2 | On l'appelait Robin des Bois (2026) | complex +5, prévis -2, émotion +8, malaise +5, stylis +7, rythme +4, dépays +5, réel +4
-3 | La Première Folie des Monty Python (1971) | complex +0, prévis +5, malaise -6, rythme +3, réel +3

### EVAL-PERSONA-02
+10 | ‎Avatar Aang, le dernier maître de l'air (2026) | complex -5, malaise +0, stylis +7, rythme +10, réel +0
+10 | Dragons (2010) | complex +3, prévis +1, émotion +7, malaise +1, rythme +0, réel +3
+10 | Le Château ambulant (2004) | prévis +0, émotion +0, malaise +0, stylis +5, rythme +1, dépays +6, réel +0
+10 | Dragons : Retrouvailles (2019) | complex -3, prévis +2, émotion +5, dépays +2, réel -3
+10 | Vice-versa (2015) | complex -2, émotion +6, malaise -3, stylis +3, rythme +5, dépays +8
+10 | Dog Man (2025) | prévis +5, émotion +4, stylis +7, rythme +5, dépays +7, réel -2
+10 | Balto : Chien-loup, héros des neiges (1995) | complex +0, prévis +7, émotion +3, malaise -4, stylis +8, rythme +5, dépays +6, réel -1
+10 | Rascal Does Not Dream of a Dreaming Girl (2019) | complex +2, émotion +2, stylis +10, rythme -1, dépays +5, réel +0
+8 | Le Roi Singe (2023) | prévis +5, malaise -2, stylis +1, rythme +7, dépays +5, réel -2
+8 | Sword of the Stranger (2007) | complex +3, prévis +3, émotion +1, malaise +4, stylis +5, rythme +5
+8 | Josée, le tigre et les poissons (2020) | complex -1, émotion +6, malaise -3, stylis +3, rythme -5, dépays +1, réel +6
+7 | Dragons 2 (2014) | complex +4, prévis +0, émotion +1, malaise +1, stylis +6, rythme +3, dépays +0, réel +2
+7 | Raya et le Dernier Dragon (2021) | complex +3, prévis +5, émotion +5, malaise -1, rythme +9, dépays +7, réel -1
+6 | En route ! (2015) | complex +2, prévis +0, malaise +1, stylis +8, dépays +8, réel -3
+5 | Le Charme discret de la bourgeoisie (1972) | prévis +8, émotion +2, malaise +1, stylis +8, rythme +3, dépays +4, réel +3
+5 | Petit papa baston (1994) | prévis +5, émotion +6, malaise -1, stylis +6, rythme +3, réel +7
+4 | Histoires de fantômes chinois (1987) | prévis +4, émotion +4, malaise +5, stylis +4, rythme +10, réel -3
+3 | Dracula (2025) | complex +0, prévis +3, émotion +1, malaise +4, stylis +6, rythme +3, dépays +6, réel -2
+2 | Creed : L'héritage de Rocky Balboa (2015) | complex +7, émotion +9, malaise +3, stylis +1, rythme +2, dépays +2
+2 | Lion (2016) | complex +1, prévis +3, émotion +0, malaise +1, stylis +0, rythme -1, dépays +2, réel +5
+2 | Beastie Boys Story (2020) | complex +7, prévis +5, émotion +5, malaise +1, stylis +5, rythme +0, dépays +6
+1 | A spasso nel tempo - L'avventura continua (1997) | complex -1, prévis +2, émotion +1, malaise -3, stylis +2, rythme +4, réel -1
+1 | Mais où est donc passée la 7ème compagnie ? (1973) | complex -1, prévis +6, émotion +3, stylis +3, rythme +2, dépays +1, réel +1
-1 | Alienoid : Les Protecteurs du Futur (2022) | complex +7, prévis -3, malaise -3, stylis +0, rythme +6, réel +0
-1 | BARDO, Fausse Chronique de Quelques Vérités (2022) | complex +5, prévis +4, émotion +2, malaise -3, stylis +4, rythme +4, dépays +8

### EVAL-PERSONA-03
+10 | Paris Is Burning (1991) | complex +10, prévis +6, émotion +4, stylis +4, rythme -3, dépays +9, réel +10
+10 | 28 Up (1985) | prévis +8, émotion +7, malaise +2, stylis +4, rythme -6, dépays +4, réel +6
+10 | Les camps de concentrations nazis (1945) | complex +2, prévis +4, émotion +9, stylis +1, rythme -1, dépays +3, réel +7
+10 | Koyaanisqatsi (1983) | prévis +4, malaise +1, rythme +1, dépays -2, réel +6
+8 | Aube rouge (1990) | complex -4, émotion +1, malaise +0, stylis +2, dépays +2, réel +7
+7 | L'Immortelle (1963) | complex +4, prévis -1, émotion +8, malaise +0, stylis +3, rythme -2, dépays +3
+7 | The Act of Seeing with One's Own Eyes (1972) | complex +9, prévis +10, malaise -1, stylis +2, rythme -7, dépays +5
+4 | Hatchi (2009) | émotion +9, malaise +3, stylis +1, rythme +1, dépays -2, réel +5
+4 | Les Salauds dorment en paix (1960) | complex +6, prévis +3, émotion +8, malaise +10, dépays +1, réel +2
+4 | Zoulou (1964) | complex +1, prévis +1, malaise +3, stylis +3, dépays +2, réel +5
+3 | Lost Highway (1997) | complex +4, émotion +7, malaise +10, stylis +10, rythme +0, dépays +2, réel +5
+3 | Quand Harry rencontre Sally… (1989) | complex +2, malaise +2, rythme -3, dépays -2, réel +4
+3 | Steel Rain 2: Summit (2020) | prévis +1, émotion +4, malaise +8, stylis +4, rythme +10, dépays +0, réel +3
+1 | Une femme dans le vent (1948) | complex +3, prévis +4, malaise +4, stylis +4, rythme -1, dépays +1, réel +7
+1 | Austin Powers : L'Espion qui m'a tirée (1999) | complex +6, prévis -5, émotion +0, stylis +1, rythme +5, dépays +6, réel +2
+1 | The Truman Show (1998) | complex +9, prévis +2, stylis -4, dépays +2, réel -3
+1 | The Invitation (2016) | complex +5, prévis +0, émotion +10, malaise +7, stylis +0, rythme +4, dépays -3, réel -5
+0 | Harvey (1950) | complex +0, prévis +0, émotion -3, malaise +2, stylis +7, dépays +3, réel -1
+0 | Clean (2022) | émotion +8, malaise +5, stylis -2, rythme +2, dépays -1, réel +0
-1 | Business oblige (1990) | complex +0, prévis -3, émotion +7, malaise +2, stylis +3, rythme +3, réel +3

### EVAL-PERSONA-04
+10 | Rogue One : A Star Wars Story (2016) | complex +4, prévis +2, émotion +3, malaise +1, stylis +6, dépays +9, réel -2
+10 | Jurassic World (2015) | complex +2, malaise +2, stylis +6, rythme +6, dépays +6, réel -1
+10 | Iron Man 3 (2013) | complex +1, émotion +7, malaise -1, stylis +2, rythme +8, dépays +6
+10 | Avengers (2012) | prévis +4, émotion +3, malaise -3, stylis +0, rythme +5, dépays +3, réel -1
+10 | Avatar : La Voie de l'eau (2022) | complex +0, prévis +5, émotion +3, malaise +3, stylis +5, dépays +5
+10 | Zack Snyder's Justice League (2021) | complex +1, prévis +3, émotion +0, dépays +7, réel +0
+10 | Jurassic Park III (2001) | complex +3, prévis -3, émotion +3, malaise +4, rythme +6, dépays +8, réel +0
+9 | Le Cinquième Élément (1997) | complex +4, prévis +2, émotion +3, malaise +4, stylis +2, rythme +10, dépays +8, réel +1
+9 | Star Wars : L'Ascension de Skywalker (2019) | prévis +3, émotion +2, malaise +4, rythme +8, réel +0
+9 | Avatar (2009) | complex +1, prévis +3, émotion +4, malaise +0, stylis +0, rythme +8, réel -3
+9 | Retribution (2023) | complex +3, prévis -2, émotion +5, malaise +5, rythme +7, dépays +4
+9 | X-Men 2 (2003) | complex +3, émotion +0, malaise -2, stylis +4, dépays +5, réel +0
+7 | Dernier train pour Busan (2016) | complex -2, prévis +1, émotion +4, malaise +8, rythme +1
+7 | Star Trek (2009) | complex +6, prévis +0, émotion +1, malaise +0, stylis +7, rythme +8, dépays +7, réel -2
+6 | Dragon Ball Super : Super Hero (2022) | complex -2, prévis +4, malaise -1, stylis +8, rythme +10, réel +2
+6 | Star Trek : Générations (1994) | complex +0, prévis +2, stylis +3, rythme +10, réel +1
+6 | Mission : Impossible 3 (2006) | complex +1, prévis +3, émotion +8, stylis +2, rythme +6, dépays +1, réel +0
+5 | La Ligue des Gentlemen Extraordinaires (2003) | complex +2, prévis +4, émotion +2, stylis +5, dépays +5, réel -2
+5 | Fusion (2003) | complex +2, prévis -4, émotion +9, malaise +7, rythme +7, dépays -1, réel +1
+5 | Krypto et les Super-Animaux (2022) | complex -1, prévis +3, émotion +7, stylis +1, rythme +8, dépays +6, réel -4
+5 | Donjons & Dragons : l'Honneur des voleurs (2023) | complex +1, prévis +1, émotion +4, malaise -2, stylis +5, rythme +8, dépays +3, réel +1
+5 | Hitman & Bodyguard (2017) | complex -2, prévis +1, émotion +2, malaise +6, stylis +2, rythme +1, dépays +4
+5 | Night Call (2014) | complex +4, malaise +6, stylis +4, rythme +6, dépays +1, réel +2
+5 | After Earth (2013) | complex +6, prévis +2, malaise +6, stylis +0, rythme +3, dépays +7, réel +0
+5 | Avengers : Infinity War (2018) | complex -3, prévis +0, émotion +5, stylis +5, dépays +6, réel -1
+5 | Resident Evil (2002) | complex +4, prévis +2, émotion +5, malaise +8, stylis -1, rythme +1, dépays +6, réel -2
+5 | Maverick (1994) | prévis +2, malaise +1, stylis +1, rythme +4, dépays +6, réel +2
+4 | Ladyhawke, la femme de la nuit (1985) | complex -3, prévis +6, malaise +0, rythme +3, dépays +6, réel -2
+4 | Les Incognitos (2019) | émotion +2, malaise +0, stylis +1, rythme +3, dépays +1
+4 | Ghost Rider (2007) | complex +0, émotion +0, malaise +1, stylis +0, rythme +9, dépays +6, réel -1
+3 | Scream 4 (2011) | complex +4, prévis +0, émotion +7, malaise +10, stylis +2, rythme +1, dépays +1, réel +2
+3 | 28 Ans plus tard : Le Temple des morts (2026) | complex +4, émotion +7, malaise +10, stylis +4, rythme +7, dépays +5
+1 | Kung Fu Nanny (2010) | complex -1, prévis -1, émotion +6, stylis +0, dépays +0, réel -2
+0 | Nos Pires Voisins (2014) | complex +2, prévis +8, malaise -2, rythme +2, dépays +2, réel +2
-3 | Plus jamais (2002) | complex +2, émotion +7, malaise +3, rythme +1, dépays +2, réel +4

### EVAL-PERSONA-05
+9 | Jackpot (2008) | prévis +6, émotion +5, malaise -6, dépays -1, réel +5
+9 | Il était une fois à Castlebury… (2011) | complex -1, prévis +5, émotion +7, malaise -5, stylis +4, rythme -4, dépays +4, réel +2
+7 | Fantômas (1964) | complex -4, prévis +5, émotion +2, stylis +4, rythme +7, dépays +8, réel +1
+7 | Cars 2 (2011) | complex -3, prévis +10, stylis +2, rythme +3
+7 | L'Été de Kikujiro (1999) | complex +3, prévis +4, émotion +0, malaise -3, stylis -1, rythme +1, dépays +5, réel -1
+7 | La Garçonnière (1960) | prévis +6, émotion +4, malaise +0, stylis +7, rythme +1, dépays +3, réel +0
+6 | American Pie 2 (2001) | complex -1, émotion +10, stylis +3, rythme +1, réel +1
+6 | Les Dieux sont tombés sur la tête 2 (1989) | prévis +6, malaise -1, dépays +3
+6 | La Bande à Picsou, le film : Le Trésor de la lampe perdue (1990) | complex +2, prévis +9, émotion +2, malaise -2, stylis +7, dépays +6, réel -4
+5 | Chitty Chitty Bang Bang (1968) | prévis +5, émotion +3, stylis +4, rythme +4, dépays +5
+5 | L'Atalante (1934) | complex +7, prévis +1, émotion +7, malaise +2, stylis +7, rythme -1, dépays +4
+5 | L'allenatore nel pallone (1984) | émotion +4, malaise -6, stylis -1, rythme +4, dépays +1, réel +3
+5 | Il était une fois en Chine 2 : La secte du lotus blanc (1992) | prévis +6, stylis +5, rythme +8, dépays +2, réel -4
+4 | L'Âge de glace : Les Lois de l'Univers (2016) | prévis +3, émotion +6, malaise -3, stylis +2, dépays +8, réel -1
+4 | Argylle (2024) | complex -5, prévis -1, émotion +2, malaise +0, stylis +2, rythme +6, dépays +5, réel -1
+4 | Malcolm & Marie (2021) | complex -2, prévis -2, émotion +8, malaise +3, stylis +9, dépays +5, réel +2
+4 | Redline (2009) | complex +3, prévis +0, émotion +0, rythme -2, dépays +7, réel -1
+4 | Des oiseaux, petits et gros (1966) | complex +0, prévis +2, émotion -1, malaise +2, stylis +6, rythme +1, dépays +6, réel +0
+4 | Moi, moche et méchant (2010) | complex +6, prévis +4, émotion +1, stylis +4, rythme +8, dépays +6, réel +0
+3 | Buried (2010) | complex +5, prévis -4, stylis -1, rythme +3, dépays +1, réel +1
+3 | Profession : Génie (1985) | complex +2, émotion +4, malaise +3, stylis +8, rythme +4, réel -2
+2 | Les Indians II (1994) | complex -3, prévis +9, émotion +3, malaise -6, stylis +2, rythme +0, dépays +2, réel +2
+2 | À la recherche du bonheur (2006) | prévis +4, émotion +2, malaise +4, stylis +1, rythme +1, dépays -4, réel +5
+2 | Antartica, prisonniers du froid (2006) | complex +0, prévis +1, émotion +6, malaise +5, stylis +2, rythme +8, dépays +4, réel +1
+2 | Une Grande Année (2006) | complex -1, prévis +7, malaise -2, stylis +3, rythme +0, dépays +0, réel +3
+2 | Woody et les robots (1973) | complex +10, émotion +0, malaise +2, stylis +4, rythme +2, dépays +8, réel +0
+1 | 11h14 (2004) | complex -2, prévis +1, émotion +2, stylis +2, réel +0
+1 | Ken Park (2003) | prévis +1, émotion +6, malaise +5, stylis +1, rythme -2, dépays -1, réel +1
-1 | Krampus (2015) | prévis +8, émotion +4, rythme +3, dépays +2, réel +2
-2 | Les Plus Belles Années de notre vie (1946) | complex +3, prévis +3, stylis +7, rythme +1, dépays +2, réel +9

### EVAL-PERSONA-06
+8 | La Cité des douleurs (1989) | prévis +7, émotion +8, malaise +3, stylis +7, rythme -2, réel +5
+7 | La Fièvre dans le sang (1961) | prévis +6, émotion +7, malaise +1, stylis +10, rythme -2, dépays +2
+6 | L'Homme de l'île de Man (1929) | complex +1, prévis +5, malaise -2, stylis +6, rythme -1, dépays +0, réel +7
+6 | Mephisto (1981) | complex +4, prévis +3, émotion +4, malaise +9, stylis +3, rythme +2, dépays +1, réel +4
+6 | L'Emploi (1961) | prévis +0, émotion +9, malaise +6, stylis +3, rythme -3, dépays +1, réel +7
+6 | Pinocchio par Guillermo del Toro (2022) | complex +3, émotion +6, malaise +3, stylis +9, rythme +0, dépays +10
+5 | Week-end à Zuydcoote (1964) | complex +4, émotion +4, malaise +8, stylis +0, rythme +1, dépays +6, réel +10
+5 | Printemps précoce (1956) | complex +2, émotion +8, malaise +0, stylis +7, dépays +2, réel +4
+5 | Sonate d'automne (1978) | complex +3, prévis +1, émotion +10, malaise +4, stylis +7, rythme +1, dépays +5, réel +7
+5 | Prison On Fire (1987) | complex +5, prévis +3, émotion +7, malaise +2, stylis +2, rythme -1, réel +5
+5 | Otto - Der Neue Film (1987) | prévis +6, émotion +2, malaise -7, stylis -1, rythme -2, dépays +2, réel +1
+4 | Le château de la pureté (1973) | complex +5, prévis +3, malaise +4, stylis +3, rythme -5, dépays +2, réel +5
+4 | Nuages flottants (1955) | complex +7, prévis +5, émotion +7, stylis +3, rythme -3, dépays +2, réel +5
+4 | La Couleur pourpre (1985) | prévis +3, malaise +9, stylis +3, rythme +1, dépays +4, réel +2
+4 | Stardust Memories (1980) | complex +0, prévis +9, émotion +7, malaise -3, stylis +1, dépays +4, réel +2
+3 | Millie (1967) | prévis +3, émotion +8, malaise +1, rythme +0, réel -3
+3 | Pour qui sonne le glas (1943) | prévis +4, émotion +5, malaise +0, stylis +5, réel +1
+3 | Macario (1960) | complex +0, émotion +5, malaise +6, stylis +1, rythme -2, dépays +0
+3 | L'Homme qui n'a jamais existé (1956) | prévis +0, émotion +10, malaise +8, rythme +4, dépays +1, réel +8
+3 | Le Rite (1969) | complex +4, prévis +2, malaise +6, stylis +4, rythme -2, dépays +1
+3 | Une journée particulière (1977) | émotion +8, malaise +1, rythme +0, dépays +2, réel +7
+2 | Les Forbans de la nuit (1950) | émotion +7, malaise +5, stylis +6, rythme +3, dépays -1, réel +4
+2 | Le Chouchou du professeur (1958) | complex +0, prévis +9, émotion +9, malaise -7, rythme +2, dépays +6, réel +8
+2 | Josey Wales : hors-la-loi (1976) | complex +1, prévis +2, émotion +4, malaise +5, stylis +3, dépays +1, réel -2
+2 | Fenêtre sur Pacifique (1990) | émotion +7, malaise +9, rythme +4, réel +6
+1 | Demon Slayer : Kimetsu no Yaiba - Le film : En route vers l'entraînement des piliers (2024) | complex +1, prévis +0, malaise +2, stylis +5, réel +4
+1 | Pharaon (1966) | complex +3, malaise +6, stylis +3, rythme +2, dépays +7, réel +8
+1 | Démons (1985) | complex +3, prévis -2, émotion +10, malaise +9, stylis +2, rythme +1, dépays -1, réel +2
+1 | Whisky à gogo (1949) | complex +0, émotion +5, stylis +5, dépays +6, réel +5
+1 | La Vie privée d'Henry VIII (1933) | complex +2, prévis +4, émotion +2, malaise +4, stylis +0, rythme +3, dépays -3, réel +5
+1 | Commitment (2013) | complex +0, prévis +1, émotion +2, stylis +1, rythme +7, réel +1
+1 | Crocodile Dundee (1986) | complex -3, émotion +2, malaise -2, stylis +3, rythme +5, réel -4
+1 | The Majestic (2001) | complex +2, stylis +4, rythme -3, dépays +4
+0 | Je suis un aventurier (1954) | complex +8, prévis +2, émotion +5, malaise -2, stylis +2, rythme +0
+0 | Presence (2025) | complex +1, prévis +2, émotion +8, stylis +4, rythme +0, réel +4
+0 | Le crime était presque parfait (1954) | complex +5, prévis -2, malaise +6, stylis -1, rythme +1, dépays +3, réel +1
+0 | Pokémon, le film : Les secrets de la jungle (2020) | complex -1, prévis +3, émotion +5, malaise +1, stylis +6, rythme +2, dépays +6, réel -2
-2 | Sholay (1975) | complex +1, prévis +2, stylis +10, rythme +4, dépays +2, réel -1
-2 | Infernal Affairs (2002) | complex +1, émotion +8, malaise +3, stylis +6, dépays +3, réel +1
-2 | La Cité de l'ombre (2008) | complex +3, émotion +1, malaise +5, stylis +1, rythme +1, dépays +8, réel +3

### EVAL-PERSONA-07
+10 | Blue Velvet (1986) | complex +6, prévis +3, émotion +3, malaise +4, stylis +2, rythme +2, dépays +3
+10 | Le Grand Sommeil (1946) | prévis +0, émotion +5, malaise +1, rythme +7, dépays +3, réel +4
+9 | The Pale Blue Eye (2022) | complex +6, prévis -3, émotion +7, stylis +3, dépays -3, réel +2
+9 | La Dame de Shanghai (1947) | prévis -2, émotion +5, malaise +6, stylis +3, rythme -3, réel +7
+8 | American Psycho (2000) | malaise +7, stylis +1, rythme +0, dépays -5
+8 | Insomnia (2002) | complex +1, prévis +1, émotion +3, malaise +9, stylis +2
+8 | La Maison du docteur Edwardes (1945) | complex +4, prévis +1, émotion +1, malaise -1, rythme +2, dépays +0, réel +2
+7 | Le Masque de l'araignée (2001) | complex +8, prévis +3, émotion +3, rythme +5, dépays -1, réel +3
+6 | Solaris (1972) | complex +6, prévis -2, émotion +2, malaise +2, rythme +2, dépays +4, réel +5
+6 | Les Incorruptibles (1987) | complex +5, prévis +0, émotion +6, malaise +7, stylis +6, rythme +5, dépays -2, réel +9
+6 | New World (2013) | complex +2, prévis +0, émotion +2, malaise +6, dépays +0
+6 | Cinquième Colonne (1942) | complex +3, prévis +0, émotion +2, stylis +3, rythme +2, dépays +1, réel -1
+6 | Insaisissables 2 (2016) | complex +1, prévis +1, émotion +7, stylis +0, rythme +5, dépays +3, réel +4
+5 | Ne t'endors pas (2016) | complex +7, prévis +4, émotion +4, stylis +3, dépays +1, réel +2
+5 | Bound (1996) | prévis -1, émotion +3, malaise +6, stylis +7, rythme +9, dépays -1, réel +4
+5 | Red Sparrow (2018) | prévis -2, émotion +8, malaise +8, rythme +4, dépays +0
+4 | Terminator : Dark Fate (2019) | émotion +1, malaise +7, stylis +4, rythme +2, réel +1
+4 | Watchmen : Les Gardiens (2009) | complex +5, émotion +6, malaise +1, stylis +3, réel -2
+4 | John Wick : Chapitre 2 (2017) | complex -1, prévis +2, émotion +9, malaise +3, stylis +7, rythme +10, dépays +1, réel +0
+4 | Syriana (2005) | complex +3, prévis -3, émotion +8, malaise +6, stylis +5, rythme +0, dépays +4
+3 | The Dark Knight Rises (2012) | complex -1, prévis +3, malaise +5, stylis +4, rythme +5, dépays +7
+3 | The Game (1997) | complex +3, prévis -2, émotion +9, malaise +2, stylis +7, rythme -1, dépays +1, réel +3
+2 | Divergente 2 : L'Insurrection (2015) | complex +5, prévis -1, émotion +3, malaise +5, stylis +2, rythme +1, dépays +6, réel +1
+2 | Rencontres du troisième type (1977) | prévis -2, émotion +3, stylis +1, rythme +1, dépays +7, réel -3
+2 | Creed : L'héritage de Rocky Balboa (2015) | complex +6, émotion +9, malaise +2, stylis +8, rythme -7, dépays -2, réel +5
+2 | Still Alice (2014) | complex +2, prévis +4, émotion +8, malaise +4, stylis +7, dépays +0
+2 | Les Moutons détectives (2026) | complex -3, prévis +2, émotion +5, malaise +3, stylis -1, rythme -2, dépays +3
+0 | Le Monde de Narnia : Le Lion, la sorcière blanche et l'armoire magique (2005) | complex +7, prévis +5, émotion +1, malaise -1, stylis +7, rythme +1, dépays +10, réel +0
+0 | La Pianiste (2001) | complex +0, émotion +8, malaise +2, stylis +1, rythme +1, réel +2
-1 | Le Casse du siècle (2007) | complex +5, émotion +7, stylis +1, rythme +2, dépays +0, réel +7

### EVAL-PERSONA-08
+8 | Will A Dog (2000) | complex +5, émotion +5, malaise +1, stylis +6, rythme +1, dépays +3
+7 | Ennio (2022) | émotion +6, stylis +7, rythme +1, réel +6
+6 | Vivre ! (1994) | complex +4, émotion +6, stylis +1, rythme +1, dépays +0, réel +1
+6 | You Can See Everything (2026) | complex +3, prévis +0, émotion +2, malaise -2, stylis +5, rythme +1, dépays -3, réel +8
+6 | Coyote vs. Acme (2026) | complex -3, émotion +5, malaise -3, stylis +2, rythme +5
+6 | 3 Idiots (2009) | complex +1, prévis +1, émotion +1, malaise -2, rythme -1, dépays +1
+6 | Il était une fois en Amérique (1984) | complex +0, prévis -3, émotion +9, malaise +7, rythme +3, réel +4
+6 | 20th Century Girl (2022) | complex +2, prévis +3, émotion +7, stylis +0, rythme +3, dépays +3, réel +6
+5 | Avengers (2012) | complex +0, prévis +2, émotion +3, malaise +0, stylis +0, rythme +8, dépays +8
+5 | Empire du soleil (1987) | complex +1, prévis +3, émotion +10, malaise +6, stylis +3, rythme +2, réel +7
+5 | Paris, Texas (1984) | complex +9, émotion +6, malaise +4, rythme +0, dépays -1, réel +5
+5 | Arnaques, crimes et botanique (1998) | complex +3, émotion +7, malaise -2, rythme +6, dépays +3, réel +4
+5 | Enquête sur la sexualité (1965) | complex +6, prévis +6, émotion +6, malaise -1, rythme -3, dépays +4, réel +10
+5 | Sonate d'automne (1978) | émotion +9, malaise +8, stylis +6, dépays +3, réel +4
+5 | Matrix (1999) | complex +3, prévis +4, émotion +5, malaise +8, stylis +2, rythme +5, dépays +9, réel -1
+5 | Je suis toujours là (2024) | complex +6, émotion +9, malaise +2, stylis +7, rythme -3, dépays +1, réel +8
+5 | Portrait de la jeune fille en feu (2019) | complex +5, prévis +6, émotion +5, rythme -1, réel +2
+4 | Joker (2019) | complex +5, prévis -3, émotion +0, malaise +9, stylis -1, rythme -1, dépays -2, réel +7
+4 | Little Miss Sunshine (2006) | prévis +4, émotion +2, rythme +0, dépays +3, réel +1
+4 | La Maison du docteur Edwardes (1945) | complex +4, émotion +4, malaise +0, stylis +6, rythme +1, dépays -2, réel +0
+4 | Casino (1995) | complex +2, prévis +4, émotion +5, malaise +7, stylis +2, rythme -3
+4 | Trois couleurs : Bleu (1993) | prévis +3, émotion +7, malaise +1, stylis +7, dépays +1, réel +8
+4 | Les Moissons du ciel (1978) | complex -3, prévis +2, émotion +6, malaise -5, stylis +2, réel +2
+3 | 42 (2013) | complex +3, prévis +8, émotion +3, malaise +1, stylis +3, rythme +0, dépays +0, réel +9
+3 | Le Huitième Jour (1996) | complex +6, prévis +3, malaise +4, stylis +5, dépays +2, réel +5
+3 | Memories (1995) | prévis -1, émotion +5, malaise +0, stylis +10, rythme -2, dépays +10, réel +1
+2 | Men in Black (1997) | prévis +3, dépays +7, réel +1
+2 | Les Incognitos (2019) | complex -2, émotion +1, stylis +4, rythme +4
+2 | Barbie dans cœur de princesse (2004) | complex -1, prévis +3, malaise +0, stylis +6, rythme +2, dépays +1, réel -1
+2 | Le Roi singe 1 - La Boîte de Pandore (1995) | prévis +0, émotion +0, malaise +1, stylis +4, dépays +1
+1 | 3 femmes (1977) | complex +2, prévis +6, émotion +9, malaise +6, stylis +8, rythme +0, dépays +0, réel +8
+1 | Les Nouveaux Sauvages (2014) | complex +7, prévis +2, malaise +0, dépays +2, réel +0
+1 | Kong : Skull Island (2017) | prévis +0, malaise +5, stylis +2, rythme +1, dépays +7, réel -1
+1 | Pandora (2016) | prévis +2, malaise +1, rythme +7, réel +6
+1 | L'Aile ou la Cuisse (1976) | complex +0, émotion +7, malaise +1, stylis +1, rythme +6, dépays +4, réel +1
+0 | Gatsby le magnifique (1974) | prévis +4, émotion +10, malaise -1, rythme -1, réel +4
+0 | Charlie, mon héros (1989) | complex -3, émotion +10, malaise -5, stylis +6, rythme +3, dépays +6, réel +1
+0 | Le Grand Défi (1986) | complex +1, prévis +6, émotion +2, rythme -2, dépays +1, réel +5
+0 | Spy (2015) | complex -2, prévis +1, malaise +0, stylis +0, rythme +8, dépays +1
-1 | Sniper : Tireur d'élite (1993) | complex +2, prévis +7, émotion +5, malaise +3, stylis +2, rythme +5, dépays +3, réel +2

### EVAL-PERSONA-09
+10 | Avant toi (2016) | complex +0, prévis +3, émotion +8, malaise -2, stylis +2, réel +4
+6 | Winter Break (2023) | complex -1, prévis +2, émotion +8, stylis +5, rythme +0, dépays +0
+5 | Brooklyn (2015) | complex +2, prévis +4, malaise +2, stylis +5, rythme -2, dépays +2
+4 | Centurion (2010) | complex -1, prévis +5, émotion +9, stylis +6, rythme +2, dépays +5
+2 | Le Diable s'habille en Prada (2006) | complex +1, émotion +8, malaise -5, stylis +1, rythme +2
-1 | La Ligue des Gentlemen Extraordinaires (2003) | complex +2, prévis +4, émotion +5, malaise -1, rythme +5, dépays +4, réel -1

### EVAL-PERSONA-10
+10 | Messagères de guerre (2024) | prévis +6, émotion +10, stylis +4, dépays +2, réel +10
+10 | Seuls sont les indomptés (1962) | complex +3, prévis +0, émotion +4, malaise +0, stylis +5, rythme +1, dépays +1
+10 | Keoma (1976) | complex +8, prévis +7, émotion +5, malaise +5, stylis +2, rythme +5, dépays +6
+10 | Stalag 17 (1953) | complex +1, prévis +1, émotion +6, malaise +6, rythme +8, dépays -2, réel +1
+10 | Sierra torride (1970) | prévis +6, émotion +5, stylis +6, dépays +7, réel +7
+10 | Far Away : Les Soldats de l'espoir (2011) | complex +2, prévis +2, émotion +10, malaise +6, stylis +0, rythme +0, dépays +0, réel +4
+9 | La Chute (2004) | complex +0, prévis +3, émotion +9, stylis -1, rythme -2, dépays +0, réel +7
+9 | Papillon (1973) | prévis +1, émotion +10, malaise +8, stylis +2, rythme +4, réel -1
+8 | Les 55 Jours de Pékin (1963) | complex +3, prévis +7, émotion +6, malaise +8, rythme +1, dépays +2, réel +8
+8 | Chasse à mort (1981) | complex -2, émotion +2, rythme +3, dépays +2, réel +3
+7 | Braveheart (1995) | complex +5, prévis +4, émotion +7, malaise +5, stylis +0, rythme +1, dépays +4, réel +9
+5 | Metropolis (1927) | complex +0, émotion +6, malaise +4, stylis +2, rythme +3, dépays +8
+5 | Marqué par la haine (1956) | complex +10, prévis +9, émotion +8, stylis +5, dépays -1, réel +10
+5 | Elle et lui (1957) | complex +3, prévis +2, émotion +8, malaise +1, stylis +4, rythme +0, réel +6
+4 | Un Génie, deux associés, une cloche (1975) | prévis +0, émotion +5, malaise +0, stylis -2, rythme +0, dépays +4
+4 | Bobby, seul contre tous (2009) | complex -1, émotion +7, malaise +5, stylis +2, rythme -2, dépays +1, réel +8
+4 | Le Château de l'araignée (1957) | complex +3, émotion +1, malaise +1, stylis +10, dépays +4, réel +4
+3 | Destination... Lune ! (1950) | prévis +1, émotion -2, malaise +0, stylis +6, rythme -1, dépays +7, réel +2
+3 | Pirates des Caraïbes : Le Secret du coffre maudit (2006) | prévis +2, malaise +2, stylis +3, réel -1
+2 | Le Professeur (1972) | complex +1, prévis +6, émotion +6, malaise -1, stylis +3, rythme +0, dépays -1, réel +5
+0 | Ong-Bak 3 : L'ultime combat (2010) | complex +0, prévis +4, émotion +6, malaise +0, stylis +8, rythme +6, dépays -4, réel +2
+0 | Meurtre parfait (1998) | complex +8, prévis +3, émotion +8, malaise +7, stylis +5, rythme +2, dépays +0, réel +5
+0 | The Call (2020) | complex +1, prévis +1, stylis +2, rythme +0
-1 | Blair Witch (2016) | complex +0, prévis +1, malaise +8, rythme +1, dépays -1, réel +3
-2 | The Killer (2024) | complex +4, prévis +3, émotion +1, malaise +4, stylis +7, rythme +10, dépays +1, réel +6

### EVAL-PERSONA-11
+10 | [SÉRIE] Sense8 (2015) | complex +4, émotion +2, malaise +1, stylis +7, rythme +0, dépays +4, réel -2
+9 | World War Z (2013) | complex +5, prévis +0, émotion +5, stylis -1, rythme +6, réel +1
+8 | [SÉRIE] Frequency (2016) | complex +5, prévis -3, malaise +0, rythme +1, dépays +9, réel +2
+8 | [SÉRIE] Les Nouvelles Aventures de Sabrina (2018) | complex +2, prévis +5, émotion +4, malaise +6, stylis +8, dépays +7, réel +1
+7 | [SÉRIE] Legacies (2018) | complex +10, prévis +0, émotion -4, stylis +6, rythme -4, dépays +7, réel -1
+5 | [SÉRIE] Le Monde incroyable de Gumball (2011) | complex +4, prévis +6, émotion +4, malaise -6, stylis +9, dépays +5, réel -4
+5 | [SÉRIE] Bon Appétit, Your Majesty (2025) | complex +1, émotion +2, malaise +6, rythme +5, dépays +8, réel -2
+5 | [SÉRIE] Love Alarm (2019) | complex +1, prévis +2, émotion +9, malaise +0, stylis +4, rythme -1, dépays +3, réel +7
+5 | L'Associé du diable (1997) | complex +3, prévis -4, émotion +4, stylis +1, rythme -1, dépays +2
+4 | [SÉRIE] Scavengers Reign (2023) | complex +10, émotion +6, stylis +4, rythme +7, dépays +9, réel -1
+4 | [SÉRIE] The Walking Dead (2010) | complex +0, prévis +1, émotion +8, stylis +1, dépays +2
+4 | En route ! (2015) | complex +2, prévis +2, émotion +2, malaise +2, rythme -2, dépays +9
+3 | [SÉRIE] Plunderer (2020) | complex +2, prévis -2, émotion +6, stylis +4, dépays +6, réel +0
+3 | [SÉRIE] The Handmaid's Tale : La Servante écarlate (2017) | complex +4, malaise +6, rythme +2, dépays +6, réel +0
+3 | Magnum Force (1973) | complex +5, prévis +4, malaise +1, stylis +2, dépays +6, réel +5
+2 | [SÉRIE] Sherlock (2010) | complex +6, prévis -3, émotion +8, malaise +4, stylis +1, rythme +3, dépays +4, réel +3
+2 | [SÉRIE] La Maison de David (2025) | complex +4, prévis +3, émotion -2, malaise +4, stylis +3
+2 | [SÉRIE] Sandman (2022) | complex -4, prévis +1, émotion +3, stylis +8, rythme +5, réel +0
+1 | [SÉRIE] Catalina (2016) | complex +5, prévis +5, émotion +6, malaise +4, stylis +4, rythme +4, dépays +4, réel +1
+0 | [SÉRIE] Prison Break (2005) | complex +0, prévis +2, émotion +9, malaise +2, stylis +1, rythme +3, dépays +0, réel -1
+0 | [SÉRIE] Horimiya (2021) | complex -1, prévis +4, émotion +4, malaise +0, stylis +1, dépays +4
+0 | [SÉRIE] Nightflyers (2018) | complex +7, prévis +2, émotion +7, malaise +5, stylis +8, rythme +5, dépays +10, réel -5
+0 | [SÉRIE] Animaniacs (2020) | complex -1, prévis +6, émotion +4, malaise -3, stylis +2, rythme +4, dépays +6, réel -2
+0 | Rushmore (1998) | complex -2, prévis +7, émotion +1, malaise +4, stylis +7, rythme +2, dépays +2, réel +5
-1 | [SÉRIE] Manhunt (2017) | complex +3, prévis +0, émotion +8, malaise +8, stylis +3, dépays -1, réel +2

### EVAL-PERSONA-12
+7 | Le Gangster, le flic et l'assassin (2019) | complex -1, prévis +2, émotion +4, malaise +8, stylis +3, dépays -1
+6 | Le Chien des Baskerville (1939) | émotion +0, malaise +0, stylis +6, rythme +2, dépays -1, réel +1
+5 | L.A. Confidential (1997) | complex +3, prévis +0, émotion +0, malaise +8, stylis +7, rythme +9, dépays +0, réel +5
+5 | Wanted : Choisis ton destin (2008) | complex +1, prévis -2, émotion +6, malaise +4, stylis +3, réel +2
+5 | American Girl (2022) | prévis -3, émotion +9, malaise +6, rythme +4, réel +1
+5 | Menace II society (1993) | complex +7, prévis +5, malaise +5, stylis +3, rythme +6, dépays -1, réel +2
+5 | La Défense Lincoln (2011) | complex +4, prévis +1, émotion +3, malaise +7, rythme +3, dépays +0, réel +6
+5 | Believer (2018) | complex +2, émotion +6, rythme +6, dépays +5, réel +5
+5 | Night in Paradise (2020) | prévis +0, stylis -2, rythme +8, réel +1
+5 | La French (2014) | complex +3, prévis +2, émotion +8, stylis +4, rythme +7
+4 | Les Incorruptibles (1987) | complex +7, prévis -2, émotion +4, stylis +2, rythme +6, dépays +4, réel +5
+4 | Cuban Network (2020) | complex +4, prévis +1, émotion +7, stylis +3, rythme +3, dépays +5, réel +1
+4 | Class 1984 (1982) | prévis -2, émotion +4, malaise +6, stylis +0, rythme +3, dépays +1, réel +1
+3 | Le Temps des gitans (1988) | complex +2, prévis -1, émotion +6, stylis +5, rythme +3, dépays +1, réel +3
+3 | La Plateforme (2019) | complex +1, prévis -1, émotion +8, malaise +5, stylis -4, rythme +9, réel +3
+3 | Léon (1994) | complex +3, prévis +3, émotion +6, malaise +9, stylis +5, rythme +6, dépays -3, réel +3
+3 | Hoffa (1992) | complex +6, prévis +2, émotion +6, malaise +2, stylis +5, rythme +3, dépays +2, réel +6
+3 | Retroaction (1997) | complex +1, prévis +4, émotion +6, malaise +4, rythme +1, dépays -3, réel -1
+2 | Dix Petits Indiens (1945) | complex +4, prévis +1, émotion +7, malaise +3, stylis +3, rythme +1, réel +8
+2 | Les Guetteurs (2024) | prévis -1, émotion +2, malaise +7, stylis +9, rythme +2
+2 | Shiri (1999) | complex +1, prévis +2, émotion +10, malaise +6, stylis -1, rythme +6, dépays +1, réel +3
+2 | La Fiancée de Chucky (1998) | complex +0, prévis +2, émotion +6, malaise +5, stylis +3, rythme +2, réel +2
+2 | Antichrist (2009) | complex +1, prévis +2, malaise +7, stylis -1, rythme -2, dépays +1, réel +5
+1 | The Tourist (2010) | complex +4, prévis +1, émotion +8, malaise +3, dépays +4, réel +4
+1 | The Majestic (2001) | complex +1, émotion +10, malaise -2, dépays +1, réel +4
+0 | Creepshow (1982) | émotion +10, malaise +6, stylis +0, dépays +3, réel -1
-1 | Freddy : Les Griffes de la nuit (2010) | complex +3, prévis -1, émotion +9, malaise +9, stylis +2, rythme +6, dépays -4, réel +3
-2 | La Maison des damnés (1973) | complex +4, rythme +1, dépays +2, réel +2
-3 | Sexmission (1984) | complex +5, prévis +0, stylis +5, rythme -1, dépays +7, réel +5
-3 | Toy Story 4 (2019) | complex +4, prévis +1, malaise +2, stylis +1, rythme -1, dépays +1, réel +5
