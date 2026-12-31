# CLAUDE.md — Instructions pour les assistants de code

> Livrable Q3 : ce fichier est versionné et mis à jour à chaque sprint. Il décrit le projet, ses conventions et ses interdits.
> Langue de travail : **français** (docs, commits, tickets, commentaires de code).

## 1. Démarrage de chaque session (obligatoire)

1. Lire [docs/pilotage/SUIVI.md](docs/pilotage/SUIVI.md) : sprint en cours, dernière session, prochaine tâche.
2. `git status` et `git log --oneline -10` : vérifier l'état réel du dépôt.
3. `gh project item-list 3 --owner bechirchaben --limit 200` ou consulter le Kanban pour voir les tickets « En cours ».
4. Reprendre là où la session précédente s'est arrêtée. Ne jamais repartir de zéro.

## 2. Fin de chaque session (obligatoire)

1. Mettre à jour [docs/pilotage/SUIVI.md](docs/pilotage/SUIVI.md) (fait / en cours / prochaine étape / blocages).
2. Mettre à jour [EXPLICATIONS.md](EXPLICATIONS.md) avec l'explication de **tout** ce qui a été fait (concepts, choix, code clé).
3. Ajouter une entrée au [journal des sessions d'IA](docs/ia/journal-sessions-ia.md) (livrable Q3).
4. Déplacer les tickets dans le Kanban (Status) et fermer ceux qui sont terminés.

## 3. Projet

- Jeu : **Ludo: Realm of Shadows** — Ludo à 4 personnages à capacités, cartes, phase « Tour Nocturne ».
- Angle **A** (tour par tour) : ≥ 3 types d'actions, aperçu des coups calculé côté client et revérifié côté serveur, délai par tour + action automatique, rejeu pas à pas depuis l'historique en base.
- 3 à 4 joueurs par partie. Réalisé **en solo**.
- Dépôt des rendus : **mardi 19 janvier 2027**. Soutenance : mardi 26 janvier 2027.
- **Priorité** : les exigences du sujet (docs/pilotage/EXIGENCES.md) passent avant les règles du jeu d'origine. Toute adaptation des règles est tracée dans docs/conception/regles-du-jeu.md.

## 4. Stack imposée

| Couche | Choix | Interdits |
|---|---|---|
| Back | PHP 8.2+, `declare(strict_types=1)`, PSR-4, framework maison `nyx-php` | Symfony, Laravel, Slim, toute lib d'exécution. Composer : autoload + outils de dev (PHPStan) uniquement |
| BDD | PostgreSQL 16, PDO, requêtes préparées **exclusivement** | Concaténation SQL |
| Front | JS ES6 natif en modules, framework maison `nyx-js` | React, Vue, Angular, jQuery, toute lib, tout task-runner/bundler |
| Styles | Dart Sass, framework maison `nyx-sass` | Bootstrap, Tailwind, tout framework CSS |
| Synchro | Interrogation courte adaptative + numéro de version d'état | WebSocket (bonus uniquement) |
| No code | n8n auto-hébergé (Docker), via API + webhooks signés HMAC | Accès direct à la BDD |

## 5. Règle d'or

**Le framework ne connaît pas le jeu.** Dans `frameworks/**`, aucun mot du domaine : `board`, `pawn`, `card`, `player`, `game`, `turn`, `dice`, `ludo`… Si une fonctionnalité en a besoin, elle va dans `apps/ludo/`. Vérification : `grep -riE "pawn|board|card|player|game|dice|ludo" frameworks/` doit être vide (hors docs d'exemple explicitement génériques).

## 6. Conventions de code

### Général
- Noms de code (classes, fonctions, variables) en **anglais** ; commentaires et docs en **français**.
- Patrons de conception signalés en commentaire de classe : `/** @pattern Repository */`.

### PHP
- `declare(strict_types=1);` en tête de chaque fichier, typage complet (paramètres, retours, propriétés).
- Namespaces : `Nyx\` → `frameworks/nyx-php/src/`, `Ludo\` → `apps/ludo/api/src/`.
- SOLID ; interfaces pour tout service injecté ; pas de `static` hors fabriques/config.
- Réponses **toujours** JSON. Format d'erreur unique : `{"error": {"code": "STRING_CODE", "message": "...", "details": {...}}}`.
- Mots de passe : `password_hash` / `password_verify`. Aléatoire : `random_int` / `random_bytes` (jamais `rand`).

### JavaScript
- **`var` interdit** : `const` par défaut, `let` si réassignation.
- Modules ES (`import`/`export`), pas de dépendance npm à l'exécution.
- Toute donnée affichée passe par le DOM virtuel (échappement par `textContent`) ; `innerHTML` interdit avec des données.
- Chaque composant valide ses props avec le `type_checker` ; écouteurs et minuteurs nettoyés au démontage.

### SASS / CSS
- **Unités en `rem` uniquement** (1rem = 16px) : tailles, marges, paddings, gaps, rayons, breakpoints. Jamais de nouvelle valeur en `px`.
- Nommage BEM préfixé : `.nyx-button`, `.nyx-button__icon`, `.nyx-button--primary` (framework) ; `.ludo-board__cell` (jeu).
- Toute valeur vient d'un token (`map.get($colors, ...)` ou `var(--nyx-...)`), jamais de couleur en dur.
- Respect de `prefers-reduced-motion` et de `prefers-color-scheme`.

### Accessibilité (RGAA)
- Tout est jouable au clavier ; focus toujours visible ; information jamais portée par la seule couleur (forme + texte + couleur).
- Événements de partie annoncés via régions `aria-live` (file d'annonces, pas de rafale).

## 7. Git

- Voir [CONTRIBUTING.md](CONTRIBUTING.md). Branche par ticket : `feat/<n°>-<slug>`, `fix/…`, `docs/…`, `test/…`, `chore/…`.
- Conventional Commits en français : `feat(nyx-php): ajoute le routeur avec paramètres typés (#12)`.
- **Aucune attribution d'IA dans les commits ni les PR** (pas de `Co-Authored-By`, pas de mention « Generated with ») : l'auteur unique est le titulaire du dépôt. L'usage de l'IA est déclaré dans docs/ia/ (livrable Q3), pas dans l'historique Git.
- `main` protégée : passage obligatoire par une PR. Auto-relecture avec la checklist du modèle de PR.
- Tags : `php-vX.Y.Z`, `js-vX.Y.Z`, `sass-vX.Y.Z` + CHANGELOG de chaque framework.

## 8. Interdits absolus

- Aucun secret dans le dépôt (`.env`, clés API, mots de passe). Seul `.env.example` est versionné.
- Aucune donnée personnelle réelle (comptes de démo générés uniquement).
- Aucune clé d'API côté client. Les appels à l'IA passent par l'API PHP.
- Ne jamais renvoyer la main (cartes) d'un autre joueur, un hash de mot de passe ou un jeton dans une réponse d'API.

## 9. Commandes

> À compléter au fil des sprints.

| Action | Commande |
|---|---|
| Lancer tout | `docker compose up -d --build` |
| Migrations | `docker compose exec php php bin/nyx migrate` |
| Données de démo (base neuve, juste après `migrate` ; comptes : `docs/comptes-test.md`) | `docker compose exec php php bin/nyx seed` |
| Lister les routes | `docker compose exec php php bin/nyx routes:list` |
| Tests PHP (framework et jeu) | `docker compose exec php php bin/nyx test [filtre]` |
| Annuler les salles d'attente inactives depuis 30 min (lancée par le planificateur) | `docker compose exec php php bin/nyx rooms:expire` |
| Jouer l'action automatique des parties dont le minuteur a expiré (lancée toutes les 15 s par le planificateur) | `docker compose exec php php bin/nyx timers:tick` |
| Renvoyer les webhooks en échec (lancée chaque minute par le planificateur) | `docker compose exec php php bin/nyx webhooks:retry` |
| Installer dans n8n le secret des webhooks et les workflows de `nocode/` (relançable) | `sh scripts/installer-n8n.sh` |
| Webhooks et clé d'administration sur la vraie pile, contre une **base de test** (crée un compte) | `sh scripts/installer-n8n.sh && node scripts/cas-webhooks.mjs` |
| État des migrations | `docker compose exec php php bin/nyx migrate:status` |
| Tests du framework PHP seul | `docker compose exec php php /var/www/frameworks/nyx-php/bin/run-tests.php [filtre]` |
| Tests JS (nyx-js, client du jeu, mini-application) | `node --test "frameworks/nyx-js/tests/**/*.test.js" "apps/ludo/web/tests/**/*.test.js" "apps/todo-demo/tests/**/*.test.js"` (Node 22 ; un dossier seul n'est pas accepté) |
| Page de test du DOM virtuel | servir le dépôt en HTTP, puis ouvrir `frameworks/nyx-js/tests/browser/vdom.html` |
| Compiler SASS | `docker compose run --rm sass` (ou `… sass watch` en développement) |
| Tests SASS (compilation, écrivent `frameworks/nyx-sass/dist/nyx.css`) | `docker compose run --rm --entrypoint sh sass frameworks/nyx-sass/tests/run-tests.sh [filtre]` |
| Page de test des thèmes SASS | après les tests SASS, servir le dépôt en HTTP, puis ouvrir `frameworks/nyx-sass/tests/browser/themes.html` |
| Contrastes des tokens | `node scripts/contraste-tokens.mjs` |
| Maquettes haute fidélité (compile, audite, exporte les PNG) | `node scripts/maquettes-haute-fidelite.mjs [écran] [--sans-capture]` (Chrome : variable `CHROME`) |
| Contrôles statiques (règle d'or, `var`, `innerHTML`, `px`, secrets, identifiants de cas, mini-application) | `node scripts/controles-statiques.mjs` |
| Requêtes simultanées (CONC-01 à 07, environ 45 s), depuis le dossier de la pile, contre une pile démarrée sur une **base de test** (crée 5 comptes, une partie et sa revanche) | `node scripts/cas-concurrence.mjs [adresse]` (défaut : `http://localhost:8080`) |
| Parcours du jeu dans Chrome (3 joueurs, clavier seul, inscription → fin de partie, revanche, classement et rejeu), depuis le dossier d'une pile sur une **base de test** (crée 3 comptes et deux parties) | `node scripts/parcours-jeu.mjs [adresse]` (défaut : `http://localhost:8080` ; Chrome : variable `CHROME`) |
| Pages de test des frameworks dans Chrome (DOM virtuel, thèmes sous 9 préférences, composants sous 6 réglages) | `node scripts/pages-de-test.mjs [vdom\|themes\|ui]` (après les tests SASS ; Chrome : variable `CHROME`) |
| Mini-application de démonstration (compile la feuille avec Docker au premier lancement) | `node scripts/demo.mjs [port]` (défaut : `http://localhost:8090`) ; `node scripts/demo.mjs --verifier` la contrôle dans Chrome |
| PHPStan (niveau 9) | `docker compose exec php composer install` une fois, puis `docker compose exec php php -d memory_limit=1G /var/www/vendor/bin/phpstan analyse -c /var/www/phpstan.neon.dist` |
| CI (GitHub Actions, 5 tâches) | automatique sur chaque PR vers `main` ; détail : `docs/architecture/integration-continue.md` ; `gh pr checks <n°>` |
| Publier une version des frameworks | après fusion et CI verte sur `main` : `git tag -a php-vX.Y.Z -m "…"` (et `js-`, `sass-`), puis `git push origin <tags>` |
| Vérifier l'environnement | `sh scripts/verifier-docker.sh` |

## 10. Skills d'assistant à mobiliser

| Moment | Skills |
|---|---|
| Conception (spec, règles, user stories) | `spec-driven-development`, `planning-and-task-breakdown`, `interview-me`, `idea-refine` |
| ADR, docs | `documentation-and-adrs` |
| Contrat d'API | `api-and-interface-design` |
| Charte, maquettes, composants | `ui-ux-pro-max`, `frontend-design`, `design:design-system`, Figma |
| Implémentation | `incremental-implementation`, `test-driven-development`, `source-driven-development` + `find-docs` (ctx7) |
| Front | `frontend-ui-engineering`, `accessibility-engineering`, `design:accessibility-review` |
| Sécurité | `security-and-hardening`, skills Strix (`find-security-vulnerabilities-in-code`, `owasp-top-10-testing`, `api-security-testing`) |
| SQL / perfs | `performance-optimization` |
| Brique d'IA | `claude-api` |
| Git, versions | `git-workflow-and-versioning`, `code-review-and-quality` |
| CI | `ci-cd-and-automation` |
| Livraison | `shipping-and-launch`, `pdf`, `pptx`, `docx` |
