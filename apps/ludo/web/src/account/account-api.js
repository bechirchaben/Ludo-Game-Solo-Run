/**
 * Appels de l'API des comptes (contrat : opérations 1 à 5 et 12). Le client HTTP de nyx-js
 * ajoute le jeton (getToken) et transforme toute erreur en HttpError.
 */
export function createAccountApi(http) {
  return {
    /** → réponse `Session` (201). */
    register: ({ email, nickname, password }, signal) => http.post('/api/auth/register', { email, nickname, password }, { signal }),
    /** → réponse `Session` (200), ou HttpError INVALID_CREDENTIALS (401). */
    login: ({ email, password }, signal) => http.post('/api/auth/login', { email, password }, { signal }),
    /** → null (204) : le jeton courant est révoqué. */
    logout: () => http.post('/api/auth/logout'),
    /** → réponse `Me` : profil, e-mail et statistiques du joueur connecté (S2-03). */
    me: (signal) => http.get('/api/me', { signal }),
    /** Changements partiels { nickname?, avatarId? } → réponse `Me` mise à jour. */
    updateMe: (changes, signal) => http.patch('/api/me', changes, { signal }),
    /** → { data: Avatar[] } : la liste des avatars proposés. */
    avatars: (signal) => http.get('/api/avatars', { signal }),
  };
}

/**
 * Adresse de retour après connexion (`?retour=/salon`) : seulement un chemin interne,
 * jamais une adresse d'un autre site (redirection ouverte).
 */
export function safeReturn(value, fallback = '/salon') {
  return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//') && !value.includes('\\') ? value : fallback;
}
