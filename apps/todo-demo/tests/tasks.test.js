import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { createStore } from '../src/nyx.js';
import { loadTasks, reducer, saveTasks, visibleTasks } from '../src/tasks.js';

const A = { id: 1, title: 'A', done: false };
const B = { id: 4, title: 'B', done: true };
const start = (tasks = [A, B]) => createStore(reducer, { tasks, notices: [] });

describe('JS-TODO-01 : état des tâches', () => {
  test('ajout : identifiant suivant le plus grand', () => {
    const store = start();
    store.dispatch({ type: 'add', title: 'C' });
    assert.deepEqual(store.getState().tasks, [A, B, { id: 5, title: 'C', done: false }]);
    const empty = start([]);
    empty.dispatch({ type: 'add', title: 'C' });
    assert.equal(empty.getState().tasks[0].id, 1);
  });

  test('modification et suppression : une seule tâche touchée', () => {
    const store = start();
    store.dispatch({ type: 'change', id: 1, changes: { done: true } });
    assert.deepEqual(store.getState().tasks, [{ ...A, done: true }, B]);
    store.dispatch({ type: 'remove', id: 1 });
    assert.deepEqual(store.getState().tasks, [B]);
  });

  test('notifications ajoutées puis retirées ; action inconnue sans effet', () => {
    const store = start();
    store.dispatch({ type: 'notify', text: 'Fait' });
    assert.deepEqual(store.getState().notices, [{ id: 1, type: 'success', text: 'Fait' }]);
    store.dispatch({ type: 'dismiss', id: 1 });
    assert.deepEqual(store.getState().notices, []);
    const before = store.getState();
    store.dispatch({ type: 'inconnue' });
    assert.equal(store.getState(), before);
  });

  test('filtres ; un filtre inconnu montre tout', () => {
    assert.deepEqual(['', 'a-faire', 'faites', 'x'].map((id) => visibleTasks([A, B], id)), [[A, B], [A], [B], [A, B]]);
  });
});

describe('JS-TODO-02 : stockage', () => {
  const holding = (value) => () => ({ getItem: () => value });
  const refused = () => { throw new Error('refusé'); };

  test('aller-retour', () => {
    const kept = new Map();
    const storage = () => ({ getItem: (key) => kept.get(key) ?? null, setItem: (key, value) => kept.set(key, value) });
    saveTasks(storage, [A, B]);
    assert.deepEqual(loadTasks(storage), [A, B]);
  });

  test('vide, abîmé ou refusé : liste vide, sans erreur', () => {
    for (const storage of [holding(null), holding('{oups'), holding('{"a":1}'), refused]) assert.deepEqual(loadTasks(storage), []);
    assert.doesNotThrow(() => saveTasks(refused, [A]));
  });

  test('éléments mal formés écartés, un par un', () => {
    const bad = [null, { ...A, id: '1' }, { ...A, title: 2 }, { ...A, done: 'non' }];
    assert.deepEqual(loadTasks(holding(JSON.stringify([A, ...bad]))), [A]);
  });
});
