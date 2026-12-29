/**
 * Interrogation courte adaptative (architecture nyx-js § 10, synchronisation.md § 5).
 *
 * - Pas de chevauchement : une boucle de setTimeout attend la fin d'une requête avant de
 *   programmer la suivante (jamais setInterval).
 * - Rythme fourni par l'application, modifiable à tout moment (setInterval), appliqué dès la
 *   requête suivante.
 * - Onglet masqué ou hors ligne : pause ; reprise immédiate au retour.
 * - Échec : l'attente double à chaque fois, jusqu'à maxBackoff, avec ±20 % d'aléa pour que
 *   plusieurs clients coupés en même temps ne reviennent pas à la même milliseconde ; elle
 *   revient à la normale après un succès. Une erreur qui porte `retryAfter` (secondes, en-tête
 *   Retry-After lu par HttpClient) allonge cette attente si besoin, sans dépasser maxBackoff.
 * - now() : interroger tout de suite (après un 409, à l'échéance d'un minuteur…).
 *
 * La tâche reçoit un AbortSignal, déclenché par stop() : le client HTTP interrompt alors la
 * requête en cours.
 *
 * @example
 * const poller = new Poller({ task: (signal) => http.get('/items', { signal, cache: 'etag', maxAttempts: 1 }).then(show), interval: 3000 });
 * poller.start();
 * // au démontage : poller.stop();
 */
import { T, checkArgs } from '../types/types.js';

/** Part d'aléa de l'attente après un échec : ±20 % (synchronisation.md § 7.1). */
const JITTER = 0.2;

const positive = T.custom('nombre positif', (value) => typeof value === 'number' && value > 0);

const OPTIONS = {
  task: T.func,
  interval: positive,
  maxBackoff: positive.optional,
  document: T.any.optional,
  window: T.any.optional,
  onError: T.func.optional,
  random: T.func.optional,
};

export class Poller {
  #task;
  #interval;
  #maxBackoff;
  #document;
  #window;
  #onError;
  #random;
  #running = false;
  #inFlight = false;
  #pending = false;
  #offline = false;
  #failures = 0;
  /** Attente minimale demandée par le serveur au dernier échec (ms). */
  #retryAfter = 0;
  #timer = null;
  #controller = null;
  #onVisibility = () => this.#visibilityChanged();
  #onOffline = () => {
    this.#offline = true;
    this.#clearTimer();
  };
  #onOnline = () => {
    this.#offline = false;
    this.#failures = 0;
    this.#wake();
  };

  /**
   * @param {{ task: (signal: AbortSignal) => Promise<unknown>, interval: number, maxBackoff?: number,
   *           document?: object, window?: object, onError?: (error: unknown) => void,
   *           random?: () => number }} options random : tirage dans [0, 1[ (Math.random ; injecté par les tests)
   */
  constructor(options = {}) {
    const { task, interval, maxBackoff = 30_000, document = globalThis.document, window = globalThis, onError, random = Math.random } = options;
    if (typeof task !== 'function') throw new TypeError('Poller : la tâche (task) doit être une fonction.');
    this.#task = task;
    this.#interval = Poller.#checkInterval(interval);
    this.#maxBackoff = Poller.#checkInterval(maxBackoff);
    // En développement, une option inconnue (faute de frappe) ou d'un mauvais type est signalée.
    checkArgs('Poller', OPTIONS, options);
    this.#document = document;
    this.#window = window;
    this.#onError = onError;
    this.#random = random;
  }

  /** Vrai entre start() et stop(). */
  get running() {
    return this.#running;
  }

  /** Démarre : première interrogation tout de suite, si l'onglet est visible et en ligne. */
  start() {
    if (this.#running) return;
    this.#running = true;
    this.#document?.addEventListener('visibilitychange', this.#onVisibility);
    this.#window?.addEventListener('offline', this.#onOffline);
    this.#window?.addEventListener('online', this.#onOnline);
    this.#wake();
  }

  /** Arrête tout : minuteur, requête en cours (AbortSignal) et écouteurs. */
  stop() {
    if (!this.#running) return;
    this.#running = false;
    this.#pending = false;
    this.#clearTimer();
    this.#controller?.abort();
    this.#document?.removeEventListener('visibilitychange', this.#onVisibility);
    this.#window?.removeEventListener('offline', this.#onOffline);
    this.#window?.removeEventListener('online', this.#onOnline);
  }

  /** Nouveau rythme (ms), appliqué à la prochaine programmation. */
  setInterval(ms) {
    this.#interval = Poller.#checkInterval(ms);
  }

  /** Interroge tout de suite ; si une requête est en cours, juste après elle. */
  now() {
    if (!this.#running) return;
    if (this.#inFlight) {
      this.#pending = true;
      return;
    }
    this.#wake();
  }

  #paused() {
    return this.#offline || this.#document?.hidden === true;
  }

  #visibilityChanged() {
    if (this.#paused()) {
      this.#clearTimer();
      return;
    }
    this.#wake();
  }

  /** Lance une requête maintenant, sauf en pause ou si une requête est déjà en cours. */
  #wake() {
    if (!this.#running || this.#paused() || this.#inFlight) return;
    this.#clearTimer();
    this.#run();
  }

  async #run() {
    this.#inFlight = true;
    this.#pending = false;
    const controller = new AbortController();
    this.#controller = controller;
    try {
      await this.#task(controller.signal);
      this.#failures = 0;
    } catch (error) {
      if (!controller.signal.aborted) {
        this.#failures += 1;
        this.#retryAfter = Number.isFinite(error?.retryAfter) ? error.retryAfter * 1000 : 0;
        this.#onError?.(error);
      }
    } finally {
      this.#inFlight = false;
      if (this.#controller === controller) this.#controller = null;
    }
    if (!this.#running || this.#paused()) return;
    if (this.#pending) {
      this.#wake();
      return;
    }
    this.#schedule(this.#failures === 0 ? this.#interval : this.#backoff());
  }

  /**
   * Attente après des échecs consécutifs : doublée à chaque fois, plafonnée, puis ±20 % d'aléa ;
   * jamais plus courte que le délai demandé par le serveur (lui aussi plafonné).
   */
  #backoff() {
    const ceiling = Math.min(this.#interval * 2 ** this.#failures, this.#maxBackoff);
    const wait = Math.round(ceiling * (1 - JITTER + 2 * JITTER * this.#random()));
    return Math.max(wait, Math.min(this.#retryAfter, this.#maxBackoff));
  }

  #schedule(delay) {
    this.#clearTimer();
    this.#timer = setTimeout(() => {
      this.#timer = null;
      this.#wake();
    }, delay);
  }

  #clearTimer() {
    if (this.#timer !== null) {
      clearTimeout(this.#timer);
      this.#timer = null;
    }
  }

  static #checkInterval(ms) {
    if (!Number.isFinite(ms) || ms < 1) throw new RangeError(`Poller : intervalle invalide (${ms} ms), 1 ms au moins.`);
    return ms;
  }
}
