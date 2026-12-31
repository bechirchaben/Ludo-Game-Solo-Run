# Cahier de tests : gabarit unique

> Ticket **S0-20** (#20), exigence **Q1**. Ce gabarit sert à **tous** les types de tests de la [stratégie](strategie-tests.md) : automatisés et manuels, PHP, JS, règles, accessibilité, sécurité, recette, no code.
> Les cahiers remplis vont dans `docs/qualite/cahiers/`, un fichier par famille (`php.md`, `js.md`, `regles.md`, `api.md`, `a11y.md`, `securite.md`, `recette.md`, `no-code.md`). Ils sont créés au fil des sprints et complétés au Sprint 4 (S4-01).

## 1. Les champs

| Champ | Contenu | Obligatoire |
|---|---|---|
| **Identifiant** | `TYPE-MODULE-NN` (stratégie § 5), jamais réutilisé | Oui |
| **Objectif** | Ce que le cas prouve, en une phrase | Oui |
| **Exigence** | User story (`US-xx`), risque (`Rxx`), exigence du sujet (`A2`, `Q1`…) ou règle (`§ 4.4`) couverte | Oui (au moins une) |
| **Type** | Statique, unitaire, règle, intégration, synchronisation, concurrence, sécurité, accessibilité, performance, recette, no code | Oui |
| **Automatisé** | Oui (nom du fichier de test) ou Non (manuel) | Oui |
| **Préconditions** | État du système avant le test : comptes, partie, phase, version, horloge | Oui |
| **Étapes** | Actions numérotées, une par ligne, assez précises pour être rejouées par quelqu'un d'autre | Oui |
| **Données** | Valeurs utilisées : entrées, dé imposé, requête, jeu de données | Oui (« — » si aucune) |
| **Résultat attendu** | Ce qui doit se passer, vérifiable sans interprétation | Oui |
| **Résultat obtenu** | Ce qui s'est passé à la dernière exécution | Rempli à l'exécution |
| **Statut** | `Non exécuté`, `Réussi`, `Échoué (#n° de l'anomalie)`, `Bloqué` (impossible à exécuter, avec la raison), `Retiré` | Rempli à l'exécution |
| **Date** | Date de la dernière exécution (JJ/MM/AAAA) | Rempli à l'exécution |
| **Testeur** | Qui a exécuté le cas : le titulaire du dépôt, ou « CI » pour un cas automatisé | Rempli à l'exécution |

**Pour un cas automatisé**, le code du test est la source de vérité. La fiche reste courte : objectif, exigence, fichier, données principales. Le résultat obtenu, le statut et la date viennent de la dernière CI verte, notés à chaque campagne.

## 2. La fiche à copier

```markdown
### <IDENTIFIANT> — <titre court>

| Champ | Valeur |
|---|---|
| Objectif | |
| Exigence | |
| Type | |
| Automatisé | |
| Préconditions | |
| Étapes | 1. … <br> 2. … |
| Données | |
| Résultat attendu | |
| Résultat obtenu | |
| Statut | Non exécuté |
| Date | |
| Testeur | |
```

## 3. Le tableau de campagne

Chaque campagne de fin de sprint recopie ce tableau dans la revue `docs/pilotage/revues/sprint-N.md` :

```markdown
## Campagne de tests du JJ/MM/AAAA

| Identifiant | Exigence | Statut | Anomalie | Commentaire |
|---|---|---|---|---|
| | | | | |

Bilan : N exécutés · N réussis · N échoués · N bloqués. Anomalies ouvertes : N bloquantes, N majeures, N mineures.
Dernière CI verte : <lien du run>.
```

## 4. Exemples remplis

Les trois exemples montrent le même gabarit pour trois types très différents. Ils seront repris dans les cahiers du Sprint 2.

### RULE-T1-01 — Entrée dans le couloir de finition

| Champ | Valeur |
|---|---|
| Objectif | Vérifier que la progression au-delà de 51 mène dans le couloir de finition de la bonne couleur |
| Exigence | Règles § 2 et § 11 (T1), US-10, R06 |
| Type | Règle (PHP **et** JS) |
| Automatisé | Oui : `apps/ludo/shared/rule-cases.json`, cas `RULE-T1-01`, lu par les deux suites |
| Préconditions | Partie en phase Déplacement ; joueur Rouge actif ; un personnage rouge à la progression 48 ; aucun autre personnage sur le trajet |
| Étapes | 1. Charger l'état de départ. <br> 2. Imposer la valeur du dé 4. <br> 3. Demander les coups légaux, puis appliquer le coup du personnage. |
| Données | Progression 48 ; dé 4 |
| Résultat attendu | Le coup est légal ; progression 52, soit la case R2 du couloir de finition ; résultat identique en PHP et en JS |
| Résultat obtenu | Conforme : progression 52, identique en PHP et en JS |
| Statut | Réussi |
| Date | 29/12/2026 (S2-07) |
| Testeur | CI |

### INT-X17-01 — Coup rejoué avec la même clé d'idempotence

| Champ | Valeur |
|---|---|
| Objectif | Vérifier qu'un double clic ou une requête renvoyée n'applique le coup qu'une fois |
| Exigence | US-11, R04, machines à états X17 |
| Type | Intégration |
| Automatisé | Oui : `apps/ludo/api/tests/Game/GameActionTest.php` (`testSameKeyIsAppliedOnce`), et `CONC-03` avec des requêtes simultanées |
| Préconditions | Base `ludo_test` migrée ; partie à 3 joueurs en phase Déplacement, version 12 ; joueur A actif, connecté ; horloge figée |
| Étapes | 1. Envoyer `POST /api/games/{id}/actions` (coup de A) avec l'en-tête `Idempotency-Key: k-1`. <br> 2. Renvoyer exactement la même requête. <br> 3. Compter les coups en base pour cette partie. |
| Données | Clé `k-1` ; version attendue 12 ; coup légal du personnage 2 |
| Résultat attendu | Deux réponses 200 identiques (même version 13) ; un seul coup enregistré ; la version de la partie est 13, pas 14 |
| Résultat obtenu | Conforme : deux réponses 200 identiques, un seul événement, version augmentée de 1 |
| Statut | Réussi |
| Date | 29/12/2026 (S2-08) |
| Testeur | CI |

### A11Y-GAME-01 — Tour complet au clavier seul

| Champ | Valeur |
|---|---|
| Objectif | Vérifier qu'un tour se joue entièrement au clavier, dans l'ordre de tabulation des maquettes, avec un focus toujours visible |
| Exigence | US-10, US-11, R16, A4 (accessibilité), [maquettes § 3.4](../maquettes/maquettes-basse-fidelite.md) |
| Type | Accessibilité |
| Automatisé | Non |
| Préconditions | Firefox à jour, souris débranchée ; partie de démonstration à 3 joueurs (`bin/nyx seed`) ; c'est le tour du joueur testé, en phase Action |
| Étapes | 1. Charger l'écran E4 ; appuyer sur Tab. <br> 2. Parcourir avec Tab jusqu'à « Lancer le dé » ; noter l'ordre des arrêts. <br> 3. Appuyer sur Entrée pour lancer le dé. <br> 4. Revenir au plateau (Maj+Tab) ; avec les flèches, aller à un personnage, Entrée, puis Entrée sur la case d'arrivée. <br> 5. Observer où se trouve le focus. |
| Données | — |
| Résultat attendu | 1 : le premier arrêt est le lien « Aller aux actions du tour ». 2 : ordre Évitement → Plateau (un seul arrêt) → Jouer une carte (depuis S3-03) → Capacité (depuis S3-02) → Lancer le dé → cartes de la main → Journal ; « Abandonner » (depuis S3-04) est dans l'en-tête, avant l'évitement ; Règles s'ajoutera avec son ticket. Le focus est visible à chaque arrêt. 3 : la valeur du dé est annoncée, la liste des coups apparaît et le focus va à la consigne du tour. 4 : les flèches passent d'une case à la suivante en sautant les vides ; choisir un personnage amène le focus sur sa case d'arrivée. 5 : après le coup, le focus reste sur le plateau, sur la case d'arrivée |
| Résultat obtenu | Conforme dans Chrome piloté par un script (touches réelles). Pas encore exécuté sur Firefox, ni écouté avec NVDA |
| Statut | Bloqué (Firefox absent du poste ; l'écoute demande une personne) |
| Date | 29/12/2026 (campagne du Sprint 2) |
| Testeur | Script, pour la partie Chrome |
