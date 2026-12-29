# Revue et rétrospective — Sprint 2 (Tranche verticale jouable, v0.2.0)

> **Date** : mardi 29/12/2026, huit jours avant la fin prévue du sprint (06/01) · **Participants** : Bechir Chaabane (projet en solo : revue tenue seul, selon [SPRINTS.md](../SPRINTS.md#cérémonies-adaptées-au-solo)) · **Ticket** : S2-13 (#50)
> Revue précédente : [Sprint 1](sprint-1.md).

## 1. Objectif du sprint et résultat

| | |
|---|---|
| **Objectif** | Une partie de Ludo classique jouable à 3 navigateurs, de l'inscription à la fin de partie, arbitrée par le serveur ; publier la version 0.2.0 des frameworks |
| **Dates** | Prévu du jeudi 31/12 au mercredi 06/01 ; réalisé du dimanche 27/12 au mardi 29/12 |
| **Résultat** | **Atteint.** Une partie complète se joue à 3, au clavier seul et sans rechargement (REC-01, § 4). Les tags `php-v0.2.0`, `js-v0.2.0` et `sass-v0.2.0` sont posés après la fusion de cette revue et une CI verte sur `main` |
| **Tickets** | 13 sur 13 terminés (S2-13 compris, avec cette revue) ; S0-01, reporté du Sprint 0, reste ouvert (§ 7) |
| **Réserve** | L'écoute avec un vrai lecteur d'écran (NVDA et Firefox) n'a pas été faite (§ 4.3) |

## 2. Tickets du sprint

| Ticket | Livrable | PR | Cas de test |
|---|---|---|---|
| #38 S2-01 | Schéma SQL (13 tables) et jeu de démonstration (60 comptes, 1 200 parties) | #123 | INT-DATA-01 à 10 |
| #39 S2-02 | Comptes : inscription, connexion, déconnexion | #124 | INT-AUTH-01 à 03, JS-AUTH-01 à 05 |
| #40 S2-03 | Profil : pseudonyme, avatar, statistiques | #125 | INT-PROFILE-01 à 03, JS-PROFILE-01 à 03 |
| #41 S2-04 | Salon : parties ouvertes, création, code d'invitation | #126 | INT-ROOM-01 à 03, JS-LOBBY-01 à 03, JS-POLLER-01 à 03 |
| #42 S2-05 | Salle d'attente : prêt, lancement, départ, transfert d'hôte | #127 | INT-ROOM-04 et 05, JS-ROOM-01 à 04 |
| #43 S2-06 | [Synchronisation](../../architecture/synchronisation.md) : état versionné, interrogation adaptative | #128 | SYNC-01 à 03, JS-SYNC-01 à 04 |
| #44 S2-07 | Moteur de règles du Ludo classique, en PHP et en JavaScript | #129 | RULE-T1 à T7, RULE-MOVE, RULE-TURN, RULE-AUTO, RULE-END, RULE-REPLAY |
| #45 S2-08 | Actions de jeu : verrou, version, clé d'idempotence, journal des refus | #130 | INT-ACTION-01 à 07, INT-X1-01, INT-X2-01, INT-X17-01, CONC-01 à 03 |
| #46 S2-09 | Écran de partie : plateau au clavier, aperçu des coups | #131 | JS-GAME-01 à 08, JS-GRID-01 |
| #47 S2-10 | 14 composants nyx-sass, 5 composants nyx-js | #132 | JS-UI-01 à 05, JS-UI-NAV-01 à 10 |
| #48 S2-11 | [Mini-application](../../../apps/todo-demo/README.md) de démonstration (243 lignes) | #133 | JS-TODO-01 et 02, JS-TODO-NAV-01 à 16, STAT-07 |
| #49 S2-12 | Webhooks signés et routes d'administration | #134 | INT-HMAC-01 à 03, INT-ADMIN-01 à 05, PHP-HMAC-01, PHP-HTTP-01, PHP-MW-05 |
| #50 S2-13 | Version 0.2.0 des frameworks, cette revue | PR de cette revue | REC-01 |

**Évolution des tests**

| | Fin du Sprint 1 | Fin du Sprint 2 |
|---|---|---|
| Tests PHP | 112 | 221 |
| Tests JavaScript | 156 | 364 |
| Contrôles de compilation SASS | 26 | 32 |
| Couples de contraste | 110 | 149 |
| Contrôles statiques | 6 | 7 |

Contre-épreuves du sprint (défauts introduits exprès, S2-01 à S2-12) : 504 essayés, 501 détectés. Les 3 autres n'ont pas d'effet observable.

## 3. Démonstration

1. **Lancer** : `docker compose up -d --build`, puis `migrate` et `seed` (comptes : [comptes-test.md](../../comptes-test.md)).
2. **Jouer** : trois fenêtres privées, trois comptes. L'un crée une partie, les autres la voient apparaître dans le salon et la rejoignent.
3. **Au clavier** : Tab jusqu'au dé, Entrée ; Tab jusqu'au plateau, Entrée sur le personnage, Entrée sur la case d'arrivée.
4. **Le serveur arbitre** : `node scripts/cas-concurrence.mjs` envoie des coups simultanés, un seul est appliqué.
5. **Les frameworks servent ailleurs** : `node scripts/demo.mjs` ouvre la liste de tâches.
6. **n8n reçoit des messages signés** : `sh scripts/installer-n8n.sh`, puis `node scripts/cas-webhooks.mjs`.

## 4. Campagne de tests du 29/12/2026

Exécutée sur un **clone neuf** de `main` (commit `a1e75e5`), avec une pile Docker neuve et le jeu de démonstration. PHPStan a été lancé depuis le poste, sur le même code.

### 4.1 Contrôles automatiques

| Contrôle | Résultat |
|---|---|
| Environnement (`verifier-docker.sh`) | ✅ « Tout est en ordre » |
| Tests PHP (PHP 8.3, PostgreSQL 16) | ✅ 221 sur 221, 0 ignoré |
| Tests JavaScript (Node) | ✅ 364 sur 364 |
| PHPStan niveau 9 | ✅ 0 erreur |
| Contrôles statiques | ✅ 7 sur 7 |
| Contrastes des tokens | ✅ 149 couples, 0 échec |
| Compilation SASS | ✅ 32 sur 32 |
| Requêtes simultanées (CONC-01 à 03) | ✅ |
| Webhooks et administration avec le vrai n8n | ✅ 17 sur 17 |
| Pages de test dans Chrome | ✅ 16 combinaisons sur 16 |
| Mini-application dans Chrome (JS-TODO-NAV) | ✅ 16 sur 16 |
| Audit des maquettes | ✅ 0 échec |

Dernière CI verte sur `main` : [run 52585591460](https://github.com/bechirchaben/Ludo-Game-Solo-Run/actions/runs/52585591460), 5 tâches sur 5.

### 4.2 Parcours dans Chrome

Chrome piloté par des scripts, hors CI et hors dépôt (action C3). La limite de connexions par minute a été relevée pour cette pile, car les scripts créent des dizaines de comptes depuis la même adresse.

| Parcours | Ce qui est vérifié | Résultat |
|---|---|---|
| Comptes | Inscription, connexion, erreurs, focus, page introuvable | ✅ 31 sur 31 |
| Profil | Statistiques, avatar au clavier, session expirée | ✅ 35 sur 35 |
| Salon | Mise à jour sans rechargement, filtres, code | ✅ 43 sur 43 |
| Salle d'attente | Prêt, lancement, départ, annonces | ✅ 33 sur 33 |
| Synchronisation | Onglet masqué, hors ligne, serveur injoignable, 3G lente | ✅ 17 sur 17 |
| Écran de partie | Clavier, double validation, coupure, 320 à 1440 de large | ✅ 37 sur 37 |
| Partie de bout en bout | REC-01, voir § 4.3 | ✅ 13 sur 13 |
| Accessibilité, 6 écrans | Titres, repères, noms des commandes, 320 et 640 de large, mouvement réduit | ✅ 42 sur 42 |
| Pseudonymes de 20 caractères larges | Aucun texte coupé ni défilement à 320, 360 et 640 de large | ❌ 12 échecs sur 18, puis ✅ 18 sur 18 après correction (#135) |

### 4.3 Cas de recette et d'accessibilité

| Identifiant | Exigence | Statut | Anomalie | Commentaire |
|---|---|---|---|---|
| REC-00 | R19 | Réussi | — | Clone neuf, une commande, puis `migrate` et `seed` |
| REC-01 | US-01, US-04, US-07, US-08, US-10, US-11 | Réussi (Chrome) | — | 3 inscriptions, salon, salle, partie jusqu'à la fin : clavier seul, sans rechargement, 53 coups joués et 53 en base. **Reste à faire sur Firefox** |
| A11Y-FORM | US-01, R16 | Réussi (Chrome) après correction | #135 | Champs nommés, erreurs reliées, focus sur le premier champ fautif |
| A11Y-PROFILE | US-03, R16 | Réussi (Chrome) | — | Choix de l'avatar aux flèches |
| A11Y-ROOM | US-06 à US-08, R16 | Réussi (Chrome) | — | « Prêt » en texte et icône, bouton de lancement expliqué |
| A11Y-GAME-01 | US-10, US-11, R16 | **Bloqué** | — | Clavier vérifié dans Chrome. Le cas demande Firefox, absent du poste ; l'écoute avec NVDA demande une personne |

**Bilan** : 6 cas, 5 réussis, 1 bloqué, 0 échec. Anomalies ouvertes après la fusion de cette PR : 0 bloquante, 0 majeure, 0 mineure.

**Écart avec la stratégie** : elle demande Firefox et Chrome, et une partie avec NVDA à chaque fin de sprint à partir du Sprint 2 (risque R16). Seul Chrome a été utilisé. L'arbre d'accessibilité est contrôlé, mais personne n'a encore écouté le résultat : c'est l'action C2.

## 5. Anomalies et défauts trouvés

**Anomalies** (code déjà fusionné, [registre](../../qualite/suivi-anomalies.md)), trouvées en S2-06, enregistrées à cette revue :

| Issue | Gravité | Trouvée en | Défaut | Correction |
|---|---|---|---|---|
| [#135](https://github.com/bechirchaben/Ludo-Game-Solo-Run/issues/135) | Mineure | S2-06 | Un pseudonyme long faisait défiler la page à 320 de large | PR #128, **incomplète** (en-tête seul) ; terminée dans la PR de cette revue |
| [#136](https://github.com/bechirchaben/Ludo-Game-Solo-Run/issues/136) | Mineure | S2-06 | Les essais du client HTTP s'ajoutaient à ceux du `Poller` | PR #128, option `maxAttempts` |

La campagne a montré que la correction de #135 ne couvrait que l'en-tête : titres, joueurs en ligne, journal et classement débordaient ou étaient coupés. L'anomalie, d'abord refermée trop vite, a été rouverte puis corrigée (`_comptes.scss`, `_salon.scss`). Aucun test de la CI ne la surveille encore : c'est un cas à inclure dans l'action C3.

**Défauts trouvés avant fusion** (extraits) :

| Trouvé en | Défaut | Correction |
|---|---|---|
| S2-05 | Le verrou posé sur le joueur aurait bloqué le transfert d'hôte | Verrou moins fort, test à deux connexions |
| S2-07 | Aucune des 6 000 parties simulées n'était gagnée à 4 personnages avant 40 tours | Règle changée : victoire à 2 personnages |
| S2-08 | Une partie finie pendant une lecture aurait figé l'écran d'un adversaire | Partie relue dans ce cas, avec un test |
| S2-09 | Les nouveaux styles déformaient les maquettes | Vu par la CI ; styles communs séparés |
| S2-12 | Un secret mal réglé aurait bloqué toutes les commandes de la console | Expéditeur créé au premier envoi seulement |

## 6. Ce que le sprint a livré, par exigence

| Exigence | Preuve |
|---|---|
| A2 (synchronisation) | [synchronisation.md](../../architecture/synchronisation.md), SYNC-01 à 03 |
| B2 (données, transactions, concurrence) | [concurrence.md](../../donnees/concurrence.md), CONC-01 à 03 |
| B3 (mini-application) | [apps/todo-demo](../../../apps/todo-demo/README.md) |
| B4 (jeu) | REC-01 ; cartes, capacités, minuteur, chat, classement et rejeu au Sprint 3 |
| B5 (composants) | [nyx-sass.md](../../architecture/nyx-sass.md), 14 composants |
| B7 (webhooks, administration) | [ADR 007](../../adr/007-plateforme-no-code.md) ; automatisations au Sprint 3 |
| Q1 (campagne de fin de sprint) | § 4 de cette revue |
| Q2 (versions) | 3 CHANGELOG, 2 tags sur 3 par framework |

## 7. Rétrospective

### Ce qui a marché

- **La tranche verticale** : le jeu se joue de bout en bout dès maintenant. Le Sprint 3 enrichit un jeu qui fonctionne.
- **Mesurer une règle avant de la croire** : la simulation a montré que la condition de victoire ne marchait pas. Aucun test ne pouvait le voir, puisque le code respectait la règle.
- **Un fichier de cas commun à PHP et à JavaScript** : l'aperçu et le serveur ne peuvent pas diverger sans qu'un test échoue.
- **Regarder les captures d'écran** : plusieurs défauts d'affichage n'étaient visibles par aucun test.

### Ce qui a bloqué ou ralenti

- **S0-01 n'est toujours pas parti.** La réponse est attendue pour le 31/12, dans deux jours. C'est le risque R18.
- **Le temps passé n'est toujours pas noté.** La seule mesure est le nombre de tickets : 13 en trois jours.
- **Les parcours Chrome du jeu ne sont pas dans la CI.** Ils sont rejoués à la main : une régression d'affichage peut attendre le prochain passage.
- **Deux anomalies corrigées sans être enregistrées** sur le moment, malgré le protocole. L'une l'était mal : sans issue, personne n'avait rejoué le cas le plus défavorable.

### Suivi des actions du Sprint 1

| N° | Action | État |
|---|---|---|
| B1 | Rendre le projet n°3 visible, envoyer le message de S0-01 | ❌ Non fait, reconduit (C1) |
| B2 | Noter l'heure de début et de fin de chaque session | ❌ Non fait ; la colonne « Temps passé » reste à remplir par le titulaire du projet |
| B3 | Rendre la CI obligatoire avant fusion | ⏳ Réglage proposé, en attente d'accord. En pratique, chaque PR du sprint a été fusionnée avec une CI verte |

### Actions d'amélioration

| N° | Action | Échéance | Vérification |
|---|---|---|---|
| C1 | Rendre le projet n°3 visible, envoyer le message de S0-01, archiver la réponse | 30/12 (envoi), 31/12 (réponse) | Ligne datée dans [decisions.md](../decisions.md) |
| C2 | Installer Firefox, jouer un tour avec NVDA (cas [A11Y-GAME-01](../../qualite/cahier-de-tests.md)) et rejouer REC-01 | Avant S3-09, qui refait les annonces | Fiche remplie, anomalies ouvertes si besoin |
| C3 | Mettre dans le dépôt et dans la CI un parcours Chrome du jeu, de l'inscription à la fin de partie avec des pseudonymes de 20 caractères (validée ; livrée avec S3-01) | Début du Sprint 3 | Le parcours échoue si le plateau n'est plus jouable au clavier ou si un texte déborde |

## 8. Ce qui passe au Sprint 3

| Élément | Ticket |
|---|---|
| Validation par l'équipe pédagogique | S0-01 (#1) |
| Passifs, capacités et cartes ; durée des parties à mesurer de nouveau ensuite | S3-01 à S3-03 |
| Minuteur, action automatique, abandon ; tâches différées dans `bin/nyx` | S3-04 |
| Émission de `message.reported` | S3-05 |
| Notifications et annonces par une seule file | S3-09 |
| Message rétabli puis signalé de nouveau : pas de second masquage automatique | S3-10 |
| Commande `purge` | S3-14 |
| Version 0.3.0 des frameworks | S3-16 |

**Calendrier** : le Sprint 2 se termine huit jours en avance. Proposition (**à valider**) : commencer le Sprint 3 tout de suite, sans changer sa date de fin (12/01). Les jours gagnés servent d'abord aux cahiers de tests, aux audits et aux rendus écrits, puis au Tour Nocturne (*Could*).
