/**
 * Déplacement du focus dans une grille (motif « grid » du guide WAI-ARIA, nyx-js.md § 8.2).
 *
 * Partie pure : la fonction dit **où aller**, le composant déplace le focus et garde un seul
 * tabindex="0" (roving tabindex). La grille peut avoir des trous et des cellules étendues :
 * une flèche va à la cellule suivante dans la direction, même après un vide.
 */
const DIRECTIONS = {
  ArrowRight: { axis: 'col', step: 1 },
  ArrowLeft: { axis: 'col', step: -1 },
  ArrowDown: { axis: 'row', step: 1 },
  ArrowUp: { axis: 'row', step: -1 },
};

const start = (cell, axis) => cell[axis];
const end = (cell, axis) => cell[axis] + (cell[`${axis}Span`] ?? 1) - 1;
/** Ligne (ou colonne) suivie depuis une cellule étendue : celle de son milieu. */
const middle = (cell, axis) => Math.floor((start(cell, axis) + end(cell, axis)) / 2);
const crosses = (cell, axis, line) => start(cell, axis) <= line && line <= end(cell, axis);

/**
 * @param {{ id: string, row: number, col: number, rowSpan?: number, colSpan?: number }[]} cells
 * @param {string} currentId cellule qui a le focus
 * @param {string} key touche appuyée (propriété « key » de l'événement clavier)
 * @param {{ ctrlKey?: boolean }} [options] Ctrl + Début ou Fin : première ou dernière cellule de la grille
 * @returns {string | null} cellule où aller, ou null (autre touche, bord atteint)
 */
export function gridTarget(cells, currentId, key, { ctrlKey = false } = {}) {
  const current = cells.find((cell) => cell.id === currentId);
  if (current === undefined) return null;

  if (key === 'Home' || key === 'End') {
    const line = middle(current, 'row');
    const ordered = cells
      .filter((cell) => ctrlKey || crosses(cell, 'row', line))
      .sort((a, b) => (ctrlKey ? a.row - b.row : 0) || a.col - b.col);
    const target = key === 'Home' ? ordered[0] : ordered[ordered.length - 1];
    return target.id === currentId ? null : target.id;
  }

  const direction = DIRECTIONS[key];
  if (direction === undefined) return null;
  const { axis, step } = direction;
  const cross = axis === 'col' ? 'row' : 'col';
  const line = middle(current, cross);
  /** Écart entre les bords qui se font face ; positif si la cellule est du bon côté. */
  const gap = (cell) => (step > 0 ? start(cell, axis) - end(current, axis) : start(current, axis) - end(cell, axis));
  let nearest = null;
  for (const cell of cells) {
    if (!crosses(cell, cross, line) || gap(cell) <= 0) continue;
    if (nearest === null || gap(cell) < gap(nearest)) nearest = cell;
  }
  return nearest?.id ?? null;
}
