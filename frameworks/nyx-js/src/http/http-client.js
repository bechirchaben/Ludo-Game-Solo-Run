import { T, checkArgs } from '../types/types.js';
import { HttpError } from './http-error.js';

/** Méthodes sans effet supplémentaire si on les répète : elles peuvent être réessayées. */
const IDEMPOTENT = new Set(['GET', 'HEAD', 'PUT', 'DELETE', 'OPTIONS']);

/** Erreurs qui valent un nouvel essai : rien reçu, délai dépassé, serveur surchargé ou en panne. */
function isTransient(error) {
  return error.code === 'NETWORK_ERROR' || error.code === 'TIMEOUT' || error.status === 429 || error.status >= 500;
}

/** En-tête Retry-After : un nombre de secondes ou une date HTTP. */
function parseRetryAfter(value) {
  if (value === null) return null;
  if (/^\d+$/.test(value.trim())) return Number(value.trim());
  const date = Date.parse(value);
  return Number.isNaN(date) ? null : Math.max(0, Math.ceil((date - Date.now()) / 1000));
}

function parseJson(text) {
  if (text === '') return { ok: true, value: null };
  try {
    return { ok: true, value: JSON.parse(text) };
  } catch {
    return { ok: false, value: undefined };
  }
}

/** Réponse d'erreur → HttpError, à partir du format unique { error: { code, message, details } }. */
function toHttpError(status, headers, text) {
  const retryAfter = parseRetryAfter(headers.get('Retry-After'));
  const body = parseJson(text).value?.error;
  if (body !== null && typeof body === 'object' && typeof body.code === 'string' && typeof body.message === 'string') {
    const details = body.details !== null && typeof body.details === 'object' ? body.details : {};
    return new HttpError({ status, code: body.code, message: body.message, details, retryAfter });
  }
  return new HttpError({ status, code: `HTTP_${status}`, message: `Erreur HTTP ${status}.`, retryAfter });
}

const positive = T.custom('nombre positif', (value) => typeof value === 'number' && value > 0);

/** Options du constructeur (type_checker, vérifiées en mode développement). */
const OPTIONS = {
  baseUrl: T.string.optional,
  timeout: positive.optional,
  maxAttempts: T.integer.optional,
  baseDelay: positive.optional,
  maxDelay: positive.optional,
  getToken: T.func.optional,
  fetch: T.func.optional,
  random: T.func.optional,
};

const aborted = () => new HttpError({ code: 'ABORTED', message: 'Requête annulée.' });

/** Clé d'idempotence : à créer une fois par intention, puis à réutiliser telle quelle à chaque nouvel envoi. */
export function createIdempotencyKey() {
  return crypto.randomUUID();
}

/**
 * Client HTTP de l'application, au-dessus de fetch (nyx-js.md § 10).
 * - Délai maximal par essai (8 s par défaut), lecture du corps comprise.
 * - Nouveaux essais (3 au plus) sur coupure réseau, délai dépassé, 429 et 5xx ; jamais sur
 *   les autres 4xx. Seulement pour les méthodes idempotentes, ou un POST/PATCH qui porte
 *   une Idempotency-Key. Attente croissante avec une part aléatoire, ou Retry-After.
 *   `maxAttempts` se règle aussi par requête : 1 pour une interrogation du Poller, qui gère
 *   lui-même les échecs et la pause (sinon un nouvel essai partirait d'un onglet masqué).
 * - Jeton fourni par getToken() : le framework ne sait pas où l'application le range.
 * - Seuls les chemins de l'API ('/…') sont acceptés : le jeton ne part jamais vers un autre site.
 * - Toute erreur est une HttpError.
 *
 * Les états de chargement passent par asyncAction et asyncReducer (store) : le client est
 * injecté dans le contexte du store, createStore(reducer, état, { http }).
 *
 * @pattern Facade
 */
export class HttpClient {
  #baseUrl;
  #timeout;
  #maxAttempts;
  #baseDelay;
  #maxDelay;
  #getToken;
  #fetch;
  #random;
  /** Réponses mémorisées par adresse pour cache: 'etag' : { etag, data }. */
  #etags = new Map();

  constructor(options = {}) {
    checkArgs('HttpClient', OPTIONS, options);
    const {
      baseUrl = '',
      timeout = 8000,
      maxAttempts = 3,
      baseDelay = 500,
      maxDelay = 30000,
      getToken = () => null,
      fetch: fetchImpl = (...args) => globalThis.fetch(...args),
      random = Math.random,
    } = options;
    HttpClient.#checkAttempts(maxAttempts);
    this.#baseUrl = baseUrl.replace(/\/$/, '');
    this.#timeout = timeout;
    this.#maxAttempts = maxAttempts;
    this.#baseDelay = baseDelay;
    this.#maxDelay = maxDelay;
    this.#getToken = getToken;
    this.#fetch = fetchImpl;
    this.#random = random;
  }

  get(path, options) {
    return this.request('GET', path, options);
  }

  delete(path, options) {
    return this.request('DELETE', path, options);
  }

  post(path, body, options = {}) {
    return this.request('POST', path, { ...options, body });
  }

  put(path, body, options = {}) {
    return this.request('PUT', path, { ...options, body });
  }

  patch(path, body, options = {}) {
    return this.request('PATCH', path, { ...options, body });
  }

  /**
   * @param {string} method
   * @param {string} path chemin de l'API, commençant par '/'
   * @param {{ body?: unknown, headers?: object, signal?: AbortSignal, timeout?: number,
   *           idempotencyKey?: string, cache?: 'etag', maxAttempts?: number }} options
   * @returns {Promise<unknown>} le corps JSON de la réponse, ou null s'il est vide
   */
  async request(method, path, { body, headers = {}, signal, timeout = this.#timeout, idempotencyKey, cache, maxAttempts = this.#maxAttempts } = {}) {
    HttpClient.#checkAttempts(maxAttempts);
    if (typeof path !== 'string' || !path.startsWith('/') || path.startsWith('//')) {
      throw new TypeError(`[nyx] chemin d'API invalide : « ${String(path)} » (attendu : '/…')`);
    }
    if (idempotencyKey !== undefined && (typeof idempotencyKey !== 'string' || idempotencyKey === '')) {
      throw new TypeError('[nyx] idempotencyKey doit être une chaîne non vide');
    }
    const verb = method.toUpperCase();
    const url = this.#baseUrl + path;
    const retryable = IDEMPOTENT.has(verb) || idempotencyKey !== undefined;
    const useEtag = cache === 'etag' && verb === 'GET';

    for (let attempt = 1; ; attempt += 1) {
      if (signal?.aborted) throw aborted();
      let error;
      try {
        const init = { method: verb, headers: this.#headers(headers, body, idempotencyKey, useEtag ? this.#etags.get(url) : undefined) };
        if (body !== undefined) init.body = JSON.stringify(body);
        const response = await this.#attempt(url, init, signal, timeout);
        return this.#read(url, response, useEtag);
      } catch (caught) {
        if (!(caught instanceof HttpError)) throw caught;
        error = caught;
      }
      if (!retryable || attempt >= maxAttempts || !isTransient(error)) throw error;
      await this.#wait(this.#delay(attempt, error), signal);
    }
  }

  static #checkAttempts(value) {
    if (!Number.isInteger(value) || value < 1) throw new TypeError('[nyx] maxAttempts doit être un entier ≥ 1');
  }

  #headers(extra, body, idempotencyKey, remembered) {
    const headers = { Accept: 'application/json', ...extra };
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    const token = this.#getToken();
    if (token) headers.Authorization = `Bearer ${token}`;
    if (idempotencyKey !== undefined) headers['Idempotency-Key'] = idempotencyKey;
    if (remembered !== undefined) headers['If-None-Match'] = remembered.etag;
    return headers;
  }

  /** Un essai : la requête et la lecture du corps, sous un délai maximal. */
  async #attempt(url, init, signal, timeout) {
    const controller = new AbortController();
    let timedOut = false;
    const timer = setTimeout(() => {
      timedOut = true;
      controller.abort();
    }, timeout);
    const onAbort = () => controller.abort();
    signal?.addEventListener('abort', onAbort, { once: true });
    try {
      const response = await this.#fetch(url, { ...init, signal: controller.signal });
      const text = await Promise.race([
        response.text(),
        new Promise((resolve, reject) => {
          controller.signal.addEventListener('abort', () => reject(new DOMException('aborted', 'AbortError')), { once: true });
        }),
      ]);
      return { status: response.status, headers: response.headers, text };
    } catch {
      if (timedOut) throw new HttpError({ code: 'TIMEOUT', message: `Pas de réponse du serveur en ${timeout} ms.` });
      if (signal?.aborted) throw aborted();
      throw new HttpError({ code: 'NETWORK_ERROR', message: 'Le serveur est injoignable.' });
    } finally {
      clearTimeout(timer);
      signal?.removeEventListener('abort', onAbort);
    }
  }

  #read(url, { status, headers, text }, useEtag) {
    if (status === 304 && useEtag && this.#etags.has(url)) return this.#etags.get(url).data;
    if (status < 200 || status >= 300) throw toHttpError(status, headers, text);
    const parsed = parseJson(text);
    if (!parsed.ok) throw new HttpError({ status, code: 'INVALID_RESPONSE', message: 'Réponse du serveur illisible.' });
    if (useEtag) {
      const etag = headers.get('ETag');
      if (etag !== null) this.#etags.set(url, { etag, data: parsed.value });
      else this.#etags.delete(url);
    }
    return parsed.value;
  }

  /** Attente avant l'essai suivant : Retry-After s'il est fourni, sinon 0,5 s puis 1 s… (moitié fixe, moitié aléatoire). */
  #delay(attempt, error) {
    if (error.retryAfter !== null) return Math.min(error.retryAfter * 1000, this.#maxDelay);
    const ceiling = Math.min(this.#baseDelay * 2 ** (attempt - 1), this.#maxDelay);
    return Math.round(ceiling / 2 + this.#random() * (ceiling / 2));
  }

  #wait(ms, signal) {
    return new Promise((resolve, reject) => {
      const onAbort = () => {
        clearTimeout(timer);
        reject(aborted());
      };
      const timer = setTimeout(() => {
        signal?.removeEventListener('abort', onAbort);
        resolve();
      }, ms);
      signal?.addEventListener('abort', onAbort, { once: true });
    });
  }
}
