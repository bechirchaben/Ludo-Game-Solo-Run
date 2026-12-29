# Dossier de conception — version J3

> **Statut : version J3 du 23/12/2026** (ticket S0-21, #21). Ce fichier est le **sommaire** du dossier de conception (parties A1 à A4 du sujet) et porte la section « blocs réutilisables et ajout sans refonte » (A2, compétence A2.1.C3).
> Il sera repris tel quel dans le dossier PDF final (S4-11). La revue et la décision Go / No-Go du jalon J3 sont dans [revues/sprint-0.md](../pilotage/revues/sprint-0.md).

## 1. Sommaire du dossier

Ordre de lecture conseillé : du jeu (A1) vers la technique (A2, A3), puis l'interface (A4) et la qualité.

### A1 — Le jeu et ses utilisateurs

| Document | Ce qu'il établit | Ticket |
|---|---|---|
| [studio-et-jeu.md](studio-et-jeu.md) | Studio Nyx, fiche du jeu, problématique reformulée, **angle A** et ses 4 minimums (jalon J1) | S0-02 |
| [regles-du-jeu.md](regles-du-jeu.md) | Règles **v1** : plateau numéroté, personnages, tour, cartes, Tour Nocturne, action automatique, fin et classement, 7 exemples chiffrés (T1 à T7), 18 ambiguïtés tranchées | S0-03 |
| [parcours.md](parcours.md) | Profils, parcours global, 7 écrans, 3 diagrammes de séquence | S0-04 |
| [machines-a-etats.md](machines-a-etats.md) | Machines de la partie, du tour, du joueur et du cycle jour / nuit ; 18 transitions illégales (X1 à X18) avec leur code d'erreur | S0-05 |
| [user-stories.md](user-stories.md) | 24 user stories MoSCoW (22 Must, 1 Should, 1 Could), critères « Étant donné… quand… alors… », tickets liés | S0-06 |
| [risques.md](risques.md) | 20 risques notés P × I, une parade et un test de vérification pour chacun | S0-07 |

### A2 — L'architecture

| Document | Ce qu'il établit | Ticket |
|---|---|---|
| [nyx-php.md](../architecture/nyx-php.md) | Cycle de vie d'une requête, 6 diagrammes de classes (88 éléments), 11 patrons, points d'extension pour l'application | S0-12 |
| [nyx-js.md](../architecture/nyx-js.md) | Cycle de rendu, DOM virtuel, diff par clé, composants, flux de données, annonces et focus | S0-13 |
| [nyx-sass.md](../architecture/nyx-sass.md) | Couches ITCSS, nommage BEM, 87 tokens, thèmes, 7 fonctions, 9 mixins, 14 composants | S0-14 |
| [synchronisation.md](../architecture/synchronisation.md) | Interrogation courte adaptative, numéro de version, minuteur, hors ligne et reconnexion | S0-15 |
| [ADR 001 à 008](../adr/README.md) | 8 décisions d'architecture, chacune avec au moins 2 options comparées | S0-16 |
| **Ce fichier, § 2 à § 4** | Vue d'ensemble, **blocs réutilisables**, **ajout d'une fonctionnalité sans refonte** | S0-21 |
| [README du dépôt](../../README.md) | Arborescence : frameworks d'un côté, jeu de l'autre | — |

### A3 — Les données et l'API

| Document | Ce qu'il établit | Ticket |
|---|---|---|
| [modele-de-donnees.md](../donnees/modele-de-donnees.md) | MCD, MLD (13 tables), 3FN justifiée, preuve du rejeu | S0-08 |
| [dictionnaire.md](../donnees/dictionnaire.md) | Chaque colonne : type, contraintes, défaut, validation | S0-08 |
| [registre-rgpd.md](../donnees/registre-rgpd.md) | 8 traitements, durées de conservation, droits, validation de chaque champ | S0-09 |
| [concurrence.md](../donnees/concurrence.md) | Verrou de ligne, version attendue, clé d'idempotence, 6 situations concurrentes | S0-10 |
| [openapi.yaml](../api/openapi.yaml) et [contrat-api.md](../api/contrat-api.md) | 31 opérations et 3 webhooks (OpenAPI 3.1), format d'erreur unique, 15 codes HTTP justifiés, 39 codes d'erreur | S0-11 |

### A4 — L'interface

| Document | Ce qu'il établit | Ticket |
|---|---|---|
| [charte.md](../maquettes/charte.md) | Logo, palette, thème nuit, 4 sièges (couleur + forme + lettre), typographie, icônes ; 149 contrastes vérifiés | S0-17 |
| [composants.md](../maquettes/composants.md) | 29 composants (14 génériques `nyx-`, 15 du jeu `ludo-`), états, rôles ARIA, clavier | S0-18 |
| [maquettes-basse-fidelite.md](../maquettes/maquettes-basse-fidelite.md) | 16 maquettes (8 écrans × ordinateur et mobile), ordre de tabulation annoté sur toutes | S0-19 |

### Qualité et pilotage (préparés au Sprint 0)

| Document | Rôle |
|---|---|
| [strategie-tests.md](../qualite/strategie-tests.md), [cahier-de-tests.md](../qualite/cahier-de-tests.md), [suivi-anomalies.md](../qualite/suivi-anomalies.md) | Stratégie de tests, gabarit unique des cas, registre des anomalies (S0-20) |
| [EXIGENCES.md](../pilotage/EXIGENCES.md) | Matrice sujet → livrable → ticket, et checklist des jalons |
| [decisions.md](../pilotage/decisions.md) | Registre des décisions de pilotage et de conception |
| [revues/sprint-0.md](../pilotage/revues/sprint-0.md) | Revue, rétrospective et décision Go / No-Go du Sprint 0 |

## 2. Vue d'ensemble : trois frameworks, un jeu

```mermaid
flowchart LR
    subgraph FW["frameworks/ : génériques, aucun mot du jeu"]
        PHP["nyx-php<br/>noyau, routeur, conteneur,<br/>middlewares, validation, données, CLI"]
        JS["nyx-js<br/>DOM virtuel, composants, store,<br/>routeur, client HTTP, Poller, a11y"]
        SASS["nyx-sass<br/>tokens, fonctions, mixins,<br/>thèmes, 14 composants"]
    end
    subgraph APP["apps/ludo/ : tout ce qui parle du jeu"]
        API["api/<br/>règles, contrôleurs, dépôts,<br/>écouteurs, commandes"]
        WEB["web/<br/>écrans, composants ludo-,<br/>aperçu des coups"]
        SH["shared/<br/>cas de règles JSON"]
    end
    API -- "utilise" --> PHP
    WEB -- "utilise" --> JS
    WEB -- "compile avec" --> SASS
    SH -- "exécutés par" --> API
    SH -- "exécutés par" --> WEB
    WEB -- "HTTP JSON" --> API
    API -- "webhooks signés HMAC" --> N8N["n8n<br/>(nocode/)"]
    N8N -- "routes d'administration à clé" --> API
    API -- "texte du message seul" --> IA["API Claude"]
```

La flèche ne va que dans un sens : le jeu dépend des frameworks, jamais l'inverse. C'est la **règle d'or** ([CLAUDE.md § 5](../../CLAUDE.md)) : `grep -riE "pawn|board|card|player|game|dice|ludo" frameworks/` doit rester vide. Ce contrôle passera dans la CI (S1-16).

## 3. Blocs réutilisables

Un bloc est **réutilisable** s'il sert à plusieurs endroits du jeu, ou s'il servirait tel quel à une autre application. La preuve de la seconde propriété est la **mini-application de démonstration** `apps/todo-demo` (S2-11, moins de 300 lignes) : elle utilise nyx-js et nyx-sass sans une ligne du jeu.

### 3.1 Services de nyx-php

| Bloc | Ce qu'il fait | Utilisé par le jeu pour | Détail |
|---|---|---|---|
| `Kernel` + `Pipeline` | Point d'entrée unique, chaîne de middlewares, réponse JSON | Toutes les routes | [nyx-php § 3](../architecture/nyx-php.md#3-cycle-de-vie-dune-requête) |
| `Router` | Méthodes, paramètres typés (`{gameId:int}`), groupes, 404 / 405 | Les 31 opérations du contrat | [§ 4.1](../architecture/nyx-php.md#41-http-et-routage) |
| `Container` | Autowiring par Reflection, liaison interface → classe | Chaque contrôleur, dépôt et service | [§ 4.3](../architecture/nyx-php.md#43-conteneur-configuration-et-services-transverses) |
| Middlewares | CORS, barrière d'erreurs, corps JSON, authentification, clé d'administration, limite de débit, `ETag` | Groupes de routes joueur et administration | [§ 4.2](../architecture/nyx-php.md#42-middlewares) |
| `Validator` | 10 règles génériques, toutes les erreurs par champ en une fois | Inscription, profil, chat, actions | [§ 4.4](../architecture/nyx-php.md#44-validation-et-événements) |
| `EventDispatcher` + `HmacSigner` | Événements après `COMMIT`, signature `sha256` horodatée | Les 3 webhooks vers n8n | [§ 4.4](../architecture/nyx-php.md#44-validation-et-événements) |
| `QueryBuilder`, `Repository`, `ReflectionHydrator`, `Connection` | Requêtes préparées uniquement, transactions, `afterCommit` | Les dépôts des 13 tables | [§ 4.5](../architecture/nyx-php.md#45-accès-aux-données) |
| `ConsoleApplication`, `Migrator`, `TestRunner`, `FrozenClock` | Commandes CLI, migrations, lanceur de tests, horloge figée | `migrate`, `seed`, `purge`, `timers:tick`, `rooms:expire`, `test` | [§ 4.6](../architecture/nyx-php.md#46-console-tests-et-appels-sortants) |

Le jeu se branche par des **interfaces** (`TokenVerifierInterface`, `IdentityInterface`, `SeederInterface`), des routes, des écouteurs et des commandes : voir [nyx-php § 6](../architecture/nyx-php.md#6-comment-lapplication-se-branche-sur-le-framework).

### 3.2 Modules de nyx-js

| Bloc | Ce qu'il fait | Utilisé par le jeu pour |
|---|---|---|
| `h`, `diff`, `patch` | DOM virtuel, diff par clé, échappement par `textContent` | Tous les écrans |
| `Component` | Props validées, état, cycle de vie, nettoyage automatique des écouteurs et minuteurs | Les composants `ludo-` à comportement (`Board`, `Hand`, `ActionBar`…) |
| `createStore` | État global immuable, actions asynchrones, sélecteurs mémorisés | Tranches `session`, `lobby`, `game`, `chat`, `ui` |
| `Router` | API History, paramètres, gardes, 404 | Les 9 routes du jeu, garde « session requise » |
| `HttpClient` | Promises, délai, nouvelles tentatives, erreurs typées | Une fonction par opération du contrat |
| `Poller` | Interrogation adaptative, pause quand l'onglet est masqué | Salon, salle d'attente, partie, invitations |
| `Announcer`, `FocusManager`, `gridTarget` | Annonces ARIA sans rafale, focus après rendu, navigation au clavier dans une grille | Plateau, journal, fin de tour |
| `Modal`, `Tabs`, `Toaster`, `Countdown`, `Disclosure` | Composants génériques à comportement | Confirmation d'abandon, onglets du profil, notifications, minuteur du tour, panneaux repliables |
| `type_checker` | Vérification des props et des constructeurs | Chaque composant |

Détail : [nyx-js § 2](../architecture/nyx-js.md#2-organisation-du-code) et [§ 12](../architecture/nyx-js.md#12-comment-le-jeu-utilise-nyx-js).

### 3.3 Briques de nyx-sass

| Bloc | Nombre | Exemple de réutilisation |
|---|---|---|
| Tokens (maps → propriétés `--nyx-*`) | 87 | Le thème nuit ne redéfinit que les 24 rôles de couleur, sur la zone de jeu |
| Fonctions | 7 | `nyx.rem()`, `nyx.space()`, `nyx.color()` : une clé inconnue arrête la compilation |
| Mixins | 9 | `breakpoint`, `focus-ring`, `touch-target`, `motion-safe` / `motion-reduce` servent dans tous les composants |
| Composants génériques `nyx-` | 14 | `.nyx-button`, `.nyx-table`, `.nyx-countdown` dans le jeu **et** dans la mini-application |
| Utilitaires générés par boucles | — | Espacements et textes masqués pour les lecteurs d'écran |

Détail : [nyx-sass § 7](../architecture/nyx-sass.md#7-fonctions-et-mixins) et [§ 8](../architecture/nyx-sass.md#8-composants-et-règle-dor).

### 3.4 Blocs réutilisés à l'intérieur du jeu

| Bloc | Où il est réutilisé |
|---|---|
| **Module de règles** (fonction pure : état + action → nouvel état ou refus) | Serveur arbitre (PHP), aperçu des coups (JS), rejeu pas à pas, action automatique : une seule logique par langage. Livré en S2-07 : `Ludo\Rules\` et `rules.js` |
| **Fichier de cas partagé** `apps/ludo/shared/rule-cases.json` | Exécuté par les tests PHP **et** JS ([ADR 008](../adr/008-outillage-de-tests.md)) : les deux moteurs ne peuvent pas diverger sans qu'un test échoue (risque R06) |
| **Événement public** `PublicEvent` | Annonces ARIA, journal de partie (`EventLog`) et rejeu lisent le même format |
| **Format d'erreur unique** `{"error": {"code", "message", "details"}}` | Les 31 opérations ; le client réagit au `code`, jamais au texte |
| **Composants `ludo-`** | Le plateau, la liste des joueurs et le journal servent dans la partie **et** le rejeu ; le classement dans la fin de partie **et** le classement général ([matrice](../maquettes/composants.md#5-matrice-écrans--composants)) |

### 3.5 Scénarios no code

| Bloc | Réutilisation |
|---|---|
| **Enveloppe de webhook** (`X-Nyx-Signature`, `X-Nyx-Timestamp`, `X-Nyx-Delivery`, `X-Nyx-Event`) | Identique pour les 3 événements ; un nouvel événement n'invente pas de format ([contrat § 8](../api/contrat-api.md#8-sécurité-et-données)) |
| **Vérification HMAC à temps constant** (nœud Code) | Placée en tête de chaque workflow qui reçoit un webhook ([ADR 007](../adr/007-plateforme-no-code.md#conséquences)) |
| **Routes d'administration à clé dédiée** | Masquage d'un message (S3-10), statistiques hebdomadaires (S3-11), outil interne de modération (S3-12) |
| **Export JSON** des workflows dans `nocode/` | Versionnés avec le code, réimportables sur une autre instance |

## 4. Ajouter une fonctionnalité sans refonte

Quatre ajouts plausibles, avec ce qui change et ce qui **ne change pas**. Le principe est le « O » de SOLID (ouvert à l'extension, fermé à la modification), décrit dans [nyx-php § 5](../architecture/nyx-php.md#5-patrons-de-conception).

### 4.1 Une nouvelle carte dans le Paquet Jour

| Change | Ne change pas |
|---|---|
| Une ligne dans la migration de la table `cards` (code, nom, paquet, catégorie, quantité, type de cible) | Le framework (aucun mot du jeu) |
| Une valeur de plus dans l'énumération `CardCode` du contrat : ajout **compatible**, aucun client existant ne casse | La route `POST /games/{id}/actions` et son schéma `PlayCardAction` |
| L'effet de la carte dans le module de règles, en PHP et en JS | Le composant `Hand` et le choix de cible : ils lisent le **type de cible** dans les données, pas le nom de la carte |
| Des cas dans `rule-cases.json`, exécutés par les deux langages | Le rejeu : il rejoue l'historique avec le même module de règles |

### 4.2 Un nouvel événement envoyé à n8n

Exemple : prévenir l'équipe quand un compte est supprimé.

| Change | Ne change pas |
|---|---|
| Un événement de plus déclenché après le `COMMIT` | `EventDispatcher`, `HmacSigner`, `DeferredTaskQueue`, `webhook_logs`, les 5 tentatives |
| Une entrée de plus dans `WebhookListener` (patron *Observer*) | Le code métier qui déclenche l'événement ne sait pas qui l'écoute |
| Un workflow n8n qui commence par le même nœud de vérification HMAC | Les workflows existants |
| Une ligne dans le registre RGPD (données minimales, jamais d'e-mail) | — |

### 4.3 Un nouvel écran de consultation

Exemple : une page de statistiques du jeu (parties par jour, personnage le plus joué).

| Change | Ne change pas |
|---|---|
| Une route du `Router` côté client, avec la garde « session requise » | Le routeur, le client HTTP, le store |
| Une opération `GET` dans le contrat et son contrôleur | Les middlewares (authentification, débit, `ETag`) : la route rejoint un groupe existant |
| Un composant qui assemble `.nyx-table`, `.nyx-tabs`, `.nyx-badge` | Les tokens, les thèmes clair, sombre et nuit, l'accessibilité des composants génériques |

### 4.4 Un nouveau thème

Exemple : un thème saisonnier.

| Change | Ne change pas |
|---|---|
| Une map de 24 rôles de couleur, émise par le mixin `theme()` | Les 29 composants : ils n'utilisent que des rôles (`nyx.color(surface)`), jamais une couleur en dur |
| Les couples ajoutés au script `contraste-tokens.mjs`, qui sort en erreur sous le seuil (4,5:1 pour le texte) | Les règles d'accessibilité déjà vérifiées pour les autres thèmes |

### 4.5 Limites assumées : ce qui demanderait une refonte

Être honnête sur les limites fait aussi partie de l'architecture.

| Évolution | Pourquoi ce n'est pas un simple ajout |
|---|---|
| Passer à 5 ou 6 joueurs | La géométrie du plateau (4 bras, 52 cases) et les 4 sièges sont dans les règles et la charte |
| Remplacer l'interrogation par WebSocket | Prévu en bonus seulement ([ADR 002](../adr/002-synchronisation.md)). Le `Poller` est isolé derrière les actions du store, donc l'écran ne changerait pas ; il faudrait en revanche un serveur de connexions persistantes |
| Des tours simultanés (angle B) | La machine à états du tour et le verrou par partie supposent un seul joueur actif. L'angle A est figé depuis J3 |

## 5. Contrôles de cohérence faits pour la version J3

| Contrôle | Résultat |
|---|---|
| Règle d'or : `grep -riE "pawn\|board\|card\|player\|game\|dice\|ludo" frameworks/` | 0 ligne |
| Liens et ancres Markdown de `docs/` | Vérifiés par script, voir la [revue](../pilotage/revues/sprint-0.md#4-campagne-de-vérification-du-sprint) |
| Diagrammes Mermaid | Validés par l'analyseur officiel de Mermaid |
| Contrat OpenAPI | Redocly : 0 erreur, 0 avertissement (S0-11, S0-15) |
| Contrastes de la charte | `scripts/contraste-tokens.mjs` : 149 couples, 0 échec (110 avant S2-10) |
| Identifiants de cas de test du backlog | Alignés sur la stratégie de tests (corrigés à cette revue) |

## 6. Ce qui reste ouvert après J3

| Point | Ticket | Échéance |
|---|---|---|
| Réponse de l'équipe pédagogique (solo, calendrier, choix du jeu) | S0-01 (#1) | Avant le Sprint 2 (31/12), voir la [décision Go / No-Go](../pilotage/revues/sprint-0.md#6-décision-go--no-go) |
| Maquettes haute fidélité | S1-15 | Sprint 1 |
| ~~Format exact du `type_checker` version 3 attendu par le cours~~ Tranché le 27/12/2026 : support indisponible, API proposée gardée, voir [nyx-js.md § 15.5](../architecture/nyx-js.md#155-type_checker-s1-13-34) | S1-13 | Fait |
| ~~Version de l'image n8n (ruptures de la 2.0) et service `scheduler` dans Docker Compose~~ Réglé le 24/12/2026 : n8n 2.50.20, voir [docker.md](../architecture/docker.md) | S1-01 | Fait |
