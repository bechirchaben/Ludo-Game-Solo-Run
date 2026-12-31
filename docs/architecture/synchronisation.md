# Synchronisation des parties

> Ticket **S0-15** (#15), partie **A2** du sujet. Décrit **comment chaque joueur voit l'état à jour** de la salle et de la partie, et ce qui se passe quand le réseau se coupe. Réalisé au Sprint 2 (S2-06 : `Poller` et route `/state` ; S3-04 : minuteur).
> S'appuie sur le [contrat d'API](../api/contrat-api.md) § 6, la [stratégie de concurrence](../donnees/concurrence.md), l'[architecture de nyx-php](nyx-php.md) et celle de [nyx-js](nyx-js.md) § 10. Le choix du mécanisme sera acté dans l'ADR 002 (S0-16), qui reprend le § 9.

## 1. Le problème et les contraintes

Quatre joueurs regardent la même partie sur quatre navigateurs. Quand l'un joue, les trois autres doivent le voir **vite**, sans recharger la page.

**Contraintes.**

| Contrainte | Source | Conséquence |
|---|---|---|
| WebSocket interdit, sauf en bonus | Sujet | Il reste l'interrogation courte, l'interrogation longue ou les *Server-Sent Events* (SSE) |
| PHP-FPM : un processus PHP traite **une** requête à la fois, puis s'arrête | Stack imposée | Une connexion tenue ouverte immobilise un processus (§ 9) |
| Jouable en **3G lente** (environ 400 ms d'aller-retour, 400 kbit/s) | Exigence B4 | Peu d'octets par échange ; aucune requête qui se chevauche |
| **Sobriété** des échanges | Matière JS, exigence B7 | Ne rien transporter quand rien ne change ; s'arrêter quand personne ne regarde |
| Le serveur est l'**arbitre** | Angle A | Le client affiche ce que le serveur renvoie, jamais une supposition |

**Choix.** **Interrogation courte adaptative avec numéro de version** : le client demande régulièrement « y a-t-il plus récent que la version 17 ? ». Le serveur répond **304** (vide) si non, ou **200** avec le nouvel état si oui. La justification complète est au § 9.

## 2. Ce qui est synchronisé, et comment

| Ressource | Adresse | Détection d'un changement | Écran |
|---|---|---|---|
| Salle d'attente et partie | `GET /api/games/{id}/state?since=<version>` | **Numéro de version** (`games.version`) | Salle d'attente, partie, fin de partie |
| Salon (parties ouvertes, joueurs en ligne) | `GET /api/games` | **`ETag`** + `If-None-Match` | Salon |
| Chat d'une partie | `GET /api/games/{id}/messages` | **`ETag`** + `If-None-Match` | Panneau de chat (salle d'attente et partie) |
| Invitations à une revanche | `GET /api/me/invitations` | **`ETag`** + `If-None-Match` | Salon |

**Deux mécanismes, une même idée.**
- **Version** : la partie a un compteur entier, augmenté à chaque changement. C'est le moins coûteux : le serveur compare deux entiers **sans calculer la réponse**.
- **`ETag`** : le salon, le chat et les invitations changent pour des raisons variées, sans compteur unique. Le serveur calcule la réponse, en fait une empreinte (`ETag`), et répond 304 si le client a déjà cette empreinte. Le calcul a lieu, mais **le réseau ne transporte rien**. C'est un middleware générique de nyx-php.

**Écrans auto-actualisés (exigence B4 : au moins 4).**
1. Salon : parties ouvertes, nombre de joueurs en ligne, invitations reçues.
2. Salle d'attente : arrivées, départs, joueurs prêts, transfert d'hôte.
3. Partie : plateau, mains, tour, minuteur, journal des événements.
4. Chat : nouveaux messages, messages masqués par la modération.
5. Fin de partie : classement, puis proposition de revanche d'un autre joueur.

Les autres écrans (profil, classement général, historique, rejeu) sont chargés **une fois** : leurs données ne changent pas pendant qu'on les regarde.

## 3. Le numéro de version

**Règle unique.** `games.version` augmente de 1 **dans la même transaction** que **tout** changement de ce que renvoie `/state`. Il ne recule jamais.

| Augmente la version | N'augmente pas la version |
|---|---|
| Arrivée, départ, « prêt », transfert d'hôte, lancement | Message de chat, masquage d'un message (chat à part, avec `ETag`) |
| Chaque action de jeu (carte, capacité, lancer, déplacement) | Un signalement |
| Chaque action automatique (minuteur expiré) | Un changement de pseudo ou d'avatar pendant la partie (visible au prochain changement de version) |
| Abandon, exclusion, fin de partie | La simple lecture de l'état |
| Proposition de revanche (`result.rematchGameId` apparaît dans l'état) | |
| Annulation d'une salle inactive (30 min) | |

**Pourquoi le chat est à part.** S'il augmentait la version, un message envoyé pendant qu'un joueur réfléchit rendrait sa version « périmée ». Son coup serait refusé (409 `STALE_VERSION`) alors que rien n'a changé dans le jeu.

**La version sert deux fois.**
- En **lecture** : le client l'envoie dans `since`, et reçoit 304 si elle est toujours à jour.
- En **écriture** : le client l'envoie dans `expectedVersion` avec chaque action, et reçoit 409 si la partie a changé entre-temps ([concurrence.md](../donnees/concurrence.md) § 2.2).

**304 seulement en cas d'égalité stricte.** Le serveur répond 304 si et seulement si `since` est **égal** à la version actuelle. Toute autre valeur (plus petite, plus grande après une restauration de la base, absente, ou d'une autre partie) donne un 200 avec l'état complet. Le client ne peut donc jamais rester bloqué sur un état faux.

**Garde-fou côté client.** Le store ignore toute réponse dont la version est **inférieure ou égale** à celle qu'il connaît (nyx-js § 7). Une réponse lente à une ancienne requête ne fait jamais reculer l'affichage.

**Un état complet, pas une liste de différences.** Un 200 contient **tout** l'état visible par ce joueur (environ 3 à 5 ko compressés), pas « ce qui a changé depuis 17 ». C'est un choix de simplicité :
- un client qui revient après une coupure reçoit simplement l'état actuel, quel que soit le nombre de coups manqués ;
- aucune différence à appliquer, donc aucune erreur d'application possible.

Ce qui s'est passé entre deux états est fourni à part, dans `recentEvents` (les 20 derniers événements publics), pour les annonces et le journal de partie.

## 4. Le protocole côté serveur

**Traitement de `GET /api/games/{id}/state?since=V`** (contrôleur de l'application, S2-06) :

```
1. Authentification (jeton) et limite de débit           middlewares nyx-php
2. Une requête courte, sans verrou :
   SELECT g.version, g.turn_deadline, g.status
   FROM games g JOIN game_players p ON p.game_id = g.id
   WHERE g.id = :gameId AND p.user_id = :userId
   → aucune ligne : 404 (partie inconnue) ou 403 NOT_A_MEMBER
3. Si turn_deadline < now() :                             « minuteur vérifié deux fois »
     transaction, SELECT … FOR UPDATE, re-test de l'échéance,
     action automatique, version + 1, COMMIT
4. Si V = version : 304, sans corps                       cas le plus fréquent
5. Sinon : lire l'instantané (game_states), le projeter pour ce joueur
   (sa main seulement), et renvoyer 200 + Cache-Control: no-store
```

**Ce que coûte un 304.** Deux requêtes SQL indexées (le jeton, puis la ligne ci-dessus) et une réponse d'environ 200 octets d'en-têtes. Aucun verrou, aucune lecture de l'instantané, aucun JSON produit.

**État de la livraison.** S2-05 a livré les étapes 1, 2, 4 et 5 pour la salle d'attente, à 2 s : la vue est construite depuis les tables `games`, `game_players` et `moves`, car l'instantané `game_states` n'existe pas encore. S2-06 a livré le rythme adaptatif, le réveil à l'échéance et la reprise côté client (`GameSync`, au-dessus du `Poller`). S2-08 a livré l'instantané : `board` et `turn` viennent de `game_states`. Si la partie se termine entre la lecture de `games` et celle de l'instantané, la partie est relue, pour ne jamais annoncer « en cours » sans tour. S3-04 a livré l'étape 3 : échéance dépassée, l'action automatique est jouée avant la réponse.

**La vérification d'appartenance vient avant le 304.** Sinon, n'importe quel joueur connecté pourrait sonder les parties des autres et savoir quand elles bougent.

**Présence.** Le middleware d'authentification met à jour `users.last_seen_at` **au plus une fois par minute** (dictionnaire de données). C'est ce qui alimente « joueurs en ligne » dans le salon. En partie, l'absence d'un joueur se voit autrement, par une donnée du jeu : son compteur `autoTurns` (tours automatiques consécutifs), affiché « absent » dès 1.

## 5. Fréquences adaptatives

### 5.1 Tableau des fréquences

| Situation | Intervalle | Raison |
|---|---|---|
| Partie en cours, **tour d'un autre joueur** | **1 s** | C'est là que l'état change : on veut voir le coup adverse au plus vite |
| Partie en cours, **mon tour** | **3 s** + réveil à l'échéance (§ 5.2) | Mes propres actions me renvoient déjà le nouvel état ; seuls un abandon adverse ou l'expiration de mon minuteur peuvent changer l'état sans moi |
| Salle d'attente | 2 s, puis **5 s après 30 réponses inchangées** (environ 1 min) ; 2 s dès le premier changement | Arrivées et « prêt » : peu fréquents, mais attendus ; une salle où rien ne bouge n'a pas besoin de 30 requêtes par minute |
| Fin de partie | 3 s pendant 100 réponses inchangées (environ 5 min), puis arrêt | Seule une proposition de revanche peut encore arriver |
| Salle annulée, ou partie en cours sans tour (n'arrive plus depuis S2-08) | arrêt | Rien ne peut plus changer |
| Salon | 3 s (`ETag`) | Liste des parties ouvertes |
| Invitations (salon) | 10 s (`ETag`) | Rare ; une revanche arrive surtout par l'écran de fin |
| Chat (salle d'attente et partie) | 3 s (`ETag`) | Conversation, pas d'enjeu de jeu |
| **Onglet masqué** | **pause** | Personne ne regarde ; reprise **immédiate** au retour |
| **Hors ligne** | **pause**, puis attente croissante (§ 7) | Inutile d'insister sur un réseau coupé |

**Écart avec la description du ticket.** Le ticket proposait « 1 s pendant son tour, 2 s sinon ». En détaillant le protocole, on constate l'inverse : pendant **mon** tour, presque rien ne peut changer sans moi, et la réponse à chacune de mes actions contient déjà le nouvel état. C'est pendant le tour **des autres** qu'il faut interroger vite. Le contrat d'API (§ 6) et nyx-js.md sont mis à jour dans la même PR.

**Des réponses, pas du temps** (S2-06). Les seuils de 30 et 100 comptent des réponses inchangées : un onglet masqué n'interroge pas, donc il ne ralentit pas et n'épuise pas le délai d'après-partie. Le salon reste à 3 s, car une partie créée doit y apparaître en moins de 3 s (US-04), et une partie en cours ne ralentit jamais.

**Pas de chevauchement.** Le `Poller` (nyx-js § 10) attend la fin d'une requête avant de programmer la suivante (`setTimeout`, jamais `setInterval`). En 3G lente, l'intervalle réel devient donc « 1 s + temps de réponse », et les requêtes ne s'empilent jamais.

**Changement de rythme immédiat.** Quand un 200 change la situation (mon tour commence, la partie se termine), l'application donne le nouvel intervalle au `Poller` (`poller.setInterval(ms)`), qui l'applique dès la prochaine requête.

### 5.2 Réveil à l'échéance du minuteur

Le client connaît l'échéance de la décision en cours (`turnDeadline`). Il programme une interrogation **0,5 s après** cette échéance (`poller.now()`), quel que soit le rythme courant. Deux effets :
- l'action automatique est déclenchée par le serveur dès l'expiration (§ 6) ;
- chaque joueur la voit tout de suite, au lieu d'attendre jusqu'à 3 s.

**Livré en S2-06** côté client (`wakeDelay` et `GameSync`), corrigé de l'écart d'horloge et annulé à l'arrêt ; actif depuis que les parties ont une échéance (S3-04).

### 5.3 Charge estimée

Pour **un joueur** dont l'onglet est visible, au pire (tour d'un autre joueur) :

| Ressource | Requêtes par minute |
|---|---|
| État de la partie, à 1 s | 60 au plus |
| Chat, à 3 s | 20 |
| **Total** | **80**, sous la limite de 120 par jeton (contrat § 8) |

Pour **une partie de 4 joueurs** : 3 joueurs à 1 s, 1 joueur à 3 s, 4 chats à 3 s, soit environ **4,7 requêtes par seconde**, dont la très grande majorité sont des 304. Pour 10 parties simultanées, environ 47 requêtes par seconde de deux requêtes SQL indexées chacune : une charge faible pour PHP-FPM et PostgreSQL.

**Volume en 3G lente.** Un 304 pèse environ 200 octets ; un 200 de partie environ 3 à 5 ko compressés. Une minute d'attente sans coup coûte donc environ 16 ko (80 × 200 o), et chaque coup adverse ajoute un état complet.

## 6. Le minuteur

PHP ne tourne pas en continu : rien ne « se réveille » à la 30e seconde. L'échéance est **stockée** (`games.turn_deadline`), et trois mécanismes la font respecter, du plus rapide au plus lent.

| Mécanisme | Quand | Délai après l'échéance |
|---|---|---|
| **Interrogation d'un joueur** (`GET /state`, étape 3 du § 4) | à chaque interrogation, dès que l'échéance est passée | ≤ 0,5 s grâce au réveil (§ 5.2), sinon ≤ 1 s |
| **Toute commande** sur la partie (`POST /actions`, `leave`…) | avant d'appliquer la commande, sous verrou | immédiat |
| **Commande planifiée** `php bin/nyx timers:tick` | toutes les 15 s, par un service `scheduler` de Docker Compose | ≤ 15 s |

**Livré en S3-04** (`TurnTimer`, `GameCommandHandler::expire`, `PlayTimeoutsCommand`) :
- le nouveau délai de 30 s part du moment où l'action automatique est jouée, pas de l'ancienne échéance : le joueur suivant a toujours ses 30 s ;
- l'action automatique a sa **propre transaction**, avant celle de la commande reçue : le 409 du joueur en retard ne l'annule pas ;
- l'abandon d'un joueur hors de son tour ne redonne pas 30 s au joueur au trait.

**Pourquoi la commande planifiée.** Si tous les joueurs ont fermé leur onglet, plus personne n'interroge. Sans elle, la partie resterait figée, et les joueurs absents ne seraient jamais exclus (règles § 9.1). Le service `scheduler` (S1-01) est une boucle shell dans l'image PHP : `timers:tick` toutes les 15 s, `rooms:expire` toutes les 5 min, `purge` une fois par jour. Il n'ajoute aucun logiciel.

**Une seule action automatique, même si plusieurs déclenchent en même temps.** Chaque mécanisme teste l'échéance sans verrou, puis, seulement si elle est passée, verrouille la partie et **re-teste** avant d'agir (concurrence.md § 2.4). Le deuxième arrivé trouve l'échéance déjà repoussée et ne fait rien.

**La nouvelle échéance part de l'action automatique** (`now() + 30 s`), pas de l'ancienne échéance. Si personne n'a interrogé pendant 10 minutes, le retour d'un joueur ne déclenche donc pas 20 actions automatiques d'un coup : une seule, puis les suivantes à 30 s d'intervalle. *Règle déduite, cohérente avec « le minuteur repart à zéro à chaque nouvelle décision » (règles § 4.3).*

**Affichage du compte à rebours.** Le client calcule le temps restant à partir de `turnDeadline`, **corrigé de l'écart d'horloge** : à chaque 200, il mesure `serverTime − heure locale de réception` et l'applique à l'échéance. `serverTime` est donné à la milliseconde : arrondi à la seconde, il pouvait fausser le réveil de plus que sa marge de 0,5 s. Une horloge locale fausse de 2 minutes n'affecte donc pas le compte à rebours. Le compte à rebours est indicatif : c'est le serveur qui décide.

## 7. Hors ligne et reconnexion

### 7.1 États du `Poller`

```mermaid
stateDiagram-v2
    [*] --> actif : start()
    actif --> actif : réponse 200 ou 304 (intervalle normal)
    actif --> enPause : onglet masqué
    enPause --> actif : onglet visible (interrogation immédiate)
    actif --> enEchec : erreur réseau, 5xx, délai dépassé
    enEchec --> enEchec : nouvel échec (attente doublée, 30 s au plus)
    enEchec --> actif : succès (intervalle normal, annonce « reconnecté »)
    actif --> horsLigne : événement offline
    enEchec --> horsLigne : événement offline
    horsLigne --> actif : événement online (interrogation immédiate)
    actif --> [*] : stop() (démontage de l'écran)
```

| État | Comportement |
|---|---|
| `actif` | Interroge à l'intervalle courant (§ 5.1) |
| `enPause` | Aucune requête. Au retour (`visibilitychange`), interrogation **immédiate** |
| `enEchec` | Attente 2 s, 4 s, 8 s, 16 s, puis 30 s au plus, avec ±20 % d'aléatoire pour que 4 joueurs ne reviennent pas tous à la même milliseconde |
| `horsLigne` | Le navigateur signale l'absence de réseau (`offline`) : aucune requête. Au retour du réseau (`online`), interrogation **immédiate** |

`navigator.onLine` peut dire « en ligne » alors que le réseau ne passe pas (Wi-Fi sans Internet). L'état `enEchec` couvre ce cas : c'est l'échec réel des requêtes qui compte, l'événement `offline` n'est qu'un raccourci.

**Un seul essai HTTP par interrogation** (S2-06). Le client HTTP n'ajoute pas ses propres essais (`maxAttempts: 1`) : le `Poller` est seul à décider quand réessayer. Sinon les essais se multiplient pendant une panne, peuvent partir d'un onglet qui vient d'être masqué, et retardent le bandeau.

**429.** Le `Poller` attend au moins le délai de `Retry-After`, plafonné à 30 s. Le serveur a répondu : ce n'est pas une connexion perdue, donc pas de bandeau.

### 7.2 Ce que voit le joueur

- **Bandeau « Connexion perdue, nouvelle tentative dans 8 s »**, affiché après **2 échecs consécutifs** (un échec isolé en 3G ne doit pas faire clignoter l'interface), ou tout de suite sur l'événement `offline`.
- **Une seule annonce** aux lecteurs d'écran à la perte (« Connexion perdue »), une seule au retour (« Connexion rétablie »). Pas une annonce par essai.
- Pendant la coupure, les boutons d'action sont **désactivés** avec la raison affichée : on ne laisse pas le joueur préparer un coup qui ne partira pas.
- Le compte à rebours continue : il reflète la réalité du serveur, où le minuteur court toujours.

### 7.3 Au retour

1. Interrogation immédiate avec la dernière version connue.
2. Le serveur renvoie l'**état complet actuel** (§ 3). Il n'y a rien à rejouer côté client.
3. **Annonces.** Si l'écart est petit (le premier élément de `recentEvents` suit directement le dernier événement annoncé), les événements manqués sont annoncés normalement, regroupés par l'`Announcer`. Si des événements ont été perdus (plus de 20 manqués), une **seule phrase de résumé** est annoncée : « Connexion rétablie. Tour 14, c'est à Bleu de jouer. » Le journal de partie, lui, affiche les 20 derniers.
4. Le rythme normal reprend.

**Le jeton a expiré pendant la coupure** : 401, retour à l'écran de connexion, avec l'adresse de la partie conservée pour y revenir.

### 7.4 Une action envoyée au moment de la coupure

C'est le cas délicat : le joueur clique « Déplacer », la requête part, la connexion tombe. **Le coup a-t-il été joué ?** On ne le sait pas : l'issue est **inconnue**, ni succès ni échec.

1. Le client HTTP réessaie automatiquement (3 essais au plus), **avec la même `Idempotency-Key`**.
2. Si un essai aboutit : soit le coup est appliqué, soit le serveur reconnaît la clé et renvoie l'état déjà calculé (concurrence.md § 2.3). Dans les deux cas, **un seul coup**.
3. Si tous les essais échouent, l'intention reste **en attente**, avec sa clé et sa `expectedVersion`. Les boutons restent désactivés.
4. Dès que l'interrogation reçoit un état de version **supérieure** à `expectedVersion`, l'intention en attente est **abandonnée** : soit elle a été appliquée, soit l'état a changé sans elle (minuteur expiré). Le joueur voit le nouvel état et rejoue s'il le peut encore.
5. Si l'état reçu a **la même** version, le coup n'a pas été appliqué : le bouton « Réessayer » renvoie **la même intention avec la même clé**.

Règle à retenir : **on ne crée jamais une nouvelle clé pour une intention dont l'issue est inconnue.** Une nouvelle clé pourrait faire jouer le coup deux fois.

### 7.5 Diagramme de séquence : coupure pendant une action

```mermaid
sequenceDiagram
    autonumber
    actor J as Joueur Rouge
    participant C as Navigateur (nyx-js)
    participant A as API PHP
    participant B as PostgreSQL

    J->>C: Déplacer le Chevalier
    C->>A: POST /actions (Idempotency-Key K, expectedVersion 41)
    A->>B: verrou, règles, coup enregistré, version 42, COMMIT
    A--xC: réponse perdue (réseau coupé)
    C->>A: nouvel essai (même clé K)
    A--xC: échec réseau
    Note over C: issue inconnue : intention en attente,<br/>boutons désactivés, bandeau « Connexion perdue »
    C--xA: GET /state?since=41 (échecs, attente 2 s, 4 s, 8 s)
    Note over C: le réseau revient
    C->>A: GET /state?since=41
    A->>B: version = 42
    A-->>C: 200, état version 42 (le coup y figure)
    Note over C: 42 > 41 : intention abandonnée,<br/>annonce « Connexion rétablie », état affiché
```

## 8. Le cycle normal

### 8.1 Diagramme de séquence : un coup vu par un adversaire

```mermaid
sequenceDiagram
    autonumber
    actor R as Rouge (son tour)
    participant CR as Navigateur de Rouge
    participant A as API PHP
    participant B as PostgreSQL
    participant CB as Navigateur de Bleu
    actor Bl as Bleu (attend)

    loop toutes les 1 s (tour d'un autre)
        CB->>A: GET /state?since=41
        A->>B: SELECT version, turn_deadline (sans verrou)
        A-->>CB: 304 (rien de nouveau)
    end
    R->>CR: Lancer
    CR->>A: POST /actions {type: roll, expectedVersion: 41} + clé
    A->>B: BEGIN, FOR UPDATE, dé tiré et enregistré, version 42, COMMIT
    A-->>CR: 200, état version 42 (avec les coups possibles)
    Note over CR: Rouge voit son dé tout de suite,<br/>sans attendre d'interrogation
    CB->>A: GET /state?since=41
    A->>B: version = 42
    A->>B: lecture de l'instantané, projection pour Bleu
    A-->>CB: 200, état version 42
    CB->>Bl: plateau mis à jour, annonce « Rouge a fait 6 »
```

**Délai pour voir un coup adverse** : en moyenne la moitié de l'intervalle plus un aller-retour, soit environ 0,5 s + 0,1 s sur un bon réseau, et 0,5 s + 0,4 s en 3G lente. Au pire, un intervalle complet plus un aller-retour.

### 8.2 Plusieurs onglets ou appareils

- **Deux onglets, un visible** : seul l'onglet visible interroge. Aucun coût en plus.
- **Deux onglets visibles côte à côte** (rare) : environ 160 requêtes par minute, au-dessus de la limite de 120. Le serveur répond 429 avec `Retry-After`, et le client attend ce délai. L'affichage reste juste, simplement moins rapide. *Limite assumée* : une coordination entre onglets (`BroadcastChannel`) est possible mais pas prévue.
- **Deux appareils** (ordinateur et téléphone) : chacun a son jeton, donc sa propre limite. Les deux affichent le même état. Une action envoyée depuis l'un est refusée par l'autre si elle repose sur une version périmée (409), puis l'état est rechargé.

## 9. Comparaison des mécanismes

| Critère | **Interrogation courte** (choisie) | Interrogation longue | SSE | WebSocket |
|---|---|---|---|---|
| Autorisé par le sujet | Oui | Oui | Oui | Bonus seulement |
| Processus PHP-FPM occupé par joueur connecté | **Aucun entre deux requêtes** | 1 en permanence (la requête attend) | 1 en permanence (flux ouvert) | Impossible avec PHP-FPM : il faut un serveur dédié (Ratchet, Swoole…) |
| Joueurs simultanés avec 20 processus PHP-FPM | Plusieurs centaines | 20 au plus | 20 au plus | Sans objet |
| Délai pour voir un coup | ≈ 0,5 s + aller-retour | ≈ aller-retour | ≈ aller-retour | ≈ aller-retour |
| Requêtes inutiles | Oui, mais des 304 de 200 octets | Peu | Aucune | Aucune |
| Configuration nginx | Aucune | Délais d'attente à allonger | Tampon à désactiver (`X-Accel-Buffering: no`), délais à allonger | Mise à niveau de protocole, service en plus |
| Proxys, 3G instable | Aucun souci : requêtes courtes | Connexions coupées par les proxys à surveiller | Idem, reconnexion gérée par `EventSource` | Idem, reconnexion à écrire |
| Reprise après coupure | Naturelle : la requête suivante donne l'état complet | Idem | Reprise avec `Last-Event-ID`, à implémenter côté serveur | À écrire entièrement |
| Code à écrire | `Poller` (une boucle de `setTimeout`) + une route | Boucle d'attente côté serveur (`sleep`, relectures) | Flux côté serveur, `EventSource` côté client | Serveur et protocole complets |
| Tests | `node --test` avec horloge injectée | Tests lents (attente réelle) | Tests de flux | Tests d'intégration lourds |

**Décision (à acter dans l'ADR 002).** L'interrogation courte coûte quelques requêtes vides, mais **ne tient aucun processus PHP**, ne demande aucune configuration particulière et se teste facilement. Son seul défaut, un délai moyen d'environ une demi-seconde, est sans importance pour un jeu au tour par tour avec un minuteur de 30 s. Les deux autres options autorisées immobilisent un processus PHP-FPM par joueur connecté, ce qui limiterait le jeu à une vingtaine de joueurs simultanés avec la configuration par défaut.

**Ce qui permettrait de changer plus tard** : le client ne dépend que d'une fonction « donne-moi l'état plus récent que V ». Remplacer le `Poller` par une source SSE ne toucherait ni le store ni les composants.

## 10. Limites assumées

| Limite | Effet | Pourquoi on l'accepte |
|---|---|---|
| Délai moyen ≈ 0,5 s pour voir un coup | Léger retard | Tour par tour, minuteur de 30 s |
| Requêtes 304 « pour rien » | ≈ 16 ko par minute et par joueur | Réponses minuscules, pause onglet masqué |
| État complet à chaque 200 (3 à 5 ko) | Plus d'octets qu'une différence | Aucune erreur d'application possible ; reprise après coupure gratuite |
| Pseudo ou avatar modifié en pleine partie : visible au coup suivant | Affichage en retard de quelques secondes | Ne vaut pas une augmentation de version |
| Deux onglets visibles : 429 possibles | Affichage ralenti, jamais faux | Cas rare ; `BroadcastChannel` en piste d'amélioration |
| Commande planifiée toutes les 15 s | Partie sans aucun spectateur : action automatique jusqu'à 15 s en retard | Personne ne regarde à ce moment-là |

## 11. Cas de test prévus (cahier S4-01)

| Cas | Scénario | Attendu |
|---|---|---|
| SYNC-01 | `GET /state?since=` avec la version actuelle | 304, corps vide |
| SYNC-02 | `since` plus petit, plus grand ou absent | 200, état complet |
| SYNC-03 | Joueur non membre | 403 `NOT_A_MEMBER`, même avec la bonne version |
| SYNC-04 | Message de chat envoyé pendant un tour | La version de la partie ne bouge pas ; l'`ETag` du chat change |
| SYNC-05 | Réponse ancienne reçue après une plus récente (`Poller` testé avec horloge injectée) | Le store garde la plus récente |
| SYNC-06 | Onglet masqué 1 min, puis visible | Aucune requête pendant la pause ; une requête immédiate au retour |
| SYNC-07 | Réseau coupé 10 s (outils du navigateur) | Bandeau après 2 échecs, une seule annonce, resynchronisation sans rechargement (risque R15) |
| SYNC-08 | Tous les onglets fermés pendant un tour | Action automatique jouée par `timers:tick` en ≤ 15 s après l'échéance |
| SYNC-09 | 4 joueurs interrogent au même instant après l'échéance | Une seule action automatique enregistrée |
| SYNC-10 | Coupure juste après l'envoi d'un coup, puis retour | Un seul coup en base ; l'intention en attente est abandonnée |
| SYNC-11 | Profil « 3G lente » des outils du navigateur | Jouable ; aucune requête en parallèle sur `/state` |
| SYNC-12 | Horloge du poste décalée de 2 minutes | Compte à rebours juste |
| SYNC-13 | Une décision, puis une autre | Même échéance pour tous, 30 s après chaque décision |
| SYNC-14 | Coup envoyé après l'échéance | Action automatique jouée et conservée, coup refusé (409) |
| SYNC-15 | Échéance dépassée, partie verrouillée par une autre requête | 503 `GAME_BUSY`, rien d'écrit |
| SYNC-16 | Verrou obtenu après une autre requête qui a déjà joué | L'échéance est relue sous verrou : rien n'est joué |
| SYNC-17 | Tour adverse passé (Fosse Piégée) : le même joueur rejoue | Nouveau délai complet |
| SYNC-18 | Une partie illisible parmi celles à traiter | Signalée par `timers:tick`, les autres avancent |

**Automatisés en S2-06** : SYNC-01 à 03 dans [RoomTest.php](../../apps/ludo/api/tests/Lobby/RoomTest.php) ; SYNC-05, 06, 07 et 12 dans [game-sync.test.js](../../apps/ludo/web/tests/game-sync.test.js) (JS-SYNC-01 à 04, horloge factice). SYNC-06, 07 et 11 ont aussi été vérifiés dans Chrome (session 26, hors CI), sur la salle d'attente, puis sur l'écran de partie (S2-09, session 29). **Automatisés en S3-04** : SYNC-08, 09 et 13 à 18 dans [TurnTimerTest.php](../../apps/ludo/api/tests/Game/TurnTimerTest.php) ; SYNC-09 aussi avec de vraies requêtes simultanées (CONC-04). **Automatisé en S3-05** : SYNC-04 dans [ChatTest.php](../../apps/ludo/api/tests/Chat/ChatTest.php). Côté client, [ChatFeed](../../apps/ludo/web/src/chat/chat-feed.js) interroge la discussion toutes les 3 s, à part de l'état, et s'arrête 100 réponses inchangées après la fin de la partie (JS-CHAT).

## 12. Vérification

- **Critères du ticket** :
  - document avec diagrammes de séquence : § 7.5 et § 8.1 (plus le diagramme d'états du § 7.1) ;
  - comportement hors ligne et reconnexion décrit : § 7.
- **Cohérence** : avec le contrat (§ 6, mis à jour pour les fréquences et l'`ETag` des invitations), la concurrence (§ 2.3 et § 2.4), nyx-php (`timers:tick`, middleware `ETag`) et nyx-js (`Poller`, store, `Announcer`). La cohérence avec l'ADR 002 sera vérifiée en S0-16, qui reprend le § 9.
