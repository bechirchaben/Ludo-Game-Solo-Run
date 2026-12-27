# Changelog — nyx-js

Toutes les évolutions notables de ce framework sont consignées ici.
Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versionnement : [SemVer](https://semver.org/lang/fr/).
Tags Git : `js-vX.Y.Z`.

## [Non publié]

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
- Faux DOM de test et page de test navigateur (`tests/browser/vdom.html`).
