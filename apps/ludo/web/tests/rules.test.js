import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { abilityTargets } from '../src/game/abilities.js';
import { cardPlays } from '../src/game/card-plays.js';
import { afterRoll, drawsCard, grantsExtraRoll, legalMoves, springsTraps, squareOf } from '../src/game/rules.js';
import { isProtected, isTargetable } from '../src/game/targets.js';

/**
 * Règles du jeu côté client (S2-07) : les cas RULE- du fichier partagé avec PHP
 * (apps/ludo/shared/rule-cases.json, ADR 008).
 */
const { cases } = JSON.parse(readFileSync(new URL('../../shared/rule-cases.json', import.meta.url), 'utf8'));

const run = {
  roll: (given) => afterRoll(given),
  draw: ({ handCount }) => ({ draws: drawsCard(handCount) }),
  extra: ({ value, captured, forced }) => ({ extraRoll: grantsExtraRoll(value, captured, forced) }),
  target: ({ pieces, target, night }) => ({ protected: isProtected(pieces, target), targetable: isTargetable(pieces, target, night) }),
  ability: (given) => ({ targets: abilityTargets(given) }),
  card: (given) => ({ plays: cardPlays(given) }),
  trap: ({ character }) => ({ springs: springsTraps(character) }),
};

describe('Règles partagées avec le serveur', () => {
  for (const { id, title, kind, given, expected } of cases) {
    test(`${id} ${title}`, () => {
      assert.deepEqual(run[kind](given), expected);
    });
  }

  test('le fichier contient les exemples T1 à T7 et au moins 15 cas', () => {
    assert.ok(cases.length >= 15);
    for (let n = 1; n <= 7; n += 1) assert.ok(cases.some(({ id }) => id === `RULE-T${n}-01`), `RULE-T${n}-01`);
  });
});

test('RULE-MOVE-21 case absolue : départs, boucle du circuit, hors circuit (règles § 2.3)', () => {
  assert.deepEqual([1, 2, 3, 4].map((seat) => squareOf(seat, 0)), [0, 13, 26, 39]);
  assert.deepEqual([1, 2, 3, 4].map((seat) => squareOf(seat, 50)), [50, 11, 24, 37]);
  assert.deepEqual([-1, 51, 56].map((progress) => squareOf(1, progress)), [null, null, null]);
});

test('RULE-MOVE-22 on capture partout sauf sur les 8 cases sécurisées', () => {
  const safe = [];
  for (let square = 0; square < 52; square += 1) {
    // Attaquant de la place 1 ou 3, posé une case avant : l'une des deux y passe toujours.
    const [seat, from, other] = square >= 1 && square <= 50 ? [1, square - 1, 4] : [3, (square + 25) % 52, 2];
    const progress = (square - { 2: 13, 4: 39 }[other] + 52) % 52;
    if (progress === 51) continue; // Cette couleur n'occupe jamais cette case.
    const [move] = legalMoves([{ seat, character: 'mage', progress: from }, { seat: other, character: 'thief', progress }], seat, 1);
    if (move.captured === null) safe.push(square);
  }
  assert.deepEqual(safe, [0, 8, 13, 21, 26, 34, 39, 47]);
});
