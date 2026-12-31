# EXPLICATIONS — Comprendre tout le projet

> Ce fichier est ton **cours personnel** sur le projet. Il est mis à jour à **chaque session** : tout ce qui est fait y est expliqué (le quoi, le pourquoi, le comment).
> Objectif final : pouvoir tout expliquer seul devant le jury, y compris le cœur des frameworks ligne par ligne (exigence Q3).

## Historique des mises à jour

| Date | Session | Sections ajoutées / modifiées |
|---|---|---|
| 18/12/2026 | 1 — Analyse et pilotage | Création : §1 à §9 |
| 18/12/2026 | 2 — Règles v1 (S0-03) | §3 : ajout de §3.1 « Les règles v1 : décisions et raisonnement » |
| 21/12/2026 | 3 — Fiche studio et jeu (S0-02), validation (S0-01) | §3 : ajout de §3.2 « La fiche studio et jeu (jalon J1) » |
| 21/12/2026 | 3 (suite) — Parcours (S0-04) | §3 : ajout de §3.3 « Les parcours et les diagrammes de séquence » |
| 21/12/2026 | 3 (suite) — Machines à états (S0-05) | §3 : ajout de §3.4 « Les machines à états » |
| 21/12/2026 | 3 (suite) — User stories (S0-06) | §3 : ajout de §3.5 « Les user stories » |
| 21/12/2026 | 3 (suite) — Risques (S0-07) | §3 : ajout de §3.6 « L'analyse des risques » |
| 21/12/2026 | 3 (suite) — Modèle de données (S0-08) | §3 : ajout de §3.7 « Le modèle de données » |
| 21/12/2026 | 3 (suite) — RGPD et validation (S0-09) | §3 : ajout de §3.8 « Le registre RGPD et la validation des champs » ; §5.21 : l'IA ne reçoit que le texte |
| 21/12/2026 | 3 (suite) — Concurrence (S0-10) | §5.7 réécrit : « Transactions et concurrence » détaillé |
| 21/12/2026 | 3 (suite) — Contrat d'API (S0-11) | §3 : ajout de §3.9 « Le contrat d'API (OpenAPI) » ; §5.16 complété (ETag pour le salon et le chat) ; §9 : questions 11 et 12 |
| 22/12/2026 | 4 — Architecture de nyx-php (S0-12) | §4.3 aligné sur le contrat ; ajout de §4.4 « L'architecture de nyx-php » ; §5.4 : ordre des middlewares corrigé ; §9 : question 13 |
| 22/12/2026 | 4 (suite) — Architecture de nyx-js (S0-13) | Ajout de §4.5 « L'architecture de nyx-js » ; §5.10 complété (diff par clé, LIS) ; §9 : question 14 |
| 22/12/2026 | 4 (suite) — Architecture de nyx-sass (S0-14) | Ajout de §4.6 « L'architecture de nyx-sass » ; §5.17 réécrit (exemple `.nyx-card` remplacé : il violait la règle d'or) ; §9 : question 15 |
| 22/12/2026 | 4 (suite) — Synchronisation (S0-15) | §5.16 réécrit (version, fréquences revues, minuteur, hors ligne, action à l'issue inconnue, comparaison) ; §9 : questions 16 et 17 |
| 22/12/2026 | 4 (suite) — ADR 001 à 008 (S0-16) | Ajout de §4.7 « Les décisions d'architecture (ADR) » ; §5.8 complété (expiration glissante) ; §9 : questions 18 et 19 |
| 22/12/2026 | 4 (suite) — Charte graphique (S0-17) | Ajout de §3.10 « La charte graphique » ; §5.18 complété (sièges, nuit, mobile) ; §9 : questions 20 et 21 |
| 22/12/2026 | 4 (suite) — Inventaire des composants (S0-18) | Ajout de §3.11 « L'inventaire des composants » ; §4.6 : 14 composants nyx ; §9 : questions 22 et 23 |
| 23/12/2026 | 4 (suite) — Maquettes basse fidélité (S0-19) | §3.11 : décisions validées ; ajout de §3.12 « Les maquettes basse fidélité » ; §9 : questions 24 et 25 |
| 23/12/2026 | 4 (suite) — Stratégie de tests (S0-20) | §3.12 : décisions validées ; ajout de §3.13 « La stratégie de tests » ; §9 : questions 26 et 27 |
| 23/12/2026 | 4 (suite) — Dossier J3 et Go / No-Go (S0-21) | §3.13 : décisions validées ; ajout de §3.14 « Le dossier J3, les blocs réutilisables et le Go / No-Go » ; §9 : questions 28 et 29 |
| 24/12/2026 | 5 — Docker Compose en une commande (S1-01) | Go J3 validé ; §4.2 mis à jour (planificateur) ; ajout de §4.8 « L'environnement Docker en détail » ; §9 : questions 30 et 31 |
| 24/12/2026 | 6 — Noyau HTTP de nyx-php (S1-02) | Choix Docker validés ; ajout de §4.9 « Le noyau HTTP de nyx-php » ; §5.1 aligné sur le vrai point d'entrée ; §9 : questions 32 à 34 |
| 25/12/2026 | 7 — Routeur de nyx-php (S1-03) | Choix du noyau validés ; ajout de §4.10 « Le routeur de nyx-php » ; §5.2 aligné sur le vrai routeur ; §9 : questions 35 à 37 |
| 25/12/2026 | 8 — Conteneur d'injection de nyx-php (S1-04) | Choix du routeur validés ; ajout de §4.11 « Le conteneur d'injection de nyx-php » ; §5.3 aligné sur le vrai conteneur ; §9 : questions 38 à 40 |
| 25/12/2026 | 9 — Middlewares et événements de nyx-php (S1-05) | Choix du conteneur validés ; ajout de §4.12 « Les middlewares et les événements de nyx-php » ; §5.4, §5.5 et §5.9 alignés sur le vrai code ; §9 : questions 41 à 43 ; correction : suppression d'un bloc de 946 lignes recopié par erreur au milieu du §4.10 (session 7) |
| 25/12/2026 | 10 — Validation de nyx-php (S1-06) | Choix des middlewares validés ; ajout de §4.13 « Le composant de validation de nyx-php » ; §9 : questions 44 à 46 |
| 27/12/2026 | 11 — Accès aux données de nyx-php (S1-07) | Choix du validateur validés ; ajout de §4.14 « La couche d'accès aux données de nyx-php » ; §9 : questions 47 à 49 |
| 27/12/2026 | 12 — Console et migrations de nyx-php (S1-08) | Choix de l'accès aux données validés ; ajout de §4.15 « La console et les migrations de nyx-php » ; §9 : questions 50 à 52 |
| 27/12/2026 | 13 — DOM virtuel de nyx-js (S1-09) | Choix de la console validés ; ajout de §4.16 « Le DOM virtuel de nyx-js » ; §9 : questions 53 à 55 |
| 27/12/2026 | 14 — Composants et store de nyx-js (S1-10) | Choix du DOM virtuel validés ; ajout de §4.17 « Les composants et le store de nyx-js » ; §9 : questions 56 à 58 |
| 27/12/2026 | 15 — Routeur de nyx-js (S1-11) | Choix des composants et du store validés ; ajout de §4.18 « Le routeur de nyx-js » ; §9 : questions 59 à 61 |
| 27/12/2026 | 16 — Client HTTP de nyx-js (S1-12) | Choix du routeur validés ; ajout de §4.19 « Le client HTTP de nyx-js » ; §9 : questions 62 à 64 |
| 27/12/2026 | 17 — type_checker de nyx-js (S1-13) | Choix du client HTTP validés ; format « v3 » tranché (support indisponible) ; ajout de §4.20 « Le type_checker de nyx-js » ; §5.15 mis à jour ; §9 : questions 65 à 67 |
| 27/12/2026 | 18 — Framework SASS nyx-sass (S1-14) | Choix du type_checker validés ; ajout de §4.21 « Le framework SASS nyx-sass » ; §5.17 mis à jour ; §9 : questions 68 à 70 |
| 27/12/2026 | 19 — Maquettes haute fidélité (S1-15) | Choix de nyx-sass validés ; ajout de §4.22 « Les maquettes haute fidélité » ; §9 : questions 71 à 73 |
| 27/12/2026 | 20 — CI, version 0.1.0 et revue du Sprint 1 (S1-16) | Choix des maquettes validés ; ajout de §4.23 « L'intégration continue et la version 0.1.0 » ; §9 : questions 74 à 76 |
| 27/12/2026 | 21 — Schéma SQL et jeu de démonstration (S2-01) | Choix de la CI validés ; ajout de §4.24 « Le schéma SQL et le jeu de démonstration » ; §9 : questions 77 à 79 |
| 28/12/2026 | 22 — Comptes : inscription, connexion, déconnexion (S2-02) | Choix du schéma et du jeu de démonstration validés ; ajout de §4.25 « Les comptes : inscription, connexion, déconnexion » ; §9 : questions 80 à 82 |
| 28/12/2026 | 23 — Profil : pseudonyme, avatar, statistiques (S2-03) | Choix des comptes validés ; ajout de §4.26 « Le profil : pseudonyme, avatar, statistiques » ; §9 : questions 83 à 85 |
| 29/12/2026 | 24 — Salon : parties ouvertes, création, code d'invitation (S2-04) | Choix du profil validés ; ajout de §4.27 « Le salon : parties ouvertes, création, code d'invitation » ; §5.16 complété (`Poller` livré) ; §9 : questions 86 à 88 |
| 29/12/2026 | 25 — Salle d'attente : prêt, lancement, départ, hôte (S2-05) | Choix du salon validés ; ajout de §4.28 « La salle d'attente : prêt, lancement, départ, hôte » ; §5.16 complété (salle d'attente versionnée) ; 10 règles de validation ; §9 : questions 89 à 92 |
| 29/12/2026 | 26 — Synchronisation : état versionné, interrogation adaptative (S2-06) | Choix de la salle d'attente validés ; ajout de §4.29 « La synchronisation : état versionné et interrogation adaptative » ; §5.16 complété (ralenti, un seul essai, 429) ; §9 : questions 93 à 95 |
| 29/12/2026 | 27 — Moteur de règles : Ludo classique (S2-07) | Choix de la synchronisation validés ; ajout de §4.30 « Le moteur de règles : décider, enregistrer, rejouer » ; §5.19 complété ; §9 : questions 96 à 99 |
| 29/12/2026 | 28 — Actions de jeu par l'API, victoire à 2 personnages (S2-08) | Choix du moteur validés ; ajout de §4.31 « Jouer un coup par l'API : verrou, version, clé d'idempotence, journal » ; §4.30 et §5.19 mis à jour ; §9 : questions 100 à 104 |
| 29/12/2026 | 29 — Écran de partie : plateau accessible et aperçu des coups (S2-09) | Choix des actions de jeu validés ; ajout de §4.32 « L'écran de partie : plateau au clavier, aperçu local, une seule action » ; §5.19 mis à jour ; §9 : questions 105 à 109 |
| 29/12/2026 | 30 — Composants de nyx-sass et de nyx-js (S2-10) | Choix de l'écran de partie validés ; ajout de §4.33 « Les composants : l'apparence dans nyx-sass, le comportement dans nyx-js » ; §4.25 et §5.17 mis à jour ; §9 : questions 110 à 114 |
| 29/12/2026 | 31 — Mini-application de démonstration (S2-11) | Choix des composants validés ; ajout de §4.34 « La mini-application : prouver que les frameworks sont génériques » ; §9 : questions 115 à 117 |
| 29/12/2026 | 32 — Webhooks signés et routes d'administration (S2-12) | Choix de la mini-application validés ; ajout de §4.35 « Les webhooks : prévenir n8n sans faire attendre le joueur » ; §5.5 mis à jour ; §9 : questions 118 à 122 |
| 29/12/2026 | 33 — Version 0.2.0 et revue du Sprint 2 (S2-13) | Choix des webhooks validés ; ajout de §4.36 « La fin du Sprint 2 : version 0.2.0, campagne, anomalie mal corrigée » ; §6 mis à jour ; §9 : questions 123 à 126 |
| 29/12/2026 | 34 — Passifs et parcours Chrome (S3-01) | §4 : ajout de §4.37 « Les passifs des quatre personnages » ; §9 : questions 127 à 130 |
| 31/12/2026 | 35 — Capacités actives (S3-02) | Choix des passifs validés ; ajout de §4.38 « Les capacités actives : proposer et vérifier avec la même liste » ; §4.37 mis à jour ; §9 : questions 131 à 136 |
| 31/12/2026 | 36 — Cartes et pièges (S3-03) | Choix des capacités validés ; ajout de §4.39 « Les cartes et les pièges : des effets qui durent » ; §4.37 et §4.38 mis à jour ; §9 : questions 137 à 143 |
| 31/12/2026 | 37 — Minuteur et abandon (S3-04) | Règles des cartes et limite de 40 tours validées ; ajout de §4.40 « Le minuteur : faire avancer une partie sans personne » ; §9 : questions 144 à 150 |
| 31/12/2026 | 38 — Discussion et signalements (S3-05) | Choix du minuteur et de l'abandon validés ; ajout de §4.41 « La discussion : du texte écrit par des inconnus » ; §9 : questions 151 à 156 |
| 31/12/2026 | 39 — Fin de partie et classement (S3-06) | Choix de la discussion validés ; ajout de §4.42 « La fin de partie, la revanche et le classement » ; §9 : questions 157 à 162 |
| 31/12/2026 | 40 — Rejeu pas à pas (S3-07) | Choix de la fin de partie et du classement validés ; ajout de §4.43 « Le rejeu : refaire la partie sans la rejouer au hasard » ; §9 : questions 163 à 168 |

## Sommaire

1. [Le projet en une page](#1-le-projet-en-une-page)
2. [Comment tu es évalué](#2-comment-tu-es-évalué)
3. [Le jeu et ce qu'on a dû adapter](#3-le-jeu-et-ce-quon-a-dû-adapter)
4. [Architecture globale](#4-architecture-globale)
5. [Les techniques expliquées](#5-les-techniques-expliquées)
6. [Les sprints expliqués](#6-les-sprints-expliqués)
7. [Utiliser le pilotage GitHub au quotidien](#7-utiliser-le-pilotage-github-au-quotidien)
8. [Les skills d'assistant et quand les utiliser](#8-les-skills-dassistant-et-quand-les-utiliser)
9. [Glossaire et questions probables du jury](#9-glossaire-et-questions-probables-du-jury)

---

## 1. Le projet en une page

**Ce qu'on te demande** : jouer le rôle de l'équipe technique d'un studio de jeux web qui refuse les frameworks tiers. Tu dois :

1. **Concevoir** : règles du jeu, parcours des joueurs, architecture de **trois frameworks maison**, base de données, contrat d'API, maquettes.
2. **Développer** les trois frameworks, **génériques** et documentés :
   - un framework **PHP** orienté objet qui fait une **API JSON** (comme un mini-Symfony) ;
   - un framework **JavaScript** avec **DOM virtuel** et gestion d'état (comme un mini-React) ;
   - un framework **SASS** (comme un mini-Bootstrap, mais à toi).
3. **Construire le jeu** avec ces frameworks : multijoueur en ligne, sans **aucun** rechargement de page, accessible, robuste.
4. **Outiller le studio** en **no code** (n8n) : automatisations et outil interne branchés sur l'API du jeu par webhooks.
5. **Prouver la qualité** : tests, audit d'accessibilité RGAA, documentation, Git propre, usage de l'IA tracé.

**La règle d'or** : *le framework ne connaît pas le jeu.* Dans `frameworks/`, il ne doit y avoir aucun mot comme « pion », « plateau », « joueur », « partie ». Pourquoi ? Parce qu'un framework est fait pour être réutilisé sur d'autres projets. La mini-application `apps/todo-demo` le prouve : elle utilise les mêmes frameworks pour faire tout autre chose.

**Ton contexte particulier** :
- Tu es **seul** (le sujet prévoit 3-4 personnes). Il faut le faire valider (ticket S0-01) et **prioriser sans pitié** (MoSCoW).
- On est le **18/12/2026** et le dépôt est le **19/01/2027** : 32 jours. Le sujet prévoit 13 semaines. D'où des **sprints d'une semaine**.

---

## 2. Comment tu es évalué

Il y a **deux évaluations différentes**, c'est important de ne pas les confondre.

### 2.1 La note académique (/20)
- 40 % contrôles continus (selon chaque matière) + 60 % « partiel » = le projet.
- Le projet : **/15 pour les fonctionnalités principales** (parties A, B, C ensemble) + **/5 pour les fonctionnalités supplémentaires** (bonus).
- Pour le bonus : 2-3 fonctionnalités **justifiées et abouties** valent mieux que 6 ébauches. On vise : **middlewares + répartiteur d'événements** (on en a besoin de toute façon pour les webhooks : S1-05) et, si le temps le permet, un **joueur virtuel** (S3-17).

### 2.2 La validation RNCP (Acquis / Non acquis)
- Le 26/01 : 10 min de présentation (non notée), puis **20 min d'oral individuel** avec un jury de professionnels.
- Chaque compétence (A2.1.C1 → A2.6.C3) est jugée **Acquis** ou **Non acquis**. **Un seul « Non acquis » invalide tout le bloc.** Il faut donc couvrir **toutes** les compétences, même au niveau minimum, plutôt qu'en sublimer quelques-unes.
- L'oral comprend : une démonstration commentée, des questions sur l'amélioration d'une solution grâce au no code, et un **jeu de rôles** où tu animes une séance d'accompagnement (le jury joue des utilisateurs).

| Compétence | Ce que le jury vérifie | Où on le prouve |
|---|---|---|
| A2.1.C1 Architecture de données | ≥ 3 entités justifiées, relations visibles, structure évolutive | MCD/MLD, dictionnaire (S0-08) |
| A2.1.C2 Parcours utilisateurs | ≥ 2 séquences visualisées, enchaînement fluide | Parcours + diagrammes (S0-04) |
| A2.1.C3 Architecture fonctionnelle | Blocs réutilisables, ajout sans refonte | Frameworks + mini-app |
| A2.2.C1 Composants | Formulaires/affichages/navigation reliés aux bonnes données | Le jeu |
| A2.2.C2 Automatiser | Déclencheur + condition + action, gains, sobriété | n8n (S3-10, S3-11) |
| A2.3.C1 Services tiers | Intégration stable, format exploité, RGPD | IA + n8n (S3-13) |
| A2.3.C2 Sécuriser les échanges | ≥ 2 mécanismes (auth, logs, contrôle d'accès) | HMAC, clé admin, journaux (S2-12) |
| A2.4.C1 Interfaces accessibles | 2 supports, ≥ 2 critères d'accessibilité | Audit RGAA (S4-04) |
| A2.4.C2 Environnement graphique | Cohérence avec la charte, ajustements de lisibilité | Charte + guide de style |
| A2.5.C1 Améliorer grâce au no code | Pistes réalistes, effets sur les utilisateurs (SST, handicap) | Note d'amélioration (S3-12) |
| A2.5.C2 IA | Besoin réel, fonctionnement établi | Modération IA (S3-13) |
| A2.6.C1 Stratégie de tests | Par types, ≥ 2 scénarios complets, protocole d'anomalies | Q1 (S0-20, S4-01, S4-02) |
| A2.6.C2 Documentation utilisateur | Par profils, 2 formats, accessible, progressive | Q4 (S4-07) |
| A2.6.C3 Animer une session | Posture, exemples concrets, découverte progressive | Jeu de rôles (S5-02) |

### 2.3 Les 9 rendus du 19/01
Dossier PDF (25-40 p), dépôt de code, solution qui se lance en une commande avec 4 comptes de test, doc des frameworks + OpenAPI, rapport qualité/accessibilité, outils no code, doc utilisateur + support d'accompagnement, outil de pilotage, support de soutenance + vidéo ≤ 3 min. La liste à cocher est dans [docs/pilotage/EXIGENCES.md](docs/pilotage/EXIGENCES.md).

---

## 3. Le jeu et ce qu'on a dû adapter

**Ludo: Realm of Shadows** = un Ludo (petits chevaux) où chaque joueur a 4 **personnages différents** (Cheval, Chevalier, Mage, Voleur) avec un **passif** et une **capacité**, des **cartes** (bonus, sabotage, pièges) et une phase spéciale, le **Tour Nocturne**.

**Pourquoi c'est un bon choix pour l'angle A (tour par tour)** :
- plusieurs types d'actions (piocher, jouer une carte, poser un piège, utiliser une capacité, lancer, déplacer) → le minimum « 3 types d'actions » est largement couvert ;
- un état partagé riche (positions, mains, pièges, phase jour/nuit) → bon terrain pour la synchronisation et les transactions ;
- des aléas (dé, pioche) → intéressant pour le rejeu (voir §5.19).

**Ce que le sujet nous oblige à changer** (détails dans [docs/conception/regles-du-jeu.md](docs/conception/regles-du-jeu.md)) :
- **3 à 4 joueurs** (plus de partie à 2) ;
- un **minuteur par tour** avec **action automatique** quand il expire ;
- le **serveur tire le dé** et décide de tout : le client n'envoie que des *intentions* ;
- chaque aléa est **enregistré** pour pouvoir rejouer la partie à l'identique ;
- la main d'un joueur ne doit **jamais** être envoyée aux autres (sécurité) ;
- les cas particuliers (égalité, déconnexion, abandon) doivent être écrits.

Les règles d'origine contiennent **18 ambiguïtés** (ex. : « adjacent », c'est quoi ? que se passe-t-il si on atterrit sur le Chevalier avec un 4 ?). Elles ont été tranchées en session 2 (règles v1, voir §3.1) : un moteur de règles ne peut pas coder une règle floue.

### 3.1 Les règles v1 : décisions et raisonnement

> Document de référence : [docs/conception/regles-du-jeu.md](docs/conception/regles-du-jeu.md) (v1). Ici, on explique **pourquoi** il est écrit ainsi, pour pouvoir le défendre à l'oral.

**Comment les règles ont été décidées.** Par un **entretien** : une question à la fois, chaque question accompagnée d'une proposition, jusqu'à ce que les réponses suivantes deviennent prévisibles (skill `interview-me`). Cinq décisions ont été posées explicitement : l'ambition du contenu, le moment des actions, le minuteur, la liste des cartes et la synthèse finale. Les autres découlent du **principe directeur** que ces réponses ont fait apparaître : *en cas de doute, la règle la plus simple et la plus déterministe.* Toutes sont tracées au §12 du document de règles.

**Les 5 décisions structurantes, et l'argument à donner au jury :**

| Décision | Pourquoi |
|---|---|
| **Ambition « cœur solide + nuit légère »** | Garder ce qui fait l'identité du jeu (personnages, cartes, nuit) sans risquer de ne pas finir seul en 3 semaines. La nuit est « Could » : c'est la première chose coupée en cas de retard (règle de coupe MoSCoW) |
| **Carte et capacité seulement avant le lancer** | Une phase d'action de moins, donc une machine à états plus petite, moins de cas de test et une interface plus simple (notamment au clavier et au lecteur d'écran). On perd un peu de tactique, consciemment |
| **Minuteur de 30 s par décision** | Les actions ont lieu avant le lancer, donc une décision est courte. Une partie à 4 reste autour de 20-30 min |
| **9 cartes Jour (30 exemplaires), 3 cartes Sombres (12)** | Assez de variété pour être un vrai jeu, mais chaque effet est **déterministe** une fois l'aléa tiré, donc testable |
| **Pièges visibles** | Le sujet demande un **aperçu des coups calculé côté client**. Si les pièges étaient cachés, le client ne pourrait pas prévoir le résultat d'un coup, et le serveur devrait filtrer l'état pour chaque joueur. Seules les mains restent cachées |

**Concept clé n°1 : la « progression ».** Au lieu de stocker « case 37 du plateau », chaque personnage a une **progression** propre à sa couleur : −1 en base, 0 à 50 sur le circuit, 51 à 55 dans le chemin de finition, 56 arrivé. La case réelle se calcule : `(caseDeDépart + progression) mod 52`.
- *Pourquoi ?* Toutes les règles deviennent **indépendantes de la couleur** : « avancer de 4 », c'est `progression + 4` pour tout le monde. « Arrivée exacte », c'est `progression + distance ≤ 56`. On écrit la règle une fois, et non quatre.
- Le `mod 52` (modulo) sert à faire « boucler » le circuit : après la case 51 vient la case 0.

**Concept clé n°2 : l'ordre de calcul.** Plusieurs effets modifient un lancer (Dé Pipé, Lancer Maudit, Trot, bonus nocturne). Sans un ordre fixé, deux implémentations (PHP et JS) peuvent donner deux résultats différents. Le §4.4 fixe donc : valeur brute → malédiction → **valeur du dé** (utilisée pour le 6 et l'Armure) → bonus des passifs → **distance parcourue**. C'est ce qui permet à l'aperçu client et au serveur d'être d'accord.

**Concept clé n°3 : la machine à états du tour.** Un tour est une suite d'**états** (Pioche, Action, Lancer, Déplacement, Résolution, Fin) avec des **transitions** autorisées. Le serveur refuse toute action qui n'est pas permise dans l'état courant (ex. : jouer une carte pendant le Déplacement). C'est simple à tester : *pour chaque état, quelles actions sont acceptées ?* Le ticket S0-05 la formalisera en diagramme Mermaid.

**Concept clé n°4 : le déterminisme, pour le rejeu.** Le rejeu pas à pas (exigence de l'angle A) ne marche que si, avec les **mêmes aléas enregistrés**, on obtient **exactement** la même partie. D'où :
- tous les aléas sont tirés par le serveur et enregistrés (§10 des règles) ;
- l'action automatique n'a pas de hasard : elle prend le personnage le plus avancé, et les égalités sont départagées par un ordre fixe ;
- le classement final a un dernier critère (l'ordre de passage) qui rend toute égalité impossible.

**Concept clé n°5 : la déconnexion sans règle spéciale.** Plutôt que de gérer un délai de reconnexion à part, on réutilise le minuteur : un absent subit l'action automatique, et il est exclu après 3 tours automatiques consécutifs. Un seul mécanisme au lieu de deux, donc moins de bugs. C'est un bon exemple de **simplification par réutilisation** à citer à l'oral.

**Des règles aux tests.** Chaque règle doit pouvoir devenir un test. Le §11 des règles en donne 7 (ex. : *un personnage à la progression 54 qui obtient 3 → coup illégal*). Ils seront repris tels quels dans les tests du moteur de règles (exigence Q1 : 15 cas de règles).

**Questions probables du jury sur les règles :**
- *« Pourquoi avoir changé les règles d'origine ? »* → Le sujet prime (3 joueurs minimum, minuteur, serveur arbitre, rejeu) ; et en solo, chaque mécanique coûte du temps de code et de test. Toutes les adaptations sont tracées.
- *« Comment garantissez-vous que le client et le serveur calculent pareil ? »* → Règles déterministes, ordre de calcul fixé, mêmes cas de test exécutés en PHP et en JS.
- *« Que se passe-t-il si un joueur ferme son onglet ? »* → Action automatique à chaque expiration, exclusion après 3 tours automatiques ; s'il ne reste qu'un joueur, il gagne.


### 3.2 La fiche studio et jeu (jalon J1)

> Document : [docs/conception/studio-et-jeu.md](docs/conception/studio-et-jeu.md). Avec les règles v1, il forme le livrable du **jalon J1** : « validation du studio, du jeu et de l'angle ».

**À quoi sert cette fiche ?** Le sujet est une **mise en situation professionnelle** : tu joues l'équipe technique d'un studio. Le jury attend donc un studio et un jeu **crédibles**, qui répondent à trois questions : *pour qui ? pourquoi ce jeu ? qu'est-ce qui le distingue ?* Chaque choix technique de la suite (accessibilité, synchronisation, rejeu) doit pouvoir se rattacher à cette fiche.

**Les éléments, et pourquoi ils sont là :**

| Élément | Ce qu'on a écrit | Pourquoi |
|---|---|---|
| Valeurs du studio | Équité, accessibilité, sobriété, réutilisation | Chacune justifie une exigence du sujet : serveur arbitre, RGAA, polling sobre et no code par webhooks, règle d'or des frameworks. À l'oral, tu peux remonter de n'importe quel choix technique à une valeur |
| Organisation en solo | Un tableau des rôles, chacun avec sa preuve dans le dépôt | Le sujet pense en équipe de 3-4. Montrer que **tous les rôles sont tenus** répond d'avance à « comment avez-vous fait seul ? » |
| Public visé | Amis ou collègues à distance, 10 ans et plus, connaissant le Ludo | Un public précis justifie les choix : pas de tutoriel lourd (le Ludo est connu), parties courtes (pause, soirée), mobile + ordinateur |
| Public inclus | Clavier seul, lecteur d'écran, daltonisme | L'accessibilité est pensée **dès la conception**, et non ajoutée à la fin (exigence A4) |
| Durée de 20-30 min | Obtenue grâce au minuteur de 30 s et à la limite de 40 tours de table | Un Ludo complet à 4 dure souvent plus longtemps. La limite de tours est ce qui rend la durée **promise** tenable |
| Rejouabilité | Personnages asymétriques, cartes, nuit, aléas, rejeu | Le sujet exige un jeu qui « ne se réduit pas à une succession de formulaires » : la fiche explique pourquoi l'état partagé évolue en continu |

**La problématique reformulée.** Le sujet donne une problématique générique et demande de la **reformuler pour son studio et son jeu**. La méthode : reprendre chaque mot-clé du sujet (*génériques, robustes, documentés, fluide, équitable, accessible, sans rechargement*) et le remplacer par ce qu'il veut dire **concrètement** dans Ludo: Realm of Shadows. Par exemple, « équitable » devient « le serveur arbitre chaque coup et chaque tirage », et « accessible » devient « à la souris, au clavier ou au lecteur d'écran ».

**L'angle A.** Le sujet impose de choisir entre deux angles, et ce choix n'est plus modifiable après J3. L'angle A (tour par tour) s'impose pour un Ludo, et ses **4 minimums** sont reliés dans la fiche aux paragraphes des règles qui les rendent possibles et aux tickets qui les codent. Ce tableau « exigence → règle → ticket » est la meilleure réponse à la question du jury *« comment avez-vous garanti que l'angle A est respecté ? »*.

**Le point de vigilance du choix du jeu.** Le sujet dit : « deux groupes ne peuvent pas choisir le même jeu ». Ce jeu était celui de ton ancien groupe. C'est pourquoi la demande de validation à l'équipe pédagogique (ticket S0-01) le mentionne explicitement : mieux vaut poser la question maintenant qu'au J3.

### 3.3 Les parcours et les diagrammes de séquence

> Document : [docs/conception/parcours.md](docs/conception/parcours.md) (ticket S0-04).

**Deux types de diagrammes, deux questions différentes :**

| Diagramme | Question à laquelle il répond | Dans le document |
|---|---|---|
| **User flow** (diagramme de flux, `flowchart`) | *Par quels écrans passe un joueur, et quels choix fait-il ?* Vue d'ensemble, sans technique | § 2 : de l'arrivée sur le site jusqu'au rejeu |
| **Diagramme de séquence** (`sequenceDiagram`) | *Qui parle à qui, dans quel ordre, pour réaliser une action ?* Vue détaillée, avec la technique | § 3 à § 5 : trois parcours précis |

**Comment lire un diagramme de séquence** : chaque colonne est un acteur (une personne ou un système) ; le temps s'écoule de haut en bas ; une flèche pleine (`->>`) est une demande, une flèche pointillée (`-->>`) est une réponse. Les blocs `alt` montrent des **alternatives** (si… sinon…), `opt` une étape **optionnelle**, `loop` une **répétition**.

**Pourquoi Mermaid ?** Les diagrammes sont écrits en **texte** dans le Markdown, et GitHub les dessine. Ils sont versionnés avec le code, modifiables en une ligne, et se copient tels quels dans le dossier PDF. Ils ont été vérifiés avec l'analyseur officiel de Mermaid avant la PR.

**Les trois séquences, et ce qu'elles prouvent :**

1. **Rejoindre une partie par code** : la **concurrence** (`SELECT … FOR UPDATE` : deux joueurs ne peuvent pas prendre la dernière place en même temps) et des **codes HTTP justifiés** (404 « n'existe pas », 409 « conflit avec l'état actuel »). On y voit aussi la **sobriété** : l'hôte reçoit un 304 vide tant que rien ne change.
2. **Jouer un tour** : les quatre minimums de l'angle A dans un seul schéma. Le serveur tire le dé et l'enregistre (rejeu) ; le client calcule l'**aperçu** des coups, et le serveur les **revérifie** ; la **version d'état** refuse un coup basé sur un état périmé (409) ; l'**action automatique** est déclenchée quand l'échéance est dépassée.
3. **Modérer un message signalé** : la partie C du sujet. Un **webhook signé HMAC** part vers n8n, qui vérifie la signature, teste une **condition** (3 signalements), puis agit **via l'API** avec une clé d'administration. L'**IA** trie le message avec un **repli humain** si elle ne répond pas en 5 s.

**Notion clé : la clé d'idempotence.** Si le joueur double-clique, ou si le réseau renvoie la même requête, le serveur reçoit deux fois « déplacer le Chevalier ». La clé d'idempotence est un identifiant unique généré par le client pour **chaque intention**. Si le serveur l'a déjà vue, il renvoie le résultat déjà calculé au lieu de rejouer le coup.

**Notion clé : le minuteur « paresseux ».** PHP ne tourne pas en continu : il répond à des requêtes, puis s'arrête. Comment déclencher l'action automatique à la 30e seconde, alors ? L'**échéance** est stockée en base. À **chaque** lecture de l'état (et les joueurs interrogent toutes les 1 à 2 s), le serveur vérifie si elle est dépassée et joue l'action automatique si besoin. Une commande planifiable prend le relais si plus personne n'interroge.

**Le lien avec les user stories.** Chaque séquence renvoie à des identifiants `US-xx`. La liste (§ 6 du document) fixe déjà les 22 identifiants et leur priorité MoSCoW. Le ticket S0-06 les rédigera en entier, avec leurs critères d'acceptation, **sans changer les numéros**. C'est ce qui permet la traçabilité *exigence → parcours → story → ticket → test*.

**Les écrans.** Le parcours global fait apparaître 7 écrans (E1 à E7). Ils serviront de liste de départ aux maquettes (S0-19), qui doivent en compter au moins 6.

### 3.4 Les machines à états

> Document : [docs/conception/machines-a-etats.md](docs/conception/machines-a-etats.md) (ticket S0-05).

**C'est quoi, une machine à états ?** Un objet qui est toujours dans **un seul état** à la fois, et qui ne change d'état que par des **transitions** autorisées. Une transition, c'est : *état source + événement + garde → état cible (+ effets)*. Exemple : depuis `move`, l'événement `move` (le joueur choisit un pion), avec la garde « le coup est dans la liste des coups légaux », mène à `resolve`.

**Pourquoi c'est central dans un jeu au tour par tour.** Le serveur reçoit des requêtes de n'importe qui, n'importe quand, y compris de clients modifiés. La machine à états répond à une seule question : *cette requête est-elle permise maintenant ?* Si aucune transition ne correspond, la requête est refusée avec un code précis (§ 6 du document). C'est ce qui rend le serveur **arbitre**.

**Quatre machines, imbriquées :**

| Machine | États | Ce qu'elle contrôle |
|---|---|---|
| Partie | `waiting`, `ready`, `in_progress`, `finished`, `cancelled` | La vie de la salle, du salon jusqu'au rejeu |
| Tour | `start`, `draw`, `action`, `rolling`, `move`, `resolve`, `bonus_roll`, `end` | Ce que le joueur actif a le droit de faire |
| Joueur | `active`, `excluded`, `abandoned` | Qui participe encore |
| Jour / nuit | `day`, `night` (sous-états de `in_progress`) | Le paquet de pioche et les pièges nocturnes |

**Notion clé : états stables et transitoires.** Seuls 3 états attendent une décision humaine : `action`, `move` et `bonus_roll`. Ce sont les seuls **enregistrés en base**, chacun avec une échéance de 30 s. Les autres (`start`, `draw`, `rolling`, `resolve`, `end`) sont traversés par le serveur **dans la même transaction**. Exemple : le joueur clique sur « Lancer » en `action`. Dans la même requête, le serveur passe par `rolling` (tirage, calcul des coups), puis s'arrête en `move`. Avantage : la base ne contient jamais un état « à moitié fait ».

**Notion clé : les trois déclencheurs.** Chaque transition a un déclencheur explicite : 👤 un **joueur** (requête), ⏱ le **minuteur** (échéance dépassée) ou ⚙ le **serveur** (enchaînement automatique). Ça répond à la vérification du ticket et rend le comportement prévisible.

**Notion clé : les transitions illégales deviennent des tests.** Le § 6 liste 18 situations interdites (jouer hors de son tour, deuxième carte, déplacer avant de lancer…), chacune avec son code HTTP et son code d'erreur. Le choix des codes :
- **403** : *tu n'as pas le droit* (pas ton tour, pas l'hôte, exclu) ;
- **409** : *conflit avec l'état actuel* (mauvaise phase, version périmée, salle pleine) ;
- **422** : *requête bien formée, mais contraire aux règles* (carte absente, cible invalide, coup illégal).

**Notion clé : un événement par transition.** Chaque transition qui change la partie produit un **événement** (`dice_rolled`, `piece_moved`, `night_started`…) enregistré avec ses aléas. C'est l'historique dont le rejeu a besoin, et ce sera la base de la table des coups au ticket S0-08.

**Le cas de `end`.** C'est l'état qui fait le plus de travail : compter les tours automatiques (et exclure au 3e), détecter la fin de partie, gérer le tour bonus de *Sprint Double*, passer au joueur suivant, clore le tour de table (limite des 40 tours, bascule jour / nuit). L'ordre de ces étapes est fixé dans le document, car le changer change le résultat.

### 3.5 Les user stories

> Document : [docs/conception/user-stories.md](docs/conception/user-stories.md) (ticket S0-06).

**C'est quoi, une user story ?** Un besoin écrit **du point de vue de l'utilisateur**, en une phrase : « **En tant que** joueur, **je veux** rejoindre une partie par code **afin de** jouer avec un ami ». Les trois parties ont chacune un rôle :
- *en tant que* : **qui** en profite (joueur, hôte, modérateur, responsable studio) ;
- *je veux* : **quoi**, sans dire comment c'est codé ;
- *afin de* : **pourquoi**. C'est la partie qui permet de prioriser : une story sans vrai « afin de » est souvent inutile.

**Les critères d'acceptation (Given / When / Then).** Une story seule est floue : *quand est-elle « finie » ?* Les critères répondent, au format **Étant donné** (le contexte) / **quand** (l'action) / **alors** (le résultat observable). Exemple : *étant donné un code inconnu, quand je le saisis, alors l'erreur 404 s'affiche sous le champ*. Ce format se traduit presque mot à mot en test automatisé : préparer le contexte, exécuter l'action, vérifier le résultat. C'est pour ça que le sujet le demande.

**MoSCoW, et pourquoi 22 *Must* sur 24.** Les priorités des stories reprennent celles des tickets. Presque tout est *Must* parce que le sujet est exigeant sur le **tronc commun** : comptes, salon, synchronisation, partie, chat, modération, RGPD, rejeu. Les seules marges de manœuvre sont les mécaniques propres au jeu : cartes et capacités (*Should*), Tour Nocturne (*Could*). C'est cohérent avec la règle de coupe : en cas de retard, on coupe d'abord la nuit, puis les cartes, jamais le tronc commun.

**La traçabilité, vérifiée par un script.** Chaque story cite le ticket qui la réalise. Un petit script a vérifié trois choses :
1. chaque ticket cité existe, avec le bon numéro GitHub ;
2. chaque story *Must* est réalisée par au moins un ticket *Must* ;
3. les tickets *Must* sans story sont seulement des tickets **techniques** (base, framework SASS, mini-application, releases, optimisation SQL).

Le script a trouvé un oubli : le ticket des transactions de jeu (S2-08) n'était rattaché à aucune story. Il a été relié à US-10 et US-11. Deux stories ont aussi été ajoutées (US-23, US-24), car le classement général et les passifs des personnages n'avaient pas de story. **À l'oral** : « chaque exigence est reliée à un parcours, une story, un ticket et un test, et c'est vérifié automatiquement ».

**L'accessibilité est dans les critères, pas à part.** Beaucoup de critères parlent de clavier, de focus, d'annonces au lecteur d'écran ou d'information « pas seulement par la couleur ». Ainsi, une story n'est pas finie tant qu'elle n'est pas accessible : c'est ce que veut dire « accessibilité dès la conception ».

**La sécurité aussi.** Le hash jamais renvoyé, le message d'erreur de connexion qui ne dit pas *quel* champ est faux (pour ne pas aider à deviner les comptes), le jeton révoqué à la déconnexion, le message de chat échappé (contre le XSS) : tous ces critères deviendront des tests de sécurité.

### 3.6 L'analyse des risques

> Document : [docs/conception/risques.md](docs/conception/risques.md) (ticket S0-07).

**Pourquoi analyser les risques avant de coder ?** Un risque est un événement qui **peut** arriver et qui ferait du tort au projet. Le repérer en conception coûte une ligne de tableau ; le découvrir en démo coûte la note. L'analyse répond à trois questions pour chaque risque : *est-ce probable ? est-ce grave ? que fait-on contre ?*

**La méthode : probabilité × impact.** On note chaque risque de 1 à 3 en **probabilité** (P) et en **impact** (I). Leur produit donne la **criticité** C (de 1 à 9). C'est une méthode simple et classique, qui suffit pour **prioriser** : on traite d'abord ce qui est à la fois probable et grave. La **carte de chaleur** (§ 3 du document) place chaque risque dans une grille 3 × 3 pour le voir d'un coup d'œil.

**Une parade, c'est deux choses :**
- la **prévention**, qui empêche le risque de se produire (ex. : le dé est tiré par le serveur, donc un client ne peut pas tricher sur sa valeur) ;
- la **preuve**, un test qui montre que la prévention marche (ex. : envoyer une valeur de dé dans la requête et vérifier qu'elle est ignorée).

Sans la seconde, la parade n'est qu'une promesse. C'est pourquoi chaque ligne du registre a une colonne « Test de vérification ». Elles deviendront des cas du cahier de tests (S0-20, S4-01).

**Les 3 risques à criticité 9, à savoir défendre :**

| Risque | Pourquoi il est critique | Parade |
|---|---|---|
| **R02 Actions illégales** | N'importe qui peut envoyer n'importe quelle requête à une API, même sans passer par l'interface | La machine à états refuse tout ce qui n'est pas une transition permise, et journalise le refus |
| **R09 XSS** | Un pseudonyme ou un message contenant du code s'exécuterait chez tous les autres joueurs (vol de jeton, par exemple) | Le DOM virtuel écrit le texte avec `textContent`, jamais en HTML, et une politique de sécurité du contenu (CSP) bloque les scripts injectés |
| **R17 Retard en solo** | Un seul développeur, 32 jours, et une compétence « non acquise » invalide le bloc | Règle de coupe MoSCoW : on coupe le *Could*, puis le *Should*, jamais le *Must* |

**Quelques notions de sécurité qui apparaissent ici :**
- **Projection de l'état** (R08) : le serveur ne renvoie jamais « la partie » telle qu'en base, mais une **vue calculée pour chaque joueur**. Elle contient sa main, et seulement le **nombre** de cartes des autres. On construit la réponse par **liste blanche** (les champs autorisés) plutôt que de retirer les champs sensibles, car un champ oublié ne fuit alors jamais.
- **Injection SQL** (R10) : si on colle une saisie dans une requête SQL, un code comme `' OR 1=1 --` change le sens de la requête. Une **requête préparée** envoie la requête et les valeurs **séparément** : la valeur ne peut jamais devenir du SQL.
- **Force brute** (R11) : essayer des milliers de mots de passe. La **limitation du débit** (429 après trop d'essais) rend l'attaque trop lente pour réussir.

**Un risque « humain » : R20.** « Ne pas savoir expliquer son code » est un vrai risque quand on code avec une IA, et le jury le sait. Sa parade est ce fichier même, avec le journal des sessions d'IA et la relecture ligne par ligne du Sprint 5. C'est un bon point à assumer à l'oral : *« j'ai identifié ce risque dès la conception et voici comment je l'ai traité »*.

**Plan B pour le choix du jeu (R18).** Si l'équipe pédagogique refuse Ludo: Realm of Shadows, la règle d'or nous protège : les trois frameworks ne connaissent pas le jeu. Seuls les règles, le moteur de règles et le thème de `apps/ludo/` changeraient.

### 3.7 Le modèle de données

> Documents : [docs/donnees/modele-de-donnees.md](docs/donnees/modele-de-donnees.md) (MCD, MLD, 3FN, rejeu) et [docs/donnees/dictionnaire.md](docs/donnees/dictionnaire.md) (chaque colonne). Ticket S0-08.

**MCD, MLD, dictionnaire : trois niveaux de détail.**

| Niveau | Question | Exemple |
|---|---|---|
| **MCD** (modèle conceptuel) | *Quelles « choses » le système manipule-t-il, et comment sont-elles liées ?* | Un JOUEUR **participe** à plusieurs PARTIES ; une PARTIE **réunit** 3 ou 4 joueurs |
| **MLD** (modèle logique) | *Quelles tables, quelles clés ?* | L'association « participe » devient la table `game_players`, de clé (`game_id`, `user_id`) |
| **Dictionnaire** | *Pour chaque colonne : quel type, quelles contraintes, quelle valeur par défaut, quelle validation ?* | `nickname` : `varchar(20)`, unique, 3 à 20 caractères `[A-Za-z0-9_-]` |

**Lire les cardinalités Mermaid** : `||--o{` se lit « un … pour zéro ou plusieurs … ». Exemple : `users ||--o{ auth_tokens` signifie qu'un utilisateur a zéro ou plusieurs jetons, et qu'un jeton appartient à exactement un utilisateur. `|{` veut dire « un ou plusieurs », `o|` « zéro ou un ».

**Le choix le plus important : historique + instantané.**
- La table `moves` enregistre **chaque événement** de la partie, avec ses aléas. C'est la **source de vérité** : on peut tout reconstruire à partir d'elle. C'est le principe de l'*event sourcing* (§ 5.19).
- La table `game_states` garde l'**état courant** sous forme d'un document JSON, réécrit à chaque coup. C'est un **cache** : il évite de rejouer toute la partie à chaque interrogation (toutes les 1-2 s, pour chaque joueur).
- **Argument pour le jury** : le moteur de règles devient une simple fonction `(état, action) → (nouvel état, événements)`, facile à tester. Et le rejeu se prouve : rejouer `moves` doit redonner exactement le dernier `game_states`.

**La 3FN, expliquée simplement.** Une base est en 3e forme normale quand **chaque information est stockée à un seul endroit**. Trois règles :
1. **une valeur par case** (pas de liste « joueur1, joueur2, joueur3 » dans une colonne) ;
2. dans une table à clé double, chaque colonne dépend **des deux** parties de la clé (la couleur dépend du couple partie-joueur, pas du joueur seul) ;
3. une colonne ne dépend pas d'une **autre colonne** que la clé (on stocke `avatar_id`, pas le libellé de l'avatar, qui vit dans `avatars`).

Le document liste aussi les **écarts assumés** (les colonnes JSON, les résultats figés en fin de partie) avec leur justification. Un jury apprécie qu'on connaisse la règle **et** qu'on sache pourquoi on s'en écarte.

**Pas de donnée calculable stockée.** Pas de colonne « gagnant » (c'est le rang 1), pas de « nombre de victoires » dans `users` (c'est une vue SQL avec `RANK() OVER`), pas de « nombre de signalements » (c'est un `COUNT`). Sinon, deux endroits peuvent finir par se contredire.

**Contraintes SQL = dernier filet.** L'API valide tout avant d'écrire. Mais si elle a un bug, la base refuse quand même les incohérences : `CHECK`, `UNIQUE`, clés étrangères. Exemples : `CHECK ((visibility = 'private') = (code IS NOT NULL))` garantit qu'une partie a un code **si et seulement si** elle est privée ; la clé primaire (`message_id`, `reporter_id`) empêche un joueur de signaler deux fois le même message.

**Sécurité et RGPD dans le modèle.**
- Le **jeton** n'est jamais stocké en clair, seulement son empreinte SHA-256. Même avec une copie de la base, on ne peut pas se connecter à la place d'un joueur.
- Un compte supprimé est **anonymisé** (e-mail et mot de passe effacés, pseudonyme remplacé) plutôt que supprimé, pour que les rejeux des autres joueurs restent cohérents. Les colonnes personnelles sont marquées 🔒 : elles alimenteront le registre RGPD (S0-09).
- Les **codes de partie** évitent `0`, `O`, `1` et `I`, des caractères faciles à confondre en les lisant ou en les dictant.

### 3.8 Le registre RGPD et la validation des champs

> Document : [docs/donnees/registre-rgpd.md](docs/donnees/registre-rgpd.md) (ticket S0-09).

**C'est quoi, un registre des traitements ?** Le RGPD (article 30) demande à toute organisation de tenir la liste de ses **traitements** de données personnelles. Un traitement, c'est une utilisation des données pour un but précis : « gérer les comptes », « modérer le chat »… Pour chacun, le registre répond à 5 questions :

| Question | Terme RGPD | Exemple (chat) |
|---|---|---|
| Pour quoi faire ? | **Finalité** | Permettre aux joueurs d'échanger |
| De quel droit ? | **Base légale** | Exécution du contrat (le chat fait partie du service) |
| Quelles données ? | **Catégories de données** | Le texte du message et son auteur |
| Qui les reçoit ? | **Destinataires** | Les joueurs de la partie |
| Combien de temps ? | **Durée de conservation** | 30 jours après la fin de la partie |

**Les deux bases légales utilisées :**
- **Exécution du contrat** (6.1.b) : la donnée est **nécessaire** pour rendre le service demandé (un compte pour jouer, des coups pour la partie).
- **Intérêt légitime** (6.1.f) : le studio a un intérêt **raisonnable** qui ne lèse pas le joueur (sécurité, modération, statistiques). C'est la base qui ouvre le **droit d'opposition**.

Pas besoin de **consentement** ici : il est réservé aux traitements non nécessaires (publicité, cookies de mesure…), que le jeu n'a pas.

**Durées chiffrées, et pourquoi elles diffèrent.** Chaque durée correspond au **besoin** : un jeton ne sert que 2 h (prolongées à l'usage, 24 h au plus) ; le chat n'a plus d'utilité 30 jours après la partie ; un message signalé est gardé 6 mois **comme preuve** ; le journal de sécurité 6 mois (ordre de grandeur recommandé pour les journaux). Une **commande de purge** planifiée applique ces durées chaque nuit. Sans elle, les durées ne seraient qu'une promesse.

**Minimisation : le cas de l'IA.** Pour classer un message comme insultant ou non, l'IA a besoin du **texte**, pas de savoir **qui** l'a écrit. On n'envoie donc **que le texte** : ni pseudonyme ni identifiant. Les documents qui prévoyaient « texte + pseudonyme » ont été corrigés. C'est un bon exemple à citer : *« on s'est demandé pour chaque donnée si le destinataire en avait vraiment besoin »*.

**Anonymiser plutôt que supprimer.** Quand un joueur supprime son compte, on efface ce qui l'identifie (e-mail, mot de passe, pseudonyme), mais on garde ses **résultats** rattachés à un compte anonyme. Sinon, les parties et les rejeux des autres joueurs deviendraient incohérents (un joueur « disparu » au milieu d'une partie). Une donnée anonymisée n'est plus une donnée personnelle.

**La validation des champs.** Le § 5 du registre liste, pour chaque champ saisi, la **normalisation** (ex. : e-mail en minuscules), les **règles** et le **code d'erreur**. Deux points à savoir expliquer :
- **Le client valide pour le confort, le serveur pour la sécurité.** On peut contourner le JavaScript, mais pas l'API.
- **La limite de 72 octets du mot de passe** : l'algorithme par défaut de `password_hash` (bcrypt) **ignore** tout ce qui dépasse 72 octets. Deux mots de passe identiques sur leurs 72 premiers octets seraient donc acceptés l'un pour l'autre. On refuse ces mots de passe au lieu de les accepter en silence.

Les règles utilisées (`required`, `min_length`, `pattern`, `in`, `uuid`…) sont **génériques** : ce sont les 10 règles du composant de validation de nyx-php (S1-06, `boolean` ajoutée par S2-05). Aucune ne parle du jeu, ce qui respecte la règle d'or.

### 3.9 Le contrat d'API (OpenAPI)

> Documents : [docs/api/openapi.yaml](docs/api/openapi.yaml) (contrat machine) et [docs/api/contrat-api.md](docs/api/contrat-api.md) (conventions, codes HTTP, erreurs) — ticket S0-11.

**C'est quoi, OpenAPI ?** Un format standard (YAML ou JSON) qui décrit **toute** une API :
- chaque adresse, avec sa méthode (`GET`, `POST`…) ;
- les paramètres attendus ;
- le **schéma** du corps envoyé et du corps reçu (types, champs obligatoires, valeurs permises) ;
- chaque réponse possible, avec son code HTTP.

Des outils lisent ce fichier : l'éditeur Swagger l'affiche sous forme de documentation cliquable, et un validateur vérifie qu'il est correct.

On l'écrit **avant** le code : c'est le principe « contrat d'abord ». Le front et le back s'appuient sur le même contrat, et ce contrat sert de référence pour les tests.

**Comment le fichier est organisé :**
- `paths` : les 31 opérations ;
- `webhooks` : les 3 événements envoyés à n8n (nouveauté d'OpenAPI 3.1, qui sait décrire les appels **sortants**) ;
- `components` : les pièces réutilisées :
  - `schemas` : les objets (`Error`, `GameView`, `Message`…) ;
  - `responses` : les réponses d'erreur toutes faites (`Conflict`, `RateLimited`…) ;
  - `parameters` : `gameId`, `Idempotency-Key`… ;
  - `securitySchemes` : le jeton du joueur et la clé d'administration.

Le mot-clé `$ref` pointe vers une pièce. Exemple : `$ref: '#/components/schemas/Error'`. C'est ce qui garantit un **format d'erreur unique** : toutes les réponses 4xx et 5xx pointent vers le même schéma `Error` (vérifié par script).

**Une seule adresse pour toutes les actions de jeu.** `POST /api/games/{id}/actions` reçoit un corps dont le champ `type` vaut `play_card`, `use_ability`, `roll` ou `move`.
- **En OpenAPI**, c'est un `oneOf` avec un `discriminator` : le champ `type` dit quelle variante du schéma s'applique.
- **Pourquoi une seule adresse ?** Toutes les actions suivent le même chemin : verrou, idempotence, version, moteur de règles, journal. Une seule entrée garantit qu'aucune n'oublie une étape (concurrence.md).
- **Et la pioche ?** Le ticket la listait comme action. Mais depuis les règles v1, elle est automatique au début du tour. Elle n'a donc pas d'adresse.

**Les commandes en `POST` sur des sous-chemins** (`/join`, `/start`, `/leave`…). Le style REST « pur » dirait plutôt `PATCH /games/42 {"status": "in_progress"}`. Mais une partie est une **machine à états** : « lancer » a des gardes (être l'hôte, 3 joueurs prêts) et des effets (mélange, distribution). `POST /start` correspond **une à une** à la transition P5. C'est plus lisible, et chaque refus a un code précis. Le reste reste REST (noms au pluriel, `GET` pour lire, `PATCH` pour modifier partiellement le profil).

**Le choix du code HTTP, la partie à savoir défendre.** Pour une action refusée, trois codes reviennent, et chacun dit au client **quoi faire** :

| Code | Signification | Le client doit… | Exemple |
|---|---|---|---|
| **403** | Ce n'est pas à toi d'agir | ne rien faire | `NOT_YOUR_TURN` |
| **409** | Ta requête contredit l'état **actuel** de la partie | **recharger** l'état | `STALE_VERSION`, `WRONG_PHASE` |
| **422** | L'état est bon, mais ton **intention** est invalide | **choisir autre chose** | `ILLEGAL_MOVE`, `CARD_NOT_IN_HAND` |

Autres codes à savoir justifier :
- **400** : JSON illisible.
- **401** : pas connecté.
- **304** : rien de neuf ; c'est le cœur de la sobriété.
- **415** : le corps n'est pas en JSON. Ce code bloque aussi les formulaires HTML envoyés depuis un autre site (CSRF).
- **429** : trop de requêtes.
- **503** : partie occupée, réessayer dans 1 s.

Le tableau complet, avec une justification par code, est dans contrat-api.md § 4.

**Le code d'erreur est stable, le message ne l'est pas.** `{"error": {"code": "STALE_VERSION", "message": "L'état de la partie a changé.", "details": {...}}}`.
- Le client **programme** ses réactions sur `code`.
- Il **affiche** `message`.
- On peut donc reformuler un message sans rien casser.
- Les 39 codes sont listés dans un catalogue, relié aux cas X1 à X18 des machines à états (vérifié par script : aucun code oublié dans un sens ou dans l'autre).

**Projection par joueur.** `GameView` (la réponse de `/state` et de `/actions`) est calculée **pour celui qui demande** :
- sa main, mais seulement le **nombre** de cartes des autres ;
- jamais l'ordre des paquets.

Le schéma le rend visible : seul `me.hand` contient des cartes, les autres joueurs n'ont qu'un `cardCount`. C'est la parade au risque R08 (triche en lisant les réponses dans l'onglet Réseau).

**L'idempotence, version contrat.** Le client envoie un en-tête `Idempotency-Key` (UUID) créé **une fois par intention**. Il y a trois cas :
- **même clé, même intention** : 200 avec l'état, sans rien rejouer ;
- **même clé, intention différente** : 422 `IDEMPOTENCY_KEY_REUSED`. C'est un bogue du client, et il ne faut pas lui renvoyer le résultat d'une autre demande. Ce cas a été ajouté par ce ticket ;
- **deux copies en même temps** : le verrou de la partie les met en file, et la seconde voit la clé de la première.

**Décisions prises dans ce ticket (validées le 22/12/2026)** :
- **Une seule revanche par partie.** Une colonne `games.rematch_of` est ajoutée au modèle, sinon deux joueurs qui cliquent « Revanche » créeraient deux salles.
- **Le chat ne change pas la version de la partie.** Sinon un message reçu pendant qu'on réfléchit rendrait notre coup « périmé ».
- **Le rejeu est calculé par le serveur**, avec les mains toujours cachées.
- **La suppression du compte ne redemande pas le mot de passe.** C'est le choix le plus simple ; il sera revu à l'audit de sécurité.
- **Une limite de 10 tentatives de connexion par minute et par IP.**

**Validation.** `npx @redocly/cli lint docs/api/openapi.yaml --config docs/api/redocly.yaml` donne « valide », sans aucun avertissement. Redocly applique les mêmes règles que l'éditeur Swagger, plus des bonnes pratiques : chaque opération a un `operationId`, au moins une réponse 4xx, et des exemples conformes au schéma.

### 3.10 La charte graphique

> Document : [docs/maquettes/charte.md](docs/maquettes/charte.md) (ticket S0-17). Fichiers : [logo complet](docs/maquettes/logo-studio-nyx.svg), [symbole](docs/maquettes/logo-studio-nyx-symbole.svg), [planche des sièges](docs/maquettes/formes-sieges.svg).

**À quoi sert une charte ?** Elle fixe l'identité visuelle **avant** de dessiner les écrans : logo, couleurs, polices, icônes et règles d'accessibilité. Sans elle, chaque écran invente ses propres choix et l'ensemble paraît bricolé. Ici, elle a aussi un rôle technique : chaque couleur devient un **token**, et un script vérifie les contrastes de tous ces tokens.

**Ce qu'elle décide, et pourquoi.**

| Choix | Raison |
|---|---|
| **Palette de nyx-sass confirmée telle quelle** (primaire bleu-vert) | Elle passait déjà les contrastes. L'interface reste sobre, et le violet est **réservé à la nuit du jeu**, pour que son arrivée se remarque |
| **Logo dessiné en formes SVG** (croissant, étoile à 4 branches, lettres en traits) | Aucune police à charger ; `currentColor` le rend automatiquement lisible en clair comme en sombre. Nyx est la déesse de la nuit, et l'étoile à 4 branches rappelle les 4 joueurs |
| **Thème « nuit » néon** sur la seule zone de jeu | Le jeu redéfinit les `--nyx-color-*` sur `.ludo-game[data-ludo-cycle='night']`. Le framework ne connaît pas le mot « nuit » (règle d'or) |
| **Focus magenta la nuit**, primaire cyan | Un focus de la même couleur qu'une sélection serait invisible. Deux teintes différentes évitent toute confusion |
| **Sièges Okabe-Ito** + forme + lettre | Palette conçue pour les daltoniens, avec des luminosités différentes (lisible même en niveaux de gris). Le vermillon a été assombri (`#D55E00` → `#C24E00`) pour que la lettre blanche atteigne 4,5:1 |
| **Contour encre obligatoire le jour** | Le jaune sur une case blanche ne contraste qu'à 1,3:1 : sans contour, le pion jaune serait invisible pour un malvoyant |
| **Aucune police téléchargée** ; serif du système pour les titres | RGPD (pas d'appel à un service tiers), sobriété, et des polices système très lisibles. La serif donne le ton fantastique |
| **Icônes : Lucide (licence ISC) pour l'interface, dessins maison pour le jeu** | Pas de bibliothèque JavaScript : on copie les SVG. Les icônes du jeu (personnages, pièges) n'existent nulle part |
| **Cases d'au moins 1.5rem + liste des coups en boutons** | Sur un téléphone de 320 px, une case du plateau 15 × 15 ne fait que 21 px. Le critère 2.5.8 accepte une petite cible **si une commande équivalente de taille suffisante existe** : c'est la liste des coups |

**Comment les contrastes sont prouvés.** Le contraste (WCAG) compare la **luminance relative** de deux couleurs : (claire + 0,05) / (sombre + 0,05). Le résultat va de 1:1 (identiques) à 21:1 (noir sur blanc). Seuils : **4,5:1** pour le texte, **3:1** pour un contour, un focus ou une icône qui porte une information. Le script `node scripts/contraste-tokens.mjs` vérifie maintenant **110 couples** :
- 26 couples dans chacun des trois thèmes (clair, sombre, nuit) ;
- la lettre et le bord des 4 pions, de jour et de nuit ;
- le texte posé sur les zones teintées des sièges.

Il n'y a **aucun échec**. Quatre couples ont été recontrôlés avec l'outil en ligne de WebAIM : mêmes valeurs à 0,01 près (WebAIM tronque, le script arrondit).

**Une erreur évitée.** La première version de la planche mettait une lettre blanche sur le vermillon d'origine : 3,87:1, sous le seuil. Le script l'a signalée ; assombrir légèrement le rouge a suffi (4,79:1) sans le confondre avec l'orange ou le jaune.

**Choix déduits, à faire valider** : les teintes des sièges, la palette nuit, la taille minimale des cases sur mobile avec la liste des coups, et Lucide pour les icônes génériques.

### 3.11 L'inventaire des composants

> Document : [docs/maquettes/composants.md](docs/maquettes/composants.md) (ticket S0-18).

**À quoi sert un inventaire ?** C'est la liste fermée des « briques » avec lesquelles tous les écrans seront construits. Pour chaque brique, il fixe :
- ses **variantes** (bouton principal, secondaire, dangereux…) ;
- ses **états** (focus, désactivé, chargement, erreur, sélectionné) ;
- son **rôle ARIA** et son **comportement au clavier** ;
- les écrans où elle sert.

Les maquettes (S0-19) n'ont le droit d'utiliser que ces briques. On obtient ainsi un code cohérent, et une seule fiche à relire à l'audit d'accessibilité.

**29 composants en deux couches.**
- **14 génériques `nyx-`** : bouton, champ, groupe de choix, tuile, modale, notification, bandeau, pastille, avatar, onglets, liste, compte à rebours, tableau, panneau. Ils ne savent rien du jeu.
- **15 du jeu `ludo-`** : plateau, case, personnage, marqueur de siège, liste des joueurs, dé, main, barre d'actions, choix de la cible, liste des coups, journal, bandeau jour / nuit, discussion, commandes du rejeu, classement. Ils **assemblent** les génériques. Par exemple, une carte de la main est une tuile interactive, et le classement est un tableau.

**Qui fait quoi.** La plupart des composants génériques sont du **HTML natif habillé par nyx-sass** : un `<button>`, un `<dialog>` ou un `<table>` savent déjà se comporter au clavier. Cinq composants ont un vrai comportement : la modale (focus piégé), les onglets (flèches), les notifications (file et durée), le compte à rebours et le panneau repliable. nyx-js les fournit dans `src/ui/`, une seule fois pour toutes les applications.

**Les idées d'accessibilité à savoir expliquer.**

| Idée | Exemple dans le jeu |
|---|---|
| **Une seule voix** : aucun composant n'a sa propre région `aria-live`, tout passe par `announcer` | Le journal de partie n'est **pas** une région live. Sinon « Rouge lance 6 » serait lu deux fois : par le journal et par l'annonceur |
| **Un état désactivé doit pouvoir s'expliquer** | Une carte non jouable a `aria-disabled` (elle reste atteignable par Tab) et affiche sa raison : « Pas pendant la nuit ». Avec `disabled`, le clavier la sauterait et la raison serait introuvable |
| **Le plateau n'est jamais le seul chemin** | Chaque coup existe aussi dans la liste des coups, et chaque cible dans le choix de la cible, en toutes lettres. Le plateau et la liste sont synchronisés |
| **Le temps doit rester maîtrisable** | Les notifications d'erreur restent affichées (critère 2.2.1) ; la lecture automatique du rejeu a un bouton Pause (critère 2.2.2) |
| **Pas de surprise** | La liste des coups commence par le coup que le serveur jouerait si le minuteur expirait |

**Ce que l'inventaire a corrigé.**
- Le bloc `.nyx-timer` de nyx-sass et le composant `Countdown` de nyx-js (qui produisait `.nyx-countdown`) portaient deux noms pour la même chose. Les deux s'appellent désormais `countdown`.
- Il manquait deux briques génériques, ajoutées : le **groupe de choix** (valeur du *Dé Pipé*, motif d'un signalement, avatar) et le **bandeau** (« Connexion perdue » de la synchronisation).

**Choix déduits** : les décisions D1 à D8 du § 6 du document, **validées le 23/12/2026**. La principale est D3 : les 5 composants à comportement vont dans nyx-js plutôt que dans l'application. Le ticket S2-10 (#47) a été complété en conséquence.

### 3.12 Les maquettes basse fidélité

> Document : [docs/maquettes/maquettes-basse-fidelite.md](docs/maquettes/maquettes-basse-fidelite.md) (ticket S0-19). Images : [docs/maquettes/basse-fidelite/](docs/maquettes/basse-fidelite/).

**Basse fidélité, c'est quoi ?** Un plan de chaque écran en niveaux de gris, des boîtes et des vrais textes, sans couleur ni icône définitive. On y décide **où est quoi, dans quel ordre, et comment on s'y déplace au clavier**. La haute fidélité (S1-15) habillera ces plans avec la charte.

**Ce qui a été produit.** 16 maquettes : 8 écrans (connexion, salon, salle d'attente, partie, fin de partie, profil, classement, rejeu), chacun pour ordinateur (1280 de large) et pour mobile (360 de large). Le ticket demandait 6 écrans ; le rejeu et le classement ont été ajoutés parce que le sujet les exige.

**Pourquoi un script et pas Figma ?** Les maquettes sont des fichiers SVG fabriqués par [scripts/maquettes-basse-fidelite.mjs](scripts/maquettes-basse-fidelite.mjs). Le script décrit chaque écran avec quelques fonctions : `btn` (bouton), `field` (champ), `block` (zone), `board` (plateau), `tab` (pastille d'ordre de tabulation), `tag` (code du composant)… Avantages :
- on régénère tout d'une commande (`node scripts/maquettes-basse-fidelite.mjs`) ;
- Git montre exactement ce qui a changé d'une version à l'autre ;
- toutes les maquettes partagent le même gabarit, sans copier-coller ;
- le plateau est dessiné à partir de la **vraie numérotation des cases** des règles (§ 2.1). Le script vérifie qu'il y en a bien 52.

Chaque SVG a un `<title>` et une `<desc>` : même une image de documentation reste lisible au lecteur d'écran.

**Les annotations à savoir lire.**
- **Pastille magenta numérotée** : l'ordre dans lequel la touche Tab parcourt l'écran.
- **Code bleu** (G1, L7…) : le composant de l'inventaire utilisé. C'est la preuve que les maquettes n'inventent pas de brique.
- **Pointillés** : un état qui n'apparaît que sous condition (erreur, connexion perdue, fenêtre ouverte, phase suivante).

**Les idées d'accessibilité à savoir expliquer.**

| Idée | Où on la voit |
|---|---|
| **Lien d'évitement** (critère 2.4.1) : premier arrêt de Tab, visible seulement quand il a le focus | Toutes les pages. En partie, il mène directement aux actions du tour : pas besoin de traverser l'en-tête, le journal et le plateau |
| **L'ordre de Tab suit l'ordre visuel** (critère 2.4.3) | Mobile et ordinateur ont le **même ordre dans le HTML** : la version mobile empile simplement les colonnes. Un seul ordre à tester |
| **Un seul arrêt pour un composant composite** | Le plateau (225 cases) compte pour un arrêt ; on s'y déplace aux flèches. Pareil pour les onglets et le groupe de choix |
| **Le focus ne se perd jamais** | Après un coup, il reste sur le plateau ; après une carte jouée, il revient à la main ; une fenêtre de confirmation s'ouvre sur le bouton le moins dangereux (« Rester », « Annuler ») |
| **Un bouton désactivé explique pourquoi** | « Lancer la partie » reste atteignable et dit « Il faut au moins 3 joueurs prêts (2 pour l'instant) » |
| **Le tableau défile seul sur mobile** | Le classement final et le classement général défilent horizontalement dans une zone nommée, sans faire défiler toute la page (critère 1.4.10) |

**L'écran de partie, en détail.** Trois colonnes sur ordinateur, lues de gauche à droite :
1. les joueurs et le journal ;
2. le bandeau jour / nuit et le plateau ;
3. tout ce qui sert à jouer, dans l'ordre d'un tour : actions et minuteur, dé, main, coups possibles, puis la discussion repliée.

Sur mobile, des onglets séparent « Partie », « Discussion » et « Journal ». Le plateau y garde des cases de 1.5rem : 15 cases × 24 px = 360 px, la largeur exacte de l'écran.

**Ce que les maquettes ont corrigé.** La matrice de l'inventaire prévoyait la liste des joueurs (L5) sur l'écran de fin. Le classement final contient déjà ces informations, donc la case a été vidée. En dessinant le salon, j'ai d'abord oublié les invitations à une revanche. Le contrat d'API les prévoit pourtant (`GET /api/me/invitations`) : elles ont été ajoutées au salon et à l'écran de fin.

**Choix déduits, validés le 23/12/2026** : les décisions M1 à M8 du § 5 du document (16 maquettes au lieu de 12, lien d'évitement, en-tête réduit en partie, disposition de la partie, même ordre du HTML, script plutôt que Figma, niveaux de gris, annonces groupées dans le salon).

### 3.13 La stratégie de tests

> Documents : [docs/qualite/strategie-tests.md](docs/qualite/strategie-tests.md), [docs/qualite/cahier-de-tests.md](docs/qualite/cahier-de-tests.md) et [docs/qualite/suivi-anomalies.md](docs/qualite/suivi-anomalies.md) (ticket S0-20).

**À quoi sert une stratégie de tests ?** Elle répond, avant d'écrire une ligne de code, à quatre questions : **quoi** tester, **comment** (avec quel outil, à la main ou automatiquement), **quand** et **à quel moment on s'arrête**. Sans elle, on teste ce qui est facile, pas ce qui est risqué.

**La pyramide des tests.** Beaucoup de petits tests rapides à la base, peu de tests longs au sommet :
- **en bas**, les contrôles statiques (PHPStan, recherche de mots interdits, contrastes) et les tests **unitaires** PHP et JS : des milliers de vérifications en quelques secondes, à chaque PR ;
- **au milieu**, les **cas de règles** (passés en PHP **et** en JS sur le même fichier, pour que l'aperçu du client ne diverge jamais du serveur) et les tests d'**intégration** (une requête traverse toute la pile jusqu'à PostgreSQL) ;
- **en haut**, les tests **manuels** : accessibilité réelle (clavier, NVDA), parcours de **recette** complets, scénarios **n8n**. Ils coûtent cher, donc on les passe à la fin de chaque sprint, pas à chaque commit.

**Les 12 types et leur préfixe.** `STAT-` (statique), `PHP-`, `JS-`, `RULE-`, `INT-` (intégration), `SYNC-`, `CONC-` (concurrence), `SEC-`, `A11Y-`, `PERF-`, `REC-` (recette) et `REC-NC-` (recette no code). Un identifiant complet ressemble à `PHP-ROUT-01` : type, module, numéro. On ne réutilise **jamais** un numéro, pour qu'un lien vers un cas reste juste.

**La traçabilité, l'idée la plus importante.** Deux tableaux relient tout :
- chaque **user story** (US-01 à US-24) → les types de tests et les cas qui la prouvent ;
- chaque **risque** (R01 à R20) → au moins un type de test. C'est la vérification du ticket.

On ne mesure pas la **couverture de code** (le pourcentage de lignes exécutées, ADR 008) : on mesure la **couverture des exigences**. À la fin, chaque ligne de ces deux tableaux doit avoir au moins un cas réussi. C'est plus parlant pour un jury : « cette exigence est prouvée par ces cas ».

**Trois techniques à savoir expliquer.**

| Technique | Ce que c'est | Pourquoi |
|---|---|---|
| **Test dans le processus** | Le test fabrique une requête et appelle directement `Kernel::handle()`, sans serveur web | Toute la pile est testée (middlewares, contrôleur, base), mais vite et sans réseau |
| **Transaction annulée** | Chaque test tourne dans une transaction annulée à la fin (`ROLLBACK`) | La base `ludo_test` revient propre : les tests ne se gênent pas entre eux |
| **Temps et hasard injectés** | Le test fournit l'horloge (`FrozenClock`) et la suite des dés | Un test donne toujours le même résultat. Un test qui échoue « parfois » ne prouve rien |

Exception : les tests de **concurrence** passent par de vraies requêtes HTTP lancées en parallèle (`curl`), car deux transactions réellement simultanées ne se simulent pas dans un seul processus PHP.

**Le gabarit unique.** Tous les cas, automatisés ou manuels, ont les mêmes champs : identifiant, objectif, exigence, préconditions, étapes, données, résultat attendu, résultat obtenu, statut, date, testeur. Pour un cas automatisé, le code du test fait foi et la fiche reste courte. Le gabarit donne trois exemples : une règle (`RULE-T1-01`), une requête rejouée (`INT-X17-01`) et un tour complet au clavier (`A11Y-GAME-01`).

**Le protocole d'anomalies.** Une anomalie, c'est un résultat obtenu différent du résultat attendu (une fonction pas encore faite n'en est pas une). Trois gravités, chacune avec un délai :
- **bloquante** (on ne peut plus jouer, faille, perte de données, inaccessible au clavier) : corrigée **avant tout le reste** ;
- **majeure** (fonction dégradée avec contournement) : dans le sprint ;
- **mineure** (confort) : au backlog.

Le cycle : issue « Anomalie » → reproduire → **écrire d'abord le test qui échoue** → corriger sur une branche `fix/` → rejouer la suite → statut « Vérifiée » dans le registre. Le test écrit avant la correction empêche l'anomalie de revenir sans qu'on le voie.

**Quand s'arrête-t-on ?** Une PR ne fusionne qu'avec la CI verte. Un sprint se termine avec **0 anomalie bloquante** ouverte. La version livrée n'a **ni bloquante ni majeure** ouverte.

**Un alignement fait au passage.** Le backlog nommait certains cas `GAME-RULE-01` et `GAME-CONC-01`, l'ADR 008 donnait `RULE-T5-02` et `PHP-ROUTER-01`. La stratégie garde les modules abrégés du backlog (`PHP-ROUT`, déjà dans les issues du Sprint 1) et le préfixe `RULE-` de l'ADR. Les tickets S2-07 et S2-08 ont été corrigés.

**Choix déduits, validés le 23/12/2026** : les décisions Q-1 à Q-8 du § 12 du document (tests d'intégration dans le processus, concurrence par `curl`, format des identifiants, gravités et délais, critères de sortie, NVDA + Firefox, risques de projet vérifiés par le pilotage, objectifs au-dessus du minimum).

### 3.14 Le dossier J3, les blocs réutilisables et le Go / No-Go

> Documents : [docs/conception/README.md](docs/conception/README.md) (sommaire du dossier, blocs réutilisables, ajout sans refonte) et [docs/pilotage/revues/sprint-0.md](docs/pilotage/revues/sprint-0.md) (revue, rétrospective, décision).

**Pourquoi un sommaire.** En 20 tickets, le Sprint 0 a produit une vingtaine de documents. Le jury lira un **dossier** (A1 à A4), pas une arborescence. Le README de `docs/conception/` donne l'ordre de lecture, dit ce que chaque document établit et à quel ticket il correspond. C'est aussi le plan du futur PDF (S4-11) : il suffira de suivre ce sommaire.

**Ce que veut dire « réutilisable ».** Un bloc l'est s'il sert à **plusieurs endroits du jeu** (le module de règles sert au serveur, à l'aperçu des coups, au rejeu et à l'action automatique) ou s'il servirait **tel quel à une autre application** (le routeur de nyx-php, le `Poller` de nyx-js, le mixin `focus-ring`). La preuve de la seconde propriété n'est pas un discours : c'est la mini-application `apps/todo-demo` (S2-11), qui utilise les frameworks sans une ligne du jeu. Et la règle d'or, vérifiée par un `grep`, garantit que rien du jeu ne se glisse dans les frameworks.

**« Ajout sans refonte », montré par des exemples.** La compétence A2.1.C3 demande de montrer qu'une fonctionnalité s'ajoute sans tout casser. Le dossier prend quatre ajouts plausibles et dit, pour chacun, **ce qui change et ce qui ne change pas** :

| Ajout | Ce qui change | Pourquoi le reste tient |
|---|---|---|
| Une carte | Une ligne en base, une valeur d'énumération, un effet dans les règles, des cas de test | Le composant `Hand` lit le **type de cible** dans les données, pas le nom de la carte |
| Un événement vers n8n | Un écouteur de plus | Patron *Observer* : le code métier ne sait pas qui l'écoute ; signature, journal et tentatives existent déjà |
| Un écran | Une route, une opération, un composant | Il assemble des composants génériques déjà accessibles |
| Un thème | Une map de 24 rôles | Les composants n'utilisent que des rôles, jamais une couleur en dur |

Le dossier dit aussi ce qui **demanderait** une refonte : 6 joueurs (le plateau a 4 bras), WebSocket (un serveur de connexions persistantes), des tours simultanés (angle B). Reconnaître une limite montre qu'on comprend son architecture.

**La revue du Sprint 0.** Elle suit le format prévu par SPRINTS.md : objectif et résultat, tickets, démonstration, campagne, anomalies, rétrospective. Deux particularités :
- **La démonstration** : il n'y a pas encore de logiciel. On montre donc le **trajet d'une action** à travers les documents (règle → état → API → transaction → rendu → écran → test). C'est aussi un bon exercice pour l'oral.
- **La campagne de vérification** : sans code, on teste la **cohérence du dossier** avec les contrôles qui iront dans la CI. Ils ont tous été relancés : règle d'or (0 ligne), liens et ancres (0 cassé), 28 diagrammes Mermaid valides, contrat OpenAPI valide, 110 contrastes sans échec.

**Un défaut trouvé par la revue.** Le backlog gardait 13 identifiants de cas en `GAME-*` (`GAME-CARD-01`…), et la stratégie écrivait `INT-X01` quand le cahier écrivait `INT-X17-01`. Tout a été aligné sur la stratégie : `RULE-CARD-01`, `INT-X1-01`, etc., dans `backlog.json` et les 13 issues. C'est exactement le rôle d'une revue : trouver ce qui a dérivé entre des documents écrits à des jours différents. L'action A3 de la rétrospective propose d'empêcher la rechute par un contrôle automatique dans la CI.

**Go / No-Go.** Le jalon J3 décide si l'on passe au code. Tous les critères sont remplis **sauf un** : la réponse de l'équipe pédagogique sur le solo, le calendrier et le choix du jeu (S0-01, risque R18). Le raisonnement :
- le Sprint 1 ne construit que les **frameworks**, qui ne connaissent pas le jeu ; une réponse négative sur le jeu n'annulerait donc aucun de ses tickets ;
- le code du jeu commence au Sprint 2 (31/12) : c'est là que la réponse devient nécessaire.

D'où la décision : **Go, avec une réserve** (réponse archivée avant le 31/12, sinon relance et Sprint 2 commencé par les tickets indépendants des règles ; en cas de refus, plan B de R18). Une réserve datée vaut mieux qu'un faux « tout est vert » : le jury voit que le risque est suivi.

**La rétrospective.** Trois actions concrètes, chacune avec une échéance et une vérification : envoyer S0-01 (A1), noter le temps passé pour mesurer la vélocité (A2), contrôler les identifiants de cas dans la CI (A3). Une action sans vérification n'est qu'un vœu.

**Choix déduits, à faire valider** : la décision **Go avec réserve** et ses conditions ; le renommage des identifiants `GAME-*` (même logique que Q-3) ; le report de S0-01 au Sprint 1 (déjà fait dans le tableau).

---

## 4. Architecture globale

### 4.1 Le dépôt (monorepo)

```
frameworks/nyx-php    ← générique : ne connaît pas le jeu
frameworks/nyx-js     ← générique
frameworks/nyx-sass   ← générique
apps/ludo/api         ← le jeu côté serveur, utilise nyx-php
apps/ludo/web         ← le jeu côté navigateur, utilise nyx-js + nyx-sass
apps/todo-demo        ← preuve que les frameworks sont génériques
nocode/               ← exports des scénarios n8n
docs/                 ← tout le dossier
```

Un seul dépôt, mais des dossiers strictement séparés : c'est exactement ce que le sujet demande (Q2), et chaque framework a son propre CHANGELOG et ses propres tags (`php-v0.1.0`, `js-v0.1.0`…).

### 4.2 Les services qui tournent (Docker Compose)

```
 Navigateur ──HTTP──▶ nginx :8080 ──┬── fichiers statiques (HTML, JS, CSS compilé, nyx-js)
                                    └── /api/* ──▶ php-fpm (apps/ludo/api/public/index.php)
                                                     │
                                                     ├──▶ PostgreSQL (données)
                                                     ├──▶ API Claude (modération IA)
                                                     └──▶ n8n (webhooks signés) ──▶ routes /admin de l'API
 scheduler (même image que php) ── bin/nyx timers:tick toutes les 15 s ──▶ PostgreSQL
```

- **nginx** sert le front et transmet `/api` à PHP. Le front et l'API sont sur la même origine → moins de soucis de CORS (on implémente quand même CORS, c'est demandé).
- **php-fpm** exécute PHP. Chaque requête HTTP = un script qui démarre, répond, et meurt : PHP ne garde rien en mémoire entre deux requêtes. **Tout l'état du jeu est donc en base de données.**
- **PostgreSQL** : la source de vérité.
- **n8n** : la plateforme no code, dans le même Docker Compose (gratuit, auto-hébergé).
- **sass** : un conteneur qui compile le SASS en CSS (le seul outil de build autorisé).
- **scheduler** : une boucle shell qui lance les commandes planifiées (minuteur, salles abandonnées, purge RGPD). Détail au § 4.8.

### 4.3 Le trajet d'une action de jeu (à savoir raconter)

1. Le joueur appuie sur Entrée sur un pion surligné (aperçu calculé **localement**).
2. nyx-js envoie `POST /api/games/42/actions` avec `{type: "move", expectedVersion: 17, character: "knight"}` et l'en-tête `Idempotency-Key` (un UUID par intention).
3. nginx → php-fpm → `index.php` (point d'entrée unique) → Kernel → middlewares globaux (CORS, barrière d'erreurs, corps JSON) → Router → middlewares de la route (auth, limite de débit) → `GameActionController`, créé par le conteneur.
4. Le contrôleur valide le **format** puis appelle `GameCommandHandler` : **transaction**, **verrou** de la partie (`SELECT … FOR UPDATE`), clé déjà vue ?, minuteur expiré ?, version (17 = version actuelle ?), son tour et coup légal (**moteur de règles**), écriture des événements dans `moves`, version 18, `COMMIT`.
5. Après le `COMMIT` seulement (`afterCommit`), les événements sont diffusés. Si la partie est finie, le webhook `game.finished` part en **tâche différée**, une fois la réponse envoyée.
6. Réponse JSON avec le nouvel état. Les autres joueurs le récupèrent à leur prochaine interrogation (`GET /state?since=17` → reçoivent la version 18).
7. nyx-js met à jour l'état → nouveau DOM virtuel → diff → **seuls les nœuds modifiés** changent → annonce ARIA : « Bechir déplace son Chevalier de 4 cases ».

### 4.4 L'architecture de nyx-php

> Document : [docs/architecture/nyx-php.md](docs/architecture/nyx-php.md) (ticket S0-12).

**À quoi sert ce document ?** Le sujet demande de **concevoir** le framework avant de l'écrire. Le document fixe trois choses :
- le **cycle de vie** d'une requête (par où elle passe, qui peut l'arrêter) ;
- les **classes** et leurs liens (diagrammes de classes UML) ;
- les **patrons de conception** utilisés.

Au Sprint 1, on code en suivant ce plan.

**Le cycle d'une requête, à savoir raconter.**
1. **nginx** envoie la requête à **`index.php`**. C'est la seule porte d'entrée : le patron *Front Controller*.
2. `index.php` en fait un objet `Request` et le donne au **Kernel**.
3. Le Kernel fait traverser les **middlewares globaux** : CORS, **barrière d'erreurs**, lecture du corps JSON.
4. Le **routeur** trouve la route. Sinon : 404 si le chemin est inconnu, 405 si la méthode ne va pas.
5. Viennent ensuite les **middlewares de la route** (authentification, limite de débit, ETag).
6. Le **conteneur** crée le contrôleur et toutes ses dépendances.
7. Le contrôleur répond, et la réponse JSON repart.
8. **Après** l'envoi, `terminate()` libère le navigateur puis exécute les tâches lentes (webhooks, IA). Le joueur n'attend jamais n8n ni l'IA.

**Pourquoi une « barrière d'erreurs » en middleware**, et pas seulement un `try/catch` dans le Kernel ?
- Si une exception remontait jusqu'au Kernel, elle sauterait le middleware CORS. La réponse d'erreur n'aurait alors pas ses en-têtes CORS, et le navigateur la bloquerait.
- En plaçant la barrière **juste après** CORS, toute erreur devient une réponse JSON **avant** de repasser par CORS. Le Kernel garde quand même un `try/catch` de dernier recours.

**Lire un diagramme de classes (UML).**
- Chaque boîte est une classe, avec ses attributs puis ses méthodes. `+` veut dire public, `-` privé, `#` protégé, et `$` marque une méthode statique.
- `<<interface>>` est un contrat sans code. `<<abstract>>` est une classe incomplète, à hériter. `<<trait>>` est un morceau de code réutilisable.
- Pour les flèches :
  - flèche pleine à triangle (`--|>`) : **hérite de** ;
  - pointillés à triangle (`..|>`) : **implémente** ;
  - flèche simple : **utilise** ou **possède**.
- Les 6 diagrammes contiennent 88 éléments (15 exigés), et **aucun** ne parle du jeu (vérifié par script).

**Les patrons, avec une phrase chacun pour l'oral** :

| Patron | En une phrase |
|---|---|
| *Front Controller* | Une seule porte d'entrée |
| *Chain of Responsibility* | Les middlewares, chacun peut laisser passer ou arrêter |
| *Strategy* | Les 10 règles de validation sont interchangeables derrière une même interface |
| *Factory* | `Request::fromGlobals()` construit l'objet à notre place |
| *Singleton* | Une seule `Config` et une seule connexion par requête |
| *Observer* | Le répartiteur d'événements : on ajoute un webhook sans toucher au jeu |
| *Repository* | Le SQL est caché derrière `findBy()` |
| *Template Method* | `Repository` et `TestCase` : un squelette commun, on ne remplit que les trous |
| *Builder* | Le constructeur de requêtes construit le SQL pas à pas |
| *Adapter* | cURL et PDO cachés derrière des interfaces simples |
| *Injection de dépendances* | Le conteneur fournit les objets dont une classe a besoin |

**Un point subtil à savoir défendre : le Singleton.** Le Singleton classique est une méthode statique `Config::getInstance()`. Il pose un problème : c'est un état **global**, qu'on ne peut pas remplacer dans un test. Ici, c'est le **conteneur** qui garantit l'instance unique (`singleton(Config::class)`). On garde l'avantage (une seule instance), sans l'inconvénient (un test peut injecter sa propre `Config`).

**Comment le framework reste ignorant du jeu.**
- Il définit des **interfaces** que le jeu implémente. Exemple : `TokenVerifierInterface`. Le framework sait qu'il faut vérifier un jeton, mais c'est le jeu qui sait que les jetons sont dans `auth_tokens`.
- Il ne produit que **10 codes d'erreur génériques** (`VALIDATION_FAILED`, `RATE_LIMITED`…). Les 29 codes métier (`NOT_YOUR_TURN`…) sont levés par l'application avec `HttpException`.
- Une erreur PostgreSQL de délai de verrou devient une `LockTimeoutException` générique. C'est le jeu qui la traduit en `GAME_BUSY`.

**Deux ajouts au registre RGPD à cause du framework.**
- La limite de débit enregistre une **empreinte HMAC** de l'adresse IP (avec le secret `APP_SECRET`), jamais l'IP elle-même. Pourquoi pas un simple SHA-256 ? Il n'existe qu'environ 4 milliards d'adresses IPv4 : on retrouverait l'IP en les essayant toutes. Avec un secret, c'est impossible.
- Ces lignes sont effacées au bout de 2 minutes. C'est le traitement **T8** du registre.

### 4.5 L'architecture de nyx-js

> Document : [docs/architecture/nyx-js.md](docs/architecture/nyx-js.md) (ticket S0-13).

**Le cycle de rendu en une phrase** : un événement change un état, le composant redessine un **DOM virtuel**, `diff` calcule les différences, puis `patch` modifie **seulement** ces nœuds du vrai DOM. Trois détails à connaître :
- **Rendu groupé.** Dix `setState` dans le même clic donnent **un seul** rendu, programmé avec `queueMicrotask`. Une microtâche s'exécute juste après le code en cours, avant que le navigateur redessine l'écran.
- **Du parent vers l'enfant.** Un enfant déjà redessiné par son parent n'est pas redessiné une deuxième fois.
- **`diff` est une fonction pure.** Elle ne touche pas au DOM : elle renvoie une liste d'opérations (`create`, `remove`, `move`…). On peut donc la tester avec `node --test`, sans navigateur et sans bibliothèque. Seul `patch` a besoin du DOM.

**Le diff par clé, et la plus longue sous-suite croissante.** On compare d'abord les enfants **par clé** (l'identifiant de la donnée). Une `Map` des anciennes clés retrouve chaque ancien enfant en temps constant. Reste à savoir **qui déplacer**. On écrit, dans le nouvel ordre, les anciennes positions des enfants retrouvés.

Exemple : `A B C D` devient `D A B C`. Les anciennes positions, dans le nouvel ordre, sont `[3, 0, 1, 2]`.
- La plus longue suite **croissante** est `0 1 2` : `A`, `B` et `C` sont déjà dans le bon ordre entre eux, donc ils ne bougent pas.
- Seul `D` est déplacé : **une seule opération**, au lieu de quatre.

C'est la méthode de Vue 3. Elle garantit le **minimum de déplacements**, donc des nœuds conservés, et donc **le focus conservé**. Pour un joueur au clavier, c'est essentiel.

**Pourquoi une clé et pas l'index ?** Insérer `X` au milieu de `A B C` sans clé décale tout : `B` reçoit le contenu de `X`, `C` celui de `B`… Le nœud qui avait le focus affiche soudain autre chose. Avec une clé, seul `X` est créé.

**Les trois niveaux d'état :**

| Niveau | Contenu | Qui l'écrit |
|---|---|---|
| **Données du serveur**, dans le store | Salon, état de la partie, chat | Seulement les réponses de l'API |
| **État global du client** | Session, thème | L'utilisateur |
| **État local d'un composant** | Pion sélectionné, champ en cours de saisie, « envoi en cours » | Le composant lui-même |

Tout le reste (aperçu des coups, « est-ce mon tour ? ») est **dérivé** par des sélecteurs. C'est recalculé, jamais stocké : une donnée stockée deux fois finit par se contredire.

**Deux règles qui évitent des bugs subtils :**
- **Pas de mise à jour optimiste pour le jeu.** Le serveur est l'arbitre. On envoie l'intention, on désactive le bouton, puis on affiche **la réponse du serveur**.
- **La version ne recule jamais.** Une réponse d'interrogation lente (version 17) peut arriver **après** la réponse à mon coup (version 18). Le store ignore toute version inférieure ou égale à celle qu'il connaît. Sans cette règle, mon pion reculerait à l'écran.

**Annonces « sans rafale ».** Pendant un même coup, plusieurs choses arrivent : le lancer, le déplacement, la capture. Le module `Announcer` les regroupe sur 500 ms en **une seule phrase**, puis attend au moins 1,5 s avant l'annonce suivante. Sinon, NVDA couperait chaque phrase par la suivante. Pour savoir **quoi** annoncer, le contrat d'API a reçu un champ `recentEvents` : les 20 derniers événements publics. Sans lui, impossible de savoir qu'une carte a été jouée.

**Focus.** Plusieurs mécanismes se complètent :
- le diff conserve le nœud qui a le focus ;
- si ce nœud disparaît, le focus va à un repli déclaré, jamais à `<body>` ;
- à chaque changement de page, le focus va au `h1` ;
- les fenêtres modales piègent le focus, puis le rendent au bouton d'ouverture ;
- dans le plateau, c'est le *roving tabindex* : une seule case est atteignable avec `Tab`, les flèches font le reste.

**Point tranché le 27/12/2026** : le support du `type_checker` « version 3 » du cours n'est pas disponible ; l'API proposée (`T.string`, `T.shape({...})`…) a été gardée et livrée en S1-13 (§ 4.20).

### 4.6 L'architecture de nyx-sass

> Document : [docs/architecture/nyx-sass.md](docs/architecture/nyx-sass.md) (ticket S0-14). Script : [scripts/contraste-tokens.mjs](scripts/contraste-tokens.mjs).

**Les sept couches ITCSS, dans l'ordre.** Chaque dossier de `src/` est une couche, de la plus générale à la plus ciblée :

| Couche | Contenu | Produit du CSS ? |
|---|---|---|
| `settings` | les tokens (valeurs) | non |
| `tools` | fonctions et mixins | non |
| `generic` | `:root { --nyx-… }`, reset, coupure des animations | oui |
| `elements` | balises nues (`body`, `h1`, `a`) | oui |
| `objects` | mise en page sans décor (`.nyx-o-stack`, `.nyx-o-grid`) | oui |
| `components` | les 14 composants (`.nyx-button`…) | oui |
| `utilities` | classes à usage unique (`.nyx-u-mt-4`) | oui |

Une règle placée plus bas l'emporte parce qu'elle arrive **plus tard** dans le fichier, pas parce que son sélecteur est plus lourd. On n'a donc jamais besoin de surenchérir (`div.a .b .c`) ni d'abuser de `!important` (réservé aux utilitaires).

**Deux étages de couleurs.**
1. La **palette** : des couleurs brutes, nommées par teinte et luminosité (`n900` = neutre très sombre, `p600` = primaire moyen). Elle est privée.
2. Les **tokens sémantiques** : nommés par **rôle** (`text`, `surface`, `danger`). Chaque thème dit quelle couleur de la palette joue quel rôle.

Les composants ne connaissent **que les rôles**. Le thème sombre ne change donc aucun composant : il change seulement l'association rôle → couleur. Le joueur bascule de thème **sans recharger ni recompiler**, parce que `nyx.color(text)` produit `var(--nyx-color-text)` et pas la couleur elle-même.

**Le thème suit trois règles**, dans cet ordre de priorité :
1. le choix du joueur (`<html data-nyx-theme="dark">`, gardé dans `localStorage`) ;
2. sinon, la préférence du système (`prefers-color-scheme`) ;
3. sinon, le clair.

Le sélecteur `:root:not([data-nyx-theme='light'])` garantit qu'un joueur qui a choisi le clair ne bascule pas tout seul le soir quand son système passe en sombre.

**Pourquoi `rem` partout.** Si le joueur règle une taille de texte plus grande dans son navigateur, tout ce qui est en `rem` grandit avec : texte, marges, boutons. Un `px` resterait figé et le texte finirait par déborder (critère RGAA 10.4 : texte agrandi à 200 % sans perte). La fonction `nyx.rem(120)` convertit une valeur de maquette (`7.5rem`) et **refuse** `nyx.rem(120px)` : le mot `px` n'apparaît ainsi jamais dans le code, et un simple `grep` le vérifie. Ce qui n'est pas une longueur garde son unité : `%`, `fr`, `vh`, durées en `ms`, interlignes sans unité.

**Les contrastes sont calculés, pas estimés.** Le script `scripts/contraste-tokens.mjs` applique la formule WCAG (luminance relative de chaque couleur, puis `(L1 + 0,05) / (L2 + 0,05)`) à 26 couples dans chaque thème. Résultat : 52 couples, **0 échec** ; le plus juste est le vert « succès » sur son fond pâle (4,56:1 pour un minimum de 4,5:1). Le script renvoie un code d'erreur en cas d'échec : la CI pourra le lancer.

**Le thème « nuit » appartient au jeu.** Le framework fournit le mixin `theme()`, applicable à une **partie** de la page. Le jeu l'utilise sur `.ludo-game[data-ludo-cycle='night']`. Le framework ne connaît pas le mot « nuit » : il sait seulement appliquer un thème à une zone.

**Le piège découvert.** La vérification de la règle d'or cherche des morceaux de mots. `.nyx-card` contient `card`, `keyboard` et `dashboard` contiennent `board` : ces noms très courants feraient échouer la CI. Le composant « carte » s'appelle donc `.nyx-tile`.


### 4.7 Les décisions d'architecture (ADR)

> Dossier : [docs/adr/](docs/adr/README.md) (ticket S0-16).

**Qu'est-ce qu'un ADR ?** Une fiche courte par grande décision. Elle contient le **contexte**, au moins **deux options comparées**, la **décision** et ses **conséquences**, bonnes et mauvaises. Le jury ne cherche pas « la bonne réponse » : il vérifie que tu as **comparé**, et que tu connais le prix de ton choix. Un ADR accepté ne se réécrit pas. Si on change d'avis, on écrit un nouvel ADR qui remplace l'ancien : l'histoire du raisonnement reste lisible.

| ADR | Décision en une phrase | Le prix à connaître |
|---|---|---|
| 001 | Diff par clé, puis plus longue sous-suite croissante | Chaque liste doit fournir une clé stable |
| 002 | Interrogation courte avec numéro de version | Des requêtes « pour rien » (des 304 de 200 octets) |
| 003 | Jeton opaque aléatoire, stocké haché, 2 h glissantes | Une lecture en base par requête ; jeton lisible par un script injecté (`localStorage`) |
| 004 | Conteneur qui lit les constructeurs par Reflection | Une liaison manquante ne se voit qu'à l'exécution |
| 005 | ITCSS, tokens en propriétés CSS, `rem` uniquement | Les propriétés CSS ne marchent pas dans `@media` |
| 006 | PostgreSQL, sans ORM, historique + instantané JSON | L'instantané n'est pas contraint par le schéma |
| 007 | n8n auto-hébergé | Licence « fair-code », pas open source au sens strict ; vérification HMAC à monter soi-même |
| 008 | Lanceur de tests maison, `node:test`, cas de règles partagés | Pas de mesure de couverture de code |

**Deux choses apprises en écrivant les ADR.**
- **La grille no code ne départage pas n8n et Node-RED** (72 contre 71 sur 80). L'ADR le dit franchement, puis explique ce qui tranche : des formulaires prêts pour des modérateurs qui ne codent pas, et un éditeur pensé pour le no code. À l'oral, c'est plus convaincant qu'une grille truquée pour faire gagner son favori.
- **Un jeton de 2 h fixes expirerait en pleine partie.** Un joueur connecté depuis 1 h 50 serait renvoyé à l'écran de connexion au milieu d'un tour, et le minuteur jouerait à sa place. D'où l'**expiration glissante** : à chaque requête, s'il reste moins d'une heure, le jeton est prolongé de 2 h, sans jamais dépasser 24 h après sa création. La durée reste limitée, comme l'exige le sujet.

### 4.8 L'environnement Docker en détail (S1-01)

> Fichiers : [compose.yaml](compose.yaml), [docker/](docker/), [scripts/verifier-docker.sh](scripts/verifier-docker.sh). Document : [docs/architecture/docker.md](docs/architecture/docker.md).

**Le vocabulaire, en une phrase chacun.**
- Une **image** est un modèle figé : un système minimal avec un logiciel installé (`php:8.3-fpm-alpine`). Un **conteneur** est une image qui tourne. On peut lancer plusieurs conteneurs de la même image : c'est le cas de `php` et `scheduler`.
- Un **Dockerfile** décrit comment fabriquer une image à partir d'une autre. Le nôtre part de l'image PHP officielle, ajoute l'extension `pdo_pgsql` et copie Composer depuis l'image `composer:2` (`COPY --from=`), sans installer quoi que ce soit d'autre.
- Un **volume** garde des données quand le conteneur est supprimé (`db_data` pour PostgreSQL, `n8n_data` pour n8n). Un **montage** (*bind mount*) partage un dossier de ta machine avec le conteneur : tu modifies un fichier PHP dans VS Code, PHP le voit immédiatement, sans reconstruire l'image.
- Un **réseau** Docker est un réseau privé entre conteneurs. Chaque service y est joignable par son nom : PHP parle à `db:5432`, nginx à `php:9000`.
- Un **healthcheck** est une commande que Docker relance régulièrement pour savoir si le service *fonctionne*, pas seulement s'il *tourne*. PostgreSQL peut être démarré mais pas encore prêt à répondre : `pg_isready` fait la différence.
- **`depends_on` avec `service_healthy`** : nginx attend que PHP soit en bonne santé, qui attend que la base le soit. Sans cela, les premières requêtes échoueraient pendant l'initialisation.

**Le chemin d'une requête.** Le navigateur demande `/api/health`. nginx reconnaît le préfixe `/api` et transmet la requête à PHP-FPM par le protocole **FastCGI**, en lui disant d'exécuter `apps/ludo/api/public/index.php` (le point d'entrée unique). PHP interroge PostgreSQL et répond `{"status":"ok","database":"ok"}`. Pour toute autre adresse, nginx sert un fichier du front. Si le fichier n'existe pas et ne ressemble pas à un fichier (`/games/42`), il renvoie `index.html` : le routeur de nyx-js lira l'adresse et affichera le bon écran. C'est indispensable avec l'API History, sinon un rechargement de page donnerait une 404.

**Les cinq choix à savoir défendre.**
1. **Deux réseaux.** `app` relie nginx, PHP, le planificateur et la base ; `automation` relie nginx, PHP, le planificateur et n8n. n8n n'est pas sur `app` : il ne peut même pas résoudre le nom `db`. La règle du sujet (« le no code passe par l'API ») n'est plus une promesse, c'est une impossibilité technique, et le script de vérification le prouve.
2. **Moindre privilège.** n8n ne reçoit que ses propres variables, pas le mot de passe de la base ni la clé d'IA. nginx ne voit que le front, en lecture seule. La base n'a aucun port ouvert sur ta machine. Les ports du jeu et de n8n ne sont ouverts que sur `127.0.0.1` : un voisin sur le Wi-Fi de l'école ne peut pas s'y connecter.
3. **Des versions fixées.** `n8nio/n8n:2.50.20`, pas `latest`. Le 1er décembre 2026, n8n a fait pointer `latest` vers la version 3 : un projet qui utilisait `latest` a changé de version majeure sans le décider. La 2.x est maintenue jusqu'au 1er décembre 2027 au moins, bien après la soutenance. La 3.x, sortie trois semaines plus tôt, attendra le rendu.
4. **Dart Sass vérifié par empreinte.** Il n'existe pas d'image officielle de Dart Sass. Le Dockerfile télécharge l'archive officielle sur GitHub, puis compare son **empreinte SHA-256** à la valeur publiée. Si l'archive a été modifiée, même d'un octet, la construction s'arrête. C'est une protection contre la compromission de la chaîne d'approvisionnement.
5. **Des en-têtes de sécurité posés par nginx.** La **Content-Security-Policy** (CSP) dit au navigateur : « n'exécute que les scripts venus de ce site, jamais de script écrit dans la page ». Même si un pseudonyme contenait `<script>`, le navigateur refuserait de l'exécuter (risque R09). C'est une deuxième barrière après l'échappement du DOM virtuel. Conséquence à retenir pour S1-09 : le DOM virtuel devra écrire les styles par `element.style`, pas par un attribut `style="…"`, que la CSP bloque.

**Le planificateur.** PHP ne tourne que pendant une requête. Si les quatre joueurs ferment leur onglet, personne ne déclenche plus le minuteur. Le service `scheduler` est une courte boucle shell : `timers:tick` toutes les 15 s, `rooms:expire` toutes les 5 min, `purge` une fois par jour. Trois détails :
- tant que la console `bin/nyx` n'existe pas (S1-08), il attend sans rien faire ;
- une commande en échec n'est signalée qu'une fois, sinon les journaux recevraient une ligne toutes les 15 s ;
- `sleep 15 & wait` au lieu de `sleep 15` : un `sleep` au premier plan bloque le shell, qui ne traite le signal d'arrêt qu'à la fin de l'attente ; avec `wait`, le signal interrompt l'attente aussitôt.

**Les pages d'amorce.** Le critère du ticket (« localhost:8080 et /api répondent ») doit être vérifiable dès aujourd'hui, avant le framework. Trois fichiers provisoires le permettent : une page HTML sans style, une feuille SCSS vide et un `index.php` en PHP brut qui implémente déjà la vraie route `GET /api/health` du contrat, avec le format d'erreur unique (404 `ROUTE_NOT_FOUND`, 405 `METHOD_NOT_ALLOWED`, 503 `SERVICE_UNAVAILABLE` avec `Retry-After`). Le noyau de nyx-php (S1-02) le remplacera en gardant le même comportement.

**Comment c'est vérifié.** `scripts/verifier-docker.sh` fait 25 contrôles (santé des services, en-têtes, codes HTTP, base de tests, isolement de n8n, absence de `.env` dans Git). Il a été lancé sur un **clone neuf** du dépôt, comme le demande le ticket, puis chaque protection a été testée en la faisant échouer : base arrêtée (503), `@import` ajouté (compilation refusée), fausse console (un seul message d'échec). La CI le reprendra au ticket S1-16.

**Un incident pendant la vérification, et la leçon.** Le premier test a utilisé le nom de projet `ludo-verif`, déjà pris par un autre projet Docker de la machine. Docker Compose a remplacé ses conteneurs `db`, `php` et `nginx`. Les données de ce projet n'ont pas été touchées : ses volumes sont restés intacts, car PostgreSQL 16 a refusé de s'initialiser dans un dossier qui contenait déjà des données. Les conteneurs de cet autre projet se recréent avec `docker compose up` dans son dossier. **Leçon** : le nom du projet Compose (`name: ludo`) préfixe tous les conteneurs, volumes et réseaux, et deux projets du même nom partagent tout. Avant de lancer un test, vérifier que le nom est libre (`docker ps -a`, `docker volume ls`).

### 4.9 Le noyau HTTP de nyx-php (S1-02)

> Code : [frameworks/nyx-php/src/](frameworks/nyx-php/src/) (`Http`, `Config`, `Support`, `Testing`), tests : [frameworks/nyx-php/tests/](frameworks/nyx-php/tests/). Document : [nyx-php.md § 10](docs/architecture/nyx-php.md#10-écarts-entre-la-conception-et-le-code).

**Ce que fait le noyau, en une phrase.** Il reçoit chaque requête par une seule porte (`public/index.php`), la confie à un gestionnaire, et garantit qu'il en ressort **toujours** une réponse JSON. Cela vaut même si le code plante, si la configuration est fausse, ou si PHP manque de mémoire.

**Le trajet d'une requête aujourd'hui.**
```php
$logger = new StreamLogger(new SystemClock());
(new ErrorGuard($logger))->register();                 // 1. le filet, avant tout le reste
$config = Config::fromEnvironment(getenv() + $dotEnv); // 2. la configuration typée
$kernel = new Kernel($handler, new JsonExceptionHandler($logger, $debug), new DeferredTaskQueue($logger));
$request = Request::fromGlobals();                     // 3. $_SERVER lu une seule fois
$response = $kernel->handle($request);                 // 4. jamais d'exception qui s'échappe
$response->send();                                     // 5. statut, en-têtes, corps
$kernel->terminate();                                  // 6. client libéré, puis tâches différées
```

**Les quatre idées à savoir expliquer.**
1. **Objets immuables.** `Request` et `Response` ne changent jamais. `withAttribute('itemId', 7)` renvoie une **copie** modifiée (`clone`), et l'original reste intact. Pourquoi ? Dans une chaîne de middlewares (S1-05), si l'un modifiait la requête « en place », les autres verraient un état qu'ils n'attendent pas. Avec une copie, chaque étape voit exactement ce qu'on lui a passé. C'est l'idée de la norme PSR-7, reprise sans l'installer.
2. **Une seule exception pour refuser.** L'application ne fabrique jamais une réponse d'erreur à la main. Elle lève `HttpException::conflict('STALE_VERSION', 'L'état a changé.', ['currentVersion' => 20])`. Le nom de la fabrique (`conflict`) dit l'intention, et donne le statut 409. Un seul endroit, `JsonExceptionHandler`, transforme toutes les exceptions en `{"error": {"code", "message", "details"}}`. Le format ne peut donc pas varier d'une route à l'autre.
3. **Rien ne fuit vers le client.** Une erreur imprévue (bogue, SQL qui échoue) peut contenir un nom de table, un chemin de fichier, une partie de requête. Le client reçoit seulement `INTERNAL_ERROR` et un message générique. Le détail complet (classe, message, fichier, pile) part dans le **journal** du conteneur, en JSON. Exception : sur ton poste, `APP_DEBUG=1` ajoute ce détail dans `details.debug` pour corriger plus vite.
4. **Trois niveaux de protection, du plus fin au plus large.**

| Niveau | Ce qu'il attrape | Comment |
|---|---|---|
| `Kernel::handle()` | Toute exception levée par le contrôleur ou le routeur | `try/catch (\Throwable)` → `JsonExceptionHandler` |
| `ErrorGuard`, gestionnaire d'exceptions | Une exception levée **hors** du noyau, par exemple une configuration invalide au démarrage | `set_exception_handler` |
| `ErrorGuard`, fonction d'arrêt | Une **erreur fatale** (mémoire épuisée, délai dépassé). Ce n'est pas une exception, donc aucun `catch` ne la voit | `register_shutdown_function` + `error_get_last()` |

Deux détails de l'`ErrorGuard` :
- **Les avertissements deviennent des exceptions.** Un simple avertissement de PHP (clé absente dans un tableau…) passe par `set_error_handler`, devient une `ErrorException` et suit le chemin normal : rien n'est ignoré en silence.
- **Une réserve de mémoire.** Après « mémoire épuisée », il ne reste plus de quoi construire la réponse. Le filet garde donc 64 Ko de côté et les libère au début de la fonction d'arrêt.

**La configuration.**
- **Lecture typée.** `Config::int('AUTH_TOKEN_TTL')` renvoie un entier ou s'arrête tout de suite avec le nom de la variable. Sans cela, une chaîne `"72OO"` (avec des O) casserait bien plus loin, sans indice.
- **Priorité.** Les variables réelles du processus (celles que Docker injecte depuis `.env`) passent avant le fichier `.env` lu par PHP. C'est l'opérateur `+` des tableaux : la clé de gauche gagne.
- **Un Singleton sans `static`.** Il n'y a qu'une instance de `Config`, créée par le point d'entrée puis partagée par le conteneur (S1-04). Un test crée simplement la sienne. Avec un `getInstance()` statique, impossible de la remplacer dans un test.

**Les tâches différées.** Un webhook vers n8n ou un appel à l'IA peut prendre plusieurs secondes. Le joueur ne doit pas les attendre. Le code les confie à `DeferredTaskQueue::defer()`, puis le noyau les exécute après la réponse :
- `fastcgi_finish_request()` ferme d'abord la connexion avec le navigateur ;
- ensuite seulement, PHP exécute les tâches ;
- une tâche qui échoue est journalisée, et les suivantes s'exécutent quand même.

**Composer, sans dépendance.**
- `composer.json` (à la racine) ne déclare **aucune** bibliothèque. Il sert uniquement à générer `vendor/autoload.php` : la règle PSR-4 qui dit « la classe `Nyx\Http\Kernel` est dans `frameworks/nyx-php/src/Http/Kernel.php` ».
- `vendor/` n'est pas dans Git. Le conteneur `php` lance donc `composer install` à son premier démarrage (`docker/php/entrypoint.sh`).
- Le planificateur attend que `php` soit prêt, pour éviter deux installations en même temps sur le même dossier.

**Les tests, et pourquoi le lanceur arrive plus tôt que prévu.**
- Le lanceur maison était prévu au ticket S1-08. Or chaque ticket du Sprint 1 exige ses cas de test. Son noyau est donc livré dès maintenant :
  - `TestCase` est la classe de base (patron *Template Method* : `setUp` et `tearDown`) ;
  - `Assertions` fournit `assertSame`, `assertThrows`… ;
  - `TestRunner` trouve les classes `*Test` par la règle PSR-4 et appelle chaque méthode `test…` sur une instance neuve.
- Le commentaire `@case PHP-KER-01` relie chaque test à son identifiant du cahier de tests.
- Un test **sans assertion** compte comme un échec : il ne prouve rien.
- **30 tests, 356 assertions.**

**La contre-épreuve.** Un test qui passe ne prouve rien s'il passerait de toute façon. J'ai donc introduit deux défauts, puis vérifié que les tests les détectaient :
- renvoyer le message de l'exception au client ;
- ne pas effacer la sortie partielle avant le JSON.

Résultat : 3 échecs et un code de sortie 1, comme il le fallait. Une première version de cette contre-épreuve a tourné en boucle : retirer l'appel `ob_end_clean()` laissait une boucle `while` qui ne finissait jamais. Le défaut a été remplacé par un `break`.

**La règle d'or rattrapée.** Mes premiers tests du framework utilisaient des exemples du jeu : `/api/games/42`, `gameId`, `GAME_BUSY`. Le `grep` de la règle d'or l'a signalé avant le commit, et je les ai remplacés par des exemples neutres (`/api/items/42`, `RESOURCE_BUSY`). C'est exactement à cela que sert une vérification automatique.

**Vérifié de bout en bout** sur un clone neuf, avec `APP_DEBUG=0` comme en production :
- le script de vérification (25 contrôles, 0 échec) ;
- une erreur fatale provoquée dans PHP-FPM, et une configuration invalide au démarrage : un 500 JSON générique dans les deux cas ;
- `vendor/` absent : un 503 JSON ;
- base arrêtée : un 503 avec `Retry-After: 5`.

### 4.10 Le routeur de nyx-php (S1-03)

> Code : [frameworks/nyx-php/src/Routing/](frameworks/nyx-php/src/Routing/), routes du jeu : [apps/ludo/api/routes/api.php](apps/ludo/api/routes/api.php), tests : [frameworks/nyx-php/tests/Routing/](frameworks/nyx-php/tests/Routing/). Document : [nyx-php.md § 10.3](docs/architecture/nyx-php.md#103-routeur-s1-03-24).

**Ce que fait le routeur, en une phrase.** Il associe « méthode + chemin » à un contrôleur, convertit les paramètres de l'adresse au bon type, et répond 404 ou 405 quand rien ne convient.

**Déclarer des routes.**
```php
return static function (Router $router): void {
    $router->group('/api', [], static function (Router $r): void {
        $r->get('/health', [HealthController::class, 'show']);
        // plus tard : $r->get('/games/{gameId:int}/state', [GameStateController::class, 'show']);
    });
};
```
- **`group`** partage un préfixe (`/api`) et des middlewares. Les groupes s'imbriquent : `/api` puis `/admin` donne `/api/admin/…`, et les middlewares s'ajoutent du groupe le plus large à la route.
- **`[Classe::class, 'méthode']`** désigne le contrôleur. Le routeur ne crée pas l'objet : c'est `ControllerInvoker`, avec une fonction de résolution. Aujourd'hui c'est une petite fabrique dans `index.php` ; en S1-04, ce sera le conteneur d'injection.

**Comment un chemin devient une expression régulière.** Au moment de la déclaration, `/items/{itemId:int}` est traduit en `#^/items/(?P<itemId>0|[1-9][0-9]{0,18})$#D` :
- `preg_quote` protège les parties fixes ;
- `(?P<itemId>…)` est un **groupe nommé** : `preg_match` rend la valeur sous la clé `itemId` ;
- `^` et `$` imposent le chemin entier, et le drapeau `D` interdit qu'un retour à la ligne final passe.

Puis la valeur est **convertie** : `'42'` devient l'entier `42`. Le contrôleur lit `$request->attribute('itemId')` et reçoit un `int`, jamais une chaîne à vérifier.

**Les quatre types, et pourquoi ces règles.**

| Type | Accepte | Refuse | Pourquoi |
|---|---|---|---|
| `int` | `0`, `42`, jusqu'à `PHP_INT_MAX` | `042`, `-1`, `4e2`, un nombre de 20 chiffres | Une seule écriture par valeur. Un nombre trop grand serait **tronqué** par `(int)` sans rien dire : `filter_var` le détecte, et on répond 404 |
| `alpha` | `AbCd` | `ab1`, `é` | Lettres ASCII seulement |
| `uuid` | `0F8FAD5B-…` | forme incomplète, `z` | Mis en minuscules : la base compare des chaînes |
| `slug` | `regles-v2` | `Regles`, `a--b`, `-a` | Minuscules et tirets simples |

**404 ou 405 ? L'algorithme de `match()`.** Le routeur parcourt les routes dans l'ordre de déclaration :
1. le chemin ne correspond pas → route suivante ;
2. le chemin correspond **et** la méthode aussi → c'est la bonne route, on s'arrête (la première déclarée gagne) ;
3. le chemin correspond mais pas la méthode → on note la méthode.

À la fin : des méthodes notées → **405** avec `Allow: GET, DELETE` ; aucune → **404**. Conséquence voulue : `PUT /api/items/abc` donne 404, car `abc` n'est pas un entier, donc l'adresse n'existe pour aucune méthode.

**Les erreurs de déclaration se voient au démarrage.** Paramètre sans type, type inconnu, route en double, chemin avec une barre finale, contrôleur mal décrit : le routeur lève une exception dès la lecture de `routes/api.php`. Une faute de frappe ne peut donc pas dormir jusqu'à la première requête sur cette route.

**404 et 405 sont des `HttpException`.** `RouteNotFoundException` et `MethodNotAllowedException` héritent de `HttpException` : le noyau les transforme en erreur JSON au format unique, sans code spécial. Un refus 4xx n'est pas journalisé : ce n'est pas une panne.

**Ce qui n'arrive qu'en S1-05.** Le routeur **rassemble** déjà les middlewares (groupes, puis route, sans doublon) et les attache à la requête dans `RouteMatch`. Mais personne ne les exécute encore : c'est le pipeline de S1-05.

**Tests.** 16 tests, cas PHP-ROUT-01 à 06 ; avec ceux du noyau : **46 tests, 491 assertions**. Contre-épreuve : trois défauts introduits (`(int)` à la place de `filter_var`, préfixe non rétabli après un groupe, 404 au lieu de 405), tous détectés.

**Un défaut de S1-02 trouvé en vérifiant.** Sur un clone neuf, `composer install` a pris environ 40 s. Le contrôle de santé de `php` n'en tolérait que 30 (3 essais × 10 s) : `php` passait « unhealthy » et `nginx`, qui l'attend, ne démarrait pas. Correction : `start_period: 120s`, un délai de grâce pendant lequel les échecs ne comptent pas. Le démarrage à froid a été rejoué pour le prouver.

### 4.11 Le conteneur d'injection de nyx-php (S1-04)

> Code : [frameworks/nyx-php/src/Container/](frameworks/nyx-php/src/Container/), câblage du jeu : [apps/ludo/api/config/services.php](apps/ludo/api/config/services.php), tests : [frameworks/nyx-php/tests/Container/](frameworks/nyx-php/tests/Container/). Document : [nyx-php.md § 10.4](docs/architecture/nyx-php.md#104-conteneur-dinjection-s1-04-25).

**Le problème qu'il résout.** `HealthController` a besoin d'une sonde de base, qui a besoin de `Config` et du journal. Sans conteneur, il faut écrire `new HealthController(new PdoDatabaseProbe($config, $logger))` à la main, pour chaque contrôleur ; c'est ce que faisait `index.php` en S1-03. Avec 30 routes, ce câblage deviendrait illisible, et changer une dépendance obligerait à modifier tous ces `new`.

**L'idée : l'injection de dépendances.** Une classe **reçoit** ce dont elle a besoin par son constructeur, elle ne le crée pas. Le conteneur est l'objet qui fait ces `new` à sa place. En test, on lui donne une `FrozenClock` au lieu de l'horloge réelle, et toute la chaîne l'utilise.

**L'autowiring, pas à pas.** `$container->get(HealthController::class)` :
1. `new ReflectionClass(HealthController::class)` lit la classe ; `getConstructor()->getParameters()` donne `DatabaseProbeInterface $database` ;
2. pour ce paramètre, le type est une interface : le conteneur cherche sa liaison (`bind(DatabaseProbeInterface, PdoDatabaseProbe)`) et appelle `get(PdoDatabaseProbe::class)` ;
3. même travail pour `PdoDatabaseProbe` : `Config $config` et `LoggerInterface $logger` sont déjà enregistrés ;
4. `newInstanceArgs([...])` construit chaque objet, du plus profond au contrôleur.

C'est **récursif** : la profondeur n'a pas de limite, et le contrôleur n'a besoin d'aucune ligne de configuration.

**Les quatre façons de déclarer.**

| Méthode | Ce qu'elle dit | Exemple dans le jeu |
|---|---|---|
| `bind(A, B)` | « Quand on demande A, construis B » (objet neuf à chaque fois) | `DatabaseProbeInterface` → `PdoDatabaseProbe` |
| `singleton(A, …)` | Un seul objet, créé à la première demande puis partagé | `ClockInterface` → `SystemClock`, le `Router`, le `Kernel` |
| `factory(A, fn)` | Appelle cette fonction à chaque demande | Pour un constructeur qui attend un scalaire |
| `instance(A, objet)` | Cet objet-là, déjà construit | `Config` et le journal, créés par `index.php` avant le conteneur |

**Quand l'autowiring ne peut pas deviner.** Un paramètre `bool $debug` n'a pas de classe à construire. Le conteneur prend alors sa valeur par défaut ; s'il n'y en a pas, il s'arrête avec un message qui dit quoi faire : « déclarer … avec factory() ». Dans le jeu, `JsonExceptionHandler` reçoit `APP_DEBUG` par une fabrique qui lit `Config`. Le conteneur ne passe **jamais** `null` de lui-même : une erreur muette serait pire qu'une erreur claire.

**La dépendance circulaire.** Si A demande B, qui demande C, qui demande A, une résolution naïve tournerait jusqu'à épuiser la mémoire. Le conteneur garde la **pile** des identifiants en cours de construction. Si on redemande un identifiant déjà dans la pile, il lève `CircularDependencyException` avec la chaîne complète : `CycleA → CycleB → CycleC → CycleA`. La pile est vidée dans un `finally` : après une erreur, le conteneur reste utilisable.

**Un cycle évité dans notre propre câblage.** `Kernel` et `RoutingHandler` attendent tous deux un `RequestHandlerInterface`. Lier cette interface à `RoutingHandler` aurait créé le cycle `RoutingHandler → RequestHandlerInterface → RoutingHandler`. La chaîne du noyau est donc écrite dans une fabrique : c'est exactement le cas que `factory()` et `singleton(…, fn)` servent à régler.

**Le Singleton sans `static`.** `Config`, le journal ou l'horloge n'existent qu'une fois par requête, comme un Singleton classique. Mais c'est le conteneur qui garantit l'unicité, pas un `getInstance()` statique : un test crée son propre conteneur avec ses propres objets, sans état global à nettoyer.

**Tests.** 10 tests, cas PHP-DI-01 à 04 ; au total **56 tests, 562 assertions**. Contre-épreuve : trois défauts (singletons jamais gardés, pile non vidée, valeur par défaut préférée au conteneur), tous détectés.

**Vérifié dans la vraie pile.** Sur un clone neuf, j'ai retiré une ligne de `services.php`. Le client reçoit un 500 générique, et le journal dit exactement quoi corriger : « Paramètre $database de Ludo\Health\HealthController::__construct() : Ludo\Health\DatabaseProbeInterface n'est liée à aucune implémentation : bind() ou singleton() ».

### 4.12 Les middlewares et les événements de nyx-php (S1-05)

> Code : [frameworks/nyx-php/src/Middleware/](frameworks/nyx-php/src/Middleware/), [frameworks/nyx-php/src/Event/](frameworks/nyx-php/src/Event/), migration : [frameworks/nyx-php/migrations/](frameworks/nyx-php/migrations/), tests : [frameworks/nyx-php/tests/Middleware/](frameworks/nyx-php/tests/Middleware/) et [tests/Event/](frameworks/nyx-php/tests/Event/). Document : [nyx-php.md § 10.5](docs/architecture/nyx-php.md#105-middlewares-et-événements-s1-05-26).

**Le problème qu'ils résolvent.** Certaines vérifications reviennent sur beaucoup de routes : lire le corps JSON, vérifier le jeton, compter les requêtes. Les écrire dans chaque contrôleur, ce serait les copier 30 fois et en oublier une. Un middleware les écrit **une fois**, et les routes le déclarent.

**Le pipeline, pas à pas.** Un middleware a une seule méthode : `process(Request $request, RequestHandlerInterface $next): Response`. `$next` est « la suite de la chaîne ». Le `Pipeline` garde la liste et un rang (`position`). Quand on lui donne une requête :
1. il prend le middleware au rang `position` ;
2. il fabrique une **copie de lui-même** avec `position + 1` : c'est le `$next` de ce middleware ;
3. le middleware fait son travail, appelle `$next->handle($request)`, et la copie recommence au rang suivant ;
4. quand il n'y a plus de middleware, la copie appelle le dernier gestionnaire (le routeur, ou le contrôleur).

Les réponses remontent ensuite dans l'ordre inverse : c'est l'image des « couches d'oignon ». Comme le pipeline d'origine ne change jamais, il sert pour toutes les requêtes.

**Les quatre façons de réagir.** Un middleware peut :
- passer la main (avec une requête enrichie : `withAttribute` renvoie une copie) ;
- décorer la réponse qui revient (CORS ajoute ses en-têtes) ;
- répondre seul sans appeler `$next` (pré-vérification CORS, 304) ;
- lever une `HttpException` (401, 415, 429).

**Global ou par route.** Trois middlewares s'appliquent à toutes les requêtes, dans cet ordre : CORS, puis la barrière d'erreurs, puis le corps JSON. Les autres sont déclarés dans `routes/api.php`, par groupe ou par route. Après le routage, `RoutingHandler` demande chacun au **conteneur** (S1-04) et les place dans un second pipeline, devant le contrôleur. C'est ce qui remplit le critère « ordre configurable par groupe de routes » : `group('/api', [AuthMiddleware::class, RateLimitMiddleware::class], …)` donne l'ordre d'exécution.

**Pourquoi la barrière d'erreurs vient après CORS.** Une erreur levée par le contrôleur devient une vraie réponse JSON **dans** la barrière. Cette réponse remonte ensuite par CORS, qui lui ajoute ses en-têtes. Si CORS était après la barrière, un front d'une autre origine autorisée ne pourrait pas lire le message d'erreur.

**Chaque middleware livré.**

| Middleware | Ce qu'il fait | Refus |
|---|---|---|
| `CorsMiddleware` | N'ouvre l'API qu'à l'origine de `APP_URL`. Répond lui-même à la pré-vérification (`OPTIONS` + `Access-Control-Request-Method`) | 403 pour une autre origine |
| `ErrorHandlerMiddleware` | `try { $next } catch (Throwable)` → `JsonExceptionHandler`, le même que le noyau | — |
| `JsonBodyMiddleware` | Pour POST, PUT, PATCH avec un corps : vérifie le type, décode, attache le tableau à la requête | 415, 400 |
| `AuthMiddleware` | Lit `Authorization: Bearer <jeton>`, demande l'identité au vérificateur **de l'application**, l'attache (`identity`) | 401 + `WWW-Authenticate` |
| `RateLimitMiddleware` | Compte les requêtes par identité (ou IP) et par route limitée | 429 + `Retry-After` |
| `ETagMiddleware` | Empreinte de la réponse ; 304 sans corps si le client a déjà la même | — |

**Le framework ne connaît pas les comptes.** `AuthMiddleware` dépend de deux interfaces : `TokenVerifierInterface` (« ce jeton est-il valide ? ») et `IdentityInterface` (« qui est-ce ? »). C'est l'application qui les implémentera avec sa table des jetons (#39). C'est le principe d'inversion des dépendances (le D de SOLID), et la règle d'or reste tenue.

**La fenêtre glissante en base.** PHP ne garde rien d'une requête à l'autre, et nous n'avons pas de Redis : le compteur vit dans la table `nyx_rate_limits`. Chaque passage admis est une ligne (empreinte de la clé, instant en millisecondes). Pour un nouveau passage, dans une transaction :
1. **verrou** : sous PostgreSQL, `pg_advisory_xact_lock` sur la clé. Sans lui, deux requêtes arrivées en même temps pourraient toutes deux compter 119 et passer. Vérifié : 20 requêtes simultanées pour une limite de 10 donnent exactement 10 admises ;
2. **purge** : `DELETE … WHERE hit_at_ms <= maintenant − 60 s`, pour toutes les clés. Rien n'est gardé plus d'une minute (registre RGPD, traitement T8) ;
3. **compte** : `SELECT COUNT(*), MIN(hit_at_ms)` pour la clé. Sous la limite : on insère la ligne. Sinon : refus, avec l'attente jusqu'à la sortie du plus ancien passage.

Pourquoi « glissante » ? Une fenêtre fixe (de 10 h 00 à 10 h 01) laisse passer 120 requêtes à 10 h 00 min 59 s, puis 120 autres à 10 h 01 min 00 s : 240 en deux secondes. La fenêtre glissante regarde toujours **les 60 dernières secondes**.

Pourquoi un HMAC de la clé ? La clé contient l'IP. Un SHA-256 seul se retrouverait en essayant les 4 milliards d'adresses IPv4 ; avec le secret `APP_SECRET`, c'est impossible.

**Le répartiteur d'événements.** Le jeu annoncera « partie terminée » sans savoir qui écoute ; un écouteur enverra le webhook à n8n (S2-12). `listen(Type::class, écouteur, priorité)` inscrit l'écouteur ; `dispatch($event)` l'appelle. Règles :
- la priorité la plus haute passe en premier ; à égalité, l'ordre d'inscription (critère du ticket) ;
- un écouteur d'une interface reçoit tous les événements qui l'implémentent ;
- un écouteur prioritaire peut arrêter la propagation (`StoppableEventInterface`) ;
- un écouteur donné par nom de classe n'est créé par le conteneur qu'au moment où un événement le concerne.

**Tests.** 25 tests, cas PHP-MW-01 à 04 ; au total **81 tests**. Le test du limiteur tourne sur SQLite partout et sur PostgreSQL dans le conteneur ; ailleurs, il est marqué « IGNORÉ » au lieu de réussir à tort. Contre-épreuve : quatre défauts (pas de 429, priorités inversées, borne de la fenêtre, toutes origines autorisées), tous détectés.

**Ce qui attend.** Le limiteur et le vérificateur de jetons ne sont pas encore câblés dans l'application. La table sera créée par `migrate` (S1-08), et les jetons arrivent avec les comptes (#39). `ApiKeyMiddleware`, `HmacSigner` et le client HTTP sont reportés au ticket des webhooks (#49), où ils serviront.

### 4.13 Le composant de validation de nyx-php (S1-06)

> Code : [frameworks/nyx-php/src/Validation/](frameworks/nyx-php/src/Validation/), tests : [frameworks/nyx-php/tests/Validation/](frameworks/nyx-php/tests/Validation/). Document : [nyx-php.md § 10.6](docs/architecture/nyx-php.md#106-validation-s1-06-27).

**Le problème qu'il résout.** Le serveur ne fait jamais confiance au client : un pseudonyme de 2 lettres, un e-mail sans « @ » ou un champ `isAdmin` ajouté à la main doivent être refusés **avant** d'arriver en base. Le registre RGPD (§ 3.8) liste déjà les règles de chaque champ ; le validateur les applique.

**Comment on l'utilise.**
```php
$data = $validator->validate($request->body(), [
    'nickname' => ['required', 'string', 'min_length:3', 'max_length:20', 'pattern:/^[A-Za-z0-9_-]+$/'],
    'email'    => ['required', 'string', 'email', 'max_length:254'],
    'avatar'   => ['in:1,2,3'],
]);
```
Si tout va bien, `$data` contient **seulement** ces champs. Sinon, une `ValidationException` part en 422 :
```json
{"error": {"code": "VALIDATION_FAILED", "message": "Certains champs sont invalides.",
  "details": {"fields":   {"nickname": ["min_length"], "email": ["email"]},
              "messages": {"nickname": ["Au moins 3 caractères."], "email": ["Adresse e-mail invalide."]}}}}
```
`fields` est le format du contrat (le client choisit son message par code) ; `messages` donne directement un texte en français, à afficher sous le champ.

**Le patron Strategy.** Chaque règle est une petite classe qui répond à la même interface : `name()`, `passes($valeur)`, `message()`. Le validateur ne sait pas ce que fait une règle ; il lui demande seulement « cette valeur passe-t-elle ? ». On peut donc ajouter une règle sans toucher au validateur : c'est le O de SOLID (ouvert à l'extension, fermé à la modification).

**Le patron Factory.** On écrit `'min_length:3'` (un texte, facile à lire), et `RuleFactory` le transforme en `new MinLengthRule(3)`. Elle vérifie les paramètres **dès la création** : `min_length:abc` ou `integer_between:6,1` sont refusés avec un message qui nomme la règle. C'est une erreur du développeur, donc un 500, pas un 422.

**Les règles personnalisées.** Critère du ticket : l'application peut enregistrer ses propres règles.
```php
$rules->register('multiple_of', fn (array $params) => new MultipleOfRule((int) $params[0]));
// puis : 'seconds' => ['required', 'multiple_of:15']
```
On peut aussi glisser directement un objet règle dans la liste, pour un usage unique. Une règle fournie (`required`…) ne peut pas être remplacée : elle ne doit pas changer de sens en silence.

**Quatre choix qui comptent.**
1. **Tous les champs d'un coup.** L'utilisateur voit toutes ses erreurs en une fois, au lieu de les corriger une par une.
2. **Une erreur par champ**, la première dans l'ordre déclaré. « Doit être un texte » suffit ; ajouter « au moins 3 caractères » pour un nombre serait du bruit.
3. **Liste blanche.** Un champ non décrit n'est jamais renvoyé : impossible de glisser `isAdmin: true` dans une inscription (affectation de masse).
4. **Aucune transformation.** Retirer les espaces ou mettre en minuscules est le travail de l'application, avant la validation : le validateur dit oui ou non, il ne change rien.

**Un piège évité : compter les caractères.** `strlen('é')` vaut 2 (octets en UTF-8) ; `mb_strlen('é', 'UTF-8')` vaut 1. Un pseudonyme « Zoé » doit faire 3 caractères. La contre-épreuve a montré que le premier test ne le prouvait pas : `éèà` passe dans les deux cas. Le test refuse maintenant `éé` (2 caractères, mais 4 octets).

**Tests.** 8 tests, cas PHP-VAL-01 à 04 ; au total **89 tests**. Vérifié aussi dans la vraie pile, par une route d'essai ajoutée seulement dans un clone jetable.

### 4.14 La couche d'accès aux données de nyx-php (S1-07)

> Code : [frameworks/nyx-php/src/Database/](frameworks/nyx-php/src/Database/), tests : [frameworks/nyx-php/tests/Database/](frameworks/nyx-php/tests/Database/). Document : [nyx-php.md § 10.7](docs/architecture/nyx-php.md#107-accès-aux-données-s1-07-28).

**Le problème qu'elle résout.** Le jeu lit et écrit sans cesse en base : parties, coups, comptes. Trois risques à écarter :
- l'**injection SQL**, si une valeur reçue se retrouve collée dans le texte de la requête ;
- les **données à moitié écrites**, si une erreur survient entre deux écritures liées ;
- le **SQL éparpillé** dans les contrôleurs, impossible à optimiser à un seul endroit.

Elle compte cinq pièces :

| Pièce | Rôle | Patron |
|---|---|---|
| `Connection` | Enveloppe PDO ; seule porte vers la base | Adapter, Factory |
| `QueryBuilder` | Construit une requête pas à pas | Builder |
| `Repository` | Donne des objets, jamais de SQL | Repository, Template Method |
| `ReflectionHydrator` | Ligne SQL ↔ objet typé | Strategy |
| `Page` | Une page de résultats, au format du contrat | — |

**1. Requêtes préparées seulement.** Une requête préparée envoie le texte SQL et les valeurs **séparément** : la base compile d'abord `WHERE email = ?`, puis reçoit la valeur. Une valeur hostile comme `' OR '1'='1` reste une simple chaîne, jamais du SQL. On désactive aussi l'**émulation** de PDO (`ATTR_EMULATE_PREPARES = false`) : sinon PDO recolle lui-même les valeurs dans le texte avant l'envoi.
```php
$db->select('SELECT * FROM users WHERE email = ?', [$email]);   // correct
// $db->select("SELECT * FROM users WHERE email = '$email'");    // INTERDIT : injection
```
Le test PHP-DAL-01 enregistre `x'); DROP TABLE …; --`, puis le relit tel quel : la table existe toujours.

**2. Ce qui ne peut pas être lié.** Un nom de colonne, un opérateur ou le sens d'un tri ne peuvent pas être des paramètres. Le constructeur les vérifie donc par **liste blanche** :
- noms en minuscules (`colonne`, `table.colonne`) ;
- opérateurs `=`, `<>`, `<`, `>`, `<=`, `>=`, `LIKE`, `IN` ;
- tri `ASC` ou `DESC`.

Tout le reste est refusé avant même de contacter la base.
```php
$db->table('games as g')
    ->join('users as u', 'u.id', '=', 'g.host_user_id')
    ->where('g.status', '=', 'waiting')
    ->orderBy('g.created_at', 'desc')
    ->limit(20)
    ->get();
// SELECT * FROM "games" AS "g" INNER JOIN "users" AS "u" ON "u"."id" = "g"."host_user_id"
// WHERE "g"."status" = ? ORDER BY "g"."created_at" DESC LIMIT ?     ← paramètres : ['waiting', 20]
```
Le constructeur est **immuable** : chaque méthode renvoie une copie. La même requête de base peut donc servir deux fois, pour compter puis pour lire une page, sans se modifier en route.

**3. Transactions et points de sauvegarde.** Une transaction regroupe plusieurs écritures en « tout ou rien ».
```php
$db->transaction(function (Connection $tx): void {
    $tx->table('moves')->insert([...]);
    $tx->table('games')->where('id', '=', $id)->update(['version' => $version + 1]);
}, lockTimeoutMs: 2000);
```
- **Tout ou rien** : si une exception survient, `ROLLBACK` annule tout, puis l'exception remonte. C'est le critère « rollback automatique ».
- **Imbrication** : une transaction ouverte dans une autre devient un **point de sauvegarde** (`SAVEPOINT`). Son échec n'annule que son propre travail, et la transaction englobante peut continuer. Sur PostgreSQL, c'est indispensable : après une erreur SQL, toute la transaction est bloquée, sauf retour à un point de sauvegarde.
- **Délai de verrou** : `lockTimeoutMs` évite qu'une requête attende indéfiniment une partie verrouillée par une autre (concurrence.md). Au-delà, `LockTimeoutException`, que le jeu traduira en 503 `GAME_BUSY`.

**4. `afterCommit()`.** On ne prévient personne (webhook, événement) avant d'être sûr que les données sont enregistrées. Une fonction passée à `afterCommit()` attend le `COMMIT` le plus extérieur. Elle est abandonnée si son niveau est annulé.

**5. Erreurs traduites.** PDO lève une `PDOException` peu parlante. `Connection` lit son code SQLSTATE, un code normalisé :
- `23505` donne `UniqueViolationException` (valeur déjà prise) ;
- `55P03` donne `LockTimeoutException` ;
- les autres codes donnent `QueryException`.

Le message ne garde que la première ligne : la ligne `DETAIL` de PostgreSQL contient la valeur en double, par exemple une adresse e-mail, qui n'a rien à faire dans le journal (RGPD).

**6. Hydratation.** Le dépôt renvoie des **objets typés**, pas des tableaux. `ReflectionHydrator` lit les paramètres du constructeur de l'entité par Reflection, et convertit chaque colonne vers le type déclaré :
- `published_at` (texte) devient `DateTimeImmutable` ;
- `'t'`, `true` ou `1` deviennent `bool` ;
- un texte JSON devient `array` ;
- `'waiting'` devient une énumération `GameStatus::Waiting`.

Une valeur incompatible est refusée tout de suite, au lieu d'une erreur bizarre plus loin.

**7. Le dépôt.** Une classe fille donne sa table et sa classe d'entité. Elle hérite alors de `find()`, `findBy()` et `paginate()`, et ajoute ses requêtes à partir de `query()`. Le contrôleur ne voit jamais de SQL : une requête optimisée en S3-15 ne changera qu'à un endroit.

**Dans l'application.** La connexion est partagée par le conteneur : une seule par requête HTTP, donc une seule transaction en cours. Elle n'est ouverte qu'à la première requête SQL. La sonde de santé passe désormais par elle (`ConnectionDatabaseProbe`) : base arrêtée, 503 ; base relancée, 200, sans redémarrer PHP.

**Tests.** 13 tests, cas PHP-DAL-01 à 04 ; au total **102 tests**. Les scénarios de transaction et d'erreur tournent sur SQLite **et** sur PostgreSQL. L'attente de verrou est prouvée avec deux vraies connexions : la seconde abandonne au bout de 200 ms. La contre-épreuve a introduit sept défauts, et tous ont été détectés.

### 4.15 La console et les migrations de nyx-php (S1-08)

> Code : [frameworks/nyx-php/src/Console/](frameworks/nyx-php/src/Console/), [Migrator.php](frameworks/nyx-php/src/Database/Migrator.php), [apps/ludo/api/bin/nyx](apps/ludo/api/bin/nyx). Tests : [frameworks/nyx-php/tests/Console/](frameworks/nyx-php/tests/Console/). Document : [nyx-php.md § 10.8](docs/architecture/nyx-php.md#108-console-et-migrations-s1-08-29).

**Le problème qu'elle résout.** Certaines tâches ne viennent pas d'un navigateur :
- créer les tables ;
- charger les données de démonstration ;
- lancer les tests ;
- faire avancer les minuteurs toutes les 15 s (planificateur).

Il faut donc un programme en ligne de commande : `php bin/nyx <commande>`.

**Comment l'utiliser.**
```
docker compose exec php php bin/nyx                  # liste des commandes
docker compose exec php php bin/nyx migrate          # crée les tables manquantes
docker compose exec php php bin/nyx migrate:status   # état de chaque migration
docker compose exec php php bin/nyx routes:list      # table des routes de l'API
docker compose exec php php bin/nyx test PHP-CLI     # tests (filtre facultatif)
```

**Le patron Command.** Chaque commande est un petit objet avec trois méthodes : `name()`, `description()` et `execute()`. La console (`ConsoleApplication`) ne connaît aucune commande en particulier : elle cherche celle dont le nom correspond, puis l'exécute. L'application ajoute les siennes (`timers:tick`, `purge`…) avec `register()`, sans modifier le framework.

**Les codes de sortie.** Un programme en ligne de commande répond par un nombre :
- 0 : tout va bien ;
- 1 : échec ;
- 2 : mauvaise utilisation (commande inconnue).

La CI et le planificateur ne lisent que ce nombre. C'est pourquoi `bin/nyx test` rend 1 dès qu'un test échoue : la CI s'arrête.

**Les migrations.** Une migration est un fichier SQL numéroté qui fait évoluer la base : `0001_users.sql`, `0002_games.sql`… Le `Migrator` :
1. **lit les dossiers dans l'ordre** : celui du framework (`nyx_rate_limits`), puis celui du jeu ; dans chaque dossier, par ordre de nom. Les 4 chiffres garantissent que `0010` vient après `0002` ;
2. **retient ce qui est fait** dans la table `nyx_migrations` (nom, empreinte, date). Relancer `migrate` n'applique que les nouvelles : c'est l'**idempotence**, critère du ticket (« lancer migrate deux fois sans erreur ») ;
3. **applique chaque fichier dans une transaction**. Si une requête échoue au milieu, tout le fichier est annulé. PostgreSQL annule même les `CREATE TABLE`, ce que MySQL ne sait pas faire (ADR 006).

**L'empreinte SHA-256.** Pour chaque migration appliquée, on garde l'empreinte de son contenu : une suite de 64 caractères qui change dès qu'un seul caractère du fichier change. Si quelqu'un modifie une migration déjà appliquée, `migrate` refuse et nomme le fichier : la base ne correspond plus aux fichiers. On ne corrige jamais une migration appliquée ; on en écrit une nouvelle. Les fins de ligne sont ramenées à LF avant le calcul : un poste Windows (CRLF) et Linux (LF) donnent la même empreinte.

**Pourquoi `executeScript()`.** Toute la couche d'accès aux données impose des requêtes préparées (§ 4.14). Mais un fichier de migration contient plusieurs requêtes et des commentaires, ce qu'une requête préparée refuse. `executeScript()` envoie donc le texte tel quel, sans paramètres. Elle est réservée aux fichiers versionnés, relus en revue, et ne reçoit jamais une valeur venue de l'extérieur.

**La commande `test`.** C'est le lanceur maison, sans bibliothèque. Il trouve les classes `*Test`, lance chaque méthode `test…`, puis affiche :
- une ligne par test (OK, ÉCHEC, IGNORÉ) ;
- le détail des échecs ;
- le bilan.

Pendant la suite, un avertissement PHP (clé de tableau absente…) devient une exception : le test échoue au lieu de passer en cachant un défaut. `run-tests.php`, le lanceur du framework seul, passe par la même commande.

**Ce que la vérification a corrigé.** En lançant `bin/nyx` sans base configurée, `routes:list` échouait : la connexion lisait les variables `DB_*` dès sa création. Elle ne les lit plus qu'à la première requête. Et le planificateur, qui appelle déjà `timers:tick` (livré plus tard), recopiait toute la liste des commandes dans son journal. Une commande inconnue donne maintenant une seule ligne.

**Tests.** 10 tests, cas PHP-CLI-01 à 04 ; au total **112 tests**. Les migrations sont testées sur SQLite et sur PostgreSQL, avec une table de suivi propre au test, pour ne jamais toucher une vraie `nyx_migrations`. La contre-épreuve a introduit neuf défauts, et tous ont été détectés.

### 4.16 Le DOM virtuel de nyx-js (S1-09)

> Code : [frameworks/nyx-js/src/vdom/](frameworks/nyx-js/src/vdom/). Tests : [frameworks/nyx-js/tests/](frameworks/nyx-js/tests/). Document : [nyx-js.md § 15.1](docs/architecture/nyx-js.md#151-dom-virtuel-s1-09-30), [ADR 001](docs/adr/001-diff-dom-virtuel.md).

**Le problème qu'il résout.** L'état de la partie arrive du serveur toutes les secondes. La façon naïve de l'afficher est de vider la page et de tout redessiner. Mais un élément recréé **perd le focus** : un joueur qui navigue au clavier, ou avec un lecteur d'écran, repartirait au début à chaque seconde. Le sujet l'interdit (B3 : « pas de reconstruction totale »).

**L'idée.** On décrit l'écran voulu par un arbre d'objets JavaScript légers, le **DOM virtuel** :
```js
h('ul', { class: 'nyx-list' },
  items.map((item) => h('li', { key: item.id }, item.title)))
```
À chaque changement, on produit un nouvel arbre et on le compare à l'ancien. On ne modifie dans la vraie page que ce qui diffère.

**Les trois étapes.**
1. **`h()`** fabrique les nœuds virtuels. Les chaînes deviennent des **nœuds texte** : un pseudonyme `<script>` s'affiche comme du texte et ne s'exécute jamais.
2. **`diff(ancien, nouveau)`** compare les deux arbres et renvoie une **liste d'opérations** (`text`, `props`, `create`, `remove`, `move`, `replace`). Elle ne touche pas à la page : c'est une fonction **pure**, testable sans navigateur.
3. **`patch(opérations)`** applique ces opérations à la vraie page, et rien d'autre.

`render(arbre, conteneur)` enchaîne le tout : montage au premier appel, puis diff et patch.

**Les clés et la « plus longue sous-suite croissante ».** Dans une liste, chaque élément porte une **clé** : l'identifiant de la donnée, jamais sa position. Exemple : la liste `A B C D` devient `D A B C`.
- Sans clé, on comparerait position par position : les quatre éléments changeraient de contenu.
- Avec les clés, on retrouve chaque élément. Leurs anciennes positions, dans le nouvel ordre, sont `3 0 1 2`.
- La plus longue suite déjà croissante est `0 1 2` (`A B C`) : ces trois-là restent en place. **Un seul déplacement** suffit (`D` en tête).

C'est la méthode de Vue 3. Le calcul est en O(n log n).

**La sécurité (risque R09, XSS).** Le framework refuse les portes d'entrée d'un script :
- `innerHTML` ;
- un `onclick` écrit en texte ;
- une URL `javascript:`, même déguisée (`JavaScript:`, `java\tscript:`) ;
- un attribut `style` écrit en texte.

En mode développement, ces erreurs sont signalées tout de suite. En production, la prop est retirée et la page s'affiche quand même.

**La CSP.** nginx envoie `style-src 'self'` : le navigateur bloque tout attribut `style="…"` écrit en texte. Le DOM virtuel passe donc par l'objet `element.style.setProperty('--nyx-col', 3)`, que la CSP autorise. Seules les **propriétés personnalisées** (`--nom`) sont acceptées : toute couleur ou taille vient des tokens de nyx-sass.

**Les écouteurs.** Un gestionnaire `onClick` est souvent une nouvelle fonction à chaque rendu. Plutôt que de retirer et remettre l'écouteur à chaque fois, le framework pose **un seul** écouteur par type d'événement et par élément. Cet écouteur appelle le gestionnaire courant, rangé à part.

**Comment on le prouve.** Les critères du ticket portent sur la vraie page, mais `node --test` n'a pas de navigateur. Deux outils, sans bibliothèque :
- un **faux DOM de test**, qui consigne chaque mutation comme un `MutationObserver`. Il lève une erreur si quelqu'un écrit `innerHTML` ou l'attribut `style` ;
- une **page de test** ouverte dans Chrome : vrai `MutationObserver`, vrai focus, vraie CSP.

Résultat : 47 tests, et 6 vérifications sur 6 dans le navigateur. La contre-épreuve a introduit dix défauts, et tous ont été détectés.

### 4.17 Les composants et le store de nyx-js (S1-10)

> Code : [frameworks/nyx-js/src/component/](frameworks/nyx-js/src/component/), [frameworks/nyx-js/src/store/](frameworks/nyx-js/src/store/). Tests : [frameworks/nyx-js/tests/component/](frameworks/nyx-js/tests/component/), [frameworks/nyx-js/tests/store/](frameworks/nyx-js/tests/store/). Document : [nyx-js.md § 15.2](docs/architecture/nyx-js.md#152-composants-et-store-s1-10-31).

**Un composant.** C'est une classe qui hérite de `Component` et décrit un morceau d'écran :
```js
class Counter extends Component {
  state = { clicks: 0 };
  render() {
    return h('button', { type: 'button', onClick: () => this.setState({ clicks: this.state.clicks + 1 }) },
      `Cliqué ${this.state.clicks} fois`);
  }
}
render(h(Counter), document.getElementById('app'));
```
Il reçoit des **props** de son parent (lecture seule) et garde un **état local** (`state`). Quand le parent redessine, l'instance est **conservée** : elle reçoit les nouvelles props et garde son état.

**Le rendu groupé.** `setState` met l'état à jour tout de suite, mais ne redessine pas tout de suite. Il note le composant dans une file et programme un rendu dans une **microtâche** : un petit travail que le navigateur exécute juste après le code en cours, avant d'afficher quoi que ce soit. Dix `setState` dans le même clic donnent donc **un seul** rendu. Si un parent et son enfant changent ensemble, le parent est dessiné d'abord, et l'enfant ne l'est qu'une fois.

**Le cycle de vie.**
- **`onMount()`** : le composant est dans la page. C'est le moment de lancer un minuteur ou de donner le focus.
- **`onUpdate(prevProps, prevState)`** : la page vient d'être mise à jour.
- **`onUnmount()`** : le composant va disparaître.

**Le nettoyage automatique.** Un composant qui lance un minuteur et oublie de l'arrêter continue de tourner après avoir quitté l'écran : appels réseau fantômes et fuite de mémoire. Le framework tient donc la liste de tout ce que le composant a ouvert, et la vide au démontage :
- `this.every(1000, …)` et `this.after(…)` : minuteurs ;
- `this.listen(document, 'keydown', …)` : écouteurs ;
- `this.connect(store, …)` : abonnements au store ;
- `this.request((signal) => …)` : requêtes, annulées par un `AbortSignal`.

Même si `onUnmount` plante, le nettoyage a lieu. Le test le prouve avec de faux minuteurs qui comptent ceux encore actifs : **zéro** après le démontage.

**Le store.** Un objet unique garde l'état partagé par toute l'application (session, salon, partie). On ne le modifie jamais directement : on lui envoie une **action** (`{ type: 'items/received', payload }`). Un **reducer**, fonction pure, calcule le nouvel état à partir de l'ancien et de l'action. Les composants abonnés sont prévenus seulement si l'état a changé. Comme l'état n'est jamais modifié en place, « a-t-il changé ? » se teste par une simple comparaison de références. En mode développement, l'état est même gelé : une modification directe lève une erreur.

**Les actions asynchrones.** Charger des données prend du temps. `asyncAction('items', …)` envoie trois actions :
1. `items/pending` : l'état passe à `loading`, et l'écran affiche un indicateur ;
2. `items/success` : les données arrivent (`success`) ;
3. ou `items/error` : l'écran affiche l'erreur et garde les anciennes données.

Chaque requête porte un **numéro**. Si une réponse lente arrive après une plus récente, elle est ignorée : l'écran ne revient jamais en arrière.

**Tests.** 28 nouveaux tests (cas JS-COMP-01 à 04), donc 75 tests JS au total, plus 2 vérifications dans le navigateur. La contre-épreuve a introduit douze défauts, et onze ont été détectés. Le douzième était équivalent au code d'origine : la ligne en cause était inutile, elle a été retirée.

---

### 4.18 Le routeur de nyx-js (S1-11)

> Code : [frameworks/nyx-js/src/router/](frameworks/nyx-js/src/router/), [frameworks/nyx-js/src/a11y/focus.js](frameworks/nyx-js/src/a11y/focus.js). Tests : [frameworks/nyx-js/tests/router/](frameworks/nyx-js/tests/router/). Document : [nyx-js.md § 15.3](docs/architecture/nyx-js.md#153-routeur-s1-11-32).

**Le problème.** L'application est une seule page HTML (SPA). Sans routeur, l'adresse ne change jamais : impossible de partager le lien d'un salon, et le bouton « Précédent » quitte l'application. Le routeur associe chaque adresse à une vue, et change l'adresse **sans recharger** la page.

**La History API.** Le navigateur fournit trois outils :
- `history.pushState(état, '', '/salon/42')` : ajoute une entrée à l'historique et change l'adresse affichée, sans charger de page ;
- `history.replaceState(…)` : remplace l'entrée courante (utile pour une redirection) ;
- l'événement `popstate` : déclenché par « Précédent » et « Suivant ». Le routeur relit alors l'adresse et affiche la bonne vue.

Côté serveur, nginx renvoie `index.html` pour toute adresse inconnue : un lien partagé `/salon/42` ou un rechargement retombe donc sur l'application, qui affiche la bonne vue.

**Déclarer les routes.**
```js
const router = new Router({
  appName: 'Ludo',
  routes: [
    { path: '/', view: HomePage, title: 'Accueil' },
    { path: '/items/:id', view: ItemPage, title: (m) => `Élément ${m.params.id}` },
    { path: '/prive', view: PrivatePage, title: 'Espace privé', guard: requireSession },
  ],
});
router.start(document.getElementById('app'));
```
`:id` est un **paramètre** : `/items/42` donne `params.id === '42'`. La vue reçoit `params`, `query` (la chaîne `?tri=nom` lue en objet) et le routeur lui-même.

**Les liens.** On écrit de vrais liens `<a href="/items/42">`, qui marchent même sans JavaScript et que le clavier atteint avec `Tab`. Le routeur écoute les clics sur tout le document et intercepte ceux qui visent une page interne. Il laisse faire le navigateur quand l'utilisateur veut autre chose : `Ctrl+clic` (nouvel onglet), lien externe, téléchargement, ou ancre de la même page (le lien d'évitement « Aller au contenu »).

**Les gardes.** Une garde est une fonction appelée avant d'afficher une page. Elle renvoie `true` pour laisser passer, ou une adresse de redirection. Sans session, `/prive` renvoie vers `/connexion?retour=%2Fprive`. La redirection **remplace** l'entrée : après connexion, « Précédent » ne ramène pas vers une page qui renverrait aussitôt à la connexion. Si deux gardes se renvoient l'une à l'autre, le routeur s'arrête après 10 redirections avec une erreur explicite, au lieu de bloquer l'onglet.

**L'accessibilité.** Quand une SPA change de vue, un lecteur d'écran ne s'en aperçoit pas : aucune page ne se charge. Le routeur envoie donc deux signaux :
1. `document.title` change (« Élément 42 – Ludo ») ;
2. le focus va au `h1` de la nouvelle vue. Le `h1` reçoit `tabindex="-1"` : il peut recevoir le focus par script, sans s'ajouter à l'ordre de tabulation.

Au **premier** affichage, le focus ne bouge pas : le lecteur d'écran lit déjà la page depuis le début.

**Tests.** 28 nouveaux tests (cas JS-ROUT-01 à 04), donc 103 tests JS au total, avec une fausse fenêtre (adresse, historique, `popstate`). La page de test vérifie le clic, le focus, le titre et « Précédent » dans un vrai Chrome : 10 vérifications sur 10. La contre-épreuve a introduit dix-sept défauts. Seize ont été détectés d'emblée ; le dix-septième (deux routes qui partagent une vue) a révélé un test manquant, ajouté depuis.

---

### 4.19 Le client HTTP de nyx-js (S1-12)

> Code : [frameworks/nyx-js/src/http/](frameworks/nyx-js/src/http/). Tests : [frameworks/nyx-js/tests/http/](frameworks/nyx-js/tests/http/). Document : [nyx-js.md § 15.4](docs/architecture/nyx-js.md#154-client-http-s1-12-33).

**Pourquoi une surcouche de `fetch`.** `fetch` envoie une requête, mais il ne fixe aucun délai maximal, ne réessaie pas, et ne lève une erreur que si le réseau est coupé : un `500` arrive comme une réponse normale. Chaque écran devrait refaire ce travail. `HttpClient` le fait une fois pour toutes :
```js
const http = new HttpClient({ baseUrl: '/api', getToken: () => store.getState().session.token });
const items = await http.get('/items');                        // corps JSON déjà lu
await http.post('/items', { name: 'Nouveau' });                // corps envoyé en JSON
```

**Le délai maximal.** Chaque essai a 8 s pour répondre. Au-delà, le client interrompt la requête avec un `AbortController` (l'outil standard qui annule un `fetch`) et lève une `HttpError` de code `TIMEOUT`. Sans délai, un écran pourrait attendre indéfiniment une réponse perdue.

**Les nouveaux essais.** Certaines erreurs sont passagères : coupure réseau, serveur surchargé (`429`, `503`), panne (`5xx`). Le client réessaie alors, 3 fois au plus, en attendant de plus en plus longtemps (environ 0,5 s puis 1 s, avec une part de hasard pour que tous les navigateurs ne reviennent pas à la même milliseconde). Si le serveur indique `Retry-After: 2`, le client attend 2 s. Une erreur `4xx` (requête refusée, données invalides) n'est **jamais** réessayée : renvoyer la même requête donnerait la même réponse.

**L'idempotence.** Une requête est *idempotente* si l'envoyer deux fois a le même effet qu'une fois : lire (`GET`), remplacer (`PUT`), supprimer (`DELETE`). Un `POST` peut créer deux fois la même chose. Le client ne réessaie donc un `POST` que s'il porte une **`Idempotency-Key`** : une clé unique que le serveur mémorise. Si la même clé revient, il renvoie le résultat déjà calculé, sans rejouer l'action.
```js
const key = createIdempotencyKey();                            // une fois par intention
await http.post('/actions', intent, { idempotencyKey: key });  // même clé à chaque essai
```
La clé est créée **par l'application**, pas par le client : si tous les essais échouent, le bouton « Réessayer » doit renvoyer **la même** clé. Une clé neuve pourrait faire jouer l'action deux fois.

**Une seule forme d'erreur.** Toute erreur est une `HttpError` avec `status`, `code`, `message`, `details` et `retryAfter`, construite à partir du format unique de l'API (`{"error": {"code", "message", "details"}}`). Les problèmes survenus avant toute réponse ont leurs propres codes : `NETWORK_ERROR`, `TIMEOUT`, `ABORTED`.

**La sécurité du jeton.** Le jeton est demandé à l'application à chaque essai (`getToken()`), et le client n'accepte que des chemins de l'API (`/items`). Une adresse complète vers un autre site est refusée : le jeton ne peut pas fuir.

**Les états de chargement.** Le client ne garde pas d'état de chargement lui-même : il est injecté dans le store (`createStore(reducer, état, { http })`), et `asyncAction` donne déjà `loading`, `success` et `error` (§ 4.17). Un composant qui se démonte annule sa requête par le signal de `this.request`.

**Tests.** 32 nouveaux tests (cas JS-HTTP-01 à 04), donc 135 tests JS au total. Un faux `fetch` rejoue des scénarios (`503` puis `200`, coupure, silence), et de faux minuteurs mesurent les attentes à la milliseconde. Dans Chrome, trois vérifications utilisent le vrai `fetch` : 13 sur 13. La contre-épreuve a introduit vingt défauts ; trois sont d'abord passés inaperçus et ont révélé des tests trop faibles, renforcés depuis.

---

### 4.20 Le type_checker de nyx-js (S1-13)

> Code : [frameworks/nyx-js/src/types/types.js](frameworks/nyx-js/src/types/types.js). Tests : [frameworks/nyx-js/tests/types/](frameworks/nyx-js/tests/types/). Document : [nyx-js.md § 15.5](docs/architecture/nyx-js.md#155-type_checker-s1-13-34).

**Le problème.** JavaScript ne vérifie pas les types : un composant qui attend un nombre et reçoit `"3"` affiche n'importe quoi, ou plante bien plus loin, là où l'erreur est difficile à relier à sa cause. Le `type_checker` vérifie les données **à l'entrée** d'un composant ou d'un constructeur, et dit exactement ce qui ne va pas.

**Déclarer un schéma.** Un composant décrit ses props avec `T` :
```js
class TaskItem extends Component {
  static props = {
    title: T.string,
    count: T.number.optional,                       // peut manquer
    tags: T.arrayOf(T.string),
    owner: T.shape({ id: T.number, name: T.string }),
    mode: T.oneOf(['view', 'edit']),
    onSave: T.func,
  };
}
```
Chaque prop est **requise**, sauf avec `.optional`. `T.custom('nombre positif', (v) => v > 0)` ajoute une règle propre à l'application.

**Le message d'erreur.** Il dit qui, quoi, ce qui était attendu et ce qui a été reçu :
```
[nyx] <TaskItem> prop "owner.id" : nombre attendu, reçu "1" (chaîne)
```
Le chemin est complet (`owner.id`, `tags[2]`), et toutes les erreurs arrivent ensemble (cinq au plus), pour tout corriger d'un coup.

**Quand la vérification a lieu.** Au montage du composant, puis à chaque fois que son parent lui passe de nouvelles props. Les constructeurs du framework (`HttpClient`, `Router`, `createStore`) vérifient aussi leurs options avec `checkArgs`, et signalent une option inconnue : `timout` au lieu de `timeout` serait sinon ignoré sans bruit.

**En production.** La vérification ne sert qu'au développeur. Avec `configure({ dev: false })` (le réglage par défaut), `checkProps` et `checkArgs` s'arrêtent dès leur première ligne : aucun coût. Un test le prouve avec une règle qui compte ses appels : zéro.

**La « version 3 » du cours.** Le sujet demande la version 3 du `type_checker` vue en cours de JavaScript. Le support n'étant pas disponible, l'API proposée à la conception a été gardée (décision du 27/12/2026). Au jury, il faut le dire franchement : le format a été conçu à partir des besoins du framework, pas recopié du cours.

**Tests.** 21 nouveaux tests (cas JS-TYPE-01 à 03), donc 156 tests JS au total, et 15 vérifications sur 15 dans Chrome. La contre-épreuve a introduit vingt défauts ; dix-neuf ont été détectés d'emblée, et le vingtième (`'1'` accepté pour `1`) a fait ajouter un test.

### 4.21 Le framework SASS nyx-sass (S1-14)

> Code : [frameworks/nyx-sass/src/](frameworks/nyx-sass/src/). Tests : [frameworks/nyx-sass/tests/](frameworks/nyx-sass/tests/). Document : [nyx-sass.md § 11](docs/architecture/nyx-sass.md#11-écarts-entre-la-conception-et-le-code-s1-14-35).

**Le problème.** Sans système, chaque écran invente ses couleurs, ses marges et ses tailles : le site devient incohérent, et passer en thème sombre oblige à réécrire chaque règle. nyx-sass fixe toutes ces valeurs **une fois**, sous forme de *tokens*, et les rend disponibles partout.

**Les couches (ITCSS).** Les fichiers vont du plus général au plus ciblé :
- `settings/` : les valeurs (palette, thèmes, espacements…), aucun CSS produit ;
- `tools/` : les fonctions et les mixins, aucun CSS produit ;
- `generic/` : les propriétés `--nyx-*`, le reset, le mouvement réduit ;
- `elements/` : les balises nues (`body`, titres, liens, focus) ;
- `objects/` : la mise en page sans habillage (pile, grappe, conteneur, grille) ;
- `utilities/` : les petites classes à usage unique (`.nyx-u-mt-4`).

Une règle plus bas gagne parce qu'elle vient plus tard, pas parce que son sélecteur est plus lourd : moins de conflits.

**Deux points d'entrée.** `src/nyx.scss` produit toute la feuille ; `src/_index.scss` ne donne que les outils (`nyx.space(4)`), sans une ligne de CSS. Une feuille du jeu peut donc charger les outils autant de fois qu'elle veut sans rien dupliquer, et un test le prouve.

**Des tokens aux propriétés CSS.** Les valeurs sont des maps SASS ; une boucle `@each` les écrit en propriétés personnalisées :
```scss
$space: (0: 0, 1: 0.25rem, 2: 0.5rem, 4: 1rem, …) !default;
// produit dans :root
--nyx-space-4: 1rem;
```
Un composant n'écrit jamais `1rem` : il écrit `nyx.space(4)`, qui donne `var(--nyx-space-4)`. Une clé qui n'existe pas (`nyx.space(7)`) arrête la compilation avec la liste des valeurs possibles, au lieu d'un `var()` vide qui échouerait sans bruit dans le navigateur.

**Les thèmes.** Changer de thème, c'est redéfinir les `--nyx-color-*`, sans toucher aux composants. L'ordre de priorité :
1. le choix de l'utilisateur, posé sur `<html data-nyx-theme="dark">` (ou `light`) ;
2. sinon le réglage du système (`prefers-color-scheme: dark`) ;
3. sinon le thème clair.

Le même attribut sur une zone de la page lui donne son propre thème (thème local) : c'est ce que fera le jeu pour la nuit, sans que le framework connaisse ce mot.

**Les préférences d'accessibilité.**
- *Moins d'animations* : toutes les durées passent à 0.01ms. Pas zéro, pour que les événements de fin de transition se déclenchent encore.
- *Contraste élevé* : les bordures décoratives prennent la couleur des bordures fortes.
- *Couleurs forcées* (contraste élevé de Windows) : les ombres disparaissent ; le focus utilise `outline`, que le système garde.

Ces trois règles reprennent la liste des sélecteurs des thèmes : sans elle, le thème sombre du système l'emportait sur le contraste élevé. C'est la page de test du navigateur qui l'a montré.

**Le rem partout.** `nyx.rem(24)` donne `1.5rem` ; `nyx.rem(24px)` est une erreur de compilation. Les tests vérifient qu'aucun `px` n'apparaît, ni dans le CSS produit, ni dans les sources.

**Le jeu configure, le framework reste neutre.** La feuille du jeu charge nyx-sass une seule fois et lui passe la pile de polices des titres de la charte :
```scss
@use '../../../../frameworks/nyx-sass/src/nyx' with (
  $font-family-heading: ('Iowan Old Style', 'Palatino Linotype', …, serif),
);
```

**Comment c'est testé.** Il n'existe pas de bibliothèque de test SASS autorisée. Le script `run-tests.sh` compile donc de petits fichiers et lit leur sortie. Chaque cas annonce ce qu'il attend dans un commentaire (`// attendu:`, `// absent:`, `// erreur:`). Résultat : 26 contrôles réussis. Une page de navigateur vérifie la cascade réelle sous 9 combinaisons de préférences : 9 sur 9. Le script de contrastes lit maintenant la palette dans les sources SASS : 110 couples vérifiés, aucun échec. Contre-épreuve : 35 défauts introduits. Trois sont passés au travers au départ et ont fait ajouter des assertions ; un autre ne change rien au CSS produit (défaut « équivalent »).

### 4.22 Les maquettes haute fidélité (S1-15)

> Maquettes : [docs/maquettes/haute-fidelite/](docs/maquettes/haute-fidelite/). Document : [maquettes-haute-fidelite.md](docs/maquettes/maquettes-haute-fidelite.md). Script : [scripts/maquettes-haute-fidelite.mjs](scripts/maquettes-haute-fidelite.mjs).

**Le problème.** Les maquettes basse fidélité fixaient la structure en niveaux de gris. Il fallait maintenant montrer le vrai rendu (couleurs, thème nuit, icônes) et **prouver** que les contrastes tiennent. Une image dessinée à la main dans un logiciel ne garantit rien : la couleur du dessin peut différer de celle du code.

**Le choix : des maquettes construites avec le vrai CSS.** Chaque écran est une page HTML qui utilise nyx-sass et les tokens du jeu. Un script ouvre ces pages dans Chrome et les photographie. Les couleurs mesurées sont donc exactement celles que l'application utilisera.

**Comment la page est construite.**
- `maquette.html` est vide : `maquettes.js` lit l'adresse (`?ecran=E4&cycle=nuit`) et construit l'écran.
- Les éléments sont créés avec l'API du DOM (`document.createElement`, `textContent`), jamais avec `innerHTML` : c'est la règle du projet pour toute donnée affichée.
- Les placements sur la grille du plateau passent par `element.style.gridRow` (le CSSOM), car la politique de sécurité de nginx interdit les attributs `style` écrits dans le HTML.
- Les icônes sont des `<use href="icons.svg#cheval">` vers un **sprite** : un seul fichier SVG qui contient toutes les icônes, chacune dans un `<symbol>`.

**Comment le script travaille.** Il pilote Chrome sans interface par le **protocole DevTools** : un WebSocket sur lequel on envoie des commandes JSON. Les commandes utilisées sont les suivantes.
- `Emulation.setDeviceMetricsOverride` fixe la largeur : 1 280 pour l'ordinateur, 360 pour le mobile, avec une densité de 2 pour une image nette.
- `Emulation.setEmulatedMedia` force le thème clair, puis le thème sombre.
- `Runtime.evaluate` exécute l'audit dans la page.
- `Page.captureScreenshot` prend la photo, après avoir agrandi la fenêtre à la hauteur de la page.

**L'audit des contrastes.** Pour chaque texte, le script lit la couleur du texte et cherche le **fond effectif** : il remonte les parents et superpose les fonds semi-transparents jusqu'à un fond opaque. Il calcule ensuite le rapport de contraste WCAG (luminance relative, puis `(L1 + 0,05) / (L2 + 0,05)`). Les seuils sont 4,5 pour le texte, 3 pour le grand texte et pour les icônes. Les boutons désactivés sont exemptés, comme le prévoit le critère 1.4.3. Un détail technique : `color-mix()` renvoie une couleur au format `color(srgb 0.8 0.5 0.2)`, et non `rgb()`, et le script lit les deux formats.

**Ce que l'audit a trouvé.**
1. **L'or du jour en thème sombre** : `#8A5300` sur fond sombre ne donne que 2,7:1. Le thème sombre prend maintenant les valeurs de nuit des sièges et de l'or (règle à valider).
2. **Des débordements sur mobile** : une grille `repeat(3, 1fr)` ne rétrécit pas sous la largeur de son contenu, car `1fr` vaut en réalité `minmax(auto, 1fr)`. `minmax(0, 1fr)` corrige ce défaut.
3. **Un débordement que l'audit ne voyait pas d'abord** : en émulation mobile, Chrome élargit la fenêtre avec le contenu, donc `scrollWidth > innerWidth` ne voit rien. L'audit compare maintenant chaque élément à la largeur demandée, sauf dans les zones défilantes.

**Un piège de la cascade, trouvé deux fois.** Une propriété personnalisée qui en lit une autre (`--ludo-cell: var(--nyx-color-surface)`) est **calculée là où elle est déclarée**, puis héritée telle quelle. Déclarée sur `:root`, elle garde la surface du thème de la page, même dans la zone de nuit qui redéfinit `--nyx-color-surface`. Le même phénomène touchait la couleur du texte dans une zone `[data-nyx-theme]` de nyx-sass. Dans les deux cas, la correction consiste à redéclarer la propriété sur chaque zone où les couleurs changent. Pour nyx-sass, le test SASS-NAV-07 a d'abord échoué avant la correction.

**Comment on sait que l'audit fonctionne (contre-épreuve).** Deux défauts ont été remis volontairement.
- Avec l'or clair remis le jour, E5 échoue.
- Avec la grille d'avatars remise en `1fr`, E6 mobile échoue (18 éléments débordent).

Un troisième défaut était **équivalent** : il ne changeait rien, car ce n'était pas la vraie cause du débordement.

### 4.23 L'intégration continue et la version 0.1.0 (S1-16)

> Fichier : [.github/workflows/ci.yml](.github/workflows/ci.yml). Document : [integration-continue.md](docs/architecture/integration-continue.md). Revue du sprint : [sprint-1.md](docs/pilotage/revues/sprint-1.md).

**Le problème.** Jusqu'ici, chaque ticket était vérifié sur le poste : tests PHP, tests JS, compilation SASS, pages de test, clone neuf. Rien n'empêchait d'oublier une de ces étapes, ni de casser un ticket précédent sans le voir. Le sujet demande aussi une CI (exigence Q2).

**L'intégration continue, en une phrase.** À chaque PR, une machine neuve de GitHub récupère le code et relance **toutes** les vérifications. La PR affiche une coche verte ou une croix rouge, avec le détail de l'étape en échec.

**Comment le fichier est organisé.** Un *workflow* GitHub Actions est un fichier YAML dans `.github/workflows/`. Il contient :
- `on:` : les déclencheurs (PR vers `main`, push sur `main`, lancement à la main) ;
- `permissions: contents: read` : la CI peut lire le dépôt, rien de plus ;
- `jobs:` : des **tâches** indépendantes, chacune sur sa propre machine, qui tournent **en parallèle** ;
- dans chaque tâche, des `steps:` exécutés dans l'ordre. `uses:` appelle une action publiée (récupérer le code, installer Node ou PHP) ; `run:` lance une commande shell.

**Les cinq tâches.**
1. **Contrôles statiques** : règle d'or, `var`, `innerHTML`, `px`, secrets, identifiants de cas, contrastes.
2. **PHP 8.2** : syntaxe de chaque fichier (`php -l`), PHPStan, tests. 8.2 est la version **minimale** annoncée par `composer.json` ; l'image Docker est en 8.3. Si un fichier utilisait une nouveauté de 8.3, cette tâche échouerait.
3. **JavaScript** : `node --test`.
4. **SASS et navigateur** : tests de compilation, feuille du jeu sans `px`, pages de test dans Chrome, audit des maquettes.
5. **Pile Docker** : la pile complète démarre comme chez le jury, le script de vérification passe, et les tests PHP tournent **avec PostgreSQL**, sans aucun test ignoré.

**Le principe le plus important : aucune commande propre à la CI.** Chaque étape est une commande déjà documentée dans CLAUDE.md § 9. Si la CI échoue, la même commande échoue sur le poste, avec le même message. On corrige donc sans deviner.

**PHPStan, l'analyse statique.** PHPStan lit le code **sans l'exécuter** et cherche les erreurs de type : une méthode appelée sur une valeur qui peut être `null`, un tableau utilisé comme une chaîne… Le **niveau 9** est le plus strict avant le niveau maximal : toute valeur de type `mixed` (par exemple une case de `$_SERVER` ou une ligne lue en base) doit être vérifiée avant d'être utilisée. Exemple corrigé dans `Request` :

```php
$method = $server['REQUEST_METHOD'] ?? 'GET';
$method = is_string($method) ? $method : 'GET';   // $_SERVER peut contenir n'importe quoi
```

Le conteneur d'injection est devenu **générique** pour PHPStan : `get(Foo::class)` est reconnu comme renvoyant un `Foo` (annotation `@template T` et `class-string<T>`).

**Les contrôles statiques, et l'action A3.** `scripts/controles-statiques.mjs` lit les fichiers suivis par Git et applique six règles du projet. La sixième répond à la rétrospective du Sprint 0 : les identifiants de cas avaient dérivé (`GAME-*` dans le backlog). Le script **lit les préfixes dans le tableau de la stratégie de tests** : ajouter une famille, c'est ajouter une ligne au tableau, sans liste recopiée.

**Piloter Chrome sans bibliothèque.** Les pages de test écrivent leur verdict dans `<html data-result="ok">`. Le script les ouvre dans Chrome sans interface et dialogue avec lui par le **protocole DevTools** : un WebSocket sur lequel on envoie des commandes JSON (`Page.navigate`, `Emulation.setEmulatedMedia` pour simuler le thème sombre ou le contraste élevé, `Runtime.evaluate` pour lire le verdict). Node 22 fournit `WebSocket` et `fetch` : aucune bibliothèque n'est nécessaire. Cela met à jour l'ADR 008, qui excluait jusqu'ici tout navigateur piloté dans la CI.

**Ce que la CI a trouvé à sa première exécution.**
1. **Aucun test trouvé dans la pile Docker.** Le nouvel entrypoint lance `composer dump-autoload` (rien à télécharger). Sur un clone neuf, Composer ne sait pas si la dernière installation était en mode développement : il suppose que non, et omet `autoload-dev`, donc les classes de test. Correction : `--dev` explicite.
2. **Une feuille compilée illisible.** Le conteneur Dart Sass tourne en root : `dist/nyx.css` appartenait à root, et Node, lancé par l'utilisateur de la machine, ne pouvait pas le lire. Correction : `docker run --user "$(id -u):$(id -g)"`.
3. **Un vrai défaut du framework** ([#122](https://github.com/bechirchaben/Ludo-Game-Solo-Run/issues/122)). Sous PHP 8.2 sans php.ini de production, une erreur fatale affichait « Fatal error: … » **avant** le JSON. `ErrorGuard` produit lui-même la réponse d'erreur : il coupe désormais l'affichage natif (`ini_set('display_errors', '0')`).

Le piège de `tee` : `commande | tee fichier` renvoie le code de sortie de `tee`, donc 0 même si la commande échoue. `set -o pipefail` fait remonter l'échec.

**Comment savoir que la CI sait échouer (contre-épreuve).** Chaque contrôle a été cassé exprès : un `Cas GAME-01` dans le backlog, le mot `pawn` dans le framework, un `var`, un `innerHTML`, un `px`, un `.env` versionné, un nœud texte rendu par `innerHTML`, une requête média cassée dans la feuille compilée. Les huit mutants ont tous été détectés.

**Versionner les frameworks : SemVer, CHANGELOG et tags.**
- **SemVer** (`MAJEUR.MINEUR.CORRECTIF`) : le correctif ne change aucun comportement attendu, le mineur ajoute sans rien casser, le majeur casse. Avant 1.0.0, l'API peut encore évoluer d'une version mineure à l'autre.
- **CHANGELOG** (format *Keep a Changelog*) : la section `[Non publié]` reçoit chaque changement au fil des tickets ; à la publication, elle devient `[0.1.0] - 2026-12-27` et une nouvelle section vide la précède.
- **Tag annoté** : un nom fixe sur un commit (`git tag -a php-v0.1.0`). Trois frameworks dans un seul dépôt, donc un **préfixe par framework** (`php-`, `js-`, `sass-`). Les tags sont posés **après** la fusion, sur le commit de `main` dont la CI est verte : le tag désigne exactement le code vérifié.

### 4.24 Le schéma SQL et le jeu de démonstration (S2-01)

> Fichiers : [apps/ludo/api/migrations/](apps/ludo/api/migrations/) (5 migrations), [DemoSeeder.php](apps/ludo/api/src/Seed/DemoSeeder.php), tests dans [apps/ludo/api/tests/](apps/ludo/api/tests/). Document : [comptes-test.md](docs/comptes-test.md).

**Le problème.** Le modèle de données (S0-08) décrivait 13 tables sur le papier. Il faut maintenant les créer dans PostgreSQL, avec toutes leurs contraintes, et remplir la base pour la démonstration : le sujet demande au moins 50 joueurs, 1 000 parties terminées avec leur historique, et 4 comptes de test documentés. Le tout doit se charger en moins d'une minute.

**Une migration, c'est quoi.** Un fichier SQL numéroté (`0001_comptes.sql`), appliqué **une seule fois**. Le `Migrator` de nyx-php (S1-08) note chaque fichier appliqué dans la table `nyx_migrations`, avec son empreinte : modifier après coup un fichier déjà appliqué est détecté. Chaque fichier s'exécute dans une transaction. PostgreSQL annule aussi les `CREATE TABLE` en cas d'erreur : un fichier est appliqué en entier, ou pas du tout. Les tables sont réparties en **5 fichiers par domaine** : comptes, parties, cartes, chat, journaux. L'ordre compte, car une clé étrangère vise une table qui doit déjà exister.

**Les contraintes, le dernier filet.** L'API valide chaque donnée avant de l'écrire (S1-06). Les contraintes SQL protègent la base **si l'API se trompe** :
- `CHECK` : une condition sur la ligne. Par exemple, une partie privée a un code et une partie publique n'en a pas : `CHECK ((visibility = 'private') = (code IS NOT NULL))` ;
- `UNIQUE` : pas de doublon. `UNIQUE (game_id, seq)` interdit deux événements avec le même numéro dans une partie : si deux requêtes simultanées tentent d'écrire le coup n° 12, une seule passe ;
- **index unique partiel** : `… (game_id, idempotency_key) WHERE idempotency_key IS NOT NULL`, l'unicité seulement quand la clé existe ;
- **index sur une expression** : `UNIQUE … (lower(email))`, l'unicité de l'e-mail sans tenir compte des majuscules ;
- **clé étrangère** et ce qui se passe à la suppression du parent : `RESTRICT` refuse (un compte qui a joué ne disparaît pas, il est anonymisé), `CASCADE` supprime aussi les lignes enfants (les coups d'une partie supprimée), `SET NULL` garde la ligne en effaçant le lien (le journal de sécurité garde la trace de la requête refusée).

Chaque contrainte porte un **nom** (`games_code_format_chk`). Le message d'erreur de PostgreSQL le cite : on sait tout de suite quelle règle a été violée, et un test peut vérifier que c'est bien la règle attendue qui a refusé la ligne.

**Ce que le schéma a corrigé.** Le dictionnaire déclarait `cards.target` en `varchar(10)`, mais la valeur `enemy_piece` fait 11 caractères. La migration a échoué au premier essai, le test l'a signalé, et la colonne passe à `varchar(11)`, dans la migration comme dans le dictionnaire. Écrire le vrai SQL révèle ce qu'un document seul laisse passer.

**Six contraintes ajoutées (à valider).** Elles traduisent en SQL des règles déjà écrites ailleurs : format du pseudonyme, du code de partie et du code d'avatar ; place liée à la couleur (Rouge 1, Vert 2, Jaune 3, Bleu 4, règles § 1) ; rang unique dans une partie (le classement départage toujours, règles § 9.3) ; un joueur parti a une date de départ et un joueur actif n'en a pas.

**Le jeu de démonstration.** Le framework fournit `SeedCommand` et l'interface `SeederInterface` : l'application écrit la classe `DemoSeeder` et la déclare dans `config/commands.php`. `bin/nyx seed` exécute tout dans **une seule transaction** : une erreur au milieu, et rien n'est chargé. Le seeder refuse aussi une base qui contient déjà des comptes : on ne mélange jamais la démonstration avec d'autres données.

**Des données reproductibles, sans `rand()`.** CLAUDE.md interdit `rand()`. `random_int()` est sûr, mais donne un résultat différent à chaque appel. Or on veut que deux chargements donnent **exactement** les mêmes parties, pour qu'un test ou une capture de la soutenance soit reproductible. PHP 8.2 fournit `Random\Randomizer`, qui fonctionne avec un **moteur** choisi. Avec un moteur à **germe** (*seed*), la suite des tirages est toujours la même :

```php
$random = new Randomizer(new Xoshiro256StarStar($this->seed)); // même germe, mêmes tirages
$count = $random->getInt(3, 4);                                 // 3 ou 4 joueurs
$players = $random->shuffleArray($ids);                         // ordre tiré
```

Ce générateur n'est **pas** fait pour la sécurité : on peut prédire ses tirages si on connaît le germe. Il sert ici à fabriquer des données de démonstration. Ce qui doit rester secret, le mot de passe des joueurs générés, vient de `random_bytes()`. En jeu, le dé et les cartes seront tirés par `random_int()` (S2-07).

**Des résultats qui respectent les règles.** Chaque partie se termine par une victoire, ou par la limite des 40 tours de table. Le classement applique les règles § 9.3 : personnages arrivés, puis somme des progressions, puis ordre de passage depuis le premier joueur. En PHP, l'opérateur `<=>` compare deux tableaux **case par case** : la deuxième case ne compte qu'en cas d'égalité sur la première. Trois critères tiennent donc en une ligne :

```php
usort($active, fn (int $a, int $b): int => [$scores[$b][0], $scores[$b][1], $turnOrder($a)]
    <=> [$scores[$a][0], $scores[$a][1], $turnOrder($b)]);
```

`$b` est à gauche pour les deux premiers critères, donc le plus grand score vient en premier. `$a` est à gauche pour le troisième, donc le premier à jouer vient en premier. Un joueur qui a abandonné est classé dernier, et ses personnages sont retirés du plateau (règles § 9.2).

**Pourquoi un historique minimal.** Chaque partie a son événement `game_started` : premier joueur, mains de départ, ordre des deux paquets. Elle a ensuite l'éventuel départ d'un joueur, puis `game_finished`. Les lancers et les déplacements ne sont **pas inventés** : sans moteur de règles (S2-07), ils seraient incohérents, et le rejeu (S3-07) les refuserait. Mieux vaut un historique court et vrai qu'un historique long et faux.

**Un seul hachage pour 56 joueurs.** `password_hash()` (bcrypt) est lent **exprès**, environ 50 ms, pour freiner qui tenterait de deviner un mot de passe. Les joueurs générés n'ont pas à se connecter : ils partagent un seul hachage, celui d'un mot de passe aléatoire que personne ne connaît. Il y a donc 5 calculs au lieu de 60.

**Comment c'est testé.** La classe `DatabaseTestCase` vide la base de test (`DROP SCHEMA public CASCADE`) puis la migre avant chaque test. Elle utilise le **vrai** câblage de l'API (`config/services.php`), pointé sur la base de test. Un garde-fou refuse de vider la base si `DB_TEST_NAME` et `DB_NAME` désignent la même base. Dix cas, INT-DATA-01 à 10 :
- les 13 tables existent ;
- les données de référence sont là : 6 avatars, et 30 + 12 cartes ;
- 28 lignes invalides sont refusées, chacune par la contrainte attendue ;
- les règles de suppression sont respectées ;
- les volumes sont atteints en moins d'une minute ;
- les classements sont recalculés **indépendamment** du seeder et comparés ;
- les historiques sont complets et sans trou ;
- les mots de passe documentés des comptes de test fonctionnent ;
- une base non vide est refusée ;
- même germe et même horloge donnent les mêmes données.

**Contre-épreuves.** 11 défauts ont été introduits exprès, par exemple :
- un départage inversé ;
- un gagnant à 3 personnages ;
- un moteur sans germe ;
- un code privé sans contrôle de format ;
- une place détachée de la couleur.

10 ont été détectés. Le premier survivant était le départage : aucune partie n'avait deux joueurs à égalité parfaite, donc le 3ᵉ critère n'était jamais sollicité. Le seeder crée maintenant une égalité dans une partie sur dix, et le test l'exige. Le second survivant est un **mutant équivalent** : remplacer l'index `lower(email)` par un index sur `email` ne change rien, puisque la contrainte `email = lower(email)` impose déjà les minuscules. Aucun test ne peut distinguer deux codes qui se comportent de la même façon.

**Mesures.** `migrate` puis `seed` en **2,7 s** : 60 comptes, 1 200 parties (224 privées, 128 terminées à la limite des 40 tours), 4 203 participations, 87 départs, 2 487 événements. La requête du salon utilise l'index `games_lobby_idx` (vérifié avec `EXPLAIN`). La CI rejoue `migrate` puis `seed` dans la pile Docker à chaque PR : le critère « moins d'une minute » est vérifié en continu, pas une seule fois.

### 4.25 Les comptes : inscription, connexion, déconnexion (S2-02)

> Fichiers : [apps/ludo/api/src/Account/](apps/ludo/api/src/Account/) (API), [apps/ludo/web/src/](apps/ludo/web/src/) (premiers écrans du jeu), tests dans [AuthTest.php](apps/ludo/api/tests/Account/AuthTest.php) et [account.test.js](apps/ludo/web/tests/account.test.js). Décision : [ADR 003](docs/adr/003-authentification-api.md) et sa précision du 28/12.

**Le problème.** C'est la première fonctionnalité du jeu qui traverse toutes les couches : un formulaire (nyx-js), une route (nyx-php), une table (`users`, `auth_tokens`). Le sujet demande des mots de passe hachés et des **jetons à durée limitée**. CLAUDE.md interdit de renvoyer un hash ou le jeton d'un autre joueur.

**Les trois routes.**

| Route | Réponse | Ce qui se passe |
|---|---|---|
| `POST /api/auth/register` | 201 + `Session` | Validation, compte créé, jeton émis, événement `UserRegistered` |
| `POST /api/auth/login` | 200 + `Session` | Mot de passe vérifié, nouveau jeton |
| `POST /api/auth/logout` | 204 | Le jeton **de cette requête** est révoqué, les autres sessions du joueur restent ouvertes |

Une `Session` contient le jeton, sa date d'expiration et le profil du joueur (pseudonyme, avatar, rôle, statistiques). Elle porte l'en-tête `Cache-Control: no-store` : aucun cache ne doit garder un jeton.

**Le jeton : aléatoire, et seule son empreinte est en base.** `bin2hex(random_bytes(32))` donne 64 caractères hexadécimaux, soit 256 bits d'aléa. Le client le reçoit **une fois**. La base ne garde que `hash('sha256', $jeton)`. Si la table `auth_tokens` fuyait, personne ne pourrait s'en servir : on ne remonte pas d'une empreinte au jeton. Pour un mot de passe, SHA-256 serait trop rapide (on essaierait des millions de mots courants par seconde). Pour 256 bits tirés au hasard, il n'y a rien à deviner.

À chaque requête, `DatabaseSessionTokens::verify()` vérifie d'abord le format (`/^[0-9a-f]{64}$/`) : un jeton mal formé est refusé sans requête SQL. Puis une seule requête cherche l'empreinte, non révoquée, non expirée, d'un compte non supprimé.

**L'expiration glissante.** Un jeton vit 2 h (`AUTH_TOKEN_TTL`). Avec une durée fixe, un joueur connecté depuis 1 h 55 perdrait sa session en pleine partie. Donc, quand il reste **moins de la moitié** de la durée, l'échéance repart pour 2 h, sans dépasser **24 h** après la création (`AUTH_TOKEN_MAX_AGE`) :

```php
if ($expiresAt->getTimestamp() - $now->getTimestamp() >= intdiv($this->ttlSeconds, 2)) {
    return;                                      // plus d'une heure restante : rien à écrire
}
$next = min(maintenant + TTL, création + 24 h);  // (simplifié)
if ($next <= $expiresAt) { return; }             // jamais en arrière
```

Pourquoi « moins de la moitié » et pas « à chaque requête » ? Pour ne pas écrire en base à chaque appel : le jeu interroge le serveur toutes les quelques secondes. Avec cette règle, il y a au plus une écriture par heure et par jeton.

**La présence, séparée de l'expiration.** `users.last_seen_at` sert à l'indicateur « en ligne ». Le dictionnaire demande une précision d'une minute. L'ADR 003 liait cette écriture à celle de l'expiration, donc au plus une fois par heure : l'indicateur aurait été faux. Les deux écritures sont séparées, et l'ADR a reçu une précision datée (à valider).

**Ne pas révéler quels e-mails sont inscrits.** Un mauvais mot de passe, un e-mail inconnu et un compte supprimé reçoivent **la même réponse** : 401 `INVALID_CREDENTIALS`, « E-mail ou mot de passe incorrect. ». Mais le temps de réponse trahirait encore la différence : `password_verify` prend environ 50 ms, et un e-mail inconnu répondrait tout de suite. Le contrôleur vérifie donc le mot de passe contre un **hash leurre** quand le compte n'existe pas :

```php
$valid = password_verify($password, $account['passwordHash'] ?? $this->decoyHash());
```

À l'inverse, l'inscription **dit** qu'un e-mail est pris (409 `VALUE_TAKEN`) : impossible de faire autrement, le joueur doit savoir pourquoi son compte n'est pas créé. La limitation du débit (10 essais par minute et par IP) freine celui qui voudrait tester une liste d'adresses.

**Le 409 qui signale les deux champs.** Une vérification préalable (`takenFields`) cherche l'e-mail (sans tenir compte des majuscules) et le pseudonyme. Si les deux sont pris, la réponse le dit en une fois : le joueur corrige tout, sans deuxième aller-retour. La contrainte `UNIQUE` de la base reste le dernier filet : si deux inscriptions identiques arrivent en même temps, la seconde lève une `UniqueViolationException`, traduite en 409 sur le bon champ d'après le nom de la contrainte.

**72 octets au plus.** `bcrypt`, l'algorithme par défaut de `password_hash`, ignore tout ce qui dépasse 72 **octets**. Deux mots de passe longs qui ne différeraient qu'après seraient acceptés l'un pour l'autre. La règle `MaxBytesRule` compte les octets avec `strlen` (un « é » en UTF-8 en compte deux), en plus de la limite de 64 **caractères**.

**Rehash.** Si une future version de PHP relève le coût de `bcrypt`, `password_needs_rehash` le signale à la connexion, le seul moment où l'on connaît le mot de passe en clair : le hash est recalculé et enregistré.

**L'événement `UserRegistered`.** Le ticket demande un webhook « nouveau joueur » vers n8n. L'événement est émis maintenant, avec `afterCommit` : il ne part que si la transaction est validée, jamais pour un compte annulé. Il ne contient pas l'e-mail (minimisation, RGPD). L'envoi signé HMAC vers n8n arrive avec S2-12, qui n'aura qu'à écouter cet événement.

**Côté framework : un seul changement.** `SlidingWindowRateLimiter` recevait un objet `PDO`. Câblé pour la première fois, il passe par `Connection`, comme le reste de l'application : ses requêtes sont préparées, et sa transaction devient un point de sauvegarde si l'appelant en a déjà ouvert une. Le framework ne connaît toujours pas les comptes : il fournit l'interface `TokenVerifierInterface`, et l'application écrit `DatabaseSessionTokens` (règle d'or).

**Les premiers écrans du jeu.** `apps/ludo/web/` contient maintenant une vraie application nyx-js : `main.js` démarre le routeur sur `#app` ; `routes.js` déclare `/connexion`, `/inscription`, un **salon provisoire** (le vrai arrive en S2-04) et une page introuvable. Des **gardes** redirigent : un visiteur non connecté qui ouvre `/salon` va à `/connexion?retour=/salon`, et un joueur connecté qui ouvre `/connexion` va au salon.

Le paramètre `retour` est un piège classique : `/connexion?retour=https://site-pirate.example` renverrait le joueur ailleurs après sa connexion (redirection ouverte). `safeReturn()` n'accepte qu'un chemin interne : il commence par `/`, mais pas par `//` (qui désigne un autre domaine).

**Un formulaire accessible.**
- Chaque champ a son `<label for>` visible ; l'aide et l'erreur sont reliées par `aria-describedby`, l'erreur en premier.
- À l'envoi, les règles sont d'abord vérifiées dans le navigateur (`rules.js`, les mêmes que celles du serveur), sans appel inutile.
- En cas d'erreur, un bandeau `role="alert"` résume (« 2 champs à corriger : … »), chaque champ affiche son message, et le **focus va au premier champ en erreur**. La clé du bandeau change à chaque essai : la même erreur deux fois est annoncée deux fois.
- Pendant l'envoi, le bouton passe en `aria-disabled` et non en `disabled` : un bouton `disabled` perd le focus, et l'utilisateur au clavier se retrouverait en haut de la page.
- Les notifications (« Compte créé. Bienvenue, … ! ») passent par une région `role="status"` présente dès le départ. Le message n'y entre que 100 ms plus tard : un lecteur d'écran n'annonce pas le contenu d'une région qui apparaît déjà remplie.

**La session dans le navigateur.** `session.js` garde le jeton et un profil réduit (identifiant, pseudonyme, avatar, rôle) dans `localStorage`, **sans l'e-mail** : une donnée personnelle de moins lisible par un script injecté. Si `localStorage` est indisponible (navigation privée stricte), la session vit en mémoire au lieu de faire planter l'application.

**Les styles.** Les composants de nyx-sass (bouton, champ, bandeau) sont arrivés en S2-10 (§ 4.33). En attendant, un fichier d'attente reprenait les classes `.nyx-*` des maquettes : les écrans n'ont presque pas changé quand il a été supprimé.

**Comment c'est testé.** La nouvelle classe `ApiTestCase` fabrique une vraie requête HTTP (`Request::create`) et la fait passer dans le noyau, avec ses middlewares, son routeur et la base PostgreSQL de test. L'horloge est figée (`FrozenClock`) : le test avance le temps de 61 min, de 25 h, sans attendre.
- **INT-AUTH-01** : inscription, profil exact, aucun hash ni jeton en base en clair, événement émis après validation ; chaque règle de validation ; 409 sur les deux champs.
- **INT-AUTH-02** : connexion ; trois échecs aux réponses identiques octet pour octet ; 11ᵉ essai en 429 avec `Retry-After: 60`, une autre IP passe, et l'accès revient 60 s plus tard.
- **INT-AUTH-03** : la déconnexion ne révoque que le jeton courant ; jetons expirés, inconnus ou d'un compte supprimé en 401 ; expiration glissante jusqu'au plafond de 24 h ; `last_seen_at` une fois par minute.
- **JS-AUTH-01 à 05** (Node, sans navigateur) : règles et messages du formulaire, traduction des erreurs du serveur, session sans e-mail, file de notifications, `safeReturn`.

Un parcours dans Chrome, piloté par le protocole DevTools, a vérifié 31 points de bout en bout : redirections, titres, lien d'évitement au premier Tab, focus après une erreur, envoi par Entrée, connexion puis déconnexion (l'ancien jeton reçoit bien 401), inscription, thèmes clair et sombre comparés à la maquette E1.

**Contre-épreuves.** 20 défauts introduits exprès (15 dans l'API, 5 dans le client), 20 détectés : par exemple un jeton stocké en clair, un jeton encore accepté à l'instant exact de son expiration, un glissement sans plafond, l'événement émis pendant la transaction, une déconnexion qui ferme toutes les sessions, une redirection ouverte par `retour`, l'e-mail recopié dans le navigateur. Le hash leurre n'a pas de contre-épreuve : son seul effet est le temps de réponse, que les tests ne mesurent pas.

### 4.26 Le profil : pseudonyme, avatar, statistiques (S2-03)

> Fichiers : [ProfileController.php](apps/ludo/api/src/Account/ProfileController.php), [DatabaseAccountRepository.php](apps/ludo/api/src/Account/DatabaseAccountRepository.php) (méthode `stats()`), [AccountRules.php](apps/ludo/api/src/Account/AccountRules.php), [profile-page.js](apps/ludo/web/src/pages/profile-page.js), [avatar-choice.js](apps/ludo/web/src/ui/avatar-choice.js), [profile.js](apps/ludo/web/src/account/profile.js). Tests : [ProfileTest.php](apps/ludo/api/tests/Account/ProfileTest.php) et [profile.test.js](apps/ludo/web/tests/profile.test.js).

**Le problème.** La user story US-03 : « modifier mon pseudonyme et mon avatar et voir mes statistiques ». Le ticket ajoute deux critères précis : l'avatar se choisit **au clavier**, et les statistiques sont **calculées par une requête d'agrégation** (pas stockées).

**Les trois routes.**

| Route | Réponse | Ce qui se passe |
|---|---|---|
| `GET /api/me` | 200 + `Me` | Profil du joueur connecté : pseudonyme, avatar, **e-mail**, rôle, statistiques, partie en cours. `Cache-Control: no-store` |
| `PATCH /api/me` | 200 + `Me` | Modifie le pseudonyme et/ou l'avatar (droit de rectification du RGPD) |
| `GET /api/avatars` | 200 + `{data}` | Les 6 avatars. **Publique** et en cache un jour (`public, max-age=86400`) : c'est une donnée de référence |

L'e-mail n'est renvoyé qu'à son propriétaire, d'où le `no-store` : aucun cache (navigateur, proxy) ne doit garder une réponse qui contient une donnée personnelle. Les trois routes partagent la **limite générale** de 120 requêtes par minute (`RATE_LIMIT_PER_MINUTE`) : un seul compteur pour toutes ces routes, par compte quand il y a un jeton, par adresse IP sinon. Au-delà : 429 avec `Retry-After`.

**La requête d'agrégation.**

```sql
SELECT COUNT(*) AS games_played,
       COUNT(*) FILTER (WHERE gp.final_rank = 1) AS wins
  FROM game_players gp
  JOIN games g ON g.id = gp.game_id
 WHERE gp.user_id = :id AND g.status = 'finished'
```

- `COUNT(*)` compte les lignes : une par partie terminée du joueur.
- `COUNT(*) FILTER (WHERE …)` est une fonction d'agrégation **filtrée** (PostgreSQL) : elle compte, dans le même passage, seulement les lignes où le joueur a fini premier. Sans `FILTER`, il faudrait deux requêtes ou un `SUM(CASE WHEN … THEN 1 ELSE 0 END)`, moins lisible.
- L'index `game_players_user_idx` (créé en S2-01) trouve directement les lignes du joueur.
- Le taux de victoire est calculé en PHP (`round(victoires / parties, 4)`), 0 sans partie (le contrat l'exige, et on évite une division par zéro).

**Ce qui compte, ce qui ne compte pas.** Une partie **annulée** ou **en cours** ne compte pas. Une partie terminée **après un abandon ou une exclusion** compte comme jouée et perdue : les règles (§ 9.3) classent ce joueur dernier, il a donc un rang. Sinon, un joueur pourrait protéger son taux de victoire en quittant les parties qu'il est en train de perdre. C'est une règle déduite, marquée « à valider ».

**Pourquoi ne pas stocker des compteurs dans `users` ?** Ce serait recopier une information déjà présente dans `game_players` : la base ne serait plus en 3FN, et les deux pourraient diverger (une fin de partie enregistrée mais un compteur pas mis à jour). La requête ne lit que les lignes d'un joueur (une centaine au plus), ce qui reste immédiat. La même méthode `stats()` servira au profil public (US-23).

**La modification (PATCH).** Les contrôles suivent le même ordre qu'à l'inscription :
1. **normalisation** : espaces retirés autour du pseudonyme ;
2. **format** : 422 `VALIDATION_FAILED`, tous les champs fautifs d'un coup. Les règles du pseudonyme sont écrites **une seule fois** dans `AccountRules::NICKNAME` et utilisées par l'inscription et par le profil : les deux ne peuvent pas diverger. L'avatar doit être un entier (`integer_between`), puis faire partie de la liste lue en base (`in`) ;
3. **unicité** : 409 `VALUE_TAKEN` si le pseudonyme appartient à un **autre** compte (`WHERE nickname = :nickname AND id <> :id`). Renvoyer son propre pseudonyme est accepté ;
4. **écriture** : un seul `UPDATE … SET nickname = COALESCE(:nickname, nickname), avatar_id = COALESCE(:avatar, avatar_id)`. `COALESCE` garde la valeur en base quand le paramètre est `null`, c'est-à-dire quand le champ n'a pas été envoyé. Une seule instruction est atomique : pas besoin de transaction. Si deux joueurs prennent le même pseudonyme au même instant, la contrainte unique de la base tranche et l'API répond aussi 409.

Un PATCH **sans aucun champ** est refusé (422, règle `required` sur les deux champs) : le contrat exige au moins un champ. Un champ inconnu (`role`) est ignoré par le `Validator` : un joueur ne peut pas se donner le rôle d'administrateur.

**L'écran `/profil`.**
- **Chargement** : le profil et la liste des avatars sont demandés **en parallèle** (`Promise.all`). Le titre « Profil de … » vient déjà de la session : le routeur y met le focus à l'arrivée, sans attendre le réseau. Pendant le chargement, un message `role="status"` ; en cas d'échec, un bandeau avec « Réessayer ».
- **Le choix de l'avatar au clavier** (critère du ticket) : ce sont des **boutons radio natifs** dans un `<fieldset>` avec la légende « Avatar ». Le navigateur gère tout seul le clavier : Tab entre dans le groupe **une seule fois**, sur l'option cochée ; les flèches changent l'option et la cochent ; Entrée envoie le formulaire. Le lecteur d'écran annonce « Loup, bouton radio, coché, 3 sur 6 ». Le bouton radio lui-même est masqué à l'écran (mais pas aux lecteurs d'écran) : c'est l'étiquette entière qui sert de cible. L'option cochée se voit par trois moyens, jamais la couleur seule : bordure épaisse, fond teinté et coche. L'anneau de focus est dessiné sur l'étiquette grâce au sélecteur `:has(:focus-visible)`.
- **L'avatar** est un disque avec l'**initiale de l'animal**, car le projet n'a pas d'images d'animaux. Chat, Corbeau et Cerf ont la même initiale : le disque est donc **décoratif** (`aria-hidden`), et le nom de l'animal est toujours écrit à côté. La maquette montrait l'initiale du pseudonyme ; avec elle, changer d'avatar ne changerait rien à l'écran.
- **Enregistrer** : seuls les champs modifiés partent (`profileChanges`) ; si rien n'a changé, la notification « Aucune modification à enregistrer » évite une requête inutile. Les erreurs s'affichent comme à l'inscription (bandeau `role="alert"`, message sous le champ, focus sur le premier champ fautif). Après un succès, `session.update()` met à jour la session : l'en-tête affiche aussitôt le nouveau pseudonyme et le nouvel avatar. `update()` ignore un profil d'un autre compte (une réponse arrivée après un changement de session).
- **Jeton expiré** : un 401 au chargement ou à l'envoi ferme la session et renvoie à `/connexion?retour=%2Fprofil`, avec la notification « Votre session a expiré ».
- **Les statistiques** sont une liste de définitions (`<dl>`, `<dt>` pour le libellé, `<dd>` pour la valeur) : un lecteur d'écran lit « Victoires, 16 ». Le pourcentage est écrit à la main (`33 %` avec une espace fine insécable) plutôt qu'avec `Intl.NumberFormat` : selon la version des données de langue, Intl met une espace insécable normale ou fine, et le test ne serait pas reproductible.
- **L'en-tête** a maintenant une navigation « Salon », « Profil ». La page courante porte `aria-current="page"` (annoncée « page actuelle ») et elle est soulignée et en gras.

**Comment c'est testé.**
- **INT-PROFILE-01** : un jeu de parties construit pour piéger les erreurs probables (une partie annulée, une partie en cours, la partie d'un autre joueur, un abandon dans une partie terminée) ; profil exact, `no-store`, 401 sans jeton ou avec un jeton révoqué ; les statistiques d'un autre joueur ne se mélangent pas.
- **INT-PROFILE-02** : modification des deux champs, d'un seul, son propre pseudonyme, changement de casse ; neuf cas de 422 ; 409 sans rien écrire (même pas l'avatar envoyé avec) ; 401 et 415.
- **INT-PROFILE-03** : avatars publics et en cache ; limite générale (le 121ᵉ appel reçoit 429, alors que le même poste avec un jeton passe encore : le compteur est celui du compte).
- **JS-PROFILE-01 à 03** (Node) : règles du formulaire, champs envoyés, messages d'erreur, pourcentage et « Membre depuis », mise à jour de la session.
- Un **parcours dans Chrome** a vérifié 35 points : redirection et retour après connexion, statistiques égales à une requête SQL **écrite autrement** (`SUM(CASE …)`), avatar choisi au clavier (Tab, flèche droite, Entrée), erreurs, en-tête mis à jour, jeton expiré, absence de défilement horizontal à 375 px, thèmes clair et sombre comparés à la maquette E6. Le parcours de S2-02 passe toujours (31 sur 31).

**Contre-épreuves.** 23 défauts introduits exprès, 23 détectés. Par exemple : compter les parties annulées, compter les deux premières places comme des victoires, oublier les abandons, ne pas filtrer par joueur, ne pas arrondir le taux, refuser son propre pseudonyme, remettre à `null` un champ absent, accepter un PATCH vide, mettre le profil en cache, retirer la limite de débit, compter la limite par IP malgré le jeton, et côté client lire la date dans le fuseau de la machine ou laisser la session accepter le profil d'un autre compte.

**Ce qui reste.** L'onglet « Historique » de la maquette arrive avec S3-06 (`GET /api/me/games`), la page des données personnelles avec S3-14, le profil public d'un autre joueur avec US-23.

### 4.27 Le salon : parties ouvertes, création, code d'invitation (S2-04)

> Fichiers : [LobbyController.php](apps/ludo/api/src/Lobby/LobbyController.php), [DatabaseGameRoomRepository.php](apps/ludo/api/src/Lobby/DatabaseGameRoomRepository.php), [RandomInviteCodeGenerator.php](apps/ludo/api/src/Lobby/RandomInviteCodeGenerator.php), [poller.js](frameworks/nyx-js/src/sync/poller.js) (nyx-js), [lobby-page.js](apps/ludo/web/src/pages/lobby-page.js), [room-page.js](apps/ludo/web/src/pages/room-page.js), [lobby.js](apps/ludo/web/src/lobby/lobby.js), [seat-marker.js](apps/ludo/web/src/ui/seat-marker.js), [_salon.scss](apps/ludo/web/styles/_salon.scss). Tests : [LobbyTest.php](apps/ludo/api/tests/Lobby/LobbyTest.php), [lobby.test.js](apps/ludo/web/tests/lobby.test.js), [poller.test.js](frameworks/nyx-js/tests/sync/poller.test.js).

**Le problème.** Trois user stories : US-04 « voir les parties ouvertes **sans recharger** », US-05 « créer une partie publique ou privée », US-06 « rejoindre par code ». Le ticket fixe trois critères : une partie créée **apparaît chez les autres sans rechargement**, le **code privé est à usage contrôlé**, et les **filtres ne font aucun appel au serveur**.

**Les trois routes.**

| Route | Réponse | Ce qui se passe |
|---|---|---|
| `GET /api/games` | 200 + `Lobby` ou **304** | Parties **publiques** en attente (`waiting`, `ready`), les plus récentes d'abord, et joueurs en ligne (vus il y a moins de 2 minutes). Empreinte `ETag` |
| `POST /api/games` | 201 + `GameView` | Crée la salle : le créateur est hôte, joueur 1, Rouge. Partie privée : un code de 6 caractères |
| `POST /api/games/join` | 200 + `GameView` | Rejoindre par `{"gameId": 42}` (depuis la liste) ou par `{"code": "K7M2QX"}` |

**« Sans rechargement » : l'interrogation courte et l'`ETag`.** Le salon n'a pas de numéro de version : il change pour des raisons variées (une partie créée, un joueur qui arrive, quelqu'un qui se connecte). Le serveur calcule donc la réponse, en fait une **empreinte** (SHA-1 du corps) et l'envoie dans l'en-tête `ETag`. Toutes les 3 s, le client redemande le salon en renvoyant cette empreinte dans `If-None-Match`. Si rien n'a changé, la réponse est **304**, sans corps (quelques centaines d'octets). Deux détails rendent cela efficace :
- le corps ne contient **pas l'heure du serveur** : sinon l'empreinte changerait à chaque seconde et il n'y aurait jamais de 304 ;
- les joueurs en ligne sont triés **par pseudonyme**, pas par heure de dernière visite : l'ordre ne bouge pas quand quelqu'un rafraîchit sa page.

Le client HTTP de nyx-js (S1-12) gère déjà l'`ETag` : avec `{ cache: 'etag' }`, sur un 304, il renvoie **le même objet** que la fois précédente. La page compare donc simplement `response === this.lastResponse` : même objet, rien à redessiner.

**Le `Poller` (nyx-js).** C'est la boucle d'interrogation, écrite dans le framework (elle ne connaît pas le jeu : elle reçoit une fonction `task`). Elle était prévue pour S2-06 ; le salon en a besoin dès maintenant, elle est donc livrée ici.
- **Pas de chevauchement** : une boucle de `setTimeout` (jamais `setInterval`) programme la requête suivante **après** la fin de la précédente. En 3G lente, l'intervalle réel devient « 3 s + temps de réponse », et les requêtes ne s'empilent jamais.
- **Onglet masqué** (`visibilitychange`) ou **hors ligne** (`offline`) : pause, aucune requête ; au retour, interrogation **immédiate**.
- **Échec** : l'attente double (6 s, 12 s, 24 s, puis 30 s au plus) avec **±20 % d'aléa**, pour que tous les joueurs coupés en même temps ne reviennent pas à la même milliseconde ; un succès remet le rythme normal.
- `now()` force une interrogation (si une requête est en cours, juste après elle) ; `setInterval(ms)` change le rythme ; `stop()` annule la requête en cours par un `AbortSignal` et retire les écouteurs. Une annulation n'est pas une erreur : elle n'est pas signalée.
- Les tests remplacent `setTimeout` par une **horloge factice** et le hasard par une fonction fixe : on vérifie à la milliseconde près les attentes 2 s, 4 s, 8 s, 16 s, 30 s.

**« Connexion perdue ».** Un échec isolé est normal en 3G : le bandeau n'apparaît qu'après **2 échecs consécutifs**, ou tout de suite si le navigateur signale `offline`. La liste reste affichée. Au retour, le bandeau disparaît et « Connexion rétablie » est annoncé **une fois** (pas une annonce par essai).

**Filtres sans appel serveur.** La recherche (sur le pseudonyme de l'hôte, sans tenir compte des accents ni des majuscules) et le tri (« Plus récentes », « Places libres », « Bientôt complètes ») sont des **fonctions pures** de [lobby.js](apps/ludo/web/src/lobby/lobby.js), appliquées à la liste déjà reçue. Elles ne modifient pas la liste d'origine (elles travaillent sur une copie filtrée). Le parcours Chrome vérifie qu'aucune requête nouvelle ne part quand on tape ou qu'on change le tri : les seules requêtes restent celles de l'interrogation, toujours à la même adresse.

**Créer une partie.** Tout se passe dans **une transaction** :
1. `SELECT … FROM users WHERE id = :id FOR UPDATE` **verrouille la ligne du joueur** : deux clics simultanés sur « Créer » passent l'un après l'autre ;
2. si le joueur est déjà dans une partie non terminée : 409 `ALREADY_IN_GAME`, avec l'identifiant de cette partie dans `details.gameId` (le client affiche un lien « Retourner à votre salle ») ;
3. partie privée : tirage du **code** ;
4. insertion de la partie et de l'hôte (place 1, Rouge).

**Le code d'invitation.** Six caractères tirés avec `random_int` (jamais `rand`) dans un alphabet de 32 signes **sans 0, O, 1 ni I**, qu'on confond à la lecture ou à la dictée. Cela fait 32⁶ ≈ 1 milliard de codes. Le code est **unique parmi toutes les parties**, anciennes comprises : un vieux code ne doit jamais ouvrir une nouvelle salle. En cas de collision, on retire (5 essais au plus ; la probabilité d'en avoir besoin est négligeable). Le générateur est derrière une interface (`InviteCodeGeneratorInterface`) : les tests injectent des codes choisis pour provoquer une collision.

**« Code privé à usage contrôlé ».**
- Une partie privée **n'apparaît jamais** dans le salon, et son code n'est renvoyé qu'à ses membres.
- Demandée **par son identifiant** par quelqu'un qui n'en est pas membre, elle répond **404**, comme si elle n'existait pas : seul le code ouvre la porte.
- Le code d'une partie **terminée ou annulée** répond aussi 404.
- Rejoindre a sa **propre limite de débit** : 10 essais par minute et par compte (`RATE_LIMIT_JOIN_PER_MINUTE`). Avec un milliard de codes et 10 essais par minute, deviner un code au hasard prendrait des siècles.

**Rejoindre.** Le code se recopie souvent depuis un message : le serveur **retire les espaces et met en majuscules** avant de le valider. Ensuite, dans une transaction, avec le joueur puis la partie verrouillés (`FOR UPDATE`), les contrôles se font dans cet ordre :
1. partie introuvable, cachée ou finie → 404 `GAME_NOT_FOUND` ;
2. déjà membre (et partie pas commencée) → 200 et la vue de la salle : la requête est **idempotente**, un double clic ne fait rien de plus ;
3. partie commencée → 409 `GAME_ALREADY_STARTED` ;
4. déjà dans une autre partie → 409 `ALREADY_IN_GAME` ;
5. 4 joueurs → 409 `GAME_FULL` ;
6. sinon, le joueur prend la **première place libre** (et sa couleur), la **version** de la salle augmente de 1, et une salle `ready` repasse `waiting` : le nouveau venu n'est pas prêt.

Le verrou sur la partie empêche deux joueurs de prendre la dernière place en même temps (le cas de concurrence `CONC-01` sera testé avec S2-08). Si le verrou n'est pas obtenu en 2 s : 503 `GAME_BUSY`.

**Les écrans.**
- **`/salon`** (maquette E2) : à gauche « Créer une partie » (deux boutons radio Publique / Privée dans un `fieldset`, flèches du clavier) et « Rejoindre par code » ; à droite les parties ouvertes, avec recherche et tri ; en bas, les joueurs en ligne. Chaque carte dit « Partie de X », « Créée il y a 3 min », « 2 sur 4 joueurs », et son bouton s'appelle, pour un lecteur d'écran, « Rejoindre la partie de X ». Une erreur de code s'affiche **sous le champ**, avec le focus remis dessus ; les autres refus en bandeau `role="alert"`.
- **`/salle/:id`**, salle d'attente **provisoire** : les joueurs avec leur **marqueur de siège** (forme + lettre + couleur, charte § 3.4 : cercle R, triangle V, carré J, losange B), l'hôte avec une couronne, « Pas prêt », les places libres ; le code d'invitation avec un bouton « Copier le code ». Prêt, Lancer, Quitter et la mise à jour en direct arrivent avec S2-05. Après un rechargement, la page relit `currentGameId` dans `/api/me` puis redemande la salle (rejoindre est idempotent) ; un joueur qui ouvre la salle d'un autre est renvoyé au salon avec un message.

**Comment c'est testé.**
- **INT-ROOM-01** : création publique et privée (réponse complète, `Location`, `no-store`, ligne en base), collision de code, alphabet couvert en 200 tirages, refus quand on joue déjà (une partie terminée ou abandonnée ne bloque pas), validation.
- **INT-ROOM-02** : rejoindre par un code tapé « ` k7m2 qx ` », places et couleurs successives, version, idempotence, place libérée reprise, salle `ready` remise en attente ; dix refus différents, sans rien écrire (la somme des versions reste 0).
- **INT-ROOM-03** : liste, ordre, pagination, joueurs en ligne (dans la fenêtre de 2 minutes ou juste en dehors), **aucun e-mail ni code privé** dans la réponse ; 304 tant que rien ne change ; limite de 10 essais par minute pour rejoindre.
- **JS-LOBBY-01 à 03** : filtres et tris, code normalisé et validé, messages d'erreur, « Créée il y a … » ; **JS-POLLER-01 à 03** : pas de chevauchement, pause, attente croissante et son aléa, hors ligne.
- Un **parcours dans Chrome** (43 vérifications) avec quatre comptes : une partie créée par un autre apparaît en moins de 3,5 s sans rechargement ; des 304 ; une partie privée jamais listée ; filtres sans requête ; code invalide puis inconnu ; code en minuscules avec espaces ; salle d'attente ; copie du code ; rechargement ; salle d'un autre ; connexion coupée puis rétablie ; mobile 375 px et thème sombre.

**Contre-épreuves.** 54 défauts introduits exprès, 54 détectés : par exemple lister les parties privées ou en cours, oublier le décalage de pagination, compter en ligne sans fenêtre de temps, retirer l'`ETag`, réutiliser un code déjà pris, tirer dans un alphabet ambigu, laisser créer deux parties à la fois, accepter le code d'une partie terminée, ouvrir une partie privée par son identifiant, dépasser 4 joueurs, prendre la place la plus haute, oublier la version, retirer la limite dédiée ; côté client, une recherche sensible aux accents, une liste triée sur place, un 404 affiché en bandeau ; côté `Poller`, l'attente sans plafond ou l'interrogation pendant une requête.

**Ce qui reste.** La salle d'attente complète (prêt, lancer, quitter, transfert d'hôte, mise à jour en direct) avec S2-05 ; la route `/state` versionnée avec S2-06 ; le test de concurrence de la dernière place avec S2-08 ; les invitations à une revanche dans le salon avec S3-07.

### 4.28 La salle d'attente : prêt, lancement, départ, hôte (S2-05)

> Fichiers serveur : [RoomController.php](apps/ludo/api/src/Lobby/RoomController.php), [DatabaseGameRoomRepository.php](apps/ludo/api/src/Lobby/DatabaseGameRoomRepository.php), [RoomTransaction.php](apps/ludo/api/src/Lobby/RoomTransaction.php), [ExpireRoomsCommand.php](apps/ludo/api/src/Lobby/ExpireRoomsCommand.php), [InitialDealer.php](apps/ludo/api/src/Game/InitialDealer.php), [GameViewBuilder.php](apps/ludo/api/src/Game/GameViewBuilder.php). Client : [room-page.js](apps/ludo/web/src/pages/room-page.js), [room.js](apps/ludo/web/src/lobby/room.js), [room-api.js](apps/ludo/web/src/lobby/room-api.js). Tests : [RoomTest.php](apps/ludo/api/tests/Lobby/RoomTest.php), [room.test.js](apps/ludo/web/tests/room.test.js).

**Le problème.** Deux user stories : US-07 « voir qui est là et qui est prêt, en direct » et US-08 « lancer la partie quand tout le monde est prêt ». Le ticket fixe trois critères : lancement **refusé à moins de 3 joueurs prêts**, **hôte transféré automatiquement**, **arrivées annoncées**.

**Les quatre routes.**

| Route | Réponse | Ce qui se passe |
|---|---|---|
| `POST /api/games/{id}/ready` | 200 + `GameView` | `{"isReady": true}` : on fixe une valeur, on n'inverse pas |
| `POST /api/games/{id}/leave` | 204 | Quitter la salle ; l'hôte change ou la salle est annulée si besoin |
| `POST /api/games/{id}/start` | 200 + `GameView` | L'hôte lance : tirages, puis partie `in_progress` |
| `GET /api/games/{id}/state?since=V` | 200 + `GameView` ou **304** | L'état, seulement s'il a changé depuis la version V |

**Le numéro de version.** Contrairement au salon (empreinte `ETag`), une salle a un compteur : `games.version` augmente de 1 à chaque changement. Le client envoie la dernière version reçue ; si c'est **exactement** la version actuelle, le serveur répond 304 sans construire la vue. Deux détails :
- l'**appartenance est vérifiée avant le 304** : sinon, n'importe quel joueur connecté pourrait savoir quand une partie bouge ;
- une demande qui ne change rien (« prêt » alors qu'on l'est déjà) ne crée **pas** de version : les autres clients gardent leurs 304.

Côté client, une vue n'est acceptée que si sa version est **plus grande** que celle affichée (`isNewer`). Une réponse lente, partie avant ton clic et arrivée après, ne fait donc jamais reculer l'écran.

**Le statut de la salle est toujours recalculé.** Une seule fonction, `openStatus()`, décide : `ready` si 3 ou 4 joueurs sont **tous** prêts, sinon `waiting`. Elle est appelée après chaque « prêt » et chaque départ. Exemple : à 4 joueurs dont un seul n'est pas prêt, si c'est lui qui part, les 3 autres sont tous prêts et la salle devient `ready` toute seule. Écrire la règle une seule fois évite d'oublier un cas.

**Lancer : les contrôles sont refaits par le serveur.** Le bouton désactivé n'est qu'une aide : une requête forcée arrive quand même. Sous le verrou de la partie, dans cet ordre :
1. partie inconnue ou fermée → 404 ; pas membre → 403 `NOT_A_MEMBER` ;
2. déjà lancée → 409 `GAME_ALREADY_STARTED` ;
3. pas l'hôte → 403 `NOT_HOST` ;
4. moins de 3 joueurs, ou un joueur pas prêt → 409 `NOT_ENOUGH_PLAYERS`.

Grâce au verrou, cinq clics simultanés sur « Lancer » donnent **un seul** 200 et quatre 409 (vérifié avec cinq requêtes en parallèle).

**Les tirages du lancement.** `InitialDealer` tire le premier joueur, mélange les deux paquets et donne 2 cartes Jour à chacun. Il reçoit son générateur de hasard (`Random\Randomizer`) par le constructeur :
- dans l'API, le moteur **sûr** du système, comme `random_int` ;
- dans les tests et le jeu de démonstration, un moteur **à graine**, qui redonne toujours le même tirage.

Le résultat complet est écrit dans l'événement `game_started` (table `moves`) : le premier joueur dans `params`, qui est **public** ; les mains et l'ordre des paquets dans `randomness`, qui ne sort **jamais** tel quel. Le rejeu relira ces valeurs au lieu de refaire un tirage.

**Une seule vue, par joueur.** `GameViewBuilder` est le seul endroit qui décide de ce que chacun voit : **ses** cartes, et seulement le **nombre** de cartes des autres. Salon, salle et partie passent tous par lui. Un test vérifie que la réponse d'un joueur ne contient ni la main d'un autre ni l'ordre des paquets.

**Quitter, et le transfert d'hôte.** Si l'hôte part, le rôle passe au joueur **arrivé le plus tôt** (`joined_at`, puis la plus petite place en cas d'égalité). S'il ne reste personne, la salle est annulée. Quitter deux fois répond 204 les deux fois.

**Un piège de verrou trouvé en écrivant le transfert.** Changer `games.host_user_id` fait vérifier la **clé étrangère** : PostgreSQL pose un petit verrou sur la ligne du nouvel hôte dans `users`. Or S2-04 verrouillait cette ligne avec `FOR UPDATE` pendant qu'un joueur crée ou rejoint une partie. Les deux se bloquaient, dans l'ordre inverse de notre règle (« d'abord `users`, puis `games` ») : c'est la recette d'un **interblocage**. La solution est `FOR NO KEY UPDATE` : il bloque toujours une autre écriture sur ce joueur, mais laisse passer la vérification de clé étrangère. Un test reproduit la situation avec deux connexions.

**Les salles oubliées.** Si tout le monde ferme son onglet, la salle resterait ouverte, et ses joueurs ne pourraient plus en créer d'autre (409 `ALREADY_IN_GAME`). La commande `rooms:expire`, lancée toutes les 5 minutes par le planificateur, annule les salles restées **30 minutes sans événement**. Elle n'écrit rien quand il n'y a rien à faire.

**L'écran** (maquette E3).
- **« Je suis prêt »** est une bascule : `aria-pressed` dit son état, une coche le montre. Son libellé ne change pas, sinon un lecteur d'écran entendrait deux informations contraires (« Je ne suis plus prêt, enfoncé »).
- **« Lancer la partie »** est désactivé avec `aria-disabled`, pas avec `disabled` : il reste atteignable au clavier, et sa raison lui est reliée (`aria-describedby`) : « Il faut au moins 3 joueurs prêts (2 pour l'instant). » Les autres joueurs voient « Réservé à l'hôte. »
- **« Quitter la salle »** ouvre un `<dialog>` natif : le navigateur garde le focus à l'intérieur, Échap ferme, et le focus revient sur le bouton. Le focus arrive sur « Rester », le choix sans conséquence.
- **Après le lancement**, les boutons disparaissent : le focus va sur le titre « La partie commence » au lieu de se perdre. Le plateau arrive avec S2-09.

**Les annonces.** `roomChanges(avant, après)` compare deux états et renvoie des phrases : « Noé a rejoint la salle (Jaune). », « Sami a quitté la salle. », « Vous êtes maintenant l'hôte. » C'est une fonction pure, facile à tester. Les phrases d'une même réponse forment **une seule** annonce, dans une région `aria-live="polite"` toujours présente dans la page : un lecteur d'écran ne lit que ce qui change dans une région **qui existait déjà**. Mon propre « prêt » n'est pas annoncé, car le bouton le dit.

**Une règle de plus dans le framework.** `boolean` accepte seulement `true` et `false`, pas `"true"` ni `1`. Elle est générique, donc sa place est dans nyx-php (10 règles).

**Comment c'est testé.**
- **INT-ROOM-04** (10 tests) : `ready` seulement à 3 joueurs tous prêts, répétition sans nouvelle version, refus, transfert à l'arrivée la plus ancienne, rôle gardé quand un autre part, double départ, salle vide annulée, statut après un départ, verrou du transfert, partie lancée, 304 et appartenance.
- **INT-ROOM-05** (5 tests) : refus du lancement sans rien écrire, tirages enregistrés, main privée, premier joueur tiré parmi toutes les places, salles inactives.
- **JS-ROOM-01 à 04** (15 tests) : annonces, bouton et sa raison, versions et 304, messages d'erreur.
- Un **parcours dans Chrome** (33 vérifications) avec quatre comptes : arrivée et départ annoncés, transfert d'hôte, requête forcée refusée, hors ligne puis retour, rechargement, 320 px, 390 px et 1280 px.

**Contre-épreuves.** 45 défauts introduits exprès (36 côté serveur, 9 côté client), 45 détectés : par exemple une salle prête à 2 joueurs, un « prêt » répété qui augmente la version, l'hôte jamais transféré ou donné au dernier arrivé, un 304 envoyé à un non-membre, un lancement par n'importe quel joueur, le premier joueur toujours à la place 1, des cartes dupliquées, les tirages rendus publics, une réponse ancienne acceptée. La première série en laissait survivre 2 : redistribuer le rôle d'hôte à **chaque** départ (invisible, car l'hôte est presque toujours le plus ancien) et annoncer deux fois le lancement. Un test a été ajouté pour le premier, un autre complété pour le second.

**Ce qui reste.** L'interrogation adaptative et la vérification de l'échéance (S2-06) ; le moteur, l'instantané d'état et le minuteur (S2-07 et suivants) ; le plateau (S2-09) ; quitter une partie **lancée**, refusé par un 409 jusqu'à l'abandon (S3-04) ; l'`Announcer` de nyx-js, qui remplacera la région locale (S3-09).

---

### 4.29 La synchronisation : état versionné et interrogation adaptative (S2-06)

> Fichiers : [game-sync.js](apps/ludo/web/src/sync/game-sync.js) (jeu), [poller.js](frameworks/nyx-js/src/sync/poller.js) et [http-client.js](frameworks/nyx-js/src/http/http-client.js) (framework), [GameViewBuilder.php](apps/ludo/api/src/Game/GameViewBuilder.php). Tests : [game-sync.test.js](apps/ludo/web/tests/game-sync.test.js), [poller.test.js](frameworks/nyx-js/tests/sync/poller.test.js), [RoomTest.php](apps/ludo/api/tests/Lobby/RoomTest.php).

**Le problème.** Chaque joueur doit voir ce que font les autres sans recharger la page, et sans WebSocket (interdit par le sujet, sauf en bonus). Le client redemande donc régulièrement l'état. Le ticket fixe trois critères : **aucune requête quand l'onglet est masqué**, **fréquence réduite quand rien ne change**, **reprise après une coupure du réseau**.

**Qui fait quoi.** Trois couches, chacune avec un seul rôle :

| Couche | Rôle | Connaît le jeu ? |
|---|---|---|
| `Poller` (nyx-js, livré en S2-04) | La boucle : une requête à la fois, pause, attente croissante | Non (règle d'or) |
| `GameSync` (jeu, **nouveau**) | Le rythme selon la situation, les versions, le réveil à l'échéance, « connexion perdue » | Oui |
| La page (`room-page.js`) | Affiche ce que `GameSync` lui donne (`onView`, `onLost`, `onRestored`) | Oui |

L'écran de partie (S2-09) réutilisera `GameSync` tel quel. Avant, cette logique était écrite dans la page : il aurait fallu la recopier.

**Le rythme.** Une fonction pure, `pollInterval(vue, inchangées)`, donne l'attente avant la prochaine requête :

| Situation | Attente |
|---|---|
| Salle d'attente | 2 s, puis **5 s après 30 réponses inchangées** (environ 1 minute) |
| Tour d'un autre joueur | 1 s |
| Mon tour | 3 s, plus le réveil à l'échéance |
| Partie terminée | 3 s, puis **arrêt après 100 réponses inchangées** (environ 5 minutes) |
| Salle annulée, ou partie lancée sans tour en cours (avant le moteur, S2-07) | Arrêt : rien ne peut changer |

Au moindre changement, la salle repasse à 2 s. On compte des **réponses** et non du temps : un onglet masqué n'interroge pas, donc il ne ralentit pas et n'épuise pas les 5 minutes d'après-partie. Pendant une partie, on ne ralentit jamais : un joueur peut réfléchir 25 s, et on veut voir son coup tout de suite.

**Le réveil à l'échéance.** La vue contient `turnDeadline`. `GameSync` programme une interrogation 0,5 s après, sans attendre le rythme normal. L'horloge du joueur peut être fausse : à chaque vue reçue, on mesure `serverTime − heure locale` et on corrige. Pour que cette mesure soit précise, `serverTime` est désormais donné **à la milliseconde** ; à la seconde près, l'erreur pouvait dépasser la marge de 0,5 s. Ce réveil est testé, mais il ne servira qu'avec le minuteur : aucune partie n'a encore d'échéance.

**Un seul essai HTTP par interrogation.** `HttpClient` réessaie jusqu'à 3 fois après un échec. C'est utile pour une action, mais pas ici, puisque le `Poller` réessaie déjà. Les deux ensemble multipliaient les requêtes pendant une panne, pouvaient en envoyer depuis un onglet qui venait d'être masqué, et retardaient le bandeau. Une requête accepte donc une option `maxAttempts` ; l'interrogation du salon et de la salle passe `1`.

**Quand le serveur demande d'attendre (429).** Sa réponse contient `Retry-After`. Le `Poller` attend au moins ce délai, avec un plafond de 30 s. Un 429 n'est **pas** une connexion perdue : le serveur a répondu, donc pas de bandeau.

**Connexion perdue.** Bandeau au 2ᵉ échec de suite, ou tout de suite si le navigateur signale `offline`. Une seule annonce à la perte, une seule au retour. Au retour, l'interrogation part immédiatement avec la dernière version connue ; le serveur répond avec l'état complet : rien à rejouer, pas de rechargement.

**Ce qui n'est pas livré ici.** L'étape 3 du protocole, « si l'échéance est dépassée, le serveur joue l'action automatique », demande le moteur de règles (S2-07) et le minuteur (S3-04).

**Un défaut ancien corrigé au passage.** Un pseudonyme long faisait déborder l'en-tête à 320 px de large (défilement horizontal, RGAA 10.11). Le parcours de la salle d'attente ne l'avait pas vu : les pseudonymes y sont tirés au hasard, et ceux de ce jour-là étaient un peu plus larges. Le nom passe maintenant à la ligne (`min-inline-size: 0; overflow-wrap: anywhere`), vérifié avec 20 caractères larges.

**Comment c'est testé.**
- **SYNC-01 à 03** (3 tests d'API) : 304 sans corps en salle et en partie, état complet si la version diffère, non-membre refusé **avant** le 304.
- **JS-SYNC-01 à 04** (16 tests, avec une fausse horloge) : rythmes, versions et onglet masqué, réveil, connexion. Ils couvrent SYNC-05, 06, 07 et 12 de la conception.
- **Chrome** (17 vérifications). Onglet réellement masqué : 0 requête en 7 s, reprise en 9 ms. Hors ligne : 0 requête en 5 s, reprise en 1,07 s sans rechargement. Serveur injoignable : bandeau après 5,5 s. 3G lente : jamais deux requêtes en parallèle. Repos : l'écart passe de 2 s à 5 s, puis revient à 2 s après un changement.

**Contre-épreuves.** 41 défauts introduits exprès (38 côté JavaScript, 3 côté PHP), 41 détectés. La première série JavaScript en laissait survivre 4 : écart d'horloge jamais enregistré, réveil absent au démarrage, réveil non annulé à l'arrêt, salon revenu à 3 essais. Des tests ont été ajoutés.

### 4.30 Le moteur de règles : décider, enregistrer, rejouer (S2-07)

> Fichiers : [apps/ludo/api/src/Rules/](apps/ludo/api/src/Rules/) (PHP), [rules.js](apps/ludo/web/src/game/rules.js) (JavaScript), [rule-cases.json](apps/ludo/shared/rule-cases.json) (cas communs). Tests : [apps/ludo/api/tests/Rules/](apps/ludo/api/tests/Rules/), [rules.test.js](apps/ludo/web/tests/rules.test.js).

**Le problème.** Le moteur doit savoir trois choses : ce qui est permis, ce qui se passe ensuite, et comment tout refaire à l'identique plus tard (rejeu). Il ne connaît ni HTTP, ni SQL, ni l'heure : on lui donne un état et une action, il répond. On dit que c'est un **domaine pur**. Avantage : on teste des parties entières en quelques secondes, sans base de données.

**Qui fait quoi.**

| Classe | Rôle | Tire au hasard ? |
|---|---|---|
| `Track` | Le plateau : case de départ de chaque place, cases sécurisées, couloir | Non |
| `MoveRules` | Les coups légaux, la valeur du dé, le lancer supplémentaire | Non |
| `GameEngine` | Vérifie l'action, lance le dé, pioche, produit les **événements** | **Oui, lui seul** |
| `GameReducer` | Applique **un** événement à l'état et rend un nouvel état | Non |
| `GameState` | L'état complet, avec `toArray` et `fromArray` pour le JSON | Non |

**L'idée centrale : l'*event sourcing*.** Le moteur ne modifie jamais l'état lui-même. Il écrit ce qui s'est passé (« le dé a donné 5 », « le Mage va en 12 »), puis le réducteur applique cette phrase. Pour rejouer une partie, on redonne les mêmes phrases au **même** réducteur :

```php
$event = new GameEvent($type, $state->round, $seat, $params, $randomness, $isAutomatic);

return new Transition($this->reducer->apply($state, $event), [...$previous, $event]);
```

Il n'y a donc pas deux codes, un pour jouer et un pour rejouer, qui pourraient se contredire (risque R07). Et comme le réducteur ne reçoit aucun générateur aléatoire, il lui est impossible de retirer un dé pendant un rejeu.

**Public et secret séparés.** Chaque événement a deux champs : `params` (visible par tous : valeur du dé, déplacement) et `randomness` (réservé au serveur : carte piochée, ordre d'un paquet remélangé). La carte piochée n'est **jamais** dans `params`.

**Un coup légal, étape par étape** (`MoveRules::moveOf`, et la même fonction en JavaScript) :
1. En base, il faut un 6 ; le personnage est posé sur sa case de départ.
2. Sinon il avance de la valeur du dé (une case de plus pour le Cheval si la valeur est impaire : *Trot*).
3. Au-delà de 56 : refusé, l'arrivée doit être exacte.
4. Une case du trajet, arrivée comprise, tenue par deux personnages d'un même adversaire : refusé (blocage).
5. Déjà deux des siens sur la case d'arrivée : refusé.
6. Un adversaire seul sur une case non sécurisée : capture. Un Chevalier ne se capture qu'avec un 6 (*Armure Lourde*).

**Pourquoi écrire les règles deux fois.** L'aperçu des coups doit être instantané, donc calculé dans le navigateur ; mais le navigateur peut être modifié, donc le serveur recalcule et décide. Le danger est que les deux versions divergent (risque R06). Trois protections :
- un **seul fichier de 42 cas**, lu par les tests PHP **et** JavaScript ;
- un balayage des 52 cases, dans les deux langages, qui retrouve exactement les 8 cases sécurisées ;
- une comparaison ponctuelle de 40 000 positions tirées au hasard (112 723 coups, 16 740 captures) : **0 écart**. Le premier passage en avait trouvé 3 098, tous sur des positions impossibles en jeu (deux adversaires différents sur une même case non sécurisée) ; les deux versions choisissent maintenant la même cible.

**L'action automatique.** Quand le minuteur expire (S3-04), `timeout` lance le dé, ou joue le personnage le plus avancé. Trois tours de suite sans aucune décision du joueur : exclusion. Une seule vraie décision dans le tour remet le compteur à zéro.

**Le piège de JSONB.** PostgreSQL ne garde pas l'ordre des clés d'un document `jsonb`. Un état relu pouvait donc avoir ses joueurs dans un autre ordre. `StateReader` et `fromArray` reconstruisent chaque tableau dans l'ordre d'origine ; un test rejoue une partie avec toutes les clés inversées.

**Ce que les simulations ont montré.** J'ai fait jouer 6 000 parties au moteur (3 ou 4 joueurs, trois façons de jouer, sans cartes) : **aucune n'est gagnée en amenant 4 personnages avant la limite de 40 tours de table**. Sans limite, la victoire arrive en médiane entre les tours 68 et 86. Avec la règle d'origine, la fin « 4 personnages arrivés » aurait été presque théorique : le classement à 40 tours aurait toujours désigné le gagnant. Options mesurées :

| Condition de victoire | Limite | Parties gagnées avant la limite |
|---|---|---|
| 4 personnages (règle d'origine) | 40 tours | 0 % |
| 3 personnages | 40 tours | 2 à 9 % |
| **2 personnages** (retenu) | 40 tours | **57 à 96 %** (médiane : tours 31 à 35) |
| 4 personnages | 80 tours | 33 à 91 %, mais parties deux fois plus longues |

**Décision du 29/12/2026 : victoire à 2 personnages**, appliquée avec S2-08 (§ 4.31) et notée dans [decisions.md](docs/pilotage/decisions.md).

**Comment c'est testé.**
- **RULE-T1 à T7** (22 cas) et **RULE-MOVE-01 à 20** (20 cas) : dans le fichier commun, en PHP et en JavaScript. RULE-MOVE-21 et 22 : les cases du plateau.
- **RULE-TURN-01 à 09** : déroulement d'un tour, refus, pioche, bonus. **RULE-AUTO-01 à 03** : action automatique, exclusion. **RULE-END-01 à 03** : victoire, limite, départs.
- **RULE-REPLAY-01** : 60 parties entières jouées au hasard, puis rejouées ; l'état est identique après chaque événement. **RULE-REPLAY-02** : l'état et l'historique survivent au passage par JSON.

**Contre-épreuves.** 71 défauts introduits exprès, 71 détectés. La première série en laissait survivre 9 : deux vérifications inutiles ont été retirées du code, et les tests ont été complétés pour les autres (cases sécurisées 34 et 47, départage du classement, ordre des clés, tour à moitié automatique).

**Ce qui n'est pas livré ici.** Le branchement à la base et à l'API est décrit au § 4.31 (S2-08). Les cartes et les capacités arrivent avec S3-02 et S3-03, les passifs du Mage et du Voleur avec S3-01, la nuit avec S3-08, l'échéance de 30 s avec S3-04.

### 4.31 Jouer un coup par l'API : verrou, version, clé d'idempotence, journal (S2-08)

> Fichiers : [GameCommandHandler.php](apps/ludo/api/src/Game/GameCommandHandler.php), [ActionController.php](apps/ludo/api/src/Game/ActionController.php), [RefusalLogMiddleware.php](apps/ludo/api/src/Game/RefusalLogMiddleware.php), [DatabaseGameRepository.php](apps/ludo/api/src/Game/DatabaseGameRepository.php). Tests : [GameActionTest.php](apps/ludo/api/tests/Game/GameActionTest.php), [cas-concurrence.mjs](scripts/cas-concurrence.mjs).

**Le problème.** Le moteur (§ 4.30) sait jouer un coup, mais il ne connaît ni la base ni les joueurs connectés. Il faut une porte d'entrée unique qui empêche quatre accidents : deux requêtes simultanées appliquées toutes les deux, un double clic compté deux fois, un coup décidé sur un état périmé, et une tricherie qui passe inaperçue.

**La route.** `POST /api/games/{gameId}/actions`, avec un corps très court et une clé en en-tête :

```http
Idempotency-Key: 6f1c2a0e-…
{ "type": "move", "character": "mage", "expectedVersion": 19 }
```

Le client n'envoie qu'une **intention**. S'il ajoute `"value": 6`, le champ est ignoré : la valeur du dé, la case d'arrivée et la capture viennent toujours du serveur.

**L'ordre des contrôles**, dans une seule transaction :

| Étape | Contrôle | Refus |
|---|---|---|
| 1 | `SELECT … FROM games … FOR UPDATE` : la partie est verrouillée | 404 `GAME_NOT_FOUND`, ou 503 `GAME_BUSY` après 2 s |
| 2 | Le joueur est membre | 403 `NOT_A_MEMBER` |
| 3 | La clé a déjà servi : on répond 200 sans rien refaire | 422 `IDEMPOTENCY_KEY_REUSED` si l'intention est différente |
| 4 | La partie est en cours | 409 `GAME_NOT_IN_PROGRESS` |
| 5 | La version attendue est la version courante | 409 `STALE_VERSION` |
| 6 | Le moteur accepte l'action | 403, 409 ou 422 selon la règle |
| 7 | Écriture des événements, de l'état et de la version + 1 | — |

**Pourquoi trois protections et pas une ?** Chacune répond à un problème différent :
- le **verrou** met les requêtes en file : la deuxième attend la première, puis lit un état à jour ;
- la **version** refuse un coup décidé sur un ancien état, même s'il arrive seul ;
- la **clé** reconnaît la même demande envoyée deux fois. Elle est vérifiée **avant** la version, car la copie d'un double clic porte forcément l'ancienne version : elle recevrait sinon une erreur alors que le coup a réussi.

**Le piège du journal.** Un refus lève une exception, qui annule la transaction. Si on écrivait le refus dans `action_logs` à l'intérieur, la ligne serait annulée elle aussi. Le journal est donc tenu par un middleware placé **autour** du contrôleur : il écrit après l'annulation, puis laisse passer le refus. Il note le joueur, la partie, le code et le contexte, **jamais le corps reçu**. Si le journal est en panne, le joueur reçoit quand même sa vraie réponse.

**Ce qui est écrit pour un coup.** Une ligne par événement dans `moves` (numéro `seq` sans trou, joueur, `params` publics, `randomness` secret), l'état complet dans `game_states`, et `games.version` augmentée de 1. Rejouer une partie, c'est relire `moves` dans l'ordre et redonner les événements au même `GameReducer`.

**Ce que voit chaque joueur.** La vue contient maintenant `board` (tour de table, positions, nombre de cartes des paquets) et `turn` (à qui, quelle étape, le dé, les coups légaux). Les cartes des autres et l'ordre des paquets n'y sont jamais. À la fin, l'état est supprimé, `board` et `turn` redeviennent `null` et `result` contient le classement.

**Un cas rare traité.** La vue lit la partie, puis son état, sans verrou. Si le coup gagnant passe entre les deux lectures, la vue aurait dit « en cours, mais au tour de personne », et l'écran aurait cessé d'interroger le serveur. Dans ce cas, la partie est relue. Un test provoque cet entrelacement à coup sûr, avec un dépôt qui joue le coup gagnant juste avant la lecture.

**La règle de victoire a changé.** Il faut maintenant amener **2 personnages** à l'arrivée, et non 4 : c'est la décision prise le 29/12 après les simulations du § 4.30. Dans le code, c'est une constante, `GameReducer::PIECES_TO_WIN`. Le jeu de démonstration suit la même règle.

**Prouver la concurrence.** Un test PHP tourne dans un seul processus : il ne peut pas envoyer deux requêtes en même temps. Le script `node scripts/cas-concurrence.mjs` le fait contre une vraie pile Docker :
- **CONC-01** : deux joueurs pour la dernière place, 5 manches, une seule arrivée à chaque fois ;
- **CONC-02** : deux requêtes, même version, clés différentes : un 200 et un 409, un seul événement ;
- **CONC-03** : quatre copies de la même requête : quatre 200, un seul événement.

Pour vérifier que le script sait échouer, j'ai retiré le verrou : CONC-01 échoue dès la première manche. J'ai ensuite retiré le contrôle de la clé : CONC-03 échoue. Le script tourne à chaque PR, dans la tâche Docker de la CI.

**Contre-épreuves.** 45 défauts introduits exprès dans le code de S2-08 : 43 détectés. Les deux autres ne changent rien d'observable aujourd'hui : le type de l'action comparé à celui de la clé (le personnage suffit à distinguer lancer et déplacement, ce ne sera plus vrai avec les cartes) et la journalisation des 404 (la partie n'existe pas, donc la base refuse la ligne).

**Ce qui n'est pas livré ici.** L'écran de jeu (S2-09), les cartes et capacités (422 `VALIDATION_FAILED` jusqu'à S3-02 et S3-03), l'échéance de 30 s et l'abandon (S3-04), l'écran de rejeu (S3-07).

### 4.32 L'écran de partie : plateau au clavier, aperçu local, une seule action (S2-09)

> Fichiers : [game-screen.js](apps/ludo/web/src/pages/game-screen.js), [ui/board.js](apps/ludo/web/src/ui/board.js), [game/preview.js](apps/ludo/web/src/game/preview.js), [game/choice.js](apps/ludo/web/src/game/choice.js), [game/intents.js](apps/ludo/web/src/game/intents.js), [game/story.js](apps/ludo/web/src/game/story.js), [grid.js](frameworks/nyx-js/src/a11y/grid.js). Styles : [_partie.scss](apps/ludo/web/styles/_partie.scss). Tests : [game.test.js](apps/ludo/web/tests/game.test.js), [grid.test.js](frameworks/nyx-js/tests/a11y/grid.test.js).

**Le problème.** Le serveur sait jouer (§ 4.31), mais personne ne voit le plateau. L'écran doit être jouable **entièrement au clavier**, montrer les coups possibles **sans appeler le serveur**, et ne jamais jouer deux fois sur un réseau lent.

**Qui fait quoi.** L'adresse reste `/salle/:id` : quand la partie commence, la même page change de contenu.

| Partie | Rôle |
|---|---|
| `RoomPage` | Interroge le serveur, envoie les actions, annonce ce qui a changé |
| `GameScreen` | Affiche la vue reçue ; rend une intention (« lancer », « déplacer le Mage ») par `onAct` |
| `Board` | Le plateau : focus, choix d'un coup |
| `game/*.js` | Fonctions pures, sans DOM : géométrie, aperçu, choix, phrases, clés |

La logique est dans des fonctions pures : elle se teste avec `node --test`, en millisecondes. Les composants ne font qu'afficher et transmettre.

**Une grille lisible par un lecteur d'écran.** Le plateau est une `grid` ARIA de 15 lignes et 89 cases : 52 cases de circuit, 20 de chemin final, 16 emplacements de base et l'arrivée. Chaque case a un nom complet : ce qu'elle est, qui s'y trouve, et le coup possible. Le fond coloré, les flèches et les numéros sont cachés aux lecteurs d'écran, car ils répètent ces noms.

**Un seul arrêt de tabulation.** Avec 89 cases, il faudrait 89 appuis sur Tab pour traverser le plateau. Une seule case porte donc `tabindex="0"`, les autres `-1` : c'est le *roving tabindex*. Les flèches déplacent le focus, Début et Fin vont aux bords de la ligne. Le plateau a des trous (les coins, le centre) : la fonction `gridTarget` de nyx-js cherche la case suivante dans la direction demandée et saute les vides. Elle ne connaît pas le jeu : elle reçoit des cellules avec une ligne et une colonne.

**Choisir un coup en deux temps.** Sur le plateau, Entrée sur un personnage le **choisit** : le focus va sur sa case d'arrivée et une flèche montre le trajet. Entrée sur cette case **joue** le coup ; Échap annule. C'est la confirmation demandée par le ticket. Dans la liste des coups, le bouton joue directement, car son texte dit déjà tout : « Chevalier : case 18 → case 23, capture du Mage vert (V) ».

**L'aperçu.** `previewMoves(vue)` prend les personnages et le dé de la vue déjà reçue, puis appelle `rules.js`, les règles JavaScript du § 4.30. Aucune requête ne part. Quand le coup est envoyé, le serveur refait tout le calcul : si l'aperçu se trompait, le joueur verrait un refus, pas un coup illégal.

**Ne jamais jouer deux fois.** Trois protections côté client :
1. pendant l'envoi, les boutons sont en `aria-disabled` et la page refuse toute autre action. On n'utilise pas `disabled` : le navigateur retirerait le focus du bouton ;
2. une touche **maintenue** (`event.repeat`) ne valide rien sur le plateau ;
3. **une clé d'idempotence par intention**, pas par essai. Si la connexion tombe, on ne sait pas si le coup a été joué. Le joueur qui redemande la même action sur la même version renvoie la **même clé** : le serveur reconnaît la demande et ne rejoue rien.

**Où va le focus ?** Quand le dé est lancé, le bouton « Lancer le dé » disparaît. Sans précaution, le focus retomberait sur `<body>` et le joueur devrait retraverser toute la page. Il va donc à la **consigne du tour**, juste avant les choix suivants. Il ne va jamais directement sur un bouton : une touche Entrée encore enfoncée l'activerait.

**Forme, lettre et couleur.** Chaque personnage a la forme de son siège, l'icône de son rôle et la lettre du siège dans une pastille. On reconnaît un personnage sans voir les couleurs. Une capture se voit au contour rouge **et** à l'épée.

**Les annonces.** À chaque réponse, les événements nouveaux sont traduits en phrases (« Sami (V) lance le dé : 4. ») et lus en **une seule** annonce. Le journal visible affiche les mêmes phrases.

**Un défaut vu seulement à l'écran.** Sur un téléphone de 360 de large, le plateau dépassait et les personnages empilés devenaient minuscules. Les tests ne pouvaient pas le voir ; la capture d'écran, si. Le plateau occupe maintenant toute la largeur, et le parcours vérifie qu'il tient en entier.

**Vérifié dans Chrome** (hors CI) :
- **deux parties complètes à 3 navigateurs, au clavier seul**, du lancement au classement : 79 et 87 déplacements, autant en base, focus jamais perdu, aucun refus affiché ;
- **3G lente** (400 ms, 400 kbit/s) : 5 validations du même coup, une seule requête ;
- coupure pendant l'envoi : le nouvel essai porte la même clé ;
- aucune barre de défilement horizontale, de 320 à 1440 de large.

**Une première partie s'est arrêtée au deuxième tour.** Cause : la connexion du troisième joueur avait reçu une erreur 500, car PHP n'arrivait pas à lire un fichier sur le disque partagé entre Windows et Docker. Le jeu n'était pas en cause, mais mon script de test continuait sans rien dire. Il s'arrête maintenant avec un message.

**Un défaut trouvé par la CI.** Les maquettes chargeaient tout le CSS du jeu. Le vrai plateau porte les mêmes noms de classes que celui des maquettes : ses styles mobiles les faisaient déborder, et l'audit de la CI a échoué. J'ai séparé un **socle** (`_socle.scss` : framework configuré et tokens), chargé par le jeu et par les maquettes ; les styles d'écran restent dans le jeu. La feuille produite pour le jeu est identique à l'octet près.

**Contre-épreuves.** 49 défauts introduits exprès dans le code de l'écran, 49 détectés. La première série en laissait passer quatre : trois tests ont été ajoutés, et une condition inutile a été retirée.

**Ce qui n'est pas livré ici.** Jouer une carte (S3-02) et une capacité (S3-03) : la main est visible, sans bouton. Le minuteur et l'abandon (S3-04), l'écran de fin complet (S3-06), la file d'annonces (S3-09).

### 4.33 Les composants : l'apparence dans nyx-sass, le comportement dans nyx-js (S2-10)

> Fichiers : [components/](frameworks/nyx-sass/src/components/) (14 blocs), [src/ui/](frameworks/nyx-js/src/ui/) (5 composants), [toasts.js](apps/ludo/web/src/ui/toasts.js), [room-page.js](apps/ludo/web/src/pages/room-page.js). Tests : [cas SASS](frameworks/nyx-sass/tests/cases/), [tests/ui/](frameworks/nyx-js/tests/ui/), page [ui.html](frameworks/nyx-js/tests/browser/ui.html).

**Le problème.** Depuis S2-02, les écrans utilisaient des styles d'attente écrits dans l'application (`_composants-provisoires.scss`). Le framework SASS n'avait donc aucun composant, et un autre projet aurait dû tout réécrire. Ce fichier est supprimé : les 14 blocs sont dans nyx-sass.

**Qui fait quoi.**

| Couche | Contient | Exemple |
|---|---|---|
| nyx-sass | L'apparence d'un élément générique | `.nyx-button`, `.nyx-modal` |
| nyx-js | Le comportement qu'on réécrirait à chaque fois | `Modal`, `Tabs` |
| Application | Ce qui n'existe que dans ce jeu | `.ludo-board`, `.ludo-seat` |

Neuf blocs sur quatorze n'ont **pas de JavaScript** : un bouton ou un tableau HTML sait déjà se comporter. Les cinq composants de nyx-js produisent exactement les classes de nyx-sass.

**Régler un bloc sans le réécrire.** Chaque bloc lit des propriétés CSS à son nom, avec une valeur par défaut. Le bouton lit `--nyx-button-bg` ; la variante « danger » ne fait que changer cette valeur. L'application fait pareil : elle agrandit les tuiles sur grand écran avec une seule ligne, `--nyx-tile-padding`. Le framework n'a donc aucune media query de largeur dans ses composants : c'est l'application qui connaît ses écrans.

**Des classes seulement.** Un sélecteur comme `button { … }` toucherait tous les boutons de la page, y compris ceux du plateau. Les composants ne visent donc que des classes. Un test le vérifie.

**La fenêtre (`Modal`).** Elle utilise l'élément `<dialog>` et sa méthode `showModal()`. Le navigateur fait alors le travail difficile : il rend le reste de la page inaccessible, garde le focus dans la fenêtre, la ferme avec Échap et rend le focus au bouton de départ. La conception prévoyait de l'écrire à la main (`FocusManager.trap()`) : c'était inutile. Le composant relie seulement cet état à la prop `open`. Dans « Quitter la salle ? », le bouton « Rester » est le premier, donc c'est lui qui reçoit le focus.

**Les onglets (`Tabs`).** Tab entre sur l'onglet actif, les flèches changent d'onglet, Début et Fin vont aux extrémités. La touche est traduite en onglet par une fonction pure, `tabTarget`. Les panneaux cachés restent dans la page avec `hidden` : un texte commencé dans une discussion n'est pas perdu.

**Les notifications (`Toaster`).**
- Trois au plus, les plus récentes.
- Une réussite ou une information part après 5 s. Un avertissement ou une erreur **reste** jusqu'à ce qu'on la ferme : on doit avoir le temps de la lire.
- La souris ou le focus sur la pile arrête tous les délais ; ils repartent ensuite de 5 s.
- Chaque type a sa couleur **et** son icône.

**Le compte à rebours (`Countdown`).** Il reçoit une **échéance**, pas une durée. À chaque affichage, il calcule « échéance moins maintenant ». S'il retirait 1 toutes les secondes, il prendrait du retard dans un onglet caché, où le navigateur ralentit les minuteurs. L'horloge peut être celle du serveur. Il signale 10 s et 5 s une seule fois chacun. Il servira au minuteur de tour (S3-04).

**Le panneau repliable (`Disclosure`).** Un titre qui contient un bouton avec `aria-expanded`, et un contenu masqué par `hidden`. Il servira au journal et à la discussion.

**Vérifier ce que Node ne voit pas.** Un test Node ne sait pas si un élément est visible. La page `ui.html` affiche tous les composants et se contrôle elle-même dans Chrome : cibles assez grandes, contenu masqué vraiment masqué, focus rendu, jauge appliquée malgré la CSP. Elle passe sous 6 réglages, de 320 à 1280 de large, dont le mode sombre et les couleurs forcées. La CI la lance à chaque PR.

**Trois défauts vus à l'écran, pas par les tests :**
- la pastille neutre était invisible sur le fond sombre : elle a maintenant une bordure ;
- l'en-tête d'un tableau triable était trop haut ;
- en couleurs forcées, un bouton en chargement semblait vide.

**Les contrastes.** Un composant crée de nouveaux couples de couleurs : le texte d'un bandeau, un bouton survolé. Le script en vérifie 13 de plus par thème, soit **149 couples, 0 échec**. Il lit aussi le thème nuit et les sièges dans le SASS du jeu : il n'y a plus de copie à tenir à jour.

**Contre-épreuves.** 70 défauts introduits exprès dans les composants, 70 détectés. La première série en laissait passer six : cinq tests ont été renforcés, et une condition inutile de `Modal` a été retirée.

**Ce qui n'est pas livré ici.** `Tabs`, `Countdown` et `Disclosure` sont prêts et testés, mais aucun écran du jeu ne les utilise encore. La file d'annonces arrive en S3-09 : d'ici là, la pile de notifications est elle-même une région `role="status"`.

### 4.34 La mini-application : prouver que les frameworks sont génériques (S2-11)

> Fichiers : [apps/todo-demo/](apps/todo-demo/README.md) ([tasks.js](apps/todo-demo/src/tasks.js), [components.js](apps/todo-demo/src/components.js), [pages.js](apps/todo-demo/src/pages.js), [main.js](apps/todo-demo/src/main.js)), [demo.mjs](scripts/demo.mjs). Tests : [tasks.test.js](apps/todo-demo/tests/tasks.test.js).

**Le problème.** Dire « mon framework est générique » ne prouve rien si une seule application l'utilise. Il en faut une deuxième, sans rapport avec le jeu : une liste de tâches, en moins de 300 lignes. Elle en fait 243.

**Ce qu'elle utilise.**

| Brique | Dans l'application |
|---|---|
| Store | Un reducer pur : ajouter, modifier, supprimer, notifier |
| Routeur | La liste (`/`), le filtre (`/?filtre=a-faire`), une tâche (`/taches/2`), la page introuvable |
| Composants | Formulaire, ligne de tâche ; `Modal` et `Toaster` repris de nyx-js |
| type_checker | `static props` : une tâche sans titre lève une erreur en développement |
| nyx-sass | Tous les styles ; l'application n'ajoute que deux règles de mise en page |

**Le vrai résultat** : je n'ai pas eu à modifier une seule ligne des frameworks. S'il avait fallu, c'est qu'une idée du jeu s'y était glissée.

**Le trajet d'une action.** On valide « Écrire le plan ». Le formulaire envoie `{ type: 'add', title }` au store. Le reducer renvoie un nouvel état. Deux abonnés réagissent : la page se redessine, et `main.js` enregistre les tâches dans le navigateur. Le formulaire ne connaît ni la liste, ni le stockage.

**Le filtre est dans l'adresse.** On peut recharger la page, partager le lien ou revenir en arrière : le filtre reste. S'il était dans l'état du composant, il serait perdu.

**Lire un stockage abîmé.** Les données du navigateur peuvent être refusées, vides ou modifiées à la main. `loadTasks` écarte tout élément mal formé et ne fait jamais planter la page.

**Un détail de focus.** Dans « À faire », cocher une tâche la fait disparaître, avec la case qui avait le focus. Un utilisateur au clavier serait renvoyé en haut du document. L'application met alors le focus sur le titre.

**Fonctionne sans le jeu.** `node scripts/demo.mjs` sert seulement l'application et nyx-js, avec la même politique de sécurité que nginx. Ni PHP, ni base de données, ni fichier `.env`. Docker ne sert qu'à compiler la feuille, au premier lancement. La CI y joue un parcours complet dans Chrome à chaque PR, et le contrôle STAT-07 refuse 300 lignes ou plus, ou une mention du jeu.

**Un test instable, et pourquoi.** Mon parcours échouait une fois sur deux. Après Échap, le navigateur ferme la fenêtre tout de suite, mais prévient l'application quelques millisecondes plus tard ; le script appuyait déjà sur Entrée. Il attend maintenant cet événement. Augmenter un délai au hasard aurait seulement caché le problème.

**Contre-épreuves.** 25 défauts introduits exprès, 25 détectés. La première série en laissait passer trois : deux contrôles ont été ajoutés et une condition inutile retirée.

### 4.35 Les webhooks : prévenir n8n sans faire attendre le joueur (S2-12)

> Fichiers : [src/Webhook/](apps/ludo/api/src/Webhook/), [src/Admin/](apps/ludo/api/src/Admin/), [HmacSigner.php](frameworks/nyx-php/src/Support/HmacSigner.php), [CurlHttpClient.php](frameworks/nyx-php/src/Support/CurlHttpClient.php), [ApiKeyMiddleware.php](frameworks/nyx-php/src/Middleware/ApiKeyMiddleware.php), [evenements-verifies.json](nocode/evenements-verifies.json). Tests : [WebhookTest.php](apps/ludo/api/tests/Webhook/WebhookTest.php), [AdminTest.php](apps/ludo/api/tests/Admin/AdminTest.php), [cas-webhooks.mjs](scripts/cas-webhooks.mjs).

**Webhook et API : deux sens.** Avec un webhook, c'est le jeu qui appelle n8n pour dire « il s'est passé ceci ». Avec les routes d'administration, c'est n8n qui appelle le jeu pour agir. Chaque sens a sa protection : une **signature** à l'aller, une **clé** au retour.

**Le trajet d'une fin de partie.**
1. Le dernier coup est enregistré, dans une transaction.
2. Après le `COMMIT` seulement, `GameFinished` est émis. Un coup annulé n'annonce donc rien.
3. L'écouteur ne travaille pas tout de suite : il se met dans la file des tâches différées.
4. Le joueur reçoit sa réponse.
5. L'écouteur prépare le contenu, le signe et l'envoie, avec 3 s d'attente au plus.
6. La tentative est écrite dans `webhook_logs`, réussie ou non.

**La signature.** `HMAC-SHA256("<horodatage>.<corps>", secret)`. n8n refait le même calcul avec le même secret :
- corps modifié → la signature ne correspond plus ;
- vieux message renvoyé → l'horodatage a plus de 5 min ;
- horodatage rajeuni à la main → il est dans la signature, donc elle ne correspond plus.

Le calcul porte sur le **corps brut**. Relire le JSON puis le réécrire changerait un espace ou un accent, et donc la signature.

**Comparer en temps constant.** Une comparaison ordinaire s'arrête au premier caractère faux. En mesurant sa durée, un attaquant pourrait deviner la signature caractère par caractère. PHP a `hash_equals`. Dans n8n, `require('crypto')` est interdit par défaut : une petite boucle compare **tous** les caractères avant de répondre.

**Si n8n est en panne.** La première tentative échoue, et le joueur ne le voit pas : inscription en 0,59 s, n8n arrêté. Le planificateur lance ensuite `webhooks:retry` chaque minute, qui réessaie après 1, 5, 15 puis 60 min. L'identifiant d'envoi (`X-Nyx-Delivery`) reste le même, pour que n8n reconnaisse un doublon ; l'horodatage et la signature sont refaits, sinon n8n refuserait le nouvel essai comme trop vieux.

**Pas de nouvelle table.** `webhook_logs` dit déjà quel envoi a échoué, quand et combien de fois : c'est à la fois le journal et la file d'attente.

**Vie privée.** Le texte d'un message signalé est envoyé, car le modérateur doit le lire. Il n'est pas copié dans le journal : il est relu dans `messages` à chaque essai. Aucune adresse e-mail ne part.

**La clé d'administration.** `X-Admin-Key` ouvre quatre routes et rien d'autre :

| Situation | Réponse |
|---|---|
| Clé absente ou fausse sur `/api/admin/*` | 401 |
| Jeton de joueur à la place de la clé | 403 : on sait qui c'est, mais il n'a pas le droit |
| Clé d'administration sur une route de jeu | 401 : une clé n'est pas un compte |
| Message jamais signalé | 404 : la clé ne sert pas à lire toutes les discussions |

La limite de débit passe **avant** la clé : essayer des clés au hasard est donc compté.

**Une valeur oubliée ferme la porte.** Un secret de moins de 32 caractères, comme `change-me-admin-key`, est refusé. Les routes d'administration répondent alors 500 et aucun webhook ne part, mais les joueurs jouent normalement.

**Le secret dans n8n.** Depuis n8n 2.0, un workflow ne lit plus les variables d'environnement. `installer-n8n.sh` crée donc un **identifiant chiffré**. Le workflow exporté dans le dépôt n'en contient que le nom.

**Ce que les tests ne pouvaient pas prouver.** Les tests PHP remplacent n8n par un faux client. Ils prouvent que je signe bien, pas que n8n comprend ma signature. `cas-webhooks.mjs` interroge le vrai n8n : 17 contrôles, rejoués par la CI.

**Contre-épreuves.** 50 défauts introduits exprès. Un seul est passé au premier essai : chaque coup annonçait une fin de partie. L'écouteur levait une erreur que seul le journal voyait. Le test vérifie maintenant qu'un coup ordinaire n'annonce rien.

**Limite.** Si PHP s'arrête entre la réponse et le premier envoi, le webhook est perdu sans trace. Il faudrait écrire l'envoi dans la transaction (patron *outbox*). Pour des alertes et un récapitulatif, le risque est acceptable.

### 4.36 La fin du Sprint 2 : version 0.2.0, campagne, anomalie mal corrigée (S2-13)

> Revue complète : [sprint-2.md](docs/pilotage/revues/sprint-2.md). Procédure : [integration-continue.md § 7](docs/architecture/integration-continue.md#7-publier-une-version-des-frameworks).

**Pourquoi 0.2.0.** Avec SemVer, un ajout compatible augmente le deuxième nombre. nyx-php contient aussi un changement incompatible : le limiteur de débit reçoit une `Connection` au lieu d'un `PDO`. Après la version 1.0.0, il faudrait passer à 2.0.0. Avant, SemVer considère que l'interface peut encore bouger : le deuxième nombre suffit, à condition de le signaler dans le CHANGELOG.

**Pourquoi les tags viennent après la fusion.** Un tag désigne un commit. La fusion par *squash* crée un nouveau commit sur `main` : c'est lui que la CI vérifie et que le tag doit désigner, pas celui de la branche.

**Une campagne n'est pas la CI.** La CI rejoue les tests automatiques à chaque PR. La campagne vérifie en plus ce que la CI ne voit pas : un clone neuf, les écrans dans Chrome, et une partie entière. **REC-01** joue tout d'un seul tenant : trois inscriptions, le salon, la salle, la partie jusqu'au gagnant, au clavier seul. Un repère posé dans la page à l'inscription est toujours là à la fin : la page n'a donc jamais été rechargée.

**L'anomalie #135, corrigée à moitié.** En S2-06, un pseudonyme long débordait de l'en-tête à 320 de large. L'en-tête avait été corrigé, pas le reste. La revue l'a montré en prenant le pire cas : 20 fois la lettre W. Le titre, les joueurs en ligne et le classement débordaient, et le journal coupait les noms.

| Propriété CSS | Effet | Où |
|---|---|---|
| `overflow-wrap: break-word` | Un mot trop long passe à la ligne | Toute la zone `.ludo-main` : la propriété s'hérite |
| `overflow-wrap: anywhere` | Idem, et la boîte peut aussi devenir plus étroite que le mot | Éléments *flex*, comme les joueurs en ligne |

La différence compte dans une boîte *flex* : elle refuse de devenir plus étroite que son mot le plus long, sauf avec `anywhere`.

**Ce que j'en retiens.** « Corrigé » se dit après avoir rejoué le cas le plus défavorable, pas un cas ordinaire. Et mesurer le défilement de la page ne suffisait pas : le journal coupait les noms sans la faire défiler. C'est la capture d'écran qui l'a montré.

**Limite.** Aucun test de la CI ne surveille encore ce défaut. L'action C3 propose d'y mettre un parcours Chrome du jeu. L'écoute avec NVDA reste aussi à faire.

### 4.37 Les passifs des quatre personnages (S3-01)

**Un passif** est un avantage permanent : le joueur n'a rien à activer. Ils sont rangés selon ce qu'ils changent.

| Passif | Ce qu'il change | Où est le code | Effet en jeu |
|---|---|---|---|
| Trot (Cheval) | La distance | `MoveRules`, `rules.js` | Oui |
| Armure Lourde (Chevalier) | Les captures permises | `MoveRules`, `rules.js` | Oui |
| Protection Arcanique (Mage) | Qui peut être visé | `TargetRules`, `targets.js` | Oui, depuis S3-02 (capacités) et S3-03 (cartes) |
| Marche Ombragée (Voleur) | Les pièges, le ciblage et la distance la nuit | Les deux | Pièges : oui, depuis S3-03 ; ciblage et distance : avec S3-08 |

**Pourquoi une classe `TargetRules` séparée ?** `MoveRules` répond à « où ce personnage peut-il aller ? ». `TargetRules` répond à « qu'est-ce qui peut l'atteindre ? ». Les cartes et les capacités poseront toutes la seconde question : la réponse est écrite une fois.

**La distance sur un circuit.** De la case 49 à la case 00, il y a 3 cases, pas 49. On prend le plus court des deux sens : `min(écart, 52 − écart)`.

```php
$gap = abs($a - $b);
return min($gap, self::LENGTH - $gap);
```

**Un piège trouvé par un mutant.** Un mutant est un défaut introduit exprès pour voir si un test échoue. J'ai retiré du JavaScript la condition « le personnage est sur le circuit », et aucun test n'a échoué. Or en JavaScript, `null` vaut 0 dans une soustraction : un personnage en base aurait été « protégé » par un Mage posé sur la case 00. Le code était juste, mais rien ne le garantissait. Le cas RULE-PASSIVE-30 le vérifie maintenant dans les deux langages.

**L'affichage.** Survoler un personnage, ou lui donner le focus, affiche son nom et son passif sous le plateau. Ce n'est pas une bulle : elle cacherait des cases voisines, et il faudrait pouvoir la fermer au clavier. Pour un lecteur d'écran, la case pointe vers le même texte avec `aria-describedby`.

**Le parcours Chrome dans la CI (action C3).** [parcours-jeu.mjs](scripts/parcours-jeu.mjs) ouvre trois navigateurs et joue au clavier, de l'inscription au gagnant, avec des pseudonymes de 20 lettres larges. Une partie entière durerait trop longtemps à chaque PR : après les premiers tours, le script avance les personnages dans la base de test, puis joue la fin à l'écran. Pour savoir s'il sert à quelque chose, j'ai remis trois défauts dans l'application : le débordement de #135, un plateau sourd à la touche Entrée, un passif qui ne s'affiche pas. Le parcours a échoué les trois fois, à l'étape attendue.

**Limite.** Le serveur ne connaît pas encore la nuit : c'est S3-08 qui la transmettra aux règles.

### 4.38 Les capacités actives : proposer et vérifier avec la même liste (S3-02)

**Une capacité** est une action choisie par le joueur, avant de lancer le dé, au plus une fois par tour.

| Personnage | Capacité | Effet | Ce qu'on choisit |
|---|---|---|---|
| Cheval | Saut d'Obstacle | Franchit un blocage au prochain déplacement du Cheval | Rien |
| Chevalier | Coup de Bouclier | Un adversaire voisin recule de 3 cases | Un personnage |
| Mage | Échange Téléporté | Échange sa place avec un personnage à 6 cases au plus | Un personnage |
| Voleur | Vol à la Tire | Prend une carte au hasard à un adversaire à 4 cases au plus | Un joueur |

**Énumérer au lieu de vérifier.** On aurait pu écrire une fonction « cette cible est-elle permise ? » pour le serveur, et une autre « quelles cibles proposer ? » pour l'écran. Elles auraient fini par se contredire. `AbilityRules::targets()` donne la **liste** des cibles possibles, avec les déplacements que chacune produirait. L'écran l'affiche ; le serveur cherche la cible demandée dedans :

```php
foreach ($this->abilities->targets($state->pieces, $seat, $character, $hands) as $target) {
    if ($target['seat'] === $targetSeat && $target['character'] === $targetCharacter) {
        // … l'action est permise : on produit l'événement ability_used
    }
}
throw new IllegalActionException('INVALID_TARGET', …);
```

Une cible trop loin, sur une case sécurisée ou protégée par un Mage n'est pas dans la liste : elle est refusée (422 `INVALID_TARGET`) sans écrire un contrôle par cas. La Protection Arcanique, livrée sans effet en S3-01, sert donc maintenant.

**Deux langages, un seul fichier de cas.** Le client a la même fonction en JavaScript ([abilities.js](apps/ludo/web/src/game/abilities.js)) pour l'aperçu. Les 49 cas RULE-ABIL-01 à 49 sont écrits une fois dans [rule-cases.json](apps/ludo/shared/rule-cases.json) et lus par les tests des deux côtés.

**L'Échange Téléporté : la règle la plus délicate.** Chaque joueur part d'une case différente, donc la même case n'est pas au même endroit du trajet de chacun. Le Mage gagne l'écart (`+5`, par exemple), la cible perd le même (`-5`). Si la cible était à 2 cases de son départ, elle se retrouverait à `-3` : derrière son départ, comme si elle avait presque fini son tour. L'échange est alors impossible. Le règlement ne le disait pas : c'est une **règle déduite**, notée dans [regles-du-jeu.md § 3.2](docs/conception/regles-du-jeu.md#32-capacités-actives).

**Le Saut d'Obstacle dure plus longtemps que l'action.** On l'active avant le dé, il sert au déplacement. L'état garde `turn.jump` jusqu'à ce que le Cheval bouge. La vue envoie `jumpReady` à tous : sans lui, l'aperçu calculé par le navigateur serait faux.

**Le Vol à la Tire et le secret.** Le hasard est tiré par le serveur. L'événement public dit qui a volé qui, jamais quelle carte. L'index tiré est enregistré à part (`randomness`), pour que le rejeu redonne la même carte. Seuls le voleur et le volé reçoivent son nom, dans leur propre vue (`me.lastStolenCard`). Un test lit la réponse envoyée au troisième joueur et vérifie que la carte n'y est pas.

**Le patron Command.** Lancer, déplacer et jouer une capacité passent par la même porte : même verrou, même contrôle de version, même clé d'idempotence. [GameAction.php](apps/ludo/api/src/Game/GameAction.php) est un objet qui représente l'intention et sait la jouer. `GameCommandHandler` n'a pas de cas particulier par action ; les cartes (S3-03) s'ajouteront de la même façon.

**Des parties déjà commencées.** Leur état enregistré n'a pas les nouveaux champs. `StateReader::flag()` lit un champ absent comme « faux ». Aucune migration n'est nécessaire.

**L'écran.** « Capacité… » ouvre deux groupes de boutons radio : le personnage, puis la cible.
- Un personnage sans cible reste atteignable et dit pourquoi : une option grisée sans raison laisse le joueur deviner.
- S'il y a plusieurs cibles, aucune n'est choisie d'avance : une action qui ne s'annule pas ne se devine pas.
- Le plateau et la liste montrent le même choix ; Échap annule et rend le focus au bouton.

**Un test qui passait pour une mauvaise raison.** Le cas RULE-ABIL-09 vérifie qu'on ne s'arrête pas sur un blocage, même avec le saut. Deux mutants ont supprimé cette règle, en PHP et en JavaScript, et le test passait encore. Le blocage du cas contenait un **Chevalier** : c'est son Armure Lourde qui refusait le coup, pas la règle testée. Le Chevalier est remplacé par un Voleur, et les deux mutants sont détectés.

**Deux pannes qui ne venaient pas du jeu.**
- *L'image Docker ne se construisait plus.* L'image officielle de PHP date de quelques jours ; elle contient la bibliothèque `musl` en version r7. Le dépôt de paquets d'Alpine, lui, avance : il ne propose plus que `musl-dev` en r9, qui exige `musl` r9. Rien n'avait changé dans mon code, et la CI de `main` est tombée en panne. La correction met les paquets à jour (`apk upgrade`) avant d'installer.
- *Un coup adverse s'affichait en 2,7 s au lieu de 2.* J'ai comparé la même API avec ses fichiers à deux endroits : 460 ms par le dossier Windows partagé avec Docker, 25 ms sur le disque du conteneur. PHP relit la date de chaque fichier à chaque requête, et ce partage est lent. Avec le code sur un volume Docker, l'affichage repasse sous 2 s.

**Limites.** La partie « piège » du Saut d'Obstacle est livrée avec les pièges (§ 4.39). Le serveur ne connaît pas encore la nuit (S3-08), donc le Voleur n'y est pas encore intouchable.

### 4.39 Les cartes et les pièges : des effets qui durent (S3-03)

**Une carte** se joue avant de lancer le dé, au plus une par tour, puis va à la défausse.

| Carte | Effet | Ce qu'on choisit | Quand l'effet se produit |
|---|---|---|---|
| Dé Pipé | On choisit la valeur du dé | 1 à 6 | Au prochain lancer |
| Sprint Double | On rejoue un tour, sans pioche | Rien | À la fin du tour |
| Renfort | Un personnage sort de la base | Un des siens | Tout de suite |
| Lancer Maudit | Le lancer d'un adversaire est divisé par 2 | Un joueur | À son prochain lancer |
| Poussée de Force | Un adversaire recule de 2 cases | Un personnage | Tout de suite |
| Frappe | Un adversaire retourne à sa base | Un personnage | Tout de suite |
| Fosse Piégée | Le joueur piégé passe un tour | Une case | Quand quelqu'un s'y arrête |
| Case à Pics | Le personnage piégé recule de 5 cases | Une case | Quand quelqu'un s'y arrête |

*Éclipse* déclenche la nuit, qui n'existe pas encore (S3-08) : la carte est visible, avec la raison qui l'empêche d'être jouée.

**La même méthode que les capacités.** `CardRules::plays()` donne **toutes les façons** de jouer une carte. Pour Dé Pipé, six ; pour un piège, une par case libre. L'écran les propose, le serveur cherche dedans le choix reçu :

```php
foreach ($this->cards->plays($card, $seat, $state->pieces, $state->traps, …) as $play) {
    if ($play === $choice) {
        // … permis : on produit l'événement card_played
    }
}
throw new IllegalActionException('INVALID_TARGET', …);
```

**Les effets qui durent sont dans l'état.** Une capacité agit tout de suite. Plusieurs cartes agissent plus tard. L'état de la partie garde donc une note : `turn.forced` (valeur choisie), `turn.sprint` (un tour bonus suit), `players.*.skip` (tour à passer), `traps` (pièges posés). Chaque note est effacée quand elle a servi.

**Le moteur décide, le réducteur applique.** `GameEngine` contrôle l'action et produit un événement : « la carte SPIKE_TRAP est posée case 14 ». `GameReducer` transforme l'ancien état en nouvel état à partir de l'événement, sans hasard ni contrôle. C'est ce qui permet le **rejeu** : relire les événements redonne la même partie. Un test joue 60 parties entières au hasard, cartes comprises, puis les reconstruit depuis leur historique et compare.

**Un piège se déclenche pendant un déplacement.** `MoveRules` calcule donc aussi le piège de la case d'arrivée. L'aperçu l'annonce avant de jouer : « Cheval : case 23 → case 29. Case à Pics : recul case 24 ». Le joueur sait ce qui l'attend.

**Passer des tours à la suite.** Si deux joueurs de suite sont tombés dans une fosse, il faut passer deux tours. `nextTurn()` s'appelle elle-même tant que le joueur suivant doit passer. Elle s'arrête toujours : chaque passage efface la note du joueur.

**La main reste secrète.** Le test INT-ACTION-11 donne à chaque joueur des cartes que personne d'autre n'a. Il lit ensuite le texte brut de toutes les réponses et y cherche les codes des autres mains. Chercher dans le texte brut, plutôt que dans un champ, détecte une fuite à n'importe quel endroit.

**L'écran.** Chaque carte a un bouton « Jouer ». Il ouvre le choix dans la carte ; les cases possibles sont entourées sur le plateau.
- La maquette prévoyait une carte entièrement cliquable. Un `<button>` efface les titres qu'il contient pour un lecteur d'écran : on ne pourrait plus passer d'une carte à l'autre par les titres.
- Un piège peut avoir plusieurs dizaines de cases possibles. Au-delà de 12 choix, une liste déroulante native remplace les boutons radio.
- Une carte impossible reste visible et dit pourquoi.

**Les cartes allongent les parties.** J'ai simulé 1 000 parties pour chaque situation :

| | 3 joueurs | 4 joueurs |
|---|---|---|
| Gagnées avant 40 tours, sans carte ni capacité | 91 % | 96 % |
| Gagnées avant 40 tours, avec | 48 % | 33 % |
| Tour où la moitié des parties serait finie, sans limite | 42 | 50 |

Presque toutes les cartes font reculer quelqu'un. Les autres parties s'arrêtent au 40e tour et le classement désigne le gagnant. La simulation vise au hasard : ce sont des ordres de grandeur.

**Deux échecs qui ne venaient pas du jeu.** Le parcours Chrome cherchait « le bouton de la zone Capacité » ; un second bouton du même style est apparu, et il prenait le mauvais. Ensuite, il attendait « 3 cartes en main » : au passage suivant, la main tirée au sort en avait déjà 3, et il continuait trop tôt. Il attend maintenant les noms exacts des cartes.

**Limites.** *Éclipse* et le Paquet Sombre attendent S3-08. Neuf cas limites ne sont pas dans le règlement : je les ai déduits et notés dans [regles-du-jeu.md § 6.2](docs/conception/regles-du-jeu.md#62-paquet-jour-30-cartes).

### 4.40 Le minuteur : faire avancer une partie sans personne (S3-04)

**Le problème.** Chaque décision doit être prise en 30 secondes. Sinon, le serveur joue à la place du joueur. Mais PHP ne tourne pas en continu : il se réveille pour répondre à une requête, puis s'arrête. Il ne peut pas « attendre 30 secondes ».

**La solution : une heure, pas un chronomètre.** La base garde l'heure limite de la décision (`games.turn_deadline`). Rien ne sonne. On compare cette heure à l'heure actuelle à chaque occasion :

| Qui regarde l'heure | Quand | Retard |
|---|---|---|
| Un joueur qui interroge l'état | Une demi-seconde après l'échéance, grâce au réveil du client | Moins d'une seconde |
| Une action ou un abandon | Avant d'être traité | Aucun |
| `timers:tick`, lancée par le planificateur | Toutes les 15 secondes | 15 secondes au plus |

La troisième ligne sert quand tous les onglets sont fermés. Sans elle, la partie resterait figée et ses joueurs ne pourraient jamais en rejoindre une autre.

**Une seule action automatique, même à quatre.** À l'échéance, les quatre navigateurs interrogent presque ensemble. Chacun voit l'heure dépassée. L'heure est donc vérifiée **deux fois** :

```php
$room = $this->rooms->lockById($gameId);                 // 1. un seul entre à la fois
if ($room === null || !$this->timer->isDue($room['turnDeadline'])) {
    return false;                                        // 2. un autre a déjà joué
}
$this->record($room, $this->engine->timeout($state), null);
```

Le premier obtient le verrou, joue, et repousse l'échéance de 30 secondes. Les suivants attendent, relisent l'échéance, voient qu'elle est dans le futur et ne font rien. CONC-04 le vérifie avec sept vraies requêtes simultanées.

**Deux transactions, pas une.** Un joueur envoie son coup à la 31e seconde. Le serveur joue l'action automatique, puis refuse le coup avec un 409. Un refus annule la transaction en cours. Si l'action automatique était dedans, elle serait annulée aussi, et le joueur suivant recommencerait la même chose. Elle a donc sa propre transaction, terminée avant de traiter le coup.

**Le nouveau délai.** Il part du moment où l'action automatique est jouée. S'il partait de l'ancienne échéance, un planificateur en retard de 14 secondes n'en laisserait que 16 au joueur suivant.
- L'abandon d'un autre joueur ne change pas l'échéance : sinon, un départ offrirait 30 secondes au joueur au trait.
- Ma première version comparait « le tour avant » et « le tour après » pour savoir si la décision était nouvelle. C'était faux : si l'adversaire est dans une fosse, son tour est passé et le même joueur rejoue. Les deux tours sont identiques, et il n'aurait pas eu de nouveau délai. Le test SYNC-17 couvre ce cas.

**Présent, absent, exclu.** Un tour entièrement automatique ajoute 1 au compteur du joueur. Une seule vraie décision le remet à zéro. À 3, il est exclu : ses personnages et ses pièges quittent le plateau, la partie continue. Les autres voient « Absent (2 tours automatiques) ». Le joueur concerné est averti avant le tour qui l'exclurait.

**Le compte à rebours.** `Countdown` (nyx-js) reçoit l'échéance et une fonction `now` qui rend l'heure **du serveur** : l'heure du poste plus l'écart mesuré à chaque réponse. Une horloge fausse de deux minutes ne change donc rien.
- Un lecteur d'écran n'entend pas chaque seconde. Il entend « Il vous reste 10 secondes » (annonce polie, qui attend la fin de la phrase en cours), puis « Plus que 5 secondes » (annonce immédiate). Seul le joueur qui doit décider est prévenu.
- La couleur n'est pas seule : une icône apparaît, et le nombre est écrit.

**Abandonner.** Le bouton est dans l'en-tête. Pendant une partie, la navigation et « Se déconnecter » disparaissent, car un clic par erreur coûterait des tours. La confirmation met le focus sur « Continuer la partie », le choix sans conséquence, et Échap annule. Le serveur accepte toujours un abandon, sans vérifier la version : on ne refuse pas à quelqu'un de partir. Le joueur parti peut regarder la partie, sans main.

**Une fenêtre qui changerait de sens.** Imagine la confirmation « Quitter la salle ? » ouverte au moment où l'hôte lance la partie. Sans précaution, elle deviendrait « Abandonner la partie ? », et le clic déjà lancé ferait perdre. `leaveMode()` dit si un départ libère une place, abandonne, ou ne veut rien dire ; quand la réponse change, la fenêtre se ferme. Il reste un cas : le clic part avant que le navigateur ne sache que la partie a commencé. C'est alors un abandon.

**Les boutons qui descendent.** Une capture à 5 secondes de la fin a montré que l'icône d'avertissement prenait de la place : le temps passait à la ligne et « Lancer le dé » descendait de 52 px, au moment où le joueur se dépêche. La place de l'icône est maintenant réservée.
- J'avais ajouté un contrôle au parcours Chrome. Il réussissait, mais aussi **avant** la correction : à cet endroit du parcours, le texte du dé est plus court et rien ne débordait. Un test qu'on n'a jamais vu échouer ne prouve rien. Je l'ai retiré et j'ai mesuré la position avec l'ancien style, puis le nouveau.

**Limites.** Une partie que personne ne regarde peut avoir jusqu'à 15 secondes de retard ; dès qu'un joueur revient, sa première interrogation la remet à l'heure. Le décalage des boutons a été mesuré à la main ; la CI ne le surveille pas.

### 4.41 La discussion : du texte écrit par des inconnus (S3-05)

**Le problème.** Les joueurs s'écrivent en salle d'attente et pendant la partie. Un message est un texte que je ne contrôle pas : il peut contenir du code, des insultes, ou arriver cent fois par minute. Et il ne doit jamais gêner un coup.

**À part de la partie.** Un message n'augmente pas la version de la partie. Sinon, écrire « salut » pendant qu'un joueur réfléchit rendrait son coup périmé (409). La discussion a donc sa propre adresse, interrogée toutes les 3 secondes. Le serveur joint une empreinte de la réponse (`ETag`) ; si rien n'a changé, il répond 304, sans contenu.

**Le danger : le HTML.** Imagine ce message : `<img src=x onerror="…">`. Collé dans la page avec `innerHTML`, il exécuterait du code chez les autres joueurs. C'est une faille **XSS**. Trois barrières :

| Barrière | Effet |
|---|---|
| Le DOM virtuel crée des nœuds **texte** | Le message s'affiche tel quel, chevrons compris |
| La CSP de nginx | Même injecté, un script en ligne ne s'exécuterait pas |
| Un contrôle statique (STAT-03) | `innerHTML` est refusé dans la CI |

Le serveur garde le texte **brut**. L'échapper avant de l'enregistrer serait une erreur : on échappe pour une destination précise. Le même texte part aussi dans un webhook JSON, où `&lt;` n'aurait aucun sens.

**Filtrer sans liste de mots.** Le serveur retire les caractères de contrôle et ceux qui inversent le sens de lecture (ils peuvent faire lire autre chose que ce qui est écrit), réduit les espaces, puis compte. Un message fait seulement de caractères invisibles est vide. Il n'y a pas de liste de gros mots : elle se contourne avec une faute d'orthographe et bloque des mots innocents. Les propos sont jugés par les joueurs, avec le signalement, puis par l'IA (S3-13).

**Limiter le débit.** 10 messages par minute et par compte. Au-delà : **429**, avec l'en-tête `Retry-After`. L'écran affiche « réessayez dans 42 secondes » et garde le texte dans le champ.

**Signaler une seule fois.** La table `message_reports` a une clé unique (message, joueur). L'insertion se fait avec `ON CONFLICT DO NOTHING` : si elle n'ajoute aucune ligne, c'est un doublon, donc un 409. Pas besoin de vérifier avant, ce qui laisserait passer deux clics simultanés.

**Deux signalements au même instant.** Le webhook annonce le nombre de signalements ; au troisième, n8n masquera le message (S3-10). Si deux joueurs signalent ensemble, chaque transaction ne voit pas l'autre : toutes deux compteraient 1. D'où le verrou :

```php
$message = $this->messages->lock($messageId, $userId);   // SELECT … FOR UPDATE : un seul à la fois
$this->messages->addReport(…);
$event = new MessageReported(…, $this->messages->reportCount($messageId), …);
$this->transaction->afterCommit(fn () => $this->events->dispatch($event));   // jamais avant le COMMIT
```

CONC-06 le vérifie avec de vraies requêtes simultanées.

**Ne pas couper la parole.** Lire chaque message à voix haute rendrait le jeu injouable avec un lecteur d'écran. La page annonce « 2 nouveaux messages dans la discussion », au plus toutes les 30 secondes. L'historique déjà présent à l'arrivée n'est pas une nouvelle.

**Ne jamais renvoyer tout seul.** Si le réseau coupe pendant l'envoi, on ne sait pas si le message est arrivé. Un coup a une clé d'idempotence, un message n'en a pas : le renvoyer pourrait l'écrire deux fois. L'écran le dit et laisse le joueur décider. Après un envoi, le message n'est pas ajouté à la main : il arrive par l'interrogation suivante, lancée aussitôt. Une seule source, donc pas de doublon.

**Un défaut, et une fausse piste.** Dans la CI, le champ de message restait introuvable au clavier pour l'hôte qui venait de créer sa salle : le panneau était replié. J'ai d'abord cru à un défaut de nyx-js et écrit un test pour le montrer. Il passait **avant** ma correction : l'hypothèse était donc fausse, et j'ai tout annulé. La vraie cause : `Disclosure` ne lit `open` qu'à sa création, et la page ouvrait le panneau juste après. Elle le fait maintenant avant le premier rendu.

**Limites.** « Signalé » est gardé en mémoire : après un rechargement, le bouton revient, et le serveur répond qu'il est déjà signalé. Un message ne compte pas comme une activité : une salle où l'on ne fait que discuter ferme quand même après 30 minutes.

### 4.42 La fin de partie, la revanche et le classement (S3-06)

**Le problème.** Une partie se termine : qui a gagné, comment, et peut-on rejouer ensemble ? Et entre tous les joueurs du site, qui est le meilleur ?

**Des statistiques calculées, pas stockées.** L'écran de fin montre les captures, les cartes jouées et les capacités utilisées. Tout est déjà dans `moves`, l'historique des coups. Je compte donc à la lecture. Une colonne « captures » serait une copie : au premier oubli de mise à jour, elle serait fausse.

**Une vue SQL.** Une vue est une requête enregistrée sous un nom. On la lit comme une table, mais elle ne contient aucune donnée : PostgreSQL refait le calcul à chaque lecture. Le cœur de `v_leaderboard` :

```sql
COUNT(*) FILTER (WHERE gp.final_rank = 1) AS wins          -- un seul passage compte parties et victoires
RANK() OVER (ORDER BY wins DESC, wins::numeric / games_played DESC) AS rank
```

`GROUP BY` réduit plusieurs lignes à une seule. Une **fonction de fenêtrage** (`OVER`) garde toutes les lignes et ajoute à chacune un calcul fait sur l'ensemble : ici, sa place.

| Joueur | Victoires | Parties | `RANK()` | `ROW_NUMBER()` |
|---|---|---|---|---|
| A | 5 | 8 | 1 | 1 |
| B | 3 | 6 | 2 | 2 |
| C | 3 | 6 | 2 | 3 |
| D | 1 | 4 | 4 | 4 |

B et C sont à égalité : leur donner 2 et 3 serait injuste. `RANK()` leur donne 2, puis passe à 4.

**Trier sans injection.** On peut trier par victoires, parties ou taux. Un nom de colonne ne peut pas être un paramètre de requête préparée. Coller la valeur reçue dans le SQL serait une faille. Le serveur possède donc quatre tris écrits à l'avance ; la valeur reçue ne fait que **choisir** l'un d'eux, et toute autre reçoit un 422.

**Des pages sans doublon.** Si deux joueurs sont à égalité et que rien ne les départage, PostgreSQL peut les rendre dans un ordre différent à chaque page : l'un apparaîtrait deux fois, l'autre jamais. Chaque tri se termine donc par le pseudonyme, qui est unique.

**La revanche est une nouvelle salle.** La partie finie n'est pas remise à zéro : son historique doit rester. Le serveur ouvre une salle privée liée à l'ancienne (`rematch_of`) et invite les autres joueurs. La version de l'ancienne partie augmente : les écrans de fin, qui interrogent encore, voient arriver la proposition et affichent « Accepter ».

**Trois joueurs cliquent « Revanche » ensemble.** Il ne faut qu'une salle. Chaque demande verrouille d'abord la ligne de la partie finie, puis regarde si une revanche existe :

```php
$game = $this->rooms->lockById($gameId);          // les autres attendent ici
$existing = $this->rooms->rematchOf($gameId);     // relu après le verrou
if ($existing !== null) { throw HttpException::conflict('REMATCH_ALREADY_PROPOSED', …, ['gameId' => $existing]); }
```

CONC-07 envoie les demandes au même instant et vérifie qu'il n'y a qu'une salle.

**Une invitation peut être périmée.** Entre l'affichage et le clic, la salle a pu être lancée ou annulée. Le statut est donc relu sous le verrou de la salle. Si elle est fermée : 409, et l'écran l'explique. Si elle est seulement pleine, l'invitation reste ouverte, car une place peut se libérer.

**L'adresse garde le réglage.** `/classement?page=2&tri=wins` : on peut recharger, partager le lien ou revenir en arrière. Changer de page place le focus sur le titre ; changer le tri le laisse sur l'en-tête, là où l'on vient de cliquer. Le tri est annoncé avec `aria-sort`.

**Une page qui se croyait encore la bonne.** De la partie finie à la salle de revanche, l'adresse passe de `/salle/12` à `/salle/13`. C'est la même page pour le DOM virtuel, qui la gardait, avec l'interrogation de l'ancienne partie. Une **clé** égale au numéro de la salle lui dit que ce n'est plus la même : il démonte l'une et crée l'autre.

**Limites.** Le profil public d'un autre joueur (`GET /api/users/{id}`), prévu au contrat mais demandé par aucun critère, n'est pas fait. La vue recalcule tout à chaque lecture ; sa vitesse sera mesurée avec S3-15.

### 4.43 Le rejeu : refaire la partie sans la rejouer au hasard (S3-07)

**Le problème.** On veut revoir une partie finie, coup par coup, exactement comme elle s'est passée. L'état de la partie a pourtant été supprimé à la fin.

**L'idée : garder les faits, pas les photos.** La table `moves` contient chaque événement : « Sami lance 4 », « le Mage va case 13 ». En partant de zéro et en appliquant les événements dans l'ordre, on retrouve l'état après chacun. C'est l'**event sourcing**, comme un relevé bancaire : le solde se recalcule à partir des opérations.

**Pourquoi c'est exact.** Deux raisons :
1. *Aucun hasard au rejeu.* Le dé, l'ordre des paquets et l'index de la carte volée ont été enregistrés au moment du tirage. Le rejeu les relit.
2. *Le même code.* Pendant la partie, `GameEngine` décide et tire au sort, puis confie l'événement à `GameReducer`, qui calcule le nouvel état. Le rejeu appelle ce même `GameReducer`. Avec deux codes, l'un finirait par diverger.

```php
foreach ($history as $index => $event) {
    $state = $this->reducer->apply($state, $event);   // état juste après cet événement
    if ($seq >= $fromSeq && $seq < $fromSeq + $limit) {
        $steps[] = $this->step($seq, $event, $state); // seulement la page demandée
    }
}
```

**Un contrôle à chaque lecture.** Le classement final est resté dans `game_players`. À la fin de la boucle, je le compare au classement reconstruit. S'ils diffèrent, la réponse est 409 `REPLAY_UNAVAILABLE`. C'est le cas des parties de démonstration : elles ont un début et une fin, mais leurs coups n'ont jamais existé.

Pour faire ce contrôle, toute l'histoire est rejouée, même si l'on ne demande que la page 2. Une partie de 311 événements revient en 185 ms, pour deux pages, sur mon poste.

**Ce qui reste secret.** Le rejeu est ouvert à tout joueur connecté. Il passe par la même projection que la partie en cours (`BoardProjection`) : nombre de cartes, jamais lesquelles. Les tirages ne sortent pas du serveur. Une partie en cours est refusée, sinon le rejeu servirait à espionner.

**Le client ne connaît pas les règles.** Il reçoit toutes les étapes, puis se promène dedans : avancer, c'est changer un numéro. Le dernier coup est trouvé en **comparant** deux étapes : tout personnage dont la position a changé reçoit une flèche. Déplacement, capture, recul ou échange de places, une seule règle suffit, et reculer marche comme avancer.

**La lecture automatique.** Un minuteur avance d'un coup par seconde. Il s'arrête à la fin, sur « Pause », et dès qu'on touche une autre commande : la règle WCAG 2.2.2 demande de pouvoir arrêter ce qui bouge tout seul. Il est aussi arrêté quand on quitte la page (`this.every` du framework).

**Au clavier et à l'oreille.**
- Le curseur est un vrai `<input type="range">` : les flèches marchent sans code. Sans aide, un lecteur d'écran dirait « 12 ». `aria-valuetext` lui fait dire « Coup 12 sur 87 : Sami (V) lance 4. »
- Un bouton annonce son coup dans une région `aria-live`. Le curseur non, il se lit déjà lui-même.
- Pendant la lecture automatique, une phrase par seconde s'empilerait : seul le coup d'arrêt est annoncé.
- À la fin, « Coup suivant » ne disparaît pas : il devient `aria-disabled`. Un bouton retiré ferait perdre le focus.

**Comment je le prouve.** INT-REPLAY-01 joue une partie entière au hasard, avec cartes, capacités et un abandon. Il note l'état après chaque action, puis compare chaque étape du rejeu à sa note. Vérifier seulement la fin laisserait passer deux erreurs qui se compensent.

**Limites.** Une partie de démonstration ne se rejoue pas. Les nuits arriveront dans le rejeu avec S3-08. L'écoute avec NVDA reste à faire (action C2).

## 5. Les techniques expliquées

> Chaque technique sera détaillée davantage (avec le vrai code du projet) au moment où on l'implémente.

### 5.1 Front Controller et cycle d'une requête PHP
**Idée** : une seule porte d'entrée (`public/index.php`) pour toutes les URL. nginx redirige tout vers ce fichier. Avantage : un seul endroit pour la sécurité, les erreurs, la configuration.
```php
<?php declare(strict_types=1);
require dirname(__DIR__, 4) . '/vendor/autoload.php';    // PSR-4 : Nyx\ et Ludo\
(new ErrorGuard($logger))->register();                    // filet : même une erreur fatale donne du JSON
$request  = Request::fromGlobals();                       // Request = objet, pas de $_POST partout
$response = $kernel->handle($request);                    // toujours du JSON, même en cas d'exception
$response->send();
$kernel->terminate();                                     // tâches différées après la réponse
```
**Patron** : *Front Controller*. Le vrai fichier : [apps/ludo/api/public/index.php](apps/ludo/api/public/index.php), détaillé au § 4.9. **À dire au jury** : « toutes les requêtes passent par le Kernel, ce qui me permet de centraliser l'authentification et la gestion des erreurs ».

### 5.2 Routeur
Associe `méthode + chemin` → contrôleur. On transforme `/games/{gameId:int}` en expression régulière `#^/games/(?P<gameId>0|[1-9][0-9]{0,18})$#D`, puis on convertit `gameId` en `int` (un nombre trop grand est refusé, pas tronqué).
- Le chemin existe mais pas pour cette méthode → **405** + en-tête `Allow: GET, POST`.
- Le chemin n'existe pas, ou un paramètre n'a pas le bon type → **404**.
- **Groupes** : `/api/games/...` partagent un préfixe et des middlewares (ex. auth).
- La première route déclarée gagne. Détails et algorithme au § 4.10.

### 5.3 Conteneur d'injection de dépendances (DI) + Reflection
**Problème** : `GameController` a besoin de `GameRepository`, qui a besoin de `Database`, qui a besoin de `Config`… Les créer à la main partout est pénible et rigide.
**Solution** : un conteneur qui lit la signature du constructeur grâce à l'**API Reflection** et crée les dépendances tout seul (*autowiring*). Version simplifiée du vrai code ([Container.php](frameworks/nyx-php/src/Container/Container.php)) :
```php
$ref = new ReflectionClass($class);
foreach ($ref->getConstructor()?->getParameters() ?? [] as $p) {
    $type = $p->getType();
    $args[] = match (true) {
        $type instanceof ReflectionNamedType && !$type->isBuiltin() && $this->has($type->getName())
            => $this->get($type->getName()),         // une classe : on la construit (récursif)
        $p->isDefaultValueAvailable() => $p->getDefaultValue(),
        default => throw new ContainerException('… déclarer une fabrique avec factory()'),
    };
}
return $ref->newInstanceArgs($args ?? []);
```
Une pile des classes en cours de construction détecte les cycles (A → B → A). Détails au § 4.11.
On lie aussi des **interfaces** à des implémentations (`TokenVerifier` → `DbTokenVerifier`) : c'est le **D** de SOLID (dépendre d'abstractions).

### 5.4 Middlewares (chaîne de responsabilité)
Des « couches d'oignon » autour du contrôleur. Chacune peut agir avant ou après, ou couper court.
```
Requête → [CORS] → [Barrière d'erreurs] → [Corps JSON] → Routeur → [Auth] → [Limite de débit] → [ETag] → Contrôleur → Réponse
```
Les trois premiers s'appliquent à toutes les requêtes ; les suivants sont choisis **par route** ou par groupe (les routes d'administration ont une clé à la place de l'auth, § 4.35). L'auth passe **avant** la limite de débit pour compter les requêtes **par compte** et non par IP (détail : [nyx-php.md](docs/architecture/nyx-php.md) § 3.3).

Le vrai code du pipeline (`Pipeline::handle`) tient en quelques lignes :
```php
$middleware = $this->middlewares[$this->position] ?? null;
if ($middleware === null) {
    return $this->last->handle($request);   // plus de middleware : le gestionnaire final
}
$next = clone $this;                         // la suite = une copie avancée d'un cran
$next->position++;
return $middleware->process($request, $next);
```
Si l'auth échoue, `AuthMiddleware` lève un 401 sans jamais appeler `$next` : le contrôleur n'est pas exécuté. **Patron** : *Chain of Responsibility*. C'est aussi un **bonus** du sujet. Détails au § 4.12.

### 5.5 Répartiteur d'événements (Observer) et webhooks signés HMAC
- Le jeu émet des événements (`game.finished`, `message.reported`, `user.registered`) sans savoir qui les écoute. Un écouteur, `WebhookListener`, les envoie à n8n (§ 4.35). **Patron** : *Observer*. On peut ajouter un écouteur sans toucher au code du jeu → « ajout sans refonte » (A2.1.C3). Le répartiteur `EventDispatcher` existe depuis S1-05 : écouteurs prioritaires (le plus haut d'abord, puis l'ordre d'inscription), propagation arrêtable, écouteurs créés par le conteneur au moment de l'envoi (§ 4.12).
- **HMAC** : on signe le corps du message avec un secret partagé : `hash_hmac('sha256', $timestamp . '.' . $body, $secret)`. n8n recalcule la signature : si elle diffère, le message est faux ou modifié. L'horodatage empêche de rejouer un vieux message. Le vrai code : § 4.35.

### 5.6 PDO, requêtes préparées, Query Builder, Repository, hydratation
- **Requête préparée** : le SQL et les valeurs voyagent séparément → **injection SQL impossible**. `$stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email'); $stmt->execute(['email' => $email]);`
- **Query Builder** : construire le SQL avec des méthodes (`->select()->where('status', '=', 'open')->orderBy(...)`), qui génèrent toujours des paramètres liés.
- **Repository** : une classe par entité qui cache le SQL (`UserRepository::findByEmail()`). Le contrôleur ne voit jamais de SQL. **Patron** : *Repository*.
- **Hydratation** : transformer une ligne SQL (tableau) en objet typé (`User`).

### 5.7 Transactions et concurrence

> Document : [docs/donnees/concurrence.md](docs/donnees/concurrence.md) (ticket S0-10).

**Le problème : la mise à jour perdue.** PHP traite plusieurs requêtes **en même temps** (un processus par requête). Si deux requêtes lisent le même état de partie, décident chacune de leur côté puis écrivent, la seconde **écrase** la première. Exemple : le jeu est ouvert dans deux onglets, et deux coups sont joués pour un seul lancer.

**Une transaction**, c'est un groupe d'écritures « tout ou rien » : `BEGIN` → écritures → `COMMIT` (tout est validé) ou `ROLLBACK` (rien ne l'est). Elle évite un état à moitié écrit, mais **seule**, elle n'empêche pas deux transactions de se marcher dessus. Il faut donc trois protections de plus :

| Protection | Comment | Contre quoi |
|---|---|---|
| **Verrou de ligne** (pessimiste) | `SELECT … FROM games WHERE id = 42 FOR UPDATE` au début de la transaction : une 2e requête sur la **même** partie **attend** le `COMMIT` de la 1re | Deux écritures simultanées (deux onglets, coup contre minuteur) |
| **Version attendue** (optimiste, côté client) | Le client envoie la version qu'il a vue ; si elle n'est plus la bonne → **409 `STALE_VERSION`** | Une décision prise sur un état **ancien** (un adversaire a abandonné entre-temps) |
| **Clé d'idempotence** | Un UUID par intention ; s'il est déjà en base, on répond « déjà fait » sans rien rejouer | Le double clic, le renvoi réseau |

**« Pessimiste » et « optimiste » : la différence.** Le verrou **pessimiste** suppose qu'un conflit **va** arriver : on prend le verrou **avant** de travailler, et les autres attendent. Le contrôle **optimiste** suppose que les conflits sont **rares** : on travaille sans verrou et on vérifie **à la fin** que personne n'a écrit entre-temps (sinon, on recommence). Ici, les conflits sont **prévisibles** : à chaque fin de minuteur, 4 joueurs interrogent en même temps. Et le calcul est lourd (moteur de règles). Le pessimiste est donc plus simple et plus sûr pour l'écriture ; l'optimiste sert seulement à détecter un état périmé côté client.

**Trois règles pour éviter les pièges :**
- **Ordre fixe des verrous** (`users` puis `games`). Sinon, deux transactions peuvent s'attendre mutuellement pour toujours : c'est l'**interblocage** (*deadlock*).
- **Aucun appel réseau dans une transaction.** L'appel à l'IA peut durer 5 s : pendant ce temps, la partie serait bloquée pour tout le monde. Les webhooks et l'IA partent **après** le `COMMIT`.
- **Délai d'attente** (`lock_timeout` de 2 s) : au-delà, on répond 503 et le client réessaie, plutôt que de rester suspendu.

**À savoir raconter à l'oral : le scénario des deux onglets** (§ 3 du document). Les deux requêtes arrivent avec la version 19. La 1re prend le verrou, joue, passe la version à 20 et valide. La 2e obtenait le verrou en attendant ; elle lit alors la version 20, voit que 19 ≠ 20 et répond 409. Résultat : un seul coup joué, et l'onglet B se met à jour.

**Comment on le teste.** Deux requêtes HTTP « simultanées » ne tombent jamais exactement au même moment, donc le test serait aléatoire. On ouvre plutôt **deux connexions PDO** dans un test PHP : la 1re verrouille sans valider, et on vérifie que la 2e attend. On valide ensuite la 1re et on observe la 2e. Le test est **reproductible** à chaque exécution.

### 5.8 Authentification par jetons opaques
À la connexion, le serveur génère `bin2hex(random_bytes(32))`, en stocke le **hash** (sha256) en base avec une date d'expiration, et renvoie le jeton au client. À chaque requête : `Authorization: Bearer <jeton>` → on hache, on cherche en base, on vérifie l'expiration. Déconnexion = révocation en base (`revoked_at`), immédiate, ce qu'un JWT ne permet pas simplement. **Expiration glissante** (ADR 003) : s'il reste moins d'une heure, le jeton est prolongé de 2 h à la requête suivante, sans dépasser 24 h depuis sa création ; un joueur actif n'est donc jamais déconnecté en pleine partie. Les mots de passe : `password_hash()` / `password_verify()` (bcrypt/argon2, salage automatique).

### 5.9 Limitation du débit (rate limiting)
Compter les requêtes par utilisateur (ou IP) sur une fenêtre de temps ; au-delà → **429 Too Many Requests** + `Retry-After` (et `details.retryAfter` dans le corps). Protège contre le spam du chat, la force brute sur la connexion et les scripts de triche.
- **Fenêtre glissante** : on compte les passages des **60 dernières secondes**, pas ceux de « la minute en cours ». Une fenêtre fixe laisserait passer le double de la limite à cheval sur deux minutes.
- **En base** (`nyx_rate_limits`), car PHP ne garde rien entre deux requêtes. Un verrou consultatif PostgreSQL par clé rend le comptage exact même avec des requêtes simultanées.
- **Deux compteurs** : le général (120 par minute et par compte, ou par IP) et celui des routes sensibles (connexion : 10 par minute et par IP).
- **Vie privée** : la clé est enregistrée sous forme d'empreinte HMAC, et les lignes disparaissent dès qu'elles sortent de la fenêtre.

Détails et algorithme au § 4.12.

### 5.10 DOM virtuel et algorithme de diff
**Idée** : modifier le vrai DOM coûte cher. On décrit l'interface en objets JS légers (`{tag:'li', props:{}, children:[...]}`), on compare l'ancienne et la nouvelle version, et on n'applique que les différences.
```js
const vnode = h('button', { class: 'nyx-button', onClick: roll }, 'Lancer le dé');
```
Règles du diff : type différent → on remplace ; même type → on met à jour les attributs puis on compare les enfants ; listes → on apparie les enfants par **clé** (`key`) pour ne pas tout recréer quand un élément est inséré au milieu. Pour déplacer le moins de nœuds possible, on garde immobiles ceux qui forment la **plus longue sous-suite croissante** d'anciennes positions (détail et exemple : §4.5). Le texte est toujours inséré via `textContent` → les données d'un joueur ne peuvent pas injecter de HTML (**protection XSS**).

### 5.11 Composants et cycle de vie
Un composant = props (données reçues) + état local + `render()`. Cycle : **montage** (`onMount` : abonnements, minuteurs) → **mises à jour** (`setState` → nouveau rendu) → **démontage** (`onUnmount`). Le framework retient les écouteurs et minuteurs enregistrés pour les **nettoyer automatiquement** : sinon, un minuteur continue de tourner sur une page quittée (fuite mémoire, appels réseau fantômes).

### 5.12 Store (état global)
Un objet central (utilisateur connecté, partie en cours) avec `getState()`, `dispatch(action)`, `subscribe(fn)`. Les composants s'abonnent à la partie qui les concerne. Les **actions asynchrones** (appel API) passent par des états `pending → success | error` → on peut afficher un chargement.

### 5.13 Routeur côté client (API History)
`history.pushState()` change l'URL sans recharger ; `popstate` gère précédent/suivant. Routes avec paramètres (`/parties/:id`), **gardes** (si non connecté → redirection vers `/connexion`), page 404. Pour l'accessibilité : après chaque navigation, le focus va sur le `<h1>` de la nouvelle page et `document.title` change (sinon un lecteur d'écran ne sait pas que la page a changé).

### 5.14 Client HTTP à base de Promises
Surcouche de `fetch` : **délai maximal** (`AbortController`), **nouvelles tentatives** avec attente croissante (seulement sur erreur réseau ou 5xx, jamais sur 4xx), erreurs normalisées, jeton ajouté automatiquement, états de chargement exposés.

### 5.15 type_checker
Vérifie au lancement que les props d'un composant ont le bon type : `{ name: T.string, score: T.number.optional, players: T.arrayOf(T.shape({...})) }`. En cas d'erreur, un message clair en mode développement. Le sujet parle d'une « version 3 minimum » qui vient du cours de JS ; faute de support, l'API proposée a été gardée (décision du 27/12/2026, voir § 4.20).

### 5.16 Synchronisation : interrogation courte adaptative + version
Le sujet interdit le WebSocket (sauf en bonus) et autorise : interrogation courte, longue, ou SSE.
- **Choix proposé** : interrogation courte avec numéro de version : `GET /games/42/state?since=17`. Si rien n'a changé → **304** (réponse vide, quasi gratuite). Sinon → nouvel état.
> Document complet : [docs/architecture/synchronisation.md](docs/architecture/synchronisation.md) (ticket S0-15). Le `Poller` de nyx-js est livré depuis S2-04 pour le salon (§ 4.27) ; la salle d'attente utilise `/state?since=` depuis S2-05 (§ 4.28) ; le rythme adaptatif et la reprise sont livrés depuis S2-06 (§ 4.29).

- **Adaptative** : on interroge vite là où l'état peut changer. Pendant le tour **d'un autre** joueur : 1 s. Pendant **mon** tour : 3 s seulement, car la réponse à chacune de mes actions contient déjà le nouvel état (le ticket disait l'inverse ; c'est corrigé). Salle d'attente : 2 s, puis 5 s quand rien ne change depuis environ une minute. **Arrêt quand l'onglet est masqué** (API Page Visibility), reprise immédiate au retour. C'est explicitement demandé par la matière JS (« sobriété des échanges »).
- **La règle de la version** : `games.version` augmente de 1, dans la même transaction, à **chaque** changement de ce que renvoie `/state`. Le serveur répond 304 **seulement** si `since` est exactement égal à la version actuelle. Toute autre valeur donne l'état complet : le client ne peut pas rester bloqué sur un état faux.
- **Un état complet, pas des différences.** Un 200 contient tout ce que voit le joueur (3 à 5 ko). Avantage : après une coupure, il n'y a rien à rejouer, on reçoit simplement l'état actuel. Ce qui s'est passé entre deux états est dans `recentEvents`, pour les annonces.
- **Le minuteur, trois déclencheurs** (côté serveur : S3-04). L'échéance est en base ; elle est vérifiée (1) à chaque interrogation, (2) avant chaque commande, (3) toutes les 15 s par la commande `timers:tick`, lancée par un petit service `scheduler` de Docker Compose. Le troisième sert quand **plus personne ne regarde** : sans lui, la partie resterait figée. Le client, lui, s'auto-réveille 0,5 s après l'échéance pour voir l'action automatique tout de suite.
- **Hors ligne.** Le `Poller` passe en attente croissante (2, 4, 8, 16, puis 30 s au plus, avec un peu d'aléatoire). Un bandeau « Connexion perdue » apparaît après 2 échecs (pas au premier : en 3G, un échec isolé est normal), avec **une seule** annonce vocale. Au retour, une interrogation immédiate redonne l'état complet.
- **L'issue inconnue.** Si la connexion tombe juste après l'envoi d'un coup, on ne sait pas s'il a été joué. On ne crée **jamais** de nouvelle clé d'idempotence pour cette intention : on réessaie avec la même, et dès qu'un état plus récent arrive, l'intention est abandonnée (elle a été jouée, ou le minuteur l'a remplacée). C'est ce qui garantit « aucune action en double » (exigence B4).
- **Salon et chat : `ETag`.** Ils n'ont pas de numéro de version. Le serveur calcule donc une **empreinte** du corps de la réponse (l'`ETag`). Le client la renvoie dans `If-None-Match` ; si elle n'a pas changé, la réponse est **304**, sans corps. Le chat n'incrémente **pas** la version de la partie : sinon un message rendrait le coup en préparation « périmé » (409).
- **Pourquoi pas l'interrogation longue ?** Avec PHP-FPM, chaque connexion en attente bloque un processus PHP. Avec 20 processus, 20 joueurs connectés suffisent à bloquer le serveur. **Pourquoi pas SSE ?** Même problème, plus un tampon de nginx à désactiver. L'interrogation courte ne tient **aucun** processus entre deux requêtes ; son seul défaut, un délai moyen d'une demi-seconde, ne compte pas dans un jeu au tour par tour avec 30 s de réflexion. On le justifiera dans l'ADR-002.
- **Charge** : au pire 80 requêtes par minute par joueur (60 pour l'état, 20 pour le chat), sous la limite de 120 ; environ 4,7 requêtes par seconde pour une partie de 4, presque toutes des 304 d'environ 200 octets.

### 5.17 SASS : tokens, maps, propriétés personnalisées, mixins, fonctions, BEM, ITCSS
- **Tokens** = les valeurs de base du design (couleurs, tailles, espacements) dans des **maps** SASS : `$spacing: (1: 0.25rem, 2: 0.5rem, 4: 1rem);`
- **Exposés en propriétés CSS** (`--nyx-space-4: 1rem;`) générées par une boucle `@each` → changeables à l'exécution, donc **thème clair/sombre** en changeant juste les variables.
- **Mixin** = bloc réutilisable (`@include breakpoint(md) { … }`, `@include focus-ring;`). **Fonction** = calcule une valeur (`rem(24)` → `1.5rem`).
- **BEM** : `.nyx-tile` (bloc), `.nyx-tile__title` (élément), `.nyx-tile--selected` (modificateur). On évite `.nyx-card` : le mot `card` ferait échouer la vérification de la règle d'or.
- **États** : stylés par l'attribut ARIA quand il existe (`[aria-invalid='true']`, `[aria-selected='true']`), pas par une classe. Le style suit alors ce qui est vraiment annoncé au lecteur d'écran.
- **ITCSS** : ordre des couches du plus général au plus spécifique (settings → tools → generic → elements → objects → components → utilities) → moins de conflits de spécificité. Détails au §4.6.
- **Modules Sass** : `@use` et `@forward` uniquement. `@import` et les fonctions globales (`map-get`) sont dépréciés depuis Dart Sass 1.80 ; la compilation utilise `--fatal-deprecation=1.80.0` pour qu'ils deviennent des erreurs.
- **`!default` et `with`** : les maps du framework sont des valeurs par défaut ; l'application les remplace au premier `@use 'nyx' with (...)`.
- **Ta règle perso** : tout en `rem`, jamais de `px`. `nyx.rem(24)` → `1.5rem` ; `nyx.rem(24px)` → erreur de compilation.
- **Réalisé en S1-14** : 7 fonctions, 9 mixins, thèmes, préférences d'accessibilité, grille, utilitaires ; voir §4.21.
- **Réalisé en S2-10** : 14 composants, réglables par des propriétés CSS à leur nom ; voir §4.33.

### 5.18 Accessibilité (RGAA)
- **Clavier** : tout doit être faisable sans souris. Le plateau est une grille où l'on se déplace avec les flèches, Entrée pour sélectionner.
- **Focus visible** : un contour bien visible (`:focus-visible`), jamais `outline: none` sans alternative.
- **Pas la couleur seule** : chaque joueur a une couleur **+ une forme + une lettre** (un daltonien doit pouvoir jouer). Rouge = cercle R, Vert = triangle V, Jaune = carré J, Bleu = losange B ([charte § 3.4](docs/maquettes/charte.md)). Même règle pour la nuit (bandeau, icône de lune, annonce) et pour l'aperçu des coups (contour, flèche, liste textuelle).
- **Cibles tactiles** : 2.75rem pour les boutons. Sur mobile, les cases du plateau sont plus petites : la liste des coups légaux en boutons pleine largeur sert de commande équivalente (critère 2.5.8).
- **ARIA live** : une zone `aria-live="polite"` où on écrit « C'est au tour de Lina » → le lecteur d'écran le lit. « **Sans rafale** » : une file d'attente qui regroupe les annonces (sinon NVDA lit 10 messages d'affilée).
- **Test réel** avec **NVDA** (gratuit, Windows).

### 5.19 Moteur de règles, serveur arbitre, aperçu client, rejeu
- **Le serveur est l'arbitre** : le client peut être modifié (console du navigateur), donc on ne lui fait jamais confiance. Toute action est revalidée côté serveur ; une action illégale → refusée + **journalisée** (table `action_logs`).
- **Aperçu côté client** (angle A) : après le lancer, le client calcule localement les coups possibles pour les surligner (réactivité, interaction locale). Le serveur les **revérifie**. Les deux utilisent la même logique (écrite deux fois, PHP et JS, testée avec les mêmes cas). Livré en S2-09 (§ 4.32).
- **Rejeu** : on stocke chaque coup **avec son résultat aléatoire** (valeur du dé, carte piochée). Pour rejouer, on part de l'état initial et on réapplique les coups dans l'ordre, sans jamais retirer au hasard. C'est le principe de l'**event sourcing**. Règles livrées en S2-07 (§ 4.30), enregistrement en base en S2-08 (§ 4.31) ; l'écran de rejeu arrive avec S3-07.

### 5.20 No code avec n8n
n8n est un outil d'automatisation visuel (comme Zapier/Make) qu'on peut auto-héberger. Un scénario = **déclencheur** (webhook reçu, horaire) → **condition** (IF) → **action** (appel HTTP, e-mail…).
- Automatisation 1 : *message signalé 3 fois* → masquage automatique via la route admin + alerte au modérateur.
- Automatisation 2 : *chaque lundi* → récapitulatif des parties de la semaine envoyé à l'équipe.
- **Sobriété** : on réagit à des événements (webhooks) au lieu d'interroger l'API toutes les minutes ; on n'envoie que les données nécessaires.
- **Outil interne** : une interface de modération qui remplace « regarder la base à la main + tableur ». La note d'amélioration doit parler des effets humains : moins d'exposition des modérateurs aux messages pénibles (SST), accessibilité de l'outil.

### 5.21 Brique d'IA
**Besoin réel** : modérer le chat (insultes, harcèlement) sans exposer un humain à chaque message. L'API PHP appelle l'API Claude (modèle léger, rapide et peu coûteux) avec **seulement** le texte du message, sans pseudonyme ni identifiant (minimisation RGPD : l’IA n’a pas besoin de savoir qui a écrit pour classer). On documente : que se passe-t-il si l'IA ne répond pas en 5 s ? (→ le message passe en file de modération humaine), le coût par message, le volume. **La clé d'API reste côté serveur**, jamais dans le JS.

### 5.22 RGPD
Registre des traitements (quelle donnée, pourquoi, combien de temps, qui la reçoit), minimisation (aucun e-mail vers l'IA ou n8n), information des joueurs, **export** de ses données et **suppression** de son compte (l'historique des parties est anonymisé pour rester cohérent).

### 5.23 Git, SemVer, CHANGELOG
- Une branche par ticket, une PR par branche, `Closes #12` dans la PR → le ticket se ferme et passe en « Terminé ».
- **Conventional Commits** : `feat(nyx-php): ajoute le routeur (#12)`.
- **SemVer** : `MAJEUR.MINEUR.CORRECTIF`. On publie v0.1.0 → v0.2.0 → v0.3.0 → v1.0.0 pour chaque framework (≥ 3 tags exigés).
- **Revue en solo** : checklist + relecture à froid + relecture assistée par un agent, tracées dans la PR (voir [CONTRIBUTING.md](CONTRIBUTING.md)).

---

## 6. Les sprints expliqués

> Dates, objectifs et tickets : [docs/pilotage/SPRINTS.md](docs/pilotage/SPRINTS.md) et [BACKLOG.md](docs/pilotage/BACKLOG.md).

### Sprint 0 — Conception (18/12 → 23/12)
**Pourquoi d'abord la conception ?** Le sujet l'impose (Étape 2 seulement après le Go/No-Go J3), et surtout : coder un moteur de règles sur des règles floues, ou une API sans contrat, mène à tout réécrire.
**Ce que tu produis** : règles v1, fiche studio/jeu, parcours + 3 séquences, machines à états, 15+ user stories, risques, MCD/MLD + dictionnaire, registre RGPD, stratégie de concurrence, OpenAPI, architecture des 3 frameworks, 8 ADR, charte, inventaire des composants, maquettes basse fidélité, stratégie de tests.
**Astuce de rythme** : tout en **Markdown + Mermaid** (diagrammes en texte rendus par GitHub) → rapide à écrire, versionné, réutilisable tel quel dans le PDF final.
**Ordre conseillé** : règles (tout en dépend) → machines à états → données → API → architecture/ADR → charte/maquettes.
**Piège** : vouloir des maquettes parfaites. La basse fidélité suffit au J3 ; la haute fidélité est au Sprint 1.
**Fini quand** : la checklist J1/J2/J3 de EXIGENCES.md est cochée et la revue du sprint est écrite.

### Sprint 1 — Frameworks v0.1.0 (24/12 → 30/12)
**Pourquoi** : le jeu ne peut être construit qu'avec les frameworks ; et la v0.1.0 doit être publiée à la fin du premier sprint de développement.
**Ce que tu produis** : Docker en une commande ; nyx-php (noyau, routeur, DI, middlewares, validation, DAL, CLI) ; nyx-js (vDOM, composants, store, routeur, client HTTP, type_checker) ; nyx-sass (tokens, mixins, fonctions, thèmes) ; CI ; 3 tags.
**Méthode** : petits incréments testés (skill `incremental-implementation` + `test-driven-development`) : écrire le cas de test, le faire passer, valider, committer.
**Piège** : sur-concevoir. Le framework doit couvrir **les besoins du jeu + les exigences du sujet**, pas plus.
**Fini quand** : CI verte, 3 tags v0.1.0, revue écrite. **Atteint le 27/12** (§4.23, [revue](docs/pilotage/revues/sprint-1.md)).

### Sprint 2 — Tranche verticale jouable (31/12 → 06/01)
**Pourquoi « vertical »** : plutôt que faire toute la BDD, puis toute l'API, puis toute l'UI, on livre un **parcours complet** qui marche de bout en bout : s'inscrire → salon → salle d'attente → partie de Ludo classique à 3. Ça réduit le risque : à la fin du sprint, on a un jeu jouable.
**Le cœur** : le moteur de règles (pur, testable) + les actions transactionnelles + la synchronisation.
**Fini quand** : une partie complète est jouée à 3 navigateurs sans rechargement ; v0.2.0. **Atteint le 29/12** (§4.36, [revue](docs/pilotage/revues/sprint-2.md)).

### Sprint 3 — Jeu complet, no code et IA (07/01 → 12/01)
**Pourquoi maintenant** : on enrichit un jeu qui marche déjà (personnages, cartes, minuteur, nuit, chat, fin, rejeu), puis on branche l'écosystème (n8n, IA, RGPD).
**Priorités** : Must d'abord (minuteur/action auto, rejeu, chat, fin de partie, n8n, IA). Le Tour Nocturne est *Could* : il passe en dernier.
**Fini quand** : démo J4 réalisée (3 navigateurs + une automatisation déclenchée) ; v0.3.0.

### Sprint 4 — Stabilisation et rendus (13/01 → 19/01)
**Pourquoi un sprint entier** : les rendus écrits (dossier 25-40 p, rapport qualité, audit RGAA, docs, vidéo) prennent beaucoup de temps. Code gelé (v1.0.0) le 17/01, les 18 et 19 servent de tampon.
**Skills utiles** : Strix pour l'audit de sécurité, `accessibility-engineering` pour l'audit, `pdf`/`pptx` pour les documents.

### Sprint 5 — Soutenance (20/01 → 26/01)
Réviser le cœur des frameworks ligne par ligne, répéter la présentation, simuler le jeu de rôles d'accompagnement.

---

## 7. Utiliser le pilotage GitHub au quotidien

Le tableau GitHub Projects [« Ludo Solo Run — Pilotage »](https://github.com/users/bechirchaben/projects/3) a :
- **Kanban** (vue par statut) : Backlog → À faire → En cours → En revue → Terminé.
- **Sprints** (vue tableau groupée par le champ « Sprint ») : le tableau des sprints.
- **Sprint en cours** (Kanban filtré sur `sprint:@current`) : ce que tu fais cette semaine, rien d'autre.
- **Roadmap** (vue calendrier sur le champ « Sprint ») : la feuille de route.

**Comment le tableau a été créé** : par le script `scripts/setup-github.mjs`, qui lit `scripts/backlog.json` (la source unique du backlog) et appelle l'API GraphQL de GitHub (création du projet, des champs, des itérations datées, des tickets) et l'API REST (labels, jalons, dépendances « bloqué par », vues). Avantage : le backlog est **versionné** dans le dépôt, et l'index lisible est généré dans `docs/pilotage/BACKLOG.md`. Les **jalons** GitHub (Milestones) reprennent les sprints avec leur date d'échéance : la page *Milestones* du dépôt montre la progression de chaque sprint en pourcentage.
- Des champs pour filtrer : **Priorité** (Must/Should/Could), **Taille** (XS→L), **Partie** du sujet (A1…Q4).

**Ta routine** :
1. Début de sprint : passer les tickets du sprint de « Backlog » à « À faire ».
2. Prendre un ticket → « En cours » → `git switch -c feat/<n°>-<slug>`.
3. PR ouverte → « En revue ». PR fusionnée avec `Closes #n` → « Terminé » automatiquement (avec le workflow intégré du projet activé).
4. Fin de sprint : revue + rétro dans `docs/pilotage/revues/sprint-N.md`.

Chaque ticket contient : description, critères d'acceptation, vérification, dépendances (relation « bloqué par »), skills utiles.

---

## 8. Les skills d'assistant et quand les utiliser

| Skill | Ce qu'il fait | Quand dans ce projet |
|---|---|---|
| `planning-and-task-breakdown` | Découpe en tâches vérifiables | Fait : backlog ; à chaque début de sprint |
| `spec-driven-development` | Spécifier avant de coder | S0 : règles, user stories |
| `interview-me` / `idea-refine` | T'interroge pour clarifier une idée | S0 : trancher les ambiguïtés des règles |
| `documentation-and-adrs` | Rédiger des ADR et des docs | S0 : ADR ; S4 : docs |
| `api-and-interface-design` | Concevoir des API stables | S0 : OpenAPI ; S1 : interfaces PHP |
| `ui-ux-pro-max`, `frontend-design` | Palettes, typographies, styles, UX | S0 : charte ; S1 : maquettes HF ; S2 : composants |
| `design:design-system`, `design:accessibility-review` | Design system, audit WCAG | S0/S2 : composants ; S4 : audit |
| `incremental-implementation`, `test-driven-development` | Petits incréments testés | S1 → S3 |
| `source-driven-development` + `find-docs` | Vérifier dans la doc officielle (PHP, Sass, MDN) | S1 → S3 |
| `frontend-ui-engineering`, `accessibility-engineering` | UI accessible et responsive | S2, S3 |
| `security-and-hardening` | Durcir l'auth, les entrées, les intégrations | S1 → S3 |
| `performance-optimization` | Index, EXPLAIN, réseau | S3 : optimisation SQL, synchro |
| `claude-api` | Intégrer l'API Claude correctement | S3 : brique d'IA |
| Skills Strix (`find-security-vulnerabilities-in-code`, `owasp-top-10-testing`, `api-security-testing`) | Audit de sécurité automatisé | S4 : audit de sécurité |
| `git-workflow-and-versioning`, `code-review-and-quality` | Commits, PR, tags, revue | Tout le temps |
| `ci-cd-and-automation` | GitHub Actions | S1 : CI |
| `context-engineering` | Garder le contexte entre sessions | Fait : CLAUDE.md + SUIVI.md |
| `pdf`, `pptx`, `docx` | Produire les documents finaux | S4 : dossier, rapport, support |

---

## 9. Glossaire et questions probables du jury

### Glossaire
- **ADR** (*Architecture Decision Record*) : une page qui trace une décision technique (contexte, options, choix, conséquences).
- **MCD / MLD** : modèle conceptuel (entités et relations, sans technique) / modèle logique (tables, clés étrangères).
- **3FN** : 3e forme normale — chaque colonne dépend de la clé, de toute la clé, et de rien d'autre que la clé (pas de redondance).
- **Idempotence** : faire la même requête deux fois a le même effet qu'une fois.
- **HMAC** : signature d'un message avec un secret partagé, pour prouver qu'il vient bien de nous et n'a pas été modifié.
- **MoSCoW** : Must (indispensable), Should (important), Could (si possible), Won't (pas cette fois).
- **XSS** : injection de script dans une page via des données affichées ; évitée par l'échappement (`textContent`).

### Questions probables (à préparer au fil des sprints)
1. Pourquoi un DOM virtuel ? Comment fonctionne ton algorithme de diff, et quel est le rôle des clés ?
2. Comment ton conteneur résout-il les dépendances ? Que se passe-t-il en cas de dépendance circulaire ?
3. Que se passe-t-il si deux joueurs jouent exactement en même temps ?
4. Comment empêches-tu un joueur de tricher en appelant directement l'API ?
5. Pourquoi l'interrogation courte plutôt que SSE ? Comment as-tu réduit la charge ?
6. Comment rejoues-tu une partie alors que le dé est aléatoire ?
7. Qu'apporte ton automatisation n8n au studio ? Quel impact sur les modérateurs ?
8. Que se passe-t-il si l'API d'IA est en panne ?
9. Comment un joueur aveugle joue-t-il à ton jeu ?
10. Comment prouves-tu que ton framework ne connaît pas le jeu ?
11. Pourquoi un 409 pour `STALE_VERSION` et un 422 pour `ILLEGAL_MOVE` ? (409 : l'état a changé, il faut le recharger ; 422 : l'état est juste, c'est le choix qui est mauvais.)
12. Pourquoi une seule adresse pour toutes les actions de jeu ? (Elles passent toutes par le même chemin : verrou, idempotence, version, règles, journal ; une seule entrée évite qu'une action oublie une étape.)
13. Ton framework utilise un Singleton : ce n'est pas un anti-patron ? (Le Singleton classique, statique, l'est souvent car il crée un état global non remplaçable en test. Ici, c'est le conteneur qui garantit l'instance unique : même avantage, et un test peut injecter sa propre instance.)
14. Pourquoi une clé dans les listes, et comment ton diff décide-t-il quoi déplacer ? (La clé identifie la donnée, pas sa position : une insertion ne décale rien. Les enfants dont les anciennes positions forment la plus longue sous-suite croissante restent en place, les autres sont déplacés : le minimum de déplacements, donc le focus conservé.)
15. Comment ton thème sombre fonctionne-t-il sans recompiler ? (Les composants n'utilisent que des propriétés CSS `var(--nyx-color-…)`. Le thème redéfinit ces propriétés sur `:root`, selon le choix du joueur (`data-nyx-theme`) ou celui du système (`prefers-color-scheme`). Le navigateur recalcule tout seul.)
16. Que se passe-t-il si tous les joueurs ferment leur onglet en pleine partie ? (Plus personne n'interroge, donc la commande planifiée `timers:tick` joue les actions automatiques toutes les 15 s au plus ; la nouvelle échéance part de l'action automatique, donc pas d'avalanche au retour d'un joueur ; après 3 tours automatiques, un joueur absent est exclu.)
17. Le réseau coupe juste après que le joueur a cliqué « Déplacer ». Le coup est-il joué deux fois ? (Non : le nouvel essai porte la même clé d'idempotence, et le serveur reconnaît la clé. Si l'issue reste inconnue, on attend l'état suivant : une version plus récente signifie que l'intention est réglée, et on ne crée jamais de nouvelle clé.)
18. Pourquoi pas un JWT ? (Un JWT ne peut pas être révoqué avant son expiration sans liste noire en base, ce qui annule son seul avantage, l'absence de lecture en base. Le jeton opaque est révocable à la déconnexion, et sa fuite depuis la base est inutile car seul son SHA-256 est stocké.)
19. Ta grille met n8n et Node-RED à un point d'écart : pourquoi n8n ? (La grille montre qu'ils se valent techniquement. Ce qui tranche, ce sont les utilisateurs : l'outil interne sert à des modérateurs non développeurs, et n8n fournit des formulaires et un éditeur no code, alors que Node-RED demande souvent du JavaScript. La sortie vers Node-RED reste possible, car les workflows n'utilisent que des webhooks et l'API.)
20. Comment un joueur daltonien distingue-t-il les pions ? (Trois indices indépendants : la couleur, tirée d'une palette conçue pour les daltoniens et de luminosités différentes ; la forme, cercle, triangle, carré, losange ; la lettre, R, V, J, B, reprise dans le nom accessible. Une seule suffit. Les contrastes sont vérifiés par script : 110 couples, 0 échec.)
21. Ton plateau 15 × 15 tient-il sur un téléphone ? (Les cases font au moins 1.5rem et le plateau peut défiler. Surtout, la liste des coups légaux s'affiche en boutons pleine largeur de 2.75rem : on peut jouer tout un tour sans toucher une case. C'est l'exception prévue par le critère 2.5.8 : une commande équivalente de taille suffisante.)
22. Pourquoi ton journal de partie n'est-il pas une région `aria-live` ? (Les mêmes événements sont déjà annoncés par l'annonceur de nyx-js, qui les regroupe et les espace. Deux régions live liraient chaque événement deux fois et se couperaient la parole. Le journal est une simple liste : on la consulte quand on veut.)
23. Comment un joueur au clavier joue-t-il une carte qui vise un adversaire ? (Tab jusqu'à la carte, Entrée : le choix de la cible s'ouvre et reçoit le focus. Il énumère les cibles possibles en toutes lettres, comme « Mage bleu (B), case 30 », et le plateau les met en évidence en même temps. Flèches pour choisir, puis le bouton de validation résume l'action. Échap annule et rend le focus à la carte.)
24. Comment avez-vous pensé l'accessibilité dès les maquettes ? (Chaque maquette porte l'ordre de tabulation numéroté et le code du composant utilisé. Toutes les pages ont un lien d'évitement ; en partie, il mène directement aux actions du tour. Mobile et ordinateur gardent le même ordre dans le HTML, donc l'ordre visuel et l'ordre du clavier coïncident sur les deux. Les états conditionnels, comme une erreur ou une fenêtre de confirmation, sont dessinés avec la place du focus.)
25. Pourquoi des maquettes générées par un script ? (Elles sont reproductibles d'une commande, Git montre chaque changement, et elles partagent un gabarit sans copier-coller. Le plateau est tracé à partir de la numérotation réelle des 52 cases des règles. Pour la haute fidélité, un outil graphique reste possible.)
26. Comment savez-vous que vos tests couvrent ce qui compte ? (On ne mesure pas les lignes exécutées mais les exigences : deux tableaux relient chaque user story et chaque risque à des cas de test. Les 20 risques ont au moins un type de test ; les risques élevés ont un test automatisé ou une vérification à chaque sprint. À la fin, chaque ligne doit avoir un cas réussi.)
27. Que faites-vous quand vous trouvez un bug ? (Une issue « Anomalie » avec une gravité. On le reproduit, puis on écrit d'abord un test qui échoue, on corrige sur une branche fix/, on rejoue toute la suite et on note « Vérifiée » dans le registre. Une anomalie bloquante passe avant toute autre tâche ; un sprint ne se termine pas avec une bloquante ouverte.)
28. Montrez-moi qu'on peut ajouter une fonctionnalité sans refonte. (Prenons une nouvelle carte : une ligne en base, une valeur d'énumération dans le contrat, qui est un ajout compatible, l'effet dans le module de règles, et des cas dans le fichier partagé, exécutés en PHP et en JS. La route, le composant `Hand` et le rejeu ne changent pas, parce que l'interface lit le type de cible dans les données. Même logique pour un webhook : un écouteur de plus, grâce au patron Observer.)
29. Pourquoi avoir dit « Go » alors que la validation de l'équipe pédagogique n'était pas arrivée ? (Parce que le Sprint 1 ne construit que les frameworks, qui ne connaissent pas le jeu : un refus du jeu n'en annulerait aucun ticket. La réserve est datée, avant le Sprint 2 où commence le code du jeu, avec une solution de repli. Le risque est donc suivi, pas ignoré.)
30. Comment garantissez-vous que n8n n'accède jamais directement à la base ? (Par le réseau, pas seulement par la configuration : n8n n'est que sur le réseau Docker `automation`, la base n'est que sur `app`. n8n ne peut même pas résoudre le nom `db`, et il ne reçoit pas le mot de passe. Le script `verifier-docker.sh` le vérifie, et la CI le reprendra.)
31. Pourquoi n8n 2.50.20 et pas la dernière version ? (La 3.x est sortie le 1er décembre 2026 ; la 2.x reste corrigée jusqu'au 1er décembre 2027 au moins, ce qui couvre tout le projet. Une version exacte évite une montée de version subie : `latest` est passé en 3.x du jour au lendemain. Les ruptures de la 2.0 et de la 3.0 ont été lues : aucun des nœuds prévus n'est retiré, et la montée en 3.x est documentée pour après le rendu.)
32. Que voit le client si votre code plante ? (Toujours du JSON au format unique : `INTERNAL_ERROR` et un message générique, jamais de message technique ni de pile. Trois niveaux le garantissent : le `try/catch` du noyau, le gestionnaire d'exceptions de PHP pour ce qui arrive hors du noyau, et une fonction d'arrêt pour les erreurs fatales, qui ne sont pas des exceptions. Le test PHP-KER-03 provoque une vraie erreur « mémoire épuisée » dans un processus séparé et vérifie la réponse.)
33. Pourquoi `Request` est-elle immuable ? (Pour qu'un middleware ne puisse pas modifier, sans le dire, la requête que voient les autres. `withAttribute()` renvoie une copie. C'est l'idée de PSR-7, reprise sans dépendance.)
34. Comment savez-vous que vos tests testent vraiment quelque chose ? (Par une contre-épreuve : j'ai introduit deux défauts dans le code, les tests ont échoué et le lanceur a renvoyé le code 1. Le lanceur compte aussi comme échec un test sans aucune assertion.)
35. Quelle différence entre un 404 et un 405, et que renvoie `/api/games/abc` ? (404 : l'adresse n'existe pour aucune méthode. 405 : elle existe, mais pas pour cette méthode, et l'en-tête `Allow` dit lesquelles sont admises. `abc` n'est pas un entier : aucune route ne correspond, donc 404, même avec une méthode prévue ailleurs.)
36. Pourquoi typer les paramètres dans la route plutôt que dans le contrôleur ? (Le contrôleur reçoit un `int` déjà vérifié et n'a rien à refaire. Une valeur fausse n'atteint jamais le code métier ni la base. Et un entier trop grand est refusé au lieu d'être tronqué en silence par `(int)`.)
37. Deux routes peuvent correspondre au même chemin : laquelle gagne ? (La première déclarée. Il n'y a pas de priorité cachée : l'ordre de `routes/api.php` fait foi, et les paramètres typés évitent la plupart des conflits, par exemple `/games/join` contre `/games/{gameId:int}`.)
38. Qu'est-ce que l'injection de dépendances, et que fait votre conteneur de plus ? (Une classe reçoit ses dépendances par son constructeur au lieu de les créer ; on peut donc lui donner une doublure en test. Le conteneur fait les `new` à sa place : il lit le constructeur par Reflection et construit chaque dépendance, récursivement. Un contrôleur n'a besoin d'aucune configuration ; on ne déclare que les interfaces, les objets partagés et les paramètres scalaires.)
39. Que se passe-t-il si A dépend de B et B de A ? (Le conteneur garde la pile des classes en cours de construction. Il voit A une deuxième fois et lève `CircularDependencyException` avec la chaîne `A → B → A`, au lieu de tourner jusqu'à épuiser la mémoire. Notre propre câblage l'a évité : le noyau et le routeur attendent la même interface, la chaîne est donc construite par une fabrique.)
40. Votre `Config` est-elle un Singleton ? (Oui, au sens du patron : une seule instance partagée pendant la requête. Mais l'unicité est garantie par le conteneur, avec `instance()`, pas par un `getInstance()` statique. Un test crée son propre conteneur avec sa propre configuration, sans état global.)
41. Qu'est-ce qu'un middleware, et comment votre pipeline l'enchaîne-t-il ? (Une étape qui entoure le contrôleur : elle reçoit la requête et « la suite », et peut agir avant, après, ou répondre seule. Le pipeline donne à chaque middleware une copie de lui-même avancée d'un cran ; quand la liste est finie, il appelle le gestionnaire final. Les réponses remontent dans l'ordre inverse. C'est le patron Chain of Responsibility.)
42. Pourquoi une fenêtre glissante en base, et que se passe-t-il si deux requêtes arrivent en même temps ? (Une fenêtre fixe laisse passer le double de la limite à cheval sur deux minutes ; la glissante regarde toujours les 60 dernières secondes. PHP ne garde rien entre deux requêtes et nous n'avons pas de Redis, d'où la table. Un verrou consultatif PostgreSQL par clé sérialise les requêtes simultanées : 20 requêtes pour une limite de 10 en donnent exactement 10 admises.)
43. Pourquoi l'authentification passe-t-elle avant la limite de débit, et la barrière d'erreurs après CORS ? (Après l'authentification, on connaît le compte : le débit est compté par compte et non par IP, ce qui ne pénalise pas plusieurs joueurs derrière la même box. La barrière d'erreurs transforme l'exception en réponse JSON ; placée après CORS, cette réponse repasse par CORS et reçoit ses en-têtes, donc un front autorisé peut lire le message d'erreur.)
44. Comment ajoutez-vous une règle de validation sans modifier le framework ? (Chaque règle implémente `RuleInterface` : nom, test, message. Le validateur ne connaît que cette interface : patron Strategy, principe ouvert/fermé. L'application enregistre sa règle avec `RuleFactory::register('nom', fabrique)` et l'écrit ensuite `'nom:paramètres'` comme les autres, ou passe directement l'objet.)
45. Pourquoi le validateur renvoie-t-il seulement les champs décrits ? (Pour empêcher l'affectation de masse : un client qui ajoute `isAdmin: true` au corps ne peut pas le faire arriver jusqu'à la base. Le contrôleur n'utilise que le résultat du validateur, jamais le corps brut.)
46. Quelle différence entre un 422 `VALIDATION_FAILED` et un 500 dû à la validation ? (Le 422 vient des données de l'utilisateur : il doit corriger sa saisie, chaque champ a son message. Le 500 vient du code : une règle inconnue ou mal écrite dans la description. Il est journalisé et se voit au premier essai, même avec des données valides.)
47. Comment votre framework empêche-t-il l'injection SQL ? (Les valeurs ne sont jamais collées dans le SQL : elles partent en paramètres liés d'une requête préparée, avec l'émulation de PDO désactivée, donc la base les reçoit à part du texte. Ce qui ne peut pas être lié, les noms et les opérateurs, passe par une liste blanche. Le test PHP-DAL-01 enregistre `x'); DROP TABLE …; --` et le relit tel quel.)
48. À quoi sert un point de sauvegarde (SAVEPOINT) ? (À annuler seulement une partie d'une transaction. Une transaction ouverte dans une autre devient un point de sauvegarde : si elle échoue, `ROLLBACK TO SAVEPOINT` n'annule que son travail, et la transaction englobante continue. Sur PostgreSQL, sans lui, une seule erreur SQL bloquerait toute la transaction.)
49. Pourquoi les webhooks partent-ils après le COMMIT, et pas pendant la transaction ? (Pour ne jamais annoncer un fait qui sera finalement annulé, et pour ne pas garder la partie verrouillée pendant un appel réseau lent. `afterCommit()` met la fonction en attente jusqu'au COMMIT le plus extérieur, et l'abandonne si son niveau est annulé.)
50. Que se passe-t-il si on lance `bin/nyx migrate` deux fois ? (Rien la seconde fois : chaque migration appliquée est enregistrée dans `nyx_migrations`, et seules les nouvelles s'exécutent. La commande répond « Base à jour » avec le code 0. C'est l'idempotence demandée par le ticket, vérifiée sur un clone neuf.)
51. Pourquoi refuser une migration modifiée après son application ? (Parce que la base ne correspond plus aux fichiers : un poste neuf obtiendrait un autre schéma que la base existante. L'empreinte SHA-256 de chaque fichier est gardée ; si elle change, `migrate` s'arrête et nomme le fichier. On écrit une nouvelle migration plutôt que de corriger l'ancienne.)
52. À quoi servent les codes de sortie d'une commande ? (C'est la seule réponse que lisent la CI et le planificateur : 0 succès, 1 échec, 2 mauvaise utilisation. `bin/nyx test` rend 1 dès qu'un test échoue, et aussi si aucun test ne s'exécute : la CI s'arrête au lieu de croire à un succès.)
53. Pourquoi un DOM virtuel plutôt que redessiner la page ? (Un élément recréé perd le focus : un joueur au clavier ou avec un lecteur d'écran repartirait au début à chaque mise à jour, toutes les secondes. Le diff ne touche que les nœuds qui changent. La page de test le vérifie avec un vrai `MutationObserver` : un texte modifié = une seule mutation, et le focus reste en place quand une liste est réordonnée.)
54. À quoi sert la clé d'un élément de liste, et pourquoi pas son index ? (Elle identifie la donnée : quand la liste change d'ordre, on retrouve le même élément réel et on le déplace au lieu d'en changer le contenu. L'index change avec l'ordre, donc il ne permet pas cette correspondance. La plus longue sous-suite croissante garde en place le plus grand groupe déjà bien rangé : `A B C D` → `D A B C` donne un seul déplacement.)
55. Comment le framework empêche-t-il une injection de script ? (Le texte passe toujours par des nœuds texte, jamais par `innerHTML`, qui est refusé. Sont aussi refusés un `onclick` écrit en texte et une URL `javascript:`, même déguisée. La CSP de nginx bloque en plus tout script en ligne. Les tests vérifient qu'un pseudonyme `<img onerror=…>` s'affiche comme du texte, sans exécution.)
56. Pourquoi regrouper les rendus dans une microtâche ? (Un clic peut déclencher plusieurs `setState`. Redessiner à chaque fois ferait plusieurs comparaisons d'arbres pour un seul affichage. La microtâche s'exécute juste après le code en cours, avant que le navigateur affiche quoi que ce soit : on ne dessine qu'une fois, sans retard visible. Le test JS-COMP-02 compte les rendus.)
57. Comment être sûr qu'aucun minuteur ne tourne après la fermeture d'un écran ? (Le composant ne lance pas ses minuteurs lui-même : il passe par `this.every` ou `this.after`, qui les inscrivent dans une liste. Au démontage, le framework vide cette liste, même si `onUnmount` échoue. Le test remplace les minuteurs par des faux qui comptent ceux encore actifs : zéro après le démontage. Dans Chrome, un vrai `setInterval` s'arrête aussi.)
58. Que se passe-t-il si deux chargements se croisent ? (Chaque requête porte un numéro. Seule la réponse de la dernière requête lancée est gardée : une réponse lente arrivée après une plus récente est ignorée, et l'écran ne revient jamais en arrière. C'est la même idée que le numéro de version de l'état de partie.)
59. Comment une application d'une seule page change-t-elle d'adresse sans se recharger ? (Avec la History API : `pushState` ajoute une entrée et change l'adresse, l'événement `popstate` signale « Précédent » et « Suivant ». nginx renvoie `index.html` pour toute adresse inconnue, donc un lien partagé ou un rechargement affiche la bonne vue. Le test vérifie l'historique entrée par entrée, et la page de test le refait dans Chrome.)
60. Comment un utilisateur de lecteur d'écran sait-il que la page a changé ? (Rien ne se charge, donc le routeur envoie deux signaux : le titre du document change, et le focus va au `h1` de la nouvelle vue, rendu focalisable par `tabindex="-1"`. Au premier affichage, le focus ne bouge pas : le lecteur lit déjà la page depuis le début. Un défaut introduit dans le focus fait échouer les tests et la page navigateur.)
61. Pourquoi une garde redirige-t-elle en remplaçant l'entrée d'historique ? (Sinon, après la redirection vers `/connexion`, « Précédent » ramènerait à la page gardée, qui renverrait aussitôt à la connexion : l'utilisateur serait coincé. Avec `replaceState`, la page gardée ne laisse aucune trace. Et deux gardes qui se renvoient l'une à l'autre sont arrêtées après 10 redirections, avec une erreur claire.)
62. Pourquoi ne pas réessayer toutes les requêtes qui échouent ? (Une erreur `4xx` est une réponse définitive : la même requête recevra la même. Et un `POST` peut agir deux fois : s'il a été traité mais que la réponse s'est perdue, le renvoyer créerait un doublon. Le client ne réessaie que les erreurs passagères (réseau, délai, `429`, `5xx`), et seulement pour les requêtes idempotentes ou munies d'une `Idempotency-Key`. Les tests comptent les essais et mesurent les attentes.)
63. À quoi sert la clé d'idempotence, et qui la crée ? (Le serveur la mémorise avec le résultat : la même clé reçue deux fois renvoie le résultat déjà calculé, sans rejouer l'action. L'application la crée une fois par intention et la réutilise à chaque essai, y compris quand l'utilisateur clique « Réessayer » : une clé neuve pourrait faire jouer le coup deux fois. Le test vérifie que les trois essais portent la même clé.)
64. Comment le client évite-t-il qu'un écran attende indéfiniment ? (Chaque essai a un délai de 8 s, contrôlé par un `AbortController`, lecture du corps comprise. Au-delà : erreur `TIMEOUT`. Un composant démonté annule aussi sa requête et l'attente entre deux essais : aucun minuteur ne reste actif. Les faux minuteurs prouvent que le rejet tombe à 8 000 ms pile.)
65. À quoi sert un type_checker dans un langage sans types ? (À arrêter une erreur à l'entrée, là où on comprend sa cause : « `<TaskItem>` prop `owner.id` : nombre attendu, reçu "1" (chaîne) », au lieu d'un affichage faux ou d'un plantage plus loin. Il vérifie les props de chaque composant, au montage et à chaque nouvelle valeur, et les options des constructeurs du framework.)
66. Est-ce que ces vérifications ralentissent le jeu en production ? (Non : elles n'existent qu'en mode développement. En production, `checkProps` et `checkArgs` s'arrêtent dès leur première ligne. Le test JS-TYPE-02 utilise une règle qui compte ses appels, et vérifie qu'elle n'est jamais appelée.)
67. Le sujet demande la « version 3 » du type_checker du cours : est-elle respectée ? (Le support de cours n'était pas disponible. L'API a été conçue d'après les besoins du framework (types de base, tableaux, formes, unions, règles personnalisées, chemins d'erreur complets), et la décision de la garder est datée dans decisions.md. C'est un écart assumé et tracé, pas un oubli.)
68. Comment le thème sombre fonctionne-t-il sans dupliquer les styles ? (Les composants n'utilisent que des propriétés `--nyx-color-*`. Le mixin `theme()` redéfinit ces propriétés : sur `:root` pour le thème clair, sous `prefers-color-scheme: dark`, et sur `[data-nyx-theme]` pour le choix de l'utilisateur ou une zone. Aucun sélecteur de composant ne change, et la page de test le vérifie sous 9 combinaisons de préférences.)
69. Comment prouvez-vous qu'il n'y a aucun `px` ? (La fonction `rem()` refuse toute valeur avec unité : la compilation s'arrête. Les tests de compilation cherchent `px` dans le CSS produit et dans les sources, et la feuille du jeu compilée a été vérifiée de la même façon sur un clone neuf.)
70. Comment teste-t-on du SASS sans bibliothèque de test ? (On compile de petits fichiers dans le conteneur `sass` et on lit leur sortie : chaque cas dit en commentaire ce qui doit apparaître, ne pas apparaître, ou quelle erreur doit arrêter la compilation. Une page de navigateur complète ces tests pour la cascade réelle, et une contre-épreuve de 35 défauts a montré que les tests les détectent.)
71. Pourquoi des maquettes en HTML plutôt que dans Figma ? (Elles utilisent les mêmes tokens et le même CSS que l'application : les contrastes mesurés sont ceux du vrai code. Un script les régénère et les audite en une commande, et Git montre ce qui a changé. Figma reste une alternative pour dessiner librement, mais rien n'y garantirait les couleurs réelles.)
72. Comment avez-vous vérifié les contrastes sur les maquettes ? (Un audit exécuté dans Chrome : pour chaque texte et chaque icône, il compose les fonds semi-transparents jusqu'à un fond opaque et calcule le rapport WCAG. Seuils : 4,5 pour le texte, 3 pour le grand texte et les icônes, en thème clair et en thème sombre. Il a trouvé un vrai défaut, l'or du jour en thème sombre à 2,7:1, qui a été corrigé.)
73. Pourquoi votre grille débordait-elle sur mobile alors que vous utilisiez `1fr` ? (`1fr` vaut `minmax(auto, 1fr)` : la colonne ne descend pas sous la largeur minimale de son contenu. Avec `minmax(0, 1fr)`, elle peut rétrécir. L'audit le détecte en comparant chaque élément à la largeur de l'écran.)
74. À quoi sert votre CI, et que vérifie-t-elle ? (À chaque PR, une machine neuve relance toutes les vérifications du projet en cinq tâches parallèles : contrôles statiques, PHP 8.2 avec PHPStan, JavaScript, SASS et pages de test dans Chrome, pile Docker complète avec les tests PostgreSQL. Les commandes sont celles du poste : un échec se reproduit à l'identique.)
75. Comment prouvez-vous qu'un contrôle de la CI n'est pas toujours vert ? (Par des contre-épreuves : chaque contrôle a été cassé exprès, par exemple un identifiant `GAME-01` dans le backlog ou un nœud texte rendu par `innerHTML`, et la CI a échoué à chaque fois. Sa première exécution a aussi trouvé trois vrais défauts, dont une anomalie d'`ErrorGuard` sous PHP 8.2.)
76. Pourquoi trois tags différents pour une seule version 0.1.0 ? (Les trois frameworks sont indépendants et versionnés séparément selon SemVer, dans un seul dépôt. Un préfixe par framework (`php-v0.1.0`, `js-v0.1.0`, `sass-v0.1.0`) permet de faire évoluer l'un sans publier les autres. Le tag est posé sur le commit de `main` dont la CI est verte.)
77. Pourquoi des contraintes SQL si l'API valide déjà tout ? (C'est le dernier filet : si l'API a un défaut, la base refuse quand même une donnée incohérente. Certaines règles ne peuvent d'ailleurs être garanties que par la base, comme l'unicité du numéro de coup quand deux requêtes arrivent en même temps : une seule écriture passe.)
78. Comment vos données de démonstration sont-elles générées, sans `rand()` ? (Avec `Random\Randomizer` de PHP 8.2 et un moteur à germe fixe : deux chargements donnent les mêmes comptes, les mêmes parties et les mêmes résultats. Ce générateur n'est pas fait pour la sécurité, il ne sert qu'à la démonstration ; les secrets viennent de `random_bytes()`, et le dé du jeu sera tiré par `random_int()`.)
79. Les 1 200 parties de démonstration sont-elles rejouables pas à pas ? (Pas encore : elles ont leur lancement (premier joueur, mains, ordre des paquets), l'éventuel départ d'un joueur et leur fin, mais pas les coups intermédiaires. Les inventer sans moteur de règles donnerait un historique incohérent que le rejeu refuserait. Les parties jouées dans l'application, elles, auront tout leur historique.)
80. Pourquoi ne stockez-vous que l'empreinte du jeton, et pourquoi SHA-256 suffit-il alors que les mots de passe utilisent `password_hash` ? (Si la table des sessions fuyait, une empreinte ne permettrait pas de se connecter : on ne remonte pas de l'empreinte au jeton. Un mot de passe est choisi par un humain : il faut un hachage lent pour freiner ceux qui essaient des millions de mots courants. Le jeton, lui, contient 256 bits tirés par `random_bytes` : il n'y a rien à deviner, et un hachage rapide évite de ralentir chaque requête.)
81. Comment empêchez-vous de deviner quels e-mails sont inscrits ? (À la connexion, un mauvais mot de passe, un e-mail inconnu et un compte supprimé reçoivent exactement la même réponse 401. Pour que le temps de réponse ne trahisse rien, le serveur vérifie quand même le mot de passe contre un hash leurre quand le compte n'existe pas. L'inscription, elle, doit dire qu'un e-mail est pris ; la limite de 10 essais par minute et par IP freine celui qui testerait une liste d'adresses.)
82. Pourquoi le bouton d'envoi passe-t-il en `aria-disabled` et pas en `disabled` pendant la requête ? (Un bouton `disabled` sort de l'ordre de tabulation et perd le focus : l'utilisateur au clavier ou au lecteur d'écran se retrouverait en haut de la page, sans savoir où il en est. Avec `aria-disabled`, le bouton garde le focus et est annoncé comme indisponible, et le composant ignore les clics tant que la requête n'est pas finie : pas de double envoi.)
83. Comment les statistiques du profil sont-elles calculées, et pourquoi ne pas les stocker dans `users` ? (Une seule requête d'agrégation sur les parties terminées du joueur : `COUNT(*)` pour les parties et `COUNT(*) FILTER (WHERE final_rank = 1)` pour les victoires, dans le même passage. Stocker des compteurs recopierait une information déjà dans `game_players` : la base ne serait plus en 3FN et les deux pourraient diverger. La requête lit une centaine de lignes indexées, c'est immédiat.)
84. Comment choisit-on son avatar au clavier, et comment le lecteur d'écran l'annonce-t-il ? (Ce sont des boutons radio natifs dans un `fieldset` avec une légende : Tab entre une seule fois dans le groupe, les flèches changent l'option et la cochent, Entrée enregistre. Le lecteur annonce « Loup, bouton radio, coché, 3 sur 6 ». Aucun code clavier à maintenir. L'option cochée se voit par une bordure épaisse, un fond teinté et une coche, pas par la couleur seule.)
85. Une partie abandonnée compte-t-elle dans les statistiques ? (Oui, si la partie est allée à son terme : elle compte comme jouée et perdue, puisque les règles § 9.3 classent ce joueur dernier. Sinon, on pourrait protéger son taux de victoire en quittant les parties perdues. Une partie annulée ou encore en cours ne compte pas. C'est une règle déduite, marquée « à valider ».)
86. Comment une partie créée apparaît-elle chez les autres sans rechargement, et pourquoi cela ne surcharge-t-il pas le serveur ? (Le `Poller` de nyx-js redemande le salon toutes les 3 s, une requête à la fois. Le serveur répond avec une empreinte `ETag` ; le client la renvoie, et tant que rien n'a changé la réponse est un 304 sans corps. Pour que l'empreinte reste stable, le corps ne contient pas l'heure du serveur et les joueurs en ligne sont triés par pseudonyme. Onglet masqué ou réseau coupé : aucune requête.)
87. Comment le code d'une partie privée est-il protégé ? (Six caractères tirés avec `random_int` parmi 32 signes sans 0, O, 1 ni I, soit environ un milliard de codes, uniques parmi toutes les parties. Rejoindre est limité à 10 essais par minute et par compte, ce qui rend la recherche au hasard inutile. Une partie privée n'est jamais listée, son code n'est renvoyé qu'à ses membres, et demandée par son identifiant elle répond 404, comme le code d'une partie finie : on ne peut pas savoir qu'elle existe.)
88. Que se passe-t-il si deux joueurs prennent la dernière place au même instant, ou si un joueur double-clique sur « Créer » ? (Tout se passe dans une transaction qui verrouille d'abord la ligne du joueur, puis celle de la partie (`SELECT … FOR UPDATE`) : les deux demandes passent l'une après l'autre. La seconde voit la salle pleine (409 `GAME_FULL`) ou voit que le joueur est déjà dans une partie (409 `ALREADY_IN_GAME`). Rejoindre une salle dont on est membre renvoie simplement la salle : un double clic ne fait rien de plus. Le test de concurrence réel arrive avec S2-08.)
89. Que se passe-t-il si l'hôte quitte la salle, ou si tout le monde ferme son onglet ? (Si l'hôte quitte, le rôle passe au joueur arrivé le plus tôt, dans la même transaction que le départ ; les autres l'apprennent en 2 s au plus et l'annonce le dit. S'il ne reste personne, la salle est annulée. Si les onglets sont simplement fermés, aucun départ n'est envoyé : la commande `rooms:expire`, lancée toutes les 5 minutes, annule les salles restées 30 minutes sans événement.)
90. Pourquoi le serveur revérifie-t-il qu'il y a 3 joueurs prêts, alors que le bouton est désactivé ? (Le client n'est jamais une sécurité : on peut envoyer la requête à la main, et un joueur peut cesser d'être prêt entre l'affichage et le clic. Le serveur verrouille la partie, recompte, puis répond 409 `NOT_ENOUGH_PLAYERS` si besoin. Le verrou garantit aussi que cinq clics simultanés ne lancent la partie qu'une fois.)
91. Comment empêches-tu un joueur de voir les cartes des autres ? (Une seule classe, `GameViewBuilder`, construit la réponse, pour un joueur donné : sa main, et le nombre de cartes des autres. Les tirages complets sont dans la colonne `randomness`, jamais renvoyée. Un test lance une partie, lit la réponse de chaque joueur et vérifie qu'aucun code de carte n'apparaît hors de sa propre main.)
92. Quelle différence entre `FOR UPDATE` et `FOR NO KEY UPDATE`, et pourquoi avoir changé ? (Les deux empêchent une autre transaction de modifier la ligne. `FOR UPDATE` bloque en plus les vérifications de clé étrangère qui pointent vers elle. Or changer l'hôte d'une partie vérifie que le nouvel hôte existe dans `users` : cette vérification attendait un joueur en train de créer ou de rejoindre une partie, avec un risque d'interblocage. `FOR NO KEY UPDATE` suffit, puisqu'on ne modifie jamais l'identifiant du joueur.)
93. Que se passe-t-il quand l'onglet est masqué, et comment l'as-tu vérifié ? (Le `Poller` écoute `visibilitychange` : il annule son minuteur et n'envoie plus rien, puis interroge immédiatement au retour. Vérifié dans Chrome en passant réellement sur un autre onglet : 0 requête en 7 s, reprise en 9 ms. Un test avec une fausse horloge simule aussi 10 minutes masquées.)
94. Pourquoi l'interrogation ne fait-elle qu'un seul essai, alors que le client HTTP sait en faire trois ? (Parce que le `Poller` réessaie déjà, avec une attente qui double jusqu'à 30 s. Superposer les deux multiplie les requêtes pendant une panne, retarde le bandeau « Connexion perdue » et peut envoyer un essai depuis un onglet masqué. Les trois essais restent utiles pour une action du joueur, avec sa clé d'idempotence.)
95. L'horloge du joueur est fausse de deux minutes : le minuteur est-il juste ? (Oui. Chaque vue contient l'heure du serveur à la milliseconde ; le client mesure l'écart avec son horloge et corrige l'échéance. Il reste l'erreur du trajet réseau, une fraction de seconde. De toute façon, le compte à rebours est indicatif : c'est le serveur qui décide.)
96. Les règles sont écrites deux fois : comment sais-tu qu'elles sont identiques ? (Un même fichier de 42 cas est lu par les tests PHP et JavaScript : si l'une des deux versions change seule, un test échoue. J'ai aussi comparé les deux sur 40 000 positions tirées au hasard : 0 écart. Et si une différence passait quand même, le serveur décide seul : le joueur verrait un refus, pas une triche.)
97. Comment garantis-tu que le rejeu montre exactement la partie jouée ? (Le jeu et le rejeu utilisent le même `GameReducer`, qui applique des événements et n'a aucun accès au hasard. Un test joue 60 parties entières puis les rejoue, et compare l'état après chaque événement.)
98. Pourquoi ne pas avoir enregistré les coups légaux dans l'état ? (Ils se déduisent des positions et du dé. Une donnée calculable qu'on enregistre peut devenir fausse ; on la recalcule, c'est immédiat.)
99. Qu'as-tu appris en simulant des parties ? (Qu'aucune des 6 000 parties simulées ne se termine par l'arrivée de 4 personnages avant la limite de 40 tours de table. Les tests ne pouvaient pas le voir : le code respecte la règle, c'est la règle qui est mal dimensionnée. J'ai mesuré des variantes, proposé d'en changer, puis la règle est passée à 2 personnages une fois la décision prise.)
100. Un joueur ouvre deux onglets et joue deux coups en même temps : que se passe-t-il ? (Les deux requêtes demandent le même verrou, celui de la ligne de la partie. La première joue et fait passer la version de 19 à 20. La seconde attendait : elle voit 20 alors qu'elle annonçait 19, et reçoit un 409. Je l'ai vérifié avec de vraies requêtes simultanées, à chaque PR.)
101. À quoi sert la clé d'idempotence si tu as déjà un verrou et une version ? (À reconnaître la même demande envoyée deux fois, par un double clic ou un renvoi du réseau. Sans elle, la copie recevrait une erreur 409 alors que le coup a réussi. Avec elle, le joueur reçoit un 200 et rien n'est rejoué.)
102. Comment un tricheur est-il repéré ? (Chaque action refusée, hors de son tour ou illégale, est écrite dans `action_logs` avec le joueur, la partie et le code d'erreur. La ligne est écrite après l'annulation de la transaction, sinon elle disparaîtrait avec elle. Le corps envoyé n'est jamais copié.)
103. Que se passe-t-il si le joueur envoie sa propre valeur de dé ? (Rien : le serveur ignore le champ et tire lui-même. Un test envoie la valeur 1 et vérifie que c'est le tirage du serveur qui compte.)
104. Pourquoi avoir changé une règle validée en cours de projet ? (Parce qu'une mesure a montré qu'elle ne fonctionnait pas : aucune partie simulée ne se terminait par une victoire. J'ai présenté les options chiffrées, la décision a été prise puis tracée, et le changement tient en une constante du code.)
105. Comment jouer sans souris ? (Tab amène au bouton « Lancer le dé », Entrée le lance. Tab amène ensuite au plateau, sur le premier personnage jouable, ou à la liste des coups. Sur le plateau, Entrée choisit le personnage, le focus va sur la case d'arrivée, Entrée valide, Échap annule.)
106. Pourquoi une seule case du plateau est-elle atteignable avec Tab ? (Parce qu'il y en a 89. C'est le motif « grid » du guide WAI-ARIA : un seul arrêt de tabulation, puis les flèches à l'intérieur.)
107. L'aperçu des coups est calculé par le client : un tricheur peut-il en profiter ? (Non. L'aperçu ne sert qu'à l'affichage. Le client envoie seulement « déplacer le Mage » ; le serveur recalcule la case d'arrivée et refuse un coup illégal. Les règles PHP et JavaScript passent les mêmes 42 cas.)
108. Que se passe-t-il si la connexion coupe juste après l'envoi d'un coup ? (Le client ne sait pas s'il a été joué. Il garde la clé d'idempotence : redemander la même action renvoie la même clé, et le serveur ne joue pas deux fois.)
109. Pourquoi `aria-disabled` et pas `disabled` sur les boutons pendant l'envoi ? (Un bouton `disabled` perd le focus : un joueur au clavier serait renvoyé au début de la page. Avec `aria-disabled`, le focus reste, l'état est annoncé, et c'est le code qui ignore l'appui.)
110. Pourquoi séparer les composants entre deux frameworks ? (nyx-sass donne l'apparence, nyx-js le comportement. Neuf blocs sur quatorze n'ont pas besoin de JavaScript : un bouton HTML sait déjà se comporter.)
111. Comment le focus reste-t-il dans la fenêtre modale ? (C'est le navigateur qui s'en charge : `<dialog>` ouvert par `showModal()` rend le reste de la page inerte, se ferme avec Échap et rend le focus au bouton de départ. J'avais prévu de l'écrire, c'était inutile.)
112. Pourquoi une erreur ne disparaît-elle pas toute seule ? (Critère 2.2.1 des WCAG : laisser assez de temps pour lire. Une réussite part après 5 s, une erreur ou un avertissement reste jusqu'à ce qu'on ferme.)
113. Pourquoi le compte à rebours reçoit-il une échéance et pas une durée ? (Un onglet caché ralentit ses minuteurs : en retirant 1 à chaque seconde, il prendrait du retard. En recalculant « échéance moins maintenant », il est toujours juste.)
114. Comment l'application change-t-elle un composant sans modifier le framework ? (Par une propriété CSS : `--nyx-tile-padding` agrandit les tuiles sur grand écran. Le framework garde la règle, l'application donne la valeur.)
115. Comment prouves-tu que tes frameworks sont génériques ? (Par une deuxième application sans rapport avec le jeu : une liste de tâches de 243 lignes. Je n'ai rien eu à changer dans les frameworks pour l'écrire, et la CI la vérifie à chaque PR.)
116. Pourquoi mettre le filtre dans l'adresse plutôt que dans l'état du composant ? (Il survit au rechargement, au bouton « Précédent » et au partage du lien. L'adresse est déjà un état : le routeur le lit.)
117. Que prouve la mini-application, et que ne prouve-t-elle pas ? (Que nyx-js et nyx-sass servent ailleurs. Elle n'a pas de serveur, donc elle ne dit rien de nyx-php.)
118. Comment n8n sait-il qu'un webhook vient bien de ton jeu ? (Il recalcule la signature HMAC du corps brut avec le secret partagé et la compare. Un corps, un horodatage ou un secret différent donne une autre signature : 401.)
119. Et si un attaquant renvoie un vrai message intercepté ? (Après 5 min, l'horodatage est refusé, et il ne peut pas le changer car il est signé. Avant 5 min, n8n reconnaît l'identifiant d'envoi et ignore le doublon.)
120. Que se passe-t-il si n8n est arrêté ? (Le joueur ne voit rien : l'envoi part après sa réponse. L'échec est journalisé, et le planificateur réessaie après 1, 5, 15 et 60 min.)
121. Pourquoi 401, et pas 403, pour la clé d'administration sur une route de jeu ? (403 veut dire « je sais qui tu es, tu n'as pas le droit ». Une clé n'est pas un compte : sur une route de jeu, personne n'est identifié.)
122. Pourquoi le texte signalé n'est-il pas dans le journal ? (Le journal est gardé 3 mois et sert au diagnostic : les identifiants suffisent. Copier le texte créerait une seconde copie d'une donnée personnelle, à supprimer aussi.)
123. Pourquoi 0.2.0 et pas 1.0.0 ou 0.1.1 ? (Il y a des fonctions nouvelles, donc pas un simple correctif. Et l'interface peut encore changer : la 1.0.0 viendra au gel de version, au Sprint 4.)
124. Quelle différence entre ta CI et ta campagne de fin de sprint ? (La CI rejoue les tests automatiques à chaque PR. La campagne part d'un clone neuf et vérifie en plus les écrans et une partie complète, de l'inscription au gagnant.)
125. Donne un exemple d'anomalie mal corrigée. (#135 : un pseudonyme long débordait. Seul l'en-tête avait été corrigé. En rejouant avec 20 W, cinq écrans avaient encore le défaut. La règle est maintenant posée sur toute la zone principale.)
126. Ton jeu est-il accessible à un joueur aveugle ? (Je ne peux pas encore l'affirmer. Une partie se joue au clavier seul et l'arbre d'accessibilité est contrôlé, mais l'écoute avec NVDA n'est pas faite. Le cas est noté « Bloqué », et c'est une action datée.)
127. Deux passifs ne servent encore à rien : pourquoi les avoir codés ? (Le ticket demande les quatre, et les cartes comme les capacités s'appuieront dessus. Ils sont déjà testés par 30 cas ; il restera à les appeler.)
128. Pourquoi le passif s'affiche-t-il sous le plateau et pas dans une bulle ? (Une bulle cacherait des cases et devrait pouvoir se fermer au clavier. Un texte à place fixe fonctionne de la même façon à la souris, au clavier et au doigt.)
129. À quoi t'ont servi les mutants ici ? (À trouver un cas oublié : un Mage sur la case 00 et un allié en base. En JavaScript, une case absente compte comme 0, donc retirer un contrôle aurait créé une fausse protection sans qu'aucun test échoue.)
130. Ton parcours dans la CI triche-t-il en modifiant la base ? (Il abrège : les premiers coups et les derniers sont joués à l'écran, le milieu est sauté. La partie entière reste jouée à chaque fin de sprint, avec REC-01.)
131. Comment empêches-tu un joueur de viser n'importe qui ? (Le serveur recalcule la liste des cibles possibles et cherche dedans celle qui est demandée. Si elle n'y est pas, il répond 422 `INVALID_TARGET`. Ce que l'écran a proposé ne compte pas.)
132. Comment sais-tu que le navigateur et le serveur appliquent les mêmes règles ? (Les deux lisent le même fichier de cas : 49 pour les capacités. Un écart fait échouer les tests d'un des deux côtés. Et en cas de doute, c'est le serveur qui décide.)
133. Un joueur peut-il voir la carte volée en ouvrant les outils du navigateur ? (Le troisième joueur, non : le nom de la carte n'est jamais dans sa réponse, et un test le vérifie. Le voleur et le volé la reçoivent, car ils sont concernés.)
134. Où est le patron Command ? (Dans `GameAction` : un objet représente l'intention du joueur. Le gestionnaire l'exécute sous verrou sans savoir laquelle c'est, donc ajouter une action ne change pas ce code.)
135. Un test vert prouve-t-il que la règle est testée ? (Non. Mon cas « s'arrêter sur un blocage » passait grâce à l'armure du Chevalier présent sur la case. Un mutant l'a montré ; j'ai changé le personnage du cas.)
136. Ta CI peut-elle échouer sans que tu aies rien changé ? (Oui, c'est arrivé le 31/12 : une image de base et un dépôt de paquets extérieurs avaient évolué séparément. D'où l'intérêt de la relancer sur `main` après chaque fusion et de lire le résultat.)
137. Comment prouves-tu qu'un joueur ne peut pas voir la main des autres ? (Un test donne à chacun des cartes uniques, puis cherche les codes des autres dans le texte brut de chaque réponse. Une fuite dans n'importe quel champ le ferait échouer.)
138. Où est gardé l'effet d'une carte qui agit plus tard ? (Dans l'état de la partie : une valeur de dé choisie, un tour à passer, un piège posé. La note est effacée quand elle a servi.)
139. Quelle est la différence entre `GameEngine` et `GameReducer` ? (Le premier contrôle l'action et produit des événements. Le second calcule le nouvel état à partir des événements, sans hasard : c'est lui qui rend le rejeu possible.)
140. Que se passe-t-il si je tombe dans une fosse en faisant 6 ? (Le lancer supplémentaire de ce tour est joué. C'est le tour suivant qui est passé, sans pioche.)
141. Pourquoi la carte n'est-elle pas un grand bouton ? (Un bouton fait disparaître les titres qu'il contient pour un lecteur d'écran. La carte garde son titre, avec un bouton « Jouer » dedans.)
142. As-tu équilibré ton jeu ? (Je l'ai mesuré : avec les cartes, moins de la moitié des parties simulées sont gagnées avant 40 tours, contre plus de 90 % sans. Le classement donne toujours un gagnant. La simulation vise au hasard, donc elle ne remplace pas de vraies parties.)
143. Pourquoi une carte est-elle visible mais injouable ? (Éclipse déclenche la nuit, pas encore livrée. La laisser jouer la ferait perdre sans effet ; l'écran dit pourquoi elle attend.)
144. Comment fais-tu un minuteur avec PHP, qui ne tourne pas en continu ? (Je stocke l'heure limite. Chaque interrogation, chaque action et une commande toutes les 15 secondes la comparent à l'heure actuelle.)
145. Quatre joueurs interrogent en même temps à l'échéance : combien d'actions automatiques ? (Une. L'échéance est relue après avoir obtenu le verrou ; le premier l'a déjà repoussée.)
146. Que se passe-t-il si tout le monde ferme son navigateur ? (`timers:tick` joue à leur place. Après 3 tours automatiques, chacun est exclu, et la partie se termine quand il n'en reste qu'un.)
147. Un joueur peut-il tricher en changeant l'heure de son ordinateur ? (Non. L'échéance est vérifiée avec l'heure du serveur. L'heure du poste ne sert qu'à l'affichage, corrigée de l'écart.)
148. Pourquoi l'abandon n'a-t-il pas de contrôle de version ? (Un départ reste valable quel que soit l'état de la partie. S'il arrive avant un coup simultané, c'est le coup qui est refusé.)
149. Comment un joueur aveugle sait-il que le temps passe ? (Deux annonces seulement, à 10 et 5 secondes, et seulement quand c'est à lui de jouer. La seconde interrompt la lecture.)
150. Pourquoi l'action automatique a-t-elle sa propre transaction ? (Le coup en retard est refusé, et un refus annule sa transaction. Dans la même, l'action automatique serait annulée avec lui.)
151. Pourquoi un message n'augmente-t-il pas la version de la partie ? (Il rendrait périmé le coup d'un joueur qui réfléchit.)
152. Pourquoi échapper le texte à l'affichage et non à l'enregistrement ? (L'échappement dépend de la destination : page HTML, JSON, e-mail…)
153. Que se passe-t-il si un joueur écrit `<script>` ? (Un nœud texte l'affiche tel quel ; la CSP bloquerait de toute façon un script en ligne.)
154. Comment garantir qu'un joueur ne signale un message qu'une fois ? (Une contrainte d'unicité en base, pas une vérification préalable.)
155. Pourquoi verrouiller le message pendant un signalement ? (Sans verrou, deux signalements simultanés compteraient 1 tous les deux.)
156. Pourquoi ne pas renvoyer automatiquement un message après une coupure ? (Il n'a pas de clé d'idempotence : il pourrait être écrit deux fois.)
157. Qu'est-ce qu'une vue SQL, et pourquoi en utiliser une ici ? (Une requête enregistrée sous un nom. Le classement est toujours juste, car rien n'est copié.)
158. Quelle différence entre `GROUP BY` et une fonction de fenêtrage ? (`GROUP BY` réduit les lignes. `OVER` les garde et ajoute à chacune un calcul fait sur l'ensemble.)
159. Pourquoi `RANK()` et pas `ROW_NUMBER()` ? (Deux joueurs à égalité doivent avoir le même rang.)
160. Comment laisser choisir le tri sans injection SQL ? (La valeur reçue choisit l'un des quatre tris écrits dans le code ; elle n'entre jamais dans la requête.)
161. Que se passe-t-il si trois joueurs cliquent « Revanche » en même temps ? (Le verrou les fait passer un par un : le premier crée la salle, les autres reçoivent son numéro.)
162. Pourquoi ne pas remettre la partie à zéro ? (Son historique sert au classement, aux statistiques et au rejeu.)
163. Comment rejouer une partie sans que le dé change ? (Chaque tirage est enregistré avec son événement ; le rejeu le relit et ne tire rien.)
164. Qu'est-ce que l'event sourcing ? (Stocker les faits dans l'ordre et recalculer l'état, comme un solde à partir des opérations.)
165. Comment prouvez-vous que le rejeu est exact ? (Un test relève l'état pendant une vraie partie et compare chaque étape ; l'API compare aussi le classement final à chaque lecture.)
166. Pourquoi une partie de démonstration ne se rejoue-t-elle pas ? (Ses coups n'existent pas en base ; le classement reconstruit serait faux, donc le serveur répond 409.)
167. Le rejeu montre-t-il les mains des joueurs ? (Non : seulement le nombre de cartes, par la même projection que la partie en cours.)
168. Pourquoi ne pas annoncer chaque coup pendant la lecture automatique ? (Les phrases durent plus d'une seconde et s'empileraient ; coup par coup, avec les boutons, chacune est annoncée.)
