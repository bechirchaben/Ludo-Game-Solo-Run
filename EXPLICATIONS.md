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

Les règles utilisées (`required`, `min_length`, `pattern`, `in`, `uuid`…) sont **génériques** : ce seront les 9 règles du composant de validation de nyx-php (S1-06). Aucune ne parle du jeu, ce qui respecte la règle d'or.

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
| *Strategy* | Les 9 règles de validation sont interchangeables derrière une même interface |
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

**Point encore ouvert** : le format du `type_checker` « version 3 » du cours de JS. L'API proposée (`T.string`, `T.shape({...})`…) est à confirmer avec le support de cours.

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
- `^` et `# EXPLICATIONS — Comprendre tout le projet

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

Les règles utilisées (`required`, `min_length`, `pattern`, `in`, `uuid`…) sont **génériques** : ce seront les 9 règles du composant de validation de nyx-php (S1-06). Aucune ne parle du jeu, ce qui respecte la règle d'or.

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
| *Strategy* | Les 9 règles de validation sont interchangeables derrière une même interface |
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

**Point encore ouvert** : le format du `type_checker` « version 3 » du cours de JS. L'API proposée (`T.string`, `T.shape({...})`…) est à confirmer avec le support de cours.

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
 imposent le chemin entier, et le drapeau `D` interdit qu'un retour à la ligne final passe.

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

---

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
Des « couches d'oignon » autour du contrôleur. Chacune peut agir avant/après, ou couper court.
```
Requête → [CORS] → [Barrière d'erreurs] → [Corps JSON] → Routeur → [Auth] → [Limite de débit] → [ETag] → Contrôleur → Réponse
```
Les trois premiers s'appliquent à toutes les requêtes ; les suivants sont choisis **par route** (les routes d'administration ont une clé à la place de l'auth). L'auth passe **avant** la limite de débit pour compter les requêtes **par compte** et non par IP (détail : [nyx-php.md](docs/architecture/nyx-php.md) § 3.3).
Si l'auth échoue, le middleware Auth renvoie 401 sans jamais appeler le contrôleur. **Patron** : *Chain of Responsibility*. C'est aussi un **bonus** du sujet.

### 5.5 Répartiteur d'événements (Observer) et webhooks signés HMAC
- Le jeu émet des événements (`game.finished`, `message.reported`, `user.registered`) sans savoir qui les écoute. Un écouteur `WebhookListener` les envoie à n8n. **Patron** : *Observer*. On peut ajouter un écouteur sans toucher au code du jeu → « ajout sans refonte » (A2.1.C3).
- **HMAC** : on signe le corps du message avec un secret partagé : `hash_hmac('sha256', $timestamp . '.' . $body, $secret)`. n8n recalcule la signature : si elle diffère, le message est faux ou modifié. L'horodatage empêche de rejouer un vieux message.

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
Compter les requêtes par utilisateur (ou IP) sur une fenêtre de temps ; au-delà → **429 Too Many Requests** + `Retry-After`. Protège contre le spam du chat et les scripts de triche.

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
Vérifie au lancement que les props d'un composant ont le bon type : `{ name: T.string, score: T.number.optional, players: T.arrayOf(T.shape({...})) }`. En cas d'erreur, un message clair en mode développement. ⚠️ Le sujet parle d'une « version 3 minimum » qui vient du cours de JS : **retrouve le support de cours** pour respecter le format attendu.

### 5.16 Synchronisation : interrogation courte adaptative + version
Le sujet interdit le WebSocket (sauf en bonus) et autorise : interrogation courte, longue, ou SSE.
- **Choix proposé** : interrogation courte avec numéro de version : `GET /games/42/state?since=17`. Si rien n'a changé → **304** (réponse vide, quasi gratuite). Sinon → nouvel état.
> Document complet : [docs/architecture/synchronisation.md](docs/architecture/synchronisation.md) (ticket S0-15).

- **Adaptative** : on interroge vite là où l'état peut changer. Pendant le tour **d'un autre** joueur : 1 s. Pendant **mon** tour : 3 s seulement, car la réponse à chacune de mes actions contient déjà le nouvel état (le ticket disait l'inverse ; c'est corrigé). Salle d'attente : 2 s. **Arrêt quand l'onglet est masqué** (API Page Visibility), reprise immédiate au retour. C'est explicitement demandé par la matière JS (« sobriété des échanges »).
- **La règle de la version** : `games.version` augmente de 1, dans la même transaction, à **chaque** changement de ce que renvoie `/state`. Le serveur répond 304 **seulement** si `since` est exactement égal à la version actuelle. Toute autre valeur donne l'état complet : le client ne peut pas rester bloqué sur un état faux.
- **Un état complet, pas des différences.** Un 200 contient tout ce que voit le joueur (3 à 5 ko). Avantage : après une coupure, il n'y a rien à rejouer, on reçoit simplement l'état actuel. Ce qui s'est passé entre deux états est dans `recentEvents`, pour les annonces.
- **Le minuteur, trois déclencheurs.** L'échéance est en base ; elle est vérifiée (1) à chaque interrogation, (2) avant chaque commande, (3) toutes les 15 s par la commande `timers:tick`, lancée par un petit service `scheduler` de Docker Compose. Le troisième sert quand **plus personne ne regarde** : sans lui, la partie resterait figée. Le client, lui, s'auto-réveille 0,5 s après l'échéance pour voir l'action automatique tout de suite.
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

### 5.18 Accessibilité (RGAA)
- **Clavier** : tout doit être faisable sans souris. Le plateau est une grille où l'on se déplace avec les flèches, Entrée pour sélectionner.
- **Focus visible** : un contour bien visible (`:focus-visible`), jamais `outline: none` sans alternative.
- **Pas la couleur seule** : chaque joueur a une couleur **+ une forme + une lettre** (un daltonien doit pouvoir jouer). Rouge = cercle R, Vert = triangle V, Jaune = carré J, Bleu = losange B ([charte § 3.4](docs/maquettes/charte.md)). Même règle pour la nuit (bandeau, icône de lune, annonce) et pour l'aperçu des coups (contour, flèche, liste textuelle).
- **Cibles tactiles** : 2.75rem pour les boutons. Sur mobile, les cases du plateau sont plus petites : la liste des coups légaux en boutons pleine largeur sert de commande équivalente (critère 2.5.8).
- **ARIA live** : une zone `aria-live="polite"` où on écrit « C'est au tour de Lina » → le lecteur d'écran le lit. « **Sans rafale** » : une file d'attente qui regroupe les annonces (sinon NVDA lit 10 messages d'affilée).
- **Test réel** avec **NVDA** (gratuit, Windows).

### 5.19 Moteur de règles, serveur arbitre, aperçu client, rejeu
- **Le serveur est l'arbitre** : le client peut être modifié (console du navigateur), donc on ne lui fait jamais confiance. Toute action est revalidée côté serveur ; une action illégale → refusée + **journalisée** (table `action_logs`).
- **Aperçu côté client** (angle A) : après le lancer, le client calcule localement les coups possibles pour les surligner (réactivité, interaction locale). Le serveur les **revérifie**. Les deux utilisent la même logique (écrite deux fois, PHP et JS, testée avec les mêmes cas).
- **Rejeu** : on stocke chaque coup **avec son résultat aléatoire** (valeur du dé, carte piochée). Pour rejouer, on part de l'état initial et on réapplique les coups dans l'ordre, sans jamais retirer au hasard. C'est le principe de l'**event sourcing**.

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
**Fini quand** : CI verte, 3 tags v0.1.0, revue écrite.

### Sprint 2 — Tranche verticale jouable (31/12 → 06/01)
**Pourquoi « vertical »** : plutôt que faire toute la BDD, puis toute l'API, puis toute l'UI, on livre un **parcours complet** qui marche de bout en bout : s'inscrire → salon → salle d'attente → partie de Ludo classique à 3. Ça réduit le risque : à la fin du sprint, on a un jeu jouable.
**Le cœur** : le moteur de règles (pur, testable) + les actions transactionnelles + la synchronisation.
**Fini quand** : une partie complète est jouée à 3 navigateurs sans rechargement ; v0.2.0.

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
