# Changelog — nyx-js

Toutes les évolutions notables de ce framework sont consignées ici.
Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versionnement : [SemVer](https://semver.org/lang/fr/).
Tags Git : `js-vX.Y.Z`.

## [Non publié]

### Ajouté
- **`Disclosure`** (S3-05, #55) : prop `extra`, un nœud affiché après le titre, dans le bouton (par exemple une pastille).

## [0.2.0] - 2026-12-29

Fin du sprint 2 (S2-13, #50). Tag Git : `js-v0.2.0`.

### Ajouté
- **`Poller`** (S2-04, #41 ; prévu en S2-06, #43) : interrogation courte adaptative, exportée par `index.js` :
  - boucle de `setTimeout` sans chevauchement ; `setInterval(ms)` appliqué dès la requête suivante ; `now()` (différé si une requête est en cours) ; `stop()` annule la requête par un `AbortSignal` et retire les écouteurs ;
  - pause onglet masqué (`visibilitychange`) et hors ligne (`offline`), interrogation immédiate au retour ;
  - après un échec, attente doublée jusqu'à `maxBackoff` (30 s), avec ±20 % d'aléa (`random` injectable) ; une annulation n'est pas signalée à `onError` ;
  - options vérifiées par `checkArgs` en développement ; tâche et intervalle invalides refusés dans tous les modes ;
  - `Retry-After` respecté (S2-06, #43) : une erreur portant `retryAfter` allonge l'attente suivante, plafonnée à `maxBackoff`.
- **`HttpClient`** (S2-06, #43) : option `maxAttempts` par requête, prioritaire sur celle du client.
- **`gridTarget(cellules, id, touche, { ctrlKey })`** (S2-09, #46) : cellule où amener le focus dans une grille ARIA (flèches, Début, Fin, Ctrl + Début, Ctrl + Fin) ; trous et cellules étendues acceptés ; fonction pure, le composant déplace le focus.
- **Composants d'interface** (S2-10, #47), qui produisent les classes de nyx-sass :
  - `Modal` : `<dialog>` natif, ouvert et fermé par la prop `open` ;
  - `Tabs` : motif « tabs », flèches, Début, Fin ; panneaux conservés ;
  - `Toaster` : 3 notifications au plus, disparition après 5 s pour `info` et `success`, pause au survol et au focus ;
  - `Countdown` : temps restant calculé depuis une échéance, seuils signalés une fois, anneau ou barre ;
  - `Disclosure` : titre avec bouton `aria-expanded` ;
  - fonctions pures `tabTarget`, `stackedToasts`, `remainingSeconds`, `delayToNextSecond`, `crossedThreshold` ;
  - page de test `tests/browser/ui.html`.

## [0.1.0] - 2026-12-27

Première version publiée, fin du sprint 1 (S1-16, #37). Tag Git : `js-v0.1.0`.

### Ajouté
- Structure initiale du dossier.
- **DOM virtuel** (S1-09, #30) :
  - `h(type, props, ...enfants)` : nœuds virtuels marqués, clé sortie des props, enfants aplatis, chaînes et nombres en nœuds texte, `null`, `false`, `true` et `undefined` ignorés ; sans props, le deuxième argument peut être un enfant ;
  - props refusées : `innerHTML`, `outerHTML`, `onclick` en texte, gestionnaire ou `ref` qui n'est pas une fonction, URL `javascript:` (même déguisée), `style` en texte ou hors propriétés personnalisées. Erreur explicite en mode développement, prop retirée en production ;
  - `diff(ancien, nouveau)` pur : opérations `create`, `remove`, `replace`, `text`, `props`, `move` ; enfants appariés par clé, puis plus longue sous-suite croissante (ADR 001) ;
  - `patch(opérations)`, `mount(nœud, parent)`, `render(nœud, conteneur)` : un seul écouteur par type et par élément, `value`, `checked`, `selected` et `disabled` en propriétés, style par `element.style` (CSP), `ref` appelée après la mise à jour, éléments SVG dans leur espace de noms ;
  - `configure({ dev, warn })` : mode développement (clés absentes ou en double signalées).
- **Composants et store** (S1-10, #31) :
  - `Component` :
    - `setState` fusionne tout de suite et programme **un seul rendu par microtâche**, parents avant enfants ;
    - cycle de vie : `onMount` (après insertion dans le DOM), `onUpdate(prevProps, prevState)`, `onUnmount`, `shouldUpdate` ;
    - ressources retenues, libérées au démontage même si `onUnmount` échoue : `listen`, `after`, `every`, `connect`, `request` (`AbortSignal`) ;
  - DOM virtuel : `h(Classe, props, ...enfants)` ; l'instance est conservée à la même place et démontée quand elle est retirée ou remplacée ; `render()` peut renvoyer `null` ;
  - `createStore(reducer, état, contexte)` : abonnés prévenus seulement si l'état change ; actions asynchrones (fonctions) ; état gelé en mode développement ; `combineReducers` ;
  - `asyncAction` et `asyncReducer` : états `idle`, `loading`, `success`, `error` ; la réponse d'une requête dépassée est ignorée ;
  - `configure({ onError })` : erreurs des rendus groupés, des abonnés et de `onUnmount`.
- **Routeur** (S1-11, #32) :
  - `Router({ routes, notFound, notFoundTitle, appName, window })`, `start(conteneur)`, `stop()`, `navigate(adresse, { replace })`, `current` ; History API (`pushState`, `replaceState`, `popstate`) ;
  - route `{ path: '/items/:id', view, title, guard }` : paramètres décodés, barre finale ignorée, encodage invalide = page introuvable ; `title` en texte ou en fonction de la correspondance ; la vue reçoit `params`, `query`, `url` et `router` ;
  - liens internes interceptés au niveau du document ; laissés au navigateur : touche de modification, autre bouton, `target` autre que `_self`, `download`, `rel="external"`, autre origine, ancre de la page courante ;
  - gardes synchrones : `true` ou adresse de redirection, appliquée par `replaceState` ; boucle de redirections arrêtée par une erreur explicite ;
  - page introuvable par défaut, sans changer l'adresse ; `document.title` au format « titre – application » ;
  - `focusHeading(conteneur)` : focus sur le premier `h1` (`tabindex="-1"`), sinon sur le conteneur, après chaque navigation (pas au premier affichage) ;
  - `matchPath` et `parseQuery` exportés.
- **Client HTTP** (S1-12, #33) :
  - `HttpClient({ baseUrl, timeout, maxAttempts, baseDelay, maxDelay, getToken, fetch, random })` ; méthodes `get`, `post`, `put`, `patch`, `delete`, `request` ; corps envoyé et lu en JSON, `204` donne `null` ;
  - délai maximal **par essai** (8 s par défaut, lecture du corps comprise), erreur `TIMEOUT` ;
  - nouveaux essais (3 au plus) sur coupure réseau, délai dépassé, `429` et `5xx`, jamais sur les autres `4xx` ; seulement `GET`, `HEAD`, `PUT`, `DELETE`, `OPTIONS`, ou une requête qui porte une `Idempotency-Key` (même clé à chaque essai) ; attente croissante avec une part aléatoire, ou `Retry-After` ;
  - `HttpError` (`status`, `code`, `message`, `details`, `retryAfter`) construite depuis le format d'erreur unique ; codes du client : `NETWORK_ERROR`, `TIMEOUT`, `ABORTED`, `INVALID_RESPONSE`, `HTTP_<statut>` ;
  - annulation par un `AbortSignal` (celui de `Component.request`) ; jeton ajouté par `getToken()` ; chemins de l'API (`/…`) seulement ; cache `ETag` (`If-None-Match`, `304`) ;
  - `createIdempotencyKey()` : une clé neuve par intention.
- **type_checker** (S1-13, #34) :
  - `T.string`, `T.number` (fini), `T.integer`, `T.boolean`, `T.func`, `T.object`, `T.array`, `T.any`, `T.arrayOf(t)`, `T.shape({ … })`, `T.oneOf([…])`, `T.oneOfType([…])`, `T.instanceOf(Classe)`, `T.custom(nom, test)` ; toute valeur requise, sauf avec `.optional` (`undefined` et `null` admis) ;
  - message : composant, prop (chemin complet, `owner.id`, `tags[2]`), type attendu et valeur reçue décrite ; toutes les erreurs en une seule `TypeError`, cinq lignes au plus ;
  - `static props` vérifiées au montage et à chaque nouvelle valeur ; props non déclarées admises (`children`) ;
  - `checkProps(nom, schéma, props)` et `checkArgs(nom, schéma, options)` ; `HttpClient`, `Router` et `createStore` vérifient leurs options, et signalent une option inconnue ;
  - aucune vérification en production (`configure({ dev: false })`, réglage par défaut).
- Faux DOM de test et page de test navigateur (`tests/browser/vdom.html`).
