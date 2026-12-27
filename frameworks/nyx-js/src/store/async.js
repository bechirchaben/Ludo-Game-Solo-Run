/**
 * Actions asynchrones et état de chargement (nyx-js.md § 7.2).
 *
 * Chaque donnée chargée suit le même schéma : { status, data, error, requestId }, avec
 * status = 'idle' | 'loading' | 'success' | 'error'. Un composant affiche donc toujours un
 * état de chargement, d'erreur ou de succès, jamais un écran blanc.
 */

let lastRequestId = 0;

export function idle() {
  return { status: 'idle', data: null, error: null, requestId: null };
}

/**
 * Action asynchrone : envoie « type/pending », puis « type/success » (payload) ou
 * « type/error » (error). Chaque appel porte un numéro de requête.
 * La promesse renvoyée par dispatch n'est jamais rejetée : { ok: true, data } ou { ok: false, error }.
 *
 * @param {string} type préfixe des actions, par ex. 'items'
 * @param {(api: object) => Promise<unknown>} work reçoit { dispatch, getState, …contexte }
 */
export function asyncAction(type, work) {
  return async (api) => {
    lastRequestId += 1;
    const requestId = lastRequestId;
    api.dispatch({ type: `${type}/pending`, requestId });
    let data;
    try {
      data = await work(api);
    } catch (error) {
      api.dispatch({ type: `${type}/error`, requestId, error });
      return { ok: false, error };
    }
    api.dispatch({ type: `${type}/success`, requestId, payload: data });
    return { ok: true, data };
  };
}

/**
 * Reducer de l'état de chargement d'un type. La réponse d'une requête dépassée par une
 * plus récente est ignorée : une réponse lente ne remplace jamais une réponse récente.
 * Pendant le chargement et après une erreur, les données précédentes restent affichables.
 */
export function asyncReducer(type) {
  return (state = idle(), action) => {
    switch (action.type) {
      case `${type}/pending`:
        return { ...state, status: 'loading', error: null, requestId: action.requestId };
      case `${type}/success`:
        if (action.requestId !== state.requestId) return state;
        return { status: 'success', data: action.payload, error: null, requestId: action.requestId };
      case `${type}/error`:
        if (action.requestId !== state.requestId) return state;
        return { ...state, status: 'error', error: action.error };
      default:
        return state;
    }
  };
}
