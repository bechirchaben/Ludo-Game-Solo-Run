/**
 * Écran de partie côté client (S2-09) : géométrie du plateau, aperçu des coups, choix en deux
 * temps, phrases du journal et des annonces, clé d'idempotence. Modules purs, sans DOM.
 */
import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { CELLS, ROWS, cellById, cellIdOf, centerOf, piecesByCell } from '../src/game/board.js';
import { cardOptions, handReason } from '../src/game/card-options.js';
import { CARD_CODES, cardInfo } from '../src/game/cards.js';
import { choose, chooseTarget } from '../src/game/choice.js';
import { createGameApi } from '../src/game/game-api.js';
import { createIntents, isUnknownOutcome } from '../src/game/intents.js';
import { DECISION_SECONDS, absence, decisionTimer, departure, exclusionWarning, isPlaying, leaveMode, timeAlert } from '../src/game/presence.js';
import { moveLabel, previewMoves } from '../src/game/preview.js';
import { eventSentence, gameChanges, gameError, journal, turnSentence } from '../src/game/story.js';
import { abilityOptions, abilitySummary } from '../src/game/targeting.js';
import { CHARACTERS, cellName, pieceName } from '../src/game/words.js';
import { gridTarget } from '../src/nyx.js';

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8');
const NAMES = { 1: 'Lina', 2: 'Sami', 3: 'Noé' };
const COLORS = ['red', 'green', 'yellow', 'blue'];
const piece = (seat, character, progress) => ({ seat, character, progress });

/** Vue d'une partie en cours pour Sami (Vert, place 2). */
const game = ({ pieces = [], turn = {}, events = [], me = 2, version = 5 } = {}) => ({
  version,
  status: 'in_progress',
  players: [1, 2, 3].map((seat) => ({ seat, color: COLORS[seat - 1], user: { id: seat, nickname: NAMES[seat] }, cardCount: 2 })),
  me: { seat: me, hand: [] },
  board: { round: 7, cycle: { phase: 'day' }, pieces },
  turn: turn === null ? null : { seat: 2, state: 'action', dice: null, legalMoves: [], ...turn },
  recentEvents: events,
});
const rolled = (value) => ({ state: 'move', dice: { raw: value, value, forced: false } });
const event = (seq, type, seat, params = {}, isAutomatic = false) => ({ seq, type, seat, params, isAutomatic });

describe('JS-GAME-01 : géométrie du plateau (règles § 2.1)', () => {
  test('chaque case est à la place du schéma numéroté des règles', () => {
    const block = read('../../../../docs/conception/regles-du-jeu.md').split('### 2.1')[1].split('```')[1];
    const diagram = block.split('\n').filter((line) => line.trim() !== '');
    assert.equal(diagram.length, 15);
    let found = 0;
    diagram.forEach((line, row) => {
      // Colonnes de 4 caractères ; les lignes du milieu ne commencent pas par une espace.
      for (const { 0: word, index } of line.matchAll(/\b(\d\d|[RVJB][1-5])\b/g)) {
        const col = Math.floor((index + 1) / 4);
        const id = /^\d/.test(word) ? `track-${Number(word)}` : `home-${'RVJB'.indexOf(word[0]) + 1}-${word[1]}`;
        assert.deepEqual([cellById(id).row, cellById(id).col], [row, col], word);
        found += 1;
      }
    });
    assert.equal(found, 72, '52 cases du circuit et 20 des couloirs');
  });

  test('89 cases, sans superposition', () => {
    assert.equal(CELLS.length, 89);
    const taken = new Set();
    for (const { id, row, col, rowSpan = 1, colSpan = 1 } of CELLS) {
      for (let r = row; r < row + rowSpan; r += 1) {
        for (let c = col; c < col + colSpan; c += 1) {
          assert.ok(!taken.has(`${r},${c}`) && r < 15 && c < 15, id);
          taken.add(`${r},${c}`);
        }
      }
    }
  });

  test('15 lignes non vides, de gauche à droite', () => {
    assert.equal(ROWS.length, 15);
    assert.equal(ROWS.flat().length, 89);
    for (const row of ROWS) {
      assert.ok(row.length > 0);
      assert.deepEqual(row.map(({ col }) => col), row.map(({ col }) => col).sort((a, b) => a - b));
    }
  });

  test('les flèches suffisent pour aller de toute case à toute autre', () => {
    const keys = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'];
    for (const { id: from } of CELLS) {
      const seen = new Set([from]);
      const queue = [from];
      while (queue.length > 0) {
        const id = queue.pop();
        for (const target of keys.map((key) => gridTarget(CELLS, id, key))) {
          if (target !== null && !seen.has(target)) {
            seen.add(target);
            queue.push(target);
          }
        }
      }
      assert.equal(seen.size, 89, `depuis ${from}`);
    }
  });

  test('case d\'un personnage selon sa progression', () => {
    assert.equal(cellIdOf(2, 'mage', -1), 'base-2-mage');
    assert.equal(cellIdOf(2, 'mage', 0), 'track-13');
    assert.equal(cellIdOf(2, 'mage', 50), 'track-11');
    assert.equal(cellIdOf(2, 'mage', 51), 'home-2-1');
    assert.equal(cellIdOf(2, 'mage', 55), 'home-2-5');
    assert.equal(cellIdOf(2, 'mage', 56), 'goal');
  });

  test('milieu d\'une case, étendue ou non', () => {
    assert.deepEqual(centerOf('track-0'), { x: 1.5, y: 6.5 });
    assert.deepEqual(centerOf('goal'), { x: 7.5, y: 7.5 });
  });

  test('plusieurs personnages sur une case', () => {
    const cells = piecesByCell([piece(1, 'horse', 13), piece(2, 'mage', 0), piece(2, 'thief', -1)]);
    assert.deepEqual(cells.get('track-13').map(({ seat }) => seat), [1, 2]);
    assert.equal(cells.get('base-2-thief').length, 1);
  });
});

describe('JS-GAME-02 : aperçu des coups, calculé sans serveur', () => {
  const pieces = [piece(2, 'horse', -1), piece(2, 'knight', 5), piece(2, 'mage', 27), piece(2, 'thief', 5), piece(1, 'horse', 20)];

  test('rien hors de mon tour, avant le lancer, ou partie finie', () => {
    assert.deepEqual(previewMoves(game({ pieces })), []);
    assert.deepEqual(previewMoves(game({ pieces, turn: { ...rolled(4), seat: 1 } })), []);
    assert.deepEqual(previewMoves(game({ pieces, turn: { ...rolled(4), state: 'bonus_roll' } })), [], 'dé précédent encore affiché');
    assert.deepEqual(previewMoves(game({ pieces, turn: null })), []);
    assert.deepEqual(previewMoves({ ...game(), board: null, turn: null }), []);
  });

  test('ordre de l\'action automatique : le plus avancé, puis Chevalier avant Voleur', () => {
    assert.deepEqual(previewMoves(game({ pieces, turn: rolled(6) })).map(({ character }) => character), ['mage', 'knight', 'thief', 'horse']);
  });

  test('cases de départ et d\'arrivée, capture', () => {
    const [, knight] = previewMoves(game({ pieces, turn: rolled(2) }));
    assert.deepEqual(knight, { character: 'knight', from: 5, to: 7, captured: { seat: 1, character: 'horse' }, trap: null, fromCell: 'track-18', toCell: 'track-20' });
  });

  test('le Tour Nocturne de la vue donne une case de plus au Voleur (Marche Ombragée)', () => {
    const view = game({ pieces: [piece(2, 'thief', 10)], turn: rolled(2) });
    assert.equal(previewMoves(view)[0].to, 12);
    assert.equal(previewMoves({ ...view, board: { ...view.board, cycle: { phase: 'night' } } })[0].to, 13);
  });

  test('un bouton par coup, en toutes lettres', () => {
    const label = (move) => moveLabel(2, move);
    assert.equal(label({ character: 'knight', from: 5, to: 10, captured: { seat: 1, character: 'mage' } }), 'Chevalier : case 18 → case 23, capture du Mage rouge (R)');
    assert.equal(label({ character: 'horse', from: -1, to: 0, captured: null }), 'Cheval : sortir de la base → case 13');
    assert.equal(label({ character: 'horse', from: 0, to: 4, captured: null }), 'Cheval : case 13 → case 17');
    assert.equal(label({ character: 'thief', from: 49, to: 53, captured: null }), 'Voleur : case 10 → couloir 3 sur 5');
    assert.equal(label({ character: 'mage', from: 53, to: 56, captured: null }), 'Mage : couloir 3 sur 5 → arrivée');
  });
});

describe('JS-GAME-03 : choisir un coup sur le plateau, en deux temps', () => {
  const knight = { character: 'knight', to: 10, fromCell: 'track-18', toCell: 'track-23' };
  const thief = { character: 'thief', to: 10, fromCell: 'track-18', toCell: 'track-23' };
  const mage = { character: 'mage', to: 30, fromCell: 'track-40', toCell: 'track-43' };
  const horse = { character: 'horse', to: 27, fromCell: 'track-37', toCell: 'track-40' };

  test('la première validation choisit, la seconde joue', () => {
    assert.deepEqual(choose([mage], null, 'track-40'), { type: 'select', move: mage });
    assert.deepEqual(choose([mage], mage, 'track-43'), { type: 'play', move: mage });
  });

  test('la case d\'arrivée choisit d\'abord, elle ne joue jamais du premier coup', () => {
    assert.deepEqual(choose([mage], null, 'track-43'), { type: 'select', move: mage });
    assert.equal(choose([knight, thief], null, 'track-23'), null, 'deux personnages possibles : il faut choisir lequel');
  });

  test('revalider le personnage choisi annule', () => {
    assert.deepEqual(choose([mage], mage, 'track-40'), { type: 'cancel' });
  });

  test('deux personnages sur la même case : chacun son tour, puis annulation', () => {
    assert.deepEqual(choose([knight, thief], null, 'track-18'), { type: 'select', move: knight });
    assert.deepEqual(choose([knight, thief], knight, 'track-18'), { type: 'select', move: thief });
    assert.deepEqual(choose([knight, thief], thief, 'track-18'), { type: 'cancel' });
  });

  test('case à la fois départ et arrivée : départ sans choix, arrivée avec un choix', () => {
    assert.deepEqual(choose([mage, horse], null, 'track-40'), { type: 'select', move: mage });
    assert.deepEqual(choose([mage, horse], horse, 'track-40'), { type: 'play', move: horse });
  });

  test('changer de personnage, ou valider une case sans coup', () => {
    assert.deepEqual(choose([mage, knight], mage, 'track-18'), { type: 'select', move: knight });
    assert.equal(choose([mage], mage, 'track-5'), null);
    assert.equal(choose([], null, 'track-5'), null);
  });
});

describe('JS-GAME-04 : nom accessible d\'une case', () => {
  const name = (id, content) => cellName(cellById(id), content);

  test('du général au détail', () => {
    assert.equal(name('track-23'), 'Case 23.');
    assert.equal(name('track-0'), 'Case 00, départ rouge. Sécurisée.');
    assert.equal(name('track-8', { occupants: [piece(1, 'mage', 8)] }), 'Case 08. Sécurisée. Mage rouge (R).');
    assert.equal(name('home-3-2'), 'Couloir jaune, case 2 sur 5.');
    assert.equal(name('base-4-thief'), 'Base bleu. Place du Voleur, vide.');
    assert.equal(name('base-4-thief', { occupants: [piece(4, 'thief', -1)] }), 'Base bleu. Voleur bleu (B).');
    assert.equal(name('goal'), 'Arrivée.');
  });

  test('coup possible et capture sont écrits, pas seulement colorés', () => {
    assert.equal(name('track-18', { occupants: [piece(2, 'knight', 5)], departures: [{ character: 'knight' }] }), 'Case 18. Chevalier vert (V). Votre Chevalier peut jouer.');
    assert.equal(
      name('track-23', { occupants: [piece(1, 'horse', 23)], arrivals: [{ character: 'knight', captured: { seat: 1, character: 'horse' } }] }),
      'Case 23. Cheval rouge (R). Arrivée possible pour votre Chevalier, capture du Cheval rouge (R).',
    );
  });

  test('un personnage couvert par son Mage est dit protégé', () => {
    const [knight, thief] = [piece(1, 'knight', 11), piece(3, 'thief', 37)];
    assert.equal(cellName(cellById('track-11'), { occupants: [knight, thief], shielded: [knight] }), 'Case 11. Chevalier rouge (R), protégé. Voleur jaune (J).');
  });

  test('chaque personnage a son passif en clair (US-24)', () => {
    const names = { horse: 'Trot', knight: 'Armure Lourde', mage: 'Protection Arcanique', thief: 'Marche Ombragée' };
    for (const [character, name] of Object.entries(names)) assert.ok(CHARACTERS[character].passive.startsWith(`${name} : `), character);
  });

  test('couleur et lettre pour les quatre places', () => {
    assert.deepEqual([1, 2, 3, 4].map((seat) => pieceName({ seat, character: 'mage' })), ['Mage rouge (R)', 'Mage vert (V)', 'Mage jaune (J)', 'Mage bleu (B)']);
  });
});

describe('JS-GAME-05 : journal, annonces et consigne', () => {
  const view = game();
  const say = (...args) => eventSentence(view, event(1, ...args));

  test('une phrase par événement', () => {
    assert.equal(say('game_started', null, { firstSeat: 3 }), 'La partie commence : Noé (J) joue en premier.');
    assert.equal(say('game_started', null, { firstSeat: 2 }), 'La partie commence : vous jouez en premier.');
    assert.equal(say('card_drawn', 1), 'Lina (R) pioche une carte.');
    assert.equal(say('dice_rolled', 1, { raw: 6, value: 6 }), 'Lina (R) lance 6.');
    assert.equal(say('dice_rolled', 2, { raw: 5, value: 3 }), 'Vous lancez 5, réduit à 3.');
    assert.equal(say('dice_rolled', 1, { raw: 2, value: 2 }, true), 'Lina (R) lance 2 (automatique).');
    assert.equal(say('turn_ended', 1, { reason: 'no_move' }), 'Aucun déplacement possible : le tour de Lina (R) passe.');
    assert.equal(say('turn_ended', 2, { reason: 'three_sixes' }), 'Troisième 6 de suite : votre tour s\'arrête.');
    assert.equal(say('player_abandoned', 1), 'Lina (R) abandonne.');
    assert.equal(say('game_finished', null, { endReason: 'round_limit' }), 'Partie terminée : la limite de tours de table est atteinte.');
  });

  test('déplacements : circuit, sortie, couloir, arrivée, capture', () => {
    const move = (seat, character, to, captured = null) => say('piece_moved', seat, { character, to, captured });
    assert.equal(move(1, 'horse', 23), 'Le Cheval rouge (R) va case 23.');
    assert.equal(move(2, 'horse', 0), 'Votre Cheval sort de la base, case 13.');
    assert.equal(move(1, 'mage', 53), 'Le Mage rouge (R) avance dans son couloir 3 sur 5.');
    assert.equal(move(1, 'mage', 56), 'Le Mage rouge (R) est arrivé.');
    assert.equal(move(1, 'mage', 20, { seat: 2, character: 'thief' }), 'Le Mage rouge (R) va case 20 et capture votre Voleur.');
    assert.equal(move(2, 'mage', 20, { seat: 3, character: 'thief' }), 'Votre Mage va case 33 et capture le Voleur jaune (J).');
    assert.equal(say('piece_moved', 1, { character: 'horse', to: 23, captured: null }, true), 'Le Cheval rouge (R) va case 23 (automatique).');
  });

  test('une fin de tour normale et un type inconnu ne disent rien', () => {
    assert.equal(say('turn_ended', 1, { reason: 'moved' }), null);
    assert.equal(say('type_futur', 1), null);
    assert.deepEqual(journal(game({ events: [event(1, 'card_drawn', 1), event(2, 'turn_ended', 1, { reason: 'moved' })] })), [{ seq: 1, text: 'Lina (R) pioche une carte.' }]);
  });

  test('consigne selon la phase', () => {
    assert.equal(turnSentence(game()), 'À vous de jouer : lancez le dé.');
    assert.equal(turnSentence(game({ turn: rolled(5) })), 'Vous avez fait 5 : choisissez un coup.');
    assert.equal(turnSentence(game({ turn: { state: 'bonus_roll' } })), 'Lancer supplémentaire : relancez le dé.');
    assert.equal(turnSentence(game({ turn: { seat: 3 } })), 'Au tour de Noé (J), qui va lancer le dé.');
    assert.equal(turnSentence(game({ turn: { ...rolled(5), seat: 3 } })), 'Au tour de Noé (J), qui choisit un coup.');
    assert.equal(turnSentence(game({ turn: null })), '');
  });

  test('annonces : seulement les nouveaux événements, puis ce que je dois faire', () => {
    const seen = event(7, 'dice_rolled', 1, { raw: 4, value: 4 });
    const before = game({ events: [seen], turn: { ...rolled(4), seat: 1 } });
    const after = game({ events: [seen, event(8, 'piece_moved', 1, { character: 'horse', to: 23, captured: null }), event(9, 'card_drawn', 2)] });
    assert.deepEqual(gameChanges(before, after), ['Le Cheval rouge (R) va case 23.', 'Vous piochez une carte.', 'À vous de jouer : lancez le dé.']);
    assert.deepEqual(gameChanges(null, after), [], 'premier affichage : la page se lit normalement');
  });

  test('annonces : le joueur suivant est nommé une seule fois', () => {
    const before = game({ turn: { ...rolled(4), seat: 1 } });
    assert.deepEqual(gameChanges(before, game({ turn: { seat: 3 } })), ['Au tour de Noé (J).']);
    assert.deepEqual(gameChanges(game({ turn: { seat: 3 } }), game({ turn: { ...rolled(2), seat: 3 } })), []);
  });
});

describe('JS-GAME-06 : une clé d\'idempotence par intention', () => {
  const keys = () => {
    let n = 0;
    return createIntents(() => `cle-${n += 1}`);
  };

  test('même action redemandée après une coupure : même clé, même corps', () => {
    const intents = keys();
    const first = intents.prepare({ type: 'move', character: 'mage' }, 5);
    assert.deepEqual(first, { key: 'cle-1', body: { type: 'move', character: 'mage', expectedVersion: 5 } });
    assert.deepEqual(intents.prepare({ type: 'move', character: 'mage' }, 5), first);
  });

  test('autre personnage, autre version ou réponse reçue : nouvelle clé', () => {
    const intents = keys();
    intents.prepare({ type: 'move', character: 'mage' }, 5);
    assert.equal(intents.prepare({ type: 'move', character: 'horse' }, 5).key, 'cle-2');
    assert.equal(intents.prepare({ type: 'move', character: 'horse' }, 6).key, 'cle-3');
    intents.settle();
    assert.equal(intents.prepare({ type: 'move', character: 'horse' }, 6).key, 'cle-4');
  });

  test('issue inconnue : coupure ou 5xx ; un refus 4xx est une réponse', () => {
    assert.deepEqual([{ code: 'NETWORK_ERROR', status: 0 }, { status: 503 }, {}].map(isUnknownOutcome), [true, true, true]);
    assert.deepEqual([400, 409, 422].map((status) => isUnknownOutcome({ status })), [false, false, false]);
  });

  test('l\'appel porte la clé et le corps', async () => {
    const calls = [];
    const api = createGameApi({ post: async (...args) => { calls.push(args); return 'vue'; } });
    assert.equal(await api.act(12, { type: 'roll', expectedVersion: 5 }, 'cle-1', 'signal'), 'vue');
    assert.deepEqual(calls, [['/api/games/12/actions', { type: 'roll', expectedVersion: 5 }, { idempotencyKey: 'cle-1', signal: 'signal' }]]);
  });
});

describe('JS-GAME-09 : choisir une capacité et sa cible (US-09)', () => {
  // Sami est Vert (départ case 13) : son Chevalier est case 23, le Cheval rouge case 24.
  const pieces = [piece(1, 'horse', 24), piece(1, 'mage', 28), piece(2, 'horse', 2), piece(2, 'knight', 10), piece(2, 'mage', 9), piece(2, 'thief', -1), piece(3, 'thief', 47)];
  const options = () => abilityOptions(game({ pieces }));
  const of = (character) => options().find((option) => option.character === character);

  test('rien hors de ma phase Action, ni quand la capacité est jouée', () => {
    for (const turn of [null, { seat: 1 }, rolled(4), { state: 'bonus_roll' }, { abilityUsed: true }]) {
      assert.deepEqual(abilityOptions(game({ pieces, turn })), [], JSON.stringify(turn));
    }
    assert.deepEqual(options().map(({ character }) => character), ['horse', 'knight', 'mage', 'thief']);
  });

  test('chaque personnage dit ses cibles, ou pourquoi il n\'en a pas', () => {
    assert.deepEqual(of('horse').targets.map(({ key }) => key), ['']);
    assert.equal(of('thief').targets.length, 0);
    assert.equal(of('thief').reason, 'Il n\'est pas sur le circuit.');
    const alone = abilityOptions(game({ pieces: [piece(2, 'knight', 10), piece(2, 'mage', 0), piece(2, 'thief', 20), piece(1, 'horse', 40)] }));
    assert.deepEqual(alone.map(({ reason }) => reason), [
      'Il n\'est pas sur le circuit.', 'Aucun adversaire à viser sur une case voisine.',
      'Aucun personnage avec qui échanger, à 6 cases au plus.', 'Aucun adversaire à viser à 4 cases au plus.',
    ]);
  });

  test('cible en toutes lettres : personnage, case, effet ; et ses cases sur le plateau', () => {
    const [target] = of('knight').targets;
    assert.deepEqual([target.key, target.seat, target.character], ['1-horse', 1, 'horse']);
    assert.deepEqual([target.label, target.effect], ['Cheval rouge (R), case 24', 'Recule case 21.']);
    assert.deepEqual([target.cells, target.paths], [['track-24'], [{ fromCell: 'track-24', toCell: 'track-21' }]]);
    assert.deepEqual(of('mage').targets.map(({ label }) => label), ['Cheval rouge (R), case 24, à 2 cases', 'Mage rouge (R), case 28, à 6 cases', 'Votre Chevalier, case 23, à 1 case']);
    assert.equal(of('mage').targets[0].effect, 'Votre Mage va case 24, il va case 22.');
  });

  test('Coup de Bouclier sur une case occupée : le retour à la base est annoncé avant', () => {
    const crowded = abilityOptions(game({ pieces: [piece(1, 'horse', 25), piece(2, 'knight', 11), piece(2, 'horse', 9)] }))[1];
    assert.equal(crowded.targets[0].effect, 'Case 22 occupée : retour à la base, avec votre Cheval.');
  });

  test('Vol à la Tire : un adversaire, repéré par ses personnages à portée', () => {
    const [, , , thief] = abilityOptions(game({ pieces: [piece(1, 'horse', 24), piece(1, 'mage', 27), piece(1, 'knight', 40), piece(2, 'thief', 10)] }));
    assert.deepEqual(thief.targets.map(({ key, label, effect, cells }) => [key, label, effect, cells]), [['1-', 'Lina (R), 2 cartes', 'Une carte tirée au hasard passe dans votre main.', ['track-24', 'track-27']]]);
  });

  test('le bouton résume l\'action, avec les champs du contrat', () => {
    assert.equal(abilitySummary(of('horse'), of('horse').targets[0]), 'Jouer Saut d\'Obstacle');
    assert.equal(abilitySummary(of('knight'), of('knight').targets[0]), 'Jouer Coup de Bouclier sur le Cheval rouge (R)');
    assert.equal(abilitySummary(of('mage'), of('mage').targets[2]), 'Jouer Échange Téléporté avec votre Chevalier');
    assert.equal(abilitySummary(of('knight'), null), 'Choisissez une cible');
    assert.equal(abilitySummary(of('thief'), null), 'Aucune cible possible');
    assert.deepEqual(of('horse').targets[0].action, { type: 'use_ability', character: 'horse' });
    assert.deepEqual(of('knight').targets[0].action, { type: 'use_ability', character: 'knight', targetSeat: 1, targetCharacter: 'horse' });
  });

  test('sur le plateau : une case choisit sa cible ; deux cibles sur la même case, chacune son tour', () => {
    const targets = [{ key: 'a', cells: ['track-1'] }, { key: 'b', cells: ['track-1', 'track-2'] }];
    assert.deepEqual(['track-1', 'track-2', 'track-3'].map((cell) => chooseTarget(targets, null, cell)?.key), ['a', 'b', undefined]);
    assert.equal(chooseTarget(targets, 'a', 'track-1').key, 'b');
    assert.equal(chooseTarget(targets, 'b', 'track-1').key, 'a');
  });

  test('la case le dit : cible possible, cible choisie', () => {
    const cell = cellById('track-24');
    const target = { key: '1-horse', name: 'Cheval rouge (R)' };
    assert.equal(cellName(cell, { occupants: [piece(1, 'horse', 24)], targets: [target] }), 'Case 24. Cheval rouge (R). Cible possible : Cheval rouge (R).');
    assert.equal(cellName(cell, { occupants: [piece(1, 'horse', 24)], targets: [target], targeted: '1-horse' }), 'Case 24. Cheval rouge (R). Cible choisie : Cheval rouge (R).');
  });

  test('chaque capacité a un nom et un effet', () => {
    const names = { horse: 'Saut d\'Obstacle', knight: 'Coup de Bouclier', mage: 'Échange Téléporté', thief: 'Vol à la Tire' };
    for (const [character, name] of Object.entries(names)) assert.ok(CHARACTERS[character].ability.name === name && CHARACTERS[character].ability.effect.endsWith('.'), character);
  });
});

describe('JS-GAME-10 : récit des capacités', () => {
  const used = (seat, params, view = {}) => {
    const events = [event(1, 'ability_used', seat, { targetSeat: null, targetCharacter: null, moves: [], ...params })];
    const now = game({ events });
    now.me.lastStolenCard = view.lastStolenCard ?? null;
    return eventSentence(now, events[0]);
  };
  const to = (seat, character, progress) => ({ seat, character, to: progress });

  test('une phrase par capacité', () => {
    assert.equal(used(1, { character: 'horse' }), 'Saut d\'Obstacle : le Cheval rouge (R) peut franchir un blocage à ce tour.');
    assert.equal(used(2, { character: 'horse' }), 'Saut d\'Obstacle : votre Cheval peut franchir un blocage à ce tour.');
    assert.equal(used(1, { character: 'knight', targetSeat: 2, targetCharacter: 'mage', moves: [to(2, 'mage', 2)] }), 'Coup de Bouclier : le Chevalier rouge (R) repousse votre Mage case 15.');
    assert.equal(
      used(2, { character: 'knight', targetSeat: 1, targetCharacter: 'mage', moves: [to(1, 'mage', -1), to(3, 'thief', -1), to(2, 'horse', -1)] }),
      'Coup de Bouclier : votre Chevalier repousse le Mage rouge (R). Retour à la base pour le Mage rouge (R), le Voleur jaune (J) et votre Cheval.',
    );
    assert.equal(
      used(1, { character: 'mage', targetSeat: 2, targetCharacter: 'horse', moves: [to(1, 'mage', 24), to(2, 'horse', 7)] }),
      'Échange Téléporté : le Mage rouge (R) va case 24, votre Cheval va case 20.',
    );
  });

  test('la carte volée n\'est nommée qu\'au voleur et au volé, et seulement pour le dernier vol', () => {
    const steal = (seat, targetSeat, lastStolenCard) => used(seat, { character: 'thief', targetSeat }, { lastStolenCard });
    assert.equal(steal(1, 3, null), 'Vol à la Tire : le Voleur rouge (R) vole une carte à Noé (J).');
    assert.equal(steal(1, 3, 'STRIKE'), 'Vol à la Tire : le Voleur rouge (R) vole une carte à Noé (J).', 'un vol qui ne me concerne pas');
    assert.equal(steal(1, 2, 'STRIKE'), 'Vol à la Tire : le Voleur rouge (R) vous vole une carte : Frappe.');
    assert.equal(steal(2, 1, 'STRIKE'), 'Vol à la Tire : votre Voleur vole une carte à Lina (R) : Frappe.');
    const events = [1, 2].map((seq) => event(seq, 'ability_used', 2, { character: 'thief', targetSeat: 1, moves: [] }));
    const view = game({ events });
    view.me.lastStolenCard = 'ECLIPSE';
    assert.deepEqual(journal(view).map(({ text }) => text.endsWith('Éclipse.')), [false, true]);
  });

  test('refus dits en clair', () => {
    assert.match(gameError({ code: 'ABILITY_ALREADY_USED' }), /Une seule capacité par tour/);
    assert.match(gameError({ code: 'INVALID_TARGET' }), /ne peut pas être visée/);
  });

  test('l\'aperçu des coups suit le saut du Cheval', () => {
    const pieces = [piece(2, 'horse', 10), piece(1, 'knight', 25), piece(1, 'mage', 25)];
    assert.deepEqual(previewMoves(game({ pieces, turn: rolled(4) })), []);
    assert.deepEqual(previewMoves(game({ pieces, turn: { ...rolled(4), jumpReady: true } })).map(({ to: progress }) => progress), [14]);
  });
});

describe('JS-GAME-11 : jouer une carte de sa main (US-09)', () => {
  // Sami est Vert (départ case 13) : son Mage est case 23, le Cheval rouge case 25.
  const pieces = [piece(1, 'horse', 25), piece(1, 'mage', -1), piece(2, 'mage', 10), piece(2, 'thief', -1), piece(3, 'thief', -1)];
  const view = (hand, { turn = {}, traps = [], cursed = [], left = null, on = pieces } = {}) => {
    const now = game({ pieces: on, turn });
    now.me.hand = hand;
    now.board.traps = traps;
    for (const player of now.players) {
      player.isCursed = cursed.includes(player.seat);
      player.status = player.seat === left ? 'abandoned' : 'active';
    }
    return now;
  };
  const option = (card, given) => cardOptions(view([card], given))[0];
  const targets = (card, given) => option(card, given).targets;

  test('rien hors de ma phase Action', () => {
    for (const turn of [null, { seat: 1 }, rolled(4), { state: 'bonus_roll' }]) {
      assert.deepEqual(cardOptions(view(['STRIKE'], { turn })), [], JSON.stringify(turn));
    }
    assert.deepEqual(cardOptions(view(['STRIKE', 'STRIKE'])).map(({ index }) => index), [0, 1], 'deux fois la même carte');
  });

  test('carte déjà jouée : les autres sont inactives, avec la raison', () => {
    const now = view(['LOADED_DIE', 'STRIKE'], { turn: { cardPlayed: true } });
    const options = cardOptions(now);
    assert.deepEqual(options.map(({ targets: found, reason }) => [found.length, reason]), Array(2).fill([0, 'Une seule carte par tour : la vôtre est déjà jouée.']));
    assert.equal(handReason(now, options), 'Carte déjà jouée à ce tour : une seule par tour.');
  });

  test('chaque carte injouable dit pourquoi', () => {
    const none = { on: [piece(2, 'mage', -1), piece(2, 'horse', 53)], cursed: [1, 3], turn: { isBonusTurn: true } };
    const reasons = {
      DOUBLE_SPRINT: /déjà un tour bonus/, CURSED_ROLL: /déjà maudits/, FORCE_PUSH: /repousser/, STRIKE: /3 cases au plus/,
      PIT_TRAP: /Aucune case libre/, SPIKE_TRAP: /Aucune case libre/, ECLIPSE: /Tour Nocturne/, SHADOW_STRIKE: /Tour Nocturne/, SOUL_PACT: /Tour Nocturne/, MASS_TELEPORT: /Tour Nocturne/,
    };
    for (const [card, reason] of Object.entries(reasons)) {
      assert.match(option(card, none).reason, reason, card);
      assert.equal(targets(card, none).length, 0, card);
    }
    assert.match(option('REINFORCEMENT', { on: [piece(2, 'mage', 4)] }).reason, /sortir de la base/);
    assert.equal(option('STRIKE').reason, null);
  });

  test('la main dit s\'il n\'y a rien à jouer', () => {
    const say = (hand) => handReason(view(hand), cardOptions(view(hand)));
    assert.equal(say([]), 'Votre main est vide.');
    assert.equal(say(['ECLIPSE']), 'Aucune de vos cartes ne peut être jouée pour l\'instant.');
    assert.equal(say(['ECLIPSE', 'LOADED_DIE']), null);
  });

  test('chaque choix : texte, effet, cases, bouton et champs du contrat', () => {
    const [strike] = targets('STRIKE');
    assert.deepEqual(strike, {
      key: '1-horse', name: 'Cheval rouge (R)', label: 'Cheval rouge (R), case 25', effect: 'Retourne à sa base.', cells: ['track-25'],
      paths: [{ fromCell: 'track-25', toCell: 'base-1-horse' }], summary: 'Jouer Frappe sur le Cheval rouge (R)',
      action: { type: 'play_card', card: 'STRIKE', targetSeat: 1, targetCharacter: 'horse' },
    });
    assert.equal(option('FORCE_PUSH').reason, 'Aucun adversaire à repousser.', 'la case d\'arrivée est occupée par mon Mage');
    assert.equal(targets('FORCE_PUSH', { on: [piece(1, 'horse', 27), piece(2, 'mage', 10)] })[0].effect, 'Recule case 25.');
    const thief = targets('REINFORCEMENT')[0];
    assert.deepEqual([thief.label, thief.effect, thief.summary, thief.cells], ['Voleur', 'Sort de la base, case 13.', 'Jouer Renfort pour votre Voleur', ['base-2-thief']]);
    assert.deepEqual(thief.action, { type: 'play_card', card: 'REINFORCEMENT', ownCharacter: 'thief' });
    const four = targets('LOADED_DIE')[3];
    assert.deepEqual([four.key, four.label, four.summary, four.action], ['4', '4', 'Jouer Dé Pipé : 4', { type: 'play_card', card: 'LOADED_DIE', value: 4 }]);
    assert.deepEqual(targets('DOUBLE_SPRINT').map(({ label, summary, action }) => [label, summary, action]), [['', 'Jouer Sprint Double', { type: 'play_card', card: 'DOUBLE_SPRINT' }]]);
    assert.deepEqual(targets('CURSED_ROLL').map(({ summary }) => summary), ['Jouer Lancer Maudit contre Lina (R)', 'Jouer Lancer Maudit contre Noé (J)']);
  });

  test('Dé Pipé : la note parle de la malédiction s\'il y en a une', () => {
    assert.match(option('LOADED_DIE').note, /pas de lancer supplémentaire/);
    assert.match(option('LOADED_DIE', { cursed: [2] }).note, /divisée par 2/);
    assert.equal(option('STRIKE').note, '');
  });

  test('un joueur parti ou déjà maudit n\'est pas proposé', () => {
    assert.deepEqual(targets('CURSED_ROLL', { left: 1 }).map(({ key }) => key), ['3']);
    assert.deepEqual(targets('CURSED_ROLL', { cursed: [3] }).map(({ key }) => key), ['1']);
  });

  test('pièges : une case libre du plateau, jamais une case déjà piégée', () => {
    const [first] = targets('PIT_TRAP');
    assert.deepEqual([first.label, first.cells, first.summary, first.action.square], ['Case 17', ['track-17'], 'Jouer Fosse Piégée, case 17', 17]);
    const free = targets('PIT_TRAP', { traps: [{ square: 17, ownerSeat: 1, card: 'SPIKE_TRAP' }] });
    assert.equal(free[0].label, 'Case 18');
    assert.ok(!free.some(({ label }) => ['Case 21', 'Case 23', 'Case 25', 'Case 26'].includes(label)), 'ni sécurisée, ni occupée');
  });
});

describe('JS-GAME-12 : récit des cartes et des pièges', () => {
  const say = (type, seat, params, isAutomatic) => eventSentence(game(), event(1, type, seat, params, isAutomatic));
  const play = (seat, card, params = {}) => say('card_played', seat, { card, moves: [], ...params });
  const to = (seat, character, progress) => ({ moves: [{ seat, character, to: progress }] });

  test('une phrase par carte', () => {
    assert.equal(play(1, 'LOADED_DIE', { value: 4 }), 'Lina (R) joue Dé Pipé : 4 au prochain lancer.');
    assert.equal(play(2, 'DOUBLE_SPRINT'), 'Vous jouez Sprint Double : un tour bonus suivra celui-ci.');
    assert.equal(play(1, 'REINFORCEMENT', to(1, 'mage', 0)), 'Lina (R) joue Renfort : le Mage rouge (R) sort de la base, case 00.');
    assert.equal(play(1, 'CURSED_ROLL', { targetSeat: 2 }), 'Lina (R) joue Lancer Maudit : votre prochain lancer sera divisé par 2.');
    assert.equal(play(2, 'CURSED_ROLL', { targetSeat: 3 }), 'Vous jouez Lancer Maudit : le prochain lancer de Noé (J) sera divisé par 2.');
    assert.equal(play(1, 'FORCE_PUSH', to(2, 'mage', 0)), 'Lina (R) joue Poussée de Force : votre Mage recule case 13.');
    assert.equal(play(1, 'STRIKE', to(2, 'mage', -1)), 'Lina (R) joue Frappe : votre Mage retourne à la base.');
    assert.equal(play(1, 'SPIKE_TRAP', { square: 7 }), 'Lina (R) joue Case à Pics, case 07.');
  });

  test('pièges déclenchés et tour passé', () => {
    const move = (trap, seat = 1) => say('piece_moved', seat, { character: 'mage', to: 14, captured: null, trap });
    assert.equal(move({ card: 'SPIKE_TRAP', to: 9 }), 'Le Mage rouge (R) va case 14. Case à Pics : recul case 09.');
    assert.equal(move({ card: 'SPIKE_TRAP', to: 14 }), 'Le Mage rouge (R) va case 14. Case à Pics : pas de recul, la case est occupée.');
    assert.equal(move({ card: 'PIT_TRAP', to: 14 }, 2), 'Votre Mage va case 27. Fosse Piégée : prochain tour passé.');
    assert.equal(say('turn_skipped', 1), 'Fosse Piégée : le tour de Lina (R) est passé.');
    assert.equal(say('turn_skipped', 2), 'Fosse Piégée : votre tour est passé.');
  });

  test('dé choisi, tour bonus, refus', () => {
    assert.equal(say('dice_rolled', 1, { raw: 6, value: 3, forced: true }), 'Lina (R) choisit 6, réduit à 3.');
    assert.equal(say('dice_rolled', 2, { raw: 4, value: 4, forced: true }), 'Vous choisissez 4.');
    assert.equal(turnSentence(game({ turn: { isBonusTurn: true } })), 'Tour bonus : lancez le dé.');
    assert.match(gameError({ code: 'CARD_ALREADY_PLAYED' }), /Une seule carte par tour/);
    assert.match(gameError({ code: 'CARD_NOT_IN_HAND' }), /plus dans votre main/);
  });

  test('l\'aperçu annonce le piège, sur la case et dans la liste des coups', () => {
    const view = game({ pieces: [piece(2, 'mage', 10), piece(2, 'thief', 9)], turn: rolled(4) });
    view.board.traps = [{ square: 27, ownerSeat: 1, card: 'SPIKE_TRAP' }, { square: 26, ownerSeat: 1, card: 'PIT_TRAP' }];
    const [mage, thief] = previewMoves(view);
    assert.deepEqual([mage.trap, thief.trap], [{ card: 'SPIKE_TRAP', to: 14 }, null], 'case 22 occupée par mon Voleur ; le Voleur ignore les pièges');
    assert.equal(moveLabel(2, { ...mage, trap: { card: 'SPIKE_TRAP', to: 9 } }), 'Mage : case 23 → case 27. Case à Pics : recul case 22');
    assert.equal(cellName(cellById('track-27'), { trap: view.board.traps[0], arrivals: [mage] }), 'Case 27. Case à Pics posée par Rouge (R). Arrivée possible pour votre Mage, piège déclenché.');
  });
});

test('JS-GAME-07 : messages de refus, et message du serveur par défaut', () => {
  assert.match(gameError({ code: 'STALE_VERSION' }), /avancé/);
  assert.match(gameError({ code: 'ILLEGAL_MOVE' }), /pas permis/);
  assert.match(gameError({ code: 'TIMEOUT' }), /qu'une fois/);
  assert.equal(gameError({ code: 'AUTRE', message: 'Texte du serveur.' }), 'Texte du serveur.');
  assert.equal(gameError(undefined), 'Une erreur est survenue. Réessayez.');
});

test('JS-GAME-08 : chaque carte du contrat a un nom et un effet', () => {
  const schema = read('../../../../docs/api/openapi.yaml').split('\n    CardCode:')[1].split(/\n {4}\S/)[0];
  const codes = [...new Set(schema.match(/\b[A-Z]+(?:_[A-Z]+)*\b/g))].filter((code) => code.length > 3);
  assert.deepEqual([...CARD_CODES].sort(), codes.sort());
  for (const code of CARD_CODES) {
    const { name, effect } = cardInfo(code);
    assert.ok(name !== code && effect.endsWith('.'), code);
  }
  assert.equal(cardInfo('INCONNUE').name, 'INCONNUE');
});

/** Vue de game(), avec l'état de présence de chaque place : { place: { status, autoTurns } }. */
const present = (options = {}, changes = {}) => {
  const view = game(options);
  return { ...view, players: view.players.map((player) => ({ ...player, status: 'active', autoTurns: 0, ...changes[player.seat] })) };
};

describe('JS-GAME-13 : minuteur de la décision (US-13)', () => {
  test('l\'échéance du serveur, avec un nom qui dit à qui est le temps', () => {
    const turnDeadline = '2027-01-15T18:00:30.500Z';
    const deadline = Date.parse(turnDeadline);
    assert.deepEqual(decisionTimer({ ...present(), turnDeadline }), { deadline, label: 'Temps restant pour jouer' });
    assert.deepEqual(decisionTimer({ ...present({ turn: { seat: 3 } }), turnDeadline }), { deadline, label: 'Temps restant pour Noé (J)' });
    assert.equal(decisionTimer({ ...present(), turnDeadline: null }), null);
    assert.equal(decisionTimer({ ...present({ turn: null }), turnDeadline }), null);
    assert.equal(DECISION_SECONDS, 30);
  });

  test('polie à 10 secondes, immédiate à 5', () => {
    assert.deepEqual(timeAlert(10), { text: 'Il vous reste 10 secondes.', urgent: false });
    assert.deepEqual(timeAlert(5), { text: 'Plus que 5 secondes.', urgent: true });
  });
});

describe('JS-GAME-14 : joueurs absents, exclus ou partis (US-13, US-14)', () => {
  test('absent : seulement un joueur actif dont le tour a été joué automatiquement', () => {
    assert.equal(absence({ status: 'active', autoTurns: 0 }), null);
    assert.equal(absence({ status: 'active', autoTurns: 1 }), 'Absent (1 tour automatique)');
    assert.equal(absence({ status: 'active', autoTurns: 2 }), 'Absent (2 tours automatiques)');
    assert.equal(absence({ status: 'excluded', autoTurns: 3 }), null);
  });

  test('avertissement avant l\'exclusion : à mon tour, après deux tours automatiques', () => {
    const twice = { 2: { autoTurns: 2 } };
    assert.match(exclusionWarning(present({}, twice)), /sinon vous serez exclu/);
    assert.equal(exclusionWarning(present({}, { 2: { autoTurns: 1 } })), null);
    assert.equal(exclusionWarning(present({ turn: { seat: 3 } }, twice)), null, 'pas mon tour');
    assert.equal(exclusionWarning(present({}, { 3: { autoTurns: 2 } })), null, 'un autre joueur');
  });

  test('un joueur parti regarde la partie jusqu\'à la fin', () => {
    assert.equal(departure(present()), null);
    assert.match(departure(present({}, { 2: { status: 'abandoned' } })), /^Vous avez abandonné/);
    assert.match(departure(present({}, { 2: { status: 'excluded' } })), /^Vous ne jouez plus/);
    assert.equal(departure(present({}, { 3: { status: 'abandoned' } })), null);
    assert.equal(departure({ ...present({}, { 2: { status: 'abandoned' } }), status: 'finished' }), null, 'le résultat le remplace');
  });

  test('partir : libérer sa place, abandonner, ou rien', () => {
    assert.equal(leaveMode(null), null);
    for (const status of ['waiting', 'ready']) assert.equal(leaveMode({ ...present(), status }), 'room');
    assert.equal(leaveMode(present()), 'game');
    assert.equal(leaveMode(present({}, { 2: { status: 'excluded' } })), null);
    assert.equal(leaveMode({ ...present(), status: 'finished' }), null);
    assert.equal(isPlaying(null), false);
    assert.equal(isPlaying(present({}, { 3: { status: 'abandoned' } })), true);
  });
});
