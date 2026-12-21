# Fiche studio et fiche jeu — jalon J1

> Ticket S0-02 (#2), partie A1 du sujet. Rédigée le 21/12/2026.
> À lire avec [regles-du-jeu.md](regles-du-jeu.md) (règles v1), qui forme l'autre moitié du livrable J1.

## 1. Le studio : Studio Nyx

| | |
|---|---|
| **Qui** | Jeune studio indépendant de jeux web multijoueurs, jouables dans le navigateur, sans installation |
| **Choix fondateur** | Ne dépendre d'**aucun framework tiers** : le studio maîtrise toute sa pile technique et la réutilise d'un jeu à l'autre |
| **Sa pile maison** | `nyx-php` (API JSON orientée objet), `nyx-js` (interface à DOM virtuel et gestion d'état), `nyx-sass` (système de styles à base de tokens) |
| **Ses valeurs** | **Équité** (le serveur arbitre chaque coup), **accessibilité** (jouable au clavier et au lecteur d'écran), **sobriété** (pas de dépendance, pas de requête inutile), **réutilisation** (le framework ne connaît pas le jeu) |
| **Ses outils internes** | Modération et statistiques automatisées sur une plateforme no code (n8n), branchée sur l'API du jeu |

### Organisation de l'équipe

Le studio compte **une seule personne**, qui tient tous les rôles qu'une équipe de 3-4 personnes se répartirait. Chaque rôle a sa preuve dans le dépôt :

| Rôle | Responsabilités | Où le voir |
|---|---|---|
| Responsable produit | Règles, priorités MoSCoW, backlog | `docs/conception/`, tableau GitHub n°3 |
| Architecte et développeur back | `nyx-php`, API du jeu, base de données | `frameworks/nyx-php/`, `apps/ludo/api/` |
| Développeur front et intégrateur | `nyx-js`, `nyx-sass`, interface du jeu | `frameworks/nyx-js/`, `frameworks/nyx-sass/`, `apps/ludo/web/` |
| Designer et référent accessibilité | Charte, maquettes, audit RGAA | `docs/maquettes/`, `docs/accessibilite/` |
| Qualité et documentation | Tests, revues de PR, documentation utilisateur | `docs/qualite/`, `docs/utilisateur/` |
| Outillage no code | Automatisations n8n, outil de modération | `nocode/`, `docs/nocode/` |

## 2. Le jeu : Ludo: Realm of Shadows

**En une phrase** : un Ludo tactique en ligne où chaque joueur mène quatre héros aux pouvoirs différents, joue des cartes et pose des pièges, jusqu'à ce que la nuit tombe sur le plateau et en change les règles.

| | |
|---|---|
| **Genre** | Jeu de plateau de stratégie au **tour par tour** (angle A), avec une part de hasard maîtrisée |
| **Joueurs** | **3 ou 4** par partie, chacun sur son propre appareil |
| **Durée d'une partie** | **20 à 30 minutes**. Le minuteur de 30 s par décision et la limite de 40 tours de table la bornent |
| **Public visé** | Groupes d'amis ou de collègues qui veulent jouer ensemble **à distance**, sur une pause ou une soirée, à partir de 10 ans (fantastique, sans violence réaliste). Ils connaissent le Ludo (« petits chevaux ») : la prise en main est immédiate |
| **Public inclus dès la conception** | Joueurs au **clavier seul** ou au **lecteur d'écran**, et joueurs **daltoniens** (couleur + forme + lettre) |
| **Supports** | Navigateur sur **ordinateur** et **mobile** (interface adaptée aux deux) |
| **Accès** | Compte gratuit, salon public, partie privée par code |

### Ce qui rend le jeu rejouable

1. **Quatre personnages asymétriques** : le Cheval, le Chevalier, le Mage et le Voleur ont chacun un passif et une capacité. On ne joue pas le même pion de la même façon.
2. **Des cartes et des pièges** : 9 cartes Jour (30 exemplaires) changent le rythme (*Dé Pipé*, *Renfort*), sabotent (*Lancer Maudit*, *Poussée de Force*) ou piègent le plateau.
3. **Le Tour Nocturne** : tous les 5 tours de table (ou sur une *Éclipse*), la nuit tombe. Elle apporte un paquet de cartes sombres, des pièges qui apparaissent au hasard, et un Voleur intouchable.
4. **Des décisions sous contrainte** : 30 secondes pour choisir. Faut-il jouer sa carte maintenant, ou la garder ?
5. **Une partie jamais identique** : dé, pioche et pièges nocturnes sont tirés par le serveur. Chaque partie terminée peut être **revue pas à pas**, pour comprendre le coup décisif.

### Pourquoi ce n'est pas « une succession de formulaires »

Le plateau est un **état partagé qui évolue en continu** : positions, mains, pièges, phase jour ou nuit, minuteur. Chaque joueur voit les coups des autres apparaître sans recharger la page. Le serveur accepte ou refuse chaque intention, et une action automatique se joue quand un joueur ne répond pas.

## 3. Problématique reformulée

> Comment le **Studio Nyx** peut-il concevoir et développer ses trois frameworks maison (une API PHP orientée objet, un framework JavaScript à DOM virtuel gérant des états, et un framework SASS), assez **génériques** pour servir à ses prochains jeux, et assez **robustes et documentés** pour faire tourner **Ludo: Realm of Shadows** ? Dans ce jeu, trois ou quatre joueurs à distance partagent un même plateau qui se met à jour **sans rechargement de page**. Le serveur arbitre chaque coup et chaque tirage pour que la partie reste **équitable**, et peut la **rejouer à l'identique**. Enfin, chacun doit pouvoir y jouer **à la souris, au clavier ou au lecteur d'écran**, sur **ordinateur comme sur mobile**.

## 4. Angle déclaré : A — stratégie au tour par tour

**Pourquoi A et pas B** : un Ludo se joue chacun son tour, sur un plateau, à 3 ou 4 joueurs. L'angle B (manches simultanées, 6 joueurs minimum) ne correspond pas au jeu. L'enjeu de l'angle A, la validation stricte des coups côté serveur et la fidélité de l'état partagé, est exactement celui d'un jeu de plateau à règles riches.

### Les 4 minimums de l'angle A et comment les tenir

| Minimum exigé | Comment le jeu le tient | Règles | Tickets |
|---|---|---|---|
| **Au moins 3 types d'actions** | 1. Jouer une carte (dont poser un piège). 2. Activer une capacité de personnage. 3. Lancer le dé et déplacer. La pioche, automatique, s'y ajoute | § 4.2 | S2-07, S3-02, S3-03 |
| **Aperçu des coups calculé côté client et revérifié côté serveur** | Après le lancer, le client surligne les coups légaux de chaque personnage. Il le peut car les règles sont déterministes et la seule information cachée est la main. Le serveur recalcule et refuse tout coup illégal ; les deux moteurs partagent les mêmes cas de test | § 0, § 4.4, § 11 | S2-09 |
| **Délai par tour avec action automatique à expiration** | 30 secondes par décision. À expiration, le serveur lance le dé et déplace le personnage le plus avancé qui a un coup légal, sans hasard supplémentaire. 3 tours automatiques consécutifs entraînent l'exclusion | § 4.3, § 8, § 9.1 | S3-04 |
| **Rejeu pas à pas d'une partie terminée, depuis l'historique en base** | Chaque coup est stocké avec ses aléas (dé, carte piochée, carte volée, pièges nocturnes, mélanges). Le rejeu repart de l'état initial et réapplique les coups un par un, sans jamais retirer au hasard | § 10 | S3-07 |

## 5. Hors périmètre de cette version

Mode 2 joueurs, joueurs contre l'ordinateur (sauf bonus S3-17 si le temps le permet), application mobile installable, classement mondial, achats, temps réel par WebSocket.

## 6. Points à valider au jalon J1

- Le choix du jeu : le sujet interdit à deux groupes de choisir le même jeu, or ce jeu était celui de l'ancien groupe (dépôt `ludo-realm-of-shadows`). À confirmer avec l'équipe pédagogique (ticket S0-01).
- L'angle A, déclaré ici, n'est plus modifiable après le jalon J3.
