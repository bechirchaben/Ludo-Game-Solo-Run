# Changelog — nyx-php

Toutes les évolutions notables de ce framework sont consignées ici.
Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versionnement : [SemVer](https://semver.org/lang/fr/).
Tags Git : `php-vX.Y.Z`.

## [Non publié]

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
