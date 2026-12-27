# ADR 008 — Outillage de tests sans bibliothèque

| | |
|---|---|
| **Statut** | Accepté |
| **Date** | 22/12/2026 |
| **Tickets** | S0-20 (stratégie de tests), S1-08 (`bin/nyx test`), S1-16 (CI), S2-07 et S2-09 (règles PHP et JS), S4-01 (cahiers) |
| **Exigences** | Q1 (15 cas PHP, 15 cas JS, 15 cas de règles ; cahiers au format unique), B1 et B3 (aucune bibliothèque d'exécution), risque R06 (divergence entre aperçu client et serveur) |
| **Détail** | [nyx-php.md](../architecture/nyx-php.md) § 4.6, [nyx-js.md](../architecture/nyx-js.md) § 2 et § 14, [risques.md](../conception/risques.md) R06 |

## Contexte

Le projet doit prouver son bon fonctionnement par des tests :
- **15 cas PHP, 15 cas JS et 15 cas de règles** (Q1), consignés dans des cahiers de tests au format unique ;
- des tests **reproductibles** dans la CI à chaque PR (S1-16).

Contraintes :
- aucune bibliothèque d'exécution, ni en PHP ni en JS. Composer ne sert qu'à l'autoload et aux outils de développement explicitement autorisés (PHPStan) ; il n'y a pas d'outil de build côté JS ;
- les règles du jeu sont écrites **deux fois** : en PHP (le serveur arbitre) et en JS (l'aperçu des coups). Si les deux divergent, le jeu surligne un coup que le serveur refuse (risque R06).

## Options étudiées

### Tests PHP

| | **A. Lanceur maison `bin/nyx test`** (choisi) | B. PHPUnit (dépendance de développement Composer) |
|---|---|---|
| Conformité | Aucune dépendance | Dépendance hors de la liste autorisée (autoload + PHPStan) |
| Fonctionnalités | Découverte des classes `*Test`, assertions, comptes rendus, code de sortie | Très complètes (simulacres, couverture, fournisseurs de données) |
| Coût | ≈ 200 lignes (`TestRunner`, `TestCase`, `Assertions`) | Nul |
| Démonstration de compétence | Montre la maîtrise de Reflection et du cycle d'exécution | — |
| Couverture de code | Non (à compenser par la liste des cas) | Oui, avec Xdebug ou PCOV |

### Tests JS

| | **A. `node:test` et `node:assert`** (choisi) | B. Jest ou Vitest | C. Tests dans le navigateur seulement |
|---|---|---|---|
| Installation | Aucune : intégrés à Node.js | Paquets npm à installer | Aucune |
| Modules ES natifs | Oui | Configuration de transformation parfois nécessaire | Oui |
| Automatisable en CI | Oui | Oui | Non sans un navigateur piloté |
| Limite | Pas de DOM : seuls les modules purs sont testables | — | Manuel |

### Cohérence des règles PHP / JS

| | **A. Un fichier de cas de règles partagé, en JSON** (choisi) | B. Deux suites de tests écrites séparément | C. Un seul moteur de règles, exécuté côté serveur pour l'aperçu |
|---|---|---|---|
| Garantie d'égalité | Les deux moteurs passent **les mêmes cas** | Aucune : les cas peuvent différer | Totale |
| Coût | Un format JSON et deux petits lecteurs | Double rédaction | Un aller-retour réseau à chaque survol de pion |
| Conformité à l'angle A | Oui : aperçu client, revérifié par le serveur | Oui | **Non** : l'aperçu doit être calculé côté client |

### Interface et accessibilité

Un navigateur piloté (Playwright, Selenium) automatiserait les parcours, mais il ajouterait un outil lourd, et l'accessibilité réelle (NVDA, clavier) ne s'automatise pas entièrement. Choix : des **cahiers de tests manuels** au format unique (S0-20), complétés par les contrôles automatiques possibles (contrastes, absence de `px`, règle d'or).

## Décision

| Couche | Outil | Commande |
|---|---|---|
| nyx-php et API | Lanceur maison | `docker compose exec php php bin/nyx test` |
| Analyse statique PHP | PHPStan (outil de développement autorisé) | dans la CI |
| nyx-js et modules purs du jeu (store, diff, règles, `Poller` avec horloge injectée) | `node:test` | `node --test "frameworks/nyx-js/tests/**/*.test.js"` (et le dossier de tests du jeu) |
| Règles du jeu, PHP **et** JS | Fichier partagé `apps/ludo/shared/rule-cases.json` : état de départ, action, résultat attendu (coups légaux, nouvel état ou code d'erreur) | exécuté par les deux suites |
| SASS | Compilation de fichiers de test + `grep` (nyx-sass.md § 9) | dans la CI |
| Contrastes | `node scripts/contraste-tokens.mjs` | dans la CI |
| Interface, accessibilité, recette, no code | Cahiers manuels au format unique | à chaque fin de sprint |

**Règles d'écriture.**
- Le hasard et le temps sont **injectés** : `ClockInterface` et `FrozenClock` en PHP, horloge et générateur aléatoire passés en paramètres en JS. Un test ne dépend jamais de l'heure ni d'un tirage réel.
- Chaque cas porte un identifiant (`PHP-ROUTER-01`, `JS-DIFF-03`, `RULE-T5-02`…) repris dans les cahiers. On peut ainsi suivre une exigence jusqu'à son test.

## Conséquences

- ✅ Aucune dépendance : un `git clone` suivi de `docker compose up` suffit pour lancer tous les tests.
- ✅ Le fichier de cas partagé rend la divergence PHP / JS **détectable en CI** (risque R06).
- ✅ Le lanceur maison est un livrable du framework, présentable en soutenance (Reflection, convention de nommage, code de sortie).
- ⚠️ Pas de mesure de couverture de code. La couverture est suivie **par exigence** : chaque cas du cahier renvoie à une user story ou à un risque.
- ⚠️ Pas de simulacres (*mocks*) automatiques : on écrit de petites classes de remplacement (`FrozenClock`, `InMemory…Repository`), ce que facilitent les interfaces imposées par l'ADR 004.
- ⚠️ Le DOM n'est pas testé automatiquement. `patch`, `mount` et les écouteurs sont vérifiés par l'application de démonstration (S2-11) et par les cahiers manuels.

## Mise à jour du 27/12/2026 (S1-09)

- **Commande JS** : Node 22 refuse un dossier comme argument de `node --test`. La commande devient `node --test "frameworks/nyx-js/tests/**/*.test.js"` (motif de fichiers).
- **DOM testé en partie automatiquement**, contrairement à la dernière conséquence ci-dessus :
  - un **faux DOM de test** (`frameworks/nyx-js/tests/support/fake-dom.js`, réservé aux tests) consigne chaque mutation. `mount`, `patch` et les écouteurs passent donc par `node --test` ;
  - une **page de test** (`frameworks/nyx-js/tests/browser/vdom.html`) refait les vérifications clés avec un vrai `MutationObserver`, le vrai focus et la CSP de nginx.

  La décision ne change pas : aucune bibliothèque, aucun navigateur piloté dans la CI. Les cahiers manuels restent nécessaires pour l'accessibilité réelle.

## Mise à jour du 27/12/2026 (S1-16)

**Un navigateur piloté dans la CI, sans bibliothèque.** La mise à jour précédente excluait tout navigateur piloté dans la CI. S1-16 revient sur ce point (**à valider**), pour une raison précise : les pages de test de nyx-js et de nyx-sass, et l'audit des maquettes, ne tournaient que sur le poste. Une régression de la cascade des thèmes ou de la CSP pouvait donc passer entre deux tickets.

| | Playwright ou Puppeteer (écartés en S0-20) | **Protocole DevTools de Chrome, appelé directement** (choisi) |
|---|---|---|
| Dépendance | Paquet npm, navigateur téléchargé | Aucune : `fetch` et `WebSocket` natifs de Node 22 ; Chrome est préinstallé sur `ubuntu-latest` |
| Taille | — | Environ 120 lignes ([scripts/lib/navigateur.mjs](../../scripts/lib/navigateur.mjs)) |
| Usage | Parcours complets de l'interface | **Lire le verdict** de pages de test existantes (`data-result`) et auditer les maquettes, sous 9 combinaisons de préférences média |

Ce qui ne change pas :
- aucune bibliothèque, ni à l'exécution ni pour les tests ;
- les parcours de l'interface et l'accessibilité réelle (NVDA, clavier) restent dans les cahiers manuels ;
- le script de pilotage vit dans `scripts/`, pas dans les frameworks.

Détail : [integration-continue.md § 4](../architecture/integration-continue.md#4-les-pages-de-test-dans-un-vrai-navigateur).

**PHPStan configuré** ([phpstan.neon.dist](../../phpstan.neon.dist)) : niveau 9 sur le framework et l'API, `treatPhpDocTypesAsCertain: false` (un type écrit en PHPDoc ne dispense pas de vérifier une valeur venue de l'extérieur), une seule exception ciblée et comptée (les fabriques de règles du `Validator`, qui reçoivent toujours la sortie d'`explode()`). Niveau 9 et exception : **à valider**.
