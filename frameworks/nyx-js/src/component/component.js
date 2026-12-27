import { report, warn } from '../config.js';
import { diff } from '../vdom/diff.js';
import { patch } from '../vdom/dom.js';
import { isVNode, text } from '../vdom/h.js';
import {
  COMPONENT, DEPTH, DIRTY, MOUNTED, RENDER, RENDERED, RENDERED_STATE, RERENDER, UNMOUNT, UPDATED,
} from './hooks.js';
import { schedule } from './scheduler.js';

/** Ce que render() renvoie devient toujours un nœud : null, false ou true donnent un texte vide. */
function toRoot(tree) {
  if (tree === null || tree === undefined || typeof tree === 'boolean') return text('');
  if (typeof tree === 'string' || typeof tree === 'number') return text(tree);
  if (isVNode(tree)) return tree;
  throw new TypeError('[nyx] render() doit renvoyer un nœud h(), un texte ou null');
}

/**
 * Composant de nyx-js (nyx-js.md § 6) : props, état local, cycle de vie et nettoyage
 * automatique. Une classe hérite de Component et définit render().
 *
 * - setState(partiel) fusionne tout de suite et programme un rendu groupé (microtâche) ;
 * - onMount(), onUpdate(prevProps, prevState), onUnmount() : cycle de vie ;
 * - listen, after, every, connect, request : ressources retenues, libérées au démontage.
 *
 * @pattern Template Method — le framework pilote le cycle, la sous-classe remplit render() et les étapes
 */
export class Component {
  #cleanups = new Set();
  #mounted = false;
  #unmounted = false;

  constructor(props = {}) {
    this.props = props;
    this.state = {};
    this[RENDERED] = null;
    this[RENDERED_STATE] = null;
    this[DEPTH] = 0;
    this[DIRTY] = false;
  }

  /** Arbre virtuel du composant : fonction sans effet de bord de props et state. */
  render() {
    return null;
  }

  /** Appelée quand le parent redessine ; renvoyer false ignore ce rendu (vrai par défaut). */
  shouldUpdate(_nextProps, _nextState) {
    return true;
  }

  onMount() {}

  onUpdate(_prevProps, _prevState) {}

  onUnmount() {}

  /** Fusionne un objet partiel dans l'état ; un seul rendu par microtâche. */
  setState(partial) {
    if (this.#unmounted) {
      warn(`setState sur un composant démonté (${this.constructor.name}) : ignoré`);
      return;
    }
    if (partial === null || typeof partial !== 'object' || Array.isArray(partial)) {
      throw new TypeError('[nyx] setState attend un objet');
    }
    this.state = { ...this.state, ...partial };
    this.#invalidate();
  }

  /** addEventListener retenu ; la fonction renvoyée le retire tout de suite. */
  listen(target, type, handler, options) {
    if (this.#unmounted) return () => {};
    target.addEventListener(type, handler, options);
    return this.#keep(() => target.removeEventListener(type, handler, options));
  }

  /** setTimeout retenu, annulé au démontage. */
  after(ms, callback) {
    if (this.#unmounted) return () => {};
    let stop = null;
    const id = setTimeout(() => {
      stop();
      callback();
    }, ms);
    stop = this.#keep(() => clearTimeout(id));
    return stop;
  }

  /** setInterval retenu, annulé au démontage. */
  every(ms, callback) {
    if (this.#unmounted) return () => {};
    const id = setInterval(callback, ms);
    return this.#keep(() => clearInterval(id));
  }

  /**
   * Abonnement au store : le composant est redessiné quand selector(état) change (Object.is).
   * Renvoie une fonction qui lit la dernière valeur sélectionnée. À appeler dans le
   * constructeur ou onMount ; désabonnement au démontage.
   */
  connect(store, selector) {
    let current = selector(store.getState());
    if (this.#unmounted) return () => current;
    const unsubscribe = store.subscribe(() => {
      const next = selector(store.getState());
      if (Object.is(next, current)) return;
      current = next;
      this.#invalidate();
    });
    this.#keep(unsubscribe);
    return () => current;
  }

  /**
   * Requête suivie : start(signal) reçoit un AbortSignal, déclenché au démontage.
   * Renvoie ce que start renvoie (en général une promesse).
   */
  request(start) {
    const controller = new AbortController();
    if (this.#unmounted) {
      controller.abort();
      return start(controller.signal);
    }
    const entry = this.#keep(() => controller.abort());
    const result = start(controller.signal);
    const forget = () => this.#cleanups.delete(entry);
    Promise.resolve(result).then(forget, forget);
    return result;
  }

  #keep(cleanup) {
    let done = false;
    const entry = () => {
      if (done) return;
      done = true;
      this.#cleanups.delete(entry);
      cleanup();
    };
    this.#cleanups.add(entry);
    return entry;
  }

  #invalidate() {
    if (!this.#mounted || this[DIRTY]) return;
    this[DIRTY] = true;
    schedule(this);
  }

  [RENDER]() {
    this[DIRTY] = false;
    this[RENDERED_STATE] = this.state;
    return toRoot(this.render());
  }

  [MOUNTED]() {
    this.#mounted = true;
    this.onMount();
  }

  [UPDATED](prevProps, prevState) {
    this.onUpdate(prevProps, prevState);
  }

  /** Rendu groupé demandé par setState ou connect : diff de son propre sous-arbre, puis patch. */
  [RERENDER]() {
    if (!this.#mounted || !this[DIRTY]) return;
    const prevProps = this.props;
    const prevState = this[RENDERED_STATE];
    const previous = this[RENDERED];
    const next = this[RENDER]();
    const ops = diff(previous, next, this);
    this[RENDERED] = next;
    ops.push({ op: 'updated', instance: this, prevProps, prevState });
    patch(ops);
  }

  /** onUnmount, puis libération de tout ce qui a été retenu, même si onUnmount échoue. */
  [UNMOUNT]() {
    if (this.#unmounted) return;
    this.#unmounted = true;
    this.#mounted = false;
    this[DIRTY] = false;
    try {
      this.onUnmount();
    } catch (error) {
      report(error);
    }
    for (const entry of [...this.#cleanups].reverse()) {
      try {
        entry();
      } catch (error) {
        report(error);
      }
    }
  }
}

Component.prototype[COMPONENT] = true;
