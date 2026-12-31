import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Disclosure, h } from '../../src/index.js';
import { mountUi, settle } from '../support/ui.js';

describe('JS-UI-05 : Disclosure', () => {
  test('balisage : bouton dans un titre, relié au contenu, replié par défaut', async () => {
    const ui = await mountUi(Disclosure, { id: 'regles', title: 'Règles', level: 3 }, ['Contenu']);
    const button = ui.find('nyx-panel__toggle');
    const content = ui.find('nyx-panel__content');
    assert.equal(ui.find('nyx-panel').getAttribute('class'), 'nyx-panel nyx-panel--collapsible');
    assert.equal(ui.find('nyx-panel__title').localName, 'h3');
    assert.equal(button.parentNode, ui.find('nyx-panel__title'));
    assert.equal(button.getAttribute('type'), 'button');
    assert.equal(button.textContent, 'Règles');
    assert.equal(button.getAttribute('aria-expanded'), 'false');
    assert.equal(button.getAttribute('aria-controls'), content.getAttribute('id'));
    assert.equal(content.hasAttribute('hidden'), true);
    assert.equal(content.textContent, 'Contenu', 'le contenu reste dans la page : son état est gardé');
  });

  test('le bouton ouvre puis referme ; onToggle reçoit le nouvel état', async () => {
    const states = [];
    const ui = await mountUi(Disclosure, { id: 'r', title: 'Règles', onToggle: (open) => states.push(open) }, ['Contenu']);
    const button = ui.find('nyx-panel__toggle');
    button.fire('click');
    await settle();
    assert.equal(button.getAttribute('aria-expanded'), 'true');
    assert.equal(ui.find('nyx-panel__content').hasAttribute('hidden'), false);
    button.fire('click');
    await settle();
    assert.equal(button.getAttribute('aria-expanded'), 'false');
    assert.deepEqual(states, [true, false]);
  });

  test('extra : un nœud entre le titre et le chevron, donc dans le nom du bouton', async () => {
    const ui = await mountUi(Disclosure, { id: 'r', title: 'Notes', extra: h('span', { class: 'pastille' }, '2 nouvelles') }, ['Contenu']);
    const button = ui.find('nyx-panel__toggle');
    assert.equal(button.textContent, 'Notes2 nouvelles');
    assert.equal(ui.find('pastille').parentNode, button);
  });

  test('ouvert au départ, en colonne latérale ; titre de niveau 2 par défaut', async () => {
    const ui = await mountUi(Disclosure, { id: 'r', title: 'Journal', open: true, side: true }, ['Contenu']);
    assert.equal(ui.find('nyx-panel').getAttribute('class'), 'nyx-panel nyx-panel--collapsible nyx-panel--side');
    assert.equal(ui.find('nyx-panel__title').localName, 'h2');
    assert.equal(ui.find('nyx-panel__content').hasAttribute('hidden'), false);
  });
});
