# nyx-php

Framework PHP 8.2+ orienté objet, mode API, sans aucune dépendance d'exécution.

**Version 0.2.0** (tag `php-v0.2.0`, fin du sprint 2), voir le [CHANGELOG](CHANGELOG.md).

**Contenu** : point d'entrée unique, objets `Request`/`Response`, routeur (méthodes, paramètres typés, groupes, 404/405), conteneur d'injection avec autowiring (Reflection), middlewares (corps JSON, CORS, authentification, limitation du débit), répartiteur d'événements, validation (10 règles), gestion centralisée des exceptions, configuration `.env`, couche d'accès aux données (PDO, constructeur de requêtes, Repository, hydratation, transactions), migrations, CLI. Code vérifié par PHPStan au niveau 9 dans la CI.
**Nouveau en 0.2.0** : règle de validation `boolean`, `ApiKeyMiddleware`, `HmacSigner` et `CurlHttpClient`. **Changement incompatible** : `SlidingWindowRateLimiter` reçoit une `Connection` au lieu d'un `PDO`.

**Prévu** : guide de démarrage et référence (S4-06).

Architecture : [docs/architecture/nyx-php.md](../../docs/architecture/nyx-php.md) · Documentation : [docs/](docs/) · Évolutions : [CHANGELOG.md](CHANGELOG.md)
