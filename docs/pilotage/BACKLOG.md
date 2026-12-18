# Backlog — index des tickets

> Généré par `scripts/setup-github.mjs` le 2026-12-18. Source : `scripts/backlog.json`. Tableau : https://github.com/users/bechirchaben/projects/3

## Sprint 0 — Conception (J1→J3) (2026-12-18 → 2026-12-23)

| Ticket | ID | Partie | Priorité | Taille | Titre |
|---|---|---|---|---|---|
| #1 | S0-01 | A1 | Must | XS | Faire valider le travail en solo et le calendrier compressé |
| #2 | S0-02 | A1 | Must | S | Fiche studio, fiche jeu, problématique reformulée et angle A (J1) |
| #3 | S0-03 | A1 | Must | M | Règles du jeu complètes v1 (sans ambiguïté) |
| #4 | S0-04 | A1 | Must | M | Parcours joueurs et 3 séquences fonctionnelles visualisées |
| #5 | S0-05 | A1 | Must | S | Machines à états de la partie et du tour |
| #6 | S0-06 | A1 | Must | M | User stories (≥ 15) priorisées MoSCoW avec critères d'acceptation |
| #7 | S0-07 | A1 | Must | S | Analyse des risques fonctionnels et techniques |
| #8 | S0-08 | A3 | Must | M | MCD, MLD (3FN, ≥ 8 tables) et dictionnaire des données |
| #9 | S0-09 | A3 | Must | S | Registre des données personnelles (RGPD) et validation des champs |
| #10 | S0-10 | A3 | Must | S | Stratégie de gestion des actions concurrentes |
| #11 | S0-11 | A3 | Must | M | Contrat d'API OpenAPI 3 (≥ 15 points d'accès) |
| #12 | S0-12 | A2 | Must | M | Architecture nyx-php : cycle de requête et diagramme de classes (≥ 15) |
| #13 | S0-13 | A2 | Must | S | Architecture nyx-js : cycle de rendu et flux de données |
| #14 | S0-14 | A2 | Must | S | Architecture nyx-sass : fichiers, nommage, tokens |
| #15 | S0-15 | A2 | Must | S | Mécanisme de synchronisation des parties |
| #16 | S0-16 | A2 | Must | M | ADR 001 à 008 |
| #17 | S0-17 | A4 | Must | M | Charte graphique du studio et ajustements d'accessibilité |
| #18 | S0-18 | A4 | Must | S | Inventaire des composants d'interface (≥ 12) |
| #19 | S0-19 | A4 | Must | M | Maquettes basse fidélité (6 écrans, mobile + ordinateur) |
| #20 | S0-20 | Q1 | Must | S | Stratégie de tests et format unique du cahier de tests |
| #21 | S0-21 | A2 | Must | S | Dossier de conception J3 et décision Go / No-Go |

## Sprint 1 — Frameworks v0.1.0 (2026-12-24 → 2026-12-30)

| Ticket | ID | Partie | Priorité | Taille | Titre |
|---|---|---|---|---|---|
| #22 | S1-01 | Q1 | Must | S | Docker Compose : lancement complet en une commande |
| #23 | S1-02 | B1 | Must | M | nyx-php : noyau HTTP (front controller, Request/Response, erreurs, .env) |
| #24 | S1-03 | B1 | Must | M | nyx-php : routeur (méthodes, paramètres typés, groupes, 404/405) |
| #25 | S1-04 | B1 | Must | S | nyx-php : conteneur d'injection avec autowiring (Reflection) |
| #26 | S1-05 | B1 | Must | M | nyx-php : middlewares (JSON, CORS, auth, rate limit) et répartiteur d'événements |
| #27 | S1-06 | B1 | Must | S | nyx-php : composant de validation (≥ 8 règles) |
| #28 | S1-07 | B2 | Must | M | nyx-php : couche d'accès aux données (PDO, query builder, Repository, transactions) |
| #29 | S1-08 | B1 | Must | S | nyx-php : CLI (migrate, seed, routes:list, test) et migrations versionnées |
| #30 | S1-09 | B3 | Must | M | nyx-js : DOM virtuel, rendu et algorithme de diff/patch |
| #31 | S1-10 | B3 | Must | M | nyx-js : composants (props, état local, cycle de vie, nettoyage) et store global |
| #32 | S1-11 | B3 | Must | S | nyx-js : routeur côté client (History, paramètres, gardes, 404) et gestion du focus |
| #33 | S1-12 | B3 | Must | S | nyx-js : client HTTP à base de Promises |
| #34 | S1-13 | B3 | Must | S | nyx-js : type_checker v3 (props et constructeurs) |
| #35 | S1-14 | B5 | Must | M | nyx-sass : tokens, mixins, fonctions, utilitaires, thèmes |
| #36 | S1-15 | A4 | Should | M | Maquettes haute fidélité (6 écrans, mobile + ordinateur) |
| #37 | S1-16 | Q2 | Must | S | CI GitHub Actions + release v0.1.0 des 3 frameworks + revue Sprint 1 |

## Sprint 2 — Tranche verticale jouable (2026-12-31 → 2027-01-06)

| Ticket | ID | Partie | Priorité | Taille | Titre |
|---|---|---|---|---|---|
| #38 | S2-01 | B2 | Must | M | Migrations du schéma du jeu et données de démonstration |
| #39 | S2-02 | B4 | Must | M | Comptes : inscription, connexion, déconnexion (API + écrans) |
| #40 | S2-03 | B4 | Must | S | Profil : pseudonyme, avatar (liste), statistiques |
| #41 | S2-04 | B4 | Must | M | Salon : parties ouvertes, filtres, création publique/privée, joueurs en ligne |
| #42 | S2-05 | B4 | Must | M | Salle d'attente : arrivées/départs en direct, prêt, lancement, transfert d'hôte |
| #43 | S2-06 | A2 | Must | S | Synchronisation : état versionné (API) et interrogation adaptative (nyx-js) |
| #44 | S2-07 | B4 | Must | L | Moteur de règles serveur : Ludo classique |
| #45 | S2-08 | B2 | Must | M | Actions de jeu : transactions, verrou, version, rejet et journalisation des coups illégaux |
| #46 | S2-09 | B4 | Must | L | Écran de partie : plateau accessible et aperçu des coups |
| #47 | S2-10 | B5 | Must | M | nyx-sass : 12 composants + styles spécifiques du jeu |
| #48 | S2-11 | B3 | Must | S | Mini-application de démonstration (< 300 lignes) |
| #49 | S2-12 | B7 | Must | M | Webhooks signés HMAC (≥ 3 événements) et routes d'administration |
| #50 | S2-13 | Q2 | Must | XS | Release v0.2.0 des 3 frameworks + revue et rétrospective du Sprint 2 |

## Sprint 3 — Jeu complet, no code et IA (J4) (2027-01-07 → 2027-01-12)

| Ticket | ID | Partie | Priorité | Taille | Titre |
|---|---|---|---|---|---|
| #51 | S3-01 | B4 | Must | M | Personnages : passifs (Trot, Armure Lourde, Protection Arcanique, Marche Ombragée) |
| #52 | S3-02 | B4 | Should | M | Personnages : capacités actives (une par tour) |
| #53 | S3-03 | B4 | Should | M | Cartes : Paquet Jour, pioche, main (≤ 4), jouer une carte, pièges |
| #54 | S3-04 | B4 | Must | M | Minuteur de tour, action automatique et gestion de la déconnexion |
| #55 | S3-05 | B4 | Must | S | Chat de partie (limitation du débit, filtrage, signalement) |
| #56 | S3-06 | B4 | Must | M | Fin de partie, revanche, historique et classement général |
| #57 | S3-07 | B4 | Must | M | Rejeu pas à pas d'une partie terminée |
| #58 | S3-08 | B4 | Could | M | Tour Nocturne : déclenchement, Paquet Sombre, pièges environnementaux, thème néon |
| #59 | S3-09 | B6 | Must | S | Annonces ARIA live (file sans rafale) et focus après rendu |
| #60 | S3-10 | B7 | Must | S | n8n : automatisation « message signalé 3 fois → masquage + alerte » |
| #61 | S3-11 | B7 | Must | S | n8n : récapitulatif hebdomadaire + mesure de sobriété |
| #62 | S3-12 | B7 | Must | M | Outil interne no code (modération / statistiques) et note d'amélioration |
| #63 | S3-13 | B8 | Must | M | Brique d'IA : modération automatique du chat (API Claude) |
| #64 | S3-14 | B8 | Must | S | RGPD : export et suppression du compte, information, durée de conservation |
| #65 | S3-15 | B2 | Must | S | Optimisation SQL : 3 requêtes avec EXPLAIN avant / après |
| #66 | S3-17 | Bonus | Could | M | Bonus : joueur virtuel pour compléter une partie |
| #67 | S3-16 | B4 | Must | S | Démonstration intégrée J4 + release v0.3.0 + revue Sprint 3 |

## Sprint 4 — Stabilisation et rendus (J5) (2027-01-13 → 2027-01-19)

| Ticket | ID | Partie | Priorité | Taille | Titre |
|---|---|---|---|---|---|
| #68 | S4-01 | Q1 | Must | M | Cahiers de tests : 15 cas PHP, 15 cas JS, 15 cas de règles |
| #69 | S4-02 | Q1 | Must | S | 5 scénarios de recette (dont 2 no code) et suivi des anomalies |
| #70 | S4-03 | Q1 | Must | S | Audit de sécurité (skills Strix) et corrections |
| #71 | S4-04 | B6 | Must | M | Audit RGAA (5 écrans) avec NVDA, taux de conformité et plan de correction |
| #72 | S4-05 | B5 | Must | S | Guide de style (page de documentation des composants) |
| #73 | S4-06 | Q4 | Must | M | Documentation des 3 frameworks + OpenAPI à jour |
| #74 | S4-07 | Q4 | Must | M | Documentation utilisateur (2 profils, 2 formats) et support d'accompagnement |
| #75 | S4-08 | Q2 | Must | XS | Gel de version : v1.0.0 des 3 frameworks (J5) |
| #76 | S4-09 | Q3 | Must | S | Livrables IA : journal (≥ 5 sessions), comparaison IA / sans IA, déclaration d'usage |
| #77 | S4-10 | C | Must | M | Rapport qualité et accessibilité (PDF) |
| #78 | S4-11 | C | Must | L | Dossier de conception et de développement (PDF 25-40 p) + note de positionnement |
| #79 | S4-12 | C | Must | M | Support de soutenance (PDF) et vidéo de démonstration (≤ 3 min) |
| #80 | S4-13 | C | Must | S | Vérification finale et dépôt des 9 rendus (mardi 19/01) |

## Sprint 5 — Soutenance (2027-01-20 → 2027-01-26)

| Ticket | ID | Partie | Priorité | Taille | Titre |
|---|---|---|---|---|---|
| #81 | S5-01 | Soutenance | Must | M | Préparer l'oral individuel : cœur des frameworks ligne par ligne |
| #82 | S5-02 | Soutenance | Must | S | Répéter la présentation (10 min) et le jeu de rôles d'accompagnement |

## Tickets récurrents

| Ticket | ID | Partie | Priorité | Taille | Titre |
|---|---|---|---|---|---|
| #83 | R-01 | C | Must | XS | Journal de contribution hebdomadaire (récurrent) |
| #84 | R-02 | Q3 | Must | XS | Journal des sessions d'IA (récurrent) |
