import { SEATS } from '../ui/seat-marker.js';
import { START_SEATS, cellById, cellIdOf } from './board.js';
import { SAFE_SQUARES } from './rules.js';

/**
 * Les mots du jeu : noms des personnages, des places et des cases. Partagés par le plateau,
 * la liste des coups, le journal et les annonces, pour dire partout la même chose.
 */
const COLORS = { 1: 'red', 2: 'green', 3: 'yellow', 4: 'blue' };

/** Personnage → nom, icône du sprite, passif et capacité en clair (règles § 3.1 et 3.2). */
export const CHARACTERS = {
  horse: {
    label: 'Cheval', icon: 'cheval', passive: 'Trot : avance d\'une case de plus quand le dé est impair.',
    ability: { name: 'Saut d\'Obstacle', effect: 'À ce tour, votre Cheval peut franchir un blocage, sans s\'y arrêter.' },
  },
  knight: {
    label: 'Chevalier', icon: 'chevalier',
    passive: 'Armure Lourde : un déplacement ne le capture qu\'avec un 6 au dé. Elle ne protège pas des cartes ni des capacités.',
    ability: { name: 'Coup de Bouclier', effect: 'Repousse de 3 cases un adversaire sur une case voisine.' },
  },
  mage: {
    label: 'Mage', icon: 'mage',
    passive: 'Protection Arcanique : sur une case sécurisée, il protège des cartes et capacités adverses les personnages de son joueur à 3 cases au plus, lui compris.',
    ability: { name: 'Échange Téléporté', effect: 'Échange sa place avec un personnage à 6 cases au plus.' },
  },
  thief: {
    label: 'Voleur', icon: 'voleur',
    passive: 'Marche Ombragée : ne déclenche aucun piège. La nuit, avance d\'une case de plus et ne peut être visé par aucune carte ni capacité.',
    ability: { name: 'Vol à la Tire', effect: 'Vole une carte au hasard à un adversaire à 4 cases au plus.' },
  },
};

/** Piège posé → nom et icône du sprite (règles § 6.1). */
export const TRAPS = {
  PIT_TRAP: { label: 'Fosse Piégée', icon: 'fosse' },
  SPIKE_TRAP: { label: 'Case à Pics', icon: 'pics' },
};

export const upperFirst = (text) => text.charAt(0).toUpperCase() + text.slice(1);
export const seatInfo = (seat) => SEATS[COLORS[seat]];
export const seatColor = (seat) => COLORS[seat];

/** « Cheval rouge (R) » : le personnage, la couleur et la lettre. */
export function pieceName({ seat, character }) {
  const { label, letter } = seatInfo(seat);
  return `${CHARACTERS[character].label} ${label.toLowerCase()} (${letter})`;
}

/** « votre Cheval » si le personnage est à moi, « Cheval rouge (R) » sinon. */
export const ownPieceName = (mySeat, piece) => (piece.seat === mySeat ? `votre ${CHARACTERS[piece.character].label}` : pieceName(piece));

/** Dans une phrase : « votre Cheval », « le Cheval rouge (R) ». */
export const pieceInSentence = (mySeat, piece) => `${piece.seat === mySeat ? '' : 'le '}${ownPieceName(mySeat, piece)}`;

export const squareNumber = (square) => String(square).padStart(2, '0');

/** Endroit atteint, en quelques mots : « case 23 », « couloir 3 sur 5 », « arrivée ». */
export function placeName(seat, character, progress) {
  const cell = cellById(cellIdOf(seat, character, progress));
  if (cell.kind === 'track') return `case ${squareNumber(cell.square)}`;
  if (cell.kind === 'home') return `couloir ${cell.step} sur 5`;
  return cell.kind === 'goal' ? 'arrivée' : 'base';
}

/** « Fosse Piégée posée par Rouge (R) ». */
export const trapName = ({ ownerSeat, card }) => `${TRAPS[card].label} posée par ${seatInfo(ownerSeat).label} (${seatInfo(ownerSeat).letter})`;

/** Effet d'un piège déclenché en arrivant à `to` : « Case à Pics : recul case 09 ». */
export function trapOutcome(seat, character, to, trap) {
  const { label } = TRAPS[trap.card];
  if (trap.card === 'PIT_TRAP') return `${label} : prochain tour passé`;
  return trap.to === to ? `${label} : pas de recul, la case est occupée` : `${label} : recul ${placeName(seat, character, trap.to)}`;
}

/**
 * Nom accessible d'une case, du général au détail (composants.md, L2) :
 * « Case 23. Mage vert (V). Arrivée possible pour votre Chevalier, capture du Mage vert (V). »
 *
 * @param {object} cell une case de board.js
 * @param {{ occupants?: object[], shielded?: object[], arrivals?: object[], departures?: object[], targets?: object[], targeted?: string | null, trap?: object | null }} content
 *   shielded : occupants couverts par la Protection Arcanique ; arrivals : coups qui finissent ici ; departures : coups qui partent d'ici ;
 *   targets : cibles possibles ici (capacité : targeting.js, carte : card-options.js) ; trap : piège posé ici ; targeted : clé de la cible choisie
 */
export function cellName(cell, { occupants = [], shielded = [], arrivals = [], departures = [], targets = [], targeted = null, trap = null } = {}) {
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
  parts.push(...occupants.map((piece) => `${pieceName(piece)}${shielded.includes(piece) ? ', protégé' : ''}`));
  if (trap !== null) parts.push(trapName(trap));
  for (const { character } of departures) parts.push(`Votre ${CHARACTERS[character].label} peut jouer`);
  for (const { character, captured, trap: sprung } of arrivals) {
    parts.push(`Arrivée possible pour votre ${CHARACTERS[character].label}${captured ? `, capture du ${pieceName(captured)}` : ''}${sprung ? ', piège déclenché' : ''}`);
  }
  parts.push(...targets.map(({ key, name }) => `Cible ${key === targeted ? 'choisie' : 'possible'} : ${name}`));
  return `${parts.join('. ')}.`;
}
