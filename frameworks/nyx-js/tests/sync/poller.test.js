import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Poller, configure } from '../../src/index.js';
import { installFakeTimers } from '../support/fake-timers.js';

let timers;

beforeEach(() => {
  timers = installFakeTimers();
});

afterEach(() => timers.uninstall());

/** Cible d'événements minimale : document (visibilitychange) ou fenêtre (online, offline). */
function target(extra = {}) {
  const listeners = new Map();
  return {
    ...extra,
    addEventListener(type, listener) {
      if (!listeners.has(type)) listeners.set(type, new Set());
      listeners.get(type).add(listener);
    },
    removeEventListener(type, listener) {
      listeners.get(type)?.delete(listener);
    },
    fire(type) {
      for (const listener of listeners.get(type) ?? []) listener({ type });
    },
    count() {
      let total = 0;
      for (const set of listeners.values()) total += set.size;
      return total;
    },
  };
}

/** Tâche pilotée par le test : chaque appel attend que le test le résolve ou le rejette. */
function controlledTask() {
  const calls = [];
  const task = (signal) => new Promise((resolve, reject) => {
    calls.push({ signal, resolve, reject });
  });
  return { task, calls };
}

const settle = async () => {
  for (let index = 0; index < 5; index += 1) await new Promise((resolve) => setImmediate(resolve));
};

function poller(task, options = {}) {
  const document = target({ hidden: false });
  const window = target();
  // random à 0,5 : aléa nul, attentes exactes (l'aléa a son propre test).
  const instance = new Poller({ task, interval: 1000, document, window, random: () => 0.5, ...options });
  return { instance, document, window };
}

describe('JS-POLLER-01 : une requête à la fois, au rythme demandé', () => {
  test('start() interroge tout de suite, puis attend la fin de la requête avant de programmer la suivante', async () => {
    const { task, calls } = controlledTask();
    const { instance } = poller(task);

    instance.start();
    assert.equal(calls.length, 1);
    timers.tick(10_000);
    assert.equal(calls.length, 1, 'pas de chevauchement : la requête précédente est encore en cours');

    calls[0].resolve();
    await settle();
    timers.tick(999);
    assert.equal(calls.length, 1);
    timers.tick(1);
    assert.equal(calls.length, 2, 'la suivante part 1 s après la fin de la précédente');
    instance.stop();
  });

  test('setInterval() change le rythme dès la requête suivante', async () => {
    const { task, calls } = controlledTask();
    const { instance } = poller(task);

    instance.start();
    instance.setInterval(3000);
    calls[0].resolve();
    await settle();
    timers.tick(2999);
    assert.equal(calls.length, 1);
    timers.tick(1);
    assert.equal(calls.length, 2);
    assert.throws(() => instance.setInterval(0), /intervalle/);
    instance.stop();
  });

  test('now() interroge tout de suite ; pendant une requête, juste après elle', async () => {
    const { task, calls } = controlledTask();
    const { instance } = poller(task);

    instance.start();
    calls[0].resolve();
    await settle();
    instance.now();
    assert.equal(calls.length, 2, 'sans attendre l\'intervalle');

    instance.now();
    assert.equal(calls.length, 2, 'une requête est en cours : pas de deuxième en parallèle');
    calls[1].resolve();
    await settle();
    assert.equal(calls.length, 3, 'la demande en attente part dès la fin de la précédente');
    instance.stop();
  });

  test('stop() annule la requête en cours, le minuteur et les écouteurs ; rien ne repart', async () => {
    const { task, calls } = controlledTask();
    const { instance, document, window } = poller(task);

    instance.start();
    assert.equal(instance.running, true);
    assert.equal(document.count() + window.count(), 3);
    instance.stop();

    assert.equal(calls[0].signal.aborted, true);
    assert.equal(instance.running, false);
    assert.equal(document.count() + window.count(), 0);
    calls[0].reject(new DOMException('aborted', 'AbortError'));
    await settle();
    timers.tick(60_000);
    instance.now();
    assert.equal(calls.length, 1);
    assert.equal(timers.active(), 0);
  });

  test('une tâche qui n\'est pas une fonction, ou un intervalle invalide, est refusée', () => {
    assert.throws(() => new Poller({ task: null, interval: 1000 }), /task/);
    assert.throws(() => new Poller({ task: () => {}, interval: -5 }), /intervalle/);
  });

  test('une option inconnue (faute de frappe) ou d\'un mauvais type est signalée par checkArgs', (t) => {
    configure({ dev: true, warn: () => {} });
    t.after(() => configure({ dev: false, warn: null }));
    assert.throws(() => new Poller({ task: () => {}, interval: 1000, maxBackof: 5000 }), /<Poller>.*maxBackof/);
    assert.throws(() => new Poller({ task: () => {}, interval: 1000, onError: 'journal' }), /<Poller>.*onError/);
  });
});

describe('JS-POLLER-02 : aucune requête quand l\'onglet est masqué', () => {
  test('pause sur visibilitychange masqué, reprise immédiate au retour', async () => {
    const { task, calls } = controlledTask();
    const { instance, document } = poller(task);

    instance.start();
    calls[0].resolve();
    await settle();
    document.hidden = true;
    document.fire('visibilitychange');
    timers.tick(60_000);
    assert.equal(calls.length, 1, 'onglet masqué : aucune requête');
    assert.equal(timers.active(), 0);

    document.hidden = false;
    document.fire('visibilitychange');
    assert.equal(calls.length, 2, 'retour sur l\'onglet : interrogation immédiate');
    instance.stop();
  });

  test('démarré dans un onglet masqué : attend que l\'onglet soit visible', () => {
    const { task, calls } = controlledTask();
    const { instance, document } = poller(task);
    document.hidden = true;

    instance.start();
    timers.tick(10_000);
    assert.equal(calls.length, 0);
    document.hidden = false;
    document.fire('visibilitychange');
    assert.equal(calls.length, 1);
    instance.stop();
  });

  test('une requête qui se termine pendant la pause ne programme rien', async () => {
    const { task, calls } = controlledTask();
    const { instance, document } = poller(task);

    instance.start();
    document.hidden = true;
    document.fire('visibilitychange');
    calls[0].resolve();
    await settle();
    timers.tick(60_000);
    assert.equal(calls.length, 1);
    instance.stop();
  });
});

describe('JS-POLLER-03 : erreurs et coupures réseau', () => {
  test('l\'attente double à chaque échec, plafonnée à 30 s, et revient à la normale après un succès', async () => {
    const { task, calls } = controlledTask();
    const errors = [];
    const { instance } = poller(task, { onError: (error) => errors.push(error.message) });

    instance.start();
    const waits = [];
    for (let attempt = 0; attempt < 7; attempt += 1) {
      calls[calls.length - 1].reject(new Error(`échec ${attempt + 1}`));
      await settle();
      const before = calls.length;
      let waited = 0;
      while (calls.length === before) {
        timers.tick(500);
        waited += 500;
      }
      waits.push(waited);
    }
    assert.deepEqual(waits, [2000, 4000, 8000, 16000, 30000, 30000, 30000]);
    assert.equal(errors.length, 7);
    assert.equal(errors[0], 'échec 1');

    calls[calls.length - 1].resolve();
    await settle();
    timers.tick(1000);
    assert.equal(calls.length, 9, 'après un succès, de nouveau 1 s');
    instance.stop();
  });

  test('±20 % d\'aléa sur l\'attente, autour de la valeur doublée et plafonnée', async () => {
    const waitAfterFailures = async (random, failures) => {
      const { task, calls } = controlledTask();
      const { instance } = poller(task, { random });
      instance.start();
      let waited = 0;
      for (let attempt = 0; attempt < failures; attempt += 1) {
        calls[calls.length - 1].reject(new Error('échec'));
        await settle();
        const before = calls.length;
        waited = 0;
        while (calls.length === before) {
          timers.tick(100);
          waited += 100;
        }
      }
      instance.stop();
      return waited;
    };
    assert.equal(await waitAfterFailures(() => 0, 1), 1600, '2 s − 20 %');
    assert.equal(await waitAfterFailures(() => 0.999, 1), 2400, '2 s + 20 %');
    assert.equal(await waitAfterFailures(() => 0, 6), 24_000, 'plafond de 30 s − 20 %');
    assert.equal(await waitAfterFailures(() => 0.999, 6), 36_000, 'plafond de 30 s + 20 %');
  });

  test('Retry-After : jamais avant le délai demandé par le serveur, plafonné à maxBackoff', async () => {
    const waitAfter = async (retryAfter) => {
      const { task, calls } = controlledTask();
      const { instance } = poller(task);
      instance.start();
      calls[0].reject(Object.assign(new Error('429'), { retryAfter }));
      await settle();
      let waited = 0;
      while (calls.length === 1) {
        timers.tick(500);
        waited += 500;
      }
      // Le délai demandé ne vaut que pour cet échec-là.
      calls[1].reject(new Error('échec'));
      await settle();
      timers.tick(3999);
      assert.equal(calls.length, 2);
      timers.tick(1);
      assert.equal(calls.length, 3, 'échec suivant : attente doublée habituelle');
      instance.stop();
      return waited;
    };
    assert.equal(await waitAfter(12), 12_000);
    assert.equal(await waitAfter(1), 2000, 'plus court que l\'attente normale : sans effet');
    assert.equal(await waitAfter(600), 30_000);
    assert.equal(await waitAfter(null), 2000);
  });

  test('une erreur d\'interruption due à stop() n\'est pas signalée', async () => {
    const { task, calls } = controlledTask();
    const errors = [];
    const { instance } = poller(task, { onError: (error) => errors.push(error) });

    instance.start();
    instance.stop();
    calls[0].reject(new DOMException('aborted', 'AbortError'));
    await settle();
    assert.deepEqual(errors, []);
  });

  test('hors ligne : pause ; de retour en ligne : interrogation immédiate, sans attendre l\'attente croissante', async () => {
    const { task, calls } = controlledTask();
    const { instance, window } = poller(task);

    instance.start();
    calls[0].reject(new TypeError('fetch failed'));
    await settle();
    window.fire('offline');
    timers.tick(120_000);
    assert.equal(calls.length, 1, 'hors ligne : aucune requête');

    window.fire('online');
    assert.equal(calls.length, 2);
    calls[1].resolve();
    await settle();
    timers.tick(1000);
    assert.equal(calls.length, 3, 'l\'échec d\'avant la coupure est oublié');
    instance.stop();
  });

  test('coupure pendant une requête : rien n\'est programmé à sa fin ; retour du réseau pendant une requête : pas de seconde requête', async () => {
    const { task, calls } = controlledTask();
    const { instance, window } = poller(task);

    instance.start();
    window.fire('offline');
    calls[0].resolve();
    await settle();
    timers.tick(60_000);
    assert.equal(calls.length, 1, 'hors ligne : la fin de la requête ne programme pas la suivante');

    window.fire('online');
    assert.equal(calls.length, 2);
    window.fire('online');
    assert.equal(calls.length, 2, 'une requête est déjà en cours : pas de chevauchement');
    instance.stop();
  });
});
