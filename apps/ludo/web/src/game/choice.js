/**
 * Choix d'un coup sur le plateau, en deux temps, sans DOM : choisir un personnage, puis
 * valider sa case d'arrivée. Rien n'est joué à la première validation.
 */
export const sameMove = (a, b) => a !== null && b !== null && a.character === b.character && a.to === b.to;

/**
 * Effet d'une validation (Entrée, Espace, clic) sur une case.
 *
 * @param {object[]} moves coups possibles (preview.js)
 * @param {object | null} selected coup déjà choisi
 * @param {string} cellId case validée
 * @returns {{ type: 'play' | 'select', move: object } | { type: 'cancel' } | null} null : rien à faire ici
 */
export function choose(moves, selected, cellId) {
  if (selected !== null && cellId === selected.toCell) return { type: 'play', move: selected };

  const departures = moves.filter((move) => move.fromCell === cellId);
  if (departures.length > 0) {
    // Deux personnages jouables sur la même case : chaque validation passe au suivant.
    const next = departures[departures.findIndex((move) => sameMove(move, selected)) + 1];
    return next === undefined ? { type: 'cancel' } : { type: 'select', move: next };
  }
  // Case d'arrivée d'un seul personnage : elle le choisit ; une seconde validation joue.
  const arrivals = moves.filter((move) => move.toCell === cellId);
  return arrivals.length === 1 ? { type: 'select', move: arrivals[0] } : null;
}

/**
 * Cible désignée par une case (composants.md, L9) ; plusieurs cibles sur la case : chaque
 * validation passe à la suivante. Rien n'est joué ici : le bouton du panneau envoie.
 *
 * @param {{ key: string, cells: string[] }[]} targets
 * @param {string | null} targeted clé de la cible déjà choisie
 * @returns {object | null} null : pas de cible ici
 */
export function chooseTarget(targets, targeted, cellId) {
  const here = targets.filter((target) => target.cells.includes(cellId));
  return here[(here.findIndex((target) => target.key === targeted) + 1) % here.length] ?? null;
}
