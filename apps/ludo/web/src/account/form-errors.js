import { messageFor } from './rules.js';

/**
 * Traduit le résultat d'un envoi de formulaire en ce que l'écran affiche :
 * - `fields` : un message par champ fautif, à placer sous le champ ;
 * - `banner` : le message du bandeau d'erreur, en tête du formulaire (role="alert").
 *
 * Le bandeau annonce l'erreur aux lecteurs d'écran ; le focus va ensuite sur le premier
 * champ fautif, dont le message est relié par aria-describedby (critère « erreurs
 * annoncées » du ticket S2-02).
 */

/** Résumé d'erreurs de champs pour le bandeau : « 2 champs à corriger : … ». */
export function summary(fieldErrors, labels) {
  const names = Object.keys(fieldErrors).map((field) => labels[field] ?? field);
  if (names.length === 0) return null;
  return names.length === 1
    ? `1 champ à corriger : ${names[0]}.`
    : `${names.length} champs à corriger : ${names.join(', ')}.`;
}

/** Erreurs du client (codes de règles) → messages, dans l'ordre des champs. */
export function clientErrors(rules, values) {
  const fields = {};
  for (const [field, rule] of Object.entries(rules)) {
    fields[field] = messageFor(field, rule, { value: values[field] ?? '' });
  }
  return fields;
}

/**
 * Erreur de l'API (HttpError de nyx-js, ou tout objet { code, message, details, retryAfter })
 * → { fields, banner }.
 *
 * @param {object} error
 * @param {object} values valeurs envoyées (pour préciser certains messages)
 * @param {object} labels libellés des champs, pour le résumé du bandeau
 */
export function serverErrors(error, values, labels) {
  const code = error?.code;
  if (code === 'VALIDATION_FAILED' || code === 'VALUE_TAKEN') {
    const fields = {};
    const rules = error.details?.fields ?? {};
    const messages = error.details?.messages ?? {};
    for (const [field, list] of Object.entries(rules)) {
      fields[field] = messageFor(field, list?.[0], { value: values[field] ?? '', fallback: messages[field]?.[0] ?? null });
    }
    return { fields, banner: summary(fields, labels) ?? error.message };
  }
  if (code === 'RATE_LIMITED') {
    const seconds = error.retryAfter ?? error.details?.retryAfter ?? 60;
    return { fields: {}, banner: `Trop d'essais. Réessayez dans ${seconds} s.` };
  }
  if (code === 'NETWORK_ERROR' || code === 'TIMEOUT') {
    return { fields: {}, banner: 'Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.' };
  }
  // INVALID_CREDENTIALS et autres : le message de l'API, rédigé pour être affiché.
  return { fields: {}, banner: typeof error?.message === 'string' && error.message !== '' ? error.message : 'Une erreur est survenue. Réessayez.' };
}
