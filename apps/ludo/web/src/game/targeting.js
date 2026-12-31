import { abilityTargets, piecesInReach } from './abilities.js';
import { cellIdOf } from './board.js';
import { HAND_LIMIT, squareDistance, squareOf } from './rules.js';
import { playerName } from './story.js';
import { CHARACTERS, ownPieceName, pieceInSentence, placeName } from './words.js';

/**
 * Choix d'une capacité et de sa cible (composants.md, L9), sans DOM ni appel au serveur : ce que
 * chaque personnage peut faire, en toutes lettres, et les cases du plateau concernées.
 */

/** Pourquoi un personnage du circuit n'a aucune cible (règles § 3.2). */
const NO_TARGET = {
  knight: 'Aucun adversaire à viser sur une case voisine.',
  mage: 'Aucun personnage avec qui échanger, à 6 cases au plus.',
  thief: 'Aucun adversaire à viser à 4 cases au plus.',
};
const HAND_FULL = 'Votre main est pleine.';

/**
 * Les 4 personnages et leur capacité, pendant ma phase Action et tant qu'aucune n'est jouée.
 *
 * @param {object} view vue de la partie (GameView)
 * @returns {{ character: string, targets: object[], reason: string | null }[]} vide si aucune capacité n'est permise
 */
export function abilityOptions(view) {
  const { board, turn, me } = view;
  if (!turn || turn.seat !== me.seat || turn.state !== 'action' || turn.abilityUsed) return [];
  const { pieces } = board;
  const night = board.cycle.phase === 'night';
  const hands = Object.fromEntries(view.players.map((player) => [player.seat, player.cardCount]));
  return Object.keys(CHARACTERS).map((character) => {
    const { progress } = pieces.find((piece) => piece.seat === me.seat && piece.character === character) ?? { progress: -1 };
    const square = squareOf(me.seat, progress);
    const targets = abilityTargets({ pieces, seat: me.seat, character, hands, night })
      .map((target) => describe(view, { character, square, night }, target));
    let reason = null;
    if (square === null) reason = 'Il n\'est pas sur le circuit.';
    else if (targets.length === 0) reason = character === 'thief' && hands[me.seat] >= HAND_LIMIT ? HAND_FULL : NO_TARGET[character];
    return { character, targets, reason };
  });
}

/** Une cible : clé stable, texte, effet, cases à montrer et champs à envoyer au serveur. */
function describe(view, { character, square, night }, { seat, character: aimed, moves }) {
  const { pieces } = view.board;
  const action = { type: 'use_ability', character };
  if (seat === null) return { key: '', seat, character: aimed, name: '', inSentence: '', label: '', effect: CHARACTERS[character].ability.effect, cells: [], paths: [], action };

  const cellOf = (piece) => cellIdOf(piece.seat, piece.character, piece.progress);
  if (aimed === null) {
    const { cardCount } = view.players.find((player) => player.seat === seat);
    return {
      key: `${seat}-`, seat, character: null, name: playerName(view, seat), inSentence: playerName(view, seat),
      label: `${playerName(view, seat)}, ${cardCount} carte${cardCount > 1 ? 's' : ''}`,
      effect: 'Une carte tirée au hasard passe dans votre main.',
      cells: piecesInReach(pieces, view.me.seat, square, night).filter((piece) => piece.seat === seat).map(cellOf),
      paths: [], action: { ...action, targetSeat: seat },
    };
  }
  const at = (wanted) => pieces.find((piece) => piece.seat === wanted.seat && piece.character === wanted.character);
  const target = at({ seat, character: aimed });
  const name = ownPieceName(view.me.seat, target);
  const place = placeName(seat, aimed, target.progress);
  const distance = squareDistance(square, squareOf(seat, target.progress));
  return {
    key: `${seat}-${aimed}`, seat, character: aimed, name, inSentence: pieceInSentence(view.me.seat, target),
    label: `${upperFirst(name)}, ${place}${character === 'mage' ? `, à ${distance} case${distance > 1 ? 's' : ''}` : ''}`,
    effect: effectOf(view, character, target, moves),
    cells: [cellOf(target)],
    paths: moves.map((move) => ({ fromCell: cellOf(at(move)), toCell: cellIdOf(move.seat, move.character, move.to) })),
    action: { ...action, targetSeat: seat, targetCharacter: aimed },
  };
}

function effectOf(view, character, target, moves) {
  if (character === 'mage') {
    const [mage, other] = moves;
    return `Votre Mage va ${placeName(mage.seat, mage.character, mage.to)}, il va ${placeName(other.seat, other.character, other.to)}.`;
  }
  const [pushed, ...present] = moves;
  if (pushed.to >= 0) return `Recule ${placeName(pushed.seat, pushed.character, pushed.to)}.`;
  // Case occupée : le premier occupant dit laquelle.
  const occupant = view.board.pieces.find((piece) => piece.seat === present[0].seat && piece.character === present[0].character);
  const others = present.map((piece) => pieceInSentence(view.me.seat, piece)).join(' et ');
  return `${upperFirst(placeName(occupant.seat, occupant.character, occupant.progress))} occupée : retour à la base, avec ${others}.`;
}

/** Texte du bouton d'envoi : il résume l'action, ou dit ce qui manque. */
export function abilitySummary({ character, targets }, target) {
  if (targets.length === 0) return 'Aucune cible possible';
  if (target === null) return 'Choisissez une cible';
  const link = { horse: '', knight: ' sur ', mage: ' avec ', thief: ' contre ' }[character];
  return `Jouer ${CHARACTERS[character].ability.name}${link}${target.inSentence}`;
}

const upperFirst = (text) => text.charAt(0).toUpperCase() + text.slice(1);
