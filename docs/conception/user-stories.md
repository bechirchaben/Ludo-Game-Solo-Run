# User stories

> Ticket S0-06 (#6), partie A1 du sujet. Rédigé le 21/12/2026.
> Les identifiants US-01 à US-22 ont été réservés dans [parcours.md](parcours.md) § 6 et sont repris sans changement. US-23 et US-24 ont été ajoutées pour couvrir deux tickets « Must » qui n'avaient pas encore de story.

## Format

- **Récit** : « **En tant que** [profil], **je veux** [action] **afin de** [bénéfice] ».
- **Critères d'acceptation** au format *Given / When / Then* (« **Étant donné** / **quand** / **alors** »). Chacun est testable : il deviendra un test automatisé ou un scénario du cahier de recette (S4-01).
- **Priorité MoSCoW**, alignée sur celle des tickets du backlog : *Must* (obligatoire pour le rendu), *Should* (important, coupable en dernier recours), *Could* (coupé en premier en cas de retard).
- **Tickets** : le ticket du backlog qui réalise la story (identifiant de backlog et numéro GitHub).

## Synthèse

| ID | Profil | Story | Priorité | Sprint | Tickets |
|---|---|---|---|---|---|
| US-01 | Visiteur | S'inscrire | Must | 2 | S2-02 (#39) |
| US-02 | Joueur | Se connecter et se déconnecter | Must | 2 | S2-02 (#39) |
| US-03 | Joueur | Gérer son profil et voir ses statistiques | Must | 2 | S2-03 (#40) |
| US-04 | Joueur | Voir le salon se mettre à jour en direct | Must | 2 | S2-04 (#41), S2-06 (#43) |
| US-05 | Hôte | Créer une partie publique ou privée | Must | 2 | S2-04 (#41) |
| US-06 | Joueur | Rejoindre une partie par code | Must | 2 | S2-04 (#41), S2-05 (#42) |
| US-07 | Joueur | Se déclarer prêt et suivre la salle d'attente en direct | Must | 2 | S2-05 (#42) |
| US-08 | Hôte | Lancer la partie | Must | 2 | S2-05 (#42) |
| US-09 | Joueur | Jouer une carte ou une capacité avant le lancer | Should | 3 | S3-02 (#52), S3-03 (#53) |
| US-10 | Joueur | Lancer le dé et voir les coups possibles | Must | 2 | S2-07 (#44), S2-08 (#45), S2-09 (#46) |
| US-11 | Joueur | Déplacer un personnage à la souris ou au clavier | Must | 2 | S2-08 (#45), S2-09 (#46) |
| US-12 | Joueur | Suivre les coups des adversaires sans recharger | Must | 2-3 | S2-06 (#43), S3-09 (#59) |
| US-13 | Joueur | Ne pas être bloqué par un joueur absent | Must | 3 | S3-04 (#54) |
| US-14 | Joueur | Abandonner une partie | Must | 3 | S3-04 (#54) |
| US-15 | Joueur | Discuter dans le chat de la partie | Must | 3 | S3-05 (#55) |
| US-16 | Joueur | Signaler un message | Must | 2-3 | S3-05 (#55), S2-12 (#49) |
| US-17 | Joueur | Voir le classement de fin et proposer une revanche | Must | 3 | S3-06 (#56) |
| US-18 | Joueur | Revoir une partie terminée pas à pas | Must | 3 | S3-06 (#56), S3-07 (#57) |
| US-19 | Modérateur | Traiter les messages signalés sans tout lire | Must | 3 | S3-10 (#60), S3-12 (#62), S3-13 (#63) |
| US-20 | Responsable studio | Recevoir un récapitulatif hebdomadaire | Must | 3 | S3-11 (#61) |
| US-21 | Joueur | Exporter ou supprimer ses données | Must | 3 | S3-14 (#64) |
| US-22 | Joueur | Vivre le Tour Nocturne | Could | 3 | S3-08 (#58) |
| US-23 | Joueur | Consulter le classement général | Must | 3 | S3-06 (#56) |
| US-24 | Joueur | Profiter des passifs de mes personnages | Must | 3 | S3-01 (#51) |

**Bilan** : 24 stories, dont 22 *Must*, 1 *Should* et 1 *Could*. Les *Must* couvrent le tronc commun et les 4 minimums de l'angle A. Ce qui fait l'originalité du jeu (cartes, capacités, nuit) est en *Should* et en *Could*, conformément à la règle de coupe de [SPRINTS.md](../pilotage/SPRINTS.md).

---

## 1. Compte et profil

### US-01 — S'inscrire · *Must* · S2-02 (#39)
**En tant que** visiteur, **je veux** créer un compte avec un pseudonyme, une adresse e-mail et un mot de passe **afin de** rejoindre des parties et conserver mes statistiques.

1. **Étant donné** un pseudonyme libre (3 à 20 caractères : lettres, chiffres, `-`, `_`), une adresse e-mail valide et un mot de passe d'au moins 12 caractères, **quand** je valide le formulaire, **alors** mon compte est créé, je suis connecté et j'arrive au salon sans rechargement de page.
2. **Étant donné** un pseudonyme déjà pris, **quand** je valide, **alors** l'erreur s'affiche **sous le champ concerné**, lui est liée (`aria-describedby`) et est annoncée au lecteur d'écran ; les autres champs gardent leur valeur.
3. **Étant donné** un compte créé, **quand** on lit la base de données, **alors** le mot de passe n'y figure que **haché** (`password_hash`), et aucune réponse de l'API ne contient ce hash.

### US-02 — Se connecter et se déconnecter · *Must* · S2-02 (#39)
**En tant que** joueur, **je veux** me connecter et me déconnecter **afin de** retrouver mon compte depuis n'importe quel appareil, en sécurité.

1. **Étant donné** un mot de passe erroné, **quand** je me connecte, **alors** je reçois un message **unique** (« identifiants incorrects ») qui ne révèle pas si c'est l'e-mail ou le mot de passe qui est faux (401).
2. **Étant donné** que mon jeton a expiré, **quand** l'application appelle l'API, **alors** elle reçoit un 401 et me renvoie à l'écran de connexion avec un message explicite.
3. **Étant donné** que je suis connecté, **quand** je me déconnecte, **alors** mon jeton est révoqué côté serveur : le réutiliser renvoie 401.

### US-03 — Gérer son profil et voir ses statistiques · *Must* · S2-03 (#40)
**En tant que** joueur, **je veux** modifier mon pseudonyme et mon avatar et voir mes statistiques **afin de** personnaliser ma présence et suivre ma progression.

1. **Étant donné** la liste des avatars proposés, **quand** je la parcours **au clavier seul** (flèches, Entrée), **alors** je peux en choisir un, et le choix est annoncé.
2. **Étant donné** mes parties terminées, **quand** j'ouvre mon profil, **alors** je vois le nombre de parties, de victoires et le taux de victoire, calculés par une requête d'agrégation.

## 2. Salon et salle d'attente

### US-04 — Voir le salon se mettre à jour en direct · *Must* · S2-04 (#41), S2-06 (#43)
**En tant que** joueur, **je veux** voir les parties ouvertes et les joueurs en ligne se mettre à jour tout seuls **afin de** rejoindre une partie sans recharger la page.

1. **Étant donné** que je suis dans le salon, **quand** un autre joueur crée une partie **publique**, **alors** elle apparaît dans ma liste en moins de 3 secondes, sans rechargement.
2. **Étant donné** une partie **privée**, **quand** je consulte le salon, **alors** elle n'apparaît jamais dans la liste.
3. **Étant donné** que je filtre ou trie la liste, **quand** j'applique le filtre, **alors** aucun appel au serveur n'est fait (traitement local).

### US-05 — Créer une partie publique ou privée · *Must* · S2-04 (#41)
**En tant qu'**hôte, **je veux** créer une partie publique ou privée **afin de** jouer avec des inconnus ou seulement avec mes amis.

1. **Étant donné** que je crée une partie **privée**, **quand** elle est créée, **alors** un code d'invitation de 6 caractères s'affiche avec un bouton « Copier », et j'arrive dans la salle d'attente en tant qu'hôte.
2. **Étant donné** que je suis déjà dans une partie non terminée, **quand** j'essaie d'en créer une autre, **alors** la création est refusée avec un message explicite.

### US-06 — Rejoindre une partie par code · *Must* · S2-04 (#41), S2-05 (#42)
**En tant que** joueur, **je veux** rejoindre une partie en saisissant le code reçu d'un ami **afin de** jouer avec lui.

1. **Étant donné** un code valide et une place libre, **quand** je le saisis, **alors** j'arrive dans la salle d'attente, le focus est placé sur son titre et l'arrivée est annoncée.
2. **Étant donné** un code inconnu, **quand** je le saisis, **alors** l'erreur (404 `GAME_NOT_FOUND`) s'affiche sous le champ et je reste dans le salon.
3. **Étant donné** une salle pleine ou une partie déjà lancée, **quand** je saisis son code, **alors** la demande est refusée (409 `GAME_FULL` ou `GAME_ALREADY_STARTED`) avec un message explicite.

### US-07 — Se déclarer prêt et suivre la salle d'attente en direct · *Must* · S2-05 (#42)
**En tant que** joueur, **je veux** voir qui arrive, qui part et qui est prêt **afin de** savoir quand la partie va commencer.

1. **Étant donné** que je suis dans la salle d'attente, **quand** un joueur arrive ou part, **alors** la liste se met à jour sans rechargement et le changement est annoncé au lecteur d'écran.
2. **Étant donné** la liste des joueurs, **quand** un joueur est prêt, **alors** son statut est indiqué par un **texte et une icône**, pas seulement par une couleur.

### US-08 — Lancer la partie · *Must* · S2-05 (#42)
**En tant qu'**hôte, **je veux** lancer la partie quand tout le monde est prêt **afin de** commencer à jouer.

1. **Étant donné** moins de 3 joueurs prêts, **quand** je regarde le bouton « Lancer », **alors** il est désactivé et un texte explique pourquoi ; une requête forcée est refusée (409 `NOT_ENOUGH_PLAYERS`).
2. **Étant donné** que l'hôte quitte la salle, **quand** il reste des joueurs, **alors** le rôle d'hôte passe automatiquement au joueur arrivé le plus tôt, et c'est annoncé.
3. **Étant donné** 3 ou 4 joueurs prêts, **quand** je lance, **alors** tous les joueurs arrivent sur l'écran de partie sans rechargement, et le premier joueur tiré au sort est annoncé.

## 3. Partie

### US-09 — Jouer une carte ou une capacité avant le lancer · *Should* · S3-02 (#52), S3-03 (#53)
**En tant que** joueur, **je veux** jouer une carte et activer la capacité d'un personnage avant de lancer le dé **afin de** prendre l'avantage tactique.

1. **Étant donné** que j'ai joué une carte à ce tour, **quand** je regarde ma main, **alors** les autres cartes sont désactivées avec la raison affichée ; une requête forcée est refusée (422 `CARD_ALREADY_PLAYED`).
2. **Étant donné** une carte à cible, **quand** je la sélectionne, **alors** seules les cibles valides sont proposées (règles § 3.3) ; une cible invalide forcée est refusée (422 `INVALID_TARGET`).
3. **Étant donné** que j'ai déjà lancé le dé, **quand** j'essaie de jouer une carte, **alors** c'est refusé (409 `WRONG_PHASE`).

### US-10 — Lancer le dé et voir les coups possibles · *Must* · S2-07 (#44), S2-08 (#45), S2-09 (#46)
**En tant que** joueur, **je veux** lancer le dé et voir immédiatement quels coups sont possibles **afin de** choisir sans me tromper.

1. **Étant donné** que c'est mon tour, **quand** je lance, **alors** la valeur du dé vient du serveur, et les personnages qui ont un coup légal sont mis en évidence **par une forme et un texte**, en plus de la couleur.
2. **Étant donné** un lancer sans aucun coup légal, **quand** le résultat arrive, **alors** « aucun coup possible » est annoncé et le tour passe automatiquement.
3. **Étant donné** que j'obtiens un 6, **quand** mon déplacement est joué, **alors** je peux relancer, et un troisième 6 consécutif termine mon tour sans déplacement.

### US-11 — Déplacer un personnage à la souris ou au clavier · *Must* · S2-08 (#45), S2-09 (#46)
**En tant que** joueur, **je veux** déplacer un personnage à la souris, au toucher ou au clavier **afin de** jouer quel que soit mon mode d'interaction.

1. **Étant donné** des coups possibles, **quand** j'utilise Tab ou les flèches, **alors** le focus passe d'un personnage jouable à l'autre, avec un contour toujours visible, et Entrée joue le coup.
2. **Étant donné** que mon coup est joué, **quand** le plateau se met à jour, **alors** le focus n'est pas perdu (il reste sur le plateau).
3. **Étant donné** un coup forcé que le serveur juge illégal, **quand** la requête arrive, **alors** il est refusé (422 `ILLEGAL_MOVE`) et journalisé, et le plateau revient à l'état du serveur.

### US-12 — Suivre les coups des adversaires sans recharger · *Must* · S2-06 (#43), S3-09 (#59)
**En tant que** joueur, **je veux** voir et entendre les coups des autres dès qu'ils sont joués **afin de** suivre la partie sans effort.

1. **Étant donné** qu'un adversaire joue, **quand** son coup est validé, **alors** il apparaît sur mon écran en moins de 2 secondes, sans rechargement.
2. **Étant donné** plusieurs événements rapprochés, **quand** ils sont annoncés au lecteur d'écran, **alors** les annonces sont regroupées : au plus une par seconde.
3. **Étant donné** que mon onglet est masqué, **quand** je ne le regarde pas, **alors** l'application n'envoie aucune requête de synchronisation ; elle reprend dès mon retour.

### US-13 — Ne pas être bloqué par un joueur absent · *Must* · S3-04 (#54)
**En tant que** joueur, **je veux** que la partie continue même si un joueur ne répond plus **afin de** ne jamais rester bloqué.

1. **Étant donné** le tour d'un joueur, **quand** j'observe le minuteur, **alors** tous les joueurs voient le même temps restant (référence : l'échéance du serveur).
2. **Étant donné** qu'un joueur ne décide rien en 30 s, **quand** le minuteur expire, **alors** le serveur joue l'action automatique (règles § 8), marquée « automatique » dans l'historique.
3. **Étant donné** 3 tours automatiques consécutifs du même joueur, **quand** le 3e se termine, **alors** il est exclu, c'est annoncé, et la partie continue avec les autres.

### US-14 — Abandonner une partie · *Must* · S3-04 (#54)
**En tant que** joueur, **je veux** pouvoir quitter une partie en cours **afin de** partir sans attendre la fin.

1. **Étant donné** que je clique sur « Abandonner », **quand** la boîte de confirmation s'ouvre, **alors** le focus y est piégé jusqu'à mon choix, et Échap annule.
2. **Étant donné** que je confirme, **quand** l'abandon est enregistré, **alors** mes personnages et mes pièges quittent le plateau, et s'il ne reste qu'un joueur, il est déclaré gagnant.

### US-24 — Profiter des passifs de mes personnages · *Must* · S3-01 (#51)
**En tant que** joueur, **je veux** que chacun de mes 4 personnages ait son passif **afin de** jouer chaque pion de façon différente.

1. **Étant donné** mon Cheval et un dé impair, **quand** les coups possibles sont calculés, **alors** le Cheval avance d'une case de plus (*Trot*), aussi bien dans l'aperçu que côté serveur.
2. **Étant donné** un Chevalier adverse seul hors case sécurisée, **quand** ma valeur de dé n'est pas 6, **alors** le coup qui finirait sur lui n'est pas proposé (*Armure Lourde*).
3. **Étant donné** un personnage, **quand** je le survole ou que je lui donne le focus, **alors** son nom et son passif s'affichent en texte.

### US-22 — Vivre le Tour Nocturne · *Could* · S3-08 (#58)
**En tant que** joueur, **je veux** que la nuit tombe régulièrement sur le plateau **afin de** renouveler la partie.

1. **Étant donné** 5 tours de table de jour, **quand** le 6e commence, **alors** la nuit tombe : c'est annoncé, le thème sombre s'applique (contraste au moins 4,5:1) et 4 pièges nocturnes apparaissent.
2. **Étant donné** une partie terminée avec des nuits, **quand** je la revois en rejeu, **alors** les pièges nocturnes sont aux **mêmes cases** que pendant la partie.

## 4. Chat et modération

### US-15 — Discuter dans le chat de la partie · *Must* · S3-05 (#55)
**En tant que** joueur, **je veux** écrire aux autres joueurs pendant la partie **afin de** rendre le jeu convivial.

1. **Étant donné** un message vide ou de plus de 280 caractères, **quand** je l'envoie, **alors** il est refusé avec un message explicite.
2. **Étant donné** que j'envoie trop de messages trop vite, **quand** la limite est dépassée, **alors** l'API répond 429 et l'application m'indique quand réessayer.
3. **Étant donné** un message contenant du HTML ou du script, **quand** il s'affiche chez les autres, **alors** il apparaît comme du texte brut (échappé), jamais interprété.

### US-16 — Signaler un message · *Must* · S3-05 (#55), S2-12 (#49)
**En tant que** joueur, **je veux** signaler un message déplacé **afin de** protéger la communauté.

1. **Étant donné** un message, **quand** je le signale, **alors** mon signalement est enregistré et confirmé ; un deuxième signalement du même message par moi n'est pas compté.
2. **Étant donné** un signalement enregistré, **quand** il est traité, **alors** un webhook `message.reported` signé (HMAC-SHA256 et horodatage) part vers n8n et l'envoi est journalisé.

### US-19 — Traiter les messages signalés sans tout lire · *Must* · S3-10 (#60), S3-12 (#62), S3-13 (#63)
**En tant que** modérateur, **je veux** que les messages signalés soient triés et masqués automatiquement **afin de** ne pas être exposé en permanence à des contenus pénibles.

1. **Étant donné** un message signalé par 3 joueurs différents, **quand** le webhook arrive dans n8n, **alors** le message est masqué via la route d'administration et je reçois une alerte avec le verdict de l'IA.
2. **Étant donné** un webhook dont la signature est invalide ou trop ancienne, **quand** n8n le reçoit, **alors** le scénario s'arrête sans aucune action.
3. **Étant donné** que l'IA ne répond pas en 5 secondes, **quand** un message est signalé, **alors** il est placé dans la file de modération humaine avec le verdict « à examiner ».
4. **Étant donné** l'outil interne de modération, **quand** j'examine un message masqué, **alors** je peux confirmer le masquage ou rétablir le message.

## 5. Fin de partie, historique et classements

### US-17 — Voir le classement de fin et proposer une revanche · *Must* · S3-06 (#56)
**En tant que** joueur, **je veux** voir le classement à la fin de la partie et proposer une revanche **afin de** savoir qui a gagné et rejouer facilement.

1. **Étant donné** une partie terminée (victoire ou limite de 40 tours de table), **quand** l'écran de fin s'affiche, **alors** le classement suit les règles § 9.3, sans égalité possible.
2. **Étant donné** l'écran de fin, **quand** je propose une revanche, **alors** une **nouvelle** salle d'attente est créée avec les mêmes joueurs invités.

### US-18 — Revoir une partie terminée pas à pas · *Must* · S3-06 (#56), S3-07 (#57)
**En tant que** joueur, **je veux** revoir une partie terminée coup par coup **afin de** comprendre les moments décisifs.

1. **Étant donné** une partie terminée de mon historique, **quand** je lance le rejeu, **alors** chaque étape reproduit **exactement** l'état de la partie, reconstruit depuis l'historique en base, sans nouveau tirage au hasard.
2. **Étant donné** le lecteur de rejeu, **quand** j'utilise le clavier, **alors** je peux faire précédent, suivant, lecture et pause, et chaque coup est décrit en texte.

### US-23 — Consulter le classement général · *Must* · S3-06 (#56)
**En tant que** joueur, **je veux** consulter le classement de tous les joueurs **afin de** me situer.

1. **Étant donné** plus de 50 joueurs, **quand** j'ouvre le classement, **alors** il est paginé et calculé par une vue SQL.
2. **Étant donné** le classement, **quand** je le parcours au lecteur d'écran, **alors** c'est un vrai tableau, avec des en-têtes de colonnes annoncés.

## 6. Studio et données personnelles

### US-20 — Recevoir un récapitulatif hebdomadaire · *Must* · S3-11 (#61)
**En tant que** responsable du studio, **je veux** recevoir chaque lundi un récapitulatif des parties de la semaine **afin de** suivre l'activité sans consulter la base.

1. **Étant donné** au moins une partie dans la semaine, **quand** arrive le lundi, **alors** n8n appelle la route d'administration des statistiques et m'envoie le récapitulatif.
2. **Étant donné** une semaine sans aucune partie, **quand** arrive le lundi, **alors** aucun message n'est envoyé (condition du scénario).

### US-21 — Exporter ou supprimer ses données · *Must* · S3-14 (#64)
**En tant que** joueur, **je veux** exporter ou supprimer mes données personnelles **afin d'**exercer mes droits RGPD.

1. **Étant donné** mon compte, **quand** je demande l'export, **alors** je reçois un fichier JSON contenant toutes mes données personnelles, et rien sur les autres joueurs.
2. **Étant donné** que je supprime mon compte, **quand** la suppression est confirmée, **alors** elle est irréversible et l'historique des parties est anonymisé, ce qui garde les rejeux des autres joueurs cohérents.

---

## 7. Ce qui n'est pas dans cette version (*Won't*)

Mode 2 joueurs, actions après le lancer, pièges cachés, minuteur réglable, application mobile installable, connexion par réseau social, mot de passe oublié par e-mail, achats, temps réel par WebSocket. Le **joueur virtuel** (S3-17, #66) reste un bonus *Could* sans story tant qu'il n'est pas engagé.

## 8. Vérification : chaque *Must* est couverte par un ticket

Le contrôle a été fait automatiquement sur `scripts/backlog.json` : chaque ticket cité dans la synthèse existe, et chaque story *Must* est réalisée par au moins un ticket *Must* du backlog. Les tickets *Must* de fonctionnalité des sprints 2 et 3 qui n'ont pas de story sont des tickets **techniques**, sans valeur directement visible par un profil : base et données de démonstration (S2-01), nyx-sass (S2-10), mini-application (S2-11), revues et releases (S2-13, S3-16), optimisation SQL (S3-15).
