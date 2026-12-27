import { afterEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import {
  Component, asyncAction, asyncReducer, combineReducers, configure, createStore, h, idle, render,
} from '../../src/index.js';
import { FakeDocument } from '../support/fake-dom.js';

afterEach(() => configure({ dev: false, warn: null, onError: null }));

async function settle() {
  for (let i = 0; i < 5; i += 1) await Promise.resolve();
}

const counter = (state = 0, action) => {
  switch (action.type) {
    case 'add': return state + action.amount;
    case 'reset': return 0;
    default: return state;
  }
};

/** Promesse résolue ou rejetée à la demande, pour ordonner les réponses à la main. */
function deferred() {
  let resolve;
  let reject;
  const promise = new Promise((ok, ko) => {
    resolve = ok;
    reject = ko;
  });
  return { promise, resolve, reject };
}

describe('JS-COMP-04 : store global, abonnements et actions asynchrones', () => {
  test('dispatch passe l\'action au reducer ; les abonnés sont prévenus, et seulement si l\'état change', () => {
    const store = createStore(counter, 5);
    const seen = [];
    const unsubscribe = store.subscribe((state, action) => seen.push(`${action.type}:${state}`));

    store.dispatch({ type: 'add', amount: 2 });
    store.dispatch({ type: 'inconnue' });
    unsubscribe();
    store.dispatch({ type: 'reset' });

    assert.equal(store.getState(), 0);
    assert.deepEqual(seen, ['add:7']);
  });

  test('un abonné retiré pendant une notification n\'est plus appelé ; une erreur d\'abonné est signalée', () => {
    const errors = [];
    configure({ onError: (error) => errors.push(error.message) });
    const store = createStore(counter, 0);
    const calls = [];
    let second = null;
    store.subscribe(() => {
      calls.push('premier');
      second();
    });
    second = store.subscribe(() => calls.push('second'));
    store.subscribe(() => {
      throw new Error('abonné fautif');
    });
    store.subscribe(() => calls.push('dernier'));

    store.dispatch({ type: 'add', amount: 1 });

    assert.deepEqual(calls, ['premier', 'dernier']);
    assert.deepEqual(errors, ['abonné fautif']);
  });

  test('actions invalides et dispatch pendant un reducer refusés', () => {
    let store = null;
    store = createStore((state = 0, action) => {
      if (action.type === 'boucle') store.dispatch({ type: 'autre' });
      return state;
    }, 0);

    assert.throws(() => store.dispatch('add'), TypeError);
    assert.throws(() => store.dispatch({ amount: 1 }), TypeError);
    assert.throws(() => store.dispatch({ type: 'boucle' }), /pendant un reducer/);
    assert.throws(() => createStore(() => undefined, 0).dispatch({ type: 'x' }), /undefined/);
  });

  test('mode développement : l\'état est gelé, une modification directe lève une erreur', () => {
    configure({ dev: true, warn: () => {} });
    const store = createStore((state, action) => (action.type === 'set' ? { list: [action.value], meta: { n: 1 } } : state), { list: [] });
    store.dispatch({ type: 'set', value: 'a' });

    assert.throws(() => {
      store.getState().list.push('b');
    }, TypeError);
    assert.throws(() => {
      store.getState().meta.n = 2;
    }, TypeError);
  });

  test('combineReducers : une tranche par reducer ; l\'objet ne change que si une tranche change', () => {
    const reducer = combineReducers({ count: counter, label: (state = 'x', action) => (action.type === 'label' ? action.value : state) });
    const store = createStore(reducer, reducer(undefined, { type: '@init' }));
    const initial = store.getState();

    store.dispatch({ type: 'rien' });
    assert.equal(store.getState(), initial);

    store.dispatch({ type: 'add', amount: 3 });
    assert.deepEqual(store.getState(), { count: 3, label: 'x' });
    assert.notEqual(store.getState(), initial);
  });

  test('une fonction passée à dispatch reçoit dispatch, getState et le contexte du store', async () => {
    const store = createStore(counter, 1, { api: { double: (n) => n * 2 } });

    const result = await store.dispatch(async ({ dispatch, getState, api }) => {
      dispatch({ type: 'add', amount: api.double(getState()) });
      return 'fini';
    });

    assert.equal(result, 'fini');
    assert.equal(store.getState(), 3);
  });

  test('action asynchrone : idle, puis loading, puis success avec les données', async () => {
    const store = createStore(combineReducers({ items: asyncReducer('items') }), { items: idle() });
    const statuses = [];
    store.subscribe((state) => statuses.push(state.items.status));
    const response = deferred();

    const pending = store.dispatch(asyncAction('items', () => response.promise));
    assert.equal(store.getState().items.status, 'loading');
    response.resolve(['a', 'b']);
    const result = await pending;

    assert.deepEqual(statuses, ['loading', 'success']);
    assert.deepEqual(store.getState().items.data, ['a', 'b']);
    assert.equal(store.getState().items.error, null);
    assert.deepEqual(result, { ok: true, data: ['a', 'b'] });
  });

  test('action asynchrone en échec : error, données précédentes gardées, aucune promesse rejetée', async () => {
    const store = createStore(combineReducers({ items: asyncReducer('items') }), { items: idle() });
    await store.dispatch(asyncAction('items', async () => ['ancien']));

    const result = await store.dispatch(asyncAction('items', async () => {
      throw new Error('réseau coupé');
    }));

    const { items } = store.getState();
    assert.equal(items.status, 'error');
    assert.equal(items.error.message, 'réseau coupé');
    assert.deepEqual(items.data, ['ancien']);
    assert.equal(result.ok, false);
  });

  test('deux requêtes du même type : la réponse lente de la première ne remplace pas la seconde', async () => {
    const store = createStore(combineReducers({ items: asyncReducer('items') }), { items: idle() });
    const slow = deferred();
    const fast = deferred();

    const first = store.dispatch(asyncAction('items', () => slow.promise));
    const second = store.dispatch(asyncAction('items', () => fast.promise));
    fast.resolve(['récent']);
    await second;
    slow.resolve(['périmé']);
    await first;

    assert.deepEqual(store.getState().items.data, ['récent']);
    assert.equal(store.getState().items.status, 'success');
  });

  test('connect : le composant n\'est redessiné que si la valeur sélectionnée change', async () => {
    const doc = new FakeDocument();
    const root = doc.createElement('div');
    const store = createStore(combineReducers({ count: counter, other: (state = 0, action) => (action.type === 'other' ? state + 1 : state) }),
      { count: 0, other: 0 });
    let renders = 0;
    class Display extends Component {
      constructor(props) {
        super(props);
        this.count = this.connect(store, (state) => state.count);
      }

      render() {
        renders += 1;
        return h('output', null, this.count());
      }
    }
    render(h(Display), root);

    store.dispatch({ type: 'other' });
    await settle();
    assert.equal(renders, 1);

    store.dispatch({ type: 'add', amount: 4 });
    store.dispatch({ type: 'add', amount: 1 });
    await settle();
    assert.equal(renders, 2);
    assert.equal(root.textContent, '5');
  });
});
