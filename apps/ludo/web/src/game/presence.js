import { playerName } from './story.js';

/**
 * Présence des joueurs et temps de jeu (S3-04, US-13 et US-14), sans DOM : qui joue encore, qui est
 * absent, ce que veut dire « partir » et ce que dit le compte à rebours.
 */

/** Durée d'une décision, en secondes : la jauge est pleine à ce nombre (règles § 9.2). */
export const DECISION_SECONDS = 30;

/** Tours automatiques de suite avant l'exclusion (règles § 9.2). */
const AUTO_TURNS_BEFORE_EXCLUSION = 3;

const viewer = (view) => view.players.find((player) => player.seat === view.me.seat);

/** Vrai si le joueur qui regarde joue encore : ni abandon, ni exclusion, ni fin de partie. */
export const isPlaying = (view) => view?.status === 'in_progress' && viewer(view)?.status === 'active';

/**
 * Ce que fait un départ : `room` libère la place dans la salle d'attente, `game` est un abandon,
 * null n'a rien à demander. Une confirmation ouverte ne survit pas au passage de l'un à l'autre.
 */
export function leaveMode(view) {
  if (view === null) return null;
  if (isPlaying(view)) return 'game';
  return ['waiting', 'ready'].includes(view.status) ? 'room' : null;
}

/** « Absent (2 tours automatiques) », ou null pour un joueur présent ou parti. */
export function absence({ status, autoTurns = 0 }) {
  if (status !== 'active' || autoTurns === 0) return null;
  return `Absent (${autoTurns} tour${autoTurns > 1 ? 's' : ''} automatique${autoTurns > 1 ? 's' : ''})`;
}

/** Avertit pendant mon tour qu'un tour automatique de plus m'exclurait, ou null. */
export function exclusionWarning(view) {
  const lastChance = isPlaying(view) && view.turn?.seat === view.me.seat && viewer(view).autoTurns === AUTO_TURNS_BEFORE_EXCLUSION - 1;
  return lastChance ? 'Vos deux derniers tours ont été joués automatiquement. Jouez avant la fin du temps, sinon vous serez exclu de la partie.' : null;
}

/** Phrase affichée à un joueur parti pendant que la partie continue, ou null. */
export function departure(view) {
  if (view.status !== 'in_progress') return null;
  switch (viewer(view)?.status) {
    case 'abandoned':
      return 'Vous avez abandonné cette partie. Vous pouvez la regarder jusqu\'à la fin.';
    case 'excluded':
      return 'Vous ne jouez plus : vos 3 derniers tours ont été automatiques. Vous pouvez regarder la partie jusqu\'à la fin.';
    default:
      return null;
  }
}

/**
 * Compte à rebours de la décision en cours, ou null. L'échéance vient du serveur : elle est la
 * même pour tous les joueurs.
 *
 * @returns {{ deadline: number, label: string } | null}
 */
export function decisionTimer(view) {
  if (!view.turn || typeof view.turnDeadline !== 'string') return null;
  const mine = view.turn.seat === view.me.seat;
  return { deadline: Date.parse(view.turnDeadline), label: mine ? 'Temps restant pour jouer' : `Temps restant pour ${playerName(view, view.turn.seat)}` };
}

/** Annonce d'un seuil : polie à 10 secondes, immédiate à 5 (composants.md, G12). */
export const timeAlert = (seconds) => (seconds > 5
  ? { text: `Il vous reste ${seconds} secondes.`, urgent: false }
  : { text: `Plus que ${seconds} secondes.`, urgent: true });

/** Pastille d'un joueur parti avant la fin. */
export const DEPARTED = { abandoned: 'A abandonné', excluded: 'Exclu' };
