import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { configure, h, render } from '../../src/index.js';
import { FakeDocument, SVG_NS, serialize } from '../support/fake-dom.js';

let doc;
let root;

beforeEach(() => {
  doc = new FakeDocument();
  root = doc.createElement('div');
  doc.observe(root);
  doc.takeRecords();
});

afterEach(() => configure({ dev: false, warn: null }));

/** Toutes les mutations depuis le dernier appel, décrites simplement. */
function mutations() {
  return doc.takeRecords().map((record) => {
    const target = record.target.nodeType === 3 ? `#text(${record.target.data})` : record.target.localName;
    if (record.type === 'childList') {
      const nodes = (list) => list.map((node) => (node.nodeType === 3 ? node.data : node.getAttribute('id') ?? node.localName));
      return `${target} +[${nodes(record.added)}] -[${nodes(record.removed)}]`;
    }
    if (record.type === 'attributes') return `${target}@${record.name}`;
    return `${target} texte`;
  });
}

const list = (keys) => h('ul', { class: 'nyx-list' }, keys.map((key) => h('li', { key, id: key }, key)));

describe('JS-VDOM-04 : patch ne touche que les nœuds modifiés', () => {
  test('premier rendu : le DOM réel correspond à l\'arbre virtuel', () => {
    render(h('section', { class: 'nyx-panel', 'aria-busy': true, hidden: false },
      h('h2', null, 'Titre'),
      h('p', null, 'Texte ', 3),
    ), root);

    assert.equal(serialize(root), '<div><section class="nyx-panel" aria-busy=""><h2>Titre</h2><p>Texte 3</p></section></div>');
    assert.deepEqual(mutations(), ['div +[section] -[]']);
  });

  test('un texte change : une seule mutation, sur ce nœud texte', () => {
    const view = (title) => h('section', null, h('h2', null, title), h('p', null, 'Fixe'));
    render(view('Avant'), root);
    const section = root.firstChild;
    const paragraph = section.childNodes[1];
    doc.takeRecords();

    render(view('Après'), root);

    assert.deepEqual(mutations(), ['#text(Après) texte']);
    assert.equal(root.firstChild, section);
    assert.equal(section.childNodes[1], paragraph);
  });

  test('le dernier passe en tête : mêmes éléments réels, un seul déplacement', () => {
    render(list(['A', 'B', 'C', 'D']), root);
    const before = [...root.firstChild.childNodes];
    doc.takeRecords();

    render(list(['D', 'A', 'B', 'C']), root);

    const after = [...root.firstChild.childNodes];
    assert.deepEqual(after.map((node) => node.getAttribute('id')), ['D', 'A', 'B', 'C']);
    assert.deepEqual(new Set(after), new Set(before));
    assert.deepEqual(mutations(), ['ul +[] -[D]', 'ul +[D] -[]']);
  });

  test('insertion au milieu puis suppression : un seul nœud ajouté, puis un seul retiré', () => {
    render(list(['A', 'B', 'C']), root);
    doc.takeRecords();

    render(list(['A', 'X', 'B', 'C']), root);
    assert.deepEqual(mutations(), ['ul +[X] -[]']);
    assert.equal(serialize(root.firstChild), '<ul class="nyx-list"><li id="A">A</li><li id="X">X</li><li id="B">B</li><li id="C">C</li></ul>');

    render(list(['A', 'C']), root);
    const removed = mutations();
    assert.deepEqual(removed.sort(), ['ul +[] -[B]', 'ul +[] -[X]']);
  });

  test('attributs : seuls ceux qui changent sont écrits ; false et null retirent l\'attribut', () => {
    const view = (props) => h('button', { class: 'nyx-button', ...props }, 'OK');
    render(view({ 'aria-pressed': 'false', title: 'Aide', hidden: true }), root);
    const button = root.firstChild;
    assert.equal(button.getAttribute('hidden'), '');
    doc.takeRecords();

    render(view({ 'aria-pressed': 'true', title: null, hidden: false }), root);

    assert.deepEqual(mutations(), ['button@aria-pressed', 'button@title', 'button@hidden']);
    assert.equal(serialize(button), '<button class="nyx-button" aria-pressed="true">OK</button>');
  });

  test('écouteurs : un seul par type ; le gestionnaire courant est appelé ; retiré quand la prop disparaît', () => {
    const calls = [];
    render(h('button', { onClick: () => calls.push('premier') }, 'Go'), root);
    const button = root.firstChild;
    assert.deepEqual(doc.listenerCalls.map((call) => `${call.call} ${call.type}`), ['add click']);
    doc.takeRecords();

    render(h('button', { onClick: () => calls.push('second') }, 'Go'), root);
    assert.deepEqual(doc.listenerCalls, []);
    assert.deepEqual(mutations(), []);
    button.fire('click');
    assert.deepEqual(calls, ['second']);

    render(h('button', { onKeyDown: () => calls.push('touche') }, 'Go'), root);
    assert.deepEqual(doc.listenerCalls.map((call) => `${call.call} ${call.type}`), ['remove click', 'add keydown']);
    button.fire('click');
    button.fire('keydown');
    assert.deepEqual(calls, ['second', 'touche']);
  });

  test('value et checked sont des propriétés : l\'état affiché suit toujours l\'arbre virtuel', () => {
    const view = (text, done) => h('form', null,
      h('input', { type: 'text', value: text }),
      h('input', { type: 'checkbox', checked: done }),
    );
    render(view('', false), root);
    const [field, box] = root.firstChild.childNodes;
    assert.equal(field.hasAttribute('value'), false);

    field.value = 'saisi par l\'utilisateur';
    box.checked = true;
    render(view('', false), root);

    assert.equal(field.value, '');
    assert.equal(box.checked, false);
    assert.deepEqual(mutations().filter((record) => record.includes('@value')), []);
  });

  test('ref : appelée avec l\'élément après le montage, avec null au retrait ou au remplacement', () => {
    const calls = [];
    const first = (el) => calls.push(['first', el?.localName ?? null]);
    const second = (el) => calls.push(['second', el?.localName ?? null]);

    render(h('div', null, h('input', { ref: first })), root);
    render(h('div', null, h('input', { ref: second })), root);
    render(h('div', null), root);

    assert.deepEqual(calls, [['first', 'input'], ['first', null], ['second', 'input'], ['second', null]]);
  });

  test('type de la racine différent : remplacée ; render(null) vide le conteneur', () => {
    render(h('div', null, 'a'), root);
    render(h('section', null, 'b'), root);
    assert.equal(serialize(root), '<div><section>b</section></div>');

    render(null, root);
    assert.equal(serialize(root), '<div></div>');

    render(h('p', null, 'de nouveau'), root);
    assert.equal(serialize(root), '<div><p>de nouveau</p></div>');
  });

  test('SVG : les éléments sous <svg> sont créés dans l\'espace de noms SVG', () => {
    render(h('p', null, h('svg', { viewBox: '0 0 16 16', 'aria-hidden': 'true' }, h('use', { href: '#nyx-icon-star' }))), root);

    const svg = root.firstChild.firstChild;
    assert.equal(svg.namespaceURI, SVG_NS);
    assert.equal(svg.firstChild.namespaceURI, SVG_NS);
    assert.notEqual(root.firstChild.namespaceURI, SVG_NS);
  });

  test('render() garde un arbre par conteneur : deux conteneurs ne se mélangent pas', () => {
    const other = doc.createElement('aside');
    render(h('p', null, 'un'), root);
    render(h('p', null, 'deux'), other);
    render(h('p', null, 'un bis'), root);

    assert.equal(serialize(root), '<div><p>un bis</p></div>');
    assert.equal(serialize(other), '<aside><p>deux</p></aside>');
  });
});

describe('JS-VDOM-05 : échappement et protection XSS', () => {
  const hostile = '<img src=x onerror=alert(1)>';

  test('un texte hostile devient un nœud texte, jamais un élément', () => {
    render(h('p', { class: 'nyx-message' }, hostile), root);

    const paragraph = root.firstChild;
    assert.equal(paragraph.childNodes.length, 1);
    assert.equal(paragraph.firstChild.nodeType, 3);
    assert.equal(paragraph.firstChild.data, hostile);
  });

  test('un texte hostile en mise à jour reste du texte', () => {
    render(h('p', null, 'bonjour'), root);
    doc.takeRecords();

    render(h('p', null, hostile), root);

    assert.equal(root.firstChild.firstChild.data, hostile);
    assert.deepEqual(mutations(), [`#text(${hostile}) texte`]);
  });

  test('une valeur d\'attribut hostile reste une valeur', () => {
    render(h('div', { title: '" onmouseover="alert(1)' }), root);

    assert.equal(root.firstChild.getAttribute('title'), '" onmouseover="alert(1)');
    assert.equal(root.firstChild.hasAttribute('onmouseover'), false);
  });

  test('production : innerHTML, onclick et javascript: sont ignorés, sans jamais toucher innerHTML', () => {
    render(h('a', { innerHTML: hostile, onclick: 'alert(1)', href: 'javascript:alert(1)' }, 'lien'), root);

    assert.equal(serialize(root), '<div><a>lien</a></div>');
  });

  test('mode développement : la même vue lève une erreur explicite', () => {
    configure({ dev: true, warn: () => {} });

    assert.throws(() => render(h('div', { innerHTML: hostile }), root), /innerHTML/);
  });

  test('style : propriétés personnalisées par element.style.setProperty, jamais l\'attribut style (CSP)', () => {
    render(h('div', { style: { '--nyx-col': 3, '--nyx-row': 1 } }), root);
    assert.equal(root.firstChild.style.getPropertyValue('--nyx-col'), '3');
    doc.takeRecords();

    render(h('div', { style: { '--nyx-col': 4 } }), root);

    assert.equal(root.firstChild.style.getPropertyValue('--nyx-col'), '4');
    assert.equal(root.firstChild.style.getPropertyValue('--nyx-row'), '');
    assert.equal(root.firstChild.hasAttribute('style'), false);
    assert.deepEqual(mutations(), ['div@style', 'div@style']);
  });
});
