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
- Faux DOM de test et page de test navigateur (`tests/browser/vdom.html`).
