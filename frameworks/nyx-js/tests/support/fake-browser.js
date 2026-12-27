/**
 * Faux navigateur pour les tests du routeur : historique (pushState, replaceState,
 * précédent, suivant), événement popstate et défilement. Le document est un FakeDocument.
 */
export function createFakeWindow(document, startUrl = 'http://localhost/') {
  const entries = [{ state: null, url: new URL(startUrl) }];
  let index = 0;
  const listeners = new Map();
  const scrolls = [];

  const current = () => entries[index].url;
  const fire = (type, event) => {
    for (const listener of listeners.get(type) ?? []) listener(event);
  };

  const location = {
    get href() { return current().href; },
    get origin() { return current().origin; },
    get pathname() { return current().pathname; },
    get search() { return current().search; },
    get hash() { return current().hash; },
  };

  const history = {
    get length() { return entries.length; },
    get state() { return entries[index].state; },
    pushState(state, _title, url) {
      entries.splice(index + 1);
      entries.push({ state, url: new URL(url, current()) });
      index += 1;
    },
    replaceState(state, _title, url) {
      entries[index] = { state, url: new URL(url, current()) };
    },
    back() {
      if (index === 0) return;
      index -= 1;
      fire('popstate', { type: 'popstate', state: entries[index].state });
    },
    forward() {
      if (index === entries.length - 1) return;
      index += 1;
      fire('popstate', { type: 'popstate', state: entries[index].state });
    },
  };

  return {
    document,
    location,
    history,
    scrolls,
    addEventListener(type, listener) {
      if (!listeners.has(type)) listeners.set(type, new Set());
      listeners.get(type).add(listener);
    },
    removeEventListener(type, listener) {
      listeners.get(type)?.delete(listener);
    },
    listenerCount(type) {
      return listeners.get(type)?.size ?? 0;
    },
    scrollTo(x, y) {
      scrolls.push([x, y]);
    },
    /** Liste des adresses de l'historique, la courante entre crochets. */
    entries() {
      return entries.map((entry, i) => {
        const url = entry.url.pathname + entry.url.search;
        return i === index ? `[${url}]` : url;
      });
    },
  };
}
