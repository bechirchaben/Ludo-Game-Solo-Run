import { BASE, CHARACTERS, SAFE_SQUARES, TRACK_LENGTH, isOccupied, legalMoves, squareDistance, squareOf } from './rules.js';
import { isTargetable } from './targets.js';

/**
 * Cartes du Paquet Jour (règles § 6) : toutes les façons de jouer une carte, avec les
 * déplacements produits. Le client les propose sans appel au serveur ; le serveur refait le
 * calcul et décide seul.
 *
 * Même logique que `Ludo\Rules\CardRules` (PHP), avec les mêmes cas partagés (`RULE-CARD-`,
 * risque R06). Injouables ici : *Éclipse* et le Paquet Sombre, qui arrivent avec S3-08.
 */
const EXIT_VALUE = 6;
const PUSH = 2;
const STRIKE_RANGE = 3;
const TRAP_RANGE = 6;

/**
 * Façons de jouer une carte ; aucune : carte injouable pour l'instant.
 *
 * @param {{ card: string, seat: number, pieces: object[], traps: object[], cursed: Record<number, boolean>, bonusTurn: boolean, night?: boolean }} given
 *   cursed : joueurs encore en jeu, maudit ou non ; bonusTurn : pendant le tour bonus de Sprint Double
 * @returns {{ value?: number, square?: number, ownCharacter?: string, targetSeat?: number, targetCharacter?: string, moves: object[] }[]}
 */
export function cardPlays({ card, seat, pieces, traps, cursed, bonusTurn, night = false }) {
  switch (card) {
    case 'LOADED_DIE':
      return [1, 2, 3, 4, 5, 6].map((value) => ({ value, moves: [] }));
    case 'DOUBLE_SPRINT':
      return bonusTurn ? [] : [{ moves: [] }];
    case 'REINFORCEMENT':
      return exits(pieces, seat);
    case 'CURSED_ROLL':
      return Object.keys(cursed).map(Number).filter((target) => target !== seat && !cursed[target]).map((targetSeat) => ({ targetSeat, moves: [] }));
    case 'FORCE_PUSH':
      return enemies(pieces, seat, night).flatMap((target) => push(pieces, target));
    case 'STRIKE':
      return enemies(pieces, seat, night).filter((target) => isInFront(pieces, seat, target)).map((target) => onPiece(target, BASE));
    case 'PIT_TRAP':
    case 'SPIKE_TRAP':
      return freeSquares(pieces, traps, seat).map((square) => ({ square, moves: [] }));
    default:
      return [];
  }
}

/** Renfort : une sortie de base, possible dans les mêmes conditions qu'avec un 6. */
function exits(pieces, seat) {
  const inBase = CHARACTERS.filter((character) => pieces.some((piece) => piece.seat === seat && piece.character === character && piece.progress === BASE));
  return legalMoves(pieces, seat, EXIT_VALUE).filter(({ character }) => inBase.includes(character))
    .map(({ character }) => ({ ownCharacter: character, moves: [{ seat, character, to: 0 }] }));
}

/** Poussée de Force : 2 cases en arrière, seulement vers une case vide, même sécurisée. */
function push(pieces, target) {
  const to = Math.max(0, target.progress - PUSH);
  return isOccupied(pieces, squareOf(target.seat, to)) ? [] : [onPiece(target, to)];
}

/** Frappe : la cible est à 3 cases au plus devant un de mes personnages. */
function isInFront(pieces, seat, target) {
  const square = squareOf(target.seat, target.progress);
  return ownSquares(pieces, seat).some((own) => {
    const distance = squareDistance(own, square);
    return distance <= STRIKE_RANGE && (own + distance) % TRACK_LENGTH === square;
  });
}

/** Cases où poser un piège (§ 6.1) : libres, non sécurisées, à 6 cases au plus d'un de mes personnages. */
function freeSquares(pieces, traps, seat) {
  const from = ownSquares(pieces, seat);
  return Array.from({ length: TRACK_LENGTH }, (_, square) => square).filter((square) => from.some((own) => squareDistance(own, square) <= TRAP_RANGE)
    && !SAFE_SQUARES.has(square)
    && !traps.some((trap) => trap.square === square)
    && !isOccupied(pieces, square));
}

const ownSquares = (pieces, seat) => pieces.filter((piece) => piece.seat === seat).map((piece) => squareOf(seat, piece.progress)).filter((square) => square !== null);
const enemies = (pieces, seat, night) => pieces.filter((piece) => piece.seat !== seat && isTargetable(pieces, piece, night));
const onPiece = ({ seat, character }, to) => ({ targetSeat: seat, targetCharacter: character, moves: [{ seat, character, to }] });
