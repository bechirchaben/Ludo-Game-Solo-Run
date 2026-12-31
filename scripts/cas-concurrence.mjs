/**
 * Cas de concurrence CONC-01 à CONC-07 (S2-08, S3-04 à S3-06, docs/donnees/concurrence.md) : de vraies
 * requêtes simultanées contre une pile démarrée, ce que les tests PHP (un seul processus) ne
 * peuvent pas faire.
 *
 *   node scripts/cas-concurrence.mjs [adresse]     (défaut : http://localhost:8080)
 *
 * À lancer depuis le dossier de la pile (CONC-06 lit le journal des webhooks), sur une base de test : le script crée 5 comptes au nom tiré au hasard une partie
 * et sa revanche, qui reste en attente. Aucune dépendance ; code de sortie 1 au premier écart.
 */
import { execFileSync } from 'node:child_process';
import { randomBytes, randomUUID } from 'node:crypto';

const BASE = (process.argv[2] ?? 'http://localhost:8080').replace(/\/$/, '');
const JOIN_ROUNDS = 5; // rejoindre une salle est limité à 10 essais par minute et par compte
const ACTION_ROUNDS = 30;
const REPORT_ROUNDS = 5; // un joueur peut écrire 10 messages par minute
const PARALLEL_KEYS = 4; // copies simultanées de la même requête (CONC-03)

const run = randomBytes(3).toString('hex');
const password = randomBytes(16).toString('hex');

/** Appel de l'API ; attend et recommence si la limite de débit est atteinte. */
async function call(method, path, { token, body, key } = {}) {
  const headers = { Accept: 'application/json' };
  if (token !== undefined) headers.Authorization = `Bearer ${token}`;
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (key !== undefined) headers['Idempotency-Key'] = key;
  const response = await fetch(BASE + path, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });
  const text = await response.text();
  if (response.status === 429) {
    const seconds = Number(response.headers.get('retry-after') ?? 60);
    console.log(`  (limite de débit : reprise dans ${seconds} s)`);
    await new Promise((resolve) => setTimeout(resolve, seconds * 1000));
    return call(method, path, { token, body, key });
  }
  return { status: response.status, json: text === '' ? null : JSON.parse(text) };
}

function check(condition, label, got) {
  if (!condition) throw new Error(`${label} ; obtenu : ${JSON.stringify(got)}`);
}

/** Réponses résumées et triées : l'ordre d'arrivée des requêtes simultanées est libre. */
const outcomes = (responses) => responses.map(({ status, json }) => (status === 200 ? '200' : `${status} ${json?.error?.code}`)).sort();

function same(actual, expected, label) {
  check(JSON.stringify(actual) === JSON.stringify(expected), `${label} : attendu ${JSON.stringify(expected)}`, actual);
}

async function ok(promise, label) {
  const response = await promise;
  check(response.status >= 200 && response.status < 300, label, response);
  return response.json;
}

async function register(name) {
  const nickname = `conc_${run}_${name}`;
  const { token, user } = await ok(call('POST', '/api/auth/register', { body: { email: `${nickname}@exemple.test`, nickname, password } }), `inscription de ${nickname}`);
  return { name, token, id: user.id };
}

const [host, second, third, ...rivals] = await Promise.all(['a', 'b', 'c', 'd', 'e'].map(register));
const { gameId } = await ok(call('POST', '/api/games', { token: host.token, body: { visibility: 'public' } }), 'création');
const join = (player) => call('POST', '/api/games/join', { token: player.token, body: { gameId } });
await ok(join(second), 'deuxième joueur');
await ok(join(third), 'troisième joueur');

// CONC-01 : deux joueurs pour la quatrième et dernière place.
for (let round = 1; round <= JOIN_ROUNDS; round += 1) {
  const responses = await Promise.all(rivals.map(join));
  same(outcomes(responses), ['200', '409 GAME_FULL'], `CONC-01, manche ${round}`);
  const { players } = await ok(call('GET', `/api/games/${gameId}/state`, { token: host.token }), 'salle');
  check(players.length === 4, `CONC-01, manche ${round} : 4 joueurs`, players.length);
  await ok(call('POST', `/api/games/${gameId}/leave`, { token: rivals[responses.findIndex(({ status }) => status === 200)].token }), 'départ');
}
console.log(`CONC-01 : dernière place, ${JOIN_ROUNDS} manches, une seule arrivée à chaque fois.`);

// CONC-06 : deux joueurs signalent le même message en même temps ; chaque webhook a son propre total.
const sql = (query) => execFileSync('docker', ['compose', 'exec', '-T', 'db', 'sh', '-c', 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -tA'], { input: query, encoding: 'utf8' }).trim();
const reported = [];
for (let round = 1; round <= REPORT_ROUNDS; round += 1) {
  const { id } = await ok(call('POST', `/api/games/${gameId}/messages`, { token: second.token, body: { body: `Message ${round}` } }), 'message');
  const responses = await Promise.all([host, third].map(({ token }) => call('POST', `/api/messages/${id}/reports`, { token, body: { reason: 'spam' } })));
  check(responses.every(({ status }) => status === 201), `CONC-06, manche ${round} : deux signalements acceptés`, responses);
  reported.push(id);
}
const totals = () => sql(`SELECT (payload->'data'->>'messageId')::bigint, string_agg(payload->'data'->>'reportCount', ',' ORDER BY payload->'data'->>'reportCount')
  FROM webhook_logs WHERE event = 'message.reported' AND attempt = 1 AND (payload->'data'->>'messageId')::bigint IN (${reported.join(',')}) GROUP BY 1 ORDER BY 1;`);
const expected = reported.map((id) => `${id}|1,2`).join('\n');
// Les webhooks partent après la réponse : leur journal peut arriver un peu plus tard.
for (let wait = 0; wait < 20 && totals() !== expected; wait += 1) await new Promise((resolve) => setTimeout(resolve, 500));
check(totals() === expected, 'CONC-06 : un webhook par signalement, totaux 1 puis 2', totals());
console.log(`CONC-06 : ${REPORT_ROUNDS} messages signalés deux fois au même instant, comptés 1 puis 2.`);

for (const player of [host, second, third]) {
  await ok(call('POST', `/api/games/${gameId}/ready`, { token: player.token, body: { isReady: true } }), 'prêt');
}
let view = await ok(call('POST', `/api/games/${gameId}/start`, { token: host.token }), 'lancement');
const tokenOfSeat = new Map(view.players.map(({ seat, user }) => [seat, [host, second, third].find(({ id }) => id === user.id).token]));

// CONC-02 (clés différentes) et CONC-03 (même clé), une manche sur deux.
const applied = { dice_rolled: 0, piece_moved: 0 };
for (let round = 1; round <= ACTION_ROUNDS && view.status === 'in_progress'; round += 1) {
  const token = tokenOfSeat.get(view.turn.seat);
  const { version } = view;
  const lastSeq = Math.max(...view.recentEvents.map(({ seq }) => seq));
  const move = view.turn.state === 'move';
  const body = { type: move ? 'move' : 'roll', expectedVersion: version, ...(move ? { character: view.turn.legalMoves[0].character } : {}) };
  const sameKey = round % 2 === 0;
  const key = randomUUID();
  const keys = sameKey ? Array(PARALLEL_KEYS).fill(key) : [key, randomUUID()];
  const label = `${sameKey ? 'CONC-03' : 'CONC-02'}, manche ${round} (${body.type})`;

  const responses = await Promise.all(keys.map((value) => call('POST', `/api/games/${gameId}/actions`, { token, body, key: value })));

  same(outcomes(responses), sameKey ? Array(PARALLEL_KEYS).fill('200') : ['200', '409 STALE_VERSION'], label);
  view = await ok(call('GET', `/api/games/${gameId}/state`, { token }), 'état');
  check(view.version === version + 1, `${label} : version ${version + 1}`, view.version);
  const type = move ? 'piece_moved' : 'dice_rolled';
  const events = view.recentEvents.filter((event) => event.seq > lastSeq && event.type === type);
  check(events.length === 1, `${label} : un seul événement ${type}`, events);
  applied[type] += 1;
}
check(applied.dice_rolled >= 2, 'au moins un lancer par cas', applied);
console.log(`CONC-02 et CONC-03 : ${applied.dice_rolled} lancers et ${applied.piece_moved} déplacements en double, chacun appliqué une seule fois.`);

const seated = [host, second, third];
const state = async (label) => ok(call('GET', `/api/games/${gameId}/state`, { token: host.token }), label);
const act = (current) => {
  const move = current.turn.state === 'move';
  const body = { type: move ? 'move' : 'roll', expectedVersion: current.version, ...(move ? { character: current.turn.legalMoves[0].character } : {}) };
  return call('POST', `/api/games/${gameId}/actions`, { token: tokenOfSeat.get(current.turn.seat), body, key: randomUUID() });
};

// CONC-04 : à l'échéance, six interrogations et le coup en retard du joueur arrivent ensemble.
view = await state('état avant l\'échéance');
check(view.status === 'in_progress', 'CONC-04 : partie encore en cours', view.status);
const left = Date.parse(view.turnDeadline) - Date.parse(view.serverTime);
console.log(`CONC-04 : attente de l'échéance, ${Math.ceil(left / 1000)} s.`);
await new Promise((resolve) => setTimeout(resolve, left + 100));
const [late, ...polls] = await Promise.all([act(view), ...[...seated, ...seated].map(({ token }) => call('GET', `/api/games/${gameId}/state?since=${view.version}`, { token }))]);
check(late.status === 409, 'CONC-04 : coup en retard refusé', late);
check(polls.every(({ status }) => status === 200), 'CONC-04 : six réponses avec le nouvel état', polls.map(({ status }) => status));
let next = await state('état après l\'échéance');
const automatic = next.recentEvents.filter(({ seq, isAutomatic, type }) => seq > Math.max(...view.recentEvents.map((event) => event.seq)) && isAutomatic && ['dice_rolled', 'piece_moved'].includes(type));
check(automatic.length === 1 && next.version === view.version + 1, 'CONC-04 : une seule action automatique', { automatic, version: next.version });
console.log('CONC-04 : une seule action automatique, le coup en retard est refusé.');

// CONC-05 : un joueur abandonne pendant le coup d'un autre, dans un ordre ou dans l'autre.
view = next;
const quitter = seated.find(({ token }) => token !== tokenOfSeat.get(view.turn.seat));
const [played, gone] = await Promise.all([act(view), call('POST', `/api/games/${gameId}/leave`, { token: quitter.token })]);
check(gone.status === 204, 'CONC-05 : abandon accepté', gone);
check(['200', '409 STALE_VERSION'].includes(outcomes([played])[0]), 'CONC-05 : coup appliqué ou refusé', played);
next = await state('état après l\'abandon');
check(next.version === view.version + (played.status === 200 ? 2 : 1), 'CONC-05 : version', [view.version, next.version, played.status]);
check(next.players.find(({ user }) => user.id === quitter.id).status === 'abandoned', 'CONC-05 : joueur parti', next.players);
console.log(`CONC-05 : abandon accepté, coup simultané ${played.status === 200 ? 'appliqué avant' : 'refusé après'}.`);

// CONC-07 : la partie finie, les trois joueurs proposent la revanche en même temps, deux fois chacun.
const leaver = seated.find(({ id }) => id !== quitter.id);
await ok(call('POST', `/api/games/${gameId}/leave`, { token: leaver.token }), 'fin de la partie');
const proposals = await Promise.all([...seated, ...seated].map(({ token }) => call('POST', `/api/games/${gameId}/rematch`, { token })));
same(outcomes(proposals), ['201 undefined', ...Array(5).fill('409 REMATCH_ALREADY_PROPOSED')], 'CONC-07 : une seule salle');
const room = proposals.find(({ status }) => status === 201).json;
check(proposals.every(({ status, json }) => status === 201 || json.error.details.gameId === room.gameId), 'CONC-07 : les refus donnent la même salle', proposals);
const invited = seated.filter(({ id }) => id !== room.hostUserId);
const answers = await Promise.all(invited.map(async ({ token }) => {
  const { data } = await ok(call('GET', '/api/me/invitations', { token }), 'invitations');
  return Promise.all([1, 2].map(() => call('PATCH', `/api/invitations/${data.find((item) => item.gameId === room.gameId).id}`, { token, body: { status: 'accepted' } })));
}));
answers.forEach((responses) => same(outcomes(responses), ['200', '409 INVITATION_CLOSED'], 'CONC-07 : invitation acceptée une fois'));
const { players: gathered } = await ok(call('GET', `/api/games/${room.gameId}/state`, { token: invited[0].token }), 'salle de la revanche');
check(gathered.map(({ seat }) => seat).join() === '1,2,3', 'CONC-07 : une place par joueur', gathered);
console.log('CONC-07 : six propositions simultanées, une seule salle ; deux invitations acceptées au même instant, une place chacune.');
