import { cellIdOf } from './board.js';
import { cardPlays } from './card-plays.js';
import { cardInfo } from './cards.js';
import { playerName } from './story.js';
import { CHARACTERS, ownPieceName, pieceInSentence, placeName, squareNumber, upperFirst } from './words.js';

/**
 * Cartes de ma main (US-09), sans DOM ni appel au serveur : pour chacune, les choix possibles en
 * toutes lettres et les cases du plateau concernées, ou la raison qui l'empêche d'être jouée.
 */
const NIGHT_ONLY = 'Pas encore jouable : le Tour Nocturne arrive dans une prochaine version.';
const NO_SQUARE = 'Aucune case libre à 6 cases au plus d\'un de vos personnages.';
const NO_PLAY = {
  DOUBLE_SPRINT: 'Vous jouez déjà un tour bonus.',
  REINFORCEMENT: 'Aucun de vos personnages ne peut sortir de la base.',
  CURSED_ROLL: 'Vos adversaires sont déjà maudits.',
  FORCE_PUSH: 'Aucun adversaire à repousser.',
  STRIKE: 'Aucun adversaire à viser, 3 cases au plus devant vos personnages.',
  PIT_TRAP: NO_SQUARE,
  SPIKE_TRAP: NO_SQUARE,
};
const ALREADY_PLAYED = 'Une seule carte par tour : la vôtre est déjà jouée.';

/** Titre du groupe de choix. */
const CHOICES = {
  LOADED_DIE: 'Valeur du prochain lancer', REINFORCEMENT: 'Personnage à faire sortir', PIT_TRAP: 'Case du piège', SPIKE_TRAP: 'Case du piège',
};

/**
 * Les cartes de ma main, pendant ma phase Action.
 *
 * @param {object} view vue de la partie (GameView)
 * @returns {{ index: number, card: string, legend: string, note: string, targets: object[], reason: string | null }[]}
 *   vide quand aucune carte ne peut être jouée à ce moment ; index : rang dans la main, une carte peut y être deux fois
 */
export function cardOptions(view) {
  const { board, turn, me } = view;
  if (!turn || turn.seat !== me.seat || turn.state !== 'action') return [];
  const inGame = view.players.filter(({ status }) => status !== 'abandoned' && status !== 'excluded');
  const given = {
    seat: me.seat, pieces: board.pieces, traps: board.traps ?? [], bonusTurn: Boolean(turn.isBonusTurn), night: board.cycle.phase === 'night',
    cursed: Object.fromEntries(inGame.map((player) => [player.seat, Boolean(player.isCursed)])),
  };
  return me.hand.map((card, index) => {
    const targets = turn.cardPlayed ? [] : cardPlays({ card, ...given }).map((play) => describe(view, card, play));
    const reason = turn.cardPlayed ? ALREADY_PLAYED : NO_PLAY[card] ?? NIGHT_ONLY;
    return { index, card, legend: CHOICES[card] ?? 'Cible', note: noteOf(view, card), targets, reason: targets.length > 0 ? null : reason };
  });
}

/** Dé Pipé : un 6 choisi ne relance pas (règles § 6.2) ; la malédiction s'applique aussi (§ 4.4). */
function noteOf(view, card) {
  if (card !== 'LOADED_DIE') return '';
  return view.players.find((player) => player.seat === view.me.seat).isCursed
    ? 'Vous êtes maudit : la valeur choisie sera divisée par 2.'
    : 'Un 6 choisi peut faire sortir de la base, mais ne donne pas de lancer supplémentaire.';
}

/** Un choix : clé stable, texte, effet, cases à montrer, texte du bouton et champs à envoyer. */
function describe(view, card, { moves, ...choice }) {
  const { seat } = view.me;
  const { value, square, ownCharacter, targetSeat, targetCharacter } = choice;
  const play = `Jouer ${cardInfo(card).name}`;
  const target = { key: Object.values(choice).join('-'), name: '', label: '', effect: '', cells: [], paths: [], summary: play, action: { type: 'play_card', card, ...choice } };

  if (value !== undefined) return { ...target, label: String(value), summary: `${play} : ${value}` };
  if (square !== undefined) {
    const label = `Case ${squareNumber(square)}`;
    return { ...target, label, name: 'poser le piège ici', cells: [`track-${square}`], summary: `${play}, case ${squareNumber(square)}` };
  }
  if (ownCharacter === undefined && targetSeat === undefined) return target;
  if (ownCharacter === undefined && targetCharacter === undefined) {
    return { ...target, label: playerName(view, targetSeat), summary: `${play} contre ${playerName(view, targetSeat)}` };
  }

  const [move] = moves;
  const piece = view.board.pieces.find((other) => other.seat === move.seat && other.character === move.character);
  const name = ownPieceName(seat, piece);
  const place = placeName(piece.seat, piece.character, piece.progress);
  const cell = cellIdOf(piece.seat, piece.character, piece.progress);
  const shown = { ...target, name, cells: [cell], paths: [{ fromCell: cell, toCell: cellIdOf(piece.seat, piece.character, move.to) }] };
  if (ownCharacter !== undefined) {
    return { ...shown, label: CHARACTERS[ownCharacter].label, effect: `Sort de la base, ${placeName(seat, ownCharacter, move.to)}.`, summary: `${play} pour ${name}` };
  }
  return {
    ...shown, label: `${upperFirst(name)}, ${place}`, summary: `${play} sur ${pieceInSentence(seat, piece)}`,
    effect: move.to < 0 ? 'Retourne à sa base.' : `Recule ${placeName(piece.seat, piece.character, move.to)}.`,
  };
}

/** Pourquoi aucune carte ne peut être jouée, ou null. */
export function handReason(view, options) {
  if (options.length === 0) return 'Votre main est vide.';
  if (view.turn.cardPlayed) return 'Carte déjà jouée à ce tour : une seule par tour.';
  return options.some(({ targets }) => targets.length > 0) ? null : 'Aucune de vos cartes ne peut être jouée pour l\'instant.';
}
