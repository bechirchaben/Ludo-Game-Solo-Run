import { cellIdOf } from './board.js';
import { eventSentence, playerName } from './story.js';

/**
 * Rejeu (S3-07, US-18), sans DOM. Chaque étape reçue porte déjà l'état du plateau juste après
 * l'événement : le client ne recalcule aucune règle, il compare deux étapes et les met en mots.
 */

/** Lignes du journal : les derniers coups, jusqu'à celui qui est affiché. */
const JOURNAL_LINES = 20;

/** Aucune place ne vaut 0 : le récit est le même pour tous, à la troisième personne. */
const SPECTATOR = { seat: 0 };

/**
 * Toutes les étapes, page après page. Une partie en compte quelques centaines : deux ou trois
 * requêtes, puis le curseur va partout sans attendre.
 *
 * @param {(fromSeq: number) => Promise<object>} fetchPage
 */
export async function loadReplay(fetchPage) {
  const first = await fetchPage(1);
  const steps = [...first.steps];
  for (let from = first.nextFromSeq; from !== null;) {
    const page = await fetchPage(from);
    steps.push(...page.steps);
    from = page.nextFromSeq;
  }
  return { ...first, steps };
}

/** Phrase d'une étape. Toutes en ont une, même la fin de tour que le journal de partie passe. */
export function stepSentence({ players }, step) {
  const view = { players, me: SPECTATOR, recentEvents: [] };
  return eventSentence(view, step) ?? (step.seat === null ? 'Fin du tour.' : `Fin du tour de ${playerName(view, step.seat)}.`);
}

/** « Coup 12 sur 87 : Yanis (R) lance 4. » */
export const stepText = (replay, position) => `Coup ${position} sur ${replay.steps.length} : ${stepSentence(replay, replay.steps[position - 1])}`;

/** Personnages déplacés par l'étape, captures et reculs compris : la différence avec l'étape d'avant. */
export function trailOf(replay, position) {
  if (position <= 1) return [];
  const before = replay.steps[position - 2].board.pieces;
  return replay.steps[position - 1].board.pieces.flatMap(({ seat, character, progress }) => {
    const old = before.find((piece) => piece.seat === seat && piece.character === character);
    return old === undefined || old.progress === progress ? []
      : [{ fromCell: cellIdOf(seat, character, old.progress), toCell: cellIdOf(seat, character, progress) }];
  });
}

const LEFT = { player_abandoned: 'abandoned', player_excluded: 'excluded' };

/** Ce qu'attend le panneau des joueurs : cartes, tour et départs à ce coup. */
export function playersAt(replay, position) {
  const step = replay.steps[position - 1];
  const left = new Map(replay.steps.slice(0, position).filter(({ type }) => type in LEFT).map(({ seat, type }) => [seat, LEFT[type]]));
  return {
    me: SPECTATOR,
    // La partie finie, ce n'est plus le tour de personne.
    turn: step.type === 'game_finished' ? { seat: 0 } : step.turn,
    players: replay.players.map((player) => ({ ...player, status: left.get(player.seat) ?? 'active', cardCount: step.cardCounts[player.seat] })),
  };
}

export function journalAt(replay, position) {
  return replay.steps.slice(Math.max(0, position - JOURNAL_LINES), position)
    .map((step) => ({ seq: step.seq, text: `Coup ${step.seq} : ${stepSentence(replay, step)}`, isCurrent: step.seq === position }));
}

/** Échec du chargement → message, et si réessayer peut servir. */
export function replayError(error) {
  switch (error?.code) {
    case 'GAME_NOT_FOUND':
      return { text: 'Cette partie n\'existe pas.', canRetry: false };
    case 'GAME_NOT_FINISHED':
      return { text: 'Cette partie n\'est pas terminée : le rejeu s\'ouvrira à la fin.', canRetry: false };
    case 'REPLAY_UNAVAILABLE':
      return { text: 'Tous les coups de cette partie n\'ont pas été enregistrés : elle ne peut pas être rejouée.', canRetry: false };
    default:
      return { text: 'Le rejeu n\'a pas pu être chargé. Vérifiez votre connexion, puis réessayez.', canRetry: true };
  }
}
