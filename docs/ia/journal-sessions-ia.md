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
