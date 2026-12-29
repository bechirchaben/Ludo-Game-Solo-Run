# Ludo: Realm of Shadows — Studio Nyx

[![CI](https://github.com/bechirchaben/Ludo-Game-Solo-Run/actions/workflows/ci.yml/badge.svg)](https://github.com/bechirchaben/Ludo-Game-Solo-Run/actions/workflows/ci.yml)

> Projet semestriel S1 3A — RNCP 42200 Bloc 2 (Développement Web) — École .decode
> Jeu de plateau multijoueur au tour par tour (**angle A**), 3 à 4 joueurs, joué dans le navigateur, sans rechargement de page.
> Construit avec **trois frameworks maison** : `nyx-php` (API), `nyx-js` (front « mini-React ») et `nyx-sass` (design system).

| | |
|---|---|
| **Rendus** | mardi 19 janvier 2027 |
| **Soutenance** | mardi 26 janvier 2027 |
| **Équipe** | Bechir Chaabane (projet réalisé en solo) |
| **Pilotage** | [Tableau GitHub Projects n°3](https://github.com/users/bechirchaben/projects/3) (Kanban, Sprints, Sprint en cours, Roadmap) |

## Règle d'or

**Le framework ne connaît pas le jeu.** Aucune notion de plateau, de pion, de carte, de joueur ou de tour n'apparaît dans `frameworks/`. Le jeu (`apps/ludo/`) est une application comme une autre, construite avec ces frameworks. La mini-application [`apps/todo-demo/`](apps/todo-demo/README.md) le prouve.

## Arborescence

```
frameworks/          ← code générique, réutilisable, versionné (tags php-vX.Y.Z, js-vX.Y.Z, sass-vX.Y.Z)
  nyx-php/           ← framework PHP 8.2+ orienté objet, mode API (routeur, conteneur DI, validation, DAL, CLI)
  nyx-js/            ← framework JS ES6 (DOM virtuel, composants, store, routeur, client HTTP, type_checker)
  nyx-sass/          ← framework SASS (tokens, mixins, fonctions, grille, composants, thèmes)
apps/
  ludo/api/          ← API du jeu (construite avec nyx-php)
  ludo/web/          ← interface du jeu (construite avec nyx-js + nyx-sass)
  todo-demo/         ← preuve de généricité (< 300 lignes)
nocode/              ← exports des scénarios n8n (automatisations, outil interne)
docker/              ← images et configuration (nginx, php-fpm)
docs/                ← conception, architecture, ADR, données, API, qualité, accessibilité, pilotage
scripts/             ← outillage du dépôt (initialisation GitHub, etc.)
```

## Lancement (une commande)

Prérequis : Docker avec Compose v2 (Docker Desktop sous Windows et macOS).

```bash
cp .env.example .env            # une seule fois, puis remplacer chaque « change-me » (openssl rand -hex 32)
docker compose up -d --build    # démarre nginx, PHP, le planificateur, PostgreSQL, n8n et compile le SASS
sh scripts/installer-n8n.sh     # une fois : secret des webhooks et workflows dans n8n
sh scripts/verifier-docker.sh   # facultatif : 25 contrôles automatiques
```

| Service | URL |
|---|---|
| Jeu (front) | http://localhost:8080 |
| API | http://localhost:8080/api |
| n8n (outils internes) | http://localhost:5678 (compte propriétaire créé au premier accès) |

Les ports ne sont ouverts que sur la machine (`127.0.0.1`). Détail des services, choix et commandes utiles : [docs/architecture/docker.md](docs/architecture/docker.md).

## Documentation

| Document | Contenu |
|---|---|
| [EXPLICATIONS.md](EXPLICATIONS.md) | Explication pédagogique détaillée du projet, de l'architecture, des techniques et de chaque sprint |
| [docs/pilotage/SPRINTS.md](docs/pilotage/SPRINTS.md) | Tableau des sprints (objectifs, dates, livrables) |
| [docs/pilotage/ROADMAP.md](docs/pilotage/ROADMAP.md) | Feuille de route (diagramme de Gantt) |
| [docs/pilotage/EXIGENCES.md](docs/pilotage/EXIGENCES.md) | Matrice de traçabilité sujet → livrable → sprint |
| [docs/pilotage/SUIVI.md](docs/pilotage/SUIVI.md) | État d'avancement, mis à jour à chaque session |
| [docs/architecture/integration-continue.md](docs/architecture/integration-continue.md) | CI (5 tâches à chaque PR) et publication des versions des frameworks |
| [docs/pilotage/revues/](docs/pilotage/revues/) | Revues et rétrospectives de sprint |
| [CONTRIBUTING.md](CONTRIBUTING.md) | Workflow Git, conventions de commit, revue |
| [CLAUDE.md](CLAUDE.md) | Fichier d'instructions pour les assistants de code (livrable Q3) |

## Stack

PHP 8.2+ (sans framework tiers) · PostgreSQL 16 · JavaScript ES6 natif en modules · Dart Sass · Docker Compose · n8n (no code) · API Claude (brique d'IA).
