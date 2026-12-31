# Modèle de données : MCD, MLD et normalisation

> Ticket S0-08 (#8), partie A3 du sujet. Rédigé le 21/12/2026. SGBD : **PostgreSQL 16** (choix à justifier dans un ADR, S0-16).
> Détail de chaque colonne : [dictionnaire.md](dictionnaire.md). S'appuie sur les [machines à états](../conception/machines-a-etats.md) (états, événements) et les [règles v1](../conception/regles-du-jeu.md).

## 1. Choix structurant : historique des coups + instantané de l'état

Une partie en cours est stockée de **deux** façons complémentaires :

| | Table | Rôle | Source de vérité ? |
|---|---|---|---|
| **Historique des coups** | `moves` | Chaque transition de la machine à états, avec ses paramètres et ses **aléas**, dans l'ordre | **Oui** : le rejeu ne lit que cela |
| **Instantané de l'état** | `game_states` | L'état courant complet (plateau, mains, paquets, tour) en JSON, réécrit à chaque coup | Non : c'est une **projection** recalculable depuis `moves` |

**Pourquoi ce choix ?**
- Le moteur de règles est une **fonction pure** : `(état, action) → (nouvel état, événements)`. Il charge l'instantané en une requête, l'applique, puis le réécrit dans la même transaction que l'événement.
- Recalculer l'état depuis tous les coups à **chaque** interrogation (toutes les 1 à 2 s, par joueur) serait trop coûteux. L'instantané sert de **cache**.
- Le plateau, les mains et les paquets changent de forme à chaque coup. Les éclater en tables relationnelles multiplierait les requêtes sans bénéfice : ces données ne sont jamais interrogées par leur contenu (pas de « quels joueurs ont une *Frappe* en main ? »).

Ce choix est **à acter dans un ADR** (S0-16). Toutes les autres données (comptes, parties, participants, chat, signalements, journaux) sont **relationnelles et en 3FN** (§ 4).

## 2. MCD (modèle conceptuel)

Le MCD décrit les **entités** et leurs **associations**, sans détail technique.

```mermaid
erDiagram
    AVATAR ||--o{ USER : "illustre"
    USER ||--o{ AUTH_TOKEN : "possède"
    USER ||--o{ GAME : "héberge"
    USER ||--o{ GAME_PLAYER : "participe"
    GAME ||--|{ GAME_PLAYER : "réunit"
    GAME |o--o| GAME : "est la revanche de"
    GAME ||--o| GAME_STATE : "a pour état courant"
    GAME ||--o{ MOVE : "enregistre"
    USER |o--o{ MOVE : "joue"
    GAME ||--o{ INVITATION : "propose"
    USER ||--o{ INVITATION : "reçoit"
    GAME ||--o{ MESSAGE : "contient"
    USER ||--o{ MESSAGE : "écrit"
    MESSAGE ||--o{ MESSAGE_REPORT : "fait l'objet de"
    USER ||--o{ MESSAGE_REPORT : "signale"
    USER |o--o{ ACTION_LOG : "provoque"
    GAME |o--o{ ACTION_LOG : "concerne"
    CARD ||--o{ MOVE : "est référencée par"
```

| Entité | Ce qu'elle représente |
|---|---|
| AVATAR | Une image de profil de la liste proposée (donnée de référence) |
| USER | Un compte (joueur, modérateur ou administrateur) |
| AUTH_TOKEN | Une session de connexion (jeton opaque) |
| GAME | Une partie, de la salle d'attente à la fin |
| GAME_PLAYER | La participation d'un joueur à une partie (couleur, ordre, statut, résultat) |
| GAME_STATE | L'état courant d'une partie en cours (instantané, § 1) |
| MOVE | Un événement de l'historique (coup, tirage, changement de phase) |
| CARD | Un type de carte du catalogue (donnée de référence) |
| INVITATION | Une invitation à une salle (revanche) |
| MESSAGE | Un message du chat d'une partie |
| MESSAGE_REPORT | Le signalement d'un message par un joueur |
| WEBHOOK_LOG | Un envoi de webhook vers n8n (journal technique, sans association) |
| ACTION_LOG | Une requête refusée ou suspecte (journal de sécurité) |

L'association CARD → MOVE est **logique** : un coup référence une carte par son code dans ses paramètres (§ 1). Elle n'est pas portée par une clé étrangère.

## 3. MLD (modèle logique)

Le MLD traduit le MCD en **tables** : clés primaires (PK), clés étrangères (FK) et clés uniques (UK).

```mermaid
erDiagram
    avatars {
        smallint id PK
        varchar code UK
        varchar label
    }
    users {
        bigint id PK
        varchar email UK "NULL après anonymisation"
        varchar nickname UK
        varchar password_hash "NULL après anonymisation"
        smallint avatar_id FK
        varchar role
        timestamptz created_at
        timestamptz last_seen_at
        timestamptz deleted_at
    }
    auth_tokens {
        bigint id PK
        bigint user_id FK
        char token_hash UK
        timestamptz created_at
        timestamptz expires_at
        timestamptz revoked_at
    }
    games {
        bigint id PK
        char code UK "parties privées"
        varchar visibility
        varchar status
        bigint host_user_id FK
        integer version
        timestamptz turn_deadline
        timestamptz created_at
        timestamptz updated_at
        timestamptz started_at
        timestamptz finished_at
        bigint rematch_of FK, UK "revanche de"
    }
    game_players {
        bigint game_id PK, FK
        bigint user_id PK, FK
        varchar color
        smallint seat
        boolean is_ready
        varchar status
        timestamptz joined_at
        timestamptz left_at
        smallint final_rank
        smallint pieces_arrived
        smallint final_progress
    }
    game_states {
        bigint game_id PK, FK
        jsonb state
        timestamptz updated_at
    }
    moves {
        bigint id PK
        bigint game_id FK
        integer seq
        smallint round
        bigint user_id FK
        varchar type
        jsonb params
        jsonb randomness
        boolean is_automatic
        uuid idempotency_key
        timestamptz created_at
    }
    cards {
        smallint id PK
        varchar code UK
        varchar name
        varchar deck
        varchar category
        smallint quantity
        varchar target
        text effect
    }
    invitations {
        bigint id PK
        bigint game_id FK
        bigint user_id FK
        bigint invited_by FK
        varchar status
        timestamptz created_at
        timestamptz responded_at
    }
    messages {
        bigint id PK
        bigint game_id FK
        bigint user_id FK
        varchar body
        varchar ai_verdict
        timestamptz ai_checked_at
        timestamptz hidden_at
        varchar hidden_by
        timestamptz created_at
    }
    message_reports {
        bigint message_id PK, FK
        bigint reporter_id PK, FK
        varchar reason
        timestamptz created_at
    }
    webhook_logs {
        bigint id PK
        varchar event
        jsonb payload
        smallint http_status
        smallint attempt
        integer duration_ms
        text error
        timestamptz sent_at
    }
    action_logs {
        bigint id PK
        bigint user_id FK
        bigint game_id FK
        varchar method
        varchar path
        smallint http_status
        varchar error_code
        jsonb details
        timestamptz created_at
    }
    avatars ||--o{ users : "avatar_id"
    users ||--o{ auth_tokens : "user_id"
    users ||--o{ games : "host_user_id"
    games ||--|{ game_players : "game_id"
    games |o--o| games : "rematch_of"
    users ||--o{ game_players : "user_id"
    games ||--o| game_states : "game_id"
    games ||--o{ moves : "game_id"
    users |o--o{ moves : "user_id"
    games ||--o{ invitations : "game_id"
    users ||--o{ invitations : "user_id"
    games ||--o{ messages : "game_id"
    users ||--o{ messages : "user_id"
    messages ||--o{ message_reports : "message_id"
    users ||--o{ message_reports : "reporter_id"
    users |o--o{ action_logs : "user_id"
    games |o--o{ action_logs : "game_id"
```

**13 tables** (le sujet en exige au moins 8). Deux sont des **données de référence**, remplies par migration : `avatars` et `cards`. Deux sont des **journaux** : `webhook_logs` et `action_logs`.

### Vue

`v_leaderboard`, créée par la migration [0006_classement.sql](../../apps/ludo/api/migrations/0006_classement.sql) (S3-06) : pour chaque joueur, le nombre de parties terminées, de victoires, le taux de victoire et le **rang** calculé par une fonction de fenêtrage (`RANK() OVER (ORDER BY …)`) sur les victoires, puis le taux de victoire non arrondi. Seuls les joueurs ayant terminé une partie y figurent, sans les comptes supprimés. Les statistiques ne sont **jamais stockées** dans `users`, elles sont calculées (§ 4).

## 4. Normalisation (3FN) : justification

**Rappel des trois formes normales :**
1. **1FN** : chaque colonne contient une valeur **atomique** (pas de liste dans une cellule) ;
2. **2FN** : en 1FN, et chaque colonne non clé dépend de **toute** la clé (et pas d'une partie seulement, quand la clé est composée) ;
3. **3FN** : en 2FN, et aucune colonne non clé ne dépend d'une **autre colonne non clé** (pas de dépendance transitive).

**Application aux tables relationnelles :**

| Point vérifié | Comment le modèle le respecte |
|---|---|
| 1FN : pas de liste dans une colonne | Les joueurs d'une partie sont des lignes de `game_players`, pas une liste dans `games`. Les signalements sont des lignes de `message_reports`, pas un compteur dans `messages` |
| 2FN : clés composées | `game_players` (clé `game_id, user_id`) : couleur, place, statut et résultat dépendent du **couple** partie-joueur, pas de la partie seule ni du joueur seul. `message_reports` (clé `message_id, reporter_id`) : le motif dépend du couple message-signaleur |
| 3FN : pas de dépendance transitive | Le libellé d'un avatar n'est pas copié dans `users` : on stocke `avatar_id` et le libellé reste dans `avatars`. Les caractéristiques d'une carte (paquet, quantité, effet) sont dans `cards`, pas recopiées dans chaque coup |
| Pas de donnée dérivée stockée | Pas de colonne « gagnant » dans `games` (c'est le joueur de rang 1 dans `game_players`). Pas de statistiques dans `users` (calculées par `v_leaderboard`). Pas de nombre de signalements dans `messages` (c'est un `COUNT` sur `message_reports`) |

**Écarts assumés et justifiés :**

| Écart | Pourquoi il est acceptable |
|---|---|
| `game_states.state` (JSON) | C'est une **projection** recalculable depuis `moves` (un cache), pas une donnée originale. En cas de doute, on la reconstruit |
| `moves.params` et `moves.randomness` (JSON) | Ce sont des **documents d'événement** : leur forme dépend du type d'événement, et ils ne sont jamais interrogés par leur contenu, seulement relus dans l'ordre par le rejeu. Une contrainte `CHECK` garantit que ce sont des objets JSON |
| `game_players.final_rank`, `pieces_arrived`, `final_progress` | Ce sont des **faits historiques figés** à la fin de la partie (le résultat officiel). Les recalculer à chaque affichage du classement depuis tout l'historique serait coûteux, et ils ne changent plus jamais |
| `webhook_logs.payload`, `action_logs.details` (JSON) | Ce sont des journaux techniques, en lecture seule, consultés pour le diagnostic |

## 5. Vérification : le rejeu n'utilise que ces tables

Pour rejouer la partie `42` pas à pas :

1. `game_players WHERE game_id = 42` donne les joueurs, leurs couleurs et leur ordre (`seat`).
2. `moves WHERE game_id = 42 ORDER BY seq` donne les événements dans l'ordre. Le premier, `game_started`, contient dans `randomness` le **premier joueur**, l'**ordre des deux paquets** et les **mains de départ**.
3. Le moteur part d'un état vide et applique chaque événement **sans aucun tirage** : chaque valeur de dé, chaque carte piochée, l'index de chaque carte volée et chaque tirage de pièges nocturnes est lu dans `randomness`.
4. `cards` fournit le catalogue des cartes.

`game_states` **n'est pas nécessaire** au rejeu. On peut même s'en servir comme contrôle : l'état reconstruit à la fin doit être identique au dernier instantané (test du risque R07). `game_states` étant supprimé à la fin, l'API compare à chaque rejeu le classement reconstruit à celui de `game_players` (S3-07).

## 6. Contenu de l'instantané `game_states.state`

Structure du document JSON, **telle que livrée par le moteur de règles** (S2-07, [GameState.php](../../apps/ludo/api/src/Rules/GameState.php)) :

```json
{
  "round": 12,
  "firstSeat": 3,
  "turn": {
    "seat": 2, "state": "move", "decided": true, "abilityUsed": true, "jump": false,
    "consecutiveSixes": 0, "dice": { "raw": 3, "value": 3 }
  },
  "players": {
    "1": { "status": "active", "hand": ["SPIKE_TRAP", "CURSED_ROLL"], "cursed": false, "autoTurns": 0, "stolenCard": null }
  },
  "pieces": [{ "seat": 1, "character": "knight", "progress": 17 }],
  "decks": {
    "day":  { "draw": ["LOADED_DIE", "DOUBLE_SPRINT"], "discard": ["REINFORCEMENT"] },
    "dark": { "draw": [], "discard": [] }
  },
  "departures": [],
  "result": null
}
```

- `turn.state` : `action`, `move`, `bonus_roll` ou `end`. `decided` : le joueur a pris au moins une décision dans ce tour (sinon le tour compte comme automatique).
- `turn.abilityUsed` : capacité déjà jouée à ce tour. `turn.jump` : *Saut d'Obstacle* prêt. `players.*.stolenCard` : carte du dernier *Vol à la Tire* qui concerne ce joueur (S3-02). Absents d'un état plus ancien, ils valent faux ou `null` : aucune migration.
- `turn.cardPlayed` : carte déjà jouée à ce tour. `turn.forced` : valeur choisie avec *Dé Pipé*, en attente du lancer (`dice.forced` ensuite). `turn.sprint` : un tour bonus suivra ; `turn.bonus` : c'est le tour bonus. `players.*.skip` : prochain tour passé. `traps` : pièges posés, `{ "square", "ownerSeat", "card" }`. Livrés en S3-03 ; absents d'un état plus ancien, ils valent faux, `null` ou une liste vide.
- `departures` : places parties, dans l'ordre. `result` : `null`, puis `{ "endReason", "ranking" }` en fin de partie.
- **Coups légaux** : absents du document. Ils se déduisent des positions et du dé, le serveur les recalcule pour la vue.
- **Ordre des clés** : `jsonb` ne le conserve pas ; `GameState::fromArray` le rétablit (cas RULE-REPLAY-02).

**Champs ajoutés plus tard**, avec le ticket qui les utilise : `cycle` et `nightTraps` (S3-08).

**Le serveur ne renvoie jamais ce document tel quel** (risque R08) : il en calcule une **projection par joueur**. Celle-ci contient la main du joueur seulement et le nombre de cartes des autres, sans l'ordre des paquets.

## 7. Index principaux

| Index | Requête servie |
|---|---|
| `games (status, visibility, created_at)` | Liste du salon (parties publiques en attente) |
| `games (turn_deadline) WHERE status = 'in_progress'` (partiel) | Commande planifiée : parties dont le minuteur a expiré |
| `moves (game_id, seq)` (unique) | Historique ordonné, rejeu, unicité de la séquence |
| `moves (game_id, idempotency_key) WHERE idempotency_key IS NOT NULL` (unique, partiel) | Détection d'une requête rejouée (risque R04) |
| `auth_tokens (token_hash)` (unique) | Authentification de chaque requête |
| `messages (game_id, created_at)` | Chat d'une partie |
| `game_players (user_id)` | Historique des parties d'un joueur, classement |
| `users (lower(email))` (unique) | Connexion, unicité de l'e-mail sans tenir compte de la casse |

Leur efficacité sera mesurée avec `EXPLAIN ANALYZE` au ticket S3-15, sur les données de démonstration (au moins 1 000 parties).
