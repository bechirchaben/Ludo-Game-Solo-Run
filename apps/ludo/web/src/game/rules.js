/**
 * Règles de déplacement (règles § 2 à 5), partie pure : elles servent à l'aperçu des coups,
 * calculé sans appel au serveur. Le serveur refait toujours le calcul et décide seul.
 *
 * Même logique que `Ludo\Rules\MoveRules` (PHP). Les deux passent les cas de
 * apps/ludo/shared/rule-cases.json : une divergence fait échouer un test (risque R06).
 */

export const TRACK_LENGTH = 52;
export const BASE = -1;
export const LAST_ON_TRACK = 50;
export const FINISH = 56;
const EXIT_VALUE = 6;
export const HAND_LIMIT = 4;

/** Case de départ de chaque place : Rouge, Vert, Jaune, Bleu (§ 2.2). */
export const START_SQUARES = { 1: 0, 2: 13, 3: 26, 4: 39 };
export const SAFE_SQUARES = new Set([0, 8, 13, 21, 26, 34, 39, 47]);

/** Ordre des personnages dans la liste des coups. */
export const CHARACTERS = ['horse', 'knight', 'mage', 'thief'];

/** Case absolue du circuit (0 à 51), ou null en base, dans le couloir et à l'arrivée (§ 2.3). */
export function squareOf(seat, progress) {
  return progress >= 0 && progress <= LAST_ON_TRACK ? (START_SQUARES[seat] + progress) % TRACK_LENGTH : null;
}

/** Distance entre deux cases du circuit, dans le sens le plus court (§ 2.4). */
export function squareDistance(a, b) {
  const gap = Math.abs(a - b);
  return Math.min(gap, TRACK_LENGTH - gap);
}

/** Valeur du dé : le tirage, divisé par 2 (arrondi au supérieur) si le joueur est maudit (§ 4.4). */
export function dieValue(raw, cursed) {
  return cursed ? Math.ceil(raw / 2) : raw;
}

/**
 * Cases parcourues (§ 4.4) : la valeur du dé, plus une pour le Cheval si elle est impaire
 * (Trot), plus une pour le Voleur la nuit (Marche Ombragée).
 */
function distance(character, value, night) {
  if (character === 'horse') return value + value % 2;
  return character === 'thief' && night ? value + 1 : value;
}

/** Un 6 ou une capture donnent un seul lancer supplémentaire (§ 4.3). */
export function grantsExtraRoll(value, captured) {
  return value === EXIT_VALUE || captured;
}

/** Une main pleine ne pioche pas (§ 4.3). */
export function drawsCard(handCount) {
  return handCount < HAND_LIMIT;
}

/**
 * Coups légaux d'un joueur (§ 5.1), au plus un par personnage.
 *
 * @param {{ seat: number, character: string, progress: number }[]} pieces
 * @param {{ night?: boolean, jump?: boolean }} situation Tour Nocturne ; Saut d'Obstacle joué à ce tour
 * @returns {{ character: string, to: number, captured: { seat: number, character: string } | null }[]}
 */
export function legalMoves(pieces, seat, value, { night = false, jump = false } = {}) {
  const own = pieces.filter((piece) => piece.seat === seat);
  return CHARACTERS.flatMap((character) => {
    const piece = own.find((candidate) => candidate.character === character);
    const move = piece === undefined ? null : moveOf(pieces, piece, value, { night, jump });
    return move === null ? [] : [move];
  });
}

/**
 * Suite d'un lancer (§ 4.3) : troisième 6 (le tour finit), aucun coup, ou choix d'un coup.
 *
 * @returns {{ value: number, outcome: 'three_sixes' | 'no_move' | 'move', moves: object[] }}
 */
export function afterRoll({ pieces, seat, raw, cursed, consecutiveSixes, night, jump }) {
  const value = dieValue(raw, cursed);
  if (value === EXIT_VALUE && consecutiveSixes === 2) return { value, outcome: 'three_sixes', moves: [] };
  const moves = legalMoves(pieces, seat, value, { night, jump });
  return { value, outcome: moves.length > 0 ? 'move' : 'no_move', moves };
}

/** Coup d'un personnage, ou null s'il est illégal. */
function moveOf(pieces, piece, value, { night, jump }) {
  if (piece.progress === BASE && value !== EXIT_VALUE) return null;
  // Le 6 est consommé par la sortie : le personnage est posé sur sa case de départ.
  const to = piece.progress === BASE ? 0 : piece.progress + distance(piece.character, value, night);
  // Arrivée exacte seulement ; un personnage déjà arrivé dépasse toujours.
  if (to > FINISH) return null;

  // Saut d'Obstacle : le Cheval franchit un blocage, un seul, sans pouvoir s'y arrêter (§ 3.2).
  let jumps = jump && piece.character === 'horse' ? 1 : 0;
  for (let step = piece.progress + 1; step <= to; step += 1) {
    if (isBlocked(pieces, piece.seat, squareOf(piece.seat, step))) {
      if (jumps === 0 || step === to) return null;
      jumps -= 1;
    }
  }
  const square = squareOf(piece.seat, to);
  const present = occupants(pieces, square);
  if (present.filter((other) => other.seat === piece.seat).length === 2) return null;

  const target = SAFE_SQUARES.has(square) ? undefined : present.find((other) => other.seat !== piece.seat);
  if (target === undefined) return { character: piece.character, to, captured: null };
  // Armure Lourde : un Chevalier ne se capture par déplacement qu'avec un 6 (§ 3.1).
  if (target.character === 'knight' && value !== EXIT_VALUE) return null;
  return { character: piece.character, to, captured: { seat: target.seat, character: target.character } };
}

/** Personnages présents sur une case du circuit ; aucun hors du circuit (square null). */
function occupants(pieces, square) {
  return square === null ? [] : pieces.filter((piece) => squareOf(piece.seat, piece.progress) === square);
}

/** Vrai si deux personnages d'un même adversaire occupent la case. */
function isBlocked(pieces, seat, square) {
  const seats = occupants(pieces, square).map((piece) => piece.seat).filter((other) => other !== seat);
  return new Set(seats).size < seats.length;
}
