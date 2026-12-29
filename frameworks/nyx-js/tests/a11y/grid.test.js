import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { gridTarget } from '../../src/index.js';

/**
 * Grille de 5 × 5 avec des trous et une cellule étendue au centre :
 *   a . b . c
 *   . . . . .
 *   d . M M M     (M : lignes 2 à 4, colonnes 2 à 4)
 *   e . M M M
 *   . . M M M
 */
const CELLS = [
  { id: 'a', row: 0, col: 0 }, { id: 'b', row: 0, col: 2 }, { id: 'c', row: 0, col: 4 },
  { id: 'd', row: 2, col: 0 }, { id: 'e', row: 3, col: 0 },
  { id: 'M', row: 2, col: 2, rowSpan: 3, colSpan: 3 },
];
const go = (from, key, options) => gridTarget(CELLS, from, key, options);

describe('JS-GRID-01 : focus dans une grille', () => {
  test('les flèches sautent les trous', () => {
    assert.equal(go('a', 'ArrowRight'), 'b');
    assert.equal(go('c', 'ArrowLeft'), 'b');
    assert.equal(go('a', 'ArrowDown'), 'd');
    assert.equal(go('e', 'ArrowUp'), 'd');
  });

  test('au bord, le focus ne bouge pas', () => {
    assert.equal(go('a', 'ArrowLeft'), null);
    assert.equal(go('a', 'ArrowUp'), null);
    assert.equal(go('c', 'ArrowRight'), null);
    assert.equal(go('b', 'ArrowUp'), null);
  });

  test('cellule étendue : atteinte depuis chaque ligne, quittée par son milieu', () => {
    assert.equal(go('d', 'ArrowRight'), 'M');
    assert.equal(go('e', 'ArrowRight'), 'M');
    assert.equal(go('c', 'ArrowDown'), 'M');
    assert.equal(go('M', 'ArrowLeft'), 'e');
    assert.equal(go('M', 'ArrowUp'), null, 'rien au-dessus de la colonne 3');
  });

  test('cellule de deux lignes : on suit la première', () => {
    const cells = [{ id: 'x', row: 0, col: 0, rowSpan: 2 }, { id: 'haut', row: 0, col: 1 }, { id: 'bas', row: 1, col: 1 }];
    assert.equal(gridTarget(cells, 'x', 'ArrowRight'), 'haut');
  });

  test('Début et Fin : bords de la ligne ; avec Ctrl, bords de la grille', () => {
    assert.equal(go('b', 'Home'), 'a');
    assert.equal(go('b', 'End'), 'c');
    assert.equal(go('a', 'Home'), null);
    assert.equal(go('e', 'End'), 'M');
    assert.equal(go('e', 'Home', { ctrlKey: true }), 'a');
    assert.equal(go('a', 'End', { ctrlKey: true }), 'e');
  });

  test('autre touche ou cellule inconnue : rien', () => {
    assert.equal(go('a', 'Enter'), null);
    assert.equal(go('z', 'ArrowRight'), null);
  });
});
