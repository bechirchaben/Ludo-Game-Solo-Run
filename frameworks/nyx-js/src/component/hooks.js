/**
 * Clés internes partagées par Component, l'ordonnanceur et le DOM virtuel.
 * Ce sont des symboles : ils ne font pas partie de l'API publique et ne peuvent pas
 * entrer en collision avec les méthodes ou champs d'un composant.
 */
export const COMPONENT = Symbol('nyx.component');           // marque de Component.prototype
export const RENDER = Symbol('nyx.render');                 // render() normalisé, état mémorisé
export const RENDERED = Symbol('nyx.rendered');             // dernier arbre rendu
export const RENDERED_STATE = Symbol('nyx.renderedState');  // état au dernier rendu (prevState)
export const DEPTH = Symbol('nyx.depth');                   // profondeur : parents redessinés d'abord
export const DIRTY = Symbol('nyx.dirty');                   // rendu demandé, pas encore fait
export const RERENDER = Symbol('nyx.rerender');             // rendu groupé de l'ordonnanceur
export const MOUNTED = Symbol('nyx.mounted');               // appelé après insertion dans le DOM
export const UPDATED = Symbol('nyx.updated');               // appelé après une mise à jour du DOM
export const UNMOUNT = Symbol('nyx.unmount');               // onUnmount puis nettoyage

/** Vrai pour une classe qui hérite de Component. */
export function isComponentClass(type) {
  return typeof type === 'function' && type.prototype?.[COMPONENT] === true;
}
