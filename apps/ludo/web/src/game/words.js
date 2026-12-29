import { SEATS } from '../ui/seat-marker.js';
import { START_SEATS, cellById, cellIdOf } from './board.js';
import { SAFE_SQUARES } from './rules.js';

/**
 * Les mots du jeu : noms des personnages, des places et des cases. Partagés par le plateau,
 * la liste des coups, le journal et les annonces, pour dire partout la même chose.
 */
const COLORS = { 1: 'red', 2: 'green', 3: 'yellow', 4: 'blue' };

/** Personnage → nom et icône du sprite. */
export const CHARACTERS = {
  horse: { label: 'Cheval', icon: 'cheval' },
  knight: { label: 'Chevalier', icon: 'chevalier' },
  mage: { label: 'Mage', icon: 'mage' },
  thief: { label: 'Voleur', icon: 'voleur' },
};

export const seatInfo = (seat) => SEATS[COLORS[seat]];
export const seatColor = (seat) => COLORS[seat];

/** « Cheval rouge (R) » : le personnage, la couleur et la lettre. */
export function pieceName({ seat, character }) {
  const { label, letter } = seatInfo(seat);
  return `${CHARACTERS[character].label} ${label.toLowerCase()} (${letter})`;
}

export const squareNumber = (square) => String(square).padStart(2, '0');

/** Endroit atteint, en quelques mots : « case 23 », « couloir 3 sur 5 », « arrivée ». */
export function placeName(seat, character, progress) {
  const cell = cellById(cellIdOf(seat, character, progress));
  if (cell.kind === 'track') return `case ${squareNumber(cell.square)}`;
  if (cell.kind === 'home') return `couloir ${cell.step} sur 5`;
  return cell.kind === 'goal' ? 'arrivée' : 'base';
}

/**
 * Nom accessible d'une case, du général au détail (composants.md, L2) :
 * « Case 23. Mage vert (V). Arrivée possible pour votre Chevalier, capture du Mage vert (V). »
 *
 * @param {object} cell une case de board.js
 * @param {{ occupants?: object[], arrivals?: object[], departures?: object[] }} content
 *   arrivals : coups qui finissent ici ; departures : coups qui partent d'ici
 */
export function cellName(cell, { occupants = [], arrivals = [], departures = [] } = {}) {
  const parts = [];
  if (cell.kind === 'track') {
    const start = START_SEATS.get(cell.square);
    parts.push(`Case ${squareNumber(cell.square)}${start ? `, départ ${seatInfo(start).label.toLowerCase()}` : ''}`);
    if (SAFE_SQUARES.has(cell.square)) parts.push('Sécurisée');
  } else if (cell.kind === 'home') {
    parts.push(`Couloir ${seatInfo(cell.seat).label.toLowerCase()}, case ${cell.step} sur 5`);
  } else if (cell.kind === 'base') {
    parts.push(`Base ${seatInfo(cell.seat).label.toLowerCase()}`);
    if (occupants.length === 0) parts.push(`Place du ${CHARACTERS[cell.character].label}, vide`);
  } else {
    parts.push('Arrivée');
  }
  parts.push(...occupants.map(pieceName));
  for (const { character } of departures) parts.push(`Votre ${CHARACTERS[character].label} peut jouer`);
  for (const { character, captured } of arrivals) {
    parts.push(`Arrivée possible pour votre ${CHARACTERS[character].label}${captured ? `, capture du ${pieceName(captured)}` : ''}`);
  }
  return `${parts.join('. ')}.`;
}
