# nyx-js

Framework front-end JavaScript ES6 natif (type « mini-React »), en modules, sans aucune bibliothèque.

**Version 0.1.0** (tag `js-v0.1.0`, fin du sprint 1) : DOM virtuel (`h`, `diff`, `patch`, `mount`, `render`, `configure`), S1-09 ; composants (`Component`) et store (`createStore`, `combineReducers`, `asyncAction`, `asyncReducer`), S1-10 ; routeur (`Router`, `matchPath`, `parseQuery`) et focus après navigation (`focusHeading`), S1-11 ; client HTTP (`HttpClient`, `HttpError`, `createIdempotencyKey`), S1-12 ; type_checker (`T`, `checkProps`, `checkArgs`), S1-13.
**Prévu** : interrogation adaptative (`Poller`, S2-06) ; annonces ARIA live, gestion du focus et grille au clavier (S3-09).

Tests : `node --test "frameworks/nyx-js/tests/**/*.test.js"` depuis la racine du dépôt (Node 22) ; page de test navigateur : [tests/browser/vdom.html](tests/browser/vdom.html).

Architecture : [docs/architecture/nyx-js.md](../../docs/architecture/nyx-js.md) · Documentation : [docs/](docs/) · Évolutions : [CHANGELOG.md](CHANGELOG.md)
