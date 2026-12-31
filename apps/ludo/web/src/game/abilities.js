import { BASE, HAND_LIMIT, SAFE_SQUARES, TRACK_LENGTH, squareDistance, squareOf } from './rules.js';
import { isTargetable } from './targets.js';

/**
 * Capacités actives des personnages (règles § 3.2) : cibles possibles et effet de chacune. Le
 * client les propose sans appel au serveur ; le serveur refait le calcul et décide seul.
 *
 * Même logique que `Ludo\Rules\AbilityRules` (PHP), avec les mêmes cas partagés (`RULE-ABIL-`,
 * risque R06).
 */
const PUSH = 3;
const SWAP_RANGE = 6;
const STEAL_RANGE = 4;

/**
 * Cibles possibles de la capacité d'un personnage ; aucune : capacité impossible.
 *
 * @param {{ pieces: object[], seat: number, character: string, hands: Record<number, number>, night?: boolean }} given
 *   hands : nombre de cartes par place
 * @returns {{ seat: number | null, character: string | null, moves: { seat: number, character: string, to: number }[] }[]}
 *   Cheval : une entrée sans place ni personnage ; Voleur : une place, sans personnage
 */
export function abilityTargets({ pieces, seat, character, hands, night = false }) {
  const user = pieces.find((piece) => piece.seat === seat && piece.character === character);
  const square = user === undefined ? null : squareOf(seat, user.progress);
  if (square === null) return [];
  if (character === 'horse') return [{ seat: null, character: null, moves: [] }];
  if (character === 'knight') return pieces.flatMap((target) => push(pieces, seat, square, target, night));
  if (character === 'mage') return pieces.flatMap((target) => swap(pieces, user, square, target, night));
  if (hands[seat] >= HAND_LIMIT) return [];
  const victims = piecesInReach(pieces, seat, square, night).map((piece) => piece.seat).filter((victim) => hands[victim] > 0);
  return [...new Set(victims)].map((victim) => ({ seat: victim, character: null, moves: [] }));
}

/** Personnages adverses qui mettent leur joueur à portée du Vol à la Tire. */
export function piecesInReach(pieces, seat, square, night) {
  return pieces.filter((target) => target.seat !== seat && isTargetable(pieces, target, night)
    && squareDistance(square, squareOf(target.seat, target.progress)) <= STEAL_RANGE);
}

/** Coup de Bouclier : un adversaire adjacent recule de 3 cases. */
function push(pieces, seat, square, target, night) {
  if (target.seat === seat || !isTargetable(pieces, target, night)) return [];
  if (squareDistance(square, squareOf(target.seat, target.progress)) !== 1) return [];
  const to = Math.max(0, target.progress - PUSH);
  const arrival = squareOf(target.seat, to);
  const present = others(pieces, arrival, [target]);
  if (present.length > 0 && !SAFE_SQUARES.has(arrival)) {
    return [targetOf(target, [target, ...present].map((piece) => placed(piece, BASE)))];
  }
  return canShare(present, target.seat, arrival) ? [targetOf(target, [placed(target, to)])] : [];
}

/**
 * Échange Téléporté : le Mage et un autre personnage, à 6 cases au plus. Chacun avance ou recule
 * sur **son** trajet : personne ne passe par-dessus sa case de départ.
 */
function swap(pieces, mage, square, target, night) {
  const from = squareOf(target.seat, target.progress);
  if (from === null || (target.seat !== mage.seat && !isTargetable(pieces, target, night))) return [];
  const distance = squareDistance(square, from);
  // Distance 0 : le Mage lui-même, ou un allié sur sa case (l'échange n'aurait aucun effet).
  if (distance === 0 || distance > SWAP_RANGE) return [];
  const step = isAhead(square, from) ? distance : -distance;
  const [mageTo, targetTo] = [mage.progress + step, target.progress - step];
  if (squareOf(mage.seat, mageTo) === null || squareOf(target.seat, targetTo) === null) return [];
  const moving = [mage, target];
  return canShare(others(pieces, from, moving), mage.seat, from) && canShare(others(pieces, square, moving), target.seat, square)
    ? [targetOf(target, [placed(mage, mageTo), placed(target, targetTo)])]
    : [];
}

/** Vrai si la case b est devant la case a, par le chemin le plus court. */
const isAhead = (a, b) => (a + squareDistance(a, b)) % TRACK_LENGTH === b;

/** Jamais trois personnages du même joueur sur une case, ni deux joueurs ensemble hors d'une case sécurisée. */
function canShare(present, seat, square) {
  const allies = present.filter((piece) => piece.seat === seat).length;
  return allies < 2 && (allies === present.length || SAFE_SQUARES.has(square));
}

/** Personnages d'une case, sans ceux que la capacité déplace. */
const others = (pieces, square, moving) => pieces.filter((piece) => !moving.includes(piece) && squareOf(piece.seat, piece.progress) === square);

const placed = ({ seat, character }, to) => ({ seat, character, to });
const targetOf = ({ seat, character }, moves) => ({ seat, character, moves });
