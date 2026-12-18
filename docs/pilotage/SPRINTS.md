# Tableau des sprints

> Calendrier compressé : démarrage le **vendredi 18/12/2026**, dépôt des rendus le **mardi 19/01/2027**, soutenance le **mardi 26/01/2027**.
> Le sujet prévoit des sprints de 2 semaines sur un semestre ; le temps restant (32 jours, en solo) impose des **sprints d'une semaine**. Cet écart est à faire valider (ticket S0-01).
> Les tickets de chaque sprint sont listés dans [BACKLOG.md](BACKLOG.md) et dans le tableau GitHub Projects (vue « Sprints »).

## Vue d'ensemble

| Sprint | Dates | Jalon | Objectif | Livrables clés | Versions |
|---|---|---|---|---|---|
| **S0 — Conception** | ven. 18/12 → mer. 23/12 (6 j) | J1, J2, J3 (Go/No-Go) | Tout concevoir avant de coder | Règles v1, studio, parcours, machines à états, user stories, risques, MCD/MLD, RGPD, OpenAPI, architecture des 3 frameworks, ADR, charte, inventaire des composants, maquettes BF, stratégie de tests | — |
| **S1 — Frameworks** | jeu. 24/12 → mer. 30/12 (7 j) | v0.1.0 | Le socle technique, testé | Docker en une commande, nyx-php (noyau, routeur, DI, middlewares, validation, DAL, CLI), nyx-js (vDOM, composants, store, routeur, HTTP, type_checker), nyx-sass (tokens, mixins, fonctions, thèmes), CI, maquettes HF | `*-v0.1.0` |
| **S2 — Tranche verticale** | jeu. 31/12 → mer. 06/01 (7 j) | — | Une partie de Ludo classique jouable à 3 | Migrations + seed (50 joueurs, 1 000 parties), comptes, profil, salon, salle d'attente, synchro, moteur de règles, actions transactionnelles, écran de partie accessible, 12 composants, mini-app, webhooks HMAC | `*-v0.2.0` |
| **S3 — Jeu complet** | jeu. 07/01 → mar. 12/01 (6 j) | J4 (démo intégrée) | Toutes les fonctionnalités | Passifs et capacités, cartes, minuteur + action auto, déconnexion, chat, fin de partie, classement, rejeu, Tour Nocturne, ARIA live, 2 automatisations n8n, outil interne, IA, RGPD, optimisation SQL | `*-v0.3.0` |
| **S4 — Stabilisation et rendus** | mer. 13/01 → mar. 19/01 (7 j) | J5 + **dépôt** | Qualité et livraison | 45 cas de tests, 5 recettes, audit sécurité, audit RGAA, guide de style, docs frameworks, doc utilisateur, rapport qualité, dossier PDF, note de positionnement, support + vidéo | `*-v1.0.0` |
| **S5 — Soutenance** | mer. 20/01 → mar. 26/01 (7 j) | Soutenance | Préparer l'oral | Révision ligne par ligne, répétitions, jeu de rôles | — |

## Cérémonies (adaptées au solo)

| Moment | Durée | Trace |
|---|---|---|
| **Planification** (1er jour du sprint) | 30 min | Tickets du sprint passés de « Backlog » à « À faire » dans le Kanban |
| **Point quotidien** (début de session) | 5 min | Lecture de [SUIVI.md](SUIVI.md) : fait / à faire / blocages |
| **Revue de sprint** (dernier jour) | 30 min | `docs/pilotage/revues/sprint-N.md` : objectifs atteints, démo, campagne de tests datée |
| **Rétrospective** (dernier jour) | 15 min | Même fichier : ce qui a marché, ce qui a bloqué, 1 à 3 actions d'amélioration |
| **Journal de contribution** (dimanche) | 10 min | [journal-contribution.md](journal-contribution.md) |

## Charge et marge

- Environ **6 h de travail effectif par jour** sur 32 jours, soit ~190 h. Les jours fériés (25/12, 01/01) sont des jours allégés.
- Chaque sprint garde ~15 % de marge pour les anomalies.
- **Règle de coupe** : si un sprint dérape de plus d'une journée, les tickets *Could* sont reportés, puis les *Should*. Les *Must* ne sont jamais coupés : ils correspondent aux exigences notées et aux critères RNCP.

## Définition de « terminé » (pour chaque ticket)

1. Critères d'acceptation cochés.
2. Cas de test ajouté au cahier et exécuté.
3. PR fusionnée avec la checklist d'auto-relecture remplie.
4. CHANGELOG du framework mis à jour (si framework touché).
5. EXPLICATIONS.md mis à jour (si nouveau concept).
6. Ticket en « Terminé » dans le Kanban.
