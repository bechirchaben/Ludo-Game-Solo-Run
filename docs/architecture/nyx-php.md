# Architecture de nyx-php

> Ticket **S0-12** (#12), partie **A2** du sujet. Décrit le framework PHP maison **avant** son écriture (Sprint 1, tickets S1-02 à S1-08). Le code suivra ce document ; tout écart sera reporté ici dans la même PR que le code.
> S'appuie sur le [contrat d'API](../api/contrat-api.md), la [stratégie de concurrence](../donnees/concurrence.md) et le [registre RGPD](../donnees/registre-rgpd.md).

## 1. Rôle et limites

nyx-php est un framework **orienté objet, en mode API** (il ne produit que du JSON), **sans aucune dépendance d'exécution**. Composer ne sert qu'à l'autochargement PSR-4 et à PHPStan, l'outil d'analyse.

| Il fournit | Il ne contient pas |
|---|---|
| Point d'entrée, `Request` / `Response`, gestion centralisée des erreurs, `.env` | Aucune notion du jeu (**règle d'or** : ni partie, ni pion, ni carte, ni tour…) |
| Routeur, conteneur d'injection, middlewares, répartiteur d'événements | Aucun contrôleur, aucune table métier, aucun code d'erreur métier |
| Validation, accès aux données (PDO, constructeur de requêtes, Repository, transactions), migrations | Pas d'ORM complet, pas de moteur de gabarits HTML, pas de session PHP |
| CLI, mini lanceur de tests, client HTTP, signature HMAC des webhooks | — |

**Socle technique** : PHP 8.2 au minimum (image php-fpm 8.3), `declare(strict_types=1)` dans chaque fichier, typage complet. Fonctions du langage utilisées :
- propriétés `readonly` (objets valeur immuables) ;
- `enum` (types de paramètres de route) ;
- promotion des paramètres du constructeur ;
- `match` ;
- callables de première classe (`$this->handle(...)`) ;
- type de retour `never` (méthodes qui lèvent toujours une exception).

**Inspiré des standards PHP, sans les importer.** On ne peut pas ajouter de dépendance, donc les interfaces des PSR ne sont pas installées. Mais les nôtres reprennent leurs idées, ce qui les rend familières à un développeur PHP :

| Standard PHP (PSR) | Ce qu'il décrit | Notre équivalent |
|---|---|---|
| PSR-7 | Requête et réponse HTTP immuables | `Request`, `Response` |
| PSR-15 | Middlewares et gestionnaires de requête | `MiddlewareInterface`, `RequestHandlerInterface` |
| PSR-11 | Conteneur d'injection | `ContainerInterface` |
| PSR-14 | Répartiteur d'événements | `EventDispatcherInterface` |
| PSR-3 | Journal | `LoggerInterface` |

## 2. Organisation du code

```
frameworks/nyx-php/
├── src/                      namespace Nyx\  (PSR-4)
│   ├── Http/                 Kernel, Request, Response, erreurs HTTP, tâches différées     S1-02
│   ├── Routing/              Router, Route, groupes, paramètres typés, 404/405             S1-03
│   ├── Container/            conteneur d'injection, autowiring par Reflection              S1-04
│   ├── Middleware/           pipeline et middlewares fournis                               S1-05
│   ├── Event/                répartiteur d'événements                                      S1-05
│   ├── Validation/           validateur et 10 règles                                       S1-06
│   ├── Database/             connexion PDO, constructeur de requêtes, Repository, migrations S1-07
│   ├── Console/              application CLI et commandes                                  S1-08
│   ├── Testing/              mini lanceur de tests (avancé de S1-08 à S1-02, § 10)         S1-02
│   ├── Config/               chargeur .env, Config                                         S1-02
│   └── Support/              horloge, journal, UUID, client HTTP, signature HMAC           S1-02, S1-05
├── migrations/               tables techniques du framework (nyx_migrations, nyx_rate_limits)
├── bin/run-tests.php         lance les tests du framework seul (S1-02)
├── tests/                    tests du framework (lancés par bin/run-tests.php, puis bin/nyx test)
└── docs/                     guide de démarrage et référence (S4-06)
```

L'application `apps/ludo/api` utilise le framework sans le modifier :
- son point d'entrée est `public/index.php` ;
- ses routes sont dans `routes/api.php` ;
- son code est sous le namespace `Ludo\`, dans `src/`.

Elle **implémente les interfaces** que le framework lui demande, listées au § 6.

## 3. Cycle de vie d'une requête

### 3.1 Vue d'ensemble

```mermaid
flowchart TD
    A[nginx : /api/* vers php-fpm] --> B["public/index.php<br/>(point d'entrée unique)"]
    B --> C["Request::fromGlobals()"]
    C --> D["Kernel::handle()"]
    D --> E[Middlewares globaux :<br/>CORS, erreurs, corps JSON]
    E --> F{"Router::match()"}
    F -- chemin inconnu --> X1[404 ROUTE_NOT_FOUND]
    F -- méthode non prévue --> X2[405 METHOD_NOT_ALLOWED + Allow]
    F -- route trouvée --> G[Middlewares de la route :<br/>auth ou clé, débit, ETag]
    G -- refus --> X3[401 / 403 / 429]
    G --> H["ControllerInvoker :<br/>contrôleur créé par le conteneur"]
    H --> I[Contrôleur de l'application]
    I -- exception --> X4["ErrorHandlerMiddleware :<br/>erreur JSON unique"]
    I --> J[Response JSON]
    X1 --> X4
    X2 --> X4
    X3 --> X4
    X4 --> J
    J --> K["Response::send()"]
    K --> L["Kernel::terminate() :<br/>fin de la réponse, puis tâches différées<br/>(webhooks, appel à l'IA)"]
```

### 3.2 Séquence détaillée

```mermaid
sequenceDiagram
    autonumber
    participant N as nginx
    participant I as index.php
    participant K as Kernel
    participant P as Pipeline
    participant M as Middlewares
    participant R as Router
    participant C as Container
    participant H as Contrôleur
    participant Q as DeferredTaskQueue

    N->>I: requête FastCGI
    I->>K: handle(Request::fromGlobals())
    K->>P: handle(request) avec les middlewares globaux
    P->>M: CorsMiddleware, ErrorHandlerMiddleware, JsonBodyMiddleware
    M->>R: RoutingHandler : match(méthode, chemin)
    R-->>M: RouteMatch (route, paramètres convertis)
    M->>M: middlewares de la route (Auth, RateLimit, ETag)
    M->>C: get(classe du contrôleur)
    C-->>M: contrôleur et ses dépendances (autowiring)
    M->>H: appel avec la Request (paramètres en attributs)
    H-->>M: Response
    M-->>P: Response décorée (en-têtes CORS, ETag ou 304)
    P-->>K: Response
    K-->>I: Response
    I->>N: send() : statut, en-têtes, corps JSON
    I->>K: terminate()
    K->>K: fastcgi_finish_request() : le client a sa réponse
    K->>Q: run() : webhooks, IA (jamais dans une transaction)
```

### 3.3 Les étapes et leurs responsabilités

| # | Étape | Classe | Responsabilité | Erreurs produites |
|---|---|---|---|---|
| 1 | Entrée | `public/index.php` | Charger l'autochargeur, construire l'application (`Bootstrap`), lancer `handle`, `send`, `terminate` | — |
| 2 | Requête | `Request::fromGlobals()` | Transformer `$_SERVER`, les en-têtes et le corps brut en **objet immuable**. Plus aucun accès à `$_POST` ou `$_GET` ensuite | — |
| 3 | CORS | `CorsMiddleware` | Répondre aux requêtes de pré-vérification `OPTIONS` ; ajouter les en-têtes CORS pour les seules origines autorisées (`APP_URL`) | — |
| 4 | Barrière d'erreurs | `ErrorHandlerMiddleware` | Transformer **toute** exception levée plus loin en réponse JSON unique (via `ExceptionHandlerInterface`). Il est placé **après** CORS, pour que les réponses d'erreur reçoivent elles aussi les en-têtes CORS | 500 `INTERNAL_ERROR` par défaut |
| 5 | Corps | `JsonBodyMiddleware` | Pour `POST`, `PUT` et `PATCH` : exiger `Content-Type: application/json`, décoder le corps, l'attacher à la requête | 415 `UNSUPPORTED_MEDIA_TYPE`, 400 `INVALID_JSON` |
| 6 | Routage | `RoutingHandler` → `Router` | Trouver la route, convertir les paramètres typés (`{gameId:int}` donne un `int`), les attacher à la requête | 404 `ROUTE_NOT_FOUND`, 405 `METHOD_NOT_ALLOWED` |
| 7 | Middlewares de route | `AuthMiddleware`, puis `RateLimitMiddleware`, `ETagMiddleware` ; avec une clé : `RateLimitMiddleware`, **puis** `ApiKeyMiddleware` (§ 10.9) | Authentifier, limiter le débit, répondre 304 si le contenu n'a pas changé | 401 `UNAUTHENTICATED`, 403 `FORBIDDEN`, 429 `RATE_LIMITED` |
| 8 | Contrôleur | `ControllerInvoker` + `Container` | Créer le contrôleur et **toutes** ses dépendances par autowiring, puis l'appeler | — |
| 9 | Application | contrôleur de `Ludo\` | Valider (`Validator`), appeler les services, lever une `HttpException` en cas de refus métier | 422 `VALIDATION_FAILED` et codes métier |
| 10 | Envoi | `Response::send()` | Écrire le statut, les en-têtes et le corps | — |
| 11 | Après la réponse | `Kernel::terminate()` | Libérer le client (`fastcgi_finish_request()`), puis exécuter les tâches différées : webhooks et appel à l'IA. Ce sont les appels réseau **hors transaction** demandés par concurrence.md | erreurs journalisées, jamais renvoyées |

**Ordre des middlewares, et pourquoi :**
- **CORS d'abord** : une pré-vérification n'a pas besoin du reste.
- **Puis la barrière d'erreurs** : elle protège tout ce qui suit.
- **Puis le corps JSON** : il faut le lire avant de l'utiliser.
- **Côté route, l'authentification passe avant la limite de débit.** Ainsi le débit est compté **par jeton** quand on est connecté, et par IP sinon.
- **L'ETag passe en dernier** : il compare l'empreinte de la réponse finale.

## 4. Diagrammes de classes

Notation :
- `<<interface>>`, `<<abstract>>`, `<<enum>>`, `<<trait>>` : stéréotypes ;
- `..|>` : implémente ;
- `--|>` : hérite ;
- `-->` : utilise ou possède ;
- `+` : public, `#` : protégé, `-` : privé.

Seuls les membres utiles à la compréhension figurent. Les 6 diagrammes réunissent **88 classes, interfaces, traits et énumérations** (décompte vérifié par script, § 9), sans **aucun** mot du jeu.

### 4.1 HTTP et routage

```mermaid
classDiagram
    class RequestHandlerInterface {
        <<interface>>
        +handle(Request request) Response
    }
    class Kernel {
        -Pipeline pipeline
        -DeferredTaskQueue tasks
        +handle(Request request) Response
        +terminate(Request request, Response response) void
    }
    class Request {
        <<immutable>>
        +string method
        +string path
        +fromGlobals()$ Request
        +header(string name) string
        +query(string name) mixed
        +body() array
        +attribute(string name) mixed
        +ip() string
        +withAttribute(string name, mixed value) Request
        +withParsedBody(array body) Request
    }
    class Response {
        +int status
        +string body
        +withHeader(string name, string value) Response
        +send() void
    }
    class JsonResponse {
        +fromData(mixed data, int status)$ JsonResponse
    }
    class EmptyResponse {
        +noContent()$ EmptyResponse
        +notModified()$ EmptyResponse
    }
    class InteractsWithHeaders {
        <<trait>>
        +headers() array
        +hasHeader(string name) bool
    }
    class HttpException {
        +int status
        +string errorCode
        +array details
        +notFound(string code, string message)$ HttpException
        +conflict(string code, string message, array details)$ HttpException
        +unprocessable(string code, string message, array details)$ HttpException
    }
    class DeferredTaskQueue {
        +defer(callable task) void
        +run() void
    }
    class Router {
        +get(string path, callable|array handler) Route
        +post(string path, callable|array handler) Route
        +patch(string path, callable|array handler) Route
        +delete(string path, callable|array handler) Route
        +group(string prefix, array middlewares, callable routes) void
        +match(string method, string path) RouteMatch
        +routes() array
    }
    class Route {
        <<immutable>>
        +string method
        +string pattern
        +array middlewares
        +middleware(string class) Route
        +rateLimit(int perMinute) Route
        +compile() string
    }
    class RouteMatch {
        <<immutable>>
        +Route route
        +array params
    }
    class ParameterType {
        <<enum>>
        INT
        ALPHA
        UUID
        SLUG
        +regex() string
        +cast(string raw) int|string
    }
    class RoutingHandler {
        +handle(Request request) Response
    }
    class ControllerInvoker {
        +handle(Request request) Response
    }
    class RouteNotFoundException
    class MethodNotAllowedException {
        +array allowedMethods
    }

    Kernel ..|> RequestHandlerInterface
    RoutingHandler ..|> RequestHandlerInterface
    ControllerInvoker ..|> RequestHandlerInterface
    JsonResponse --|> Response
    EmptyResponse --|> Response
    Request ..> InteractsWithHeaders : utilise
    Response ..> InteractsWithHeaders : utilise
    Kernel --> DeferredTaskQueue
    RoutingHandler --> Router
    Router --> Route
    Router ..> RouteMatch : produit
    Route --> ParameterType
    RouteNotFoundException --|> HttpException
    MethodNotAllowedException --|> HttpException
    Router ..> RouteNotFoundException : lève
    Router ..> MethodNotAllowedException : lève
```

`HttpException` est la **seule** exception que l'application lève pour un refus. Elle porte le statut HTTP, le code stable (`errorCode`) et les `details` du format d'erreur unique. Des fabriques nommées rendent l'intention lisible : `HttpException::conflict('STALE_VERSION', …)`.

### 4.2 Middlewares

```mermaid
classDiagram
    class MiddlewareInterface {
        <<interface>>
        +process(Request request, RequestHandlerInterface next) Response
    }
    class RequestHandlerInterface {
        <<interface>>
        +handle(Request request) Response
    }
    class Pipeline {
        -array middlewares
        -RequestHandlerInterface last
        +through(array middlewares) Pipeline
        +then(RequestHandlerInterface last) Pipeline
        +handle(Request request) Response
    }
    class CorsMiddleware {
        -array allowedOrigins
    }
    class ErrorHandlerMiddleware
    class JsonBodyMiddleware
    class AuthMiddleware
    class ApiKeyMiddleware {
        -string headerName
        -string expectedKey
    }
    class RateLimitMiddleware {
        -int limit
        -int windowSeconds
    }
    class ETagMiddleware
    class TokenVerifierInterface {
        <<interface>>
        +verify(string token) IdentityInterface|null
    }
    class IdentityInterface {
        <<interface>>
        +identifier() string
    }
    class RateLimiterInterface {
        <<interface>>
        +hit(string key, int limit, int windowSeconds) RateLimitResult
    }
    class SlidingWindowRateLimiter
    class RateLimitResult {
        <<immutable>>
        +bool allowed
        +int remaining
        +int retryAfter
    }
    class ExceptionHandlerInterface {
        <<interface>>
        +render(Throwable error, Request request) Response
    }
    class JsonExceptionHandler {
        -bool debug
    }

    Pipeline ..|> RequestHandlerInterface
    Pipeline --> MiddlewareInterface
    CorsMiddleware ..|> MiddlewareInterface
    ErrorHandlerMiddleware ..|> MiddlewareInterface
    JsonBodyMiddleware ..|> MiddlewareInterface
    AuthMiddleware ..|> MiddlewareInterface
    ApiKeyMiddleware ..|> MiddlewareInterface
    RateLimitMiddleware ..|> MiddlewareInterface
    ETagMiddleware ..|> MiddlewareInterface
    ErrorHandlerMiddleware --> ExceptionHandlerInterface
    JsonExceptionHandler ..|> ExceptionHandlerInterface
    AuthMiddleware --> TokenVerifierInterface
    TokenVerifierInterface ..> IdentityInterface : renvoie
    RateLimitMiddleware --> RateLimiterInterface
    SlidingWindowRateLimiter ..|> RateLimiterInterface
    RateLimiterInterface ..> RateLimitResult : renvoie
```

- **`AuthMiddleware`** :
  - lit `Authorization: Bearer <jeton>` et appelle `TokenVerifierInterface::verify()` ;
  - attache l'identité à la requête (attribut `identity`), ou lève 401 `UNAUTHENTICATED` ;
  - **ne sait pas** comment un jeton est stocké : c'est l'application qui implémente le vérificateur, avec la table `auth_tokens`.
- **`ApiKeyMiddleware`** compare la clé en temps constant (`hash_equals`). Il répond 401 si la clé manque, et 403 `FORBIDDEN` si un jeton Bearer est présenté à sa place.
- **`RateLimitMiddleware`** applique `RATE_LIMIT_PER_MINUTE` (120), sauf si la route fixe sa propre limite avec `rateLimit()` (connexion et inscription : 10).
- **`SlidingWindowRateLimiter`** compte les requêtes de la dernière minute dans la table technique `nyx_rate_limits`, dans une fenêtre glissante. La clé enregistrée est une **empreinte HMAC** de l'IP ou de l'identité (clé `APP_SECRET`), jamais l'IP en clair. Les lignes sont supprimées dès qu'elles sortent de la fenêtre (registre RGPD, T8). Les requêtes passent par `Connection` (depuis S2-02), dans une transaction protégée sous PostgreSQL par un verrou consultatif par clé.
- **`ETagMiddleware`** ne s'applique qu'aux réponses 200 des `GET`. Il calcule l'empreinte du corps (`sha1`) et répond `304` si elle est égale à `If-None-Match`.

### 4.3 Conteneur, configuration et services transverses

```mermaid
classDiagram
    class ContainerInterface {
        <<interface>>
        +get(string id) mixed
        +has(string id) bool
    }
    class Container {
        -array bindings
        -array instances
        -array resolving
        +bind(string abstract, string concrete) void
        +singleton(string abstract, Closure|string|null concrete) void
        +factory(string abstract, Closure factory) void
        +instance(string abstract, object instance) void
        +get(string id) mixed
        +has(string id) bool
        -build(string class) object
    }
    class ContainerException
    class CircularDependencyException {
        +array chain
    }
    class Config {
        -array values
        +fromEnvironment(array env)$ Config
        +string(string key) string
        +int(string key) int
        +bool(string key) bool
    }
    class DotEnvLoader {
        +load(string path) array
    }
    class ClockInterface {
        <<interface>>
        +now() DateTimeImmutable
    }
    class SystemClock
    class FrozenClock {
        +advance(string interval) void
    }
    class LoggerInterface {
        <<interface>>
        +error(string message, array context) void
        +info(string message, array context) void
    }
    class StreamLogger
    class Uuid {
        +v4()$ string
        +isValid(string value)$ bool
    }

    Container ..|> ContainerInterface
    CircularDependencyException --|> ContainerException
    Container ..> ContainerException : lève
    Config ..> DotEnvLoader : utilise
    SystemClock ..|> ClockInterface
    FrozenClock ..|> ClockInterface
    StreamLogger ..|> LoggerInterface
```

- **Autowiring** : `Container::build()` lit le constructeur avec `ReflectionClass`, puis résout chaque paramètre **par son type**, récursivement :
  - un type **interface** est remplacé par l'implémentation liée avec `bind()` ;
  - un paramètre **scalaire** sans valeur par défaut exige une fabrique (`factory()`), sinon une `ContainerException` explique quel paramètre manque.
- **Dépendance circulaire** : la pile `resolving` contient les classes en cours de construction. Si une classe y est déjà, on lève une `CircularDependencyException` qui affiche **la chaîne complète** (`A → B → C → A`).
- **`Config`** est un **Singleton géré par le conteneur** (`singleton(Config::class, …)`) et non un `getInstance()` statique. Il y a une seule instance par requête, comme un Singleton classique, mais un test peut en injecter une autre. Seule la fabrique `fromEnvironment()` est statique.
- **`ClockInterface`** : le minuteur de 30 s, l'expiration des jetons et la limite de débit dépendent de l'heure. `FrozenClock` rend ces tests **reproductibles**.
- **`StreamLogger`** écrit sur `php://stderr` au format JSON. Ces lignes deviennent les journaux Docker (`docker compose logs php`), sans fichier à gérer.

### 4.4 Validation et événements

```mermaid
classDiagram
    class Validator {
        -RuleFactory rules
        +validate(array data, array spec) array
    }
    class RuleFactory {
        +create(string spec) RuleInterface
        +register(string name, Closure factory) void
    }
    class RuleInterface {
        <<interface>>
        +name() string
        +passes(mixed value) bool
    }
    class RequiredRule
    class StringRule
    class MinLengthRule
    class MaxLengthRule
    class EmailRule
    class PatternRule
    class InRule
    class IntegerBetweenRule
    class UuidRule
    class ValidationException {
        +array fields
    }
    class EventDispatcherInterface {
        <<interface>>
        +dispatch(object event) object
    }
    class EventDispatcher {
        -array listeners
        +listen(string eventClass, callable|string listener) void
        +dispatch(object event) object
    }

    Validator --> RuleFactory
    RuleFactory ..> RuleInterface : crée
    RequiredRule ..|> RuleInterface
    StringRule ..|> RuleInterface
    MinLengthRule ..|> RuleInterface
    MaxLengthRule ..|> RuleInterface
    EmailRule ..|> RuleInterface
    PatternRule ..|> RuleInterface
    InRule ..|> RuleInterface
    IntegerBetweenRule ..|> RuleInterface
    UuidRule ..|> RuleInterface
    Validator ..> ValidationException : lève
    EventDispatcher ..|> EventDispatcherInterface
```

**Validation.**
- **Décrire les règles.** Elles s'écrivent sous forme de texte : `['nickname' => ['required', 'string', 'min_length:3', 'max_length:20', 'pattern:/^[A-Za-z0-9_-]+$/']]`. `RuleFactory` transforme chaque texte en objet règle.
- **Erreurs.** Le validateur passe sur **tous** les champs avant de répondre, puis lève une `ValidationException` qui hérite de `HttpException` (422 `VALIDATION_FAILED`). Son `details.fields` contient les règles en échec par champ, comme le prévoit le contrat.
- **Extension.** L'application peut ajouter ses propres règles avec `RuleFactory::register()` sans modifier le framework.

**Événements.**
- Un écouteur est soit une fonction, soit un nom de classe ; dans ce cas, le conteneur crée la classe au moment de l'appel.
- **Délai à respecter** : l'application déclenche ses événements **après** le `COMMIT`, avec `Connection::afterCommit()` (§ 4.5). Un écouteur lent (webhook) confie son travail à `DeferredTaskQueue`.

### 4.5 Accès aux données

```mermaid
classDiagram
    class Connection {
        -PDO pdo
        -int depth
        +fromConfig(Config config)$ Connection
        +select(string sql, array params) array
        +selectOne(string sql, array params) array|null
        +execute(string sql, array params) int
        +transaction(Closure work, int lockTimeoutMs) mixed
        +afterCommit(callable callback) void
        +table(string name) QueryBuilder
    }
    class QueryBuilder {
        +select(string columns) QueryBuilder
        +where(string column, string operator, mixed value) QueryBuilder
        +whereIn(string column, array values) QueryBuilder
        +join(string table, string first, string operator, string second) QueryBuilder
        +orderBy(string column, string direction) QueryBuilder
        +limit(int limit) QueryBuilder
        +offset(int offset) QueryBuilder
        +forUpdate() QueryBuilder
        +get() array
        +first() array|null
        +count() int
        +insert(array values) string
        +update(array values) int
        +delete() int
        +toSql() array
    }
    class Repository {
        <<abstract>>
        #Connection db
        #HydratorInterface hydrator
        #table()* string
        #entityClass()* string
        +find(int|string id) object|null
        +findBy(array criteria) array
        +paginate(QueryBuilder query, int page, int pageSize) Page
        #query() QueryBuilder
    }
    class HydratorInterface {
        <<interface>>
        +hydrate(string class, array row) object
        +extract(object entity) array
    }
    class ReflectionHydrator
    class Page {
        <<immutable>>
        +array items
        +int page
        +int pageSize
        +int totalItems
        +toArray() array
    }
    class QueryException {
        +string sqlState
    }
    class LockTimeoutException
    class UniqueViolationException {
        +string constraint
    }
    class Migrator {
        +migrate() array
        +status() array
    }

    Connection ..> QueryBuilder : crée
    QueryBuilder --> Connection
    Repository --> Connection
    Repository --> HydratorInterface
    Repository ..> Page : renvoie
    ReflectionHydrator ..|> HydratorInterface
    LockTimeoutException --|> QueryException
    UniqueViolationException --|> QueryException
    Connection ..> QueryException : lève
    Migrator --> Connection
```

**Requêtes préparées seulement.**
- `Connection` règle PDO en mode exceptions et désactive l'émulation des requêtes préparées (`ATTR_EMULATE_PREPARES = false`).
- Elle n'offre **aucune** méthode qui exécute du SQL sans paramètres liés.
- **Ce qui ne peut pas être lié** (noms de tables et de colonnes, opérateurs, sens du tri) est vérifié par le `QueryBuilder` :
  - les noms suivent l'expression `^[a-z_][a-z0-9_.]*$` ;
  - les opérateurs viennent d'une liste blanche (`=`, `<>`, `<`, `>`, `<=`, `>=`, `LIKE`, `IN`) ;
  - le sens du tri vaut `ASC` ou `DESC`.

**Transactions imbriquées.**
- La première ouverture de `transaction()` fait `BEGIN`. Une ouverture à l'intérieur d'une autre fait `SAVEPOINT nyx_n`.
- Une exception annule seulement le niveau en cours (`ROLLBACK TO SAVEPOINT`), puis remonte.
- `lockTimeoutMs` exécute `SET LOCAL lock_timeout` (2 s pour une partie, voir concurrence.md).

**Erreurs traduites.** `Connection` lit le code SQLSTATE de l'erreur PostgreSQL et lève une exception **générique** :
- `55P03` donne `LockTimeoutException` ;
- `23505` donne `UniqueViolationException`.

L'application traduit ensuite ces exceptions en codes métier : `GAME_BUSY` pour la première, `VALUE_TAKEN` ou `ALREADY_REPORTED` pour la seconde.

**`afterCommit()`.** Les fonctions enregistrées ne s'exécutent qu'après le `COMMIT` le plus extérieur. Elles sont abandonnées en cas de `ROLLBACK`. C'est la garantie « événements après COMMIT » de concurrence.md, étape ⑦.

**`ReflectionHydrator`.** Il convertit une ligne SQL en objet typé, en passant par le constructeur :
- les colonnes `snake_case` deviennent des paramètres `camelCase` ;
- `timestamptz` donne `DateTimeImmutable` ;
- `jsonb` donne `array` ;
- `boolean` donne `bool`.

**`Migrator`.** Il applique, dans l'ordre de leur nom :
- d'abord les fichiers SQL du framework (`frameworks/nyx-php/migrations`) ;
- puis ceux de l'application (`apps/ludo/api/migrations`).

Il trace chaque fichier dans `nyx_migrations` et exécute chacun dans une transaction : un fichier en erreur n'est jamais appliqué à moitié.

### 4.6 Console, tests et appels sortants

```mermaid
classDiagram
    class ConsoleApplication {
        -array commands
        +register(CommandInterface command) void
        +run(array argv) int
    }
    class CommandInterface {
        <<interface>>
        +name() string
        +description() string
        +execute(ConsoleInput input, ConsoleOutput output) int
    }
    class ConsoleInput {
        +argument(int index) string|null
        +option(string name) string|bool|null
    }
    class ConsoleOutput {
        +writeln(string line) void
        +error(string line) void
        +table(array headers, array rows) void
    }
    class MigrateCommand
    class SeedCommand
    class RoutesListCommand
    class TestCommand
    class SeederInterface {
        <<interface>>
        +run(Connection db) void
    }
    class TestCase {
        <<abstract>>
        #setUp() void
        #tearDown() void
    }
    class Assertions {
        <<trait>>
        +assertSame(mixed expected, mixed actual) void
        +assertTrue(bool value) void
        +assertThrows(string class, Closure code) void
    }
    class TestRunner {
        +discover(string directory) array
        +run(array testClasses) TestReport
    }
    class TestReport {
        +int passed
        +int failed
        +array failures
    }
    class AssertionFailedError
    class HttpClientInterface {
        <<interface>>
        +send(string method, string url, array headers, string body, int timeoutSeconds) HttpClientResponse
    }
    class CurlHttpClient
    class HttpClientResponse {
        <<immutable>>
        +int status
        +string body
        +int durationMs
    }
    class HmacSigner {
        -string secret
        +sign(string timestamp, string body) string
        +verify(string timestamp, string body, string signature, int toleranceSeconds) bool
    }

    MigrateCommand ..|> CommandInterface
    SeedCommand ..|> CommandInterface
    RoutesListCommand ..|> CommandInterface
    TestCommand ..|> CommandInterface
    ConsoleApplication --> CommandInterface
    SeedCommand --> SeederInterface
    TestCommand --> TestRunner
    TestCase ..> Assertions : utilise
    TestRunner ..> TestCase : exécute
    TestRunner ..> TestReport : produit
    Assertions ..> AssertionFailedError : lève
    CurlHttpClient ..|> HttpClientInterface
    HttpClientInterface ..> HttpClientResponse : renvoie
```

- **Commandes fournies** (exigence « CLI ≥ 3 commandes ») : `migrate`, `seed`, `routes:list`, `test`.
- **Commandes de l'application.** L'application en ajoute avec `register()`, sans toucher au framework :
  - `purge` : durées du registre RGPD ;
  - `rooms:expire` : salles inactives depuis 30 min ;
  - `timers:tick` : minuteurs expirés.
- **`TestRunner`.** Il trouve les classes `*Test` qui héritent de `TestCase` et exécute leurs méthodes `test…`. Il renvoie un code de sortie différent de 0 en cas d'échec, pour que la CI échoue. Aucune bibliothèque de test n'est utilisée.
- **`CurlHttpClient`** est le seul point de sortie réseau de PHP : webhooks vers n8n et API Claude. Son délai est obligatoire (5 s pour l'IA). Une coupure réseau ou un délai dépassé lève une exception que l'appelant traduit en repli : verdict « à examiner » ou nouvel essai du webhook.
- **`HmacSigner`** produit `sha256=<hex>` sur `"<timestamp>.<corps>"`. La même classe sert à vérifier une signature dans les tests, ce qui documente le calcul que n8n refait.

## 5. Patrons de conception

L'exigence est de 4 patrons au minimum. En voici 12 (Command ajouté en S1-08), chacun **nommé et situé**. Dans le code, chaque classe concernée portera l'annotation `/** @pattern Nom */` (CLAUDE.md § 6).

| Patron | Où | Problème résolu | Alternative écartée |
|---|---|---|---|
| **Front Controller** | `public/index.php` + `Kernel` | Un seul endroit pour la sécurité, les erreurs et la configuration, quelle que soit l'adresse | Un fichier PHP par adresse : contrôles dupliqués, faciles à oublier |
| **Chain of Responsibility** | `Pipeline` + `MiddlewareInterface` | Ajouter ou retirer une étape transversale (CORS, auth, débit, ETag) sans toucher aux contrôleurs ; chaque maillon peut couper court | Des `if` en tête de chaque contrôleur |
| **Strategy** | `RuleInterface` et ses 10 règles ; `RateLimiterInterface` ; `TokenVerifierInterface` ; `HydratorInterface` | Changer un algorithme (règle, stockage du débit, vérification du jeton) sans modifier l'appelant | Un `switch` géant sur le nom de la règle |
| **Factory** | `RuleFactory::create()`, `Request::fromGlobals()`, `Connection::fromConfig()`, `Container::factory()`, `HttpException::conflict()` | Centraliser une construction compliquée ou rendre l'intention lisible | `new` dispersés, paramètres répétés |
| **Singleton** (géré par le conteneur) | `Config`, `Connection`, `EventDispatcher` | Une seule instance partagée pendant la requête (une seule connexion PDO, donc une seule transaction) | `getInstance()` statique : état global, impossible à remplacer dans un test |
| **Observer** | `EventDispatcher` | L'application annonce « partie terminée » sans connaître les abonnés : ajouter un webhook, c'est ajouter un écouteur, sans refonte | Appeler le webhook directement depuis le code métier |
| **Repository** | `Repository` (abstraite) | Le contrôleur ne voit jamais de SQL ; une requête optimisée change à un seul endroit (S3-15) | SQL dans les contrôleurs |
| **Template Method** | `Repository` (`table()` et `entityClass()` à fournir), `TestCase` (`setUp`, `tearDown`) | Le squelette commun est écrit une fois, et seules les parties variables sont fournies | Copier-coller du code commun |
| **Builder** | `QueryBuilder` | Construire une requête pas à pas, avec des paramètres **toujours** liés | Concaténation de chaînes SQL (interdite) |
| **Adapter** | `CurlHttpClient`, `Connection` | Envelopper l'API procédurale de cURL et l'API de PDO derrière une interface simple et testable | Appeler `curl_*` et `PDO` partout |
| **Dependency Injection** | `Container` (autowiring) | Les classes reçoivent leurs dépendances ; en test, on injecte des doublures (`FrozenClock`) | Instancier ses dépendances soi-même (couplage fort, D de SOLID non respecté) |
| **Command** | `ConsoleApplication` + `CommandInterface` (S1-08) | Chaque commande est un objet (nom, description, exécution) : la console les liste et les lance sans les connaître ; l'application ajoute les siennes avec `register()` | Un `switch` sur `$argv[1]` dans un seul script |

**SOLID, en une ligne chacun :**

| Lettre | Principe | Dans nyx-php |
|---|---|---|
| **S** | Une responsabilité par classe | Chaque middleware fait une seule chose |
| **O** | Ouvert à l'extension, fermé à la modification | Nouvelles règles, commandes, écouteurs et middlewares sans modifier le framework |
| **L** | Une implémentation peut en remplacer une autre | `FrozenClock` remplace `SystemClock` |
| **I** | Interfaces petites | `TokenVerifierInterface` n'a qu'une méthode |
| **D** | Dépendre d'abstractions | Les contrôleurs dépendent d'interfaces, résolues par le conteneur |

## 6. Comment l'application se branche sur le framework

| Le framework demande… | L'application fournit… | Exemple dans `Ludo\` |
|---|---|---|
| `TokenVerifierInterface` | La vérification d'un jeton dans `auth_tokens` (SHA-256, expiration, révocation) | `Auth\DbTokenVerifier` |
| `IdentityInterface` | L'objet « compte connecté » | `Account\AuthenticatedUser` |
| `SeederInterface` | Les données de démonstration (≥ 50 joueurs, ≥ 1 000 parties) | `Seed\DemoSeeder` |
| `ExceptionHandlerInterface` (facultatif) | Rien : le gestionnaire par défaut suffit, car l'application lève des `HttpException` | — |
| Des routes | `routes/api.php` : chemins du contrat OpenAPI, groupes et middlewares | — |
| Des écouteurs d'événements | Envoi des webhooks `user.registered`, `message.reported`, `game.finished` | `Webhook\WebhookListener` |
| Des commandes CLI | `purge`, `rooms:expire`, `timers:tick` | `Console\PurgeCommand`… |
| Des migrations SQL | Les 13 tables du MLD | `migrations/0001_…sql` |

```php
<?php declare(strict_types=1);
// apps/ludo/api/routes/api.php — extrait (paramètres typés, groupes, middlewares)
use Nyx\Middleware\{AuthMiddleware, ApiKeyMiddleware, RateLimitMiddleware, ETagMiddleware};
use Nyx\Routing\Router;

$router->group('/api', [], function (Router $r) use ($config): void {
    $r->post('/auth/login', [AuthController::class, 'login'])
        ->middleware(RateLimitMiddleware::class)
        ->rateLimit($config->int('RATE_LIMIT_AUTH_PER_MINUTE'));   // 10 par minute et par IP

    $r->group('', [AuthMiddleware::class, RateLimitMiddleware::class], function (Router $r): void {
        $r->get('/games', [LobbyController::class, 'index'])->middleware(ETagMiddleware::class);
        $r->get('/games/{gameId:int}/state', [GameStateController::class, 'show']);
        $r->post('/games/{gameId:int}/actions', [GameActionController::class, 'store']);
    });

    $r->group('/admin', [RateLimitMiddleware::class, ApiKeyMiddleware::class], function (Router $r): void {
        $r->post('/messages/{messageId:int}/hide', [ModerationController::class, 'hide']);
    });
});
```

**Erreurs : qui produit quel code.** Le framework ne produit que des codes **génériques**. Tous les codes métier viennent de l'application, ce qui respecte la règle d'or.

| Produits par nyx-php (10) | Produits par l'application (29) |
|---|---|
| `INVALID_JSON`, `UNSUPPORTED_MEDIA_TYPE`, `UNAUTHENTICATED`, `FORBIDDEN`, `ROUTE_NOT_FOUND`, `METHOD_NOT_ALLOWED`, `VALIDATION_FAILED`, `RATE_LIMITED`, `INTERNAL_ERROR`, `SERVICE_UNAVAILABLE` | Tous les autres codes du [catalogue](../api/contrat-api.md#5-catalogue-des-codes-derreur) (`NOT_YOUR_TURN`, `STALE_VERSION`, `GAME_BUSY`…), levés avec `HttpException` |

## 7. Décisions et limites assumées

| Décision | Raison |
|---|---|
| **Pas d'ORM**, mais un constructeur de requêtes, un Repository et un hydrateur | Le sujet demande ces trois briques. Un ORM (relations, chargement paresseux) coûterait des semaines pour peu de gain, et les requêtes optimisées de S3-15 s'écrivent mieux en SQL explicite |
| **Routes déclarées dans un fichier**, pas par attributs PHP | Une seule liste lisible, que `routes:list` affiche, et rien à analyser par Reflection à chaque requête |
| **Les contrôleurs reçoivent la `Request`**, et les paramètres de route sont des attributs typés | Plus simple qu'une injection des paramètres par nom dans la signature ; il suffit d'un `(int) $request->attribute('gameId')` déjà converti par le routeur |
| **Pas de cache des routes ni du conteneur** | Une centaine de routes au plus : leur compilation à chaque requête coûte moins d'une milliseconde. On mesurera avant d'optimiser |
| **Tâches différées après `fastcgi_finish_request()`** plutôt qu'une file de messages | Pas de service en plus (Redis, cron de file). Limite : si le processus PHP s'arrête juste après la réponse, un webhook peut être perdu sans trace. Un envoi **raté**, lui, est dans `webhook_logs` et repris par `webhooks:retry` (S2-12) ; et le récapitulatif hebdomadaire ne dépend pas d'un webhook |
| **Limite de débit en base** (table `nyx_rate_limits`) plutôt qu'en mémoire | PHP ne garde rien entre deux requêtes, et nous n'avons pas de Redis. Coût : une écriture par requête, acceptable à l'échelle d'une démonstration |

## 8. Ce qui reste à faire au Sprint 1

| Ticket | Livre | Tests prévus (cahier S4-01) |
|---|---|---|
| S1-02 | `Http`, `Config`, `Support` (horloge, journal, UUID), noyau de `Testing` | **Livré** : 30 tests, cas PHP-KER-01 à 07 (§ 10) |
| S1-03 | `Routing` | **Livré** : 16 tests, cas PHP-ROUT-01 à 06 (§ 10.3) |
| S1-04 | `Container` | **Livré** : 10 tests, cas PHP-DI-01 à 04 (§ 10.4) |
| S1-05 | `Middleware`, `Event` | **Livré** : 25 tests, cas PHP-MW-01 à 04 (§ 10.5) ; `ApiKeyMiddleware`, `HmacSigner` et `CurlHttpClient` livrés avec S2-12 (#49, § 10.9) |
| S1-06 | `Validation` | **Livré** : 8 tests, cas PHP-VAL-01 à 04 (§ 10.6) |
| S1-07 | `Database` | **Livré** : 13 tests, cas PHP-DAL-01 à 04 (§ 10.7) ; `Migrator` avec S1-08 |
| S1-08 | `Console`, `TestCommand`, `Migrator` | **Livré** : 10 tests, cas PHP-CLI-01 à 04 (§ 10.8) |

## 9. Vérification

- **Critères du ticket** :
  - document présent : `docs/architecture/nyx-php.md` ;
  - **88 classes, interfaces, traits et énumérations** dans les diagrammes, pour 15 demandées ;
  - **11 patrons** nommés et situés, pour 4 demandés.
- **Aucune classe des diagrammes ne mentionne le jeu.** Un script extrait les 6 blocs `classDiagram` et y cherche `pawn|board|card|player|game|turn|dice|ludo` (en ignorant la casse). Résultat : **aucune occurrence**. Seul le § 6 nomme des classes de l'application (`Ludo\`), et il est hors des diagrammes.
- **Diagrammes** : les 8 blocs Mermaid sont validés par l'analyseur officiel (`mermaid.parse`).

## 10. Écarts entre la conception et le code

Ce document décrit le framework **avant** son écriture. Chaque écart constaté en codant est noté ici, dans la PR du code concerné. Les diagrammes du § 4 restent la conception d'origine.

### 10.1 Noyau HTTP (S1-02, #23)

| Conception (§ 3 et § 4) | Code livré | Raison |
|---|---|---|
| `Kernel::terminate(Request, Response)` | `Kernel::terminate()` sans paramètre | Les deux paramètres ne servaient à rien. Ils reviendront si un journal des accès en a besoin |
| `ExceptionHandlerInterface` et `JsonExceptionHandler` dans le diagramme des middlewares | Dans `Nyx\Http` | Le noyau en a besoin dès S1-02, avant les middlewares (S1-05). En S1-05, `ErrorHandlerMiddleware` utilisera le même gestionnaire, et le noyau gardera son propre `try/catch` en dernier recours |
| Aucune classe pour les erreurs fatales | **`ErrorGuard`**, installé en premier par `index.php` | Le critère du ticket « toute réponse est du JSON, **y compris les erreurs fatales** » ne peut pas être tenu par le noyau seul. Une erreur fatale (mémoire épuisée) ne lève pas d'exception : seule une fonction d'arrêt s'exécute encore |
| `Request::header()` renvoie `string` | Renvoie `?string`, avec une valeur par défaut facultative | Distinguer « en-tête absent » de « en-tête vide » |
| Corps JSON lu par `JsonBodyMiddleware` (S1-05) | `Request::decodeJsonBody()` lit et vérifie le corps (400 `INVALID_JSON`) ; le middleware de S1-05 l'appellera puis attachera le résultat avec `withParsedBody()` | Le ticket S1-02 demande la lecture du corps JSON. La vérification du `Content-Type` (415) reste à S1-05 |
| `Request::create()` absent | Ajouté | Les tests et les tests d'intégration (strategie-tests.md § 6) passent des requêtes au noyau sans serveur web |
| `HttpException` : 3 fabriques | 10 fabriques : `badRequest`, `unauthorized`, `forbidden`, `notFound`, `methodNotAllowed` (+ `Allow`), `conflict`, `unsupportedMediaType`, `unprocessable`, `tooManyRequests` (+ `Retry-After`), `serviceUnavailable` (+ `Retry-After`) ; le constructeur refuse un statut hors 4xx/5xx et un code qui n'est pas en `UPPER_SNAKE_CASE` | Le critère « exceptions HTTP typées (404, 405, 422, 401, 403, 409, 429) ». Les sous-classes `RouteNotFoundException` et `MethodNotAllowedException` du routeur (S1-03) en hériteront |
| `LoggerInterface` : `error`, `info` | `error`, `warning`, `info` ; plus `MemoryLogger` pour les tests | Une base injoignable (503) est un avertissement, pas une erreur du code |
| `Testing` livré en S1-08 | Noyau livré en S1-02 (`TestCase`, `Assertions`, `TestRunner`, `TestReport`, `AssertionFailedError`) avec `bin/run-tests.php` ; S1-08 n'ajoute que `TestCommand` | Les tickets S1-02 à S1-07 exigent tous leurs cas de test. Sans lanceur, il aurait fallu un script jetable |

**Ajouts au lanceur de tests** (par rapport à l'ADR 008) :
- le commentaire `@case PHP-KER-01` d'une méthode de test est affiché par le lanceur, ce qui relie le test au cahier de tests ;
- un test sans aucune assertion est compté comme un **échec**, car il ne prouve rien ;
- `AssertionFailedError` hérite d'`Error`, pour qu'un `catch (\Exception)` du code testé ne l'avale pas.

**Composer.** `composer.json` est à la racine du dépôt :
- l'autochargement PSR-4 couvre `Nyx\` et `Ludo\`, et `Nyx\Tests\` et `Ludo\Tests\` en développement ;
- il n'y a aucune dépendance ;
- `vendor/` n'est pas versionné. Le conteneur `php` le crée au premier démarrage ([docker.md](docker.md) § 3).

### 10.2 Cas de test livrés (S1-02)

Lancement : `docker compose exec php php /var/www/frameworks/nyx-php/bin/run-tests.php [filtre]`.

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| PHP-KER-01 | Les 7 exceptions typées (404, 405 + `Allow`, 422 + `details`, 401, 403, 409 + `details`, 429 + `Retry-After`) donnent le format d'erreur unique. Un refus 4xx n'est pas journalisé. Un code ou un statut invalide est refusé | `tests/Http/KernelTest.php` |
| PHP-KER-02 | Une exception imprévue ou une erreur du langage donne un 500 `INTERNAL_ERROR` générique : ni message, ni fichier, ni pile côté client quand `APP_DEBUG=0`, et tout est journalisé. En débogage, `details.debug` est ajouté. Un 503 garde son code et son `Retry-After` | `tests/Http/KernelTest.php` |
| PHP-KER-03 | Erreur fatale (mémoire épuisée), exception hors du noyau et avertissement de PHP donnent tous un JSON 500. La sortie partielle est effacée, et le détail ne va qu'au journal. Chaque scénario tourne dans un processus séparé | `tests/Http/ErrorGuardTest.php` |
| PHP-KER-04 | Syntaxe `.env` (commentaires, `export`, guillemets, BOM, fins de ligne Windows), erreur avec numéro de ligne, `.env.example` du dépôt lisible, `Config` typée, priorité des variables réelles | `tests/Config/ConfigTest.php` |
| PHP-KER-05 | `Request` : méthode, chemin, paramètres, en-têtes sans casse, `fromGlobals`, corps JSON ou 400, immuabilité, injection d'en-tête refusée. `Response` : JSON lisible, UTF-8 invalide refusé, 204 et 304 | `tests/Http/RequestTest.php`, `ResponseTest.php` |
| PHP-KER-06 | Les tâches différées s'exécutent après `terminate()`, dans l'ordre. Une tâche en échec est journalisée sans bloquer les suivantes | `tests/Http/KernelTest.php` |
| PHP-KER-07 | UUID v4 bien formés et uniques, horloge figée, journal JSON d'une ligne par événement | `tests/Support/SupportTest.php` |

Résultat : **30 tests, 356 assertions, 0 échec**.

Contre-épreuve : deux défauts ont été introduits volontairement, puis retirés :
- le message de l'exception renvoyé au client ;
- la sortie partielle non effacée.

Le lanceur a signalé 3 échecs et renvoyé le code de sortie 1.

### 10.3 Routeur (S1-03, #24)

| Conception (§ 4.1) | Code livré | Raison |
|---|---|---|
| `get`, `post`, `patch`, `delete` ; contrôleur `callable\|array` | `put` en plus ; contrôleur = `\Closure` ou `[Classe::class, 'méthode']` | Le ticket demande PUT. Une chaîne appelable (`'strlen'`) ne décrit pas un contrôleur ; une `Closure` se vérifie par le typage |
| `Route` `<<immutable>>` | Méthode, chemin et contrôleur en `readonly` ; `middleware()` et `rateLimit()` complètent la route et la renvoient | Avec une route vraiment immuable, `$r->post(…)->rateLimit(10)` produirait une copie que le routeur ne connaît pas |
| `Route::compile()` public | Compilation privée, faite **dès la déclaration** ; `matchPath()`, `parameters()`, `describe()`, `describeHandler()` publics | Une faute dans un chemin se voit au démarrage, pas à la première requête. Les méthodes publiques servent au routeur et à `routes:list` |
| `ParameterType::cast(): int\|string` | `cast(): int\|string\|null`, `null` voulant dire « refusé » | Un entier de 19 chiffres peut dépasser `PHP_INT_MAX` : `(int)` le tronquerait sans rien dire. Refusé, il donne un 404 |
| `ControllerInvoker` relié au `Container` | `ControllerInvoker` reçoit une fonction de résolution `(classe) => objet`, par défaut `new` | Le conteneur n'arrive qu'en S1-04. D'ici là, `index.php` contient une petite fabrique provisoire |
| Middlewares de route exécutés après le routage | Le routeur les **rassemble** (groupes du plus large au plus proche, puis la route, sans doublon) et les expose dans `RouteMatch`. Ils ne s'exécutent pas encore | Le pipeline arrive en S1-05. Seule `/api/health` existe, et elle n'a pas de middleware |
| — | `RouteMatch::ATTRIBUTE` (`_route`) : la correspondance complète est attachée à la requête, en plus de chaque paramètre | Les middlewares de route (S1-05) y liront leur liste et la limite de débit. Un nom de paramètre commence par une lettre : aucun conflit avec `_route` |

**Règles de routage retenues** (déduites, à valider) :
- **Paramètre toujours typé.** `{itemId}` seul est refusé au démarrage : le contrôleur reçoit toujours une valeur déjà vérifiée.
- **Les 4 types.**
  - `int` : entier positif ou nul, sans zéro initial (`042` refusé), au plus `PHP_INT_MAX`. Les identifiants du contrat commencent à 1 ; le 0 sera refusé par l'application (404 métier).
  - `alpha` : lettres ASCII.
  - `uuid` : forme 8-4-4-4-12, rendu en minuscules.
  - `slug` : minuscules et chiffres, séparés par un seul tiret.
- **Chemin exact.** Pas de barre finale tolérée (`/api/health/` → 404) et casse respectée (`/api/HEALTH` → 404) : une seule écriture par adresse.
- **Première route déclarée gagne.** Aucune priorité cachée : l'ordre de `routes/api.php` fait foi.
- **405 seulement pour un chemin valide.** `PUT /api/items/abc` donne 404, pas 405 : l'adresse n'existe pour aucune méthode.
- **HEAD et OPTIONS ne sont pas implicites** : ils reçoivent un 405 avec `Allow`. Le client du jeu n'envoie que GET, POST, PUT, PATCH et DELETE ; les requêtes `OPTIONS` de pré-vérification seront traitées par `CorsMiddleware`, avant le routeur (S1-05).
- **Route en double refusée** au démarrage, avec la méthode et le chemin dans le message.

**Application.**
- [routes/api.php](../../apps/ludo/api/routes/api.php) renvoie une fonction `(Router): void` : pas de variable implicite, et le fichier se teste seul.
- `Ludo\Health\HealthHandler` devient `HealthController::show()` : le routeur se charge désormais des 404 et 405.

**Cas de test livrés (S1-03).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| PHP-ROUT-01 | Les 5 méthodes se déclarent et se distinguent sur un même chemin ; chemin exact ; méthode lue sans casse ; première route déclarée gagnante. De bout en bout, le contrôleur `[classe, méthode]` est créé par la fonction de résolution et reçoit les paramètres convertis | `tests/Routing/RouterTest.php`, `RoutingHandlerTest.php` |
| PHP-ROUT-02 | Conversion des 4 types (`42` devient l'entier 42, UUID en minuscules, plusieurs paramètres) ; 19 valeurs mal formées donnent 404, dont `042`, `-1` et un entier qui dépasse `PHP_INT_MAX` ; paramètre sans type, type inconnu, nom en double ou invalide refusés à la déclaration | `tests/Routing/RouterTest.php` |
| PHP-ROUT-03 | Groupes imbriqués : préfixes concaténés, middlewares cumulés sans doublon, état rétabli en sortie de groupe, même après une exception ; limite de débit par route | `tests/Routing/RouterTest.php` |
| PHP-ROUT-04 | Chemin inconnu : `RouteNotFoundException` (une `HttpException` 404 `ROUTE_NOT_FOUND`) ; par le noyau, erreur JSON sans contrôleur appelé ni journalisation | `RouterTest.php`, `RoutingHandlerTest.php` |
| PHP-ROUT-05 | Méthode non prévue : 405 `METHOD_NOT_ALLOWED`, `Allow` dans l'ordre de déclaration et sans doublon, HEAD compris ; identifiant mal formé : 404 et non 405 ; par le noyau, en-tête `Allow` présent | `RouterTest.php`, `RoutingHandlerTest.php` |
| PHP-ROUT-06 | Liste des routes pour `routes:list` (méthode, chemin complet, paramètres, middlewares, contrôleur) ; déclarations incohérentes refusées ; erreurs de câblage (méthode absente, mauvais objet, valeur qui n'est pas une `Response`) : 500 générique journalisé | `RouterTest.php`, `RoutingHandlerTest.php` |

Résultat : **46 tests (30 + 16), 491 assertions, 0 échec**.

Contre-épreuve : trois défauts introduits l'un après l'autre, puis retirés :
- conversion par `(int)`, qui tronque un entier trop grand ;
- préfixe non rétabli en sortie de groupe ;
- 404 au lieu de 405.

Le lanceur a signalé 4 échecs au total (un, un, puis deux) et renvoyé chaque fois le code de sortie 1.

### 10.4 Conteneur d'injection (S1-04, #25)

| Conception (§ 4.3) | Code livré | Raison |
|---|---|---|
| `ContainerInterface::get(): mixed` | `get(): object` | Le conteneur ne range que des objets. Les valeurs scalaires (clé, durée) se lisent dans `Config` : une seule source pour la configuration |
| `ContainerException`, `CircularDependencyException` | + `NotFoundException` (identifiant inconnu), comme dans PSR-11 ; `ContainerException` hérite de `LogicException` | Distinguer « je ne connais pas » de « je n'arrive pas à construire ». Une erreur de câblage est une erreur du code : 500 générique, détail au journal |
| `singleton(abstract, Closure\|string\|null)`, `factory(abstract, Closure)` | Identique ; la fabrique reçoit le conteneur (`ContainerInterface`) | Une fabrique doit pouvoir demander d'autres services |
| — | Le conteneur s'enregistre lui-même sous `ContainerInterface` et `Container` | Pour les fabriques et pour `ControllerInvoker` |
| — | `bind()` et `singleton()` vérifient que la classe existe et implémente l'interface ; le résultat d'une fabrique est vérifié au `get()` | L'erreur apparaît au câblage, pas loin de sa cause |

**Règles de résolution retenues** (déduites, à valider) :
- **Rien n'est partagé sans le demander.** Une classe construite par autowiring donne un objet neuf à chaque `get()`. Ce qui doit être unique (`Config`, journal, horloge, connexion PDO en S1-07) est déclaré avec `singleton()` ou `instance()`.
- **Ordre pour un paramètre** :
  1. un type classe ou interface que le conteneur sait fournir ;
  2. sinon la valeur par défaut ;
  3. sinon une erreur.

  **Jamais de `null` implicite** : un `?Interface $x` sans valeur par défaut et sans liaison est une erreur. Le conteneur passe avant la valeur par défaut : `?NotifierInterface $n = null` reçoit l'implémentation dès qu'elle est liée.
- **Type union, paramètre sans type ou scalaire** : seulement la valeur par défaut ; sinon il faut une fabrique (`factory()`).
- **Une nouvelle déclaration remplace la précédente**, y compris l'objet déjà partagé.
- **Paramètre variadique** : laissé vide.
- **Aucun cache de la Reflection** (§ 7) : une dizaine de classes par requête.

**Application.**
- [config/services.php](../../apps/ludo/api/config/services.php) renvoie une fonction `(Container): void`, comme `routes/api.php`. Il ne déclare que ce que l'autowiring ne peut pas deviner : interface → implémentation, objets partagés, paramètre scalaire (`APP_DEBUG` pour `JsonExceptionHandler`). Les contrôleurs n'y figurent pas.
- `index.php` enregistre `Config` et le journal (créés avant, pour le filet d'erreurs), charge `services.php` puis demande le `Kernel` au conteneur. La fabrique provisoire de S1-03 a disparu.
- La chaîne `Kernel → RoutingHandler → ControllerInvoker` est écrite dans une fabrique : les deux gestionnaires attendent un `RequestHandlerInterface`, et le lier à l'un d'eux formerait un cycle (`RoutingHandler` → `RequestHandlerInterface` → `RoutingHandler`), que le conteneur refuserait.

**Cas de test livrés (S1-04).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| PHP-DI-01 | Un contrôleur est construit sans configuration avec toute sa chaîne (contrôleur → service → dépôt → horloge liée) ; valeurs par défaut des scalaires ; classe sans constructeur ; variadique ; objets non partagés par défaut ; dépendance facultative ; branché sur le routeur, le contrôleur d'une route est créé par le conteneur | `tests/Container/ContainerTest.php` |
| PHP-DI-02 | `bind` (interface remplacée partout, nouvelle liaison, liaison incohérente refusée) ; `singleton` paresseux et partagé (fabrique, classe liée, autowiring) ; `factory` appelée à chaque fois ; `instance` ; identifiant libre ; type rendu par une fabrique vérifié ; le conteneur se fournit lui-même | idem |
| PHP-DI-03 | Cycle détecté avec la chaîne complète : A → B → C → A, en partant du milieu, boucle sur soi-même, à travers une liaison d'interface et une fabrique de singleton ; exception d'un constructeur transmise telle quelle ; conteneur utilisable après une erreur | idem |
| PHP-DI-04 | Erreurs qui disent quoi faire : interface non liée et classe abstraite (`bind()`), constructeur privé, scalaire sans défaut (`factory()` et chemin `A → B`), type union ; `has()` ; `NotFoundException` | idem |

Résultat : **56 tests (46 + 10), 562 assertions, 0 échec**.

Contre-épreuve : trois défauts introduits l'un après l'autre, puis retirés :
- singletons jamais mis en cache ;
- pile de résolution non vidée après une erreur ;
- valeur par défaut préférée au conteneur.

Le lanceur a signalé 1, 6, puis 1 échec, avec le code de sortie 1 à chaque fois.

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :
- premier démarrage sans erreur ;
- script de vérification : aucun échec ;
- 200, 404, 405 avec `Allow: GET`, 503 base arrêtée.

Une liaison retirée volontairement de `services.php` donne :
- côté client, un 500 générique ;
- dans le journal, « Paramètre $database de Ludo\Health\HealthController::__construct() : Ludo\Health\DatabaseProbeInterface n'est liée à aucune implémentation : bind() ou singleton() ».

### 10.5 Middlewares et événements (S1-05, #26)

| Conception (§ 4.2 et § 4.4) | Code livré | Raison |
|---|---|---|
| `Pipeline::through()->then()` | `new Pipeline(middlewares, dernier gestionnaire)`. Chaque middleware reçoit comme suite une **copie** du pipeline avancée d'un cran | Le pipeline ne change jamais : il sert à toutes les requêtes, sans état partagé |
| Middlewares de route exécutés après le routage | `RoutingHandler` les crée par une fonction de résolution (le conteneur), seulement pour la route trouvée, et les place dans un `Pipeline` devant `ControllerInvoker` | Un 404 ne crée aucun middleware ; une classe inconnue ou qui n'est pas un middleware donne un 500 journalisé |
| `RateLimiterInterface::hit(key, limit, windowSeconds)` | `hit(key, limit)` ; la fenêtre (60 s) est fixée dans le constructeur du limiteur | Toutes les limites du contrat sont « par minute ». Une fenêtre unique permet de purger d'un coup les lignes de toutes les clés (registre RGPD, T8) |
| `RateLimitMiddleware` : `limit`, `windowSeconds` | `perMinute` (120 par défaut). Une route avec `rateLimit()` a **son propre compteur** | La connexion (10 par minute) ne doit pas consommer le compteur général, ni l'inverse |
| `nyx_rate_limits` : empreinte et horodatage | `key_hash CHAR(64)`, `hit_at_ms BIGINT` (millisecondes), deux index, **sans clé primaire** | SQL portable : le même scénario tourne sur SQLite (partout) et sur PostgreSQL (dans le conteneur). C'est un journal que l'on compte et que l'on purge ; aucune ligne n'est désignée |
| — | Verrou consultatif PostgreSQL par clé (`pg_advisory_xact_lock`) dans la transaction du limiteur | Sans verrou, deux requêtes simultanées pourraient compter 119 et passer toutes les deux |
| `listen(string, callable\|string)` | `listen(type, Closure\|classe, priorité = 0)`. Le type est une classe ou une interface, comparé par `instanceof` | Critère « écouteurs prioritaires ». Une `Closure` se vérifie par le typage, comme le contrôleur (S1-03) |
| — | `StoppableEventInterface` | Idée de PSR-14 : un écouteur prioritaire (la modération) peut arrêter l'envoi |
| `HttpException::tooManyRequests()` : en-tête seul | + `details.retryAfter` | Exigé par la réponse `RateLimited` du contrat |
| — | `TestCase::markSkipped()` et statut « IGNORÉ » du lanceur | Le test PostgreSQL du limiteur ne peut pas tourner hors du conteneur. Il est ignoré et le dit, au lieu de réussir à tort |
| `ApiKeyMiddleware`, `HmacSigner`, `CurlHttpClient` en S1-05 (§ 8) | **Reportés à S2-12** (#49, webhooks et routes d'administration) | Personne ne les utilise avant #49. Écrits et testés avec leur vrai usage : § 10.9 |

**Règles retenues** (déduites, à valider) :
- **CORS.**
  - Seule l'origine de `APP_URL` est autorisée, normalisée en `schéma://hôte[:port]`, sans le port par défaut.
  - Pré-vérification d'une autre origine : 403 `FORBIDDEN`.
  - Requête ordinaire d'une autre origine : elle est traitée, mais sans en-tête CORS, et le navigateur en bloque la lecture.
  - Pas de `Access-Control-Allow-Credentials` : l'API s'authentifie par jeton, pas par cookie.
  - En-têtes admis : `Authorization`, `Content-Type`, `Idempotency-Key`, `If-None-Match`. En-têtes exposés : `ETag`, `Retry-After`. Durée de la pré-vérification : 600 s.
- **Corps JSON.**
  - Vérifié pour POST, PUT et PATCH, seulement si le corps n'est pas vide : un corps vide est accepté sans `Content-Type`.
  - `charset` et la casse sont tolérés, mais le type doit être exactement `application/json` (`+json` refusé).
- **Authentification.**
  - Même réponse 401 quelle que soit la cause (en-tête absent, mal formé, jeton refusé), avec `WWW-Authenticate: Bearer`.
  - Un en-tête mal formé n'est pas soumis au vérificateur.
- **Débit.**
  - Clé : l'identité si l'authentification est passée avant, sinon l'IP.
  - Un passage refusé n'est pas compté : un client qui insiste n'allonge pas son attente.
  - L'attente va jusqu'à la sortie du plus ancien passage, au moins 1 s.
  - Pas d'en-têtes `X-RateLimit-*` : le contrat n'en prévoit pas.
- **ETag.**
  - Seulement pour une réponse 200 à un GET.
  - Un `ETag` posé par le contrôleur (numéro de version) est gardé.
  - Comparaison faible (`W/` ignoré), `*` accepté.
  - Le 304 garde les en-têtes de cache, sans ceux du corps.
- **Événements.**
  - Priorité la plus haute d'abord, puis ordre d'inscription.
  - Un écouteur donné par nom de classe n'est créé qu'au premier envoi qui le concerne.
  - L'exception d'un écouteur remonte telle quelle.

**Application.**
- [config/services.php](../../apps/ludo/api/config/services.php) place `CorsMiddleware`, `ErrorHandlerMiddleware` et `JsonBodyMiddleware` devant `RoutingHandler`, dans l'ordre du § 3.3. Les middlewares de route seront créés par le conteneur.
- `EventDispatcherInterface` est partagé (`singleton`). Ses premiers écouteurs, les webhooks, sont arrivés avec S2-12.
- Le limiteur et le vérificateur de jetons ne sont **pas encore câblés** :
  - la table `nyx_rate_limits` sera créée par `migrate` (S1-08) ;
  - les jetons arrivent avec les comptes (#39).
- `/api/health` reste sans middleware de route, car le contrôle de santé de Docker l'appelle toutes les 10 s.

**Cas de test livrés (S1-05).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| PHP-MW-01 | Ordre à l'aller et au retour, court-circuit, pipeline vide et réutilisable, objet qui n'est pas un middleware refusé. **Critère du ticket** : l'ordre se règle par groupe de routes, de bout en bout (groupes du plus large au plus proche, puis la route). Middleware inconnu ou mauvais objet : 500 journalisé ; un 404 ne crée aucun middleware | `tests/Middleware/PipelineTest.php` |
| PHP-MW-02 | Corps JSON (3 méthodes, corps vide, `charset`, GET et DELETE non lus) ; 415 pour 4 types et 400 pour 3 corps ; barrière d'erreurs, dont les réponses reçoivent les en-têtes CORS ; CORS (origine normalisée, `Vary` complété, autres origines, sans `Origin`) ; pré-vérification 204 ou 403, `OPTIONS` ordinaire laissé au routeur ; ETag et 304 (liste, `*`, `W/`, ETag du contrôleur ; POST et 404 non touchés) | `tests/Middleware/RequestMiddlewaresTest.php` |
| PHP-MW-03 | Jeton Bearer valide (casse du schéma) ; 401 + `WWW-Authenticate` pour 7 en-têtes absents, mal formés ou refusés. **Critère du ticket** : 429 + `Retry-After` + `details.retryAfter`. Clé et limite selon l'identité et la route. Fenêtre glissante sur SQLite **et PostgreSQL** : borne à 60 s pile, refus non compté, empreintes HMAC seules, purge des lignes de toutes les clés | `tests/Middleware/AccessControlTest.php`, `SlidingWindowRateLimiterTest.php` |
| PHP-MW-04 | **Critère du ticket** : écouteurs prioritaires, puis ordre d'inscription. Classes filles et interfaces ; arrêt de la propagation ; écouteur-classe créé seulement à l'envoi ; exception transmise ; erreurs de câblage | `tests/Event/EventDispatcherTest.php` |

Résultat :
- hors conteneur : **81 tests (56 + 25), 80 réussis, 1 ignoré** (PostgreSQL absent), 752 assertions ;
- dans le conteneur `php` : **81 réussis, 0 ignoré**, 764 assertions.

Contre-épreuve : quatre défauts introduits l'un après l'autre, puis retirés. Le lanceur a chaque fois renvoyé le code de sortie 1.

| Défaut introduit | Échecs signalés |
|---|---|
| Dépassement ignoré (pas de 429) | 1 |
| Priorité la plus basse d'abord | 4 |
| Borne de la fenêtre exclue (`<` au lieu de `<=`) | 1 |
| Toutes les origines autorisées | 2 |

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :

| Requête | Réponse |
|---|---|
| `GET /api/health` avec `Origin` = `APP_URL` | 200, `Access-Control-Allow-Origin` et `Vary: Origin` |
| `GET /api/health` depuis une autre origine | 200, sans en-tête CORS |
| Pré-vérification autorisée / refusée | 204 avec les en-têtes CORS / 403 `FORBIDDEN` |
| `OPTIONS` sans pré-vérification | 405, `Allow: GET` |
| `POST` en `text/plain` / JSON illisible / liste JSON | 415 / 400 / 400 |
| `POST` avec un objet JSON | 405, `Allow: GET` (le corps passe, la route n'existe pas) |
| Adresse inconnue avec `Origin` = `APP_URL` | 404, avec les en-têtes CORS |

Autres vérifications :
- **Concurrence** : 20 requêtes simultanées sur une même clé, limite 10, sur PostgreSQL. Résultat : exactement **10 admises, 10 refusées, 10 lignes**, grâce au verrou consultatif.
- Script de vérification : aucun échec. Journal : 0 erreur. Projet supprimé ensuite.

### 10.6 Validation (S1-06, #27)

| Conception (§ 4.4) | Code livré | Raison |
|---|---|---|
| `RuleInterface` : `name()`, `passes()` | + `message()` : message en français, qui reprend les paramètres (« Au moins 3 caractères. ») | Critère du ticket « messages d'erreur par champ, en français » |
| `details.fields` : règles en échec par champ | `details.fields` (inchangé) **et** `details.messages` (mêmes clés, messages en français) | Le contrat donne les noms de règles, que le client traduit. Les messages s'y ajoutent sans rien casser (`details` accepte d'autres propriétés) |
| `ValidationException` avec `fields` | `fields` et `messages` en propriétés publiques, message général « Certains champs sont invalides. » (exemple du contrat) | — |
| `RuleFactory::register(name, Closure)` | Identique. Le nom doit être en `snake_case` et libre : **une règle fournie ne peut pas être remplacée**. La fabrique doit rendre une règle du même nom | Une règle du contrat ne doit pas changer de sens en silence |
| Règles écrites en texte | Texte **ou** objet `RuleInterface` dans la même liste | Une règle d'un seul usage n'a pas besoin d'être enregistrée |
| — | `RuleFactory::names()` | Liste des règles connues (tests, documentation) |

**Règles de fonctionnement retenues** (déduites, à valider) :
- **Tous les champs**, puis une seule erreur. Pour un champ, **la première règle en échec** est retenue, dans l'ordre déclaré : un entier envoyé pour un pseudonyme donne `string`, pas `string` et `min_length`.
- **Champ absent ou `null`.** Il n'est vérifié que s'il porte `required`, et seule cette erreur sort. Sinon, il est facultatif et omis du résultat.
- **`required`** refuse aussi la chaîne vide et le tableau vide. `0` et `false` sont des valeurs.
- **Résultat filtré.** Seuls les champs décrits et présents sont renvoyés : un champ en trop (`isAdmin`) est écarté, ce qui protège de l'affectation de masse.
- **Aucune transformation.** La normalisation du registre RGPD § 5 (espaces retirés, minuscules) revient à l'application, avant la validation. Le validateur renvoie les valeurs telles quelles.
- **Description fausse = erreur du code.** Une règle inconnue, un paramètre manquant ou en trop, des bornes inversées ou une expression régulière invalide lèvent une `InvalidArgumentException` (500 journalisé), même si les données sont valides : la faute se voit au premier essai.
- **Détail des règles** :
  - les longueurs se comptent en **caractères UTF-8** (« é » compte pour un) ;
  - `in` compare le texte exact (l'entier `2` correspond à `in:1,2,3`, mais « 02 », `2.0` et `true` non) ;
  - `integer_between` accepte un entier JSON ou un texte d'entier sans zéro initial ni `+` (paramètre d'adresse `?page=2`) ;
  - `pattern` garde les virgules et les deux-points de l'expression ;
  - `email` suit `FILTER_VALIDATE_EMAIL`.
- **Pas de champs imbriqués** (`params.cardId`). Le contrat n'envoie que des corps plats ; un sous-objet se valide par un second appel.

**Application.** `RuleFactory` est partagée (`singleton` dans [config/services.php](../../apps/ludo/api/config/services.php)) : une règle que l'application enregistre sert dans tous les contrôleurs. `Validator` est construit par autowiring. Aucun contrôleur ne valide encore de données : les premiers arrivent avec les comptes (#39).

**Cas de test livrés (S1-06).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| PHP-VAL-01 | **Critère du ticket** : 10 règles (au moins 8 demandées ; `boolean` ajoutée par S2-05). Pour chacune, valeurs admises et refusées, dont les mauvais types (aucune erreur PHP) | `tests/Validation/ValidatorTest.php` |
| PHP-VAL-02 | Tous les champs en une fois : 422 `VALIDATION_FAILED`, `details.fields` et `details.messages`, et par le noyau sans journalisation ; résultat filtré (champ en trop écarté, facultatif absent omis, rien de transformé) ; `required` seul pour un champ absent, `null`, vide ; première règle en échec seulement | idem |
| PHP-VAL-03 | **Critère du ticket** : règle personnalisée enregistrée (avec paramètre) ou passée en objet, avec son nom et son message dans l'erreur. Refusés : nom déjà pris (règle fournie comprise), nom mal formé, fabrique qui rend une autre règle | idem |
| PHP-VAL-04 | **Critère du ticket** : messages en français, avec les paramètres et l'accord (« 1 caractère », « 12 caractères »). 14 descriptions fausses refusées ; élément ni texte ni règle refusé ; expression avec virgule et deux-points | idem |

Résultat :
- hors conteneur : **89 tests (81 + 8), 88 réussis, 1 ignoré** (PostgreSQL absent), 915 assertions ;
- dans le conteneur `php` : **89 réussis, 0 ignoré**.

Contre-épreuve : quatre défauts introduits l'un après l'autre, puis retirés. Le troisième a d'abord **survécu** : `min_length:3` acceptait `éèà` en comptant aussi bien les caractères (3) que les octets (6). Le test refuse maintenant aussi `éé` (2 caractères, 4 octets), et le défaut est détecté.

| Défaut introduit | Échecs signalés |
|---|---|
| Arrêt au premier champ en échec | 2 |
| Champs en trop renvoyés | 1 |
| Longueur comptée en octets | 0, puis 1 après le renforcement du test |
| Règle fournie remplaçable | 1 |

**Vérifié sur un clone neuf** (`APP_DEBUG=0`). Une route d'essai, ajoutée dans le clone seulement, valide le corps à travers nginx, les middlewares et le conteneur :
- données fausses : 422 avec `fields` et `messages` pour les trois champs ;
- corps vide : 422 `required` pour les deux champs obligatoires ;
- données valides avec `isAdmin` : 200, sans `isAdmin`.

Script de vérification : aucun échec ; journal : 0 erreur. Projet supprimé ensuite.

### 10.7 Accès aux données (S1-07, #28)

| Conception (§ 4.5) | Code livré | Raison |
|---|---|---|
| `Connection::fromConfig()` | + `fromPdo(PDO)` ; **connexion paresseuse** : PDO n'est ouvert qu'à la première requête ; + `driver()`, `emulatesPrepares()`, `inTransaction()` | Les tests passent un PDO SQLite ou PostgreSQL. Une route qui ne lit pas la base n'ouvre aucune connexion |
| `transaction(work, int lockTimeoutMs)` | `lockTimeoutMs` facultatif. Il passe par `SELECT set_config('lock_timeout', ?, true)`, et non par `SET LOCAL`. PostgreSQL seulement : `LogicException` sur un autre pilote | `SET` n'accepte pas de paramètre lié ; `set_config(…, true)` fait la même chose, avec la valeur liée |
| `afterCommit()` | + les fonctions d'un niveau intérieur annulé (`ROLLBACK TO SAVEPOINT`) sont abandonnées aussi ; hors transaction, la fonction s'exécute tout de suite | Un événement ne doit jamais partir pour un travail annulé, même partiellement |
| `select(string columns)` | `select(string ...$columns)`, avec alias (`o.name as owner_name`) et `table.*` | Lisibilité des jointures |
| `where`, `whereIn`, `join` | + `whereNull()`, `whereNotNull()`, `leftJoin()`. `where(…, 'IN', [...])` renvoie à `whereIn()` | `= NULL` n'est jamais vrai en SQL : la valeur `null` est refusée dans `where()` |
| `insert(values): string` (identifiant) | `insert()` renvoie le **nombre de lignes** et accepte **plusieurs lignes** ; `insertGetId(values, column = 'id')` renvoie l'identifiant par `INSERT … RETURNING` | Certaines tables du MLD ont une clé composée, sans `id`. Les données de démonstration (S2-01) s'insèrent par lots |
| Noms `^[a-z_][a-z0-9_.]*$` | `nom` ou `table.nom` (un point au plus), toujours entre **guillemets doubles** | `a.b.c` n'a pas de sens ; un mot réservé (`user`, `order`) reste un nom |
| — | Constructeur **immuable** : chaque méthode renvoie une copie | `paginate()` compte puis lit une page avec la même requête de base |
| `findBy(criteria)` | + tri et limite ; `null` → `IS NULL`, tableau → `IN` ; `primaryKey()` à redéfinir (`id` par défaut) | Couvre les recherches simples des dépôts sans écrire de requête |
| `ReflectionHydrator` : `timestamptz`, `jsonb`, `boolean` | + `float` (`numeric` arrive en texte), énumération adossée (`BackedEnum`), `mixed`. Booléen accepté en `true`, `1`, `'t'`… (PostgreSQL, SQLite). Erreurs : `HydrationException` (nouvelle) | Les statuts du MLD deviennent des énumérations PHP. Une erreur d'hydratation est une erreur du code (500 journalisée) |
| `Page` : propriété `totalPages` | Méthode `totalPages()` (0 si aucun élément, minimum du contrat) ; `toArray(?Closure $map)` | Le total de pages se déduit : il ne peut pas être incohérent |
| `QueryException` | Message réduit à la **première ligne** de l'erreur ; exception PDO d'origine non chaînée. Doublon SQLite (`23000`, « UNIQUE constraint failed ») traduit aussi en `UniqueViolationException` | La ligne `DETAIL` de PostgreSQL contient la valeur en double (une adresse e-mail) : elle ne doit pas finir dans le journal |
| `Migrator` | Reporté à S1-08, comme prévu au § 8 | — |

**Règles de fonctionnement retenues** (déduites, à valider) :
- **`UPDATE` et `DELETE` sans condition sont refusés** (`LogicException`) : c'est presque toujours un oubli. Pour un besoin réel, il reste `Connection::execute()`. Jointure, tri, limite et verrou y sont refusés aussi, comme les conditions dans un `INSERT`.
- **`whereIn()` avec une liste vide** ne trouve aucune ligne (`WHERE 1 = 0`), au lieu d'un `IN ()` que les bases refusent.
- **Exception dans une fonction `afterCommit()`** : elle remonte, mais après le `COMMIT` (les données sont validées) ; les fonctions suivantes ne partent pas ; la connexion reste utilisable. Les envois réseau passeront par la file de tâches différées, qui isole chaque tâche.
- **Échec de l'annulation** (connexion perdue) : il est ignoré, et l'exception d'origine remonte, car c'est elle qui explique le problème. PostgreSQL annule de lui-même une transaction interrompue.
- **Hydratation stricte** :
  - une colonne absente sans valeur par défaut est une erreur ; une colonne en plus est ignorée (jointures) ;
  - `string` n'accepte que du texte : un entier n'est pas converti en silence ;
  - le message nomme la classe, le paramètre et la colonne, jamais la valeur.
- **Valeurs liées** :
  - une date est liée au format `Y-m-d H:i:s.uP`, avec son fuseau ;
  - une énumération par sa valeur ;
  - un tableau en JSON, pour les colonnes `jsonb`.

**Application.**
- [config/services.php](../../apps/ludo/api/config/services.php) : `Connection` partagée (`singleton`, `fromConfig`) et `HydratorInterface` → `ReflectionHydrator` partagé.
- La sonde de santé `PdoDatabaseProbe`, qui ouvrait sa propre connexion, devient `ConnectionDatabaseProbe` : elle passe par la connexion partagée et transforme une `QueryException` en « base injoignable ».
- `SlidingWindowRateLimiter` attendait encore un objet PDO. Il passe par `Connection` depuis S2-02, où il est câblé sur l'inscription et la connexion (CHANGELOG, « Non publié »).

**Cas de test livrés (S1-07).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| PHP-DAL-01 | **Critère du ticket « aucune valeur concaténée »** : le SQL généré ne contient que des marqueurs `?`, `LIMIT` et `OFFSET` compris. Une valeur hostile (`x'); DROP TABLE …; --`) est enregistrée et relue telle quelle. 22 constructions refusées avant tout envoi : noms, alias, opérateurs, sens du tri, bornes, `null`, objet. `UPDATE` et `DELETE` sans condition refusés | `tests/Database/QueryBuilderTest.php` |
| PHP-DAL-02 | **Critère du ticket « hydratation vers des objets typés »** : chaque type, sous les formes renvoyées par PostgreSQL et SQLite. 12 valeurs incompatibles et 5 classes non prises en charge refusées, sans la valeur dans le message. Dépôt : `find`, `findBy`, `paginate` ; format de pagination du contrat | `tests/Database/HydrationTest.php` |
| PHP-DAL-03 | **Critère du ticket « rollback automatique si exception »**, sur SQLite et sur PostgreSQL : annulation et exception d'origine ; point de sauvegarde après une vraie erreur SQL, la transaction englobante continuant ; exception intérieure non rattrapée qui annule tout ; `afterCommit()` au seul `COMMIT` extérieur, et abandonné avec son niveau | `tests/Database/TransactionTest.php` |
| PHP-DAL-04 | Traduction des erreurs : doublon (SQLite `23000`, PostgreSQL `23505` avec le nom de la contrainte et sans la valeur), table absente, connexion impossible au premier usage seulement. PostgreSQL : requêtes préparées par le serveur, types natifs relus vers l'entité. **Verrou** : une seconde connexion avec 200 ms de délai abandonne (`55P03`) ; le réglage disparaît avec la transaction | `tests/Database/ConnectionErrorsTest.php` |

Résultat :
- hors conteneur : **102 tests (89 + 13), 98 réussis, 4 ignorés** (les 3 nouveaux tests PostgreSQL et celui du limiteur) ;
- dans le conteneur `php` : **102 réussis, 0 ignoré**, 1 133 assertions.

Avant le code, les tests s'arrêtaient sur une erreur fatale : les classes `Nyx\Database\*` n'existaient pas.

Contre-épreuve : sept défauts introduits l'un après l'autre, puis retirés. Tous sont détectés.

| Défaut introduit | Échecs signalés |
|---|---|
| Valeur concaténée dans le `WHERE` | 4 |
| `COMMIT` au lieu de `ROLLBACK` sur exception | 2 |
| Pas de retour au point de sauvegarde | 2 |
| `afterCommit()` exécuté tout de suite | 2 |
| Booléen converti par `(bool)` (« f » devient vrai) | 2 |
| Ligne `DETAIL` gardée dans le message | 1 |
| `afterCommit()` d'un niveau annulé gardé | 2 |

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :
- 102 tests réussis dans le conteneur, PostgreSQL compris ;
- `GET /api/health` : 200 ; base arrêtée : 503 `SERVICE_UNAVAILABLE`, avec un avertissement au journal ; base relancée : de nouveau 200, sans redémarrer PHP ;
- script de vérification : aucun échec ; journal : 0 erreur.

Projet supprimé ensuite.

### 10.8 Console et migrations (S1-08, #29)

| Conception (§ 4.6 et § 4.5) | Code livré | Raison |
|---|---|---|
| Commandes `migrate`, `seed`, `routes:list`, `test` | + `migrate:status` : cinq commandes (au moins 3 demandées) | Voir l'état sans rien appliquer. Une commande à part se découvre mieux qu'une option |
| `ConsoleApplication::run(argv)` | `run(argv, ?ConsoleOutput)` ; `names()` ; codes de sortie **0, 1, 2** ; `list` réservé | La sortie injectée rend chaque commande testable |
| `ConsoleOutput` : `writeln`, `error`, `table` | Identique, sur deux flux passés au constructeur (`standard()` pour le processus). Texte sans couleurs | Lisible tel quel dans le journal du planificateur |
| `ConsoleInput` : `argument`, `option` | + `arguments()`, fabrique `fromTokens()`, `--` pour la fin des options | — |
| `Migrator::migrate()`, `status()` | + `migrate(?Closure $onApplied)` ; **empreinte SHA-256** de chaque fichier ; fichiers désignés « étiquette/fichier » ; table de suivi configurable ; verrou de la table sur PostgreSQL | Chaque migration est annoncée dès qu'elle est validée, même si une suivante échoue. Le framework et le jeu peuvent avoir chacun leur `0001` |
| `Migrator` exécute chaque fichier | `Connection::executeScript(sql)`, **sans paramètres** | Un fichier de migration contient plusieurs requêtes et des commentaires, ce qu'une requête préparée refuse. Seuls des fichiers versionnés y passent |
| `SeederInterface::run(Connection)` | Identique ; `SeedCommand` charge tous les jeux dans **une seule transaction** | Un chargement à moitié fait laisserait une base incohérente |
| `TestCommand` → `TestRunner` | `run-tests.php` passe aussi par `TestCommand` | Un seul lanceur, un seul format d'affichage |
| — | Patron **Command** (`ConsoleApplication`, `CommandInterface`) ajouté au § 5 | Chaque commande est un objet ; la console l'exécute sans la connaître |

**Règles de fonctionnement retenues** (déduites, à valider) :
- **Migrations vers l'avant seulement** : pas de `down`. On corrige par une nouvelle migration.
- **Migration modifiée après application** : `migrate` s'arrête **avant** d'appliquer quoi que ce soit et nomme le fichier. Les fins de ligne ne comptent pas : l'empreinte est calculée après passage de CRLF à LF.
- **Nom de fichier** : `0001_nom.sql` (4 chiffres, minuscules). Un `.sql` mal nommé arrête tout, au lieu d'être ignoré en silence ; les autres fichiers (`.gitkeep`) sont ignorés.
- **Fichier en échec** : sa transaction est annulée et le fichier nommé. Les migrations précédentes restent appliquées.
- **Commande inconnue** : une seule ligne sur la sortie d'erreur, code 2. Le planificateur lance déjà `timers:tick`, `rooms:expire` et `purge`, livrées plus tard : la liste complète des commandes remplissait son journal.
- **Exception dans une commande** : son message seul, code 1, sans trace.
- **`test` sans aucun test exécuté** (dossier vide, filtre sans correspondance) : code 1.
- **Avertissement PHP** : pendant `test`, et dans `bin/nyx` en général, il devient une exception. Une commande ne continue jamais sur un état douteux.

**Application.**
- [bin/nyx](../../apps/ludo/api/bin/nyx) : même démarrage que `index.php`, sans le noyau HTTP. Une erreur au démarrage (`.env` invalide) donne une ligne, code 1.
- [config/commands.php](../../apps/ludo/api/config/commands.php) : les cinq commandes ; `test` couvre `Nyx\Tests` et `Ludo\Tests`.
- [config/services.php](../../apps/ludo/api/config/services.php) : `Migrator` partagé, sur `frameworks/nyx-php/migrations` puis `apps/ludo/api/migrations`.
- `migrate` crée désormais `nyx_rate_limits` (migration `nyx/0001`).
- `seed` ne charge encore rien : le jeu de démonstration arrive avec S2-01.

**Cas de test livrés (S1-08).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| PHP-CLI-01 | **Critère du ticket « au moins 3 commandes »** : les 5 commandes du framework, listées par ordre alphabétique. Une commande de l'application reçoit ses arguments et options. Codes 0, 1, 2 et code propre à la commande. Noms invalides, réservés et doublons refusés | `tests/Console/ConsoleApplicationTest.php` |
| PHP-CLI-02 | **Critères « migrations idempotentes et ordonnées » et « lancer migrate deux fois sans erreur »**, sur SQLite et sur PostgreSQL : framework puis application, `0010` après `0002` ; second passage sans effet ; fichier en échec annulé en entier, précédents gardés ; migration modifiée refusée (CRLF ignoré) ; les quatre états ; sortie de `migrate` et `migrate:status`. Configuration fausse refusée | `tests/Console/MigratorTest.php` |
| PHP-CLI-03 | **Critère « bin/nyx test affiche réussis/échoués »** : une ligne par test, détail des échecs, bilan. Code 1 en cas d'échec et 0 si tout réussit. Avertissement PHP compté comme un échec ; gestionnaire d'erreurs rendu ensuite ; filtre ; aucun test exécuté → code 1 | `tests/Console/TestCommandTest.php` |
| PHP-CLI-04 | `routes:list` (table alignée, ordre de déclaration, noms courts des middlewares, débit) ; `seed` en une transaction (un échec n'en laisse rien) | `tests/Console/ConsoleApplicationTest.php` |

Résultat :
- hors conteneur : **112 tests (102 + 10), 107 réussis, 5 ignorés** (tests PostgreSQL) ;
- dans le conteneur `php` : **112 réussis, 0 ignoré**, 1 260 assertions.

Avant le code, les tests s'arrêtaient sur une erreur fatale (classes absentes). En essayant `bin/nyx` sans base configurée, deux défauts sont apparus, puis ont été corrigés :
- `routes:list` échouait, car `Connection::fromConfig()` lisait les variables `DB_*` tout de suite ;
- une erreur au démarrage sortait en trace PHP brute.

Contre-épreuve : neuf défauts introduits l'un après l'autre, puis retirés. Tous sont détectés. Deux d'entre eux (« sans transaction ») ont été refaits : la première version n'appelait plus du tout la fonction, et ne testait donc pas le bon défaut.

| Défaut introduit | Échecs signalés |
|---|---|
| Migration déjà appliquée rejouée | 1 |
| Ordre des fichiers inversé | 2 |
| Migration hors transaction | 2 |
| Fins de ligne CRLF comptées dans l'empreinte | 2 |
| Modification après application ignorée | 2 |
| `test` qui rend toujours 0 | 1 |
| Avertissement PHP non converti | 1 |
| Exception d'une commande non rattrapée | 4 |
| `seed` hors transaction | 1 |

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :
- `bin/nyx migrate` crée `nyx_migrations` et `nyx_rate_limits` ; le second `migrate` répond « Base à jour » (code 0) ;
- `migrate:status` et `routes:list` fonctionnent ;
- `bin/nyx test` : 112 réussis ;
- le planificateur écrit une ligne par commande absente, au lieu de la liste complète (corrigé pendant cette vérification) ;
- santé 200 ; script de vérification : aucun échec ; journal : 0 erreur.

Projet supprimé ensuite.

### 10.9 Clé d'API, client HTTP et signature (S2-12, #49)

| Conception (§ 4.2 et § 4.6) | Code livré | Raison |
|---|---|---|
| `ApiKeyMiddleware` avant `RateLimitMiddleware` | **Après** | Sinon les essais de clé ne seraient pas comptés. Sans jeton, le débit est compté par adresse IP |
| `ApiKeyMiddleware` | Constructeur : nom de l'en-tête, clé | Le framework ne connaît pas l'en-tête choisi par l'application |
| Secret et clé libres | **32 caractères au moins**, sinon exception | Une valeur oubliée (`change-me…`) ferme le service au lieu de l'ouvrir |
| `HttpClientInterface::send()` | Identique ; `HttpClientException` si aucune réponse. Un 4xx ou un 5xx est une réponse, pas une exception | L'appelant distingue « refusé » de « injoignable » |
| `CurlHttpClient` | Redirections non suivies, protocoles HTTP et HTTPS seulement, retours à la ligne refusés dans les en-têtes | Une réponse ne peut pas détourner l'appel vers une autre adresse |
| `HmacSigner` | Reçoit aussi une horloge | L'âge d'une signature se teste sans attendre |

**Cas de test livrés.**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| PHP-HMAC-01 | Signature vérifiable, corps ou horodatage modifié refusé, bornes de l'écart toléré, secret trop court refusé | `tests/Support/HmacSignerTest.php` |
| PHP-HTTP-01 | Envoi réel vers `php -S` : méthode, en-têtes, corps ; délai dépassé, hôte injoignable, redirection non suivie | `tests/Support/CurlHttpClientTest.php` |
| PHP-MW-05 | 401 sans clé ou avec une mauvaise, 403 avec un jeton, passage avec la bonne, clé trop courte refusée | `tests/Middleware/ApiKeyMiddlewareTest.php` |

11 tests. L'usage par l'application est couvert par `INT-HMAC-01` à `03` et `INT-ADMIN-01` à `05`.
