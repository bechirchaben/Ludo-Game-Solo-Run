import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Component, Router, h } from '../../src/index.js';
import { FakeDocument } from '../support/fake-dom.js';
import { createFakeWindow } from '../support/fake-browser.js';

let doc;
let win;
let root;
let router;
let journal;

/** Vue générique : un titre h1 et, en option, un lien. */
function page(name, extra = () => null) {
  return class extends Component {
    onMount() {
      journal.push(`mount ${name}`);
    }

    onUnmount() {
      journal.push(`unmount ${name}`);
    }

    render() {
      return h('main', null,
        h('h1', null, `${name}${this.props.params.id ? ` ${this.props.params.id}` : ''}`),
        extra(this.props));
    }
  };
}

const Home = page('accueil', () => h('a', { href: '/items/42' }, 'Voir'));
const Item = page('élément');
const Login = page('connexion', (props) => h('p', null, `retour=${props.query.retour ?? ''}`));
const Private = page('privé');
const Bare = class extends Component {
  render() {
    return h('p', null, 'sans titre');
  }
};

let signedIn;
const requireSession = (match) => (signedIn ? true : `/connexion?retour=${encodeURIComponent(match.url)}`);

function start(url = 'http://localhost/', extra = {}) {
  win = createFakeWindow(doc, url);
  router = new Router({
    window: win,
    appName: 'Démo',
    routes: [
      { path: '/', view: Home, title: 'Accueil' },
      { path: '/items/:id', view: Item, title: (match) => `Élément ${match.params.id}` },
      { path: '/connexion', view: Login, title: 'Connexion' },
      { path: '/prive', view: Private, title: 'Espace privé', guard: requireSession },
      { path: '/nu', view: Bare, title: 'Nu' },
    ],
    ...extra,
  });
  router.start(root);
}

const heading = () => root.firstChild.childNodes[0];

beforeEach(() => {
  doc = new FakeDocument();
  root = doc.createElement('div');
  journal = [];
  signedIn = false;
});

afterEach(() => router?.stop());

describe('JS-ROUT-02 : navigation, précédent et suivant, liens interceptés, page introuvable', () => {
  test('au démarrage : la vue de l\'adresse courante est affichée avec ses paramètres', () => {
    start('http://localhost/items/7');

    assert.equal(heading().textContent, 'élément 7');
    assert.deepEqual(router.current.params, { id: '7' });
  });

  test('navigate() ajoute une entrée d\'historique ; précédent et suivant réaffichent la bonne vue', () => {
    start();

    router.navigate('/items/42');
    assert.deepEqual(win.entries(), ['/', '[/items/42]']);
    assert.equal(heading().textContent, 'élément 42');
    assert.deepEqual(win.scrolls, [[0, 0]]);

    win.history.back();
    assert.equal(heading().textContent, 'accueil');
    assert.deepEqual(win.entries(), ['[/]', '/items/42']);

    win.history.forward();
    assert.equal(heading().textContent, 'élément 42');
  });

  test('même vue, autre paramètre : instance conservée ; autre vue : démontage puis montage', () => {
    start('http://localhost/items/1');
    router.navigate('/items/2');
    router.navigate('/');

    assert.deepEqual(journal, ['mount élément', 'unmount élément', 'mount accueil']);
  });

  test('deux routes, même vue : changer de route recrée la vue (état remis à zéro)', () => {
    start('http://localhost/items/1', {
      routes: [
        { path: '/items/:id', view: Item, title: 'Élément' },
        { path: '/items/nouveau/:id', view: Item, title: 'Nouvel élément' },
      ],
    });
    router.navigate('/items/nouveau/1');

    assert.deepEqual(journal, ['mount élément', 'unmount élément', 'mount élément']);
  });

  test('navigate({ replace: true }) remplace l\'entrée ; la même adresse n\'ajoute rien', () => {
    start();
    router.navigate('/items/1', { replace: true });
    router.navigate('/items/1');

    assert.deepEqual(win.entries(), ['[/items/1]']);
  });

  test('un clic sur un lien interne est intercepté : pas de rechargement, nouvelle entrée d\'historique', () => {
    start();
    const anchor = root.firstChild.childNodes[1];

    const event = doc.click(anchor.firstChild);

    assert.equal(event.defaultPrevented, true);
    assert.equal(heading().textContent, 'élément 42');
    assert.deepEqual(win.entries(), ['/', '[/items/42]']);
  });

  test('Ctrl + clic : laissé au navigateur (nouvel onglet)', () => {
    start();
    const event = doc.click(root.firstChild.childNodes[1], { ctrlKey: true });

    assert.equal(event.defaultPrevented, false);
    assert.equal(heading().textContent, 'accueil');
  });

  test('adresse inconnue : page introuvable affichée sans changer l\'adresse, avec un titre explicite', () => {
    start('http://localhost/nulle-part');

    assert.equal(heading().textContent, 'Page introuvable');
    assert.equal(doc.title, 'Page introuvable – Démo');
    assert.deepEqual(win.entries(), ['[/nulle-part]']);
    assert.equal(router.current.route, null);
  });

  test('page introuvable fournie par l\'application', () => {
    start('http://localhost/nulle-part', { notFound: page('perdu'), notFoundTitle: 'Perdu' });

    assert.equal(heading().textContent, 'perdu');
    assert.equal(doc.title, 'Perdu – Démo');
  });

  test('stop() retire les écouteurs et le contenu', () => {
    start();
    router.stop();

    assert.equal(win.listenerCount('popstate'), 0);
    assert.equal(doc.documentListeners.get('click').size, 0);
    assert.equal(root.childNodes.length, 0);
    router = null;
  });
});

describe('JS-ROUT-03 : gardes', () => {
  test('sans session : redirection vers /connexion avec l\'adresse demandée, sans entrée pour la page gardée', () => {
    start();

    router.navigate('/prive?onglet=2');

    assert.equal(heading().textContent, 'connexion');
    assert.equal(root.firstChild.childNodes[1].textContent, 'retour=/prive?onglet=2');
    assert.deepEqual(win.entries(), ['/', '[/connexion?retour=%2Fprive%3Fonglet%3D2]']);
    assert.ok(!journal.includes('mount privé'));

    win.history.back();
    assert.equal(heading().textContent, 'accueil');
  });

  test('garde au démarrage : l\'adresse est remplacée', () => {
    start('http://localhost/prive');

    assert.deepEqual(win.entries(), ['[/connexion?retour=%2Fprive]']);
  });

  test('avec session : la page gardée s\'affiche ; la garde reçoit la correspondance', () => {
    signedIn = true;
    start();
    router.navigate('/prive');

    assert.equal(heading().textContent, 'privé');
  });

  test('précédent vers une page gardée après déconnexion : la garde s\'applique encore', () => {
    signedIn = true;
    start();
    router.navigate('/prive');
    router.navigate('/');
    signedIn = false;

    win.history.back();

    assert.equal(heading().textContent, 'connexion');
  });

  test('redirections en boucle : arrêtées avec une erreur explicite', () => {
    win = createFakeWindow(doc, 'http://localhost/a');
    router = new Router({
      window: win,
      routes: [
        { path: '/a', view: Home, guard: () => '/b' },
        { path: '/b', view: Home, guard: () => '/a' },
      ],
    });

    assert.throws(() => router.start(root), /boucle/);
  });
});

describe('JS-ROUT-04 : focus sur le h1 et titre du document', () => {
  test('après une navigation : focus sur le h1 (rendu focalisable par tabindex="-1") et nouveau titre', () => {
    start();
    assert.equal(doc.title, 'Accueil – Démo');

    router.navigate('/items/42');

    assert.equal(doc.activeElement, heading());
    assert.equal(heading().getAttribute('tabindex'), '-1');
    assert.equal(doc.title, 'Élément 42 – Démo');
  });

  test('au premier affichage, le focus n\'est pas déplacé (le lecteur d\'écran lit la page depuis le début)', () => {
    start();

    assert.equal(doc.activeElement, null);
  });

  test('précédent et suivant déplacent aussi le focus', () => {
    start();
    router.navigate('/items/42');
    doc.activeElement = null;

    win.history.back();

    assert.equal(doc.activeElement, heading());
    assert.equal(doc.title, 'Accueil – Démo');
  });

  test('vue sans h1 : le focus va au conteneur, rendu focalisable', () => {
    start();
    router.navigate('/nu');

    assert.equal(doc.activeElement, root);
    assert.equal(root.getAttribute('tabindex'), '-1');
  });

  test('sans nom d\'application, le titre est celui de la route', () => {
    start('http://localhost/', { appName: undefined });

    assert.equal(doc.title, 'Accueil');
  });
});
