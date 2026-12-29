/**
 * Dernière salle reçue (création ou arrivée), gardée en mémoire le temps d'aller sur sa
 * page : la salle d'attente s'affiche sans nouvelle requête. Lue une seule fois ; un
 * rechargement de la page redemande la salle au serveur.
 */
export function createRooms() {
  let last = null;
  return {
    remember(view) {
      last = view;
    },
    take(gameId) {
      if (last === null || last.gameId !== gameId) return null;
      const view = last;
      last = null;
      return view;
    },
  };
}
