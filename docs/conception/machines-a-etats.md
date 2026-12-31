# Machines à états : partie, tour, joueur, cycle jour / nuit

> Ticket S0-05 (#5), partie A1 du sujet. Rédigé le 21/12/2026.
> Traduit les [règles v1](regles-du-jeu.md) (§ 4, § 7, § 9) en états et transitions que le moteur de règles appliquera côté serveur. Les noms de code (colonne « code ») seront repris tels quels dans la base de données (S0-08) et dans le code.

## 0. Conventions

- **Déclencheurs** : 👤 **Joueur** (une requête d'un joueur), ⏱ **Minuteur** (échéance dépassée), ⚙ **Serveur** (enchaînement automatique, sans intervention).
- **Garde** : la condition qui doit être vraie pour que la transition ait lieu. Si elle est fausse, la requête est refusée (§ 6).
- **Une transition = une transaction** : verrou de la partie (`SELECT … FOR UPDATE`), contrôle de la version, application, enregistrement de l'événement (§ 7), **version + 1**.
- **États stables et transitoires** : un état **stable** attend une décision d'un joueur, et c'est le seul qui est enregistré en base avec une échéance de minuteur. Un état **transitoire** est traversé par le serveur dans la même transaction, sans attente.

## 1. Machine à états de la partie

| État | Code | Signification |
|---|---|---|
| En attente | `waiting` | Salle ouverte : moins de 3 joueurs, ou pas tous prêts |
| Prête | `ready` | 3 ou 4 joueurs, **tous prêts** : l'hôte peut lancer |
| En cours | `in_progress` | La partie se joue (sous-états Jour / Nuit, § 4) |
| Terminée | `finished` | Gagnant et classement figés ; rejeu disponible |
| Annulée | `cancelled` | Salle abandonnée avant le lancement |

```mermaid
stateDiagram-v2
    [*] --> waiting : 👤 créer une partie
    waiting --> waiting : 👤 rejoindre, quitter, prêt ou pas prêt
    waiting --> ready : ⚙ 3 ou 4 joueurs, tous prêts
    ready --> waiting : 👤 un joueur arrive, part ou n'est plus prêt
    ready --> in_progress : 👤 l'hôte lance la partie
    waiting --> cancelled : ⚙ plus aucun joueur, ou 30 min d'inactivité
    ready --> cancelled : ⚙ 30 min d'inactivité
    in_progress --> finished : ⚙ victoire, 40 tours de table ou un seul joueur restant
    finished --> [*]
    cancelled --> [*]
```

### Transitions de la partie

| # | Source | Événement | Déclencheur | Garde | Cible | Effets |
|---|---|---|---|---|---|---|
| P1 | — | `create` (publique ou privée) | 👤 | Joueur connecté, pas déjà dans une partie non terminée | `waiting` | Le créateur devient hôte et joueur 1 (Rouge). Code d'invitation généré si privée |
| P2 | `waiting`, `ready` | `join` | 👤 | Moins de 4 joueurs, code valide si privée, joueur pas déjà dans une partie | `waiting` | Couleur suivante attribuée, statut « pas prêt » |
| P3 | `waiting`, `ready` | `set_ready` / `unset_ready` | 👤 | Joueur membre de la salle | `ready` si 3-4 joueurs tous prêts, sinon `waiting` | — |
| P4 | `waiting`, `ready` | `leave` | 👤 | Joueur membre de la salle | `waiting`, ou `cancelled` s'il ne reste personne | Si l'hôte part, le rôle passe au joueur arrivé le plus tôt |
| P5 | `ready` | `start` | 👤 | Demandeur = hôte, 3-4 joueurs tous prêts | `in_progress` | Tirage du premier joueur, mélange des 2 paquets, 2 cartes Jour par joueur, tour de table 1, phase Jour, début du premier tour (§ 2) |
| P6 | `waiting`, `ready` | `expire` | ⚙ (commande planifiée) | 30 min sans événement | `cancelled` | — |
| P7 | `in_progress` | `finish` | ⚙ | Un joueur a 2 personnages arrivés, **ou** fin du 40e tour de table, **ou** un seul joueur actif restant | `finished` | Classement figé (règles § 9.3), statistiques, webhook `game.finished` |

La **revanche** ne fait pas revivre une partie terminée : elle crée une **nouvelle** partie `waiting` avec les mêmes joueurs (transition P1).

## 2. Machine à états du tour

| État | Code | Type | Rôle |
|---|---|---|---|
| Début | `start` | transitoire | Vérifie si le tour doit être passé |
| Pioche | `draw` | transitoire | 1 carte si la main a moins de 4 cartes (pas de pioche en tour bonus) |
| Action | `action` | **stable** ⏱ 30 s | Au plus 1 carte et 1 capacité, puis lancer |
| Tirage | `rolling` | transitoire | Le serveur tire le dé et calcule les coups légaux |
| Déplacement | `move` | **stable** ⏱ 30 s | Le joueur choisit un coup légal |
| Résolution | `resolve` | transitoire | Capture, piège, arrivée, victoire, lancer supplémentaire |
| Lancer supplémentaire | `bonus_roll` | **stable** ⏱ 30 s | Le joueur relance (sans pioche ni action) |
| Fin | `end` | transitoire | Compteurs, joueur suivant, cycle jour / nuit, fin de partie |

```mermaid
stateDiagram-v2
    [*] --> start
    start --> end : ⚙ tour à passer (Fosse Piégée, Entrave)
    start --> draw : ⚙ tour normal
    start --> action : ⚙ tour bonus (Sprint Double), sans pioche
    draw --> action : ⚙
    action --> action : 👤 jouer une carte ou une capacité
    action --> rolling : 👤 lancer ou ⏱ expiration
    bonus_roll --> rolling : 👤 lancer ou ⏱ expiration
    rolling --> end : ⚙ troisième 6 consécutif
    rolling --> end : ⚙ aucun coup légal
    rolling --> move : ⚙ au moins un coup légal
    move --> resolve : 👤 choisir un coup ou ⏱ action automatique
    resolve --> bonus_roll : ⚙ 6 ou capture (hors Dé Pipé)
    resolve --> end : ⚙ pas de lancer supplémentaire
    end --> [*] : ⚙ joueur suivant ou fin de partie
```

L'abandon du joueur actif (`abandon`) est possible depuis **tout état stable** : le tour passe directement à `end` (§ 3). Il n'est pas dessiné ci-dessus pour garder le schéma lisible.

### Transitions du tour

| # | Source | Événement | Déclencheur | Garde | Cible | Effets |
|---|---|---|---|---|---|---|
| T1 | `start` | — | ⚙ | Le joueur doit passer son tour | `end` | Indicateur « tour à passer » consommé ; annonce |
| T2 | `start` | — | ⚙ | Tour normal | `draw` | — |
| T3 | `start` | — | ⚙ | Tour bonus de *Sprint Double* | `action` | Pas de pioche |
| T4 | `draw` | — | ⚙ | — | `action` | +1 carte si main < 4 (paquet Jour ou Sombre, remélange si vide) ; échéance = maintenant + 30 s |
| T5 | `action` | `play_card` | 👤 | Son tour ; aucune carte jouée à ce tour ; carte en main ; cible valide (règles § 6) | `action` | Effet de la carte ; carte défaussée ; « a décidé » = vrai |
| T6 | `action` | `use_ability` | 👤 | Son tour ; aucune capacité à ce tour ; personnage sur le circuit ; cible valide (règles § 3.2) | `action` | Effet de la capacité ; « a décidé » = vrai |
| T7 | `action` | `roll` | 👤 | Son tour | `rolling` | « a décidé » = vrai |
| T8 | `action` | `timeout` | ⏱ | Échéance dépassée | `rolling` | Aucune carte ni capacité (règles § 8) |
| T9 | `bonus_roll` | `roll` | 👤 | Son tour | `rolling` | « a décidé » = vrai |
| T10 | `bonus_roll` | `timeout` | ⏱ | Échéance dépassée | `rolling` | — |
| T11 | `rolling` | — | ⚙ | Troisième 6 consécutif du tour | `end` | Le lancer n'est pas joué |
| T12 | `rolling` | — | ⚙ | Aucun coup légal | `end` | Annonce « aucun coup possible » |
| T13 | `rolling` | — | ⚙ | Au moins un coup légal | `move` | Valeur du dé enregistrée (règles § 4.4) ; échéance = maintenant + 30 s |
| T14 | `move` | `move` | 👤 | Son tour ; coup dans la liste des coups légaux | `resolve` | Déplacement ; « a décidé » = vrai |
| T15 | `move` | `timeout` | ⏱ | Échéance dépassée | `resolve` | Coup du personnage le plus avancé (règles § 8) |
| T16 | `resolve` | — | ⚙ | 2e personnage arrivé | `end` | La partie passe en `finished` (P7) |
| T17 | `resolve` | — | ⚙ | Valeur du dé 6 (hors *Dé Pipé*) **ou** capture par déplacement, et partie non gagnée | `bonus_roll` | Bonus de capture : +1 carte si main < 4 ; échéance = maintenant + 30 s |
| T18 | `resolve` | — | ⚙ | Sinon | `end` | — |
| T19 | `action`, `move`, `bonus_roll` | `abandon` | 👤 | Joueur actif de la partie | `end` | Le joueur passe `abandoned` (§ 3) |
| T20 | `end` | — | ⚙ | — | `start` du joueur suivant, ou fin | Voir ci-dessous |

**Ce que fait l'état `end` (T20), dans l'ordre :**
1. Si le joueur n'a pris **aucune décision** pendant le tour : compteur de tours automatiques + 1 ; s'il atteint 3, le joueur est exclu (§ 3). Sinon, le compteur repart à 0.
2. Si la partie est gagnée, ou s'il ne reste qu'un joueur actif : la partie passe `finished` (P7).
3. Si un tour bonus de *Sprint Double* est en attente : `start` pour le **même** joueur (tour bonus).
4. Sinon, joueur actif suivant dans l'ordre de jeu. Si c'est le premier joueur, le **tour de table** est terminé :
   - si c'était le 40e, la partie passe `finished` (P7) ;
   - sinon, numéro de tour de table + 1 et mise à jour du cycle jour / nuit (§ 4).
5. `start` pour ce joueur.

## 3. Machine à états du joueur dans une partie en cours

| État | Code | Signification |
|---|---|---|
| Actif | `active` | Joue normalement (qu'il soit connecté ou non) |
| Exclu | `excluded` | 3 tours automatiques consécutifs |
| A abandonné | `abandoned` | A quitté la partie volontairement |

```mermaid
stateDiagram-v2
    [*] --> active : ⚙ lancement de la partie
    active --> active : ⚙ tour automatique (compteur + 1) ou décision (compteur à 0)
    active --> excluded : ⚙ 3e tour automatique consécutif
    active --> abandoned : 👤 quitter la partie
    excluded --> [*]
    abandoned --> [*]
```

Effets communs à `excluded` et `abandoned` (règles § 9.2) : personnages et pièges retirés du plateau, cartes défaussées, classé dernier parmi les présents. Si c'était son tour, le tour passe à `end`. **Aucun retour** n'est possible : un joueur exclu ne peut pas reprendre la partie.

## 4. Cycle jour / nuit (sous-états de `in_progress`)

```mermaid
stateDiagram-v2
    [*] --> day : ⚙ lancement (compteur de jour = 0)
    day --> day : ⚙ fin d'un tour de table (compteur de jour + 1)
    day --> night : ⚙ début de tour de table avec compteur = 5, ou Éclipse en attente
    night --> night : ⚙ fin du 1er tour de table de nuit
    night --> day : ⚙ fin du 2e tour de table de nuit
```

| # | Source | Garde | Cible | Effets |
|---|---|---|---|---|
| N1 | `day` | Début d'un tour de table, **et** (compteur de jour = 5 **ou** *Éclipse* en attente) | `night` | Tirage de 4 cases parmi les 8 candidates libres de piège posé, puis 2 Entrave + 2 Gouffre (enregistrés) ; pioche dans le Paquet Sombre ; *Éclipse* en attente effacée ; annonce « La nuit tombe » |
| N2 | `night` | Fin du 2e tour de table de nuit | `day` | Pièges nocturnes retirés ; cartes Sombres des mains défaussées ; compteur de jour = 0 ; annonce « Le jour se lève » |

*Éclipse* est injouable en `night`, et une seule peut être en attente (garde de T5).

## 5. Résumé des états stables et de leur minuteur

| État stable | Décision attendue | À expiration (⏱) |
|---|---|---|
| `action` | Carte, capacité ou lancer | Lancer, sans carte ni capacité |
| `move` | Choix d'un coup légal | Coup du personnage le plus avancé |
| `bonus_roll` | Lancer | Lancer |

L'échéance est enregistrée avec l'état. Elle est contrôlée à **chaque requête d'état** et par une **commande planifiée** (voir [parcours.md](parcours.md) § 4).

## 6. Transitions illégales (futurs cas de test)

Chaque ligne deviendra un test du moteur de règles et de l'API. Le format d'erreur est unique : `{"error": {"code", "message", "details"}}`. La requête refusée est **journalisée**.

| # | Situation | Réponse attendue |
|---|---|---|
| X1 | Jouer, lancer ou déplacer alors que ce n'est pas son tour | 403 `NOT_YOUR_TURN` |
| X2 | Action de jeu sur une partie qui n'est pas `in_progress` | 409 `GAME_NOT_IN_PROGRESS` |
| X3 | Requête basée sur une version d'état périmée | 409 `STALE_VERSION` |
| X4 | Jouer une carte ou une capacité en `move` ou en `bonus_roll` | 409 `WRONG_PHASE` |
| X5 | Déplacer un personnage en `action` (avant d'avoir lancé) | 409 `WRONG_PHASE` |
| X6 | Lancer en `move` (relancer au lieu de déplacer) | 409 `WRONG_PHASE` |
| X7 | Deuxième carte dans le même tour | 422 `CARD_ALREADY_PLAYED` |
| X8 | Deuxième capacité dans le même tour | 422 `ABILITY_ALREADY_USED` |
| X9 | Jouer une carte absente de sa main | 422 `CARD_NOT_IN_HAND` |
| X10 | Cibler un personnage non ciblable (case sécurisée, Mage, Voleur la nuit), ou jouer une capacité sans cible possible (hors du circuit, hors de portée, main du voleur pleine) | 422 `INVALID_TARGET` |
| X11 | Déplacement absent de la liste des coups légaux (dépassement de 56, blocage, Chevalier sans 6) | 422 `ILLEGAL_MOVE` |
| X12 | Jouer *Éclipse* la nuit ou avec une Éclipse déjà en attente | 422 `INVALID_TARGET` |
| X13 | Lancer la partie sans être l'hôte | 403 `NOT_HOST` |
| X14 | Lancer la partie avec moins de 3 joueurs prêts | 409 `NOT_ENOUGH_PLAYERS` |
| X15 | Rejoindre une salle pleine ou une partie déjà lancée | 409 `GAME_FULL` / `GAME_ALREADY_STARTED` |
| X16 | Agir après avoir été exclu ou avoir abandonné | 403 `PLAYER_NOT_ACTIVE` |
| X17 | Rejouer la même requête (même clé d'idempotence) | 200 avec le **résultat déjà calculé**, sans nouvel effet |
| X18 | Créer ou rejoindre une partie en étant déjà dans une partie non terminée | 409 `ALREADY_IN_GAME` (ajouté par S0-10) |

## 7. Événements enregistrés (base du rejeu)

Chaque transition qui modifie la partie produit **un événement** enregistré dans l'historique des coups, avec ses aléas. Le rejeu (S3-07) réapplique ces événements dans l'ordre. La liste servira à concevoir la table des coups (S0-08).

| Événement | Produit par | Aléas enregistrés |
|---|---|---|
| `game_started` | P5 | Premier joueur, ordre des deux paquets, mains de départ |
| `card_drawn` | T4, T17 | Carte piochée ; nouvel ordre du paquet en cas de remélange |
| `card_played` | T5 | — (effets déterministes) |
| `ability_used` | T6 | Index de la carte volée (*Vol à la Tire*) |
| `dice_rolled` | T7 à T10 | Valeur du dé |
| `piece_moved` | T14, T15 | — (déterministe), avec l'indicateur « automatique » |
| `turn_skipped` | T1 | — |
| `turn_ended` | T11, T12, T18, T19, T20 | — |
| `night_started` / `night_ended` | N1 / N2 | Cases et effets des pièges nocturnes (N1) |
| `player_excluded` / `player_abandoned` | T20 / T19, abandon hors tour | — |
| `game_finished` | P7 | — (classement recalculable) |

**Précisions de S2-07** ([GameEngine.php](../../apps/ludo/api/src/Rules/GameEngine.php)), pour les événements déjà livrés :

| Événement | `params` (public) | `randomness` (serveur seulement) |
|---|---|---|
| `game_started` | `firstSeat` | Tous les tirages du lancement |
| `card_drawn` | vide : la carte est secrète | `card`, `reshuffled` (nouvel ordre du paquet, vide sans remélange) |
| `ability_used` (S3-02) | `character`, `targetSeat`, `targetCharacter`, `moves` (`seat`, `character`, `to` de chaque personnage déplacé) | `index` de la carte volée (*Vol à la Tire* seulement) |
| `card_played` (S3-03) | `card`, le choix fait (`value`, `square`, `ownCharacter`, `targetSeat`, `targetCharacter`, seulement ceux de la carte), `moves` | — |
| `turn_skipped` (S3-03) | vide | — |
| `dice_rolled` | `raw`, `value` (après malédiction), `forced` (*Dé Pipé*) | `raw` ; rien si la valeur est choisie |
| `piece_moved` | `character`, `to`, `captured` (place et personnage, ou `null`), `trap` (carte et progression après son effet, ou `null`) | — |
| `turn_ended` | `reason` : `moved`, `no_move`, `three_sixes` ou `left` | — |
| `player_abandoned`, `player_excluded` | vide | — |
| `game_finished` | `endReason` : `pieces_arrived`, `round_limit` ou `last_player_standing` | — |

Quand la partie s'arrête, `game_finished` **remplace** `turn_ended` : il n'y a pas de joueur suivant.

## 8. Traçabilité

| Exigence | Où |
|---|---|
| A1 Machine à états de la partie et du tour | § 1, § 2 |
| Transitions avec état source, événement, garde, état cible, déclencheur | Tableaux § 1, § 2, § 4 |
| Transitions illégales listées | § 6 (18 cas) |
| Angle A : délai par tour et action automatique | § 5, T8, T10, T15 |
| Angle A : rejeu depuis l'historique | § 7 |
