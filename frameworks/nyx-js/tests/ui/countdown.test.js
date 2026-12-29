import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Countdown, h } from '../../src/index.js';
import { crossedThreshold, delayToNextSecond, remainingSeconds } from '../../src/ui/countdown.js';
import { installFakeTimers } from '../support/fake-timers.js';
import { mountUi, settle } from '../support/ui.js';

let timers;
let clock;
beforeEach(() => {
  timers = installFakeTimers();
  clock = 1_000_000;
});
afterEach(() => timers.uninstall());

/** Compte à rebours sur une fausse horloge ; pass() avance l'horloge et les minuteurs ensemble. */
async function countdown(seconds, more = {}) {
  const events = [];
  const ui = await mountUi(Countdown, {
    deadline: clock + seconds * 1000, total: 30, label: 'Temps restant', now: () => clock,
    onThreshold: (value) => events.push(value), onEnd: () => events.push('fin'), ...more,
  });
  const pass = async (ms) => {
    for (let left = ms; left > 0; left -= 100) {
      clock += Math.min(100, left);
      timers.tick(Math.min(100, left));
      await settle();
    }
  };
  return { ui, events, pass, value: () => ui.find('nyx-countdown__value').textContent };
}

describe('JS-UI-04 : Countdown', () => {
  test('secondes restantes : arrondi au-dessus, jamais négatif', () => {
    assert.equal(remainingSeconds(30000, 0), 30);
    assert.equal(remainingSeconds(30000, 1), 30);
    assert.equal(remainingSeconds(30000, 29001), 1);
    assert.equal(remainingSeconds(30000, 30000), 0);
    assert.equal(remainingSeconds(30000, 99999), 0);
  });

  test('prochain battement : à la seconde ronde, jamais 0', () => {
    assert.equal(delayToNextSecond(30000, 0), 1000);
    assert.equal(delayToNextSecond(30000, 400), 600);
    assert.equal(delayToNextSecond(30000, 29999), 1);
  });

  test('seuils : franchis une fois ; après un saut, seulement le plus bas ; rien à zéro', () => {
    assert.equal(crossedThreshold(11, 10, [10, 5]), 10);
    assert.equal(crossedThreshold(10, 9, [10, 5]), null);
    assert.equal(crossedThreshold(6, 5, [10, 5]), 5);
    assert.equal(crossedThreshold(20, 3, [10, 5]), 5);
    assert.equal(crossedThreshold(20, 0, [10, 5]), null);
    assert.equal(crossedThreshold(Infinity, 8, [5, 10]), 10);
    assert.equal(crossedThreshold(20, 15, [10, 5]), null);
  });

  test('balisage : role="timer" nommé, jauge décorative, part restante', async () => {
    const { ui, value } = await countdown(15, { shape: 'ring' });
    const root = ui.find('nyx-countdown');
    assert.equal(root.getAttribute('role'), 'timer');
    assert.equal(root.getAttribute('aria-label'), 'Temps restant');
    assert.equal(root.getAttribute('class'), 'nyx-countdown nyx-countdown--ring');
    assert.equal(value(), '15 s');
    const gauge = ui.find('nyx-countdown__gauge');
    assert.equal(gauge.getAttribute('aria-hidden'), 'true');
    assert.equal(gauge.style.getPropertyValue('--nyx-countdown-ratio'), '0.5');
  });

  test('plus de temps que le total : jauge pleine, pas plus', async () => {
    const { ui } = await countdown(60);
    await ui.update({ shape: 'bar' });
    assert.equal(ui.find('nyx-countdown__gauge').style.getPropertyValue('--nyx-countdown-ratio'), '1');
  });

  test('chaque seconde : le nombre baisse ; 10 s et 5 s signalés une fois ; fin une fois', async () => {
    const { ui, events, pass, value } = await countdown(12);
    await pass(1000);
    assert.equal(value(), '11 s');
    await pass(10500);
    assert.equal(value(), '1 s');
    assert.deepEqual(events, [10, 5]);
    await pass(5000);
    assert.equal(value(), '0 s');
    assert.deepEqual(events, [10, 5, 'fin']);
    assert.equal(timers.active(), 0, 'plus rien ne tourne après la fin');
    ui.doc.fire('visibilitychange');
    assert.deepEqual(events, [10, 5, 'fin'], 'revenir sur l\'onglet ne termine pas une seconde fois');
  });

  test('avertissement à 10 s : classe et icône', async () => {
    const { ui, pass } = await countdown(11, { icon: h('i', { class: 'nyx-countdown__icon' }) });
    assert.equal(ui.find('nyx-countdown__icon'), null);
    await pass(1000);
    assert.ok(ui.find('nyx-countdown--warning'));
    assert.ok(ui.find('nyx-countdown__icon'));
  });

  test('onglet redevenu visible : recalé sur l\'échéance sans attendre le minuteur', async () => {
    const { ui, value, events } = await countdown(30);
    clock += 27000;
    ui.doc.fire('visibilitychange');
    await settle();
    assert.equal(value(), '3 s');
    assert.deepEqual(events, [5]);
    assert.equal(timers.active(), 1, 'un seul minuteur, pas deux');
  });

  test('nouvelle échéance : tout repart, même après la fin', async () => {
    const { ui, events, pass, value } = await countdown(1);
    await pass(1000);
    await ui.update({ deadline: clock + 11000 });
    assert.equal(value(), '11 s');
    await pass(1000);
    assert.deepEqual(events, [5, 'fin', 10]);
    assert.equal(timers.active(), 1);
    await pass(10000);
    assert.deepEqual(events, [5, 'fin', 10, 5, 'fin']);
  });

  test('un rendu sans rapport ne relance ni le minuteur ni les seuils', async () => {
    const { ui, events, pass } = await countdown(9);
    await ui.update({ label: 'Autre nom' });
    await pass(1000);
    assert.deepEqual(events, [10]);
    assert.equal(timers.active(), 1);
  });

  test('démontage : ni minuteur, ni écouteur', async () => {
    const { ui } = await countdown(30);
    await ui.unmount();
    assert.equal(timers.active(), 0);
    assert.equal(ui.doc.documentListeners.get('visibilitychange').size, 0);
  });
});
