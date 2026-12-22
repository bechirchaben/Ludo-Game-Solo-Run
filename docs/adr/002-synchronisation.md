# ADR 002 — Synchronisation des parties

| | |
|---|---|
| **Statut** | Accepté |
| **Date** | 22/12/2026 |
| **Tickets** | S0-15 (conception), S2-06 (`Poller`, route `/state`), S3-04 (minuteur) |
| **Exigences** | A2 (ADR « synchro »), B4 (temps réel, 3G lente, aucune action en double) |
| **Détail** | [synchronisation.md](../architecture/synchronisation.md) |

## Contexte

Quatre joueurs regardent la même partie. Quand l'un joue, les autres doivent le voir sans recharger la page.

Contraintes :
- WebSocket est interdit, sauf en bonus. Restent l'interrogation courte, l'interrogation longue et les *Server-Sent Events* (SSE).
- PHP tourne sous **PHP-FPM** : un processus traite une requête à la fois. Une connexion laissée ouverte immobilise donc un processus.
- Le jeu doit rester jouable en **3G lente**, avec des échanges sobres.
- Le jeu se joue **au tour par tour**, avec 30 s par décision. Un délai d'une demi-seconde pour voir un coup adverse n'est pas gênant.

## Options étudiées

| Critère | A. Interrogation courte + version (choisie) | B. Interrogation longue | C. SSE | D. WebSocket |
|---|---|---|---|---|
| Autorisée | Oui | Oui | Oui | Bonus seulement |
| Processus PHP-FPM occupés | Aucun entre deux requêtes | 1 par joueur connecté | 1 par joueur connecté | Serveur dédié nécessaire (Ratchet, Swoole…) |
| Joueurs simultanés avec 20 processus | Plusieurs centaines | 20 | 20 | Sans objet |
| Délai pour voir un coup | ≈ 0,5 s + aller-retour | ≈ aller-retour | ≈ aller-retour | ≈ aller-retour |
| Configuration nginx | Aucune | Délais à allonger | Tampon à couper, délais à allonger | Mise à niveau de protocole |
| Reprise après coupure | La requête suivante donne l'état complet | Idem | `Last-Event-ID` à implémenter | À écrire entièrement |
| Tests | `node --test`, horloge injectée | Lents (attente réelle) | Flux à simuler | Intégration lourde |

## Décision

**Option A : interrogation courte adaptative avec numéro de version.**

1. **Requête.** Le client appelle `GET /api/games/{id}/state?since=V`.
2. **Réponse.** Le serveur répond **304** si et seulement si `V` est égal à `games.version`. Sinon il renvoie **200** avec l'état complet, projeté pour ce joueur.
3. **Version.** Elle augmente de 1, dans la même transaction, à chaque changement de l'état renvoyé. Le chat est à part (`ETag`), pour ne pas rendre un coup « périmé » sans raison de jeu.
4. **Fréquences.**
   - 1 s pendant le tour d'un autre joueur ;
   - 3 s pendant son propre tour, plus une interrogation 0,5 s après l'échéance du minuteur ;
   - 2 s en salle d'attente ;
   - pause quand l'onglet est masqué ou hors ligne.
5. **Erreurs.** L'attente entre deux essais double à chaque échec, jusqu'à 30 s au plus.
6. **Minuteur.** Il est déclenché par trois mécanismes : les interrogations, les commandes, et `php bin/nyx timers:tick` toutes les 15 s (service `scheduler`). La nouvelle échéance part de l'action automatique.

Les deux dernières règles (fréquences inversées par rapport au ticket, échéance repartant de l'action automatique) ont été validées le 22/12/2026.

## Conséquences

- ✅ Aucun processus PHP n'est tenu ouvert. La charge est faible : environ 4,7 requêtes par seconde pour une partie de 4 joueurs, presque toutes des 304 de 200 octets.
- ✅ La reprise après une coupure est gratuite : il suffit de l'état complet suivant, sans différence à rejouer.
- ✅ « Aucune action en double » : on ne crée jamais de nouvelle clé d'idempotence pour une intention dont l'issue est inconnue (synchronisation.md § 7.4).
- ⚠️ Des requêtes « pour rien », environ 16 ko par minute et par joueur. C'est accepté pour leur simplicité, et réduit par la pause des onglets masqués.
- ⚠️ Un service `scheduler` est à ajouter à Docker Compose (S1-01). Sans lui, une partie sans spectateur resterait figée.
- 🔁 **Réversible** : le client ne dépend que de « donne-moi l'état plus récent que V ». Passer à SSE remplacerait le `Poller` sans toucher au store ni aux composants.
