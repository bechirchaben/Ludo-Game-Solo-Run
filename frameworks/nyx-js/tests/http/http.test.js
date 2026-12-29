import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { HttpClient, HttpError, asyncAction, asyncReducer, createIdempotencyKey, createStore } from '../../src/index.js';
import { installFakeTimers } from '../support/fake-timers.js';

let timers;
let elapsed;
let calls;

beforeEach(() => {
  timers = installFakeTimers();
  elapsed = 0;
  calls = [];
});

afterEach(() => timers.uninstall());

/** Faux fetch : chaque étape du scénario répond à une requête, dans l'ordre. */
function fakeFetch(...script) {
  return (url, init) => {
    calls.push({ url, method: init.method, headers: { ...init.headers }, body: init.body, at: elapsed });
    const step = script.shift();
    if (step === undefined) return Promise.reject(new Error('requête imprévue'));
    return step(init);
  };
}

const reply = (status, body, headers = {}) => () => Promise.resolve(new Response(
  body === undefined ? null : (typeof body === 'string' ? body : JSON.stringify(body)),
  { status, headers },
));
const networkDown = () => () => Promise.reject(new TypeError('fetch failed'));
/** Une requête qui ne répond jamais, mais qui s'interrompt comme le vrai fetch quand son signal est déclenché. */
const hang = () => (init) => new Promise((resolve, reject) => {
  init.signal.addEventListener('abort', () => reject(new DOMException('This operation was aborted', 'AbortError')));
});

const settle = async () => {
  for (let index = 0; index < 5; index += 1) await new Promise((resolve) => setImmediate(resolve));
};

/** Fait avancer le faux temps jusqu'à ce que la promesse soit tranchée. */
async function finish(promise, step = 50) {
  let outcome = null;
  promise.then((value) => { outcome = { value }; }, (error) => { outcome = { error }; });
  await settle();
  while (outcome === null) {
    if (elapsed > 120000) throw new Error('la requête ne se termine pas');
    timers.tick(step);
    elapsed += step;
    await settle();
  }
  return outcome;
}

const client = (script, options = {}) => new HttpClient({ baseUrl: '/api', fetch: fakeFetch(...script), random: () => 0, ...options });
const times = () => calls.map((call) => call.at);

describe('JS-HTTP-01 : requêtes, en-têtes et erreurs au format unique', () => {
  test('GET : adresse préfixée, Accept JSON, réponse lue en JSON', async () => {
    const http = client([reply(200, { items: [1, 2] })]);
    const { value } = await finish(http.get('/items?tri=nom'));

    assert.deepEqual(value, { items: [1, 2] });
    assert.equal(calls[0].url, '/api/items?tri=nom');
    assert.equal(calls[0].method, 'GET');
    assert.equal(calls[0].headers.Accept, 'application/json');
    assert.equal(calls[0].body, undefined);
  });

  test('POST : corps envoyé en JSON ; 204 donne null', async () => {
    const http = client([reply(204)]);
    const { value } = await finish(http.post('/items', { name: 'a' }));

    assert.equal(value, null);
    assert.equal(calls[0].method, 'POST');
    assert.equal(calls[0].body, '{"name":"a"}');
    assert.equal(calls[0].headers['Content-Type'], 'application/json');
  });

  test('jeton : fourni par getToken() à chaque essai, absent s\'il n\'y en a pas', async () => {
    let token = 'abc';
    const http = client([reply(503), reply(200, {})], { getToken: () => token });
    const pending = http.get('/moi');
    await settle();
    token = 'def';
    await finish(pending);

    assert.equal(calls[0].headers.Authorization, 'Bearer abc');
    assert.equal(calls[1].headers.Authorization, 'Bearer def');

    calls = [];
    token = null;
    await finish(http.get('/public'));
    assert.equal('Authorization' in calls[0].headers, false);
  });

  test('seules les adresses de l\'API sont acceptées : le jeton ne part jamais ailleurs', async () => {
    const http = client([], { getToken: () => 'secret' });
    for (const path of ['https://ailleurs.example/x', '//ailleurs.example/x', 'items', '']) {
      const { error } = await finish(http.get(path));
      assert.ok(error instanceof TypeError, path);
    }
    assert.equal(calls.length, 0);
  });

  test('erreur de l\'API : HttpError avec status, code, message et details du format unique', async () => {
    const body = { error: { code: 'VALIDATION_FAILED', message: 'Données invalides.', details: { fields: { name: 'requis' } } } };
    const http = client([reply(422, body)]);
    const { error } = await finish(http.post('/items', {}));

    assert.ok(error instanceof HttpError);
    assert.equal(error.status, 422);
    assert.equal(error.code, 'VALIDATION_FAILED');
    assert.equal(error.message, 'Données invalides.');
    assert.deepEqual(error.details, { fields: { name: 'requis' } });
    assert.equal(error.retryAfter, null);
  });

  test('erreur de l\'API sans details (réponse réelle de nyx-php) : details vaut {}', async () => {
    const http = client([reply(404, { error: { code: 'ROUTE_NOT_FOUND', message: 'Cette adresse n\'existe pas.' } })]);
    const { error } = await finish(http.get('/inexistant'));

    assert.equal(error.code, 'ROUTE_NOT_FOUND');
    assert.deepEqual(error.details, {});
  });

  test('erreur sans corps au format unique : code HTTP_<statut>', async () => {
    const http = client([reply(404, '<h1>Not found</h1>', { 'Content-Type': 'text/html' })]);
    const { error } = await finish(http.get('/rien'));

    assert.equal(error.status, 404);
    assert.equal(error.code, 'HTTP_404');
    assert.deepEqual(error.details, {});
  });

  test('succès dont le corps n\'est pas du JSON : INVALID_RESPONSE', async () => {
    const http = client([reply(200, 'pas du json')]);
    const { error } = await finish(http.get('/items'));

    assert.equal(error.code, 'INVALID_RESPONSE');
    assert.equal(calls.length, 1);
  });

  test('ETag : If-None-Match envoyé, et sur 304 la donnée déjà connue (même objet)', async () => {
    const http = client([reply(200, { n: 1 }, { ETag: '"v1"' }), reply(304), reply(200, { n: 2 })]);
    const first = (await finish(http.get('/salon', { cache: 'etag' }))).value;
    const second = (await finish(http.get('/salon', { cache: 'etag' }))).value;
    await finish(http.get('/salon'));

    assert.equal('If-None-Match' in calls[0].headers, false);
    assert.equal(calls[1].headers['If-None-Match'], '"v1"');
    assert.equal(second, first);
    assert.equal('If-None-Match' in calls[2].headers, false, 'sans cache: \'etag\', pas d\'en-tête');
  });
});

describe('JS-HTTP-02 : délai maximal et annulation', () => {
  test('délai dépassé : erreur TIMEOUT après 8 s par défaut', async () => {
    const http = client([hang()]);
    const { error } = await finish(http.post('/items', {}));

    assert.ok(error instanceof HttpError);
    assert.equal(error.code, 'TIMEOUT');
    assert.equal(error.status, 0);
    assert.equal(elapsed, 8000);
    assert.equal(timers.active(), 0);
  });

  test('délai propre à une requête', async () => {
    const http = client([hang()], { timeout: 20000 });
    const { error } = await finish(http.post('/items', {}, { timeout: 1000 }));

    assert.equal(error.code, 'TIMEOUT');
    assert.equal(elapsed, 1000);
  });

  test('le délai couvre aussi la lecture du corps', async () => {
    const slowBody = () => Promise.resolve({ ok: true, status: 200, headers: new Headers(), text: () => new Promise(() => {}) });
    const http = client([slowBody], { timeout: 500 });
    const { error } = await finish(http.post('/items', {}));

    assert.equal(error.code, 'TIMEOUT');
  });

  test('annulation par l\'appelant pendant la requête : ABORTED, sans nouvel essai ni minuteur restant', async () => {
    const http = client([hang()]);
    const controller = new AbortController();
    const pending = http.get('/items', { signal: controller.signal });
    await settle();
    controller.abort();
    const { error } = await finish(pending);

    assert.equal(error.code, 'ABORTED');
    assert.equal(calls.length, 1);
    assert.equal(timers.active(), 0);
    assert.equal(elapsed, 0, 'rejet immédiat, sans attendre le délai');
  });

  test('annulation d\'un POST en cours : ABORTED, pas une coupure réseau', async () => {
    const http = client([hang()]);
    const controller = new AbortController();
    const pending = http.post('/items', {}, { signal: controller.signal });
    await settle();
    controller.abort();
    const { error } = await finish(pending);

    assert.equal(error.code, 'ABORTED');
  });

  test('annulation pendant l\'attente entre deux essais : aucun essai de plus', async () => {
    const http = client([reply(503)]);
    const controller = new AbortController();
    const pending = http.get('/items', { signal: controller.signal });
    await settle();
    controller.abort();
    const { error } = await finish(pending);

    assert.equal(error.code, 'ABORTED');
    assert.equal(calls.length, 1);
    assert.equal(timers.active(), 0);
    assert.equal(elapsed, 0, 'l\'attente est interrompue tout de suite');
  });

  test('signal déjà déclenché : aucune requête envoyée', async () => {
    const http = client([]);
    const { error } = await finish(http.get('/items', { signal: AbortSignal.abort() }));

    assert.equal(error.code, 'ABORTED');
    assert.equal(calls.length, 0);
  });

  test('serveur injoignable : NETWORK_ERROR', async () => {
    const http = client([networkDown()]);
    const { error } = await finish(http.post('/items', {}));

    assert.equal(error.code, 'NETWORK_ERROR');
    assert.equal(error.status, 0);
  });
});

describe('JS-HTTP-03 : nouveaux essais, seulement pour les requêtes idempotentes', () => {
  test('GET : 503 puis 200, nouvel essai après une attente croissante', async () => {
    const http = client([reply(503), networkDown(), reply(200, { ok: 1 })]);
    const { value } = await finish(http.get('/items'));

    assert.deepEqual(value, { ok: 1 });
    assert.deepEqual(times(), [0, 250, 750], 'attentes de 250 puis 500 ms (moitié fixe, part aléatoire nulle)');
  });

  test('part aléatoire : attentes de 0,5 s puis 1 s au plus', async () => {
    const http = client([reply(500), reply(500), reply(500)], { random: () => 1 });
    await finish(http.get('/items'));

    assert.deepEqual(times(), [0, 500, 1500]);
  });

  test('3 essais au plus, puis la dernière erreur', async () => {
    const http = client([reply(500), reply(502), reply(503), reply(200, {})]);
    const { error } = await finish(http.get('/items'));

    assert.equal(calls.length, 3);
    assert.equal(error.status, 503);
  });

  test('GET dont le délai est dépassé : réessayé, puis TIMEOUT', async () => {
    const http = client([hang(), hang(), hang()], { timeout: 1000 });
    const { error } = await finish(http.get('/items'));

    assert.equal(error.code, 'TIMEOUT');
    assert.deepEqual(times(), [0, 1250, 2750]);
  });

  test('erreurs 4xx (sauf 429) : jamais réessayées', async () => {
    for (const status of [400, 401, 403, 404, 409, 422]) {
      calls = [];
      const http = client([reply(status), reply(200, {})]);
      const { error } = await finish(http.get('/items'));
      assert.equal(error.status, status);
      assert.equal(calls.length, 1, `statut ${status}`);
    }
  });

  test('429 et Retry-After : l\'attente demandée par le serveur est respectée', async () => {
    const http = client([reply(429, undefined, { 'Retry-After': '2' }), reply(200, {})]);
    await finish(http.get('/items'));

    assert.deepEqual(times(), [0, 2000]);
  });

  test('Retry-After conservé dans l\'erreur quand les essais sont épuisés', async () => {
    const busy = { error: { code: 'BUSY', message: 'Occupé.', details: {} } };
    const http = client([reply(503, busy, { 'Retry-After': '1' }), reply(503, busy, { 'Retry-After': '1' }), reply(503, busy, { 'Retry-After': '1' })]);
    const { error } = await finish(http.get('/items'));

    assert.equal(error.code, 'BUSY');
    assert.equal(error.retryAfter, 1);
    assert.deepEqual(times(), [0, 1000, 2000]);
  });

  test('POST sans clé d\'idempotence : jamais réessayé (il pourrait agir deux fois)', async () => {
    const http = client([reply(503), reply(200, {})]);
    const { error } = await finish(http.post('/items', { name: 'a' }));

    assert.equal(error.status, 503);
    assert.equal(calls.length, 1);
  });

  test('POST avec Idempotency-Key : réessayé avec la même clé à chaque essai', async () => {
    const http = client([networkDown(), reply(503), reply(200, { done: true })]);
    const { value } = await finish(http.post('/actions', { type: 'x' }, { idempotencyKey: 'k-1' }));

    assert.deepEqual(value, { done: true });
    assert.deepEqual(calls.map((call) => call.headers['Idempotency-Key']), ['k-1', 'k-1', 'k-1']);
  });

  test('PUT et DELETE sont idempotents ; PATCH ne l\'est pas', async () => {
    const http = client([reply(503), reply(200, {}), reply(503), reply(204), reply(503)]);
    await finish(http.put('/items/1', { name: 'a' }));
    await finish(http.delete('/items/1'));
    const { error } = await finish(http.patch('/items/1', { name: 'b' }));

    assert.deepEqual(calls.map((call) => call.method), ['PUT', 'PUT', 'DELETE', 'DELETE', 'PATCH']);
    assert.equal(error.status, 503);
  });

  test('maxAttempts: 1 désactive les nouveaux essais', async () => {
    const http = client([reply(503), reply(200, {})], { maxAttempts: 1 });
    await finish(http.get('/items'));

    assert.equal(calls.length, 1);
  });

  test('maxAttempts se règle aussi par requête, sans changer les suivantes', async () => {
    const http = client([reply(503), reply(503), reply(200, {})]);
    const { error } = await finish(http.get('/items', { maxAttempts: 1 }));
    assert.equal(error.status, 503);
    assert.equal(calls.length, 1, 'un seul essai');

    await finish(http.get('/items'));
    assert.equal(calls.length, 3, 'la requête suivante est de nouveau réessayée');
    await assert.rejects(http.get('/items', { maxAttempts: 0 }), /maxAttempts/);
  });

  test('clé d\'idempotence invalide : refusée', async () => {
    const http = client([]);
    await assert.rejects(http.post('/actions', {}, { idempotencyKey: '' }), TypeError);
  });

  test('createIdempotencyKey : un UUID neuf à chaque intention', () => {
    const first = createIdempotencyKey();
    assert.match(first, /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
    assert.notEqual(createIdempotencyKey(), first);
  });
});

describe('JS-HTTP-04 : états de chargement et d\'erreur accessibles aux composants', () => {
  const setup = (script) => {
    const http = client(script);
    const store = createStore(asyncReducer('items'), undefined, { http });
    const load = asyncAction('items', ({ http: api }) => api.get('/items'));
    return { store, load };
  };

  test('loading pendant la requête (essais compris), puis success avec les données', async () => {
    const { store, load } = setup([reply(503), reply(200, [1, 2])]);
    const pending = store.dispatch(load);
    await settle();
    assert.equal(store.getState().status, 'loading');

    const { value } = await finish(pending);
    assert.deepEqual(value, { ok: true, data: [1, 2] });
    assert.equal(store.getState().status, 'success');
    assert.deepEqual(store.getState().data, [1, 2]);
  });

  test('error : l\'HttpError est dans l\'état, avec son code et ses détails, et les données précédentes restent', async () => {
    const forbidden = { error: { code: 'FORBIDDEN', message: 'Action interdite.', details: { reason: 'x' } } };
    const { store, load } = setup([reply(200, [1]), reply(403, forbidden)]);
    await finish(store.dispatch(load));
    const { value } = await finish(store.dispatch(load));

    const state = store.getState();
    assert.equal(value.ok, false);
    assert.equal(state.status, 'error');
    assert.equal(state.error.code, 'FORBIDDEN');
    assert.equal(state.error.status, 403);
    assert.deepEqual(state.error.details, { reason: 'x' });
    assert.deepEqual(state.data, [1]);
  });
});
