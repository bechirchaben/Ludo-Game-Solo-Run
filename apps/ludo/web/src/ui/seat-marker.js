import { h } from '../nyx.js';

/**
 * Les quatre sièges (charte § 3.4) : couleur, forme et lettre. Une seule des trois suffit à
 * reconnaître un siège ; l'information ne dépend donc jamais de la couleur seule.
 */
export const SEATS = {
  red: { key: 'rouge', label: 'Rouge', letter: 'R' },
  green: { key: 'vert', label: 'Vert', letter: 'V' },
  yellow: { key: 'jaune', label: 'Jaune', letter: 'J' },
  blue: { key: 'bleu', label: 'Bleu', letter: 'B' },
};

/** Formes dans un carré de 24 : cercle, triangle (pointe en haut), carré, losange. */
export const SHAPES = {
  rouge: () => h('circle', { class: 'ludo-seat__shape', cx: '12', cy: '12', r: '10.5' }),
  vert: () => h('path', { class: 'ludo-seat__shape', d: 'M12 1.5 L22.5 21.5 L1.5 21.5 Z' }),
  jaune: () => h('rect', { class: 'ludo-seat__shape', x: '2', y: '2', width: '20', height: '20' }),
  bleu: () => h('path', { class: 'ludo-seat__shape', d: 'M12 0.75 L23.25 12 L12 23.25 L0.75 12 Z' }),
};

/**
 * Marqueur de siège (liste des joueurs, légende, classement) : la forme colorée, avec la
 * lettre dedans. Décoratif (aria-hidden) : la couleur est écrite à côté, en texte.
 *
 * @param {'red' | 'green' | 'yellow' | 'blue'} color couleur de l'API
 */
export function seatMarker(color) {
  const seat = SEATS[color] ?? SEATS.red;
  return h('svg', { class: `ludo-seat ludo-seat--${seat.key}`, viewBox: '0 0 24 24', 'aria-hidden': 'true', focusable: 'false' },
    SHAPES[seat.key](),
    // Le triangle a son centre de gravité plus bas : sa lettre descend un peu.
    h('text', { class: 'ludo-seat__letter', x: '12', y: seat.key === 'vert' ? '15.5' : '12.5' }, seat.letter));
}
