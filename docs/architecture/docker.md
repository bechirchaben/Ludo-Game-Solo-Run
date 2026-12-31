# Environnement Docker : lancement en une commande

> Ticket **S1-01** (#22) · exigence **Q1** « lancement en une commande » · fichiers : [compose.yaml](../../compose.yaml), [docker/](../../docker/)
> Rédigé le 24/12/2026.

## 1. En bref

```bash
cp .env.example .env          # une seule fois, puis remplacer chaque « change-me »
docker compose up -d --build  # démarre tout
sh scripts/verifier-docker.sh # 25 contrôles automatiques
```

| Adresse | Service |
|---|---|
| http://localhost:8080 | Le jeu (front servi par nginx) |
| http://localhost:8080/api/health | Santé de l'API et de la base |
| http://localhost:5678 | n8n (compte propriétaire créé au premier accès) |

Les deux ports ne sont ouverts que sur `127.0.0.1` : l'environnement n'est pas visible depuis le réseau local. Ils se changent dans `.env` (`APP_PORT`, `N8N_PORT`).

## 2. Les six services

```mermaid
flowchart LR
    B[Navigateur] -->|":8080"| N[nginx]
    A[Administrateur] -->|":5678"| W[n8n]
    N -->|"fichiers statiques"| F[(apps/ludo/web<br/>frameworks/nyx-js/src)]
    N -->|"/api → FastCGI :9000"| P[php<br/>PHP-FPM 8.3]
    S[scheduler<br/>boucle shell] -->|"bin/nyx timers:tick…"| D
    P --> D[(db<br/>PostgreSQL 16)]
    P -->|"webhooks signés HMAC"| W
    W -->|"appels à l'API"| N
    C[sass<br/>Dart Sass 2.3.0] -.->|"compile puis s'arrête"| F

    subgraph app [réseau app]
        D
    end
    subgraph automation [réseau automation]
        W
    end
```

| Service | Image | Rôle | Santé vérifiée par |
|---|---|---|---|
| `nginx` | `nginx:1.30-alpine` | Sert le front et nyx-js tels quels (pas de bundler), envoie `/api` à PHP, pose les en-têtes de sécurité | `wget http://127.0.0.1/` |
| `php` | `ludo-php:dev`, construite depuis `php:8.3-fpm-alpine` | Exécute l'API : `pdo_pgsql` ajouté, Composer copié (autoload et PHPStan seulement). Au premier démarrage, crée `vendor/autoload.php` (S1-02) | port 9000 ouvert (`fsockopen`), avec 120 s de grâce au démarrage (`start_period`, S1-03) |
| `scheduler` | même image que `php` ; démarre après `php` | Commandes planifiées (§ 5) | — |
| `db` | `postgres:16-alpine` | Base du jeu `ludo` et base des tests `ludo_test` | `pg_isready` |
| `n8n` | `n8nio/n8n:2.50.20` | Automatisations no code (ADR 007) | `wget /healthz` |
| `sass` | `ludo-sass:dev`, Dart Sass officiel | Compile `main.scss` en `app.css`, puis s'arrête (code 0) | code de sortie |

**Ordre de démarrage.** `db` doit être en bonne santé avant `php` et `scheduler`, et `php` avant `nginx` (`depends_on` avec `condition: service_healthy`). Sans cela, les premières requêtes échoueraient pendant que PostgreSQL s'initialise.

## 3. Choix et raisons

| Choix | Raison | Option écartée |
|---|---|---|
| **Deux réseaux** : `app` (nginx, php, scheduler, db) et `automation` (nginx, php, scheduler, n8n) | n8n ne peut ni joindre ni même résoudre `db`. La règle du sujet (« le no code passe par l'API, jamais par la base ») est garantie par l'infrastructure, pas seulement par la discipline | Un seul réseau : la règle ne tiendrait qu'à la configuration de n8n |
| n8n ne reçoit **que ses variables** (clé de chiffrement, purge, fuseau) | Ni le mot de passe de la base, ni la clé d'IA, ni la clé d'administration ne sont lisibles depuis un workflow | `env_file: .env` pour tous les services |
| Base **sans port publié** | Rien à protéger côté hôte. Accès : `docker compose exec db psql -U ludo` | Port 5432 ouvert |
| nginx ne monte **que** le front et `frameworks/nyx-js/src`, en lecture seule | nginx ne voit ni le code de l'API ni `.env` | Monter tout le dépôt |
| **n8n 2.50.20**, version exacte | La 3.x est la ligne courante depuis le 1er/12/2026, mais elle a trois semaines. La 2.x reçoit les correctifs de sécurité jusqu'au 1er/12/2027 au moins, bien après la soutenance. Aucun des nœuds prévus n'est touché par les ruptures de la 2.0 ni de la 3.0 (§ 6). La balise `latest` pointe désormais vers la 3.x : une version exacte évite une montée de version subie | `latest` ou `stable` ; 3.7.6 |
| SQLite (défaut) comme base de n8n, dans son propre volume | Aucune donnée de n8n dans PostgreSQL, et un service de moins | n8n sur PostgreSQL |
| **PHP 8.3** | Version fixée dans [nyx-php.md](nyx-php.md) (minimum 8.2 imposé). Correctifs de sécurité jusqu'au 31/12/2027 | 8.4 ou 8.5 : à reconsidérer après le rendu |
| Dart Sass **téléchargé depuis GitHub, empreinte SHA-256 vérifiée** | Il n'existe pas d'image officielle. Le paquet npm `sass` demanderait Node et npm. L'archive autonome officielle n'a besoin de rien ; l'empreinte garantit qu'elle n'a pas été modifiée | Paquet npm ; image non officielle |
| Pages d'amorce **provisoires** (`index.html`, `main.scss` vide ; `index.php` en PHP brut jusqu'à S1-02) | Le critère « `localhost:8080` et `/api` répondent » doit être vérifiable dès maintenant. Depuis S1-02, `index.php` passe par le noyau de nyx-php, et depuis S1-03 par le routeur (`routes/api.php`) | Attendre S1-02 pour tester |
| **Autochargeur créé au démarrage** (S1-02) : `docker/php/entrypoint.sh` lance `composer dump-autoload --dev` (avant S1-16 : `composer install`) si `vendor/autoload.php` manque, puis passe la main à l'image officielle. `scheduler` attend que `php` soit en bonne santé. Depuis S1-03, le contrôle de santé de `php` a un délai de grâce de 120 s : sur un clone neuf, `composer install` a pris environ 40 s, plus que les 3 essais × 10 s tolérés, et `nginx` refusait de démarrer | `vendor/` n'est pas versionné : sans cette étape, un clone neuf répondrait 503. Composer ne télécharge rien (aucune dépendance) ; il génère l'autochargeur PSR-4. Attendre `php` évite deux `composer install` simultanés sur le même dossier | Versionner `vendor/` ; commande manuelle après chaque clone |
| Arrêt avec message clair si `.env` manque (`${DB_NAME:?…}`) | `docker compose up` affiche « Copier .env.example vers .env » au lieu d'une base sans mot de passe | Valeurs par défaut dans compose.yaml |

## 4. Sécurité

| Mesure | Où |
|---|---|
| `Content-Security-Policy` stricte : nos fichiers seulement, ni script ni style en ligne, pas d'`eval` (R09) | `docker/nginx/default.conf` |
| `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `X-Frame-Options: DENY`, `Permissions-Policy` | idem |
| Versions de nginx et de PHP non annoncées (`server_tokens off`, `expose_php = Off`) | nginx, `docker/php/php.ini` |
| Fichiers cachés (`.env`, `.git`) refusés par nginx | idem |
| Aucune erreur PHP affichée dans une réponse ; les détails vont dans `docker compose logs` | `php.ini` |
| Corps de requête limité à 1 Mo | nginx et `php.ini` |
| Aucun secret versionné : seul `.env.example` (valeurs `change-me`) est suivi par Git | `.gitignore` |

**Piège nginx documenté** : un `add_header` placé dans un bloc `location` annule tous ceux du serveur pour ce bloc. Les en-têtes sont donc posés une seule fois, au niveau du serveur.

**Conséquence pour nyx-js (S1-09)** : avec `style-src 'self'`, un attribut `style="…"` écrit dans le HTML ou par `setAttribute('style', …)` est bloqué. Le DOM virtuel doit passer par l'objet `element.style` (CSSOM), qui reste autorisé.

## 5. Le planificateur

[docker/php/scheduler.sh](../../docker/php/scheduler.sh) est une boucle shell dans l'image PHP ([synchronisation.md § 6](synchronisation.md#6-le-minuteur)) :

| Commande | Fréquence | Ticket qui la livre |
|---|---|---|
| `bin/nyx timers:tick` | toutes les 15 s | **Livrée** avec S3-04 |
| `bin/nyx rooms:expire` | toutes les 5 min (transition P6 de [machines-a-etats.md](../conception/machines-a-etats.md) : 30 min sans événement) | **Livrée** avec S2-05, salle d'attente (rattachement déduit : aucun ticket ne la nomme) |
| `bin/nyx webhooks:retry` | toutes les minutes : nouvel essai après 1, 5, 15 puis 60 min, 5 tentatives au plus | **Livrée** avec S2-12 |
| `bin/nyx purge` | une fois par jour (au démarrage, puis à chaque changement de date UTC) | S3-14 |

- Tant que `bin/nyx` n'existe pas (S1-08), le service attend sans rien lancer.
- Une commande en échec n'est signalée qu'**une fois**, puis une seconde fois quand elle refonctionne. Les journaux ne sont donc pas inondés toutes les 15 s par une commande pas encore écrite.
- Au tout premier démarrage, avant `bin/nyx migrate`, `timers:tick`, `rooms:expire` et `webhooks:retry` échouent une fois (tables absentes). C'est attendu : le journal indique « fonctionne de nouveau » à leur premier passage réussi.
- Ce qu'une commande affiche est repris dans le journal. `timers:tick` n'affiche donc rien quand il n'a rien fait.
- `sleep … & wait` : le signal d'arrêt est traité immédiatement (arrêt mesuré : 4 s, contre 10 s si Docker devait forcer l'arrêt).
- Lancer deux fois la même commande en même temps est sans danger : chaque commande verrouille la partie et re-teste l'échéance ([concurrence.md § 2.4](../donnees/concurrence.md)).

## 6. n8n : ruptures de compatibilité lues

Lu le 24/12/2026 : [ruptures de la 2.0](https://docs.n8n.io/changelog/v20-breaking-changes), [ruptures de la 3.0](https://docs.n8n.io/changelog/v30-breaking-changes), [annonce de la v3 et politique de support](https://blog.n8n.io/n8n-v3-is-here/).

| Rupture | Effet sur le projet |
|---|---|
| 2.0 : les nœuds Code s'exécutent dans un *task runner* isolé, activé par défaut | Aucun réglage à faire en mode interne. Code en JavaScript uniquement |
| 2.0 : `N8N_BLOCK_ENV_ACCESS_IN_NODE` vaut `true` par défaut (pas d'accès à `$env` dans les nœuds) | Les secrets dont n8n a besoin (`WEBHOOK_SECRET`, `ADMIN_API_KEY`) ne passent pas par l'environnement. **Résolu en S2-12** : le secret des webhooks est un identifiant n8n **chiffré** (type Crypto), créé par `scripts/installer-n8n.sh`. La clé d'administration suivra le même chemin avec S3-10 |
| 2.0 : publication des workflows (remplace actif/inactif) ; nœuds `Start`, `ExecuteCommand` retirés ou désactivés | Nœuds non utilisés. Les workflows importés depuis `nocode/` devront être **publiés** |
| 2.0 : pilote SQLite « pooled » par défaut, mode WAL | Aucun réglage. Données dans le volume `n8n_data` |
| 3.0 : nœuds Cron, Interval, Function… retirés ; CSP par défaut ; rotation de la clé de chiffrement | Nœuds non utilisés ; à revoir lors d'une montée en 3.x, après le rendu |
| 1.0 (rappel, ADR 007) : plus d'authentification basique | Le compte propriétaire est créé au premier accès à http://localhost:5678 |

Autres réglages : télémétrie désactivée (`N8N_DIAGNOSTICS_ENABLED=false`, RGPD) ; exécutions purgées après 7 jours (registre RGPD, T7) ; fuseau `Europe/Paris` pour le récapitulatif hebdomadaire.

## 7. Commandes utiles

| Action | Commande |
|---|---|
| Tout lancer | `docker compose up -d --build` |
| Vérifier l'environnement | `sh scripts/verifier-docker.sh` (ports lus dans `.env`, depuis S1-02) |
| Tests du framework PHP | `docker compose exec php php /var/www/frameworks/nyx-php/bin/run-tests.php` |
| État des services | `docker compose ps` |
| Journaux d'un service | `docker compose logs -f php` |
| Compiler le SASS | `docker compose run --rm sass` |
| Compiler à chaque modification | `docker compose run --rm sass watch` |
| Installer le secret et les workflows dans n8n | `sh scripts/installer-n8n.sh` (relançable ; n8n applique la publication en 15 s environ) |
| Vérifier les webhooks et la clé d'administration | `node scripts/cas-webhooks.mjs` (base de test) |
| Console PostgreSQL | `docker compose exec db psql -U ludo` |
| Arrêter (données gardées) | `docker compose down` |
| Repartir de zéro (**efface la base et n8n**) | `docker compose down -v` |

## 8. Vérification et points ouverts

**Vérifié le 24/12/2026** sur un clone neuf du dépôt, sous Windows 11 avec Docker Desktop (moteur 29.8.2) :
- `docker compose up -d --build` : 5 services en bonne santé ou démarrés, `sass` terminé avec le code 0 ;
- [scripts/verifier-docker.sh](../../scripts/verifier-docker.sh) : **25 contrôles, 0 échec**, parmi lesquels : en-têtes de sécurité, 404 et 405 au format d'erreur unique, `.env` refusé, base de tests créée, n8n incapable de résoudre `db` ;
- contrôles en échec volontaire :
  - base arrêtée : `/api/health` répond 503 `SERVICE_UNAVAILABLE` avec `Retry-After: 5` ;
  - fausse console : une ligne par commande en échec, puis plus rien ;
  - `@import` ajouté : la compilation échoue ;
  - mode `watch` : la feuille est recompilée à chaque modification faite depuis Windows ;
- sans `.env` : `docker compose up` s'arrête sur « Copier .env.example vers .env ».

**Revérifié le 24/12/2026 avec le noyau de nyx-php (S1-02)** sur un clone neuf, avec `APP_DEBUG=0` :
- `vendor/` créé au premier démarrage ;
- 25 contrôles, 0 échec ;
- erreur fatale provoquée dans PHP-FPM (mémoire épuisée) et `APP_DEBUG` invalide au démarrage : un 500 JSON générique dans les deux cas, le détail seulement dans le journal ;
- `vendor/` absent : 503 JSON avec `Retry-After: 5`.

**Revérifié le 25/12/2026 avec le routeur (S1-03)** sur un clone neuf, avec `APP_DEBUG=0` :
- premier démarrage : `php` marqué « unhealthy » pendant `composer install` (environ 40 s), donc `nginx` non démarré. Corrigé par `start_period: 120s`, puis démarrage à froid rejoué (`vendor/` supprimé) : tout démarre ;
- script de vérification : 0 échec (lancé avec `COMPOSE_PROJECT_NAME` du projet de test) ;
- `GET /api/health` : 200 ; `/api/health/`, `/api/HEALTH`, `/api` : 404 `ROUTE_NOT_FOUND` ; `POST`, `DELETE` et `HEAD /api/health` : 405 avec `Allow: GET` ;
- base arrêtée : 503 avec `Retry-After: 5`.

**Revérifié le 27/12/2026 avec la CI (S1-16)** :
- l'entrypoint lance `composer dump-autoload --dev` au lieu de `composer install` : rien n'est téléchargé au démarrage, et la démonstration fonctionne hors ligne. PHPStan, seul outil de développement, s'installe à la demande (`docker compose exec php composer install`). `--dev` est nécessaire : sans installation préalable, Composer suppose `--no-dev` et oublie les classes de test (défaut trouvé par la première exécution de la CI) ;
- la tâche « Pile Docker » de la [CI](integration-continue.md) rejoue à chaque PR ce que faisait ce paragraphe à la main : clone neuf, `.env` aux secrets aléatoires, `docker compose up -d --build`, attente des contrôles de santé, `verifier-docker.sh`, `bin/nyx test` sans aucun test ignoré, journaux PHP sans erreur, `down -v` ;
- sur le poste (Windows, clone neuf, projet `ludo-s116`) : `vendor/` créé par `dump-autoload --dev`, script de vérification « Tout est en ordre », 112 tests sur 112, `app.css` servie, 0 erreur PHP, aucun conteneur, volume ni réseau restant.

**Points ouverts** (à trancher dans les tickets indiqués) :

| Point | Ticket |
|---|---|
| Emplacement de la console : `apps/ludo/api/bin/nyx`, puisque le dossier de travail des services `php` et `scheduler` est `apps/ludo/api` (CLAUDE.md : `docker compose exec php php bin/nyx …`) | S1-08 |
| Secret HMAC côté n8n sans `$env` : identifiant n8n chiffré, ou levée ciblée de `N8N_BLOCK_ENV_ACCESS_IN_NODE` | S2-12 : **identifiant chiffré** |
