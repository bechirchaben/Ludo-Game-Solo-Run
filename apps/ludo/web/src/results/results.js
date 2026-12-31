import { DEPARTED } from '../game/presence.js';
import { endReason, playerName } from '../game/story.js';

/**
 * Résultats côté client (S3-06, US-17 et US-23) : fonctions pures, testées sans DOM.
 * Le serveur calcule rangs et statistiques ; ici, on les met en mots et en lignes de tableau.
 */
const plural = (count, one, many = `${one}s`) => `${count} ${count > 1 ? many : one}`;

/** 1 → « 1er », 12 → « 12e » ; au féminin (« place ») : « 1re ». */
export const ordinal = (rank, feminine = false) => (rank === 1 ? `1${feminine ? 're' : 'er'}` : `${rank}e`);

/** 45 → « moins d'une minute », 1920 → « 32 min », 3900 → « 1 h 05 ». */
export function durationText(seconds) {
  const minutes = Math.floor(seconds / 60);
  if (minutes < 1) return 'moins d\'une minute';
  if (minutes < 60) return `${minutes} min`;
  return `${Math.floor(minutes / 60)} h ${String(minutes % 60).padStart(2, '0')}`;
}

export const roundsText = (rounds) => plural(rounds, 'tour de table', 'tours de table');

/** Titre et phrase de l'écran de fin. */
export function outcome(view) {
  const { ranking, endReason: reason, rounds, durationSeconds } = view.result;
  const winner = ranking[0].seat;
  return {
    title: winner === view.me.seat ? 'Vous avez gagné !' : `${playerName(view, winner)} a gagné`,
    detail: `Partie terminée : ${endReason(reason)}. ${roundsText(rounds)}, ${durationText(durationSeconds)}.`,
  };
}

/** Lignes du classement final : rang, joueur, statistiques, et ce que dit sa pastille. */
export function standings(view) {
  return view.result.ranking.map((entry) => {
    const player = view.players.find(({ seat }) => seat === entry.seat);
    const { captures, cardsPlayed, abilitiesUsed } = view.result.statistics.find(({ seat }) => seat === entry.seat);
    return {
      rank: entry.rank,
      seat: entry.seat,
      color: player.color,
      user: player.user,
      isMe: entry.seat === view.me.seat,
      isWinner: entry.rank === 1,
      departed: DEPARTED[player.status] ?? null,
      arrived: `${entry.piecesArrived} sur 4`,
      progress: entry.finalProgress,
      captures,
      cardsPlayed,
      abilitiesUsed,
    };
  });
}

const day = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });

/** « 15 janvier 2027 ». */
export const dayText = (instant) => day.format(new Date(instant));

/** Adresse du rejeu d'une partie terminée. */
export const replayUrl = (gameId) => `/salle/${gameId}/rejeu`;

/** Une partie de l'historique, vue par le joueur `userId`. */
export function historyLine(item, userId) {
  const mine = item.ranking.find(({ user }) => user.id === userId);
  const winner = item.ranking[0];
  return {
    seat: mine.seat,
    place: `${ordinal(item.rank, true)} place sur ${item.playerCount}`,
    outcome: item.rank === 1 ? 'Vous avez gagné' : `${winner.user.nickname} a gagné`,
    isWon: item.rank === 1,
    detail: `${dayText(item.finishedAt)}, ${roundsText(item.rounds)}`,
  };
}

/** Colonnes triables du classement général, dans l'ordre du tableau. Toujours le meilleur d'abord. */
export const LEADERBOARD_SORTS = [
  { key: 'rank', label: 'Rang', direction: 'ascending' },
  { key: 'gamesPlayed', label: 'Parties', direction: 'descending' },
  { key: 'wins', label: 'Victoires', direction: 'descending' },
  { key: 'winRate', label: 'Taux de victoire', direction: 'descending' },
];

/** Page et tri lus dans l'adresse ; une valeur écrite à la main et fausse vaut le réglage de départ. */
export function leaderboardQuery({ page, tri } = {}) {
  return {
    page: /^[1-9]\d{0,4}$/.test(page ?? '') ? Number(page) : 1,
    sort: LEADERBOARD_SORTS.some(({ key }) => key === tri) ? tri : 'rank',
  };
}

/** Adresse d'une page du classement ; les réglages de départ n'y figurent pas. */
export function leaderboardUrl({ page, sort }) {
  const query = [...(page > 1 ? [`page=${page}`] : []), ...(sort === 'rank' ? [] : [`tri=${sort}`])].join('&');
  return query === '' ? '/classement' : `/classement?${query}`;
}

/** « Vous êtes 12e sur 60 joueurs classés. » */
export function standingText(me, totalItems) {
  if (me === null) return 'Terminez une partie pour entrer dans le classement.';
  return `Vous êtes ${ordinal(me.rank)} sur ${plural(totalItems, 'joueur classé', 'joueurs classés')}.`;
}

/** Refus d'une revanche ou d'une réponse à une invitation → message du bandeau. */
export function rematchError(error) {
  switch (error?.code) {
    case 'REMATCH_ALREADY_PROPOSED':
      return 'Un autre joueur vient de proposer la revanche.';
    case 'ALREADY_IN_GAME':
      return 'Vous êtes déjà dans une autre partie : terminez-la ou quittez sa salle, puis réessayez.';
    case 'GAME_FULL':
      return 'La salle de la revanche est complète.';
    case 'GAME_ALREADY_STARTED':
      return 'La revanche a commencé sans vous.';
    case 'INVITATION_CLOSED':
    case 'INVITATION_NOT_FOUND':
      return 'Cette invitation n\'est plus ouverte : la salle a démarré ou a été fermée.';
    case 'NETWORK_ERROR':
    case 'TIMEOUT':
      return 'Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.';
    default:
      return typeof error?.message === 'string' && error.message !== '' ? error.message : 'Une erreur est survenue. Réessayez.';
  }
}

/** L'invitation à la revanche de cette partie, si elle attend encore ma réponse. */
export const invitationTo = (invitations, roomId) => invitations.find(({ gameId }) => gameId === roomId) ?? null;
