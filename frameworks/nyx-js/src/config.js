/**
 * Configuration globale de nyx-js : mode développement et sortie des avertissements.
 *
 * En mode développement, les props dangereuses lèvent une erreur explicite et les
 * clés absentes ou en double sont signalées. En production, ces contrôles ne lèvent
 * rien : la prop refusée est simplement retirée (nyx-js.md § 1 et § 4).
 */

const defaultWarn = (message) => console.warn(message);

const settings = {
  dev: false,
  warn: defaultWarn,
};

/**
 * @param {{ dev?: boolean, warn?: ((message: string) => void) | null }} options
 *   `warn` remplace la sortie des avertissements (tests) ; `null` rétablit `console.warn`.
 */
export function configure(options = {}) {
  if (options.dev !== undefined) settings.dev = Boolean(options.dev);
  if (options.warn !== undefined) settings.warn = options.warn ?? defaultWarn;
}

export function isDev() {
  return settings.dev;
}

/** Avertissement de développement : silencieux en production. */
export function warn(message) {
  if (settings.dev) settings.warn(`[nyx] ${message}`);
}

/**
 * Refus d'une valeur dangereuse ou invalide : erreur en développement,
 * rien en production (l'appelant ignore alors la valeur).
 */
export function refuse(message) {
  if (settings.dev) throw new TypeError(`[nyx] ${message}`);
}
