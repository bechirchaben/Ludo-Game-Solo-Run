# Journal des sessions d'IA

> Livrable Q3. Chaque session significative : objectif, prompt, résultat, corrections apportées, analyse critique.
> Outil : Claude Code (extension VS Code), avec les skills `agent-skills` (planification, git, contexte…), `ui-ux-pro-max`, skills de sécurité Strix et `find-docs`.

---

## Session 1 — 18/12/2026 — Analyse du sujet et mise en place du pilotage

**Objectif** : analyser le sujet et les règles du jeu, initialiser le dépôt, planifier les sprints jusqu'au 19/01/2027, créer le Kanban, le tableau des sprints et la roadmap sur GitHub.

**Prompt (résumé)** : « Analyse ces deux fichiers (sujet + règles), comprends ce qu'il faut rendre (les règles du projet priment sur les règles du jeu), prépare le dépôt GitHub, fais les sprints pour arriver à la date exacte, un tableau Kanban, un tableau des sprints et la roadmap. Explique chaque sprint, l'architecture et les techniques dans un fichier dédié mis à jour à chaque fois. Retiens tout d'une session à l'autre. Utilise les skills installés. »

**Résultat** :
- Arborescence du dépôt (frameworks / apps / docs) respectant la règle d'or.
- CLAUDE.md (instructions projet), CONTRIBUTING.md (workflow Git), modèles de tickets et de PR.
- Règles du jeu v0 avec 18 ambiguïtés repérées et des propositions de résolution.
- Backlog de 84 tickets (critères d'acceptation, vérification, dépendances, taille, priorité MoSCoW) généré par script dans GitHub Issues + GitHub Projects (statut, sprint, priorité, taille, partie du sujet).
- Tableau des sprints, roadmap (Gantt), matrice de traçabilité des exigences, EXPLICATIONS.md.

**Corrections apportées / points de vigilance** :
- Le calendrier du sujet (13 semaines, sprints de 2 semaines) est incompatible avec la date de démarrage (18/12) : sprints ramenés à 1 semaine, écart à faire valider.
- Le sujet impose ≥ 3 joueurs : le mode 2 joueurs des règles d'origine est retiré.
- Un ancien tableau de groupe existait (projet n°2, dépôt `ludo-realm-of-shadows`) : non modifié, un nouveau tableau a été créé.

**Analyse critique** :
- Les choix techniques proposés (PostgreSQL, interrogation courte, jetons opaques, n8n) sont des **propositions** : ils doivent être argumentés dans les ADR du Sprint 0 et je dois pouvoir les défendre seul à l'oral.
- Le volume du backlog est ambitieux pour une personne : la règle de coupe MoSCoW (SPRINTS.md) doit être appliquée sans hésiter.
- À vérifier moi-même : l'exigence « type_checker version 3 » fait référence au cours de JS ; l'IA ne connaît pas ce cours, le format attendu est à confirmer avec le support de cours.

---

## Session 2 — 18/12/2026 — Règles du jeu v1 (S0-03)

**Objectif** : transformer les règles v0 en v1 complètes et sans ambiguïté (livrable A1).

**Prompt (résumé)** : « On commence le sprint 0 avec les règles v1. »

**Méthode** : skill `interview-me` : une question à la fois, chacune avec une proposition, un niveau de confiance affiché, puis une synthèse soumise à validation explicite avant d'écrire.

**Résultat** :
- 5 décisions prises par moi : contenu « cœur solide + nuit légère », carte et capacité **avant le lancer uniquement** (j'ai écarté la proposition de l'IA, plus fidèle mais plus complexe), minuteur 30 s, composition des paquets, synthèse.
- Document v1 : plateau numéroté généré par script (pour éviter les erreurs de coordonnées), notion de progression 0-56, ordre de calcul du dé, cartes complètes, cas particuliers, 7 cas de test, table de traçabilité.

**Corrections apportées** :
- L'IA proposait des actions avant **ou** après le lancer : j'ai choisi « avant uniquement » pour réduire la machine à états. Les autres arbitrages ont suivi ce principe de simplicité.
- La proposition v0 d'un délai de reconnexion de 60 s a été remplacée par une règle unique (action automatique + exclusion après 3 tours automatiques).

**Analyse critique** :
- Plusieurs règles fines (Coup de Bouclier sur case sécurisée, Poussée vers une case occupée, Frappe de l'Ombre) ont été **déduites par l'IA** du principe de simplicité, sans question dédiée : à relire attentivement avant fusion, car c'est moi qui devrai les défendre.
- L'équilibrage (quantités de cartes, portées) n'est pas testé : il faudra ajuster après les premières parties (Sprint 3).

---

## Session 3 — 21/12/2026 — Validation du solo (S0-01) et fiche studio et jeu (S0-02)

**Objectif** : produire le livrable J1 (studio, jeu, problématique, angle A) et préparer la demande de validation à l'équipe pédagogique.

**Prompt (résumé)** : « Fusionne la PR et passe aux tickets #1 et #2. »

**Résultat** :
- Fiche studio et jeu, avec une problématique reformulée à partir des mots-clés du sujet et un tableau « minimum de l'angle A → règle → ticket ».
- Brouillon du message à l'équipe pédagogique.

**Corrections apportées / points de vigilance** :
- En relisant le texte du sujet, l'IA a relevé la clause « deux groupes ne peuvent pas choisir le même jeu » : le jeu était celui de mon ancien groupe. Le point est ajouté à la demande de validation.
- Le projet GitHub n°3 est privé : le lien envoyé aux enseignants ne fonctionnerait pas sans changer sa visibilité.

**Analyse critique** :
- Le public visé (amis à distance, 10 ans et plus) et la durée (20-30 min) sont des **propositions** de l'IA : la durée repose sur la limite de 40 tours de table et devra être mesurée sur de vraies parties au Sprint 3.

**Suite de la session 3 — Parcours (S0-04)** :
- Prompt : « Fusionne la PR #86 et passe au ticket #4. »
- Résultat : parcours global, 7 écrans, 3 diagrammes de séquence, 22 identifiants de user stories.
- Vérification : les 4 diagrammes ont été passés dans l'analyseur officiel de Mermaid (aucune erreur) avant la PR.
- Correction : l'IA a repéré que le ticket S3-04 parlait encore d'un délai de reconnexion supprimé par les règles v1, et l'a aligné.
- Analyse critique : les chemins d'API des séquences sont provisoires. Ils devront être repris à l'identique dans l'OpenAPI (S0-11), ou les diagrammes devront être corrigés.

**Suite de la session 3 — Machines à états (S0-05)** :
- Prompt : « Fusionne la PR #87 et passe au ticket #5. »
- Résultat : 4 machines à états (partie, tour, joueur, jour / nuit), tableaux de transitions, 17 transitions illégales, liste des événements enregistrés.
- Vérification : 4 diagrammes `stateDiagram-v2` validés par l'analyseur Mermaid.
- Correction : la description du ticket mentionnait encore une phase « action après » supprimée par les règles v1 ; elle a été alignée.
- Analyse critique : l'IA a ajouté une règle absente des règles v1, l'annulation d'une salle inactive depuis 30 min. Elle est notée dans decisions.md « à confirmer ». Les codes d'erreur proposés devront être repris dans l'OpenAPI (S0-11).

**Suite de la session 3 — User stories (S0-06)** :
- Prompt : « Fusionne la PR #88 et passe au ticket #6. »
- Résultat : 24 user stories avec critères Given/When/Then, priorités alignées sur le backlog, traçabilité vers les tickets.
- Vérification : un script a contrôlé l'existence et le numéro de chaque ticket cité, la couverture des *Must* et le nombre de critères par story. Il a détecté un ticket *Must* (S2-08) rattaché à aucune story, corrigé avant la PR.
- Analyse critique : les règles de validation du compte (pseudonyme 3-20 caractères, mot de passe d'au moins 12) et l'absence de « mot de passe oublié » sont des choix de l'IA, notés dans decisions.md ; à confirmer en même temps que le registre RGPD (S0-09).

**Suite de la session 3 — Risques (S0-07)** :
- Prompt : « Fusionne la PR #89 et passe au ticket #7. »
- Résultat : registre de 20 risques avec probabilité, impact, criticité, parade, ticket et test de vérification ; carte de chaleur.
- Vérification : un script a contrôlé les numéros de tickets cités, le calcul P × I et la concordance de la carte de chaleur avec le registre.
- Analyse critique : les notes P et I sont des estimations, à réévaluer à chaque revue de sprint. L'IA a proposé un fichier de cas de règles partagé entre PHP et JS (R06) : décision à acter dans un ADR.

**Suite de la session 3 — Modèle de données (S0-08)** :
- Prompt : « Fusionne la PR #90 et passe au ticket #8. »
- Résultat : MCD et MLD en Mermaid (13 tables), justification de la 3FN, preuve que le rejeu n'utilise que ces tables, dictionnaire de chaque colonne.
- Vérification : diagrammes validés par l'analyseur Mermaid ; un script a comparé table par table et colonne par colonne le MLD et le dictionnaire, et vérifié les totaux des paquets (30 et 12).
- Analyse critique : le choix « instantané JSON + historique » a été fait par l'IA sans question dédiée. Il est structurant (moteur de règles, synchronisation, rejeu) et sera argumenté dans un ADR, avec l'alternative d'un état entièrement relationnel.

**Suite de la session 3 — Registre RGPD (S0-09)** :
- Prompt : « Fusionne la PR #91 et passe au ticket #9. »
- Résultat : registre de 7 traitements avec durées chiffrées, tableau de ce qui sort de l'API, droits des personnes, règles de validation de chaque champ.
- Vérification : noms des variables de purge de n8n vérifiés dans la documentation officielle (ctx7) ; un script a contrôlé que chaque colonne 🔒 du dictionnaire figure dans le registre.
- Correction : en appliquant la minimisation, l'IA a relevé que l'envoi du pseudonyme à l'API Claude était inutile ; quatre documents et le ticket #63 ont été alignés sur « texte seul ».
- Analyse critique : les conditions de conservation et de transfert d'Anthropic n'ont pas été affirmées de mémoire. Elles sont à vérifier et citer lors de l'intégration (S3-13).

**Suite de la session 3 — Concurrence (S0-10)** :
- Prompt : « Fusionne la PR #92 et passe au ticket #10. »
- Résultat : stratégie en 3 protections (verrou de ligne, version attendue, clé d'idempotence), scénario pas à pas, comparaison avec le verrou optimiste seul, `SERIALIZABLE` et un verrou par fichier, 8 cas de test.
- Vérification : diagramme validé par l'analyseur Mermaid ; le compte des transitions illégales a été mis à jour dans les 3 documents qui le citaient.
- Analyse critique : l'ordre « idempotence avant version » et le minuteur « vérifié deux fois » sont des points subtils ; ils devront être couverts par les tests C2 à C4 dès le Sprint 2, car une erreur ici ne se verrait qu'en conditions réelles.

**Suite de la session 3 — Contrat d'API (S0-11)** :
- Prompt : « Fusionne la PR #93 et passe au ticket #11. »
- Résultat : contrat OpenAPI 3.1 (31 opérations, 3 webhooks, schéma `Error` unique) et document d'accompagnement (conventions, 15 codes HTTP justifiés, catalogue de 39 codes d'erreur).
- Vérification : validation par Redocly CLI (0 erreur, 0 avertissement ; le premier passage a trouvé une erreur de syntaxe YAML, une virgule dans un texte non cité, et des avertissements corrigés) ; un script a vérifié que chaque réponse 4xx/5xx utilise `Error`, que chaque exemple d'erreur est conforme, et que les codes du contrat, du catalogue et des machines à états concordent.
- Analyse critique : l'IA a pris plusieurs décisions en écrivant le contrat (revanche unique, chat hors version, rejeu côté serveur, suppression sans mot de passe). Elles sont listées comme « à valider » au lieu d'être présentées comme acquises. Le ticket demandait une opération « piocher » : elle a été retirée car elle contredisait les règles v1, et l'écart est expliqué dans le contrat.

## Session 4 — 22/12/2026 — Architecture de nyx-php (S0-12)

**Objectif** : concevoir le framework PHP avant de l'écrire (cycle de requête, diagramme de classes, patrons).

**Prompt (résumé)** : « Fusionne la PR #94 et passe au ticket #12. »

**Résultat** : document d'architecture avec 8 diagrammes Mermaid (vue d'ensemble, séquence, 6 diagrammes de classes réunissant 88 éléments), 11 patrons nommés et situés, partage des responsabilités entre framework et application.

**Corrections apportées / points de vigilance** :
- Le premier jet annonçait « 63 classes » de tête ; le script de décompte en a trouvé 88. Le chiffre a été corrigé : un nombre cité dans un livrable doit venir d'une mesure.
- L'exemple de routes utilisait une syntaxe PHP inexacte pour régler la limite de débit d'une route ; remplacé par une méthode `rateLimit()` ajoutée au diagramme.
- En concevant la limite de débit, l'IA a relevé qu'elle stockerait une donnée personnelle (l'IP) absente du registre RGPD : ajout du traitement T8 avec une empreinte HMAC plutôt qu'un simple SHA-256 (réversible par force brute sur les IPv4).

**Analyse critique** :
- Un diagramme de 88 éléments est complet mais long : à l'oral, il vaudra mieux montrer la vue d'ensemble et un seul diagramme de classes (middlewares).
- Plusieurs choix (pas d'ORM, tâches différées après la réponse au lieu d'une file de messages) ont des limites, écrites au § 7. Ils seront argumentés dans les ADR (S0-16).

**Suite de la session 4 — Architecture de nyx-js (S0-13)** :
- Prompt : « Fusionne la PR #95 et passe au ticket #13. »
- Résultat : cycle de rendu et flux de données (2 schémas + cycle de vie), algorithme de diff par clé décrit en pseudo-code avec la plus longue sous-suite croissante et des exemples chiffrés, règles d'accessibilité (annonces, focus).
- Vérification : diagrammes validés par l'analyseur Mermaid ; un script a vérifié que les exemples de code n'utilisent ni `var` ni mot du jeu (il a relevé `TaskCard`, renommé `TaskItem`) ; contrat revalidé par Redocly après ajout.
- Correction : en décrivant les annonces ARIA, l'IA a relevé que le contrat ne permettait pas de savoir **ce qui vient de se passer** (une carte jouée n'est pas visible dans l'état) : ajout de `recentEvents`. Le premier jet rangeait le jeton en `sessionStorage`, ce qui aurait obligé à se reconnecter dans chaque nouvel onglet : remplacé par `localStorage`, avec la limite écrite.
- Analyse critique : le format du `type_checker` « v3 » reste une proposition faute d'accès au support de cours. La vérification « relu avec l'ADR vDOM » ne peut être faite qu'au ticket S0-16.

**Suite de la session 4 — Architecture de nyx-sass (S0-14)** :
- Prompt : « Fusionne la PR #96 et passe au ticket #14. »
- Résultat : document d'architecture (couches ITCSS, nommage, 87 tokens avec valeurs claires et sombres, règle « rem uniquement », thèmes, 7 fonctions, 9 mixins, 12 composants) et script de vérification des contrastes versionné.
- Vérification : documentation Sass consultée (ctx7) pour `@use`/`@forward`/`with` et la dépréciation de `@import` ; prototype compilé avec Dart Sass 2.3.0 (configuration `with` propagée aux propriétés CSS, erreurs voulues sur `rem(24px)` et une clé inconnue) ; extraits du document recompilés avec `--fatal-deprecation=1.80.0` ; contrastes calculés par script (52 couples, 0 échec) ; règle d'or vérifiée par `grep`.
- Correction : en cherchant les noms qui violeraient la règle d'or, l'IA a trouvé que l'exemple BEM d'EXPLICATIONS (`.nyx-card`) aurait fait échouer la vérification ; remplacé par `.nyx-tile`, et le piège (`keyboard`, `dashboard`…) est documenté. Le premier décompte annonçait 25 rôles de couleur ; le recomptage en a trouvé 24 (total 87 tokens).
- Analyse critique : la palette est une proposition de l'IA, vérifiée en contraste mais pas encore en identité visuelle ; elle reste marquée « provisoire » jusqu'à la charte (S0-17). Le sens de « 2 supports » (exigence B5) n'est pas tranché : à vérifier dans le sujet avant S4-04.

**Suite de la session 4 — Synchronisation (S0-15)** :
- Prompt : « Fusionne la PR #97 et passe au ticket #15. »
- Résultat : document de synchronisation (protocole, règle de la version, fréquences, minuteur, hors ligne et reconnexion, comparaison des mécanismes, 12 cas de test), 2 diagrammes de séquence et 1 diagramme d'états ; contrat complété (`ETag` sur les invitations).
- Vérification : diagrammes validés par l'analyseur Mermaid ; contrat revalidé par Redocly (0 avertissement) et par le script de contrôle des réponses d'erreur ; cohérence relue avec concurrence.md, nyx-php.md (`timers:tick`) et nyx-js.md (`Poller`).
- Corrections et règles déduites : en détaillant le protocole, l'IA a constaté que la fréquence du ticket était inversée (pendant son propre tour, la réponse à chaque action contient déjà le nouvel état) ; elle a relevé qu'une partie sans spectateur resterait figée sans un service planifié, et que repartir de l'ancienne échéance provoquerait une avalanche d'actions automatiques au retour d'un joueur. Ces règles sont marquées « à valider ».
- Analyse critique : l'IA a d'abord envisagé d'ajouter un champ de présence (`isOnline`) au contrat ; le compteur `autoTurns`, déjà présent, suffit pour signaler un joueur absent, d'où une modification du contrat en moins. Les chiffres de charge sont des estimations de conception, à mesurer en S3-16.

**Suite de la session 4 — ADR 001 à 008 (S0-16)** :
- Prompt : « Fusionne la PR #98 et passe au ticket #16. »
- Résultat : 8 ADR (contexte, options comparées, décision, conséquences) et un index ; grille de choix no code pondérée à 8 critères sur 4 plateformes.
- Vérification : recherches web sur les sources officielles (licence n8n, guide de migration n8n 1.0, licence Activepieces, licence Node-RED, zones de données Make) ; les points non confirmés par une source officielle sont marqués « non vérifié » dans la grille. Totaux de la grille recalculés à la main ; contrat revalidé par Redocly.
- Corrections : le premier calcul de la grille donnait Node-RED à 68 et Make à 42 ; le recalcul a donné 71 et 45, ce qui rend n8n et Node-RED presque égaux. L'ADR le dit franchement et explique ce qui les départage (formulaires pour modérateurs, public no code). La recherche a aussi révélé que `.env.example` utilisait des variables n8n supprimées depuis la version 1.0.
- Règle déduite : en rédigeant l'ADR 003, l'IA a remarqué qu'un jeton de 2 h fixes expirerait en pleine partie ; elle propose une expiration glissante plafonnée à 24 h, validée par l'utilisateur le 22/12/2026.
- Analyse critique : les notes de la grille restent un jugement, appuyé sur la documentation mais non sur un essai de chaque outil ; un prototype n8n (S2-12) confirmera la vérification HMAC.

**Suite de la session 4 — Charte graphique (S0-17)** :
- Prompt : « Fusionne la PR #99 et passe au ticket #17. »
- Résultat : charte (direction, logo, couleurs, thème nuit, sièges, typographie, icônes, plateau, mobile, mouvement, accessibilité), logo du studio et planche des sièges en SVG, script de contrastes étendu.
- Vérification : skill `ui-ux-pro-max` consulté pour la direction (style plat retenu ; ses polices Google refusées pour raison RGPD) ; SVG validés comme XML puis rendus en image et relus visuellement ; contrastes calculés par script (110 couples, 0 échec) et 4 couples recoupés avec l'outil de WebAIM, plus un couple témoin volontairement en échec.
- Corrections : la lettre blanche sur le vermillon d'origine n'atteignait que 3,87:1 (rouge assombri à 4,79:1) ; les pointes du « N » du logo débordaient (angles biseautés) ; les chiffres des zones teintées, d'abord estimés, ont été recalculés et ajoutés au script pour être reproductibles ; une ligne du tableau de synthèse renvoyait à « la sortie du script » au lieu de donner la valeur.
- Analyse critique : les teintes des sièges, la palette nuit, la règle mobile et le choix de Lucide sont des propositions de l'IA, marquées « à valider ». La lisibilité pour les daltoniens repose sur la palette d'Okabe et Ito et sur les formes ; elle sera contrôlée par simulation à l'audit (S4-04).

**Suite de la session 4 — Inventaire des composants (S0-18)** :
- Prompt : « Fusionne la PR #100 et passe au ticket #18. » La réponse a aussi validé les choix déduits de la charte.
- Résultat : inventaire de 29 composants (14 génériques, 15 du jeu) avec variantes, états, rôle ARIA, clavier, et une matrice écrans × composants ; nyx-sass.md et nyx-js.md alignés.
- Vérification : chaque fiche relue avec les règles v1 (types de cibles des cartes et capacités, information cachée, action automatique), le contrat (280 caractères, motif de signalement, revanche), parcours.md (écrans), nyx-js.md (routes, annonces, focus) et le motif « grid » et « tabs » du guide WAI-ARIA ; règle d'or vérifiée par `grep`.
- Corrections : l'inventaire a révélé deux noms pour le minuteur (`.nyx-timer` dans nyx-sass, `.nyx-countdown` dans nyx-js) ; le premier jet mettait la connexion et l'inscription en onglets, alors que ce sont deux routes, et affichait un compte à rebours d'expiration de salle qui n'existe pas dans les règles.
- Analyse critique : l'ajout de `src/ui/` à nyx-js (D3) augmente la charge du Sprint 2 ; il est marqué « à valider ». Les choix d'interface (onglets sur mobile, ordre de la liste des coups) seront éprouvés par les maquettes (S0-19) et par l'audit (S4-04).

**Suite de la session 4 — Maquettes basse fidélité (S0-19)** :
- Prompt : « Fusionne la PR #101 et passe au ticket #19. » La réponse a aussi validé les décisions D1 à D8 de l'inventaire (ticket S2-10 complété). Question posée en cours de route : « peut-on lancer le jeu pour le tester ? » (réponse : non, aucun code avant le Sprint 1, vérifié dans le dépôt).
- Résultat : 16 maquettes SVG (8 écrans × ordinateur et mobile) produites par un générateur Node sans dépendance, ordre de tabulation annoté sur toutes, document d'accompagnement (gabarit commun, contenu et ordre de chaque écran, ordre détaillé et gestion du focus de l'écran de partie, vérification avec l'inventaire, 8 décisions à valider).
- Vérification : chaque maquette rendue en image dans Chrome sans interface et relue visuellement (chevauchements d'étiquettes corrigés) ; numérotation du plateau contrôlée par le script (52 cases, recoupées avec le schéma des règles § 2.1) ; contenu recoupé avec les user stories, le contrat d'API, les règles v1 et l'inventaire.
- Corrections : le premier jet du salon oubliait les invitations à une revanche, pourtant prévues par le contrat (`GET /api/me/invitations`), et la matrice avait été modifiée à tort dans ce sens : erreur trouvée en relisant SUIVI, puis corrigée dans les maquettes, le document et la matrice. L'ordre du salon mobile ne suivait pas celui de l'ordinateur (joueurs en ligne déplacés en bas sur les deux). Le texte du rejeu sur mobile chevauchait le curseur.
- Analyse critique : 16 maquettes au lieu de 12, l'en-tête réduit en partie et les annonces groupées du salon sont des propositions de l'IA, marquées « à valider ». Les maquettes sont des plans : la taille réelle des textes en rem, le zoom à 200 % et le rendu au lecteur d'écran seront vérifiés sur l'application (S4-01, S4-04).

**Suite de la session 4 — Stratégie de tests (S0-20)** :
- Prompt : « Fusionne la PR #102 et passe au ticket #20. » La réponse a aussi validé les décisions M1 à M8 des maquettes.
- Résultat : stratégie de tests (12 types avec outil, automatisation et fréquence ; traçabilité des 24 user stories et des 20 risques ; identifiants ; environnement de test ; critères d'entrée et de sortie ; objectifs chiffrés ; protocole d'anomalies), gabarit unique de cahier avec 3 exemples remplis, registre des anomalies.
- Vérification : chaque risque relu dans risques.md avec sa criticité et son test de vérification ; les cas cités recoupés avec les sources (T1 et l'exemple « progression 48 + 4 » dans les règles § 11, X17 dans les machines à états, SYNC-01 à SYNC-12, route `POST /api/games/{id}/actions` du contrat, noms des passifs, ordre de tabulation de E4) ; ADR 008 respecté (aucune bibliothèque, pas de couverture de code).
- Corrections : le premier jet inventait un format d'identifiants alors que le backlog et les issues du Sprint 1 en avaient déjà un (`PHP-ROUT-01`, `REC-NC-01`) : la stratégie s'est alignée sur l'existant, et seuls `GAME-RULE-` et `GAME-CONC-` ont été renommés (S2-07, S2-08). La ligne du risque R12 disait que l'API refuse un webhook falsifié ; or les webhooks sont **sortants** (l'API signe, n8n vérifie) : corrigé après relecture du contrat et de l'ADR 007.
- Analyse critique : les décisions Q-1 à Q-8 (intégration dans le processus, concurrence par `curl`, délais par gravité, critères de sortie, NVDA + Firefox) sont des propositions de l'IA, marquées « à valider ». En solo, le testeur teste son propre code : les cas partent des critères d'acceptation écrits avant le code, et les audits du Sprint 4 utilisent des outils indépendants.

**Suite de la session 4 — Dossier J3 et Go / No-Go (S0-21)** :
- Prompt : « Fusionne la PR #103 et passe au ticket #21. » La réponse a aussi validé les décisions Q-1 à Q-8 de la stratégie de tests.
- Résultat : sommaire du dossier de conception (A1 à A4, ce que chaque document établit, ticket), vue d'ensemble trois frameworks / un jeu, section « blocs réutilisables » (nyx-php, nyx-js, nyx-sass, blocs internes au jeu, scénarios no code), 4 exemples d'ajout sans refonte avec leurs limites ; revue et rétrospective du Sprint 0, décision Go / No-Go ; checklist des jalons J1 à J3 dans EXIGENCES.
- Vérification : toute la campagne relancée sur le dépôt : règle d'or (0 ligne), script de liens et d'ancres (51 fichiers, 349 liens, 0 problème), 28 diagrammes Mermaid passés dans l'analyseur officiel, contrat validé par Redocly, 110 contrastes sans échec, `backlog.json` valide. Noms de classes du dossier recoupés avec les diagrammes de nyx-php (`ReflectionHydrator`, `ConsoleApplication`, `TestRunner`), exemple de la carte recoupé avec le dictionnaire (colonne `target`) et le contrat (énumération `CardCode`).
- Corrections : la revue a trouvé 13 identifiants `GAME-*` oubliés en S0-20 dans le backlog, et deux formes concurrentes (`INT-X01` dans la stratégie, `INT-X17-01` dans le cahier) : tout a été aligné, y compris les 13 issues. Le premier jet du dossier citait des noms de classes approximatifs (`Hydrator`, `Console`) et un exemple d'écran (historique des parties) qui existe déjà dans le profil : remplacés.
- Analyse critique : la décision « Go avec réserve » et ses conditions sont une proposition de l'IA, marquée « à valider » ; elle repose sur un fait vérifiable (la règle d'or rend le Sprint 1 indépendant du jeu). Le temps passé n'ayant pas été noté, la vélocité du Sprint 0 n'a pas pu être mesurée : la rétrospective en fait une action plutôt que d'inventer un chiffre.

**Session 5 — Docker Compose en une commande (S1-01)** :
- Prompt : « Fusionne la PR #104 et passe au ticket S1-01. » La réponse a aussi validé la décision Go avec réserve du jalon J3.
- Résultat : `compose.yaml` à 6 services avec healthchecks, deux réseaux et ports locaux ; Dockerfiles PHP (pdo_pgsql, Composer) et Dart Sass (archive officielle, empreinte SHA-256) ; planificateur en boucle shell ; base de tests créée au premier démarrage ; configuration nginx (proxy FastCGI, repli pour le routeur client, CSP) ; route provisoire `GET /api/health` ; script de 25 contrôles ; document docker.md.
- Vérification : versions relevées à la source (API des versions GitHub pour n8n et Dart Sass, images tirées et inspectées pour PHP, nginx, PostgreSQL et n8n) ; pages officielles des ruptures n8n 2.0 et 3.0 et de la politique de support lues par un sous-agent, avec la source de chaque fait ; environnement lancé sur un clone neuf avec des secrets générés ; 25 contrôles passés ; contre-épreuves (base arrêtée, `@import`, fausse console, recompilation en mode `watch` depuis Windows).
- Corrections : l'IA a d'abord lancé le test sous le nom `ludo-verif` sans vérifier qu'il était libre. Un autre projet Docker de la machine portait ce nom : ses conteneurs ont été remplacés. L'IA a arrêté ses conteneurs, vérifié que les volumes de ce projet n'avaient pas été modifiés (PostgreSQL 16 a refusé de s'initialiser sur ses données, et le volume n8n était neuf), supprimé uniquement ce qu'elle avait créé, puis relancé sous un nom vérifié libre. Autres corrections : la règle « fichiers cachés interdits » de nginx a été placée avant la règle des fichiers statiques, car nginx teste les expressions régulières dans l'ordre ; le planificateur affichait d'abord un échec toutes les 15 s, puis seulement un changement d'état.
- Analyse critique : le choix de n8n 2.50.20 plutôt que 3.7.6, la séparation en deux réseaux et le maintien de PHP 8.3 sont des propositions de l'IA, marquées « à valider ». L'incident montre qu'une commande Docker agit sur toute la machine, pas seulement sur le dépôt : vérifier qu'un nom de projet est libre fait désormais partie de la procédure de test.

**Session 6 — Noyau HTTP de nyx-php (S1-02)** :
- **Prompt** : « Fusionne la PR #105 et passe au ticket S1-02. » La réponse a aussi validé les choix Docker de S1-01.
- **Résultat** :
  - **Framework** :
    - noyau HTTP (`Kernel`, `Request` immuable, réponses JSON, tâches différées) ;
    - `HttpException` à fabriques nommées et gestionnaire d'exceptions au format unique ;
    - filet `ErrorGuard` pour les erreurs fatales ;
    - `.env`, `Config` typée, horloge, journal JSON, UUID ;
    - noyau du lanceur de tests, avancé depuis S1-08.
  - **Application et environnement** :
    - `composer.json` à la racine, autochargeur créé au démarrage du conteneur ;
    - `/api/health` derrière le noyau ;
    - 30 tests, cas PHP-KER-01 à 07.
- **Vérification** :
  - tests lancés dans l'image PHP du projet : 30 réussis, 356 assertions ;
  - contre-épreuve : deux défauts introduits, détectés par 3 échecs et le code de sortie 1 ;
  - `php -l` sur tous les fichiers ;
  - règle d'or ;
  - pile complète sur un clone neuf, sous un nom de projet vérifié libre au préalable : 25 contrôles ;
  - erreur fatale et configuration invalide provoquées dans PHP-FPM, `vendor/` absent, base arrêtée : JSON à chaque fois ;
  - projet de test entièrement supprimé ensuite.
- **Corrections** :
  - **Règle d'or.** Les premiers tests du framework utilisaient des exemples du jeu (`/api/games`, `gameId`, `GAME_BUSY`). Le `grep` de la règle d'or l'a signalé avant le commit, et ils ont été remplacés par des exemples neutres.
  - **Contre-épreuve bloquée.** La première version commentait `ob_end_clean()` et laissait une boucle `while` sans fin : le conteneur a été arrêté par son identifiant, puis la mutation a été refaite avec un `break`.
  - **Ports du script de vérification.** Le script ne lisait pas les ports dans `.env` : il visait toujours 8080, alors que le clone de test utilisait un autre port. Corrigé.
- **Analyse critique** :
  - Le lanceur de tests avancé de S1-08, l'emplacement de `composer.json`, l'ajout d'`ErrorGuard` et les écarts avec les diagrammes sont des propositions de l'IA, marquées « à valider » et tracées dans nyx-php.md § 10.
  - Tous les tests ont passé du premier coup. C'est pour cela que la contre-épreuve était nécessaire : sans elle, rien ne montrait qu'ils pouvaient échouer.

**Session 7 — Routeur de nyx-php (S1-03)** :
- **Prompt** : « Fusionne la PR #106 et passe au ticket S1-03. » La réponse a aussi validé les choix du noyau (S1-02).
- **Résultat** :
  - **Framework** : `Router` (5 méthodes, groupes imbriqués, première route gagnante), paramètres typés (`ParameterType` : int, alpha, uuid, slug), 404 et 405 + `Allow` comme sous-classes de `HttpException`, `RoutingHandler` et `ControllerInvoker`, liste des routes pour `routes:list`.
  - **Application** : `routes/api.php`, `HealthController` à la place de l'aiguillage provisoire.
  - 16 tests, cas PHP-ROUT-01 à 06, **écrits avant le code** (test-driven-development).
- **Vérification** :
  - 16 échecs avant le code, puis 46 tests réussis, 491 assertions ;
  - contre-épreuve : 3 défauts introduits (conversion tronquée, groupe non rétabli, 404 au lieu de 405), 4 échecs, code de sortie 1 ;
  - `php -l`, règle d'or, fins de ligne ;
  - pile complète sur un clone neuf, nom de projet vérifié libre : codes 200, 404, 405 et 503 attendus, script de vérification sans échec ; projet supprimé ensuite.
- **Corrections** :
  - **Défaut de S1-02 découvert.** Au premier démarrage du clone, `composer install` a pris environ 40 s, plus que les 30 s tolérées par le contrôle de santé de `php` : `nginx` restait arrêté. Lors de la vérification de S1-02, l'installation avait été plus rapide et le problème ne s'était pas montré. Ajout de `start_period: 120s`, et démarrage à froid rejoué.
  - **Faux échecs du script de vérification.** Lancé dans le clone sans nom de projet, il interrogeait le projet Docker par défaut (10 échecs). Relancé avec `COMPOSE_PROJECT_NAME` : 0 échec. Le script n'avait pas de défaut.
- **Analyse critique** :
  - Les règles de routage (paramètres toujours typés, `int` sans zéro initial, chemin exact, HEAD non implicite, première route gagnante) et la fabrique provisoire de `index.php` sont des choix de l'IA, marqués « à valider » dans decisions.md et nyx-php.md § 10.3.
  - Le sujet ne donnait pas la liste des cas PHP-ROUT-01 à 06 : l'IA l'a déduite des trois critères du ticket et de la description (liste des routes pour la CLI). Elle est maintenant écrite dans nyx-php.md § 10.3.

**Session 8 — Conteneur d'injection de nyx-php (S1-04)** :
- **Prompt** : « Fusionne la PR #107 et passe au ticket S1-04. » La réponse a aussi validé les choix du routeur (S1-03).
- **Résultat** :
  - **Framework** : `Container` avec `bind`, `singleton`, `factory`, `instance`, autowiring récursif par `ReflectionClass`, détection des cycles avec la chaîne complète, erreurs qui disent quoi faire (`bind()` ou `factory()`, chemin de résolution).
  - **Application** : `config/services.php` ; le conteneur remplace la fabrique provisoire de `index.php`.
  - 10 tests, cas PHP-DI-01 à 04, **écrits avant le code**.
- **Vérification** :
  - 10 échecs avant le code, puis 56 tests réussis, 562 assertions ;
  - contre-épreuve : 3 défauts introduits (singletons non gardés, pile non vidée, valeur par défaut avant le conteneur), 8 échecs au total, code de sortie 1 ;
  - essai du câblage sans base (404, 405, 503) ;
  - pile complète sur un clone neuf : script de vérification sans échec, codes attendus ; liaison retirée volontairement : 500 générique et message clair au journal ; projet supprimé ensuite.
- **Corrections** : aucune pendant la session. Une classe d'essai utilisait d'abord un compteur `static` ; il a été retiré avant le premier lancement (CLAUDE.md : pas de `static` hors fabriques), au profit de comparaisons d'identité des objets.
- **Analyse critique** :
  - Les règles de résolution (rien de partagé par défaut, jamais de `null` implicite, conteneur avant la valeur par défaut) et l'emplacement `config/services.php` sont des choix de l'IA, marqués « à valider ».
  - La liste des cas PHP-DI-01 à 04 a été déduite des critères du ticket, comme pour le routeur.
  - Le cycle `RoutingHandler → RequestHandlerInterface → RoutingHandler` a été repéré en écrivant le câblage, avant de le lancer : la chaîne du noyau est donc construite par une fabrique.

**Session 9 — Middlewares et événements de nyx-php (S1-05)** :
- **Prompt** : « Fusionne la PR #108 et passe au ticket S1-05. » La réponse a aussi validé les choix du conteneur (S1-04).
- **Résultat** :
  - **Framework** : pipeline de middlewares ; CORS, barrière d'erreurs, corps JSON, ETag, authentification par jeton (interfaces pour l'application), limitation du débit à fenêtre glissante en base ; répartiteur d'événements à écouteurs prioritaires.
  - **Application** : les trois middlewares globaux devant le routeur ; répartiteur partagé.
  - 25 tests, cas PHP-MW-01 à 04, **écrits avant le code**.
- **Vérification** :
  - 24 échecs avant le code, puis 81 tests (80 réussis, 1 ignoré hors conteneur ; 81 réussis dans le conteneur, sur PostgreSQL) ;
  - contre-épreuve : 4 défauts introduits (pas de 429, priorités inversées, borne de la fenêtre, toutes origines), 8 échecs au total, code de sortie 1 ;
  - pile complète sur un clone neuf : codes et en-têtes attendus, concurrence (20 requêtes pour une limite de 10 → 10 admises) ; projet supprimé ensuite.
- **Corrections** :
  - Trois tests écrits par l'IA étaient faux, pas le code : un chemin de route vide (refusé par le routeur), un corps envoyé sans `Content-Type` (le 415 était la bonne réponse), et un test du noyau qui n'attendait pas `details.retryAfter` (ajouté pour suivre le contrat).
  - **Défaut d'une session précédente découvert** : le script d'édition de la session 7 avait recopié le début d'EXPLICATIONS.md au milieu du § 4.10, parce que `` $` `` a un sens spécial dans `String.replace`. La revue de la PR #107 ne l'avait pas vu. Corrigé et vérifié (titres uniques, aucune autre ligne longue en double dans le dépôt).
- **Analyse critique** :
  - Les règles CORS, le compteur séparé par route, le refus non compté, le format de la table et le report de trois classes à S2-12 sont des choix de l'IA, marqués « à valider ».
  - La liste des cas PHP-MW-01 à 04 a été déduite des critères du ticket.
  - Le verrou consultatif n'était pas dans la conception : il a été ajouté parce qu'un comptage sans verrou laisse passer des requêtes simultanées, puis vérifié par un essai de concurrence.

**Session 10 — Validation de nyx-php (S1-06)** :
- **Prompt** : « Fusionne la PR #109 et passe au ticket S1-06. » La réponse a aussi validé les choix des middlewares (S1-05).
- **Résultat** :
  - **Framework** : `Validator`, 9 règles du contrat (patron Strategy), `RuleFactory` (texte → règle, règles personnalisées), `ValidationException` (422 avec `fields` et messages en français).
  - **Application** : fabrique de règles partagée.
  - 8 tests, cas PHP-VAL-01 à 04, **écrits avant le code**.
- **Vérification** :
  - 8 échecs avant le code, puis 89 tests (88 réussis et 1 ignoré hors conteneur ; 89 réussis dans le conteneur) ;
  - contre-épreuve : 4 défauts introduits ; 3 détectés tout de suite ;
  - pile complète sur un clone neuf, avec une route d'essai jamais versionnée ; projet supprimé ensuite.
- **Corrections** : la contre-épreuve a montré un **test trop faible**, écrit par l'IA. Compter les longueurs en octets au lieu des caractères n'était pas détecté, car `éèà` dépasse 3 dans les deux cas. Le test refuse maintenant `éé`, et le défaut est détecté. C'est exactement ce que la contre-épreuve sert à trouver.
- **Analyse critique** :
  - La première erreur seulement par champ, `details.messages` en plus du contrat, la liste blanche du résultat et l'absence de normalisation sont des choix de l'IA, marqués « à valider ».
  - Le mot de passe a aussi une limite de **72 octets** (registre RGPD § 5) que `max_length` (en caractères) ne couvre pas : l'application l'ajoutera avec une règle personnalisée en #39.

**Session 11 — Accès aux données de nyx-php (S1-07)** :
- **Prompt** : « Fusionne la PR #110 et passe au ticket S1-07. » La réponse a aussi validé les choix du validateur (S1-06).
- **Résultat** :
  - **Framework** : `Connection` (adaptateur PDO), `QueryBuilder` (patron Builder), `Repository` (Repository, Template Method), `ReflectionHydrator` (Strategy), `Page`, quatre exceptions.
  - **Application** : connexion partagée ; sonde de santé branchée dessus.
  - 13 tests, cas PHP-DAL-01 à 04, **écrits avant le code**, sur SQLite et PostgreSQL.
- **Vérification** :
  - erreur fatale avant le code (classes absentes), puis 102 tests réussis contre une base PostgreSQL 16 jetable, et dans le conteneur ;
  - contre-épreuve : 7 défauts introduits, tous détectés ;
  - pile complète sur un clone neuf, base arrêtée puis relancée ; projet supprimé ensuite.
- **Corrections** :
  - un test avait une attente fausse : deux lignes étaient « published » après la mise à jour, pas une. Le test a été corrigé, pas le code ;
  - la règle d'or a relevé deux mots du domaine dans des commentaires écrits par l'IA (`'games'` en exemple, `GAME_BUSY`). Ils ont été remplacés.
- **Analyse critique** :
  - Le refus de `UPDATE` et `DELETE` sans condition, le constructeur immuable, le message réduit à sa première ligne et l'hydratation stricte sont des choix de l'IA, marqués « à valider ».
  - L'attente de verrou ne se teste que sur PostgreSQL, avec deux connexions. Un défaut qui retirerait le délai ferait **attendre le test indéfiniment** au lieu d'échouer : ce défaut n'a pas été introduit dans la contre-épreuve.

**Session 12 — Console et migrations de nyx-php (S1-08)** :
- **Prompt** : « Fusionne la PR #111 et passe au ticket S1-08. » La réponse a aussi validé les choix de la couche d'accès aux données (S1-07).
- **Résultat** :
  - **Framework** : console à commandes enregistrables (patron Command), cinq commandes, `Migrator` avec empreintes SHA-256, `SeederInterface`.
  - **Application** : `bin/nyx` et `config/commands.php`.
  - 10 tests, cas PHP-CLI-01 à 04, **écrits avant le code**.
- **Vérification** :
  - erreur fatale avant le code, puis 112 tests réussis contre une base PostgreSQL 16 jetable, et dans le conteneur ;
  - `migrate` lancé deux fois sur un clone neuf ;
  - contre-épreuve : 9 défauts introduits, tous détectés.
- **Corrections** :
  - deux attentes de test fausses, sur le nom court des classes dans l'affichage et sur le gestionnaire d'erreurs du lanceur ;
  - deux défauts de la contre-épreuve mal construits : la fonction n'était plus appelée. Ils ont été refaits ;
  - deux défauts réels, trouvés en **lançant** la console plutôt qu'en lisant les tests : configuration lue trop tôt, et liste complète des commandes dans le journal du planificateur.
- **Analyse critique** :
  - Le refus d'une migration modifiée et l'absence de `down` sont des choix stricts de l'IA, marqués « à valider ».
  - La console n'a été essayée qu'en lançant ses commandes à la main : la CI (S1-15) devra lancer `bin/nyx test` à chaque PR.

**Session 13 — DOM virtuel de nyx-js (S1-09)** :
- **Prompt** : « Fusionne la PR #112 et passe au ticket S1-09. » La réponse a aussi validé les choix de la console et des migrations (S1-08).
- **Résultat** :
  - `h()`, `diff` pur (clés et plus longue sous-suite croissante), `patch`, `mount` et `render` ;
  - props dangereuses refusées, style par `element.style` à cause de la CSP ;
  - 47 tests Node (cas JS-VDOM-01 à 05) **écrits avant le code**, un faux DOM de test et une page de test navigateur.
- **Vérification** :
  - erreur de module absent avant le code, puis 47 tests réussis ;
  - page de test : 6 sur 6 dans Chrome sans interface, servie avec l'en-tête CSP de nginx ;
  - contre-épreuve : 10 défauts introduits, tous détectés ;
  - clone neuf : modules servis par nginx.
- **Corrections** :
  - la commande `node --test <dossier>` de CLAUDE.md ne fonctionnait pas avec Node 22 : remplacée par un motif de fichiers ;
  - la première contre-épreuve de la sonde CSP était fausse : `default-src *` bloque encore les styles en ligne. Refaite avec `'unsafe-inline'`, elle a bien détecté l'absence de CSP ;
  - la règle d'or a relevé deux mots écrits par l'IA (`card` dans un test, « joueur » dans un commentaire).
- **Analyse critique** :
  - Le faux DOM est écrit par l'IA, comme le code qu'il vérifie : un défaut commun aux deux passerait inaperçu. La page de test, sur un vrai navigateur, sert de garde-fou.
  - La page de test n'est pas encore lancée par la CI (S1-16) : il faut l'ouvrir à la main.
  - Le retrait silencieux en production et les champs contrôlés sont des choix de l'IA, marqués « à valider ».

**Session 14 — Composants et store de nyx-js (S1-10)** :
- **Prompt** : « Fusionne la PR #113 et passe au ticket S1-10. » La réponse a aussi validé les choix du DOM virtuel (S1-09).
- **Résultat** :
  - `Component` : rendu groupé par microtâche, cycle de vie, ressources libérées au démontage ;
  - store avec abonnements, actions asynchrones et état de chargement ;
  - 28 tests (cas JS-COMP-01 à 04) **écrits avant le code** ; 2 vérifications de plus dans la page de test.
- **Vérification** :
  - erreur d'export absent avant le code, puis 75 tests réussis ;
  - page de test : 8 sur 8 dans Chrome ;
  - contre-épreuve : 12 défauts, 11 détectés ;
  - clone neuf.
- **Corrections** :
  - un défaut de la contre-épreuve n'a pas été détecté. L'analyse a montré qu'il était équivalent au code : la garde testée ne servait à rien et a été retirée, plutôt que d'écrire un test artificiel ;
  - le script de vérification a échoué parce que l'IA l'avait lancé trop tôt après le démarrage (n8n pas encore prêt). L'IA avait d'abord supprimé le clone sans lire le détail ; elle l'a recréé pour trouver la cause.
- **Analyse critique** :
  - `diff` appelle désormais le `render()` des composants conservés. Il reste sans effet sur le DOM, mais il n'est plus pur au sens strict : il dépend de `render()` sans effet de bord, règle déjà posée au § 3.2.
  - La promesse jamais rejetée et le gel de l'état en développement sont des choix de l'IA, marqués « à valider ».

**Session 15 — Routeur de nyx-js (S1-11)** :
- **Prompt** : « Fusionne la PR #114 et passe au ticket S1-11. » La réponse a aussi validé les choix des composants et du store (S1-10).
- **Résultat** :
  - `Router` sur la History API : paramètres, gardes, page introuvable, liens interceptés ;
  - focus sur le `h1` et titre du document après chaque navigation ;
  - 28 tests (cas JS-ROUT-01 à 04) **écrits avant le code**, avec une fausse fenêtre ; 2 vérifications de plus dans la page de test.
- **Vérification** :
  - modules absents avant le code, puis 103 tests réussis ;
  - page de test : 10 sur 10 dans Chrome ; avec le focus retiré, 8 sur 10 ;
  - contre-épreuve : 17 défauts, 16 détectés d'emblée ;
  - clone neuf, dont une adresse profonde servie par nginx.
- **Corrections** :
  - un défaut de la contre-épreuve (vue non identifiée par sa route) n'était pas détecté. Cette fois, le défaut n'était pas équivalent : deux routes qui partagent une vue doivent la recréer. Le test manquant a été ajouté ;
  - le script de vérification a été lancé 25 s après le démarrage, leçon tirée de la session 14.
- **Analyse critique** :
  - La fausse fenêtre est écrite par l'IA, comme le routeur qu'elle vérifie. La page de test, avec la vraie History API, sert de garde-fou ; elle n'est pas encore lancée par la CI (S1-16).
  - L'absence de focus au premier affichage, les gardes synchrones et le format du titre sont des choix de l'IA, marqués « à valider ».

**Session 16 — Client HTTP de nyx-js (S1-12)** :
- **Prompt** : « Fusionne la PR #115 et passe au ticket S1-12. » La réponse a aussi validé les choix du routeur (S1-11).
- **Résultat** :
  - `HttpClient` : délai par essai, nouveaux essais limités aux erreurs passagères et aux requêtes idempotentes, `Idempotency-Key`, `HttpError` unique, jeton, `ETag` ;
  - 32 tests (cas JS-HTTP-01 à 04) **écrits avant le code** ; 3 vérifications avec le vrai `fetch` dans la page de test.
- **Vérification** :
  - export absent avant le code, puis 135 tests réussis ;
  - page de test : 13 sur 13 ; avec `fetch` appelé hors de `window`, 11 sur 13 alors que les tests Node restaient verts ;
  - contre-épreuve : 20 défauts, 17 détectés d'emblée ;
  - clone neuf, et comparaison avec une vraie réponse d'erreur de l'API.
- **Corrections** :
  - trois défauts non détectés ont montré des tests trop faibles, écrits par l'IA : l'annulation n'était testée que sur un `GET`, le rejet immédiat n'était pas vérifié, et un test restait bloqué sous les faux minuteurs. Le lanceur le classait « annulé », et le script de contre-épreuve de l'IA ne comptait que les échecs : il a été corrigé ;
  - la vraie API omet `details` : un test a été ajouté pour cette forme.
- **Analyse critique** :
  - Le faux `fetch` ne voit pas les défauts liés au vrai navigateur (contexte d'appel de `fetch`) : seule la page de test les attrape, et elle n'est pas encore dans la CI (S1-16).
  - La clé d'idempotence fournie par l'application (et non créée automatiquement), le délai par essai et le plafond de 30 s sont des choix de l'IA, marqués « à valider ».

**Session 17 — type_checker de nyx-js (S1-13)** :
- **Prompt** : « Fusionne la PR #116 et passe au ticket S1-13. » L'IA a cherché le support « type_checker v3 » dans le dépôt et le dossier de travail, sans le trouver, puis a posé la question. Réponse : « je n'ai pas le support, continue avec l'API proposée ».
- **Résultat** :
  - `T` (types de base, tableaux, formes, unions, instances, règles personnalisées, `.optional`), `checkProps`, `checkArgs` ;
  - props des composants vérifiées au montage et à la mise à jour ; options de `HttpClient`, `Router` et `createStore` vérifiées ;
  - 21 tests (cas JS-TYPE-01 à 03) **écrits avant le code** ; 2 vérifications de plus dans la page de test.
- **Vérification** :
  - export absent avant le code, puis 156 tests réussis ;
  - page de test : 15 sur 15 ; avec une règle `window` trop stricte, 14 sur 15 alors que les tests Node restaient verts ;
  - contre-épreuve : 20 défauts, 19 détectés d'emblée ;
  - clone neuf.
- **Corrections** :
  - `oneOf` comparé avec `==` n'était pas détecté : un test `'1'` contre `1` a été ajouté ;
  - la première contre-épreuve de la page (règle `window` remplacée par `T.object`) ne détectait rien. L'analyse a montré que ce n'était pas un défaut : `T.object` admet les instances. L'essai a été refait avec une règle réellement fausse.
- **Analyse critique** :
  - Le format « version 3 » du cours n'a pas pu être vérifié : c'est une exigence du sujet tenue sur la base d'une proposition de l'IA, validée par le titulaire faute de support.
  - Lever une erreur (plutôt qu'avertir), admettre les props non déclarées et refuser les options inconnues sont des choix de l'IA, marqués « à valider ».

**Session 18 — framework SASS nyx-sass (S1-14)** :
- **Prompt** : « oui, fusionne la PR #117 et passe au ticket S1-14 ».
- **Résultat** :
  - couches ITCSS de nyx-sass : tokens, 7 fonctions, 9 mixins, thèmes clair et sombre, préférences d'accessibilité, grille responsive, utilitaires générés par boucles ;
  - feuille du jeu branchée sur nyx-sass ;
  - script de contrastes qui lit les sources SASS ;
  - 26 contrôles de compilation et une page de test des préférences.
- **Vérification** :
  - compilation sans avertissement, aucun `px`, règle d'or respectée ;
  - page de test : 9 combinaisons de préférences sur 9, avec émulation par le protocole DevTools ;
  - contre-épreuve : 35 défauts, 31 détectés d'emblée ;
  - contrastes : 110 couples, 0 échec, et le script échoue bien si une couleur est rendue illisible dans le SASS ;
  - clone neuf.
- **Corrections** :
  - le premier lanceur de tests se signalait lui-même : son motif de la règle d'or contenait les mots interdits, et un commentaire contenait « 24px ». Le motif est maintenant écrit avec des classes de caractères (`p[a]wn`), ce qui évite aussi qu'il soit trouvé par le grep global ;
  - le script de contrastes lisait la map des thèmes jusqu'à la map des ombres : la map se termine par `) !default;`, pas par `);` ;
  - trois défauts n'étaient pas détectés : les tests ne vérifiaient ni la surcharge du nombre de colonnes, ni l'association point de rupture et media query, ni l'émission de `--nyx-touch-target` ;
  - en couleurs forcées, Chrome impose `color-scheme: light dark` : la page n'exige plus ce point dans ce mode.
- **Analyse critique** :
  - La règle du contraste élevé sur `:root` seul aurait été écrasée par le thème sombre du système : seule la page de navigateur, et non la compilation, pouvait le voir. Elle n'est pas encore lancée par la CI (S1-16).
  - Les valeurs des ombres, la règle `[data-nyx-theme='light']`, les familles d'utilitaires et les 6 colonnes sont des choix de l'IA, marqués « à valider ».

**Session 19 — maquettes haute fidélité (S1-15)** :
- **Prompt** : « oui, fusionne la PR #118 et passe au ticket S1-15 ».
- **Résultat** :
  - 18 maquettes PNG construites en HTML avec nyx-sass et les tokens du jeu, exportées par un script qui pilote Chrome ;
  - tokens du jeu (`_tokens.scss`) et sprite d'icônes (Lucide et icônes maison) ;
  - correction de nyx-sass : une zone `[data-nyx-theme]` redéclare texte et fond.
- **Vérification** :
  - audit dans la page : contrastes en clair et en sombre, débordements, erreurs, 0 échec sur 36 passages ;
  - relecture visuelle de chaque capture par l'IA, qui a conduit à plusieurs corrections de mise en page ;
  - contre-épreuve de l'audit (2 défauts détectés, 1 équivalent) ; tests SASS, page des préférences, contrastes des tokens, tests JS, clone neuf.
- **Corrections** :
  - les premières captures étaient en thème sombre (Chrome suivait le thème de Windows) : le script force le clair pour les images et audite aussi le sombre ;
  - l'audit a trouvé l'or du jour illisible en thème sombre, et des débordements que le premier contrôle (`scrollWidth`) ne voyait pas en émulation mobile ;
  - `--ludo-cell` déclaré sur `:root` ne suivait pas la nuit (propriété calculée là où elle est déclarée) ;
  - un dossier temporaire créé par erreur dans le dépôt (chemin Windows mal converti) a été supprimé avant le commit.
- **Analyse critique** :
  - Le choix de maquettes HTML plutôt que Figma, la règle « thème sombre = valeurs de nuit » et les 18 captures sont des choix de l'IA, marqués « à valider ».
  - La lisibilité des formes de sièges sur les cases n'est pas mesurée par l'audit ; elle repose sur la charte et reste à vérifier à l'audit S4-04.

**Session 20 — CI, version 0.1.0 et revue du Sprint 1 (S1-16)** :
- **Prompt** : « oui, fusionne la PR #119 et passe au ticket S1-16 ».
- **Résultat** :
  - CI GitHub Actions en 5 tâches parallèles, verte sur la PR #120 ;
  - PHPStan niveau 9 et corrections de typage ; script de 6 contrôles statiques ; pilotage de Chrome sans bibliothèque, partagé par les pages de test et l'audit des maquettes ;
  - CHANGELOG 0.1.0 des trois frameworks, revue et rétrospective du Sprint 1.
- **Vérification** :
  - contre-épreuves : 8 mutants introduits exprès, tous détectés ;
  - tests sous PHP 8.2 (image officielle sans php.ini) et 8.3 ; clone neuf sur le poste et dans la CI ;
  - relecture des journaux de la CI pour confirmer ce qui a réellement tourné (nombre de tests, 0 test ignoré).
- **Corrections** :
  - la première exécution de la CI a échoué deux fois : aucun test trouvé dans la pile (Composer supposait `--no-dev` sur un clone neuf) et feuille compilée illisible (conteneur root) ; l'IA avait supposé que `composer dump-autoload` incluait toujours `autoload-dev` ;
  - le test d'erreur fatale échouait sous PHP 8.2 sans php.ini : vrai défaut d'`ErrorGuard` (#122), corrigé dans le framework plutôt que masqué par une option de la CI ;
  - la page du DOM virtuel provoque exprès deux erreurs (sondes de la CSP et du 404) : le script les déclare au lieu de les ignorer toutes ;
  - plusieurs chiffres de la revue (tailles des tickets, tickets des commandes planifiées) ont été corrigés après vérification dans le backlog.
- **Analyse critique** :
  - Le niveau 9 de PHPStan, le navigateur piloté dans la CI (contraire à l'ADR 008 initial), l'avance du Sprint 2 et la CI obligatoire avant fusion sont des propositions de l'IA, marquées « à valider ».
  - Le script Python d'édition a d'abord écrit des fins de ligne Windows (CRLF) ; elles ont été remises en LF avant le commit.

**Session 21 — Schéma SQL et jeu de démonstration (S2-01)** :
- **Prompt** : « oui, fusionne la PR #120 et passe au ticket S2-01 ».
- **Résultat** :
  - 5 migrations PostgreSQL pour les 13 tables du modèle, contraintes nommées et index du modèle § 7 ;
  - `DemoSeeder` déterministe (`Random\Randomizer` à germe fixe) : 60 comptes dont 4 de test, 1 200 parties terminées avec classement et événements de début et de fin ; docs/comptes-test.md ;
  - classe de base des tests sur PostgreSQL (base remise à neuf et migrée avant chaque test, câblage réel de l'API) ; 10 cas INT-DATA.
- **Vérification** :
  - `migrate` puis `seed` chronométrés (2,7 s), requêtes de comptage, `EXPLAIN` de la requête du salon ;
  - classements recalculés dans le test indépendamment du seeder ;
  - contre-épreuves : 11 mutants (seeder et migrations), 10 détectés ; PHPStan niveau 9 ; contrôles statiques.
- **Corrections** :
  - la première migration a échoué : le dictionnaire déclarait `cards.target` en `varchar(10)` pour une valeur de 11 caractères ; corrigé dans la migration et le dictionnaire ;
  - le mutant « départage inversé » a survécu : les données ne contenaient aucune égalité parfaite, donc le 3e critère du classement n'était jamais vérifié ; le seeder en crée maintenant, et le test l'exige ;
  - un test vérifiait que mains et pioche totalisent 30 cartes, ce qui restait vrai avec des mains de 3 cartes ; la taille de chaque main est maintenant contrôlée ;
  - PHPStan a signalé deux imprécisions de typage dans le seeder, corrigées en restructurant le calcul des résultats.
- **Analyse critique** :
  - Les six contraintes ajoutées, le germe fixe, les mots de passe publiés des comptes de test et l'historique limité au début et à la fin des parties sont des choix de l'IA, marqués « à valider ».
  - Le mutant de l'index `lower(email)` est équivalent (la contrainte de minuscules rend les deux index identiques) : il est documenté, pas testé.

**Session 22 — Comptes : inscription, connexion, déconnexion (S2-02)** :
- **Prompt** : « oui, fusionne la PR #123 et passe au ticket S2-02 ».
- **Résultat** :
  - API des comptes (`Ludo\Account\`) : inscription, connexion, déconnexion, jetons hachés à expiration glissante plafonnée, limitation du débit, événement `UserRegistered` ;
  - premiers écrans du jeu sur nyx-js (`/connexion`, `/inscription`, salon provisoire), avec formulaires accessibles et notifications ;
  - `SlidingWindowRateLimiter` de nyx-php adapté à `Connection` ; classe `ApiTestCase` qui fait passer de vraies requêtes dans le noyau.
- **Vérification** :
  - 9 tests d'API (INT-AUTH-01 à 03) et 13 tests JS (JS-AUTH-01 à 05) ; 131 tests PHP sur PostgreSQL, 0 ignoré ; PHPStan niveau 9 ; contrôles statiques ;
  - contre-épreuves : 20 mutants, 20 détectés ;
  - parcours de 31 vérifications dans Chrome, et relecture des captures en thèmes clair et sombre par l'IA.
- **Corrections** :
  - `EventDispatcher::listen('object')` lève une exception : l'enregistreur d'événements des tests écoute le type précis ;
  - un test de validation envoyait 12 inscriptions depuis la même IP et tombait sur la limite de débit : une IP par cas ;
  - un test attendait `min_length` pour un pseudonyme vide après normalisation, alors que la bonne règle est `required` : l'attente était fausse, pas le code ;
  - le parcours navigateur comptait comme erreurs les 401 et 409 voulus, et échouait à la deuxième exécution avec un e-mail déjà pris : erreurs attendues déclarées et comptées, e-mail unique par exécution ;
  - un premier mutant de l'expiration était détecté pour une mauvaise raison (erreur SQL) ; remplacé par le mutant de borne `>=`, détecté par deux tests de logique.
- **Analyse critique** :
  - L'IA a relevé une contradiction entre l'ADR 003 (présence écrite au plus une fois par heure) et le dictionnaire (une fois par minute). Elle a suivi le dictionnaire et ajouté une précision datée à l'ADR, marquée « à valider », plutôt que de réécrire la décision.
  - Le 409 sur les deux champs, le hash leurre, le rehash, la limite seulement sur l'inscription et la connexion, les composants provisoires et le délai de 100 ms des notifications sont des choix de l'IA, marqués « à valider ».
  - Un fichier `.env` temporaire a servi à la pile de développement ; il est ignoré par Git, et il a été vérifié non indexé puis supprimé avant le commit.

**Session 23 — Profil : pseudonyme, avatar, statistiques (S2-03)** :
- **Prompt** : « oui, fusionne la PR #124 et passe au ticket S2-03 ».
- **Résultat** :
  - API du profil : `GET /api/me`, `PATCH /api/me` (pseudonyme et avatar, un seul champ suffit) et `GET /api/avatars` (public, en cache un jour) ; règles du pseudonyme partagées avec l'inscription (`AccountRules`) ;
  - statistiques calculées par une seule requête d'agrégation (`COUNT(*)` et `COUNT(*) FILTER`) sur les parties terminées ; un abandon compte comme une partie perdue ;
  - écran `/profil` sur nyx-js : formulaire du pseudonyme, choix de l'avatar par boutons radio natifs (flèches du clavier), tuiles de statistiques, navigation Salon / Profil dans l'en-tête ; limite générale de débit sur les trois routes.
- **Vérification** :
  - 5 tests d'API (INT-PROFILE-01 à 03) et 7 tests JS (JS-PROFILE-01 à 03) ; 136 tests PHP sur PostgreSQL, 0 ignoré ; 176 tests JS ; PHPStan niveau 9 ; contrôles statiques ; OpenAPI valide ;
  - statistiques d'un compte de démonstration recalculées par une requête SQL indépendante (64 parties, 16 victoires, 25 %) ;
  - contre-épreuves : 23 mutants (16 PHP, 7 JS), 23 détectés ;
  - parcours de 35 vérifications dans Chrome, régression du parcours des comptes (31 sur 31), relecture des captures sur ordinateur et mobile, en thèmes clair et sombre, et au clavier.
- **Corrections** :
  - la requête de statistiques contenait `''finished''` dans une chaîne PHP entre apostrophes, une erreur de syntaxe : remplacé par `\'finished\'` ;
  - le pourcentage d'`Intl` met une espace insécable ordinaire (U+00A0) sous Node : le pourcentage est formaté à la main avec l'espace fine insécable attendue ;
  - le parcours Chrome lisait l'initiale de l'avatar dans le libellé (« RRenard ») et se fiait à une ancienne notification : il lit le libellé seul et attend le nouveau pseudonyme dans l'en-tête ;
  - corrections visuelles après les captures : noms d'avatars coupés au milieu d'un mot, tuiles invisibles en thème sombre, aide du pseudonyme coupée dans les guillemets, disque de l'avatar choisi confondu avec le fond ;
  - aucun test n'envoyait son propre pseudonyme inchangé, si bien qu'un mutant pouvait survivre : cas ajouté ;
  - un commentaire de test sur la limite de débit était trompeur : corrigé.
- **Analyse critique** :
  - Le PATCH vide refusé avec `required` sur les deux champs, l'abandon compté comme défaite, le taux arrondi à 4 décimales, la mise en cache des avatars, l'initiale de l'animal en guise d'avatar et la limite générale de débit sont des choix de l'IA, marqués « à valider ».
  - L'écran s'écarte de la maquette : avatar dessiné par une initiale plutôt qu'une illustration, et l'historique des parties comme la page « Mes données » sont reportés à leurs tickets.
  - Un fichier `.env` temporaire a servi à la pile de développement ; il est ignoré par Git, vérifié non indexé, puis supprimé avant le dépôt de la PR.

**Session 24 — Salon : parties ouvertes, création, code d'invitation (S2-04)** :
- **Prompt** : « oui, fusionne la PR #125 et passe au ticket S2-04 ».
- **Résultat** :
  - API du salon : liste des parties publiques ouvertes et des joueurs en ligne (`ETag`, 304), création d'une partie publique ou privée (code de 6 caractères sans signes ambigus), rejoindre par identifiant ou par code (idempotent, limite dédiée de 10 essais par minute) ; transactions avec verrous ;
  - `Poller` de nyx-js, avancé de S2-06 : interrogation sans chevauchement, pause, attente croissante avec aléa ;
  - écrans `/salon` (mise à jour toutes les 3 s, filtres locaux, joueurs en ligne, bandeau de connexion perdue) et `/salle/:id` provisoire (marqueurs de siège forme + lettre, copie du code).
- **Vérification** :
  - 11 tests d'API (INT-ROOM-01 à 03), 13 tests JS du salon, 14 tests du `Poller` ; 147 tests PHP sur PostgreSQL, 0 ignoré ; 203 tests JS ; PHPStan niveau 9 ; contrôles statiques ; OpenAPI valide ;
  - contre-épreuves : 54 mutants (31 PHP, 12 client, 11 `Poller`), 54 détectés ;
  - parcours de 43 vérifications dans Chrome avec quatre comptes, relecture des captures sur ordinateur et mobile, en thèmes clair et sombre, et au clavier.
- **Corrections** :
  - `integer_between:1,PHP_INT_MAX` dépassait la limite de 18 chiffres du validateur (réponse 500) : borne ramenée à 2⁵³ − 1, le plus grand entier sûr en JavaScript ;
  - le test des refus dépassait la limite de 10 essais par minute : l'horloge avance de 7 s entre deux essais ; deux codes de test contenaient la lettre O, interdite : renommés ;
  - une constante concaténée dans une requête SQL a été remplacée par le texte littéral (aucune concaténation SQL) ;
  - en relisant synchronisation.md, trois écarts ont été trouvés puis corrigés : pas d'aléa sur l'attente, bandeau affiché dès le premier échec, options du `Poller` non contrôlées par `checkArgs` ;
  - la première série de mutants en laissait survivre 5 (tri des joueurs en ligne, `Cache-Control` du salon, « 60 min », coupure ou retour du réseau pendant une requête) : 4 tests complétés, puis 14 sur 14 détectés en seconde série ;
  - corrections visuelles après les captures : bouton du code désaligné quand le libellé passe sur deux lignes, bandeau collé aux panneaux.
- **Analyse critique** :
  - L'avance du `Poller` sur S2-06, la limite dédiée pour rejoindre, le 404 des parties privées par identifiant, l'ordre des contrôles, la page unique de 50 parties, le bandeau sans compte à rebours et la salle d'attente provisoire sont des choix de l'IA, marqués « à valider ».
  - L'écran s'écarte de la maquette E2 : pas de statut par joueur en ligne, pas d'invitations (S3-07).
  - Le cas de concurrence `CONC-01` (dernière place prise à deux) n'est pas encore testé : les verrous sont en place, le test arrive avec S2-08.
  - Un fichier `.env` temporaire a servi à la pile de développement ; il est ignoré par Git, vérifié non indexé, puis supprimé avant le dépôt de la PR.

**Session 25 — Salle d'attente : prêt, lancement, départ, hôte (S2-05)** :
- **Prompt** : « go » (réponse à la proposition de fusionner la PR #126 et de passer à S2-05).
- **Résultat** :
  - quatre routes : prêt, quitter, lancer, état versionné (304) ; transfert d'hôte à l'arrivée la plus ancienne ; tirages du lancement enregistrés pour le rejeu ; chacun ne reçoit que sa main ; commande `rooms:expire` ;
  - écran `/salle/:id` en direct : bascule « Je suis prêt », lancement expliqué quand il est impossible, départ confirmé, annonces pour les lecteurs d'écran ;
  - règle de validation `boolean` dans nyx-php.
- **Vérification** :
  - 15 tests d'API (INT-ROOM-04 et 05), 15 tests JS ; 162 tests PHP sur PostgreSQL, 0 ignoré ; 218 tests JS au total ; PHPStan niveau 9 ; contrôles statiques ; OpenAPI valide ;
  - contre-épreuves : 45 mutants (36 PHP, 9 client), 45 détectés ; une première série en laissait survivre 2 (rôle d'hôte redistribué à chaque départ, lancement annoncé deux fois), d'où 1 test ajouté et 1 complété.
  - parcours de 33 vérifications dans Chrome avec quatre comptes ; essai de concurrence : cinq lancements simultanés, un seul accepté ; relecture des captures en clair, en sombre et sur mobile.
- **Corrections** :
  - verrou croisé : `FOR UPDATE` sur le joueur (code de S2-04) bloquait la vérification de clé étrangère du transfert d'hôte ; remplacé par `FOR NO KEY UPDATE`, avec un test à deux connexions ;
  - jeton de couleur `overlay` inexistant : le fond de la fenêtre modale utilise la couleur de fond, en transparence ;
  - la page mettait à jour son état après avoir pu être quittée : ordre des opérations corrigé ;
  - deux vérifications du parcours Chrome étaient trop pressées (attente du 304, mesure du débordement à 320 px) : c'était le script, pas la page.
- **Analyse critique** :
  - Quitter une partie lancée répond 409 alors que le contrat dit « toujours accepté » : l'abandon demande le moteur (S3-04). D'ici là, un joueur d'une partie lancée ne peut pas en rejoindre une autre.
  - `rooms:expire` annule une salle inactive depuis 30 minutes même si un joueur a encore la page ouverte : être prêt et attendre ne compte pas comme un événement.
  - Les annonces ont été vérifiées dans le DOM par Chrome, pas encore avec un vrai lecteur d'écran.
  - Ces choix, l'ordre des contrôles et la livraison de `/state` avant S2-06 sont des choix de l'IA, marqués « à valider ».

**Session 26 — Synchronisation : état versionné, interrogation adaptative (S2-06)** :
- **Prompt** : « oui, fusionne la PR #127 et passe au ticket S2-06 ».
- **Résultat** :
  - `GameSync` : rythme selon la situation, ralenti quand rien ne change, réveil à l'échéance, connexion perdue et rétablie ;
  - `Retry-After` respecté par le `Poller`, `maxAttempts` par requête, `serverTime` à la milliseconde.
- **Vérification** :
  - 3 tests d'API (SYNC-01 à 03), 16 tests JS (JS-SYNC-01 à 04) ; 164 tests PHP sur PostgreSQL, 0 ignoré ; 236 tests JS ; PHPStan niveau 9 ;
  - contre-épreuves : 41 mutants, 41 détectés ; la première série JS en laissait survivre 4, d'où des tests ajoutés ;
  - Chrome : 17 vérifications de synchronisation, dont un onglet réellement masqué et une 3G lente ; parcours de la salle et du salon rejoués.
- **Corrections** :
  - les essais du client HTTP s'ajoutaient à ceux du `Poller` (code de S2-04 et S2-05) : un seul essai par interrogation ;
  - en-tête qui débordait à 320 px avec un pseudonyme long (code de S2-02), révélé par un pseudonyme tiré au hasard ;
  - le parcours du salon échouait sur 4 points : ses attentes dataient de l'écran provisoire de S2-04, et il attendait trop peu pour voir un 304. C'était le script, pas la page ; attentes corrigées après avoir vérifié chaque cause.
- **Analyse critique** :
  - Le réveil à l'échéance n'est testé qu'avec une horloge factice : aucune partie n'a encore d'échéance.
  - Les mesures dans Chrome portent sur la salle d'attente, seul écran qui utilise `/state` aujourd'hui.
  - Les seuils (30 et 100 réponses, 5 s) sont des choix de l'IA, marqués « à valider ».

**Session 27 — Moteur de règles : Ludo classique (S2-07)** :
- **Prompt** : « oui, fusionne la PR #128 et passe au ticket S2-07 ».
- **Résultat** :
  - moteur PHP pur (`Ludo\Rules\`), règles JavaScript pour l'aperçu, 42 cas communs aux deux langages ;
  - historique d'événements rejouable à l'identique.
- **Vérification** :
  - 21 tests PHP et 45 tests JS ; 185 tests PHP sur PostgreSQL, 0 ignoré ; 281 tests JS au total ; PHPStan niveau 9 ;
  - contre-épreuves : 71 mutants, 71 détectés ; la première série en laissait survivre 9 ;
  - comparaison PHP et JS sur 40 000 positions au hasard : 0 écart après correction.
- **Corrections** :
  - PHP et JS ne choisissaient pas la même cible quand deux adversaires différents occupent une case non sécurisée (position impossible en jeu) ;
  - deux conditions inutiles retirées du code, révélées par des mutants survivants ;
  - erreurs de l'IA dans ses propres tests : trois attentes fausses, corrigées après relecture des règles.
- **Analyse critique** :
  - La simulation montre que la victoire à 4 personnages n'arrive jamais avant 40 tours. La règle, proposée avec l'IA au Sprint 0, n'avait pas été simulée à ce moment-là. Elle n'a pas été changée sans accord.
  - Les joueurs simulés sont simples et n'ont pas de cartes : les pourcentages donnent un ordre de grandeur, pas une prévision.
  - Le moteur n'est pas encore utilisé par l'application ; la comparaison des 40 000 positions est un script ponctuel, hors CI.

**Session 28 — Actions de jeu par l'API, victoire à 2 personnages (S2-08)** :
- **Prompt** : « oui victoire à deux personnages , oui continue ».
- **Résultat** :
  - règle de victoire changée partout, après décision du porteur du projet ;
  - `POST /actions` avec verrou, version et clé d'idempotence ; journal des refus ; vue de partie complète ;
  - script de requêtes simultanées, ajouté à la CI.
- **Vérification** :
  - 10 tests PHP ajoutés, 195 au total sur PostgreSQL, 0 ignoré ; PHPStan niveau 9 ;
  - CONC-01 à 03 contre une vraie pile, et preuve que le script échoue sans le verrou, puis sans la clé ;
  - contre-épreuves : 45 mutants, 43 détectés, 2 sans effet observable.
- **Corrections** :
  - une partie finie pendant une lecture aurait figé l'écran d'un adversaire : partie relue dans ce cas, avec un test ;
  - un contrôle du statut, redondant avec l'absence d'état, retiré ;
  - la première série de mutants en laissait survivre 9 : tests complétés (version trop grande, version à la fin de partie, journal en panne, victoire dès le 1er personnage).
- **Analyse critique** :
  - Le changement de règle repose sur des parties simulées sans cartes : à mesurer de nouveau au Sprint 3.
  - Le script de concurrence prouve ce qu'il a observé sur quelques dizaines de manches ; la garantie vient du verrou et des contraintes d'unicité, pas du script.
  - L'IA avait prévu `curl` au Sprint 0 ; ce choix ne tenait pas dès qu'il fallait lire l'état entre deux coups.

**Session 29 — Écran de partie : plateau accessible et aperçu des coups (S2-09)** :
- **Prompt** : « oui, fusionne la PR #130 et passe au ticket S2-09 ».
- **Résultat** :
  - écran de partie jouable au clavier, à la souris et au toucher ;
  - aperçu des coups calculé localement ; une clé d'idempotence par intention ;
  - `gridTarget` dans nyx-js.
- **Vérification** :
  - 319 tests JS ; 49 mutants, 49 détectés ;
  - deux parties complètes à 3 navigateurs, au clavier seul, 9 contrôles sur 9 à chaque fois ;
  - 3G lente : 5 validations, une seule requête.
- **Corrections** :
  - flèches cachées sous les cases, plateau coupé sur un écran de 360 : vus sur les captures, pas par les tests ;
  - première série de mutants : 4 survivants, 3 tests ajoutés et une condition inutile retirée ;
  - maquettes déformées par les nouveaux styles du plateau : trouvé par la CI, pas par mes vérifications locales, où cet audit avait été oublié ; styles communs séparés dans `_socle.scss` ;
  - première partie complète bloquée par une erreur de lecture du disque partagé de Docker : script de test durci.
- **Analyse critique** :
  - Les parcours Chrome ne sont pas dans la CI : une régression d'affichage ne serait vue qu'au prochain parcours.
  - Aucun lecteur d'écran réel n'a été utilisé : l'arbre d'accessibilité est vérifié, pas l'écoute avec NVDA (A11Y-GAME-01, S4-04).
  - L'ordre des blocs sur mobile s'écarte de la maquette validée : c'est un choix à confirmer.

**Session 30 — Composants de nyx-sass et de nyx-js (S2-10)** :
- **Prompt** : « oui, fusionne la PR #131 et passe au ticket S2-10 ».
- **Résultat** :
  - 14 blocs dans nyx-sass ; styles d'attente du jeu supprimés ;
  - `Modal`, `Tabs`, `Toaster`, `Countdown` et `Disclosure` dans nyx-js ;
  - page de test qui affiche et contrôle tous les composants.
- **Vérification** :
  - 357 tests JS, 32 contrôles SASS, 149 contrastes, 16 combinaisons de pages de test ;
  - 70 mutants, 70 détectés ;
  - parcours Chrome du jeu rejoués, dont une partie complète à 3 navigateurs.
- **Corrections** :
  - pastille neutre invisible en sombre, en-tête de tableau trop haut, bouton en chargement vide en couleurs forcées : vus sur les captures ;
  - première série de mutants : 6 survivants, 5 tests renforcés et une condition inutile retirée ;
  - une première série interrompue, sans doute par un mutant en boucle infinie : délai et plafond de mémoire ajoutés au script.
- **Analyse critique** :
  - Trois composants sur cinq ne servent encore à aucun écran : leur interface pourra bouger au Sprint 3.
  - La pile de notifications est sa propre région live, contrairement à la décision D4 : à reprendre en S3-09.
  - Toujours aucune écoute avec un vrai lecteur d'écran (S4-04).

**Session 31 — Mini-application de démonstration (S2-11)** :
- **Prompt** : « oui, fusionne la PR #132 et passe au ticket S2-11 ».
- **Résultat** : liste de tâches en 243 lignes, script qui la sert et la vérifie, contrôle STAT-07.
- **Vérification** : 7 tests, 16 contrôles dans Chrome, 25 mutants détectés sur 25.
- **Corrections** :
  - première série de mutants : 3 survivants ; deux contrôles ajoutés au parcours, une condition inutile retirée ;
  - parcours instable (2 échecs sur 4) : il appuyait sur Entrée avant l'événement `close` de la fenêtre. Il l'attend maintenant ; 12 passages sur 12 ensuite.
- **Analyse critique** : l'application prouve la généricité de nyx-js et nyx-sass, pas celle de nyx-php, qu'elle n'utilise pas.

**Session 32 — Webhooks signés et routes d'administration (S2-12)** :
- **Prompt** : « oui, fusionne la PR #133 et passe au ticket S2-12 ».
- **Résultat** :
  - 3 webhooks signés, repris en cas d'échec ; 4 routes d'administration ;
  - workflow n8n qui vérifie la signature, et script qui l'installe.
- **Vérification** : 221 tests PHP, 17 contrôles avec le vrai n8n, 50 mutants détectés sur 50 ; n8n arrêté puis relancé pour voir la reprise.
- **Corrections** :
  - premier passage des mutants : 1 survivant (un coup ordinaire annonçait une fin de partie sans qu'un test le voie) ; test complété ;
  - la commande de reprise créait l'expéditeur dès le démarrage de la console : un secret mal réglé aurait bloqué toutes les commandes. Il est créé au premier envoi.
- **Analyse critique** :
  - `message.reported` n'a pas encore d'émetteur : son test passe par un événement envoyé à la main, jusqu'à S3-05.
  - Si PHP s'arrête entre la réponse et le premier envoi, le webhook est perdu sans trace.

**Session 33 — Version 0.2.0 et revue du Sprint 2 (S2-13)** :
- **Prompt** : « oui, fusionne la PR #134 et passe au ticket S2-13 ».
- **Résultat** : CHANGELOG 0.2.0 des trois frameworks, campagne de tests, revue et rétrospective du Sprint 2, correction de l'anomalie #135.
- **Vérification** : toutes les suites sur un clone neuf ; parcours Chrome du sprint rejoués ; REC-01 joué d'un seul tenant ; contrôle d'accessibilité essayé avec quatre défauts injectés, tous signalés.
- **Corrections** :
  - l'IA avait fermé #135 en l'annonçant vérifiée, alors que ses comptes d'essai avaient des pseudonymes courts. En rejouant le cas avec 20 caractères larges, trois écrans débordaient : anomalie rouverte et corrigée ;
  - sa première correction ne visait que les titres ; la capture d'écran a montré des noms coupés dans le journal, d'où une règle posée sur toute la zone principale ;
  - trois fichiers générés ont disparu du clone, rangé dans le dossier temporaire de Windows : cause probable, son nettoyage automatique ; fichiers régénérés, dépôt intact.
- **Analyse critique** :
  - Les parcours Chrome restent hors du dépôt et de la CI : l'anomalie #135 pourrait revenir sans être vue.
  - Aucune écoute avec NVDA : le cas A11Y-GAME-01 est noté « Bloqué », pas « Réussi ».

**Session 34 — Passifs des personnages et parcours Chrome dans la CI (S3-01)** :
- **Prompt** : « oui, fusionne la PR #137 et passe au ticket S3-01 ».
- **Résultat** : tags 0.2.0 des trois frameworks ; règles des 4 passifs en PHP et en JavaScript ; passif affiché sur le plateau ; parcours Chrome du jeu dans la CI.
- **Vérification** : 30 cas partagés écrits avant le code ; 37 mutants ; suites complètes et parcours sur un clone neuf ; trois défauts injectés dans l'application pour essayer le parcours.
- **Corrections** :
  - un mutant a survécu : aucun cas ne vérifiait qu'un Mage sur la case 00 ne protège pas un allié en base (en JavaScript, une case absente compte comme 0 dans un calcul). Cas RULE-PASSIVE-30 ajouté ;
  - le parcours jouait avant d'avoir reçu l'état modifié : refus 409, à juste titre. Le script attend maintenant ;
  - il ne jouait que par la liste des coups, alors que l'action C3 vise le plateau : il alterne les deux ;
  - un contrôle de hauteur comparait deux fois le même texte : la capture l'a montré. Mesure refaite, un vrai décalage corrigé sur petit écran.
- **Analyse critique** :
  - Deux passifs sur quatre n'ont encore aucun effet en jeu : ils attendent les cartes, les capacités et la nuit.
  - Le parcours modifie la base pour abréger la partie : il ne remplace pas REC-01.

**Session 35 — Capacités actives des 4 personnages (S3-02)** :
- **Prompt** : « oui, fusionne la PR #138 et passe au ticket S3-02 ».
- **Résultat** : règles des 4 capacités en PHP et en JavaScript, action `use_ability`, choix de la cible au clavier et sur le plateau.
- **Vérification** : 49 cas partagés ; suite PHP complète et parcours Chrome sur un clone neuf ; 74 mutants ; captures relues à 1280 et 360, en clair et en sombre.
- **Corrections** :
  - deux mutants ont survécu : le cas « s'arrêter sur un blocage » passait grâce à l'Armure Lourde du Chevalier présent sur la case. Personnage remplacé ;
  - la fenêtre de choix se serait rouverte au tour suivant, et la cible choisie cachait le contour du focus ;
  - la CI de `main` était en échec depuis la fusion précédente, et l'IA ne l'a vu qu'en fin de ticket. Cause : paquets Alpine incompatibles dans l'image PHP ;
  - à la session 34, l'IA attribuait le délai d'affichage à un poste saturé. Mesure faite, la cause est le dossier partagé entre Windows et Docker.
- **Analyse critique** :
  - Le règlement ne couvre pas tous les cas limites : l'IA en a déduit plusieurs, à valider par le titulaire.
  - L'état de la CI de `main` doit être relu juste après chaque fusion, pas à la fin du ticket suivant.

**Session 36 — Cartes du Paquet Jour et pièges (S3-03)** :
- **Prompt** : « oui, fusionne la PR #139 et passe au ticket S3-03 ».
- **Résultat** : règles de 8 cartes sur 9 en PHP et en JavaScript, action `play_card`, main jouable, pièges sur le plateau, simulation de la durée des parties.
- **Vérification** : 52 cas partagés ; parties entières jouées au hasard puis rejouées depuis leur historique ; 89 mutants ; parcours Chrome sur un clone neuf ; captures relues à 1280 et 360, en clair et en sombre.
- **Corrections** :
  - la maquette faisait de chaque carte un bouton : ses titres auraient disparu pour un lecteur d'écran. Un bouton « Jouer » est placé dans la carte ;
  - le parcours Chrome a échoué deux fois par sa propre faute : un sélecteur devenu ambigu, puis une attente satisfaite par la main tirée au sort. Il attend maintenant les cartes exactes.
- **Analyse critique** :
  - Le règlement ne couvre pas tous les cas limites : l'IA en a déduit neuf, à valider par le titulaire.
  - Les cartes allongent nettement les parties. La simulation joue une carte dès que possible et la vise au hasard : elle donne un ordre de grandeur, pas la durée d'une vraie partie.

**Session 37 — Minuteur, action automatique et abandon (S3-04)** :
- **Prompt** : « oui, fusionne la PR #140 et passe au ticket S3-04 ».
- **Résultat** : échéance de 30 s tenue par le serveur, commande `timers:tick`, abandon, compte à rebours et annonces, joueurs absents ou exclus.
- **Vérification** : tests PHP avec PostgreSQL, requêtes simultanées contre une vraie pile, parcours Chrome à trois joueurs, 26 mutants, captures relues à 1280 et 360, en clair et en sombre.
- **Corrections** :
  - l'IA reconnaissait une « nouvelle décision » en comparant les tours : faux quand l'adversaire passe le sien et que le même joueur rejoue. Elle se fie maintenant à la liste des événements ;
  - les nouveaux cas de test portaient des numéros SYNC déjà réservés à d'autres scénarios : renumérotés ;
  - une capture a montré que les boutons descendaient de 52 px sous 10 s. Un premier contrôle automatique passait avec et sans le défaut : retiré, puis remplacé par une mesure avec l'ancien et le nouveau style.
- **Analyse critique** :
  - Un test qui passe ne prouve rien tant qu'on ne l'a pas vu échouer sur le défaut visé.
  - Le décalage des boutons n'est pas surveillé par la CI ; il est seulement mesuré à la main.

**Session 38 — Discussion et signalements (S3-05)** :
- **Prompt** : « oui, fusionne la PR #141 et passe au ticket S3-05 ».
- **Résultat** : lecture, envoi et signalement des messages, panneau « Discussion » en salle d'attente et en partie, webhook `message.reported`.
- **Vérification** : tests PHP avec PostgreSQL, tests JS, 42 mutants, parcours Chrome et requêtes simultanées dans la CI, captures relues à 1280, 360 et 320 avec une API simulée.
- **Corrections** :
  - des mutants JS survivants ont montré une condition inutile, retirée, et des tests trop faibles, renforcés ;
  - la CI a trouvé un panneau replié pour l'hôte qui crée sa salle. L'IA a d'abord accusé nyx-js et écrit un « correctif » : le test censé échouer passait déjà. Correctif annulé ; la cause était dans la page, qui ouvrait le panneau après son premier rendu ;
  - une requête SQL du nouveau cas CONC-06 triait sur une constante au lieu d'une colonne : vue à la relecture.
- **Analyse critique** :
  - Écrire le test avant la correction a évité de modifier le framework pour rien.
  - Docker Desktop s'est bloqué sur le poste : la pile complète n'a été vérifiée que par la CI.

**Session 39 — Fin de partie, revanche et classement (S3-06)** :
- **Prompt** : « oui, fusionne la PR #142 et passe au ticket S3-06 ».
- **Résultat** : écran de fin avec statistiques, revanche et invitations, historique, classement général par une vue SQL avec fenêtrage.
- **Vérification** : tests PHP avec PostgreSQL, tests JS, 44 mutants, parcours Chrome et requêtes simultanées contre une vraie API et une vraie base, captures relues à 1280, 360 et 320, en clair et en sombre.
- **Corrections** :
  - le parcours a trouvé un bouton trop large à 320 avec un pseudonyme de 20 caractères ;
  - les captures ont montré deux colonnes de statistiques cachées à 1280 : en-têtes raccourcis ;
  - des mutants JS survivants ont montré des tests trop faibles, renforcés ;
  - passer d'une salle à celle de la revanche gardait l'ancienne page : elle est maintenant recréée.
- **Analyse critique** :
  - Le ticket citait INT-GAME-01 à 03, déjà utilisés par S3-04 : l'IA a pris les numéros suivants au lieu d'écraser l'existant.
  - Deux mutants survivent parce qu'ils ne changent rien au résultat ; ils ont été examinés un par un, pas écartés d'office.
  - L'IA a ajouté des champs au contrat d'API : ils sont signalés comme points à valider.

**Session 40 — Rejeu pas à pas (S3-07)** :
- **Prompt** : « oui, fusionne la PR #143 et passe au ticket S3-07 ».
- **Résultat** : route du rejeu, page de rejeu au clavier, liens « Revoir ».
- **Vérification** : tests PHP avec PostgreSQL, tests JS, 43 mutants, parcours Chrome, partie entière jouée par l'API puis comparée à son rejeu, captures relues à 1280, 360 et 320, en clair et en sombre.
- **Corrections** :
  - un mutant a survécu : aucun test ne couvrait une page qui s'arrête un coup avant la fin. Cas ajouté ;
  - une capture à 360 a montré le bouton « Fin » seul sur une deuxième ligne : cinq colonnes égales ;
  - le parcours modifie des parties dans la base : leur rejeu est refusé, à juste titre. Le script vérifie ce refus, puis rejoue la revanche, qu'il ne modifie pas.
- **Analyse critique** :
  - Vérifier seulement l'état final aurait laissé passer une étape fausse au milieu : le test compare chaque étape.
  - Se taire pendant la lecture automatique est un choix de l'IA, à confirmer par une écoute avec NVDA.
