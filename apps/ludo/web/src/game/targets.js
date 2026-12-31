import { SAFE_SQUARES, squareDistance, squareOf } from './rules.js';

/**
 * Ce qui peut atteindre un personnage en dehors d'une capture par déplacement : cartes et
 * capacités adverses (règles § 3.3), pièges (§ 6.1). Porte la Protection Arcanique du Mage et
 * la Marche Ombragée du Voleur (§ 3.1) ; Trot et Armure Lourde sont dans rules.js.
 *
 * Même logique que `Ludo\Rules\TargetRules` (PHP), avec les mêmes cas partagés (risque R06).
 */
const PROTECTION_RANGE = 3;

/** Protection Arcanique : un Mage du même joueur, sur une case sécurisée, à 3 cases au plus. */
export function isProtected(pieces, target) {
  const square = squareOf(target.seat, target.progress);
  const owner = pieces.find((piece) => piece.seat === target.seat && piece.character === 'mage');
  if (square === null || owner === undefined) return false;
  const mage = squareOf(owner.seat, owner.progress);
  return SAFE_SQUARES.has(mage) && squareDistance(mage, square) <= PROTECTION_RANGE;
}

/** Les 4 conditions pour qu'un adversaire puisse viser ce personnage (§ 3.3). */
export function isTargetable(pieces, target, night) {
  const square = squareOf(target.seat, target.progress);
  return square !== null
    && !SAFE_SQUARES.has(square)
    && !isProtected(pieces, target)
    && !(night && target.character === 'thief');
}

/** Marche Ombragée : le Voleur ne déclenche aucun piège, posé ou nocturne. */
export function springsTraps(character) {
  return character !== 'thief';
}
