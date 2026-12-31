/**
 * Discussion côté client (S3-05, US-15 et US-16) : état, non-lus, envoi, annonces groupées et
 * affichage du texte des joueurs. Minuteurs et DOM factices, aucune attente réelle.
 */
import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { createChatApi } from '../src/chat/chat-api.js';
import { START, chatError, chatReducer, counter, draftError, unreadLabel } from '../src/chat/chat.js';
import { ChatFeed } from '../src/chat/chat-feed.js';
import { Chat } from '../src/ui/chat.js';
import { installFakeTimers } from '../../../../frameworks/nyx-js/tests/support/fake-timers.js';
import { mountUi } from '../../../../frameworks/nyx-js/tests/support/ui.js';

const ME = 2;
const message = (id, author = 1, extra = {}) => ({
  id, author: { id: author, nickname: author === ME ? 'Sami' : 'Lina' }, body: `texte ${id}`, isHidden: false, createdAt: '2027-01-15T18:04:00+00:00', ...extra,
});
const play = (actions, state = START) => actions.reduce(chatReducer, state);
const received = (...messages) => ({ type: 'received', messages });
const refusal = (fields) => Object.assign(new Error(fields.message ?? 'refus'), fields);

const settle = async () => {
  for (let index = 0; index < 8; index += 1) await new Promise((resolve) => setImmediate(resolve));
};

describe('JS-CHAT-01 : messages non lus', () => {
  test('l\'historique reçu à l\'arrivée est déjà lu ; ensuite, seuls les messages des autres comptent', () => {
    const first = play([received(message(1), message(2))]);
    assert.equal(unreadLabel(first, ME), null);
    assert.equal(unreadLabel(play([received(message(1), message(2), message(3))], first), ME), '1 message non lu');
    assert.equal(unreadLabel(play([received(message(2), message(3), message(4, ME), message(5))], first), ME), '2 messages non lus');
  });

  test('ouvrir le panneau lit tout, et rien ne s\'accumule tant qu\'il est ouvert', () => {
    const state = play([received(message(1)), received(message(1), message(2)), { type: 'toggled', open: true }]);
    assert.equal(unreadLabel(state, ME), null);
    const reading = play([received(message(1), message(2), message(3))], state);
    assert.equal(unreadLabel(reading, ME), null);
    const closed = play([{ type: 'toggled', open: false }], reading);
    assert.equal(unreadLabel(closed, ME), null);
    assert.equal(unreadLabel(play([received(message(3), message(4))], closed), ME), '1 message non lu');
  });
});

describe('JS-CHAT-02 : texte à envoyer et refus', () => {
  test('longueur comptée comme sur le serveur : sans les espaces de trop, un emoji pour un', () => {
    assert.equal(counter(''), '0 sur 280');
    assert.equal(counter('  deux   mots 👏 '), '11 sur 280');
    assert.equal(counter('a'.repeat(292)), '292 sur 280 : 12 de trop');
    assert.equal(draftError('é'.repeat(280)), null);
    assert.equal(draftError('é'.repeat(281)), 'Message trop long : 280 caractères au plus.');
    assert.equal(draftError(' \n '), 'Écrivez un message avant de l\'envoyer.');
  });

  test('chaque refus dit quoi faire ; le débit dépassé dit quand réessayer', () => {
    assert.equal(chatError(refusal({ code: 'RATE_LIMITED', retryAfter: 12 })), 'Trop de messages à la suite : réessayez dans 12 secondes.');
    assert.equal(chatError(refusal({ code: 'RATE_LIMITED', retryAfter: 1 })), 'Trop de messages à la suite : réessayez dans 1 seconde.');
    assert.equal(chatError(refusal({ code: 'VALIDATION_FAILED', details: { messages: { body: ['280 caractères au plus.'] } } })), '280 caractères au plus.');
    assert.match(chatError(refusal({ code: 'TIMEOUT' })), /déjà affiché/);
    assert.equal(chatError(refusal({ code: 'NOT_A_MEMBER', message: 'Vous n\'êtes plus dans cette partie.' })), 'Vous n\'êtes plus dans cette partie.');
  });

  test('un message n\'est jamais renvoyé tout seul ; la liste passe par l\'ETag', async () => {
    const calls = [];
    const http = { get: async (...args) => calls.push(args), post: async (...args) => calls.push(args) };
    const api = createChatApi(http);
    await api.list(12);
    await api.send(12, 'Salut');
    await api.report(7, 'spam');
    assert.deepEqual(calls, [
      ['/api/games/12/messages', { signal: undefined, cache: 'etag', maxAttempts: 1 }],
      ['/api/games/12/messages', { body: 'Salut' }, { maxAttempts: 1 }],
      ['/api/messages/7/reports', { reason: 'spam' }, { signal: undefined }],
    ]);
  });
});

/** Discussion branchée sur un serveur factice, dont `server` porte la prochaine réponse. */
function setup() {
  const server = { list: { data: [message(1)] }, sent: [], refuse: null, lists: 0 };
  const said = [];
  const expired = [];
  const target = (extra) => Object.assign(new EventTarget(), extra);
  const clock = { now: 0 };
  const feed = new ChatFeed({
    api: {
      list: async () => {
        server.lists += 1;
        if (server.list instanceof Error) throw server.list;
        return server.list;
      },
      send: async (gameId, body) => {
        if (server.refuse !== null) throw server.refuse;
        server.sent.push([gameId, body]);
      },
      report: async (id, reason) => {
        if (server.refuse !== null) throw server.refuse;
        server.sent.push([id, reason]);
      },
    },
    gameId: 12,
    userId: ME,
    onAnnounce: (text) => said.push(text),
    onExpired: (error) => expired.push(error.status),
    document: target({ hidden: false }),
    window: target(),
    random: () => 0.5,
    now: () => clock.now,
  });
  const advance = async (ms) => {
    for (let elapsed = 0; elapsed < ms; elapsed += 500) {
      clock.now += 500;
      timers.tick(500);
      await settle();
    }
  };
  return { feed, server, said, expired, advance, state: () => feed.store.getState() };
}

let timers;
describe('JS-CHAT-03 : interrogation, envoi et annonces', () => {
  beforeEach(() => {
    timers = installFakeTimers();
  });
  afterEach(() => timers.uninstall());

  test('toutes les 3 s ; après la fin, arrêt au bout de 100 réponses inchangées, et reprise si l\'on écrit', async () => {
    const { feed, server, advance } = setup();
    feed.start();
    await settle();
    assert.equal(server.lists, 1);
    await advance(6000);
    assert.equal(server.lists, 3);
    await advance(310_000);
    const quiet = server.lists;
    await advance(6000);
    assert.equal(server.lists, quiet + 2, 'partie en cours : une discussion calme reste suivie');
    feed.finish();
    await advance(3000);
    const stopped = server.lists;
    await advance(30_000);
    assert.equal(server.lists, stopped, 'plus aucune requête');
    feed.type('Bien joué');
    await feed.send();
    await settle();
    assert.ok(server.lists > stopped);
    feed.stop();
  });

  test('annonces groupées : au plus une toutes les 30 s, jamais l\'historique ni mes messages', async () => {
    const { feed, server, said, advance } = setup();
    feed.start();
    await settle();
    server.list = { data: [message(1), message(2, ME)] };
    await advance(3000);
    assert.deepEqual(said, []);
    server.list = { data: [message(1), message(2, ME), message(3)] };
    await advance(3000);
    assert.deepEqual(said, ['1 nouveau message dans la discussion.']);
    server.list = { data: [message(3), message(4)] };
    await advance(3000);
    server.list = { data: [message(3), message(4), message(5, ME), message(6)] };
    await advance(26_000);
    assert.equal(said.length, 1, 'les 30 s ne sont pas passées');
    await advance(1500);
    assert.deepEqual(said.slice(1), ['2 nouveaux messages dans la discussion.']);

    server.list = { data: [message(7)] };
    await advance(3000);
    server.list = { data: [message(8)] };
    await advance(3000);
    feed.stop();
    await advance(30_000);
    assert.equal(said.length, 2, 'page quittée : plus aucune annonce');
  });

  test('envoi : une demande à la fois, brouillon effacé, sauf ce qui a été tapé entre-temps', async () => {
    const { feed, server, state } = setup();
    feed.type('Salut');
    const first = feed.send();
    feed.type('Salut encore');
    assert.equal(await feed.send(), false, 'envoi en cours');
    assert.equal(await first, true);
    assert.deepEqual([server.sent, state().draft, state().sending], [[[12, 'Salut']], 'Salut encore', false]);
    await feed.send();
    assert.equal(state().draft, '');
    feed.stop();
  });

  test('refus : le texte reste dans le champ, la session expirée remonte à la page', async () => {
    const { feed, server, expired, state } = setup();
    assert.equal(await feed.send(), false);
    assert.deepEqual([state().error, state().attempt, server.sent], ['Écrivez un message avant de l\'envoyer.', 1, []]);
    feed.type('Salut');
    server.refuse = refusal({ status: 429, code: 'RATE_LIMITED', retryAfter: 30 });
    await feed.send();
    assert.deepEqual([state().draft, state().sending, expired], ['Salut', false, []]);
    assert.match(state().error, /30 secondes/);
    server.refuse = refusal({ status: 401, code: 'UNAUTHENTICATED' });
    await feed.send();
    assert.deepEqual(expired, [401]);
  });

  test('signalement : retenu, même si le serveur l\'avait déjà ; un autre refus remonte', async () => {
    const { feed, server, state } = setup();
    await feed.report(7, 'insult');
    server.refuse = refusal({ status: 409, code: 'ALREADY_REPORTED' });
    await feed.report(8, 'insult');
    assert.deepEqual(state().reported, [7, 8]);
    server.refuse = refusal({ status: 404, code: 'MESSAGE_NOT_FOUND' });
    await assert.rejects(feed.report(9, 'insult'), { code: 'MESSAGE_NOT_FOUND' });
    assert.deepEqual(state().reported, [7, 8]);
  });

  test('chargement impossible : dit seulement si rien n\'est affiché', async () => {
    const { feed, server, state, advance } = setup();
    server.list = refusal({ status: 500 });
    feed.start();
    await settle();
    assert.equal(state().status, 'error');
    server.list = { data: [message(1)] };
    await advance(10_000);
    assert.equal(state().status, 'ready');
    server.list = refusal({ status: 500 });
    await advance(4000);
    assert.equal(state().status, 'ready');
    feed.stop();
  });
});

describe('JS-CHAT-04 : affichage', () => {
  const players = [{ seat: 1, color: 'red', user: { id: 1 } }, { seat: 2, color: 'green', user: { id: ME } }];
  const mount = async (messages, canWrite = true) => {
    const { feed } = setup();
    feed.toggle(true);
    feed.store.dispatch(received(...messages));
    return { feed, ui: await mountUi(Chat, { feed, players, canWrite, onReported: () => {} }) };
  };

  test('le HTML d\'un message est du texte, jamais un élément', async () => {
    const xss = '<img src=x onerror=alert(1)>';
    const { ui } = await mount([message(1, 1, { body: xss })]);
    const text = ui.find('ludo-chat__text');
    assert.equal(text.textContent, xss);
    assert.deepEqual(text.childNodes.map((node) => node.localName), [undefined]);
  });

  test('« Signaler » sur les messages visibles des autres seulement ; un message masqué le dit', async () => {
    const { ui, feed } = await mount([message(1), message(2, ME), message(3, 1, { body: null, isHidden: true })]);
    const buttons = () => ui.all('nyx-button--icon').map((button) => button.getAttribute('aria-label'));
    assert.deepEqual(buttons(), ['Signaler le message de Lina']);
    assert.equal(ui.find('ludo-chat__hidden').textContent, 'Message masqué par la modération.');
    feed.store.dispatch({ type: 'reported', id: 1 });
    await settle();
    assert.deepEqual(buttons(), []);
    assert.equal(ui.find('ludo-chat__message').textContent.includes('Signalé'), true);
  });

  test('un joueur parti lit sans pouvoir écrire', async () => {
    assert.equal((await mount([message(1)], false)).ui.find('nyx-field'), null);
    assert.notEqual((await mount([message(1)])).ui.find('nyx-field'), null);
  });
});
