import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Component, HttpClient, Router, T, checkArgs, checkProps, configure, createStore, h, render } from '../../src/index.js';
import { FakeDocument } from '../support/fake-dom.js';
import { createFakeWindow } from '../support/fake-browser.js';

beforeEach(() => configure({ dev: true, warn: () => {} }));
afterEach(() => configure({ dev: false, warn: null, onError: null }));

/** Message de l'erreur levée par work, ou null s'il n'y en a pas. */
function problem(work) {
  try {
    work();
    return null;
  } catch (error) {
    assert.ok(error instanceof TypeError, `TypeError attendue, reçu ${error}`);
    return error.message;
  }
}

const props = (schema, value) => problem(() => checkProps('Fiche', schema, value));

describe('JS-TYPE-01 : schémas déclaratifs et messages explicites', () => {
  test('types de base acceptés', () => {
    const schema = { s: T.string, n: T.number, i: T.integer, b: T.boolean, f: T.func, o: T.object, a: T.array, x: T.any };
    assert.equal(props(schema, { s: '', n: -1.5, i: 3, b: false, f: () => {}, o: {}, a: [], x: 0 }), null);
  });

  test('message : composant, prop, type attendu et valeur reçue décrite', () => {
    assert.equal(props({ count: T.number }, { count: '3' }), '[nyx] <Fiche> prop "count" : nombre attendu, reçu "3" (chaîne)');
    assert.equal(props({ title: T.string }, { title: 12 }), '[nyx] <Fiche> prop "title" : chaîne attendue, reçu 12 (nombre)');
    assert.equal(props({ on: T.boolean }, { on: 'oui' }), '[nyx] <Fiche> prop "on" : booléen attendu, reçu "oui" (chaîne)');
    assert.equal(props({ cb: T.func }, { cb: {} }), '[nyx] <Fiche> prop "cb" : fonction attendue, reçu un objet');
    assert.equal(props({ list: T.array }, { list: { length: 0 } }), '[nyx] <Fiche> prop "list" : tableau attendu, reçu un objet');
    assert.equal(props({ data: T.object }, { data: [1, 2] }), '[nyx] <Fiche> prop "data" : objet attendu, reçu un tableau de 2 élément(s)');
    assert.equal(props({ data: T.object }, { data: null }), '[nyx] <Fiche> prop "data" : objet attendu, reçu null');
    assert.equal(props({ n: T.integer }, { n: 1.5 }), '[nyx] <Fiche> prop "n" : entier attendu, reçu 1.5 (nombre)');
  });

  test('nombre : NaN et Infinity refusés', () => {
    assert.match(props({ n: T.number }, { n: Number.NaN }), /nombre attendu, reçu NaN/);
    assert.match(props({ n: T.number }, { n: Infinity }), /nombre attendu, reçu Infinity/);
  });

  test('prop requise par défaut ; .optional accepte undefined et null', () => {
    assert.equal(props({ title: T.string }, {}), '[nyx] <Fiche> prop "title" : requise, absente');
    assert.equal(props({ title: T.string.optional }, {}), null);
    assert.equal(props({ title: T.string.optional }, { title: null }), null);
    assert.match(props({ title: T.string.optional }, { title: 3 }), /chaîne attendue/);
    assert.equal(props({ x: T.any }, {}), '[nyx] <Fiche> prop "x" : requise, absente');
  });

  test('arrayOf et shape : chemin complet de la valeur fautive', () => {
    const schema = { tags: T.arrayOf(T.string), owner: T.shape({ id: T.number, name: T.string.optional }) };
    assert.equal(props(schema, { tags: ['a', 'b'], owner: { id: 1, extra: true } }), null, 'clés en plus admises dans une forme');
    assert.equal(props(schema, { tags: ['a', 2], owner: { id: 1 } }), '[nyx] <Fiche> prop "tags[1]" : chaîne attendue, reçu 2 (nombre)');
    assert.equal(props(schema, { tags: [], owner: { id: '1' } }), '[nyx] <Fiche> prop "owner.id" : nombre attendu, reçu "1" (chaîne)');
    assert.equal(props(schema, { tags: [], owner: {} }), '[nyx] <Fiche> prop "owner.id" : requise, absente');
    assert.equal(props(schema, { tags: 'a', owner: { id: 1 } }), '[nyx] <Fiche> prop "tags" : tableau attendu, reçu "a" (chaîne)');
  });

  test('imbrication : tableau de formes', () => {
    const schema = { rows: T.arrayOf(T.shape({ cells: T.arrayOf(T.integer) })) };
    assert.equal(props(schema, { rows: [{ cells: [1] }, { cells: [2, 'x'] }] }), '[nyx] <Fiche> prop "rows[1].cells[1]" : entier attendu, reçu "x" (chaîne)');
  });

  test('oneOf, oneOfType et instanceOf', () => {
    assert.equal(props({ mode: T.oneOf(['view', 'edit']) }, { mode: 'edit' }), null);
    assert.equal(props({ mode: T.oneOf(['view', 'edit']) }, { mode: 'delete' }), '[nyx] <Fiche> prop "mode" : une valeur parmi "view", "edit" attendue, reçu "delete" (chaîne)');
    assert.match(props({ level: T.oneOf([1, 2]) }, { level: '1' }), /une valeur parmi 1, 2 attendue, reçu "1" \(chaîne\)/, 'comparaison stricte : "1" n\'est pas 1');
    const title = { title: T.oneOfType([T.string, T.func]) };
    assert.equal(props(title, { title: () => 'x' }), null);
    assert.equal(props(title, { title: 4 }), '[nyx] <Fiche> prop "title" : attendu : chaîne ou fonction, reçu 4 (nombre)');
    assert.equal(props({ at: T.instanceOf(Date) }, { at: new Date(0) }), null);
    assert.equal(props({ at: T.instanceOf(Date) }, { at: new Map() }), '[nyx] <Fiche> prop "at" : instance de Date attendue, reçu une instance de Map');
  });

  test('custom : règle propre à l\'application, avec son nom', () => {
    const positive = T.custom('nombre positif', (value) => typeof value === 'number' && value > 0);
    assert.equal(props({ delay: positive }, { delay: 5 }), null);
    assert.equal(props({ delay: positive }, { delay: -1 }), '[nyx] <Fiche> prop "delay" : attendu : nombre positif, reçu -1 (nombre)');
    assert.equal(props({ delay: positive.optional }, {}), null);
  });

  test('toutes les erreurs dans un seul message, cinq au plus', () => {
    const message = props({ a: T.string, b: T.number }, { a: 1, b: 'x' });
    assert.equal(message, '[nyx] <Fiche> prop "a" : chaîne attendue, reçu 1 (nombre)\n[nyx] <Fiche> prop "b" : nombre attendu, reçu "x" (chaîne)');

    const long = props({ list: T.arrayOf(T.string) }, { list: [1, 2, 3, 4, 5, 6, 7] });
    assert.equal(long.split('\n').length, 6);
    assert.match(long, /… et 2 autre\(s\)$/);
  });

  test('valeur reçue décrite sans tout recopier : chaîne longue tronquée, fonction nommée', () => {
    assert.match(props({ n: T.number }, { n: 'x'.repeat(100) }), /reçu "x{30}…" \(chaîne\)$/);
    assert.match(props({ n: T.number }, { n: function save() {} }), /reçu une fonction \(save\)$/);
  });

  test('schéma invalide : refusé avec le nom de la prop', () => {
    assert.equal(props({ title: 'string' }, { title: 'a' }), '[nyx] <Fiche> schéma invalide pour "title" : utiliser T.string, T.number…');
    assert.throws(() => T.arrayOf('string'), TypeError);
    assert.throws(() => T.shape(null), TypeError);
    assert.throws(() => T.oneOf('ab'), TypeError);
    assert.throws(() => T.custom('nom', 'pas une fonction'), TypeError);
  });
});

describe('JS-TYPE-02 : props des composants, au montage et à chaque nouvelle valeur', () => {
  let doc;
  let root;
  beforeEach(() => {
    doc = new FakeDocument();
    root = doc.createElement('div');
  });

  class Counter extends Component {
    static props = { count: T.number, label: T.string.optional };

    render() {
      return h('output', null, `${this.props.label ?? ''}${this.props.count}`);
    }
  }

  test('props valides : rendu normal ; children n\'a pas à être déclaré', () => {
    render(h(Counter, { count: 2, label: 'n=' }, 'enfant'), root);
    assert.equal(root.textContent, 'n=2');
  });

  test('au montage : erreur qui nomme le composant et la prop', () => {
    assert.equal(problem(() => render(h(Counter, { count: '3' }), root)), '[nyx] <Counter> prop "count" : nombre attendu, reçu "3" (chaîne)');
  });

  test('à la mise à jour par le parent : nouvelle valeur vérifiée', () => {
    render(h('div', null, h(Counter, { count: 1 })), root);
    assert.equal(problem(() => render(h('div', null, h(Counter, { count: undefined })), root)), '[nyx] <Counter> prop "count" : requise, absente');
  });

  test('composant sans static props : rien n\'est vérifié', () => {
    class Free extends Component {
      render() {
        return h('p', null, String(this.props.anything));
      }
    }
    render(h(Free, { anything: 42 }), root);
    assert.equal(root.textContent, '42');
  });

  test('en production : aucune vérification, aucun coût (la règle n\'est même pas appelée)', () => {
    configure({ dev: false });
    let calls = 0;
    class Spy extends Component {
      static props = { value: T.custom('valeur', () => { calls += 1; return false; }) };

      render() {
        return h('p', null, 'ok');
      }
    }
    render(h(Spy, { value: 1 }), root);
    render(h(Counter, { count: 'pas un nombre' }), root);
    assert.equal(calls, 0);
    assert.equal(root.textContent, 'pas un nombre');
    assert.equal(props({ a: T.string }, { a: 1 }), null);
  });
});

describe('JS-TYPE-03 : options des constructeurs', () => {
  test('checkArgs : option fautive, absente ou inconnue (faute de frappe)', () => {
    const schema = { delay: T.number, name: T.string.optional };
    assert.equal(problem(() => checkArgs('Minuteur', schema, { delay: 10 })), null);
    assert.equal(problem(() => checkArgs('Minuteur', schema, { delay: '10' })), '[nyx] <Minuteur> option "delay" : nombre attendu, reçu "10" (chaîne)');
    assert.equal(problem(() => checkArgs('Minuteur', schema, { delai: 10 })),
      '[nyx] <Minuteur> option "delay" : requise, absente\n[nyx] <Minuteur> option "delai" : inconnue');
    assert.equal(problem(() => checkArgs('Minuteur', schema, 'oups')), '[nyx] <Minuteur> options : objet attendu, reçu "oups" (chaîne)');
  });

  test('HttpClient : options vérifiées', () => {
    assert.equal(problem(() => new HttpClient({ baseUrl: '/api', timeout: 500 })), null);
    assert.equal(problem(() => new HttpClient({ timeout: '8s' })), '[nyx] <HttpClient> option "timeout" : attendu : nombre positif, reçu "8s" (chaîne)');
    assert.equal(problem(() => new HttpClient({ getToken: 'abc' })), '[nyx] <HttpClient> option "getToken" : fonction attendue, reçu "abc" (chaîne)');
    assert.equal(problem(() => new HttpClient({ timout: 500 })), '[nyx] <HttpClient> option "timout" : inconnue');
  });

  test('Router : routes vérifiées en profondeur', () => {
    class Page extends Component {}
    const win = createFakeWindow(new FakeDocument(), 'http://localhost/');
    assert.equal(problem(() => new Router({ window: win, routes: [{ path: '/', view: Page, title: 'Accueil' }] })), null);
    assert.equal(problem(() => new Router({ window: win, routes: [{ path: '/', view: Page, title: 3 }] })),
      '[nyx] <Router> option "routes[0].title" : attendu : chaîne ou fonction, reçu 3 (nombre)');
    assert.equal(problem(() => new Router({ window: win, routes: [{ path: '/', view: Page, guard: true }] })),
      '[nyx] <Router> option "routes[0].guard" : fonction attendue, reçu true (booléen)');
    assert.equal(problem(() => new Router({ window: win })), '[nyx] <Router> option "routes" : requise, absente');
  });

  test('createStore : reducer et contexte vérifiés', () => {
    assert.equal(problem(() => createStore((state) => state, 0, { http: {} })), null);
    assert.equal(problem(() => createStore('reducer', 0)), '[nyx] <createStore> option "reducer" : fonction attendue, reçu "reducer" (chaîne)');
    assert.equal(problem(() => createStore((state) => state, 0, [])), '[nyx] <createStore> option "context" : objet attendu, reçu un tableau de 0 élément(s)');
  });

  test('en production : constructeurs non vérifiés', () => {
    configure({ dev: false });
    assert.equal(problem(() => new HttpClient({ timout: 500 })), null);
    assert.equal(problem(() => checkArgs('Minuteur', { delay: T.number }, {})), null);
  });
});
