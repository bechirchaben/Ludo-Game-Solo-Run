import {
  DEPTH, MOUNTED, RENDER, RENDERED, UNMOUNT, UPDATED, isComponentClass,
} from '../component/hooks.js';
import { diff } from './diff.js';
import { TEXT } from './h.js';
import { PROPERTY_PROPS, eventType, isEventProp } from './props.js';
import { checkComponentProps } from '../types/types.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

/** Gestionnaires courants de chaque élément : type d'événement → fonction. */
const handlers = new WeakMap();

/** Dernier arbre rendu dans chaque conteneur, pour render(). */
const trees = new WeakMap();

/**
 * Un seul écouteur par type et par élément : il appelle le gestionnaire courant.
 * Changer de gestionnaire à chaque rendu ne retire ni ne rajoute d'écouteur.
 */
function dispatch(event) {
  handlers.get(event.currentTarget)?.get(event.type)?.(event);
}

function setHandler(el, type, handler) {
  let current = handlers.get(el);
  if (handler === null || handler === undefined) {
    if (current?.delete(type)) el.removeEventListener(type, dispatch);
    return;
  }
  if (current === undefined) {
    current = new Map();
    handlers.set(el, current);
  }
  if (!current.has(type)) el.addEventListener(type, dispatch);
  current.set(type, handler);
}

/** Applique une prop (hors ref et style). Seul setAttribute est utilisé : jamais innerHTML. */
function setProp(el, name, value) {
  if (isEventProp(name)) {
    setHandler(el, eventType(name), value);
  } else if (PROPERTY_PROPS.has(name)) {
    const next = name === 'value' ? String(value ?? '') : Boolean(value);
    if (el[name] !== next) el[name] = next;
  } else if (name === 'innerHTML' || name === 'outerHTML') {
    // Défense en profondeur : h() les a déjà refusées.
  } else if (value === null || value === undefined || value === false) {
    el.removeAttribute(name);
  } else {
    el.setAttribute(name, value === true ? '' : String(value));
  }
}

/** Style par l'objet element.style (CSSOM) : la CSP (style-src 'self') bloque l'attribut style. */
function applyStyle(el, set, remove) {
  for (const name of remove) el.style.removeProperty(name);
  for (const [name, value] of Object.entries(set)) {
    if (value === null || value === undefined) el.style.removeProperty(name);
    else el.style.setProperty(name, String(value));
  }
}

/** Nœud réel d'un nœud virtuel ; pour un composant, celui de l'arbre qu'il a rendu. */
function nodeOf(vnode) {
  return vnode.instance ? nodeOf(vnode.instance[RENDERED]) : vnode.el;
}

function childNamespace(parentEl) {
  return parentEl.namespaceURI === SVG_NS && parentEl.localName !== 'foreignObject' ? SVG_NS : null;
}

/**
 * Crée le nœud réel d'un nœud virtuel et de ses enfants (détaché du document).
 * Les enfants sont créés avant les props : la valeur d'un <select> exige ses <option>.
 * Les effets (ref, onMount) sont mis de côté : ils s'exécutent une fois le nœud inséré,
 * enfants avant parents.
 */
function createNode(vnode, doc, namespace, effects, owner) {
  if (isComponentClass(vnode.type)) {
    checkComponentProps(vnode.type, vnode.props);
    const instance = new vnode.type(vnode.props);
    instance[DEPTH] = owner === null ? 0 : owner[DEPTH] + 1;
    vnode.instance = instance;
    const tree = instance[RENDER]();
    instance[RENDERED] = tree;
    const el = createNode(tree, doc, namespace, effects, instance);
    effects.push(() => instance[MOUNTED]());
    return el;
  }
  if (vnode.type === TEXT) {
    vnode.el = doc.createTextNode(vnode.text);                // texte : jamais interprété comme du HTML
    return vnode.el;
  }
  const ns = vnode.type === 'svg' ? SVG_NS : namespace;
  const el = ns === null ? doc.createElement(vnode.type) : doc.createElementNS(ns, vnode.type);
  vnode.el = el;
  for (const child of vnode.children) el.appendChild(createNode(child, doc, childNamespace(el), effects, owner));
  for (const [name, value] of Object.entries(vnode.props)) {
    if (name === 'ref') {
      if (typeof value === 'function') effects.push(() => value(el));
    } else if (name === 'style') {
      applyStyle(el, value ?? {}, []);
    } else {
      setProp(el, name, value);
    }
  }
  return el;
}

/**
 * Sous-arbre retiré : chaque composant est démonté tout de suite (onUnmount, puis
 * nettoyage), du parent vers l'enfant ; les ref sont rappelées avec null à la fin du patch.
 */
function release(vnode, effects) {
  if (vnode.instance) {
    vnode.instance[UNMOUNT]();
    release(vnode.instance[RENDERED], effects);
    return;
  }
  if (vnode.type === TEXT) return;
  const ref = vnode.props.ref;
  if (typeof ref === 'function') effects.push(() => ref(null));
  for (const child of vnode.children) release(child, effects);
}

function applyProps(op, effects) {
  const el = op.node.el;
  for (const name of op.remove) setProp(el, name, PROPERTY_PROPS.has(name) && name !== 'value' ? false : null);
  for (const [name, value] of Object.entries(op.set)) setProp(el, name, value);
  if (op.style !== null) applyStyle(el, op.style.set, op.style.remove);
  if (op.ref !== null) {
    const { old: previous, new: next } = op.ref;
    if (previous !== null) effects.push(() => previous(null));
    if (next !== null) effects.push(() => next(el));
  }
}

/**
 * Applique au DOM réel les opérations produites par diff(). Les nœuds non concernés
 * ne sont pas touchés : focus, sélection et défilement restent en place.
 * Les effets (ref, onMount, onUpdate) sont exécutés à la fin, une fois le DOM à jour.
 */
export function patch(ops) {
  const effects = [];
  for (const op of ops) {
    switch (op.op) {
      case 'create': {
        const parentEl = op.parent.el;
        const el = createNode(op.node, parentEl.ownerDocument, childNamespace(parentEl), effects, op.owner ?? null);
        parentEl.insertBefore(el, op.before === null ? null : nodeOf(op.before));
        break;
      }
      case 'move':
        op.parent.el.insertBefore(nodeOf(op.node), op.before === null ? null : nodeOf(op.before));
        break;
      case 'remove': {
        const el = nodeOf(op.node);
        release(op.node, effects);
        el.parentNode?.removeChild(el);
        break;
      }
      case 'replace': {
        const oldEl = nodeOf(op.oldNode);
        release(op.oldNode, effects);
        const el = createNode(op.newNode, oldEl.ownerDocument, childNamespace(oldEl.parentNode), effects, op.owner ?? null);
        oldEl.parentNode.replaceChild(el, oldEl);
        break;
      }
      case 'text':
        op.node.el.data = op.text;
        break;
      case 'props':
        applyProps(op, effects);
        break;
      case 'updated': {
        const { instance, prevProps, prevState } = op;
        effects.push(() => instance[UPDATED](prevProps, prevState));
        break;
      }
      default:
        throw new Error(`[nyx] opération inconnue : ${String(op.op)}`);
    }
  }
  for (const effect of effects) effect();
}

/**
 * Crée le DOM d'un arbre virtuel et l'insère dans `parent` (avant `before`, ou à la fin).
 * @returns {Node} le nœud réel créé
 */
export function mount(vnode, parent, before = null) {
  const effects = [];
  const el = createNode(vnode, parent.ownerDocument, childNamespace(parent), effects, null);
  parent.insertBefore(el, before);
  for (const effect of effects) effect();
  return el;
}

/**
 * Affiche un arbre dans un conteneur : monté au premier appel, puis mis à jour par
 * diff et patch. render(null, conteneur) retire ce qui avait été rendu.
 * Un nœud virtuel ne sert qu'à un seul endroit à la fois.
 */
export function render(vnode, container) {
  const previous = trees.get(container) ?? null;
  const next = vnode ?? null;
  if (previous === null) {
    if (next !== null) mount(next, container);
  } else {
    patch(diff(previous, next));
  }
  if (next === null) trees.delete(container);
  else trees.set(container, next);
}
