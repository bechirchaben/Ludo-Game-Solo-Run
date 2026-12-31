/**
 * Appels de l'API des résultats (contrat : listMyGames, getLeaderboard, proposeRematch,
 * listMyInvitations, answerInvitation, getReplay).
 *
 * Les invitations sont interrogées par le salon : `cache: 'etag'` (un 304 renvoie le même
 * objet) et un seul essai, le Poller gérant les échecs et la pause.
 */
export function createResultsApi(http) {
  return {
    /** → `HistoryPage` : mes parties terminées, la plus récente d'abord. */
    history: (page, signal) => http.get(`/api/me/games?page=${page}&pageSize=10`, { signal }),
    /** → `LeaderboardPage` : 50 joueurs par page (US-23), et ma ligne dans `me`. */
    leaderboard: ({ page, sort }, signal) => http.get(`/api/leaderboard?page=${page}&pageSize=50&sort=${sort}`, { signal }),
    /** → `ReplayPage` : 200 étapes au plus à partir de l'événement `fromSeq`. */
    replay: (gameId, fromSeq, signal) => http.get(`/api/games/${gameId}/replay?fromSeq=${fromSeq}&limit=200`, { signal }),
    /** → `GameView` de la nouvelle salle. */
    rematch: (gameId, signal) => http.post(`/api/games/${gameId}/rematch`, undefined, { signal }),
    /** → `{ data }` : les invitations qui attendent ma réponse. */
    invitations: (signal) => http.get('/api/me/invitations', { signal, cache: 'etag', maxAttempts: 1 }),
    /** 'accepted' ou 'declined' → `{ invitation, game }` ; `game` est la salle rejointe, ou null. */
    answer: (invitationId, status, signal) => http.patch(`/api/invitations/${invitationId}`, { status }, { signal }),
  };
}
