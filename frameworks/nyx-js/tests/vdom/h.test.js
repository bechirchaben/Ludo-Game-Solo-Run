import { afterEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { configure, h, isVNode } from '../../src/index.js';

/** Mode développement avec avertissements capturés ; remis à zéro après chaque test. */
function devMode() {
  const warnings = [];
  configure({ dev: true, warn: (message) => warnings.push(message) });
  return warnings;
}

afterEach(() => configure({ dev: false, warn: null }));

describe('JS-VDOM-01 : h() décrit un arbre virtuel', () => {
  test('un élément garde son type, ses props et ses enfants ; la clé sort des props', () => {
    const node = h('li', { key: 7, class: 'nyx-list__item', 'aria-label': 'Sept' }, 'Sept');

    assert.equal(node.type, 'li');
    assert.equal(node.key, 7);
    assert.deepEqual(node.props, { class: 'nyx-list__item', 'aria-label': 'Sept' });
    assert.equal(node.children.length, 1);
    assert.equal(node.el, null);
    assert.ok(isVNode(node));
  });

  test('chaînes et nombres deviennent des nœuds texte ; null, false, true et undefined ne rendent rien', () => {
    const node = h('p', null, 'a', 0, null, false, true, undefined, 2.5);

    assert.deepEqual(node.children.map((child) => [child.type, child.text]), [['#text', 'a'], ['#text', '0'], ['#text', '2.5']]);
    assert.equal(node.children[0].key, null);
  });

  test('les tableaux d\'enfants sont aplatis, à toute profondeur', () => {
    const items = ['x', 'y'];
    const node = h('ul', {}, h('li', { key: 'first' }), items.map((item) => h('li', { key: item }, item)), [[h('li', { key: 'last' })]]);

    assert.deepEqual(node.children.map((child) => child.key), ['first', 'x', 'y', 'last']);
  });

  test('sans props, le deuxième argument peut être un enfant', () => {
    assert.deepEqual(h('p', 'texte').children.map((child) => child.text), ['texte']);
    assert.deepEqual(h('p', h('b', null, 'gras')).children.map((child) => child.type), ['b']);
    assert.deepEqual(h('p', ['a', 'b']).children.map((child) => child.text), ['a', 'b']);
    assert.deepEqual(h('p').props, {});
    assert.deepEqual(h('input', { type: 'checkbox' }).props, { type: 'checkbox' });
  });

  test('un type d\'élément invalide est refusé, même en production', () => {
    assert.throws(() => h('<script>'), TypeError);
    assert.throws(() => h(''), TypeError);
    assert.throws(() => h('#text'), TypeError);
    assert.throws(() => h(42), TypeError);
  });

  test('mode développement : props dangereuses refusées avec une erreur explicite', () => {
    devMode();

    assert.throws(() => h('div', { innerHTML: '<b>x</b>' }), /innerHTML/);
    assert.throws(() => h('div', { outerHTML: '<b>x</b>' }), /outerHTML/);
    assert.throws(() => h('div', { onclick: 'alert(1)' }), /onclick/);
    assert.throws(() => h('a', { href: ' JavaScript:alert(1)' }), /javascript:/);
    assert.throws(() => h('a', { href: 'java\tscript:alert(1)' }), /javascript:/);
    assert.throws(() => h('div', { style: 'color: red' }), /style/);
    assert.throws(() => h('div', { style: { color: 'red' } }), /--/);
    assert.throws(() => h('button', { onClick: 'go()' }), /fonction/);
    assert.throws(() => h('p', null, { text: 'objet' }), /enfant/);
  });

  test('production : les mêmes props sont retirées sans erreur, le reste est gardé', () => {
    const node = h('a', {
      innerHTML: '<img src=x onerror=alert(1)>',
      onclick: 'alert(1)',
      href: 'javascript:alert(1)',
      style: { color: 'red', '--nyx-gap': 2 },
      title: 'Lien',
    }, { text: 'objet' }, 'ok');

    assert.deepEqual(node.props, { style: { '--nyx-gap': 2 }, title: 'Lien' });
    assert.deepEqual(node.children.map((child) => child.text), ['ok']);
    assert.deepEqual(h('a', { href: '/salon' }).props, { href: '/salon' });
  });

  test('mode développement : clé en double ou liste sans clé signalées', () => {
    const warnings = devMode();

    h('ul', null, [h('li', { key: 1 }), h('li', { key: 1 })]);
    h('ul', null, ['a', 'b'].map((item) => h('li', null, item)));
    h('ul', null, h('li', null), h('li', null));        // enfants fixes, hors tableau : pas d'avertissement
    h('ul', null, [h('li', { key: 'a' }), 'texte']);     // un texte dans une liste n'a pas besoin de clé

    assert.equal(warnings.length, 2);
    assert.match(warnings[0], /clé « 1 » en double/);
    assert.match(warnings[1], /sans clé/);
  });

  test('production : aucun avertissement', () => {
    const warnings = [];
    configure({ dev: false, warn: (message) => warnings.push(message) });

    h('ul', null, [h('li', { key: 1 }), h('li', { key: 1 })]);

    assert.equal(warnings.length, 0);
  });
});
