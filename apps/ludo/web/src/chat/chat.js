/**
 * Discussion d'une partie (S3-05, US-15 et US-16), partie pure : état, texte à envoyer,
 * messages d'erreur. Aucun accès au DOM ni au réseau.
 */
export const MAX_LENGTH = 280;

/** Motifs d'un signalement (contrat, ReportReason). */
export const REASONS = [
  { value: 'insult', label: 'Insulte' },
  { value: 'harassment', label: 'Harcèlement' },
  { value: 'spam', label: 'Messages répétés ou publicité' },
  { value: 'other', label: 'Autre' },
];

export const START = { status: 'loading', messages: [], open: false, seenId: 0, reported: [], draft: '', sending: false, error: null, attempt: 0 };

const lastId = (messages) => messages.at(-1)?.id ?? 0;

/** Reducer du store de la discussion. `seenId` : dernier message vu, panneau ouvert. */
export function chatReducer(state, action) {
  switch (action.type) {
    case 'received': {
      const { messages } = action;
      // Les messages déjà là à l'arrivée ne sont pas « non lus » : on ne sait pas ce qui a été vu avant.
      const seen = state.open || state.status !== 'ready';
      return { ...state, status: 'ready', messages, seenId: seen ? Math.max(state.seenId, lastId(messages)) : state.seenId };
    }
    case 'failed':
      return state.status === 'loading' ? { ...state, status: 'error' } : state;
    case 'toggled':
      return { ...state, open: action.open, seenId: Math.max(state.seenId, lastId(state.messages)) };
    case 'typed':
      return { ...state, draft: action.draft };
    case 'sending':
      return { ...state, sending: true, error: null };
    case 'sent':
      // Ce qui a été tapé pendant l'envoi est gardé.
      return { ...state, sending: false, draft: state.draft === action.draft ? '' : state.draft };
    case 'refused':
      return { ...state, sending: false, error: action.error, attempt: state.attempt + 1 };
    case 'reported':
      return state.reported.includes(action.id) ? state : { ...state, reported: [...state.reported, action.id] };
    default:
      return state;
  }
}

/** Messages des autres arrivés après `id`. */
export function countAfter(messages, id, userId) {
  return messages.filter((message) => message.id > id && message.author.id !== userId).length;
}

const plural = (count, one, many) => `${count} ${count > 1 ? many : one}`;

/** Pastille du panneau replié, ou null. */
export function unreadLabel({ open, messages, seenId }, userId) {
  const count = open ? 0 : countAfter(messages, seenId, userId);
  return count === 0 ? null : plural(count, 'message non lu', 'messages non lus');
}

export const newMessagesSentence = (count) => `${plural(count, 'nouveau message', 'nouveaux messages')} dans la discussion.`;

/** Espaces réduits comme sur le serveur, qui refait ce nettoyage et décide. */
const tidy = (text) => text.replace(/\s+/g, ' ').trim();

/** Caractères tels que le serveur les compte : un emoji simple en vaut un, pas deux. */
export const lengthOf = (text) => [...tidy(text)].length;

/** « 12 sur 280 », et de combien c'est trop long. */
export function counter(text) {
  const length = lengthOf(text);
  return `${length} sur ${MAX_LENGTH}${length > MAX_LENGTH ? ` : ${length - MAX_LENGTH} de trop` : ''}`;
}

/** Pourquoi ce texte ne peut pas partir, ou null. */
export function draftError(text) {
  const length = lengthOf(text);
  if (length === 0) return 'Écrivez un message avant de l\'envoyer.';
  return length > MAX_LENGTH ? `Message trop long : ${MAX_LENGTH} caractères au plus.` : null;
}

/** Refus du serveur → texte sous le champ ou dans la fenêtre de signalement. */
export function chatError(error) {
  switch (error?.code) {
    case 'RATE_LIMITED':
      return `Trop de messages à la suite : réessayez dans ${plural(Math.max(1, Math.ceil(error.retryAfter ?? 60)), 'seconde', 'secondes')}.`;
    case 'VALIDATION_FAILED':
      return error.details?.messages?.body?.[0] ?? 'Ce message ne peut pas être envoyé.';
    case 'NETWORK_ERROR':
    case 'TIMEOUT':
      return 'Le serveur ne répond pas. Vérifiez que votre message n\'est pas déjà affiché avant de le renvoyer.';
    default:
      return typeof error?.message === 'string' && error.message !== '' ? error.message : 'Une erreur est survenue. Réessayez.';
  }
}
