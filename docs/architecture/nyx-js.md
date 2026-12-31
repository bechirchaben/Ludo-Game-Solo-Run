# Architecture de nyx-js

> Ticket **S0-13** (#13), partie **A2** du sujet. Décrit le framework JavaScript maison **avant** son écriture (Sprint 1 : S1-09 à S1-13 ; Sprint 2 : S2-06 ; Sprint 3 : S3-09). Tout écart à l'implémentation sera reporté ici, dans la même PR que le code.
> S'appuie sur le [contrat d'API](../api/contrat-api.md), la [stratégie de concurrence](../donnees/concurrence.md) et l'[architecture de nyx-php](nyx-php.md). La synchronisation est détaillée dans [synchronisation.md](synchronisation.md) (S0-15) et le choix du DOM virtuel dans un ADR (S0-16).

## 1. Rôle et limites

nyx-js est un framework front-end de type « mini-React », écrit en **JavaScript ES6 natif, en modules** (`import` / `export`).

**Contraintes.**
- Aucune bibliothèque, aucun outil de build : nginx sert les fichiers `.js` tels quels, et le navigateur charge les modules lui-même (`<script type="module">`).
- `var` est interdit ; on utilise `const`, ou `let` pour une variable réassignée.
- **Règle d'or** : aucun mot du jeu dans `frameworks/nyx-js`.

| Il fournit | Il ne contient pas |
|---|---|
| `h()`, DOM virtuel, diff et patch | Aucun composant du jeu (plateau, main, chat…) : ils sont dans `apps/ludo/web` |
| Composants (props, état local, cycle de vie, nettoyage automatique) | Aucune règle du jeu ni calcul de coups |
| Store global et actions asynchrones | Aucun style : ils viennent de nyx-sass |
| Routeur côté client (History, paramètres, gardes, 404) | Pas de rendu côté serveur, pas de JSX |
| Client HTTP (délai, nouvelles tentatives, idempotence, ETag), interrogation adaptative (`Poller`) | — |
| Annonces ARIA live, gestion du focus, navigation au clavier dans une grille, `type_checker` | — |
| 5 composants d'interface génériques (`Modal`, `Tabs`, `Toaster`, `Countdown`, `Disclosure`), dont le balisage suit les blocs de nyx-sass ([composants.md](../maquettes/composants.md), décision D3) | — |

**Un mode « développement ».** `configure({ dev: true })` active :
- la vérification des props par le `type_checker` ;
- les avertissements (clés manquantes ou en double) ;
- les messages d'erreur détaillés.

En production, ces contrôles coûteux sont **désactivés**.

## 2. Organisation du code

```
frameworks/nyx-js/
├── src/
│   ├── index.js             point d'entrée : réexporte l'API publique
│   ├── config.js            configure({ dev }), mode courant
│   ├── vdom/                h(), création du DOM (mount), diff (pur), patch (DOM)      S1-09
│   ├── component/           Component, ordonnanceur de rendu, montage de l'application S1-10
│   ├── store/               createStore, actions asynchrones, sélecteurs               S1-10
│   ├── router/              Router (History), correspondance des chemins, gardes       S1-11
│   ├── http/                HttpClient, HttpError                                      S1-12
│   ├── types/               type_checker                                               S1-13
│   ├── sync/                Poller (interrogation adaptative)                          S2-04
│   ├── a11y/                gridTarget (S2-09), Announcer (ARIA live), FocusManager    S2-09, S3-09
│   └── ui/                  Modal, Tabs, Toaster, Countdown, Disclosure (génériques)   S2-10
├── tests/                   tests Node (node --test) ; support/ : faux DOM ; browser/ : pages de test (S1-09, S2-10)
└── docs/                    guide de démarrage et référence (S4-06)
```

**Modules purs et modules qui touchent au DOM.** Les fichiers qui ne touchent pas au DOM sont **purs** : `h`, `diff`, `store`, la correspondance des chemins du routeur, `type_checker`, la logique de file de l'`Announcer`, la logique du `Poller` (avec une horloge injectée). Ils sont testés directement avec `node --test`, sans navigateur et sans bibliothèque. Seuls `patch`, `mount` et les écouteurs du DOM demandent un navigateur. Ils sont vérifiés par l'application de démonstration (S2-11) et par les tests manuels du cahier (S4-01).

## 3. Cycle de rendu

### 3.1 Schéma 1 : d'une action au DOM réel

```mermaid
flowchart TD
    A["Événement<br/>(clic, touche, réponse HTTP, tic du Poller)"] --> B{Quel état change ?}
    B -- état local --> C["component.setState(partiel)"]
    B -- état global --> D["store.dispatch(action)"]
    D --> E["reducer pur : nouvel état<br/>(objets copiés, jamais modifiés)"]
    E --> F["abonnés : le sélecteur de chaque composant<br/>a-t-il changé ? (Object.is)"]
    F -- non --> Z[Rien à faire]
    F -- oui --> C
    C --> G["Composant marqué « à redessiner »<br/>rendu groupé dans une microtâche"]
    G --> H["render() : nouveau DOM virtuel"]
    H --> I["diff(ancien, nouveau) : liste d'opérations<br/>(fonction pure)"]
    I --> J["patch(opérations) : seuls les nœuds<br/>concernés du DOM réel changent"]
    J --> K["onUpdate() ; focus vérifié<br/>(FocusManager)"]
    K --> L["Announcer : annonces mises en file<br/>(sans rafale)"]
```

### 3.2 Les étapes

| # | Étape | Qui | Détail |
|---|---|---|---|
| 1 | Un changement d'état est demandé | Composant ou store | `setState()` fusionne un objet partiel dans l'état local ; `dispatch()` passe l'action au reducer |
| 2 | Regroupement | Ordonnanceur (`scheduler`) | Les composants à redessiner sont mis dans un `Set`, et un seul rendu est programmé avec `queueMicrotask`. Dix `setState` dans le même gestionnaire d'événement donnent **un seul** rendu |
| 3 | Ordre | Ordonnanceur | Les composants sont redessinés **du parent vers l'enfant**. Un enfant déjà redessiné par son parent sort de la file, pour ne pas être dessiné deux fois |
| 4 | Rendu | `render()` du composant | Renvoie un arbre de nœuds virtuels (VNode). C'est une fonction **sans effet de bord** de `props` et `state` |
| 5 | Comparaison | `diff()` | Compare l'ancien et le nouvel arbre et produit une **liste d'opérations** (§ 5). Elle ne touche pas au DOM |
| 6 | Application | `patch()` | Applique les opérations au DOM réel. Les nœuds non modifiés sont **conservés** : focus, sélection et position de défilement restent en place |
| 7 | Après rendu | Cycle de vie + `FocusManager` | `onUpdate(prevProps, prevState)` est appelé. Si l'élément qui avait le focus a disparu, le focus va à un repli déclaré (§ 8.2) |
| 8 | Annonces | `Announcer` | Les messages demandés pendant le rendu sont lus plus tard, regroupés (§ 8.1) |

**Pourquoi ne jamais reconstruire la page (exigence B3).**
- **Performance** : seuls les nœuds qui changent sont touchés.
- **Accessibilité** : un nœud recréé **perd le focus**, et un lecteur d'écran repart au début de la page. Avec le diff, un joueur qui navigue sur le plateau au clavier ne perd pas sa position quand l'état arrive du serveur toutes les secondes.

## 4. Le DOM virtuel

Un **nœud virtuel** (VNode) est un objet JavaScript léger qui décrit un élément :

```js
// h(type, props, ...enfants) — exemple générique (une liste de tâches)
const view = h('ul', { class: 'nyx-list' },
  tasks.map((task) => h('li', { key: task.id, class: 'nyx-list__item' },
    h('input', { type: 'checkbox', checked: task.done, onChange: () => toggle(task.id), 'aria-label': task.title }),
    task.title,                                   // texte : toujours inséré avec un nœud texte
  )),
);
// → { type: 'ul', props: { class: 'nyx-list' }, key: null, children: [ { type: 'li', key: 7, … }, … ] }
```

| Forme | Représente |
|---|---|
| `{ type: 'li', props, key, children }` | Un élément HTML |
| `{ type: '#text', text }` | Un texte. Les chaînes et nombres passés comme enfants sont convertis ainsi |
| `{ type: MaClasse, props, key }` | Un composant (§ 6). `MaClasse` hérite de `Component` |
| `null`, `false`, `undefined` | Rien n'est affiché (rendu conditionnel : `cond && h(...)`) |

**Règles appliquées aux props.**

| Prop | Traitement | Pourquoi |
|---|---|---|
| `key` | Retirée des props et rangée dans le VNode | Identité d'un élément dans une liste (§ 5) |
| `onClick`, `onKeyDown`… (`on` + majuscule) | **Un seul** écouteur par type d'événement et par élément, qui appelle le gestionnaire **courant** gardé sur l'élément | Changer de gestionnaire à chaque rendu ne retire ni ne rajoute d'écouteur |
| `value`, `checked`, `selected`, `disabled` | Affectées comme **propriétés** du DOM (`el.checked = …`) | L'attribut ne reflète pas l'état courant d'un champ |
| `class`, `aria-*`, `data-*`, `role`, autres | `setAttribute` ; `null` ou `false` retire l'attribut | — |
| `style` | Objet de **propriétés CSS personnalisées** seulement (`{ '--nyx-x': 3 }`) via `style.setProperty` | Toute valeur visuelle vient des tokens de nyx-sass (CLAUDE.md) |
| `ref` | Fonction appelée avec l'élément réel après le montage, et avec `null` au retrait | Donner le focus à un élément précis |
| `innerHTML`, `outerHTML` | **Refusées** : erreur en mode développement, ignorées en production | **Protection XSS** (risque R09) : aucun texte venu d'un joueur ne peut devenir du HTML |

**Échappement.** Tout texte passe par `document.createTextNode()` ou `textContent`. Le navigateur l'affiche tel quel : `<script>` s'affiche comme du texte et ne s'exécute pas. C'est le framework qui le garantit, et non la vigilance de chaque composant.

## 5. L'algorithme de diff

### 5.1 Principe

`diff(ancien, nouveau)` est une **fonction pure**. Elle compare deux arbres virtuels et renvoie la **liste des opérations** à faire sur le DOM. Chaque VNode déjà monté garde une référence vers son nœud réel (`vnode.el`). Les opérations désignent donc les nœuds **par référence**, pas par position, et `patch()` n'a plus qu'à les exécuter.

| Opération | Effet de `patch()` |
|---|---|
| `create` | Créer le nœud (et ses enfants) et l'insérer avant un nœud d'ancrage |
| `remove` | Retirer le nœud ; démonter les composants qu'il contient (`onUnmount`, nettoyage) |
| `replace` | Remplacer un nœud par un autre (type différent) |
| `text` | Changer le texte d'un nœud texte |
| `props` | Ajouter, modifier ou retirer des attributs, propriétés et écouteurs |
| `move` | Déplacer un nœud existant avant un nœud d'ancrage, **sans le recréer** |

### 5.2 Comparaison de deux nœuds

```js
function diffNode(oldNode, newNode, ops) {
  if (oldNode.type !== newNode.type || oldNode.key !== newNode.key) {
    ops.push({ op: 'replace', oldNode, newNode });          // type ou identité différents : on remplace
    return;
  }
  newNode.el = oldNode.el;                                   // même nœud réel, réutilisé
  if (newNode.type === '#text') {
    if (oldNode.text !== newNode.text) ops.push({ op: 'text', node: newNode, text: newNode.text });
    return;
  }
  if (isComponent(newNode)) { updateComponent(oldNode, newNode, ops); return; }   // § 6
  const changes = diffProps(oldNode.props, newNode.props);  // { set: {…}, remove: […] }
  if (changes) ops.push({ op: 'props', node: newNode, changes });
  diffChildren(oldNode, newNode, ops);
}
```

### 5.3 Comparaison des enfants, par clé

C'est le cœur de l'algorithme. Une liste venue des données (parties du salon, messages, pions) doit avoir une **clé** stable et unique : son identifiant, **jamais son index**. Les enfants sans clé (le contenu fixe d'un composant) sont identifiés par leur position.

```js
function diffChildren(parent, newParent, ops) {
  const oldChildren = parent.children;
  const newChildren = newParent.children;
  const oldIndexByKey = new Map(oldChildren.map((child, i) => [identity(child, i), i]));
  const matchedOldIndex = new Array(newChildren.length).fill(-1);   // -1 : enfant nouveau
  const reused = new Set();

  // Passe 1 — appariement : chaque nouvel enfant cherche son ancien par clé, puis on compare les deux
  newChildren.forEach((child, newIndex) => {
    const oldIndex = oldIndexByKey.get(identity(child, newIndex));
    if (oldIndex === undefined || oldChildren[oldIndex].type !== child.type) return;
    matchedOldIndex[newIndex] = oldIndex;
    reused.add(oldIndex);
    diffNode(oldChildren[oldIndex], child, ops);
  });

  // Les anciens enfants non appariés sont retirés
  oldChildren.forEach((child, i) => { if (!reused.has(i)) ops.push({ op: 'remove', node: child }); });

  // Passe 2 — ordre : ceux qui forment la plus longue sous-suite croissante d'anciens index ne bougent pas
  const stay = longestIncreasingSubsequence(matchedOldIndex.filter((i) => i !== -1));
  let anchor = null;                                              // on place de droite à gauche
  for (let newIndex = newChildren.length - 1; newIndex >= 0; newIndex -= 1) {
    const child = newChildren[newIndex];
    const oldIndex = matchedOldIndex[newIndex];
    if (oldIndex === -1) ops.push({ op: 'create', parent: newParent, node: child, before: anchor });
    else if (!stay.has(oldIndex)) ops.push({ op: 'move', parent: newParent, node: child, before: anchor });
    anchor = child;                                               // le suivant s'insère avant celui-ci
  }
}
// identity(child, i) = child.key ?? `#${i}` ; en mode développement : avertissement si deux clés sont égales
```

**Pourquoi « la plus longue sous-suite croissante » (LIS) ?** Les enfants dont les anciens index restent **dans le même ordre relatif** n'ont pas besoin de bouger ; il suffit de déplacer **les autres**. La LIS trouve le plus grand groupe déjà bien rangé, donc le **moins de déplacements possible**.

### 5.4 Exemples

| Situation | Avant → après | Sans clé (par position) | Avec clé (nyx-js) |
|---|---|---|---|
| Insertion au milieu | `A B C` → `A X B C` | `B` devient `X`, `C` devient `B`, un nouveau `C` est créé : 2 mises à jour et 1 création ; le focus sur `B` passe à `X` | 1 `create` (`X` avant `B`) ; `B` et `C` intacts |
| Le dernier passe en tête | `A B C D` → `D A B C` | 4 mises à jour de contenu | Anciens index dans le nouvel ordre : `[3, 0, 1, 2]`. LIS = `0 1 2` (`A B C` restent) : **1 seul `move`** (`D` avant `A`) |
| Suppression | `A B C` → `A C` | `B` devient `C`, et `C` est retiré | 1 `remove` (`B`) |
| Changement de type | `div` → `section` | — | 1 `replace` : le sous-arbre est recréé (cas rare, assumé) |

**Coût.**
- Appariement : **O(n)**, grâce à la `Map` des clés.
- Calcul de la LIS : **O(n log n)**.
- Pour un plateau de 52 cases et 16 pions, cela représente quelques dizaines d'opérations au plus par rendu.

**Ce que l'algorithme ne fait pas** : il ne compare pas deux sous-arbres de types différents pour en sauver des morceaux (`div` → `section` recrée tout). React fait le même choix : c'est rare, et la comparaison complète d'arbres coûterait O(n³).

## 6. Composants

```js
import { Component, h, T } from '../../frameworks/nyx-js/src/index.js';

/** Exemple générique : un compte à rebours. */
export class Countdown extends Component {
  static props = { deadline: T.instanceOf(Date), label: T.string, onExpire: T.func.optional };

  state = { secondsLeft: 0 };

  onMount() {
    this.every(250, () => this.tick());           // minuteur enregistré : nettoyé au démontage
    this.listen(document, 'visibilitychange', () => this.tick());
  }

  tick() {
    const secondsLeft = Math.max(0, Math.ceil((this.props.deadline - Date.now()) / 1000));
    if (secondsLeft !== this.state.secondsLeft) this.setState({ secondsLeft });
    if (secondsLeft === 0) this.props.onExpire?.();
  }

  render() {
    return h('p', { class: 'nyx-countdown', role: 'timer' }, `${this.props.label} : ${this.state.secondsLeft} s`);
  }
}
```

```mermaid
stateDiagram-v2
    [*] --> Créé : new Classe(props), props vérifiées (dev)
    Créé --> Monté : render(), DOM créé et inséré, puis onMount()
    Monté --> Monté : setState() ou nouvelles props, puis render, diff, patch, onUpdate()
    Monté --> Démonté : retiré par le diff du parent ou par le routeur
    Démonté --> [*] : onUnmount(), puis nettoyage automatique (écouteurs, minuteurs, abonnements, requêtes en cours)
```

| Méthode | Rôle |
|---|---|
| `static props` | Schéma du `type_checker`, vérifié au montage et à chaque nouvelle valeur des props (mode développement) |
| `setState(partiel)` | Fusionne et programme un rendu groupé |
| `shouldUpdate(nextProps, nextState)` | Facultative (vrai par défaut). Une cellule du plateau peut ignorer un rendu si ses props n'ont pas changé |
| `onMount()`, `onUpdate(prevProps, prevState)`, `onUnmount()` | Cycle de vie |
| `this.listen(cible, type, fn)` | `addEventListener` **retenu** : retiré au démontage |
| `this.after(ms, fn)`, `this.every(ms, fn)` | `setTimeout` et `setInterval` **retenus** : annulés au démontage |
| `this.connect(store, selecteur)` | Abonnement au store : redessine si `selecteur(état)` change ; désabonnement au démontage |
| `this.request(promesse)` | Suit une requête (`loading`, `error`) et l'**annule** (`AbortController`) au démontage |

**Le nettoyage automatique** répond à l'exigence « écouteurs et minuteurs nettoyés au démontage ». Le composant n'a pas à se souvenir de ce qu'il a ouvert : le framework tient la liste et la vide. Sans cela, quitter la page de partie laisserait tourner l'interrogation du serveur et le minuteur : appels réseau fantômes et fuite de mémoire.

**Un composant enfant dans le diff.** Si le parent rend toujours la **même classe** à la même place (même clé), l'instance est **conservée** : elle reçoit les nouvelles props et garde son état local. Si la classe change, l'ancienne instance est démontée, puis la nouvelle est montée.

### 6.5 Les composants d'interface, `src/ui/` (S2-10, #47)

Cinq composants génériques, dont le balisage produit les classes de [nyx-sass](nyx-sass.md#8-composants-et-règle-dor). Spécification : [composants.md](../maquettes/composants.md) (G5, G6, G10, G12, G14).

| Composant | Props principales | Ce qu'il fait |
|---|---|---|
| `Modal` | `id`, `title`, `open`, `onClose`, `size`, `actions` | Ouvre un `<dialog>` par `showModal()` ; `onClose` signale une fermeture par Échap ; le parent décide de `open` |
| `Tabs` | `id`, `label`, `tabs`, `initial`, `onChange`, `fill` | Motif « tabs » ; flèches, Début, Fin ; tous les panneaux restent dans le DOM, masqués par `hidden` |
| `Toaster` | `toasts`, `onDismiss`, `announce`, `max`, `duration`, `renderIcon` | Pile de 3 au plus ; délai de 5 s pour `info` et `success` ; pause au survol et au focus |
| `Countdown` | `deadline`, `total`, `label`, `shape`, `thresholds`, `onThreshold`, `onEnd`, `now` | Calcule le temps restant depuis l'échéance ; se recale au retour de l'onglet |
| `Disclosure` | `id`, `title`, `extra` (nœud après le titre), `level`, `open` (état de départ seulement), `side`, `onToggle` | Titre avec bouton `aria-expanded`, contenu masqué par `hidden` |

La logique est dans des fonctions pures, testées sans DOM : `tabTarget`, `stackedToasts`, `remainingSeconds`, `delayToNextSecond`, `crossedThreshold`.

| Conception | Code livré | Raison |
|---|---|---|
| Focus de la fenêtre piégé par `FocusManager.trap()` | Fait par le navigateur (`<dialog>` et `showModal()`) | Il rend le reste de la page inerte et rend le focus à la fermeture : rien à réécrire |
| Focus initial sur l'action la moins dangereuse | Premier élément focalisable : placer cette action en premier dans `actions`, ou lui donner `autofocus` | Une règle d'ordre suffit |
| Aucune région live dans un composant (D4) | Si `announce` est fourni, le texte passe par lui. Sinon la pile est `role="status"` | `Announcer` arrive en S3-09 ; sans cela, les notifications seraient muettes d'ici là (**à valider**) |
| Seules les erreurs restent affichées (D5) | Les avertissements restent aussi | Même raison : laisser le temps de lire (**à valider**) |
| Notification avec un titre | Titre facultatif | Un message comme « Profil enregistré. » se suffit (**à valider**) |
| Pause pendant le survol | Le survol ou le focus arrête **toute** la pile ; les délais repartent ensuite de 5 s | Sinon une voisine disparaît et déplace la notification qu'on lit (**à valider**) |

**Contre-épreuves.** 70 défauts introduits, 70 détectés. La première série en laissait survivre six : cinq tests renforcés, une condition inutile retirée de `Modal`. Tests : [tests/ui/](../../frameworks/nyx-js/tests/ui/) (JS-UI-01 à 05) et page [ui.html](../../frameworks/nyx-js/tests/browser/ui.html) (JS-UI-NAV-01 à 10).

## 7. Flux de données

### 7.1 Schéma 2 : trois niveaux d'état

```mermaid
flowchart LR
    subgraph Serveur
        API["API nyx-php<br/>(source de vérité)"]
    end
    subgraph Navigateur
        HTTP["HttpClient<br/>délai, nouvelles tentatives,<br/>Idempotency-Key, ETag"]
        POLL["Poller<br/>1 à 3 s, pause si onglet masqué"]
        subgraph Store["Store global (immuable)"]
            S1["session : jeton, mon profil"]
            S2["données serveur : salon,<br/>état de la partie, chat"]
            S3["interface : thème, préférences"]
        end
        SEL["Sélecteurs<br/>données dérivées (mémorisées)"]
        subgraph Composants
            L["état local : sélection, champ saisi,<br/>fenêtre ouverte, envoi en cours"]
            V["render() : DOM virtuel"]
        end
    end
    POLL -- "GET (304 si inchangé)" --> HTTP
    HTTP <--> API
    HTTP -- "réponse 200 : dispatch(received)" --> S2
    S1 --> SEL
    S2 --> SEL
    S3 --> SEL
    SEL -- "connect()" --> V
    L --> V
    V -- "événement utilisateur" --> L
    L -- "intention : dispatch(thunk)" --> HTTP
```

| Niveau | Contenu | Qui l'écrit | Durée de vie |
|---|---|---|---|
| **Données serveur** (dans le store) | Salon, état de la partie (`GameView`), messages, profil | **Seulement** les réponses de l'API, via `dispatch` | Tant que la page est ouverte ; rien n'est gardé entre deux visites, sauf le jeton |
| **État global client** (dans le store) | Session (jeton recopié dans `localStorage`), thème, préférences d'annonce | Actions de l'utilisateur (connexion, réglages) | Session du navigateur |
| **État local** (dans un composant) | Personnage sélectionné, case qui a le focus, texte en cours de saisie, fenêtre ouverte, « envoi en cours » | Le composant lui-même | Tant que le composant est monté |
| **Données dérivées** (sélecteurs) | Aperçu des coups possibles, « est-ce mon tour ? », secondes restantes | **Personne** : elles sont recalculées à partir des trois niveaux | Jamais stockées |

**Les cinq règles du flux de données :**
1. **Le serveur fait autorité.** Une action de jeu n'est **jamais** appliquée de façon « optimiste » au store. Le client envoie l'intention, désactive le bouton (état local « envoi en cours »), puis remplace l'état par la réponse. L'aperçu des coups est **dérivé** et n'est jamais écrit.
2. **La version ne recule jamais.** Le reducer de l'état de partie ignore toute réponse dont la `version` est **inférieure ou égale** à celle déjà connue. Sinon, une réponse d'interrogation lente (v17) arrivant après la réponse à mon coup (v18) ferait reculer l'affichage.
3. **Immutabilité.** Un reducer renvoie un **nouvel objet** et ne modifie jamais l'ancien. Le test « a changé ? » d'un sélecteur se réduit alors à `Object.is`, qui coûte presque rien.
4. **Données dérivées mémorisées.** Un sélecteur garde son dernier résultat. L'aperçu des coups n'est recalculé que si l'état ou la valeur du dé ont changé.
5. **Une seule source par donnée.** Une donnée vient du serveur ou du client, jamais des deux. Par exemple, le minuteur affiché se calcule à partir de `turnDeadline`, envoyé par le serveur. À chaque réponse, le client mesure l'écart entre `serverTime` et sa propre horloge, et corrige l'échéance de cet écart : une horloge locale en avance ou en retard ne fausse pas le compte à rebours.

### 7.2 Store et actions asynchrones

```js
const store = createStore(rootReducer, initialState);
store.subscribe(listener);              // renvoie une fonction de désabonnement
store.dispatch({ type: 'list/received', payload });              // action synchrone : passe par le reducer
store.dispatch(async ({ dispatch, getState, http }) => {         // action asynchrone (« thunk »)
  dispatch({ type: 'list/pending' });
  try { dispatch({ type: 'list/received', payload: await http.get('/api/items') }); }
  catch (error) { dispatch({ type: 'list/failed', error }); }
});
```

Chaque donnée chargée suit le même schéma d'état : `{ status: 'idle' | 'loading' | 'success' | 'error', data, error }`. Un composant affiche ainsi toujours un état de **chargement**, de **vide**, d'**erreur** ou de **succès**, jamais un écran blanc.

### 7.3 Réagir à une erreur de l'API

C'est la traduction côté client de la règle de lecture du contrat (contrat-api.md § 4) :

| Réponse | Réaction de l'application | Fait par |
|---|---|---|
| 401 | Session effacée, retour à la connexion, avec l'adresse demandée conservée | Garde du routeur + store |
| 403 | Message « ce n'est pas à vous d'agir », rien d'autre | Composant |
| 409 | **Rechargement immédiat** de l'état (`poller.now()`), puis message | Store (thunk d'action) |
| 422 | Message sous le champ (`details.fields`) ou « coup impossible » ; le joueur choisit autre chose | Composant |
| 429, 503 | Nouvel essai **automatique** après `Retry-After` | HttpClient |
| Réseau coupé, 5xx | Nouveaux essais avec attente croissante, bandeau « connexion perdue » annoncé, puis reprise | HttpClient + Poller |

## 8. Accessibilité : annonces et focus

### 8.1 Annonces ARIA live, sans rafale

Le framework crée **une seule fois** deux régions invisibles mais lues par les lecteurs d'écran : `aria-live="polite"` et `aria-live="assertive"`. L'application n'écrit jamais directement dedans. Elle appelle `announcer.say(texte, { priority })`.

| Règle de la file | Valeur | Pourquoi |
|---|---|---|
| Regroupement | Les messages reçus pendant **500 ms** sont lus en une seule annonce | Trois événements d'un même coup (lancer, déplacement, capture) forment une seule phrase |
| Intervalle minimal | **1,5 s** entre deux annonces polies | Laisser le temps de finir la lecture (NVDA coupe une annonce par la suivante) |
| Limite | Au-delà de **3** messages en attente, les plus anciens sont résumés (« et 2 autres événements ») | Éviter qu'une file en retard lise des événements dépassés |
| Doublons | Deux messages identiques consécutifs ne sont lus qu'une fois | — |
| Relecture d'un même texte | La région est vidée, puis remplie au tic suivant | Sinon le lecteur d'écran ne relit pas un texte identique |
| Priorité « assertive » | Hors regroupement, réservée à l'urgent (fin du minuteur dans 5 s, erreur) | Interrompt la lecture en cours : à utiliser rarement |

**D'où viennent les annonces dans le jeu ?** L'état de la partie contient désormais `recentEvents`, les 20 derniers événements publics, ajoutés au contrat par ce ticket. L'application annonce ceux dont le `seq` dépasse le dernier annoncé, puis les affiche dans un **journal de partie** visible. Ce journal sert d'alternative textuelle au plateau. Sans ce champ, le client devrait deviner ce qui s'est passé en comparant deux états, ce qui est impossible pour une carte jouée.

### 8.2 Le focus

| Situation | Comportement | Module |
|---|---|---|
| Rendu d'un état reçu du serveur | Le nœud qui a le focus est **conservé** par le diff (même clé), donc le focus ne bouge pas | `diff` / `patch` |
| Le nœud qui avait le focus disparaît | Le focus va au plus proche ancêtre marqué `data-nyx-focus-fallback`, sinon au titre `h1` de la page. Il ne retombe jamais sur `<body>` | `FocusManager` |
| Changement de page | Le focus va au `h1` de la nouvelle page (`tabindex="-1"`), et `document.title` change | `Router` |
| Fenêtre modale | Focus gardé dans la fenêtre ; `Échap` la ferme ; au retour, le focus revient au bouton qui l'a ouverte | `Modal`, par le `<dialog>` natif (S2-10) |
| Grille (le plateau) | Une seule cellule est atteignable avec `Tab` (`tabindex="0"`, les autres à `-1`). Les flèches déplacent le focus, `Début` et `Fin` vont aux bords. C'est le motif *roving tabindex* du guide WAI-ARIA (motif « grid ») | `gridTarget` |

**Livré en S2-09 : `gridTarget`, une fonction plutôt qu'une classe `RovingGrid`.** Elle reçoit des cellules (`id`, `row`, `col`, et `rowSpan`, `colSpan` si besoin), la cellule courante et la touche, puis renvoie l'`id` de la cellule où aller, ou `null`. Les trous sont sautés ; depuis une cellule étendue, on suit la ligne de son milieu. Le composant garde son état et déplace le focus : la fonction se teste sans DOM ([grid.test.js](../../frameworks/nyx-js/tests/a11y/grid.test.js), JS-GRID-01).

## 9. Routeur côté client

```js
const router = new Router({
  routes: [
    { path: '/connexion', view: LoginPage },
    { path: '/items/:id', view: ItemPage, guard: requireSession },   // paramètre nommé
  ],
  notFound: NotFoundPage,
});
```

- **Navigation sans rechargement.**
  - `pushState` change l'adresse ; `popstate` gère les boutons précédent et suivant.
  - Les liens internes (`<a href="/…">`) sont interceptés, sauf avec une touche de modification (`Ctrl+clic` ouvre un nouvel onglet) ou `target="_blank"`.
- **Paramètres** : `:id` est capturé ; les correspondances sont testées dans l'ordre de déclaration.
- **Garde** : une fonction qui renvoie `true`, ou une adresse de redirection. Par exemple, sans session, on renvoie vers `/connexion?retour=/items/42`.
- **Page introuvable** : affichée sans changer l'adresse, avec un titre explicite.
- **Accessibilité** : focus sur le `h1` et nouveau `document.title`. Ce sont les deux signaux qu'un lecteur d'écran utilise pour comprendre que la page a changé.

## 10. Client HTTP et interrogation

| `HttpClient` | Comportement |
|---|---|
| Délai maximal | 8 s par défaut (`AbortController`) |
| Nouveaux essais | Sur coupure réseau, 5xx, 429 et 503 seulement, **jamais** sur les autres 4xx. Attente croissante (0,5 s, 1 s, 2 s, avec une part aléatoire) ou `Retry-After` s'il est fourni ; 3 essais au plus, réglables par client ou par requête (`maxAttempts`, S2-06) |
| Idempotence | Un `POST` n'est réessayé **que** s'il porte une `Idempotency-Key`. La clé (`crypto.randomUUID()`) est créée **une fois par intention** par l'appelant, puis réutilisée telle quelle à chaque essai |
| ETag | Avec `{ cache: 'etag' }`, le client mémorise l'`ETag` d'une adresse, envoie `If-None-Match`, et sur **304** renvoie la donnée déjà connue |
| Jeton | Ajouté par une fonction `getToken()` fournie par l'application (le framework ne sait pas où il est rangé) |
| Erreurs | Toujours une `HttpError` (`status`, `code`, `message`, `details`, `retryAfter`), construite à partir du format d'erreur unique de l'API |

**`Poller` (prévu en S2-06, livré en S2-04 pour le salon ; écarts au [§ 15.6](#156-poller-s2-04-41)).**
- **Pas de chevauchement** : une boucle de `setTimeout` (et non `setInterval`) attend la fin d'une requête avant de programmer la suivante.
- **Fréquence** : elle est fournie par l'application (par exemple 1 s pendant le tour d'un autre joueur, 3 s pendant le sien) et peut changer à tout moment avec `setInterval(ms)`, appliqué dès la requête suivante.
- **Onglet masqué** : pause (`visibilitychange`), puis reprise **immédiate** au retour.
- **Erreur** : l'attente double à chaque échec, jusqu'à 30 s au plus ; elle revient à la normale après un succès.
- **Hors ligne** : pause sur l'événement `offline`, interrogation immédiate sur `online`.
- **Forcer une interrogation** : `now()` lance une requête tout de suite, après un 409 ou à l'échéance du minuteur, par exemple.

Le protocole complet (versions, 304, perte de connexion, action en attente) est décrit dans [synchronisation.md](synchronisation.md) (S0-15).

## 11. `type_checker`

```js
static props = {
  title: T.string,
  count: T.number.optional,
  tags: T.arrayOf(T.string),
  owner: T.shape({ id: T.number, name: T.string }),
  mode: T.oneOf(['view', 'edit']),
  onSave: T.func,
};
// En mode développement : « [nyx] <TaskItem> prop "count" : nombre attendu, reçu "3" (chaîne) »
```

- **Composants** : props vérifiées au montage et à chaque nouvelle valeur.
- **Constructeurs** : `checkArgs(schema, options)` contrôle les options de `HttpClient`, `Poller`, `Router` et `createStore` (exigence « props **et constructeurs** »).
- **En production**, `T` reste importable, mais les vérifications ne font plus rien : aucun coût.
- **« Version 3 » du cours** : le support de cours n'étant pas disponible, cette API a été gardée par décision du 27/12/2026 ; livrée en S1-13 ([§ 15.5](#155-type_checker-s1-13-34)).

## 12. Comment le jeu utilise nyx-js

Cette partie est la seule qui parle du jeu : elle décrit `apps/ludo/web`, et non le framework.

| Élément du jeu | Ce qu'il utilise de nyx-js |
|---|---|
| `main.js` | `configure`, `createStore`, `HttpClient` (avec `getToken`), `Router`, montage de l'application |
| Routes | `/connexion`, `/inscription`, `/salon`, `/parties/:id` (salle d'attente, partie ou fin selon `status`), `/parties/:id/rejeu`, `/profil`, `/joueurs/:id`, `/classement`, `/donnees-personnelles` — garde « session requise » sauf sur les deux premières |
| `api.js` | Une fonction par `operationId` du contrat OpenAPI (`submitAction`, `getGameState`…), au-dessus de `HttpClient` |
| Store | Tranches `session`, `lobby`, `game` (avec le garde-fou de version), `chat`, `ui` |
| Écran de partie | `Poller` sur `/state?since=` ; `gridTarget` pour le plateau ; `announcer` pour les `recentEvents` ; `Countdown` pour le minuteur |
| Aperçu des coups | Un sélecteur mémorisé qui appelle le module de règles JavaScript du jeu, testé avec le même fichier de cas que le PHP (risque R06) |

## 13. Décisions et limites assumées

| Décision | Raison | Limite |
|---|---|---|
| Composants en **classes** seulement, sans « hooks » | Le cycle de vie demandé par le sujet se lit directement dans les méthodes, et c'est plus simple à écrire et à expliquer | Plus verbeux pour les petits composants |
| `diff` **pur**, séparé de `patch` | Testable avec `node --test`, sans navigateur ni bibliothèque | Une liste d'opérations est construite à chaque rendu (négligeable à notre échelle) |
| LIS pour l'ordre des enfants | Le moins de déplacements possible, donc focus et état conservés | Un peu plus complexe que la méthode du « dernier index placé » ; testée avec les exemples du § 5.4 |
| Rendu groupé par **microtâche** | Plusieurs `setState` donnent un seul rendu, sans attendre l'image suivante | — |
| Jeton en `localStorage` | Partagé par les onglets (le joueur n'a pas à se reconnecter dans un deuxième onglet) ; pas envoyé automatiquement comme un cookie, donc pas de CSRF ; expire de toute façon côté serveur (2 h glissantes, 24 h au plus : ADR 003) | Lisible par un script injecté : d'où l'importance de la protection XSS du § 4. Sur un ordinateur partagé, il faut se déconnecter (la déconnexion révoque le jeton) |
| Pas de JSX ni de gabarits | Interdits sans outil de build ; `h()` suffit | Un peu moins lisible que du HTML |

## 14. Vérification

- **Critères du ticket** :
  - document `docs/architecture/nyx-js.md` ;
  - **2 schémas** demandés : le cycle de rendu (§ 3.1) et le flux de données (§ 7.1), plus le cycle de vie d'un composant (§ 6) ;
  - **algorithme de diff par clé** décrit, avec son pseudo-code et des exemples (§ 5).
- **« Relu avec l'ADR vDOM »** : l'ADR n'existe pas encore (S0-16). Cette relecture sera faite en écrivant l'ADR, et l'ADR renverra au § 5.
- **Diagrammes** : les 3 blocs Mermaid sont validés par l'analyseur officiel (`mermaid.parse`).
- **Règle d'or** : les exemples de **code** des § 4 à § 11 sont génériques (liste de tâches, compte à rebours, `/api/items`), et aucun nom d'API du framework ne parle du jeu. Le jeu n'est cité dans le texte que pour illustrer un besoin (plateau au clavier, état reçu chaque seconde). Son usage réel du framework est décrit au § 12.

## 15. Écarts entre la conception et le code

> Ajoutée en S1-09, sur le modèle de [nyx-php.md § 10](nyx-php.md#10-écarts-entre-la-conception-et-le-code) : chaque ticket du framework y note ce que le code a changé par rapport à ce document.

### 15.1 DOM virtuel (S1-09, #30)

| Conception (§ 4 et § 5) | Code livré | Raison |
|---|---|---|
| `h(type, props, ...enfants)` | Identique. Sans props, le deuxième argument peut déjà être un enfant : `h('p', 'Texte')`. Les nœuds portent une marque (symbole) | La marque distingue un enfant d'un objet de props : `h('input', { type: 'checkbox' })` ressemble sinon à un nœud |
| `{ type: MaClasse, … }` : composant | **Pas encore** : `h()` n'accepte que des noms d'éléments. Les composants arrivent avec S1-10 | Un ticket, une brique |
| `configure({ dev })` | `configure({ dev, warn })` : `warn` remplace la sortie des avertissements | Les tests capturent les avertissements sans toucher à `console` |
| `innerHTML` et `outerHTML` refusées | + `onclick` (et toute prop `on` + minuscule), gestionnaire ou `ref` qui n'est pas une fonction, URL `javascript:` dans `href`, `src`, `action`, `formaction`, enfant qui n'est ni texte, ni nœud, ni tableau | Ce sont les autres portes d'entrée d'un script (risque R09). Une URL `java\tscript:` ou `JavaScript:` est reconnue : le navigateur ignore espaces et majuscules dans le schéma |
| `style` : propriétés personnalisées | Identique, appliqué par `element.style.setProperty`. Toute autre clé est refusée | La CSP (`style-src 'self'`) bloque l'attribut `style` écrit en texte, pas l'objet `element.style` ([docker.md § 4](docker.md)) |
| Opération `props` : `{ set, remove }` | `{ set, remove, style, ref }`. `value`, `checked`, `selected` et `disabled` sont **toujours** rappelés ; `patch` ne les écrit que s'ils diffèrent du DOM | L'utilisateur a pu modifier le champ depuis le dernier rendu : l'arbre virtuel fait foi |
| `diff` ne touche pas au DOM | Identique. Il reporte seulement la référence au nœud réel (`el`) sur le nouvel arbre ; l'ancien n'est pas modifié | Les opérations désignent les nœuds par référence (§ 5.1) |
| Clés en double : avertissement | + le second enfant de même clé est **créé** : un nœud réel n'est jamais partagé | Sans cela, un même élément serait déplacé deux fois |
| — | `render(nœud, conteneur)` garde l'arbre rendu de chaque conteneur ; `render(null, conteneur)` le retire. `mount` et `patch` sont aussi exportés | Point d'entrée simple, en attendant le montage de l'application (S1-10) |
| — | Éléments sous `<svg>` créés avec `createElementNS` | Les icônes de nyx-sass sont en SVG ; un `<svg>` créé par `createElement` ne s'affiche pas |
| Tests : « le DOM n'est pas testé automatiquement » (ADR 008) | **Faux DOM de test** pour `node --test`, et **page de test** dans un vrai navigateur | Les critères du ticket portent sur le DOM réel (MutationObserver, recréation, `innerHTML`). ADR 008 mis à jour |

**Règles de fonctionnement retenues** (déduites, à valider) :
- **Production indulgente, développement strict** : une prop refusée lève une erreur en développement ; en production, elle est retirée sans bruit et le reste de la vue s'affiche.
- **Champs contrôlés** : la valeur affichée d'un champ suit toujours l'arbre virtuel. Le composant doit donc remettre la saisie dans son état (S1-10).
- **Enfants sans clé** comparés par position parmi les enfants affichés. Un élément conditionnel (`cond && h(...)`) décale les suivants : lui donner une clé pour garder leurs nœuds.
- **`ref`** appelées à la fin de `patch`, une fois le DOM à jour : d'abord l'ancienne avec `null`, puis la nouvelle avec l'élément.
- **Un nœud virtuel ne sert qu'à un endroit à la fois** : `diff` y range la référence de son nœud réel.
- **Événements** : `onClick` → `click`, `onKeyDown` → `keydown` (nom en minuscules). `onDoubleClick` ne donne donc pas `dblclick` : utiliser `onDblclick`.

**Commande des tests.** Node 22 refuse un dossier comme argument de `node --test`. La commande devient `node --test "frameworks/nyx-js/tests/**/*.test.js"` (CLAUDE.md § 9, ADR 008).

**Cas de test livrés (S1-09).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| JS-VDOM-01 | `h()` : type, props, clé, enfants aplatis, texte ; types invalides refusés ; props dangereuses refusées en développement et retirées en production ; **clés en double et listes sans clé signalées** | `tests/vdom/h.test.js` |
| JS-VDOM-02 | **Critère « listes avec key réordonnées sans recréation »** : exemples du § 5.4 (insertion, dernier en tête = 1 `move`, suppression), inversion, mélange, nœuds réels conservés, clé en double, plus longue sous-suite croissante | `tests/vdom/diff.test.js` |
| JS-VDOM-03 | `diff` ne produit une opération que pour ce qui change : arbre identique = 0 opération, texte, attributs, gestionnaire, style, champs, `ref`, racine remplacée ; `diff` s'exécute sans `document` | `tests/vdom/diff.test.js` |
| JS-VDOM-04 | **Critère « seuls les nœuds modifiés sont touchés »**, mutations consignées par le faux DOM : un texte = 1 mutation ; dernier en tête = mêmes éléments, 1 déplacement ; attributs ; un écouteur par type ; champs ; `ref` ; SVG ; un arbre par conteneur | `tests/vdom/patch.test.js` |
| JS-VDOM-05 | **Critère « aucun innerHTML avec données »** : texte hostile = nœud texte, en création et en mise à jour ; valeur d'attribut hostile ; props dangereuses ignorées sans toucher `innerHTML` (le faux DOM lève une erreur s'il est écrit) ; style par `element.style`, jamais l'attribut | `tests/vdom/patch.test.js` |

**Page de test** ([tests/browser/vdom.html](../../frameworks/nyx-js/tests/browser/vdom.html)) : 6 vérifications avec un vrai `MutationObserver` :
- texte modifié = 1 mutation ;
- dernier passé en tête : **mêmes éléments, focus conservé** ;
- gestionnaire remplacé sans mutation ;
- texte hostile (`<img onerror>`, `<script>`) affiché tel quel, sans exécution ;
- style appliqué malgré la CSP ;
- présence de la CSP elle-même.

`innerHTML` et `outerHTML` sont piégés pendant les vérifications. Sans script en ligne, la page fonctionne sous la CSP de nginx.

Résultat : **47 tests Node réussis**, et 6 sur 6 dans Chrome sans interface, servi avec l'en-tête CSP de nginx. Les tests ont été écrits avant le code ; ils échouaient d'abord parce que les modules manquaient.

Contre-épreuve : dix défauts introduits l'un après l'autre, puis retirés. Tous sont détectés.

| Défaut introduit | Échecs signalés |
|---|---|
| Sans plus longue sous-suite (tout déplacer) | 18 |
| Clés ignorées (position seule) | 9 |
| Texte inséré par `innerHTML` | 11 |
| Attributs réécrits à chaque rendu | 6 |
| Écouteur retiré et remis à chaque rendu | 1 |
| Style par l'attribut `style` | 1 |
| URL `JavaScript:` en majuscules acceptée | 1 |
| Valeur d'un champ comparée à l'ancien arbre seulement | 2 |
| `ref` non rappelée au retrait | 1 |
| Clé en double : nœud réel partagé | 1 |

La sonde CSP de la page a aussi sa contre-épreuve : servie avec `'unsafe-inline'`, la page affiche 5 sur 6 et désigne la CSP absente.

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :
- nginx sert les 7 modules de `frameworks/nyx-js/src/` en `application/javascript`, avec l'en-tête CSP, au contenu identique au dépôt ;
- les fichiers de test ne sont pas servis (`.js` : 404 ; `.html` : repli vers la page de l'application) ;
- 47 tests Node réussis ; script de vérification : aucun échec ; journal : 0 erreur.

Projet supprimé ensuite.

### 15.2 Composants et store (S1-10, #31)

| Conception (§ 3, § 6 et § 7) | Code livré | Raison |
|---|---|---|
| `setState(partiel)` puis rendu groupé | Identique. L'état est **fusionné tout de suite** ; seul le rendu attend la microtâche | `setState({ n: this.state.n + 1 })` deux fois de suite donne bien + 2, sans fonction de mise à jour |
| `static props` vérifiées par le `type_checker` | **Pas encore** : le `type_checker` arrive avec S1-13 | Un ticket, une brique |
| `shouldUpdate(nextProps, nextState)` | Appelée seulement quand le **parent** redessine. Un `setState` en attente n'est jamais perdu : le composant reste marqué et l'ordonnanceur le dessine dans la même salve | Après `setState`, comparer l'état à lui-même n'aurait pas de sens |
| `this.connect(store, sélecteur)` | Renvoie une fonction qui lit la dernière valeur sélectionnée, par exemple `this.count = this.connect(store, (s) => s.count)` dans le constructeur, puis `this.count()` dans `render()` | Le composant ne relit pas tout le store à chaque rendu |
| `this.request(promesse)` : suivi `loading` / `error` et annulation | `this.request((signal) => …)` : passe un `AbortSignal`, déclenché au démontage. Le suivi du chargement passe par `asyncAction` | Le client HTTP (S1-12) recevra ce signal. Un seul schéma de chargement, celui du store |
| Démontage : `onUnmount()` puis nettoyage | Identique, du parent vers l'enfant. Une erreur dans `onUnmount` est signalée (`configure({ onError })`) et le nettoyage a lieu quand même. Une ressource demandée après le démontage n'est jamais lancée | Critère « aucun minuteur actif après démontage » |
| `dispatch(thunk)` avec `{ dispatch, getState, http }` | `createStore(reducer, état, contexte)` : le contexte est fusionné dans l'objet passé à l'action | Le client HTTP sera injecté en S1-12, sans que le store le connaisse |
| Schéma `{ status, data, error }` | `asyncAction(type, travail)` et `asyncReducer(type)` : `{ status, data, error, requestId }`, actions `type/pending`, `type/success`, `type/error` | Le numéro de requête écarte la réponse lente d'une requête dépassée. C'est la même idée que la version qui ne recule jamais (§ 7.1, règle 2) |
| Immutabilité (§ 7.1, règle 3) | En mode développement, l'état est **gelé en profondeur** : une modification directe lève une erreur | Une modification en place casserait le test `Object.is` des abonnés |
| — | `combineReducers({ tranche: reducer })` | Les tranches `session`, `lobby`, `game`… du § 12 |
| — | `render()` qui renvoie `null` affiche un nœud texte vide, remplacé quand le contenu apparaît | Rendu conditionnel d'un composant entier |
| `diff` pur | `diff` ne touche toujours pas au DOM. Pour un composant conservé, il lui passe ses nouvelles props et appelle son `render()` ; l'opération `updated` fait appeler `onUpdate` par `patch`, une fois le DOM à jour | `render()` est sans effet de bord (§ 3.2) |

**Règles de fonctionnement retenues** (déduites, à valider) :
- **`onMount`** est appelé une fois le nœud **inséré dans le document**, enfants avant parents ; `onUpdate` après la mise à jour du DOM.
- **Erreurs** sans appelant (rendu groupé, abonné du store, `onUnmount`) : signalées par `configure({ onError })` (par défaut `console.error`). Elles n'arrêtent ni les autres rendus, ni les autres abonnés, ni le nettoyage.
- **`setState` après le démontage** : ignoré, avec un avertissement en mode développement.
- **Abonnés du store** prévenus seulement si l'état change (`Object.is`) ; un abonné retiré pendant une notification n'est plus appelé ; `dispatch` pendant un reducer est refusé.
- **Action asynchrone** : la promesse renvoyée par `dispatch` n'est jamais rejetée (`{ ok, data }` ou `{ ok, error }`). Pendant le chargement et après une erreur, les données précédentes restent dans l'état.

**Cas de test livrés (S1-10).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| JS-COMP-01 | Montage (`onMount` après insertion, enfants avant parents, `props.children`), instance conservée avec son état quand le parent redessine, classe changée = démontage puis montage, `onUpdate(prevProps)`, `shouldUpdate`, liste de composants à clés réordonnée sans recréation, `render()` qui renvoie `null`, type invalide refusé | `tests/component/component.test.js` |
| JS-COMP-02 | **Critère « plusieurs setState → un seul rendu »** : état fusionné tout de suite, un rendu après la microtâche, `prevState` du rendu précédent, parent et enfant dessinés une fois chacun (parent d'abord), `setState` dans `onMount`, `setState` après démontage, erreur de rendu isolée | `tests/component/component.test.js` |
| JS-COMP-03 | **Critère « aucun minuteur actif après démontage »** (faux minuteurs qui comptent les minuteurs actifs) : `every`, `after`, `listen`, `connect` et `request` libérés ; démontage par `render(null)` et par remplacement d'un parent ; erreur dans `onUnmount` ; ressource demandée après démontage ; annulation anticipée | `tests/component/component.test.js` |
| JS-COMP-04 | **Critère « actions async avec états pending/success/error »** : `idle` → `loading` → `success` ou `error`, données gardées, réponse périmée ignorée ; store (abonnés, désabonnement en cours de notification, erreurs d'abonné, actions invalides, `dispatch` dans un reducer, gel en développement, `combineReducers`, contexte) ; `connect` ne redessine que si la valeur sélectionnée change | `tests/store/store.test.js` |

**Page de test** : deux vérifications ajoutées dans Chrome, avec les vrais `queueMicrotask` et `setInterval` :
- deux `setState` donnent un seul rendu, après la microtâche ;
- un `setInterval` réel s'arrête au démontage.

Avec un défaut introduit (ressources non libérées), la page affiche 7 sur 8 : « 7 puis 12 tic(s) ».

Résultat : **75 tests Node réussis** (47 + 28), et **8 vérifications sur 8** dans Chrome, servi avec l'en-tête CSP de nginx. Les tests ont été écrits avant le code ; ils échouaient d'abord parce que `Component` manquait.

Contre-épreuve : douze défauts introduits l'un après l'autre, puis retirés.

| Défaut introduit | Échecs signalés |
|---|---|
| `setState` qui rend tout de suite (sans regroupement) | 6 |
| File de rendu non triée par profondeur | 1 |
| Ressources non libérées au démontage | 3 |
| Composant retiré sans démontage | 7 |
| Erreur de `onUnmount` qui interrompt le nettoyage | 1 |
| Réponse périmée acceptée | 1 |
| Abonnés prévenus même sans changement | 1 |
| `connect` qui redessine à chaque action | 1 |
| État non gelé en développement | 1 |
| `setState` accepté après démontage | 1 |
| `onMount` appelé avant l'insertion dans le DOM | 1 |
| `shouldUpdate` qui ignore un `setState` en attente | **0** |

Le dernier défaut est **équivalent** : le composant ignoré reste marqué, et l'ordonnanceur le dessine dans la même salve. La garde correspondante était donc inutile : elle a été retirée du code.

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :
- nginx sert les nouveaux modules (`component/`, `store/`) en `application/javascript`, au contenu identique au dépôt ;
- 75 tests Node réussis ; journal : 0 erreur.

Le script de vérification a d'abord signalé un échec, parce qu'il avait été lancé 5 s après le démarrage : n8n était encore « starting ». Relancé après 20 s : aucun échec. Projet supprimé ensuite.

### 15.3 Routeur (S1-11, #32)

| Conception (§ 8.2 et § 9) | Code livré | Raison |
|---|---|---|
| `new Router({ routes, notFound })` | En plus : `appName`, `notFoundTitle` et `window` (injectable). `start(conteneur)` affiche la page de l'adresse courante et branche les écouteurs ; `stop()` les retire et vide le conteneur | Les tests Node passent une fausse fenêtre (`tests/support/fake-browser.js`) : aucun navigateur n'est nécessaire |
| Route `{ path, view, guard }` | En plus : `title`, en texte ou en fonction de la correspondance (`(m) => \`Élément ${m.params.id}\``) | Le titre du document est l'un des deux signaux de changement de page (§ 8.2) |
| Paramètres `:id` | Décodés (`%20` → espace) ; segment vide refusé ; encodage invalide = pas de correspondance, donc page introuvable ; barre finale ignorée. La chaîne de requête est lue par `parseQuery` (une clé répétée garde sa dernière valeur) | Une adresse mal formée ne doit pas faire planter l'application |
| Liens interceptés sauf `Ctrl+clic` et `target="_blank"` | Laissés aussi au navigateur : autre bouton que le principal, `download`, `rel="external"`, autre origine (`mailto:` compris), clic déjà annulé, et **ancre de la page courante** (`#contenu`) | Le lien d'évitement « Aller au contenu » doit continuer de fonctionner |
| Garde : `true` ou adresse | Gardes **synchrones**. La redirection **remplace** l'entrée (`replaceState`) : la page gardée ne laisse aucune trace dans l'historique. Au-delà de 10 redirections enchaînées : erreur « redirections en boucle » | « Précédent » ne doit pas ramener vers une page qui renvoie aussitôt ailleurs. La session est déjà dans le store au moment de la garde |
| Page introuvable, adresse inchangée | Vue par défaut (`main`, `h1` « Page introuvable », un paragraphe), remplaçable par `notFound` ; titre « Page introuvable – application » ; `router.current.route` vaut `null` | L'utilisateur voit l'adresse qu'il a saisie et peut la corriger |
| Focus sur le `h1` après navigation | `focusHeading(conteneur)` : premier `h1`, rendu focalisable par `tabindex="-1"` (hors de l'ordre de tabulation) ; sans `h1`, le conteneur. **Pas de déplacement au premier affichage** | Au chargement, le lecteur d'écran lit déjà la page depuis le début |
| — | Vue identifiée par le **chemin de la route** : même route avec un autre paramètre = instance conservée (`onUpdate`) ; autre route, même avec la même vue = vue recréée | `/items/1` → `/items/2` garde l'état d'affichage ; deux routes distinctes repartent d'un état neuf |
| — | Défilement remis en haut à chaque `navigate()`, pas sur précédent et suivant | Au retour, le navigateur restaure lui-même la position |

**Règles de fonctionnement retenues** (déduites, à valider) :
- **pas de focus au premier affichage**, seulement après une navigation (lien, `navigate()`, précédent, suivant) ;
- **gardes synchrones**, redirection par **remplacement** de l'entrée d'historique ;
- **page introuvable sans changer l'adresse** ;
- **ancres de la page courante laissées au navigateur** ;
- **défilement en haut** à chaque `navigate()`, pas sur précédent ;
- **titre** « titre de la route – nom de l'application », ou le titre seul sans nom d'application.

**Cas de test livrés (S1-11).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| JS-ROUT-01 | `matchPath` (paramètres décodés, barre finale, encodage invalide, racine), `parseQuery`, `linkTarget` (ancêtre `<a>` le plus proche, touches de modification, bouton, `target`, `download`, `rel="external"`, autre origine, ancre de la page, adresse relative) | `tests/router/match.test.js` |
| JS-ROUT-02 | Affichage au démarrage, `navigate`, précédent et suivant, `replace`, même adresse sans nouvelle entrée, clic intercepté, `Ctrl+clic` laissé au navigateur, page introuvable (par défaut et fournie), instance conservée ou recréée, `stop()` | `tests/router/router.test.js` |
| JS-ROUT-03 | Garde sans session : redirection vers `/connexion?retour=…` par remplacement ; garde au démarrage ; garde qui reçoit la correspondance ; précédent vers une page gardée après déconnexion ; boucle de redirections | `tests/router/router.test.js` |
| JS-ROUT-04 | Focus sur le `h1` (`tabindex="-1"`) et nouveau titre après navigation, précédent et suivant ; pas de focus au premier affichage ; vue sans `h1` ; titre sans nom d'application | `tests/router/router.test.js` |

**Page de test** : deux vérifications ajoutées dans Chrome, avec la vraie History API :
- un clic sur un lien ajoute une entrée sans recharger la page, donne le focus au `h1` et change le titre ;
- précédent réaffiche la vue de départ et lui donne le focus.

Avec un défaut introduit (focus jamais déplacé), la page affiche 8 sur 10, focus resté « sur button ».

Résultat : **103 tests Node réussis** (75 + 28), et **10 vérifications sur 10** dans Chrome, servi avec l'en-tête CSP de nginx. Les tests ont été écrits avant le code ; ils échouaient d'abord parce que `links.js` et `Router` manquaient.

Contre-épreuve : dix-sept défauts introduits l'un après l'autre, puis retirés.

| Défaut introduit | Échecs signalés |
|---|---|
| Barre finale non ignorée | 1 |
| Encodage invalide accepté | 1 |
| Clic avec `Ctrl` intercepté | 2 |
| Lien vers une autre origine intercepté | 1 |
| Ancre de la page courante interceptée | 1 |
| `target="_blank"` intercepté | 1 |
| Redirection de garde par `pushState` | 1 |
| Pas de limite aux redirections | test arrêté (boucle infinie) |
| Focus déplacé au premier affichage | 1 |
| Pas de focus après précédent | 1 |
| Vue non identifiée par sa route | **0**, puis 1 |
| Même adresse empilée deux fois | 1 |
| Défilement non remis en haut | 1 |
| `stop()` qui laisse l'écouteur de clic | 1 |
| Titre sans nom d'application | 4 |
| `h1` sans `tabindex` | 2 |
| Focus toujours sur le conteneur | 2 |

Le défaut « vue non identifiée par sa route » n'était pas détecté : aucun test n'avait deux routes avec la même vue. Ce test a été ajouté (deux routes, même vue : la vue est recréée).

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :
- nginx sert les nouveaux modules (`router/`, `a11y/`) en `application/javascript` ;
- une adresse profonde (`/salon/abc?x=1`) renvoie la page de l'application (200, `text/html`) : indispensable pour qu'un lien partagé ou un rechargement fonctionne avec la History API ;
- script de vérification sans échec (lancé 25 s après le démarrage) ; journal : 0 erreur. Projet supprimé ensuite.

### 15.4 Client HTTP (S1-12, #33)

| Conception (§ 7.3 et § 10) | Code livré | Raison |
|---|---|---|
| `HttpClient` | `new HttpClient({ baseUrl, timeout, maxAttempts, baseDelay, maxDelay, getToken, fetch, random })` ; `get`, `delete`, `post`, `put`, `patch`, `request`. Rend le corps JSON (`null` s'il est vide) ou rejette une `HttpError` | `fetch` et `random` injectables : les tests rejouent des scénarios exacts, sans réseau ni hasard |
| Délai maximal 8 s | Délai **par essai**, lecture du corps comprise. Un essai qui dépasse le délai est réessayé comme une coupure (requêtes idempotentes) ; au dernier essai : `TIMEOUT` | Une coupure se manifeste souvent par un silence. Pour une action, c'est l'issue « inconnue » de synchronisation.md § 7.4 : on réessaie avec la même clé |
| Nouveaux essais : réseau, 5xx, 429, 503 ; 3 au plus | Identique. Attente : moitié fixe, moitié aléatoire, de 0,25 à 0,5 s puis de 0,5 à 1 s ; `Retry-After` (secondes ou date) prioritaire, plafonné à 30 s | La part aléatoire évite que tous les clients reviennent à la même milliseconde après une panne |
| Un `POST` réessayé seulement avec une `Idempotency-Key` | Identique, et de même pour `PATCH`. La clé est **fournie par l'application** (`idempotencyKey`), créée par `createIdempotencyKey()` une fois par intention. Le client ne l'invente jamais | Une clé inventée à chaque appel ne protégerait rien : « Réessayer » après un échec complet doit renvoyer la même clé (synchronisation.md § 7.4) |
| Erreurs : toujours une `HttpError` | Identique. `details` vaut `{}` quand l'API n'en envoie pas (cas réel : `ROUTE_NOT_FOUND`). Codes propres au client : `NETWORK_ERROR`, `TIMEOUT`, `ABORTED` (`status` 0), `INVALID_RESPONSE`, `HTTP_<statut>` | L'appelant ne traite qu'un seul type d'erreur |
| Jeton par `getToken()` | Lu **à chaque essai** ; seuls les chemins de l'API (`'/…'`) sont acceptés, toute adresse absolue est refusée | Le jeton ne part jamais vers un autre site |
| ETag avec `{ cache: 'etag' }` | Identique ; sur `304`, le client renvoie **le même objet** qu'avant | La référence ne change pas : le test `Object.is` du store ne déclenche aucun rendu |
| États de chargement exposés | Par `asyncAction` et `asyncReducer` (S1-10), le client étant injecté par le contexte du store : `createStore(reducer, état, { http })`. Pas de compteur de chargement dans le client | Un seul schéma de chargement (§ 15.2) |
| — | Annulation par un `AbortSignal` : pendant la requête comme pendant l'attente entre deux essais ; `ABORTED` n'est jamais réessayé | `this.request((signal) => http.get('/…', { signal }))` : le démontage annule la requête |

**Règles de fonctionnement retenues** (déduites, à valider) :
- **délai par essai**, et délai dépassé réessayé pour les requêtes idempotentes ;
- **`POST` et `PATCH` réessayés seulement avec une clé fournie par l'application** ; le client n'en crée pas tout seul ;
- **attente** moitié fixe, moitié aléatoire ; `Retry-After` plafonné à 30 s ;
- **chemins de l'API seulement**, aucune adresse absolue ;
- **sur `304`, le même objet** est renvoyé ;
- **pas d'état de chargement dans le client** : il passe par le store.

**Limite connue** : le vrai `fetch` signale une coupure par une `TypeError`, comme une erreur de programmation. Le client ne peut pas les distinguer : les deux deviennent `NETWORK_ERROR`. La page de test le montre (contre-épreuve ci-dessous).

**Cas de test livrés (S1-12).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| JS-HTTP-01 | Adresse préfixée, en-têtes (`Accept`, `Content-Type`), corps JSON, `204` ; jeton lu à chaque essai ; adresses absolues refusées ; `HttpError` depuis le format unique (avec et sans `details`), `HTTP_404`, `INVALID_RESPONSE` ; `ETag` et `304` | `tests/http/http.test.js` |
| JS-HTTP-02 | **Critère « délai dépassé → TIMEOUT »** (8 s par défaut, délai propre à une requête, lecture du corps comprise) ; annulation pendant la requête (`GET` et `POST`), pendant l'attente, signal déjà déclenché, sans minuteur restant ; `NETWORK_ERROR` | `tests/http/http.test.js` |
| JS-HTTP-03 | **Critère « 3 tentatives max, uniquement pour les requêtes idempotentes »** : attentes mesurées sur un faux temps, `4xx` jamais réessayées, `429` et `Retry-After`, `POST` sans clé jamais réessayé, même clé à chaque essai, `PUT` et `DELETE` réessayés, `PATCH` non, `maxAttempts`, `createIdempotencyKey` | `tests/http/http.test.js` |
| JS-HTTP-04 | **Critère « états loading/error accessibles »** : `loading` pendant les essais, puis `success`, ou `error` avec l'`HttpError` (code, statut, détails) et les données précédentes gardées | `tests/http/http.test.js` |

**Page de test** : trois vérifications ajoutées dans Chrome, avec le vrai `fetch` sous la CSP (`connect-src 'self'`) :
- une réponse JSON est lue ;
- un `404` devient une `HttpError` ;
- un vrai `AbortController` annule la requête (`ABORTED`).

Avec un défaut introduit (`fetch` gardé sans son `window`, donc appelé avec le mauvais `this`), la page affiche 11 sur 13 (« NETWORK_ERROR »), alors que les tests Node restent verts : le faux `fetch` ne peut pas voir ce défaut.

Résultat : **135 tests Node réussis** (103 + 32), et **13 vérifications sur 13** dans Chrome. Les tests ont été écrits avant le code ; ils échouaient d'abord parce que `HttpClient` manquait.

Contre-épreuve : vingt défauts introduits l'un après l'autre, puis retirés.

| Défaut introduit | Échecs signalés |
|---|---|
| `POST` sans clé réessayé | 5 |
| Erreurs `4xx` réessayées | 3 |
| `429` non réessayé | 1 |
| Délai dépassé non réessayé | 1 |
| Un essai de trop | 5 |
| `Retry-After` ignoré | 2 |
| Attente constante (sans croissance) | 3 |
| Sans part aléatoire | 2 |
| Délai qui ne couvre pas la lecture du corps | 1 |
| Délai dépassé vu comme une coupure réseau | 4 |
| Annulation vue comme une coupure réseau | **0**, puis 2 |
| Annulation ignorée pendant l'attente | **0**, puis 1 |
| Minuteur du délai non arrêté | 2 |
| Jeton lu une seule fois | 1 |
| Adresse absolue acceptée | **0**, puis 1 |
| Format unique d'erreur ignoré | 3 |
| `If-None-Match` jamais envoyé | 1 |
| `304` qui renvoie `null` | 1 |
| Corps illisible accepté | 1 |
| Clé d'idempotence non envoyée | 1 |

Les trois défauts d'abord manqués révélaient de vrais trous :
- l'annulation n'était testée que sur un `GET`, que la vérification faite avant l'essai suivant rattrapait ; un test sur un `POST` a été ajouté ;
- le test d'annulation pendant l'attente ne vérifiait pas que le rejet était immédiat ;
- le test des adresses absolues attendait une promesse qui, sous les faux minuteurs, ne se terminait jamais. Le lanceur classait ce test « annulé », pas « en échec », et le script de contre-épreuve ne comptait pas ces cas. Les deux ont été corrigés.

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :
- nginx sert les nouveaux modules (`http/`) en `application/javascript` ;
- la vraie API répond à une adresse inconnue par `{"error":{"code":"ROUTE_NOT_FOUND","message":…}}`, sans `details` : un test reprend cette forme ;
- script de vérification sans échec (lancé 25 s après le démarrage) ; journal : 0 erreur. Projet supprimé ensuite.

### 15.5 `type_checker` (S1-13, #34)

**Format « version 3 » du cours.** Le support de cours n'est pas disponible. Le 27/12/2026, le titulaire du dépôt a décidé de garder l'API proposée au § 11 ([decisions.md](../pilotage/decisions.md)). La conformité au format exact du cours n'a donc pas pu être vérifiée.

| Conception (§ 6 et § 11) | Code livré | Raison |
|---|---|---|
| `T.string`, `T.number.optional`, `T.arrayOf`, `T.shape`, `T.oneOf`, `T.func` | Identique, plus `T.integer`, `T.boolean`, `T.object`, `T.array`, `T.any`, `T.oneOfType`, `T.instanceOf` et `T.custom(nom, test)` | Liste du ticket (`custom`), et besoins des constructeurs : `title` en texte **ou** en fonction, nombre de tentatives entier |
| Message « `[nyx] <TaskItem> prop "count" : nombre attendu, reçu "3" (chaîne)` » | Identique. Chemin complet pour les valeurs imbriquées (`owner.id`, `rows[1].cells[0]`) ; toutes les erreurs dans **une seule** `TypeError`, cinq lignes au plus (« … et N autre(s) ») ; chaîne reçue tronquée à 30 caractères | Corriger toutes les props d'un coup, sans noyer la console pour un tableau entier faux |
| Props vérifiées au montage et à chaque nouvelle valeur | Identique : avant la création de l'instance, et quand le parent redessine. Les props **non déclarées** sont admises (`children`, attributs transmis) | Un composant n'a pas à déclarer `children` |
| `checkArgs(schema, options)` | `checkArgs(nom, schéma, options)`, appelé par `HttpClient`, `Router` (routes vérifiées en profondeur) et `createStore` (`reducer`, contexte). Une option **inconnue** est signalée | `new HttpClient({ timout: 500 })` serait sinon ignoré sans bruit. Le `Poller` (S2-06) l'utilisera aussi |
| En production, aucun coût | Identique : `checkProps` et `checkArgs` s'arrêtent à la première ligne ; une règle `T.custom` n'est même pas appelée | `configure({ dev: false })` est le réglage par défaut |
| — | Erreur levée (`TypeError`), pas un simple avertissement | Critère « erreur claire » : une prop fausse doit arrêter le développeur, pas défiler dans la console |

**Règles de fonctionnement retenues** (déduites, à valider) :
- **`.optional`** admet `undefined` **et** `null` ;
- **props non déclarées admises**, mais **options inconnues signalées** ;
- **`T.shape`** admet des clés en plus de celles listées ;
- **`T.object`** : tout objet non nul qui n'est pas un tableau, instances comprises (`window`, `Date`) ;
- **`T.number`** refuse `NaN` et `Infinity` ; **`T.oneOf`** compare strictement (`'1'` n'est pas `1`) ;
- **erreur levée** en développement, cinq lignes au plus par message.

**Cas de test livrés (S1-13).**

| Cas | Ce qui est prouvé | Fichier |
|---|---|---|
| JS-TYPE-01 | Types de base, `NaN` et `Infinity`, valeur requise et `.optional`, `arrayOf` et `shape` avec chemin complet, imbrication, `oneOf` strict, `oneOfType`, `instanceOf`, `custom`, plusieurs erreurs (cinq au plus), description de la valeur reçue, schémas invalides refusés | `tests/types/types.test.js` |
| JS-TYPE-02 | **Critère « erreur claire indiquant le composant et la prop »** : au montage et à la mise à jour par le parent ; `children` non déclaré admis ; composant sans schéma ; **critère « désactivable en production »** (règle jamais appelée) | `tests/types/types.test.js` |
| JS-TYPE-03 | `checkArgs` (option fautive, absente, inconnue, options qui ne sont pas un objet) ; `HttpClient`, `Router` (routes en profondeur), `createStore` ; rien en production | `tests/types/types.test.js` |

**Page de test** : deux vérifications ajoutées dans Chrome, en mode développement :
- le `Router` accepte la vraie `window`, et `HttpClient` le vrai `fetch` ;
- des props fautives sont refusées avec le nom du composant et de la prop.

Avec un défaut introduit (option `window` qui exige un objet littéral), la page affiche 14 sur 15, « reçu une instance de Window », alors que les tests Node restent verts : la fausse fenêtre des tests est un objet littéral. Un premier essai avec `T.object` n'a rien détecté, et c'était normal : `T.object` admet les instances.

Résultat : **156 tests Node réussis** (135 + 21), et **15 vérifications sur 15** dans Chrome. Les tests ont été écrits avant le code ; ils échouaient d'abord parce que `T` manquait.

Contre-épreuve : vingt défauts introduits l'un après l'autre, puis retirés.

| Défaut introduit | Échecs signalés |
|---|---|
| Vérification aussi en production | 1 |
| Props non vérifiées au montage | 1 |
| Props non vérifiées à la mise à jour | 1 |
| `NaN` accepté comme nombre | 1 |
| `null` accepté comme objet | 1 |
| `.optional` sans effet | 8 |
| Valeur requise absente acceptée | 5 |
| Éléments d'un tableau non vérifiés | 4 |
| Chemin des clés d'une forme perdu | 3 |
| `oneOf` comparé avec `==` | **0**, puis 1 |
| `oneOfType` qui exige tous les types | 2 |
| Options inconnues acceptées | 2 |
| Seule la première erreur signalée | 2 |
| Pas de limite au nombre d'erreurs | 1 |
| Chaîne longue non tronquée | 1 |
| Nom du composant absent du message | 13 |
| Schéma invalide ignoré | 1 |
| `HttpClient` non vérifié | 1 |
| `Router` non vérifié | 1 |
| `createStore` non vérifié | 1 |

Le défaut `==` n'était pas détecté : aucun test ne comparait `'1'` à `1`. Ce cas a été ajouté.

**Vérifié sur un clone neuf** (`APP_DEBUG=0`) :
- nginx sert le nouveau module (`types/`) en `application/javascript`, au contenu identique au dépôt ;
- script de vérification sans échec (lancé 25 s après le démarrage) ; journal : 0 erreur. Projet supprimé ensuite.

### 15.6 `Poller` (S2-04, #41)

Prévu en S2-06 (#43), livré avec le salon, qui en a besoin le premier.

**Complété en S2-06** (le rythme propre au jeu est dans l'application, pas ici) :
- une erreur qui porte `retryAfter` (en secondes, comme `HttpError`) allonge l'attente suivante, sans dépasser `maxBackoff` ; elle ne vaut que pour cet échec ;
- `HttpClient` accepte `maxAttempts` **par requête**. Avec un `Poller`, passer `maxAttempts: 1` : sinon deux mécanismes d'essais se superposent.

| Conception (§ 10 et synchronisation.md § 7) | Code livré | Raison |
|---|---|---|
| `new Poller({ task, interval })`, `setInterval(ms)`, `now()`, pause onglet masqué, attente croissante plafonnée à 30 s, pause hors ligne | Identique. `maxBackoff` (30 000 ms par défaut), `onError`, `document`, `window` et `random` en options | Tout est injectable : les tests tournent sous Node avec une horloge factice, sans navigateur |
| La tâche fait la requête | La tâche reçoit un `AbortSignal` ; `stop()` l'interrompt, et cette annulation n'est **pas** une erreur | Au démontage d'un écran, la réponse d'une requête abandonnée ne doit rien afficher ni déclencher d'attente |
| `now()` : interroger tout de suite | Si une requête est en cours, l'interrogation part **juste après** elle | Jamais deux requêtes en même temps |
| ±20 % d'aléa sur l'attente | Appliqué **après** le plafond : 24 à 36 s au plafond | Sans cela, tous les clients au plafond reviendraient ensemble toutes les 30 s |
| Bandeau « Connexion perdue, nouvelle tentative dans 8 s » | Le `Poller` ne gère pas d'affichage : il appelle `onError`. Le salon compte les échecs (bandeau au 2ᵉ, ou sur `offline`) et n'affiche **pas** le compte à rebours | Le framework ne sait rien de l'interface ; le délai exact n'aide pas le joueur, qui n'a rien à faire (à valider) |

**Contre-épreuves.** 11 défauts introduits dans le `Poller`, 11 détectés (attente sans recul, sans plafond, sans aléa, échecs jamais remis à zéro, interrogation pendant une requête, en arrière-plan ou hors ligne, annulation signalée, `now()` perdu, retour du réseau sans interrogation, option inconnue non signalée). Deux tests ont été ajoutés après une première série où deux mutants survivaient (coupure ou retour du réseau **pendant** une requête).
