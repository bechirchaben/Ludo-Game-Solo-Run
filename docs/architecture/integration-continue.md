# Intégration continue et publication des frameworks

> Ticket **S1-16** (#37), exigence **Q2** (et Q1 : tests reproductibles à chaque PR). Fichier : [.github/workflows/ci.yml](../../.github/workflows/ci.yml).
> Outils de test : [ADR 008](../adr/008-outillage-de-tests.md) · types de tests et préfixes : [stratégie de tests § 2](../qualite/strategie-tests.md#2-les-types-de-tests).

## 1. Principe

La CI relance, sur une machine neuve, **les mêmes commandes** que celles de [CLAUDE.md § 9](../../CLAUDE.md#9-commandes). Il n'existe aucune commande propre à la CI : ce qui échoue dans GitHub Actions échoue aussi sur le poste, avec le même message.

| Déclencheur | Pourquoi |
|---|---|
| `pull_request` vers `main` | Une PR n'est fusionnée qu'après une CI verte |
| `push` sur `main` | Vérifie le résultat de la fusion (squash) : c'est ce commit qui reçoit les tags |
| `workflow_dispatch` | Relance à la main depuis l'onglet Actions |

- **Droits** : `contents: read`. La CI ne pousse rien, ne commente rien, ne publie rien.
- **Secrets** : aucun. La pile Docker reçoit des secrets tirés au hasard (`openssl rand -hex 32`) à chaque exécution, jamais conservés.
- **Annulation** : un nouveau push sur la même branche annule l'exécution en cours (`concurrency`).

## 2. Les cinq tâches

Elles tournent **en parallèle** sur `ubuntu-latest`. La plus longue (pile Docker) dure moins de 2 minutes.

| Tâche | Étapes | Familles de cas |
|---|---|---|
| **Contrôles statiques** | [controles-statiques.mjs](../../scripts/controles-statiques.mjs) (7 contrôles), [contraste-tokens.mjs](../../scripts/contraste-tokens.mjs) | `STAT-` |
| **PHP 8.2** | `php -l` sur chaque fichier PHP et `bin/nyx` ; `composer validate --strict` ; `composer install` ; PHPStan niveau 9 ; `bin/nyx test` (les tests PostgreSQL sont ignorés ici) | `STAT-`, `PHP-` |
| **JavaScript** | `node --test "frameworks/nyx-js/tests/**/*.test.js" "apps/ludo/web/tests/**/*.test.js" "apps/todo-demo/tests/**/*.test.js"` sous Node 22 (client du jeu depuis S2-02, mini-application depuis S2-11) | `JS-` |
| **SASS et navigateur** | Image Dart Sass ; [run-tests.sh](../../frameworks/nyx-sass/tests/run-tests.sh) ; compilation de `main.scss`, aucun `px` dans `app.css` ; [pages-de-test.mjs](../../scripts/pages-de-test.mjs) ; mini-application compilée puis parcourue dans Chrome ([demo.mjs](../../scripts/demo.mjs), S2-11) ; audit des maquettes (`--sans-capture`) | `SASS-`, `JS-VDOM-`, `JS-UI-NAV-`, `JS-TODO-NAV-`, `A11Y-` (contrastes des écrans) |
| **Pile Docker** | `.env` aléatoire ; `docker compose up -d --build` ; attente des contrôles de santé ; [verifier-docker.sh](../../scripts/verifier-docker.sh) ; `bin/nyx test` dans le conteneur, **0 test ignoré exigé** ; `bin/nyx migrate` puis `bin/nyx seed` sur la base de l'application en moins de 60 s, avec au moins 50 comptes et 1 000 parties terminées (S2-01) ; parcours du jeu dans Chrome, au clavier, de l'inscription à la fin de partie, puis revanche et classement, avec des pseudonymes de 20 caractères larges ([parcours-jeu.mjs](../../scripts/parcours-jeu.mjs), S3-01) ; requêtes simultanées ([cas-concurrence.mjs](../../scripts/cas-concurrence.mjs), S2-08) ; webhooks vérifiés par le vrai n8n et clé d'administration ([installer-n8n.sh](../../scripts/installer-n8n.sh), [cas-webhooks.mjs](../../scripts/cas-webhooks.mjs), S2-12) ; aucune erreur PHP dans les journaux ; `down -v` | `REC-00`, `PHP-` et `INT-` avec PostgreSQL, `CONC-01` à `CONC-07`, `INT-HMAC` et `INT-ADMIN` sur la vraie pile |

**Pourquoi deux versions de PHP.** `composer.json` annonce `php >= 8.2`, l'image Docker est en 8.3. La tâche PHP installe 8.2 (`shivammathur/setup-php`) : un fichier qui utiliserait une syntaxe de 8.3 échouerait au `php -l`. La tâche Docker, elle, prouve le fonctionnement dans l'environnement livré.

**Pourquoi les tests PHP tournent deux fois.** Sans PostgreSQL, la tâche PHP ignore les tests d'intégration (5 au départ, 15 depuis S2-01, 24 depuis S2-02, 29 depuis S2-03, 40 depuis S2-04, 55 depuis S2-05, 57 depuis S2-06, 67 depuis S2-08, 82 depuis S2-12 : transactions, limite de débit en base, schéma et jeu de démonstration, comptes, profil, salon, salle d'attente, actions de jeu, webhooks, administration). La tâche Docker les exécute avec la vraie base et échoue si un seul test est ignoré : un `DB_HOST` manquant ne passerait pas inaperçu.

## 3. Les contrôles statiques (`STAT-01` à `STAT-07`)

`node scripts/controles-statiques.mjs` lit les fichiers suivis par Git (`git ls-files`) et affiche, pour chaque contrôle, les lignes fautives.

| Cas | Contrôle | Portée |
|---|---|---|
| STAT-01 | Règle d'or : aucun mot du jeu (`pawn`, `board`, `card`, `player`, `game`, `dice`, `ludo`, et leurs équivalents français) | `frameworks/` |
| STAT-02 | Aucune déclaration `var` | `.js`, `.mjs` |
| STAT-03 | Aucune écriture de `innerHTML` ou `outerHTML`, aucun `insertAdjacentHTML` | Code hors tests (les tests vérifient justement que le framework refuse ces props) |
| STAT-04 | Aucune longueur en `px` | `.scss` (sauf les cas de test de nyx-sass qui vérifient le refus) |
| STAT-05 | Aucun secret versionné : `.env*` sauf `.env.example`, `.pem`, `.key`, clé privée, clé d'API Anthropic | Tout le dépôt |
| STAT-06 | Identifiants de cas : chaque `Cas XXX-` du backlog et chaque identifiant `FAMILLE-SUJET-NN` des tests commence par un préfixe du tableau de la stratégie § 2 | `scripts/backlog.json`, fichiers de test |
| STAT-07 | Mini-application `apps/todo-demo` : moins de 300 lignes de HTML, JavaScript et SASS, tests non compris ; aucune mention du jeu ni d'une autre application | `apps/todo-demo/` |

STAT-06 répond à l'action **A3** de la [rétrospective du Sprint 0](../pilotage/revues/sprint-0.md#7-rétrospective) : les préfixes sont **lus dans la stratégie** elle-même. Ajouter une famille de cas, c'est ajouter une ligne au tableau ; aucune liste n'est recopiée dans le script.

## 4. Les pages de test dans un vrai navigateur

Node ne sait pas tout vérifier : la cascade CSS, `prefers-color-scheme`, le vrai focus, la CSP. Les frameworks ont donc des **pages de test** qui écrivent leur verdict dans `<html data-result="ok|echec">` :

- [vdom.html](../../frameworks/nyx-js/tests/browser/vdom.html) : 15 vérifications (mutations réelles, focus, échappement, CSP, client HTTP avec le vrai `fetch`) ;
- [themes.html](../../frameworks/nyx-sass/tests/browser/themes.html) : 7 vérifications, rejouées sous **9 combinaisons** de préférences (aucune, sombre, sombre + choix clair, clair + choix sombre, contraste élevé ×3, couleurs forcées, mouvement réduit) ;
- [ui.html](../../frameworks/nyx-js/tests/browser/ui.html) (S2-10) : 10 vérifications des composants, sous **6 combinaisons** : clair et sombre en 320 et 1280 de large, couleurs forcées en 320, mouvement réduit en 768.

[pages-de-test.mjs](../../scripts/pages-de-test.mjs) sert le dépôt **avec la CSP de nginx**, ouvre chaque page dans Chrome sans interface, émule les préférences par le protocole DevTools (`Emulation.setEmulatedMedia`) et lit le verdict. Une erreur de la page ou une ressource absente fait aussi échouer la combinaison, sauf les deux erreurs que `vdom.html` provoque exprès (sondes de la CSP et du 404), déclarées dans le script.

Le serveur et le pilotage de Chrome sont partagés avec l'audit des maquettes dans [scripts/lib/navigateur.mjs](../../scripts/lib/navigateur.mjs) : `fetch` et `WebSocket` natifs de Node 22, **aucune bibliothèque** (ni Puppeteer, ni Playwright). Ce choix met à jour l'[ADR 008](../adr/008-outillage-de-tests.md#mise-à-jour-du-27122026-s1-16).

## 5. Contre-épreuves : la CI sait-elle échouer ?

Un contrôle qui ne peut pas échouer ne prouve rien. Chaque contrôle a été cassé exprès le 27/12/2026, puis remis en état :

| Mutant introduit | Contrôle qui l'a détecté |
|---|---|
| `Cas GAME-01` dans `backlog.json` | STAT-06 (critère de l'action A3) |
| `// pawn` dans `frameworks/nyx-js/src/config.js` | STAT-01, code de sortie 1 |
| `var` et `innerHTML` dans un fichier de `apps/ludo/web` | STAT-02 et STAT-03 |
| `margin: 3px` dans une feuille du jeu | STAT-04 |
| `.env.ci` ajouté à Git | STAT-05 |
| Nœud texte rendu par `innerHTML` dans `vdom/dom.js` | `vdom.html` : 5 vérifications en échec (JS-VDOM-04, JS-VDOM-05, JS-COMP-02) |
| Requête `prefers-color-scheme: dark` cassée dans `dist/nyx.css` | `themes.html` : SASS-NAV-01 et 03 en échec |

La CI elle-même a trouvé trois défauts à sa première exécution, corrigés dans la même PR : l'autochargeur des tests absent sur un clone neuf (`composer dump-autoload --dev`), des feuilles compilées illisibles (conteneur lancé en root) et l'anomalie [#122](https://github.com/bechirchaben/Ludo-Game-Solo-Run/issues/122) d'`ErrorGuard` sous PHP 8.2 sans php.ini.

## 6. Ce que la CI ne fait pas (encore)

| Manque | Pourquoi | Quand |
|---|---|---|
| Le reste des cas `RULE-`, `SYNC-` et `INT-` | Le code du jeu arrive ticket par ticket ; les étapes existantes les exécutent sans changement (`bin/nyx test`, `node --test`). Déjà exécutés : `INT-DATA` (S2-01), `INT-AUTH` et `JS-AUTH` (S2-02), `INT-PROFILE` et `JS-PROFILE` (S2-03), `INT-ROOM` avec `JS-LOBBY` (S2-04) et `JS-ROOM` (S2-05), `SYNC-01` à `SYNC-03` et `JS-SYNC` (S2-06), `RULE-T`, `RULE-MOVE`, `RULE-TURN`, `RULE-AUTO`, `RULE-END` et `RULE-REPLAY` (S2-07, sans base), `INT-ACTION`, `INT-X1`, `INT-X2` et `INT-X17` (S2-08) | Sprint 2 |
| Une partie entière à l'écran | Trop longue pour chaque PR : le parcours de la CI (S3-01) joue les premiers tours, avance les personnages dans la base de test, puis joue la fin | REC-01 complet, à chaque fin de sprint |
| Accessibilité réelle (NVDA, clavier) | Ne s'automatise pas : cahiers manuels | Fin de chaque sprint |
| Coche obligatoire avant fusion | Le jeu de règles « Protection de main » exige une PR, pas encore une CI verte | Proposé à la fin de S1-16, **à valider** |

## 7. Publier une version des frameworks

Les trois frameworks sont versionnés séparément ([SemVer](https://semver.org/lang/fr/)), dans le même dépôt :

1. Dans la PR de fin de sprint : la section `[Non publié]` du CHANGELOG devient `[X.Y.Z] - date`, une nouvelle section `[Non publié]` vide la précède. Pas de liens de comparaison en bas du fichier : l'adresse du dépôt contient des mots du jeu, que STAT-01 refuse dans `frameworks/` (le contrôle l'a signalé dès le premier essai).
2. Après la fusion et une CI verte **sur `main`** : un tag annoté par framework, sur le commit de fusion.

```sh
git switch main && git pull
gh run list --branch main --limit 1          # la dernière CI de main doit être verte
git tag -a php-vX.Y.Z -m "nyx-php X.Y.Z"
git tag -a js-vX.Y.Z -m "nyx-js X.Y.Z"
git tag -a sass-vX.Y.Z -m "nyx-sass X.Y.Z"
git push origin php-vX.Y.Z js-vX.Y.Z sass-vX.Y.Z
```

| Version | Sprint | Contenu |
|---|---|---|
| 0.1.0 | 1 (S1-16) | Socle des trois frameworks (S1-02 à S1-14) |
| 0.2.0 | 2 (S2-13) | nyx-php : clé d'API, signature HMAC, client HTTP, règle `boolean` ; nyx-js : `Poller`, `gridTarget`, 5 composants ; nyx-sass : 14 composants |
| 0.3.0 | 3 (S3-16) | Prévu : accessibilité (`Announcer`) |
| 1.0.0 | 4 (S4-08) | Prévu : version livrée |

L'exigence Q2 (au moins 3 tags par framework) est atteinte au Sprint 3.
