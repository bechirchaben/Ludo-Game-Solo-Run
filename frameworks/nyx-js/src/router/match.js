/**
 * Correspondance des chemins (fonctions pures, nyx-js.md § 9).
 * Motifs : '/salon', '/items/:id'. Une barre finale est ignorée ('/salon/' = '/salon').
 */

function segments(path) {
  const trimmed = path.length > 1 && path.endsWith('/') ? path.slice(0, -1) : path;
  return trimmed.split('/');
}

function decode(segment) {
  try {
    return decodeURIComponent(segment);
  } catch {
    return null;                                     // encodage invalide : pas de correspondance
  }
}

/**
 * @param {string} pattern motif de route, par ex. '/items/:id'
 * @param {string} pathname chemin de l'adresse (encodé, comme location.pathname)
 * @returns {Record<string, string> | null} paramètres décodés, ou null si le chemin ne correspond pas
 */
export function matchPath(pattern, pathname) {
  const expected = segments(pattern);
  const actual = segments(pathname);
  if (expected.length !== actual.length) return null;
  const params = {};
  for (let index = 0; index < expected.length; index += 1) {
    const value = decode(actual[index]);
    if (value === null) return null;
    if (expected[index].startsWith(':')) {
      if (value === '') return null;
      params[expected[index].slice(1)] = value;
    } else if (expected[index] !== value) {
      return null;
    }
  }
  return params;
}

/** '?retour=%2Fsalon&tri=nom' → { retour: '/salon', tri: 'nom' } ; une clé répétée garde sa dernière valeur. */
export function parseQuery(search) {
  return Object.fromEntries(new URLSearchParams(search));
}
