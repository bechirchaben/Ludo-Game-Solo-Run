# Comptes de test et données de démonstration

> Ticket S2-01 (#38). Ces comptes sont **générés** par le jeu de démonstration : aucune donnée personnelle réelle. Les mots de passe ci-dessous ne servent qu'à la démonstration, et les adresses sont sur `exemple.test`, un domaine qui n'existe pas (le domaine de premier niveau `.test` est réservé aux essais, RFC 2606).

## Charger les données

Sur une base neuve, après le démarrage de la pile Docker :

```sh
docker compose exec php php bin/nyx migrate
docker compose exec php php bin/nyx seed
```

Le chargement prend quelques secondes (critère du ticket : moins d'une minute). Il se fait en une seule transaction : en cas d'erreur, rien n'est chargé.

`bin/nyx seed` **refuse** une base qui contient déjà des comptes, pour ne jamais mélanger la démonstration avec d'autres données. Pour repartir de zéro, supprimer les volumes puis recommencer :

```sh
docker compose down -v
docker compose up -d --build
```

Ensuite, relancer les deux commandes ci-dessus.

## Les 4 comptes de test

On se connecte avec l'**adresse e-mail** et le mot de passe (US-02), sur la page `/connexion` de l'application (`http://localhost:8080/connexion` avec le port par défaut ; depuis S2-02).

| Pseudonyme | E-mail | Mot de passe | Rôle | Pour tester |
|---|---|---|---|---|
| `demo_rouge` | `demo.rouge@exemple.test` | `Rouge-Demo-2027` | Administrateur | Les routes d'administration (S2-12) |
| `demo_vert` | `demo.vert@exemple.test` | `Vert-Demo-2027` | Modérateur | La modération du chat : messages signalés, masquage (S3-05, S3-12) |
| `demo_jaune` | `demo.jaune@exemple.test` | `Jaune-Demo-2027` | Joueur | Les parties à 3 ou 4, avec les autres comptes |
| `demo_bleu` | `demo.bleu@exemple.test` | `Bleu-Demo-2027` | Joueur | Idem |

Les quatre comptes ont déjà un historique : environ 70 parties terminées chacun, avec des victoires et des défaites. Leurs statistiques apparaissent dans leur profil (`/profil`, depuis S2-03), puis dans le classement (S3-06).

Une partie de démonstration se joue à 3 ou 4 : avec les 4 comptes, il faut 3 ou 4 sessions de navigateur ouvertes en même temps (navigateurs différents ou fenêtres privées).

## Ce que contient le jeu de démonstration

| Donnée | Volume | Détail |
|---|---|---|
| Comptes | 60 | Les 4 comptes de test, et 56 joueurs générés (`Ombre_Errante`, `Lune_Sage`…, adresses `joueur01@exemple.test` à `joueur56@exemple.test`) |
| Parties terminées | 1 200 | 3 ou 4 joueurs, réparties sur les six derniers mois ; environ 20 % privées (avec un code) |
| Résultats | 1 200 classements | Victoire (2 personnages arrivés) dans 9 parties sur 10, limite des 40 tours de table sinon ; classement des règles § 9.3, égalités départagées par l'ordre de passage |
| Départs | environ 90 | Abandons et exclusions (3 tours automatiques), classés derniers |
| Historique | environ 2 500 événements | Pour chaque partie : `game_started` (premier joueur, mains de départ, ordre des paquets), l'éventuel départ, puis `game_finished` |

Les joueurs générés **ne peuvent pas se connecter** : ils partagent un mot de passe tiré au hasard au chargement, connu de personne.

Les données sont **reproductibles** : le tirage utilise un générateur à germe fixe (`Random\Randomizer`), donc deux chargements donnent les mêmes comptes, les mêmes parties et les mêmes résultats. Seules les dates suivent le jour du chargement.

## Limites connues

- **Historique réduit** : les coups intermédiaires (lancers, déplacements, cartes) ne sont pas inventés. Ils doivent venir du moteur de règles (S2-07), sinon le rejeu serait faux. « Revoir » sur une partie de démonstration affiche donc « elle ne peut pas être rejouée » : seules les parties jouées dans l'application ont un rejeu (S3-07).
- **Pas de partie en cours ni de salle d'attente** : une salle inactive est annulée après 30 minutes, donc une salle chargée d'avance aurait disparu avant la démonstration. Les parties de démonstration se créent en direct avec les comptes de test.
- **Pas de messages de chat** : le chat arrive avec son ticket (S3-05).
