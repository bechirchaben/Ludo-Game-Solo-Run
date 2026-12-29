# Changelog — nyx-php

Toutes les évolutions notables de ce framework sont consignées ici.
Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versionnement : [SemVer](https://semver.org/lang/fr/).
Tags Git : `php-vX.Y.Z`.

## [Non publié]

## [0.2.0] - 2026-12-29

Fin du sprint 2 (S2-13, #50). Tag Git : `php-v0.2.0`.

### Ajouté
- **Règle de validation `boolean`** (S2-05, #42) : vrai booléen JSON seulement (`true` ou `false`), sans conversion de `"true"`, `1` ou `0`. Le composant compte 10 règles.
- **`HmacSigner`** (S2-12, #49) : signe `"<horodatage>.<corps>"` en HMAC-SHA256 et vérifie une signature (temps constant, écart d'horodatage toléré). Refuse un secret de moins de 32 caractères.
- **`HttpClientInterface`** et **`CurlHttpClient`** (S2-12, #49) : client HTTP sortant, délai obligatoire, HTTP et HTTPS seulement, redirections non suivies, retours à la ligne refusés dans les en-têtes. Une absence de réponse lève `HttpClientException`. Demande l'extension PHP `curl`.
- **`ApiKeyMiddleware`** (S2-12, #49) : protège un groupe de routes par une clé d'au moins 32 caractères, lue dans un en-tête. 401 si elle manque ou est fausse, 403 si un jeton Bearer est présenté à la place.

### Modifié
- **`SlidingWindowRateLimiter`** (S2-02, #39) : le constructeur reçoit une `Connection` au lieu d'un objet `PDO`. Les requêtes restent préparées, et la transaction devient un point de sauvegarde si l'appelant en a déjà ouvert une. Changement incompatible pour qui construisait le limiteur à la main ; aucune application publiée n'est concernée (version 0.x).

## [0.1.0] - 2026-12-27

Première version publiée, fin du sprint 1 (S1-16, #37). Tag Git : `php-v0.1.0`.

### Ajouté
- Structure initiale du dossier.
- **Noyau HTTP** (S1-02, #23) :
  - `Kernel`, qui garantit une réponse JSON même si tout ce qui suit lève une exception ;
  - `Request` immuable (`fromGlobals`, `create`, corps JSON → 400 `INVALID_JSON`) ;
  - `Response`, `JsonResponse` et `EmptyResponse` ;
  - en-têtes sans casse, avec refus des retours à la ligne ;
  - tâches différées (`DeferredTaskQueue`).
- **Gestion centralisée des erreurs** :
  - `HttpException` avec fabriques nommées : 400, 401, 403, 404, 405 + `Allow`, 409, 415, 422, 429 + `Retry-After`, 503 ;
  - `JsonExceptionHandler`, qui répond un 500 générique sans trace (détail seulement si `APP_DEBUG=1`) ;
  - `ErrorGuard` : avertissements, exceptions hors du noyau et erreurs fatales → JSON.
- **Configuration** : `DotEnvLoader` (syntaxe réduite, erreurs avec numéro de ligne) et `Config` typée (`string`, `int`, `bool`).
- **Services transverses** : `ClockInterface`, `SystemClock`, `FrozenClock`, `LoggerInterface`, `StreamLogger` (JSON sur stderr), `MemoryLogger` et `Uuid` (v4).
- **Lanceur de tests**, avancé depuis S1-08 :
  - `TestCase`, `Assertions`, `TestRunner` et `TestReport` ;
  - identifiants `@case` du cahier de tests ;
  - commande `bin/run-tests.php`.
- **Routeur** (S1-03, #24) :
  - `Router` : `get`, `post`, `put`, `patch`, `delete` et `group` (préfixe et middlewares, groupes imbriqués) ; la première route déclarée gagne ;
  - paramètres typés `{nom:int}`, `{nom:alpha}`, `{nom:uuid}`, `{nom:slug}` (`ParameterType`), convertis avant d'arriver au contrôleur ; une valeur hors type donne un 404 ;
  - déclarations vérifiées au démarrage : paramètre sans type, type inconnu, route en double, chemin ou contrôleur mal écrit ;
  - `RouteNotFoundException` (404 `ROUTE_NOT_FOUND`) et `MethodNotAllowedException` (405 + `Allow`), sous-classes de `HttpException` ;
  - `RoutingHandler` (paramètres en attributs de la requête, `RouteMatch` attaché) et `ControllerInvoker` (contrôleur créé par une fonction de résolution) ;
  - `Router::routes()` pour la future commande `routes:list` ; limite de débit par route (`rateLimit()`).
- **Conteneur d'injection** (S1-04, #25) :
  - `Container` : `bind`, `singleton` (classe, classe liée ou fabrique), `factory`, `instance` ; le conteneur se fournit lui-même (`ContainerInterface`) ;
  - autowiring récursif par `ReflectionClass` : type du paramètre, sinon valeur par défaut, sinon erreur qui dit quoi faire (`bind()` ou `factory()`) avec le chemin de résolution ;
  - dépendance circulaire détectée avec la chaîne complète (`CircularDependencyException::$chain`) ;
  - liaisons et fabriques vérifiées (sous-type, type rendu) ; `NotFoundException` pour un identifiant inconnu.
- **Middlewares et événements** (S1-05, #26) :
  - `Pipeline` et `MiddlewareInterface` (chaîne de responsabilité) ; les middlewares de route s'exécutent après le routage, dans l'ordre des groupes (du plus large au plus proche, puis la route), créés à la demande par une fonction de résolution (le conteneur) ;
  - `CorsMiddleware` (origine de `APP_URL` seulement, pré-vérification 204 ou 403), `ErrorHandlerMiddleware`, `JsonBodyMiddleware` (415 `UNSUPPORTED_MEDIA_TYPE`, 400 `INVALID_JSON`), `ETagMiddleware` (304) ;
  - `AuthMiddleware` (`Bearer`, 401 `UNAUTHENTICATED` + `WWW-Authenticate`), avec `TokenVerifierInterface` et `IdentityInterface` fournies par l'application ;
  - `RateLimitMiddleware` (429 `RATE_LIMITED` + `Retry-After`), `RateLimiterInterface`, `RateLimitResult` et `SlidingWindowRateLimiter` : fenêtre glissante en base, empreintes HMAC, purge à chaque passage, verrou consultatif PostgreSQL ; migration `migrations/0001_nyx_rate_limits.sql` ;
  - `EventDispatcher` : écouteurs prioritaires (`Closure` ou classe invocable créée à l'envoi), classes filles et interfaces, `StoppableEventInterface` ;
  - lanceur de tests : `TestCase::markSkipped()` et statut « IGNORÉ » pour un test qui exige PostgreSQL.
- **Validation** (S1-06, #27) :
  - `Validator::validate(données, description)` : tous les champs sont vérifiés, puis une seule `ValidationException` (422 `VALIDATION_FAILED`) donne, par champ, la règle en échec (`details.fields`, format du contrat) et son message en français (`details.messages`) ; seuls les champs décrits sont renvoyés ;
  - 9 règles (patron Strategy, `RuleInterface`) : `required`, `string`, `min_length`, `max_length`, `email`, `pattern`, `in`, `integer_between`, `uuid` ;
  - `RuleFactory` : description en texte (`min_length:3`), paramètres vérifiés dès la création, règles personnalisées avec `register()` ; une règle peut aussi être passée en objet.
- **Accès aux données** (S1-07, #28) :
  - `Connection` : PDO ouvert à la première requête, exceptions, requêtes préparées sans émulation ; `select`, `selectOne`, `execute` ; fabriques `fromConfig` et `fromPdo` ;
  - transactions imbriquées (`SAVEPOINT` par niveau) avec annulation automatique sur exception, `afterCommit()` après le `COMMIT` le plus extérieur, délai de verrou `lock_timeout` (PostgreSQL) ;
  - erreurs traduites : `QueryException` (SQLSTATE, message sans les lignes `DETAIL`), `UniqueViolationException`, `LockTimeoutException` ;
  - `QueryBuilder` immuable : select, where, whereIn, whereNull, join, leftJoin, orderBy, limit, offset, forUpdate, count, insert (une ou plusieurs lignes), insertGetId, update, delete. Valeurs toujours liées, noms et opérateurs en liste blanche, `UPDATE` et `DELETE` sans condition refusés ;
  - `Repository` abstrait (find, findBy, paginate), `ReflectionHydrator` (ligne ↔ objet typé par le constructeur) et `Page` au format de pagination du contrat.
- **Console et migrations** (S1-08, #29) :
  - `ConsoleApplication` : commandes enregistrables (`register()`), liste par ordre alphabétique, codes de sortie 0 (succès), 1 (échec) et 2 (mauvaise utilisation), erreurs d'une ligne sans trace ;
  - `ConsoleInput` (`--nom=valeur`, `--drapeau`, `--`), `ConsoleOutput` (sorties standard et d'erreur, tables alignées), `CommandInterface` ;
  - cinq commandes : `migrate`, `migrate:status`, `seed`, `routes:list`, `test` ;
  - `Migrator` : dossiers du framework puis de l'application, ordre des noms (`0001_nom.sql`), une transaction par fichier, table `nyx_migrations` (nom, empreinte SHA-256, date), refus d'une migration modifiée après application ;
  - `SeederInterface` : jeux de données chargés dans une seule transaction ;
  - `Connection::executeScript()`, réservée aux scripts SQL versionnés.

### Modifié
- `bin/run-tests.php` passe par la commande `test` : un seul lanceur, et code 1 si aucun test ne s'exécute (S1-08).
- `Connection::fromConfig()` ne lit la configuration qu'à la connexion : sans variables `DB_*`, ce qui ne touche pas la base fonctionne (S1-08).
- `HttpException::tooManyRequests()` ajoute `details.retryAfter`, comme le contrat (`RateLimited` dans openapi.yaml) (S1-05).
- `RoutingHandler` accepte une fonction de résolution des middlewares de route (S1-05).
- Code vérifié par PHPStan au niveau 9 dans la CI (S1-16, #37) : `ContainerInterface::get()` est générique (`class-string<T>` → `T`) ; un identifiant qui n'est ni une classe ni une interface lève `NotFoundException` (au lieu d'une `ReflectionException`) ; les valeurs lues dans `$_SERVER` et en base sont vérifiées avant usage.

### Corrigé
- `ErrorGuard::register()` coupe l'affichage natif des erreurs (`display_errors`) : sans php.ini qui le fasse (serveur intégré, CLI, PHP de la CI), le texte « Fatal error » précédait la réponse JSON (S1-16, #37).
