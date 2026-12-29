/**
 * Profil côté client (S2-03) : règles du formulaire, changements envoyés à l'API, mise en
 * forme des statistiques, session mise à jour après une modification. Modules purs, sans DOM.
 */
import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { messageFor, validateProfile } from '../src/account/rules.js';
import { serverErrors } from '../src/account/form-errors.js';
import { formatRate, memberSince, profileChanges } from '../src/account/profile.js';
import { createSession } from '../src/account/session.js';

const TOKEN = 'b'.repeat(64);
const ME = {
  id: 7,
  nickname: 'sami_7',
  avatar: { id: 1, code: 'renard', label: 'Renard' },
  email: 'sami@exemple.test',
  role: 'player',
  stats: { gamesPlayed: 3, wins: 1, winRate: 0.3333 },
  createdAt: '2026-12-05T10:00:00+00:00',
  currentGameId: null,
};

function memoryStorage() {
  const data = new Map();
  return {
    data,
    getItem: (key) => (data.has(key) ? data.get(key) : null),
    setItem: (key, value) => data.set(key, String(value)),
    removeItem: (key) => data.delete(key),
  };
}

describe('JS-PROFILE-01 : formulaire du profil, mêmes règles que l\'inscription', () => {
  test('pseudonyme : un code de règle, ou rien', () => {
    assert.deepEqual(validateProfile({ nickname: 'sami_8' }), {});
    assert.deepEqual(validateProfile({ nickname: '' }), { nickname: 'required' });
    assert.deepEqual(validateProfile({ nickname: 'ab' }), { nickname: 'min_length' });
    assert.deepEqual(validateProfile({ nickname: 'a'.repeat(21) }), { nickname: 'max_length' });
    assert.deepEqual(validateProfile({ nickname: 'supprime-3' }), { nickname: 'pattern' });
  });

  test('seuls les champs modifiés partent (PATCH), pseudonyme sans espaces autour', () => {
    assert.deepEqual(profileChanges(ME, { nickname: ' sami_7 ', avatarId: 1 }), {});
    assert.deepEqual(profileChanges(ME, { nickname: 'sami_8', avatarId: 1 }), { nickname: 'sami_8' });
    assert.deepEqual(profileChanges(ME, { nickname: 'sami_7', avatarId: 3 }), { avatarId: 3 });
    assert.deepEqual(profileChanges(ME, { nickname: ' Sami_7', avatarId: 6 }), { nickname: 'Sami_7', avatarId: 6 });
  });

  test('erreurs de l\'API : pseudonyme pris, avatar refusé', () => {
    const labels = { nickname: 'Pseudonyme', avatarId: 'Avatar' };
    const taken = serverErrors({ code: 'VALUE_TAKEN', details: { fields: { nickname: ['taken'] } } }, { nickname: 'lina_3' }, labels);
    assert.deepEqual(taken, { fields: { nickname: 'Ce pseudonyme est déjà pris.' }, banner: '1 champ à corriger : Pseudonyme.' });
    assert.equal(messageFor('avatarId', 'in'), 'Choisissez un avatar de la liste.');
    assert.equal(messageFor('avatarId', 'required'), 'Choisissez un avatar de la liste.');
  });
});

describe('JS-PROFILE-02 : statistiques et ancienneté écrites en français', () => {
  test('taux de victoire en pourcentage entier, espace insécable avant %', () => {
    assert.equal(formatRate(0.3333), '33\u202f%');
    assert.equal(formatRate(0.5), '50\u202f%');
    assert.equal(formatRate(1), '100\u202f%');
    assert.equal(formatRate(0), '0\u202f%');
    // Arrondi au plus proche : 2 victoires sur 3.
    assert.equal(formatRate(0.6667), '67\u202f%');
  });

  test('« Membre depuis » : mois et année, en temps universel', () => {
    assert.equal(memberSince('2026-12-05T10:00:00+00:00'), 'Membre depuis décembre 2026');
    // 31/12 à 23 h 30 UTC : toujours décembre, quel que soit le fuseau de la machine.
    assert.equal(memberSince('2026-12-31T23:30:00+00:00'), 'Membre depuis décembre 2026');
    assert.equal(memberSince('pas une date'), '');
  });
});

describe('JS-PROFILE-03 : la session suit le profil modifié', () => {
  test('update() remplace pseudonyme et avatar, garde le jeton, prévient l\'en-tête', () => {
    const storage = memoryStorage();
    const session = createSession(storage);
    session.open({ token: TOKEN, expiresAt: '2027-01-15T20:00:00+00:00', user: ME });
    const seen = [];
    session.subscribe((current) => seen.push(current?.user.nickname));

    session.update({ ...ME, nickname: 'sami_8', avatar: { id: 3, code: 'loup', label: 'Loup' } });

    assert.equal(session.token(), TOKEN);
    assert.deepEqual(session.user(), { id: 7, nickname: 'sami_8', avatar: { id: 3, code: 'loup', label: 'Loup' }, role: 'player' });
    assert.deepEqual(seen, ['sami_8']);
    const stored = JSON.parse(storage.data.get('ludo.session'));
    assert.equal(stored.user.nickname, 'sami_8');
    assert.equal(JSON.stringify(stored).includes('@'), false, 'L\'e-mail du profil n\'est pas recopié.');
  });

  test('update() sans session, ou avec le profil d\'un autre compte : rien ne change', () => {
    const closed = createSession(memoryStorage());
    closed.update(ME);
    assert.equal(closed.isOpen(), false);

    const session = createSession(memoryStorage());
    session.open({ token: TOKEN, user: ME });
    session.update({ ...ME, id: 8, nickname: 'intrus' });
    assert.equal(session.user().nickname, 'sami_7');
  });
});
