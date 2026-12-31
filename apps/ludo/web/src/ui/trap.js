import { TRAPS, seatInfo } from '../game/words.js';
import { h } from '../nyx.js';

/**
 * Piège posé (règles § 6.1) : icône du piège dans un carré, lettre de son propriétaire dans une
 * pastille. Décoratif : c'est la case qui porte le nom.
 */
export function trapMarker({ ownerSeat, card }) {
  const { key, letter } = seatInfo(ownerSeat);
  return h('svg', { key: 'piege', class: `ludo-trap ludo-zone--${key}`, viewBox: '0 0 24 24', 'aria-hidden': 'true', focusable: 'false' },
    h('rect', { class: 'ludo-trap__tile', x: '2', y: '2', width: '18', height: '18', rx: '3' }),
    h('use', { class: 'ludo-trap__icon', href: `/assets/icons/icons.svg#${TRAPS[card].icon}`, x: '4.5', y: '4.5', width: '13', height: '13' }),
    h('circle', { class: 'ludo-piece__badge', cx: '19', cy: '19', r: '5' }),
    h('text', { class: 'ludo-piece__letter', x: '19', y: '19.3' }, letter));
}
