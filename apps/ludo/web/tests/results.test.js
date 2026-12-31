/**
 * Résultats côté client (S3-06, US-17 et US-23) : mots et lignes de tableau, écran de fin,
 * revanche, invitations, classement général. DOM et minuteurs factices.
 */
import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { createPages } from '../src/pages/pages.js';
import { createResultsApi } from '../src/results/results-api.js';
import {
  durationText, historyLine, invitationTo, leaderboardQuery, leaderboardUrl, ordinal, outcome, rematchError, standingText, standings,
} from '../src/results/results.js';
import { EndPanel } from '../src/ui/end-panel.js';
import { History } from '../src/ui/history.js';
import { Invitations } from '../src/ui/invitations.js';
import { createNotices } from '../src/ui/notices.js';
import { createRooms } from '../src/lobby/rooms.js';
import { installFakeTimers } from '../../../../frameworks/nyx-js/tests/support/fake-timers.js';
import { mountUi, settle } from '../../../../frameworks/nyx-js/tests/support/ui.js';

const avatar = { id: 1, code: 'renard', label: 'Renard' };
const user = (id, nickname) => ({ id, nickname, avatar });
const LINA = user(1, 'Lina');
const SAMI = user(2, 'Sami');
const YANIS = user(3, 'Yanis');
const player = (seat, color, who, status = 'active') => ({ seat, color, user: who, status, isHost: seat === 1, isReady: true });
const ranked = (rank, seat, piecesArrived, finalProgress) => ({ rank, seat, piecesArrived, finalProgress });

/** Partie finie vue par Sami (place 2) : Yanis gagne, Lina a abandonné. */
const finished = ({ me = 2, rematchGameId = null, version = 80, gameId = 12, ...result } = {}) => ({
  gameId,
  version,
  status: 'finished',
  serverTime: '2027-01-15T18:00:00.000+00:00',
  players: [player(1, 'red', LINA, 'abandoned'), player(2, 'green', SAMI), player(3, 'yellow', YANIS)],
  me: { seat: me, hand: [] },
  board: null,
  turn: null,
  recentEvents: [],
  result: {
    endReason: 'pieces_arrived',
    ranking: [ranked(1, 3, 2, 171), ranked(2, 2, 1, 149), ranked(3, 1, 0, 0)],
    rounds: 14,
    durationSeconds: 1920,
    statistics: [
      { seat: 1, captures: 0, cardsPlayed: 1, abilitiesUsed: 0 },
      { seat: 2, captures: 3, cardsPlayed: 5, abilitiesUsed: 2 },
      { seat: 3, captures: 1, cardsPlayed: 4, abilitiesUsed: 6 },
    ],
    rematchGameId,
    ...result,
  },
});
const invitation = { id: 7, gameId: 40, invitedBy: YANIS, status: 'pending', createdAt: '2027-01-15T18:00:00+00:00' };
const refusal = (fields) => Object.assign(new Error(fields.message ?? 'refus'), fields);
const flush = async () => {
  for (let index = 0; index < 6; index += 1) await settle();
};

const texts = (node) => node.textContent;
const everything = (node, tag) => (node.childNodes ?? []).flatMap((child) => [
  ...((child.tagName ?? '').toLowerCase() === tag ? [child] : []), ...everything(child, tag),
]);
const buttonOf = (root, label) => everything(root, 'button').find((item) => texts(item).trim() === label);
const press = async (button) => {
  assert.ok(button, 'bouton attendu');
  button.fire('click');
  await flush();
};

describe('JS-RESULT-01 : résultats en toutes lettres', () => {
  test('rangs, durées et place', () => {
    assert.deepEqual([ordinal(1), ordinal(2), ordinal(1, true), ordinal(3, true)], ['1er', '2e', '1re', '3e']);
    assert.deepEqual([59, 60, 1920, 3599, 3600, 3900].map(durationText), ['moins d\'une minute', '1 min', '32 min', '59 min', '1 h 00', '1 h 05']);
    assert.equal(standingText({ rank: 12 }, 60), 'Vous êtes 12e sur 60 joueurs classés.');
    assert.equal(standingText({ rank: 1 }, 1), 'Vous êtes 1er sur 1 joueur classé.');
    assert.equal(standingText(null, 60), 'Terminez une partie pour entrer dans le classement.');
  });

  test('titre de fin : le gagnant est nommé avec sa lettre, ou c\'est moi', () => {
    assert.deepEqual(outcome(finished()), {
      title: 'Yanis (J) a gagné',
      detail: 'Partie terminée : deux personnages d\'un joueur sont arrivés. 14 tours de table, 32 min.',
    });
    assert.equal(outcome(finished({ me: 3 })).title, 'Vous avez gagné !');
    assert.match(outcome(finished({ rounds: 1 })).detail, / 1 tour de table, /);
  });

  test('chaque ligne du classement porte les statistiques du bon joueur, dans l\'ordre des rangs', () => {
    const lines = standings(finished());
    assert.deepEqual(lines.map(({ rank, user: { nickname }, captures, cardsPlayed, abilitiesUsed }) => [rank, nickname, captures, cardsPlayed, abilitiesUsed]),
      [[1, 'Yanis', 1, 4, 6], [2, 'Sami', 3, 5, 2], [3, 'Lina', 0, 1, 0]]);
    assert.deepEqual(lines.map(({ isMe, isWinner, departed }) => [isMe, isWinner, departed]),
      [[false, true, null], [true, false, null], [false, false, 'A abandonné']]);
  });

  test('ligne d\'historique : ma place, mon siège, et qui a gagné', () => {
    const item = {
      gameId: 5, finishedAt: '2027-01-15T12:00:00+00:00', endReason: 'pieces_arrived', rounds: 14, rank: 2, playerCount: 3,
      ranking: [{ ...ranked(1, 3, 2, 171), user: YANIS }, { ...ranked(2, 2, 1, 149), user: SAMI }, { ...ranked(3, 1, 0, 0), user: LINA }],
    };
    assert.deepEqual(historyLine(item, 2), { seat: 2, place: '2e place sur 3', outcome: 'Yanis a gagné', isWon: false, detail: '15 janvier 2027, 14 tours de table' });
    assert.deepEqual(historyLine({ ...item, rank: 1 }, 3).outcome, 'Vous avez gagné');
  });

  test('chaque refus de revanche dit pourquoi', () => {
    assert.match(rematchError(refusal({ code: 'ALREADY_IN_GAME' })), /déjà dans une autre partie/);
    assert.match(rematchError(refusal({ code: 'INVITATION_CLOSED' })), /n'est plus ouverte/);
    assert.equal(rematchError(refusal({ code: 'AUTRE', message: 'Dit par le serveur.' })), 'Dit par le serveur.');
    assert.equal(rematchError({}), 'Une erreur est survenue. Réessayez.');
  });

  test('l\'invitation cherchée est celle de cette revanche, pas la première venue', () => {
    assert.equal(invitationTo([{ ...invitation, id: 1, gameId: 39 }, invitation], 40).id, 7);
    assert.equal(invitationTo([invitation], 41), null);
  });
});

describe('JS-RESULT-02 : page et tri du classement dans l\'adresse', () => {
  test('lecture : une valeur fausse vaut le réglage de départ', () => {
    assert.deepEqual(leaderboardQuery({ page: '3', tri: 'wins' }), { page: 3, sort: 'wins' });
    assert.deepEqual(leaderboardQuery({}), { page: 1, sort: 'rank' });
    for (const page of ['0', '-2', '1.5', '2 ', 'abc', '999999']) assert.equal(leaderboardQuery({ page }).page, 1, page);
    assert.equal(leaderboardQuery({ tri: 'rank; DROP TABLE users' }).sort, 'rank');
  });

  test('écriture : les réglages de départ n\'encombrent pas l\'adresse', () => {
    assert.equal(leaderboardUrl({ page: 1, sort: 'rank' }), '/classement');
    assert.equal(leaderboardUrl({ page: 2, sort: 'rank' }), '/classement?page=2');
    assert.equal(leaderboardUrl({ page: 2, sort: 'winRate' }), '/classement?page=2&tri=winRate');
  });
});

describe('JS-RESULT-03 : appels de l\'API', () => {
  test('adresses, corps et réglages', async () => {
    const calls = [];
    const record = (method) => async (...args) => calls.push([method, ...args]);
    const api = createResultsApi({ get: record('get'), post: record('post'), patch: record('patch') });
    await api.history(2);
    await api.leaderboard({ page: 3, sort: 'wins' });
    await api.rematch(12);
    await api.invitations();
    await api.answer(7, 'declined');
    assert.deepEqual(calls.map(([method, path]) => [method, path]), [
      ['get', '/api/me/games?page=2&pageSize=10'],
      ['get', '/api/leaderboard?page=3&pageSize=50&sort=wins'],
      ['post', '/api/games/12/rematch'],
      ['get', '/api/me/invitations'],
      ['patch', '/api/invitations/7'],
    ]);
    assert.deepEqual([calls[3][2].cache, calls[3][2].maxAttempts], ['etag', 1]);
    assert.deepEqual(calls[4][2], { status: 'declined' });
  });
});

describe('JS-RESULT-04 : écran de fin (US-17)', () => {
  const rematch = (extra = {}) => ({ invitation: undefined, onPropose: () => {}, onAnswer: () => {}, ...extra });

  test('un vrai tableau : légende, en-têtes de colonne et de ligne, ma ligne marquée', async () => {
    const ui = await mountUi(EndPanel, { view: finished(), rematch: rematch() });
    const [table] = everything(ui.root, 'table');
    assert.equal(texts(everything(table, 'caption')[0]), 'Classement final');
    const heads = everything(table, 'th');
    assert.equal(heads.filter((head) => head.getAttribute('scope') === 'col').length, 7);
    assert.equal(heads.filter((head) => head.getAttribute('scope') === 'row').length, 3);
    const rows = everything(everything(table, 'tbody')[0], 'tr');
    assert.deepEqual(rows.map((row) => row.getAttribute('aria-current')), [null, 'true', null]);
    assert.match(texts(rows[1]), /Sami \(vous\)/);
    assert.match(texts(rows[0]), /Vainqueur/);
    assert.match(texts(rows[2]), /A abandonné/);
  });

  test('« Revanche », puis « Accepter » et « Refuser » dès qu\'un autre l\'a proposée', async () => {
    const calls = [];
    const ui = await mountUi(EndPanel, { view: finished(), rematch: rematch({ onPropose: () => calls.push('proposer') }) });
    const propose = buttonOf(ui.root, 'Revanche');
    await press(propose);
    await ui.update({ view: finished({ rematchGameId: 40 }), rematch: rematch({ invitation, onAnswer: (item, status) => calls.push([item.id, status]) }) });
    assert.equal(buttonOf(ui.root, 'Revanche'), undefined);
    assert.notEqual(buttonOf(ui.root, 'Accepter (Yanis)'), propose, 'le bouton n\'est pas réutilisé');
    await press(buttonOf(ui.root, 'Accepter (Yanis)'));
    await press(buttonOf(ui.root, 'Refuser'));
    assert.deepEqual(calls, ['proposer', [7, 'accepted'], [7, 'declined']]);
  });

  test('sans invitation à accepter, l\'écran le dit au lieu de proposer une deuxième revanche', async () => {
    const ui = await mountUi(EndPanel, { view: finished({ rematchGameId: 40 }), rematch: rematch({ invitation: null }) });
    assert.match(texts(ui.root), /déjà été proposée/);
    assert.equal(everything(ui.root, 'button').length, 0);
  });
});

describe('Pages et invitations', () => {
  let timers;
  let saved;

  beforeEach(() => {
    timers = installFakeTimers();
    saved = globalThis.document;
    globalThis.document = { activeElement: null, body: null, hidden: false, addEventListener() {}, removeEventListener() {} };
    globalThis.addEventListener = () => {};
    globalThis.removeEventListener = () => {};
  });
  afterEach(() => {
    globalThis.document = saved;
    delete globalThis.addEventListener;
    delete globalThis.removeEventListener;
    timers.uninstall();
  });

  /** Pages réelles, services factices ; `visited` reçoit les adresses demandées. */
  function setup({ views = {}, results = {} } = {}) {
    const visited = [];
    const asked = [];
    const notices = createNotices();
    const pages = createPages({
      session: { user: () => SAMI, close() {}, isOpen: () => true, update() {} },
      notices,
      accounts: {},
      lobby: {},
      room: {
        state: async (id, since) => {
          asked.push(id);
          const view = views[id];
          return view && (since === null || view.version > since) ? view : null;
        },
      },
      game: {},
      chat: { list: async () => ({ data: [] }) },
      results: { invitations: async () => ({ data: [invitation] }), ...results },
      rooms: createRooms(),
    });
    return { pages, notices, visited, asked, router: { navigate: (url) => visited.push(url) } };
  }
  const waiting = (gameId) => ({ ...finished({ gameId, version: 1 }), status: 'waiting', result: null, hostUserId: 1, code: 'ABC234' });

  test('JS-RESULT-05 : la proposition d\'un autre joueur arrive par l\'interrogation, annoncée une seule fois', async () => {
    const views = { 12: finished() };
    const { pages, notices, router, visited } = setup({ views, results: { answer: async (id, status) => ({ invitation: { id, status }, game: waiting(40) }) } });
    const ui = await mountUi(pages.RoomPage, { params: { id: '12' }, router });
    await flush();
    assert.equal(texts(everything(ui.root, 'h1')[0]), 'Partie terminée');
    assert.ok(buttonOf(ui.root, 'Revanche'));
    views[12] = finished({ rematchGameId: 40, version: 81 });
    timers.tick(3000);
    await flush();
    views[12] = finished({ rematchGameId: 40, version: 82 });
    timers.tick(3000);
    await flush();
    assert.deepEqual(notices.list().map(({ text }) => text), ['Yanis propose une revanche.']);
    await press(buttonOf(ui.root, 'Accepter (Yanis)'));
    assert.deepEqual(visited, ['/salle/40']);
    await ui.unmount();
  });

  test('JS-RESULT-05 : revenir sur une partie dont la revanche est déjà proposée n\'annonce rien', async () => {
    const { pages, notices, router } = setup({ views: { 12: finished({ rematchGameId: 40 }) } });
    const ui = await mountUi(pages.RoomPage, { params: { id: '12' }, router });
    await flush();
    assert.ok(buttonOf(ui.root, 'Accepter (Yanis)'));
    assert.deepEqual(notices.list(), []);
    await ui.unmount();
  });

  test('JS-RESULT-06 : aller à la salle de la revanche repart d\'une page neuve', async () => {
    const { pages, router, asked } = setup({ views: { 12: finished(), 40: waiting(40) } });
    const ui = await mountUi(pages.RoomPage, { params: { id: '12' }, router });
    await flush();
    asked.length = 0;
    await ui.update({ params: { id: '40' } });
    await flush();
    timers.tick(6000);
    await flush();
    assert.ok(asked.length > 0 && asked.every((id) => id === 40), `salles interrogées : ${asked}`);
    assert.equal(texts(everything(ui.root, 'h1')[0]), 'Partie de Lina');
    await ui.unmount();
  });

  test('JS-RESULT-07 : invitations du salon, acceptées, refusées ou fermées entre-temps', async () => {
    const events = [];
    let answer = async () => { throw refusal({ code: 'INVITATION_CLOSED' }); };
    const props = {
      results: { invitations: async () => ({ data: [invitation] }), answer: (...args) => answer(...args) },
      onAccepted: (view, { id }) => events.push(['salle', view.gameId, id]),
      onDeclined: ({ id }) => events.push(['refusée', id]),
      onExpired: () => events.push('expirée'),
    };
    const ui = await mountUi(Invitations, props);
    await flush();
    await press(buttonOf(ui.root, 'Accepter'));
    assert.match(texts(ui.find('nyx-banner')), /n'est plus ouverte/);
    answer = async (id, status) => ({ invitation: { id, status }, game: status === 'accepted' ? waiting(40) : null });
    await press(buttonOf(ui.root, 'Refuser'));
    assert.equal(buttonOf(ui.root, 'Refuser'), undefined);
    assert.deepEqual(events, [['refusée', 7]]);
    await ui.unmount();

    const other = await mountUi(Invitations, props);
    await flush();
    await press(buttonOf(other.root, 'Accepter'));
    assert.deepEqual(events.at(-1), ['salle', 40, 7]);
    await other.unmount();
  });

  const entry = (rank, who, gamesPlayed, wins, winRate) => ({ rank, user: who, gamesPlayed, wins, winRate });
  const board = (page = 1) => ({
    data: [entry(1, YANIS, 4, 3, 0.75), entry(2, SAMI, 3, 1, 0.3333)],
    pagination: { page, pageSize: 50, totalItems: 120, totalPages: 3 },
    me: entry(2, SAMI, 3, 1, 0.3333),
  });

  test('JS-RESULT-08 : classement paginé, trié par le serveur, en-têtes de colonne annoncés (US-23)', async () => {
    const wanted = [];
    const { pages, router, visited } = setup({ results: { leaderboard: async (query) => { wanted.push(query); return board(query.page); } } });
    const ui = await mountUi(pages.LeaderboardPage, { query: { page: '2', tri: 'wins' }, url: '/classement?page=2&tri=wins', router });
    await flush();
    assert.deepEqual(wanted, [{ page: 2, sort: 'wins' }]);
    const columns = everything(everything(ui.root, 'thead')[0], 'th');
    assert.deepEqual(columns.map((head) => [texts(head), head.getAttribute('scope'), head.getAttribute('aria-sort')]), [
      ['Rang', 'col', 'none'], ['Joueur', 'col', null], ['Parties', 'col', 'none'], ['Victoires', 'col', 'descending'], ['Taux de victoire', 'col', 'none']]);
    assert.match(texts(ui.root), /Vous êtes 2e sur 120 joueurs classés\./);
    await press(buttonOf(ui.root, 'Suivant'));
    const sort = buttonOf(ui.root, 'Taux de victoire');
    await press(sort);
    assert.equal(ui.doc.activeElement, sort, 'le focus reste sur l\'en-tête utilisé');
    assert.deepEqual(visited, ['/classement?page=3&tri=wins', '/classement?tri=winRate']);
    await ui.update({ query: {}, url: '/classement' });
    await flush();
    assert.deepEqual(wanted.at(-1), { page: 1, sort: 'rank' });
    assert.equal(buttonOf(ui.root, 'Précédent').getAttribute('aria-disabled'), 'true');
    await press(buttonOf(ui.root, 'Précédent'));
    assert.equal(visited.length, 2, 'au bout, le bouton ne fait rien');
    await ui.update({ query: { page: '3' }, url: '/classement?page=3' });
    await flush();
    assert.equal(buttonOf(ui.root, 'Suivant').getAttribute('aria-disabled'), 'true');
    await ui.unmount();
  });

  test('JS-RESULT-08 : une réponse lente ne remplace pas la page demandée ensuite', async () => {
    const waitingFor = [];
    const { pages, router } = setup({ results: { leaderboard: ({ page }) => new Promise((resolve) => { waitingFor.push(() => resolve(board(page))); }) } });
    const ui = await mountUi(pages.LeaderboardPage, { query: { page: '2' }, url: '/classement?page=2', router });
    await ui.update({ query: { page: '3' }, url: '/classement?page=3' });
    waitingFor[1]();
    await flush();
    waitingFor[0]();
    await flush();
    assert.match(texts(everything(ui.root, 'caption')[0]), /page 3 sur 3/);
    await ui.unmount();
  });

  test('JS-RESULT-09 : historique paginé ; un échec propose de réessayer', async () => {
    const item = {
      gameId: 5, finishedAt: '2027-01-15T12:00:00+00:00', endReason: 'pieces_arrived', rounds: 14, rank: 2, playerCount: 3,
      ranking: [{ ...ranked(1, 3, 2, 171), user: YANIS }, { ...ranked(2, 2, 1, 149), user: SAMI }],
    };
    let fail = false;
    const asked = [];
    const results = { history: async (page) => {
      asked.push(page);
      if (fail) throw refusal({ code: 'TIMEOUT' });
      return { data: [item], pagination: { page, pageSize: 10, totalItems: 12, totalPages: 2 } };
    } };
    const ui = await mountUi(History, { results, userId: 2, onExpired() {} });
    await flush();
    assert.match(texts(ui.root), /Yanis a gagné.*vous jouiez Vert \(V\).*2e place sur 3/);
    fail = true;
    await press(buttonOf(ui.root, 'Suivant'));
    assert.match(texts(ui.root), /n'a pas pu être chargé/);
    fail = false;
    await press(buttonOf(ui.root, 'Réessayer'));
    assert.deepEqual(asked, [1, 2, 2]);
    assert.match(texts(ui.root), /Page 2 sur 2/);
    await ui.unmount();
  });
});
