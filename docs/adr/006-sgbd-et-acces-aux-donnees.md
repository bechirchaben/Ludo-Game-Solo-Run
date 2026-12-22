# ADR 006 — SGBD et accès aux données

| | |
|---|---|
| **Statut** | Accepté |
| **Date** | 22/12/2026 |
| **Tickets** | S0-08 (modèle), S0-10 (concurrence), S1-07 (couche d'accès), S2-01 (migrations), S3-15 (optimisation) |
| **Exigences** | A3 (MCD/MLD, concurrence), B2 (PDO préparé, query builder, Repository, hydratation, transactions, aucune action perdue ou doublée) |
| **Détail** | [modèle de données](../donnees/modele-de-donnees.md), [concurrence](../donnees/concurrence.md), [nyx-php.md](../architecture/nyx-php.md) § 4.5 et § 7 |

## Contexte

Les données du jeu sont relationnelles : comptes, parties, participations, coups, messages, signalements. La partie la plus exigeante est la **concurrence** : 4 joueurs, et parfois le minuteur, peuvent agir sur la même partie au même instant. Il faut **aucune action perdue ni doublée**.

Nous avons besoin :
- d'un **verrou de ligne** avec délai d'attente ;
- de **transactions** fiables, y compris pour les migrations ;
- de **contraintes** déclarées en base (CHECK, UNIQUE) ;
- d'un stockage de l'**état courant** du jeu sous forme de document (l'instantané) ;
- de requêtes analytiques (classement, statistiques), avec `EXPLAIN` pour l'optimisation.

## Options étudiées

### SGBD

| Critère | **PostgreSQL 16** (choisi) | MySQL 8 / MariaDB | SQLite |
|---|---|---|---|
| Verrou de ligne + délai | `SELECT … FOR UPDATE` + `SET LOCAL lock_timeout` (par transaction) | `FOR UPDATE` + `innodb_lock_wait_timeout` (par session, en secondes) | Verrou de **toute la base** en écriture |
| DDL transactionnel (une migration ratée est annulée entièrement) | Oui | **Non** : chaque `CREATE` ou `ALTER` valide implicitement la transaction | Oui |
| Document JSON indexable | `jsonb` | `JSON` | Texte JSON |
| Index partiels (`WHERE status = 'in_progress'`) | Oui | Non | Oui |
| Codes d'erreur normalisés (SQLSTATE) exploitables | Oui (`55P03` verrou, `23505` unicité) | Oui, avec des codes propres | Limités |
| Écritures simultanées de plusieurs processus PHP | Oui | Oui | Mal adapté |
| Image Docker officielle, PDO natif | Oui | Oui | Fichier local |

### Accès aux données

| | **Constructeur de requêtes + Repository + hydrateur, sans ORM** (choisi) | ORM maison (relations, chargement paresseux) |
|---|---|---|
| Exigence B2 | Couvre exactement « query builder, Repository, hydratation » | Va au-delà |
| Coût | Quelques centaines de lignes | Plusieurs semaines |
| Requêtes optimisées (S3-15) | SQL explicite, visible dans `EXPLAIN` | SQL généré, plus dur à lire |
| Risque | Un peu de code répétitif dans les dépôts | Requêtes N+1 cachées par le chargement paresseux |

### Stockage de l'état d'une partie

| | **Historique des coups + instantané JSON** (choisi) | Tout recalculer depuis l'historique | État entièrement en colonnes et tables |
|---|---|---|---|
| Lecture de l'état (1 à 3 s par joueur) | Une ligne (`game_states`) | Rejouer tous les coups | Une dizaine de jointures |
| Rejeu pas à pas (angle A) | `moves` est la source de vérité | Idem | À reconstituer |
| Évolution des règles | Le document change sans migration | Idem | Migration à chaque règle |

## Décision

- **PostgreSQL 16** avec **PDO**, en requêtes préparées **exclusivement**, sans émulation (`PDO::ATTR_EMULATE_PREPARES = false`).
- **Pas d'ORM** : un constructeur de requêtes, des dépôts (Repository) et un hydrateur vers des objets typés.
- **Historique** (`moves`) comme source de vérité, plus un **instantané** (`game_states.state`, `jsonb`) réécrit dans la même transaction que chaque coup.
- **Verrou pessimiste** de la partie (`FOR UPDATE`, `lock_timeout = 2s`, sinon 503 `GAME_BUSY`), **version** côté client (409) et **clé d'idempotence** (concurrence.md).

## Conséquences

- ✅ Une migration qui échoue à mi-chemin est annulée entièrement : la base n'est jamais dans un état intermédiaire.
- ✅ Les erreurs de base deviennent des exceptions précises (`LockTimeoutException`, `UniqueViolationException`) traduites en 503 et 409.
- ✅ Le rejeu lit `moves` ; l'instantané peut toujours être reconstruit à partir de l'historique.
- ⚠️ L'instantané JSON n'est pas contraint par le schéma : sa cohérence repose sur le moteur de règles et ses tests (ADR 008).
- ⚠️ Pas de requêtes portables d'un SGBD à l'autre (`jsonb`, `FOR UPDATE`, index partiels). C'est assumé : on ne prévoit pas de changer de SGBD.
