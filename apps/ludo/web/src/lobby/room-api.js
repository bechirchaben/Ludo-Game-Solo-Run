/**
 * Appels de l'API de la salle d'attente (contrat : getGameState, setReady, startGame, leaveGame).
 *
 * `state` envoie la dernière version connue (`since`) : le serveur répond 304 si rien n'a
 * changé (un seul essai : le Poller gère les échecs et la pause), ce que le client HTTP traite comme une réponse sans succès. Ici c'est le cas normal.
 */
export function createRoomApi(http) {
  return {
    /** → vue de la salle (`GameView`), ou null si la version `since` est toujours la bonne. */
    async state(gameId, since, signal) {
      try {
        return await http.get(`/api/games/${gameId}/state${since === null ? '' : `?since=${since}`}`, { signal, maxAttempts: 1 });
      } catch (error) {
        if (error?.status === 304) return null;
        throw error;
      }
    },
    /** → vue à jour. Redire la même chose est sans effet. */
    ready: (gameId, isReady, signal) => http.post(`/api/games/${gameId}/ready`, { isReady }, { signal }),
    /** Hôte seulement → vue de la partie lancée. */
    start: (gameId, signal) => http.post(`/api/games/${gameId}/start`, undefined, { signal }),
    /** → null (204), même si la salle était déjà quittée. */
    leave: (gameId, signal) => http.post(`/api/games/${gameId}/leave`, undefined, { signal }),
  };
}
