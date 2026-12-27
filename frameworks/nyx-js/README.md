# nyx-js

Framework front-end JavaScript ES6 natif (type « mini-React »), en modules, sans aucune bibliothèque.

**Prévu (v0.1.0)** : fonction `h()` et DOM virtuel, algorithme de comparaison (diff/patch), composants (props, état local, cycle de vie, nettoyage), store global, actions asynchrones, routeur History (paramètres, gardes, 404), client HTTP à base de Promises (délai, nouvelles tentatives, états de chargement), `type_checker` (v3), gestion du focus et annonces ARIA live, interrogation adaptative.

**Livré** : DOM virtuel (`h`, `diff`, `patch`, `mount`, `render`, `configure`), S1-09 ; composants (`Component`) et store (`createStore`, `combineReducers`, `asyncAction`, `asyncReducer`), S1-10 ; routeur (`Router`, `matchPath`, `parseQuery`) et focus après navigation (`focusHeading`), S1-11 ; client HTTP (`HttpClient`, `HttpError`, `createIdempotencyKey`), S1-12 ; type_checker (`T`, `checkProps`, `checkArgs`), S1-13. Tests : `node --test "frameworks/nyx-js/tests/**/*.test.js"` depuis la racine du dépôt (Node 22) ; page de test navigateur : [tests/browser/vdom.html](tests/browser/vdom.html).

Architecture : [docs/architecture/nyx-js.md](../../docs/architecture/nyx-js.md) · Documentation : [docs/](docs/) · Évolutions : [CHANGELOG.md](CHANGELOG.md)
