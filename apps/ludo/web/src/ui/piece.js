import { seatInfo, CHARACTERS } from '../game/words.js';
import { h } from '../nyx.js';
import { SHAPES } from './seat-marker.js';

const SPRITE = '/assets/icons/icons.svg';

/** Place de l'icône dans la forme (carré de 24) ; le triangle est plus étroit en haut. */
const ICON_BOX = {
  rouge: { x: 5, y: 4.5, size: 14 }, vert: { x: 7, y: 9, size: 10 }, jaune: { x: 5, y: 4.5, size: 14 }, bleu: { x: 6.5, y: 6, size: 11 },
};

/**
 * Personnage (composants.md, L3) : forme et couleur du siège, icône du personnage, et lettre
 * du siège dans une pastille. Décoratif : c'est la case qui porte le nom.
 *
 * @param {{ seat: number, character: string }} piece
 * @param {boolean} movable peut jouer : contour en pointillé, en plus du texte
 */
export function pieceMarker({ seat, character }, movable = false) {
  const { key, letter } = seatInfo(seat);
  const { x, y, size } = ICON_BOX[key];
  return h('svg', {
    key: `${seat}-${character}`,
    class: `ludo-piece ludo-seat--${key}${movable ? ' ludo-piece--movable' : ''}`,
    viewBox: '0 0 24 24', 'aria-hidden': 'true', focusable: 'false',
  },
  SHAPES[key](),
  h('use', { class: 'ludo-piece__icon', href: `${SPRITE}#${CHARACTERS[character].icon}`, x: String(x), y: String(y), width: String(size), height: String(size) }),
  h('circle', { class: 'ludo-piece__badge', cx: '20', cy: '20', r: '5.5' }),
  h('text', { class: 'ludo-piece__letter', x: '20', y: '20.3' }, letter));
}
