# Dictionnaire des données

> Ticket S0-08 (#8), partie A3 du sujet. Rédigé le 21/12/2026. Modèle et justification : [modele-de-donnees.md](modele-de-donnees.md).
> Les durées de conservation et les finalités des données personnelles sont l'objet du registre RGPD (S0-09).
>
> **Mise à jour du 27/12/2026 (S2-01).** Le schéma est écrit dans `apps/ludo/api/migrations/` (5 fichiers), avec des contraintes **nommées**. Il a corrigé une erreur : `cards.target` passe de `varchar(10)` à `varchar(11)`, car `enemy_piece` fait 11 caractères. Il ajoute six contraintes, signalées « (S2-01) » ci-dessous. Elles reprennent en SQL des règles déjà écrites ici ou dans les règles du jeu (format du pseudonyme, du code de partie et du code d'avatar, place liée à la couleur, rang unique, date de départ) : **à valider**.

## Conventions

- **Types PostgreSQL 16.** Identifiants techniques en `bigint GENERATED ALWAYS AS IDENTITY`, sauf pour les tables de référence (`smallint`). Dates en `timestamptz` (UTC).
- **Énumérations** : `varchar` + contrainte `CHECK (col IN (…))` plutôt que le type `ENUM` de PostgreSQL. Raison : on peut ajouter une valeur par une simple migration, sans `ALTER TYPE`.
- **Clés étrangères** : `ON DELETE RESTRICT` par défaut (un compte n'est jamais supprimé physiquement : il est anonymisé). `ON DELETE CASCADE` seulement pour les données qui n'ont pas de sens sans leur parent ; c'est précisé dans la colonne « Contraintes ».
- **Validation** : la colonne « Validation » décrit les règles appliquées par l'API (composant de validation, S1-06) **avant** l'écriture. Les contraintes SQL sont le **dernier filet** si l'API se trompe.
- **Données personnelles** : signalées par 🔒.

## avatars — images de profil proposées (référence)

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `smallint` | PK | identité | — |
| `code` | `varchar(30)` | NOT NULL, UNIQUE, `CHECK (code ~ '^[a-z0-9-]+$')` (S2-01) | — | `[a-z0-9-]+` ; nom du fichier image |
| `label` | `varchar(60)` | NOT NULL | — | Texte alternatif de l'image (accessibilité) |

## users — comptes

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `bigint` | PK | identité | — |
| `email` 🔒 | `varchar(254)` | UNIQUE (sur `lower(email)`), `CHECK (email = lower(email))` | — | Format e-mail, stocké en minuscules. **NULL** après anonymisation. Jamais renvoyé aux autres joueurs, jamais transmis à n8n ni à l'IA |
| `nickname` 🔒 | `varchar(20)` | NOT NULL, UNIQUE, `CHECK (nickname ~ '^[A-Za-z0-9_-]{3,20}$')` (S2-01) | — | 3 à 20 caractères `[A-Za-z0-9_-]` (US-01). Remplacé par `supprime-<id>` à l'anonymisation |
| `password_hash` 🔒 | `varchar(255)` | — | — | Résultat de `password_hash()` ; mot de passe saisi de 12 à 64 caractères et 72 octets au plus (registre RGPD § 5). **NULL** après anonymisation. Jamais renvoyé par l'API |
| `avatar_id` | `smallint` | NOT NULL, FK → `avatars.id` | 1 | Doit exister dans la liste |
| `role` | `varchar(10)` | NOT NULL, `CHECK (role IN ('player','moderator','admin'))` | `'player'` | Modifiable uniquement par un administrateur |
| `created_at` | `timestamptz` | NOT NULL | `now()` | — |
| `last_seen_at` 🔒 | `timestamptz` | — | — | Mis à jour à chaque requête authentifiée (au plus 1 fois par minute) ; sert à l'indicateur « en ligne » |
| `deleted_at` | `timestamptz` | `CHECK ((deleted_at IS NULL) = (email IS NOT NULL AND password_hash IS NOT NULL))` | — | Renseigné lors de la suppression du compte (US-21) |

## auth_tokens — sessions de connexion

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `bigint` | PK | identité | — |
| `user_id` | `bigint` | NOT NULL, FK → `users.id` ON DELETE CASCADE | — | — |
| `token_hash` 🔒 | `char(64)` | NOT NULL, UNIQUE | — | SHA-256 du jeton (le jeton clair, 32 octets de `random_bytes`, n'est donné qu'une fois au client et **n'est jamais stocké**) |
| `created_at` | `timestamptz` | NOT NULL | `now()` | — |
| `expires_at` | `timestamptz` | NOT NULL, `CHECK (expires_at > created_at)` | `now()` + `AUTH_TOKEN_TTL` (2 h) | Jeton refusé (401) au-delà. **Glissante** : repoussée à `now()` + 2 h quand il reste moins d'une heure, sans dépasser `created_at` + `AUTH_TOKEN_MAX_AGE` (24 h) ; au plus une écriture par heure ([ADR 003](../adr/003-authentification-api.md)) |
| `revoked_at` | `timestamptz` | — | — | Renseigné à la déconnexion ; jeton refusé (401) ensuite |

## games — parties

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `bigint` | PK | identité | — |
| `code` | `char(6)` | UNIQUE ; `CHECK ((visibility = 'private') = (code IS NOT NULL))` ; `CHECK (code ~ '^[A-HJ-NP-Z2-9]{6}$')` (S2-01) | — | Parties privées seulement : 6 caractères parmi `A-Z` et `2-9` (sans `0`, `O`, `1`, `I`, pour éviter les confusions), tirés avec `random_int` |
| `visibility` | `varchar(7)` | NOT NULL, `CHECK (visibility IN ('public','private'))` | `'public'` | — |
| `status` | `varchar(11)` | NOT NULL, `CHECK (status IN ('waiting','ready','in_progress','finished','cancelled'))` | `'waiting'` | Transitions de la machine à états de la partie uniquement |
| `host_user_id` | `bigint` | NOT NULL, FK → `users.id` | — | Doit être un participant de la partie (contrôle applicatif) |
| `version` | `integer` | NOT NULL, `CHECK (version >= 0)` | 0 | +1 à **chaque** changement (salle d'attente comprise) ; base de la synchronisation et du contrôle 409 |
| `turn_deadline` | `timestamptz` | `CHECK (turn_deadline IS NULL OR status = 'in_progress')` | — | Échéance du minuteur de l'état stable courant |
| `created_at` | `timestamptz` | NOT NULL | `now()` | — |
| `updated_at` | `timestamptz` | NOT NULL | `now()` | Dernier événement ; sert à annuler les salles inactives depuis 30 min |
| `started_at` | `timestamptz` | `CHECK (started_at IS NULL OR started_at >= created_at)` | — | — |
| `finished_at` | `timestamptz` | `CHECK (finished_at IS NULL OR finished_at >= started_at)` | — | — |
| `rematch_of` | `bigint` | FK → `games.id`, UNIQUE, `CHECK (rematch_of <> id)` | — | Partie terminée dont cette salle est la revanche ; **une seule revanche par partie** (409 `REMATCH_ALREADY_PROPOSED`, contrat d'API § 9). Ajoutée par S0-11 |

## game_players — participation à une partie

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `game_id` | `bigint` | PK, FK → `games.id` ON DELETE CASCADE | — | — |
| `user_id` | `bigint` | PK, FK → `users.id` | — | Un joueur ne peut pas être dans deux parties non terminées (contrôle applicatif dans la transaction de `join` et `create`) |
| `color` | `varchar(6)` | NOT NULL, `CHECK (color IN ('red','green','yellow','blue'))`, UNIQUE (`game_id`, `color`) | — | Attribuée dans l'ordre d'arrivée |
| `seat` | `smallint` | NOT NULL, `CHECK (seat BETWEEN 1 AND 4)`, UNIQUE (`game_id`, `seat`) ; place liée à la couleur : `CHECK ((seat, color) IN ((1,'red'),(2,'green'),(3,'yellow'),(4,'blue')))` (S2-01) | — | Ordre de jeu (Rouge 1 → Bleu 4) |
| `is_ready` | `boolean` | NOT NULL | `false` | Salle d'attente uniquement |
| `status` | `varchar(9)` | NOT NULL, `CHECK (status IN ('active','excluded','abandoned'))` | `'active'` | Machine à états du joueur |
| `joined_at` | `timestamptz` | NOT NULL | `now()` | Sert au transfert du rôle d'hôte (le plus ancien) |
| `left_at` | `timestamptz` | `CHECK ((status = 'active') = (left_at IS NULL))` (S2-01) | — | Exclusion ou abandon. Un départ de la salle d'attente **supprime** la ligne |
| `final_rank` | `smallint` | `CHECK (final_rank BETWEEN 1 AND 4)`, UNIQUE (`game_id`, `final_rank`) (S2-01) | — | Figé à la fin (règles § 9.3) ; 1 = gagnant |
| `pieces_arrived` | `smallint` | `CHECK (pieces_arrived BETWEEN 0 AND 4)` | — | Figé à la fin |
| `final_progress` | `smallint` | `CHECK (final_progress BETWEEN 0 AND 224)` | — | Somme des progressions (4 × 56 au plus), figée à la fin |

## game_states — instantané de l'état courant

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `game_id` | `bigint` | PK, FK → `games.id` ON DELETE CASCADE | — | Ligne créée au lancement de la partie, **supprimée à la fin** (`finished` ou `cancelled`) : seul `moves` reste |
| `state` | `jsonb` | NOT NULL, `CHECK (jsonb_typeof(state) = 'object')` | — | Structure : [modele-de-donnees.md](modele-de-donnees.md) § 6. Contient les mains : **jamais renvoyé tel quel** |
| `updated_at` | `timestamptz` | NOT NULL | `now()` | — |

## moves — historique des événements (source du rejeu)

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `bigint` | PK | identité | — |
| `game_id` | `bigint` | NOT NULL, FK → `games.id` ON DELETE CASCADE | — | — |
| `seq` | `integer` | NOT NULL, `CHECK (seq >= 1)`, UNIQUE (`game_id`, `seq`) | — | Ordre des événements dans la partie, sans trou |
| `round` | `smallint` | NOT NULL, `CHECK (round BETWEEN 0 AND 40)` | — | Tour de table (0 avant le premier) |
| `user_id` | `bigint` | FK → `users.id` | — | Joueur **concerné**, y compris quand le serveur agit pour lui (`is_automatic`, exclusion) ; **NULL** pour les événements de la partie entière (`game_started`, `night_started`, `game_finished`…) |
| `type` | `varchar(20)` | NOT NULL, `CHECK (type IN ('game_started','card_drawn','card_played','ability_used','dice_rolled','piece_moved','turn_skipped','turn_ended','night_started','night_ended','player_excluded','player_abandoned','game_finished'))` | — | Liste : [machines-a-etats.md](../conception/machines-a-etats.md) § 7 |
| `params` | `jsonb` | NOT NULL, `CHECK (jsonb_typeof(params) = 'object')` | `'{}'` | Paramètres de l'intention : code de carte, cible, personnage, valeur choisie (*Dé Pipé*) |
| `randomness` | `jsonb` | `CHECK (randomness IS NULL OR jsonb_typeof(randomness) = 'object')` | — | **Aléas tirés par le serveur** : valeur du dé, carte piochée, index de la carte volée, pièges nocturnes, ordre des paquets |
| `is_automatic` | `boolean` | NOT NULL | `false` | Vrai si joué par l'action automatique (US-13) |
| `idempotency_key` | `uuid` | UNIQUE (`game_id`, `idempotency_key`) si non NULL | — | Fournie par le client pour chaque intention ; une requête rejouée est reconnue (risque R04) |
| `created_at` | `timestamptz` | NOT NULL | `now()` | — |

## cards — catalogue des cartes (référence)

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `smallint` | PK | identité | — |
| `code` | `varchar(20)` | NOT NULL, UNIQUE | — | Code utilisé dans l'état et l'historique |
| `name` | `varchar(40)` | NOT NULL | — | Nom affiché (français) |
| `deck` | `varchar(4)` | NOT NULL, `CHECK (deck IN ('day','dark'))` | — | — |
| `category` | `varchar(10)` | NOT NULL, `CHECK (category IN ('command','sabotage','combat','trap','special'))` | — | — |
| `quantity` | `smallint` | NOT NULL, `CHECK (quantity > 0)` | — | Nombre d'exemplaires dans le paquet |
| `target` | `varchar(11)` | NOT NULL, `CHECK (target IN ('self','opponent','enemy_piece','own_piece','square','none'))` | — | Type de cible, utilisé par l'interface |
| `effect` | `text` | NOT NULL | — | Description de l'effet (règles § 6) |

**Contenu (migration de référence)**, conforme aux règles v1 § 6 :

| Code | Nom | Paquet | Catégorie | Qté | Cible |
|---|---|---|---|---|---|
| `LOADED_DIE` | Dé Pipé | day | command | 3 | self |
| `DOUBLE_SPRINT` | Sprint Double | day | command | 2 | self |
| `REINFORCEMENT` | Renfort | day | command | 4 | own_piece |
| `CURSED_ROLL` | Lancer Maudit | day | sabotage | 4 | opponent |
| `FORCE_PUSH` | Poussée de Force | day | sabotage | 4 | enemy_piece |
| `STRIKE` | Frappe | day | combat | 3 | enemy_piece |
| `PIT_TRAP` | Fosse Piégée | day | trap | 4 | square |
| `SPIKE_TRAP` | Case à Pics | day | trap | 4 | square |
| `ECLIPSE` | Éclipse | day | special | 2 | none |
| `SHADOW_STRIKE` | Frappe de l'Ombre | dark | combat | 6 | enemy_piece |
| `MASS_TELEPORT` | Téléportation de Masse | dark | command | 3 | self |
| `SOUL_PACT` | Pacte d'Âme | dark | combat | 3 | enemy_piece |

Totaux : Paquet Jour **30** cartes, Paquet Sombre **12** cartes.

Les autres codes du jeu ne sont pas des tables, mais des valeurs fixes du moteur de règles : personnages `horse`, `knight`, `mage`, `thief` ; effets des pièges nocturnes `snare` (Entrave) et `abyss` (Gouffre).

## invitations — invitations à une salle (revanche)

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `bigint` | PK | identité | — |
| `game_id` | `bigint` | NOT NULL, FK → `games.id` ON DELETE CASCADE | — | Partie en `waiting` ou `ready` |
| `user_id` | `bigint` | NOT NULL, FK → `users.id`, UNIQUE (`game_id`, `user_id`) | — | Personne invitée |
| `invited_by` | `bigint` | NOT NULL, FK → `users.id`, `CHECK (invited_by <> user_id)` | — | Hôte de la salle |
| `status` | `varchar(8)` | NOT NULL, `CHECK (status IN ('pending','accepted','declined','expired'))` | `'pending'` | `expired` quand la partie démarre ou est annulée. Entrer dans la salle par son code vaut `accepted` (S3-06) |
| `created_at` | `timestamptz` | NOT NULL | `now()` | — |
| `responded_at` | `timestamptz` | — | — | — |

## v_leaderboard — classement général (vue, S3-06)

| Colonne | Type | Calcul |
|---|---|---|
| `user_id` | `bigint` | Joueur ayant terminé au moins une partie, compte non supprimé |
| `games_played` | `bigint` | Parties terminées, y compris celles quittées en cours |
| `wins` | `bigint` | Parties terminées au rang 1 |
| `win_rate` | `numeric` | `wins / games_played`, arrondi à 4 décimales |
| `rank` | `bigint` | `RANK()` sur les victoires, puis le taux non arrondi ; à égalité, même rang |

## messages — chat des parties

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `bigint` | PK | identité | — |
| `game_id` | `bigint` | NOT NULL, FK → `games.id` ON DELETE CASCADE | — | L'auteur doit être participant de la partie |
| `user_id` | `bigint` | NOT NULL, FK → `users.id` | — | — |
| `body` 🔒 | `varchar(280)` | NOT NULL, `CHECK (char_length(btrim(body)) BETWEEN 1 AND 280)` | — | Espaces de début et de fin retirés ; stocké **brut**, échappé à l'affichage (risque R09) ; débit limité (429) |
| `ai_verdict` | `varchar(10)` | `CHECK (ai_verdict IN ('acceptable','doubtful','toxic','to_review'))` | — | Renseigné si le message est signalé ; `to_review` si l'IA n'a pas répondu en 5 s |
| `ai_checked_at` | `timestamptz` | — | — | — |
| `hidden_at` | `timestamptz` | — | — | Message masqué pour tous ; remis à NULL si le modérateur le rétablit |
| `hidden_by` | `varchar(9)` | `CHECK ((hidden_at IS NULL) = (hidden_by IS NULL))`, `CHECK (hidden_by IN ('auto','moderator'))` | — | `auto` : masqué par l'automatisation n8n |
| `created_at` | `timestamptz` | NOT NULL | `now()` | — |

## message_reports — signalements

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `message_id` | `bigint` | PK, FK → `messages.id` ON DELETE CASCADE | — | — |
| `reporter_id` | `bigint` | PK, FK → `users.id` | — | Un seul signalement par joueur et par message (clé primaire). On ne peut pas signaler son propre message (contrôle applicatif) |
| `reason` | `varchar(12)` | NOT NULL, `CHECK (reason IN ('insult','harassment','spam','other'))` | — | Choisi dans une liste |
| `created_at` | `timestamptz` | NOT NULL | `now()` | — |

## webhook_logs — envois de webhooks vers n8n

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `bigint` | PK | identité | — |
| `event` | `varchar(30)` | NOT NULL, `CHECK (event IN ('game.finished','message.reported','user.registered'))` | — | Liste à compléter par migration |
| `payload` | `jsonb` | NOT NULL | — | Contenu envoyé, **sans le texte d'un message signalé** : il est relu dans `messages` à chaque envoi (S2-12). **Données minimales** : identifiants et pseudonymes, jamais d'e-mail |
| `http_status` | `smallint` | — | — | Réponse de n8n ; NULL si n8n est injoignable |
| `attempt` | `smallint` | NOT NULL, `CHECK (attempt BETWEEN 1 AND 5)` | 1 | Une ligne par tentative ; nouvel essai après 1, 5, 15 puis 60 min |
| `duration_ms` | `integer` | `CHECK (duration_ms >= 0)` | — | — |
| `error` | `text` | — | — | Message d'erreur technique |
| `sent_at` | `timestamptz` | NOT NULL | `now()` | — |

## action_logs — journal de sécurité

| Colonne | Type | Contraintes | Défaut | Validation / remarque |
|---|---|---|---|---|
| `id` | `bigint` | PK | identité | — |
| `user_id` | `bigint` | FK → `users.id` | — | NULL si la requête n'était pas authentifiée |
| `game_id` | `bigint` | FK → `games.id` ON DELETE SET NULL | — | — |
| `method` | `varchar(7)` | NOT NULL | — | Méthode HTTP |
| `path` | `varchar(255)` | NOT NULL | — | Chemin appelé, **sans** la chaîne de requête |
| `http_status` | `smallint` | NOT NULL, `CHECK (http_status BETWEEN 400 AND 599)` | — | Seules les requêtes refusées sont journalisées |
| `error_code` | `varchar(40)` | NOT NULL | — | Code d'erreur de l'API (`NOT_YOUR_TURN`, `ILLEGAL_MOVE`…) |
| `details` | `jsonb` | — | — | Contexte utile au diagnostic ; **jamais** de mot de passe, de jeton ni de corps de message |
| `created_at` | `timestamptz` | NOT NULL | `now()` | — |
