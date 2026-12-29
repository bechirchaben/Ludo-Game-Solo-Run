# nyx-php

Framework PHP 8.2+ orienté objet, mode API, sans aucune dépendance d'exécution.

**Version 0.1.0** (tag `php-v0.1.0`, fin du sprint 1) : point d'entrée unique, objets `Request`/`Response`, routeur (méthodes, paramètres typés, groupes, 404/405), conteneur d'injection avec autowiring (Reflection), middlewares (corps JSON, CORS, authentification, limitation du débit), répartiteur d'événements, validation (≥ 8 règles), gestion centralisée des exceptions, configuration `.env`, couche d'accès aux données (PDO, constructeur de requêtes, Repository, hydratation, transactions), migrations, CLI. Code vérifié par PHPStan au niveau 9 dans la CI.
**Depuis S2-12** (non publié) : `ApiKeyMiddleware`, `HmacSigner` et `CurlHttpClient`.

**Prévu** : guide de démarrage et référence (S4-06).

Architecture : [docs/architecture/nyx-php.md](../../docs/architecture/nyx-php.md) · Documentation : [docs/](docs/) · Évolutions : [CHANGELOG.md](CHANGELOG.md)
