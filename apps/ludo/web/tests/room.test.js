/**
 * Salle d'attente côté client (S2-05) : phrases annoncées entre deux états, raison affichée
 * sous « Lancer la partie », appels de l'API et messages d'erreur. Modules purs, sans DOM.
 */
import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { roomChanges, roomError, startState } from '../src/lobby/room.js';
import { isNewer } from '../src/sync/game-sync.js';
import { createRoomApi } from '../src/lobby/room-api.js';

const COLORS = ['red', 'green', 'yellow', 'blue'];
const player = (id, nickname, seat, isReady = false) => ({
  seat, color: COLORS[seat - 1], user: { id, nickname }, isReady, isHost: false, status: 'active',
});
/** Vue de la salle pour Sami (compte 2, place 2), hôte : compte 1 sauf indication. */
const room = (players, { version = 1, host = 1, status = 'waiting', recentEvents = [], me = 2 } = {}) => ({
  gameId: 12,
  version,
  status,
  hostUserId: host,
  players: players.map((item) => ({ ...item, isHost: item.user.id === host })),
  me: { seat: me, hand: [] },
  recentEvents,
});
const lina = (isReady) => player(1, 'Lina', 1, isReady);
const sami = (isReady) => player(2, 'Sami', 2, isReady);
const noe = (isReady) => player(3, 'Noé', 3, isReady);
const zoe = (isReady) => player(4, 'Zoé', 4, isReady);

describe('JS-ROOM-01 : annonces calculées entre deux états de la salle', () => {
  test('arrivée, avec la couleur en toutes lettres', () => {
    assert.deepEqual(roomChanges(room([lina(), sami()]), room([lina(), sami(), noe()])), ['Noé a rejoint la salle (Jaune).']);
  });

  test('départ', () => {
    assert.deepEqual(roomChanges(room([lina(), sami(), noe()]), room([lina(), sami()])), ['Noé a quitté la salle.']);
  });

  test('l\'hôte part : le départ, puis le nouvel hôte', () => {
    assert.deepEqual(
      roomChanges(room([lina(), sami(), noe()]), room([sami(), noe()], { host: 3 })),
      ['Lina a quitté la salle.', 'Noé est maintenant l\'hôte.'],
    );
    assert.deepEqual(
      roomChanges(room([lina(), sami(), noe()]), room([sami(), noe()], { host: 2 })),
      ['Lina a quitté la salle.', 'Vous êtes maintenant l\'hôte.'],
    );
  });

  test('prêt et plus prêt, pour les autres joueurs seulement : le bouton dit déjà mon état', () => {
    assert.deepEqual(roomChanges(room([lina(false), sami(false)]), room([lina(true), sami(true)])), ['Lina : prêt.']);
    assert.deepEqual(roomChanges(room([lina(true), sami()]), room([lina(false), sami()])), ['Lina : plus prêt.']);
  });

  test('tout le monde est prêt, puis plus', () => {
    const waiting = room([lina(true), sami(true), noe(false)]);
    const ready = room([lina(true), sami(true), noe(true)], { status: 'ready' });
    assert.deepEqual(roomChanges(waiting, ready), ['Noé : prêt.', 'Tout le monde est prêt.']);
    assert.deepEqual(roomChanges(ready, ready), [], 'sans changement, rien à dire');
  });

  test('lancement : seul le premier joueur est annoncé', () => {
    const before = room([lina(true), sami(true), noe(true)], { status: 'ready' });
    const started = (firstSeat) => room([lina(true), sami(true), noe(true)], {
      status: 'in_progress', recentEvents: [{ seq: 1, type: 'game_started', params: { firstSeat } }],
    });
    assert.deepEqual(roomChanges(before, started(3)), ['La partie commence. Noé (Jaune) joue en premier.']);
    assert.deepEqual(roomChanges(before, started(2)), ['La partie commence. Vous (Vert) jouez en premier.']);
    assert.deepEqual(roomChanges(started(3), started(3)), [], 'une seule fois');
  });

  test('premier état reçu : pas d\'annonce', () => {
    assert.deepEqual(roomChanges(null, room([lina(), sami()])), []);
  });
});

describe('JS-ROOM-02 : « Lancer la partie », possible ou expliqué (US-08, critère 1)', () => {
  test('moins de 3 joueurs prêts : le nombre actuel est donné', () => {
    assert.deepEqual(startState(room([lina(true), sami(true)], { host: 2 })), {
      canStart: false, hint: 'Il faut au moins 3 joueurs prêts (2 pour l\'instant).',
    });
    assert.deepEqual(startState(room([lina(true), sami(false), noe(false)], { host: 2 })), {
      canStart: false, hint: 'Il faut au moins 3 joueurs prêts (1 pour l\'instant).',
    });
  });

  test('3 prêts sur 4 : on nomme ceux que l\'on attend', () => {
    assert.deepEqual(startState(room([lina(true), sami(true), noe(true), zoe(false)], { host: 2 })), {
      canStart: false, hint: 'Tous les joueurs doivent être prêts. En attente : Zoé.',
    });
    // Le joueur lui-même est désigné par « vous ».
    assert.equal(startState(room([lina(true), sami(false), noe(true), zoe(true)], { host: 2 })).hint, 'Tous les joueurs doivent être prêts. En attente : vous.');
  });

  test('tous prêts : seul l\'hôte peut lancer', () => {
    const players = [lina(true), sami(true), noe(true)];
    assert.deepEqual(startState(room(players, { host: 2, status: 'ready' })), { canStart: true, hint: 'Tout le monde est prêt : vous pouvez lancer la partie.' });
    assert.deepEqual(startState(room(players, { host: 1, status: 'ready' })), { canStart: false, hint: 'Réservé à l\'hôte. Tout le monde est prêt : Lina peut lancer la partie.' });
  });

  test('les autres joueurs voient aussi la raison', () => {
    assert.equal(startState(room([lina(true), sami(true)])).hint, 'Réservé à l\'hôte. Il faut au moins 3 joueurs prêts (2 pour l\'instant).');
  });
});

describe('JS-ROOM-03 : versions et appels de l\'API', () => {
  test('une réponse plus ancienne, ou égale, ne remplace jamais l\'état connu (SYNC-05)', () => {
    const known = room([lina()], { version: 5 });
    assert.equal(isNewer(known, room([lina()], { version: 6 })), true);
    assert.equal(isNewer(known, room([lina()], { version: 5 })), false);
    assert.equal(isNewer(known, room([lina()], { version: 4 })), false);
    assert.equal(isNewer(null, room([lina()], { version: 0 })), true);
  });

  const http = (answer) => {
    const calls = [];
    const record = (method) => async (...args) => {
      calls.push([method, ...args]);
      return answer();
    };
    return { calls, get: record('GET'), post: record('POST') };
  };

  test('état : since envoyé seulement s\'il est connu ; un 304 donne null', async () => {
    const view = { gameId: 12, version: 6 };
    const fresh = http(() => view);
    const { signal } = new AbortController();
    assert.equal(await createRoomApi(fresh).state(12, null, signal), view);
    assert.equal(await createRoomApi(fresh).state(12, 0, signal), view);
    assert.deepEqual(fresh.calls, [
      ['GET', '/api/games/12/state', { signal, maxAttempts: 1 }],
      ['GET', '/api/games/12/state?since=0', { signal, maxAttempts: 1 }],
    ]);

    const same = http(() => { throw Object.assign(new Error('304'), { status: 304 }); });
    assert.equal(await createRoomApi(same).state(12, 6, signal), null);
    const refused = http(() => { throw Object.assign(new Error('403'), { status: 403 }); });
    await assert.rejects(createRoomApi(refused).state(12, 6, signal), { status: 403 });
  });

  test('prêt, lancer, quitter', async () => {
    const client = http(() => null);
    const api = createRoomApi(client);
    const { signal } = new AbortController();
    await api.ready(12, true, signal);
    await api.start(12, signal);
    await api.leave(12, signal);
    assert.deepEqual(client.calls, [
      ['POST', '/api/games/12/ready', { isReady: true }, { signal }],
      ['POST', '/api/games/12/start', undefined, { signal }],
      ['POST', '/api/games/12/leave', undefined, { signal }],
    ]);
  });
});

describe('JS-ROOM-04 : refus du serveur expliqués', () => {
  test('messages par code, et message du serveur sinon', () => {
    assert.equal(roomError({ code: 'NOT_ENOUGH_PLAYERS' }), 'Un joueur n\'est plus prêt : il faut 3 ou 4 joueurs, tous prêts.');
    assert.equal(roomError({ code: 'NOT_HOST' }), 'Le rôle d\'hôte a changé : seul l\'hôte peut lancer la partie.');
    assert.equal(roomError({ code: 'GAME_ALREADY_STARTED' }), 'La partie a déjà commencé.');
    for (const code of ['NETWORK_ERROR', 'TIMEOUT']) {
      assert.equal(roomError({ code }), 'Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.');
    }
    assert.equal(roomError({ code: 'GAME_BUSY', message: 'La salle est occupée, réessayez dans un instant.' }), 'La salle est occupée, réessayez dans un instant.');
    assert.equal(roomError({}), 'Une erreur est survenue. Réessayez.');
  });
});
