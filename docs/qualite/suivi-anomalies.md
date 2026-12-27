# Suivi des anomalies

> Registre tenu selon le protocole de la [stratégie de tests § 10](strategie-tests.md#10-protocole-danomalies) et de [CONTRIBUTING.md § 6](../../CONTRIBUTING.md).
> Chaque anomalie a d'abord une issue GitHub créée avec le modèle « Anomalie » (label `type: bug`). Ce tableau en garde la trace dans le dépôt pour le dossier de rendu.

## Gravités et délais

| Gravité | Délai |
|---|---|
| Bloquante | Corrigée avant toute autre tâche |
| Majeure | Corrigée dans le sprint en cours |
| Mineure | Backlog ; peut être coupée comme une *Could* |

Statuts : `Ouverte` → `En cours` → `Corrigée` (PR fusionnée) → `Vérifiée` (cas rejoué avec succès), ou `Refusée` (motif obligatoire).

## Registre

| Issue | Date | Gravité | Cas de test | Résumé | Test de non-régression | PR de correction | Statut | Vérifiée le |
|---|---|---|---|---|---|---|---|---|
| [#121](https://github.com/bechirchaben/Ludo-Game-Solo-Run/issues/121) | 27/12/2026 | Mineure | SASS-NAV-07 | Zone `[data-nyx-theme]` : le texte gardait la couleur du thème parent (nyx-sass, S1-14 ; trouvée en S1-15 par l'audit des maquettes) | SASS-NAV-07, page `themes.html` sous 9 préférences | #119 | Vérifiée | 27/12/2026 (CI de la PR #120) |
| [#122](https://github.com/bechirchaben/Ludo-Game-Solo-Run/issues/122) | 27/12/2026 | Mineure | PHP-KER-03 | `ErrorGuard` : « Fatal error » affiché avant le JSON sans php.ini de production (nyx-php, S1-02 ; trouvée en S1-16 sous PHP 8.2) | PHP-KER-03 sous PHP 8.2 sans php.ini (tâche PHP de la CI) | #120 | Corrigée (vérifiée par la CI de la PR) | 27/12/2026 |

## Bilan par sprint

| Sprint | Ouvertes | Corrigées | Refusées | Restant ouvertes à la revue (B / M / m) |
|---|---|---|---|---|
| 0 | 0 | 0 | 0 | 0 / 0 / 0 (aucun code ; défauts de documents listés dans la [revue du Sprint 0](../pilotage/revues/sprint-0.md#5-anomalies-et-défauts-trouvés)) |
| 1 | 2 | 2 | 0 | 0 / 0 / 0 (détail dans la [revue du Sprint 1](../pilotage/revues/sprint-1.md#5-anomalies-et-défauts-trouvés)) |
| 2 | | | | |
| 3 | | | | |
| 4 | | | | |
