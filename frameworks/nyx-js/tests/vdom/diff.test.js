import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { diff, h } from '../../src/index.js';
import { longestIncreasingSubsequence } from '../../src/vdom/lis.js';

/** Simule un arbre déjà monté : chaque nœud reçoit un faux nœud réel (diff ne touche jamais au DOM). */
function mounted(node) {
  node.el = { real: node.key ?? node.text ?? node.type };
  for (const child of node.children ?? []) mounted(child);
  return node;
}

const label = (node) => (node === null ? 'fin' : String(node.key ?? node.text ?? node.type));

/** Résume les opérations en phrases courtes, faciles à comparer. */
function summary(ops) {
  return ops.map((op) => {
    switch (op.op) {
      case 'create': return `create ${label(op.node)} avant ${label(op.before)}`;
      case 'move': return `move ${label(op.node)} avant ${label(op.before)}`;
      case 'remove': return `remove ${label(op.node)}`;
      case 'replace': return `replace ${label(op.oldNode)} par ${label(op.newNode)}`;
      case 'text': return `text « ${op.text} »`;
      case 'props': {
        const parts = [`props ${label(op.node)}`];
        if (Object.keys(op.set).length > 0) parts.push(`set ${Object.keys(op.set).join(',')}`);
        if (op.remove.length > 0) parts.push(`remove ${op.remove.join(',')}`);
        if (op.style !== null) parts.push(`style +${Object.keys(op.style.set).join(',')} -${op.style.remove.join(',')}`);
        if (op.ref !== null) parts.push('ref');
        return parts.join(' ');
      }
      default: return `inconnue ${op.op}`;
    }
  });
}

const list = (keys) => h('ul', null, keys.map((key) => h('li', { key }, key)));

/** Diff de deux listes à clés ; ne garde que les opérations sur les <li> (les textes sont identiques). */
function listOps(before, after) {
  return summary(diff(mounted(list(before)), list(after)));
}

describe('JS-VDOM-02 : listes à clés réordonnées sans recréation', () => {
  test('insertion au milieu : un seul create, les autres intacts (nyx-js.md § 5.4)', () => {
    assert.deepEqual(listOps(['A', 'B', 'C'], ['A', 'X', 'B', 'C']), ['create X avant B']);
  });

  test('le dernier passe en tête : un seul move (plus longue sous-suite croissante)', () => {
    assert.deepEqual(listOps(['A', 'B', 'C', 'D'], ['D', 'A', 'B', 'C']), ['move D avant A']);
  });

  test('suppression : un seul remove', () => {
    assert.deepEqual(listOps(['A', 'B', 'C'], ['A', 'C']), ['remove B']);
  });

  test('inversion de 5 éléments : 4 déplacements, aucune création', () => {
    const ops = listOps(['A', 'B', 'C', 'D', 'E'], ['E', 'D', 'C', 'B', 'A']);
    assert.equal(ops.length, 4);
    assert.ok(ops.every((op) => op.startsWith('move ')));
  });

  test('mélange : retrait, ajout et déplacement en même temps, avec le minimum d\'opérations', () => {
    assert.deepEqual(listOps(['A', 'B', 'C', 'D'], ['C', 'A', 'E', 'D']), [
      'remove B',
      'create E avant D',
      'move C avant A',
    ]);
  });

  test('les nœuds appariés gardent leur nœud réel ; l\'ancien arbre n\'est pas modifié', () => {
    const before = mounted(list(['A', 'B']));
    const elA = before.children[0].el;
    const after = list(['B', 'A']);

    diff(before, after);

    assert.equal(after.children[1].el, elA);
    assert.deepEqual(before.children.map((child) => child.key), ['A', 'B']);
    assert.equal(before.children[0].el, elA);
  });

  test('même clé mais type différent : ancien retiré, nouveau créé', () => {
    const before = mounted(h('div', null, [h('p', { key: 1 }), h('p', { key: 2 })]));
    const after = h('div', null, [h('p', { key: 1 }), h('section', { key: 2 })]);

    assert.deepEqual(summary(diff(before, after)), ['remove 2', 'create 2 avant fin']);
  });

  test('clé en double dans la nouvelle liste : le second est créé, le nœud réel n\'est jamais partagé', () => {
    const before = mounted(list(['A', 'B']));
    const after = h('ul', null, [h('li', { key: 'A' }, 'A'), h('li', { key: 'A' }, 'A')]);

    const ops = summary(diff(before, after));

    assert.deepEqual(ops, ['remove B', 'create A avant fin']);
    assert.notEqual(after.children[1].el, after.children[0].el);
  });

  test('plus longue sous-suite croissante : valeurs gardées en place', () => {
    assert.deepEqual([...longestIncreasingSubsequence([3, 0, 1, 2])], [0, 1, 2]);
    assert.deepEqual([...longestIncreasingSubsequence([])], []);
    assert.deepEqual([...longestIncreasingSubsequence([4, 3, 2, 1])].length, 1);
    assert.deepEqual([...longestIncreasingSubsequence([2, 5, 3, 7, 11, 8, 10, 13, 6])], [2, 3, 7, 8, 10, 13]);
  });
});

describe('JS-VDOM-03 : seuls les nœuds modifiés produisent une opération', () => {
  const panel = (title, extra = {}) => h('article', { class: 'nyx-panel', ...extra },
    h('h2', null, title),
    h('p', null, 'Texte fixe'),
  );

  test('arbre identique : aucune opération', () => {
    assert.deepEqual(summary(diff(mounted(panel('Titre')), panel('Titre'))), []);
  });

  test('un texte change : une seule opération text', () => {
    assert.deepEqual(summary(diff(mounted(panel('Avant')), panel('Après'))), ['text « Après »']);
  });

  test('attributs ajoutés, modifiés et retirés : une seule opération props', () => {
    const before = mounted(panel('T', { title: 'ancien', 'data-x': '1' }));
    const after = panel('T', { title: 'nouveau', 'aria-busy': 'true' });

    assert.deepEqual(summary(diff(before, after)), ['props article set title,aria-busy remove data-x']);
  });

  test('gestionnaire d\'événement remplacé : props, sans retrait de l\'écouteur', () => {
    const before = mounted(h('button', { onClick: () => 1 }, 'Go'));
    const after = h('button', { onClick: () => 2 }, 'Go');

    assert.deepEqual(summary(diff(before, after)), ['props button set onClick']);
  });

  test('style : seules les propriétés personnalisées modifiées', () => {
    const before = mounted(h('div', { style: { '--nyx-x': 1, '--nyx-y': 2, '--nyx-z': 3 } }));
    const after = h('div', { style: { '--nyx-x': 1, '--nyx-y': 5, '--nyx-w': 4 } });

    assert.deepEqual(summary(diff(before, after)), ['props div style +--nyx-y,--nyx-w ---nyx-z']);
  });

  test('value, checked, selected et disabled sont toujours rappelés (le DOM peut avoir changé)', () => {
    const before = mounted(h('input', { value: 'a', checked: true }));
    const after = h('input', { value: 'a', checked: true });

    assert.deepEqual(summary(diff(before, after)), ['props input set value,checked']);
  });

  test('ref remplacée : signalée pour rappeler l\'ancienne avec null', () => {
    const before = mounted(h('input', { ref: () => 1 }));
    const after = h('input', { ref: () => 2 });

    const [op] = diff(before, after);

    assert.deepEqual(summary([op]), ['props input ref']);
    assert.equal(op.ref.old, before.props.ref);
    assert.equal(op.ref.new, after.props.ref);
  });

  test('type de la racine différent : replace', () => {
    assert.deepEqual(summary(diff(mounted(h('div')), h('section'))), ['replace div par section']);
  });

  test('texte remplacé par un élément à la même place : remove puis create', () => {
    const before = mounted(h('p', null, 'texte'));
    const after = h('p', null, h('b', null, 'gras'));

    assert.deepEqual(summary(diff(before, after)), ['remove texte', 'create b avant fin']);
  });

  test('enfants sans clé comparés par position ; nœud retiré en fin de liste', () => {
    const before = mounted(h('p', null, 'a', 'b', 'c'));
    const after = h('p', null, 'a', 'B');

    assert.deepEqual(summary(diff(before, after)), ['text « B »', 'remove c']);
  });

  test('nouvel arbre vide (null) : la racine est retirée', () => {
    assert.deepEqual(summary(diff(mounted(h('div')), null)), ['remove div']);
  });

  test('diff est pur : il s\'exécute sans document et ne crée aucun nœud réel', () => {
    assert.equal(typeof globalThis.document, 'undefined');
    const after = panel('Après');
    diff(mounted(panel('Avant')), after);
    assert.deepEqual(after.children[0].el, { real: 'h2' });
  });
});
