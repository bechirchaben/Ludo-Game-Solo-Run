import { h } from '../nyx.js';
import { icon } from './icon.js';

/** Limite de durée (règles § 9.3). */
const MAX_ROUNDS = 40;

const isNight = ({ cycle }) => cycle.phase === 'night';

/** « Jour : tour de table 4 sur 40 ». */
export const cycleText = (board) => `${isNight(board) ? 'Nuit' : 'Jour'} : tour de table ${Math.max(1, board.round)} sur ${MAX_ROUNDS}`;

/** Bandeau jour / nuit (L12). */
export const cycleBanner = (board) => h('p', { class: 'ludo-cycle' }, icon(isNight(board) ? 'lune' : 'soleil'), cycleText(board));
