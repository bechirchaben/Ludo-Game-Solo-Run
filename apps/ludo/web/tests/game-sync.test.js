/**
 * Synchronisation côté client (S2-06) : rythme selon la situation, réveil à l'échéance,
 * coupure et reprise. Minuteurs et horloge factices, aucune attente réelle.
 */
import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { GameSync, clockOffset, pollInterval, wakeDelay } from '../src/sync/game-sync.js';
import { installFakeTimers } from '../../../../frameworks/nyx-js/tests/support/fake-timers.js';

const NOON = Date.parse('2027-01-15T12:00:00.000Z');

const view = (version, extra = {}) => ({
  version, status: 'waiting', serverTime: '2027-01-15T12:00:00.000+00:00', turnDeadline: null, turn: null, me: { seat: 2 }, ...extra,
});
const playing = (version, seat, extra = {}) => view(version, { status: 'in_progress', turn: { seat }, ...extra });

let timers;
beforeEach(() => {
  timers = installFakeTimers();
});
afterEach(() => timers.uninstall());

const settle = async () => {
  for (let index = 0; index < 8; index += 1) await new Promise((resolve) => setImmediate(resolve));
};

/** Serveur factice : répond à chaque appel par `answer`, que le test change en cours de route. */
function setup({ first = null, answer = null, now = () => NOON } = {}) {
  const log = [];
  const calls = [];
  const target = (extra) => Object.assign(new EventTarget(), extra);
  const document = target({ hidden: false });
  const window = target();
  const server = { answer };
  const sync = new GameSync({
    load: async (since) => {
      calls.push(since);
      if (server.answer instanceof Error) throw server.answer;
      return server.answer;
    },
    view: first,
    onView: (next, known) => log.push(`vue ${known?.version ?? '-'}→${next.version}`),
    onError: () => log.push('échec'),
    onLost: () => log.push('perdue'),
    onRestored: () => log.push('rétablie'),
    document,
    window,
    random: () => 0.5,
    now,
  });
  /** Avance le temps par pas de 100 ms, en laissant les réponses arriver. */
  const advance = async (ms) => {
    for (let elapsed = 0; elapsed < ms; elapsed += 100) {
      timers.tick(100);
      await settle();
    }
  };
  /** Nombre d'appels pendant une durée. */
  const during = async (ms) => {
    const before = calls.length;
    await advance(ms);
    return calls.length - before;
  };
  const show = (hidden) => {
    document.hidden = hidden;
    document.dispatchEvent(new Event('visibilitychange'));
  };
  return { sync, server, calls, log, window, show, during };
}

describe('JS-SYNC-01 : rythme selon la situation', () => {
  test('salle d\'attente : 2 s, puis 5 s après 30 réponses inchangées', () => {
    assert.equal(pollInterval(null), 2000, 'pas encore de vue');
    for (const status of ['waiting', 'ready']) {
      assert.equal(pollInterval(view(1, { status }), 29), 2000);
      assert.equal(pollInterval(view(1, { status }), 30), 5000);
    }
  });

  test('partie : 1 s pendant le tour d\'un autre, 3 s pendant le mien, sans jamais ralentir', () => {
    assert.equal(pollInterval(playing(9, 1), 500), 1000);
    assert.equal(pollInterval(playing(9, 2), 500), 3000);
  });

  test('après la fin : 3 s pendant 100 réponses, puis arrêt ; salle annulée ou partie sans tour : arrêt', () => {
    assert.equal(pollInterval(view(9, { status: 'finished' }), 99), 3000);
    assert.equal(pollInterval(view(9, { status: 'finished' }), 100), null);
    assert.equal(pollInterval(view(9, { status: 'cancelled' })), null);
    assert.equal(pollInterval(view(9, { status: 'in_progress' })), null);
  });

  test('en marche : ralentit quand rien ne change, repart à 2 s dès qu\'une vue arrive', async () => {
    const { sync, server, calls, log, during } = setup({ first: view(3) });
    sync.start();
    await settle();
    assert.deepEqual(calls, [3], 'interrogation immédiate avec la version connue');
    assert.equal(await during(58_000), 29);
    assert.equal(await during(20_000), 4, 'au ralenti');

    server.answer = view(4);
    await during(5000);
    assert.deepEqual(log, ['vue 3→4']);
    server.answer = null;
    assert.equal(await during(10_000), 5, 'de nouveau toutes les 2 s');
    assert.equal(calls.at(-1), 4);
    sync.stop();
    assert.equal(timers.active(), 0);
  });

  test('la réponse à une action remet aussi le rythme normal ; après l\'arrêt, une vue plus récente relance', async () => {
    const { sync, calls, log, during } = setup({ first: view(3) });
    sync.start();
    await during(80_000);
    sync.accept(view(4));
    await during(5000);
    assert.equal(await during(10_000), 5);

    sync.accept(playing(5, 2, { turn: null }));
    assert.equal(await during(20_000), 0, 'rien ne peut changer : plus aucune requête');
    const before = calls.length;
    sync.accept(playing(6, 1));
    await settle();
    assert.equal(calls.length, before + 1);
    assert.equal(await during(3000), 3);
    assert.deepEqual(log, ['vue 3→4', 'vue 4→5', 'vue 5→6']);
    sync.stop();
  });
});

describe('JS-SYNC-02 : versions et onglet masqué', () => {
  test('une vue ancienne ou égale est ignorée (SYNC-05)', async () => {
    const { sync, server, log } = setup({ first: view(5), answer: view(4) });
    sync.start();
    await settle();
    sync.accept(view(5));
    server.answer = view(6);
    sync.now();
    await settle();
    assert.deepEqual(log, ['vue 5→6']);
    sync.stop();
  });

  test('onglet masqué 10 min : aucune requête, même à l\'échéance ; retour immédiat (SYNC-06)', async () => {
    const { sync, show, during, calls } = setup({ first: playing(5, 1, { turnDeadline: '2027-01-15T12:00:30.000+00:00' }) });
    sync.start();
    await settle();
    show(true);
    assert.equal(await during(600_000), 0);
    const before = calls.length;
    show(false);
    assert.equal(calls.length, before + 1);
    sync.stop();
  });

  test('stop() pendant une requête : la réponse n\'est pas affichée', async () => {
    const { sync, server, log } = setup();
    server.answer = view(1);
    sync.start();
    sync.stop();
    await settle();
    assert.deepEqual(log, []);
    assert.equal(timers.active(), 0);
  });
});

describe('JS-SYNC-03 : réveil à l\'échéance', () => {
  test('0,5 s après l\'échéance, horloge locale fausse de 2 min comprise (SYNC-12)', () => {
    const turn = playing(5, 1, { serverTime: '2027-01-15T12:00:00.250+00:00', turnDeadline: '2027-01-15T12:00:30.250+00:00' });
    for (const drift of [-120_000, 0, 120_000]) {
      const local = NOON + 250 + drift;
      const offset = clockOffset(turn, local);
      assert.equal(offset, -drift + 0);
      assert.equal(wakeDelay(turn, offset, local), 30_500);
      assert.equal(wakeDelay(turn, offset, local + 10_000), 20_500);
      assert.equal(wakeDelay(turn, offset, local + 60_000), 0, 'échéance passée : tout de suite');
    }
    assert.equal(wakeDelay(playing(5, 1), 0, NOON), null);
    assert.equal(wakeDelay(null, 0, NOON), null);
  });

  test('interroge au réveil sans attendre le rythme de 3 s ; une nouvelle échéance remplace l\'ancienne', async () => {
    const { sync, calls, during } = setup({ first: view(4) });
    sync.start();
    await settle();
    // Mon tour (3 s), échéance dans 4 s : interrogations à 3 s, puis à 4,5 s (réveil) au lieu de 6 s.
    sync.accept(playing(5, 2, { turnDeadline: '2027-01-15T12:00:04.000+00:00' }));
    await during(2000);
    const before = calls.length;
    await during(2400);
    assert.equal(calls.length, before, 'la première est partie à 2 s, la suivante serait à 5 s');
    await during(100);
    assert.equal(calls.length, before + 1, 'réveil à 4,5 s');

    sync.accept(playing(6, 2, { turnDeadline: '2027-01-15T12:00:01.000+00:00' }));
    sync.accept(playing(7, 2, { turnDeadline: null }));
    assert.equal(timers.active(), 1, 'plus de réveil : seulement la prochaine interrogation');
    sync.stop();
    assert.equal(timers.active(), 0);
  });

  test('vue déjà connue au démarrage : réveil programmé, puis annulé par stop()', async () => {
    const { sync, during } = setup({ first: playing(5, 2, { turnDeadline: '2027-01-15T12:00:04.000+00:00' }) });
    sync.start();
    // Après l'interrogation de départ : une à 3 s (mon tour), puis le réveil à 4,5 s.
    assert.equal(await during(4600), 2);
    sync.stop();

    const other = setup({ first: playing(5, 2, { turnDeadline: '2027-01-15T12:00:04.000+00:00' }) });
    other.sync.start();
    await settle();
    other.sync.stop();
    assert.equal(timers.active(), 0);
  });

  test('l\'écart d\'horloge mesuré à la réception sert au réveil et au compte à rebours', async () => {
    // Horloge locale en avance de 2 min : sans correction, l'échéance semblerait déjà passée.
    const { sync, calls, during } = setup({ first: view(4), now: () => NOON + 120_000 });
    sync.start();
    await settle();
    sync.accept(playing(5, 2, { turnDeadline: '2027-01-15T12:00:01.000+00:00' }));
    assert.equal(sync.offset, -120_000);
    const before = calls.length;
    await during(1400);
    assert.equal(calls.length, before);
    await during(100);
    assert.equal(calls.length, before + 1);
    sync.stop();
  });
});

describe('JS-SYNC-04 : coupure et reprise (SYNC-07)', () => {
  test('perdue au 2e échec, une seule fois ; rétablie à la première réponse, avec la version connue', async () => {
    const { sync, server, calls, log, during } = setup({ first: view(7), answer: new Error('réseau') });
    sync.start();
    await settle();
    assert.deepEqual(log, ['échec'], 'un échec isolé ne dit rien');
    await during(30_000);
    assert.equal(log.filter((line) => line === 'perdue').length, 1);
    assert.equal(log.indexOf('perdue'), 2);

    log.length = 0;
    server.answer = view(9);
    await during(30_000);
    assert.deepEqual(log, ['rétablie', 'vue 7→9']);
    assert.equal(calls.find((since) => since !== 7), 9);
    sync.stop();
  });

  test('un succès entre deux échecs remet le compte à zéro', async () => {
    const { sync, server, log } = setup({ first: view(7) });
    sync.start();
    await settle();
    for (const answer of [new Error('réseau'), null, new Error('réseau')]) {
      server.answer = answer;
      sync.now();
      await settle();
    }
    assert.deepEqual(log, ['échec', 'échec']);
    sync.stop();
  });

  test('hors ligne : perdue tout de suite, aucune requête ; au retour, reprise immédiate', async () => {
    const { sync, log, window, during } = setup({ first: view(7) });
    sync.start();
    await settle();
    window.dispatchEvent(new Event('offline'));
    assert.deepEqual(log, ['perdue']);
    assert.equal(await during(60_000), 0);
    window.dispatchEvent(new Event('online'));
    await settle();
    assert.deepEqual(log, ['perdue', 'rétablie']);
    sync.stop();
    window.dispatchEvent(new Event('offline'));
    assert.equal(log.length, 2, 'arrêtée : plus d\'écouteur');
  });

  test('429 : la connexion n\'est pas perdue, et le délai demandé est respecté', async () => {
    const { sync, log, during } = setup({ first: view(7), answer: Object.assign(new Error('429'), { status: 429, retryAfter: 20 }) });
    sync.start();
    await settle();
    assert.equal(await during(19_900), 0);
    assert.equal(await during(40_100), 3);
    assert.equal(log.includes('perdue'), false);
    sync.stop();
  });
});
