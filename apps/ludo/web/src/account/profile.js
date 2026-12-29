/**
 * Profil (S2-03) : calculs purs de l'écran /profil, testés sans navigateur.
 */

/**
 * Changements à envoyer (PATCH /api/me) : seulement les champs modifiés, le pseudonyme sans
 * espaces autour (normalisation de l'API). Objet vide : rien à enregistrer.
 *
 * @param {{ nickname: string, avatar: { id: number } }} me profil actuel
 * @param {{ nickname: string, avatarId: number }} values valeurs du formulaire
 */
export function profileChanges(me, values) {
  const changes = {};
  const nickname = values.nickname.trim();
  if (nickname !== me.nickname) changes.nickname = nickname;
  if (values.avatarId !== me.avatar.id) changes.avatarId = values.avatarId;
  return changes;
}

const monthYear = new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric', timeZone: 'UTC' });

/**
 * Taux de victoire de l'API (0 à 1, 4 décimales) → « 33 % », arrondi à l'entier le plus
 * proche. Écrit à la main plutôt qu'avec Intl : l'espace avant « % » varie selon la version
 * des données de langue du navigateur ; ici, toujours l'espace fine insécable (U+202F).
 */
export function formatRate(rate) {
  return `${Math.round(rate * 100)}\u202f%`;
}

/** Date de création du compte (ISO 8601) → « Membre depuis décembre 2026 » ; vide si illisible. */
export function memberSince(createdAt) {
  const date = new Date(createdAt);
  return Number.isNaN(date.getTime()) ? '' : `Membre depuis ${monthYear.format(date)}`;
}
