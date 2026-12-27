import { isDev } from '../config.js';

/**
 * type_checker de nyx-js (nyx-js.md § 11) : schémas déclaratifs pour les props des
 * composants et les options des constructeurs.
 *
 *   static props = { count: T.number, tags: T.arrayOf(T.string), mode: T.oneOf(['a', 'b']) };
 *
 * Chaque valeur est requise, sauf avec .optional (undefined et null admis).
 * En mode développement, une valeur fautive lève une TypeError qui nomme le composant,
 * la prop (chemin complet : "owner.id", "tags[2]"), le type attendu et la valeur reçue.
 * En production, rien n'est vérifié : aucun coût.
 */

const MAX_PROBLEMS = 5;

/** Description courte de la valeur reçue, sans tout recopier. */
function describe(value) {
  if (value === null) return 'null';
  switch (typeof value) {
    case 'string': {
      const shown = value.length > 30 ? `${value.slice(0, 30)}…` : value;
      return `${JSON.stringify(shown).replace(/…"$/, '…"')} (chaîne)`;
    }
    case 'number':
      return `${value} (nombre)`;
    case 'boolean':
      return `${value} (booléen)`;
    case 'function':
      return value.name ? `une fonction (${value.name})` : 'une fonction';
    case 'object':
      if (Array.isArray(value)) return `un tableau de ${value.length} élément(s)`;
      if (Object.getPrototypeOf(value) === Object.prototype || Object.getPrototypeOf(value) === null) return 'un objet';
      return `une instance de ${value.constructor?.name || 'objet'}`;
    default:
      return String(typeof value);
  }
}

/**
 * Un type : une fonction de contrôle qui renvoie la liste des problèmes trouvés
 * ({ path, message }), vide si la valeur convient.
 * @pattern Composite
 */
class Type {
  #check;

  /**
   * @param {string} name nom court, pour les unions (« chaîne ou fonction »)
   * @param {(value: unknown, path: string) => Array<{ path: string, message: string }>} check
   * @param {boolean} optional
   */
  constructor(name, check, optional = false) {
    this.name = name;
    this.#check = check;
    this.isOptional = optional;
  }

  /** Même type, qui admet aussi undefined et null. */
  get optional() {
    return new Type(this.name, this.#check, true);
  }

  validate(value, path) {
    if (value === undefined || value === null) {
      if (this.isOptional) return [];
      if (value === undefined) return [{ path, message: 'requise, absente' }];
    }
    return this.#check(value, path);
  }
}

/** Type simple : un test, et la phrase « … attendu(e) » qui va avec. */
const simple = (name, expected, test) => new Type(name, (value, path) => (test(value) ? [] : [{ path, message: `${expected}, reçu ${describe(value)}` }]));

const isPlainObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);

function assertType(type, where) {
  if (!(type instanceof Type)) throw new TypeError(`[nyx] ${where} : utiliser T.string, T.number…`);
}

export const T = {
  string: simple('chaîne', 'chaîne attendue', (value) => typeof value === 'string'),
  number: simple('nombre', 'nombre attendu', (value) => typeof value === 'number' && Number.isFinite(value)),
  integer: simple('entier', 'entier attendu', (value) => Number.isInteger(value)),
  boolean: simple('booléen', 'booléen attendu', (value) => typeof value === 'boolean'),
  func: simple('fonction', 'fonction attendue', (value) => typeof value === 'function'),
  object: simple('objet', 'objet attendu', isPlainObject),
  array: simple('tableau', 'tableau attendu', Array.isArray),
  any: new Type('valeur', () => []),

  /** Tableau dont chaque élément suit `item`. */
  arrayOf(item) {
    assertType(item, 'T.arrayOf');
    return new Type('tableau', (value, path) => {
      if (!Array.isArray(value)) return [{ path, message: `tableau attendu, reçu ${describe(value)}` }];
      return value.flatMap((element, index) => item.validate(element, `${path}[${index}]`));
    });
  },

  /** Objet dont les clés listées suivent leur type ; les autres clés sont admises. */
  shape(fields) {
    if (!isPlainObject(fields)) throw new TypeError('[nyx] T.shape attend un objet { clé: type }');
    for (const [key, type] of Object.entries(fields)) assertType(type, `T.shape, clé "${key}"`);
    return new Type('objet', (value, path) => {
      if (!isPlainObject(value)) return [{ path, message: `objet attendu, reçu ${describe(value)}` }];
      return Object.entries(fields).flatMap(([key, type]) => type.validate(value[key], `${path}.${key}`));
    });
  },

  /** Une valeur parmi une liste fermée (comparaison Object.is). */
  oneOf(values) {
    if (!Array.isArray(values) || values.length === 0) throw new TypeError('[nyx] T.oneOf attend un tableau de valeurs non vide');
    const listed = values.map((value) => JSON.stringify(value)).join(', ');
    return new Type(`une valeur parmi ${listed}`, (value, path) => (
      values.some((allowed) => Object.is(allowed, value)) ? [] : [{ path, message: `une valeur parmi ${listed} attendue, reçu ${describe(value)}` }]
    ));
  },

  /** Une valeur qui suit l'un des types. */
  oneOfType(types) {
    if (!Array.isArray(types) || types.length === 0) throw new TypeError('[nyx] T.oneOfType attend un tableau de types non vide');
    types.forEach((type) => assertType(type, 'T.oneOfType'));
    const names = types.map((type) => type.name).join(' ou ');
    return new Type(names, (value, path) => (
      types.some((type) => type.validate(value, path).length === 0) ? [] : [{ path, message: `attendu : ${names}, reçu ${describe(value)}` }]
    ));
  },

  /** Instance d'une classe (Date, AbortSignal…). */
  instanceOf(Class) {
    if (typeof Class !== 'function') throw new TypeError('[nyx] T.instanceOf attend une classe');
    return simple(`instance de ${Class.name}`, `instance de ${Class.name} attendue`, (value) => value instanceof Class);
  },

  /** Règle propre à l'application : un nom (« nombre positif ») et un test qui renvoie un booléen. */
  custom(name, test) {
    if (typeof name !== 'string' || typeof test !== 'function') throw new TypeError('[nyx] T.custom(nom, test) : nom en texte, test en fonction');
    return new Type(name, (value, path) => (test(value) ? [] : [{ path, message: `attendu : ${name}, reçu ${describe(value)}` }]));
  },
};

/** Problèmes d'un objet de valeurs contre un schéma { clé: type }. */
function problems(owner, schema, values, strict) {
  const found = [];
  for (const [key, type] of Object.entries(schema)) {
    if (!(type instanceof Type)) throw new TypeError(`[nyx] <${owner}> schéma invalide pour "${key}" : utiliser T.string, T.number…`);
    found.push(...type.validate(values[key], key));
  }
  if (strict) {
    for (const key of Object.keys(values)) {
      if (!(key in schema)) found.push({ path: key, message: 'inconnue' });
    }
  }
  return found;
}

function fail(owner, kind, found) {
  if (found.length === 0) return;
  const lines = found.slice(0, MAX_PROBLEMS).map(({ path, message }) => `[nyx] <${owner}> ${kind} "${path}" : ${message}`);
  if (found.length > MAX_PROBLEMS) lines.push(`… et ${found.length - MAX_PROBLEMS} autre(s)`);
  throw new TypeError(lines.join('\n'));
}

/**
 * Props d'un composant. Les props non déclarées (children, par exemple) sont admises.
 * @param {string} owner nom du composant
 */
export function checkProps(owner, schema, props) {
  if (!isDev()) return;
  fail(owner, 'prop', problems(owner, schema, props, false));
}

/**
 * Options d'un constructeur. Une option inconnue est signalée : c'est souvent une faute
 * de frappe (`timout`) qui serait sinon ignorée sans bruit.
 * @param {string} owner nom du constructeur
 */
export function checkArgs(owner, schema, options) {
  if (!isDev()) return;
  if (!isPlainObject(options)) throw new TypeError(`[nyx] <${owner}> options : objet attendu, reçu ${describe(options)}`);
  fail(owner, 'option', problems(owner, schema, options, true));
}

/** Vérification des props d'une classe de composant qui déclare `static props`. */
export function checkComponentProps(Class, props) {
  if (Class.props !== undefined && isDev()) checkProps(Class.name || 'Composant', Class.props, props);
}
