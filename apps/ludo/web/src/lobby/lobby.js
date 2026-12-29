/**
 * Salon côté client (S2-04, US-04 à US-06) : fonctions pures, testées sans DOM.
 *
 * Les filtres et le tri se font **dans le navigateur**, sur la liste déjà reçue (US-04,
 * critère 3) : changer de tri ou taper une recherche n'envoie aucune requête.
 */

/** Tris proposés, dans l'ordre du menu. */
export const SORTS = [
  { value: 'recent', label: 'Plus récentes' },
  { value: 'free', label: 'Places libres' },
  { value: 'almost-full', label: 'Bientôt complètes' },
];

const MAX_PLAYERS = 4;

/** Alphabet des codes : 6 signes sans 0, O, 1 ni I (comme sur le serveur). */
const CODE_PATTERN = /^[A-HJ-NP-Z2-9]{6}$/;

export function freeSeats(game) {
  return MAX_PLAYERS - game.playerCount;
}

/** Texte comparable : minuscules, sans accents ni espaces autour. */
function fold(text) {
  return String(text ?? '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
}

const newestFirst = (a, b) => Date.parse(b.createdAt) - Date.parse(a.createdAt) || b.id - a.id;

const COMPARATORS = {
  recent: newestFirst,
  // Les salles les plus vides d'abord : on y a le plus de chances d'avoir une place.
  free: (a, b) => freeSeats(b) - freeSeats(a) || newestFirst(a, b),
  // Les plus remplies d'abord : la partie y commencera plus tôt.
  'almost-full': (a, b) => b.playerCount - a.playerCount || newestFirst(a, b),
};

/**
 * Parties à afficher : recherche sur le pseudonyme de l'hôte, puis tri. La liste reçue
 * n'est pas modifiée. « Bientôt complètes » écarte les salles pleines, qu'on ne peut pas
 * rejoindre.
 *
 * @param {Array<object>} games parties du salon (schéma GameSummary)
 * @param {{ search?: string, sort?: string }} options
 */
export function visibleGames(games, { search = '', sort = 'recent' } = {}) {
  const wanted = fold(search);
  const compare = COMPARATORS[sort] ?? COMPARATORS.recent;
  return games
    .filter((game) => wanted === '' || fold(game.host.nickname).includes(wanted))
    .filter((game) => sort !== 'almost-full' || freeSeats(game) > 0)
    .sort(compare);
}

/** Le code se recopie depuis un message : espaces retirés, majuscules (comme le serveur). */
export function normalizeCode(text) {
  return String(text ?? '').replace(/\s+/g, '').toUpperCase();
}

/** → null si le code a le bon format, sinon le nom de la règle en échec. */
export function validateCode(code) {
  if (code === '') return 'required';
  return CODE_PATTERN.test(code) ? null : 'pattern';
}

export const CODE_MESSAGES = {
  required: 'Saisissez le code reçu (6 caractères).',
  pattern: 'Le code compte 6 caractères : lettres et chiffres, sans 0, O, 1 ni I.',
};

/**
 * Refus du serveur → message affiché. `field` : le message va sous le champ du code
 * (code inconnu) plutôt que dans le bandeau ; `gameId` : la partie où le joueur est déjà.
 *
 * @returns {{ message: string, field: boolean, gameId: number | null }}
 */
export function joinError(error) {
  const result = (message, field = false) => ({ message, field, gameId: null });
  switch (error?.code) {
    case 'GAME_NOT_FOUND':
      return result('Aucune partie ouverte ne correspond à ce code. Vérifiez-le, puis réessayez.', true);
    case 'GAME_FULL':
      return result('Cette salle est complète : 4 joueurs au plus. Choisissez une autre partie.');
    case 'GAME_ALREADY_STARTED':
      return result('Cette partie a déjà commencé : on ne peut plus la rejoindre.');
    case 'ALREADY_IN_GAME':
      return { message: 'Vous êtes déjà dans une partie : terminez-la ou quittez sa salle avant d\'en rejoindre une autre.', field: false, gameId: error.details?.gameId ?? null };
    case 'RATE_LIMITED':
      return result(`Trop d'essais. Réessayez dans ${error.retryAfter ?? error.details?.retryAfter ?? 60} s.`);
    case 'NETWORK_ERROR':
    case 'TIMEOUT':
      return result('Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.');
    default:
      return result(typeof error?.message === 'string' && error.message !== '' ? error.message : 'Une erreur est survenue. Réessayez.');
  }
}

/** « Créée il y a 5 min », arrondi à la minute (ou à l'heure) inférieure. */
export function createdAgo(createdAt, now = new Date()) {
  const created = Date.parse(createdAt);
  if (Number.isNaN(created)) return '';
  const minutes = Math.floor((now.getTime() - created) / 60_000);
  if (minutes < 1) return 'Créée à l\'instant';
  if (minutes < 60) return `Créée il y a ${minutes} min`;
  return `Créée il y a ${Math.floor(minutes / 60)} h`;
}
