# ADR 001 — Algorithme de diff du DOM virtuel

| | |
|---|---|
| **Statut** | Accepté |
| **Date** | 22/12/2026 |
| **Tickets** | S0-13 (conception), S1-09 (réalisation) |
| **Exigences** | A2 (ADR « vDOM »), B3 (DOM virtuel, pas de reconstruction totale) |
| **Détail** | [nyx-js.md](../architecture/nyx-js.md) § 4 et § 5 |

## Contexte

Le sujet impose un DOM virtuel à nyx-js (B3) : à chaque changement d'état, un composant produit un nouvel arbre virtuel, et le framework ne doit modifier que les nœuds réels qui ont changé. Reste à choisir **comment comparer** l'ancien et le nouvel arbre.

Ce choix a des effets visibles pour le joueur :
- **Le focus clavier** : si le diff détruit et recrée un nœud, l'élément qui avait le focus disparaît. Un joueur au clavier ou avec un lecteur d'écran perd sa position (RGAA, exigence B6).
- **Les listes qui bougent** : le journal de partie, la main, la liste des joueurs et le chat insèrent ou retirent des éléments à chaque tour.
- **La testabilité** : il faut pouvoir tester le diff avec `node --test`, sans navigateur (ADR 008).

## Options étudiées

### Option A — Tout reconstruire à chaque rendu

On vide le conteneur et on recrée tout le DOM.
- ➕ Trivial à écrire.
- ➖ Interdit par le sujet (« pas de reconstruction totale »).
- ➖ Perd le focus, la sélection de texte et la position de défilement à chaque rendu.

### Option B — Comparer les enfants par position

L'enfant n°3 de l'ancien arbre est comparé à l'enfant n°3 du nouveau.
- ➕ Simple : une seule boucle.
- ➖ Une insertion en tête décale tout. Insérer `X` devant `A B C` met à jour **trois** nœuds (A reçoit X, B reçoit A…) et en crée un. Le nœud qui avait le focus affiche soudain un autre contenu.

### Option C — Comparer par clé, puis plus longue sous-suite croissante (choisie)

Chaque enfant d'une liste porte une **clé** (l'identifiant de la donnée). Une `Map` retrouve l'ancien enfant de chaque clé. Les enfants dont les anciennes positions forment la **plus longue sous-suite croissante** restent en place ; seuls les autres sont déplacés.
- ➕ **Nombre minimal de déplacements**, donc nœuds conservés et focus conservé.
- ➕ Méthode éprouvée : c'est celle de Vue 3 (et proche de celle d'Inferno).
- ➖ Plus de code : environ 60 lignes pour la sous-suite croissante (algorithme en O(n log n)).
- ➖ Les clés doivent être uniques et stables. Le mode développement signale une clé absente ou en double.

### Option D — Pas de DOM virtuel : réactivité fine (« signaux »)

Chaque donnée sait quels nœuds la lisent et les met à jour directement.
- ➕ Aucune comparaison d'arbres ; très rapide.
- ➖ Ne répond pas à l'exigence B3, qui demande un DOM virtuel.

## Décision

**Option C.** Le diff compare d'abord le type et la clé de deux nœuds. Pour les enfants, il apparie par clé (`child.key ?? '#' + index`), puis ordonne par plus longue sous-suite croissante.

`diff` est une **fonction pure** : elle renvoie une liste d'opérations (`create`, `remove`, `replace`, `text`, `props`, `move`) sans toucher au DOM. Une autre fonction, `patch`, applique ces opérations au DOM réel.

## Conséquences

- ✅ Le focus est conservé lors des réordonnancements. Exemple : `A B C D` → `D A B C` donne **un seul** déplacement.
- ✅ `diff` se teste avec `node --test` à partir d'arbres et d'opérations attendues, sans navigateur.
- ✅ L'échappement des données est garanti par construction : le texte passe par `textContent`, jamais par `innerHTML`.
- ⚠️ Chaque liste du jeu doit fournir une clé stable : `seq` pour les événements, code de carte + position pour la main, siège pour les joueurs, identifiant pour les messages.
- ⚠️ Pas de diff incrémental ni de rendu interruptible (comme React Fiber) : inutile pour des arbres de quelques centaines de nœuds.

## Vérification de cohérence

Relu avec [nyx-js.md](../architecture/nyx-js.md) le 22/12/2026, comme le demandait la vérification du ticket S0-13. Le pseudo-code du § 5.3 et les exemples du § 5.4 correspondent à cette décision.
