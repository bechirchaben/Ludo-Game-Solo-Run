/**
 * Rejeu côté client (S3-07, US-18) : récit et différences entre deux étapes, commandes, page.
 * DOM et minuteurs factices.
 */
import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { journalAt, loadReplay, playersAt, replayError, stepSentence, stepText, trailOf } from '../src/game/replay.js';
import { createPages } from '../src/pages/pages.js';
import { createResultsApi } from '../src/results/results-api.js';
import { createRoutes } from '../src/routes.js';
import { createNotices } from '../src/ui/notices.js';
import { installFakeTimers } from '../../../../frameworks/nyx-js/tests/support/fake-timers.js';
import { mountUi, settle } from '../../../../frameworks/nyx-js/tests/support/ui.js';

const user = (id, nickname) => ({ id, nickname, avatar: { id: 1, code: 'renard', label: 'Renard' } });
const PLAYERS = [
  { seat: 1, color: 'red', user: user(11, 'Lina') },
  { seat: 2, color: 'green', user: user(12, 'Sami') },
  { seat: 3, color: 'yellow', user: user(13, 'Yanis') },
];

/** Partie courte et cohérente : chaque étape = [événement, personnages modifiés, joueur au tour, dé]. */
const PLAYED = [
  ['game_started', null, { firstSeat: 2 }, {}, 2, null],
  ['card_drawn', 2, {}, {}, 2, null],
  ['dice_rolled', 2, { raw: 6, value: 6 }, {}, 2, { raw: 6, value: 6, forced: false }],
  ['piece_moved', 2, { character: 'mage', to: 0, captured: null }, { '2-mage': 0 }, 2, { raw: 6, value: 6, forced: false }],
  ['turn_ended', 2, { reason: 'played' }, {}, 3, null],
  ['piece_moved', 3, { character: 'horse', to: 39, captured: { seat: 2, character: 'mage' } }, { '2-mage': -1, '3-horse': 39 }, 3, null],
  ['player_abandoned', 1, {}, { 1: null }, 3, null],
  ['game_finished', null, { endReason: 'pieces_arrived' }, {}, 3, null],
];

function replayPage() {
  const progress = new Map(PLAYERS.flatMap(({ seat }) => ['horse', 'knight', 'mage', 'thief'].map((character) => [`${seat}-${character}`, -1])));
  const steps = PLAYED.map(([type, seat, params, changes, turnSeat, dice], index) => {
    for (const [key, value] of Object.entries(changes)) {
      if (value === null) [...progress.keys()].filter((id) => id.startsWith(`${key}-`)).forEach((id) => progress.delete(id));
      else progress.set(key, value);
    }
    return {
      seq: index + 1, round: 1, seat, type, isAutomatic: false, params,
      board: {
        round: 1, cycle: { phase: 'day' }, traps: [], nightTraps: [], decks: {},
        pieces: [...progress].map(([key, value]) => ({ seat: Number(key[0]), character: key.slice(2), progress: value })),
      },
      cardCounts: { 1: index >= 6 ? 0 : 3, 2: index >= 1 ? 4 : 3, 3: 3 },
      turn: { seat: turnSeat, isBonusTurn: false, dice },
    };
  });
  return { gameId: 12, hostUserId: 11, finishedAt: '2027-01-15T12:00:00+00:00', players: PLAYERS, totalSteps: steps.length, steps, nextFromSeq: null };
}

describe('JS-REPLAY-01 : une étape en toutes lettres, à la troisième personne', () => {
  const replay = replayPage();

  test('chaque étape a une phrase, fin de tour comprise', () => {
    assert.deepEqual(replay.steps.map((step) => stepSentence(replay, step)), [
      'La partie commence : Sami (V) joue en premier.',
      'Sami (V) pioche une carte.',
      'Sami (V) lance 6.',
      'Le Mage vert (V) sort de la base, case 13.',
      'Fin du tour de Sami (V).',
      'Le Cheval jaune (J) va case 13 et capture le Mage vert (V).',
      'Lina (R) abandonne.',
      'Partie terminée : deux personnages d\'un joueur sont arrivés.',
    ]);
    assert.equal(stepText(replay, 3), 'Coup 3 sur 8 : Sami (V) lance 6.');
  });

  test('journal : jusqu\'au coup affiché, les 20 derniers, le dernier marqué', () => {
    assert.deepEqual(journalAt(replay, 3).map(({ seq, isCurrent }) => [seq, isCurrent]), [[1, false], [2, false], [3, true]]);
    const long = { ...replay, steps: Array.from({ length: 30 }, (_, index) => ({ ...replay.steps[1], seq: index + 1 })) };
    assert.deepEqual([journalAt(long, 30).length, journalAt(long, 30)[0].text], [20, 'Coup 11 : Sami (V) pioche une carte.']);
  });
});

describe('JS-REPLAY-02 : ce qui change entre deux étapes', () => {
  const replay = replayPage();

  test('déplacement, capture ; rien quand personne ne bouge ou part', () => {
    assert.deepEqual([1, 2, 3, 5, 7, 8].map((position) => trailOf(replay, position)), [[], [], [], [], [], []]);
    const [out] = trailOf(replay, 4);
    assert.match(out.fromCell, /^base-2-/);
    assert.equal(out.toCell, 'track-13');
    const captured = trailOf(replay, 6);
    assert.equal(captured.length, 2, 'le preneur et le pris');
    assert.ok(captured.some(({ fromCell, toCell }) => fromCell === 'track-13' && toCell.startsWith('base-2-')));
  });

  test('joueurs à ce coup : tour, cartes et départ, dans les deux sens', () => {
    assert.deepEqual([playersAt(replay, 5).turn.seat, playersAt(replay, 8).turn.seat], [3, 0]);
    assert.deepEqual(playersAt(replay, 2).players.map(({ cardCount, status }) => [cardCount, status]), [[3, 'active'], [4, 'active'], [3, 'active']]);
    assert.equal(playersAt(replay, 7).players[0].status, 'abandoned');
    assert.equal(playersAt(replay, 6).players[0].status, 'active', 'revenir en arrière ramène le joueur parti');
  });
});

describe('JS-REPLAY-03 : chargement', () => {
  test('toutes les pages, dans l\'ordre, avec l\'adresse du contrat', async () => {
    const whole = replayPage();
    const asked = [];
    const api = createResultsApi({
      get: async (url) => {
        asked.push(url);
        const from = Number(new URL(url, 'http://x').searchParams.get('fromSeq'));
        return { ...whole, steps: whole.steps.slice(from - 1, from + 2), nextFromSeq: from + 3 <= 8 ? from + 3 : null };
      },
    });
    const replay = await loadReplay((from) => api.replay(12, from));
    assert.deepEqual(replay.steps.map(({ seq }) => seq), [1, 2, 3, 4, 5, 6, 7, 8]);
    assert.deepEqual(asked, [1, 4, 7].map((from) => `/api/games/12/replay?fromSeq=${from}&limit=200`));
  });

  test('chaque refus dit pourquoi ; réessayer n\'est proposé que si cela peut servir', () => {
    assert.match(replayError({ code: 'REPLAY_UNAVAILABLE' }).text, /n'ont pas été enregistrés/);
    assert.match(replayError({ code: 'GAME_NOT_FINISHED' }).text, /n'est pas terminée/);
    assert.deepEqual(['REPLAY_UNAVAILABLE', 'GAME_NOT_FINISHED', 'GAME_NOT_FOUND', 'NETWORK_ERROR', undefined].map((code) => replayError({ code }).canRetry), [false, false, false, true, true]);
  });
});

describe('JS-REPLAY-04 : page de rejeu', () => {
  let timers;
  const saved = globalThis.document;
  beforeEach(() => {
    timers = installFakeTimers();
  });
  afterEach(() => {
    timers.uninstall();
    globalThis.document = saved;
  });

  const flush = async () => {
    for (let index = 0; index < 8; index += 1) await settle();
  };
  const everything = (node, tag) => (node.childNodes ?? []).flatMap((child) => [
    ...((child.tagName ?? '').toLowerCase() === tag ? [child] : []), ...everything(child, tag),
  ]);

  async function open(replay = async () => replayPage()) {
    const visited = [];
    const notices = createNotices();
    const session = { isOpen: () => true, user: () => user(11, 'Lina'), close: () => visited.push('fermée') };
    const pages = createPages({ session, notices, results: { replay }, accounts: {}, lobby: {}, room: {}, game: {}, chat: {}, rooms: {} });
    const { root, find, all, unmount } = await mountUi(pages.ReplayPage, {
      params: { id: '12' }, query: {}, url: '/salle/12/rejeu', router: { navigate: (url) => visited.push(url) },
    });
    await flush();
    const button = (label) => everything(root, 'button').find((item) => item.textContent.trim() === label);
    return {
      root, find, all, unmount, visited, button,
      slider: () => find('ludo-replay__slider'),
      text: () => find('ludo-replay__text').textContent,
      live: () => find('ludo-replay__live').textContent,
      async press(label) {
        assert.ok(button(label), `bouton « ${label} »`);
        button(label).fire('click');
        await flush();
      },
      async slide(value) {
        find('ludo-replay__slider').value = String(value);
        find('ludo-replay__slider').fire('input');
        await flush();
      },
      async wait(ms) {
        timers.tick(ms);
        await flush();
      },
    };
  }

  test('ouverture au premier coup : titre, date, curseur nommé et décrit, aucune annonce', async () => {
    const page = await open();
    assert.equal(everything(page.root, 'h1')[0].textContent, 'Rejeu : partie de Lina');
    assert.match(page.find('ludo-replay-head').textContent, /15 janvier 2027/);
    assert.equal(page.text(), 'Coup 1 sur 8 : La partie commence : Sami (V) joue en premier.');
    const slider = page.slider();
    assert.deepEqual(['min', 'max', 'aria-label', 'aria-valuetext'].map((name) => slider.getAttribute(name)), ['1', '8', 'Position dans la partie', page.text()]);
    assert.equal(slider.value, '1');
    assert.equal(page.live(), '');
    assert.equal(page.all('ludo-board__cell--trail').length, 0);
  });

  test('coup suivant, fin, coup précédent, début : plateau, journal et annonce suivent', async () => {
    const page = await open();
    await page.press('Coup précédent');
    assert.match(page.text(), /^Coup 1 /);
    for (let index = 0; index < 3; index += 1) await page.press('Coup suivant');
    assert.equal(page.text(), 'Coup 4 sur 8 : Le Mage vert (V) sort de la base, case 13.');
    assert.equal(page.live(), page.text());
    assert.deepEqual(page.all('ludo-board__cell--trail').map((cell) => cell.getAttribute('data-cell')), ['track-13']);
    assert.equal(page.all('ludo-board__arrow').length, 1);
    assert.equal(page.all('ludo-log__item--current')[0].getAttribute('aria-current'), 'true');
    await page.press('Fin');
    assert.match(page.text(), /^Coup 8 sur 8 : Partie terminée/);
    assert.equal(page.button('Coup suivant').getAttribute('aria-disabled'), 'true');
    assert.equal(page.button('Coup suivant').getAttribute('disabled'), null, 'le bouton garde le focus');
    assert.match(page.find('ludo-seats').textContent, /A abandonné/);
    await page.press('Coup précédent');
    assert.match(page.text(), /^Coup 7 /);
    await page.press('Début');
    assert.match(page.text(), /^Coup 1 /);
    assert.doesNotMatch(page.find('ludo-seats').textContent, /A abandonné/);
  });

  test('plateau en lecture seule : aucune case jouable ni sélectionnable', async () => {
    const page = await open();
    await page.press('Coup suivant');
    const cells = page.all('ludo-board__cell');
    assert.equal(cells.filter((cell) => cell.getAttribute('aria-selected') !== null).length, 0);
    assert.equal(cells.filter((cell) => cell.getAttribute('tabindex') === '0').length, 1);
  });

  test('lecture : un coup par seconde, sans annonce, arrêt à la fin avec annonce ; relance du début', async () => {
    const page = await open();
    await page.press('Lecture');
    assert.ok(page.button('Pause'), 'le bouton devient Pause');
    await page.wait(999);
    assert.match(page.text(), /^Coup 1 /);
    await page.wait(1);
    assert.match(page.text(), /^Coup 2 /);
    assert.equal(page.live(), '', 'une phrase par seconde s\'empilerait');
    await page.wait(6000);
    assert.match(page.text(), /^Coup 8 /);
    assert.equal(page.live(), page.text());
    assert.ok(page.button('Lecture'));
    assert.equal(timers.active(), 0, 'plus aucun minuteur');
    await page.press('Lecture');
    assert.match(page.text(), /^Coup 1 /);
    await page.wait(1000);
    assert.match(page.text(), /^Coup 2 /);
  });

  test('pause : le coup est annoncé ; toute autre commande arrête aussi la lecture', async () => {
    const page = await open();
    await page.press('Lecture');
    await page.wait(2000);
    await page.press('Pause');
    assert.match(page.live(), /^Coup 3 /);
    await page.wait(5000);
    assert.match(page.text(), /^Coup 3 /);
    for (const command of [() => page.press('Coup suivant'), () => page.slide(5)]) {
      await page.press('Lecture');
      await command();
      const stopped = page.text();
      await page.wait(5000);
      assert.equal(page.text(), stopped);
      assert.ok(page.button('Lecture'));
    }
  });

  test('curseur : va au coup choisi sans annonce en double', async () => {
    const page = await open();
    await page.slide(6);
    assert.match(page.text(), /^Coup 6 sur 8 : Le Cheval jaune/);
    assert.equal(page.slider().getAttribute('aria-valuetext'), page.text());
    assert.equal(page.live(), '');
  });

  test('quitter pendant la lecture n\'oublie aucun minuteur', async () => {
    const page = await open();
    await page.press('Lecture');
    await page.unmount();
    assert.equal(timers.active(), 0);
  });

  test('refus expliqué, nouvel essai, session expirée', async () => {
    const unavailable = await open(async () => { throw Object.assign(new Error(), { status: 409, code: 'REPLAY_UNAVAILABLE' }); });
    assert.match(unavailable.find('nyx-banner').textContent, /ne peut pas être rejouée/);
    assert.equal(unavailable.button('Réessayer'), undefined);

    let tries = 0;
    const flaky = await open(async () => {
      tries += 1;
      if (tries === 1) throw Object.assign(new Error(), { code: 'NETWORK_ERROR' });
      return replayPage();
    });
    await flaky.press('Réessayer');
    assert.match(flaky.text(), /^Coup 1 /);

    const expired = await open(async () => { throw Object.assign(new Error(), { status: 401 }); });
    assert.deepEqual(expired.visited, ['fermée', '/connexion?retour=%2Fsalle%2F12%2Frejeu']);
  });
});

describe('JS-REPLAY-05 : adresse protégée', () => {
  test('/salle/:id/rejeu demande une session, avec retour', () => {
    const route = createRoutes({ isOpen: () => false }, {}).find(({ path }) => path === '/salle/:id/rejeu');
    assert.equal(route.guard({ url: '/salle/12/rejeu' }), '/connexion?retour=%2Fsalle%2F12%2Frejeu');
    assert.equal(route.title, 'Rejeu');
  });
});
