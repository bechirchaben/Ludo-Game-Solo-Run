import { DEPARTED, absence } from '../game/presence.js';
import { seatInfo } from '../game/words.js';
import { h } from '../nyx.js';
import { avatarBadge } from './avatar.js';
import { seatMarker } from './seat-marker.js';

/**
 * Liste des joueurs (L5) : siège, nombre de cartes, joueur dont c'est le tour, départs. Partagée
 * par l'écran de partie et par le rejeu.
 *
 * @param {{ players: object[], turn: object | null, me: { seat: number } }} view
 */
export function playersPanel(view, title = 'Joueurs') {
  return h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-joueurs' },
    h('h2', { id: 'titre-joueurs' }, title),
    h('ol', { class: 'ludo-seats' }, view.players.map((player) => {
      const { label, letter, key } = seatInfo(player.seat);
      const playing = view.turn?.seat === player.seat;
      const left = DEPARTED[player.status];
      const absent = absence(player);
      return h('li', { key: player.seat, class: `ludo-seats__item ludo-zone--${key}${playing ? ' ludo-seats__item--turn' : ''}`, 'aria-current': playing ? 'true' : null },
        seatMarker(player.color), avatarBadge(player.user.avatar, 'sm'),
        h('span', { class: 'ludo-seats__name' }, player.user.nickname, player.seat === view.me.seat ? ' (vous)' : ''),
        h('span', { class: 'ludo-muted' }, `${label} (${letter})`),
        h('span', { class: 'ludo-seats__chips' },
          left ? h('span', { class: 'nyx-badge nyx-badge--neutral' }, left)
            : view.turn && h('span', { class: 'nyx-badge nyx-badge--neutral' }, `${player.cardCount} carte${player.cardCount > 1 ? 's' : ''}`),
          playing ? h('span', { class: 'nyx-badge' }, 'À son tour') : null,
          absent ? h('span', { class: 'nyx-badge nyx-badge--warning' }, absent) : null,
          player.isCursed ? h('span', { class: 'nyx-badge' }, 'Maudit') : null,
          player.skipNextTurn ? h('span', { class: 'nyx-badge' }, 'Passera son tour') : null));
    })));
}
