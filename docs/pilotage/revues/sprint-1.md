# Revue et rétrospective — Sprint 1 (Frameworks v0.1.0)

> **Date** : dimanche 27/12/2026, trois jours avant la fin prévue du sprint (30/12) · **Participants** : Bechir Chaabane (projet en solo : revue tenue seul, selon [SPRINTS.md](../SPRINTS.md#cérémonies-adaptées-au-solo)) · **Ticket** : S1-16 (#37)
> Revue précédente : [Sprint 0](sprint-0.md).

## 1. Objectif du sprint et résultat

| | |
|---|---|
| **Objectif** | Construire et tester le socle technique : Docker en une commande, les trois frameworks maison, la CI, les maquettes haute fidélité ; publier la version 0.1.0 des frameworks |
| **Dates** | Jeudi 24/12 → mercredi 30/12/2026 (7 jours prévus), terminé le dimanche 27/12 |
| **Résultat** | **Atteint.** Les tags `php-v0.1.0`, `js-v0.1.0` et `sass-v0.1.0` sont posés après la fusion de cette revue et une CI verte sur `main` |
| **Tickets** | 16 sur 16 terminés (S1-16 compris, avec cette revue) ; S0-01, reporté du Sprint 0, reste ouvert (§ 7) |

## 2. Tickets du sprint

| Ticket | Livrable | PR | Tests livrés |
|---|---|---|---|
| #22 S1-01 | [Docker Compose en une commande](../../architecture/docker.md) (6 services, deux réseaux) | #105 | Script [verifier-docker.sh](../../../scripts/verifier-docker.sh) (25 contrôles) |
| #23 S1-02 | Noyau HTTP de nyx-php, erreurs centralisées, configuration | #106 | 30 tests, PHP-KER-01 à 07 |
| #24 S1-03 | Routeur de nyx-php (paramètres typés, groupes, 404, 405) | #107 | 16 tests, PHP-ROUT-01 à 06 |
| #25 S1-04 | Conteneur d'injection (autowiring par Reflection) | #108 | 10 tests, PHP-DI-01 à 04 |
| #26 S1-05 | Middlewares (JSON, CORS, authentification, débit) et événements | #109 | 25 tests, PHP-MW-01 à 04 |
| #27 S1-06 | Validation à règles composables (9 règles) | #110 | 8 tests, PHP-VAL-01 à 04 |
| #28 S1-07 | Accès aux données (PDO, constructeur de requêtes, Repository, transactions) | #111 | 13 tests, PHP-DAL-01 à 04 |
| #29 S1-08 | Console (5 commandes) et migrations versionnées | #112 | 10 tests, PHP-CLI-01 à 04 |
| #30 S1-09 | DOM virtuel de nyx-js (diff par clé, patch minimal) | #113 | 47 tests, JS-VDOM-01 à 05, page de test |
| #31 S1-10 | Composants et store | #114 | 28 tests, JS-COMP-01 à 04 |
| #32 S1-11 | Routeur History API, gardes, page introuvable, focus | #115 | 28 tests, JS-ROUT-01 à 04 |
| #33 S1-12 | Client HTTP (délai, nouveaux essais idempotents) | #116 | 32 tests, JS-HTTP-01 à 04 |
| #34 S1-13 | `type_checker` des props et des constructeurs | #117 | 21 tests, JS-TYPE-01 à 03 |
| #35 S1-14 | nyx-sass : tokens, thèmes, fonctions, mixins, grille, utilitaires | #118 | 26 contrôles de compilation, SASS-NAV-01 à 06 |
| #36 S1-15 | [Maquettes haute fidélité](../../maquettes/maquettes-haute-fidelite.md) (18 PNG auditées) | #119 | Audit des contrastes et des débordements, SASS-NAV-07 |
| #37 S1-16 | [Intégration continue](../../architecture/integration-continue.md), CHANGELOG et tags 0.1.0, cette revue | #120 | 6 contrôles statiques, pages de test sous 9 préférences |

**Charge** : 16 tickets prévus (8 S, 8 M), 16 livrés en 4 jours de travail effectif. Le temps par ticket n'a pas été noté (action A2, § 7).

## 3. Démonstration

La démonstration du Sprint 1 montre le socle, pas encore le jeu :

1. **Une commande** : `docker compose up -d --build` sur un clone neuf, puis `sh scripts/verifier-docker.sh` (« Tout est en ordre »).
2. **L'API répond en JSON dans tous les cas** : `GET /api/health` (200), une route inconnue (404 `ROUTE_NOT_FOUND`), une méthode non prévue (405 avec `Allow`).
3. **Les tests** : `docker compose exec php php bin/nyx test` (112 tests, 0 ignoré avec PostgreSQL), `node --test` (156 tests).
4. **Les pages de test dans un vrai navigateur** : `node scripts/pages-de-test.mjs` ; le DOM virtuel sous la CSP de nginx, les thèmes sous 9 combinaisons de préférences.
5. **Les maquettes** : les 18 PNG, et l'audit qui les a produites (`--sans-capture`).
6. **La CI** sur la PR #120 : 5 tâches vertes, et la contre-épreuve (un `Cas GAME-01` ajouté exprès fait échouer STAT-06).

## 4. Campagne de vérification du sprint

Relancée le 27/12/2026 sur la branche de S1-16, localement puis dans la CI (PR #120, run vert).

| Contrôle | Outil | Résultat |
|---|---|---|
| Contrôles statiques (règle d'or, `var`, `innerHTML`, `px`, secrets, identifiants de cas) | `node scripts/controles-statiques.mjs` | ✅ 6 sur 6 |
| Syntaxe PHP sous la version minimale | `php -l`, PHP 8.2 | ✅ 129 fichiers et `bin/nyx` |
| Analyse statique | PHPStan niveau 9 | ✅ 0 erreur (une exception ciblée et comptée, § 5 de [integration-continue.md](../../architecture/integration-continue.md)) |
| Tests PHP sans base (PHP 8.2) | `php bin/nyx test` | ✅ 107 réussis, 5 ignorés (PostgreSQL absent, attendu) |
| Tests PHP dans la pile (PHP 8.3, PostgreSQL 16) | `docker compose exec php php bin/nyx test` | ✅ 112 sur 112, 0 ignoré |
| Tests JS | `node --test` (Node 22) | ✅ 156 sur 156 |
| Tests de compilation de nyx-sass | `run-tests.sh` | ✅ 26 sur 26 |
| Pages de test dans Chrome | `node scripts/pages-de-test.mjs` | ✅ 10 combinaisons sur 10 (vdom 15/15, thèmes 7/7 × 9) |
| Feuille du jeu | Dart Sass, `grep px` sur `app.css` | ✅ compilée, 0 `px` |
| Contrastes des tokens | `node scripts/contraste-tokens.mjs` | ✅ 110 couples, 0 échec |
| Audit des maquettes | `node scripts/maquettes-haute-fidelite.mjs --sans-capture` | ✅ 36 passages, 0 échec |
| Environnement sur un clone neuf | `docker compose up -d --build`, `verifier-docker.sh` | ✅ dans la CI (Linux) et sur le poste (Windows), 0 échec |
| Cahiers manuels (`A11Y-`, `REC-`) | — | Sans objet : aucun écran du jeu n'existe encore. Les contrastes et débordements des maquettes sont audités automatiquement |

## 5. Anomalies et défauts trouvés

**Anomalies** (code déjà fusionné, protocole de la [stratégie § 10](../../qualite/strategie-tests.md#10-protocole-danomalies), [registre](../../qualite/suivi-anomalies.md)) :

| Issue | Gravité | Trouvée en | Défaut | Correction |
|---|---|---|---|---|
| [#121](https://github.com/bechirchaben/Ludo-Game-Solo-Run/issues/121) | Mineure | S1-15, par l'audit des maquettes | Une zone `[data-nyx-theme]` gardait la couleur de texte du thème parent | PR #119, cas SASS-NAV-07 |
| [#122](https://github.com/bechirchaben/Ludo-Game-Solo-Run/issues/122) | Mineure | S1-16, en préparant la CI sous PHP 8.2 | `ErrorGuard` : sans php.ini de production, « Fatal error » s'affichait avant le JSON | PR #120, cas PHP-KER-03 rejoué dans la CI |

**Défauts trouvés avant fusion**, dans la PR du ticket qui les a révélés (extraits) :

| Trouvé en | Défaut | Correction |
|---|---|---|
| S1-03 | Premier démarrage : `php` « unhealthy » pendant la création de `vendor/`, donc `nginx` non démarré | Délai de grâce de 120 s |
| S1-14 | Contraste élevé déclaré sur `:root` seul, écrasé par le thème sombre du système | Vu par la page de test dans le navigateur, pas par la compilation |
| S1-15 | Or du jour à 2,7:1 en thème sombre ; débordements sur mobile invisibles pour `scrollWidth` | Valeurs de nuit en thème sombre ; contrôle élément par élément |
| S1-16 | Sur un clone neuf, `composer dump-autoload` supposait `--no-dev` : la pile ne trouvait aucun test | `--dev` explicite, trouvé par la première exécution de la CI |
| S1-16 | `dist/nyx.css` écrit par un conteneur root, illisible par les étapes suivantes de la CI | Conteneurs lancés avec l'utilisateur de l'exécuteur |

## 6. Ce que le sprint a livré, par exigence

| Exigence | Preuve |
|---|---|
| B1, B2 (nyx-php) | [nyx-php.md § 10](../../architecture/nyx-php.md#10-écarts-entre-la-conception-et-le-code), CHANGELOG 0.1.0 |
| B3 (nyx-js) | [nyx-js.md § 15](../../architecture/nyx-js.md), CHANGELOG 0.1.0 |
| B5 (nyx-sass) | [nyx-sass.md § 11](../../architecture/nyx-sass.md#11-écarts-entre-la-conception-et-le-code-s1-14-35), CHANGELOG 0.1.0 |
| A4 (maquettes haute fidélité) | [maquettes-haute-fidelite.md](../../maquettes/maquettes-haute-fidelite.md) |
| Q1 (lancement en une commande, campagne de fin de sprint) | [docker.md](../../architecture/docker.md), § 4 de cette revue |
| Q2 (CI, CHANGELOG, tags) | [integration-continue.md](../../architecture/integration-continue.md), 3 CHANGELOG, 1 tag sur 3 par framework |

## 7. Rétrospective

### Ce qui a marché

- **Un ticket, une PR, des tests d'abord** : 15 PR fusionnées en 4 jours, chacune avec ses cas de test nommés et une vérification sur un clone neuf.
- **Les contre-épreuves** (mutants volontaires) ont plusieurs fois révélé un test qui ne testait rien, avant qu'il ne serve de preuve.
- **Les pages de test dans un vrai navigateur** ont trouvé des défauts invisibles pour Node et pour la compilation (cascade des thèmes, CSP), et sont maintenant rejouées à chaque PR.
- **La CI a payé dès sa première exécution** : trois défauts que les vérifications locales ne voyaient pas (machine Linux neuve, utilisateur non root, PHP 8.2 sans php.ini).

### Ce qui a bloqué ou ralenti

- **S0-01 n'est toujours pas parti** (action A1 du Sprint 0, échéance de la réponse : 31/12). C'est le risque R18, seul risque ouvert.
- **Le temps passé n'a pas été noté** (action A2 du Sprint 0) : la vélocité reste inconnue, mesurée seulement en tickets (16 en 4 jours).
- **Des vérifications longtemps manuelles** : jusqu'à S1-16, les pages de test et l'audit des maquettes ne tournaient que sur le poste ; une régression aurait pu passer entre deux tickets.
- **PHPStan est arrivé tard** : les erreurs de typage du niveau 9 (valeurs externes non vérifiées, PHPDoc incomplets) ont été corrigées d'un coup en S1-16, au lieu de l'être au fil des tickets.

### Suivi des actions du Sprint 0

| N° | Action | État |
|---|---|---|
| A1 | Envoyer le message de S0-01 et archiver la réponse | ⏳ **Non fait**, reconduit (B1) |
| A2 | Noter le temps passé par ticket | ❌ Non fait, reconduit sous une forme plus simple (B2) |
| A3 | Contrôle des identifiants de cas dans la CI | ✅ STAT-06 ; échoue sur un `GAME-01` ajouté exprès |

### Actions d'amélioration

| N° | Action | Échéance | Vérification |
|---|---|---|---|
| B1 | Rendre le projet n°3 visible, envoyer le message de S0-01 (brouillon prêt), archiver la réponse | Lundi 28/12 (envoi), 31/12 (réponse) | Ligne datée dans [decisions.md](../decisions.md) |
| B2 | Noter l'heure de début et de fin de chaque session dans le [journal de contribution](../journal-contribution.md), plutôt que le temps par ticket | Chaque session du Sprint 2 | Colonne « Temps passé » remplie à la revue du Sprint 2 |
| B3 | Rendre la CI obligatoire avant fusion (vérifications exigées par le jeu de règles « Protection de main ») | Dès la validation de S1-16 | Une PR rouge ne peut plus être fusionnée |

## 8. Ce qui passe au Sprint 2

| Élément | Ticket |
|---|---|
| Validation par l'équipe pédagogique (réserve du Go J3) | S0-01 (#1) |
| Commandes du planificateur : `rooms:expire`, `timers:tick`, `purge` | S2-05, S3-04, S3-14 |
| Câblage de `RateLimitMiddleware` et du vérificateur de jetons | S2-02 (#39) |
| `ApiKeyMiddleware`, `HmacSigner`, `CurlHttpClient` | S2-12 (#49) |
| `Poller` (interrogation adaptative) | S2-06 |
| Composants nyx-sass (≥ 12) | S2-10 |
| Cas de concurrence `CONC-` dans une tâche CI séparée | S2-08 (stratégie, Q-2) |
| Version 0.2.0 des frameworks | S2-13 |

**Calendrier** : le Sprint 1 se termine trois jours en avance. Proposition (**à valider**) : commencer le Sprint 2 dès le lundi 28/12, sans changer sa date de fin (06/01) ; les trois jours gagnés servent de marge pour le Tour Nocturne (*Could*) et les rendus écrits. Si la réponse de S0-01 n'est pas arrivée, le Sprint 2 commence par les tickets qui ne dépendent pas des règles (comptes, profil, salon, salle d'attente : S2-02 à S2-05), comme prévu par la [revue du Sprint 0](sprint-0.md#6-décision-go--no-go).
