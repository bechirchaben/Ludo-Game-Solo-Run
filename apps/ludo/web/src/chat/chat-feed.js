import { Poller, createStore } from '../nyx.js';
import { START, chatError, chatReducer, countAfter, draftError, newMessagesSentence } from './chat.js';

/** Rythme de la discussion (synchronisation.md § 5.1), le même en salle d'attente et en partie. */
const INTERVAL = 3000;

/** Une annonce au plus toutes les 30 s (composants.md, L13) : une conversation ne coupe pas le jeu. */
const ANNOUNCE_EVERY = 30_000;

/** Partie finie : réponses inchangées de suite avant d'arrêter, environ 5 min comme l'état. */
const STOP_AFTER = 100;

/**
 * Discussion d'une partie, sans DOM : messages, brouillon, non-lus, envoi et annonces.
 *
 * La page la garde du début à la fin : le brouillon et les non-lus survivent au passage de la
 * salle d'attente à la partie, où le panneau est redessiné ailleurs. Le composant s'abonne à `store`.
 *
 * @example
 * const feed = new ChatFeed({ api, gameId, userId, onAnnounce: say });
 * feed.start();
 * // au démontage : feed.stop();
 */
export class ChatFeed {
  #api;
  #gameId;
  #userId;
  #onAnnounce;
  #onExpired;
  #now;
  #poller;
  #last = null;
  #finished = false;
  #unchanged = 0;
  #announcedId = null;
  #announcedAt = -Infinity;
  #timer = null;

  /**
   * @param {{ api: object, gameId: number, userId: number | undefined, onAnnounce: (text: string) => void,
   *           onExpired?: (error: object) => void, document?: object, window?: object, random?: () => number, now?: () => number }} options
   */
  constructor({ api, gameId, userId, onAnnounce, onExpired, document = globalThis.document, window = globalThis, random = Math.random, now = Date.now }) {
    this.#api = api;
    this.#gameId = gameId;
    this.#userId = userId;
    this.#onAnnounce = onAnnounce;
    this.#onExpired = onExpired;
    this.#now = now;
    this.store = createStore(chatReducer, START);
    this.#poller = new Poller({
      task: (signal) => this.#poll(signal),
      interval: INTERVAL,
      onError: () => this.store.dispatch({ type: 'failed' }),
      document,
      window,
      random,
    });
  }

  get userId() {
    return this.#userId;
  }

  start() {
    this.#unchanged = 0;
    this.#poller.start();
  }

  stop() {
    this.#poller.stop();
    clearTimeout(this.#timer);
    this.#timer = null;
  }

  /** Partie finie : on discute encore, puis l'interrogation s'arrête quand plus personne n'écrit. */
  finish() {
    this.#finished = true;
  }

  toggle(open) {
    this.store.dispatch({ type: 'toggled', open });
  }

  type(draft) {
    this.store.dispatch({ type: 'typed', draft });
  }

  /** Envoie le brouillon. Un refus garde le texte ; vrai si le message est enregistré. */
  async send() {
    const { draft, sending } = this.store.getState();
    if (sending) return false;
    const problem = draftError(draft);
    if (problem !== null) {
      this.store.dispatch({ type: 'refused', error: problem });
      return false;
    }
    this.store.dispatch({ type: 'sending' });
    try {
      await this.#api.send(this.#gameId, draft);
    } catch (error) {
      this.store.dispatch({ type: 'refused', error: chatError(error) });
      if (error?.status === 401) this.#onExpired?.(error);
      return false;
    }
    this.store.dispatch({ type: 'sent', draft });
    // Le message s'affiche à la réponse suivante : une seule source, le serveur.
    this.start();
    this.#poller.now();
    return true;
  }

  /** Un message déjà signalé (autre onglet, page rechargée) finit dans le même état. */
  async report(id, reason, signal) {
    try {
      await this.#api.report(id, reason, signal);
    } catch (error) {
      if (error?.code !== 'ALREADY_REPORTED') throw error;
    }
    this.store.dispatch({ type: 'reported', id });
  }

  async #poll(signal) {
    const response = await this.#api.list(this.#gameId, signal);
    if (signal.aborted) return;
    if (response === this.#last) {
      this.#unchanged += 1;
      if (this.#finished && this.#unchanged >= STOP_AFTER) this.#poller.stop();
      return;
    }
    this.#last = response;
    this.#unchanged = 0;
    this.store.dispatch({ type: 'received', messages: response.data });
    // L'historique reçu en premier n'est pas une nouvelle.
    this.#announcedId ??= response.data.at(-1)?.id ?? 0;
    this.#announce();
  }

  /** Dit combien de messages sont arrivés, tout de suite ou à la fin des 30 s en cours. */
  #announce() {
    const { messages } = this.store.getState();
    const count = countAfter(messages, this.#announcedId, this.#userId);
    if (count === 0 || this.#timer !== null) return;
    const wait = this.#announcedAt + ANNOUNCE_EVERY - this.#now();
    if (wait > 0) {
      this.#timer = setTimeout(() => {
        this.#timer = null;
        this.#announce();
      }, wait);
      return;
    }
    this.#announcedId = messages.at(-1).id;
    this.#announcedAt = this.#now();
    this.#onAnnounce(newMessagesSentence(count));
  }
}
