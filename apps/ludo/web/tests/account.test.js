/**
 * Comptes côté client (S2-02) : règles des formulaires, traduction des erreurs de l'API,
 * session gardée dans le navigateur, file des notifications. Modules purs, sans DOM.
 */
import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { messageFor, normalize, validateLogin, validateRegister } from '../src/account/rules.js';
import { clientErrors, serverErrors, summary } from '../src/account/form-errors.js';
import { createSession } from '../src/account/session.js';
import { safeReturn } from '../src/account/account-api.js';
import { createNotices } from '../src/ui/notices.js';

const LABELS = { email: 'Adresse e-mail', nickname: 'Pseudonyme', password: 'Mot de passe' };
const TOKEN = 'a'.repeat(64);

/** Stockage en mémoire, compatible avec l'interface Storage utilisée. */
function memoryStorage(initial = {}) {
  const data = new Map(Object.entries(initial));
  return {
    data,
    getItem: (key) => (data.has(key) ? data.get(key) : null),
    setItem: (key, value) => data.set(key, String(value)),
    removeItem: (key) => data.delete(key),
  };
}

describe('JS-AUTH-01 : règles des formulaires, identiques à celles de l\'API', () => {
  test('normalise e-mail et pseudonyme, jamais le mot de passe', () => {
    assert.deepEqual(normalize({ email: '  Sami@Exemple.TEST ', nickname: ' sami_7 ', password: ' secret ' }),
      { email: 'sami@exemple.test', nickname: 'sami_7', password: ' secret ' });
  });

  test('inscription : un code de règle par champ fautif, dans l\'ordre du formulaire', () => {
    assert.deepEqual(validateRegister({ email: 'sami@exemple.test', nickname: 'sami_7', password: 'Un-Mot-De-Passe-27' }), {});
    assert.deepEqual(validateRegister({}), { email: 'required', nickname: 'required', password: 'required' });
    assert.deepEqual(validateRegister({ email: 'sami@', nickname: 'supprime-12', password: 'court' }),
      { email: 'email', nickname: 'pattern', password: 'min_length' });

    const cases = [
      [{ email: `${'a'.repeat(245)}@exemple.fr` }, 'email', 'max_length'],
      [{ nickname: 'ab' }, 'nickname', 'min_length'],
      [{ nickname: 'a'.repeat(21) }, 'nickname', 'max_length'],
      [{ nickname: 'sa mi' }, 'nickname', 'pattern'],
      [{ nickname: 'élodie' }, 'nickname', 'pattern'],
      [{ password: 'a'.repeat(65) }, 'password', 'max_length'],
      [{ password: 'é'.repeat(40) }, 'password', 'max_length'], // 40 caractères, 80 octets
    ];
    const valid = { email: 'sami@exemple.test', nickname: 'sami_7', password: 'Un-Mot-De-Passe-27' };
    for (const [override, field, rule] of cases) {
      assert.deepEqual(validateRegister({ ...valid, ...override }), { [field]: rule }, JSON.stringify(override));
    }
    // Bornes acceptées : 20 caractères, 72 octets pile, 12 caractères.
    assert.deepEqual(validateRegister({ ...valid, nickname: 'b'.repeat(20), password: 'é'.repeat(36) }), {});
    assert.deepEqual(validateRegister({ ...valid, password: 'a'.repeat(12) }), {});
  });

  test('connexion : seul le format est vérifié', () => {
    assert.deepEqual(validateLogin({ email: 'sami@exemple.test', password: 'x' }), {});
    assert.deepEqual(validateLogin({ email: '', password: '' }), { email: 'required', password: 'required' });
  });

  test('messages : précis, en français, avec repli sur le message du serveur', () => {
    assert.equal(messageFor('nickname', 'pattern', { value: 'sa mi' }), 'Lettres sans accents, chiffres, « _ » et « - » uniquement.');
    assert.match(messageFor('nickname', 'pattern', { value: 'supprime-3' }), /réservé/);
    assert.equal(messageFor('email', 'taken'), 'Un compte utilise déjà cette adresse e-mail.');
    assert.equal(messageFor('password', 'uuid', { fallback: 'Message du serveur.' }), 'Message du serveur.');
    assert.equal(messageFor('password', 'uuid'), 'Valeur invalide.');
  });
});

describe('JS-AUTH-02 : erreurs annoncées (bandeau et message sous chaque champ)', () => {
  test('résumé du bandeau : nombre et noms des champs', () => {
    assert.equal(summary({}, LABELS), null);
    assert.equal(summary({ email: 'x' }, LABELS), '1 champ à corriger : Adresse e-mail.');
    assert.equal(summary({ email: 'x', password: 'y' }, LABELS), '2 champs à corriger : Adresse e-mail, Mot de passe.');
  });

  test('erreurs du client → messages', () => {
    assert.deepEqual(clientErrors({ email: 'required', nickname: 'min_length' }, { nickname: 'ab' }),
      { email: 'Saisissez votre adresse e-mail.', nickname: 'Au moins 3 caractères.' });
  });

  test('VALIDATION_FAILED et VALUE_TAKEN : un message par champ et un résumé', () => {
    const taken = serverErrors({
      code: 'VALUE_TAKEN', message: 'Certaines valeurs sont déjà utilisées.',
      details: { fields: { email: ['taken'], nickname: ['taken'] }, messages: { email: ['…'], nickname: ['…'] } },
    }, {}, LABELS);
    assert.deepEqual(taken, {
      fields: { email: 'Un compte utilise déjà cette adresse e-mail.', nickname: 'Ce pseudonyme est déjà pris.' },
      banner: '2 champs à corriger : Adresse e-mail, Pseudonyme.',
    });

    const unknownRule = serverErrors({ code: 'VALIDATION_FAILED', message: 'm', details: { fields: { email: ['nouvelle'] }, messages: { email: ['Message du serveur.'] } } }, {}, LABELS);
    assert.deepEqual(unknownRule.fields, { email: 'Message du serveur.' });
  });

  test('connexion refusée, débit, réseau : un bandeau, sans message de champ', () => {
    assert.deepEqual(serverErrors({ code: 'INVALID_CREDENTIALS', message: 'E-mail ou mot de passe incorrect.' }, {}, LABELS),
      { fields: {}, banner: 'E-mail ou mot de passe incorrect.' });
    assert.equal(serverErrors({ code: 'RATE_LIMITED', message: 'm', retryAfter: 42 }, {}, LABELS).banner, 'Trop d\'essais. Réessayez dans 42 s.');
    assert.equal(serverErrors({ code: 'RATE_LIMITED', message: 'm', retryAfter: null, details: { retryAfter: 7 } }, {}, LABELS).banner, 'Trop d\'essais. Réessayez dans 7 s.');
    assert.match(serverErrors({ code: 'NETWORK_ERROR', message: 'm' }, {}, LABELS).banner, /ne répond pas/);
    assert.equal(serverErrors({ code: 'INTERNAL_ERROR', message: '' }, {}, LABELS).banner, 'Une erreur est survenue. Réessayez.');
  });
});

describe('JS-AUTH-03 : session gardée dans le navigateur', () => {
  const response = {
    token: TOKEN, expiresAt: '2027-01-15T20:00:00+00:00',
    user: { id: 7, nickname: 'sami_7', avatar: { id: 1, code: 'renard', label: 'Renard' }, email: 'sami@exemple.test', role: 'player', stats: {}, createdAt: 'x', currentGameId: null },
  };

  test('ouvrir, relire après rechargement, fermer', () => {
    const storage = memoryStorage();
    const session = createSession(storage);
    const seen = [];
    session.subscribe((value) => seen.push(value === null ? 'fermée' : 'ouverte'));
    assert.equal(session.isOpen(), false);

    session.open(response);
    assert.equal(session.token(), TOKEN);
    assert.equal(session.user().nickname, 'sami_7');
    assert.doesNotMatch(storage.data.get('ludo.session'), /exemple\.test/, 'l\'e-mail n\'est pas recopié dans le navigateur');

    const reloaded = createSession(storage);
    assert.deepEqual(reloaded.user(), { id: 7, nickname: 'sami_7', avatar: { id: 1, code: 'renard', label: 'Renard' }, role: 'player' });

    session.close();
    session.close();
    assert.equal(storage.data.has('ludo.session'), false);
    assert.deepEqual(seen, ['ouverte', 'fermée']);
  });

  test('contenu illisible ou falsifié : ignoré et effacé', () => {
    for (const stored of ['{pas du json', JSON.stringify({ token: 'court', user: { id: 1, nickname: 'x' } }), JSON.stringify({ token: TOKEN, user: null })]) {
      const storage = memoryStorage({ 'ludo.session': stored });
      assert.equal(createSession(storage).isOpen(), false, stored);
    }
    const storage = memoryStorage({ 'ludo.session': JSON.stringify({ token: 'court', user: { id: 1, nickname: 'x' } }) });
    createSession(storage);
    assert.equal(storage.data.has('ludo.session'), false);
    assert.throws(() => createSession(memoryStorage()).open({ token: 'court' }), TypeError);
  });

  test('stockage indisponible : la session vit en mémoire, sans erreur', () => {
    const broken = { getItem: () => { throw new Error('interdit'); }, setItem: () => { throw new Error('plein'); }, removeItem: () => {} };
    const session = createSession(broken);
    session.open(response);
    assert.equal(session.token(), TOKEN);
    assert.equal(createSession(null).isOpen(), false);
  });
});

describe('JS-AUTH-04 : file des notifications', () => {
  test('ajouter, retirer, avertir les abonnés', () => {
    const notices = createNotices();
    const sizes = [];
    const stop = notices.subscribe((items) => sizes.push(items.length));
    const first = notices.push('Session expirée : reconnectez-vous.');
    notices.push('Vous êtes déconnecté.');
    assert.deepEqual(notices.list().map((item) => item.text), ['Session expirée : reconnectez-vous.', 'Vous êtes déconnecté.']);
    notices.dismiss(first);
    notices.dismiss(first);
    stop();
    notices.push('non vu');
    assert.deepEqual(sizes, [1, 2, 1]);
  });
});

describe('JS-AUTH-05 : adresse de retour après connexion, interne uniquement', () => {
  test('un chemin du site est gardé ; tout le reste renvoie au salon', () => {
    assert.equal(safeReturn('/salon'), '/salon');
    assert.equal(safeReturn('/games/42?vue=plateau'), '/games/42?vue=plateau');
    for (const value of [undefined, '', 'salon', '//pirate.example/connexion', 'https://pirate.example', '/\\pirate.example', 42]) {
      assert.equal(safeReturn(value), '/salon', String(value));
    }
  });
});
