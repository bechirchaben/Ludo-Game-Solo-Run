# Ludo: Realm of Shadows — Règles du jeu

> **Statut : v0 (brouillon) — 18/12/2026.** La v1 complète et sans ambiguïté est l'objet du ticket Sprint 0 « Règles complètes v1 » (livrable A1, jalon J1).
> Principe : **les exigences du sujet priment sur les règles d'origine.** Chaque adaptation est tracée en § 3.

## 1. Règles d'origine (résumé fidèle)

### 1.1 Mise en place
- Plateau 4 couleurs : 52 cases de circuit, chemins de finition, zone de victoire centrale, cases sécurisées (étoiles).
- Chaque joueur a 4 personnages uniques dans sa base : **Cheval, Chevalier, Mage, Voleur**.
- Chaque joueur reçoit 2 cartes du **Paquet Jour**.
- Victoire : premier joueur à amener ses 4 personnages dans la zone de victoire.

### 1.2 Personnages
| Personnage | Passif | Capacité active |
|---|---|---|
| **Cheval** | *Trot* : +1 case sur un lancer impair (1, 3, 5) | *Saut d'Obstacle* : saute le premier obstacle (ennemi ou piège) sans s'arrêter ni subir d'effet |
| **Chevalier** | *Armure Lourde* : ne peut être capturé que par un **6 exact** ou une carte de combat | *Coup de Bouclier* : repousse un ennemi adjacent de 3 cases ; si la case d'arrivée est occupée, les deux personnages retournent à leur base |
| **Mage** | *Protection Arcanique* : sur une case sécurisée, protège les alliés à ≤ 3 cases contre cartes d'attaque et capacités | *Échange Téléporté* : échange sa position avec un personnage (allié ou ennemi) à ≤ 6 cases |
| **Voleur** | *Marche Ombragée* : immunisé aux pièges ; non ciblable pendant le Tour Nocturne | *Vol à la Tire* : vole 1 carte au hasard à un adversaire dont un personnage est à ≤ 4 cases |

Une capacité active consomme l'**Action de Capacité** du tour (une seule par tour, avant ou après le lancer).

### 1.3 Déroulement d'un tour
1. **Pioche** : 1 carte (main limitée à 4).
2. **Action** (facultative) : jouer ≤ 1 carte ET/OU activer ≤ 1 capacité.
3. **Lancer** : dé à 6 faces. Un 6 donne un lancer supplémentaire et permet de sortir un personnage. Trois 6 consécutifs annulent le tour.
4. **Déplacement et résolution** : appliquer dé + passifs, puis l'effet de la case (capture, case sécurisée, piège).

### 1.4 Combat et cases
- Atterrir sur un ennemi le renvoie à sa base. **Bonus de capture** : un lancer supplémentaire + une carte.
- Case sécurisée : ni capture, ni ciblage par carte offensive.
- **Blocage** : deux alliés sur une même case ; infranchissable par les ennemis (sauf *Saut d'Obstacle*).

### 1.5 Cartes (exemples d'origine)
| Catégorie | Cartes |
|---|---|
| Commandement / Buffs | *Dé Pipé* (choisir son prochain lancer, 1 à 6), *Sprint Double* (rejouer un tour complet) |
| Debuffs / Sabotage | *Lancer Maudit* (divise par 2 le prochain lancer d'un adversaire), *Poussée de Force* (recule un ennemi de 2 cases) |
| Pièges | *Fosse Piégée* (le prochain ennemi passe son tour), *Case à Pics* (recule de 5 cases) |
| Spéciale | *Éclipse* (déclenche le Tour Nocturne) |
| Paquet Sombre (nuit) | *Téléportation de Masse*, *Frappe de l'Ombre*, *Pacte d'Âme* |

### 1.6 Tour Nocturne
- Déclenché automatiquement tous les **5 tours complets**, ou par la carte *Éclipse*. Dure **2 tours complets**.
- Plateau sombre et néon, pioche dans le **Paquet Sombre**, 4 cases pièges rouges activées au hasard sur les intersections (immobilisation 1 tour ou retour à la base).
- Le Voleur devient invisible et gagne un bonus de déplacement.

## 2. Contraintes du sujet qui s'imposent au jeu

| Exigence du sujet | Conséquence sur les règles |
|---|---|
| « Le jeu se joue à 3 joueurs au moins dans une même partie » | **3 à 4 joueurs** (le mode 2 joueurs d'origine est retiré) |
| Angle A : délai par tour + action automatique à expiration | Minuteur de tour (proposition : 45 s) ; à expiration, action automatique déterministe |
| Angle A : ≥ 3 types d'actions | Piocher, jouer une carte / poser un piège, activer une capacité, lancer, déplacer |
| Angle A : aperçu des coups côté client, revérifié côté serveur | Règles de déplacement **déterministes** et calculables sans information cachée |
| Angle A : rejeu pas à pas depuis l'historique | Chaque aléa (dé, carte piochée, carte volée, pièges nocturnes) est **tiré par le serveur et stocké** avec le coup |
| A1 : cas particuliers (égalité, déconnexion, abandon) | Règles à ajouter (§ 3) |
| B4 : le serveur est l'arbitre | Le client ne tire jamais le dé ; il envoie une intention, le serveur valide et applique |
| Q1/B4 : aucune donnée sensible renvoyée | La main d'un joueur n'est envoyée qu'à lui ; les autres ne voient que le **nombre** de cartes |

## 3. Points ambigus à trancher (propositions pour la v1)

| # | Ambiguïté | Proposition |
|---|---|---|
| 1 | Distance (« rayon », « adjacent », « à ≤ N cases ») | Distance comptée **le long du circuit**, dans les deux sens ; « adjacent » = distance 1. Les chemins de finition sont hors de portée des ciblages. |
| 2 | Chevalier ciblé par un déplacement qui n'est pas un 6 | Le coup est **illégal** (le Chevalier bloque la case) ; l'aperçu client ne le propose pas. |
| 3 | « Tour complet » (nuit, *Sprint Double*) | Un **tour de table** = chaque joueur actif a joué une fois. |
| 4 | Ordre des phases | Machine à états : `PIOCHE → ACTION_AVANT → LANCER → DÉPLACEMENT → ACTION_APRÈS → FIN`. Carte et capacité : une de chaque par tour, à n'importe quelle phase d'action. |
| 5 | Aucun coup légal après le lancer | Le tour passe automatiquement (annoncé aux lecteurs d'écran). |
| 6 | Lancer supplémentaire (6, capture) | Il redémarre en phase `LANCER` sans nouvelle pioche ; trois 6 consécutifs annulent les déplacements du tour. |
| 7 | Main pleine (4) au moment de piocher | La carte piochée est défaussée (ou le joueur choisit quelle carte défausser ; plus simple : défausse automatique de la plus ancienne). |
| 8 | Paquet vide | La défausse est mélangée par le serveur pour reformer le paquet. |
| 9 | Pièges nocturnes « sur les intersections » | 8 cases candidates fixes (les 4 cases d'entrée des chemins de finition + 4 cases médianes) ; le serveur en tire 4, stockées pour le rejeu. |
| 10 | Bonus de déplacement du Voleur la nuit | +1 case sur chaque déplacement du Voleur pendant le Tour Nocturne. |
| 11 | Cumul Trot + bonus nocturne | Seul le personnage concerné bénéficie de son passif ; pas de cumul entre personnages. |
| 12 | Égalité | Impossible pour la 1re place (un seul joueur finit en premier). Classement des suivants : nombre de personnages arrivés, puis distance totale parcourue. |
| 13 | Durée maximale | Limite de 40 tours de table ; au-delà, victoire au classement ci-dessus (garantit une partie de 20 à 30 min). |
| 14 | Déconnexion | Délai de reconnexion de 60 s ; pendant ce temps, ses tours sont joués automatiquement. Après 3 tours automatiques consécutifs, le joueur est exclu (ses personnages quittent le plateau). |
| 15 | Abandon | Le joueur quitte : ses personnages sont retirés. S'il ne reste qu'un joueur, il gagne. |
| 16 | Action automatique à expiration | Piocher si besoin, lancer, puis déplacer le personnage **le plus avancé** qui a un coup légal ; aucune carte ni capacité. |
| 17 | Contenu exact des paquets | À fixer en v1 : liste des cartes avec leurs effets précis et leurs quantités (ex. Paquet Jour = 30 cartes, Paquet Sombre = 15 cartes). |
| 18 | Ciblage « invisible » du Voleur | Le Voleur reste **visible** sur le plateau (lisibilité, accessibilité) mais ne peut être la cible d'aucune carte ni capacité. |

## 4. Périmètre MoSCoW du jeu (proposition, vu le calendrier en solo)

| Priorité | Contenu |
|---|---|
| **Must** | Ludo classique complet (sortie sur 6, déplacement, captures, cases sécurisées, blocages, 3×6, victoire), 4 personnages avec passifs, 3 types d'actions, minuteur + action automatique, déconnexion/abandon, rejeu |
| **Should** | 4 capacités actives, Paquet Jour (6 à 8 cartes différentes), pièges posés |
| **Could** | Tour Nocturne complet (Paquet Sombre, pièges environnementaux, thème néon) |
| **Won't (cette version)** | Cartes nocturnes complexes (*Téléportation de Masse*, *Pacte d'Âme*) si le temps manque |
