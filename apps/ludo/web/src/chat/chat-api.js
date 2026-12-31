/**
 * Appels de l'API de la discussion (contrat : listMessages, postMessage, reportMessage).
 *
 * `cache: 'etag'` : sur un 304, le client HTTP renvoie le même objet qu'avant. Un message
 * n'est jamais renvoyé tout seul (`maxAttempts: 1`) : il pourrait être écrit deux fois.
 */
export function createChatApi(http) {
  return {
    /** → { data } : les 50 derniers messages, du plus ancien au plus récent. */
    list: (gameId, signal) => http.get(`/api/games/${gameId}/messages`, { signal, cache: 'etag', maxAttempts: 1 }),
    /** → le message enregistré. */
    send: (gameId, body) => http.post(`/api/games/${gameId}/messages`, { body }, { maxAttempts: 1 }),
    /** Motif : insult, harassment, spam ou other. */
    report: (messageId, reason, signal) => http.post(`/api/messages/${messageId}/reports`, { reason }, { signal }),
  };
}
