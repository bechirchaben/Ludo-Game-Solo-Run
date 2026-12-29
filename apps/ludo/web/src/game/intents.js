/**
 * Une clé d'idempotence par **intention** (contrat § Idempotency-Key), pas par essai.
 *
 * Après une coupure, on ne sait pas si l'action a été jouée. Si le joueur redemande la même
 * action sur la même version, la même clé repart : le serveur rejoue sa réponse au lieu de
 * jouer deux fois. Une autre action, ou une autre version, est une nouvelle intention.
 */
export function createIntents(createKey) {
  let current = null;
  return {
    /** → { key, body } à envoyer pour cette action, décidée sur cette version. */
    prepare(action, expectedVersion) {
      const body = { ...action, expectedVersion };
      const signature = JSON.stringify(body);
      if (current?.signature !== signature) current = { signature, key: createKey() };
      return { key: current.key, body };
    },
    /** Réponse reçue (acceptée ou refusée) : l'intention est close. */
    settle() {
      current = null;
    },
  };
}

/** Vrai si l'on ignore ce que le serveur a fait : la clé doit resservir. */
export function isUnknownOutcome(error) {
  return !(error?.status >= 400 && error.status < 500);
}
