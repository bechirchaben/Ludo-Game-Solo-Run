# Décisions d'architecture (ADR)

Un ADR (*Architecture Decision Record*) consigne **une** décision structurante. Il contient :
- son contexte ;
- les options comparées, au moins deux ;
- la décision prise ;
- ses conséquences, bonnes et mauvaises.

**Règles.**
- Un ADR accepté n'est **jamais réécrit**. Si la décision change, on écrit un nouvel ADR qui le **remplace**, et l'ancien passe au statut « Remplacé par ADR n ».
- Les décisions plus petites, ou encore en discussion, sont dans [decisions.md](../pilotage/decisions.md).
- Format des fichiers : `NNN-titre-court.md`, en numérotation continue.

**Statuts** : Proposé → Accepté → (Remplacé ou Abandonné).

## Index

| N° | Décision | Options comparées | Statut | Exigences |
|---|---|---|---|---|
| [001](001-diff-dom-virtuel.md) | Diff du DOM virtuel par clé + plus longue sous-suite croissante | Reconstruction totale, diff par position, **diff par clé + LIS**, réactivité fine | Accepté (22/12/2026) | A2, B3 |
| [002](002-synchronisation.md) | Interrogation courte adaptative avec numéro de version | **Interrogation courte**, interrogation longue, SSE, WebSocket | Accepté (22/12/2026) | A2, B4 |
| [003](003-authentification-api.md) | Jeton opaque aléatoire, stocké haché, 2 h glissantes (24 h au plus) | **Jeton opaque**, JWT, session PHP par cookie | Accepté (22/12/2026) ; expiration glissante à valider | A2, B4 |
| [004](004-conteneur-injection.md) | Conteneur avec autowiring par Reflection, injection par constructeur | **Reflection sans cache**, conteneur compilé, câblage manuel, accès statiques | Accepté (22/12/2026) | A2, B1 |
| [005](005-architecture-sass.md) | ITCSS, tokens en maps émis en propriétés `--nyx-*`, BEM préfixé, `rem` uniquement | **Maps → propriétés CSS**, variables SASS seules, propriétés CSS à la main ; ITCSS, fichier par page, utilitaires d'abord | Accepté (22/12/2026) | A2, B5, B6 |
| [006](006-sgbd-et-acces-aux-donnees.md) | PostgreSQL 16, PDO sans ORM, historique des coups + instantané JSON | **PostgreSQL**, MySQL/MariaDB, SQLite ; **sans ORM**, ORM maison ; **historique + instantané**, recalcul, état en tables | Accepté (22/12/2026) | A3, B2 |
| [007](007-plateforme-no-code.md) | n8n auto-hébergé, webhooks HMAC, API seulement | **n8n**, Node-RED, Activepieces, Make (grille à 8 critères pondérés, 7 sources) | Accepté (22/12/2026) | B7 |
| [008](008-outillage-de-tests.md) | Lanceur PHP maison, `node:test`, cas de règles partagés en JSON, cahiers manuels | **Maison**, PHPUnit ; **`node:test`**, Jest/Vitest, navigateur seul ; **cas partagés**, deux suites, moteur côté serveur | Accepté (22/12/2026) | Q1, B1, B3 |

## Décisions de decisions.md reprises dans un ADR

| Décision (decisions.md) | ADR |
|---|---|
| Pas d'ORM ; limite de débit en base | 006 (pas d'ORM) ; la limite de débit reste décrite dans nyx-php.md § 7 |
| Instantané JSON de l'état + historique des coups | 006 |
| Fichier de cas de règles partagé (R06) | 008 |
| Tâches différées après `fastcgi_finish_request()` | 007 (webhooks) ; limites dans nyx-php.md § 7 |
| Synchronisation : fréquences, minuteur, issue inconnue | 002 |
