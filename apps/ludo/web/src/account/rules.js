/**
 * Règles des formulaires de compte, côté client (registre RGPD § 5).
 *
 * Elles reprennent celles de l'API pour un retour immédiat, sans aller-retour réseau. Le
 * serveur ne fait jamais confiance au client : il revérifie tout et peut refuser ce que
 * ces règles ont laissé passer (adresse déjà prise, format refusé).
 *
 * Une erreur est un **code de règle**, le même que dans `details.fields` de l'API
 * (`required`, `min_length`…). messageFor() le traduit en phrase : le client et le serveur
 * partagent ainsi le vocabulaire, et l'interface garde des messages précis.
 */

/** Aide du champ pseudonyme (inscription et profil) ; espaces insécables dans les guillemets. */
export const NICKNAME_HELP = '3 à 20 caractères : lettres sans accents, chiffres, «\u00a0_\u00a0» et «\u00a0-\u00a0». Visible par les autres joueurs.';

const NICKNAME_PATTERN = /^[A-Za-z0-9_-]+$/;
const RESERVED_PREFIX = 'supprime-';
// Vérification légère : l'API applique la règle complète.
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const encoder = new TextEncoder();

/** Normalisation de l'API : e-mail sans espaces autour et en minuscules, pseudonyme sans espaces autour. */
export function normalize(values) {
  return {
    ...values,
    ...(typeof values.email === 'string' ? { email: values.email.trim().toLowerCase() } : {}),
    ...(typeof values.nickname === 'string' ? { nickname: values.nickname.trim() } : {}),
  };
}

const length = (value) => [...value].length;

function emailRule(value) {
  if (value === '') return 'required';
  if (length(value) > 254) return 'max_length';
  return EMAIL_PATTERN.test(value) ? null : 'email';
}

function nicknameRule(value) {
  if (value === '') return 'required';
  if (length(value) < 3) return 'min_length';
  if (length(value) > 20) return 'max_length';
  return NICKNAME_PATTERN.test(value) && !value.startsWith(RESERVED_PREFIX) ? null : 'pattern';
}

function newPasswordRule(value) {
  if (value === '') return 'required';
  if (length(value) < 12) return 'min_length';
  // 64 caractères et 72 octets au plus : bcrypt ignore ce qui dépasse 72 octets.
  return length(value) > 64 || encoder.encode(value).length > 72 ? 'max_length' : null;
}

/** Collecte les erreurs dans l'ordre des champs du formulaire : { champ: code }. */
function collect(checks) {
  const errors = {};
  for (const [field, rule] of checks) {
    if (rule !== null) errors[field] = rule;
  }
  return errors;
}

/** Inscription : valeurs déjà normalisées → { champ: code de règle } (vide si tout va bien). */
export function validateRegister({ email = '', nickname = '', password = '' }) {
  return collect([['email', emailRule(email)], ['nickname', nicknameRule(nickname)], ['password', newPasswordRule(password)]]);
}

/** Connexion : seul le format est vérifié ; un mauvais mot de passe, c'est l'API qui le dit. */
export function validateLogin({ email = '', password = '' }) {
  return collect([['email', emailRule(email)], ['password', password === '' ? 'required' : null]]);
}

/** Profil (S2-03) : le pseudonyme suit les règles de l'inscription ; l'avatar est choisi dans la liste. */
export function validateProfile({ nickname = '' }) {
  return collect([['nickname', nicknameRule(nickname)]]);
}

const MESSAGES = {
  email: {
    required: 'Saisissez votre adresse e-mail.',
    email: 'Adresse e-mail invalide (exemple : nom@domaine.fr).',
    max_length: '254 caractères au plus.',
    taken: 'Un compte utilise déjà cette adresse e-mail.',
  },
  nickname: {
    required: 'Choisissez un pseudonyme.',
    min_length: 'Au moins 3 caractères.',
    max_length: '20 caractères au plus.',
    pattern: 'Lettres sans accents, chiffres, « _ » et « - » uniquement.',
    taken: 'Ce pseudonyme est déjà pris.',
  },
  avatarId: {
    required: 'Choisissez un avatar de la liste.',
    in: 'Choisissez un avatar de la liste.',
    integer_between: 'Choisissez un avatar de la liste.',
  },
  password: {
    required: 'Saisissez votre mot de passe.',
    min_length: 'Au moins 12 caractères.',
    max_length: '64 caractères au plus, et 72 octets : un caractère accentué en compte deux.',
  },
};

/**
 * Phrase affichée sous un champ pour un code de règle. La valeur précise un cas : un
 * pseudonyme qui commence par « supprime- » est réservé aux comptes supprimés.
 * Code inconnu : le message du serveur (fallback), sinon une phrase générique.
 */
export function messageFor(field, rule, { value = '', fallback = null } = {}) {
  if (field === 'nickname' && rule === 'pattern' && value.startsWith(RESERVED_PREFIX)) {
    return 'Ce début de pseudonyme est réservé : choisissez-en un autre.';
  }
  return MESSAGES[field]?.[rule] ?? fallback ?? 'Valeur invalide.';
}
