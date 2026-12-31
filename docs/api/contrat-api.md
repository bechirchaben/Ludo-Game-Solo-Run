# Contrat d'API : conventions, codes HTTP et erreurs

> Ticket **S0-11** (#11), partie **A3** du sujet. Ce document accompagne le contrat machine [openapi.yaml](openapi.yaml) (OpenAPI 3.1) : il explique les choix, donne le **tableau des codes HTTP avec leur justification** et le **catalogue des codes d'erreur**.
> Sources : [parcours](../conception/parcours.md) (adresses provisoires), [machines à états](../conception/machines-a-etats.md) (transitions et cas X1 à X18), [concurrence](../donnees/concurrence.md), [registre RGPD](../donnees/registre-rgpd.md) (validation des champs), [dictionnaire](../donnees/dictionnaire.md).

## 1. Lire et vérifier le contrat

- **Lire** : coller `openapi.yaml` dans l'éditeur Swagger (editor.swagger.io), ou l'ouvrir avec l'extension OpenAPI de VS Code.
- **Valider** (critère du ticket) : `npx @redocly/cli lint docs/api/openapi.yaml --config docs/api/redocly.yaml`. Résultat au 21/12/2026 : **valide, 0 erreur, 0 avertissement** (règles `recommended` de Redocly). La seule règle désactivée concerne le serveur `localhost`, qui est voulu.
- **Le contrat fait foi** : l'implémentation (S1 à S3) le suit. Toute évolution modifie d'abord ce fichier, dans la même PR que le code. Le ticket S4-06 vérifie l'alignement final.

## 2. Conventions

| Sujet | Règle | Pourquoi |
|---|---|---|
| Adresse | Préfixe `/api`, même origine que le front (nginx sert les deux) | Pas de requête cross-origin en usage normal. Le middleware CORS (S1-05) n'autorise que `APP_URL` |
| Format | JSON partout ; `Content-Type: application/json` exigé sur les corps (sinon 415) | Une seule façon de lire et d'écrire |
| Noms | Champs en `camelCase` ; valeurs du domaine en `snake_case` minuscule, **identiques à la base** (`in_progress`, `play_card`) ; codes d'erreur en `UPPER_SNAKE_CASE` | Pas de table de conversion entre la base et l'API pour les énumérations |
| Identifiants | Entiers (`bigint` en base, `int64` dans le contrat) | Suffisent : l'accès est contrôlé par les droits, pas par l'opacité des identifiants |
| Dates | ISO 8601 en UTC (`2026-12-21T14:03:00Z`) ; `serverTime` dans l'état | Le minuteur s'affiche sans dépendre de l'horloge du client |
| Pagination | `?page=1&pageSize=20` (50 au plus) → `{data, pagination: {page, pageSize, totalItems, totalPages}}` | Salon, historique, classement, signalements. Le rejeu est paginé par numéro d'événement (`fromSeq`) |
| Authentification | `Authorization: Bearer <jeton opaque>` (2 h, glissantes, 24 h au plus : ADR 003) ; routes `/api/admin/*` : `X-Admin-Key` | Jeton révocable (déconnexion), stocké haché ; clé d'administration à portée limitée pour n8n |
| Version de l'API | **Une seule version**, sans `/v1` dans les adresses | Un seul client (le nôtre), déployé avec l'API. On ajoute des champs facultatifs, on n'en retire pas |
| Commandes | Les transitions de la machine à états sont des **sous-chemins en POST** : `/join`, `/ready`, `/start`, `/leave`, `/rematch`, `/actions` | Une partie est une machine à états, pas une simple ressource à modifier. `POST /start` correspond une à une à la transition P5, alors que `PATCH {status: "in_progress"}` cacherait les gardes. Le reste suit le style REST : noms au pluriel et méthodes HTTP standard |

## 3. Inventaire des opérations (31 + 3 webhooks)

Le ticket demande au moins 15 opérations.
- **Auth** : 🔓 publique, 🔑 jeton de joueur, 🛡 clé d'administration.
- **Réf.** : transition de la machine à états, user story ou ticket.

| # | Méthode et chemin | Auth | Rôle | Réf. |
|---|---|---|---|---|
| 1 | `POST /api/auth/register` | 🔓 | Créer un compte et ouvrir une session | US-01, S2-02 |
| 2 | `POST /api/auth/login` | 🔓 | Se connecter | US-02, S2-02 |
| 3 | `POST /api/auth/logout` | 🔑 | Révoquer le jeton | US-02, S2-02 |
| 4 | `GET /api/me` | 🔑 | Mon profil, mes statistiques, ma partie en cours | US-03, S2-03 |
| 5 | `PATCH /api/me` | 🔑 | Modifier pseudonyme et avatar | US-03, S2-03 |
| 6 | `DELETE /api/me` | 🔑 | Supprimer (anonymiser) mon compte | US-21, S3-14 |
| 7 | `GET /api/me/export` | 🔑 | Exporter mes données (JSON) | US-21, S3-14 |
| 8 | `GET /api/me/games` | 🔑 | Mon historique | S3-06 |
| 9 | `GET /api/me/invitations` | 🔑 | Mes invitations en attente | US-17 |
| 10 | `PATCH /api/invitations/{id}` | 🔑 | Accepter ou refuser une invitation | US-17 |
| 11 | `GET /api/users/{id}` | 🔑 | Profil public d'un joueur | US-23 |
| 12 | `GET /api/avatars` | 🔓 | Liste des avatars | US-01, US-03 |
| 13 | `GET /api/games` | 🔑 | Salon : parties publiques ouvertes + joueurs en ligne | US-04, S2-04 |
| 14 | `POST /api/games` | 🔑 | Créer une partie publique ou privée | P1, US-05 |
| 15 | `POST /api/games/join` | 🔑 | Rejoindre (identifiant ou code) | P2, US-06 |
| 16 | `POST /api/games/{id}/ready` | 🔑 | Prêt / pas prêt | P3, US-07 |
| 17 | `POST /api/games/{id}/start` | 🔑 | Lancer (hôte) | P5, US-08 |
| 18 | `POST /api/games/{id}/leave` | 🔑 | Quitter la salle ou abandonner | P4, T19 |
| 19 | `GET /api/games/{id}/state?since=` | 🔑 | État versionné (304 si inchangé) | S2-06 |
| 20 | `POST /api/games/{id}/actions` | 🔑 | Jouer une carte, une capacité, lancer, déplacer | T5 à T14, S2-08 |
| 21 | `GET /api/games/{id}/messages` | 🔑 | 50 derniers messages (ETag) | US-15, S3-05 |
| 22 | `POST /api/games/{id}/messages` | 🔑 | Écrire un message | US-15, S3-05 |
| 23 | `POST /api/messages/{id}/reports` | 🔑 | Signaler un message | US-16, S3-05 |
| 24 | `GET /api/games/{id}/replay` | 🔑 | Rejeu pas à pas | US-18, S3-07 |
| 25 | `POST /api/games/{id}/rematch` | 🔑 | Proposer une revanche | US-17, S3-06 |
| 26 | `GET /api/leaderboard` | 🔑 | Classement général | US-23, S3-06 |
| 27 | `GET /api/admin/reports` | 🛡 | Messages signalés et verdicts | US-19, S3-12 |
| 28 | `POST /api/admin/messages/{id}/hide` | 🛡 | Masquer un message | US-19, S3-10 |
| 29 | `POST /api/admin/messages/{id}/restore` | 🛡 | Rétablir un message | US-19, S3-12 |
| 30 | `GET /api/admin/stats?from=&to=` | 🛡 | Statistiques agrégées | US-20, S3-11 |
| 31 | `GET /api/health` | 🔓 | État de santé (Docker) | S1-01 |
| W1 | webhook `user.registered` | HMAC | Nouveau joueur | S2-12 |
| W2 | webhook `message.reported` | HMAC | Message signalé (verdict de l'IA inclus) | S2-12, S3-10 |
| W3 | webhook `game.finished` | HMAC | Partie terminée | S2-12 |

Le ticket listait une opération « piocher ». Elle n'existe pas : depuis les règles v1 (§ 4.3), la pioche est **automatique** au début du tour (état transitoire `draw`). Les **trois types d'actions** de l'angle A passent tous par l'opération 20 :
- `play_card` : jouer une carte ;
- `use_ability` : activer une capacité ;
- `roll` puis `move` : lancer le dé et déplacer.

## 4. Codes HTTP utilisés et justification

| Code | Quand | Justification |
|---|---|---|
| **200 OK** | Lecture, ou commande qui renvoie l'état mis à jour | La réponse porte la **nouvelle vue** : le client n'a pas besoin d'une seconde requête |
| **201 Created** | Compte, partie, salle de revanche, message ou signalement créé | Une ressource nouvelle existe. `Location` indique l'adresse de l'état de la partie créée |
| **204 No Content** | Déconnexion, suppression du compte, départ de la salle | Effet sans contenu utile à renvoyer |
| **304 Not Modified** | `GET /state?since=V` quand la version n'a pas bougé ; salon et chat avec `If-None-Match` | **Sobriété** : l'interrogation toutes les 1 à 3 s ne transporte rien quand rien ne change |
| **400 Bad Request** | Corps JSON illisible (`INVALID_JSON`) | La requête ne peut même pas être lue. On la distingue du 422, où la requête est lue mais son contenu est faux |
| **401 Unauthorized** | Jeton absent, expiré ou révoqué ; mauvaise clé d'administration ; identifiants faux à la connexion | L'identité n'est pas établie : le client doit se (re)connecter |
| **403 Forbidden** | Identité connue mais **droit refusé** : pas son tour, pas l'hôte, joueur exclu, pas membre de la partie | Le problème vient de **qui** demande. Réessayer ne sert à rien, et l'état n'a pas à être rechargé |
| **404 Not Found** | Partie, message, joueur, invitation ou route inconnus ; **code de partie privée inconnu** | La cible n'existe pas. Pour un code inconnu, le 404 ne dit pas si une partie a existé |
| **405 Method Not Allowed** | Méthode non prévue sur un chemin connu (en-tête `Allow`), produit par le routeur de nyx-php (S1-03) pour toutes les routes | Distingue « mauvaise méthode » de « chemin inconnu » |
| **409 Conflict** | La requête est correcte mais **contredit l'état actuel** : version périmée, mauvaise phase, partie pas en cours, salle pleine, déjà dans une partie, valeur déjà prise, déjà signalé | Le client doit **resynchroniser** (recharger l'état) : la même requête pourrait réussir dans un autre état |
| **415 Unsupported Media Type** | Corps envoyé sans `Content-Type: application/json` | Protège la lecture du corps et ferme la porte aux formulaires HTML envoyés depuis un autre site (CSRF) |
| **422 Unprocessable Content** | Corps lisible mais **contenu invalide** : format d'un champ (`VALIDATION_FAILED`) ; carte absente de la main ; cible invalide ; coup illégal ; deuxième carte du tour ; propre message signalé | Le joueur doit **changer son choix**. L'état affiché est juste, c'est l'intention qui ne va pas |
| **429 Too Many Requests** | Débit dépassé (`Retry-After`) | Protège contre la force brute (connexion), le spam (chat) et l'abus d'interrogation |
| **500 Internal Server Error** | Erreur imprévue | Message générique, **aucune trace** renvoyée (la trace est dans les journaux du serveur) |
| **503 Service Unavailable** | Verrou de la partie non obtenu en 2 s (`GAME_BUSY`, `Retry-After: 1`) ; base injoignable (`/health`) | Situation **temporaire** : réessayer plus tard réussira. Le client HTTP de nyx-js réessaie seul (S1-12) |

**Règle de lecture pour le client**, qui sert aussi à l'oral :
- **401** : se reconnecter ;
- **403** : ce n'est pas à moi d'agir ;
- **409** : recharger l'état ;
- **422** : choisir autre chose ;
- **429 ou 503** : attendre `Retry-After`.

Le client n'a donc pas besoin de lire le code d'erreur pour savoir **comment réagir**. Il lit ce code seulement pour afficher le bon message.

**Choix écartés** :
- **412 Precondition Failed** avec `If-Match` pour la version : c'est la manière « HTTP pure » de faire un contrôle optimiste. Je l'ai écartée parce que la version doit aussi être lue **par le moteur de règles** et **journalisée** avec le refus : elle est donc dans le corps (`expectedVersion`), et le conflit est un 409 `STALE_VERSION`, comme dans les machines à états.
- **404 au lieu de 403** pour l'état d'une partie dont on n'est pas membre : cacher l'existence de la partie n'apporte rien, puisque les parties publiques sont listées dans le salon. Le 403 `NOT_A_MEMBER` est plus clair.

## 5. Catalogue des codes d'erreur

Toutes les erreurs ont la même forme :

```json
{ "error": { "code": "STALE_VERSION", "message": "L'état de la partie a changé.", "details": { "expectedVersion": 19, "currentVersion": 20 } } }
```

- `code` est **stable** : le client s'appuie dessus.
- `message` est en français et peut s'afficher tel quel ; il peut changer.
- `details` est facultatif. Pour `VALIDATION_FAILED` et `VALUE_TAKEN`, il contient `{"fields": {"<champ>": ["<règle>"]}}`, pour afficher chaque message sous son champ (US-01). Les règles possibles sont : `required`, `string`, `min_length`, `max_length`, `email`, `pattern`, `in`, `integer_between`, `uuid`, `boolean`, `taken`.

| Code | HTTP | Situation | Cas |
|---|---|---|---|
| `INVALID_JSON` | 400 | Corps JSON illisible | — |
| `UNAUTHENTICATED` | 401 | Jeton ou clé d'administration absent, inconnu, expiré, révoqué | — |
| `INVALID_CREDENTIALS` | 401 | Connexion refusée (message unique) | US-02 |
| `FORBIDDEN` | 403 | Droit refusé, cas général : jeton de joueur sur une route d'administration ; réponse à l'invitation d'un autre ; revanche d'une partie à laquelle on n'a pas joué | — |
| `NOT_A_MEMBER` | 403 | État, chat ou action d'une partie dont on n'est pas membre | — |
| `NOT_YOUR_TURN` | 403 | Action hors de son tour | X1 |
| `NOT_HOST` | 403 | Lancer la partie sans être l'hôte | X13 |
| `PLAYER_NOT_ACTIVE` | 403 | Agir après exclusion ou abandon | X16 |
| `ROUTE_NOT_FOUND` | 404 | Chemin inconnu | — |
| `GAME_NOT_FOUND` | 404 | Partie ou code de partie inconnus | — |
| `MESSAGE_NOT_FOUND` | 404 | Message inconnu | — |
| `USER_NOT_FOUND` | 404 | Joueur inconnu | — |
| `INVITATION_NOT_FOUND` | 404 | Invitation inconnue | — |
| `METHOD_NOT_ALLOWED` | 405 | Méthode non prévue (en-tête `Allow`) | — |
| `GAME_NOT_IN_PROGRESS` | 409 | Action de jeu sur une partie qui n'est pas `in_progress` | X2 |
| `GAME_NOT_FINISHED` | 409 | Rejeu ou revanche d'une partie non terminée | — |
| `REPLAY_UNAVAILABLE` | 409 | Historique incomplet, ou qui ne redonne pas le classement enregistré | US-18 |
| `STALE_VERSION` | 409 | `expectedVersion` différente de la version courante | X3 |
| `WRONG_PHASE` | 409 | Action impossible dans l'état du tour | X4, X5, X6 |
| `NOT_ENOUGH_PLAYERS` | 409 | Lancement avec moins de 3 joueurs prêts | X14 |
| `GAME_FULL` | 409 | Salle de 4 joueurs | X15 |
| `GAME_ALREADY_STARTED` | 409 | Rejoindre ou relancer une partie déjà lancée, y changer son statut « prêt » | X15 |
| `ALREADY_IN_GAME` | 409 | Créer ou rejoindre en étant déjà dans une partie non terminée ; supprimer son compte en pleine partie | X18 |
| `VALUE_TAKEN` | 409 | E-mail ou pseudonyme déjà utilisé | US-01, US-03 |
| `ALREADY_REPORTED` | 409 | Deuxième signalement du même message par le même joueur | US-16 |
| `INVITATION_CLOSED` | 409 | Répondre à une invitation qui n'est plus `pending` (salle lancée, annulée, ou déjà répondu) | — |
| `REMATCH_ALREADY_PROPOSED` | 409 | Revanche déjà proposée pour cette partie (`details.gameId`) | US-17 |
| `UNSUPPORTED_MEDIA_TYPE` | 415 | Corps sans `Content-Type: application/json` | — |
| `VALIDATION_FAILED` | 422 | Format d'un ou plusieurs champs invalide | registre RGPD § 5 |
| `CARD_ALREADY_PLAYED` | 422 | Deuxième carte dans le tour | X7 |
| `ABILITY_ALREADY_USED` | 422 | Deuxième capacité dans le tour | X8 |
| `CARD_NOT_IN_HAND` | 422 | Carte absente de la main | X9 |
| `INVALID_TARGET` | 422 | Cible non ciblable, capacité sans cible possible, *Éclipse* injouable | X10, X12 |
| `ILLEGAL_MOVE` | 422 | Déplacement absent des coups légaux | X11 |
| `OWN_MESSAGE` | 422 | Signaler son propre message | US-16 |
| `IDEMPOTENCY_KEY_REUSED` | 422 | Même clé d'idempotence, intention différente (bogue du client) | § 7 |
| `RATE_LIMITED` | 429 | Débit dépassé | § 8 |
| `INTERNAL_ERROR` | 500 | Erreur imprévue | — |
| `GAME_BUSY` | 503 | Verrou de la partie non obtenu en 2 s | concurrence C8 |
| `SERVICE_UNAVAILABLE` | 503 | Base injoignable | — |

Le cas **X17** (requête rejouée) n'est **pas** une erreur : il renvoie 200 avec l'état actuel.

Toute requête refusée avec un code 403, 409 ou 422 sur une action de jeu est **journalisée** dans `action_logs` (risque R02), après l'annulation de la transaction et sans le corps reçu (`RefusalLogMiddleware`, S2-08).

## 6. Synchronisation

| Ressource | Mécanisme | Fréquence (S2-06) |
|---|---|---|
| État de la salle ou de la partie | `GET /state?since=<version>` → 304 si `games.version` n'a pas bougé. Le serveur lit un entier, sans verrou | Tour d'un autre joueur : 1 s ; mon tour : 3 s + réveil à l'échéance ; salle d'attente : 2 s, puis 5 s quand rien ne change ; fin de partie : 3 s pendant 5 min environ. Pause quand l'onglet est masqué |
| Salon | `ETag` calculé sur le corps + `If-None-Match` → 304 | 3 s |
| Chat | Même mécanisme (`ETag`) | 3 s en salle d'attente et en partie |
| Invitations | Même mécanisme (`ETag`) | 10 s, dans le salon |

Le protocole complet (version, minuteur, hors ligne, reconnexion, comparaison avec l'interrogation longue et SSE) est décrit dans [synchronisation.md](../architecture/synchronisation.md). Les fréquences y ont été revues (S0-15) : on interroge vite pendant le tour **des autres**, car pendant son propre tour la réponse à chaque action contient déjà le nouvel état.

**Pourquoi le chat n'incrémente pas la version de la partie** : sinon, un message envoyé pendant qu'un joueur réfléchit rendrait sa version périmée, et son coup serait refusé (409 `STALE_VERSION`) sans raison de jeu.

**Pourquoi un `ETag` pour le salon et le chat** : leur contenu change pour des raisons diverses (arrivée, départ, masquage d'un message…) sans numéro de version unique. Une empreinte du corps suffit. C'est un middleware **générique** de nyx-php : il ne connaît pas le jeu. Le serveur calcule encore la réponse, mais le réseau ne transporte rien.

## 7. Concurrence et idempotence (rappel de [concurrence.md](../donnees/concurrence.md))

- `POST /actions` exige l'en-tête **`Idempotency-Key`** (UUID). Il est généré **une fois par intention**, et réutilisé lors d'une nouvelle tentative ou d'un double clic. Le client HTTP de nyx-js ajoute l'en-tête à partir de la clé fournie par l'application (`idempotencyKey`, créée par `createIdempotencyKey()`), et ne réessaie un `POST` que s'il en porte une (S1-12, [nyx-js.md § 15.4](../architecture/nyx-js.md#154-client-http-s1-12-33)).
- La clé est déjà enregistrée et l'intention est identique (même `type` et mêmes paramètres) : **200** avec l'état actuel, sans nouvel effet (X17).
- La clé est déjà enregistrée mais l'intention est **différente** : **422 `IDEMPOTENCY_KEY_REUSED`**. Renvoyer le premier résultat à une autre demande cacherait un bogue du client.
- Deux copies arrivent en même temps : le verrou de la partie les **met en file**. La seconde trouve la clé et reçoit le même 200. Il n'y a pas de cas « en cours de traitement » à gérer.
- Durée de conservation : la clé vit dans `moves`, donc **2 ans** (registre RGPD). C'est bien plus long que toute nouvelle tentative possible.
- `expectedVersion` est dans le corps → 409 `STALE_VERSION`. Exception : l'abandon (`/leave`), toujours accepté (C7).
- Les autres commandes (`join`, `ready`, `leave`, `hide`, `restore`) sont **idempotentes par nature** : refaire la même demande donne le même résultat, sans clé.

## 8. Sécurité et données

| Mesure | Détail |
|---|---|
| Ce qui ne sort jamais | La main d'un autre joueur, l'ordre des paquets, un hash de mot de passe, l'e-mail d'un autre joueur, un jeton, sauf le jeton de session donné **une fois** à son propriétaire (`Session`). `GameView` est une **projection par joueur** (R08) |
| Validation | **Format** : composant de validation (422). **Légalité** : moteur de règles (403, 409 ou 422). Les deux couches sont séparées ; le serveur ne fait jamais confiance à l'aperçu du client |
| Limitation du débit | Fenêtre glissante d'une minute (S1-05) :<br>• `RATE_LIMIT_PER_MINUTE` = 120 par jeton (ou par IP sans jeton). L'interrogation d'un seul onglet visible coûte environ 80 requêtes par minute ;<br>• `RATE_LIMIT_AUTH_PER_MINUTE` = 10 par IP sur l'inscription et la connexion (force brute) ;<br>• `RATE_LIMIT_JOIN_PER_MINUTE` = 10 par compte sur `POST /api/games/join`, contre les essais de codes d'invitation au hasard (S2-04) ;<br>• `CHAT_RATE_LIMIT_PER_MINUTE` = 10 messages |
| Clé d'administration | `X-Admin-Key` n'ouvre **que** `/api/admin/*`, et un jeton de joueur n'y donne pas accès (403). Présentée sur une route de jeu, elle vaut une absence de jeton (401). Comparaison en temps constant (`hash_equals`). Elle ne voit que les messages **signalés** : tout autre message répond 404 `MESSAGE_NOT_FOUND` (S2-12) |
| Webhooks sortants | En-têtes :<br>• `X-Nyx-Signature: sha256=<HMAC-SHA256 de "<timestamp>.<corps brut>">` ;<br>• `X-Nyx-Timestamp`, refusé au-delà de 5 min (anti-rejeu) ;<br>• `X-Nyx-Delivery`, un UUID qui permet à n8n d'ignorer un doublon lors des 5 tentatives (immédiate, puis après 1, 5, 15 et 60 min ; horodatage et signature refaits à chaque fois) ;<br>• `X-Nyx-Event`.<br>Données minimales, jamais d'e-mail |
| En-têtes de réponse | `Cache-Control: no-store` sur l'état ; `Content-Security-Policy` et `X-Content-Type-Options: nosniff`, posés par nginx (R09) |

## 9. Décisions prises dans ce ticket

Ces décisions ont été déduites de documents existants, sans question posée. Elles ont été **validées le 22/12/2026**.

| Décision | Raison | Effet sur d'autres documents |
|---|---|---|
| **Revanche unique par partie** : colonne `games.rematch_of` (unique). Un second joueur qui propose la revanche reçoit 409 `REMATCH_ALREADY_PROPOSED` | Sans ce lien, deux joueurs qui cliquent « Revanche » créeraient deux salles concurrentes avec les mêmes invités | Dictionnaire et MLD mis à jour |
| **Chat hors version de la partie** (ETag séparé) | Éviter des 409 sans raison de jeu (§ 6) | — |
| **Rejeu calculé par le serveur**, étape par étape, avec la **projection publique** (mains cachées) | Le client n'a pas à embarquer le moteur de règles complet, et les règles § 10 sont respectées même après la partie | — |
| **Suppression du compte sans ressaisir le mot de passe** ; la confirmation (saisie du pseudonyme) est faite par l'interface | Principe de simplicité. Le risque (jeton volé) est limité par la durée du jeton (2 h glissantes, 24 h au plus) | À revoir à l'audit de sécurité (S4-03) |
| **`IDEMPOTENCY_KEY_REUSED`** (422) | Une clé réutilisée pour une autre intention est un bogue, qui doit se voir | concurrence.md, § 2.3 complété |
| **`RATE_LIMIT_AUTH_PER_MINUTE` = 10** | La limite générale (120) est trop haute contre la force brute sur la connexion | `.env.example` complété |
| **Joueurs en ligne** : pseudonyme et avatar seulement, jamais l'horodatage | Minimisation (RGPD) | — |

**Ajout ultérieur (S0-13, 22/12/2026).** `GameView.recentEvents` contient les 20 derniers événements publics (schéma `PublicEvent`, réutilisé par `ReplayStep`). Sans ce champ, le client ne pourrait pas **annoncer** aux lecteurs d'écran ce qui vient de se passer (une carte jouée n'est pas visible dans l'état). C'est un ajout compatible, puisque rien n'est encore implémenté ([nyx-js.md](../architecture/nyx-js.md) § 8.1).

**Ajouts ultérieurs (S3-06, 31/12/2026).** `GameView.result` reçoit `rounds`, `durationSeconds` et `statistics` (captures, cartes jouées, capacités utilisées par siège), et une partie de l'historique reçoit `rounds` : l'écran de fin de la maquette en a besoin. Le classement général accepte `sort` et renvoie `me`, la ligne du joueur connecté. Ces ajouts sont compatibles : aucun champ existant ne change.

**Ajouts ultérieurs (S3-07, 31/12/2026).** Une étape du rejeu reçoit `turn` (joueur au trait, dé), et la page `hostUserId` et `finishedAt` : la maquette E7 les montre. Nouveau code `REPLAY_UNAVAILABLE`. Rien d'existant ne change.
