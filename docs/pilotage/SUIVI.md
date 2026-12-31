# Suivi d'avancement

> **À lire en premier à chaque session** (voir CLAUDE.md § 1). Mis à jour à la fin de chaque session.

## État actuel

| | |
|---|---|
| **Date de mise à jour** | 31/12/2026 (session 40) |
| **Sprint en cours** | Sprint 3 — S3-07 en revue, S3-01 à S3-06 terminés ; Sprint 2 clos à 13 tickets sur 13 ([revue](revues/sprint-2.md)) ; Sprint 1 clos à 16 sur 16 ([revue](revues/sprint-1.md)) |
| **Prochain jalon** | Démonstration intégrée J4 et v0.3.0 le 12/01 (tags v0.2.0 posés le 29/12) |
| **Tableau** | https://github.com/users/bechirchaben/projects/3 (vues : Kanban, Sprints, Sprint en cours, Roadmap) |
| **Backlog** | 84 tickets — index : [BACKLOG.md](BACKLOG.md), source : `scripts/backlog.json` |

## Prochaines actions (dans l'ordre)

1. **S3-07** (#57) : valider les points déduits, voir [decisions.md](decisions.md), et fusionner la PR.
2. **S0-01** (#1, action C1 de la rétrospective du Sprint 2) : rendre le projet n°3 visible, envoyer le message de validation (brouillon prêt, session 3), puis archiver la réponse dans decisions.md. **Échéance : aujourd'hui, 31/12.**
3. **S3-08** (#58) : Tour Nocturne, cycle jour et nuit. Avant S3-09 : écoute avec NVDA et Firefox (action C2).
4. **Points laissés par les Sprints 1 et 2** :
   - commande `purge` (S3-14) à livrer : le planificateur la signale absente, en une ligne ;
   - limite générale de 120 requêtes par minute (`RATE_LIMIT_PER_MINUTE`) : posée sur le profil et le salon ; à poser sur chaque nouvelle route ;
   - S3-10 : un message rétabli puis signalé de nouveau ne doit pas être masqué automatiquement une seconde fois ;
   - `Toaster` : passer par la file d'annonces (prop `announce`) et retirer `role="status"` avec S3-09 ;
   - Tour Nocturne (S3-08) : transmettre la nuit à `MoveRules`, `AbilityRules` et `CardRules` dans `GameEngine`, `GameReducer` et `GameViewBuilder` ; l'aperçu client la lit déjà dans la vue ; rendre *Éclipse* et le Paquet Sombre jouables, et défausser les cartes sombres dans leur paquet ;
   - lenteur sur Windows : par le dossier partagé, l'API répond en 460 ms au lieu de 25 ms. Pour la vidéo et la soutenance, placer le dépôt dans le système de fichiers de WSL (à essayer avec S4).
5. **Actions reconduites du Sprint 1** : noter l'heure de début et de fin de chaque session dans le [journal de contribution](journal-contribution.md) (B2) ; CI exigée avant fusion (B3) : réglage du jeu de règles de `main` proposé, **pas encore approuvé**.

## Sessions

### Session 40 — 31/12/2026 — Rejeu pas à pas (S3-07)
**Fait** :
- **Ouverture.** PR #143 fusionnée (#56 terminé), choix de la fin de partie et du classement validés, CI de `main` verte ; #57 passé en cours, branche `feat/57-rejeu`.
- **Serveur** : [GameReplay.php](../../apps/ludo/api/src/Game/GameReplay.php) rejoue `moves` avec le réducteur de la partie, et refuse un historique qui ne redonne pas le classement enregistré ; projection du plateau partagée avec la partie en cours ([BoardProjection.php](../../apps/ludo/api/src/Game/BoardProjection.php)).
- **Écran** : page `/salle/:id/rejeu` ([replay-page.js](../../apps/ludo/web/src/pages/replay-page.js)), curseur, début, précédent, lecture et pause, suivant, fin ; flèche et contour du dernier coup ; liens « Revoir » dans l'historique et l'écran de fin.
- **Tests** : INT-REPLAY-01 à 05, JS-REPLAY-01 à 05, section « Rejeu » du parcours Chrome ; 43 mutants, 42 détectés, le dernier est équivalent. Une partie entière jouée par l'API : 223 états relevés, aucun écart avec le rejeu.

**En cours** : PR de S3-07 en revue.

**Prochaine étape** : valider les points déduits, fusionner, puis S3-08.

**Blocages** : Docker Desktop ne répond plus sur le poste ; pile Docker vérifiée par la CI. Message de validation de S0-01 à envoyer aujourd'hui.

### Session 39 — 31/12/2026 — Fin de partie, revanche et classement (S3-06)
**Fait** :
- **Ouverture.** PR #142 fusionnée (#55 terminé), choix de la discussion validés, CI de `main` verte ; #56 passé en cours, branche `feat/56-fin-de-partie`.
- **Serveur** : vue `v_leaderboard` ([0006_classement.sql](../../apps/ludo/api/migrations/0006_classement.sql)), revanche et invitations ([RematchController.php](../../apps/ludo/api/src/Lobby/RematchController.php)), historique et classement ([DatabaseResultsRepository.php](../../apps/ludo/api/src/Results/DatabaseResultsRepository.php)), statistiques de la partie calculées depuis `moves`.
- **Écrans** : fin de partie ([end-panel.js](../../apps/ludo/web/src/ui/end-panel.js)), invitations dans le salon, historique dans le profil, page `/classement` paginée et triée.
- **Tests** : INT-GAME-04 à 09, INT-RANKING-01 et 02, JS-RESULT-01 à 09, CONC-07 ; deux sections de plus dans le parcours Chrome ; 44 mutants, 42 détectés, les 2 autres sont équivalents.
- **Défaut trouvé par le parcours** : le bouton « Accepter » débordait à 320 avec un pseudonyme de 20 caractères. Corrigé.

**En cours** : PR de S3-06 en revue.

**Prochaine étape** : valider les points déduits, fusionner, puis S3-07.

**Blocages** : Docker Desktop ne répond plus sur le poste ; vérification locale avec PHP et un PostgreSQL 16 portable, puis pile Docker par la CI. Message de validation de S0-01 à envoyer aujourd'hui.

### Session 38 — 31/12/2026 — Discussion et signalements (S3-05)
**Fait** :
- **Ouverture.** PR #141 fusionnée (#54 terminé), choix du minuteur et de l'abandon validés, CI de `main` verte ; #55 passé en cours, branche `feat/55-chat`.
- **Serveur** : [ChatController.php](../../apps/ludo/api/src/Chat/ChatController.php), lecture avec `ETag`, 10 messages par minute, filtrage, signalement compté une fois ; webhook `message.reported` émis par le jeu.
- **Écran** : panneau « Discussion » en salle d'attente et en partie, non-lus, annonces au plus toutes les 30 s, signalement au clavier ([chat-feed.js](../../apps/ludo/web/src/chat/chat-feed.js), [chat.js](../../apps/ludo/web/src/ui/chat.js)).
- **Tests** : INT-CHAT-01 à 03, SYNC-04, JS-CHAT-01 à 04, CONC-06 ; section « Discussion » du parcours Chrome ; 42 mutants, 42 détectés.
- **Défaut trouvé par la CI** : le panneau restait replié pour l'hôte qui vient de créer sa salle. Corrigé dans la même PR.

**En cours** : PR de S3-05 en revue.

**Prochaine étape** : valider les points déduits, fusionner, puis S3-06.

**Blocages** : Docker Desktop ne répond plus sur le poste (aucun conteneur ne démarre ni ne s'arrête) ; la pile a été vérifiée par la CI. Message de validation de S0-01 à envoyer aujourd'hui.

### Session 37 — 31/12/2026 — Minuteur, action automatique et abandon (S3-04)
**Fait** :
- **Ouverture.** PR #140 fusionnée (#53 terminé), règles des cartes et limite de 40 tours validées, CI de `main` verte ; #54 passé en cours, branche `feat/54-minuteur`.
- **Serveur** : [TurnTimer.php](../../apps/ludo/api/src/Game/TurnTimer.php), 30 s par décision ; échéance vérifiée par `/state`, par chaque commande et par [timers:tick](../../apps/ludo/api/src/Game/PlayTimeoutsCommand.php) ; abandon toujours accepté ; `bin/nyx` exécute les tâches différées.
- **Écran** : compte à rebours commun, annonces à 10 s et 5 s pour le joueur concerné, joueurs absents, avertissement avant l'exclusion, « Abandonner » avec confirmation, partie regardée après le départ ([presence.js](../../apps/ludo/web/src/game/presence.js)).
- **Tests** : SYNC-08, 09 et 13 à 18, INT-GAME-01 à 03, CONC-04 et 05, JS-GAME-13 et 14 ; parcours Chrome complété ; 26 mutants, 25 détectés. Le dernier change seulement le décompte affiché quand une autre requête joue juste avant `timers:tick`.
- **Pile neuve** : des parties sans aucun spectateur avancent et se terminent grâce au planificateur.

**En cours** : PR de S3-04 en revue.

**Prochaine étape** : valider les points déduits, fusionner, puis S3-05.

**Blocages** : aucun. Message de validation de S0-01 à envoyer aujourd'hui.

### Session 36 — 31/12/2026 — Cartes du Paquet Jour et pièges (S3-03)
**Fait** :
- **Ouverture.** PR #139 fusionnée (#52 terminé), choix des capacités validés, CI de `main` verte ; #53 passé en cours, branche `feat/53-cartes`.
- **Règles** : [CardRules.php](../../apps/ludo/api/src/Rules/CardRules.php) et [card-plays.js](../../apps/ludo/web/src/game/card-plays.js) ; malédiction, dé choisi, tour bonus, tour passé et pièges dans le moteur.
- **API** : action `play_card` ; pièges, tour bonus et tour passé dans la vue de tous.
- **Écran** : bouton « Jouer » sur chaque carte, choix dans la carte ou sur le plateau, raison écrite quand c'est impossible ; pièges dessinés et nommés.
- **Tests** : 52 cas partagés RULE-CARD-01 à 52, 10 cas de moteur, INT-ACTION-10 et 11 ; 244 tests PHP, 523 tests JS ; 89 mutants, 89 détectés ; parcours Chrome sur un clone neuf.
- **Durée des parties** : avec cartes et capacités, 48 % (3 joueurs) et 33 % (4 joueurs) des parties simulées sont gagnées avant la limite, contre 91 % et 96 % sans.

**En cours** : PR de S3-03 en revue.

**Prochaine étape** : valider les règles déduites, fusionner, puis S3-04.

**Blocages** : aucun. Message de validation de S0-01 à envoyer aujourd'hui.

### Session 35 — 31/12/2026 — Capacités actives des 4 personnages (S3-02)
**Fait** :
- **Ouverture.** PR #138 fusionnée (#51 terminé), choix des passifs validés ; #52 passé en cours, branche `feat/52-capacites`.
- **Règles** : [AbilityRules.php](../../apps/ludo/api/src/Rules/AbilityRules.php) et [abilities.js](../../apps/ludo/web/src/game/abilities.js) énumèrent les cibles ; la même liste propose et vérifie.
- **API** : action `use_ability` ; [GameAction.php](../../apps/ludo/api/src/Game/GameAction.php) (patron Command) ; carte volée connue du voleur et du volé seulement.
- **Écran** : bouton « Capacité… », choix du personnage et de la cible, dans la liste ou sur le plateau, au clavier ou à la souris.
- **CI réparée** : l'image PHP ne se construisait plus (`musl` de l'image plus ancien que celui du dépôt Alpine) ; [Dockerfile](../../docker/php/Dockerfile) corrigé, construction sans cache vérifiée.
- **Tests** : 49 cas partagés RULE-ABIL-01 à 49 ; 231 tests PHP, 459 tests JS ; 74 mutants, 74 détectés, dont 2 après correction d'un cas.
- **Délai remesuré** : un coup adverse s'affiche en 2,7 s par le dossier partagé Windows, en moins de 2 s avec le code sur un volume Docker (37 vérifications sur 37). Le jeu n'est pas en cause.

**En cours** : PR de S3-02 en revue.

**Prochaine étape** : valider les règles déduites, fusionner, puis S3-03.

**Blocages** : aucun. Message de validation de S0-01 à envoyer aujourd'hui.

### Session 34 — 29/12/2026 — Passifs des personnages et parcours Chrome dans la CI (S3-01)
**Fait** :
- **Ouverture.** PR #137 fusionnée (#50 terminé), choix de S2-13 validés ; tags `php-v0.2.0`, `js-v0.2.0` et `sass-v0.2.0` posés, CI de `main` verte ; #51 passé en cours, branche `feat/51-passifs`.
- **Règles** : [TargetRules.php](../../apps/ludo/api/src/Rules/TargetRules.php) et [targets.js](../../apps/ludo/web/src/game/targets.js) ; case en plus du Voleur la nuit dans les coups légaux.
- **Plateau** : nom et passif du personnage survolé ou qui a le focus (US-24).
- **Tests** : 30 cas partagés RULE-PASSIVE-01 à 30 ; 222 tests PHP, 397 tests JS ; 37 mutants, 37 détectés, dont un après avoir ajouté un cas.
- **À remesurer** : affichage d'un coup adverse en 2,8 s au lieu de 2 s sur un poste saturé (`/api/health` à 0,9 s) ; même durée avec le code de `main`.
- **Action C3** : [parcours-jeu.mjs](../../scripts/parcours-jeu.mjs), dans la CI : trois joueurs, clavier seul, pseudonymes de 20 caractères.

**En cours** : PR de S3-01 en revue.

**Prochaine étape** : valider les choix de S3-01, fusionner, puis S3-02.

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 33 — 29/12/2026 — Version 0.2.0 et revue du Sprint 2 (S2-13)
**Fait** :
- **Ouverture.** PR #134 fusionnée (#49 terminé), choix de S2-12 validés ; #50 passé en cours, branche `chore/50-version-0-2-0`.
- **Version 0.2.0** : CHANGELOG et README des trois frameworks ; tags à poser après la fusion.
- **Campagne** sur un clone neuf de `main` : 221 tests PHP, 364 tests JS, toutes les suites de la CI, 251 vérifications dans Chrome.
- **REC-01** : trois inscriptions, salon, salle et partie complète, au clavier et sans rechargement.
- **Anomalies** : #135 et #136 enregistrées ; #135 n'était corrigée qu'en partie, correction terminée.
- **Revue et rétrospective** : [sprint-2.md](revues/sprint-2.md), 13 tickets sur 13, actions C1 à C3.

**En cours** : PR de S2-13 en revue.

**Prochaine étape** : valider, fusionner, poser les tags, puis S3-01.

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12. Écoute avec NVDA à faire par une personne.

### Session 32 — 29/12/2026 — Webhooks signés et routes d'administration (S2-12)
**Fait** :
- **Ouverture.** PR #133 fusionnée (#48 terminé), choix de la mini-application validés ; #49 passé en cours, branche `feat/49-webhooks-admin`.
- **nyx-php** : `HmacSigner`, `CurlHttpClient`, `ApiKeyMiddleware` ([nyx-php.md § 10.9](../architecture/nyx-php.md#109-clé-dapi-client-http-et-signature-s2-12-49)).
- **Webhooks** ([src/Webhook/](../../apps/ludo/api/src/Webhook/)) : 3 événements signés, 5 tentatives, journal `webhook_logs`, commande `webhooks:retry`.
- **Administration** ([src/Admin/](../../apps/ludo/api/src/Admin/)) : signalements, masquage, rétablissement, statistiques.
- **n8n** ([evenements-verifies.json](../../nocode/evenements-verifies.json)) : vérifie la signature et l'horodatage, ignore les doublons ; installé par [installer-n8n.sh](../../scripts/installer-n8n.sh).
- **Tests** : 26 tests PHP ajoutés, 221 au total ; 17 contrôles avec le vrai n8n ([cas-webhooks.mjs](../../scripts/cas-webhooks.mjs)), dans la CI.
- **Contre-épreuves** : 50 mutants, 50 détectés, dont un après avoir complété un test.
- **Panne de n8n essayée** : inscription en 0,59 s, puis envoi repris par le planificateur, accepté à la 2e tentative.

**En cours** : PR de S2-12 en revue.

**Prochaine étape** : valider les choix de S2-12, fusionner, puis S2-13.

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 31 — 29/12/2026 — Mini-application de démonstration (S2-11)
**Fait** :
- **Ouverture.** PR #132 fusionnée (#47 terminé), choix des composants validés ; #48 passé en cours, branche `feat/48-todo-demo`.
- **Mini-application** ([apps/todo-demo](../../apps/todo-demo/README.md)) : liste de tâches en 243 lignes, sans aucune modification des frameworks.
- **Script** ([demo.mjs](../../scripts/demo.mjs)) : sert l'application sans le jeu, ou la vérifie dans Chrome.
- **Tests** : 7 tests JS (JS-TODO-01 et 02), 364 au total ; parcours Chrome de 16 contrôles (JS-TODO-NAV), dans la CI.
- **STAT-07** : moins de 300 lignes et aucun lien avec le jeu.
- **Contre-épreuves** : 25 mutants, 25 détectés.

**En cours** : PR de S2-11 en revue.

**Prochaine étape** : valider les choix de S2-11, fusionner, puis S2-12.

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 30 — 29/12/2026 — Composants de nyx-sass et de nyx-js (S2-10)
**Fait** :
- **Ouverture.** PR #131 fusionnée (#46 terminé), choix de l'écran de partie validés ; #47 passé en cours, branche `feat/47-composants-sass`.
- **nyx-sass** ([components/](../../frameworks/nyx-sass/src/components/)) : 14 blocs BEM, réglables par propriétés CSS.
- **nyx-js** ([src/ui/](../../frameworks/nyx-js/src/ui/)) : `Modal`, `Tabs`, `Toaster`, `Countdown`, `Disclosure`.
- **Jeu** : `_composants-provisoires.scss` supprimé ; confirmation de départ en `Modal`, notifications en `Toaster`, avec une icône par type.
- **Contrastes** : 149 couples, 0 échec ; thème nuit et sièges lus dans le SASS du jeu.
- **Tests** : 38 tests JS ajoutés (JS-UI-01 à 05), 357 au total ; 32 contrôles SASS ; page `ui.html` (JS-UI-NAV-01 à 10) sous 6 réglages, dans la CI.
- **Contre-épreuves** : 70 mutants, 70 détectés.
- **Vérifié dans Chrome** (hors CI) : salon, salle d'attente, écran de partie, synchronisation, et une partie complète à 3 navigateurs.
- **Documents mis à jour** : decisions.md, EXIGENCES, nyx-sass.md, nyx-js.md, composants.md, charte.md, strategie-tests.md, integration-continue.md.

**En cours** : PR de S2-10 en revue.

**Prochaine étape** : valider les choix de S2-10, fusionner, puis S2-11.

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 29 — 29/12/2026 — Écran de partie : plateau accessible et aperçu des coups (S2-09)
**Fait** :
- **Ouverture.** PR #130 fusionnée (#45 terminé), choix des actions de jeu validés ; #46 passé en cours, branche `feat/46-ecran-jeu`.
- **Écran** ([game-screen.js](../../apps/ludo/web/src/pages/game-screen.js)) : plateau, dé, coups possibles, main, joueurs, journal ; même adresse que la salle d'attente.
- **Plateau** ([ui/board.js](../../apps/ludo/web/src/ui/board.js)) : grille ARIA de 89 cases, un seul arrêt de tabulation, choix en deux temps.
- **Aperçu** ([preview.js](../../apps/ludo/web/src/game/preview.js)) : calculé sans requête, avec les règles de S2-07.
- **Double action** : boutons inactifs pendant l'envoi, une clé d'idempotence par intention.
- **nyx-js** : `gridTarget` (CHANGELOG, « Non publié »).
- **Styles** : socle commun (`_socle.scss`) séparé des écrans, pour que les maquettes ne changent plus avec eux.
- **Tests** : 38 tests JS ajoutés (JS-GAME-01 à 08, JS-GRID-01), 319 au total.
- **Contre-épreuves** : 49 mutants, 49 détectés.
- **Vérifié dans Chrome** (hors CI) : deux parties complètes à 3 navigateurs, au clavier seul ; 3G lente ; coupure pendant l'envoi ; 320 à 1440 de large ; parcours du salon, de la salle d'attente et de la synchronisation rejoués.
- **Documents mis à jour** : decisions.md, EXIGENCES, strategie-tests.md, cahier-de-tests.md, synchronisation.md, nyx-js.md, composants.md.

**En cours** : PR de S2-09 en revue.

**Prochaine étape** : valider les choix de S2-09, fusionner, puis S2-10.

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 28 — 29/12/2026 — Actions de jeu par l'API, victoire à 2 personnages (S2-08)
**Fait** :
- **Ouverture.** PR #129 fusionnée (#44 terminé), choix du moteur validés ; #45 passé en cours, branche `feat/45-actions-partie`.
- **Règle changée** : victoire à **2 personnages** arrivés (règles v1.1), dans le moteur, le jeu de démonstration, le contrat et les maquettes de fin de partie.
- **API** ([GameCommandHandler.php](../../apps/ludo/api/src/Game/GameCommandHandler.php)) : `POST /api/games/{id}/actions` (lancer, déplacer) ; verrou, version, clé d'idempotence ; événements, état et version écrits ensemble.
- **Journal des refus** (`action_logs`), écrit après l'annulation de la transaction.
- **Vue** : `board`, `turn` et `result` remplis ; une partie jouée par l'API se rejoue à l'identique depuis la base.
- **Concurrence** : [cas-concurrence.mjs](../../scripts/cas-concurrence.mjs), CONC-01 à 03, ajouté à la CI.
- **Tests** : 10 tests PHP (INT-ACTION-01 à 07, INT-X1-01, INT-X2-01, INT-X17-01) ; 195 tests PHP sur PostgreSQL, 0 ignoré ; PHPStan niveau 9.
- **Contre-épreuves** : 45 mutants de S2-08, 43 détectés, 2 sans effet observable ; 71 mutants du moteur, 71 détectés après le changement de règle.

**En cours** : PR de S2-08 en revue.

**Prochaine étape** : valider les choix de S2-08, fusionner, puis S2-09.

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 27 — 29/12/2026 — Moteur de règles : Ludo classique (S2-07)
**Fait** :
- **Ouverture.** PR #128 fusionnée (#43 terminé), choix de la synchronisation validés ; #44 passé en cours, branche `feat/44-moteur-regles`.
- **Moteur PHP** ([apps/ludo/api/src/Rules/](../../apps/ludo/api/src/Rules/)) : domaine pur, sans HTTP ni SQL ; coups légaux, captures, blocages, trois 6, pioche, action automatique, exclusion, abandon, limite de 40 tours, classement ; événements appliqués par un seul réducteur, qui sert aussi au rejeu.
- **Règles JavaScript** ([rules.js](../../apps/ludo/web/src/game/rules.js)) : mêmes coups légaux, pour l'aperçu de S2-09.
- **Cas communs** ([rule-cases.json](../../apps/ludo/shared/rule-cases.json)) : 42 cas lus par les deux suites, dont RULE-T1 à T7.
- **Constat à trancher** : aucune des 6 000 parties simulées n'est gagnée à 4 personnages avant la limite de 40 tours.
- **Tests** : 21 tests PHP (RULE-T, MOVE, TURN, AUTO, END, REPLAY), 45 tests JS.
- **Contre-épreuves** : 71 mutants, 71 détectés ; la première série en laissait survivre 9. Comparaison PHP et JS sur 40 000 positions : 0 écart.
- **Vérifications** : 185 tests PHP sur PostgreSQL, 0 ignoré ; 281 tests JS ; PHPStan niveau 9.
- **Documents mis à jour** : decisions.md, modele-de-donnees.md (§ 6), machines-a-etats.md (§ 7), regles-du-jeu.md, strategie-tests.md, cahier-de-tests.md, integration-continue.md, EXIGENCES.

**En cours** : PR de S2-07 en revue.

**Prochaine étape** : valider les choix de S2-07, trancher la condition de victoire, fusionner, puis S2-08.

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 26 — 29/12/2026 — Synchronisation : état versionné, interrogation adaptative (S2-06)
**Fait** :
- **Ouverture.** PR #127 fusionnée (#42 terminé), choix de la salle d'attente validés ; #43 passé en cours, branche `feat/43-synchronisation`.
- **Client** : `GameSync` ([apps/ludo/web/src/sync/game-sync.js](../../apps/ludo/web/src/sync/game-sync.js)) : rythme selon la situation, versions, réveil à l'échéance corrigé de l'écart d'horloge, connexion perdue et rétablie ; `/salle/:id` l'utilise, l'écran de partie (S2-09) le réutilisera.
- **nyx-js** : `Poller` respecte `Retry-After` ; `HttpClient` accepte `maxAttempts` par requête (CHANGELOG, « Non publié »).
- **API** : `serverTime` à la milliseconde.
- **Défaut ancien corrigé** : un pseudonyme long faisait déborder l'en-tête à 320 px.
- **Tests** : 3 tests d'API (SYNC-01 à 03), 16 tests JS (JS-SYNC-01 à 04) ; tests ajoutés au `Poller` et au client HTTP.
- **Contre-épreuves** : 41 mutants (38 JS, 3 PHP), 41 détectés ; la première série JS en laissait survivre 4, d'où des tests ajoutés.
- **Vérifications** : 164 tests PHP sur PostgreSQL, 0 ignoré ; PHPStan niveau 9 ; 236 tests JS ; parcours dans Chrome : synchronisation (17 vérifications : onglet masqué, hors ligne, serveur injoignable, 3G lente, ralenti), salle d'attente (33) et salon (43) rejoués.
- **Documents mis à jour** : decisions.md, synchronisation.md, nyx-js.md, openapi.yaml, contrat-api.md, EXIGENCES, strategie-tests.md, integration-continue.md.

**En cours** : PR de S2-06 en revue.

**Prochaine étape** : valider les choix de S2-06, fusionner, puis S2-07 (moteur de règles).

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 25 — 29/12/2026 — Salle d'attente : prêt, lancement, départ, hôte (S2-05)
**Fait** :
- **Ouverture.** PR #126 fusionnée (#41 terminé), choix du salon validés ; #42 passé en cours, branche `feat/42-salle-attente`.
- **API** ([apps/ludo/api/src/Lobby/](../../apps/ludo/api/src/Lobby/), [apps/ludo/api/src/Game/](../../apps/ludo/api/src/Game/)) : `POST /ready`, `/leave`, `/start` et `GET /state?since=` (304) sous `/api/games/{id}` ; transfert d'hôte ; tirages du lancement enregistrés dans `game_started` ; vue par joueur en un seul endroit (`GameViewBuilder`) ; commande `rooms:expire`.
- **nyx-php** : règle de validation `boolean` (CHANGELOG, « Non publié »).
- **Client** : `/salle/:id` en direct (maquette E3), interrogée toutes les 2 s : bascule « Je suis prêt », « Lancer la partie » avec sa raison, « Quitter la salle » confirmé, annonces, reprise après coupure, écran « La partie commence ».
- **Défaut évité** : le verrou `FOR UPDATE` posé sur le joueur par S2-04 bloquait le transfert d'hôte (clé étrangère) ; remplacé par `FOR NO KEY UPDATE`, avec un test à deux connexions.
- **Tests** : 15 tests d'API (INT-ROOM-04 et 05), 15 tests JS (JS-ROOM-01 à 04).
- **Contre-épreuves** : 45 mutants (36 PHP, 9 client), 45 détectés ; une première série en laissait survivre 2 (rôle d'hôte redistribué à chaque départ, lancement annoncé deux fois), d'où 1 test ajouté et 1 complété.
- **Vérifications** : 162 tests PHP sur PostgreSQL, 0 ignoré ; PHPStan niveau 9 ; 218 tests JS ; contrôles statiques 6 sur 6 ; contrat OpenAPI validé (Redocly) ; parcours dans Chrome (33 vérifications avec quatre comptes) ; cinq lancements simultanés : un seul accepté ; clone neuf avec la pile Docker.
- **Documents mis à jour** : decisions.md, openapi.yaml, contrat-api.md, concurrence.md, synchronisation.md, docker.md, nyx-php.md, EXIGENCES (B4 salle d'attente), strategie-tests.md, integration-continue.md, registre RGPD (10 règles), CLAUDE.md (§ 9).

**En cours** : PR de S2-05 en revue.

**Prochaine étape** : valider les choix de S2-05, fusionner, puis S2-06 (synchronisation).

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 24 — 29/12/2026 — Salon : parties ouvertes, création, code d'invitation (S2-04)
**Fait** :
- **Ouverture.** PR #125 fusionnée (#40 terminé), choix du profil validés ; #41 passé en cours, branche `feat/41-salon`.
- **API** ([apps/ludo/api/src/Lobby/](../../apps/ludo/api/src/Lobby/)) : `GET /api/games` (parties publiques en attente, joueurs en ligne, `ETag` et 304), `POST /api/games` (partie publique ou privée, code de 6 caractères), `POST /api/games/join` (par identifiant ou par code, idempotent, limite dédiée de 10 essais par minute) ; transactions avec verrous `FOR UPDATE`, 503 `GAME_BUSY`.
- **nyx-js** : `Poller` (prévu en S2-06) : pas de chevauchement, pause onglet masqué ou hors ligne, attente doublée plafonnée avec ±20 % d'aléa, options vérifiées par `checkArgs` (CHANGELOG, « Non publié »).
- **Client** : `/salon` (maquette E2) mis à jour toutes les 3 s sans rechargement, recherche et tri locaux, création publique ou privée, rejoindre depuis la liste ou par code, joueurs en ligne, bandeau « Connexion perdue » ; `/salle/:id` provisoire (joueurs avec marqueurs de siège forme + lettre, code, « Copier le code »).
- **Tests** : 11 tests d'API (INT-ROOM-01 à 03), 13 tests JS du salon (JS-LOBBY-01 à 03), 14 tests du `Poller` (JS-POLLER-01 à 03).
- **Contre-épreuves** : 54 mutants, 54 détectés (31 PHP, 12 client, 11 `Poller`) ; une première série en laissait survivre 5, d'où 4 tests complétés.
- **Vérifications** : 147 tests PHP sur PostgreSQL, 0 ignoré ; PHPStan niveau 9 ; 203 tests JS ; contrôles statiques 6 sur 6 ; contrat OpenAPI validé (Redocly) ; parcours dans Chrome (43 vérifications avec quatre comptes : partie d'un autre visible en moins de 3,5 s, 304, partie privée jamais listée, filtres sans requête, code tapé en minuscules avec espaces, copie du code, rechargement, coupure du réseau ; mobile 375 px, thèmes clair et sombre).
- **Documents mis à jour** : decisions.md, openapi.yaml, contrat-api.md, nyx-js.md (§ 15.6), EXIGENCES (B4 salon), strategie-tests.md, integration-continue.md.

**En cours** : PR de S2-04 en revue.

**Prochaine étape** : valider les choix de S2-04, fusionner, puis S2-05 (salle d'attente).

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 23 — 28/12/2026 — Profil : pseudonyme, avatar, statistiques (S2-03)
**Fait** :
- **Ouverture.** PR #124 fusionnée (#39 terminé), choix des comptes validés ; #40 passé en cours, branche `feat/40-profil`.
- **API** : `GET /api/me` (profil, `no-store`), `PATCH /api/me` (pseudonyme et/ou avatar, 422, 409), `GET /api/avatars` (publique, en cache un jour) ; statistiques par une requête d'agrégation (`COUNT` et `FILTER`) ; règles du pseudonyme partagées avec l'inscription (`AccountRules`) ; limite générale de débit sur ces routes.
- **Client** : page `/profil` (maquette E6) : identité modifiable, avatar choisi au clavier (boutons radio natifs), trois tuiles de statistiques ; navigation Salon / Profil et avatar dans l'en-tête ; la session suit le profil modifié ; jeton expiré : retour à la connexion.
- **Tests** : 5 tests d'API (INT-PROFILE-01 à 03), 7 tests JS (JS-PROFILE-01 à 03).
- **Contre-épreuves** : 23 mutants, 23 détectés (16 PHP, 7 JS).
- **Vérifications** : 136 tests PHP sur PostgreSQL, 0 ignoré ; PHPStan niveau 9 ; 176 tests JS ; contrôles statiques 6 sur 6 ; contrat OpenAPI validé (Redocly) ; parcours dans Chrome (35 vérifications ; statistiques comparées à une requête SQL écrite autrement ; thèmes clair et sombre comparés à la maquette E6) ; parcours de S2-02 toujours vert (31 sur 31) ; clone neuf avec la pile Docker.
- **Documents mis à jour** : decisions.md, openapi.yaml, EXIGENCES (B4 terminé), strategie-tests.md, integration-continue.md, registre RGPD, comptes-test.md.

**En cours** : PR de S2-03 en revue.

**Prochaine étape** : valider les choix de S2-03, fusionner, puis S2-04 (salon).

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.

### Session 22 — 28/12/2026 — Comptes : inscription, connexion, déconnexion (S2-02)
**Fait** :
- **Ouverture.** PR #123 fusionnée (#38 terminé), choix du schéma et du jeu de démonstration validés ; #39 passé en cours, branche `feat/39-comptes`.
- **API** ([apps/ludo/api/src/Account/](../../apps/ludo/api/src/Account/)) : `POST /api/auth/register` (201), `POST /api/auth/login` (200), `POST /api/auth/logout` (204). Jetons hachés en base, expiration glissante plafonnée, révocation à la déconnexion ; 409 `VALUE_TAKEN` ; 401 identique pour un mauvais mot de passe, un e-mail inconnu et un compte supprimé ; 10 essais par minute et par IP ; événement `UserRegistered` après validation.
- **nyx-php** : `SlidingWindowRateLimiter` passe par `Connection` (CHANGELOG, « Non publié »).
- **Client du jeu** ([apps/ludo/web/src/](../../apps/ludo/web/src/)) : premiers écrans sur nyx-js, `/connexion`, `/inscription`, salon provisoire et page introuvable ; gardes du routeur ; erreurs annoncées (bandeau `role=alert`, erreur sous le champ, focus) ; notifications `role=status` ; session sans e-mail.
- **Tests** : 9 tests d'API (cas INT-AUTH-01 à 03, classe [ApiTestCase](../../apps/ludo/api/tests/Support/ApiTestCase.php) qui passe une vraie requête dans le noyau), 13 tests JS (JS-AUTH-01 à 05) ; la CI exécute maintenant les tests JS du jeu.
- **Contre-épreuves** : 20 mutants, 20 détectés (15 PHP, 5 JS).
- **Vérifications** : 131 tests PHP sur PostgreSQL, 0 ignoré ; PHPStan niveau 9 ; contrôles statiques 6 sur 6 ; parcours dans Chrome (31 vérifications, thèmes clair et sombre comparés à la maquette E1) ; clone neuf avec la pile Docker.
- **Documents mis à jour** : decisions.md, ADR 003 (précision), CHANGELOG et architecture de nyx-php, integration-continue.md, strategie-tests.md, comptes-test.md, EXIGENCES (B4), CLAUDE.md (§ 9).

**En cours** : PR de S2-02 en revue.

**Prochaine étape** : valider les choix de S2-02, fusionner, puis S2-03 (profil).

**Blocages** : aucun. Réponse de S0-01 attendue avant le 31/12.


### Session 21 — 27/12/2026 — Schéma SQL et jeu de démonstration (S2-01)
**Fait** :
- **Ouverture.** PR #120 fusionnée (#37 terminé), choix de la CI et de la version 0.1.0 validés, sauf la CI exigée avant fusion ; CI verte sur `main` ; tags `php-v0.1.0`, `js-v0.1.0`, `sass-v0.1.0` posés et poussés. Sprint 2 commencé : #38 passé en cours, branche `feat/38-schema-demo`.
- **Schéma** : 5 migrations dans [apps/ludo/api/migrations/](../../apps/ludo/api/migrations/) (13 tables, contraintes nommées, index du modèle § 7, 6 avatars et 12 cartes de référence).
- **Défaut trouvé** : `cards.target` trop court pour `enemy_piece` (dictionnaire corrigé).
- **Jeu de démonstration** [DemoSeeder.php](../../apps/ludo/api/src/Seed/DemoSeeder.php), branché sur `bin/nyx seed` : 60 comptes dont 4 de test, 1 200 parties terminées, classements des règles § 9.3, `game_started` et `game_finished` pour chaque partie. Comptes : [comptes-test.md](../comptes-test.md).
- **Tests** : base de test remise à neuf et migrée avant chaque test ([DatabaseTestCase](../../apps/ludo/api/tests/Support/DatabaseTestCase.php)) ; cas INT-DATA-01 à 10.
- **Contre-épreuves** : 11 mutants, 10 détectés. Le survivant du départage a fait ajouter des égalités au jeu de données ; le dernier mutant est équivalent.
- **CI** : nouvelle étape de la tâche Docker, `migrate` puis `seed` sur la base de l'application en moins de 60 s, volumes contrôlés.
- **Vérifications** : `migrate` puis `seed` en 2,7 s ; requêtes de comptage ; `EXPLAIN` de la requête du salon ; 122 tests PHP sur PostgreSQL, 0 ignoré ; PHPStan niveau 9 ; contrôles statiques 6 sur 6 ; clone neuf avec la pile Docker (recette, 122 tests, `migrate` puis `seed` en 3 s).
- **Documents mis à jour** : comptes-test.md (nouveau), dictionnaire.md, strategie-tests.md (§ 6), integration-continue.md, EXIGENCES (B2), decisions.md, CLAUDE.md (§ 9).

### Session 20 — 27/12/2026 — CI, version 0.1.0 et revue du Sprint 1 (S1-16)
**Fait** :
- **Ouverture.** PR #119 fusionnée (#36 terminé), choix des maquettes validés ; #37 passé en cours, branche `chore/37-ci-release`.
- **CI** [.github/workflows/ci.yml](../../.github/workflows/ci.yml) : 5 tâches parallèles (contrôles statiques, PHP 8.2, JS, SASS et navigateur, pile Docker). Verte sur la PR #120. Document : [integration-continue.md](../architecture/integration-continue.md).
- **Outils** : PHPStan 2 niveau 9 ([phpstan.neon.dist](../../phpstan.neon.dist)) et corrections de typage dans nyx-php ; [controles-statiques.mjs](../../scripts/controles-statiques.mjs) (STAT-01 à 06, dont l'action A3) ; [pages-de-test.mjs](../../scripts/pages-de-test.mjs) et [lib/navigateur.mjs](../../scripts/lib/navigateur.mjs), partagé avec l'audit des maquettes.
- **Défauts trouvés** : anomalie #122 (`ErrorGuard` sous PHP 8.2 sans php.ini) corrigée ; autochargeur des tests absent sur un clone neuf (`dump-autoload --dev`) ; feuilles compilées illisibles dans la CI (conteneur root). Anomalie #121 (S1-15) enregistrée a posteriori.
- **Contre-épreuves** : 8 mutants, 8 détectés (STAT-01 à 06, vdom, thèmes).
- **Version 0.1.0** : CHANGELOG et README des trois frameworks ; tags à poser après la fusion.
- **Revue et rétrospective** : [sprint-1.md](revues/sprint-1.md) (16 tickets sur 16, campagne de vérification, actions B1 à B3).
- **Vérifications** : CI verte (156 tests JS, 112 tests PHP dans la pile dont 0 ignoré, 107 sous PHP 8.2 sans base, 10 combinaisons de pages, audit des maquettes) ; clone neuf sur le poste.
- **Documents mis à jour** : integration-continue.md et sprint-1.md (nouveaux), ADR 008, docker.md, nyx-sass.md, strategie-tests.md, suivi-anomalies.md, EXIGENCES (Q1, Q2), decisions.md, README, CLAUDE.md (§ 9), backlog et issue #63 (`INT-IA-01`).

### Session 19 — 27/12/2026 — Maquettes haute fidélité (S1-15)
**Fait** :
- **Ouverture.** PR #118 fusionnée (#35 terminé), choix de nyx-sass validés ; #36 passé en cours.
- **Maquettes** : 18 PNG (8 écrans et la partie de nuit, ordinateur et mobile) dans [docs/maquettes/haute-fidelite/](../maquettes/haute-fidelite/), construites en HTML avec nyx-sass et les tokens du jeu. Document : [maquettes-haute-fidelite.md](../maquettes/maquettes-haute-fidelite.md).
- **Ressources du jeu** : tokens `--ludo-*` ([_tokens.scss](../../apps/ludo/web/styles/_tokens.scss)), sprite de 34 icônes (23 Lucide, 11 maison).
- **Script** [maquettes-haute-fidelite.mjs](../../scripts/maquettes-haute-fidelite.mjs) : compile, capture et audite (contrastes en clair et en sombre, débordements, erreurs de page). Résultat : 0 échec. Contre-épreuve : 2 défauts détectés, 1 équivalent.
- **Défauts trouvés et corrigés** : or du jour illisible en thème sombre (2,7:1) ; débordements sur mobile ; texte d'une zone `[data-nyx-theme]` resté à la couleur de la page (nyx-sass, test SASS-NAV-07 rouge, puis vert).
- **Vérifications** : tests SASS 26 sur 26, page des préférences 9 sur 9, 110 couples de contraste, 156 tests JS, règle d'or, clone neuf.
- **Documents mis à jour** : maquettes-haute-fidelite.md (nouveau), charte (§ 5.2, § 9), maquettes-basse-fidelite.md (§ 6), nyx-sass (CHANGELOG, § 11), EXIGENCES (A4, B5), decisions.md, CLAUDE.md (§ 9).

### Session 18 — 27/12/2026 — Framework SASS nyx-sass (S1-14)
**Fait** :
- **Ouverture.** PR #117 fusionnée (#34 terminé), choix du `type_checker` validés ; #35 passé en cours.
- **Code** dans [frameworks/nyx-sass/src/](../../frameworks/nyx-sass/src/) :
  - réglages : palette privée, thèmes clair et sombre, ombres, typographie, espacements, points de rupture ;
  - 7 fonctions et 9 mixins ;
  - propriétés `--nyx-*`, thème par `data-nyx-theme` puis par le système, contraste élevé, couleurs forcées, mouvement réduit ;
  - reset, éléments, objets (dont la grille responsive), 94 classes utilitaires générées par boucles.
- **Feuille du jeu** branchée sur nyx-sass, avec la pile de titres de la charte. **Script de contrastes** : palette et thèmes lus dans les sources SASS (110 couples, 0 échec).
- **Tests** : 26 contrôles de compilation ([run-tests.sh](../../frameworks/nyx-sass/tests/run-tests.sh)). Page de test des préférences : 9 combinaisons sur 9 dans Chrome. Contre-épreuve : 35 défauts ; 31 détectés d'emblée, 3 ont fait ajouter des assertions, 1 équivalent.
- **Vérification sur un clone neuf** : feuille du jeu compilée au démarrage et servie par nginx (sans `px`), tests SASS lancés par la commande documentée, script de vérification sans échec.
- **Documents mis à jour** : nyx-sass.md (§ 11), CHANGELOG et README de nyx-sass, EXIGENCES (B5), decisions.md, CLAUDE.md (§ 9).

### Session 17 — 27/12/2026 — type_checker de nyx-js (S1-13)
**Fait** :
- **Ouverture.** PR #116 fusionnée (#33 terminé), choix du client HTTP validés ; #34 passé en cours.
- **Décision** : le support de cours « type_checker v3 » n'est pas disponible ; l'API proposée (nyx-js.md § 11) est gardée (decisions.md).
- **Code** : [frameworks/nyx-js/src/types/types.js](../../frameworks/nyx-js/src/types/types.js) (`T`, `checkProps`, `checkArgs`), branché sur le montage et la mise à jour des composants, et sur `HttpClient`, `Router` et `createStore`.
- **Tests** : écrits avant le code, puis **156 tests Node** (cas JS-TYPE-01 à 03 ajoutés). Page de test : 15 vérifications sur 15 dans Chrome. Contre-épreuve : 20 défauts ; 19 détectés d'emblée, le dernier a fait ajouter un test (`oneOf` strict).
- **Vérification sur un clone neuf** : nouveau module servi par nginx, script de vérification sans échec.
- **Documents mis à jour** : nyx-js.md (§ 11, § 15.5), CHANGELOG et README de nyx-js, EXIGENCES (B3 type_checker ☑ avec réserve, B3 « JS natif » ☑), conception/README.md, decisions.md.

### Session 16 — 27/12/2026 — Client HTTP de nyx-js (S1-12)
**Fait** :
- **Ouverture.** PR #115 fusionnée (#32 terminé), choix du routeur validés ; #33 passé en cours.
- **Code** dans [frameworks/nyx-js/src/http/](../../frameworks/nyx-js/src/http/) : `HttpClient`, `HttpError`, `createIdempotencyKey`.
- **Tests** : écrits avant le code, puis **135 tests Node** (cas JS-HTTP-01 à 04 ajoutés), avec un faux `fetch` et les faux minuteurs. Page de test : 13 vérifications sur 13 dans Chrome, dont 3 avec le vrai `fetch`. Contre-épreuve : 20 défauts ; 17 détectés d'emblée, les 3 autres ont fait renforcer les tests (annulation d'un `POST`, rejet immédiat, test bloqué compté « annulé »).
- **Vérification sur un clone neuf** : nouveaux modules servis par nginx, script de vérification sans échec. La vraie API renvoie ses erreurs sans `details` : un test reprend cette forme.
- **Documents mis à jour** : nyx-js.md (§ 15.4), CHANGELOG et README de nyx-js, contrat-api.md (§ 7, origine de la clé), EXIGENCES (B3 client HTTP ☑), decisions.md.

### Session 15 — 27/12/2026 — Routeur de nyx-js (S1-11)
**Fait** :
- **Ouverture.** PR #114 fusionnée (#31 terminé), choix des composants et du store validés ; #32 passé en cours.
- **Code** dans [frameworks/nyx-js/src/router/](../../frameworks/nyx-js/src/router/) (`match.js` : `matchPath`, `parseQuery` ; `links.js` : `linkTarget` ; `router.js` : `Router`) et [a11y/focus.js](../../frameworks/nyx-js/src/a11y/focus.js) (`focusHeading`).
- **Tests** : écrits avant le code, puis **103 tests Node** (cas JS-ROUT-01 à 04 ajoutés), avec une fausse fenêtre ([fake-browser.js](../../frameworks/nyx-js/tests/support/fake-browser.js)) et un faux DOM qui gère le focus. Page de test : 10 vérifications sur 10 dans Chrome (clic, focus, titre, précédent). Contre-épreuve : 17 défauts ; 16 détectés d'emblée, le dernier a révélé un test manquant (deux routes, même vue), ajouté.
- **Vérification sur un clone neuf** : nouveaux modules servis par nginx, adresse profonde renvoyée vers l'application, script de vérification sans échec (lancé après 25 s).
- **Documents mis à jour** : nyx-js.md (§ 15.3), CHANGELOG et README de nyx-js, EXIGENCES (B3 routeur ☑, B6 focus en partie), decisions.md.

### Session 14 — 27/12/2026 — Composants et store de nyx-js (S1-10)
**Fait** :
- **Ouverture.** PR #113 fusionnée (#30 terminé), choix du DOM virtuel validés ; #31 passé en cours.
- **Code** dans [frameworks/nyx-js/src/component/](../../frameworks/nyx-js/src/component/) (`Component`, ordonnanceur, symboles internes) et [store/](../../frameworks/nyx-js/src/store/) (`createStore`, `combineReducers`, `asyncAction`, `asyncReducer`) ; DOM virtuel étendu aux composants.
- **Tests** : écrits avant le code, puis **75 tests Node** (cas JS-COMP-01 à 04 ajoutés), avec de faux minuteurs qui comptent les minuteurs actifs. Page de test : 8 vérifications sur 8 dans Chrome. Contre-épreuve : 12 défauts, 11 détectés ; le dernier était équivalent, la garde inutile a été retirée.
- **Vérification sur un clone neuf** : nouveaux modules servis par nginx, tests réussis. Le script de vérification avait d'abord échoué, lancé 5 s après le démarrage (n8n encore « starting ») ; relancé après 20 s, aucun échec.
- **Documents mis à jour** : nyx-js.md (§ 15.2), CHANGELOG et README de nyx-js, EXIGENCES (B3 composants et actions asynchrones ☑), decisions.md.

### Session 13 — 27/12/2026 — DOM virtuel de nyx-js (S1-09)
**Fait** :
- **Ouverture.** PR #112 fusionnée (#29 terminé), choix de la console et des migrations validés ; #30 passé en cours.
- **Code** dans [frameworks/nyx-js/src/](../../frameworks/nyx-js/src/) : `config.js`, `vdom/h.js`, `vdom/props.js`, `vdom/diff.js` (pur), `vdom/lis.js`, `vdom/dom.js` (`patch`, `mount`, `render`), `index.js`.
- **Tests** : écrits avant le code, puis **47 tests Node** (cas JS-VDOM-01 à 05), sur un faux DOM qui consigne les mutations. Une **page de test** ([vdom.html](../../frameworks/nyx-js/tests/browser/vdom.html)) passe 6 vérifications sur 6 dans Chrome, sous la CSP de nginx. Contre-épreuve : 10 défauts introduits, tous détectés.
- **Corrigé en chemin** :
  - la commande des tests JS (`node --test` refuse un dossier avec Node 22) : CLAUDE.md et ADR 008 ;
  - la règle d'or a relevé « card » dans un test, et « joueur » dans un commentaire du framework : remplacés.
- **Vérification sur un clone neuf** : nginx sert les 7 modules en `application/javascript` avec la CSP ; les tests ne sont pas servis ; script de vérification sans échec.
- **Documents mis à jour** : nyx-js.md (nouveau § 15, § 15.1), CHANGELOG et README de nyx-js, ADR 008 (mise à jour), EXIGENCES (B3 « DOM virtuel » ☑), decisions.md.

### Session 12 — 27/12/2026 — Console et migrations de nyx-php (S1-08)
**Fait** :
- **Ouverture.** PR #111 fusionnée (#28 terminé), choix de la couche d'accès aux données validés ; #29 passé en cours.
- **Code du framework** :
  - [src/Console/](../../frameworks/nyx-php/src/Console/) : `ConsoleApplication`, `CommandInterface`, `ConsoleInput`, `ConsoleOutput`, cinq commandes (`migrate`, `migrate:status`, `seed`, `routes:list`, `test`) ;
  - [src/Database/](../../frameworks/nyx-php/src/Database/) : `Migrator`, `MigrationException`, `SeederInterface`, `Connection::executeScript()` ;
  - `run-tests.php` passe par la commande `test`.
- **Application** : [bin/nyx](../../apps/ludo/api/bin/nyx), [config/commands.php](../../apps/ludo/api/config/commands.php), `Migrator` dans `services.php`. `migrate` crée `nyx_rate_limits`.
- **Tests** : écrits avant le code (erreur fatale au départ), puis **112 tests, 0 échec** (5 ignorés hors conteneur ; 112 réussis dans le conteneur) ; cas PHP-CLI-01 à 04, sur SQLite et PostgreSQL. Contre-épreuve : 9 défauts introduits, tous détectés (2 refaits pour tester le bon défaut). Règle d'or : 0 ligne.
- **Corrigé en essayant la console** : configuration `DB_*` lue seulement à la connexion ; erreur de démarrage en une ligne.
- **Corrigé pendant la vérification sur un clone neuf** : commande inconnue en une ligne, au lieu de toute la liste dans le journal du planificateur.
- **Vérification** : `migrate` deux fois (« Base à jour » la seconde) ; 112 tests dans le conteneur ; script de vérification sans échec ; journal sans erreur.
- **Documents mis à jour** : nyx-php.md (§ 5 : patron Command, § 8, nouveau § 10.8), CHANGELOG de nyx-php, EXIGENCES (B1 « CLI ≥ 3 commandes » ☑), decisions.md, CLAUDE.md (commandes).

### Session 11 — 27/12/2026 — Accès aux données de nyx-php (S1-07)
**Fait** :
- **Ouverture.** PR #110 fusionnée (#27 terminé), choix du validateur validés ; #28 passé en cours.
- **Code du framework** ([frameworks/nyx-php/src/Database/](../../frameworks/nyx-php/src/Database/)) :
  - `Connection` : PDO paresseux, requêtes préparées sans émulation, transactions imbriquées, `afterCommit()`, `lock_timeout`, erreurs traduites ;
  - `QueryBuilder` immuable ;
  - `Repository`, `ReflectionHydrator`, `Page` ;
  - exceptions `QueryException`, `UniqueViolationException`, `LockTimeoutException`, `HydrationException`.
- **Application** ([config/services.php](../../apps/ludo/api/config/services.php)) : connexion et hydrateur partagés ; la sonde de santé passe par la connexion (`ConnectionDatabaseProbe`).
- **Tests** : écrits avant le code (erreur fatale au départ : classes absentes), puis **102 tests, 0 échec** (4 ignorés hors conteneur ; 102 réussis dans le conteneur) ; cas PHP-DAL-01 à 04, sur SQLite et PostgreSQL. Contre-épreuve : 7 défauts introduits, tous détectés. Règle d'or : 0 ligne, après le retrait de deux mots du domaine écrits dans des commentaires.
- **Vérification de la pile** sur un clone neuf (`APP_DEBUG=0`) : 102 tests dans le conteneur ; santé 200, puis 503 base arrêtée, puis 200 base relancée ; script de vérification sans échec ; journal sans erreur.
- **Documents mis à jour** : nyx-php.md (§ 8, nouveau § 10.7), CHANGELOG de nyx-php, EXIGENCES (B2 « PDO, préparées, query builder, Repository, hydratation » ☑), decisions.md.

### Session 10 — 25/12/2026 — Validation de nyx-php (S1-06)
**Fait** :
- **Ouverture.** PR #109 fusionnée (#26 terminé), choix des middlewares validés ; #27 passé en cours.
- **Code du framework** ([frameworks/nyx-php/src/Validation/](../../frameworks/nyx-php/src/Validation/)) : `Validator`, `RuleInterface`, `RuleFactory` (`register()`), `ValidationException` (422), 9 règles dans `Rule/`.
- **Application** : `RuleFactory` partagée par le conteneur ([config/services.php](../../apps/ludo/api/config/services.php)).
- **Tests** : écrits avant le code (8 échecs au départ), puis **89 tests, 0 échec** (1 ignoré hors conteneur ; 89 réussis dans le conteneur) ; cas PHP-VAL-01 à 04. Contre-épreuve : 4 défauts introduits ; « longueur en octets » a d'abord survécu, le test a été renforcé (`éé`), puis tous détectés. Règle d'or : 0 ligne.
- **Vérification de la pile** sur un clone neuf (`APP_DEBUG=0`) : route d'essai ajoutée dans le clone seulement → 422 avec `fields` et `messages`, 422 `required`, 200 sans `isAdmin` ; script de vérification sans échec.
- **Documents mis à jour** : nyx-php.md (§ 8, nouveau § 10.6), CHANGELOG de nyx-php, EXIGENCES (B1 « Exceptions centralisées, .env, validation ≥ 8 règles » ☑), decisions.md.

### Session 9 — 25/12/2026 — Middlewares et événements de nyx-php (S1-05)
**Fait** :
- **Ouverture.** PR #108 fusionnée (#25 terminé), choix du conteneur validés ; #26 passé en cours.
- **Code du framework** :
  - [Middleware/](../../frameworks/nyx-php/src/Middleware/) : `Pipeline`, `MiddlewareInterface`, `CorsMiddleware`, `ErrorHandlerMiddleware`, `JsonBodyMiddleware`, `ETagMiddleware`, `AuthMiddleware` (+ `TokenVerifierInterface`, `IdentityInterface`), `RateLimitMiddleware` (+ `RateLimiterInterface`, `RateLimitResult`, `SlidingWindowRateLimiter`) ;
  - [Event/](../../frameworks/nyx-php/src/Event/) : `EventDispatcher`, `EventDispatcherInterface`, `StoppableEventInterface` ;
  - migration [0001_nyx_rate_limits.sql](../../frameworks/nyx-php/migrations/0001_nyx_rate_limits.sql) ; `RoutingHandler` exécute les middlewares de route ; `markSkipped()` dans le lanceur ; `details.retryAfter` sur le 429.
- **Application** : CORS, barrière d'erreurs et corps JSON en middlewares globaux ; répartiteur d'événements partagé ([config/services.php](../../apps/ludo/api/config/services.php)).
- **Tests** : écrits avant le code (24 échecs au départ), puis **81 tests, 0 échec** (1 ignoré hors conteneur : PostgreSQL) ; dans le conteneur, 81 réussis. Cas PHP-MW-01 à 04. Contre-épreuve : 4 défauts introduits, tous détectés. Règle d'or : 0 ligne.
- **Vérification de la pile** sur un clone neuf (`APP_DEBUG=0`) : CORS (200 avec en-têtes, pré-vérification 204 ou 403), 415, 400, 405, 404 avec en-têtes CORS ; 20 requêtes simultanées pour une limite de 10 sur PostgreSQL → 10 admises ; script de vérification sans échec.
- **Correction d'EXPLICATIONS.md** : depuis la PR #107, un bloc de 946 lignes (le début du fichier) était recopié au milieu du § 4.10. Cause : le texte de remplacement contenait `` $` ``, que `String.replace` de JavaScript remplace par « tout ce qui précède ». Bloc supprimé, phrase d'origine rétablie ; aucun autre fichier touché. Les scripts d'édition passent désormais le remplacement par une fonction.
- **Documents mis à jour** : nyx-php.md (§ 8, nouveau § 10.5), CHANGELOG de nyx-php, EXIGENCES (B1 « Corps JSON, CORS, auth, rate limit » ☑), decisions.md.

### Session 8 — 25/12/2026 — Conteneur d'injection de nyx-php (S1-04)
**Fait** :
- **Ouverture.** PR #107 fusionnée (#24 terminé), choix du routeur validés ; #25 passé en cours.
- **Code du framework** ([frameworks/nyx-php/src/Container/](../../frameworks/nyx-php/src/Container/)) : `ContainerInterface`, `Container` (`bind`, `singleton`, `factory`, `instance`, autowiring récursif), `ContainerException`, `NotFoundException`, `CircularDependencyException`.
- **Application** : [config/services.php](../../apps/ludo/api/config/services.php) ; `index.php` demande le `Kernel` au conteneur ; la fabrique provisoire de S1-03 a disparu.
- **Tests** : écrits avant le code (10 échecs au départ), puis **56 tests, 562 assertions, 0 échec** ; cas PHP-DI-01 à 04. Contre-épreuve : 3 défauts introduits, tous détectés. Règle d'or : 0 ligne.
- **Vérification de la pile** sur un clone neuf (`APP_DEBUG=0`) : premier démarrage sans erreur (le délai de grâce de S1-03 tient), script de vérification sans échec, 200 / 404 / 405 / 503 ; liaison retirée volontairement : 500 générique et message clair au journal.
- **Documents mis à jour** : nyx-php.md (§ 8, nouveau § 10.4), CHANGELOG de nyx-php, EXIGENCES (B1 « Conteneur DI » ☑), decisions.md.

### Session 7 — 25/12/2026 — Routeur de nyx-php (S1-03)
**Fait** :
- **Ouverture.** PR #106 fusionnée (#23 terminé), choix du noyau validés ; #24 passé en cours.
- **Code du framework** ([frameworks/nyx-php/src/Routing/](../../frameworks/nyx-php/src/Routing/)) : `Router`, `Route`, `ParameterType` (int, alpha, uuid, slug), `RouteMatch`, `RouteNotFoundException`, `MethodNotAllowedException`, `RoutingHandler`, `ControllerInvoker`.
- **Application** : [routes/api.php](../../apps/ludo/api/routes/api.php) ; `HealthHandler` devenu `HealthController::show()` ; `index.php` passe par `RoutingHandler` avec une fabrique provisoire des contrôleurs.
- **Tests** : écrits avant le code (16 échecs au départ), puis **46 tests, 491 assertions, 0 échec** ; cas PHP-ROUT-01 à 06. Contre-épreuve : 3 défauts introduits, 4 échecs détectés. Règle d'or : 0 ligne.
- **Vérification de la pile** sur un clone neuf (`APP_DEBUG=0`) : 200, 404 (barre finale, casse, chemin inconnu), 405 avec `Allow: GET` (POST, DELETE, HEAD), 503 base arrêtée ; script de vérification sans échec.
- **Défaut de S1-02 corrigé** : le premier `composer install` (environ 40 s) dépassait la tolérance du contrôle de santé de `php`, et `nginx` ne démarrait pas. `start_period: 120s` ajouté dans [compose.yaml](../../compose.yaml), démarrage à froid rejoué.
- **Documents mis à jour** : nyx-php.md (§ 8, nouveau § 10.3), docker.md, CHANGELOG de nyx-php, EXIGENCES (B1 « Routeur » ☑), decisions.md.

### Session 6 — 24/12/2026 — Noyau HTTP de nyx-php (S1-02)
**Fait** :
- **Ouverture.** PR #105 fusionnée (#22 terminé), choix Docker de S1-01 validés ; #23 passé en cours.
- **Code du framework** ([frameworks/nyx-php/src/](../../frameworks/nyx-php/src/)) :
  - `Http` : `Kernel`, `Request` immuable, `Response`, `JsonResponse`, `EmptyResponse`, `HttpException` (10 fabriques), `JsonExceptionHandler`, `ErrorGuard`, `DeferredTaskQueue` ;
  - `Config` : `DotEnvLoader` et `Config` typée ;
  - `Support` : horloges, journaux, `Uuid` ;
  - `Testing` : `TestCase`, `Assertions`, `TestRunner`, `TestReport`.
- **Branchements** :
  - `composer.json` à la racine (autoload seulement) ;
  - `docker/php/entrypoint.sh` crée `vendor/` au premier démarrage, et `scheduler` attend `php` ;
  - `index.php` passe par le noyau, `/api/health` est servi par `Ludo\Health\HealthHandler` ;
  - `verifier-docker.sh` lit les ports dans `.env`.
- **Tests** : **30 tests, 356 assertions, 0 échec**, cas PHP-KER-01 à 07. Contre-épreuve : 2 défauts introduits, 3 échecs détectés. Règle d'or : 0 ligne.
- **Vérification de la pile** sur un clone neuf avec `APP_DEBUG=0` :
  - 25 contrôles, 0 échec ;
  - erreur fatale dans PHP-FPM, configuration invalide, `vendor/` absent et base arrêtée : JSON à chaque fois.
- **Documents mis à jour** : nyx-php.md (§ 2, § 8, nouveau § 10 avec les écarts et les cas), docker.md, CHANGELOG de nyx-php, CLAUDE.md (commande des tests), EXIGENCES (B1 « point d'entrée… » ☑).

### Session 5 — 24/12/2026 — Lancement du Sprint 1, Docker en une commande (S1-01)
**Fait** :
- PR #104 fusionnée (#21 terminé) ; **Go J3 avec réserve validé**, renommage `GAME-*` et report de S0-01 validés. 15 tickets du Sprint 1 passés en « À faire », #22 en cours.
- [compose.yaml](../../compose.yaml) : 6 services (nginx 1.30, PHP-FPM 8.3 avec `pdo_pgsql` et Composer, planificateur, PostgreSQL 16 avec base `ludo_test`, n8n 2.50.20, Dart Sass 2.3.0), healthchecks et ordre de démarrage, deux réseaux (n8n isolé de la base), ports sur `127.0.0.1`, en-têtes de sécurité (CSP stricte), arrêt clair sans `.env`.
- [docker/php/scheduler.sh](../../docker/php/scheduler.sh) : `timers:tick` 15 s, `rooms:expire` 5 min, `purge` quotidienne ; attend `bin/nyx` ; un message par changement d'état.
- Pages d'amorce : `index.html`, `main.scss` vide, `index.php` provisoire avec la route `GET /api/health` du contrat (200, 404, 405, 503).
- [scripts/verifier-docker.sh](../../scripts/verifier-docker.sh) : **25 contrôles, 0 échec** sur un clone neuf ; contre-épreuves (base arrêtée, `@import`, fausse console, mode `watch`) concluantes.
- [docker.md](../architecture/docker.md) : services, choix, sécurité, planificateur, ruptures n8n 2.0 et 3.0 lues, commandes, points ouverts. README, CLAUDE.md, nyx-sass.md § 9, ADR 007, EXIGENCES (Q1 ☑) alignés.

**Incident** : le premier test a pris le nom de projet `ludo-verif`, déjà utilisé par un autre projet Docker de la machine (`C:\Users\ASUS\Desktop\ludo-verif\framework-docker`). Ses conteneurs `db`, `php` et `nginx` ont été remplacés puis supprimés. Ses volumes (`ludo-verif_db_data`, `ludo-verif_vendor`), ses réseaux et son conteneur `init` sont intacts. Pour le relancer : `docker compose up -d` dans son dossier.

### Session 4 — 22/12/2026 — Architecture de nyx-php (S0-12)
**Fait** :
- PR #94 (contrat d'API) fusionnée ; #11 terminé. Décisions du § 9 de contrat-api.md **validées** (decisions.md, EXPLICATIONS § 3.9).
- [nyx-php.md](../architecture/nyx-php.md) (S0-12) : périmètre, organisation des dossiers, cycle de vie d'une requête (vue d'ensemble, séquence, tableau des étapes et de l'ordre des middlewares), 6 diagrammes de classes (88 éléments, aucun mot du jeu), 11 patrons nommés et situés, points d'extension pour l'application, partage des codes d'erreur (10 génériques, 29 métier), limites assumées, plan de tests du Sprint 1. Diagrammes validés par l'analyseur Mermaid ; décompte et règle d'or vérifiés par script.
- Registre RGPD : traitement **T8** (limite de débit, empreintes HMAC, 2 min) ; `APP_SECRET` ajouté à `.env.example`.
- EXPLICATIONS § 4.3 aligné sur le contrat, § 4.4 ajouté, § 5.4 (ordre des middlewares) corrigé.

- PR #95 fusionnée (#12 terminé).
- [nyx-js.md](../architecture/nyx-js.md) (S0-13) : cycle de rendu (schéma et étapes), format du DOM virtuel et règles des props (XSS), **algorithme de diff par clé** (pseudo-code, plus longue sous-suite croissante, exemples chiffrés), composants et nettoyage automatique, **flux de données** (schéma, trois niveaux d'état, garde-fou de version, réaction à chaque code HTTP), annonces ARIA sans rafale, focus, routeur, client HTTP, `Poller`, `type_checker` (format v3 à confirmer). Diagrammes validés ; exemples de code génériques vérifiés par script.
- Contrat d'API : `GameView.recentEvents` + schéma `PublicEvent` (validé par Redocly).

- PR #96 fusionnée (#13 terminé).
- [nyx-sass.md](../architecture/nyx-sass.md) (S0-14) : couches ITCSS et arborescence, deux points d'entrée (`_index` sans CSS, `nyx.scss` complet), nommage BEM `nyx-` / `nyx-o-` / `nyx-u-` / états par attributs ARIA, **87 tokens** (palette privée + 24 rôles de couleur × 2 thèmes, typo, espacements, formes, mouvement, plans, dimensions), règle « rem uniquement » et ses exceptions, thèmes clair/sombre/choix du joueur et thèmes locaux, préférences système (reduced-motion, forced-colors, contrast), 7 fonctions, 9 mixins, utilitaires par boucles, 12 composants, piège de la règle d'or (`.nyx-card` → `.nyx-tile`), compilation et contrôles CI.
- [scripts/contraste-tokens.mjs](../../scripts/contraste-tokens.mjs) : 52 couples vérifiés, 0 échec (code de sortie 1 en cas d'échec). Extraits SCSS du document compilés avec Dart Sass 2.3.0 et `--fatal-deprecation=1.80.0`.
- Palette **provisoire** : la charte (S0-17) la confirme ou la remplace (les noms des tokens restent).

- PR #97 fusionnée (#14 terminé).
- [synchronisation.md](../architecture/synchronisation.md) (S0-15) : contraintes, ressources synchronisées et 5 écrans auto-actualisés (B4), règle de la version (ce qui l'augmente ou non, 304 seulement à égalité), traitement serveur de `/state` (appartenance avant le 304), **fréquences revues** (1 s pendant le tour des autres, 3 s pendant le sien, réveil à l'échéance), charge estimée, minuteur à trois déclencheurs (interrogation, commande, `timers:tick` toutes les 15 s), **hors ligne et reconnexion** (états du `Poller`, bandeau, annonces, action à l'issue inconnue), 2 diagrammes de séquence + 1 diagramme d'états, comparaison courte / longue / SSE / WebSocket, limites, 12 cas de test SYNC.
- Contrat : `ETag` + 304 + 429 sur `GET /me/invitations` ; § 6 aligné (Redocly : valide, 0 avertissement). nyx-js.md (`setInterval`, hors ligne) et risques R15 alignés.

- PR #98 fusionnée (#15 terminé) ; fréquences inversées et règle de l'échéance **validées**.
- [docs/adr/](../adr/README.md) (S0-16) : **8 ADR** (diff du DOM virtuel, synchronisation, authentification, conteneur, SASS, SGBD et accès aux données, plateforme no code, outillage de tests), chacun avec au moins 2 options comparées, et un index qui relie les décisions de decisions.md à leur ADR.
- ADR 007 : **grille pondérée à 8 critères** sur 4 plateformes (n8n 72, Node-RED 71, Activepieces 66, Make 45) et 7 sources consultées. Elle a révélé que `N8N_BASIC_AUTH_*` (dans `.env.example`) n'existe plus depuis n8n 1.0 : remplacé par `N8N_ENCRYPTION_KEY`.
- ADR 003 : **expiration glissante** des jetons (2 h, 24 h au plus) pour éviter une déconnexion en pleine partie ; contrat, dictionnaire, registre RGPD (T2) et `.env.example` (`AUTH_TOKEN_MAX_AGE`) mis à jour.

- PR #99 fusionnée (#16 terminé).
- [charte.md](../maquettes/charte.md) (S0-17) : direction (jour lisible, nuit néon), **logo du Studio Nyx** en SVG (complet et symbole, sans police), palette de nyx-sass **confirmée**, couleurs du jeu (or, magenta), **thème nuit** (24 rôles redéfinis sur la zone de jeu), **4 sièges** couleur + forme + lettre ([planche](../maquettes/formes-sieges.svg)), typographie système, iconographie, plateau, tailles mobiles, mouvement, ajustements d'accessibilité.
- [scripts/contraste-tokens.mjs](../../scripts/contraste-tokens.mjs) étendu : thème nuit, sièges (lettre et bord) et zones teintées : **110 couples, 0 échec** ; 4 couples recoupés avec WebAIM. nyx-sass.md (§ 4.1, § 6.2) et ADR 005 alignés.
- Choix déduits (teintes Okabe-Ito, palette nuit, cases ≥ 1.5rem + liste des coups sur mobile, Lucide) **validés** le 22/12/2026.

- PR #100 fusionnée (#17 terminé).
- [composants.md](../maquettes/composants.md) (S0-18) : principes communs (deux couches, où vit le comportement, états communs, règles d'accessibilité), **29 composants** (14 `nyx-`, 15 `ludo-`) avec variantes, états, élément ou rôle ARIA et clavier, matrice écrans × composants (E1-E7), 8 décisions à valider.
- nyx-sass.md § 8.1 (14 blocs, `.nyx-countdown`) et nyx-js.md § 1-2 (`src/ui/`) alignés.

- PR #101 fusionnée (#18 terminé) ; décisions D1 à D8 **validées** le 23/12/2026 ; ticket S2-10 (#47) complété avec les 5 composants de nyx-js `src/ui/`.
- [maquettes-basse-fidelite.md](../maquettes/maquettes-basse-fidelite.md) (S0-19) : **16 maquettes** SVG (8 écrans × ordinateur et mobile, dont rejeu et classement en plus), gabarit commun (lien d'évitement, navigation, bandeau, notifications), **ordre de tabulation annoté sur toutes**, détaillé pour l'écran de partie (14 arrêts, clavier interne, gestion du focus), vérification avec l'inventaire, 8 décisions à valider.
- [scripts/maquettes-basse-fidelite.mjs](../../scripts/maquettes-basse-fidelite.mjs) : générateur Node sans dépendance ; rendus contrôlés dans Chrome sans interface.
- Inventaire : matrice corrigée (L5 retiré de E5) ; usage de G11 complété (invitations à une revanche, joueurs en ligne).
- Question posée : « peut-on lancer le jeu ? » → pas encore, aucun code avant le Sprint 1 (Docker, S1-01) et la tranche jouable du Sprint 2.

- PR #102 fusionnée (#19 terminé) ; décisions M1 à M8 des maquettes **validées** le 23/12/2026.
- [strategie-tests.md](../qualite/strategie-tests.md) (S0-20) : **12 types de tests** (outil, automatisation, fréquence), traçabilité **US-01 à US-24** et **R01 à R20** (chaque risque a au moins un type ; R17, R18, R20 par le pilotage), identifiants `TYPE-MODULE-NN`, environnement (base `ludo_test`, horloge et hasard injectés), moments d'exécution, critères d'entrée et de sortie, objectifs chiffrés, **protocole d'anomalies** (3 gravités avec délai, cycle de vie, test qui échoue d'abord).
- [cahier-de-tests.md](../qualite/cahier-de-tests.md) : gabarit unique (13 champs), fiche à copier, tableau de campagne, 3 exemples remplis (`RULE-T1-01`, `INT-X17-01`, `A11Y-GAME-01`). [suivi-anomalies.md](../qualite/suivi-anomalies.md) : registre vide et bilan par sprint.
- Identifiants alignés sur le backlog : `GAME-RULE-` et `GAME-CONC-` renommés `RULE-` et `CONC-` dans S2-07 et S2-08 (backlog et issues #44, #45). CONTRIBUTING § 6 renvoie au protocole.

- PR #103 fusionnée (#20 terminé) ; décisions Q-1 à Q-8 de la stratégie de tests **validées** le 23/12/2026.
- [docs/conception/README.md](../conception/README.md) (S0-21) : **sommaire du dossier** A1 à A4 (document, ce qu'il établit, ticket), vue d'ensemble trois frameworks / un jeu (diagramme), **blocs réutilisables** (services nyx-php, modules nyx-js, briques nyx-sass, blocs internes au jeu, scénarios no code), **4 exemples d'ajout sans refonte** (carte, événement n8n, écran, thème) et limites assumées.
- [revues/sprint-0.md](revues/sprint-0.md) : revue (20 tickets sur 21, démonstration par le trajet d'une action, campagne de vérification relancée : règle d'or 0 ligne, 0 lien cassé sur 349, 28 diagrammes Mermaid valides, OpenAPI valide, 110 contrastes sans échec), défauts de documents corrigés, **décision Go avec réserve** (S0-01 avant le 31/12), rétrospective et 3 actions.
- Défauts trouvés par la revue : 13 identifiants `GAME-*` du backlog renommés selon la stratégie (backlog.json et issues #39 à #42, #49, #51 à #56, #58, #64) ; forme `INT-X1-01` unifiée ; montée en charge de la stratégie (§ 7) corrigée.
- S0-01 (#1) déplacé dans le jalon et l'itération du Sprint 1. EXIGENCES : checklist des jalons J1, J2, J3 ajoutée et cochée. Journal de contribution (S52) et bilan des anomalies (Sprint 0) remplis.

**Blocage** : inchangé (projet n°3 privé, message S0-01 à envoyer).

### Session 3 — 21/12/2026 — Validation (S0-01) et fiche studio et jeu (S0-02)
**Fait** :
- PR #85 (règles v1) fusionnée ; ticket #3 fermé et passé en « Terminé ».
- [studio-et-jeu.md](../conception/studio-et-jeu.md) : Studio Nyx (valeurs, rôles tenus en solo), fiche jeu (public, durée, supports, rejouabilité), problématique reformulée, angle A et ses 4 minimums reliés aux règles et aux tickets.
- Brouillon du message de validation à l'équipe pédagogique (solo, sprints d'une semaine, revue en solo, **choix du jeu** déjà pris par l'ancien groupe).
- EXPLICATIONS.md § 3.2, EXIGENCES.md, decisions.md, journal IA.

- PR #86 fusionnée (#2 terminé).
- [parcours.md](../conception/parcours.md) (S0-04) : profils, user flow global, 7 écrans, 3 diagrammes de séquence (rejoindre par code, jouer un tour, modérer un message signalé), 22 identifiants de user stories réservés pour S0-06. Diagrammes vérifiés avec l'analyseur Mermaid.
- Ticket S3-04 (#54) aligné sur les règles v1 (plus de délai de reconnexion séparé).

- PR #87 fusionnée (#4 terminé).
- [machines-a-etats.md](../conception/machines-a-etats.md) (S0-05) : machines de la partie, du tour, du joueur et du cycle jour / nuit ; tableaux de transitions (source, événement, déclencheur, garde, cible, effets) ; 17 transitions illégales avec codes d'erreur ; événements enregistrés pour le rejeu. Diagrammes vérifiés avec l'analyseur Mermaid.
- Ticket #5 aligné sur les règles v1 (plus de phase « action après »).

- PR #88 fusionnée (#5 terminé).
- [user-stories.md](../conception/user-stories.md) (S0-06) : 24 stories (22 Must, 1 Should, 1 Could), 2 à 4 critères Given/When/Then chacune, tickets liés ; couverture vérifiée par script (S2-08 rattaché, US-23 et US-24 ajoutées).

- PR #89 fusionnée (#6 terminé).
- [risques.md](../conception/risques.md) (S0-07) : 20 risques (intégrité de la partie, sécurité, services tiers, projet), échelle P × I, parade reliée à un ticket ou une règle, test de vérification pour chacun, carte de chaleur ; cohérence vérifiée par script.

- PR #90 fusionnée (#7 terminé).
- [modele-de-donnees.md](../donnees/modele-de-donnees.md) et [dictionnaire.md](../donnees/dictionnaire.md) (S0-08) : MCD, MLD (13 tables), 3FN justifiée avec écarts assumés, preuve du rejeu, structure de l'instantané JSON, index ; dictionnaire complet avec contenu de la table `cards`. Cohérence MLD / dictionnaire et totaux des paquets vérifiés par script.

- PR #91 fusionnée (#8 terminé).
- [registre-rgpd.md](../donnees/registre-rgpd.md) (S0-09) : 7 traitements (finalité, base légale, données, destinataires, durées chiffrées), ce qui sort de l'API, droits des personnes, validation de chaque champ (9 règles génériques). IA limitée au texte du message (parcours, EXPLICATIONS, S3-13 / #63 alignés). Purge n8n ajoutée à `.env.example` (variables vérifiées dans la documentation n8n via ctx7).

- PR #92 fusionnée (#9 terminé).
- [concurrence.md](../donnees/concurrence.md) (S0-10) : 6 situations concurrentes, stratégie verrou de ligne + version + idempotence, règles d'implémentation, scénario des deux onglets pas à pas (diagramme + tableau), comparaison avec 3 alternatives, 8 cas de test. Code `ALREADY_IN_GAME` ajouté (X18). EXPLICATIONS § 5.7 réécrit.

- PR #93 fusionnée (#10 terminé).
- [openapi.yaml](../api/openapi.yaml) et [contrat-api.md](../api/contrat-api.md) (S0-11) : 31 opérations + 3 webhooks (OpenAPI 3.1), schéma `Error` unique, tableau des 15 codes HTTP justifiés, catalogue de 39 codes d'erreur relié à X1-X18. Validé par Redocly (0 erreur, 0 avertissement) ; cohérence des codes vérifiée par script. Colonne `games.rematch_of` ajoutée (dictionnaire, MCD, MLD) ; `RATE_LIMIT_AUTH_PER_MINUTE` ajouté à `.env.example` ; `IDEMPOTENCY_KEY_REUSED` ajouté à concurrence.md.

**Blocage** : le projet n°3 est **privé** ; le rendre visible avant d'envoyer le lien aux enseignants.

### Session 2 — 18/12/2026 — Règles v1 (S0-03)
**Fait** :
- Entretien (skill `interview-me`) : ambition « cœur solide + nuit légère », actions avant le lancer uniquement, minuteur 30 s, composition des paquets, synthèse validée.
- [regles-du-jeu.md](../conception/regles-du-jeu.md) passé en **v1** : plateau numéroté (schéma 15 × 15), progression 0-56, personnages précis, machine à états du tour, ordre de calcul du dé, 9 cartes Jour (30) + 3 Sombres (12), Tour Nocturne, action automatique, absence/abandon/fin/classement, 7 cas de test, traçabilité des 18 ambiguïtés.
- EXPLICATIONS.md § 3.1, decisions.md, EXIGENCES.md (A1 règles ☑), journal IA.
- Branche `docs/3-regles-v1`, PR ouverte ; ticket #3 en « En cours ».

**Prochaine étape** : fusionner la PR, puis S0-01 et S0-02.

### Session 1 — 18/12/2026
**Fait** :
- Analyse du sujet et des règles ; matrice de traçabilité des exigences ([EXIGENCES.md](EXIGENCES.md)).
- Dépôt initialisé (arborescence monorepo, CLAUDE.md, CONTRIBUTING.md, modèles de tickets et de PR, .env.example, .gitignore).
- Règles du jeu v0 + 18 ambiguïtés avec propositions.
- Backlog de 84 tickets créé sur GitHub (labels, 6 jalons = sprints, dépendances « bloqué par ») ; projet n°3 avec les champs Status, Sprint (itérations datées), Priorité, Taille, Partie ; vues Kanban, Sprints, Sprint en cours, Roadmap.
- SPRINTS.md, ROADMAP.md (Gantt), EXPLICATIONS.md, journaux.
- Protection de `main` (passage obligatoire par une PR).

**Décisions** : voir [decisions.md](decisions.md) (solo, sprints d'une semaine, 3-4 joueurs, revue en solo).

**Restes à faire manuellement (interface GitHub)** :
- [ ] Projet n°3 → `…` → *Workflows* : vérifier que « Item closed » et « Pull request merged » mettent le statut **Terminé** (les colonnes ont été renommées) ; activer « Auto-add to project » pour le dépôt.
- [ ] Supprimer la vue par défaut « View 1 » (l'API ne le permet pas).
- [ ] Vue « Roadmap » : *Date fields* → choisir le champ **Sprint**.
- [ ] Rendre le projet visible en lecture pour l'équipe pédagogique (Settings → Visibility), exigé pour le rendu 8.

**Blocages / questions ouvertes** :
- Validation du travail en solo par l'équipe pédagogique (S0-01).
- Format exact du « type_checker version 3 » attendu par le cours de JS : à retrouver dans le support de cours.
