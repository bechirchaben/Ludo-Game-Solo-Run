/**
 * Appels de l'API du salon (contrat : opérations listOpenGames, createGame, joinGame).
 *
 * Le salon est demandé avec `cache: 'etag'` : le client HTTP de nyx-js envoie
 * `If-None-Match`, et sur un 304 il renvoie le même objet qu'avant, donc aucun rendu.
 * `maxAttempts: 1` : c'est le Poller qui gère les échecs et la pause.
 * Une seule page de 50 parties (le maximum) : les filtres travaillent sur cette liste.
 */
export function createLobbyApi(http) {
  return {
    /** → réponse `Lobby` : parties ouvertes, pagination, joueurs en ligne. */
    list: (signal) => http.get('/api/games?pageSize=50', { signal, cache: 'etag', maxAttempts: 1 }),
    /** 'public' ou 'private' → vue de la salle (`GameView`), le créateur en est l'hôte. */
    create: (visibility, signal) => http.post('/api/games', { visibility }, { signal }),
    /** { gameId } depuis le salon, ou { code } pour une partie privée → `GameView`. */
    join: (target, signal) => http.post('/api/games/join', target, { signal }),
  };
}
