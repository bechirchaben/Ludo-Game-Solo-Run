import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Tabs, h } from '../../src/index.js';
import { tabTarget } from '../../src/ui/tabs.js';
import { mountUi, settle } from '../support/ui.js';

const tabs = [
  { id: 'a', label: 'Historique', content: 'Panneau A' },
  { id: 'b', label: 'Statistiques', content: 'Panneau B' },
  { id: 'c', label: 'Messages', extra: h('span', { class: 'nyx-badge' }, '3'), content: 'Panneau C' },
];
const props = { id: 'profil', label: 'Profil', tabs };
const selected = (ui) => ui.all('nyx-tabs__tab').map((tab) => tab.getAttribute('aria-selected')).join();
const shown = (ui) => ui.all('nyx-tabs__panel').map((panel) => !panel.hasAttribute('hidden')).join();

describe('JS-UI-02 : Tabs', () => {
  test('touches : flèches en boucle, Début, Fin ; null pour le reste ou sans changement', () => {
    const ids = ['a', 'b', 'c'];
    assert.equal(tabTarget(ids, 'a', 'ArrowRight'), 'b');
    assert.equal(tabTarget(ids, 'c', 'ArrowRight'), 'a');
    assert.equal(tabTarget(ids, 'b', 'ArrowLeft'), 'a');
    assert.equal(tabTarget(ids, 'a', 'ArrowLeft'), 'c');
    assert.equal(tabTarget(ids, 'b', 'Home'), 'a');
    assert.equal(tabTarget(ids, 'b', 'End'), 'c');
    assert.equal(tabTarget(ids, 'a', 'Home'), null);
    assert.equal(tabTarget(ids, 'a', 'ArrowDown'), null);
    assert.equal(tabTarget(['a'], 'a', 'ArrowRight'), null);
    assert.equal(tabTarget(ids, 'absent', 'ArrowRight'), null);
  });

  test('balisage ARIA : tablist nommée, onglets et panneaux reliés dans les deux sens', async () => {
    const ui = await mountUi(Tabs, props);
    const list = ui.find('nyx-tabs__list');
    assert.equal(list.getAttribute('role'), 'tablist');
    assert.equal(list.getAttribute('aria-label'), 'Profil');
    ui.all('nyx-tabs__tab').forEach((tab, i) => {
      const panel = ui.all('nyx-tabs__panel')[i];
      assert.equal(tab.getAttribute('role'), 'tab');
      assert.equal(panel.getAttribute('role'), 'tabpanel');
      assert.equal(tab.getAttribute('aria-controls'), panel.getAttribute('id'));
      assert.equal(panel.getAttribute('aria-labelledby'), tab.getAttribute('id'));
      assert.equal(panel.getAttribute('tabindex'), '0');
    });
    assert.equal(ui.all('nyx-tabs__tab')[2].textContent, 'Messages3');
    assert.equal(selected(ui), 'true,false,false');
    assert.equal(shown(ui), 'true,false,false');
  });

  test('un seul onglet atteignable par Tab (tabindex itinérant)', async () => {
    const ui = await mountUi(Tabs, { ...props, initial: 'b' });
    assert.equal(ui.all('nyx-tabs__tab').map((tab) => tab.getAttribute('tabindex')).join(), '-1,0,-1');
  });

  test('clic et flèches : activation immédiate, focus déplacé, onChange appelé', async () => {
    const changes = [];
    const ui = await mountUi(Tabs, { ...props, onChange: (id) => changes.push(id) });
    const [first, second, third] = ui.all('nyx-tabs__tab');
    second.fire('click');
    await settle();
    assert.equal(shown(ui), 'false,true,false');
    second.fire('click');
    const event = second.fire('keydown', { key: 'ArrowRight' });
    await settle();
    assert.equal(event.defaultPrevented, true);
    assert.equal(ui.doc.activeElement, third);
    assert.equal(selected(ui), 'false,false,true');
    third.fire('keydown', { key: 'Home' });
    await settle();
    assert.equal(ui.doc.activeElement, first);
    assert.deepEqual(changes, ['b', 'c', 'a'], 'cliquer sur l\'onglet déjà actif ne prévient pas');
  });

  test('Alt + flèche (page précédente du navigateur) n\'est pas capturé', async () => {
    const ui = await mountUi(Tabs, props);
    for (const modifier of ['altKey', 'ctrlKey', 'metaKey']) {
      const event = ui.all('nyx-tabs__tab')[0].fire('keydown', { key: 'ArrowRight', [modifier]: true });
      assert.equal(event.defaultPrevented, false, modifier);
    }
    await settle();
    assert.equal(selected(ui), 'true,false,false');
  });

  test('l\'onglet actif disparaît : le premier prend sa place', async () => {
    const ui = await mountUi(Tabs, { ...props, initial: 'c' });
    await ui.update({ tabs: tabs.slice(0, 2) });
    assert.equal(selected(ui), 'true,false');
    assert.equal(shown(ui), 'true,false');
  });
});
