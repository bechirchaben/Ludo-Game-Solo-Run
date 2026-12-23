# Workflow Git et contribution

> Livrable Q2. Projet réalisé en solo : le workflow d'équipe est conservé (branches, PR, revue), la revue par un pair est remplacée par une **auto-relecture outillée** (voir § 5).

## 1. Branches

```
main  ──●────────●──────────●──────●──  (protégée, toujours fonctionnelle)
         ╲      ╱  ╲       ╱
          ●──●─╱    ●──●──╱              branches courtes (1 ticket = 1 branche, 1 à 3 jours max)
```

| Préfixe | Usage | Exemple |
|---|---|---|
| `feat/` | Nouvelle fonctionnalité | `feat/14-routeur-php` |
| `fix/` | Correction d'anomalie | `fix/52-double-deplacement` |
| `docs/` | Documentation | `docs/3-regles-du-jeu` |
| `test/` | Tests / cahiers de tests | `test/61-cas-routeur` |
| `chore/` | Outillage, config, CI | `chore/20-docker-compose` |
| `refactor/` | Restructuration sans changement de comportement | `refactor/33-extraire-validator` |

Le numéro est celui du ticket GitHub.

## 2. Commits — Conventional Commits

```
<type>(<portée>): <description à l'impératif, en français> (#<ticket>)

<corps facultatif : le POURQUOI, pas le quoi>
```

- **Types** : `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `perf`, `style`, `ci`.
- **Portées** : `nyx-php`, `nyx-js`, `nyx-sass`, `api`, `web`, `db`, `nocode`, `ia`, `a11y`, `docker`, `docs`, `pilotage`.
- Un commit = une seule intention. Cible : ~100 lignes, max ~300.
- **Pas de ligne `Co-Authored-By`** ni de mention d'outil d'IA dans les commits ou PR.

Exemples :
```
feat(nyx-php): ajoute le conteneur d'injection avec autowiring (#15)
fix(api): refuse un déplacement hors tour du joueur (#48)
docs(adr): ADR-002 choix de l'interrogation courte adaptative (#9)
```

## 3. Pull requests

1. `git switch -c feat/<n°>-<slug>` depuis `main` à jour.
2. Commits atomiques, `git push -u origin <branche>`.
3. `gh pr create --fill` : le modèle de PR s'applique ; mettre `Closes #<n°>`.
4. Auto-relecture (checklist du modèle) + relecture par l'agent `code-reviewer` pour les PR de code ; consigner les retours dans la PR.
5. Fusion par **squash** si la branche a des commits de travail, sinon **merge**. Supprimer la branche.

## 4. Versions (SemVer) et CHANGELOG

Chaque framework est versionné indépendamment :

| Tag | Quand |
|---|---|
| `php-v0.1.0`, `js-v0.1.0`, `sass-v0.1.0` | Fin du Sprint 1 |
| `…-v0.2.0` | Fin du Sprint 2 |
| `…-v0.3.0` | Fin du Sprint 3 |
| `…-v1.0.0` | Gel de version, Sprint 4 (J5) |

- `MAJOR` : rupture de compatibilité · `MINOR` : ajout compatible · `PATCH` : correction.
- Le `CHANGELOG.md` de chaque framework (format *Keep a Changelog*) est mis à jour **dans la même PR** que le changement.
- `git tag -a php-v0.1.0 -m "nyx-php 0.1.0"` puis `git push origin php-v0.1.0`.

## 5. Revue en solo — protocole

Le sujet demande une relecture par un autre membre. Seul sur le projet, je compense par :

1. **Checklist** de relecture du modèle de PR (correction, lisibilité, architecture, sécurité, performance, accessibilité, règle d'or).
2. **Relecture différée** : une PR n'est fusionnée qu'après une relecture à froid du diff complet sur GitHub.
3. **Relecture assistée** par un agent de revue ; ses remarques sont reportées en commentaire de PR, et les corrections tracées.
4. Ce protocole est documenté ici et justifié dans le dossier (Q2).

## 6. Anomalies

Ticket avec le modèle « Anomalie » → gravité (bloquante / majeure / mineure) → branche `fix/` → nouveau passage du cas de test concerné → statut mis à jour dans `docs/qualite/suivi-anomalies.md`. Détail des gravités, des délais et du cycle de vie : [stratégie de tests § 10](docs/qualite/strategie-tests.md#10-protocole-danomalies).
