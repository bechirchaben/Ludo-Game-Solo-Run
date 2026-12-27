/**
 * Erreur unique du client HTTP (nyx-js.md § 10) : toute requête qui échoue la produit,
 * qu'il s'agisse d'une réponse d'erreur de l'API ou d'un problème avant la réponse.
 *
 * Codes produits par le client lui-même (status = 0, aucune réponse exploitable) :
 * - NETWORK_ERROR : serveur injoignable ou connexion coupée ;
 * - TIMEOUT : délai maximal dépassé ;
 * - ABORTED : requête annulée par l'appelant (démontage d'un composant, par exemple).
 * INVALID_RESPONSE : réponse de succès dont le corps n'est pas du JSON lisible.
 * HTTP_<statut> : réponse d'erreur qui ne suit pas le format unique de l'API.
 */
export class HttpError extends Error {
  /**
   * @param {{ status?: number, code: string, message: string, details?: object, retryAfter?: number | null }} fields
   */
  constructor({ status = 0, code, message, details = {}, retryAfter = null }) {
    super(message);
    this.name = 'HttpError';
    this.status = status;
    this.code = code;
    this.details = details;
    /** Secondes d'attente demandées par le serveur (en-tête Retry-After), sinon null. */
    this.retryAfter = retryAfter;
  }
}
