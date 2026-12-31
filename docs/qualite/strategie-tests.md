# Stratégie de tests

> Ticket **S0-20** (#20), exigence **Q1** du sujet (stratégie par types, reliée aux cas d'usage et aux risques ; format unique ; protocole d'anomalies).
> Entrées :
> - [ADR 008](../adr/008-outillage-de-tests.md) : outillage sans bibliothèque ;
> - [risques.md](../conception/risques.md) : 20 risques et leur test de vérification ;
> - [user-stories.md](../conception/user-stories.md) : 24 user stories et leurs critères ;
> - les cas déjà rédigés : [règles § 11](../conception/regles-du-jeu.md) (T1 à T7), [machines à états](../conception/machines-a-etats.md) (X1 à X18), [synchronisation](../architecture/synchronisation.md) (SYNC-01 à SYNC-18).
>
> Sorties :
> - le gabarit unique [cahier-de-tests.md](cahier-de-tests.md) ;
> - le registre [suivi-anomalies.md](suivi-anomalies.md) ;
> - les cahiers remplis dans `docs/qualite/cahiers/` (S4-01).

## 1. Objectifs

1. **Prouver** que chaque exigence notée est tenue. Chaque cas de test renvoie à une user story, à un risque ou à une exigence du sujet ; on suit ainsi une exigence jusqu'à son test, et inversement.
2. **Empêcher les régressions.** Tout ce qui peut s'automatiser l'est, et tourne à chaque PR dans la CI (S1-16).
3. **Couvrir ce qui ne s'automatise pas** (accessibilité réelle, parcours complets, n8n) par des cahiers manuels au **même format**, passés à chaque fin de sprint et datés dans la revue.
4. **Respecter les contraintes** du projet : aucune bibliothèque de test, le hasard et le temps injectés, aucune donnée personnelle réelle.

## 2. Les types de tests

Du plus rapide et nombreux au plus lent et rare :

| Type | Préfixe | Ce qu'il vérifie | Outil | Automatisé ? | Quand |
|---|---|---|---|---|---|
| **Contrôles statiques** | `STAT-` | Typage PHP (PHPStan), règle d'or (`grep` du vocabulaire du jeu dans `frameworks/`), absence de `px`, de `var`, d'`innerHTML` avec des données, de secrets ; contrastes des tokens | PHPStan, `grep`, [contraste-tokens.mjs](../../scripts/contraste-tokens.mjs) | Oui | Chaque PR |
| **Unitaires PHP** | `PHP-` | Classes de nyx-php (routeur, conteneur, validation, query builder…) et services du jeu, isolés par des doublures (`FrozenClock`, dépôts en mémoire) | Lanceur maison `bin/nyx test` | Oui | Chaque PR |
| **Unitaires JS** | `JS-` | Modules **purs** de nyx-js (`h`, `diff`, `store`, routeur, `type_checker`, file de l'`Announcer`, `Poller` avec horloge injectée), composants de `src/ui/` (faux DOM) et du jeu | `node --test` ; rendu réel des composants (`JS-UI-NAV`) dans la page [ui.html](../../frameworks/nyx-js/tests/browser/ui.html) | Oui | Chaque PR |
| **Feuilles SASS** | `SASS-` | nyx-sass : compilation (fonctions, mixins, thèmes, aucun `px`) et cascade réelle des thèmes et des préférences dans une page de test | [run-tests.sh](../../frameworks/nyx-sass/tests/run-tests.sh), page [themes.html](../../frameworks/nyx-sass/tests/browser/themes.html) pilotée par [pages-de-test.mjs](../../scripts/pages-de-test.mjs) | Oui | Chaque PR |
| **Règles du jeu** | `RULE-` | Le moteur de règles, **en PHP et en JS**, sur les mêmes cas : état de départ, action, résultat attendu (coups légaux, nouvel état ou code d'erreur) | `apps/ludo/shared/rule-cases.json`, lu par les deux suites | Oui | Chaque PR |
| **Intégration API** | `INT-` | Une requête traverse toute la pile (middlewares, contrôleur, transaction, PostgreSQL) : codes HTTP, format d'erreur unique, machine à états, journal des refus, idempotence | `bin/nyx test`, requêtes passées au noyau en mémoire (§ 6), base de test réelle | Oui | Chaque PR |
| **Synchronisation** | `SYNC-` | Versions, 304, `ETag`, droits sur `/state`, minuteur et action automatique | Comme l'intégration ; horloge figée | Oui | Chaque PR |
| **Concurrence** | `CONC-` | Deux requêtes simultanées sur la même ressource : une seule appliquée, l'autre 409 | [cas-concurrence.mjs](../../scripts/cas-concurrence.mjs) : requêtes `fetch` en parallèle contre la pile Docker | Oui | Chaque PR (étape de la tâche Docker) |
| **Sécurité** | `SEC-` | Injection SQL, XSS, contrôle d'accès, jetons, limitation du débit, fuite de données, signature HMAC | Cas automatisés (`INT-`, `JS-`) + audit Strix (S4-03) | En partie | Chaque PR ; audit au Sprint 4 |
| **Accessibilité** | `A11Y-` | Clavier seul, ordre de tabulation (maquettes S0-19), focus, NVDA, zoom à 200 %, 320 px de large, `prefers-reduced-motion`, couleur jamais seule | Cahier manuel ; script de contrastes ; audit RGAA (S4-04) | En partie | Fin de chaque sprint à partir du Sprint 2 |
| **Performance et sobriété** | `PERF-` | Plan des requêtes SQL (`EXPLAIN`), réseau ralenti (3G), 304 quand rien ne change, poids des pages | Outils du navigateur, `EXPLAIN ANALYZE` | Non | Sprint 3 (S3-15) et recette |
| **Recette** | `REC-` | Parcours complets de bout en bout, sur Firefox et Chrome ; les 2 parcours avec n8n forment la famille `REC-NC-` | Cahier manuel | Non | Fin de chaque sprint (parcours disponibles), campagne complète au Sprint 4 (S4-02) |
| **No code** | `REC-NC-` | Scénarios n8n : déclencheur, condition, action ; webhook falsifié ou rejoué refusé | Cahier manuel + cas `INT-` côté API | En partie | Sprint 3, puis recette |

**Pourquoi cette répartition.** La logique (règles, framework) est testée en masse et en millisecondes. Ce qui dépend d'un humain (lecteur d'écran, ressenti d'un parcours) est testé moins souvent, mais toujours avec le même gabarit. Le DOM est testé en partie automatiquement : un faux DOM sous Node, et des pages de test dans Chrome rejouées par la CI (ADR 008, mises à jour du 27/12/2026). Les parcours complets restent couverts par l'application de démonstration (S2-11, parcours `JS-TODO-NAV` rejoué par la CI) et par les cas `A11Y-` et `REC-`.

## 3. Lien avec les user stories

Chaque critère d'acceptation d'une user story (format « Étant donné… quand… alors… ») devient **au moins un cas**. Le tableau donne les types mobilisés et les familles de cas.

| US | Titre court | Types | Cas principaux |
|---|---|---|---|
| US-01 | S'inscrire | INT, SEC, A11Y, JS | `INT-AUTH` (pseudonyme pris, erreur sous le champ), `JS-AUTH` (règles du formulaire, messages, session sans e-mail ; S2-02), `SEC-AUTH` (hash seul en base, jamais dans une réponse), `A11Y-FORM` |
| US-02 | Se connecter, se déconnecter | INT, SEC, JS | `INT-AUTH` (401 au message unique, jeton expiré, jeton révoqué), `JS-AUTH` (paramètre `retour` limité aux chemins internes ; S2-02) |
| US-03 | Profil et statistiques | INT, JS, A11Y | `INT-PROFILE` (agrégats), `JS-PROFILE` (formulaire, session), `A11Y-PROFILE` (choix de l'avatar au clavier : vérifié dans Chrome au parcours de la session 23, hors CI) |
| US-04 | Salon en direct | SYNC, JS, REC | `SYNC-` (`ETag`), `INT-ROOM-03` (liste, 304, en ligne ; S2-04), `JS-LOBBY` (filtre local sans appel), `JS-POLLER` (S2-04), `REC-01` ; « sans rechargement » vérifié dans Chrome au parcours de la session 24, hors CI |
| US-05 | Créer une partie | INT | `INT-ROOM-01` (code de 6 caractères, collision, refus si déjà en partie ; S2-04) |
| US-06 | Rejoindre par code | INT, CONC, A11Y | `INT-ROOM-02` (404, 409, idempotence ; S2-04), `INT-ROOM-03` (limite de 10 essais), `CONC-01` (dernière place, S2-08), `A11Y-ROOM` (focus sur le titre : vérifié dans Chrome, session 24) |
| US-07 | Salle d'attente | INT, JS, SYNC, A11Y | `INT-ROOM-04` (prêt, départ, transfert d'hôte ; S2-05), `SYNC-01` à `SYNC-03` (304, état complet, non-membre ; S2-06), `JS-ROOM-01` (annonces), `JS-ROOM-03` et `JS-SYNC-02` (une réponse ancienne n'écrase pas l'état), `A11Y-ROOM` (« Prêt » en texte et icône, annonces : vérifiés dans Chrome, session 25, hors CI) |
| US-08 | Lancer la partie | INT, JS, A11Y | `INT-ROOM-05` (403, 409, tirages enregistrés, main privée ; S2-05), `JS-ROOM-02` (bouton et sa raison), `A11Y-ROOM` (bouton expliqué : vérifié dans Chrome, session 25, hors CI) |
| US-09 | Carte ou capacité | RULE, INT, JS, REC | Capacités (S3-02) : `RULE-ABIL-01` à `-49`, partagés PHP et JS, `-50` à `-55` (moteur) ; `INT-ACTION-08` (X1, X4, X8, X10) et `-09` (carte volée secrète) ; `JS-GAME-09` et `-10` ; choix de la cible : parcours Chrome, dans la CI. Cartes et pièges (S3-03) : `RULE-CARD-01` à `-52`, partagés PHP et JS, `-70` à `-79` (moteur) ; `INT-ACTION-10` (X7, X9, X10, idempotence) et `-11` (main adverse absente des réponses) ; `JS-GAME-11` et `-12` ; section « Cartes » du parcours Chrome |
| US-10 | Lancer et voir les coups | RULE, JS, INT, A11Y | `RULE-T1` à `RULE-T7`, `RULE-MOVE-01` à `22`, `RULE-TURN-01` à `09` (S2-07), `INT-ACTION-01` à `07` (S2-08), `JS-GAME-01` à `08` (géométrie, aperçu, choix, noms, phrases, clés ; S2-09), `INT-X`, `A11Y-GAME` |
| US-11 | Déplacer souris ou clavier | A11Y, INT, SEC | `JS-GRID-01` (flèches, S2-09), `A11Y-GAME` (ordre de tabulation, focus conservé ; vérifié dans Chrome, session 29, hors CI), `INT-X` (422 `ILLEGAL_MOVE` journalisé) |
| US-12 | Suivre les coups des autres | SYNC, JS, A11Y | `SYNC-01` à `SYNC-03`, `JS-SYNC-01` à `04` (rythme, versions, réveil, connexion ; S2-06), `JS-GAME-05` (phrases du journal et des annonces ; S2-09), `JS-ANNOUNCER` (une annonce par seconde au plus), `JS-POLLER` (pause onglet masqué) ; onglet masqué, hors ligne et 3G lente vérifiés dans Chrome, session 26, hors CI |
| US-13 | Joueur absent | SYNC, RULE | `SYNC-08`, `-09`, `-13` à `-18` (échéance, une seule action automatique, `timers:tick` ; S3-04), `RULE-AUTO-01` à `03` (action automatique, exclusion après 3 tours ; S2-07), `CONC-04`, `JS-GAME-13` et `-14`, section « Minuteur » du parcours Chrome |
| US-14 | Abandonner | INT, A11Y | `INT-GAME-01` à `-03` (plateau, dernier joueur gagnant, abandon après l'échéance ; S3-04), `CONC-05`, section « Abandon » du parcours Chrome (focus sur « Continuer la partie », focus gardé dans la fenêtre, Échap) |
| US-15 | Chat | INT, JS, SYNC, SEC | `INT-CHAT-01` et `-02` (accès, 280 caractères, filtrage, 429), `SYNC-04`, `JS-CHAT-01` à `-04` ; section « Discussion » du parcours Chrome : HTML affiché en texte brut chez 3 joueurs (risque R09) ; S3-05 |
| US-16 | Signaler un message | INT, SEC | `INT-CHAT-03` (signalement compté une fois ; webhook émis, signé et journalisé), `CONC-06` (deux signalements simultanés), section « Discussion » du parcours Chrome (signalement au clavier) ; S3-05 |
| US-17 | Classement et revanche | INT, JS, CONC, A11Y, REC | `RULE-END-01` à `03` (victoire, limite, départs ; S2-07), `INT-GAME-04` à `-08` (statistiques, revanche, refus, réponses, invitations fermées), `JS-RESULT-01` à `-07` (écran de fin, invitations), `CONC-07` (revanches simultanées), section « Fin de partie et revanche » du parcours Chrome ; S3-06. Reste `A11Y-END` (écoute) et `REC-02`. Le ticket annonçait `INT-GAME-01` à `-03`, déjà pris par l'abandon (US-14) |
| US-18 | Rejeu pas à pas | INT, RULE, A11Y | `RULE-REPLAY-01` et `02` (60 parties rejouées, état identique après chaque événement ; S2-07), `INT-REPLAY-01` à `-05` (chaque étape = état relevé pendant la partie, sans tirage ; secrets ; pages ; refus ; historique incomplet), `JS-REPLAY-01` à `-05` (récit, commandes, lecture, pause, annonces), section « Rejeu » du parcours Chrome (clavier, état final) ; S3-07. Reste `A11Y-REPLAY` (écoute) |
| US-19 | Modération sans tout lire | REC-NC, INT, SEC | `REC-NC-01` (signalé 3 fois → masqué), `INT-AI` (repli si l'IA ne répond pas en 5 s), `INT-HMAC-01` à `03`, `INT-ADMIN-01` à `04` (S2-12) |
| US-20 | Récapitulatif hebdomadaire | REC-NC | `REC-NC-02` (déclenchement du lundi, route d'administration à clé), `INT-ADMIN-05` (statistiques ; S2-12) |
| US-21 | Export et suppression | INT, SEC | `INT-GDPR` (export sans données d'autrui, anonymisation), `SEC-AUTHZ` |
| US-22 | Tour Nocturne | RULE, A11Y | `RULE-NIGHT` (déclenchement, pièges tirés et enregistrés), `A11Y-GAME` (thème nuit, contraste) |
| US-23 | Classement général | INT, JS, PERF, A11Y | `INT-RANKING-01` et `-02` (rangs et égalités, pages et tris), `INT-GAME-09` et `JS-RESULT-09` (historique), `JS-RESULT-08` (vrai tableau, en-têtes, tri annoncé), section « Classement et historique » du parcours Chrome ; S3-06. Reste `PERF-SQL` (S3-15) et `A11Y-RANKING` (écoute) |
| US-24 | Passifs des personnages | RULE, JS, REC | `RULE-PASSIVE-01` à `-30`, partagés PHP et JS (01 Trot, 02 Armure Lourde, 03 Protection Arcanique, 04 Marche Ombragée, puis les limites ; S3-01) ; `JS-GAME-04` (texte du passif) ; affichage au survol et au focus : parcours Chrome, dans la CI |

## 4. Lien avec les risques

Chaque risque de [risques.md](../conception/risques.md) a au moins un type de test. Les risques de criticité élevée (≥ 6) ont un test **automatisé** ou une vérification **à chaque sprint** (risques.md § 4).

| Risque | Criticité | Types | Vérification |
|---|---|---|---|
| R01 Triche sur le dé ou l'état | 6 | INT, SEC | Une requête `roll` qui contient une valeur : valeur ignorée ; un état envoyé : 422 |
| R02 Actions illégales | 9 | INT, RULE | Les 18 cas `INT-X1-01` à `INT-X18-01` ; chaque refus présent dans le journal. Livrés en S2-08 : X1 (`INT-X1-01`), X2, X3, X5, X6, X11 et X16 (réunis dans `INT-X2-01`), X17 |
| R03 Actions simultanées | 6 | CONC, INT | `CONC-01` (dernière place), `CONC-02` (deux coups) : une seule requête appliquée, l'autre 409 ; `INT-ACTION-05` (verrou tenu plus de 2 s : 503) ; S2-08 |
| R04 Double clic, requête rejouée | 6 | INT | Même clé d'idempotence deux fois : un coup en base, deux réponses identiques (`INT-X17-01`), même en parallèle (`CONC-03`) ; S2-08. Côté client : une clé par intention (`JS-GAME-06`, S2-09) |
| R05 Joueur absent | 6 | SYNC, RULE | Échéance dépassée sans requête : action automatique ; 3 tours automatiques : exclusion |
| R06 Divergence aperçu / serveur | 4 | RULE | Le fichier de cas partagé passe à l'identique en PHP et en JS |
| R07 Rejeu infidèle | 6 | INT | État final reconstruit = état final enregistré, sans aucun tirage (`INT-REPLAY-01`) ; l'API refait cette comparaison à chaque lecture et refuse un écart (`INT-REPLAY-05`) |
| R08 Fuite de la main adverse | 6 | INT, SEC | État lu par A : aucune carte de B ; aucune réponse avec `password`, `token` ou l'e-mail d'autrui |
| R09 XSS | 9 | JS, SEC, REC | `JS-H` : une chaîne `<img onerror>` devient un nœud texte ; recette : chat et pseudonyme affichés en texte brut ; en-tête CSP présent |
| R10 Injection SQL | 6 | INT, STAT | Code `' OR 1=1 --` : 404 normal ; `grep` : aucune requête par concaténation |
| R11 Vol de session, force brute | 6 | INT, SEC | Jeton expiré ou révoqué : 401 ; 10 échecs rapides : 429 |
| R12 Webhook falsifié ou rejoué | 3 | INT, REC-NC | L'API signe chaque webhook sortant (`INT-HMAC` : signature recalculée identique, horodatage présent ; S2-12) ; signature modifiée ou horodatage de plus de 5 min : refusé par n8n (401, vérifié dans la CI par [cas-webhooks.mjs](../../scripts/cas-webhooks.mjs)) ; clé d'administration sur une route de jeu : **401**, car elle vaut une absence de jeton (`INT-ADMIN-01`) |
| R13 Fuite d'un secret | 3 | STAT, SEC | Recherche de clés dans le dépôt et dans le JS servi ; audit Strix |
| R14 IA indisponible ou lente | 4 | INT, REC | IA simulée injoignable : message mis en file humaine ; coût mesuré |
| R15 Réseau instable | 4 | JS, REC | `JS-POLLER` (temporisation croissante) ; réseau coupé 10 s : bandeau, puis reprise sans rechargement |
| R16 Interface inaccessible | 6 | A11Y | Partie complète au clavier seul et avec NVDA à chaque fin de sprint ; audit RGAA (S4-04) |
| R17 Retard en solo | 9 | Pilotage | Campagne datée à chaque revue : tous les cas *Must* du sprint passés, sinon coupe notée |
| R18 Solo ou jeu refusés | 6 | Pilotage | Réponse de l'équipe pédagogique archivée avant le Go/No-Go |
| R19 Environnement non reproductible | 6 | REC, STAT | `REC-00` : clone neuf, `docker compose up -d --build`, partie jouable sans étape manuelle ; la CI fait de même |
| R20 Ne pas savoir expliquer son code | 6 | Pilotage | Répétition : expliquer sans support le noyau de chaque framework (S4-09) |

R17, R18 et R20 sont des risques **de projet** : ils ne se testent pas dans le logiciel. Leur « test » est une **vérification de pilotage**, datée dans la revue de sprint.

## 5. Identifiants des cas

Format : `TYPE-MODULE-NN` (ex. `PHP-ROUT-01`, `JS-VDOM-03`, `INT-AUTH-02`, `A11Y-GAME-04`). Le module est un mot court en anglais, abrégé s'il est long, comme dans les critères des tickets du backlog : `PHP-KER`, `PHP-ROUT`, `PHP-DI`, `PHP-MW`, `PHP-VAL`, `PHP-DAL`, `JS-VDOM`, `JS-COMP`, `JS-ROUT`, `JS-HTTP`, `JS-TYPE`. Les exemples de l'[ADR 008](../adr/008-outillage-de-tests.md) (`PHP-ROUTER-01`) étaient illustratifs : la forme abrégée du backlog fait foi, car elle figure déjà dans les issues du Sprint 1.

| Cas déjà rédigés | Deviennent |
|---|---|
| T1 à T7 ([règles § 11](../conception/regles-du-jeu.md)) | `RULE-T1-01` à `RULE-T7-01` (les variantes d'un même exemple prennent `-02`, `-03`…) |
| X1 à X18 ([machines à états § 6](../conception/machines-a-etats.md)) | `INT-X1-01` à `INT-X18-01` (même règle pour les variantes) |
| SYNC-01 à SYNC-18 ([synchronisation](../architecture/synchronisation.md)) | inchangés |
| `GAME-*` des critères de vérification du backlog (S2-02 à S3-14), corrigés à la [revue du Sprint 0](../pilotage/revues/sprint-0.md) | famille du § 3 : `INT-AUTH`, `INT-PROFILE`, `INT-ROOM`, `JS-LOBBY`, `INT-HMAC`, `RULE-PASSIVE`, `RULE-ABIL`, `RULE-CARD`, `RULE-AUTO`, `INT-CHAT`, `INT-GAME`, `RULE-NIGHT`, `INT-GDPR` |
| Tests de vérification des risques | repris dans le cas qui les couvre, avec le risque dans la colonne « Exigence » |

Un identifiant n'est **jamais réutilisé** : un cas supprimé garde son numéro, marqué « Retiré ».

## 6. Environnement et données de test

| Élément | Règle |
|---|---|
| Base de données | Une base **dédiée** `ludo_test` dans le même conteneur PostgreSQL. **Mise à jour du 27/12/2026 (S2-01, à valider)** : avant **chaque** test, la classe [`DatabaseTestCase`](../../apps/ludo/api/tests/Support/DatabaseTestCase.php) recrée le schéma et applique toutes les migrations (environ 0,15 s), au lieu d'une transaction annulée à la fin du test. Le code testé valide donc ses transactions comme en production, et les actions différées après validation (`afterCommit`, webhooks) s'exécutent. Garde-fou : refus si `DB_TEST_NAME` désigne la base de l'application |
| Intégration sans serveur web | Les tests `INT-` construisent un objet `Request` et appellent le noyau (`Kernel::handle()`) directement : toute la pile s'exécute (middlewares, contrôleur, base), sans Nginx ni réseau. Seuls les cas `CONC-` passent par HTTP, car il faut deux requêtes réellement simultanées |
| Temps | `ClockInterface` : `FrozenClock` dans les tests (minuteur, expiration des jetons, salle inactive) |
| Hasard | Générateur injecté : une suite de valeurs fixée par le test (dé, mélange, pièges nocturnes). Jamais de `random_int` réel dans un test |
| Données | Jeux de données construits par le test, ou comptes de démonstration générés par `bin/nyx seed` (aucune donnée personnelle réelle) |
| Navigateurs | Firefox et Chrome à jour ; **NVDA + Firefox** sous Windows comme couple de référence pour le lecteur d'écran ; mobile : vue 360 de large des outils de développement, et un vrai téléphone pour la recette finale |
| Réseau | Profil « 3G lente » des outils du navigateur pour les cas `PERF-` et `REC-` |

## 7. Quand les tests sont passés

| Moment | Ce qui tourne | Preuve |
|---|---|---|
| Avant chaque commit (poste) | Tests du module modifié (`bin/nyx test`, `node --test`) | — |
| Chaque PR ([CI](../architecture/integration-continue.md), S1-16) | `STAT-`, `PHP-`, `JS-`, `SASS-`, `RULE-`, `INT-`, `SYNC-`, `CONC-` ; contrastes et débordements des maquettes | Coche verte avant fusion (exigée par le jeu de règles de `main` : proposé en S1-16) |
| Fin de chaque sprint | Campagne : cahiers manuels (`A11Y-`, `REC-`, `REC-NC-`) des fonctions livrées, plus un rappel de la dernière CI verte | Tableau de campagne daté dans `docs/pilotage/revues/sprint-N.md` |
| Sprint 4 | Campagne complète (S4-01, S4-02), audit de sécurité (S4-03), audit RGAA (S4-04) | `docs/qualite/cahiers/`, rapports d'audit |

**Montée en charge par sprint.**

| Sprint | Familles de cas ajoutées |
|---|---|
| 1 | `STAT-`, `PHP-` (nyx-php), `JS-` (nyx-js) |
| 2 | `RULE-T*`, `INT-AUTH`, `JS-AUTH`, `INT-PROFILE`, `JS-PROFILE`, `INT-ROOM`, `JS-LOBBY`, `JS-ROOM`, `JS-SYNC`, `JS-GAME`, `JS-GRID`, `JS-UI`, `JS-TODO`, `INT-X*`, `INT-HMAC`, `INT-ADMIN`, `SYNC-`, `CONC-`, premiers `A11Y-` (formulaires, plateau au clavier), `REC-00` et `REC-01` |
| 3 | `RULE-` des cartes, capacités, passifs et de la nuit, `RULE-AUTO`, `INT-CHAT`, `INT-GAME`, `INT-REPLAY`, `INT-AI`, `INT-GDPR`, `REC-NC-01` et `REC-NC-02`, `PERF-SQL` |
| 4 | Campagne complète, audits, `REC-` restants |

## 8. Critères d'entrée et de sortie

| Niveau | Critère |
|---|---|
| **Fusion d'une PR** | CI verte ; un cas ajouté ou mis à jour pour chaque comportement nouveau ou corrigé |
| **Fin de sprint** | Tous les cas des user stories *Must* du sprint exécutés ; **0 anomalie bloquante** ouverte ; les écarts notés dans la revue |
| **Version livrée (19/01/2027)** | 0 anomalie bloquante ni majeure ouverte ; Q1 atteint (§ 9) ; audits de sécurité et RGAA faits, avec un plan pour ce qui reste |

## 9. Objectifs chiffrés

| Exigence | Minimum du sujet | Objectif |
|---|---|---|
| Cas PHP | 15 | 25 (nyx-php et API ensemble), pour garder de la marge si un cas est retiré |
| Cas JS | 15 | 20 |
| Cas de règles (PHP **et** JS) | 15 | 25 (T1 à T7, cartes, capacités, passifs, nuit, action automatique) |
| Scénarios de recette | 5, dont 2 no code | 6 : `REC-00` à `REC-03`, plus `REC-NC-01` et `REC-NC-02` |
| Campagnes | une par fin de sprint | Sprints 1 à 4 |

Il n'y a pas de mesure de couverture de code (ADR 008). La couverture se mesure **par exigence** : les tableaux des § 3 et § 4 doivent avoir au moins un cas réussi par ligne à la fin du Sprint 4.

## 10. Protocole d'anomalies

Une anomalie est un écart entre le **résultat obtenu** et le **résultat attendu** d'un cas, ou un comportement qui contredit une user story ou les règles. Un manque (fonction pas encore faite) n'est pas une anomalie : c'est un ticket de backlog.

### 10.1 Gravité

| Gravité | Définition | Délai de traitement |
|---|---|---|
| **Bloquante** | On ne peut plus jouer ou finir une partie ; perte ou corruption de données ; faille de sécurité ; action impossible au clavier ou au lecteur d'écran sans contournement | Corrigée **avant toute autre tâche** |
| **Majeure** | Une fonction *Must* est dégradée, mais un contournement existe ; résultat faux sans perte de données | Corrigée **dans le sprint en cours** |
| **Mineure** | Gêne d'affichage ou de confort, sans effet sur le jeu ni sur l'accessibilité | Mise au backlog ; peut être coupée comme une *Could* |

### 10.2 Cycle de vie

```mermaid
flowchart LR
    A["Écart constaté"] --> B["Issue « Anomalie » : gravité, cas, étapes, attendu / obtenu, environnement"]
    B --> C{"Reproductible ?"}
    C -- non --> R["Refusée ou « À surveiller », motif noté"]
    C -- oui --> D["Branche fix/n°-slug"]
    D --> E["Test qui reproduit l'anomalie : il échoue"]
    E --> F["Correction : le test passe"]
    F --> G["Cas concerné rejoué + suite complète en CI"]
    G --> H["PR qui ferme l'issue, fusionnée"]
    H --> I["Statut « Vérifiée » dans suivi-anomalies.md"]
```

1. **Signaler** : issue créée avec le modèle « Anomalie » (gravité, cas de test concerné, étapes, attendu et obtenu, environnement). Le cas passe au statut « Échoué » dans le cahier, avec le numéro de l'issue.
2. **Qualifier** : reproduire. Si l'écart ne se reproduit pas, l'anomalie est refusée ou mise « À surveiller », avec le motif.
3. **Écrire d'abord le test qui échoue** : un cas automatisé reproduit l'anomalie avant toute correction. C'est ce qui empêche son retour.
4. **Corriger** sur une branche `fix/<n°>-<slug>`, puis rejouer le cas et toute la suite en CI.
5. **Fermer** : PR « Closes #n » fusionnée, statut « Vérifiée » et date dans [suivi-anomalies.md](suivi-anomalies.md), cas repassé à « Réussi » dans le cahier.
6. **Rendre compte** : la revue de sprint compte les anomalies ouvertes, fermées et refusées par gravité.

### 10.3 Statuts

`Ouverte` → `En cours` → `Corrigée` (PR fusionnée) → `Vérifiée` (cas rejoué avec succès). Ou `Refusée` (pas une anomalie, ou non reproductible), avec le motif.

## 11. Limites assumées

- **Un seul testeur** (projet en solo), qui teste son propre code. Parades :
  - les cas sont écrits **à partir des critères d'acceptation**, avant le code ;
  - un agent de relecture (`test-engineer`) relit les cahiers ;
  - les audits du Sprint 4 utilisent des outils indépendants (Strix, NVDA).
- **Peu de navigateur piloté** : un seul parcours du jeu est dans la CI ([parcours-jeu.mjs](../../scripts/parcours-jeu.mjs), S3-01) ; les autres parcours d'interface sont manuels, donc plus rares. Les modules purs portent l'essentiel de la logique côté client pour réduire ce qui n'est testable qu'à la main.
- **Pas de couverture de code** mesurée (ADR 008) : remplacée par la traçabilité des § 3 et § 4.

## 12. Décisions prises par cette stratégie (validées le 23/12/2026)

| N° | Décision | Pourquoi |
|---|---|---|
| Q-1 | Tests d'intégration **dans le processus** : une `Request` passée à `Kernel::handle()`, sur une base `ludo_test` recréée à chaque exécution, chaque test dans une transaction annulée | Toute la pile est testée sans serveur web, vite et de façon isolée, avec le lanceur maison |
| Q-2 | Cas de **concurrence** (`CONC-`) par des requêtes HTTP en parallèle contre la pile Docker. Adapté en S2-08 : script **Node** (il faut lire l'état JSON entre deux coups) et **étape de la tâche Docker** (pas de seconde pile à démarrer) | Deux transactions réellement simultanées ne se simulent pas dans un seul processus PHP |
| Q-3 | Identifiants `TYPE-MODULE-NN` avec les modules abrégés du backlog ; T1-T7 deviennent `RULE-T*`, X1-X18 deviennent `INT-X*`, SYNC-xx inchangés ; `GAME-RULE-` et `GAME-CONC-` des tickets S2-07 et S2-08 deviennent `RULE-` et `CONC-` (complété à la revue du Sprint 0 : les 13 autres `GAME-*` du backlog prennent la famille du § 3) ; un numéro n'est jamais réutilisé | Traçabilité stable de l'exigence au test, et lien avec les documents déjà écrits |
| Q-4 | Trois niveaux de gravité avec un délai chacun ; une anomalie bloquante passe avant toute autre tâche | Règle simple, compatible avec la règle de coupe des sprints |
| Q-5 | Sortie de sprint : 0 bloquante ouverte ; livraison : 0 bloquante et 0 majeure | Critère mesurable, noté dans chaque revue |
| Q-6 | Couple de référence pour le lecteur d'écran : **NVDA + Firefox** sous Windows | Gratuit, le plus utilisé avec NVDA, et c'est l'outil de l'audit RGAA (S4-04) |
| Q-7 | Risques de projet (R17, R18, R20) vérifiés par des contrôles **de pilotage** datés dans la revue, et non par des tests logiciels | Ils ne dépendent pas du code ; les appeler « tests » serait trompeur |
| Q-8 | Objectifs au-dessus du minimum (25 PHP, 20 JS, 25 règles, 6 recettes) | Marge si un cas est retiré ou fusionné |
