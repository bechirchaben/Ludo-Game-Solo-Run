import { isDev, report } from '../config.js';
import { T, checkArgs } from '../types/types.js';

function isPlainObject(value) {
  if (typeof value !== 'object' || value === null) return false;
  const prototype = Object.getPrototypeOf(value);
  return prototype === Object.prototype || prototype === null;
}

/** Gèle objets simples et tableaux, en profondeur (mode développement). */
function deepFreeze(value) {
  if ((Array.isArray(value) || isPlainObject(value)) && !Object.isFrozen(value)) {
    Object.freeze(value);
    for (const child of Object.values(value)) deepFreeze(child);
  }
  return value;
}

/**
 * Store global (nyx-js.md § 7.2) : un état immuable, un reducer pur, des abonnés.
 *
 * - dispatch(action) : objet { type, … } passé au reducer ; les abonnés ne sont prévenus
 *   que si l'état a changé (Object.is) ;
 * - dispatch(fonction) : action asynchrone, appelée avec { dispatch, getState, …contexte } ;
 *   le contexte injecte les services (client HTTP en S1-12) ;
 * - subscribe(abonné) renvoie la fonction de désabonnement.
 *
 * En mode développement, l'état est gelé : une modification directe lève une erreur.
 *
 * @pattern Observer — les abonnés sont prévenus à chaque nouvel état
 */
export function createStore(reducer, initialState, context = {}) {
  checkArgs('createStore', { reducer: T.func, context: T.object }, { reducer, context });
  let state = isDev() ? deepFreeze(initialState) : initialState;
  let reducing = false;
  const listeners = new Set();

  const getState = () => state;

  function dispatch(action) {
    if (typeof action === 'function') return action({ ...context, dispatch, getState });
    if (action === null || typeof action !== 'object' || typeof action.type !== 'string') {
      throw new TypeError('[nyx] une action est un objet { type: chaîne } ou une fonction');
    }
    if (reducing) throw new Error('[nyx] dispatch interdit pendant un reducer : un reducer reste pur');

    reducing = true;
    let next;
    try {
      next = reducer(state, action);
    } finally {
      reducing = false;
    }
    if (next === undefined) throw new TypeError(`[nyx] le reducer a renvoyé undefined pour « ${action.type} »`);
    if (Object.is(next, state)) return action;

    state = isDev() ? deepFreeze(next) : next;
    for (const listener of [...listeners]) {
      if (!listeners.has(listener)) continue;         // retiré pendant la notification
      try {
        listener(state, action);
      } catch (error) {
        report(error);
      }
    }
    return action;
  }

  function subscribe(listener) {
    listeners.add(listener);
    return () => {
      listeners.delete(listener);
    };
  }

  return { getState, dispatch, subscribe };
}

/**
 * Un reducer par tranche de l'état : { session: sessionReducer, list: listReducer }.
 * L'objet renvoyé ne change que si une tranche a changé (le test Object.is reste valable).
 */
export function combineReducers(reducers) {
  const entries = Object.entries(reducers);
  return (state = {}, action) => {
    let changed = false;
    const next = {};
    for (const [key, reducer] of entries) {
      const value = reducer(state[key], action);
      if (value === undefined) throw new TypeError(`[nyx] le reducer « ${key} » a renvoyé undefined`);
      next[key] = value;
      if (!Object.is(value, state[key])) changed = true;
    }
    return changed ? next : state;
  };
}
