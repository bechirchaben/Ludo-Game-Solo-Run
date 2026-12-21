# Parcours des joueurs et séquences fonctionnelles

> Ticket S0-04 (#4), partie A1 du sujet. Rédigé le 21/12/2026.
> S'appuie sur les [règles v1](regles-du-jeu.md) et la [fiche studio et jeu](studio-et-jeu.md). Les chemins d'API sont **provisoires** : le contrat définitif est fixé par le ticket S0-11 (`docs/api/openapi.yaml`).

## 1. Profils

| Profil | Qui | Ce qu'il fait |
|---|---|---|
| **Joueur** | Toute personne inscrite | Rejoint des parties, joue, discute, revoit ses parties |
| **Hôte** | Le joueur qui crée une partie (rôle transmis s'il part) | Choisit public ou privé, partage le code, lance la partie |
| **Modérateur** | Membre du studio | Traite les messages signalés dans l'outil interne no code |
| **Responsable studio** | Membre du studio | Reçoit les statistiques hebdomadaires |

Les systèmes qui interviennent : le **navigateur** (application `nyx-js`), l'**API** (`nyx-php`), la **base PostgreSQL**, **n8n** (automatisations no code) et l'**API Claude** (modération par IA).

## 2. Parcours global (user flow)

```mermaid
flowchart TD
    A([Arrivée sur le site]) --> B{Connecté ?}
    B -- non --> C[Connexion]
    C -- pas de compte --> D[Inscription]
    D --> E
    C -- succès --> E
    B -- oui --> E[Salon : parties ouvertes en direct]
    E --> F[Créer une partie]
    F --> G{Publique ou privée ?}
    G -- publique --> H
    G -- "privée : code généré" --> H
    E --> I[Rejoindre une partie de la liste]
    E --> J[Rejoindre par code]
    I --> H
    J -- code valide --> H
    J -- "code invalide, salle pleine ou partie lancée" --> E
    H[Salle d'attente : arrivées, départs, prêt] --> K{3 ou 4 joueurs prêts ?}
    K -- non, l'hôte attend --> H
    K -- "oui, l'hôte lance" --> L[Partie : tours, chat, minuteur]
    H -- quitter --> E
    L -- abandon ou exclusion --> E
    L -- "4 personnages arrivés ou 40 tours de table" --> M[Fin de partie : classement]
    M -- revanche --> H
    M --> N[Historique de mes parties]
    N --> O[Rejeu pas à pas]
    E --> P[Profil et statistiques]
    E --> Q[Classement général]
    E --> N
```

### Écrans issus du parcours

Ils serviront de base aux maquettes (ticket S0-19, au moins 6 écrans exigés).

| N° | Écran | Étapes du parcours | Rafraîchi en continu ? |
|---|---|---|---|
| E1 | Connexion / inscription | C, D | Non |
| E2 | Salon | E, F, I, J | Oui (liste des parties, joueurs en ligne) |
| E3 | Salle d'attente | H, K | Oui (arrivées, départs, statut prêt) |
| E4 | Partie (plateau, main, chat, minuteur) | L | Oui (état versionné) |
| E5 | Fin de partie | M | Non |
| E6 | Profil, historique, classement | N, P, Q | Non |
| E7 | Rejeu | O | Non (lecture de l'historique) |

Aucun écran ne recharge la page : la navigation passe par le routeur côté client (`nyx-js`, API History).

## 3. Séquence 1 — Rejoindre une partie privée par code

**Contexte** : Lina a créé une partie privée et a envoyé le code `K7M2QX` à Sami. Sami est connecté et se trouve dans le salon.

```mermaid
sequenceDiagram
    autonumber
    actor S as Sami (joueur)
    participant N as Navigateur (nyx-js)
    participant A as API (nyx-php)
    participant D as PostgreSQL
    actor L as Lina (hôte, autre navigateur)

    S->>N: Saisit le code K7M2QX et valide (Entrée)
    N->>N: Validation locale du format (6 caractères)
    N->>A: POST /api/games/join avec code et jeton
    A->>A: Middlewares : JSON, authentification, limite de débit
    A->>D: BEGIN puis SELECT partie WHERE code = K7M2QX FOR UPDATE
    alt Code inconnu
        A-->>N: 404 GAME_NOT_FOUND
        N-->>S: Erreur liée au champ, annoncée au lecteur d'écran
    else Salle pleine ou partie déjà lancée
        A-->>N: 409 GAME_FULL ou GAME_ALREADY_STARTED
        N-->>S: Message explicite, retour au salon
    else Code valide et place libre
        A->>D: INSERT participant, version de la salle + 1, COMMIT
        A-->>N: 200 avec l'état de la salle
        N->>N: Route vers la salle d'attente (sans rechargement)
        N-->>S: Focus sur le titre, annonce « Vous avez rejoint la partie de Lina »
    end
    loop Interrogation adaptative toutes les 2 s
        L->>A: GET /api/games/ID/state?since=VERSION
        A-->>L: 200 nouvel état (ou 304 si inchangé)
    end
    Note over L: Le DOM virtuel ne met à jour que la liste des joueurs. Annonce « Sami a rejoint la salle »
```

**Points clés** :
- **Concurrence** : le verrou `FOR UPDATE` garantit que deux joueurs ne prennent pas la dernière place en même temps.
- **Codes HTTP** : 404 (code inconnu) et 409 (conflit avec l'état de la salle), avec le format d'erreur unique de l'API.
- **Sobriété** : Lina ne télécharge rien tant que la salle ne change pas (réponse 304).

**User stories liées** : US-04, US-06, US-07.

## 4. Séquence 2 — Jouer un tour

**Contexte** : c'est au tour de Sami (version d'état 17). Il joue la carte *Renfort*, lance le dé, puis déplace son Chevalier. Lina et Yanis observent.

```mermaid
sequenceDiagram
    autonumber
    actor S as Sami (joueur actif)
    participant N as Navigateur de Sami
    participant A as API
    participant R as Moteur de règles
    participant D as PostgreSQL
    participant O as Navigateurs des autres joueurs

    Note over A,D: Début du tour : pioche automatique, phase ACTION, échéance du minuteur à +30 s
    S->>N: Joue la carte Renfort (clavier ou souris)
    N->>A: POST /api/games/ID/actions type play_card, version 17, clé d'idempotence
    A->>D: BEGIN puis SELECT partie FOR UPDATE
    A->>R: Vérifier tour, phase, carte en main, cible
    R-->>A: Coup légal, nouvel état
    A->>D: INSERT coup, version 18, COMMIT
    A-->>N: 200 état version 18
    S->>N: Appuie sur Lancer
    N->>A: POST actions type roll, version 18
    A->>A: Tirage du dé côté serveur (random_int)
    A->>D: INSERT coup avec valeur du dé, version 19, COMMIT
    A-->>N: 200 état version 19, dé = 4
    N->>N: Aperçu local : calcule et surligne les coups légaux
    S->>N: Choisit le Chevalier (Entrée sur la case surlignée)
    N->>A: POST actions type move, pièce knight, version 19
    A->>D: BEGIN puis SELECT partie FOR UPDATE
    A->>R: Revérifier le coup (le client n'est jamais cru)
    alt Version périmée (un autre coup est passé entre-temps)
        A-->>N: 409 STALE_VERSION
        N->>A: Recharge l'état puis recalcule l'aperçu
    else Coup illégal (client modifié)
        A->>D: INSERT journal des actions refusées
        A-->>N: 422 ILLEGAL_MOVE
    else Coup légal
        A->>D: INSERT coup, version 20, COMMIT
        A-->>N: 200 état version 20, tour suivant
    end
    O->>A: GET state?since=17
    A-->>O: 200 état version 20
    Note over O: Diff du DOM virtuel et annonces groupées : « Sami joue Renfort, fait 4 et déplace son Chevalier »
    opt Minuteur expiré sans décision
        O->>A: GET state (n'importe quel joueur)
        A->>R: Échéance dépassée : action automatique déterministe
        A->>D: INSERT coup marqué « automatique », version + 1
    end
```

**Points clés** :
- **Aperçu client et vérification serveur** (minimum de l'angle A) : l'étape « aperçu local » calcule les coups sans appel serveur ; le serveur les revérifie à chaque action.
- **Le dé est tiré par le serveur** et enregistré avec le coup : c'est ce qui rend le rejeu possible.
- **Version d'état et clé d'idempotence** : un double clic ou une requête rejouée n'applique jamais un coup deux fois, et un coup basé sur un état périmé est refusé (409).
- **Action automatique** : l'échéance est stockée en base. Elle est contrôlée à chaque requête d'état et par une commande planifiable, donc même si tous les joueurs sont absents.
- Un coup joué par une requête **hors tour** est refusé en 403 et journalisé.

**User stories liées** : US-09, US-10, US-11, US-12, US-13.

## 5. Séquence 3 — Modérer un message signalé (no code + IA)

**Contexte** : un message injurieux est posté dans le chat. Trois joueurs différents le signalent.

```mermaid
sequenceDiagram
    autonumber
    actor J as Joueurs (3 signalements)
    participant A as API
    participant IA as API Claude
    participant D as PostgreSQL
    participant W as n8n (scénario de modération)
    actor M as Modérateur

    J->>A: POST /api/messages/ID/reports (motif)
    A->>D: INSERT signalement (un seul par joueur et par message)
    A->>IA: Classer le texte du message (texte et pseudonyme seulement, délai 5 s)
    alt Réponse dans les 5 s
        IA-->>A: Verdict : acceptable, douteux ou toxique
    else Erreur ou délai dépassé
        A->>A: Verdict « à examiner » : file de modération humaine
    end
    A->>D: Enregistre le verdict et le nombre de signalements
    A->>W: Webhook message.reported signé HMAC-SHA256 avec horodatage
    W->>W: Recalcule la signature et vérifie l'horodatage
    alt Signature invalide ou trop ancienne
        W->>W: Scénario arrêté et journalisé
    else Signature valide
        W->>W: Condition : au moins 3 signalements distincts ?
        opt Oui
            W->>A: POST /api/admin/messages/ID/hide avec la clé admin
            A->>D: Message masqué pour tous
            W-->>M: Alerte (message, verdict de l'IA, nombre de signalements)
        end
    end
    M->>W: Ouvre l'outil interne de modération
    W->>A: GET /api/admin/reports avec la clé admin
    A-->>W: Messages signalés, verdicts, historique
    M->>W: Confirme le masquage ou rétablit le message
    W->>A: POST /api/admin/messages/ID/hide ou restore
```

**Points clés** :
- **Automatisation no code** : déclencheur (webhook) → condition (3 signalements) → action (masquage + alerte). n8n n'accède **jamais** à la base : il passe par l'API.
- **Sécurité des échanges** : signature HMAC et horodatage (anti-rejeu) dans un sens ; clé d'administration à portée limitée dans l'autre.
- **IA** : besoin réel (trier les messages pour moins exposer le modérateur aux contenus pénibles), données minimisées (RGPD), clé d'API côté serveur, **repli humain** si l'IA ne répond pas.
- Le modérateur garde la **décision finale** : l'IA et l'automatisation ne font que trier et protéger en attendant.

**User stories liées** : US-15, US-16, US-19.

## 6. User stories référencées

Liste des identifiants utilisés ci-dessus (US-23 et US-24 ajoutées par S0-06). La rédaction complète (« En tant que… je veux… afin de… » et critères Given/When/Then) est l'objet du ticket S0-06 (`docs/conception/user-stories.md`), qui **reprend ces identifiants**.

| ID | Profil | Résumé | Priorité |
|---|---|---|---|
| US-01 | Joueur | S'inscrire | Must |
| US-02 | Joueur | Se connecter et se déconnecter | Must |
| US-03 | Joueur | Modifier son pseudonyme et son avatar, voir ses statistiques | Must |
| US-04 | Joueur | Voir les parties ouvertes du salon se mettre à jour en direct | Must |
| US-05 | Hôte | Créer une partie publique ou privée | Must |
| US-06 | Joueur | Rejoindre une partie privée par code | Must |
| US-07 | Joueur | Se déclarer prêt et voir les arrivées et départs en direct | Must |
| US-08 | Hôte | Lancer la partie quand 3 ou 4 joueurs sont prêts | Must |
| US-09 | Joueur | Jouer une carte ou une capacité avant le lancer | Should |
| US-10 | Joueur | Lancer le dé et voir les coups possibles surlignés | Must |
| US-11 | Joueur | Déplacer un personnage à la souris ou au clavier | Must |
| US-12 | Joueur | Voir les coups des adversaires sans recharger, avec annonces au lecteur d'écran | Must |
| US-13 | Joueur | Ne pas bloquer la partie quand un joueur ne répond pas (action automatique) | Must |
| US-14 | Joueur | Abandonner une partie | Must |
| US-15 | Joueur | Discuter dans le chat de la partie | Must |
| US-16 | Joueur | Signaler un message | Must |
| US-17 | Joueur | Voir le classement de fin de partie et proposer une revanche | Must |
| US-18 | Joueur | Consulter son historique et revoir une partie pas à pas | Must |
| US-19 | Modérateur | Voir les messages signalés 3 fois masqués automatiquement et décider | Must |
| US-20 | Responsable studio | Recevoir un récapitulatif hebdomadaire des parties | Must |
| US-21 | Joueur | Exporter ou supprimer ses données personnelles | Must |
| US-22 | Joueur | Vivre le Tour Nocturne | Could |
| US-23 | Joueur | Consulter le classement général | Must |
| US-24 | Joueur | Profiter des passifs de ses personnages | Must |

## 7. Traçabilité

| Exigence | Où |
|---|---|
| A1 Parcours joueurs complets | § 2 (inscription → salon → création publique/privée → salle d'attente → partie → fin → historique et classement) |
| A1 Au moins 3 parcours détaillés et visualisés | § 3, § 4, § 5 (diagrammes de séquence Mermaid) |
| Angle A : aperçu client revérifié, délai et action automatique | § 4 |
| Partie C : automatisation no code, IA | § 5 |
