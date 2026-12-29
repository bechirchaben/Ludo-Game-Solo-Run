import { SEATS } from '../ui/seat-marker.js';

/**
 * Salle d'attente (S2-05), partie pure : comparer deux états, dire ce qui a changé, et
 * expliquer pourquoi la partie peut ou ne peut pas être lancée. Aucun accès au DOM.
 */
const MIN_PLAYERS = 3;

const seatLabel = (player) => SEATS[player.color]?.label ?? '';

/** Le joueur qui regarde la page (`me.seat` de la vue). */
const viewer = (view) => view.players.find((player) => player.seat === view.me.seat);

/** Vrai si la vue reçue doit remplacer l'état connu : une réponse lente ne fait jamais reculer l'écran. */
export function isNewer(known, received) {
  return known === null || received.version > known.version;
}

/** Joueur tiré au sort pour commencer, ou undefined avant le lancement. */
export function firstPlayer(view) {
  const start = view.recentEvents.find((event) => event.type === 'game_started');
  return view.players.find((player) => player.seat === start?.params.firstSeat);
}

/** « Noé (Jaune) joue en premier. » ou « Vous (Vert) jouez en premier. » */
export function firstPlayerSentence(view) {
  const first = firstPlayer(view);
  if (first === undefined) return '';
  return first.seat === view.me.seat
    ? `Vous (${seatLabel(first)}) jouez en premier.`
    : `${first.user.nickname} (${seatLabel(first)}) joue en premier.`;
}

/**
 * Phrases à annoncer entre deux états reçus (US-07, critère 1 ; US-08, critères 2 et 3).
 *
 * L'historique `moves` ne contient pas les arrivées ni les départs : ils se déduisent de la
 * comparaison, qui suffit ici car la salle ne contient rien d'autre que ses joueurs. Mon
 * propre « prêt » n'est pas annoncé : le bouton (aria-pressed) le dit déjà.
 *
 * @returns {string[]} dans l'ordre de lecture
 */
export function roomChanges(before, after) {
  if (before === null) return [];
  if (after.status === 'in_progress') {
    return before.status === 'in_progress' ? [] : [`La partie commence. ${firstPlayerSentence(after)}`];
  }
  const me = viewer(after)?.user.id;
  const known = new Map(before.players.map((player) => [player.user.id, player]));
  const present = new Set(after.players.map((player) => player.user.id));
  const sentences = [];
  for (const player of before.players) {
    if (!present.has(player.user.id)) sentences.push(`${player.user.nickname} a quitté la salle.`);
  }
  for (const player of after.players) {
    const previous = known.get(player.user.id);
    if (previous === undefined) sentences.push(`${player.user.nickname} a rejoint la salle (${seatLabel(player)}).`);
    else if (previous.isReady !== player.isReady && player.user.id !== me) {
      sentences.push(`${player.user.nickname} : ${player.isReady ? 'prêt' : 'plus prêt'}.`);
    }
  }
  if (after.hostUserId !== before.hostUserId) {
    const host = after.players.find((player) => player.user.id === after.hostUserId);
    sentences.push(host?.user.id === me ? 'Vous êtes maintenant l\'hôte.' : `${host?.user.nickname ?? ''} est maintenant l'hôte.`);
  }
  if (after.status === 'ready' && before.status !== 'ready') sentences.push('Tout le monde est prêt.');
  return sentences;
}

/**
 * Bouton « Lancer la partie » : utilisable, ou désactivé avec sa raison (US-08, critère 1).
 * Le serveur refait le même contrôle : ce calcul ne sert qu'à l'affichage.
 *
 * @returns {{ canStart: boolean, hint: string }}
 */
export function startState(view) {
  const me = viewer(view);
  const host = view.players.find((player) => player.isHost);
  const waiting = view.players.filter((player) => !player.isReady);
  const ready = view.players.length - waiting.length;
  const allReady = waiting.length === 0 && ready >= MIN_PLAYERS;
  let reason;
  if (allReady) {
    reason = `Tout le monde est prêt : ${me?.isHost ? 'vous pouvez' : `${host?.user.nickname ?? ''} peut`} lancer la partie.`;
  } else if (ready < MIN_PLAYERS) {
    reason = `Il faut au moins ${MIN_PLAYERS} joueurs prêts (${ready} pour l'instant).`;
  } else {
    const names = waiting.map((player) => (player === me ? 'vous' : player.user.nickname));
    reason = `Tous les joueurs doivent être prêts. En attente : ${names.join(', ')}.`;
  }
  return { canStart: allReady && me?.isHost === true, hint: me?.isHost ? reason : `Réservé à l'hôte. ${reason}` };
}

/** Refus du serveur → message du bandeau. */
export function roomError(error) {
  switch (error?.code) {
    case 'NOT_ENOUGH_PLAYERS':
      return 'Un joueur n\'est plus prêt : il faut 3 ou 4 joueurs, tous prêts.';
    case 'NOT_HOST':
      return 'Le rôle d\'hôte a changé : seul l\'hôte peut lancer la partie.';
    case 'GAME_ALREADY_STARTED':
      return 'La partie a déjà commencé.';
    case 'NETWORK_ERROR':
    case 'TIMEOUT':
      return 'Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.';
    default:
      return typeof error?.message === 'string' && error.message !== '' ? error.message : 'Une erreur est survenue. Réessayez.';
  }
}
