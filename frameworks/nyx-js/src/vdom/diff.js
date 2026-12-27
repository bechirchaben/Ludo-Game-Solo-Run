import { RENDER, RENDERED, RENDERED_STATE, isComponentClass } from '../component/hooks.js';
import { TEXT } from './h.js';
import { longestIncreasingSubsequence } from './lis.js';
import { PROPERTY_PROPS } from './props.js';
import { checkComponentProps } from '../types/types.js';

/**
 * Compare deux arbres virtuels et renvoie la liste des opérations à appliquer au DOM.
 *
 * Fonction pure vis-à-vis du DOM : elle n'y touche jamais. Elle reporte seulement sur
 * le nouvel arbre la référence au nœud réel de chaque nœud apparié (`el`), pour que les
 * opérations désignent les nœuds par référence. L'ancien arbre n'est pas modifié.
 * Pour un composant conservé, elle lui passe ses nouvelles props et appelle son render().
 *
 * Opérations : create, remove, replace, text, props, move (nyx-js.md § 5.1), et updated
 * (onUpdate d'un composant, appelé par patch une fois le DOM à jour).
 *
 * @param {object} oldNode arbre déjà monté (chaque nœud a son `el`)
 * @param {object | null} newNode nouvel arbre, ou null pour tout retirer
 * @param {object | null} [owner] composant dont l'arbre est comparé (profondeur des nouveaux composants)
 * @returns {object[]}
 */
export function diff(oldNode, newNode, owner = null) {
  const ops = [];
  if (newNode === null || newNode === undefined) {
    ops.push({ op: 'remove', node: oldNode });
  } else {
    diffNode(oldNode, newNode, ops, owner);
  }
  return ops;
}

function diffNode(oldNode, newNode, ops, owner) {
  if (oldNode.type !== newNode.type || oldNode.key !== newNode.key) {
    ops.push({ op: 'replace', oldNode, newNode, owner });    // type ou identité différents : on remplace
    return;
  }
  if (isComponentClass(newNode.type)) {
    updateComponent(oldNode, newNode, ops);
    return;
  }
  newNode.el = oldNode.el;                                    // même nœud réel, réutilisé
  if (newNode.type === TEXT) {
    if (oldNode.text !== newNode.text) ops.push({ op: 'text', node: newNode, text: newNode.text });
    return;
  }
  const changes = diffProps(oldNode.props, newNode.props);
  if (changes !== null) ops.push({ op: 'props', node: newNode, ...changes });
  diffChildren(oldNode, newNode, ops, owner);
}

/**
 * Même classe à la même place : l'instance est conservée, reçoit les nouvelles props et
 * garde son état. shouldUpdate() peut ignorer le rendu ; un setState en attente reste
 * alors marqué, et l'ordonnanceur dessine le composant dans la même salve.
 */
function updateComponent(oldNode, newNode, ops) {
  const instance = oldNode.instance;
  checkComponentProps(newNode.type, newNode.props);
  newNode.instance = instance;
  if (!instance.shouldUpdate(newNode.props, instance.state)) {
    instance.props = newNode.props;
    return;
  }
  const prevProps = instance.props;
  const prevState = instance[RENDERED_STATE];
  instance.props = newNode.props;
  const previous = instance[RENDERED];
  const next = instance[RENDER]();
  diffNode(previous, next, ops, instance);
  instance[RENDERED] = next;
  ops.push({ op: 'updated', instance, prevProps, prevState });
}

/**
 * Différence des props : { set, remove, style, ref }, ou null si rien ne change.
 * value, checked, selected et disabled sont toujours rappelés : l'utilisateur a pu modifier
 * le champ depuis le dernier rendu, et c'est l'arbre virtuel qui fait foi.
 */
function diffProps(oldProps, newProps) {
  const set = {};
  const remove = [];
  let style = null;
  let ref = null;

  for (const [name, value] of Object.entries(newProps)) {
    if (name === 'ref') {
      if (value !== oldProps.ref) ref = { old: oldProps.ref ?? null, new: value ?? null };
    } else if (name === 'style') {
      style = diffStyle(oldProps.style ?? {}, value ?? {});
    } else if (PROPERTY_PROPS.has(name) || !Object.is(oldProps[name], value)) {
      set[name] = value;
    }
  }
  for (const name of Object.keys(oldProps)) {
    if (Object.hasOwn(newProps, name)) continue;
    if (name === 'ref') ref = { old: oldProps.ref ?? null, new: null };
    else if (name === 'style') style = diffStyle(oldProps.style ?? {}, {});
    else remove.push(name);
  }

  const changed = Object.keys(set).length > 0 || remove.length > 0 || style !== null || ref !== null;
  return changed ? { set, remove, style, ref } : null;
}

function diffStyle(oldStyle, newStyle) {
  const set = {};
  const remove = [];
  for (const [name, value] of Object.entries(newStyle)) {
    if (!Object.is(oldStyle[name], value)) set[name] = value;
  }
  for (const name of Object.keys(oldStyle)) {
    if (!Object.hasOwn(newStyle, name)) remove.push(name);
  }
  return Object.keys(set).length > 0 || remove.length > 0 ? { set, remove } : null;
}

/** Identité d'un enfant : sa clé, sinon sa position parmi les enfants affichés. */
function identity(child, index) {
  return child.key ?? `#${index}`;
}

/**
 * Comparaison des enfants par clé (nyx-js.md § 5.3, ADR 001).
 * Passe 1 : appariement par identité, puis comparaison des paires.
 * Passe 2 : de droite à gauche, création des nouveaux et déplacement de ceux qui ne sont
 * pas dans la plus longue sous-suite croissante des anciens index.
 */
function diffChildren(oldParent, newParent, ops, owner) {
  const oldChildren = oldParent.children;
  const newChildren = newParent.children;
  const oldIndexByIdentity = new Map(oldChildren.map((child, index) => [identity(child, index), index]));
  const matchedOldIndex = new Array(newChildren.length).fill(-1);   // -1 : enfant nouveau
  const reused = new Set();

  newChildren.forEach((child, newIndex) => {
    const oldIndex = oldIndexByIdentity.get(identity(child, newIndex));
    // Une clé en double ne réutilise jamais deux fois le même nœud réel : le second est créé.
    if (oldIndex === undefined || reused.has(oldIndex) || oldChildren[oldIndex].type !== child.type) return;
    matchedOldIndex[newIndex] = oldIndex;
    reused.add(oldIndex);
    diffNode(oldChildren[oldIndex], child, ops, owner);
  });

  oldChildren.forEach((child, index) => {
    if (!reused.has(index)) ops.push({ op: 'remove', node: child });
  });

  const stay = longestIncreasingSubsequence(matchedOldIndex.filter((index) => index !== -1));
  let anchor = null;                                                 // on place de droite à gauche
  for (let newIndex = newChildren.length - 1; newIndex >= 0; newIndex -= 1) {
    const child = newChildren[newIndex];
    const oldIndex = matchedOldIndex[newIndex];
    if (oldIndex === -1) ops.push({ op: 'create', parent: newParent, node: child, before: anchor, owner });
    else if (!stay.has(oldIndex)) ops.push({ op: 'move', parent: newParent, node: child, before: anchor });
    anchor = child;                                                  // le précédent s'insère avant celui-ci
  }
}
