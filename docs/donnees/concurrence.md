# Stratégie de gestion des actions concurrentes

> Ticket S0-10 (#10), partie A3 du sujet. Rédigé le 21/12/2026.
> S'appuie sur le [modèle de données](modele-de-donnees.md) (`games.version`, `moves.seq`, `moves.idempotency_key`) et les [machines à états](../conception/machines-a-etats.md). Répond aux risques R03, R04 et R05 de l'[analyse des risques](../conception/risques.md).

## 1. Le problème

PHP-FPM traite plusieurs requêtes **en parallèle** (un processus par requête). Deux requêtes qui touchent la **même partie** peuvent donc lire le même état, décider chacune de leur côté, puis écrire. La seconde écrase alors la première : c'est une **mise à jour perdue**, et la partie devient incohérente.

Situations réelles dans le jeu :

| # | Situation | Ce qui pourrait mal tourner |
|---|---|---|
| S1 | Le joueur a le jeu ouvert dans **deux onglets** et joue deux coups différents | Deux coups appliqués pour un seul lancer |
| S2 | **Double clic**, ou requête renvoyée par le réseau | Le même coup appliqué deux fois |
| S3 | Le joueur joue à la 30e seconde **pendant que** l'interrogation d'un adversaire déclenche l'action automatique | Le coup du joueur **et** l'action automatique appliqués |
| S4 | Deux joueurs rejoignent la **dernière place** d'une salle en même temps | 5 joueurs dans une partie à 4 places |
| S5 | Un même compte rejoint **deux salles** en même temps depuis deux onglets | Joueur inscrit dans deux parties actives |
| S6 | Un adversaire **abandonne** pendant que le joueur actif déplace un pion | Coup calculé sur un état où l'adversaire est encore là |

## 2. La stratégie : trois protections complémentaires

```
Client ──(intention + version attendue + clé d'idempotence)──▶ API
                                                               │
   BEGIN                                                       │
   ① SELECT … FROM games WHERE id = :id FOR UPDATE   ← verrou de la partie (pessimiste), puis appartenance
   ② clé d'idempotence déjà vue ?  → oui : 200, état actuel, rien d'autre
   ③ échéance du minuteur dépassée ? → action automatique d'abord
   ④ version attendue = games.version ? → non : 409 STALE_VERSION  (contrôle optimiste ; sauf abandon)
   ⑤ moteur de règles : transition permise ? → non : 403 / 409 / 422
   ⑥ INSERT moves (…, idempotency_key), UPDATE game_states, UPDATE games SET version = version + 1
   COMMIT
   ⑦ après COMMIT seulement : événements, webhooks
```

### 2.1 Verrou pessimiste de la partie : `SELECT … FOR UPDATE`

Toute requête qui **modifie** une partie commence par verrouiller **sa ligne** dans `games`. Une deuxième requête sur la **même** partie attend que la première ait fait `COMMIT`, puis lit l'état **à jour**. Les requêtes de **parties différentes** ne s'attendent jamais.
- **Pourquoi ça suffit** : avec le niveau d'isolation par défaut de PostgreSQL (`READ COMMITTED`), une requête qui obtient le verrou après une autre voit les données validées par celle-ci. Les écritures sur une même partie sont donc **mises en file**, une par une.
- **Coût** : au plus 4 joueurs par partie, et une transaction dure quelques millisecondes. L'attente est imperceptible.

### 2.2 Contrôle optimiste de la version, côté client

Chaque intention envoyée par le client porte la **version de l'état** sur laquelle le joueur a décidé (`expected_version`). Sous verrou, le serveur la compare à `games.version` : si elle diffère, l'état a changé depuis que le joueur l'a vu. La requête est alors refusée en **409 `STALE_VERSION`**, et le client recharge l'état puis recalcule l'aperçu.
- **Pourquoi en plus du verrou** : le verrou empêche deux écritures **simultanées**, mais pas une écriture fondée sur un état **ancien**. Exemple : le joueur a vu l'état v19, un adversaire abandonne (v20), puis le coup du joueur arrive. Sans la version, le coup serait appliqué sur un état que le joueur n'a jamais vu (S6).
- `games.version` augmente de 1 à **chaque transaction** qui modifie la partie. `moves.seq` numérote les **événements** : une transaction peut en produire plusieurs (ex. : `dice_rolled` puis `turn_ended`).

### 2.3 Clé d'idempotence, contre le double envoi

Le client génère un **UUID par intention** (pas par requête) : un double clic ou un renvoi réseau réutilise la même clé. Sous verrou, le serveur cherche la clé dans `moves`. Si elle y est, l'action **a déjà été appliquée** : il répond 200 avec l'état actuel, sans rien refaire. La contrainte `UNIQUE (game_id, idempotency_key)` est le **dernier filet** si le code oubliait la vérification.
- **Même clé, intention différente** (autre `type` ou autres paramètres) : c'est un bogue du client, refusé en **422 `IDEMPOTENCY_KEY_REUSED`** au lieu de renvoyer le résultat d'une autre demande (ajouté par S0-11, [contrat d'API](../api/contrat-api.md) § 7).
- **Pourquoi avant le contrôle de version** (étape ② avant ④) : la deuxième copie d'un double clic porte l'**ancienne** version. Sans ce rang, elle recevrait un 409 trompeur alors que l'action a bien été faite.

### 2.4 Règles d'implémentation

**Livré en S2-08** : étapes ①, ②, ④, ⑤ et ⑥ ([GameCommandHandler.php](../../apps/ludo/api/src/Game/GameCommandHandler.php)). L'étape ③ (échéance) arrive avec S3-04, l'étape ⑦ est livrée avec S2-12 (`GameFinished`, après le `COMMIT`). La clé est portée par le **premier événement** de l'action (`dice_rolled` ou `piece_moved`). Le refus est journalisé **hors** de la transaction : à l'intérieur, il serait annulé avec elle.

| Règle | Raison |
|---|---|
| **Un seul point d'entrée** pour modifier une partie : un service `GameCommandHandler` qui applique les étapes ① à ⑦ | Aucun contrôleur ne peut oublier le verrou |
| **Ordre fixe des verrous** : d'abord `users` (si besoin), puis `games` | Deux transactions qui verrouillent dans le même ordre ne peuvent pas s'interbloquer (pas de *deadlock*) |
| **Verrou du joueur en `FOR NO KEY UPDATE`**, pas en `FOR UPDATE` (S2-05) | Écrire `games.host_user_id` fait vérifier la clé étrangère : PostgreSQL pose un verrou `FOR KEY SHARE` sur la ligne du nouvel hôte. `FOR UPDATE` le bloquerait, à l'envers de l'ordre ci-dessus : un transfert d'hôte attendrait un joueur qui est en train de créer ou de rejoindre une partie. `FOR NO KEY UPDATE` bloque toujours les autres écritures sur ce joueur, mais pas cette vérification |
| **Aucun appel réseau dans la transaction** (webhooks, IA, n8n) : ils partent **après** `COMMIT` | Un appel lent (5 s pour l'IA) bloquerait la partie pour tous les joueurs |
| **Délai d'attente du verrou** : `SET LOCAL lock_timeout = '2s'` ; au-delà, **503 `GAME_BUSY`** avec `Retry-After: 1` | Ne jamais laisser une requête suspendue indéfiniment |
| **Lectures sans verrou** : `GET /state` lit sans verrouiller (PostgreSQL ne bloque pas les lecteurs) | L'interrogation de 4 joueurs toutes les 1-2 s ne ralentit pas les coups |
| **Minuteur « vérifié deux fois »** : `GET /state` teste `turn_deadline < now()` **sans** verrou ; seulement si c'est vrai, il ouvre une transaction, verrouille et **re-teste** avant de jouer l'action automatique | Une seule action automatique même si 4 joueurs interrogent au même instant (S3) |

## 3. Scénario pas à pas : deux coups simultanés (S1, deux onglets)

**Contexte** : c'est au tour de Sami, l'état est en version 19 et le dé vaut 4. Dans l'onglet A, il clique sur son Chevalier ; dans l'onglet B, presque au même instant, sur son Cheval. Les deux requêtes partent avec `expected_version = 19` et deux clés d'idempotence différentes.

```mermaid
sequenceDiagram
    autonumber
    participant A as Onglet A (Chevalier)
    participant B as Onglet B (Cheval)
    participant P1 as Processus PHP 1
    participant P2 as Processus PHP 2
    participant D as PostgreSQL

    A->>P1: POST actions move knight, version 19, clé K1
    B->>P2: POST actions move horse, version 19, clé K2
    P1->>D: BEGIN puis SELECT games FOR UPDATE
    D-->>P1: Verrou obtenu, version 19
    P2->>D: BEGIN puis SELECT games FOR UPDATE
    Note over P2,D: P2 attend : la ligne est verrouillée par P1
    P1->>D: K1 inconnue, version 19 = 19, coup légal
    P1->>D: INSERT moves, UPDATE game_states, version 20
    P1->>D: COMMIT (verrou libéré)
    P1-->>A: 200 état version 20
    D-->>P2: Verrou obtenu, version 20 (état à jour)
    P2->>D: K2 inconnue, version attendue 19 différente de 20
    P2->>D: ROLLBACK
    P2-->>B: 409 STALE_VERSION
    B->>B: Recharge l'état v20 : le coup du Chevalier est joué, c'est au joueur suivant
```

| Étape | Processus 1 (Chevalier) | Processus 2 (Cheval) | `games.version` |
|---|---|---|---|
| 1 | `BEGIN`, `SELECT … FOR UPDATE` : obtient le verrou | — | 19 |
| 2 | Vérifie K1 (inconnue), la version (19 = 19) et la légalité | `BEGIN`, `SELECT … FOR UPDATE` : **attend** | 19 |
| 3 | Écrit le coup, l'instantané et la version 20, puis `COMMIT` | attend encore | 20 |
| 4 | Répond 200 (v20) | Obtient le verrou et lit la version **20** | 20 |
| 5 | — | K2 inconnue, mais version attendue 19 ≠ 20 : `ROLLBACK`, **409** | 20 |

**Résultat** : un seul coup appliqué, une seule ligne ajoutée dans `moves` et aucun état incohérent. L'onglet B affiche l'état réel.

**Variante S3 (coup à la 30e seconde contre l'action automatique)** : le premier processus qui obtient le verrou décide. Si c'est le coup du joueur, la phase passe à `resolve` puis plus loin : le second processus re-teste l'échéance, qui a changé, et ne fait rien. Si c'est l'action automatique, le coup du joueur arrive avec une version périmée et reçoit 409. **Jamais les deux.**

## 4. Comparaison avec les alternatives

| Critère | **Retenu : verrou de ligne + version + idempotence** | Verrou optimiste seul (`UPDATE … WHERE version = :v`) | Isolation `SERIALIZABLE` | Verrou applicatif (fichier) |
|---|---|---|---|---|
| Principe | On **attend** son tour pour écrire, puis on vérifie la version | On écrit, et on vérifie **à la fin** que personne n'a écrit entre-temps (0 ligne modifiée = conflit) | PostgreSQL détecte les conflits et annule une des transactions | Un fichier verrou par partie |
| Mise à jour perdue | Impossible | Impossible | Impossible | Possible si un processus plante sans libérer le verrou |
| Action automatique unique (S3) | Garantie simplement (re-test sous verrou) | Possible, mais les 4 interrogations simultanées calculent **toutes** l'action, puis 3 échouent | Garantie, mais avec des échecs à réessayer | Fragile |
| Code à écrire | Une étape au début de chaque transaction | Une **boucle de nouvel essai** autour de chaque action (relire, recalculer, réécrire) | Boucle de nouvel essai partout, pour l'erreur 40001 | Gestion des fichiers, des délais et des plantages |
| Performance pour 3-4 joueurs | Excellente (quelques ms d'attente) | Excellente, sauf quand il y a des conflits (travail refait) | Bonne, mais avec des annulations imprévisibles | Mauvaise avec plusieurs processus |
| Facile à expliquer et à tester | **Oui** : deux connexions dans un test suffisent | Moyen | Difficile (conflits peu reproductibles) | Moyen |

**Pourquoi pas le verrou optimiste seul ?** Il est excellent quand les conflits sont **rares** et le calcul **léger**. Ici, les conflits sont **prévisibles** : toutes les 30 s, plusieurs interrogations arrivent ensemble à l'échéance du minuteur. Et le calcul est **lourd** : moteur de règles, plusieurs écritures. Avec le verrou optimiste seul, il faudrait refaire ce travail à chaque conflit, et écrire une boucle de nouvel essai partout.

On garde quand même le **contrôle optimiste côté client** (la version attendue). Il répond à un autre problème : une décision prise sur un état ancien (§ 2.2).

## 5. Cas de test « actions simultanées »

C1, C2, C5 et C8 sont livrés avec S2-08 (#45), C3, C4 et C7 avec S3-04 (#54), C9 avec S3-05 (#55), C10 et C11 avec S3-06 (#56) ; tous seront repris dans le cahier de tests (S4-01, #68).

**Méthode.** Deux outils complémentaires :
- un test PHP ouvre **deux connexions PDO** : la première tient le verrou, on observe ce que fait la seconde. C'est **reproductible** (C8, cas INT-ACTION-05) ;
- [cas-concurrence.mjs](../../scripts/cas-concurrence.mjs) envoie de **vraies requêtes HTTP simultanées** à une pile démarrée, sur plusieurs manches (`node scripts/cas-concurrence.mjs [adresse]`) : CONC-01 = C5, CONC-02 = C1, CONC-03 = C2, CONC-04 = C3 et C4 (six interrogations et un coup en retard à l'échéance), CONC-05 = C7, CONC-06 = C9, CONC-07 = C10 et C11. Il est écrit en Node et non en `curl`, car il faut lire l'état JSON pour choisir le coup suivant.

**Contre-épreuves** (29/12/2026) : verrou retiré, CONC-01 échoue à la première manche (une des deux arrivées finit en erreur 500, arrêtée par la contrainte d'unicité) ; contrôle de la clé retiré, CONC-03 échoue (409 au lieu de 200). Le 31/12/2026, verrou du message retiré, CONC-06 échoue : 2 messages sur 5 annoncent « 1, 1 » au lieu de « 1, 2 ».

| # | Situation | Résultat attendu |
|---|---|---|
| C1 | Deux coups différents, même version (S1) | Un 200 et un 409 `STALE_VERSION` ; une seule nouvelle ligne `moves` ; version + 1 |
| C2 | Deux fois la même requête, même clé d'idempotence (S2) | Deux 200 avec le même état ; une seule ligne `moves` |
| C3 | Coup du joueur pendant le déclenchement de l'action automatique (S3) | Exactement **un** des deux appliqué ; `moves.seq` sans trou ni doublon |
| C4 | 4 interrogations simultanées après l'échéance | Exactement **une** action automatique (`is_automatic = true`) |
| C5 | Deux joueurs rejoignent la dernière place (S4) | Un 200 et un 409 `GAME_FULL` ; 4 joueurs au plus |
| C6 | Un même compte rejoint deux salles en même temps (S5) | Un 200 et un 409 `ALREADY_IN_GAME` |
| C7 | Abandon d'un adversaire pendant le coup du joueur actif (S6) | L'abandon ne dépend pas de la version : il est toujours accepté. S'il passe en premier, le coup reçoit 409 `STALE_VERSION` ; sinon, le coup est appliqué puis l'abandon. État final cohérent dans les deux cas |
| C8 | Verrou tenu plus de 2 s (transaction bloquée simulée) | 503 `GAME_BUSY` avec `Retry-After: 1`, aucune écriture |
| C9 | Deux joueurs signalent le même message (S3-05) | Deux 201 ; la ligne du message est verrouillée, donc les deux webhooks annoncent 1 puis 2 signalements |
| C10 | Plusieurs joueurs proposent la revanche en même temps (S3-06) | Un 201, les autres 409 `REMATCH_ALREADY_PROPOSED` avec la même salle : la ligne de la partie terminée est verrouillée |
| C11 | La même invitation est acceptée deux fois en même temps (S3-06) | Un 200 et un 409 `INVITATION_CLOSED` ; une seule place occupée |
