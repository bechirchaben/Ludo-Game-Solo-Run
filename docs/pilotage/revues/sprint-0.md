# Revue et rétrospective — Sprint 0 (Conception)

> **Date** : mercredi 23/12/2026, dernier jour du sprint · **Participants** : Bechir Chaabane (projet en solo : revue tenue seul, selon [SPRINTS.md](../SPRINTS.md#cérémonies-adaptées-au-solo)) · **Ticket** : S0-21 (#21)
> Sommaire du dossier produit pendant le sprint : [docs/conception/README.md](../../conception/README.md).

## 1. Objectif du sprint et résultat

| | |
|---|---|
| **Objectif** | Tout concevoir avant de coder : jalons J1 (studio, jeu, angle), J2 (spécifications, données, API), J3 (dossier de conception, Go / No-Go) |
| **Dates** | Vendredi 18/12 → mercredi 23/12/2026 (6 jours) |
| **Résultat** | **Atteint**, sauf la validation par l'équipe pédagogique (S0-01), reportée au Sprint 1 |
| **Tickets** | 20 sur 21 terminés (S0-21 compris, fusionné avec cette revue) ; 1 reporté |

## 2. Tickets du sprint

| Ticket | Livrable | PR | État |
|---|---|---|---|
| #1 S0-01 | Validation du solo, du calendrier et du choix du jeu | — | **Reporté au Sprint 1** : message rédigé, pas encore envoyé (le projet n°3 doit d'abord être rendu visible) |
| #2 S0-02 | [Fiche studio et jeu, angle A](../../conception/studio-et-jeu.md) | #86 | Terminé |
| #3 S0-03 | [Règles v1](../../conception/regles-du-jeu.md) | #85 | Terminé |
| #4 S0-04 | [Parcours et 3 séquences](../../conception/parcours.md) | #87 | Terminé |
| #5 S0-05 | [Machines à états](../../conception/machines-a-etats.md) | #88 | Terminé |
| #6 S0-06 | [24 user stories](../../conception/user-stories.md) | #89 | Terminé |
| #7 S0-07 | [20 risques](../../conception/risques.md) | #90 | Terminé |
| #8 S0-08 | [MCD, MLD](../../donnees/modele-de-donnees.md), [dictionnaire](../../donnees/dictionnaire.md) | #91 | Terminé |
| #9 S0-09 | [Registre RGPD](../../donnees/registre-rgpd.md) | #92 | Terminé |
| #10 S0-10 | [Concurrence](../../donnees/concurrence.md) | #93 | Terminé |
| #11 S0-11 | [Contrat OpenAPI](../../api/contrat-api.md) | #94 | Terminé |
| #12 S0-12 | [Architecture nyx-php](../../architecture/nyx-php.md) | #95 | Terminé |
| #13 S0-13 | [Architecture nyx-js](../../architecture/nyx-js.md) | #96 | Terminé |
| #14 S0-14 | [Architecture nyx-sass](../../architecture/nyx-sass.md) | #97 | Terminé |
| #15 S0-15 | [Synchronisation](../../architecture/synchronisation.md) | #98 | Terminé |
| #16 S0-16 | [ADR 001 à 008](../../adr/README.md) | #99 | Terminé |
| #17 S0-17 | [Charte graphique](../../maquettes/charte.md) | #100 | Terminé |
| #18 S0-18 | [Inventaire des composants](../../maquettes/composants.md) | #101 | Terminé |
| #19 S0-19 | [Maquettes basse fidélité](../../maquettes/maquettes-basse-fidelite.md) | #102 | Terminé |
| #20 S0-20 | [Stratégie de tests](../../qualite/strategie-tests.md) | #103 | Terminé |
| #21 S0-21 | [Sommaire et blocs réutilisables](../../conception/README.md), cette revue | PR de S0-21 | En revue |

**Charge** : 21 tickets prévus (1 XS, 11 S, 9 M), 20 livrés. Le temps passé n'a pas été mesuré pendant ce sprint (voir l'action A2 de la rétrospective).

## 3. Démonstration

Il n'y a pas encore de logiciel à montrer : le premier code arrive au Sprint 1. La démonstration du Sprint 0 est un **parcours du dossier** en suivant une action de jeu de bout en bout :

1. la règle qui l'autorise ([règles § 4.2](../../conception/regles-du-jeu.md#42-les-trois-types-dactions-exigence-de-langle-a)) ;
2. la transition de la machine à états et son refus possible ([machines à états](../../conception/machines-a-etats.md)) ;
3. l'opération du contrat (`POST /games/{gameId}/actions`) et ses codes d'erreur ([contrat § 5](../../api/contrat-api.md#5-catalogue-des-codes-derreur)) ;
4. la transaction et le verrou ([concurrence](../../donnees/concurrence.md)) ;
5. le cycle de la requête dans nyx-php, puis le rendu dans nyx-js ;
6. l'écran de partie et son ordre de tabulation ([maquettes § 3.4](../../maquettes/maquettes-basse-fidelite.md)) ;
7. les cas de test qui la vérifient (`RULE-T*`, `INT-X*`, `A11Y-GAME`).

## 4. Campagne de vérification du sprint

Le Sprint 0 ne livre que des documents. Sa campagne vérifie donc la **cohérence du dossier**, avec les contrôles automatisables déjà prévus pour la CI (S1-16). Tous ont été relancés le 23/12/2026 sur la branche de S0-21.

| Contrôle | Outil | Résultat |
|---|---|---|
| Règle d'or (aucun mot du jeu dans `frameworks/`) | `grep -riE "pawn\|board\|card\|player\|game\|dice\|ludo" frameworks/` | ✅ 0 ligne |
| Liens et ancres de tous les fichiers Markdown | Script Node (50 fichiers, plus de 300 liens) | ✅ 0 lien cassé |
| Diagrammes Mermaid | Analyseur officiel de Mermaid (`mermaid.parse`) | ✅ 28 diagrammes valides |
| Contrat OpenAPI | Redocly CLI (`lint`) | ✅ valide |
| Contrastes des tokens et de la charte | `node scripts/contraste-tokens.mjs` | ✅ 110 couples, 0 échec (le plus juste : 4,56:1) |
| Source du backlog | `scripts/backlog.json` lu par `JSON.parse` | ✅ valide |
| Identifiants des cas de test | Recherche des `GAME-*` dans le backlog et les issues | ✅ 0 reste après correction (voir § 5) |

## 5. Anomalies et défauts trouvés

**Anomalies logicielles** : aucune, puisqu'il n'y a pas encore de code ([registre](../../qualite/suivi-anomalies.md)).

**Défauts de documents** trouvés et corrigés pendant le sprint, chaque fois dans la PR du ticket qui les a révélés :

| Trouvé en | Défaut | Correction |
|---|---|---|
| S0-14 | Le premier exemple SASS d'EXPLICATIONS utilisait `.nyx-card` : le mot « card » viole la règle d'or | Composant renommé `.nyx-tile` |
| S0-16 | `N8N_BASIC_AUTH_*` dans `.env.example` n'existe plus depuis n8n 1.0 | Remplacé par `N8N_ENCRYPTION_KEY` |
| S0-19 | Matrice des composants : la liste des joueurs (L5) était prévue dans l'écran de fin, déjà couvert par le classement | L5 retiré de E5 |
| S0-20 | Le risque R12 disait que l'API refuse un webhook falsifié ; or les webhooks **sortent** de l'API, et c'est n8n qui vérifie | Ligne de R12 corrigée |
| **S0-21** | 13 critères de vérification du backlog utilisaient encore des identifiants `GAME-*`, absents de la stratégie de tests | Renommés selon la stratégie (`INT-AUTH`, `RULE-CARD`, `RULE-NIGHT`…) dans `backlog.json` et les issues #39 à #42, #49, #51 à #56, #58, #64 |
| **S0-21** | La stratégie écrivait `INT-X01` à `INT-X18`, le cahier `INT-X17-01` | Forme `INT-X1-01` à `INT-X18-01` retenue partout, comme `RULE-T1-01` |

## 6. Décision Go / No-Go

Le jalon J3 décide si l'on peut passer au développement (Étape 2 du sujet).

| Critère du jalon J3 | État |
|---|---|
| A1 : règles, studio, parcours, machines à états, user stories, risques | ✅ |
| A2 : architecture des 3 frameworks, synchronisation, ADR, blocs réutilisables | ✅ |
| A3 : MCD, MLD, dictionnaire, RGPD, concurrence, OpenAPI | ✅ |
| A4 : charte, inventaire des composants, maquettes basse fidélité | ✅ (haute fidélité prévue au Sprint 1, S1-15, comme dans le plan) |
| Stratégie de tests et format du cahier | ✅ |
| Angle A déclaré | ✅, **figé à partir de ce jalon** |
| Cohérence du dossier (§ 4) | ✅ |
| Backlog du Sprint 1 prêt | ✅ 16 tickets (15 Must, 1 Should) avec critères et vérification |
| Validation par l'équipe pédagogique : solo, calendrier, choix du jeu (risque R18) | ⏳ **En attente** (S0-01) |

**Décision : Go, avec une réserve.**

- Le Sprint 1 démarre le 24/12 comme prévu. Il ne construit que les **trois frameworks**, qui ne contiennent aucun mot du jeu : une réponse négative sur le choix du jeu ne remettrait en cause aucun ticket du Sprint 1.
- **Réserve** : la réponse à S0-01 doit être archivée dans [decisions.md](../decisions.md) **avant le début du Sprint 2 (31/12)**, où commence le code du jeu. Sans réponse à la revue du Sprint 1 (30/12), le message est relancé et le Sprint 2 commence par les tickets qui ne dépendent pas des règles (comptes, salon, salle d'attente). En cas de refus du jeu, le plan B du risque R18 s'applique : garder toute l'architecture, changer le thème et les règles.

## 7. Rétrospective

### Ce qui a marché

- **La conception avant le code** : chaque document s'appuie sur le précédent (règles → états → données → API → architecture → interface → tests). Les incohérences ont été trouvées sur papier, où elles ne coûtent qu'une ligne.
- **Les contrôles par script** (règle d'or, liens, Mermaid, Redocly, contrastes, recoupements) ont trouvé des défauts qu'une relecture aurait laissés passer.
- **Les choix déduits signalés et validés** à chaque ticket : aucune décision n'a été prise en silence ([decisions.md](../decisions.md)).
- Une branche, une PR et un ticket par livrable : l'historique de `main` raconte le sprint (PR #85 à #103).

### Ce qui a bloqué ou ralenti

- **S0-01 n'est pas parti** : le message attend que le projet n°3 soit rendu visible. C'est le seul risque ouvert à J3.
- **Les identifiants ont dérivé** entre les documents écrits à des jours différents : `GAME-*` dans le backlog, `INT-X01` dans la stratégie. Ce défaut a été trouvé deux fois (S0-20, puis S0-21).
- **Sprint très chargé** : 21 tickets en 6 jours, dont 9 de taille M. Le temps passé n'a pas été noté, ce qui empêche de mesurer la vélocité.

### Actions d'amélioration

| N° | Action | Échéance | Vérification |
|---|---|---|---|
| A1 | Rendre le projet n°3 visible, envoyer le message de S0-01, archiver la réponse | Jeudi 24/12 (envoi), 31/12 au plus tard (réponse) | Ligne datée dans decisions.md |
| A2 | Noter le temps passé par ticket dans le [journal de contribution](../journal-contribution.md) pour mesurer la vélocité du Sprint 1 | Chaque fin de session | Colonne « Temps passé » remplie à la revue du Sprint 1 |
| A3 | Ajouter à la CI (S1-16) un contrôle des identifiants : tout `Cas XXX-` du backlog doit commencer par un préfixe de la [stratégie § 2](../../qualite/strategie-tests.md#2-les-types-de-tests) | Sprint 1 (S1-16) | Le contrôle échoue sur un `GAME-` ajouté exprès |

## 8. Ce qui passe au Sprint 1

| Élément | Ticket |
|---|---|
| Validation par l'équipe pédagogique | S0-01 (#1), déplacé dans le jalon et l'itération du Sprint 1 |
| Service `scheduler` (`timers:tick`, `rooms:expire`, `purge`) et version de l'image n8n | S1-01 |
| Maquettes haute fidélité | S1-15 |
| Format exact du `type_checker` version 3 | S1-13 |
| Contrôle des identifiants de cas dans la CI (action A3) | S1-16 |
