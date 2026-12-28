import { h } from '../nyx.js';

const SPRITE = '/assets/icons/icons.svg';

/**
 * Icône du sprite (charte § 5.2). Toujours décorative : le sens est porté par le texte
 * voisin, jamais par l'icône seule (aria-hidden).
 */
export function icon(name, extraClass = '') {
  return h('svg', { class: `ludo-icon ${extraClass}`.trim(), 'aria-hidden': 'true', focusable: 'false' },
    h('use', { href: `${SPRITE}#${name}` }));
}
