import { focusHeading } from '../a11y/focus.js';
import { Component } from '../component/component.js';
import { isComponentClass } from '../component/hooks.js';
import { T, checkArgs } from '../types/types.js';
import { h } from '../vdom/h.js';
import { render } from '../vdom/dom.js';
import { linkTarget } from './links.js';
import { matchPath, parseQuery } from './match.js';

const MAX_REDIRECTS = 10;

/** Options du constructeur (type_checker, vérifiées en mode développement). */
const OPTIONS = {
  routes: T.arrayOf(T.shape({
    path: T.string,
    view: T.func,
    title: T.oneOfType([T.string, T.func]).optional,
    guard: T.func.optional,
  })),
  notFound: T.func.optional,
  notFoundTitle: T.string.optional,
  appName: T.string.optional,
  window: T.custom('fenêtre (window)', (value) => value !== null && typeof value === 'object' && typeof value.addEventListener === 'function').optional,
};

/** Page introuvable par défaut ; l'application peut fournir la sienne (option notFound). */
class NotFoundPage extends Component {
  render() {
    return h('main', null,
      h('h1', null, 'Page introuvable'),
      h('p', null, 'Cette adresse ne correspond à aucune page.'));
  }
}

/**
 * Routeur côté client (nyx-js.md § 9) : History API, liens interceptés, paramètres,
 * gardes, page introuvable, focus sur le h1 et titre du document à chaque navigation.
 *
 * Route : { path: '/items/:id', view: Classe, title: 'Titre' | (match) => 'Titre', guard? }.
 * Une garde reçoit la correspondance ({ path, url, params, query }) et le routeur ; elle
 * renvoie true, ou l'adresse vers laquelle rediriger.
 * La vue reçoit en props : params, query, url et router.
 */
export class Router {
  #routes;
  #notFound;
  #notFoundTitle;
  #appName;
  #window;
  #container = null;
  #onPopState = () => this.#show(this.#here(), { redirectMode: 'replace', focus: true });
  #onClick = (event) => this.#intercept(event);

  /** Dernière correspondance affichée : { route, path, url, params, query } (route null si introuvable). */
  current = null;

  constructor(options) {
    checkArgs('Router', OPTIONS, options);
    const { routes, notFound = NotFoundPage, notFoundTitle = 'Page introuvable', appName = '', window: win = globalThis.window } = options;
    for (const route of routes) {
      if (typeof route.path !== 'string' || !route.path.startsWith('/')) {
        throw new TypeError(`[nyx] chemin de route invalide : ${String(route.path)}`);
      }
      if (!isComponentClass(route.view)) throw new TypeError(`[nyx] la vue de « ${route.path} » doit hériter de Component`);
    }
    this.#routes = routes;
    this.#notFound = notFound;
    this.#notFoundTitle = notFoundTitle;
    this.#appName = appName ?? '';
    this.#window = win;
  }

  /** Affiche la page de l'adresse courante, puis écoute précédent/suivant et les clics sur les liens. */
  start(container) {
    this.#container = container;
    this.#show(this.#here(), { redirectMode: 'replace', focus: false });
    this.#window.addEventListener('popstate', this.#onPopState);
    this.#window.document.addEventListener('click', this.#onClick);
  }

  stop() {
    this.#window.removeEventListener('popstate', this.#onPopState);
    this.#window.document.removeEventListener('click', this.#onClick);
    if (this.#container !== null) render(null, this.#container);
    this.#container = null;
  }

  /** Va à une adresse interne : nouvelle entrée d'historique, ou remplacement avec { replace: true }. */
  navigate(url, { replace = false } = {}) {
    const target = new URL(url, this.#window.location.href);
    const here = this.#here();
    if (target.href === here.href) return;
    this.#show(target, { redirectMode: replace ? 'replace' : 'push', focus: true, write: true });
  }

  #here() {
    return new URL(this.#window.location.href);
  }

  #intercept(event) {
    const url = linkTarget(event, this.#window.location);
    if (url === null) return;
    event.preventDefault();
    this.navigate(url);
  }

  /**
   * Résout les gardes, écrit l'adresse finale dans l'historique si besoin, puis affiche.
   * write : une navigation demandée (pushState ou replaceState de l'adresse finale) ;
   * sinon (démarrage, précédent/suivant), l'adresse n'est remplacée que s'il y a eu redirection.
   */
  #show(url, { redirectMode, focus, write = false }) {
    const resolved = this.#resolve(url);
    const finalUrl = resolved.url.pathname + resolved.url.search + resolved.url.hash;
    if (write) {
      this.#window.history[redirectMode === 'push' ? 'pushState' : 'replaceState'](null, '', finalUrl);
      this.#window.scrollTo?.(0, 0);
    } else if (resolved.redirected) {
      this.#window.history.replaceState(null, '', finalUrl);
    }
    this.#display(resolved, focus);
  }

  #match(url) {
    const query = parseQuery(url.search);
    for (const route of this.#routes) {
      const params = matchPath(route.path, url.pathname);
      if (params !== null) return { route, match: { path: url.pathname, url: url.pathname + url.search, params, query } };
    }
    return { route: null, match: { path: url.pathname, url: url.pathname + url.search, params: {}, query } };
  }

  #resolve(start) {
    let url = start;
    let redirected = false;
    const visited = [];
    for (let step = 0; step <= MAX_REDIRECTS; step += 1) {
      const { route, match } = this.#match(url);
      if (route === null || route.guard === undefined) return { route, match, url, redirected };
      const verdict = route.guard(match, this);
      if (verdict === true) return { route, match, url, redirected };
      if (typeof verdict !== 'string') throw new TypeError(`[nyx] la garde de « ${route.path} » doit renvoyer true ou une adresse`);
      visited.push(match.url);
      url = new URL(verdict, url);
      redirected = true;
    }
    throw new Error(`[nyx] redirections en boucle : ${visited.slice(0, 4).join(' → ')}…`);
  }

  #display({ route, match }, focus) {
    const view = route?.view ?? this.#notFound;
    const title = route === null
      ? this.#notFoundTitle
      : (typeof route.title === 'function' ? route.title(match) : route.title ?? '');
    this.current = { route, ...match };
    render(h(view, { key: route?.path ?? '#introuvable', params: match.params, query: match.query, url: match.url, router: this }), this.#container);
    this.#window.document.title = title === '' ? this.#appName : (this.#appName === '' ? title : `${title} – ${this.#appName}`);
    if (focus) focusHeading(this.#container);
  }
}
