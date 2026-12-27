import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { matchPath, parseQuery } from '../../src/index.js';
import { linkTarget } from '../../src/router/links.js';
import { FakeDocument } from '../support/fake-dom.js';

describe('JS-ROUT-01 : correspondance des chemins, paramètres et liens à intercepter', () => {
  test('chemin fixe : correspondance exacte, barre finale ignorée', () => {
    assert.deepEqual(matchPath('/salon', '/salon'), {});
    assert.deepEqual(matchPath('/salon', '/salon/'), {});
    assert.deepEqual(matchPath('/', '/'), {});
    assert.equal(matchPath('/salon', '/salon/2'), null);
    assert.equal(matchPath('/salon', '/'), null);
    assert.equal(matchPath('/', '/salon'), null);
  });

  test('paramètres nommés capturés et décodés', () => {
    assert.deepEqual(matchPath('/items/:id', '/items/42'), { id: '42' });
    assert.deepEqual(matchPath('/items/:id/notes/:noteId', '/items/7/notes/a%20b'), { id: '7', noteId: 'a b' });
    assert.deepEqual(matchPath('/u/:name', '/u/%C3%A9l%C3%A9na'), { name: 'éléna' });
    assert.equal(matchPath('/items/:id', '/items'), null);
    assert.equal(matchPath('/items/:id', '/items/'), null);
  });

  test('encodage invalide : aucune correspondance (page introuvable), jamais d\'exception', () => {
    assert.equal(matchPath('/items/:id', '/items/%E0%A4%A'), null);
  });

  test('chaîne de requête lue en objet ; dernière valeur gardée', () => {
    assert.deepEqual(parseQuery('?retour=%2Fitems%2F42&tri=nom&tri=date'), { retour: '/items/42', tri: 'date' });
    assert.deepEqual(parseQuery(''), {});
  });

  describe('liens interceptés', () => {
    const doc = new FakeDocument();
    const location = { href: 'http://localhost/salon', origin: 'http://localhost', pathname: '/salon', search: '' };
    const link = (attributes) => {
      const anchor = doc.createElement('a');
      for (const [name, value] of Object.entries(attributes)) anchor.setAttribute(name, value);
      const label = doc.createElement('span');
      anchor.appendChild(label);
      return { anchor, label };
    };
    const click = (target, modifiers = {}) => ({
      target, button: 0, ctrlKey: false, metaKey: false, shiftKey: false, altKey: false, defaultPrevented: false, ...modifiers,
    });

    test('un lien interne, même cliqué sur un élément intérieur, donne l\'adresse à afficher', () => {
      const { anchor, label } = link({ href: '/items/42?vue=detail' });
      assert.equal(linkTarget(click(anchor), location), '/items/42?vue=detail');
      assert.equal(linkTarget(click(label), location), '/items/42?vue=detail');
      assert.equal(linkTarget(click(link({ href: 'profil' }).anchor), location), '/profil');
    });

    test('laissés au navigateur : touche de modification, autre bouton, nouvel onglet, téléchargement, autre origine', () => {
      const { anchor } = link({ href: '/items/42' });
      assert.equal(linkTarget(click(anchor, { ctrlKey: true }), location), null);
      assert.equal(linkTarget(click(anchor, { metaKey: true }), location), null);
      assert.equal(linkTarget(click(anchor, { shiftKey: true }), location), null);
      assert.equal(linkTarget(click(anchor, { altKey: true }), location), null);
      assert.equal(linkTarget(click(anchor, { button: 1 }), location), null);
      assert.equal(linkTarget(click(anchor, { defaultPrevented: true }), location), null);
      assert.equal(linkTarget(click(link({ href: '/items/42', target: '_blank' }).anchor), location), null);
      assert.equal(linkTarget(click(link({ href: '/export.csv', download: '' }).anchor), location), null);
      assert.equal(linkTarget(click(link({ href: 'https://exemple.org/page' }).anchor), location), null);
      assert.equal(linkTarget(click(link({ href: 'mailto:contact@exemple.org' }).anchor), location), null);
      assert.equal(linkTarget(click(link({ href: '/aide', rel: 'external' }).anchor), location), null);
    });

    test('lien d\'évitement vers une ancre de la même page (#contenu) : laissé au navigateur', () => {
      assert.equal(linkTarget(click(link({ href: '#contenu' }).anchor), location), null);
      assert.equal(linkTarget(click(link({ href: '/salon#contenu' }).anchor), location), null);
      assert.equal(linkTarget(click(link({ href: '/items/1#notes' }).anchor), location), '/items/1#notes');
    });

    test('un clic hors de tout lien, ou sur un lien sans href, n\'est pas intercepté', () => {
      assert.equal(linkTarget(click(doc.createElement('button')), location), null);
      assert.equal(linkTarget(click(doc.createElement('a')), location), null);
    });
  });
});
