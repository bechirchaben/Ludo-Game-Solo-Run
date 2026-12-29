# nyx-js

Framework front-end JavaScript ES6 natif (type « mini-React »), en modules, sans aucune bibliothèque.

**Version 0.2.0** (tag `js-v0.2.0`, fin du sprint 2), voir le [CHANGELOG](CHANGELOG.md).

**Contenu** : DOM virtuel (`h`, `diff`, `patch`, `mount`, `render`, `configure`), S1-09 ; composants (`Component`) et store (`createStore`, `combineReducers`, `asyncAction`, `asyncReducer`), S1-10 ; routeur (`Router`, `matchPath`, `parseQuery`) et focus après navigation (`focusHeading`), S1-11 ; client HTTP (`HttpClient`, `HttpError`, `createIdempotencyKey`), S1-12 ; type_checker (`T`, `checkProps`, `checkArgs`), S1-13.
**Nouveau en 0.2.0** : interrogation adaptative (`Poller`, S2-04) ; grille au clavier (`gridTarget`, S2-09) ; option `maxAttempts` par requête du client HTTP (S2-06) ; composants `Modal`, `Tabs`, `Toaster`, `Countdown`, `Disclosure` (S2-10).
**Prévu** : annonces ARIA live et gestion du focus (S3-09).

Tests : `node --test "frameworks/nyx-js/tests/**/*.test.js"` depuis la racine du dépôt (Node 22) ; pages de test navigateur : [vdom.html](tests/browser/vdom.html) et [ui.html](tests/browser/ui.html).

Architecture : [docs/architecture/nyx-js.md](../../docs/architecture/nyx-js.md) · Documentation : [docs/](docs/) · Évolutions : [CHANGELOG.md](CHANGELOG.md)
