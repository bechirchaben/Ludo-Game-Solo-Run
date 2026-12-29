import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Modal, configure, h } from '../../src/index.js';
import { mountUi } from '../support/ui.js';

beforeEach(() => configure({ dev: true }));
afterEach(() => configure({ dev: false }));

const actions = [h('button', { type: 'button' }, 'Rester'), h('button', { type: 'button' }, 'Quitter')];

describe('JS-UI-01 : Modal', () => {
  test('balisage : <dialog> nommé par son titre, corps, actions, classes de nyx-sass', async () => {
    const ui = await mountUi(Modal, { id: 'quitter', title: 'Quitter ?', open: false, onClose() {}, size: 'sm', actions }, ['Texte']);
    const dialog = ui.find('nyx-modal');
    assert.equal(dialog.localName, 'dialog');
    assert.equal(dialog.getAttribute('class'), 'nyx-modal nyx-modal--sm');
    assert.equal(dialog.getAttribute('aria-labelledby'), ui.find('nyx-modal__title').getAttribute('id'));
    assert.equal(dialog.getAttribute('aria-describedby'), ui.find('nyx-modal__body').getAttribute('id'));
    assert.equal(ui.find('nyx-modal__title').textContent, 'Quitter ?');
    assert.equal(ui.find('nyx-modal__body').textContent, 'Texte');
    assert.equal(ui.find('nyx-modal__actions').textContent, 'ResterQuitter');
  });

  test('une grande fenêtre n\'est pas lue d\'un bloc ; sans actions, pas de barre vide', async () => {
    const ui = await mountUi(Modal, { id: 'aide', title: 'Aide', open: false, onClose() {}, size: 'lg' }, ['Long texte']);
    assert.equal(ui.find('nyx-modal').getAttribute('aria-describedby'), null);
    assert.equal(ui.find('nyx-modal__actions'), null);
  });

  test('open pilote showModal() et close() ; la fermeture demandée par le parent ne le rappelle pas', async () => {
    let closed = 0;
    const ui = await mountUi(Modal, { id: 'm', title: 'T', open: false, onClose: () => { closed += 1; } });
    const dialog = ui.find('nyx-modal');
    assert.equal(dialog.open, false);
    await ui.update({ open: true });
    assert.equal(dialog.open, true);
    await ui.update({ title: 'Autre titre' });
    assert.equal(dialog.open, true, 'un autre rendu ne la rouvre pas (showModal lèverait une erreur)');
    await ui.update({ open: false });
    assert.equal(dialog.open, false);
    assert.equal(closed, 0);
  });

  test('ouverte dès le montage si open vaut vrai', async () => {
    const ui = await mountUi(Modal, { id: 'm', title: 'T', open: true, onClose() {} });
    assert.equal(ui.find('nyx-modal').open, true);
  });

  test('Échap : le navigateur ferme, onClose prévient le parent une fois', async () => {
    let closed = 0;
    const ui = await mountUi(Modal, { id: 'm', title: 'T', open: true, onClose: () => { closed += 1; } });
    ui.find('nyx-modal').close();
    assert.equal(closed, 1);
    await ui.update({ title: 'rendu avant la réponse du parent' });
    assert.equal(ui.find('nyx-modal').open, false, 'elle ne se rouvre pas toute seule');
    await ui.update({ open: false });
    await ui.update({ open: true });
    assert.equal(ui.find('nyx-modal').open, true);
  });

  test('« close » en retard, après une réouverture : ignoré', async () => {
    let closed = 0;
    const ui = await mountUi(Modal, { id: 'm', title: 'T', open: true, onClose: () => { closed += 1; } });
    ui.find('nyx-modal').fire('close');
    assert.equal(closed, 0);
  });

  test('props vérifiées : une taille inconnue est refusée', async () => {
    await assert.rejects(mountUi(Modal, { id: 'm', title: 'T', open: true, onClose() {}, size: 'xl' }), /size/);
  });
});
