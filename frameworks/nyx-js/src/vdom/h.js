import { refuse, warn, isDev } from '../config.js';
import { isComponentClass } from '../component/hooks.js';
import { isCustomProperty, propProblem } from './props.js';

/** Marque des nœuds virtuels : distingue un enfant h() d'un objet de props comme { type: 'checkbox' }. */
const VNODE = Symbol('nyx.vnode');

export const TEXT = '#text';

const TAG = /^[a-zA-Z][a-zA-Z0-9-]*$/;

export function isVNode(value) {
  return typeof value === 'object' && value !== null && value[VNODE] === true;
}

function isPlainObject(value) {
  if (typeof value !== 'object' || value === null || Array.isArray(value)) return false;
  const prototype = Object.getPrototypeOf(value);
  return prototype === Object.prototype || prototype === null;
}

export function text(value) {
  return { [VNODE]: true, type: TEXT, text: String(value), key: null, el: null };
}

/**
 * Décrit un élément : h('li', { key: 7, class: 'nyx-list__item' }, 'Sept'),
 * ou un composant : h(Countdown, { deadline }) (ses enfants arrivent dans props.children).
 * Sans props, le deuxième argument peut déjà être un enfant : h('p', 'Texte').
 *
 * @param {string | Function} type nom de l'élément HTML ou SVG, ou classe qui hérite de Component
 * @param {object | null} [props] attributs, propriétés, écouteurs (onClick…), style, ref, key
 * @param {...unknown} children chaînes, nombres, nœuds h(), tableaux ; null, false, true et undefined ne rendent rien
 */
export function h(type, props, ...children) {
  const component = isComponentClass(type);
  if (!component && (typeof type !== 'string' || !TAG.test(type))) {
    throw new TypeError(`[nyx] type d'élément invalide : ${typeof type === 'function' ? 'fonction ou classe qui n\'hérite pas de Component' : String(type)}`);
  }
  let given = props;
  if (given === null || given === undefined) {
    given = {};
  } else if (!isPlainObject(given) || isVNode(given)) {
    children.unshift(given);
    given = {};
  }

  const normalized = [];
  const unkeyedList = normalizeChildren(children, normalized, false);
  if (isDev()) checkKeys(component ? type.name : type, normalized, unkeyedList);

  if (component) {
    // Les props d'un composant lui appartiennent : elles seront contrôlées sur les éléments qu'il rend.
    const { key = null, ...rest } = given;
    return { [VNODE]: true, type, props: { ...rest, children: normalized }, key, children: [], el: null, instance: null };
  }
  const { key, cleaned } = cleanProps(given);

  return { [VNODE]: true, type, props: cleaned, key, children: normalized, el: null };
}

/** Retire la clé et les props refusées ; ne garde dans style que les propriétés personnalisées. */
function cleanProps(given) {
  const cleaned = {};
  let key = null;
  for (const [name, value] of Object.entries(given)) {
    if (name === 'key') {
      key = value ?? null;
      continue;
    }
    const problem = propProblem(name, value);
    if (problem !== null) {
      refuse(problem);
      continue;
    }
    cleaned[name] = name === 'style' && value !== null && value !== undefined ? cleanStyle(value) : value;
  }
  return { key, cleaned };
}

function cleanStyle(style) {
  const kept = {};
  for (const [name, value] of Object.entries(style)) {
    if (isCustomProperty(name)) {
      kept[name] = value;
    } else {
      refuse(`« style » n'accepte que des propriétés personnalisées (--nom), pas « ${name} » : toute valeur visuelle vient des tokens`);
    }
  }
  return kept;
}

/**
 * Aplatit les enfants dans `out`. Renvoie vrai si un tableau contenait un élément sans clé.
 */
function normalizeChildren(children, out, inList) {
  let unkeyed = false;
  for (const child of children) {
    if (child === null || child === undefined || typeof child === 'boolean') continue;
    if (typeof child === 'string' || typeof child === 'number') {
      out.push(text(child));
    } else if (Array.isArray(child)) {
      unkeyed = normalizeChildren(child, out, true) || unkeyed;
    } else if (isVNode(child)) {
      if (inList && child.type !== TEXT && child.key === null) unkeyed = true;
      out.push(child);
    } else {
      refuse(`enfant invalide (${typeof child}) : passer une chaîne, un nombre, un nœud h() ou un tableau`);
    }
  }
  return unkeyed;
}

function checkKeys(type, children, unkeyedList) {
  const seen = new Set();
  for (const child of children) {
    if (child.key === null) continue;
    if (seen.has(child.key)) {
      warn(`clé « ${String(child.key)} » en double dans <${type}> : chaque clé doit être unique parmi les enfants`);
    }
    seen.add(child.key);
  }
  if (unkeyedList) {
    warn(`liste d'éléments sans clé dans <${type}> : donner à chacun une clé stable (key), jamais son index`);
  }
}
