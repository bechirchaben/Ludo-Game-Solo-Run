/**
 * Appel des actions de jeu (contrat : playAction).
 *
 * La clé d'idempotence vient de l'appelant (une par intention) : le client HTTP peut donc
 * réessayer après une coupure sans risque de jouer deux fois.
 */
export function createGameApi(http) {
  return {
    /** body : { type: 'roll' | 'move' | 'use_ability', character?, targetSeat?, targetCharacter?, expectedVersion } → vue à jour. */
    act: (gameId, body, key, signal) => http.post(`/api/games/${gameId}/actions`, body, { idempotencyKey: key, signal }),
  };
}
