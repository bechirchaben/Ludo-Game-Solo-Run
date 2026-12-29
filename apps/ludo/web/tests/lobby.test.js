/**
 * Salon côté client (S2-04) : filtres et tri locaux, code d'invitation, messages d'erreur,
 * appels de l'API et mémoire de la dernière salle rejointe. Modules purs, sans DOM.
 */
import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import {
  createdAgo, freeSeats, joinError, normalizeCode, SORTS, validateCode, visibleGames,
} from '../src/lobby/lobby.js';
import { createLobbyApi } from '../src/lobby/lobby-api.js';
import { createRooms } from '../src/lobby/rooms.js';

const user = (id, nickname) => ({ id, nickname, avatar: { id: 1, code: 'renard', label: 'Renard' } });
const game = (id, host, playerCount, createdAt) => ({
  id,
  status: playerCount === 4 ? 'ready' : 'waiting',
  host: user(id * 10, host),
  playerCount,
  players: [user(id * 10, host)],
  createdAt,
});

const GAMES = [
  game(1, 'Lina', 2, '2027-01-15T17:58:00+00:00'),
  game(2, 'Yanis', 3, '2027-01-15T17:55:00+00:00'),
  game(3, 'Nora', 1, '2027-01-15T17:54:00+00:00'),
  game(4, 'Malo', 2, '2027-01-15T17:51:00+00:00'),
  game(5, 'linaëlle', 4, '2027-01-15T17:59:00+00:00'),
];
const ids = (games) => games.map((item) => item.id);

describe('JS-LOBBY-01 : filtres et tri faits dans le navigateur, sans appel au serveur', () => {
  test('tri par défaut : les plus récentes d\'abord', () => {
    assert.deepEqual(ids(visibleGames(GAMES, {})), [5, 1, 2, 3, 4]);
    assert.deepEqual(ids(visibleGames(GAMES, { sort: 'recent' })), [5, 1, 2, 3, 4]);
  });

  test('places libres : les salles les plus vides d\'abord, puis les plus récentes', () => {
    assert.deepEqual(ids(visibleGames(GAMES, { sort: 'free' })), [3, 1, 4, 2, 5]);
  });

  test('bientôt complètes : les plus remplies d\'abord (pour jouer plus vite), sans les salles pleines', () => {
    assert.deepEqual(ids(visibleGames(GAMES, { sort: 'almost-full' })), [2, 1, 4, 3]);
  });

  test('recherche sur le pseudonyme de l\'hôte : sans casse, sans accents ni espaces autour', () => {
    assert.deepEqual(ids(visibleGames(GAMES, { search: '  LINA ' })), [5, 1]);
    assert.deepEqual(ids(visibleGames(GAMES, { search: 'linae' })), [5]);
    assert.deepEqual(ids(visibleGames(GAMES, { search: 'zoé' })), []);
    assert.deepEqual(ids(visibleGames(GAMES, { search: '' })), [5, 1, 2, 3, 4]);
  });

  test('recherche et tri se combinent ; la liste reçue n\'est jamais modifiée', () => {
    const copy = structuredClone(GAMES);
    assert.deepEqual(ids(visibleGames(GAMES, { search: 'a', sort: 'free' })), [3, 1, 4, 2, 5]);
    assert.deepEqual(GAMES, copy);
  });

  test('tri inconnu : tri par défaut ; les tris proposés ont un libellé', () => {
    assert.deepEqual(ids(visibleGames(GAMES, { sort: 'hasard' })), [5, 1, 2, 3, 4]);
    assert.deepEqual(SORTS.map((item) => item.value), ['recent', 'free', 'almost-full']);
    assert.ok(SORTS.every((item) => item.label.length > 0));
  });

  test('places libres d\'une salle', () => {
    assert.deepEqual(GAMES.map(freeSeats), [2, 1, 3, 2, 0]);
  });

  test('l\'API du salon demande une seule adresse, avec ETag : filtrer ne change pas la requête', async () => {
    const calls = [];
    const http = {
      get: (path, options) => { calls.push(['GET', path, options.cache, options.maxAttempts]); return Promise.resolve({}); },
      post: (path, body) => { calls.push(['POST', path, body]); return Promise.resolve({}); },
    };
    const api = createLobbyApi(http);

    await api.list();
    await api.create('private');
    await api.join({ code: 'K7M2QX' });
    await api.join({ gameId: 12 });

    assert.deepEqual(calls, [
      ['GET', '/api/games?pageSize=50', 'etag', 1],
      ['POST', '/api/games', { visibility: 'private' }],
      ['POST', '/api/games/join', { code: 'K7M2QX' }],
      ['POST', '/api/games/join', { gameId: 12 }],
    ]);
  });
});

describe('JS-LOBBY-02 : code d\'invitation et messages d\'erreur', () => {
  test('le code est nettoyé comme sur le serveur : espaces retirés, majuscules', () => {
    assert.equal(normalizeCode(' k7m2 qx '), 'K7M2QX');
    assert.equal(normalizeCode('K7M-2QX'), 'K7M-2QX');
    assert.equal(normalizeCode(undefined), '');
  });

  test('format : 6 signes sans 0, O, 1 ni I', () => {
    assert.equal(validateCode('K7M2QX'), null);
    assert.equal(validateCode(''), 'required');
    for (const wrong of ['K7M2Q', 'K7M2QXA', 'K7M2Q0', 'K7M2QO', 'K7M2Q1', 'K7M2QI', 'K7M-QX']) {
      assert.equal(validateCode(wrong), 'pattern', wrong);
    }
  });

  test('chaque refus du serveur a un message explicite (US-06, critères 2 et 3)', () => {
    assert.match(joinError({ code: 'GAME_NOT_FOUND' }).message, /Aucune partie ouverte/);
    assert.equal(joinError({ code: 'GAME_NOT_FOUND' }).field, true, 'erreur affichée sous le champ du code');
    assert.match(joinError({ code: 'GAME_FULL' }).message, /complète/);
    assert.match(joinError({ code: 'GAME_ALREADY_STARTED' }).message, /déjà commencé/);
    assert.equal(joinError({ code: 'GAME_FULL' }).field, false);
    const busy = joinError({ code: 'ALREADY_IN_GAME', details: { gameId: 41 } });
    assert.match(busy.message, /déjà dans une partie/);
    assert.equal(busy.gameId, 41);
    assert.match(joinError({ code: 'RATE_LIMITED', retryAfter: 42 }).message, /42 s/);
    assert.match(joinError({ code: 'NETWORK_ERROR' }).message, /ne répond pas/);
    assert.equal(joinError({ code: 'INTERNAL_ERROR', message: '' }).message, 'Une erreur est survenue. Réessayez.');
  });
});

describe('JS-LOBBY-03 : âge des parties et mémoire de la salle', () => {
  const now = new Date('2027-01-15T18:00:00Z');

  test('« Créée il y a … », arrondi à la minute inférieure', () => {
    assert.equal(createdAgo('2027-01-15T17:59:31+00:00', now), 'Créée à l\'instant');
    assert.equal(createdAgo('2027-01-15T17:59:00+00:00', now), 'Créée il y a 1 min');
    assert.equal(createdAgo('2027-01-15T17:01:00+00:00', now), 'Créée il y a 59 min');
    assert.equal(createdAgo('2027-01-15T17:00:00+00:00', now), 'Créée il y a 1 h', '60 min s\'écrivent en heures');
    assert.equal(createdAgo('2027-01-15T16:00:00+00:00', now), 'Créée il y a 2 h');
    assert.equal(createdAgo('2027-01-15T18:00:30+00:00', now), 'Créée à l\'instant', 'horloge du client en retard');
    assert.equal(createdAgo('pas une date', now), '');
  });

  test('la vue reçue à la création ou à l\'arrivée est gardée pour la salle d\'attente, une seule fois', () => {
    const rooms = createRooms();
    const view = { gameId: 12, version: 1 };
    rooms.remember(view);

    assert.equal(rooms.take(13), null);
    assert.deepEqual(rooms.take(12), view);
    assert.equal(rooms.take(12), null, 'lue une fois : un rechargement redemande l\'état au serveur');
  });
});
