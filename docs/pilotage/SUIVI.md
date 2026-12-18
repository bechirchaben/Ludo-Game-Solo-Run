# Suivi d'avancement

> **À lire en premier à chaque session** (voir CLAUDE.md § 1). Mis à jour à la fin de chaque session.

## État actuel

| | |
|---|---|
| **Date de mise à jour** | 18/12/2026 (session 2) |
| **Sprint en cours** | Sprint 0 — Conception (18/12 → 23/12) |
| **Prochain jalon** | J1 (studio, jeu, angle A) puis J3 Go/No-Go le mer. 23/12 |
| **Tableau** | https://github.com/users/bechirchaben/projects/3 (vues : Kanban, Sprints, Sprint en cours, Roadmap) |
| **Backlog** | 84 tickets — index : [BACKLOG.md](BACKLOG.md), source : `scripts/backlog.json` |

## Prochaines actions (dans l'ordre)

1. **S0-03** (#3) : relire et fusionner la PR `docs/3-regles-v1`, puis fermer le ticket.
2. **S0-01** (#1) : écrire à l'équipe pédagogique pour valider le solo et le calendrier compressé.
3. **S0-02** (#2) : fiche studio et jeu + problématique reformulée + angle A.
4. **S0-05** (#5) : machines à états partie + tour (le tour est déjà décrit au § 4.1 des règles v1 : le passer en Mermaid).
5. Puis S0-08 (données) → S0-11 (OpenAPI) → architecture et ADR → charte et maquettes.

## Sessions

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
