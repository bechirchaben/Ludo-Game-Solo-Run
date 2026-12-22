# nyx-php

Framework PHP 8.2+ orienté objet, mode API, sans aucune dépendance d'exécution.

**Prévu (v0.1.0)** : point d'entrée unique, objets `Request`/`Response`, routeur (méthodes, paramètres typés, groupes, 404/405), conteneur d'injection avec autowiring (Reflection), middlewares (corps JSON, CORS, authentification, limitation du débit), répartiteur d'événements, validation (≥ 8 règles), gestion centralisée des exceptions, configuration `.env`, couche d'accès aux données (PDO, constructeur de requêtes, Repository, hydratation, transactions), migrations, CLI.

Architecture : [docs/architecture/nyx-php.md](../../docs/architecture/nyx-php.md) · Documentation : [docs/](docs/) · Évolutions : [CHANGELOG.md](CHANGELOG.md)
