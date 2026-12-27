/**
 * Classement des props d'un élément, partagé par h() (contrôle) et dom.js (application).
 * Règles décrites dans nyx-js.md § 4.
 */

/** Affectées comme propriétés du DOM : l'attribut ne reflète pas l'état courant d'un champ. */
export const PROPERTY_PROPS = new Set(['value', 'checked', 'selected', 'disabled']);

/** Props qui contiennent une URL : une URL javascript: y exécuterait du code. */
const URL_PROPS = new Set(['href', 'src', 'action', 'formaction', 'xlink:href']);

/** onClick, onKeyDown… : « on » suivi d'une majuscule. */
export function isEventProp(name) {
  return /^on[A-Z]/.test(name);
}

/** onClick → click, onKeyDown → keydown. */
export function eventType(name) {
  return name.slice(2).toLowerCase();
}

/** Propriété personnalisée CSS : --nom. */
export function isCustomProperty(name) {
  return name.startsWith('--');
}

/**
 * Les navigateurs ignorent espaces et caractères de contrôle dans le schéma d'une URL :
 * « java\tscript: » ou « JavaScript: » s'exécutent comme « javascript: ».
 */
function isJavascriptUrl(value) {
  let compact = '';
  for (const character of value) {
    if (character.charCodeAt(0) > 0x20) compact += character;
  }
  return compact.toLowerCase().startsWith('javascript:');
}

/**
 * Raison du refus d'une prop, ou null si elle est acceptée.
 * Le contenu de `style` (clés) est contrôlé à part, dans h().
 */
export function propProblem(name, value) {
  if (name === 'innerHTML' || name === 'outerHTML') {
    return `« ${name} » est interdit : tout texte passe par des nœuds texte (protection XSS)`;
  }
  if (/^on[a-z]/.test(name)) {
    return `« ${name} » est interdit : utiliser on + majuscule avec une fonction (onClick)`;
  }
  if ((isEventProp(name) || name === 'ref') && value !== null && value !== undefined && typeof value !== 'function') {
    return `« ${name} » attend une fonction`;
  }
  if (URL_PROPS.has(name) && typeof value === 'string' && isJavascriptUrl(value)) {
    return `« ${name} » : les URL javascript: sont interdites`;
  }
  if (name === 'style' && value !== null && value !== undefined && (typeof value !== 'object' || Array.isArray(value))) {
    return '« style » attend un objet de propriétés personnalisées ({ \'--nyx-x\': 1 }) : la CSP bloque l\'attribut style';
  }
  return null;
}
