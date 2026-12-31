# Ludo: Realm of Shadows — Règles du jeu

> **Statut : v1.1 (validée) — 29/12/2026.** Ticket S0-03 (#3), livrable A1, jalon J1.
> Établie par entretien (une décision à la fois) à partir de la v0 et des 18 ambiguïtés relevées. La v0 reste consultable dans l'historique Git.

## 0. Principes directeurs

1. **Le sujet prime sur le jeu d'origine.** Toute adaptation est tracée au § 12.
2. **En cas de doute, la règle la plus simple et la plus déterministe.** Chaque règle doit pouvoir s'écrire comme un test automatisé.
3. **Le serveur est l'arbitre.** Le client envoie une intention ; le serveur valide, tire les aléas et applique.
4. **Tout aléa est tiré par le serveur et enregistré** avec le coup (dé, mélange, carte volée, pièges nocturnes, premier joueur), ce qui permet le rejeu pas à pas.
5. **La seule information cachée est la main des joueurs** (et l'ordre des paquets). Tout le reste est visible : l'aperçu des coups côté client est donc toujours calculable.

## 1. Joueurs et matériel

| Élément | Règle |
|---|---|
| Joueurs | **3 ou 4** (le mode 2 joueurs d'origine est retiré : le sujet exige au moins 3 joueurs) |
| Couleurs | Rouge, Vert, Jaune, Bleu, attribuées dans l'ordre d'arrivée dans le salon. Chaque couleur a aussi une **forme** et une **lettre** (R, V, J, B) pour ne jamais porter l'information par la seule couleur |
| Ordre de jeu | Sens horaire : Rouge → Vert → Jaune → Bleu (couleurs absentes sautées). Le **premier joueur est tiré au sort** par le serveur |
| Personnages | Chaque joueur a 4 personnages uniques, tous dans sa base au départ : **Cheval, Chevalier, Mage, Voleur** |
| Cartes | Chaque joueur reçoit **2 cartes du Paquet Jour** au départ. Main limitée à **4 cartes** |
| Dé | Un dé à 6 faces, tiré uniquement par le serveur |

## 2. Plateau

### 2.1 Schéma numéroté

```
 .   .   .   .   .   .  10  11! 12   .   .   .   .   .   .
 .   .   .   .   .   .  09  V1  13*  .   .   .   .   .   .
 .   .  R   base .   .  08* V2  14   .   .  V   base .   .
 .   .   .   .   .   .  07  V3  15   .   .   .   .   .   .
 .   .   .   .   .   .  06  V4  16   .   .   .   .   .   .
 .   .   .   .   .   .  05  V5  17!  .   .   .   .   .   .
51  00* 01  02  03  04! ##  ##  ##  18  19  20  21* 22  23
50! R1  R2  R3  R4  R5  ##  FIN ##  J5  J4  J3  J2  J1  24!
49  48  47* 46  45  44  ##  ##  ##  30! 29  28  27  26* 25
 .   .   .   .   .   .  43! B5  31   .   .   .   .   .   .
 .   .   .   .   .   .  42  B4  32   .   .   .   .   .   .
 .   .  B   base .   .  41  B3  33   .   .  J   base .   .
 .   .   .   .   .   .  40  B2  34*  .   .   .   .   .   .
 .   .   .   .   .   .  39* B1  35   .   .   .   .   .   .
 .   .   .   .   .   .  38  37! 36   .   .   .   .   .   .
```

Légende : `00`–`51` cases du circuit (sens horaire) · `*` case sécurisée · `!` case candidate aux pièges nocturnes · `R1`–`R5` (etc.) chemin de finition de la couleur · `FIN` zone de victoire · `base` zone de départ. Coordonnées (ligne, colonne) de chaque case sur une grille 15 × 15 : générées par le script du ticket plateau, à reprendre telles quelles dans le code.

### 2.2 Cases particulières

| Couleur | Case de départ (sécurisée) | Étoile (sécurisée) | Dernière case du circuit | Chemin de finition |
|---|---|---|---|---|
| Rouge | 00 | 08 | 50 | R1 → R5 |
| Vert | 13 | 21 | 11 | V1 → V5 |
| Jaune | 26 | 34 | 24 | J1 → J5 |
| Bleu | 39 | 47 | 37 | B1 → B5 |

- **Cases sécurisées** : 00, 08, 13, 21, 26, 34, 39, 47.
- **Cases candidates aux pièges nocturnes** (8) : 04, 11, 17, 24, 30, 37, 43, 50. Ce sont les 4 cases d'entrée des chemins de finition et les 4 cases qui bordent le carrefour central. Aucune n'est sécurisée.

### 2.3 Progression d'un personnage

La position d'un personnage est un entier `progression` propre à sa couleur, ce qui rend toutes les règles indépendantes de la couleur :

| Progression | Position | Case absolue |
|---|---|---|
| −1 | Base | — |
| 0 à 50 | Circuit | `(caseDeDépart + progression) mod 52` |
| 51 à 55 | Chemin de finition F1 à F5 | — |
| 56 | Zone de victoire (arrivé) | — |

### 2.4 Distances

- **Distance** entre deux cases du circuit : nombre de cases le long du circuit, **dans le sens le plus court** : `min(|a − b|, 52 − |a − b|)`. « Adjacent » = distance 1.
- **« Devant »** un personnage : dans son sens de déplacement (sens horaire), `(b − a + 52) mod 52`.
- Les **bases, chemins de finition et la zone de victoire sont hors de portée** : un personnage qui s'y trouve ne peut ni cibler ni être ciblé, et ne compte pas pour les portées.

## 3. Personnages

### 3.1 Passifs (toujours actifs)

| Personnage | Passif | Règle précise |
|---|---|---|
| **Cheval** | *Trot* | Si la valeur du dé (§ 4.4) est **impaire** (1, 3, 5), le Cheval avance d'**une case de plus** |
| **Chevalier** | *Armure Lourde* | Il ne peut être capturé **par déplacement** que si la valeur du dé est **exactement 6**. Un autre déplacement qui finirait sur lui est **illégal**. L'Armure ne protège pas des cartes ni des capacités |
| **Mage** | *Protection Arcanique* | Tant que le Mage est sur une **case sécurisée**, les personnages de son propriétaire à **distance ≤ 3** de lui (lui compris) ne peuvent être ciblés par aucune carte ni capacité adverse |
| **Voleur** | *Marche Ombragée* | Immunisé contre **tous les pièges** (posés et nocturnes). Pendant le Tour Nocturne : il ne peut être ciblé par aucune carte ni capacité adverse, et avance d'**une case de plus** à chaque déplacement. Il reste visible sur le plateau |

Les passifs ne se transmettent pas : chaque bonus ne s'applique qu'au personnage qui le possède.

### 3.2 Capacités actives

Une capacité se joue **pendant la phase Action, avant le lancer**, au plus **une par tour**. Le personnage qui l'utilise doit être sur le circuit. Pas de temps de recharge.

| Personnage | Capacité | Cible et portée | Effet |
|---|---|---|---|
| **Cheval** | *Saut d'Obstacle* | Le Cheval lui-même | Si le joueur déplace ce Cheval à ce tour, celui-ci **ignore le premier obstacle** de son trajet : il peut franchir **un blocage adverse**, ou ne pas subir **le piège** de sa case d'arrivée. S'arrêter sur un blocage reste interdit. Sans effet si un autre personnage est déplacé |
| **Chevalier** | *Coup de Bouclier* | Un personnage adverse **adjacent** (distance 1) au Chevalier | La cible recule de **3 cases** sur son propre trajet (progression minimum 0). Si la case d'arrivée est **occupée et non sécurisée**, la cible **et** les personnages présents retournent à leur base. Si elle est sécurisée, ils y cohabitent |
| **Mage** | *Échange Téléporté* | N'importe quel autre personnage (allié ou adverse) sur le circuit à **distance ≤ 6** | Le Mage et la cible **échangent leurs positions**. Aucune capture ni aucun piège ne se déclenche |
| **Voleur** | *Vol à la Tire* | Un adversaire qui a **au moins un personnage ciblable à distance ≤ 4** du Voleur et **au moins une carte** | Le serveur tire **au hasard** une carte de la main de l'adversaire et la donne au voleur. Impossible si la main du voleur est pleine |

**Précisions de S3-02** (déduites des règles ci-dessus, [decisions.md](../pilotage/decisions.md)) :
- *Saut d'Obstacle* : le saut reste prêt jusqu'au prochain déplacement du Cheval dans le tour, lancer supplémentaire compris, et ne sert qu'une fois. Il est jouable même sans obstacle sur le trajet.
- *Coup de Bouclier* : « occupée » compte tous les personnages présents, alliés du Chevalier et de la cible compris. En reculant, la cible franchit les blocages. Le coup est impossible si la case sécurisée d'arrivée contient déjà 2 personnages du joueur ciblé (§ 5).
- *Échange Téléporté* : chacun avance ou recule **sur son propre trajet**. Il est impossible si l'un des deux passait avant sa case de départ ou au-delà de la progression 50, s'il réunissait deux joueurs sur une case non sécurisée, s'il mettait 3 personnages d'un joueur sur une case, ou si les deux sont sur la même case. Un allié peut être échangé même sur une case sécurisée : le § 3.3 ne concerne que les adversaires.
- *Vol à la Tire* : seuls le voleur et le volé savent quelle carte a changé de main.

### 3.3 Personnage ciblable

Un personnage adverse est **ciblable** (par une carte ou une capacité) seulement s'il remplit les 4 conditions suivantes :
1. il est sur le circuit (progression 0 à 50) ;
2. il n'est pas sur une case sécurisée ;
3. il n'est pas protégé par un Mage (*Protection Arcanique*) ;
4. ce n'est pas un Voleur pendant le Tour Nocturne.

Exception : *Frappe de l'Ombre* ignore la condition 2 (§ 6.3).

## 4. Déroulement d'un tour

### 4.1 Machine à états

```
DÉBUT ──(tour à passer ?)── oui ──────────────────────────────▶ FIN
  │ non
  ▼
PIOCHE (automatique : 1 carte si main < 4)
  ▼
ACTION  ⏱ 30 s — au plus 1 carte et au plus 1 capacité, puis « Lancer »
  ▼
LANCER (le serveur tire le dé)
  ├── 3e six consécutif ────────────────────────────────────▶ FIN
  ▼
DÉPLACEMENT  ⏱ 30 s — choisir un coup légal (aucun coup légal → FIN)
  ▼
RÉSOLUTION (capture, piège, arrivée, victoire ?)
  ├── lancer supplémentaire ? ── oui ──▶ LANCER  ⏱ 30 s
  ▼ non
FIN → joueur suivant (ou tour bonus de Sprint Double)
```

### 4.2 Les trois types d'actions (exigence de l'angle A)

1. **Jouer une carte** (dont poser un piège).
2. **Activer une capacité** de personnage.
3. **Lancer le dé et déplacer** un personnage.

### 4.3 Règles du tour

- **Pioche** : au début du tour, le joueur pioche 1 carte dans le paquet en vigueur (Jour, ou Sombre la nuit). **Main pleine (4) : pas de pioche.**
- **Action** : seulement avant le premier lancer du tour. Au plus **une carte** et **une capacité**, dans l'ordre choisi.
- **Lancer supplémentaire** : obtenu sur un **6** ou après une **capture par déplacement**. Il ne donne **ni nouvelle pioche ni nouvelle phase Action**. Un seul lancer supplémentaire par lancer, même si un 6 et une capture ont lieu ensemble.
- **Trois 6 consécutifs** dans le même tour : le troisième n'est pas joué et le tour se termine. Les déplacements déjà faits restent acquis.
- **Aucun coup légal** après un lancer : le tour se termine automatiquement, et c'est annoncé aux lecteurs d'écran.
- **Minuteur** : chaque décision attendue du joueur (phase Action, choix du déplacement, lancer supplémentaire) dispose de **30 secondes**. Le minuteur repart à zéro à chaque nouvelle décision. À expiration, le serveur joue l'action automatique (§ 8).

### 4.4 Valeur du dé et distance parcourue (ordre de calcul)

1. **Valeur brute** : le tirage du serveur, ou la valeur choisie avec *Dé Pipé*.
2. **Lancer Maudit** : si le joueur est maudit, la valeur est divisée par 2, arrondie au supérieur (6 → 3, 5 → 3, 1 → 1). On obtient la **valeur du dé**.
3. La **valeur du dé** sert à : la sortie de base (6), le lancer supplémentaire (6), le *Trot* (impair) et l'*Armure Lourde* (6 exact).
4. **Distance parcourue** = valeur du dé + *Trot* (+1 pour le Cheval si impair) + bonus nocturne (+1 pour le Voleur la nuit).

## 5. Déplacement et résolution

### 5.1 Coups légaux

| Situation | Règle |
|---|---|
| Sortie de base | Avec une valeur de dé de **6** (ou la carte *Renfort*), un personnage de la base est placé sur sa **case de départ** (progression 0). Le 6 est alors consommé par la sortie |
| Déplacement | Un personnage du circuit ou du chemin de finition avance de la distance parcourue |
| Arrivée | Il faut atteindre la zone de victoire (56) **exactement**. Un coup qui dépasse est illégal |
| Blocage | **Deux personnages d'un même joueur** sur une même case du circuit forment un blocage. Un adversaire ne peut **ni le franchir ni s'y arrêter** (sauf *Saut d'Obstacle* pour le franchir). Le propriétaire peut le franchir |
| Capacité d'une case | Au plus **2 personnages d'un même joueur** par case du circuit. Les chemins de finition et la zone de victoire n'ont pas de limite |
| Chevalier adverse | S'arrêter sur un Chevalier adverse seul, hors case sécurisée, n'est légal qu'avec une valeur de dé de **6** |

### 5.2 Résolution à l'arrivée d'un déplacement

1. **Case occupée par un seul personnage adverse, non sécurisée** → **capture** : il retourne à sa base. Bonus de capture : **un lancer supplémentaire et une carte** (si la main n'est pas pleine).
2. **Case sécurisée** : jamais de capture ; les personnages de joueurs différents y cohabitent.
3. **Piège** : un piège se déclenche uniquement quand un personnage **termine un déplacement au dé** sur sa case. Le passage ne déclenche rien, et les autres mouvements (repoussé, échangé, téléporté) non plus.
4. **Arrivée en zone de victoire** : si c'est le 2e personnage arrivé du joueur, la partie se termine (§ 9.3).

## 6. Cartes

### 6.1 Règles générales

- Une carte se joue **pendant la phase Action**, au plus **une par tour**, puis va dans la défausse de son paquet.
- Les cartes jouées sont publiques (annoncées à tous). La main d'un joueur n'est visible que par lui ; les autres voient seulement **le nombre** de cartes.
- **Paquet vide** : le serveur mélange la défausse pour reformer le paquet (mélange enregistré). Si la défausse est vide aussi, on ne pioche pas.
- **Pièges posés** : visibles par tous, avec leur propriétaire. Ils sont posés sur une case du circuit **libre** (sans personnage ni piège, non sécurisée) à **distance ≤ 6** d'un des personnages du poseur. Un piège se déclenche sur le **premier personnage adverse** qui termine un déplacement au dé sur sa case (jamais sur les personnages du poseur, jamais sur un Voleur), puis il est retiré.

### 6.2 Paquet Jour (30 cartes)

| Carte | Qté | Catégorie | Cible | Effet |
|---|---|---|---|---|
| *Dé Pipé* | 3 | Commandement | Soi | Le joueur choisit la valeur de son prochain lancer (1 à 6). Pas de lancer supplémentaire, même sur 6 (la sortie de base reste permise) |
| *Sprint Double* | 2 | Commandement | Soi | À la fin de ce tour, le joueur rejoue un tour complet **sans pioche**. Ne peut pas être jouée pendant un tour bonus |
| *Renfort* | 4 | Commandement | Un de ses personnages en base | Le place sur sa case de départ sans faire 6 (impossible si un blocage allié l'occupe déjà). Le lancer suit normalement |
| *Lancer Maudit* | 4 | Sabotage | Un adversaire | Son **prochain lancer** est divisé par 2 (arrondi au supérieur). Une seule malédiction à la fois par joueur |
| *Poussée de Force* | 4 | Sabotage | Un personnage adverse ciblable | Il recule de **2 cases** sur son trajet (progression minimum 0). Ciblage impossible si la case d'arrivée est occupée |
| *Frappe* | 3 | Combat | Un personnage adverse ciblable à **≤ 3 cases devant** un de ses personnages | **Capture** : retour à la base (y compris un Chevalier). Pas de bonus de capture |
| *Fosse Piégée* | 4 | Piège | Une case (§ 6.1) | Le personnage piégé fait **passer à son propriétaire son prochain tour** entier |
| *Case à Pics* | 4 | Piège | Une case (§ 6.1) | Le personnage piégé **recule de 5 cases** (progression minimum 0), sans capture ni nouveau piège |
| *Éclipse* | 2 | Spéciale | — | Le Tour Nocturne commence au **prochain tour de table**. Injouable la nuit ou si une Éclipse est déjà en attente |

**Précisions de S3-03** (déduites des règles ci-dessus, [decisions.md](../pilotage/decisions.md)) :
- *Dé Pipé* : la valeur choisie remplace le tirage. Elle est divisée si le joueur est maudit et compte dans la règle des trois 6. Une capture donne quand même un lancer supplémentaire, tiré au hasard.
- *Sprint Double* : le tour bonus suit immédiatement, dans le même tour de table. Il est perdu si le joueur quitte la partie.
- *Renfort* : possible dans les mêmes conditions qu'une sortie avec un 6. Un blocage adverse sur la case de départ l'empêche donc aussi.
- *Poussée de Force* : impossible si la case d'arrivée est occupée par qui que ce soit, même si elle est sécurisée.
- *Fosse Piégée* : le prochain tour du joueur est passé en entier, sans pioche, tour bonus compris. Il ne compte pas comme un tour automatique (§ 9.1). Un lancer supplémentaire du tour en cours reste joué.
- *Case à Pics* : si la case située 5 cases derrière est occupée par un autre personnage, le piégé reste sur place. Le piège est retiré dans tous les cas.
- *Saut d'Obstacle* (§ 3.2) : si le Cheval n'a franchi aucun blocage, le piège de sa case d'arrivée est ignoré et **reste en place**. S'il en a franchi un, le piège agit.
- Un joueur qui quitte la partie emporte ses pièges.
- *Éclipse* est injouable tant que le Tour Nocturne n'est pas livré (S3-08) : elle n'aurait aucun effet.

### 6.3 Paquet Sombre (12 cartes, pioché uniquement la nuit)

| Carte | Qté | Cible | Effet |
|---|---|---|---|
| *Frappe de l'Ombre* | 6 | Un personnage adverse à **≤ 4 cases** d'un de ses personnages, **même sur case sécurisée** | **Capture** : retour à la base. Les autres conditions de ciblage (Mage, Voleur de nuit) s'appliquent |
| *Téléportation de Masse* | 3 | Soi | **Tous ses personnages sur le circuit** avancent de 3 cases, sans capture ni piège. Un personnage dont la case d'arrivée serait illégale ne bouge pas |
| *Pacte d'Âme* | 3 | Un de ses personnages sur le circuit + un personnage adverse ciblable à **≤ 6 cases** de lui | Les **deux** retournent à leur base |

À la fin du Tour Nocturne, les cartes sombres encore en main sont **défaussées**.

## 7. Tour Nocturne

| Élément | Règle |
|---|---|
| Tour de table | Chaque joueur actif a joué un tour, en partant du premier joueur. Un tour bonus (*Sprint Double*) ne compte pas |
| Déclenchement | Au début du tour de table qui suit **5 tours de table de jour consécutifs**, ou au début du tour de table qui suit une *Éclipse* |
| Durée | **2 tours de table**. Ensuite, le compteur de tours de jour repart à 0 |
| Pioche | Dans le **Paquet Sombre** (les cartes Jour en main restent jouables) |
| Pièges nocturnes | Au début de la nuit, le serveur tire **4 cases** parmi les 8 candidates (§ 2.2), sauf celles qui portent déjà un piège posé. Il attribue au hasard **2 « Entrave »** (le propriétaire passe son prochain tour) et **2 « Gouffre »** (retour à la base). Ils touchent **tous les joueurs**, sauf les Voleurs, restent actifs toute la nuit (non consommés), puis disparaissent |
| Voleur | +1 case par déplacement, non ciblable, toujours visible |
| Affichage | Thème sombre « néon ». L'information reste portée par la forme et le texte, pas seulement par la couleur |

## 8. Action automatique (expiration du minuteur)

| Phase en cours | Action jouée par le serveur |
|---|---|
| Action | Aucune carte ni capacité ; le dé est lancé |
| Lancer supplémentaire | Le dé est lancé |
| Déplacement | Le coup légal du personnage **le plus avancé** (plus grande progression ; une sortie de base compte comme la moins avancée). Égalité : Cheval, puis Chevalier, puis Mage, puis Voleur |

L'action automatique est **déterministe** : rejouée avec les mêmes aléas, elle donne le même résultat.

## 9. Cas particuliers

### 9.1 Absence et déconnexion

Il n'y a pas de règle spéciale de déconnexion : le minuteur s'en charge. Un joueur absent subit l'action automatique à chaque décision. Un tour est dit **automatique** quand le joueur n'y a pris aucune décision lui-même. Après **3 tours automatiques consécutifs**, le joueur est **exclu** (traité comme un abandon). Revenir et jouer remet le compteur à 0.

### 9.2 Abandon

À tout moment, un joueur peut quitter la partie :
- ses personnages et ses pièges sont retirés du plateau ;
- ses cartes partent dans les défausses ;
- si c'était son tour, le tour passe au joueur suivant.

**S'il ne reste qu'un joueur, il gagne.** Avec 2 joueurs ou plus, la partie continue.

### 9.3 Fin de partie et classement

- **Victoire** : le premier joueur qui amène **2 de ses 4 personnages** en zone de victoire gagne. La partie s'arrête immédiatement.
- **Limite de durée** : à la fin du **40e tour de table**, la partie s'arrête et le classement désigne le gagnant.
- **Classement** (des suivants, ou de tous à la limite) :
  1. nombre de personnages arrivés ;
  2. somme des progressions (une base compte 0) ;
  3. ordre de passage à partir du premier joueur.

  Il n'y a donc jamais d'égalité.
- Les joueurs qui ont abandonné ou ont été exclus sont classés derniers : le plus tôt parti est le dernier.

## 10. Information visible, information cachée, aléas enregistrés

| Visible par tous | Visible par son seul propriétaire | Jamais envoyé au client |
|---|---|---|
| Plateau, personnages, pièges posés et nocturnes, nombre de cartes de chaque joueur, cartes jouées, malédictions en cours, numéro de tour de table, phase, minuteur | Sa main ; la carte volée (voleur et volé) | Ordre des paquets |

**Aléas tirés et enregistrés par le serveur** (pour le rejeu pas à pas) : premier joueur, mélange initial des deux paquets, chaque valeur de dé, chaque carte piochée, l'index de la carte volée, les cases et effets des pièges nocturnes, chaque nouveau mélange de défausse.

## 11. Exemples traduits en cas de test (vérification du ticket)

| # | Situation | Résultat attendu |
|---|---|---|
| T1 | Personnage rouge à la progression 48, valeur du dé 4 | Progression 52 = case R2 |
| T2 | Personnage à la progression 54, valeur du dé 3 | Coup illégal (54 + 3 = 57 > 56) |
| T3 | Cheval, valeur du dé 3 | Il avance de 4 cases |
| T4 | Valeur du dé 4 menant sur un Chevalier vert seul, case 20 (non sécurisée) | Coup illégal ; avec un 6, capture |
| T5 | Main de 4 cartes au début du tour | Pas de pioche ; la main reste à 4 |
| T6 | Lancers 6, 6, 6 dans le même tour | Les deux premiers sont joués ; le 3e termine le tour sans déplacement |
| T7 | Joueur maudit, valeur brute 6 | Valeur du dé 3 : pas de sortie de base, pas de lancer supplémentaire |

## 12. Traçabilité des décisions (ambiguïtés de la v0)

| # | Ambiguïté | Décision v1 | § |
|---|---|---|---|
| 1 | Distance, « adjacent », « à ≤ N cases » | Le long du circuit, sens le plus court ; bases et finitions hors de portée | 2.4 |
| 2 | Chevalier visé sans 6 | Coup illégal ; l'Armure ne protège que du déplacement | 3.1, 5.1 |
| 3 | « Tour complet » | Tour de table (chaque joueur actif joue une fois) | 7 |
| 4 | Ordre des phases | Carte et capacité **avant le lancer uniquement** (choix de simplicité) | 4.1, 4.3 |
| 5 | Aucun coup légal | Le tour se termine automatiquement, annoncé | 4.3 |
| 6 | Lancer supplémentaire, 3 × 6 | Ni pioche ni action ; le 3e six termine le tour, les coups déjà faits restent | 4.3 |
| 7 | Main pleine | Pas de pioche | 4.3 |
| 8 | Paquet vide | Défausse remélangée par le serveur | 6.1 |
| 9 | Pièges nocturnes | 4 parmi 8 cases candidates fixes, 2 Entrave + 2 Gouffre | 2.2, 7 |
| 10 | Bonus nocturne du Voleur | +1 case par déplacement | 3.1, 7 |
| 11 | Cumul des bonus | Pas de transmission entre personnages ; ordre de calcul fixé | 3.1, 4.4 |
| 12 | Égalité | Classement à 3 critères, jamais d'égalité | 9.3 |
| 13 | Durée maximale | 40 tours de table | 9.3 |
| 14 | Déconnexion | Pas de règle spéciale : action automatique, exclusion après 3 tours automatiques | 9.1 |
| 15 | Abandon | Personnages retirés ; seul restant = gagnant | 9.2 |
| 16 | Action automatique | Lancer, puis le personnage le plus avancé ; aucune carte | 8 |
| 17 | Contenu des paquets | Jour : 9 cartes différentes, 30 au total ; Sombre : 3 différentes, 12 au total | 6 |
| 18 | Voleur « invisible » | Visible mais non ciblable la nuit | 3.1 |
| 19 | Condition de victoire (v1.1) | 2 personnages arrivés au lieu de 4 : aucune des 6 000 parties simulées n'était gagnée avant la limite de 40 tours | 9.3 |

Autres décisions de l'entretien : **minuteur de 30 s** ; **pièges visibles** (pour que l'aperçu des coups côté client reste exact) ; **cartes sombres défaussées** à la fin de la nuit.

## 13. Périmètre MoSCoW

| Priorité | Contenu |
|---|---|
| **Must** | Ludo classique complet (§ 2, § 5), 4 passifs, 3 types d'actions, minuteur et action automatique, absence, abandon, fin de partie, rejeu |
| **Should** | 4 capacités actives, Paquet Jour complet, pièges posés |
| **Could** (prévu au Sprint 3, premier à couper en cas de retard) | Tour Nocturne léger : Paquet Sombre (3 cartes), pièges nocturnes, bonus du Voleur, thème néon |
| **Won't (cette version)** | Mode 2 joueurs, actions après le lancer, pièges cachés, minuteur réglable |

## Historique

| Version | Date | Changement |
|---|---|---|
| v0 | 18/12/2026 | Résumé des règles d'origine + 18 ambiguïtés |
| v1 | 18/12/2026 | Ambiguïtés tranchées par entretien, plateau numéroté, paquets complets, cas particuliers |
| v1.1 | 29/12/2026 | Victoire à **2 personnages** arrivés au lieu de 4 (§ 5, § 9.3), après simulation de 6 000 parties ([decisions.md](../pilotage/decisions.md)) |
| v1.1, précisée | 31/12/2026 | § 3.2 : cas limites des 4 capacités (S3-02), sans changement des effets |
| v1.1, précisée | 31/12/2026 | § 6.2 : cas limites des cartes du Paquet Jour et des pièges (S3-03), sans changement des effets |
