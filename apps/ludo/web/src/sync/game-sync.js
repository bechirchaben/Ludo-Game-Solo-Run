import { Poller } from '../nyx.js';

/**
 * Synchronisation d'une salle ou d'une partie (S2-06, synchronisation.md § 4 à 7), sans DOM :
 * dernière vue connue, rythme d'interrogation, réveil à l'échéance, perte de connexion.
 */

/** Rythmes en millisecondes (synchronisation.md § 5.1). */
const LOBBY = 2000;
const LOBBY_IDLE = 5000;
const OTHER_TURN = 1000;
const MY_TURN = 3000;
const FINISHED = 3000;

/** Réponses inchangées de suite avant de ralentir la salle d'attente : environ 1 min à 2 s. */
const IDLE_AFTER = 30;

/** Réponses inchangées de suite avant d'arrêter après la fin : environ 5 min à 3 s. */
const STOP_AFTER = 100;

/** Marge après l'échéance : le serveur la voit alors dépassée (§ 5.2). */
const WAKE_MARGIN = 500;

/** Échecs consécutifs avant « Connexion perdue » : un échec isolé est normal en 3G (§ 7.2). */
const FAILURES_BEFORE_LOST = 2;

/** Vrai si la vue reçue doit remplacer la vue connue : une réponse lente ne fait jamais reculer l'écran. */
export function isNewer(known, received) {
  return known === null || received.version > known.version;
}

/**
 * Attente avant la prochaine interrogation, ou null : plus rien ne peut changer, on arrête.
 *
 * `unchanged` compte des réponses, pas du temps : un onglet masqué n'interroge pas, donc ne
 * ralentit pas et n'épuise pas les 5 minutes d'après-partie.
 */
export function pollInterval(view, unchanged = 0) {
  switch (view?.status) {
    case 'cancelled':
      return null;
    case 'finished':
      return unchanged < STOP_AFTER ? FINISHED : null;
    case 'in_progress':
      // Partie sans tour en cours (données de démo antérieures au moteur) : rien ne peut bouger.
      if (view.turn === null) return null;
      return view.turn.seat === view.me.seat ? MY_TURN : OTHER_TURN;
    default:
      return unchanged < IDLE_AFTER ? LOBBY : LOBBY_IDLE;
  }
}

/** Heure du serveur moins heure locale, mesurée à la réception d'une vue (ms). */
export function clockOffset(view, now) {
  return Date.parse(view.serverTime) - now;
}

/** Temps avant le réveil qui suit l'échéance (ms), jamais négatif ; null sans échéance. */
export function wakeDelay(view, offset, now) {
  if (typeof view?.turnDeadline !== 'string') return null;
  return Math.max(0, Date.parse(view.turnDeadline) + WAKE_MARGIN - (now + offset));
}

/**
 * Garde la vue d'une partie à jour, au rythme qui convient à la situation.
 *
 * La page reçoit `onView(vue, précédente)` pour chaque vue plus récente, qu'elle vienne d'une
 * interrogation ou de la réponse à une action (`accept`). `onLost` et `onRestored` sont
 * appelés une seule fois par coupure ; `onError` à chaque échec.
 *
 * @example
 * const sync = new GameSync({ load: (since, signal) => api.state(id, since, signal), onView: show });
 * sync.start();
 * // au démontage : sync.stop();
 */
export class GameSync {
  #load;
  #view;
  #onView;
  #onError;
  #onLost;
  #onRestored;
  #window;
  #now;
  #poller;
  #started = false;
  #unchanged = 0;
  #failures = 0;
  #lost = false;
  #offset = 0;
  #wakeTimer = null;
  #onOffline = () => this.#connectionLost();

  /**
   * @param {{ load: (since: number | null, signal: AbortSignal) => Promise<object | null>, onView: Function,
   *           view?: object | null, onError?: Function, onLost?: Function, onRestored?: Function,
   *           document?: object, window?: object, random?: () => number, now?: () => number }} options
   *   load : vue plus récente que `since`, ou null si rien n'a changé (304)
   */
  constructor({ load, onView, view = null, onError, onLost, onRestored, document = globalThis.document, window = globalThis, random = Math.random, now = Date.now }) {
    this.#load = load;
    this.#onView = onView;
    this.#view = view;
    this.#onError = onError;
    this.#onLost = onLost;
    this.#onRestored = onRestored;
    this.#window = window;
    this.#now = now;
    this.#poller = new Poller({
      task: (signal) => this.#poll(signal),
      interval: LOBBY,
      onError: (error) => this.#failed(error),
      document,
      window,
      random,
    });
  }

  /** Écart d'horloge à ajouter à l'heure locale pour obtenir celle du serveur (compte à rebours). */
  get offset() {
    return this.#offset;
  }

  /** Première interrogation tout de suite, même si une vue est déjà connue (elle peut dater). */
  start() {
    if (this.#started) return;
    this.#started = true;
    this.#unchanged = 0;
    this.#window?.addEventListener('offline', this.#onOffline);
    this.#armWake();
    this.#poller.start();
  }

  stop() {
    this.#started = false;
    this.#window?.removeEventListener('offline', this.#onOffline);
    this.#clearWake();
    this.#poller.stop();
  }

  /** Interroge tout de suite, par exemple après un refus 409. */
  now() {
    this.#poller.now();
  }

  /** Vue reçue en réponse à une action : même règle de version que l'interrogation. */
  accept(view) {
    if (!isNewer(this.#view, view)) return;
    const known = this.#view;
    this.#view = view;
    this.#unchanged = 0;
    this.#offset = clockOffset(view, this.#now());
    this.#adjust();
    this.#armWake();
    this.#onView(view, known);
  }

  async #poll(signal) {
    const view = await this.#load(this.#view?.version ?? null, signal);
    // Réponse arrivée malgré l'arrêt : la page n'est peut-être plus là.
    if (signal.aborted) return;
    this.#failures = 0;
    if (this.#lost) {
      this.#lost = false;
      this.#onRestored?.();
    }
    if (view !== null && isNewer(this.#view, view)) {
      this.accept(view);
      return;
    }
    this.#unchanged += 1;
    this.#adjust();
  }

  #failed(error) {
    // 429 : le serveur répond, il demande seulement d'attendre (le Poller respecte Retry-After).
    if (error?.status !== 429) this.#failures += 1;
    this.#onError?.(error);
    if (this.#started && this.#failures >= FAILURES_BEFORE_LOST) this.#connectionLost();
  }

  #connectionLost() {
    if (this.#lost) return;
    this.#lost = true;
    this.#onLost?.();
  }

  /** Applique le rythme de la situation ; une vue plus récente peut relancer une interrogation arrêtée. */
  #adjust() {
    if (!this.#started) return;
    const interval = pollInterval(this.#view, this.#unchanged);
    if (interval === null) {
      this.#poller.stop();
      return;
    }
    this.#poller.setInterval(interval);
    this.#poller.start();
  }

  /** Une interrogation juste après l'échéance : l'action automatique se voit tout de suite (§ 5.2). */
  #armWake() {
    this.#clearWake();
    const delay = this.#started ? wakeDelay(this.#view, this.#offset, this.#now()) : null;
    if (delay === null) return;
    this.#wakeTimer = setTimeout(() => {
      this.#wakeTimer = null;
      this.#poller.now();
    }, delay);
  }

  #clearWake() {
    if (this.#wakeTimer === null) return;
    clearTimeout(this.#wakeTimer);
    this.#wakeTimer = null;
  }
}
