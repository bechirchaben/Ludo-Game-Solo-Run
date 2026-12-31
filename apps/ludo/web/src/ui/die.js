import { h } from '../nyx.js';

/** Points allumés d'une face, sur une grille de 3 × 3. */
const PIPS = { 1: [4], 2: [0, 8], 3: [0, 4, 8], 4: [0, 2, 6, 8], 5: [0, 2, 4, 6, 8], 6: [0, 2, 3, 5, 6, 8] };

/**
 * Dé (composants.md, L6) : la face à points et la valeur écrite. La valeur vient du serveur.
 *
 * @param {{ raw: number, value: number, forced?: boolean } | null} dice
 */
export function die(dice) {
  const text = dice === null ? 'Dé : pas encore lancé'
    : `Dé : ${dice.raw === dice.value ? dice.value : `${dice.raw} → ${dice.value} (maudit)`}${dice.forced ? ', valeur choisie' : ''}`;
  const face = dice === null
    ? h('span', { class: 'ludo-die ludo-die--empty', 'aria-hidden': 'true' }, '?')
    : h('span', { class: 'ludo-die', 'aria-hidden': 'true' },
      Array.from({ length: 9 }, (_, i) => h('span', { key: i, class: PIPS[dice.value].includes(i) ? 'ludo-die__pip' : '' })));
  return h('p', { class: 'ludo-die-row' }, face, h('span', null, text));
}
