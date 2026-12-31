import { cellIdOf } from './board.js';
import { legalMoves } from './rules.js';
import { CHARACTERS, pieceName, placeName, trapOutcome } from './words.js';

/**
 * Aperçu des coups (US-10), calculé **sans appel au serveur** : les personnages du plateau et
 * la valeur du dé suffisent. Le serveur refait le calcul quand le coup est envoyé.
 *
 * L'ordre est celui de l'action automatique (règles § 8) : le personnage le plus avancé
 * d'abord ; à égalité, Cheval, Chevalier, Mage, Voleur (tri stable sur l'ordre des règles).
 *
 * @param {object} view vue de la partie (GameView)
 * @returns {{ character: string, from: number, to: number, captured: object | null, trap: object | null, fromCell: string, toCell: string }[]}
 *   vide hors de mon tour ou avant le lancer
 */
export function previewMoves(view) {
  const { board, turn, me } = view;
  if (!turn || turn.seat !== me.seat || turn.state !== 'move' || turn.dice === null) return [];
  return legalMoves(board.pieces, me.seat, turn.dice.value, { night: board.cycle.phase === 'night', jump: turn.jumpReady, traps: board.traps })
    .map((move) => {
      const { progress } = board.pieces.find((piece) => piece.seat === me.seat && piece.character === move.character);
      return {
        ...move,
        from: progress,
        fromCell: cellIdOf(me.seat, move.character, progress),
        toCell: cellIdOf(me.seat, move.character, move.to),
      };
    })
    .sort((a, b) => b.from - a.from);
}

/** « Chevalier : case 18 → case 23, capture du Mage vert (V) » (composants.md, L10). */
export function moveLabel(seat, { character, from, to, captured, trap }) {
  const target = placeName(seat, character, to);
  const path = from < 0 ? `sortir de la base → ${target}` : `${placeName(seat, character, from)} → ${target}`;
  return `${CHARACTERS[character].label} : ${path}${captured ? `, capture du ${pieceName(captured)}` : ''}${trap ? `. ${trapOutcome(seat, character, to, trap)}` : ''}`;
}
