# Matrice de traçabilité : sujet → livrable → sprint

> Chaque exigence du sujet est reliée au livrable qui la prouve et au sprint qui la produit. À cocher au fil du projet. Les identifiants de tickets renvoient à [BACKLOG.md](BACKLOG.md).

## Partie A — Conception (Sprint 0)

| Exigence | Livrable | Ticket | ✓ |
|---|---|---|---|
| A1 Règles complètes (but, mise en place, tour, actions, victoire, égalité, déconnexion, abandon) | docs/conception/regles-du-jeu.md | S0-03 | ☑ |
| A1 Fiche studio et jeu, problématique reformulée, angle A déclaré (J1) | docs/conception/studio-et-jeu.md | S0-02 | ☑ |
| A1 Parcours joueurs complets | docs/conception/parcours.md | S0-04 | ☑ |
| A1 ≥ 3 parcours détaillés et visualisés | idem (séquences Mermaid) | S0-04 | ☑ |
| A1 Machine à états partie + tour | docs/conception/machines-a-etats.md | S0-05 | ☑ |
| A1 ≥ 15 user stories MoSCoW + critères | docs/conception/user-stories.md | S0-06 | ☑ |
| A1 Analyse des risques + parades | docs/conception/risques.md | S0-07 | ☑ |
| A2 PHP : cycle de requête + UML ≥ 15 classes | docs/architecture/nyx-php.md | S0-12 | ☑ |
| A2 JS : cycle de rendu + flux de données | docs/architecture/nyx-js.md | S0-13 | ☑ |
| A2 SASS : architecture, nommage, tokens | docs/architecture/nyx-sass.md | S0-14 | ☑ |
| A2 Synchronisation (protocole, fréquence, versions, perte de connexion) | docs/architecture/synchronisation.md ; code : `Poller` (nyx-js), `GameSync` (client du jeu), `GET /api/games/{id}/state?since=` ; cas SYNC-01 à 03, JS-SYNC-01 à 04, JS-POLLER-01 à 03 | S0-15 ; S2-06 ☑ ; échéance vérifiée par le serveur : S3-04 ☑ | ☑ |
| A2 ≥ 5 ADR (vDOM, synchro, auth, DI, SASS, no code) | docs/adr/ | S0-16 | ☑ |
| A2 Blocs réutilisables + ajout sans refonte | [docs/conception/README.md](../conception/README.md) § 3 et § 4 | S0-21 | ☑ |
| A2 Arborescence framework / jeu | README.md | — | ☑ |
| A3 MCD + MLD 3FN ≥ 8 tables | docs/donnees/modele-de-donnees.md | S0-08 | ☑ |
| A3 Dictionnaire des données | docs/donnees/dictionnaire.md | S0-08 | ☑ |
| A3 Registre RGPD + validation des champs | docs/donnees/registre-rgpd.md | S0-09 | ☑ |
| A3 Stratégie de concurrence | docs/donnees/concurrence.md | S0-10 | ☑ |
| A3 OpenAPI 3 ≥ 15 endpoints, erreur unique, codes HTTP | docs/api/openapi.yaml | S0-11 | ☑ |
| A4 Maquettes BF puis HF, 6 écrans, mobile + ordinateur | docs/maquettes/ (BF : [maquettes-basse-fidelite.md](../maquettes/maquettes-basse-fidelite.md), 16 maquettes ; HF : [maquettes-haute-fidelite.md](../maquettes/maquettes-haute-fidelite.md), 18 PNG dont la partie de nuit, contrastes audités) | S0-19, S1-15 | ☑ |
| A4 Charte (logo, palette, typo, icônes) + ajustements a11y | docs/maquettes/charte.md | S0-17 | ☑ |
| A4 Inventaire ≥ 12 composants | docs/maquettes/composants.md | S0-18 | ☑ |
| A4 Accessibilité dès la conception | maquettes annotées (ordre de tabulation sur les 16, lien d'évitement, gestion du focus) | S0-19 | ☑ |

## Jalons du Sprint 0

| Jalon | Contenu | Livrables | ✓ |
|---|---|---|---|
| J1 (19/12) | Studio, jeu, angle | Fiche studio et jeu, règles v1, angle A déclaré | ☑ |
| J2 (21/12) | Spécifications, données, API | Parcours, machines à états, user stories, risques, MCD/MLD, dictionnaire, RGPD, concurrence, OpenAPI | ☑ |
| J3 (23/12) | Dossier de conception, Go / No-Go | [Sommaire du dossier](../conception/README.md), architecture, ADR, charte, composants, maquettes BF, stratégie de tests, [revue et décision](revues/sprint-0.md) | ☑ (Go avec réserve : S0-01 en attente) |

## Partie B — Développement

| Exigence | Preuve | Ticket(s) | ✓ |
|---|---|---|---|
| B1 PHP 8.2+, strict, PSR-4, SOLID, interfaces/abstraites/traits | frameworks/nyx-php | S1-02…08 | ☐ |
| B1 Point d'entrée unique, Request/Response, JSON, erreur unique | idem ([nyx-php.md § 10](../architecture/nyx-php.md#10-écarts-entre-la-conception-et-le-code), cas PHP-KER-01 à 07) | S1-02 | ☑ |
| B1 Routeur (méthodes, params typés, groupes, 404/405) | idem ([nyx-php.md § 10.3](../architecture/nyx-php.md#103-routeur-s1-03-24), cas PHP-ROUT-01 à 06) | S1-03 | ☑ |
| B1 Corps JSON, CORS, auth, rate limit | idem ([nyx-php.md § 10.5](../architecture/nyx-php.md#105-middlewares-et-événements-s1-05-26), cas PHP-MW-01 à 04) | S1-05 | ☑ |
| B1 Conteneur DI autowiring (Reflection) | idem ([nyx-php.md § 10.4](../architecture/nyx-php.md#104-conteneur-dinjection-s1-04-25), cas PHP-DI-01 à 04) | S1-04 | ☑ |
| B1 Exceptions centralisées, .env, validation ≥ 8 règles | idem (exceptions et `.env` en S1-02 ; validation : 10 règles, [nyx-php.md § 10.6](../architecture/nyx-php.md#106-validation-s1-06-27), cas PHP-VAL-01 à 04) | S1-02, S1-06 | ☑ |
| B1 ≥ 4 patrons documentés dans le code | idem | S1-02…08 | ☐ |
| B1 CLI ≥ 3 commandes | bin/nyx, 5 commandes ([nyx-php.md § 10.8](../architecture/nyx-php.md#108-console-et-migrations-s1-08-29), cas PHP-CLI-01 à 04) | S1-08 | ☑ |
| B2 PDO, préparées, query builder, Repository, hydratation | nyx-php/Database ([nyx-php.md § 10.7](../architecture/nyx-php.md#107-accès-aux-données-s1-07-28), cas PHP-DAL-01 à 04) | S1-07 | ☑ |
| B2 Migrations + seed (≥ 50 joueurs, ≥ 1 000 parties) | [apps/ludo/api/migrations/](../../apps/ludo/api/migrations/) (13 tables), `Ludo\Seed\DemoSeeder` : 60 comptes, 1 200 parties en 2,7 s ; [comptes-test.md](../comptes-test.md) ; cas INT-DATA-01 à 10 | S2-01 | ☑ |
| B2 Transactions, aucune action perdue / doublée | `Ludo\Game\GameCommandHandler` : verrou `FOR UPDATE`, version, clé d'idempotence ([concurrence.md](../donnees/concurrence.md)) ; cas INT-X17-01, INT-ACTION-05, CONC-01 à 03 (requêtes simultanées, à chaque PR) | S2-08 | ☑ |
| B2 3 requêtes optimisées (EXPLAIN avant/après) | docs/qualite/optimisation-sql.md | S3-15 | ☐ |
| B2 Vue SQL + agrégation avancée | Vue `v_leaderboard` ([0006_classement.sql](../../apps/ludo/api/migrations/0006_classement.sql)) : `COUNT(*) FILTER` et fenêtrage `RANK() OVER` ; cas INT-RANKING-01 et 02 | S3-06 ☑ | ☑ |
| B3 JS natif ES6 modules, aucune lib | frameworks/nyx-js (modules ES chargés sans outil de build, aucune dépendance) | S1-09…13 | ☑ |
| B3 Composants : props, état, cycle de vie, nettoyage | idem ([nyx-js.md § 15.2](../architecture/nyx-js.md#152-composants-et-store-s1-10-31), cas JS-COMP-01 à 03) | S1-10 | ☑ |
| B3 DOM virtuel (pas de reconstruction totale) | idem ([nyx-js.md § 15.1](../architecture/nyx-js.md#151-dom-virtuel-s1-09-30), cas JS-VDOM-01 à 05) | S1-09 | ☑ |
| B3 Actions async + échappement XSS | idem (échappement : cas JS-VDOM-05 ; actions asynchrones : cas JS-COMP-04, [nyx-js.md § 15.2](../architecture/nyx-js.md#152-composants-et-store-s1-10-31)) | S1-09, S1-10 | ☑ |
| B3 Routeur History (params, gardes, 404) | idem ([nyx-js.md § 15.3](../architecture/nyx-js.md#153-routeur-s1-11-32), cas JS-ROUT-01 à 03) | S1-11 | ☑ |
| B3 Client HTTP Promises (délai, retries, erreurs, chargement) | idem ([nyx-js.md § 15.4](../architecture/nyx-js.md#154-client-http-s1-12-33), cas JS-HTTP-01 à 04) | S1-12 | ☑ |
| B3 type_checker v3 (props + constructeurs) | idem ([nyx-js.md § 15.5](../architecture/nyx-js.md#155-type_checker-s1-13-34), cas JS-TYPE-01 à 03) | S1-13 | ☑ (format « v3 » du cours non vérifiable : support indisponible, API proposée gardée le 27/12) |
| B3 Mini-app < 300 lignes | [apps/todo-demo](../../apps/todo-demo/README.md) : 243 lignes, tests non compris ; composants, store, routeur et type_checker ; cas JS-TODO-01 et 02, JS-TODO-NAV-01 à 16, STAT-07 | S2-11 | ☑ |
| B4 Comptes, profil, hash, jetons à durée limitée | `Ludo\Account\` (inscription, connexion, déconnexion, jetons hachés à expiration glissante plafonnée à 24 h ; profil, statistiques par requête d'agrégation) et écrans `/connexion`, `/inscription`, `/profil` (avatar choisi au clavier) ; cas INT-AUTH-01 à 03, JS-AUTH-01 à 05 (S2-02), INT-PROFILE-01 à 03, JS-PROFILE-01 à 03 (S2-03) | S2-02 ☑, S2-03 ☑ | ☑ |
| B4 Salon continu, filtres, public/privé, en ligne | `Ludo\Lobby\` (`GET` et `POST /api/games`, `POST /api/games/join` : `ETag`, code d'invitation, limite dédiée) ; `Poller` de nyx-js ; écrans `/salon` (filtres locaux, joueurs en ligne) et `/salle/:id` provisoire ; cas INT-ROOM-01 à 03, JS-LOBBY-01 à 03, JS-POLLER-01 à 03 | S2-04 ☑ | ☑ |
| B4 Salle d'attente, prêt, hôte, transfert | `Ludo\Lobby\RoomController` (`/ready`, `/start`, `/leave`, `/state?since=`), `Ludo\Game\` (tirages, vue par joueur), commande `rooms:expire` ; écran `/salle/:id` interrogé toutes les 2 s (5 s au repos), annonces `aria-live` ; cas INT-ROOM-04 et 05, JS-ROOM-01 à 04 | S2-05 ☑ | ☑ |
| B4 Serveur arbitre, actions illégales refusées et journalisées | `Ludo\Rules\` : dé tiré par le serveur, coups vérifiés, refus avec un code d'erreur (cas RULE-TURN) ; `POST /actions` et journal `action_logs` (`RefusalLogMiddleware`, cas INT-X1-01, INT-X2-01) | S2-07 ☑, S2-08 ☑ | ☑ |
| B4 ≥ 3 joueurs, minuteur, scores, annonces, déconnexion | `GameScreen` : 3 à 4 joueurs, tour, joueurs et journal, coups adverses annoncés (`aria-live`), coupure signalée (S2-06) ; compte à rebours commun, joueur absent puis exclu, abandon (S3-04) | S2-09 ☑, S3-04 ☑ | ☑ |
| B4 Chat (rate limit, filtrage) | `Ludo\Chat\` (lecture par `ETag`, 10 messages par minute, filtrage, signalement → webhook `message.reported`) ; `ChatFeed` et `Chat` en salle d'attente et en partie ; cas INT-CHAT-01 à 03, SYNC-04, CONC-06, JS-CHAT-01 à 04 | S3-05 ☑ | ☑ |
| B4 Fin, classement, stats, revanche, historique, classement général | `RematchController` et `Ludo\Results\` ; écran de fin (`EndPanel`), invitations du salon, historique du profil, `/classement` ; cas INT-GAME-04 à 09, INT-RANKING-01 et 02, JS-RESULT-01 à 09, CONC-07 | S3-06 ☑ | ☑ |
| B4 ≥ 4 écrans auto-actualisés + ≥ 5 interactions locales | Écrans : salon, salle d'attente, partie, discussion (S3-05). Interactions sans serveur : filtres du salon, aperçu des coups, choix d'un personnage sur le plateau, coup mis en évidence depuis la liste, déplacement au clavier dans la grille, copie du code d'invitation | S2-04 à S2-09 ☑, S3-05 ☑ | ☑ |
| B4 Utilisable en 3G lente, aucune action en double | `game/intents.js` (une clé d'idempotence par intention), boutons inactifs pendant l'envoi ; sur 3G lente dans Chrome, 5 validations du même coup donnent 1 requête et 1 coup (session 29) ; cas JS-GAME-06, CONC-03 | S2-09 ☑, S3-16 | ☐ (poids des pages en S3-16) |
| Angle A ≥ 3 types d'actions | `Ludo\Rules\GameEngine` | S2-07, S3-02, S3-03 | ☑ (lancer et déplacer : S2-07 ; capacités : S3-02 ; cartes : S3-03) |
| Angle A aperçu client revérifié serveur | `apps/ludo/web/src/game/preview.js` et `rules.js` : calcul local sans requête ; serveur : `Ludo\Rules\` ; mêmes 72 cas en PHP et en JS (cas JS-GAME-02, RULE-MOVE, RULE-PASSIVE) | S2-07 ☑, S2-09 ☑ | ☑ |
| Angle A délai par tour + action auto | `TurnTimer`, `GameCommandHandler::expire`, `timers:tick` ; `Countdown` ; cas SYNC-08, 09 et 13 à 18, RULE-AUTO, CONC-04 | S3-04 | ☑ |
| Angle A rejeu pas à pas depuis la BDD | `GameReplay` et `ReplayController`, page `/salle/:id/rejeu` ; cas INT-REPLAY-01 à 05, JS-REPLAY-01 à 05, section « Rejeu » du parcours Chrome | S3-07 ☑ | ☑ |
| B5 SASS maison, tokens en maps → CSS custom props | frameworks/nyx-sass ([nyx-sass.md § 11](../architecture/nyx-sass.md#11-écarts-entre-la-conception-et-le-code-s1-14-35), 32 contrôles de compilation) | S1-14 | ☑ |
| B5 ≥ 5 mixins (dont breakpoints), ≥ 3 fonctions, utilitaires en boucles | idem (9 mixins, 7 fonctions, 94 classes utilitaires) | S1-14 | ☑ |
| B5 Grille responsive + ≥ 12 composants BEM | 14 blocs dans `frameworks/nyx-sass/src/components/` ([nyx-sass.md § 12](../architecture/nyx-sass.md#12-écarts-entre-la-conception-et-le-code-des-composants-s2-10-47)) ; comportement dans `frameworks/nyx-js/src/ui/` | S1-14, S2-10 | ☑ |
| B5 Thèmes clair/sombre, reduced motion, 2 supports | idem (page de test SASS-NAV-01 à 07 ; maquettes HF auditées en clair et en sombre) | S1-14, S4-04 | ☐ (thèmes et mouvement réduit livrés en S1-14 ; 2 supports en S4-04) |
| B5 Guide de style | page de doc | S4-05 | ☐ |
| B6 Clavier, focus visible, ordre logique | Plateau en grille ARIA (un seul arrêt, flèches), choix en deux temps, focus rendu à la consigne du tour ; `gridTarget` de nyx-js ; cas JS-GRID-01, JS-GAME-03 et 04 ; partie complète au clavier dans 3 navigateurs (session 29) | S2-09 ☑ | ☑ (audit complet en S4-04) |
| B6 ARIA live sans rafale | nyx-js | S3-09 | ☐ |
| B6 Gestion du focus par le framework | nyx-js | S1-11, S3-09 | ☐ (focus après changement de page fait en S1-11, cas JS-ROUT-04 ; reste le `FocusManager` : nœud disparu, fenêtre modale, S3-09) |
| B6 Contrastes, pas la couleur seule, formulaires | jeu | S0-17, S2-02 | ☐ (conception faite : 149 contrastes vérifiés, composants compris, couleur + forme + lettre ; reste l'implémentation S2-02) |
| B6 Audit RGAA 5 écrans + NVDA + taux + plan | docs/accessibilite | S4-04 | ☐ |
| B7 Grille de choix no code (≥ 5 critères, ≥ 2 plateformes) + ADR | docs/adr/007 | S0-16 | ☑ |
| B7 Webhooks HMAC ≥ 3 événements + routes admin à clé dédiée | `apps/ludo/api/src/Webhook/`, `src/Admin/` ; cas INT-HMAC-01 à 03, INT-ADMIN-01 à 05 | S2-12 | ☑ (`message.reported` est prêt et testé ; le jeu l'émettra avec le signalement, S3-05) |
| B7 ≥ 2 automatisations (déclencheur, condition, action) | nocode/ | S3-10, S3-11 | ☐ |
| B7 Outil interne + note d'amélioration | nocode/, docs/nocode | S3-12 | ☐ |
| B7 Mesure de sobriété | docs/nocode | S3-11 | ☐ |
| B7 ≥ 2 mécanismes de sécurité de l'intégration | Signature HMAC horodatée, clé d'administration à portée limitée, journal des envois ; vérifiés avec le vrai n8n (`scripts/cas-webhooks.mjs`) | S2-12 | ☑ |
| B8 Brique d'IA utile + fonctionnement démontré | API | S3-13 | ☐ |
| B8 Erreur / lenteur / indisponibilité + coût mesuré | docs | S3-13 | ☐ |
| B8 Service tiers, aucun secret côté client | API | S3-13 | ☐ |
| B8 RGPD : minimisation, information, conservation, export, suppression | API + docs | S3-14 | ☐ |

## Partie C — Qualité

| Exigence | Preuve | Ticket(s) | ✓ |
|---|---|---|---|
| Q1 Stratégie de tests par types, reliée aux cas d'usage et risques | [docs/qualite/strategie-tests.md](../qualite/strategie-tests.md) | S0-20 | ☑ |
| Q1 Cahiers au format unique | docs/qualite/cahiers/ (gabarit : [cahier-de-tests.md](../qualite/cahier-de-tests.md)) | S4-01 | ☐ (gabarit fait en S0-20) |
| Q1 15 cas PHP + 15 cas JS + 15 cas de règles | idem | S4-01 | ☐ |
| Q1 ≥ 5 scénarios de recette (≥ 2 no code) | docs/qualite/recette.md | S4-02 | ☐ |
| Q1 Campagne à chaque fin de sprint | revues de sprint ([Sprint 1 § 4](revues/sprint-1.md#4-campagne-de-vérification-du-sprint), [Sprint 2 § 4](revues/sprint-2.md#4-campagne-de-tests-du-29122026)) | S1-16, S2-13, S3-16 | ☐ (Sprints 1 et 2 faits ; Sprint 3 à venir) |
| Q1 Protocole d'anomalies + suivi | CONTRIBUTING.md § 6, [stratégie § 10](../qualite/strategie-tests.md#10-protocole-danomalies), [suivi-anomalies.md](../qualite/suivi-anomalies.md) | S4-02 | ☐ (protocole décrit en S0-20 ; suivi tenu : #121 et #122 au Sprint 1, #135 et #136 au Sprint 2) |
| Q1 Sécurité (préparées, échappement, rate limit, droits) | audit | S4-03 | ☐ |
| Q1 Lancement en une commande | [compose.yaml](../../compose.yaml), [docker.md](../architecture/docker.md), [verifier-docker.sh](../../scripts/verifier-docker.sh) | S1-01 | ☑ |
| Q2 Dépôt unique en dossiers distincts | arborescence | — | ☑ |
| Q2 Workflow Git documenté, main protégée, PR, Conventional Commits | CONTRIBUTING.md | — | ☑ |
| Q2 Tickets liés aux PR | « Closes #n » | tous | ☐ |
| Q2 ≥ 3 tags par framework + CHANGELOG | tags, CHANGELOG des 3 frameworks ([procédure](../architecture/integration-continue.md#7-publier-une-version-des-frameworks)) | S1-16, S2-13, S3-16, S4-08 | ☐ (2 sur 3 : `*-v0.1.0` en S1-16, `*-v0.2.0` en S2-13) |
| Q2 CI : lint PHP, PHPStan, tests PHP et JS, compilation SASS, règle d'or | [.github/workflows/ci.yml](../../.github/workflows/ci.yml), [integration-continue.md](../architecture/integration-continue.md) | S1-16 | ☑ |
| Q3 Fichier d'instructions IA versionné | CLAUDE.md | — | ☑ |
| Q3 Journal ≥ 5 sessions d'IA | docs/ia/journal-sessions-ia.md | R-02 | ☐ |
| Q3 Comparaison IA / sans IA | docs/ia/comparaison.md | S4-09 | ☐ |
| Q3 Cœur des frameworks expliqué ligne par ligne | EXPLICATIONS.md + oral | S5-01 | ☐ |
| Q4 Doc utilisateur par profils, 2 formats, accessible | docs/utilisateur | S4-07 | ☐ |
| Q4 Support d'accompagnement 10 min | docs/utilisateur | S4-07 | ☐ |

## Organisation

| Exigence | Preuve | ✓ |
|---|---|---|
| Méthode agile, backlog, revues, rétros dans un outil | GitHub Projects + docs/pilotage/revues ([Sprint 0](revues/sprint-0.md), [Sprint 1](revues/sprint-1.md)) | ☐ (revues S0 et S1 faites, à tenir à chaque sprint) |
| Journal de contribution hebdomadaire | docs/pilotage/journal-contribution.md | ☐ |
| Note de positionnement (3-5 p) | dossier | ☐ |
| Aucun secret, .env.example | .gitignore, .env.example | ☑ |
| Déclaration d'usage de l'IA | docs/ia/declaration-usage.md | ☐ |

## Les 9 rendus du 19/01/2027

| # | Rendu | Ticket | ✓ |
|---|---|---|---|
| 1 | Dossier de conception et de développement (PDF 25-40 p) | S4-11 | ☐ |
| 2 | Dépôt de code (lecture) | — | ☐ |
| 3 | Solution fonctionnelle (une commande + 4 comptes de test) | S4-13 | ☐ |
| 4 | Documentation des frameworks + OpenAPI | S4-06 | ☐ |
| 5 | Rapport qualité et accessibilité (PDF) | S4-10 | ☐ |
| 6 | Outils no code (accès + exports) | S3-10…12 | ☐ |
| 7 | Documentation utilisateur + support d'accompagnement | S4-07 | ☐ |
| 8 | Outil de pilotage (lien en lecture) | — | ☐ |
| 9 | Support de soutenance (PDF) + vidéo ≤ 3 min | S4-12 | ☐ |
