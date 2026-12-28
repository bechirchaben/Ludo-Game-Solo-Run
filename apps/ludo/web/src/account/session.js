/**
 * Session du joueur dans le navigateur (ADR 003 : rangement dans localStorage).
 *
 * Seul le nécessaire est gardé : le jeton, son échéance indicative et ce que l'en-tête
 * affiche (identifiant, pseudonyme, avatar, rôle). L'e-mail n'est pas recopié dans le
 * navigateur : minimisation des données (registre RGPD).
 *
 * Le stockage est injecté (localStorage dans l'application, objet en mémoire dans les
 * tests). Il peut être indisponible (navigation privée, quota) : la session vit alors
 * le temps de la page, sans erreur.
 */

const TOKEN_PATTERN = /^[0-9a-f]{64}$/;

function isSession(value) {
  return value !== null && typeof value === 'object'
    && typeof value.token === 'string' && TOKEN_PATTERN.test(value.token)
    && value.user !== null && typeof value.user === 'object'
    && Number.isInteger(value.user.id) && typeof value.user.nickname === 'string';
}

/** Ce qui est gardé d'une réponse `Session` de l'API. */
function keep({ token, expiresAt, user }) {
  return {
    token,
    expiresAt: typeof expiresAt === 'string' ? expiresAt : null,
    user: { id: user.id, nickname: user.nickname, avatar: user.avatar ?? null, role: user.role ?? 'player' },
  };
}

/**
 * @param {Storage | null} storage
 * @param {string} key
 */
export function createSession(storage, key = 'ludo.session') {
  let current = null;
  const listeners = new Set();

  try {
    const stored = JSON.parse(storage?.getItem(key) ?? 'null');
    if (isSession(stored)) current = keep(stored);
    else storage?.removeItem(key);
  } catch {
    current = null;
  }

  const write = () => {
    try {
      if (current === null) storage?.removeItem(key);
      else storage?.setItem(key, JSON.stringify(current));
    } catch {
      // Stockage plein ou interdit : la session reste en mémoire.
    }
    for (const listener of listeners) listener(current);
  };

  return {
    /** Jeton à envoyer (Authorization: Bearer), ou null. */
    token: () => current?.token ?? null,
    user: () => current?.user ?? null,
    isOpen: () => current !== null,
    /** Enregistre une réponse `Session` de l'API (inscription, connexion). */
    open(session) {
      if (!isSession(session)) throw new TypeError('Réponse de session invalide.');
      current = keep(session);
      write();
    },
    /**
     * Profil modifié (réponse `Me` de PATCH /api/me) : l'en-tête affiche le nouveau
     * pseudonyme et le nouvel avatar. Le jeton ne change pas. Ignoré sans session ouverte ou
     * pour un autre compte (réponse arrivée après un changement de session).
     */
    update(user) {
      if (current === null || user?.id !== current.user.id || typeof user.nickname !== 'string') return;
      current = keep({ ...current, user: { ...current.user, ...user } });
      write();
    },
    close() {
      if (current === null) return;
      current = null;
      write();
    },
    /** Avertit à chaque ouverture ou fermeture ; renvoie la fonction de désabonnement. */
    subscribe(listener) {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
  };
}
