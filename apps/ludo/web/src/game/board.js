import { CHARACTERS, FINISH, LAST_ON_TRACK, START_SQUARES, squareOf } from './rules.js';

/**
 * Géométrie du plateau (règles § 2.1 et 2.3), sans DOM : les cases atteignables, leur place
 * sur la grille de 15 × 15, et la case où se trouve un personnage.
 *
 * Chaque case a un identifiant stable (`track-23`, `home-2-3`, `base-1-horse`, `goal`) : il sert de
 * clé au DOM virtuel, donc le focus reste sur la case quand le contenu change.
 */
/** Case de départ → place (règles § 2.2). */
export const START_SEATS = new Map(Object.entries(START_SQUARES).map(([seat, square]) => [square, Number(seat)]));

/** Coordonnées (ligne, colonne) des cases 00 à 51, dans le sens horaire. */
const TRACK = (() => {
  const from = (row, col, rowStep, colStep, count) => Array.from({ length: count }, (_, i) => [row + i * rowStep, col + i * colStep]);
  return [
    ...from(6, 1, 0, 1, 5), ...from(5, 6, -1, 0, 6), ...from(0, 7, 0, 1, 2),
    ...from(1, 8, 1, 0, 5), ...from(6, 9, 0, 1, 6), ...from(7, 14, 1, 0, 2),
    ...from(8, 13, 0, -1, 5), ...from(9, 8, 1, 0, 6), ...from(14, 7, 0, -1, 2),
    ...from(13, 6, -1, 0, 5), ...from(8, 5, 0, -1, 6), ...from(7, 0, -1, 0, 2),
  ];
})();

/** Couloir d'arrivée de chaque place : case 1 à 5, du bord vers le centre. */
const HOME = {
  1: (step) => [7, step],
  2: (step) => [step, 7],
  3: (step) => [7, 14 - step],
  4: (step) => [14 - step, 7],
};

/** Coin supérieur gauche de la base (6 × 6) de chaque place. */
export const BASE_CORNERS = { 1: [0, 0], 2: [0, 9], 3: [9, 9], 4: [9, 0] };

const SEAT_NUMBERS = [1, 2, 3, 4];

/** Les 89 cases atteignables : 52 du circuit, 20 des couloirs, 16 places de base et l'arrivée. */
export const CELLS = [
  ...TRACK.map(([row, col], square) => ({ id: `track-${square}`, kind: 'track', row, col, square })),
  ...SEAT_NUMBERS.flatMap((seat) => [1, 2, 3, 4, 5].map((step) => {
    const [row, col] = HOME[seat](step);
    return { id: `home-${seat}-${step}`, kind: 'home', row, col, seat, step };
  })),
  ...SEAT_NUMBERS.flatMap((seat) => CHARACTERS.map((character, i) => {
    const [row, col] = BASE_CORNERS[seat];
    return {
      id: `base-${seat}-${character}`, kind: 'base', row: row + 1 + 2 * Math.floor(i / 2), col: col + 1 + 2 * (i % 2),
      rowSpan: 2, colSpan: 2, seat, character,
    };
  })),
  { id: 'goal', kind: 'goal', row: 6, col: 6, rowSpan: 3, colSpan: 3 },
];

const BY_ID = new Map(CELLS.map((cell) => [cell.id, cell]));
export const cellById = (id) => BY_ID.get(id);

/** Lignes de la grille, cases de gauche à droite (structure row / gridcell attendue par ARIA). */
export const ROWS = Array.from({ length: 15 }, (_, row) => CELLS.filter((cell) => cell.row === row).sort((a, b) => a.col - b.col));

/** Case d'un personnage, d'après sa place et sa progression. */
export function cellIdOf(seat, character, progress) {
  if (progress < 0) return `base-${seat}-${character}`;
  if (progress <= LAST_ON_TRACK) return `track-${squareOf(seat, progress)}`;
  return progress < FINISH ? `home-${seat}-${progress - LAST_ON_TRACK}` : 'goal';
}

/** Milieu d'une case, en cases : extrémité d'une flèche. */
export function centerOf(id) {
  const { row, col, rowSpan = 1, colSpan = 1 } = cellById(id);
  return { x: col + colSpan / 2, y: row + rowSpan / 2 };
}

/** Personnages regroupés par case : Map identifiant → personnages. */
export function piecesByCell(pieces) {
  const cells = new Map();
  for (const piece of pieces) {
    const id = cellIdOf(piece.seat, piece.character, piece.progress);
    cells.set(id, [...(cells.get(id) ?? []), piece]);
  }
  return cells;
}
