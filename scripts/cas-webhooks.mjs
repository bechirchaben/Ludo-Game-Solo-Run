/**
 * Webhooks signés et clé d'administration sur la vraie pile (S2-12, cas INT-HMAC et INT-ADMIN) :
 * l'API signe, n8n vérifie. Les tests PHP remplacent n8n par un client factice ; ici, rien ne
 * l'est.
 *
 *   sh scripts/installer-n8n.sh && node scripts/cas-webhooks.mjs
 *
 * À lancer depuis la racine, pile démarrée sur une base de test : le script lit .env, crée un
 * compte et regarde le journal webhook_logs. Aucune dépendance ; code de sortie 1 si un contrôle
 * échoue. Aucun secret n'est affiché.
 */
import { execFileSync } from 'node:child_process';
import { createHmac, randomBytes, randomUUID } from 'node:crypto';
import fs from 'node:fs';

const env = Object.fromEntries([...fs.readFileSync('.env', 'utf8').matchAll(/^([A-Z0-9_]+)=(.*?)\r?$/gm)].map((m) => [m[1], m[2]]));
const API = `http://localhost:${env.APP_PORT ?? 8080}`;
const HOOK = `http://localhost:${env.N8N_PORT ?? 5678}${new URL(env.WEBHOOK_URL).pathname}`;
const PUBLISH_TIMEOUT_MS = 60_000;

let failures = 0;
function check(label, actual, expected) {
  const passed = JSON.stringify(actual) === JSON.stringify(expected);
  if (!passed) failures += 1;
  console.log(passed ? `  OK    ${label}` : `  ÉCHEC ${label} : attendu ${JSON.stringify(expected)}, obtenu ${JSON.stringify(actual)}`);
}

const now = () => Math.floor(Date.now() / 1000);
const sign = (timestamp, body, secret = env.WEBHOOK_SECRET) => `sha256=${createHmac('sha256', secret).update(`${timestamp}.${body}`).digest('hex')}`;

/** Statut répondu par n8n à un webhook fabriqué ici ; chaque champ peut être falsifié. */
async function hook(body, { timestamp = now(), signature = sign(timestamp, body), headers } = {}) {
  const sent = headers ?? { 'X-Nyx-Timestamp': String(timestamp), 'X-Nyx-Signature': signature };
  return (await fetch(HOOK, { method: 'POST', headers: { 'Content-Type': 'application/json', ...sent }, body })).status;
}

async function api(method, path, { headers = {}, body } = {}) {
  const response = await fetch(API + path, { method, headers: { ...(body ? { 'Content-Type': 'application/json' } : {}), ...headers }, body: body && JSON.stringify(body) });
  return { status: response.status, json: await response.json() };
}

/** Lignes du journal d'un compte : « tentative|statut ». */
const logs = (nickname) => execFileSync('docker', ['compose', 'exec', '-T', 'db', 'sh', '-c', 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -tA'], {
  input: `SELECT attempt, http_status FROM webhook_logs WHERE payload->'data'->>'nickname' = '${nickname}' ORDER BY id;`,
  encoding: 'utf8',
}).trim();

const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

// n8n répond 404 tant que le workflow n'est pas publié, puis 401 à une requête sans signature.
const deadline = Date.now() + PUBLISH_TIMEOUT_MS;
while (await hook('{}', { headers: {} }) === 404) {
  if (Date.now() > deadline) throw new Error(`Workflow non publié sur ${HOOK} : lancer d'abord sh scripts/installer-n8n.sh`);
  await pause(1000);
}

console.log('1. n8n vérifie la signature');
const body = JSON.stringify({ id: randomUUID(), event: 'user.registered', occurredAt: new Date().toISOString(), data: { nickname: 'été_«1»' } }, null, 1);
check('signature juste, corps non compact et accentué : 200', await hook(body), 200);
check('même envoi reçu deux fois : 200, ignoré ensuite par n8n', await hook(body), 200);
check('corps modifié : 401', await hook(body.replace('été', 'ete'), { signature: sign(now(), body) }), 401);
check('autre secret : 401', await hook(body, { signature: sign(now(), body, randomBytes(32).toString('hex')) }), 401);
check('signature tronquée : 401', await hook(body, { signature: sign(now(), body).slice(0, -1) }), 401);
check('signature absente : 401', await hook(body, { headers: { 'X-Nyx-Timestamp': String(now()) } }), 401);
check('horodatage rajeuni sans signer de nouveau : 401', await hook(body, { signature: sign(now() - 600, body) }), 401);
check('envoi rejoué après 5 min 10 s : 401', await hook(body, { timestamp: now() - 310 }), 401);
check('envoi vieux de 4 min 50 s : 200', await hook(body, { timestamp: now() - 290 }), 200);

console.log('2. l\'API signe et journalise');
const nickname = `hook_${randomBytes(4).toString('hex')}`;
const { status, json } = await api('POST', '/api/auth/register', { body: { email: `${nickname}@exemple.test`, nickname, password: randomBytes(16).toString('hex') } });
check('inscription : 201', status, 201);
for (let i = 0; i < 10 && logs(nickname) === ''; i += 1) await pause(300);
check('webhook accepté par n8n à la première tentative', logs(nickname), '1|200');

console.log('3. clé d\'administration');
const admin = { 'X-Admin-Key': env.ADMIN_API_KEY };
const player = { Authorization: `Bearer ${json.token}` };
check('signalements avec la clé : 200', (await api('GET', '/api/admin/reports', { headers: admin })).status, 200);
const today = new Date().toISOString().slice(0, 10);
check('statistiques du jour : au moins ce compte', (await api('GET', `/api/admin/stats?from=${today}&to=${today}`, { headers: admin })).json.newUsers >= 1, true);
check('sans clé : 401', (await api('GET', '/api/admin/reports')).status, 401);
check('jeton de joueur : 403', (await api('GET', '/api/admin/reports', { headers: player })).status, 403);
check('clé d\'administration sur le profil et le salon : 401', [(await api('GET', '/api/me', { headers: admin })).status, (await api('GET', '/api/games', { headers: admin })).status], [401, 401]);
check('clé d\'administration présentée comme un jeton : 401', (await api('GET', '/api/me', { headers: { Authorization: `Bearer ${env.ADMIN_API_KEY}` } })).status, 401);

console.log(failures === 0 ? 'Tout est en ordre.' : `${failures} contrôle(s) en échec.`);
process.exitCode = failures === 0 ? 0 : 1;
