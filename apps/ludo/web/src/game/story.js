import { cardInfo } from './cards.js';
import { CHARACTERS, pieceInSentence, pieceName, placeName, seatInfo, squareNumber, trapOutcome } from './words.js';

/**
 * Le récit de la partie, sans DOM : phrase de chaque événement (journal), annonces entre deux
 * états, consigne du tour et messages de refus.
 */
const playerAt = (view, seat) => view.players.find((player) => player.seat === seat);

/** « Noé (J) » ; « Vous » pour le joueur qui regarde. */
export const playerName = (view, seat) => (seat === view.me.seat ? 'Vous' : `${playerAt(view, seat).user.nickname} (${seatInfo(seat).letter})`);

const END_REASONS = {
  pieces_arrived: 'deux personnages d\'un joueur sont arrivés',
  round_limit: 'la limite de tours de table est atteinte',
  last_player_standing: 'il ne reste qu\'un joueur',
};
export const endReason = (reason) => END_REASONS[reason] ?? 'la partie est terminée';

function moved(view, seat, { character, to, captured, trap }, automatic) {
  const mine = seat === view.me.seat;
  const who = mine ? `Votre ${CHARACTERS[character].label}` : `Le ${pieceName({ seat, character })}`;
  const place = placeName(seat, character, to);
  let action = `va ${place}`;
  if (to === 0) action = `sort de la base, ${place}`;
  else if (place === 'arrivée') action = 'est arrivé';
  else if (place.startsWith('couloir')) action = `avance dans son ${place}`;
  return `${who} ${action}${captured ? ` et capture ${captured.seat === view.me.seat ? 'votre' : 'le'} ${captured.seat === view.me.seat ? CHARACTERS[captured.character].label : pieceName(captured)}` : ''}${automatic}.${trap ? ` ${trapOutcome(seat, character, to, trap)}.` : ''}`;
}

const withArticle = (view, piece) => pieceInSentence(view.me.seat, piece);
const enumerate = (items) => (items.length > 1 ? `${items.slice(0, -1).join(', ')} et ${items.at(-1)}` : items[0]);

/**
 * Capacité jouée. La carte volée n'est pas dans l'événement, public : seuls le voleur et le volé
 * la reçoivent (`me.lastStolenCard`), et pour leur dernier vol seulement.
 */
function abilityUsed(view, event) {
  const { seat, params } = event;
  const { character, targetSeat, targetCharacter, moves = [] } = params;
  const who = withArticle(view, { seat, character });
  const place = (move) => placeName(move.seat, move.character, move.to);
  let action;
  if (character === 'horse') action = `${who} peut franchir un blocage à ce tour.`;
  else if (character === 'knight') {
    const target = withArticle(view, { seat: targetSeat, character: targetCharacter });
    action = moves[0].to >= 0 ? `${who} repousse ${target} ${place(moves[0])}.`
      : `${who} repousse ${target}. Retour à la base pour ${enumerate(moves.map((move) => withArticle(view, move)))}.`;
  } else if (character === 'mage') action = `${moves.map((move) => `${withArticle(view, move)} va ${place(move)}`).join(', ')}.`;
  else {
    const robbed = targetSeat === view.me.seat;
    const last = view.recentEvents.findLast((other) => isMyTheft(view, other));
    const card = view.me.lastStolenCard && last?.seq === event.seq ? ` : ${cardInfo(view.me.lastStolenCard).name}` : '';
    action = `${who} ${robbed ? 'vous vole une carte' : `vole une carte à ${playerName(view, targetSeat)}`}${card}.`;
  }
  return `${CHARACTERS[character].ability.name} : ${action}`;
}
const isMyTheft = (view, { type, seat, params }) => type === 'ability_used' && params.character === 'thief' && [seat, params.targetSeat].includes(view.me.seat);

/** Carte jouée : publique, avec ce qu'elle vise. */
function cardPlayed(view, { seat, params }) {
  const { card, value, square, targetSeat, moves = [] } = params;
  const mine = seat === view.me.seat;
  const who = `${playerName(view, seat)} ${mine ? 'jouez' : 'joue'} ${cardInfo(card).name}`;
  const [move] = moves;
  let effect = '';
  if (value !== undefined) effect = ` : ${value} au prochain lancer`;
  else if (square !== undefined) effect = `, case ${squareNumber(square)}`;
  else if (card === 'DOUBLE_SPRINT') effect = ' : un tour bonus suivra celui-ci';
  else if (card === 'CURSED_ROLL') effect = ` : ${targetSeat === view.me.seat ? 'votre prochain lancer' : `le prochain lancer de ${playerName(view, targetSeat)}`} sera divisé par 2`;
  else if (move !== undefined) {
    const place = placeName(move.seat, move.character, move.to);
    let action = `recule ${place}`;
    if (move.to < 0) action = 'retourne à la base';
    else if (card === 'REINFORCEMENT') action = `sort de la base, ${place}`;
    effect = ` : ${withArticle(view, move)} ${action}`;
  }
  return `${who}${effect}.`;
}

/** Phrase d'un événement public, ou null s'il n'apprend rien (fin de tour normale). */
export function eventSentence(view, event) {
  const { type, seat, params = {}, isAutomatic } = event;
  const mine = seat === view.me.seat;
  const name = seat === null ? '' : playerName(view, seat);
  const automatic = isAutomatic ? ' (automatique)' : '';
  switch (type) {
    case 'game_started': {
      const first = params.firstSeat;
      return `La partie commence : ${first === view.me.seat ? 'vous jouez' : `${playerName(view, first)} joue`} en premier.`;
    }
    case 'card_drawn':
      return mine ? 'Vous piochez une carte.' : `${name} pioche une carte.`;
    case 'dice_rolled': {
      const cursed = params.raw === params.value ? '' : `, réduit à ${params.value}`;
      return `${name} ${diceVerb(mine, params.forced)} ${params.raw}${cursed}${automatic}.`;
    }
    case 'card_played':
      return cardPlayed(view, event);
    case 'turn_skipped':
      return `Fosse Piégée : ${mine ? 'votre tour' : `le tour de ${name}`} est passé.`;
    case 'ability_used':
      return abilityUsed(view, event);
    case 'piece_moved':
      return moved(view, seat, params, automatic);
    case 'turn_ended':
      if (params.reason === 'no_move') return `Aucun déplacement possible : ${mine ? 'votre tour' : `le tour de ${name}`} passe.`;
      if (params.reason === 'three_sixes') return `Troisième 6 de suite : ${mine ? 'votre tour' : `le tour de ${name}`} s'arrête.`;
      return null;
    case 'player_abandoned':
      return mine ? 'Vous avez abandonné.' : `${name} abandonne.`;
    case 'player_excluded':
      return mine ? 'Vous ne jouez plus : 3 tours automatiques de suite.' : `${name} ne joue plus : 3 tours automatiques de suite.`;
    case 'game_finished':
      return `Partie terminée : ${endReason(params.endReason)}.`;
    default:
      return null;
  }
}

const diceVerb = (mine, forced) => {
  if (forced) return mine ? 'choisissez' : 'choisit';
  return mine ? 'lancez' : 'lance';
};

/** Journal : les événements qui ont une phrase, du plus ancien au plus récent. */
export function journal(view) {
  return view.recentEvents
    .map((event) => ({ seq: event.seq, text: eventSentence(view, event) }))
    .filter(({ text }) => text !== null);
}

/** Consigne affichée dans la barre d'actions (composants.md, L8). */
export function turnSentence(view) {
  const { turn, me } = view;
  if (!turn) return '';
  if (turn.seat !== me.seat) {
    const doing = turn.state === 'move' ? 'choisit un coup' : 'va lancer le dé';
    return `Au tour de ${playerName(view, turn.seat)}, qui ${doing}.`;
  }
  if (turn.state === 'move') return `Vous avez fait ${turn.dice.value} : choisissez un coup.`;
  if (turn.state === 'bonus_roll') return 'Lancer supplémentaire : relancez le dé.';
  return `${turn.isBonusTurn ? 'Tour bonus' : 'À vous de jouer'} : lancez le dé.`;
}

/**
 * Annonces entre deux états de la partie (US-12) : les nouveaux événements, puis la consigne si
 * une décision m'attend, ou le nom du joueur suivant. Une réponse = une seule annonce.
 */
export function gameChanges(before, after) {
  if (before === null) return [];
  const lastSeq = before.recentEvents.at(-1)?.seq ?? 0;
  const sentences = journal(after).filter(({ seq }) => seq > lastSeq).map(({ text }) => text);
  const { turn } = after;
  if (!turn) return sentences;
  if (turn.seat === after.me.seat) sentences.push(turnSentence(after));
  else if (turn.seat !== before.turn?.seat) sentences.push(`Au tour de ${playerName(after, turn.seat)}.`);
  return sentences;
}

/** Refus d'une action → message du bandeau. */
export function gameError(error) {
  switch (error?.code) {
    case 'NOT_YOUR_TURN':
      return 'Ce n\'est plus votre tour.';
    case 'STALE_VERSION':
    case 'WRONG_PHASE':
      return 'La partie a avancé entre-temps. Voici l\'état à jour : choisissez de nouveau.';
    case 'ILLEGAL_MOVE':
      return 'Ce coup n\'est pas permis. Le plateau montre l\'état du serveur.';
    case 'ABILITY_ALREADY_USED':
      return 'Une seule capacité par tour : la vôtre est déjà jouée. Lancez le dé.';
    case 'CARD_ALREADY_PLAYED':
      return 'Une seule carte par tour : la vôtre est déjà jouée. Lancez le dé.';
    case 'CARD_NOT_IN_HAND':
      return 'Cette carte n\'est plus dans votre main.';
    case 'INVALID_TARGET':
      return 'Cette cible ne peut pas être visée. Le plateau montre l\'état du serveur.';
    case 'GAME_NOT_IN_PROGRESS':
      return 'La partie est terminée.';
    case 'PLAYER_NOT_ACTIVE':
      return 'Vous ne jouez plus dans cette partie.';
    case 'GAME_BUSY':
      return 'Le serveur est occupé. Réessayez dans un instant.';
    case 'NETWORK_ERROR':
    case 'TIMEOUT':
      return 'Le serveur ne répond pas. Vous pouvez réessayer : l\'action ne sera jouée qu\'une fois.';
    default:
      return typeof error?.message === 'string' && error.message !== '' ? error.message : 'Une erreur est survenue. Réessayez.';
  }
}
