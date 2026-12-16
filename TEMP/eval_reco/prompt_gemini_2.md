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

Voici 12 spectateurs, identifiés par un simple code. Pour chacun, déduis son goût à partir de ses notes (genres, ambiances, époques, réalisateurs, acteurs, niveau d'exigence…), puis recommande-lui **6 films** et **6 séries** qu'il n'a pas notés et qu'il aimerait le plus. Certains n'ont noté que des films : déduis quand même les séries qui leur plairaient.

Règles :
- uniquement des œuvres qui existent et figurent sur TMDB, avec leur **titre français TMDB** et leur **année de sortie** (pour une série : l'année de sa première saison) ;
- jamais une œuvre qu'il a déjà notée ;
- vise ce qu'il aimerait vraiment, pas forcément les classiques les plus célèbres ;
- ne pose pas de question, fais au mieux avec ce que tu as.

Réponds **uniquement** avec ce JSON, sans texte autour ni commentaire :

```json
{
  "EVAL-P2-01": {"movie": ["Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)", "Titre (année)"], "tv": ["…6 séries…"]}
}
```
(avec les 12 spectateurs, de EVAL-P2-01 à EVAL-P2-12)

## Les notes des 12 spectateurs

### EVAL-P2-01
+8 | Le Journal de Bridget Jones (2001) | complex +1, prévis +1, émotion +5, malaise +3, stylis +1, rythme +0, dépays +2
+8 | Fashion Maman (2004) | complex +2, prévis +5, émotion +9, malaise -1, stylis +5, rythme +0, dépays +4, réel +2
+8 | High Fidelity (2000) | complex +2, prévis +4, émotion +2, malaise -2, stylis +4, rythme -1, dépays +1, réel +0
+6 | Imagine Me & You (2006) | prévis +5, émotion +8, malaise +1, stylis +2, rythme +2, dépays +0, réel +5
+6 | Un vent de folie (1999) | complex -1, prévis +0, émotion +2, malaise -1, stylis +4, rythme +0
+5 | Un seul deviendra invincible 3 : Rédemption (2010) | complex +5, prévis +2, malaise +7, rythme +7, dépays +2, réel +6
+5 | Plus il est con plus il s'en donne l'air (1980) | complex -7, prévis +7, émotion +0, malaise -3, stylis +2, rythme +4, dépays +2, réel +7
+5 | Allô maman, ici bébé (1989) | complex -2, prévis +9, émotion +5, malaise -7, stylis +1, rythme +5, dépays +3, réel +2
+5 | Le Mytho (2011) | complex +0, prévis -1, malaise -2, stylis +4, rythme -2, réel +8
+5 | Une merveilleuse histoire du temps (2014) | complex -1, prévis +9, émotion +3, malaise -2, rythme +0, réel +6
+4 | Dans la peau de John Malkovich (1999) | complex +3, prévis +6, stylis +3, rythme +2, dépays +4, réel -1
+4 | R.I.P.D. : Brigade fantôme (2013) | complex +1, prévis +1, malaise +1, stylis +5, rythme +8, dépays +1
+4 | Sexy Movie (2006) | complex +0, prévis +3, malaise -3, stylis +2, réel +4
+3 | La Rupture (2006) | complex -2, émotion +5, malaise -4, stylis +4, rythme -1, dépays +4, réel +6
+3 | La Nuit américaine (1973) | complex +3, prévis +6, stylis +7, rythme +3, dépays +0, réel +6
+2 | La Valse des pantins (1982) | prévis -1, malaise +2, stylis +1, rythme -2, dépays +2
+2 | Scary Movie 5 (2013) | rythme +3, dépays -1, réel +4
+2 | Les Producteurs (1968) | prévis +3, émotion +3, stylis +3, dépays +1, réel +0
+2 | Good Time (2017) | complex +3, prévis +2, émotion +10, malaise +9, dépays +0
+2 | Goodbye Christopher Robin (2017) | complex +2, prévis +3, émotion +0, malaise -3, stylis -2, rythme -1, réel +9
+2 | Règlement de comptes (1953) | prévis -2, émotion +7, malaise +7, stylis +0, rythme +4, réel +3
+1 | Aussi profond que l'océan (1999) | prévis -1, émotion +10, malaise +5, rythme +2, dépays +3, réel +4
+1 | Mortal Kombat (2021) | complex -1, prévis +3, émotion +6, malaise +9, stylis +8, rythme +3, dépays +8, réel -2
+1 | Suzume (2022) | prévis -7, émotion +6, stylis +7, dépays +3
+1 | Angry Birds: Le film (2016) | complex +3, émotion +3, malaise -2, stylis +3, rythme +6, dépays +4, réel +0
+1 | Le Seigneur des anneaux (1978) | prévis +0, malaise +1, stylis +3, rythme +6, dépays -3, réel +1
+0 | Doute (2008) | complex +4, prévis +3, émotion +10, malaise +8, stylis +3, rythme -2, dépays +2, réel +2
-2 | Dragon Ball Z - Le Robot des glaces (1990) | complex +1, prévis +2, émotion +1, malaise +1, rythme +6, dépays +2, réel +0

### EVAL-P2-02
+10 | Solaris (1972) | complex +2, prévis -3, émotion +8, malaise +5, stylis +4, rythme +6, dépays +4, réel +4
+10 | Dark City (1998) | complex +5, prévis +1, émotion +5, malaise +9, stylis +0, rythme +8, dépays +3, réel -1
+9 | Tunnel to Summer (2022) | complex +10, émotion +4, stylis +1, rythme +4, réel -1
+8 | I, Robot (2004) | complex +10, prévis +5, émotion +4, malaise +5, stylis +5, rythme +4, dépays +9, réel +2
+7 | Galaxy Quest (1999) | complex +10, prévis -2, malaise -3, stylis -1, rythme +5, dépays +9, réel -1
+7 | Firefall (2022) | complex +1, prévis +2, émotion +8, malaise +4, stylis +7, rythme +2, dépays +4, réel +1
+6 | Contagion (2011) | complex +3, prévis +1, émotion +9, rythme +5, dépays +3, réel +5
+6 | Théorème (1968) | complex +7, prévis -2, émotion +6, rythme +3, dépays -1, réel +6
+5 | Invisible Man (2020) | complex +2, prévis -1, émotion +6, malaise +6, stylis +0, rythme +3, dépays +0, réel -3
+4 | Quand passent les cigognes (1957) | prévis +1, malaise +6, stylis +10, rythme +1, dépays +2, réel +8
+4 | Le Château de l'araignée (1957) | complex +2, prévis +3, émotion +4, malaise +4, stylis +4, rythme -1, réel +1
+4 | Le Port de la drogue (1953) | prévis -1, malaise +0, stylis +5, rythme +2, dépays +1
+4 | Shopping (1986) | complex +1, prévis -2, émotion +0, malaise +1, rythme +3
+4 | Cowboys & Envahisseurs (2011) | complex +5, prévis +0, émotion -1, malaise +1, stylis +3, rythme +9, dépays +6, réel -3
+3 | Captain Marvel (2019) | complex +3, prévis +5, émotion +2, malaise +0, stylis +0, rythme +5, dépays +8, réel +2
+3 | Men in Black (1997) | complex +6, prévis +9, émotion +0, malaise -2, rythme +6, réel +2
+3 | Le Feu sur la glace (1992) | complex +2, prévis +6, émotion +3, malaise -4, stylis +3, rythme +3, dépays +6, réel +10
+2 | Sympathy for Mister Vengeance (2002) | complex +1, prévis +0, émotion +7, malaise +6, stylis +5, rythme +9, dépays -1
+2 | The Blind Side (2009) | complex -2, prévis +1, émotion +5, malaise +2, rythme -3, réel +8
+2 | Memories of Murder (2003) | prévis +1, émotion +7, malaise +9, stylis +3, dépays +1, réel +5
+2 | The Majestic (2001) | complex +4, prévis +6, émotion +6, malaise -1, stylis +7, rythme -1, réel +7
+2 | Old (2021) | complex +3, prévis -1, émotion +8, malaise +9, stylis +1, rythme +4, dépays +3, réel -1
+1 | À armes égales (1997) | complex +3, prévis +2, émotion +1, malaise +4, stylis +0, dépays +1, réel +4
+1 | Maurice (1987) | complex +1, émotion +3, malaise +1, stylis +4, réel +3
+1 | Eden (2025) | complex +0, émotion +8, malaise +4, stylis +0, rythme +5, dépays +1, réel +4
+1 | The Holiday (2006) | complex +2, prévis +0, émotion +6, malaise -3, rythme -2, dépays -3, réel -2
-1 | Les Bleus (1981) | complex -3, prévis +6, malaise -1, stylis +0, dépays +1
-2 | Troie (2004) | complex +3, prévis +3, émotion +3, malaise +1, stylis +3, rythme +5, dépays +9, réel +6
-4 | À la poursuite du diamant vert (1984) | complex -4, prévis +3, rythme +10, dépays +6, réel +1
-4 | Les Frères Grimm (2005) | prévis +1, émotion +1, malaise +3, stylis +0, rythme +3, dépays +6

### EVAL-P2-03
+10 | La Môme (2007) | complex -2, prévis +3, émotion +8, malaise -1, stylis +1, dépays -1, réel +5
+10 | Lisbonne story (1994) | complex +0, prévis +8, émotion +6, malaise +3, rythme +5, dépays +2, réel +6
+9 | Amadeus (1984) | complex +3, stylis +2, rythme +1, dépays +1, réel +6
+9 | La Mélodie du bonheur (1965) | complex +5, prévis +4, émotion +8, stylis +6, rythme +2, dépays +1, réel +9
+6 | On achève bien les chevaux (1969) | complex +6, prévis +2, émotion +7, malaise +4, dépays -2, réel +7
+6 | La Chasse (2012) | complex +7, malaise +0, stylis +7, dépays +2, réel +6
+6 | Mary (2017) | complex +1, prévis +7, stylis +6, rythme -1
+6 | Beat Battle (2002) | complex -2, prévis +8, malaise -3, stylis +5, rythme +0, dépays -2, réel +5
+6 | Le Prêteur sur gages (1965) | complex +3, prévis +9, émotion +8, malaise +0, stylis +4, rythme -2, dépays +3, réel +10
+5 | L'Oracle (2013) | complex +3, émotion +3, malaise +6, stylis +4, rythme +0, dépays +4, réel +3
+4 | Kimi (2022) | complex +4, prévis -5, émotion +5, malaise +4, rythme +10, dépays +3, réel +0
+3 | La Baie des Anges (1963) | complex +4, émotion +9, rythme -1, dépays +3, réel +4
+3 | Lettre d'une inconnue (1948) | complex +4, prévis +6, émotion +10, stylis +3, dépays +2
+3 | La Panthère rose (1963) | complex +0, prévis +3, émotion +6, stylis +5, rythme +2, dépays +3, réel +2
+2 | Diamanti (2024) | complex -3, prévis +6, émotion +7, malaise -2, stylis +4, rythme +0, dépays +4, réel +4
+2 | Bob l'éponge, le film : Un pour tous, tous pirates ! (2025) | complex -1, prévis +3, émotion +5, malaise +0, stylis +3, dépays +9, réel -2
+2 | Les Affameurs (1952) | complex -1, prévis -1, émotion +3, stylis +4, rythme +3, réel +2
+2 | Le Dossier ODESSA (1974) | complex +6, prévis -1, émotion +8, malaise +6, stylis +3, dépays +0, réel +5
+0 | Pourris gâtés (2021) | complex -2, prévis +6, émotion +7, malaise -4, stylis +2, rythme +1, dépays -2, réel -1
+0 | Les Hauts de Hurlevent (1992) | complex +7, prévis +1, émotion +6, malaise +4, stylis +4, rythme +3, dépays +2, réel +3
+0 | Profession Tueur 2 (2022) | complex +0, prévis +3, émotion +2, malaise +0, stylis +8, rythme +8, dépays +2, réel +1
-1 | Borotalco (1982) | complex -3, malaise -7, rythme +7, dépays +0, réel +0

### EVAL-P2-04
+8 | Zootopie (2016) | complex +0, prévis +1, émotion +9, stylis +1, rythme +4, dépays +1, réel -1
+8 | Tempête de boulettes géantes (2009) | prévis +6, émotion +3, stylis +2, rythme +1, dépays +7
+8 | Les Simpson, le film (2007) | complex -2, stylis +8, rythme +0, dépays +6, réel +2
+8 | Fourmiz (1998) | complex -1, émotion +5, malaise -5, rythme +6, dépays -1, réel -2
+7 | Les Boxtrolls (2014) | complex -1, prévis +3, émotion -1, malaise +0, rythme +1, réel +1
+7 | Barbie dans cœur de princesse (2004) | complex -3, émotion +5, malaise -2, rythme -2, réel -3
+7 | Maman, je m'occupe des méchants ! (1997) | complex -1, émotion +6, malaise -6, stylis +3, rythme +3, dépays +4, réel +2
+6 | Indiscrétions (1940) | complex +0, prévis +1, émotion +3, malaise +2, stylis +2, rythme +3, dépays +1, réel +1
+6 | La Petite Sirène (2023) | émotion +5, stylis +7, rythme +0, dépays +3, réel +2
+6 | Speed Racer (2008) | complex -6, prévis +7, émotion +2, malaise -2, stylis +5, rythme +4, réel -3
+6 | Princess Protection Program : Mission Rosalinda (2009) | prévis +1, malaise +0, stylis +0, rythme -1, dépays +4, réel +3
+6 | Le Secret de Térabithia (2007) | complex +4, prévis +1, stylis +4, rythme +0, dépays +4
+6 | Nimona (2023) | complex -1, prévis +2, émotion +6, malaise +4, stylis +6, rythme +5, dépays +4, réel -2
+6 | Princess Bride (1987) | complex -2, prévis +0, émotion +9, malaise +4, stylis +0, rythme +6, réel +0
+5 | Jujutsu Kaisen 0 (2021) | complex -2, prévis +1, émotion +6, malaise +1, stylis +7, rythme +4, réel +0
+5 | La Princesse de Chicago (2018) | complex +3, prévis +10, malaise -7, stylis +2, rythme +2, dépays +3
+4 | The Fall (2008) | complex +1, prévis +7, malaise +3, stylis +3, rythme +5, dépays +7, réel +1
+4 | Le Père de la mariée (1991) | complex -1, émotion +5, malaise +0, rythme -2, dépays +1
+4 | Adam à travers le temps (2022) | complex +3, malaise +3, stylis +4, rythme +5, dépays +9, réel +3
+4 | Still Alice (2014) | complex +4, prévis +2, émotion +9, malaise +1, stylis +7, rythme +2, dépays -1, réel +7
+4 | La Ruée vers l'or (1925) | complex -3, prévis +2, émotion +5, rythme -1, dépays +0, réel +2
+3 | Gabriel's Inferno: Part II (2020) | complex +3, émotion +9, malaise +0, stylis +7, rythme -3, dépays +1, réel +8
+3 | Groom Service (1995) | complex +3, prévis +2, émotion +1, stylis -2, rythme +3
+2 | Star Wars, épisode I - La Menace fantôme (1999) | prévis -2, émotion -2, malaise +1, stylis +6, rythme +6, dépays +10, réel +1
+2 | La Couleur de l'argent (1986) | complex +3, prévis +4, malaise +5, stylis +4, rythme -4, dépays +2, réel +10
+1 | Michael (2026) | prévis +2, émotion +10, malaise +7, stylis +8, rythme +0, dépays -1
+0 | Boys Don't Cry (1999) | complex +4, prévis +4, émotion +9, malaise +6, stylis +0, rythme -2, dépays +1
+0 | Le Cercle : The Ring (2002) | complex +5, prévis +0, émotion +6, malaise +6, stylis +6, dépays -1, réel -1
+0 | Die Hard 4 : Retour en enfer (2007) | complex +4, prévis -2, émotion +1, malaise -1, stylis +2, rythme +5, dépays +3, réel +2
-2 | Le Dernier Refuge (2026) | complex +6, prévis +2, émotion +7, malaise +5, stylis +2, dépays +2, réel +3

### EVAL-P2-05
+10 | Les 55 Jours de Pékin (1963) | prévis +5, malaise +6, stylis +6, rythme +5, dépays +2, réel +10
+10 | Le Cuirassé Potemkine (1925) | complex +6, prévis +7, émotion +6, malaise +2, rythme +2, dépays +0
+10 | La Condition de l’homme III (1961) | complex +8, prévis +0, émotion +8, malaise +4, stylis +6, rythme +0, dépays +6, réel +3
+10 | Jour de colère (1943) | complex +7, prévis +5, émotion +6, malaise -1, stylis +4, rythme -1, dépays +1, réel +3
+10 | La Bataille de Gaulle : J'écris ton nom (2026) | complex +6, prévis +4, émotion +6, malaise +6, stylis +7, rythme -1, réel +9
+9 | George Foreman : Le combat d'une vie (2023) | complex +2, prévis +4, malaise +0, stylis +1, rythme +0, dépays -1, réel +7
+9 | Jeux interdits (1952) | complex +1, prévis +2, émotion +7, malaise +9, stylis +2, rythme +1, dépays +3, réel +4
+9 | Empire du soleil (1987) | prévis +0, émotion +10, malaise +2, stylis -1, rythme -2, dépays +2
+8 | La Cité de Dieu (2002) | complex +0, prévis +3, émotion +3, malaise +5, stylis +0, rythme +1, dépays -4, réel +7
+8 | Apocalypse Now (1979) | complex +6, prévis +3, émotion +3, stylis +6, dépays +3, réel +0
+8 | Un espion ordinaire (2020) | complex -2, prévis +0, émotion +6, malaise +4, rythme +4, dépays +3
+7 | Young Hearts (2024) | complex -1, prévis +3, émotion +8, malaise +3, stylis +1, rythme -4, dépays +0, réel +4
+6 | L'Oracle (2013) | complex +3, prévis +6, émotion +8, malaise +7, stylis +8, rythme +2, dépays +4, réel +7
+6 | Le Trou (1960) | prévis -1, émotion +9, malaise +6, stylis +8, rythme +8, dépays -4, réel +3
+5 | Waves (2019) | complex +3, prévis +4, émotion +10, malaise +1, stylis +2, dépays +0, réel +9
+5 | American History X (1998) | prévis -3, émotion +10, stylis +4, dépays -4, réel +5
+5 | 6 Days (2017) | complex +6, émotion -1, malaise +3, stylis -1, rythme +2, dépays -1
+4 | Colonel Blimp (1943) | complex +6, prévis +4, émotion +9, malaise +8, stylis -2, rythme -4, dépays +1, réel +5
+3 | Le Clan des Siciliens (1969) | complex +0, émotion +8, malaise +2, stylis +0, dépays -1, réel +6
+3 | Baby Cart Vol.01 : Le Sabre de la vengeance (1972) | complex +1, prévis +3, émotion +6, malaise +5, stylis +3, rythme +4, dépays +2, réel +0
+2 | I Came By (2022) | prévis -1, émotion +7, malaise +9, stylis +0, rythme +7, dépays -5, réel +5
+2 | Les Valseuses (1974) | complex +0, émotion +8, malaise -2, stylis +2, rythme -2, dépays +2, réel +5
+2 | Fair Play (2023) | complex -4, émotion +8, malaise +10, stylis +0, rythme +0, dépays -1, réel +1
+1 | Terminator : Dark Fate (2019) | complex +10, prévis +0, émotion +4, malaise +8, stylis +1, réel +0
+1 | Sugarland Express (1974) | complex +6, prévis +4, malaise +5, stylis -1, rythme -2
-2 | Lamb (2021) | complex +1, prévis +0, émotion +6, stylis -1, dépays -1, réel +4
-2 | Jackie Chan dans le Bronx (1995) | complex +1, prévis +0, émotion +7, malaise +4, stylis +7, rythme +9, dépays -1
-2 | Godzilla vs Megaguirus (2000) | complex +3, émotion +6, malaise +2, rythme +3, dépays +5, réel -4

### EVAL-P2-06
+9 | Fast and Furious (2001) | complex +3, prévis +1, émotion +4, malaise +3, rythme +8, dépays +3
+5 | The Blues Brothers (1980) | complex +4, prévis +1, émotion +6, malaise +5, stylis +5, dépays +4, réel +6
+4 | Cody Banks : agent secret (2003) | complex +2, prévis +2, émotion +0, malaise -2, stylis +4, rythme +10, dépays +1
+1 | Aventures croisées (2026) | complex -2, prévis +4, émotion +8, malaise -4, stylis +8, rythme +4, dépays +7, réel -1
+1 | Liaison fatale (1987) | complex +4, prévis +1, émotion +8, malaise +1, stylis +2, rythme +1, dépays +2, réel +9
+1 | Monstres & Cie (2001) | complex +2, prévis +3, émotion +4, stylis +1, rythme -1, dépays +6
+0 | Borat : Leçons culturelles sur l'Amérique pour profit glorieuse nation Kazakhstan (2006) | complex +1, prévis -1, émotion +7, malaise +3, stylis -4, rythme -3
-1 | Chat noir, chat blanc (1998) | complex +1, prévis +8, émotion +9, malaise -4, stylis +3, rythme +2, dépays +1, réel +3

### EVAL-P2-07
+9 | Miraï, ma petite sœur (2018) | complex +3, prévis -3, stylis +2, rythme +1, dépays +8, réel -2
+9 | Harry Potter et l'Ordre du Phénix (2007) | prévis +0, malaise +2, stylis +4
+9 | Hellboy (2019) | complex +2, prévis +2, émotion +8, malaise +4, stylis +9, rythme +7, réel -2
+9 | Maléfique (2014) | prévis +0, émotion +4, malaise -1, stylis +9, rythme +2, dépays +9
+9 | Descendants (2015) | complex +2, prévis +5, émotion +6, malaise +0, stylis +5, rythme +1, dépays +4, réel +0
+8 | La Reine des neiges II (2019) | complex +1, prévis +2, émotion +7, malaise +0, stylis +10, rythme -2, réel -2
+8 | Prince of Persia : Les Sables du temps (2010) | prévis +5, émotion +9, malaise +1, stylis +5, dépays +2
+8 | Les Trolls (2016) | complex +4, prévis +1, malaise +2, stylis +3, rythme +0, dépays +4, réel +5
+8 | One Piece Film - Stampede (2019) | complex +1, émotion +2, malaise -1, stylis +7, rythme +5, dépays +10, réel -2
+8 | Ciao Alberto (2021) | complex +0, prévis +7, émotion +6, malaise +0, stylis +7, rythme +7, dépays +4, réel -1
+8 | Super Mario Bros., le film (2023) | complex +2, prévis +7, émotion +5, malaise -3, stylis +4, rythme +3, dépays +5
+8 | Pokémon, le film : Mewtwo contre-attaque (1998) | prévis +0, émotion +8, malaise +4, stylis +4, rythme +9
+8 | Fantômas se déchaîne (1965) | complex +0, prévis +5, émotion +3, malaise +1, stylis +10, rythme +6, dépays +7, réel +0
+7 | Hôtel Transylvanie (2012) | prévis +6, émotion +7, malaise +4, stylis +7, rythme +0, réel -1
+7 | Dracula (2025) | complex -1, prévis +1, émotion +2, stylis +2, rythme +4, dépays +6, réel -2
+7 | L'Empire contre-attaque (1980) | complex +5, prévis +3, émotion +3, malaise -2, stylis +3, rythme +6, dépays +10, réel -5
+6 | Astérix aux Jeux olympiques (2008) | complex -1, prévis +2, émotion +0, malaise -3, stylis +3, rythme -2, dépays +8, réel -4
+6 | Mickey 17 (2025) | complex +3, prévis +2, malaise +3, rythme +5, dépays +5
+6 | Mes vies de chien (2017) | complex -1, émotion +1, malaise -1, stylis +6, rythme +2, dépays +5, réel +2
+5 | Sherlock Holmes : Jeu d'ombres (2011) | complex +5, prévis +0, émotion -1, malaise +4, stylis -2, rythme +4, dépays +2, réel +2
+5 | Wicked (2024) | complex +1, émotion +3, malaise +0, stylis +5, rythme -2, dépays +9, réel +0
+5 | Charlie et la Chocolaterie (2005) | complex +4, prévis +1, émotion +1, malaise +2, stylis +1
+4 | L'Étrange Histoire de Benjamin Button (2008) | complex +1, prévis -1, émotion +3, malaise +5, stylis +2, rythme +2, dépays +4, réel +2
+3 | Twilight, chapitre 5 : Révélation, 2ème partie (2012) | complex -3, malaise +5, stylis +5, réel +0
+3 | Cinquante nuances plus sombres (2017) | complex +3, prévis +6, émotion +8, stylis +6, rythme -3, dépays +2, réel +7
+3 | Sherlock Gnomes (2018) | complex -5, prévis +4, émotion +5, malaise -3, rythme +3, dépays +5, réel -3
+1 | Le Troisième Homme (1949) | complex +7, prévis +1, émotion +3, malaise +0, stylis +7, rythme +5, dépays +2, réel +0
+1 | Les Banlieusards (1989) | complex +2, prévis +1, stylis +3, rythme +3, dépays -4
-1 | La Mule (2018) | complex +0, prévis +6, émotion +4, malaise +1, stylis +1, rythme -2, dépays -2, réel +4
-1 | La Véritable Histoire du Petit Chaperon rouge (2005) | complex +2, prévis +5, émotion +5, malaise -2, stylis +5, dépays +2, réel +3

### EVAL-P2-08
+8 | Le Locataire (1976) | complex +6, émotion +6, rythme +2, dépays -6, réel +1
+5 | Dans ses yeux (2009) | complex +4, émotion +10, malaise +5, stylis +1, rythme +2, dépays -2, réel +1
+5 | Tetris (2023) | complex +4, émotion +0, malaise +5, stylis -2, dépays +0, réel +8
+5 | The Dog Stars (2026) | complex +5, prévis +3, stylis +1, dépays +10
+5 | 3 Billboards : Les Panneaux de la vengeance (2017) | émotion +10, stylis +4, rythme -2, réel +10
+5 | L'Esprit de Caïn (1992) | complex +6, prévis -1, émotion +6, stylis -2, rythme +3, dépays +2
+4 | Searching : Portée disparue (2018) | complex +6, prévis -2, émotion +2, malaise +4, rythme +4, dépays +5
+4 | End of Watch (2012) | prévis +1, émotion +2
+4 | Adieu ma concubine (1993) | prévis +0, émotion +7, malaise +2, stylis +4, dépays +1, réel +6
+4 | Luther : Soleil déchu (2023) | complex +2, malaise +8, rythme +3, dépays +2, réel +2
+4 | Sauvage : Canicule 2 (2024) | complex +6, prévis -3, émotion +4, stylis +3, rythme +5, dépays -1, réel +7
+4 | Love Lies Bleeding (2024) | complex +3, prévis +4, émotion +6, stylis +6, rythme +4, dépays +3, réel +0
+3 | Evangelion:3.0+1.01 Thrice Upon A Time (2021) | complex +7, prévis +1, émotion +0, malaise +1, stylis +6, rythme +5
+3 | Black Phone 2 (2025) | prévis -3, émotion +6, malaise +10, rythme +2, dépays +0, réel -2
+3 | Seul sur Mars (2015) | complex +6, prévis +1, émotion +6, malaise +6, stylis +6, rythme +6, dépays +3, réel +4
+2 | Close (2022) | complex +1, prévis +0, émotion +10, malaise +1, stylis +1, rythme -2, dépays +1, réel +6
+2 | Le Garde du corps (1961) | complex +0, prévis -2, émotion +5, malaise -1, stylis +3, réel +3
+2 | Meshes of the Afternoon (1943) | complex +6, prévis -2, émotion +7, malaise +5, stylis +3, rythme +2, dépays +4, réel +3
+2 | L'Honneur du Dragon (2005) | prévis +1, émotion +1, malaise +3, stylis +9, dépays +1
+2 | Thirteen (2003) | complex +0, prévis +2, émotion +6, stylis +1, rythme -2, dépays +2
+2 | Mad City (1997) | complex +5, prévis -1, émotion +9, malaise +2, stylis +5, rythme +2, dépays +0, réel +6
+1 | Tyler Rake (2020) | complex +3, prévis +5, émotion +3, malaise +3, rythme +9, dépays +0, réel +2
+1 | Escobar (2017) | complex +0, émotion +4, malaise +3, dépays +1, réel +3
+1 | Elizabeth : l'âge d'or (2007) | complex +6, malaise +2, stylis +2, rythme +0, dépays +3
+0 | Le Mystère Andromède (1971) | complex +6, prévis +5, émotion +6, malaise +4, stylis +7, rythme +4, dépays +3, réel +5
+0 | Sexmission (1984) | complex +1, émotion +1, dépays +8, réel +0
+0 | Démons 2 (1986) | complex +2, prévis +2, émotion +8, malaise +9, stylis +2, rythme +3, dépays +0
-1 | Badland Hunters (2024) | prévis +2, émotion +5, stylis +3, rythme +10, réel +4
-1 | Expendables : Unité spéciale (2010) | complex +3, prévis -1, émotion +5, malaise +0, stylis +6, rythme +10, réel +1
-2 | Le Dernier Samouraï (2003) | complex +3, prévis +5, émotion +10, malaise +0, stylis +10, rythme +4, dépays +3
-2 | Capricorn One (1977) | émotion +3, rythme +10, dépays -1
-8 | Les Aventures de Bernard et Bianca (1977) | complex -2, prévis +4, émotion +3, malaise -1, stylis +6, rythme +5, dépays +5

### EVAL-P2-09
+10 | [SÉRIE] Gachiakuta (2025) | prévis +3, malaise +3, stylis +7, rythme +5, dépays +5
+10 | Les Indestructibles (2004) | complex +1, prévis +4, émotion +0, malaise +1, rythme +9, réel +2
+8 | [SÉRIE] Black Clover (2017) | prévis -1, émotion +5, malaise -1, stylis +10, dépays +10, réel +0
+7 | [SÉRIE] Chasseurs de Trolls : Les Contes d'Arcadia (2016) | complex +0, prévis +4, émotion +1, malaise -2, stylis +9, dépays +2, réel -5
+7 | [SÉRIE] TSUKIMICHI -Moonlit Fantasy- (2021) | complex -1, émotion +3, stylis +6, rythme +4, dépays +7, réel +3
+7 | Détective Conan : Le Requiem des détectives (2006) | complex +5, prévis -4, émotion +1, malaise +5, dépays +2, réel +2
+6 | [SÉRIE] Megalo Box (2018) | complex -2, prévis +2, émotion +4, stylis +7, dépays +10, réel +2
+6 | [SÉRIE] NieR Automata Ver1.1a (2023) | complex +3, prévis +3, malaise +2, stylis +4, rythme +5, dépays +10, réel -3
+6 | [SÉRIE] Cyberpunk: Edgerunners (2022) | prévis -2, rythme +4, dépays +10, réel -4
+5 | [SÉRIE] FROM (2022) | complex +6, prévis -5, émotion +6, malaise +9, rythme +4, dépays -1, réel -9
+5 | [SÉRIE] Devil May Cry (2025) | prévis -1, émotion +4, malaise +3, stylis +9, rythme +4
+5 | [SÉRIE] Spider-Man (1967) | complex -1, prévis +8, émotion +2, malaise -3, stylis +9, rythme +8, dépays +9, réel -2
+4 | [SÉRIE] Van Helsing (2016) | complex -3, prévis +1, émotion +0, malaise +8, stylis +6, rythme +2, dépays +7, réel +3
+4 | [SÉRIE] Vagabond (2019) | complex +2, malaise +4, rythme +6, réel -2
+3 | [SÉRIE] Atlantis (2013) | prévis +6, émotion +4, malaise +2, dépays +9, réel -4
+3 | [SÉRIE] L'Homme qui tombe à pic (1981) | complex -1, prévis -1, émotion +1, stylis +3, dépays +3, réel +0
+3 | [SÉRIE] Wayne (2019) | complex +3, prévis +3, émotion +5, malaise +2, stylis +4, rythme +5, dépays +5, réel +4
+3 | [SÉRIE] Superman & Loïs (2021) | prévis +3, émotion -3, malaise -1, stylis +0, rythme +3, dépays +7, réel +4
+3 | Knick Knack (1989) | complex -1, prévis +4, émotion +7, malaise -2, rythme +8, réel +1
+3 | Herbes flottantes (1959) | prévis +1, émotion +4, malaise +1, dépays -1, réel +3
+2 | [SÉRIE] Pas de profit, pas d'amour (2024) | prévis +7, émotion +3, stylis +4, dépays +2, réel +4
+1 | [SÉRIE] Rebelde (2004) | complex +2, prévis +2, malaise -2, stylis +6, rythme +1, dépays +1, réel +4
+1 | [SÉRIE] Once Upon a Time (2011) | complex +5, émotion +2, malaise -2, dépays +10
+1 | [SÉRIE] Mr Inbetween (2018) | complex +4, prévis +4, émotion +5, malaise +6, stylis +4, réel +3
+1 | Né un 4 juillet (1989) | complex +1, prévis +2, émotion +2, malaise +3, stylis +0, réel +6
+0 | Insidious : Chapitre 3 (2015) | complex +3, prévis +1, émotion +8, malaise +8, stylis +6, rythme +5, dépays +2, réel +1

### EVAL-P2-10
+6 | [SÉRIE] Slugterra (2012) | complex +2, émotion +4, malaise -1, stylis +5, rythme +6, dépays +8, réel -3
+6 | [SÉRIE] Alexa & Katie (2018) | complex -2, prévis +5, émotion +3, malaise -5, stylis +5, dépays +2
+6 | Dilwale Dulhania Le Jayenge (1995) | complex +1, stylis +1, rythme +1, dépays +3, réel +3
+6 | Love, Simon (2018) | complex -2, émotion +9, stylis +2, dépays +2, réel -1
+6 | Les Commitments (1991) | émotion +5, malaise +1, stylis +3, rythme +1, dépays +5
+5 | [SÉRIE] Young Sheldon (2017) | complex +0, prévis +7, émotion +5, stylis +0, rythme +2, dépays +3, réel +5
+5 | [SÉRIE] Amphibia (2019) | complex +0, prévis +7, émotion +0, malaise -3, stylis +4, rythme +4, réel +0
+5 | [SÉRIE] Oh My Venus (2015) | complex -2, prévis +4, émotion +5, malaise +4, rythme -4, dépays +0
+5 | [SÉRIE] Hometown Cha-Cha-Cha (2021) | complex -3, prévis +1, émotion +9, stylis +0, rythme -1, dépays -2, réel +6
+5 | [SÉRIE] Haunted Hotel (2025) | complex -1, prévis +0, émotion +6, stylis -2, rythme +2, dépays -3, réel +1
+5 | La Vallée des plaisirs (1970) | prévis +1, émotion +6, malaise +3, stylis +6, rythme -2, dépays +0, réel +8
+5 | Le Retour des Sorciers :  Alex contre Alex (2013) | complex +1, prévis +4, émotion +4, malaise -3, stylis +6, rythme +4, réel +0
+4 | [SÉRIE] Boruto : Naruto Next Generations (2017) | complex -1, prévis +0, émotion +2, malaise -3, stylis +7, rythme +10, dépays +8
+4 | [SÉRIE] Suburgatory (2011) | prévis +7, émotion +5, malaise -3, stylis +0, rythme +4
+4 | [SÉRIE] Dark Crystal : Le Temps de la résistance (2019) | complex +7, prévis +3, émotion +1, malaise +2, stylis +3, rythme +6, dépays +7, réel +0
+4 | [SÉRIE] Skins (2007) | prévis +6, émotion +8, malaise +2, stylis +2, rythme -1, dépays +3, réel +1
+3 | [SÉRIE] The Eminence in Shadow (2022) | complex +2, prévis +3, émotion +5, malaise -1, stylis +7, rythme -3, réel +1
+3 | [SÉRIE] Duncanville (2020) | complex +1, prévis +3, émotion +6, malaise -1, stylis +6, rythme +4, réel +3
+3 | [SÉRIE] See (2019) | complex -1, prévis +4, émotion +6, malaise +6, stylis +2, rythme +5, dépays -1, réel +3
+3 | Blanche Neige, les souliers rouges et les sept nains (2019) | complex -4, prévis -1, émotion +4, malaise -1, rythme -1, dépays -1, réel -2
+2 | Spider-Man : New Generation (2018) | prévis +4, émotion +10, stylis +10, rythme +8, dépays +7, réel -5
+1 | Fenêtre sur cour (1954) | complex +3, émotion +5, stylis +1, rythme +6, dépays +2, réel +4
+0 | [SÉRIE] Legion (2017) | complex +8, prévis +3, émotion +3, malaise -1, rythme +7, dépays +8
+0 | [SÉRIE] Zoo (2015) | complex +2, prévis +4, malaise +7, stylis -3, rythme +2, réel +2
+0 | [SÉRIE] Fast & Furious : Les espions dans la course (2019) | complex -1, prévis +4, émotion +5, stylis +1, dépays +7, réel +1
-1 | [SÉRIE] The Knick (2014) | complex +3, prévis +4, émotion +3, malaise +4, stylis +1, rythme -1, dépays +1, réel +5

### EVAL-P2-11
+10 | Accattone (1961) | complex +2, prévis +5, émotion +4, malaise +4, stylis +6, dépays +3
+10 | Entre le ciel et l'enfer (1963) | complex +4, prévis +1, émotion +3, rythme +0, dépays +4, réel +2
+9 | Rendez-vous (1940) | complex +1, émotion +8, malaise -2, stylis +7, rythme +0, dépays +1, réel -3
+9 | Les Temps Modernes (1936) | complex +1, prévis +5, malaise +1, rythme +1, réel +2
+9 | Le Docteur Jivago (1965) | prévis +1, émotion +7, stylis +1, dépays +4, réel +5
+8 | Les Fantastiques Années 20 (1939) | complex +4, prévis +1, émotion +4, malaise +4, stylis +5, rythme +3, réel +4
+8 | Un condamné à mort s'est échappé (1956) | complex +3, prévis -1, émotion +10, malaise +10, stylis +3, dépays +2
+8 | Chaussure à son pied (1954) | complex +1, prévis +3, émotion +5, malaise +0, stylis +7, dépays +1, réel +2
+7 | Sergent York (1941) | complex +0, prévis -1, malaise +8, stylis +2, réel +8
+7 | Négociateur (1998) | complex +2, prévis -1, émotion +6, stylis +4, rythme +6, dépays +3, réel +1
+7 | My Name Is Khan (2010) | complex +0, prévis +8, émotion +4, malaise +3, stylis +3, rythme +0, dépays +2, réel +5
+6 | La Mort aux trousses (1959) | complex +2, prévis +1, émotion +1, malaise +6, rythme +9, dépays +2, réel +2
+6 | Les Comancheros (1961) | complex +0, émotion +4, malaise +1, stylis +6, rythme +7, dépays +7, réel +0
+6 | Jarhead : La Fin de l'innocence (2005) | complex +4, prévis +5, émotion +9, malaise +6, dépays +4, réel +4
+5 | Shutter Island (2010) | complex +2, prévis +1, émotion +10, malaise +8, stylis +5, dépays +0, réel +7
+5 | L'Homme qui en savait trop (1956) | prévis +0, émotion +3, malaise +10, stylis +0, rythme +9
+5 | Viridiana (1962) | complex -1, prévis +3, malaise +1, stylis +7, réel +5
+5 | Noblesse oblige (1949) | complex +5, prévis +4, émotion +2, malaise +8, rythme +0, dépays -2, réel +0
+5 | Magic Mike (2012) | complex +2, prévis +5, émotion +3, malaise -3, stylis +1, dépays +0
+4 | Un, deux, trois (1961) | complex -2, prévis +3, émotion +1, stylis -2, rythme +1, dépays -2
+4 | L'Accusé (2017) | prévis -5, émotion -1, malaise +7, stylis +1, rythme +0, dépays +2, réel +5
+2 | She's the Man (2006) | complex -1, stylis +1, rythme +0, dépays +7
+1 | Les Copains des neiges (2008) | complex -2, prévis +3, émotion +6, malaise -6, rythme +6, dépays +5, réel +0
+1 | Taken 2 (2012) | émotion +1, malaise +5, stylis +5, rythme +6, dépays +2, réel +3
+1 | Le Roi lion (1994) | complex -3, prévis +3, émotion +7, malaise +1, stylis +10, rythme +0, dépays +0, réel -2
+1 | Ray (2004) | complex +1, prévis +5, émotion +10, malaise +1, stylis +5, rythme +1, dépays +4
+0 | Au hasard Balthazar (1966) | complex +2, prévis +5, émotion +7, malaise +10, stylis +3, dépays +0
-1 | Le chant de Noël des Pierrafeu (1994) | complex +0, prévis +7, émotion +6, stylis +4, rythme +4, dépays +4, réel +2
-1 | Pokémon, le film : Noir - Victini et Reshiram (2011) | complex -1, prévis +4, émotion +0, malaise -3, stylis +6, rythme +0, dépays +8, réel -1
-3 | Les Couloirs du temps : Les Visiteurs II (1998) | complex +7, prévis -2, malaise -3, stylis +1, rythme +4, dépays +6, réel -1

### EVAL-P2-12
+6 | Scarface (1983) | prévis +2, malaise +0, rythme +6
+5 | Le Silence des agneaux (1991) | complex +3, émotion +9, malaise +9, stylis +4, rythme -1, dépays +2, réel +9
+4 | Key Largo (1948) | complex +7, prévis -1, stylis +3, rythme +6, dépays +0, réel +7
+3 | Snowden (2016) | prévis +3, émotion +2, malaise +4, stylis +3, rythme +6, dépays +3
+3 | Mulholland Drive (2001) | complex +6, émotion +6, malaise +6, stylis +8, dépays +3
+3 | Entre le ciel et l'enfer (1963) | complex +1, prévis +0, émotion +3, malaise +1, dépays -1, réel +5
+3 | Le Château ambulant (2004) | prévis +2, émotion +4, malaise -1, stylis +10, rythme +0, dépays +7, réel +2
+3 | Dogville (2003) | complex +5, prévis -2, émotion +3, malaise +7, stylis +1, rythme +0, dépays +0, réel +5
+3 | La Couleur des sentiments (2011) | complex +0, prévis +0, émotion +9, malaise +8, stylis +0, dépays -3, réel +7
+2 | Une femme sous influence (1974) | complex +3, prévis +3, stylis +6, rythme -3, réel +5
+2 | The Dark Knight : Le Chevalier noir (2008) | complex +2, émotion -1, stylis +0, rythme +4, réel -1
+2 | A Taxi Driver (2017) | prévis +6, émotion +7, stylis +0, dépays +5
+1 | Les Nageuses (2022) | complex +2, prévis +3, émotion +8, malaise +8, stylis +0, dépays +1, réel +5
+1 | Frenzy (1972) | émotion +8, malaise +8, stylis +2, rythme +1, dépays -2, réel +4
+1 | Les Nerfs à vif (1962) | complex +3, prévis -1, émotion +5, malaise +3, rythme +1, dépays -1, réel +7
+1 | Les Ailes du désir (1987) | complex +1, prévis +4, émotion +6, stylis +7, rythme +1, dépays +3, réel +2
+0 | Fréquence interdite (2000) | complex +2, prévis +1, émotion -1, malaise +2, stylis +3, rythme +7, dépays +5, réel +1
+0 | Sisu : De l'or et du sang (2022) | complex -1, prévis -1, émotion +5, malaise +7, stylis +4, rythme +7, dépays +3, réel +10
+0 | Play Dirty (2025) | prévis +2, émotion -2, malaise +2, dépays -1, réel -1
+0 | La Prisonnière du désert (1956) | complex -3, prévis +3, émotion +5, stylis +4, rythme +5, dépays +3, réel +6
-1 | Sauvée par Amour (2022) | complex +1, prévis -1, émotion +10, stylis +5, rythme +0, dépays +3, réel +5
-1 | Ong-Bak (2003) | complex +2, émotion +0, malaise +2, stylis +5, rythme +8, dépays -2, réel +2
-1 | Man on Fire (2004) | complex +1, émotion +8, malaise +5, stylis +3, rythme +7, dépays -1, réel +1
-1 | Les Enfants loups, Ame & Yuki (2012) | complex +0, prévis +2, émotion +2, malaise -2, stylis +4, rythme +3, dépays +9, réel -1
-1 | Les Oiseaux (1963) | complex +1, prévis +2, malaise +6, stylis +4, rythme +7, dépays +0, réel +5
-1 | Get Out (2017) | complex +7, prévis -4, émotion +7, malaise +9, stylis +4, rythme +1, dépays +0, réel +4
-1 | Impardonnable (2021) | complex +7, prévis +7, émotion +10, malaise +5, rythme +0, dépays -3, réel +6
-1 | Sans un bruit (2018) | complex +2, prévis +4, émotion +0, malaise +9, stylis +3, rythme +3, réel +0
-2 | Le Narcisse noir (1947) | prévis +4, émotion +8, malaise +2, rythme -4, réel +5
-2 | À la recherche du bonheur (2006) | complex +0, prévis +5, émotion +2, malaise +3, stylis +0, réel +7
-2 | Un chien andalou (1929) | complex +5, émotion +2, malaise +0, rythme -3, dépays +9, réel -3
-2 | Players (2013) | prévis +3, émotion +4, malaise +5, stylis +7, dépays +2, réel +7
-2 | On continue à l'appeler Trinita (1971) | complex +2, prévis +3, émotion +3, malaise +3, stylis +5, rythme +1, dépays +3, réel +3
-3 | Harry Potter et la Coupe de feu (2005) | complex +1, prévis +4, émotion +2, malaise +2, stylis +8, rythme +0, réel +0
-4 | Doctor Strange (2016) | complex -2, prévis +6, émotion +3, stylis +6
