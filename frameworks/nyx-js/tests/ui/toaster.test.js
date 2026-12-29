import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Toaster, h } from '../../src/index.js';
import { stackedToasts } from '../../src/ui/toaster.js';
import { installFakeTimers } from '../support/fake-timers.js';
import { mountUi, settle } from '../support/ui.js';

let timers;
beforeEach(() => {
  timers = installFakeTimers();
});
afterEach(() => timers.uninstall());

/** Un Toaster branché sur une liste que onDismiss raccourcit, comme dans une page. */
async function stack(toasts, more = {}) {
  const dismissed = [];
  let ui = null;
  let current = toasts;
  const set = (next) => {
    current = next;
    return ui.update({ toasts: next });
  };
  ui = await mountUi(Toaster, {
    toasts,
    onDismiss: (id) => {
      dismissed.push(id);
      set(current.filter((toast) => toast.id !== id));
    },
    ...more,
  });
  const tick = async (ms) => {
    timers.tick(ms);
    await settle();
  };
  await tick(100);
  return { ui, dismissed, set, tick, texts: () => ui.all('nyx-toast__body').map((node) => node.textContent) };
}
const toast = (id, type = 'info') => ({ id, text: `message ${id}`, type });

describe('JS-UI-03 : Toaster', () => {
  test('au plus 3 empilées : les plus récentes, dans l\'ordre d\'arrivée', () => {
    assert.deepEqual(stackedToasts([1, 2, 3, 4, 5].map((id) => toast(id)), 3).map((t) => t.id), [3, 4, 5]);
    assert.deepEqual(stackedToasts([toast(1)], 3).map((t) => t.id), [1]);
    assert.deepEqual(stackedToasts([], 3), []);
  });

  test('la région existe avant ses messages : ils arrivent 100 ms après le montage', async () => {
    const ui = await mountUi(Toaster, { toasts: [toast(1)], onDismiss() {} });
    assert.equal(ui.find('nyx-toaster').getAttribute('role'), 'status');
    assert.equal(ui.find('nyx-toaster').getAttribute('aria-atomic'), 'false');
    assert.equal(ui.find('nyx-toast'), null);
    timers.tick(100);
    await settle();
    assert.equal(ui.find('nyx-toast__body').textContent, 'message 1');
    await ui.update({ toasts: [{ id: 2, text: 'sans type' }] });
    assert.equal(ui.find('nyx-toast').getAttribute('class'), 'nyx-toast nyx-toast--info');
  });

  test('balisage : type, titre, icône, bouton « Fermer » nommé', async () => {
    const { ui, dismissed } = await stack([{ id: 1, type: 'danger', title: 'Erreur', text: 'Copie impossible' }], {
      renderIcon: (type) => h('i', { class: 'nyx-toast__icon' }, type), closeContent: 'x',
    });
    assert.equal(ui.find('nyx-toast').getAttribute('class'), 'nyx-toast nyx-toast--danger');
    assert.equal(ui.find('nyx-toast__title').textContent, 'Erreur');
    assert.equal(ui.find('nyx-toast__icon').textContent, 'danger');
    const close = ui.find('nyx-button');
    assert.equal(close.getAttribute('aria-label'), 'Fermer la notification');
    close.fire('click');
    await settle();
    assert.deepEqual(dismissed, [1]);
    assert.equal(ui.find('nyx-toast'), null);
  });

  test('info et success s\'effacent après 5 s ; warning et danger restent', async () => {
    const { dismissed, tick } = await stack([toast(1, 'success'), toast(2, 'danger'), { id: 3, text: 'sans type' }]);
    await tick(4999);
    assert.deepEqual(dismissed, []);
    await tick(1);
    assert.deepEqual(dismissed.sort(), [1, 3]);
    const other = await stack([toast(4, 'warning')]);
    await other.tick(60000);
    assert.deepEqual(other.dismissed, []);
  });

  test('un message masqué par trois plus récents revient quand la place se libère', async () => {
    const { texts, tick, dismissed } = await stack([toast(1, 'danger'), toast(2), toast(3), toast(4)]);
    assert.deepEqual(texts(), ['message 2', 'message 3', 'message 4']);
    await tick(5000);
    assert.deepEqual(dismissed.sort(), [2, 3, 4]);
    assert.deepEqual(texts(), ['message 1']);
  });

  for (const [enter, leave] of [['mouseenter', 'mouseleave'], ['focusin', 'focusout']]) {
    test(`${enter} met toute la pile en pause ; ${leave} relance 5 s entières`, async () => {
      const { ui, dismissed, tick } = await stack([toast(1), toast(2)]);
      await tick(4000);
      ui.all('nyx-toast')[0].fire(enter);
      await tick(60000);
      assert.deepEqual(dismissed, []);
      ui.all('nyx-toast')[0].fire(leave);
      await tick(4999);
      assert.deepEqual(dismissed, []);
      await tick(1);
      assert.deepEqual(dismissed.sort(), [1, 2]);
    });
  }

  test('fermer le message survolé ou focalisé ne bloque pas les autres', async () => {
    const { ui, dismissed, tick } = await stack([toast(1), toast(2)]);
    ui.all('nyx-toast')[0].fire('mouseenter');
    ui.all('nyx-toast')[0].fire('focusin');
    ui.all('nyx-button')[0].fire('click');
    await settle();
    await tick(5000);
    assert.deepEqual(dismissed, [1, 2]);
  });

  test('un rendu sans rapport ne relance pas le délai', async () => {
    const { ui, dismissed, tick } = await stack([toast(1)]);
    await tick(3000);
    await ui.update({ closeLabel: 'Fermer' });
    await tick(2000);
    assert.deepEqual(dismissed, [1]);
    await tick(10000);
    assert.deepEqual(dismissed, [1], 'aucun second minuteur oublié');
  });

  test('announce fourni : chaque message annoncé une fois, danger en priorité, plus de région live', async () => {
    const said = [];
    const { ui, set, tick } = await stack([{ id: 1, title: 'Erreur', text: 'réseau', type: 'danger' }], { announce: (text, options) => said.push([text, options.priority]) });
    assert.equal(ui.find('nyx-toaster').getAttribute('role'), null);
    await set([{ id: 1, title: 'Erreur', text: 'réseau', type: 'danger' }, toast(2)]);
    await tick(1000);
    assert.deepEqual(said, [['Erreur : réseau', 'assertive'], ['message 2', 'polite']]);
  });

  test('démontage : aucun minuteur actif', async () => {
    const { ui } = await stack([toast(1), toast(2)]);
    assert.equal(timers.active(), 2);
    await ui.unmount();
    assert.equal(timers.active(), 0);
  });
});
